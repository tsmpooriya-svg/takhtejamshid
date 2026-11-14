"""Category analysis — READ-ONLY. Proposes a category for every exported article with the evidence used.

Usage:  python -I -X utf8 migration/scripts/categorize.py [--debug]
Reads:  migration/export/articles.json, migration/data/menu.json
Writes: migration/CATEGORY-MAPPING.csv, migration/category-stats.json
Never touches WordPress or the export files.

Confidence levels
  definite  — the site's author already filed the article there: its place in the old Joomla main
              menu, or its old Joomla category (cup seasons, top scorers).
  rule      — an explicit word in the TITLE names the topic (e.g. «دربی», «کشتی», «ایران و …»),
              or the title is exactly one/two club names from the author's own club list.
  review    — everything else. Includes name-only titles: a person can be guessed, but the sport
              and role cannot be proven from the title, so a human must confirm.
"""
import json, re, csv, sys, html, collections

ARTS = json.load(open('migration/export/articles.json', encoding='utf-8'))
MENU = [x for x in json.load(open('migration/data/menu.json', encoding='utf-8'))
        if x['client_id'] == 0 and x['menutype'] == 'mainmenu' and x['published'] == 1]
FA = str.maketrans('۰۱۲۳۴۵۶۷۸۹', '0123456789')


def norm(s):
    s = html.unescape(s or '').replace('ي', 'ی').replace('ك', 'ک').replace('‌', ' ').translate(FA)
    return re.sub(r'\s+', ' ', s).strip()


# ----------------------------------------------------------------- 1. the author's own menu
byid = {x['id']: x for x in MENU}


def menu_path(x):
    p = []
    while x and x['id'] in byid:
        p.append(norm(x['title'])); x = byid.get(x['parent_id'])
    return p[::-1]


MENU_OF = {}
for x in MENU:
    m = re.search(r'option=com_content&view=article&id=(\d+)', x['link'] or '')
    if m:
        MENU_OF[int(m.group(1))] = menu_path(x)

# (top menu, second level startswith) -> (main slug, sub slug). First match wins.
MENU_MAP = [
    (('مسابقات', 'مسابقات سال 5'), ('takht-jamshid-cup', 'season')),       # sub filled with the year below
    (('مسابقات', 'آقای گل'), ('takht-jamshid-cup', 'top-scorers')),
    (('مسابقات', 'لیگ تخت جمشید'), ('takht-jamshid-cup', None)),
    (('مسابقات', 'جام منطقه'), ('competitions', 'regional-cup')),
    (('مسابقات', 'نخستین دوره'), ('competitions', 'regional-cup')),
    (('مسابقات', 'جام حذفی'), ('competitions', 'hazfi-cup')),
    (('ستارگان', ''), ('people', 'stars')),
    (('بزرگان', ''), ('people', 'legends')),
    (('تیم ملی', ''), ('national-team', None)),
    (('والیبال', 'بزرگان والیبال'), ('other-sports', 'volleyball')),
    (('والیبال', ''), ('other-sports', 'volleyball')),
    (('صفحه نخست - رشته ها', 'کشتی'), ('other-sports', 'wrestling')),
    (('صفحه نخست - رشته ها', 'بسکتبال'), ('other-sports', 'basketball')),
    (('صفحه نخست - رشته ها', 'وزنه'), ('other-sports', 'weightlifting')),
    (('صفحه نخست - رشته ها', 'دو و میدانی'), ('other-sports', 'athletics')),
    (('صفحه نخست - رشته ها', 'مشتزنی'), ('other-sports', 'boxing')),
    (('صفحه نخست - رشته ها', 'شنا'), ('other-sports', 'swimming')),
    (('صفحه نخست - رشته ها', 'تنیس'), ('other-sports', 'table-tennis')),
    (('بانوان', ''), ('women', None)),
    (('تورنمنت', ''), ('other-sports', 'asian-games')),
    (('مقالات', 'یادمان'), ('news', 'memorials')),
    (('مقالات', 'جام تخت جمشید'), ('takht-jamshid-cup', None)),
    (('مقالات', 'لیگ جهانی والیبال'), ('other-sports', 'volleyball')),
    (('مقالات', ''), ('features', None)),
    (('فروشگاه', ''), (None, None)),                                           # shop items: human decision
]
WOMEN_SUB = {'والیبال': 'women-volleyball', 'بسکتبال': 'women-basketball', 'دو و میدانی': 'women-athletics',
             'شمشیربازی': 'women-fencing', 'تنیس روی میز': 'women-table-tennis'}
NT_SUB = [('جام ملتهای آسیا', 'asian-cup'), ('جام جهانی', 'world-cup'), ('جام حهانی', 'world-cup'),
          ('المپیک', 'olympics'), ('جوانان', 'youth')]

# club names: taken from the author's menu (children of the six cup seasons) + the old Joomla team names
CLUBS = set()
for aid, p in MENU_OF.items():
    if len(p) >= 3 and p[1].startswith('مسابقات سال 5'):
        CLUBS.add(norm(re.sub(r'\(.*?\)|[A-Za-z.]+|جام تخت جمشید|\d+', '', p[-1])))
# short forms / later names that appear in titles next to the menu names (each occurs ≥3 times in titles)
CLUBS |= {'استقلال', 'شاهین', 'ذوب آهن', 'سپاهان', 'ملوان', 'تراکتور', 'ماشین سازی', 'صنعت نفت', 'ابومسلم', 'ارتش', 'دارایی'}
CLUBS = {c for c in CLUBS if c}
CLUB_RE = '|'.join(sorted(map(re.escape, CLUBS), key=len, reverse=True))

SPORT_WORDS = [  # (regex on title, sub slug)
    (r'کشتی|wrestling', 'wrestling'), (r'والیبال|volleyball', 'volleyball'), (r'بسکتبال|basketball', 'basketball'),
    (r'وزنه|weightlifting', 'weightlifting'), (r'دو و میدانی|athletics', 'athletics'),
    (r'مشتزنی|مشت زنی|بوکس|boxing', 'boxing'), (r'شنا|واترپلو', 'swimming'), (r'تنیس', 'table-tennis'),
    (r'شمشیر', 'fencing'), (r'بازیهای آسیایی|بازی های آسیایی|asian games', 'asian-games'),
    (r'المپیک|olympics', 'olympics'),
]


def classify(a):
    """Returns (main, sub, confidence, basis, evidence)."""
    t = norm(a['title']); tl = t.lower()
    jcat = norm(a['category']['title'])

    # ---- definite 1: old Joomla category (cup seasons / top scorers)
    m = re.fullmatch(r'مسابقات سال (5[2-7])', jcat)
    if m:
        return 'takht-jamshid-cup', f'season-13{m.group(1)}', 'definite', 'joomla-category', jcat
    m = re.fullmatch(r'آقای گل سال 13(5[2-7])', jcat)
    if m:
        return 'takht-jamshid-cup', 'top-scorers', 'definite', 'joomla-category', jcat

    # ---- definite 2: place in the author's main menu
    p = MENU_OF.get(a['id'])
    if p:
        ev = ' > '.join(p)
        second = p[1] if len(p) > 1 else ''
        for (top, start), (main, sub) in MENU_MAP:
            if p[0] == top and second.startswith(start):
                if main is None:
                    return '', '', 'review', 'menu', ev + '  (shop item: needs a decision)'
                if sub == 'season':
                    sub = 'season-13' + re.search(r'5[2-7]', second).group(0)
                if main == 'women':
                    sub = WOMEN_SUB.get(second.strip(), None)
                if main == 'national-team':
                    sub = next((s for k, s in NT_SUB if k in ' '.join(p[1:])), None)
                return main, sub or '', 'definite', 'menu', ev
        return '', '', 'review', 'menu', ev + '  (menu branch not mapped)'

    # ---- rule: explicit word in the title
    def rule(main, sub, pat):
        m = re.search(pat, tl)
        return (main, sub, 'rule', 'title-keyword', f'«{m.group(0)}» in title') if m else None

    for pat, main, sub in (
        (r'وبسایت|وب سایت|پاسخ به ایمیل|سایت جام تخت جمشید', 'features', 'site-notes'),
        (r'بدرود|درگذشت|در گذشت|تسلیت|یادبود|یادمان', 'news', 'memorials'),
        (r'تبریک|تولد|میلادت|خجسته|بستری|سرمربی تیم', 'news', 'news'),
        (r'بانوان|دختران', 'women', ''),
    ):
        r = rule(main, sub, pat)
        if r: return r
    if re.search(r'المپیک|olympic', tl) and re.search(r'مقدماتی|انتخابی|فوتبال|football', tl):
        return 'national-team', 'olympics', 'rule', 'title-keyword', '«المپیک» + «مقدماتی/فوتبال» in title'
    for pat, sub in SPORT_WORDS:
        r = rule('other-sports', sub, pat)
        if r: return r
    for pat, sub in ((r'جام ملتهای آسیا|جام ملت های آسیا|asian cup', 'asian-cup'),
                     (r'مقدماتی جام جهانی|world cup .*qualif|انتخابی جام جهانی', 'world-cup'),
                     (r'تیم ملی جوانان|جوانان ایران|afc youth|جوانان آسیا', 'youth'),
                     (r'^ایران (و|-|–) |^iran (&|vs|and) | (و|&|vs) ایران\b|(&|vs) iran\b|^iran \d{4}|^تیم ملی', 'matches'),
                     (r'تیم ملی', '')):
        r = rule('national-team', sub, pat)
        if r: return r
    if re.search(r'جام جهانی|world cup', tl) and not re.search(r'ایران|iran', tl):
        return 'world-football', 'world-cup', 'rule', 'title-keyword', '«جام جهانی» in title, no «ایران»'
    r = rule('competitions', 'tehran-derby', r'دربی')
    if r: return r
    for pat, sub in ((r'جام اسپندی', 'espandi-cup'), (r'جام عمران|جام منطقه', 'regional-cup'), (r'جام حذفی', 'hazfi-cup'),
                     (r'جام تخت جمشید|لیگ تخت جمشید', None),
                     (r'جام [؀-ۿ]+(?: [؀-ۿ]+)?|تورنمنت|independence cup|\bcup\b', 'other-cups')):
        m = re.search(pat, tl)
        if m:
            if sub is None:
                return 'takht-jamshid-cup', '', 'rule', 'title-keyword', f'«{m.group(0)}» in title'
            return 'competitions', sub, 'rule', 'title-keyword', f'«{m.group(0).strip()}» in title'

    # ---- rule: title is exactly club names from the author's list (optionally with a year)
    core = norm(re.sub(r'\(.*?\)|[A-Za-z.]+|\b1[34]\d\d\b|\b[4-9]\d\b|[-–,،.]', ' ', t))
    m = re.fullmatch(rf'({CLUB_RE}) و ({CLUB_RE})', core)
    if m:
        return 'competitions', 'club-matches', 'rule', 'club-names', f'two clubs: {m.group(1)} / {m.group(2)}'
    if re.fullmatch(rf'({CLUB_RE})', core) or re.fullmatch(rf'(تیم|باشگاه) ({CLUB_RE})', core):
        return 'clubs', '', 'rule', 'club-names', f'club name: {core}'

    # ---- rule: same title as an article the author himself filed under a people branch
    if core in PEOPLE_TITLES and PEOPLE_TITLES[core][2] != a['id']:
        src = PEOPLE_TITLES[core]
        return src[0], src[1], 'rule', 'same-title-as-filed-article', f'same title as article {src[2]}, filed by the author under: {src[3]}'

    # ---- review: say what the title looks like, never assign
    hint ='no explicit topic word in title'
    if re.search(rf'({CLUB_RE})', core):
        hint = 'mentions a club: ' + re.search(rf'({CLUB_RE})', core).group(1)
    elif not re.search(r'\d', t) and 2 <= len(core.split()) <= 5 and re.fullmatch(r'[؀-ۿ ]+', core):
        hint = 'looks like a person name (sport/role not provable from title)'
    elif re.fullmatch(r'[A-Za-z0-9 .&\'’üöäéãç-]+', t):
        hint = 'Latin-script title'
    return '', '', 'review', 'none', hint


def title_core(t):
    return norm(re.sub(r'\(.*?\)|[A-Za-z.]+|\b1[34]\d\d\b|\b[4-9]\d\b|[-–,،.]', ' ', norm(t)))


PEOPLE_TITLES = {}       # title core -> (main, sub, joomla id, menu path) of people the author filed himself
SPORT_BODY = [('فوتبال', 'football'), ('والیبال', 'volleyball'), ('کشتی', 'wrestling'), ('بسکتبال', 'basketball'),
              ('وزنه', 'weightlifting'), ('دو و میدانی', 'athletics'), ('مشتزن', 'boxing'), ('بوکس', 'boxing'), ('شنا', 'swimming')]


def body_counts(a):
    b = norm(re.sub(r'<[^>]+>', ' ', a['intro_html'] + ' ' + a['full_html']))
    c = collections.Counter()
    for w, k in SPORT_BODY:
        c[k] += len(re.findall(w, b))
    return {k: v for k, v in c.most_common() if v}


LABEL = {
    'takht-jamshid-cup': 'جام تخت جمشید', 'competitions': 'مسابقات و جام‌ها', 'national-team': 'تیم ملی',
    'clubs': 'باشگاه‌ها', 'people': 'چهره‌ها', 'other-sports': 'رشته‌های دیگر', 'women': 'ورزش بانوان',
    'news': 'خبر و یادمان', 'features': 'یادداشت‌ها و مقالات', 'world-football': 'فوتبال جهان', '': '',
}
for a in ARTS:                                   # pass 1: people the author filed himself
    main, sub, conf, basis, ev = classify(a)
    if conf == 'definite' and basis == 'menu' and re.search(r'^(ستارگان|بزرگان)|بزرگان والیبال|آقای گل', ev):
        k = title_core(a['title'])
        if len(k.split()) >= 2:
            PEOPLE_TITLES.setdefault(k, (main, sub, a['id'], ev))
rows, stats = [], collections.Counter()
for a in ARTS:
    main, sub, conf, basis, ev = classify(a)
    bc = body_counts(a)
    hint_main = 'people (unconfirmed)' if conf == 'review' and ev.startswith('looks like a person') else ''
    stats[(main, sub, conf)] += 1
    old = norm(a['category']['title'])
    old_wp = 'آرشیو' if a['category']['id'] in (78, 100, 82, 9, 99) else old
    rows.append({'joomla_id': a['id'], 'title': norm(a['title']), 'status': a['status'], 'year': a['created'][:4],
                 'old_joomla_category': old, 'current_wp_category': old_wp,
                 'proposed_main': LABEL[main], 'proposed_main_slug': main, 'proposed_sub_slug': sub,
                 'confidence': conf, 'basis': basis, 'evidence': ev,
                 'non_binding_hint': hint_main, 'sport_words_in_body': ' '.join(f'{k}:{v}' for k, v in bc.items()),
                 'old_url': f"/index.php?option=com_content&view=article&id={a['id']}"})

with open('migration/CATEGORY-MAPPING.csv', 'w', newline='', encoding='utf-8-sig') as f:
    w = csv.DictWriter(f, fieldnames=list(rows[0])); w.writeheader(); w.writerows(rows)

out = {'total': len(rows),
       'by_confidence': collections.Counter(r['confidence'] for r in rows),
       'by_main': collections.Counter((r['proposed_main_slug'] or '(review)') for r in rows),
       'by_main_sub': {f'{m or "(review)"}/{s}': n for (m, s, c), n in sorted(collections.Counter((r['proposed_main_slug'], r['proposed_sub_slug'], '') for r in rows).items())},
       'by_main_confidence': {f'{m or "(review)"}|{c}': n for (m, c), n in sorted(collections.Counter((r['proposed_main_slug'], r['confidence']) for r in rows).items())},
       'review_hints': collections.Counter(r['evidence'].split(':')[0] for r in rows if r['confidence'] == 'review'),
       'clubs_lexicon': sorted(CLUBS)}
json.dump(out, open('migration/category-stats.json', 'w', encoding='utf-8'), ensure_ascii=False, indent=1)
print(json.dumps(out, ensure_ascii=False, indent=1))
if '--debug' in sys.argv:
    import random; random.seed(3)
    for key in sorted({(r['proposed_main_slug'], r['proposed_sub_slug']) for r in rows if r['confidence'] == 'rule'}):
        ex = [r for r in rows if (r['proposed_main_slug'], r['proposed_sub_slug']) == key and r['confidence'] == 'rule']
        print('\n##', key, len(ex))
        for r in random.sample(ex, min(12, len(ex))): print('   ', r['joomla_id'], '|', r['title'], '|', r['evidence'])
