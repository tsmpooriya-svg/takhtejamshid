"""Finds "spaces as columns" runs in every article. Writes candidates.json + candidates.txt (human readable)."""
import json, re, html
posts = json.load(open('all-posts.json', encoding='utf-8'))
GAP = re.compile(r'[  ]{4,}|\t+')
def text(h):
    h = re.sub(r'<br\s*/?>', ' ⏎ ', h)
    return html.unescape(re.sub(r'<[^>]+>', '', h)).replace('​', '')
def kind(t):
    s = t.strip('  ')
    if not s:
        return 'empty'
    if len(s) > 260:
        return 'prose'
    s2 = re.sub(r'^\*[  ]*', '', s)
    parts = [x for x in GAP.split(s2) if x.strip('  ')]
    if len(parts) >= 2:
        return 'tab'
    if GAP.match(t.lstrip('*')) and len(parts) == 1:   # starts with a wide gap: a value continuing the row above
        return 'cont'
    return 'plain'
cands = []
for p in posts:
    blocks = [(m.group(1), text(m.group(2)), m.group(2)) for m in re.finditer(r'<(p|h[1-6]|li)[^>]*>(.*?)</\1>', p['html'], re.S)]
    kinds = [kind(t) for _, t, _ in blocks]
    runs, i = [], 0
    while i < len(blocks):
        if kinds[i] == 'tab':
            j, tabs, last = i, 0, i
            while j < len(blocks) and kinds[j] in ('tab', 'cont', 'empty'):
                if kinds[j] == 'tab':
                    tabs += 1
                if kinds[j] != 'empty':
                    last = j
                if '<img' in blocks[j][2]:
                    break
                j += 1
            if tabs >= 3:
                runs.append((i, last, tabs))
            i = max(j, i + 1)
        else:
            i += 1
    if runs:
        cands.append({'id': p['id'], 'slug': p['slug'], 'link': p['link'], 'title': html.unescape(p['title']), 'runs': [
            {'from': a, 'to': b, 'rows': t, 'lines': [GAP.sub(' ‖ ', blocks[k][1]).strip() for k in range(a, b + 1) if kinds[k] != 'empty']} for a, b, t in runs]})
json.dump(cands, open('candidates.json', 'w', encoding='utf-8'), ensure_ascii=False, indent=1)
with open('candidates.txt', 'w', encoding='utf-8') as f:
    for c in cands:
        f.write(f"\n### {c['id']} {c['title']}  ({sum(r['rows'] for r in c['runs'])} rows in {len(c['runs'])} runs)\n")
        for r in c['runs']:
            f.write(f"  -- run {r['from']}-{r['to']} ({r['rows']} rows)\n")
            for l in r['lines'][:60]:
                f.write('     ' + l[:200] + '\n')
print(len(cands), 'articles;', sum(len(c['runs']) for c in cands), 'runs;', sum(r['rows'] for c in cands for r in c['runs']), 'rows')
