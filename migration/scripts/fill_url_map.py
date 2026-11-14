"""Fill the `new_url` column of export/url_map.csv by asking the running site where each old URL goes.

Usage:  python -I -X utf8 migration/scripts/fill_url_map.py
Needs the Playground site on http://127.0.0.1:9400. Only sends GET requests, never follows redirects.
Writes: migration/export/url_map.csv (same rows, `new_url` as a site-relative path).

Article rows: one request per Joomla article id (the redirect ignores `catid`/`Itemid`). An id that
redirects to the home page is a draft: it has no public URL, so `new_url` stays empty.
Menu rows (`id` is a menu Itemid): the row's own old URL is requested; K2 links are marked gone (410).
"""
import collections, csv, http.cookiejar, urllib.request, urllib.error, urllib.parse

BASE = 'http://127.0.0.1:9400'
PATH = 'migration/export/url_map.csv'


class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, *a, **k):
        return None


jar = http.cookiejar.CookieJar()
urllib.request.build_opener(urllib.request.HTTPCookieProcessor(jar)).open(BASE + '/?s=qa', timeout=300)   # Playground auto-login
opener = urllib.request.build_opener(NoRedirect, urllib.request.HTTPCookieProcessor(jar))


def target(old):
    try:
        opener.open(BASE + urllib.parse.quote(old, safe='/?&=:%+,;@~!*()'), timeout=120)   # some menu links hold spaces
    except urllib.error.HTTPError as e:
        if e.code == 301:
            loc = e.headers['Location']
            return loc[len(BASE):] if loc.startswith(BASE) else loc
        raise
    raise RuntimeError(f'no redirect for {old}')


rows = list(csv.DictReader(open(PATH, encoding='utf-8-sig')))
by_id, drafts, menu = {}, [], collections.Counter()
for r in rows:
    if r['source'] == 'menu':               # old menu links: record whatever the site answers
        if r['old_url'].startswith('/index.php'):
            try:
                r['new_url'] = urllib.parse.unquote(target(r['old_url']))
            except urllib.error.HTTPError as e:
                r['new_url'] = f'({e.code} gone)' if e.code == 410 else ''
            except RuntimeError:
                r['new_url'] = ''
        menu['filled' if r['new_url'] else 'left empty (not a site URL)'] += 1
        continue
    if r['id'] not in by_id:
        t = target(f"/index.php?option=com_content&view=article&id={r['id']}")
        by_id[r['id']] = '' if t in ('/', '') else urllib.parse.unquote(t)
        if not by_id[r['id']]: drafts.append(r['id'])
        if len(by_id) % 100 == 0: print(len(by_id), 'ids done', flush=True)
    r['new_url'] = by_id[r['id']]
urls = [u for u in by_id.values() if u]
assert len(urls) == len(set(urls)), 'two articles share a new URL'
with open(PATH, 'w', newline='', encoding='utf-8-sig') as f:
    w = csv.DictWriter(f, fieldnames=list(rows[0])); w.writeheader(); w.writerows(rows)
print(f'article ids: {len(by_id)} | with new URL: {len(urls)} | no public URL (drafts): {len(drafts)} {sorted(map(int, drafts))}')
print('menu rows:', dict(menu))
