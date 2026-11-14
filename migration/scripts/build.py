"""Build a clean, CMS-neutral export + old-URL map from the extracted JSON."""
import json, re, os, collections, csv, hashlib

D = 'migration/data'; OUT = 'migration/export'; ROOT = 'homedir/public_html'
os.makedirs(OUT, exist_ok=True)
L = lambda n: json.load(open(f'{D}/{n}.json', encoding='utf-8'))
content, cats, k2, k2c, menu = L('content'), L('categories'), L('k2_items'), L('k2_categories'), L('menu')
cat = {c['id']: c for c in cats}

def fix_mojibake(s):
    """Repair UTF-8 text that was double-encoded as latin-1/cp1252 (seen in alt attributes)."""
    def rep(m):
        t = m.group(0)
        try:
            b = b''.join(bytes([ord(ch)]) if ord(ch) < 256 else ch.encode('cp1252') for ch in t)
            return b.decode('utf-8')
        except (UnicodeEncodeError, UnicodeDecodeError):
            return t
    W = '\x80-\xffŒœŠšŸŽžƒˆ˜–—‘-„†-•…‰‹›€™'
    if not s: return s
    for _ in range(3):  # some text was encoded twice
        t = re.sub(f'[{W}]{{2,}}', rep, s)
        if t == s: break
        s = t
    return s

def jalali_to_gregorian(jy, jm, jd):
    jy += 1595
    days = -355668 + 365 * jy + (jy // 33) * 8 + ((jy % 33) + 3) // 4 + jd + ((jm - 1) * 31 if jm < 7 else (jm - 7) * 30 + 186)
    gy = 400 * (days // 146097); days %= 146097
    if days > 36524:
        days -= 1; gy += 100 * (days // 36524); days %= 36524
        if days >= 365: days += 1
    gy += 4 * (days // 1461); days %= 1461
    if days > 365: gy += (days - 1) // 365; days = (days - 1) % 365
    gd = days + 1
    ml = [0, 31, 29 if (gy % 4 == 0 and gy % 100 != 0) or gy % 400 == 0 else 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31]
    gm = 1
    while gm <= 12 and gd > ml[gm]: gd -= ml[gm]; gm += 1
    return gy, gm, gd

def fix_date(d, fallback):
    """Return (date, note). Editors sometimes typed Jalali (13xx/14xx) dates into Gregorian fields."""
    if not d or d.startswith('0000'): return fallback, 'missing'
    y = int(d[:4])
    if 2000 <= y <= 2030: return d, None
    if 1380 <= y <= 1410:
        gy, gm, gd = jalali_to_gregorian(y, int(d[5:7]), int(d[8:10]))
        return f'{gy:04d}-{gm:02d}-{gd:02d}{d[10:]}', 'converted_from_jalali'
    return fallback, f'invalid_original:{d}'

def norm_img(src):
    s = re.sub(r'^https?://(www\.)?takhtejamshidcup\.(com|net)/', '/', src.strip())
    if not s.startswith(('http', '/', 'data:')): s = '/' + s
    return s

def html_fix(h):
    h = fix_mojibake(h or '')
    return re.sub(r'(<img[^>]+src=["\'])([^"\']+)', lambda m: m.group(1) + norm_img(m.group(2)), h, flags=re.I)

def is_sample(cid):
    p = cat.get(cid, {}).get('path') or ''
    return p.startswith('sample-data') or p in ('joomla', 'blog', 'main-cat/blog', 'main-cat-fa/joomblog')

# Template demo pages found by reviewing English titles (module positions, typography, ...)
TEMPLATE_DEMO_IDS = {49, 67, 73, 76, 77, 84, 95, 96,
                     85, 92, 93, 94,  # Persian template demo pages (about K2, typography, responsive, other pages)
                     153, 154, 155}   # empty menu stubs whose body is only their own title
# K2 holds only template demo (Lorem ipsum) and injected spam pages: kept in data/k2_items.json, not exported.
INCLUDE_K2 = False
items, skipped = [], collections.Counter()
for a in content:
    if a['state'] == -2: skipped['trashed'] += 1; continue
    if is_sample(a['catid']) or a['id'] in TEMPLATE_DEMO_IDS: skipped['joomla_sample_data'] += 1; continue
    imgs = {}
    try: imgs = {k: norm_img(v) for k, v in json.loads(a['images'] or '{}').items() if k in ('image_intro', 'image_fulltext') and v}
    except ValueError: pass
    c = cat.get(a['catid'], {})
    items.append({
        'source': 'joomla', 'id': a['id'], 'title': (a['title'] or '').strip(), 'alias': a['alias'],
        'status': {1: 'publish', 0: 'draft', 2: 'archived'}[a['state']],
        'category': {'id': c.get('id'), 'title': c.get('title'), 'path': c.get('path')},
        'intro_html': html_fix(a['introtext']), 'full_html': html_fix(a['fulltext']),
        'created': a['created'], 'modified': a['modified'], 'publish_up': a['publish_up'],
        'author_alias': a['created_by_alias'], 'hits': a['hits'], 'featured': a['featured'],
        'meta_description': a['metadesc'], 'meta_keywords': a['metakey'], 'images': imgs,
        'old_urls': [f"/index.php?option=com_content&view=article&id={a['id']}",
                     f"/index.php?option=com_content&view=article&id={a['id']}&catid={a['catid']}"],
    })
for a in (k2 if INCLUDE_K2 else []):
    h =hashlib.md5(('Image' + str(a['id'])).encode()).hexdigest()
    main = f'/media/k2/items/src/{h}.jpg' if os.path.exists(f'{ROOT}/media/k2/items/src/{h}.jpg') else None
    kc = next((c for c in k2c if c['id'] == a['catid']), {})
    items.append({
        'source': 'k2', 'id': a['id'], 'title': (a['title'] or '').strip(), 'alias': a['alias'],
        'status': 'publish', 'category': {'id': kc.get('id'), 'title': kc.get('name'), 'path': 'k2/' + (kc.get('alias') or '')},
        'intro_html': html_fix(a['introtext']), 'full_html': html_fix(a['fulltext']),
        'created': a['created'], 'modified': a['modified'], 'publish_up': a['publish_up'],
        'author_alias': a['created_by_alias'], 'hits': a['hits'], 'featured': a['featured'],
        'meta_description': a['metadesc'], 'meta_keywords': a['metakey'],
        'images': {'image_fulltext': main} if main else {},
        'old_urls': [f"/index.php?option=com_k2&view=item&id={a['id']}"],
    })

date_notes = collections.Counter(); prev = {}
for it in items:
    mod = it['modified'] if it['modified'] and it['modified'][:2] == '20' else None
    fb = mod or prev.get(it['source'])
    for k in ('created', 'publish_up'):
        orig = it[k]; it[k], note = fix_date(orig, fb)
        if note and k == 'created':
            date_notes[note.split(':')[0]] += 1; it['date_note'] = note; it['original_created'] = orig
    prev[it['source']] = it['created']

json.dump(items, open(f'{OUT}/articles.json', 'w', encoding='utf-8'), ensure_ascii=False, indent=1)
json.dump(cats, open(f'{OUT}/categories.json', 'w', encoding='utf-8'), ensure_ascii=False, indent=1)
json.dump([m for m in menu if m['client_id'] == 0 and m['published'] == 1], open(f'{OUT}/menu.json', 'w', encoding='utf-8'), ensure_ascii=False, indent=1)

with open(f'{OUT}/url_map.csv', 'w', newline='', encoding='utf-8-sig') as f:
    w = csv.writer(f); w.writerow(['source', 'id', 'title', 'old_url', 'new_url'])
    for it in items:
        for u in it['old_urls']: w.writerow([it['source'], it['id'], it['title'], u, ''])
    for m in menu:
        if m['client_id'] == 0 and m['published'] == 1 and m['link']:
            w.writerow(['menu', m['id'], m['title'], '/' + m['link'] + f"&Itemid={m['id']}", ''])

# Verification
remaining = [a for a in content if a['state'] != -2 and not is_sample(a['catid']) and a['id'] not in TEMPLATE_DEMO_IDS]
left = sum(1 for it in items if re.search('[ØÙ][\x80-\xbf]', it['title'] + it['intro_html'] + it['full_html']))
print('joomla articles exported:', len(remaining), '| k2 exported:', len(k2) if INCLUDE_K2 else 0, '| total:', len(items))
print('skipped:', dict(skipped))
print('status:', collections.Counter(i['status'] for i in items))
print('mojibake remaining in items:', left)
print('date fixes:', dict(date_notes))
print('empty bodies:', sum(1 for i in items if not (i['intro_html'] + i['full_html']).strip()))
print('by year:', sorted(collections.Counter((i['created'] or '')[:4] for i in items).items()))
