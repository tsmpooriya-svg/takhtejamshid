"""Link suggestions for the archive tree menu (2026-11-20).

For every node of new-site/wp-content/themes/takht-gold/inc/archive-tree.json that has no certain link, propose up
to three candidates (Joomla articles or WordPress categories) with a score and a human-readable reason. The owner
reviews them in «پنل ← ساختار سایت ← فهرست تاریخی»; nothing is linked without that review.

Evidence used (all traceable): the article's own title, its Joomla category, the path of the old Joomla header menu
item that pointed at it (migration/export/menu.json), its meta keywords; for categories, their name and parent.
English menu titles («Iran & Hong Kong») are turned into Persian words; Gregorian and Jalali years are matched both
ways (1968 ↔ 1347).

Output: new-site/wp-content/themes/takht-gold/inc/archive-tree-suggest.json  {path: [candidate, …]}
"""
import json, re, sys, collections, pathlib

ROOT = pathlib.Path(__file__).resolve().parents[2]
THEME = ROOT / 'new-site/wp-content/themes/takht-gold/inc'
EXP = ROOT / 'migration/export'
sys.stdout.reconfigure(encoding='utf-8')

EN = {
    'iran': 'ایران', 'hong': 'هنگ', 'kong': 'کنگ', 'china': 'چین', 'taiwan': 'تایوان', 'burma': 'برمه', 'israel': 'اسرائیل',
    'kuwait': 'کویت', 'korea': 'کره', 'south': 'جنوبی', 'north': 'شمالی', 'australia': 'استرالیا', 'japan': 'ژاپن', 'iraq': 'عراق',
    'syria': 'سوریه', 'saudi': 'عربستان', 'arabia': 'عربستان', 'thailand': 'تایلند', 'bangladesh': 'بنگلادش', 'oman': 'عمان',
    'qatar': 'قطر', 'maldives': 'مالدیو', 'kyrgyzstan': 'قرقیزستان', 'pakistan': 'پاکستان', 'india': 'هندوستان', 'yemen': 'یمن',
    'cambodia': 'کامبوج', 'khmer': 'کامبوج', 'holland': 'هلند', 'netherlands': 'هلند', 'peru': 'پرو', 'scotland': 'اسکاتلند',
    'asian': 'آسیایی', 'asia': 'آسیا', 'games': 'بازیهای', 'cup': 'جام', 'olympic': 'المپیک', 'olympics': 'المپیک', 'world': 'جهانی',
    'youth': 'جوانان', 'tehran': 'تهران', 'bangkok': 'بانکوک', 'kuala': 'کوالا', 'track': 'دو', 'field': 'میدانی', 'hongkong': 'هنگکنگ',
}
STOP = set('و در با از به برای که یا را این آن های ها تیم ملی مرحله دوره اولین دومین سومین چهارمین پنجمین ششمین هفتمین هشتمین نهمین دهمین نخستین - & of the and vs'.split())
FA = str.maketrans('۰۱۲۳۴۵۶۷۸۹٠١٢٣٤٥٦٧٨٩', '01234567890123456789')


def toks(s, twins=True):
    s = str(s or '').lower().translate(FA).replace('ي', 'ی').replace('ك', 'ک').replace('ة', 'ه').replace('‌', ' ')
    s = s.replace('هنگ کنگ', 'هنگکنگ').replace('hong kong', 'hongkong')
    out = set()
    for w in re.findall(r'[\w؀-ۿ]+', s):
        w = EN.get(w, w)
        if w in STOP or len(w) < 2:
            continue
        out.add(w)
        # years both ways, and "1375-76" style pairs
        if not twins:
            continue
        if re.fullmatch(r'1[3][0-9]{2}', w):
            out.update({str(int(w) + 621), str(int(w) + 622)})
        elif re.fullmatch(r'19[0-9]{2}|20[0-9]{2}', w):
            out.update({str(int(w) - 621), str(int(w) - 622)})
    return out


def nums(s):
    return {w for w in re.findall(r'\d{2,4}', str(s).translate(FA))}


tree = json.load(open(THEME / 'archive-tree.json', encoding='utf-8'))['tree']
arts = [a for a in json.load(open(EXP / 'articles.json', encoding='utf-8')) if a.get('status') == 'publish']
menu = [m for m in json.load(open(EXP / 'menu.json', encoding='utf-8')) if m.get('client_id') == 0 and m['menutype'] == 'mainmenu']
cats = json.load(open(ROOT / 'migration/category-terms.json', encoding='utf-8'))
by_id = {m['id']: m for m in menu}

# old menu path per article: "جام ملتهای آسیا 1968 › Iran & Hong Kong"
mpath = collections.defaultdict(list)
for m in menu:
    a = re.search(r'view=article&id=(\d+)', m['link'])
    if not a:
        continue
    chain, x = [], m
    while x and x['id'] != 1:
        chain.append(x['title'].strip())
        x = by_id.get(x['parent_id'])
    mpath[a.group(1)].append(' › '.join(reversed(chain)))

cands = []
for a in arts:
    cat = re.search(r"'title': '([^']*)'", str(a.get('category', '')))
    ctx = ' '.join([a['title'], cat.group(1) if cat else '', ' '.join(mpath.get(a['id'], [])), a.get('meta_keywords', '') or ''])
    cands.append({'type': 'post', 'joomla': int(a['id']), 'title': a['title'], 'hits': int(a.get('hits') or 0),
                  'tt': toks(a['title'], False), 'ctx': toks(ctx), 'nums': nums(a['title'] + ' ' + ' '.join(mpath.get(a['id'], []))),
                  'menu': mpath.get(a['id'], [])})
cat_by_slug = {c['slug']: c for c in cats}
for c in cats:
    par = cat_by_slug.get(c.get('parent') or '', {})
    cands.append({'type': 'cat', 'slug': c['slug'], 'title': c['name'], 'tt': toks(c['name'], False), 'ctx': toks(c['name'] + ' ' + par.get('name', '')),
                  'nums': nums(c['name']), 'menu': [], 'hits': 0})


def suggest(label, ancestors):
    lab = toks(label, False)
    if not lab:
        return []
    lnum = {n for n in nums(label) if len(n) == 4}
    out = []
    for c in cands:
        hit = lab & (c['tt'] | c['ctx'])
        cover = len(hit) / len(lab)
        if cover < 0.75:
            continue
        # a year in the label must appear in the candidate (in either calendar: ctx already holds both)
        if lnum and not all(n in c['ctx'] for n in lnum):
            continue
        anc = 0.0
        why_anc = []
        for depth, A in enumerate(reversed(ancestors)):
            at = toks(A)
            if at and at & c['ctx']:
                w = max(0.35, 1 - depth * 0.3)
                anc += w * len(at & c['ctx']) / len(at)
                why_anc.append(A)
        in_title = len(lab & (c['tt'] | c['ctx'] & c['tt'])) / len(lab)
        tt_twins = {t for x in c['tt'] for t in toks(x)}  # the title's words with their year twins
        in_title = len(lab & tt_twins) / len(lab)
        precision = len(lab & tt_twins) / max(1, len(c['tt']))  # a title that says little beyond the item is better
        score = cover * 10 + in_title * 3 + precision * 4 + anc * 4 + (2 if c['type'] == 'cat' and in_title == 1 else 0)
        if len(lab) <= 2 and not why_anc:
            continue  # a short generic label («ایران و عراق», «۱۳۴۷») needs support from its branch
        why = []
        if in_title == 1:
            why.append('همهٔ واژه‌های این مورد در عنوان هست')
        elif cover == 1:
            why.append('همهٔ واژه‌ها در عنوان یا دستهٔ قدیم یا منوی قدیم هست')
        else:
            why.append('بیشتر واژه‌ها هم‌خوان است')
        if why_anc:
            why.append('با شاخهٔ «' + why_anc[0] + '» هم‌خوان است')
        if c['menu']:
            why.append('در منوی قدیم جوملا: ' + c['menu'][0])
        out.append((round(score, 2), c, '؛ '.join(why)))
    out.sort(key=lambda x: (-x[0], -x[1]['hits']))
    res = []
    for s, c, why in out[:3]:
        r = {'score': s, 'why': why, 'title': c['title'], 'level': 'strong' if s >= 19 else 'medium' if s >= 15 else 'weak'}
        if c['type'] == 'post':
            r['joomla'] = c['joomla']
        else:
            r['cat'] = c['slug']
        res.append(r)
    return res


def norm(s):
    return re.sub(r'[‌\s()«»"\'.،,:؛\[\]]+', '', str(s).translate(FA).replace('ي', 'ی').replace('ك', 'ک')).lower()


titles = collections.Counter(norm(a['title']) for a in arts)
result, stats = {}, collections.Counter()


def walk(nodes, path):
    for n in nodes:
        label = n[0]
        kids = n[1] if len(n) > 1 and isinstance(n[1], list) else []
        p = path + [label]
        certain = (titles.get(norm(label)) == 1) or (len(path) == 0)
        if not certain:
            s = suggest(label, path)
            stats['with' if s else 'none'] += 1
            if s:
                result[' › '.join(p)] = s
        else:
            stats['certain'] += 1
        walk(kids, p)


walk(tree, [])
json.dump(result, open(THEME / 'archive-tree-suggest.json', 'w', encoding='utf-8'), ensure_ascii=False, indent=0)
print(dict(stats))
