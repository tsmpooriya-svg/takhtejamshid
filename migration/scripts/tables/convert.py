"""Automatic "spaces as columns" → <table> converter for the whole archive (2026-11-23).
Input: all-posts.json (rendered HTML from the live site). Output:
  auto.json    {slug: [{first, last, count, html}]}  — only runs that pass every check
  review.txt   runs set aside, with the reason
  summary.txt  counts
Rules: text is never reworded; cells = the parts between wide gaps (4+ spaces or a Tab); a leading "*" bullet and lone ":"
separators are dropped; a line that starts with a wide gap continues the cell above (<br>); rows in another script
(Persian vs Latin-only) start a new table; 2 columns → label/value card; first row = header only when it has no digit
and later rows do. A run is set aside when: it looks like verse, a cell is very long, the column count is irregular, or
the word check fails (every word of the paragraphs must be in the table, the only extras allowed are none)."""
import json, re, html, collections, sys
sys.stdout.reconfigure(encoding='utf-8')
posts = json.load(open('all-posts.json', encoding='utf-8'))
DONE = {'1973-afc-youth-championship', '1974-asian-games', '1966-asian-games', '1970-asian-games'}
GAP = re.compile(r'[  ]{4,}|\t+')
FA = re.compile(r'[؀-ۿ]')
DIG = re.compile(r'[0-9۰-۹٠-٩]')
norm = lambda s: re.sub(r'[\W_]', '', s)
def text(h):
    h = re.sub(r'<br\s*/?>', '\n', h)
    return html.unescape(re.sub(r'<[^>]+>', '', h)).replace('​', '')
def clean(c):
    c = re.sub(r'[  ]+', ' ', c).strip()
    c = re.sub(r'^:\s*', '', c).strip()
    c = re.sub(r'\s*:$', '', c).strip()
    return c
def cells(t):
    s = re.sub(r'^[  ]*\*[  ]*', '', t)
    parts = [clean(x) for x in GAP.split(s)]
    return [x for x in parts if x and x != ':']
def kind(t):
    s = t.strip('  \n')
    if not s:
        return 'empty'
    if '\n' in s or len(s) > 260:
        return 'prose'
    c = cells(s)
    if len(c) >= 2:
        return 'tab'
    if GAP.match(t.lstrip('*')) and len(c) == 1:
        return 'cont'
    return 'plain'
def e(s):
    return html.escape(s, quote=False)
def build(rows, cont):
    """rows: list of cell lists (cont rows already merged). Returns html or (None, reason)."""
    pads = [bool(r) and r[0] == '\x00LEFTPAD' for r in rows]
    if all(pads):                      # every row indented: just spacing, not an empty column
        rows = [r[1:] for r in rows]
        pads = [False] * len(rows)
    elif any(pads[1:]):
        return None, 'rows indented differently (columns would shift)'
    n = collections.Counter(len(r) - p for r, p in zip(rows, pads))
    mode = n.most_common(1)[0][0]
    ltr = not any(FA.search(' '.join(r)) for r in rows)
    if mode == 2 or (mode == 3 and all(len(r) <= 3 for r in rows) and sum(1 for r in rows if len(r) == 2) > len(rows) / 2):
        mode = 2
    if mode == 2:
        if any(r and r[0] == '\x00LEFTPAD' for r in rows):
            return None, 'a value row without a label'
        if any(len(r[0]) > 60 for r in rows):
            return None, 'a very long label'
        out = []
        for r in rows:
            if len(r) > 2:
                r = [r[0], ' '.join(r[1:])]
            out.append('<tr><th scope="row">' + e(r[0]) + '</th><td>' + '<br>'.join(e(x) for x in (r[1] if len(r) > 1 else '').split('\n')) + '</td></tr>')
        return '<table class="tg-table tg-spec"' + (' dir="ltr"' if ltr else '') + '><tbody>' + ''.join(out) + '</tbody></table>', None
    rows = [([''] * (mode - len(r) + 1) + r[1:]) if r and r[0] == '\x00LEFTPAD' else r for r in rows]
    n = collections.Counter(len(r) for r in rows)
    if any(len(r) < mode for r in rows):
        return None, f'irregular columns {dict(n)}'
    if any(len(x) > 70 for r in rows for x in r):
        return None, 'a long cell in a grid'
    if any(len(r) > mode for r in rows):
        return None, f'row wider than the table {dict(n)}'
    head = None
    if len(rows) >= 3 and not DIG.search(' '.join(rows[0])) and sum(1 for r in rows[1:] if DIG.search(' '.join(r))) >= (len(rows) - 1) * 0.6 and len(rows[0]) == mode:
        if bool(FA.search(' '.join(rows[0]))) != any(FA.search(' '.join(r)) for r in rows[1:]):
            return None, 'header in another language than the rows'
        head, rows = rows[0], rows[1:]
    elif pads[0]:
        return None, 'an indented first row that is not a header'
    # a cell far longer than the rest of its column = text glued onto the row (a sentence after the table)
    for c in range(mode):
        lens = sorted(len(r[c]) for r in rows)
        med = lens[len(lens) // 2]
        if any(len(r[c]) > max(30, 3 * med) for r in rows):
            return None, 'a cell much longer than its column'
    def row(r, tag='td'):
        r = r + [''] * (mode - len(r))
        return '<tr>' + ''.join(f'<{tag}' + (' class="num"' if tag == 'td' and re.fullmatch(r'[\d۰-۹/.,:+\- ]+', x or '-') and x else '') + '>' + '<br>'.join(e(y) for y in x.split('\n')) + f'</{tag}>' for x in r) + '</tr>'
    out = '<table class="tg-table"' + (' dir="ltr"' if ltr else '') + '>'
    if head:
        out += '<thead>' + row(head, 'th') + '</thead>'
    return out + '<tbody>' + ''.join(row(r) for r in rows) + '</tbody></table>', None
def verse(rows):
    # two Persian halves of similar length, no digits, no ":" label shape → a poem, not a table
    if not all(len(r) == 2 for r in rows):
        return False
    hits = 0
    for a, b in rows:
        if FA.search(a + b) and not DIG.search(a + b) and len(a) > 14 and len(b) > 14 and 0.6 < len(a) / max(1, len(b)) < 1.6:
            hits += 1
    return hits >= len(rows) * 0.6
def words(s):
    return collections.Counter(re.findall(r'\w+', s))

auto, review, stats = {}, [], collections.Counter()
for p in posts:
    if p['slug'] in DONE:
        continue
    blocks = [(text(m.group(2)), m.group(2)) for m in re.finditer(r'<(p|h[1-6]|li)[^>]*>(.*?)</\1>', p['html'], re.S)]
    kinds = [kind(t) for t, _ in blocks]
    i = 0
    while i < len(blocks):
        if kinds[i] != 'tab':
            i += 1
            continue
        j, last, idxs = i, i, []
        while j < len(blocks) and kinds[j] in ('tab', 'cont', 'empty') and '<img' not in blocks[j][1] and '<iframe' not in blocks[j][1]:
            if kinds[j] != 'empty':
                last = j
                idxs.append(j)
            j += 1
        tabs = sum(1 for k in idxs if kinds[k] == 'tab')
        if tabs >= 3:
            stats['runs'] += 1
            # rows, with continuation lines merged into the cell above; split where the script changes
            groups, cur, cur_ltr = [], [], None
            for k in idxs:
                t = blocks[k][0]
                if kinds[k] == 'cont':
                    if cur:
                        cur[-1][-1] += '\n' + clean(t.lstrip('*'))
                    continue
                c = cells(t)
                if GAP.match(re.sub(r'^[  ]*\*', '', t.replace(' ', ' ')[:0] + t)) and len(c) >= 2:
                    c = ['\x00LEFTPAD'] + c
                ltr = not FA.search(t)
                if cur and ltr != cur_ltr and len(cur) >= 2:
                    groups.append(cur)
                    cur = []
                cur.append(c)
                cur_ltr = ltr
            groups.append(cur)
            reason, htmls = None, []
            if any(len(g) < 2 for g in groups):
                reason = 'a group of one row'
            first_cell = (groups[0][0][1] if groups[0][0] and groups[0][0][0] == '\x00LEFTPAD' and len(groups[0][0]) > 1 else (groups[0][0][0] if groups[0][0] else ''))
            mnum = re.match(r'^\s*([0-9۰-۹]+)\s*[)\-–.]', first_cell)
            if not reason and mnum and int(mnum.group(1).translate(str.maketrans('۰۱۲۳۴۵۶۷۸۹', '0123456789'))) > 1:
                reason = 'a numbered list that starts after 1'
            for g in groups:
                if reason:
                    break
                if verse(g):
                    reason = 'looks like verse'
                    break
                if any(len(x) > 140 for r in g for x in r):
                    reason = 'a very long cell'
                    break
                h, why = build(g, None)
                if not h:
                    reason = why
                    break
                htmls.append(h)
            src_text = ' '.join(blocks[k][0] for k in idxs)
            if not reason:
                tw, sw = words(html.unescape(re.sub(r'<[^>]+>', ' ', ''.join(htmls)))), words(src_text)
                if tw != sw:
                    reason = f'word check failed: missing {dict(sw - tw)} extra {dict(tw - sw)}'
            lines = [GAP.sub(' ‖ ', blocks[k][0]).strip() for k in idxs]
            if reason:
                review.append({'id': p['id'], 'title': html.unescape(p['title']), 'link': p['link'], 'why': reason, 'lines': lines})
                stats['review'] += 1
            else:
                html_all = ''.join(htmls)
                # one replacement per run; several tables (script change) are inserted together
                auto.setdefault(p['slug'], []).append({'first': blocks[idxs[0]][0], 'last': blocks[idxs[-1]][0], 'count': len(idxs), 'html': html_all, 'id': p['id'], 'title': html.unescape(p['title']), 'link': p['link'], 'tables': len(htmls)})
                stats['auto'] += 1
                stats['tables'] += len(htmls)
        i = max(j, i + 1)

json.dump(auto, open('auto.json', 'w', encoding='utf-8'), ensure_ascii=False)
with open('review.txt', 'w', encoding='utf-8') as f:
    for r in review:
        f.write(f"\n### {r['id']} {r['title']} — {r['why']}\n{r['link']}\n")
        for l in r['lines'][:30]:
            f.write('    ' + l[:220] + '\n')
why = collections.Counter(re.sub(r' \{.*', '', r['why']).split(':')[0] for r in review)
s = f"articles with auto tables: {len(auto)}; runs auto: {stats['auto']} ({stats['tables']} tables); runs set aside: {stats['review']} in {len(set(r['id'] for r in review))} articles\nreasons: {dict(why)}"
open('summary.txt', 'w', encoding='utf-8').write(s)
print(s)
