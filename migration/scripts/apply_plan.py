"""Turn the reviewed CATEGORY-MAPPING.csv into the concrete WordPress plan. READ-ONLY on its inputs.

Usage:  python -I -X utf8 migration/scripts/apply_plan.py
Reads:  migration/CATEGORY-MAPPING.csv   (edit this file by hand to resolve "review" rows, then rerun)
Writes: migration/CATEGORY-APPLY.csv     one row per article: final category + club tags
        migration/category-terms.json    the category tree to create (names, slugs, parents, old Joomla ids)

Decisions applied (approved 2026-11-13):
  - world football is its own category; shop items stay in the archive;
  - stars and legends stay two subcategories of people;
  - clubs also become tags (one per club named in the title);
  - a subcategory with fewer than 5 articles is not created: its articles sit in the main category;
  - rows still marked "review" (or with no proposed category) stay in «آرشیو»;
  - rows reviewed by the owner (confidence "human", written by merge_review.py) count like "definite".
"""
import csv, json, re, collections

MIN_SUB = 5
ARCHIVE = ('archive', 'آرشیو')
MAIN = {  # slug -> (name, description)
    'takht-jamshid-cup': ('جام تخت جمشید', 'شش فصل لیگ سراسری فوتبال ایران، ۱۳۵۲ تا ۱۳۵۷: تیم‌ها، فصل‌ها و آقای گل‌ها'),
    'competitions': ('مسابقات و جام‌ها', 'بازی‌های باشگاهی، دربی تهران و جام‌های داخلی بیرون از جام تخت جمشید'),
    'national-team': ('تیم ملی', 'بازی‌ها و تورنمنت‌های تیم ملی فوتبال ایران'),
    'clubs': ('باشگاه‌ها', 'روایت باشگاه‌ها در سال‌های مختلف'),
    'people': ('چهره‌ها', 'بازیکنان، مربیان و مدیران ورزش ایران'),
    'other-sports': ('رشته‌های دیگر', 'والیبال، کشتی، بسکتبال و دیگر رشته‌ها، بازی‌های آسیایی و المپیک'),
    'women': ('ورزش بانوان', 'ورزش زنان ایران در همه رشته‌ها'),
    'world-football': ('فوتبال جهان', 'جام جهانی و چهره‌ها و تیم‌های فوتبال جهان'),
    'news': ('خبر و یادمان', 'خبرها، تبریک‌ها و یاد درگذشتگان'),
    'features': ('یادداشت‌ها و مقالات', 'مقالات تحلیلی، روزنامه‌نگاری ورزشی و یادداشت‌های سایت'),
}
SUB = {  # (main, sub slug from the mapping) -> (final unique slug, name)
    **{('takht-jamshid-cup', f'season-13{y}'): (f'season-13{y}', 'جام ۱۳' + str(y).translate(str.maketrans('0123456789', '۰۱۲۳۴۵۶۷۸۹'))) for y in range(52, 58)},
    ('takht-jamshid-cup', 'top-scorers'): ('top-scorers', 'آقای گل‌ها'),
    ('competitions', 'club-matches'): ('club-matches', 'بازی‌های باشگاهی'),
    ('competitions', 'tehran-derby'): ('tehran-derby', 'دربی تهران'),
    ('competitions', 'regional-cup'): ('regional-cup', 'جام منطقه‌ای و عمران'),
    ('competitions', 'hazfi-cup'): ('hazfi-cup', 'جام حذفی'),
    ('competitions', 'espandi-cup'): ('espandi-cup', 'جام اسپندی'),
    ('competitions', 'other-cups'): ('other-cups', 'جام‌های دیگر'),
    ('national-team', 'matches'): ('national-team-matches', 'بازی‌های تیم ملی'),
    ('national-team', 'asian-cup'): ('asian-cup', 'جام ملت‌های آسیا'),
    ('national-team', 'world-cup'): ('world-cup-and-qualifiers', 'جام جهانی و مقدماتی'),
    ('national-team', 'youth'): ('youth-teams', 'تیم‌های جوانان'),
    ('national-team', 'olympics'): ('olympic-football', 'المپیک (فوتبال)'),
    ('people', 'stars'): ('stars', 'ستارگان'),
    ('people', 'legends'): ('legends', 'بزرگان'),
    ('other-sports', 'volleyball'): ('volleyball', 'والیبال'),
    ('other-sports', 'wrestling'): ('wrestling', 'کشتی'),
    ('other-sports', 'basketball'): ('basketball', 'بسکتبال'),
    ('other-sports', 'weightlifting'): ('weightlifting', 'وزنه‌برداری'),
    ('other-sports', 'athletics'): ('athletics', 'دو و میدانی'),
    ('other-sports', 'boxing'): ('boxing', 'مشتزنی'),
    ('other-sports', 'swimming'): ('swimming', 'شنا و واترپلو'),
    ('other-sports', 'table-tennis'): ('table-tennis', 'تنیس روی میز'),
    ('other-sports', 'asian-games'): ('asian-games', 'بازی‌های آسیایی'),
    ('other-sports', 'olympics'): ('olympic-games', 'المپیک'),
    ('women', 'women-volleyball'): ('women-volleyball', 'والیبال بانوان'),
    ('women', 'women-basketball'): ('women-basketball', 'بسکتبال بانوان'),
    ('women', 'women-athletics'): ('women-athletics', 'دو و میدانی بانوان'),
    ('women', 'women-fencing'): ('women-fencing', 'شمشیربازی بانوان'),
    ('women', 'women-table-tennis'): ('women-table-tennis', 'تنیس روی میز بانوان'),
    ('world-football', 'world-cup'): ('world-cup', 'جام جهانی'),
    ('news', 'memorials'): ('memorials', 'یادمان'),
    ('news', 'news'): ('daily-news', 'خبر'),
    ('features', 'site-notes'): ('site-notes', 'یادداشت‌های سایت'),
}
# old Joomla category ids -> final slug (keeps the 301 redirects of old category URLs working)
JOOMLA_CAT = {**{87 + i: f'season-13{52 + i}' for i in range(6)}, **{93 + i: 'top-scorers' for i in range(6)},
              78: 'archive', 100: 'archive', 82: 'archive', 9: 'archive', 99: 'archive'}

# club tags: canonical name <- spellings used in titles (from the author's menu list)
CLUB_TAG = {
    'پرسپولیس': ['پرسپولیس'], 'تاج': ['تاج'], 'استقلال': ['استقلال'], 'پاس': ['پاس'], 'هما': ['هما'], 'عقاب': ['عقاب'],
    'شاهین': ['شاهین'], 'دارایی': ['دارایی'], 'ارتش': ['ارتش'], 'راه آهن': ['راه آهن'], 'بانک ملی': ['بانک ملی'],
    'آرارات': ['آرارات'], 'شهباز': ['شهباز'], 'ملوان': ['ملوان انزلی', 'ملوان بندر انزلی', 'ملوان'],
    'ذوب آهن': ['ذوب آهن اصفهان', 'ذوب آهن'], 'سپاهان': ['سپاهان اصفهان', 'سپاهان'],
    'تراکتور': ['تراکتور سازی', 'تراکتور'], 'ماشین سازی': ['ماشین سازی تبریز', 'ماشین سازی'],
    'صنعت نفت': ['صنعت نفت آبادان', 'صنعت نفت'], 'ابومسلم': ['ابومسلم مشهد', 'ابو مسلم', 'ابومسلم'],
    'برق شیراز': ['برق شیراز'], 'برق تهران': ['برق تهران'], 'آب و برق': ['آب و برق'], 'نورد اهواز': ['نورد اهواز'],
    'نیرو اهواز': ['نیرو اهواز'], 'رستاخیز خرمشهر': ['رستاخیز خرمشهر'],
}
CLUB_CONTEXT = {'clubs', 'competitions', 'takht-jamshid-cup'}   # only tag where the title is about clubs
FA = str.maketrans('۰۱۲۳۴۵۶۷۸۹', '0123456789')


def norm(s):
    return re.sub(r'\s+', ' ', (s or '').replace('ي', 'ی').replace('ك', 'ک').replace('‌', ' ').translate(FA)).strip()


def club_tags(title):
    t = ' ' + norm(re.sub(r'\(|\)|[-–,،.]', ' ', title)) + ' '
    found = []
    for tag, spellings in CLUB_TAG.items():
        for sp in spellings:
            if f' {sp} ' in t:
                found.append(tag); t = t.replace(f' {sp} ', '  '); break
    return found


rows = list(csv.DictReader(open('migration/CATEGORY-MAPPING.csv', encoding='utf-8-sig')))
valid = lambda r: r['confidence'] in ('definite', 'rule', 'human') and r['proposed_main_slug'] in MAIN
sub_size = collections.Counter((r['proposed_main_slug'], r['proposed_sub_slug']) for r in rows if valid(r) and r['proposed_sub_slug'])
unknown = sorted({(r['proposed_main_slug'], r['proposed_sub_slug']) for r in rows if valid(r) and r['proposed_sub_slug'] and (r['proposed_main_slug'], r['proposed_sub_slug']) not in SUB})
assert not unknown, f'sub slugs without a definition: {unknown}'

out, terms = [], {ARCHIVE[0]: {'name': ARCHIVE[1], 'slug': ARCHIVE[0], 'parent': '', 'description': 'مطالبی که هنوز دسته‌بندی نشده‌اند', 'joomla_cat_ids': []}}
for r in rows:
    if not valid(r):
        slug, name, parent, note = ARCHIVE[0], ARCHIVE[1], '', 'awaiting review'
    else:
        main, sub = r['proposed_main_slug'], r['proposed_sub_slug']
        terms.setdefault(main, {'name': MAIN[main][0], 'slug': main, 'parent': '', 'description': MAIN[main][1], 'joomla_cat_ids': []})
        if sub and sub_size[(main, sub)] >= MIN_SUB:
            slug, name = SUB[(main, sub)]; parent, note = main, ''
            terms.setdefault(slug, {'name': name, 'slug': slug, 'parent': main, 'description': '', 'joomla_cat_ids': []})
        else:
            slug, name, parent = main, MAIN[main][0], ''
            note = f'sub «{sub}» has {sub_size[(main, sub)]} articles (<{MIN_SUB}): kept in main' if sub else ''
    tags = club_tags(r['title']) if valid(r) and r['proposed_main_slug'] in CLUB_CONTEXT else []
    out.append({'joomla_id': r['joomla_id'], 'title': r['title'], 'status': r['status'], 'wp_category_slug': slug,
                'wp_category_name': name, 'wp_parent_slug': parent, 'club_tags': '|'.join(tags),
                'confidence': r['confidence'], 'note': note})
for jid, slug in JOOMLA_CAT.items():
    if slug in terms:
        terms[slug]['joomla_cat_ids'].append(jid)
    else:                                   # e.g. a season category that ended up empty: fall back to its parent
        terms['takht-jamshid-cup']['joomla_cat_ids'].append(jid)

with open('migration/CATEGORY-APPLY.csv', 'w', newline='', encoding='utf-8-sig') as f:
    w = csv.DictWriter(f, fieldnames=list(out[0])); w.writeheader(); w.writerows(out)
json.dump(list(terms.values()), open('migration/category-terms.json', 'w', encoding='utf-8'), ensure_ascii=False, indent=1)

c = collections.Counter(o['wp_category_slug'] for o in out)
print('articles:', len(out), '| categories:', len(terms), '(main', sum(1 for t in terms.values() if not t['parent']), '+ sub', sum(1 for t in terms.values() if t['parent']), ')')
for t in terms.values():
    kids = sum(c[k['slug']] for k in terms.values() if k['parent'] == t['slug'])
    if not t['parent']:
        print(f"  {t['name']} [{t['slug']}]  direct={c[t['slug']]}  with children={c[t['slug']] + kids}")
        for k in terms.values():
            if k['parent'] == t['slug']: print(f"      {k['name']} [{k['slug']}] {c[k['slug']]}")
tg = collections.Counter(x for o in out for x in o['club_tags'].split('|') if x)
print('club tags:', len(tg), 'tags on', sum(1 for o in out if o['club_tags']), 'articles;', tg.most_common())
print('kept in main (small subs):', collections.Counter(o['note'] for o in out if o['note'].startswith('sub')))
