"""«امروز در تاریخ ورزش ایران» (2026-11-27): find each article's own event date and write the theme's inc/today.json.

Only a full Jalali date written out in words — «۲۵ مهر ۱۳۵۴», «25 مهرماه 1354» — in the TITLE or in the first ~400
characters of the text counts (where an article says when its event happened). Partial dates (month + year) and
Gregorian dates are not used. One date per article (the first such date). Output: month-day key (Jalali) → list of
{jid, y, title, kind}; the theme resolves `jid` (old Joomla id) to the WordPress post through `_joomla_id`.

Usage: python today_dates.py   (reads migration/export/articles.json)
"""
import html
import json
import os
import re
import sys

sys.stdout.reconfigure(encoding='utf-8')
HERE = os.path.dirname(os.path.abspath(__file__))
SRC = os.path.join(HERE, '..', 'export', 'articles.json')
OUT = os.path.join(HERE, '..', '..', 'new-site', 'wp-content', 'themes', 'takht-gold', 'inc', 'today.json')

MONTHS = ['فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور', 'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند']
FA = str.maketrans('۰۱۲۳۴۵۶۷۸۹٠١٢٣٤٥٦٧٨٩', '01234567890123456789')
DATE = re.compile(r'(?<![\d۰-۹])([0-9۰-۹]{1,2})\s*(?:ام|اُم|م)?\s+(' + '|'.join(MONTHS) + r')(?:\s*ماه)?\s*(?:سال\s*)?(?:،\s*)?([0-9۰-۹]{4}|[0-9۰-۹]{2})(?![\d۰-۹])')


def text_of(h):
    h = re.sub(r'<(script|style)[^>]*>.*?</\1>', ' ', h or '', flags=re.S | re.I)
    h = re.sub(r'<[^>]+>', ' ', h)
    return re.sub(r'\s+', ' ', html.unescape(h).replace(' ', ' ')).strip()


def find(s):
    for m in DATE.finditer(s):
        d, mon, y = int(m.group(1).translate(FA)), MONTHS.index(m.group(2)) + 1, int(m.group(3).translate(FA))
        if y < 100:
            y += 1300
        if not (1290 <= y <= 1405) or not (1 <= d <= (31 if mon <= 6 else 30)):
            continue
        return y, mon, d, m.group(0), m.start(), m.end()
    return None


def context(s, a, b):
    """The sentence around the date (cut at . ! ? ؟ ؛ or after ~110 characters each side, on a word boundary)."""
    left = s[max(0, a - 110):a]
    cut = max(left.rfind(c) for c in '.!?؟؛')
    left = left[cut + 1:] if cut >= 0 else (left.split(' ', 1)[1] if a > 110 and ' ' in left else left)
    right = s[b:b + 140]
    ends = [right.find(c) for c in '.!?؟؛' if right.find(c) >= 0]
    right = right[:min(ends) + 1] if ends else (right.rsplit(' ', 1)[0] + '…' if len(s) > b + 140 else right)
    return (left + s[a:b] + right).strip()


def main():
    arts = json.load(open(SRC, encoding='utf-8'))
    out, n = {}, 0
    for a in arts:
        if a.get('status') != 'publish':
            continue
        title = (a.get('title') or '').strip()
        body = text_of((a.get('intro_html') or '') + ' ' + (a.get('full_html') or ''))
        hit, where, src = find(title), 'title', title
        if not hit:
            hit, where, src = find(body[:400]), 'text', body
        if not hit:
            continue
        y, mon, d, raw, a0, a1 = hit
        if title.startswith('فروشگاه'):
            continue  # shop items: the date is the issue range of a magazine for sale
        # what the date is, only when the words right before it say so: «تولد ۱۰ آذر ۱۳۲۵» → birth, «وفات …» → death
        before = src[max(0, a0 - 28):a0]
        kind = 'birth' if 'تولد' in before else ('death' if re.search('وفات|درگذشت', before) else 'event')
        if kind == 'event':
            # an event date counts only when the title itself carries that year (Jalali, or Gregorian y+621/622):
            # «پاس و ذوب آهن ۱۳۵۵» on «۱۹ آذر ۱۳۵۵» yes; «1970 Asian Games» on a 1313 date no
            years = {int(t) for t in re.findall(r'(?<!\d)(\d{4})(?!\d)', title.translate(FA))}
            if not years & {y, y + 621, y + 622}:
                continue
        key = '%02d-%02d' % (mon, d)
        out.setdefault(key, []).append({'jid': int(a['id']), 'y': y, 'title': title, 'kind': kind, 'found': raw, 'where': where, 'ctx': context(src, a0, a1)[:220] if where == 'text' else ''})
        n += 1
    for k in out:
        out[k].sort(key=lambda x: x['y'])
    out = dict(sorted(out.items()))
    meta = {'_note': 'Built by migration/scripts/today_dates.py from articles.json: one full Jalali date per article, from its title or its first 400 characters. key = month-day.', '_count': n}
    json.dump({**meta, **out}, open(OUT, 'w', encoding='utf-8'), ensure_ascii=False, indent=0)
    print('articles with a date:', n, '| days covered:', len(out), 'of 365')
    for k in list(out)[:3]:
        print(k, out[k][:2])


main()
