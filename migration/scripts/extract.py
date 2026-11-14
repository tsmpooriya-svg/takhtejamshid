"""Extract selected tables from a mysqldump into JSON files."""
import json, re, sys, os

SQL, OUT = sys.argv[1], sys.argv[2]
PREFIX = 'gq5er_'
TABLES = ['content', 'categories', 'k2_items', 'k2_categories', 'menu',
          'contact_details', 'djimageslider', 'weblinks', 'banners', 'tags']
os.makedirs(OUT, exist_ok=True)

ESC = {'0': '\0', 'n': '\n', 'r': '\r', 't': '\t', 'Z': '\x1a', 'b': '\b'}

def parse_values(s, i):
    """Parse '(..),(..);' starting at s[i]; yield lists of values."""
    n = len(s)
    while i < n:
        while i < n and s[i] in ' ,\n\r\t': i += 1
        if i >= n or s[i] == ';': return
        assert s[i] == '(', s[i:i+50]
        i += 1; row = []
        while True:
            while s[i] in ' \n\r\t': i += 1
            c = s[i]
            if c == "'":
                i += 1; buf = []
                while True:
                    j = s.find("'", i); k = s.find('\\', i)
                    if k != -1 and k < j:
                        buf.append(s[i:k]); e = s[k+1]
                        buf.append(ESC.get(e, e)); i = k + 2
                    else:
                        if s[j+1:j+2] == "'":
                            buf.append(s[i:j] + "'"); i = j + 2; continue
                        buf.append(s[i:j]); i = j + 1; break
                row.append(''.join(buf))
            else:
                m = re.compile(r"[^,)]*").match(s, i); tok = m.group(0).strip(); i = m.end()
                if tok == 'NULL': row.append(None)
                else:
                    try: row.append(int(tok))
                    except ValueError:
                        try: row.append(float(tok))
                        except ValueError: row.append(tok)
            while s[i] in ' \n\r\t': i += 1
            if s[i] == ',': i += 1; continue
            assert s[i] == ')'; i += 1; yield row; break

cols, data, cur, buf = {}, {t: [] for t in TABLES}, None, []
with open(SQL, encoding='utf-8', errors='strict') as f:
    create = None
    for line in f:
        if line.startswith('CREATE TABLE `'):
            create = line.split('`')[1]; cols[create] = []; continue
        if create:
            m = re.match(r"\s+`([^`]+)`", line)
            if m: cols[create].append(m.group(1))
            if line.startswith(')'): create = None
            continue
        if cur is None and line.startswith('INSERT INTO `'):
            name = line.split('`')[1]
            if name.startswith(PREFIX) and name[len(PREFIX):] in TABLES:
                cur = name; buf = [line]
                if line.rstrip().endswith(';'):
                    pass
                else: continue
            else: continue
        elif cur is not None:
            buf.append(line)
            if not line.rstrip().endswith(';'): continue
        if cur:
            s = ''.join(buf); i = s.index('VALUES') + 6
            short = cur[len(PREFIX):]
            for row in parse_values(s, i):
                data[short].append(dict(zip(cols[cur], row)))
            cur, buf = None, []

for t, rows in data.items():
    with open(os.path.join(OUT, t + '.json'), 'w', encoding='utf-8') as o:
        json.dump(rows, o, ensure_ascii=False, indent=1)
    print(f'{t:16} {len(rows):6} rows')
