"""migration/TABLES-REVIEW.md: articles whose "spaces as columns" sections were NOT converted automatically."""
import json, re, collections, sys
review = []
cur = None
for line in open('review.txt', encoding='utf-8'):
    m = re.match(r'^### (\d+) (.*) — (.*)$', line.rstrip('\n'))
    if m:
        cur = {'id': int(m.group(1)), 'title': m.group(2), 'why': m.group(3), 'lines': []}
        review.append(cur)
    elif cur and line.startswith('http'):
        cur['link'] = line.strip()
    elif cur and line.startswith('    '):
        cur['lines'].append(line.strip())
extra = json.loads(sys.argv[1]) if len(sys.argv) > 1 else []
FA = {
    'irregular columns': 'تعداد ستون‌ها در سطرها یکسان نیست',
    'row wider than the table': 'یک سطر ستون بیشتری از بقیه دارد',
    'rows indented differently (columns would shift)': 'تورفتگی سطرها یکسان نیست و ستون‌ها جابه‌جا می‌شوند',
    'a cell much longer than its column': 'یک جمله به آخر سطر چسبیده است',
    'a long cell in a grid': 'متن یک خانه خیلی بلند است',
    'a very long cell': 'متن یک خانه خیلی بلند است',
    'a very long label': 'برچسب خیلی بلند است',
    'a numbered list that starts after 1': 'فهرست شماره‌دار از ۱ شروع نمی‌شود (سطرهای اول شکل دیگری دارند)',
    'a value row without a label': 'سطری بدون برچسب',
    'a group of one row': 'فقط یک سطر به یک زبان',
    'header in another language than the rows': 'سطر عنوان با بقیه هم‌زبان نیست',
    'an indented first row that is not a header': 'سطر اول تورفتگی دارد',
}
by = collections.OrderedDict()
for r in review:
    by.setdefault(r['id'], {'title': r['title'], 'link': r.get('link', ''), 'items': []})['items'].append(r)
out = ['# بخش‌های جدولی که خودکار تبدیل نشدند', '',
       'تاریخ: ۲ آذر ۱۴۰۵ (2026-11-23). این بخش‌ها «جدولِ ساخته‌شده با فاصله» هستند ولی شکلشان آن‌قدر نامنظم بود که تبدیل خودکار ممکن بود ستون‌ها را جابه‌جا کند؛ پس دست نخوردند.',
       'راه ساده: مقاله را در «پنل ← محتوا ← نوشتن مقاله» باز کنید، سطرها را انتخاب کنید و دکمهٔ جدول ← «تبدیل سطرهای انتخاب‌شده به جدول» را بزنید، بعد با «+ ستون / − حذف ستون» مرتبش کنید.', '',
       f'تعداد: {len(by) + len(extra)} مقاله.', '']
for e in extra:
    out += [f"## {e['title']}", f"- ویرایش: https://takhtejamshidcup.com/wp-admin/admin.php?page=takht-panel#write?id={e['id']}",
            f"- علت: {e['why']}", '']
for pid, a in by.items():
    out += [f"## {a['title']}", f"- مقاله: {a['link']}", f"- ویرایش: https://takhtejamshidcup.com/wp-admin/admin.php?page=takht-panel#write?id={pid}"]
    for it in a['items']:
        why = re.sub(r' \{.*', '', it['why'])
        out.append(f"- علت: {FA.get(why, why)} — نمونه: «{(it['lines'][0] if it['lines'] else '')[:90]}»")
    out.append('')
open(sys.argv[2] if len(sys.argv) > 2 else 'TABLES-REVIEW.md', 'w', encoding='utf-8').write('\n'.join(out))
print(len(by), 'articles')
