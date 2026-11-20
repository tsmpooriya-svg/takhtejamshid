"""Copy the owner's choices from the review worksheet into CATEGORY-MAPPING.csv.

Usage:  python -I -X utf8 migration/scripts/merge_review.py            (dry run: prints what would change)
        python -I -X utf8 migration/scripts/merge_review.py --write
        python -I -X utf8 migration/scripts/merge_review.py --from-panel takht-reviewed-categories.csv [--write]
Reads:  migration/REVIEW-WORKSHEET.xlsx   (column A = chosen category, column I = joomla_id)
        or, with --from-panel, the CSV downloaded from the site's panel («خروجی انتخاب‌های من»)
Writes: migration/CATEGORY-MAPPING.csv    only rows that are still "review" and have a choice

A reviewed row gets confidence=human, basis=owner. Rows left empty in the worksheet stay "review".
Afterwards run apply_plan.py and make_wxr.py --v2 to rebuild the import file.
"""
import csv, datetime, os, sys
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))   # -I drops the script folder from the path
from openpyxl import load_workbook
from make_review_sheet import choices, plan_tables, KEEP

PATH = 'migration/CATEGORY-MAPPING.csv'
table = choices()
SUB = plan_tables()[1]
picked, bad = {}, []
if '--from-panel' in sys.argv:
    by_slugs = {}
    for label, (main, sub) in table.items():
        by_slugs[(main, sub)] = label
        if sub: by_slugs[(main, SUB[(main, sub)][0])] = label      # the panel reports the final WordPress slug
    for r in csv.DictReader(open(sys.argv[sys.argv.index('--from-panel') + 1], encoding='utf-8-sig')):
        key = ('', '') if r['main_slug'] == 'archive' else (r['main_slug'], r['sub_slug'])
        (picked.__setitem__(r['joomla_id'], (by_slugs[key], 'chosen in the site panel')) if key in by_slugs else bad.append((r['joomla_id'], key)))
else:
    ws = load_workbook('migration/REVIEW-WORKSHEET.xlsx', data_only=True)['بازبینی']
    for row in ws.iter_rows(min_row=2, values_only=True):
        label, jid, note = (row[0] or '').strip(), row[8], (row[7] or '').strip()
        if not label: continue
        (picked.__setitem__(str(jid), (label, note)) if label in table else bad.append((jid, label)))
if bad:
    sys.exit(f'unknown category labels, nothing written: {bad}')

rows = list(csv.DictReader(open(PATH, encoding='utf-8-sig')))
today, n = datetime.date.today().isoformat(), 0
for r in rows:
    if r['confidence'] != 'review' or r['joomla_id'] not in picked: continue
    label, note = picked[r['joomla_id']]
    main, sub = table[label]
    r.update(proposed_main='' if label == KEEP else label.split(' › ')[0], proposed_main_slug=main, proposed_sub_slug=sub,
             confidence='human', basis='owner', evidence=f'owner review {today}: {label}' + (f' ({note})' if note else ''))
    n += 1
print(f'choices: {len(picked)} | rows updated: {n} | still review: {sum(r["confidence"] == "review" for r in rows)}')
if '--write' in sys.argv:
    with open(PATH, 'w', newline='', encoding='utf-8-sig') as f:
        w = csv.DictWriter(f, fieldnames=list(rows[0])); w.writeheader(); w.writerows(rows)
    print('written:', PATH)
else:
    print('dry run; add --write to save')
