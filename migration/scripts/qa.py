"""Strict, read-only QA of the local WordPress import against migration/export/articles.json.

Usage: python -I -X utf8 migration/scripts/qa.py
Needs the Playground site on http://127.0.0.1:9400 (auto-login). Only sends GET requests.
Writes migration/qa-results.json. Nothing is deleted or changed by this script: suspicious
posts are only reported, with their origin, for a human decision.
"""
import json, re, os, sys, time, html, collections, urllib.request, urllib.parse, http.cookiejar
from datetime import datetime, timedelta
from html.parser import HTMLParser

B = 'http://127.0.0.1:9400'
ROOT = 'homedir/public_html'
EXPECT_PUBLISHED, EXPECT_DRAFTS = 1075, 18
TEHRAN = timedelta(hours=3, minutes=30)
ARCHIVE_CATS = (78, 100, 82, 9, 99)          # Joomla category ids merged into «آرشیو» (see make_wxr.py)
FA_DIGITS = str.maketrans('0123456789', '۰۱۲۳۴۵۶۷۸۹')
jar = http.cookiejar.CookieJar()

FINAL, PARTIAL = 'migration/qa-results.json', 'migration/qa-results.partial.json'
T0 = time.time()
RUN = {'started': time.strftime('%Y-%m-%d %H:%M:%S'), 'complete': False, 'sections_done': []}
SECTION = ['startup']
request_errors = []            # every request that failed or timed out: section, url, error


def log(msg):
    el = int(time.time() - T0)
    print(f"[{time.strftime('%H:%M:%S')}] +{el // 60:02d}:{el % 60:02d}  {msg}", flush=True)


def write_atomic(path, obj):
    tmp = path + '.tmp'
    with open(tmp, 'w', encoding='utf-8') as f:
        json.dump(obj, f, ensure_ascii=False, indent=1)
        f.flush(); os.fsync(f.fileno())
    os.replace(tmp, path)


def section(name):
    """Marks the end of the previous section (partial results saved atomically) and the start of the next."""
    if SECTION[0] != 'startup':
        RUN['sections_done'].append({'section': SECTION[0], 'finished': time.strftime('%H:%M:%S'), 'elapsed_sec': int(time.time() - T0)})
        if 'res' in globals():
            write_atomic(PARTIAL, {'run': RUN, 'request_errors': request_errors, **res})
        log(f'done   {SECTION[0]}')
    SECTION[0] = name
    log(f'start  {name}')


class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, *a, **k):
        return None


follow = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(jar))
noredir = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(jar), NoRedirect)


def get(url, opener=follow, headers=None):
    req = urllib.request.Request(url if url.startswith('http') else B + url, headers=headers or {})
    try:
        r = opener.open(req, timeout=180)
        return r.status, r.headers, r.read().decode('utf-8', 'replace')
    except urllib.error.HTTPError as e:
        return e.code, e.headers, e.read().decode('utf-8', 'replace')
    except Exception as e:                                  # timeout, connection reset, ...
        request_errors.append({'section': SECTION[0], 'url': req.full_url, 'error': f'{type(e).__name__}: {e}'})
        log(f'REQUEST FAILED in {SECTION[0]}: {req.full_url} -> {type(e).__name__}: {e}')
        return 0, {}, ''


def quote_path(p):
    """Percent-encode a path/query that may contain raw Persian characters or spaces."""
    return urllib.parse.quote(urllib.parse.unquote(p), safe="/?&=:%#+,;@()!*'~")


class Tags(HTMLParser):
    """Collects every <img> (src, alt) and <a> (href) — a real parser, so attribute order,
    quoting style, line breaks and '>' inside attribute values cannot hide a tag."""
    def __init__(self):
        super().__init__(convert_charrefs=True)
        self.imgs, self.links = [], []

    def handle_starttag(self, tag, attrs):
        d = dict(attrs)
        if tag == 'img':
            self.imgs.append((d.get('src') or '', d.get('alt')))
        elif tag == 'a' and d.get('href'):
            self.links.append(d['href'])
    handle_startendtag = handle_starttag


def tags_of(h):
    t = Tags(); t.feed(h or ''); t.close()
    return t


section('0_login')
get('/?s=qa')                                              # establishes the auto-login cookie
nonce = get('/wp-admin/admin-ajax.php?action=rest-nonce')[2].strip()
H = {'X-WP-Nonce': nonce}
POST1_AT_START = get('/wp-json/wp/v2/posts/1?context=edit', headers=H)[0]   # 404 = default "Hello world!" post is gone
log(f'default WordPress post id=1 returns HTTP {POST1_AT_START} (404 means it has been deleted)')


def all_posts(status):
    out, page = [], 1
    while True:
        s, h, body = get(f'/wp-json/wp/v2/posts?status={status}&per_page=100&page={page}&context=edit'
                         '&_fields=id,title,content,link,categories,date,status,slug', headers=H)
        if s != 200:
            break
        out += json.loads(body)
        if page >= int(h.get('X-WP-TotalPages', 1)):
            break
        page += 1
    return out


norm = lambda s: re.sub(r'\s+', ' ', html.unescape(s or '')).strip()
strip = lambda h: re.sub(r'\s+', '', html.unescape(re.sub(r'<[^>]+>', '', h or '')))
plain = lambda h: norm(re.sub(r'<[^>]+>', ' ', h or ''))

section('0_fetch_posts')
res = collections.OrderedDict()
errors = []                                                 # human-readable summary of real failures
src = json.load(open('migration/export/articles.json', encoding='utf-8'))
pub, drafts = all_posts('publish'), all_posts('draft')
wp_all = pub + drafts

section('1_counts')
# ---------------------------------------------------------------- 1. counts
others = {st: len(all_posts(st)) for st in ('pending', 'private', 'future', 'trash')}
pages = int(get('/wp-json/wp/v2/pages?per_page=1&status=any', headers=H)[1].get('X-WP-Total', 0))
res['1_counts'] = {
    'published': len(pub), 'expected_published': EXPECT_PUBLISHED, 'published_ok': len(pub) == EXPECT_PUBLISHED,
    'drafts': len(drafts), 'expected_drafts': EXPECT_DRAFTS, 'drafts_ok': len(drafts) == EXPECT_DRAFTS,
    'total': len(wp_all), 'expected_total': EXPECT_PUBLISHED + EXPECT_DRAFTS,
    'export_published': sum(a['status'] == 'publish' for a in src), 'export_drafts': sum(a['status'] != 'publish' for a in src),
    'other_statuses': others, 'pages': pages,
}
if len(pub) != EXPECT_PUBLISHED: errors.append(f'published count {len(pub)} != {EXPECT_PUBLISHED}')
if len(drafts) != EXPECT_DRAFTS: errors.append(f'draft count {len(drafts)} != {EXPECT_DRAFTS}')
if any(others.values()) or pages: errors.append(f'unexpected extra content: {others}, pages={pages}')

section('1b_exact_match')
# ------------------------------------------- exact matching: normalised title + full local datetime
def src_key(a):
    local = datetime.strptime(a['created'], '%Y-%m-%d %H:%M:%S') + TEHRAN
    return norm(a['title']), local.strftime('%Y-%m-%dT%H:%M:%S')

wp_key = lambda p: (norm(p['title']['raw']), p['date'])
src_by, wp_by = collections.defaultdict(list), collections.defaultdict(list)
for a in src: src_by[src_key(a)].append(a)
for p in wp_all: wp_by[wp_key(p)].append(p)
pairs, unmatched_src, unmatched_wp, ambiguous = [], [], [], []
for k, sa in src_by.items():
    wa = wp_by.get(k, [])
    if len(sa) == 1 and len(wa) == 1:
        pairs.append((sa[0], wa[0]))
    elif len(sa) == len(wa) and sa:                        # identical title AND timestamp: pair by text length
        sa2 = sorted(sa, key=lambda a: len(strip(a['intro_html'] + a['full_html'])))
        wa2 = sorted(wa, key=lambda p: len(strip(p['content']['raw'])))
        pairs += list(zip(sa2, wa2)); ambiguous.append({'title': k[0], 'date': k[1], 'n': len(sa)})
    else:
        unmatched_src += [{'joomla_id': a['id'], 'title': k[0], 'date': k[1]} for a in sa[len(wa):]]
for k, wa in wp_by.items():
    extra = len(wa) - len(src_by.get(k, []))
    if extra > 0:
        unmatched_wp += [{'wp_id': p['id'], 'title': k[0], 'date': k[1]} for p in wa[-extra:]]
status_wrong = [{'joomla_id': a['id'], 'export': a['status'], 'wp': p['status']} for a, p in pairs
                if ('publish' if a['status'] == 'publish' else 'draft') != p['status']]
text_wrong = [{'joomla_id': a['id'], 'wp_id': p['id'], 'title': norm(a['title']),
               'export_chars': len(strip(a['intro_html'] + a['full_html'])), 'wp_chars': len(strip(p['content']['raw']))}
              for a, p in pairs if strip(a['intro_html'] + a['full_html']) != strip(p['content']['raw'])]
res['1b_exact_match'] = {'key': 'normalised title + local datetime (exact)', 'paired': len(pairs),
                         'same_key_groups_paired_by_text_length': ambiguous,
                         'export_articles_missing_in_wp': unmatched_src, 'wp_posts_not_in_export': unmatched_wp,
                         'status_mismatches': status_wrong, 'text_mismatches': text_wrong}
for name, lst in (('missing in WP', unmatched_src), ('WP posts not in export', unmatched_wp),
                  ('status mismatches', status_wrong), ('text mismatches', text_wrong)):
    if lst: errors.append(f'{len(lst)} {name}')
jid = {p['id']: a for a, p in pairs}                        # wp id -> export article (origin)

section('2_possible_demo')
# ------------------------------------------- 2. possible demo content — REPORT ONLY, never auto-removed
DEMO = re.compile(r'lorem|ipsum|جوملا|joomla|\bK2\b|hello world|sample page|wordpress|وردپرس|typography|تايپوگرافي|ماژول|module position', re.I)
flagged = []
for p in wp_all:
    title, body = norm(p['title']['raw']), plain(p['content']['raw'])
    hits = sorted({m.group(0).lower() for m in DEMO.finditer(title + ' ' + body)})
    if not hits:
        continue
    a = jid.get(p['id'])
    m = DEMO.search(title + ' ' + body)
    full = title + ' ' + body
    flagged.append({'wp_id': p['id'], 'title': title, 'matched_words': hits,
                    'context': full[max(0, m.start() - 80): m.end() + 80],
                    'origin': {'joomla_id': a['id'], 'created': a['created'], 'joomla_category': a['category']['title'], 'hits': a['hits']} if a else None,
                    'chars': len(body), 'persian_chars': len(re.findall('[؀-ۿ]', body)), 'images': len(tags_of(p['content']['raw']).imgs),
                    'decision': 'needs human review'})
res['2_possible_demo_REVIEW_ONLY'] = flagged
default_posts = [p['id'] for p in wp_all if p['id'] not in jid]
res['2b_posts_without_joomla_origin'] = default_posts
if default_posts: errors.append(f'{len(default_posts)} posts have no Joomla origin (default WordPress content?)')

section('3_hello')
# ------------------------------------------- 3. "Hello" search results, one by one — REPORT ONLY
res['3_hello_REVIEW_ONLY'] = []
for p in json.loads(get('/wp-json/wp/v2/posts?search=Hello&per_page=50&context=edit&_fields=id,title,content,date', headers=H)[2]):
    title, body = norm(p['title']['raw']), plain(p['content']['raw'])
    full = title + ' ' + body
    a = jid.get(p['id'])
    res['3_hello_REVIEW_ONLY'].append({
        'wp_id': p['id'], 'title': title, 'date': p['date'],
        'contexts': [full[max(0, m.start() - 90): m.end() + 90] for m in re.finditer('hello', full, re.I)][:4],
        'origin': {'joomla_id': a['id'], 'created': a['created'], 'joomla_category': a['category']['title'], 'hits': a['hits']} if a else None,
        'chars': len(body), 'persian_chars': len(re.findall('[؀-ۿ]', body)), 'images': len(tags_of(p['content']['raw']).imgs)})

section('4_categories')
# ---------------------------------------------------------------- 4. categories
cats = json.loads(get('/wp-json/wp/v2/categories?per_page=100&_fields=id,name,slug,count,parent,link')[2])
cid = {c['id']: c for c in cats}
# Expected structure = the approved plan (migration/CATEGORY-APPLY.csv + category-terms.json), since 2026-11-13.
# Runs 1 and 2 used the flat Joomla categories; the checks themselves (counts, assignment, names) are unchanged.
import csv
APPLY = {int(r['joomla_id']): r for r in csv.DictReader(open('migration/CATEGORY-APPLY.csv', encoding='utf-8-sig'))}
TERMS = json.load(open('migration/category-terms.json', encoding='utf-8'))
expected_name = lambda a: APPLY[a['id']]['wp_category_name']
exp = collections.Counter(expected_name(a) for a in src if a['status'] == 'publish')
by_slug = {c['slug']: c for c in cats}
tree_wrong = [{'slug': t['slug'], 'expected_name': t['name'], 'expected_parent': t['parent'],
               'wp_name': by_slug.get(t['slug'], {}).get('name'),
               'wp_parent': cid.get(by_slug.get(t['slug'], {}).get('parent'), {}).get('slug', '') if t['slug'] in by_slug else None}
              for t in TERMS
              if t['slug'] not in by_slug or by_slug[t['slug']]['name'] != t['name']
              or cid.get(by_slug[t['slug']]['parent'], {}).get('slug', '') != t['parent']]
extra_terms = sorted(set(by_slug) - {t['slug'] for t in TERMS})
# club tags
tags = []
page = 1
while True:
    s_, h_, b_ = get(f'/wp-json/wp/v2/tags?per_page=100&page={page}&_fields=id,name,slug,count')
    if s_ != 200: break
    tags += json.loads(b_)
    if page >= int(h_.get('X-WP-TotalPages', 1)): break
    page += 1
tag_name = {t['id']: t['name'] for t in tags}
post_tags = {}
page = 1
while True:
    s_, h_, b_ = get(f'/wp-json/wp/v2/posts?status=publish,draft&per_page=100&page={page}&context=edit&_fields=id,tags', headers=H)
    if s_ != 200: break
    for p_ in json.loads(b_): post_tags[p_['id']] = sorted(tag_name.get(x, '?') for x in p_['tags'])
    if page >= int(h_.get('X-WP-TotalPages', 1)): break
    page += 1
tag_wrong = [{'wp_id': p['id'], 'joomla_id': a['id'], 'title': norm(a['title']), 'wp': post_tags.get(p['id']),
              'expected': sorted(x for x in APPLY[a['id']]['club_tags'].split('|') if x)}
             for a, p in pairs if post_tags.get(p['id']) != sorted(x for x in APPLY[a['id']]['club_tags'].split('|') if x)]
wrong = [{'wp_id': p['id'], 'joomla_id': a['id'], 'title': norm(a['title']), 'wp': [cid[c]['name'] for c in p['categories']], 'expected': expected_name(a)}
         for a, p in pairs if [cid[c]['name'] for c in p['categories']] != [expected_name(a)]]
res['4_categories'] = {
    'total_terms': len(cats), 'with_posts': sum(1 for c in cats if c['count']),
    'wp_published_counts': {c['name']: c['count'] for c in cats}, 'expected_published_counts': dict(exp),
    'counts_match': {c['name']: c['count'] for c in cats if c['count']} == dict(exp),
    'names_with_latin_digits': [c['name'] for c in cats if re.search(r'[0-9]', c['name'])],
    'names_without_persian': [c['name'] for c in cats if not re.search('[؀-ۿ]', c['name'])],
    'wrong_assignments': wrong,
    'tree_expected_terms': len(TERMS), 'tree_mismatches': tree_wrong, 'unexpected_terms': extra_terms,
    'club_tags': {'tags_in_wp': len(tags), 'tag_links_expected': sum(len([x for x in r['club_tags'].split('|') if x]) for r in APPLY.values()),
                  'tag_links_in_wp': sum(len(v) for v in post_tags.values()), 'posts_with_wrong_tags': tag_wrong}}
if not res['4_categories']['counts_match']: errors.append('category counts differ from the approved plan')
if wrong: errors.append(f'{len(wrong)} posts in the wrong category')
if tree_wrong: errors.append(f'{len(tree_wrong)} categories with a wrong name or parent')
if extra_terms: errors.append(f'unexpected categories: {extra_terms}')
if tag_wrong: errors.append(f'{len(tag_wrong)} posts with wrong club tags')

section('6_images')
# ---------------------------------------------------------------- 6. images
known_missing = {'/' + s.lstrip('/') for s in json.load(open('migration/export/missing_images.json', encoding='utf-8'))}
imgs, img_tags, no_src, alts_missing = collections.Counter(), 0, 0, 0
links = collections.Counter()
regex_img_tags = regex_a_tags = parser_a_tags = 0
for p in wp_all:
    c = p['content']['raw']
    t = tags_of(c)
    regex_img_tags += len(re.findall(r'<img\b[^>]*>', c, re.I))            # cross-check of the simple regexes
    regex_a_tags += len(re.findall(r'<a\b[^>]*\bhref\s*=', c, re.I))
    parser_a_tags += len(t.links)
    for s, alt in t.imgs:
        img_tags += 1
        if not s: no_src += 1; continue
        imgs[s] += 1
        if alt is None: alts_missing += 1
    for h in t.links:
        links[h] += 1
local = sorted(s for s in imgs if s.startswith('/'))
on_disk = lambda s: os.path.exists(ROOT + urllib.parse.unquote(s.split('?')[0]))
missing = [s for s in local if not on_disk(s)]
decoded = lambda s: urllib.parse.unquote(s.split('?')[0])   # run 1 compared the %-encoded form: '/images/1000070%2013.jpg' vs known '/images/1000070 13.jpg'
missing_known = sorted(s for s in missing if decoded(s) in known_missing)
missing_new = sorted(s for s in missing if decoded(s) not in known_missing)
present = [s for s in local if on_disk(s)]
sample = present[::max(1, len(present) // 80)][:80]
http_bad = [s for s in sample if get(quote_path(s))[0] != 200]
featured = [(a['id'], v) for a, p in pairs for v in a['images'].values()]
featured_missing = sorted({v for _, v in featured if v.startswith('/') and not on_disk(v)})
res['6_images'] = {
    'img_tags_found_by_parser': img_tags, 'img_tags_found_by_regex': regex_img_tags, 'parser_and_regex_agree': img_tags == regex_img_tags,
    'img_tags_without_src': no_src, 'img_tags_without_alt_attribute': alts_missing,
    'unique_images': len(imgs), 'local': len(local), 'external': sorted(s for s in imgs if not s.startswith('/')),
    'missing_total': len(missing),
    'missing_before_migration_known': len(missing_known), 'known_missing_list_size': len(known_missing),
    'missing_NEW_caused_by_migration': missing_new,
    'http_sample_checked': len(sample), 'http_sample_failed': http_bad,
    'featured_images_in_export': len(featured), 'featured_missing_on_disk': featured_missing,
    'featured_missing_new': [v for v in featured_missing if v not in known_missing]}
if missing_new: errors.append(f'{len(missing_new)} images missing that were NOT missing before the migration')
if http_bad: errors.append(f'{len(http_bad)} existing images fail over HTTP')

section('6b_links')
# ---------------------------------------------------------------- 6b. links
is_internal = lambda h: h.startswith('/') or h.startswith('index.php') or re.match(r'https?://(www\.)?takhtejamshidcup\.(com|net)', h)
groups = {'internal_ok': [], 'internal_redirected': [], 'internal_broken': [], 'external': [], 'other': []}
for h, n in sorted(links.items()):
    if is_internal(h):
        path = re.sub(r'^https?://(www\.)?takhtejamshidcup\.(com|net)', '', h) or '/'
        path = path if path.startswith('/') else '/' + path
        s1, hd, _ = get(quote_path(path), noredir)
        loc = urllib.parse.unquote(hd.get('Location', '') or '')
        final = get(quote_path(path))[0]
        row = {'href': h, 'uses': n, 'status': s1, 'location': loc, 'final_status': final}
        if s1 == 200: groups['internal_ok'].append(row)
        elif s1 in (301, 302) and final == 200: groups['internal_redirected'].append(row)
        else: groups['internal_broken'].append(row)
    elif h.startswith('http'):
        groups['external'].append({'href': h, 'uses': n})
    else:
        groups['other'].append({'href': h, 'uses': n})   # mailto:, #anchors, javascript:, ...
res['6b_links'] = {
    'a_tags_found_by_parser': parser_a_tags, 'a_tags_found_by_regex': regex_a_tags, 'parser_and_regex_agree': parser_a_tags == regex_a_tags,
    'unique_links': len(links),
    'summary': {k: len(v) for k, v in groups.items()},
    'internal_ok': groups['internal_ok'], 'internal_redirected': groups['internal_redirected'], 'internal_broken': groups['internal_broken'],
    'external_hosts': collections.Counter(urllib.parse.urlparse(r['href']).netloc for r in groups['external']).most_common(),
    'external_not_checked': 'external sites are not requested by this script', 'other': groups['other']}
if groups['internal_broken']: errors.append(f"{len(groups['internal_broken'])} broken internal links")

section('7_persian_text')
# ---------------------------------------------------------------- 7. Persian text
moj = [{'wp_id': p['id'], 'title': norm(p['title']['raw'])} for p in wp_all
       if re.search('[ØÙÚÛ][\x80-\xbf]|�', p['title']['raw'] + p['content']['raw'])]
res['7_persian_text'] = {'posts_with_mojibake_or_replacement_char': moj,
                         'titles_with_persian': sum(1 for p in wp_all if re.search('[؀-ۿ]', p['title']['raw'])),
                         'titles_latin_only': [norm(p['title']['raw']) for p in wp_all if not re.search('[؀-ۿ]', p['title']['raw'])]}
if moj: errors.append(f'{len(moj)} posts with broken encoding')

section('8a_article_redirects')
# ---------------------------------------------------------------- 8. redirects (three separate groups)
ERR = re.compile(r'<b>(Fatal error|Warning|Notice|Deprecated|Parse error)</b>|There has been a critical error|خطای مهمی')
loose = lambda s: re.sub(r'[‘’“”"\'′″–—….\-\s]', '', html.unescape(s))
wp_link = {p['id']: urllib.parse.unquote(p['link']) for p in wp_all}

# 8a. every published article → 301 to its own post; every draft → must NOT expose the draft
a_fail, d_fail, php_err, tested = [], [], [], 0
for n_done, (a, p) in enumerate(pairs, 1):
    if n_done % 100 == 0:
        log(f'       8a progress: {n_done}/{len(pairs)} articles, last joomla_id={a["id"]}, failures so far={len(a_fail)}')
    if a['status'] != 'publish':
        s, hd, _ = get(f"/index.php?option=com_content&view=article&id={a['id']}", noredir)
        loc = urllib.parse.unquote(hd.get('Location', '') or '')
        if not (s == 301 and loc.rstrip('/') == B):
            d_fail.append({'joomla_id': a['id'], 'status': s, 'location': loc})
        continue
    s, hd, _ = get(f"/index.php?option=com_content&view=article&id={a['id']}&catid={a['category']['id']}&Itemid=101", noredir)
    loc = urllib.parse.unquote(hd.get('Location', '') or '')
    tested += 1
    if s != 301 or loc != wp_link[p['id']]:
        a_fail.append({'joomla_id': a['id'], 'status': s, 'location': loc, 'expected': wp_link[p['id']]}); continue
    s2, _, body = get(quote_path(loc.replace(B, '')))
    h1 = re.search(r'<h1[^>]*>(.*?)</h1>', body, re.S)
    got = norm(re.sub(r'<[^>]+>', '', h1.group(1))) if h1 else ''
    if s2 != 200 or loose(got) != loose(norm(a['title'])):
        a_fail.append({'joomla_id': a['id'], 'destination_status': s2, 'expected_h1': norm(a['title']), 'got_h1': got})
    if ERR.search(body):
        php_err.append(loc)
section('8b_category_redirects')
# 8b. old categories → 301 to the matching WordPress category
c_fail, c_rows = [], []
cat_link = {c['name']: None for c in cats}
for c in json.loads(get('/wp-json/wp/v2/categories?per_page=100&_fields=name,link')[2]):
    cat_link[c['name']] = urllib.parse.unquote(c['link'])
J2NAME = {j: t['name'] for t in TERMS for j in t['joomla_cat_ids']}
for j_cat in sorted(J2NAME):
    name = J2NAME[j_cat]
    s, hd, _ = get(f'/index.php?option=com_content&view=category&id={j_cat}&Itemid=101', noredir)
    loc = urllib.parse.unquote(hd.get('Location', '') or '')
    final = get(quote_path(loc.replace(B, '')))[0] if loc else None
    row = {'joomla_cat_id': j_cat, 'expected_category': name, 'status': s, 'location': loc, 'expected_location': cat_link.get(name), 'final_status': final}
    c_rows.append(row)
    if s != 301 or loc != cat_link.get(name) or final != 200:
        c_fail.append(row)
section('8c_k2_urls')
# 8c. K2 (template demo + injected spam) → 410 Gone
k2 = json.load(open('migration/data/k2_items.json', encoding='utf-8'))
k_fail = []
k_urls = [f"/index.php?option=com_k2&view=item&id={i['id']}" for i in k2] + \
         [f"/index.php?option=com_k2&view=item&id={k2[0]['id']}:{k2[0]['alias']}&Itemid=435",
          '/index.php?option=com_k2&view=itemlist&layout=category&task=category&id=1', '/index.php?option=com_k2&view=itemlist&task=user&id=42']
for u in k_urls:
    s = get(quote_path(u), noredir)[0]
    if s != 410:
        k_fail.append({'url': u, 'status': s})
section('8d_misc_redirects')
# 8d. everything else Joomla-shaped
misc = []
for u, want in (('/index.php?option=com_content&view=article&id=999999', 301), ('/index.php?Itemid=435', 301),
                ('/index.php?option=com_search&searchword=' + urllib.parse.quote('دهداری'), 301),
                ('/index.php?option=com_users&view=login', 301), ('/index.php', 301), ('/', 200)):
    s, hd, _ = get(u, noredir)
    misc.append({'url': urllib.parse.unquote(u), 'status': s, 'expected': want, 'ok': s == want, 'location': urllib.parse.unquote(hd.get('Location', '') or '')})
res['8_redirects'] = {
    'articles': {'published_tested': tested, 'expected_status': 301, 'failures': a_fail},
    'draft_articles_do_not_leak': {'tested': sum(1 for a, _ in pairs if a['status'] != 'publish'), 'failures': d_fail},
    'categories': {'tested': len(c_rows), 'expected_status': 301, 'failures': c_fail, 'rows': c_rows},
    'k2': {'tested': len(k_urls), 'expected_status': 410, 'failures': k_fail},
    'misc': misc}
for name, lst in (('article redirects', a_fail), ('draft leaks', d_fail), ('category redirects', c_fail), ('K2 urls not 410', k_fail)):
    if lst: errors.append(f'{len(lst)} failed: {name}')
if not all(m['ok'] for m in misc): errors.append('misc redirect check failed')

section('9_php_and_templates')
# ---------------------------------------------------------------- 9. PHP errors / templates
tpl = []
some_cat = next(c for c in cats if c['count'] and c['parent'])            # a child category
parent_cat = cid[some_cat['parent']]
for label, u in (('home', '/'), ('category (child)', some_cat['link'].replace(B, '')), ('category (parent)', parent_cat['link'].replace(B, '')),
                 ('category page 2', '/category/archive/page/2/'), ('tag', (tags[0]['slug'] and f"/tag/{tags[0]['slug']}/") if tags else '/'),
                 ('search', '/?s=' + urllib.parse.quote('پرسپولیس')), ('search no results', '/?s=zzzzqqq'),
                 ('404', '/this-page-does-not-exist/'), ('feed', '/feed/'), ('date archive', '/2020/11/')):
    s, _, body = get(u)
    tpl.append({'template': label, 'url': urllib.parse.unquote(u), 'status': s, 'php_error': bool(ERR.search(body)),
                'has_footer': '</html>' in body or label == 'feed', 'bytes': len(body)})
res['9_php_and_templates'] = {'templates': tpl, 'article_pages_rendered': tested, 'article_pages_with_php_errors': php_err}
if php_err or any(t['php_error'] or not t['has_footer'] for t in tpl): errors.append('PHP errors or truncated templates')

section('summary')
if request_errors: errors.append(f'{len(request_errors)} requests failed or timed out (see request_errors)')
res['request_errors'] = request_errors
res['summary'] = {'errors': errors, 'passed': not errors,
                  'needs_human_review': {'possible_demo_posts': len(flagged), 'hello_results': len(res['3_hello_REVIEW_ONLY'])}}
RUN['sections_done'].append({'section': 'summary', 'finished': time.strftime('%H:%M:%S'), 'elapsed_sec': int(time.time() - T0)})
RUN['complete'] = True
RUN['finished'] = time.strftime('%Y-%m-%d %H:%M:%S')
RUN['default_post_1_status_at_start'] = POST1_AT_START
write_atomic(PARTIAL, {'run': RUN, **res})
write_atomic(FINAL, {'run': RUN, **res})
log('RUN COMPLETE — final report written to ' + FINAL)
for k, v in res.items():
    s = json.dumps(v, ensure_ascii=False)
    print(k, '=>', s if len(s) < 1200 else s[:1200] + ' …')
