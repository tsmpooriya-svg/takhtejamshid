"""Build the owner's review worksheet for the articles still marked "review". READ-ONLY on its inputs.

Usage:  python -I -X utf8 migration/scripts/make_review_sheet.py
Reads:  migration/CATEGORY-MAPPING.csv, migration/scripts/apply_plan.py (category names only)
Writes: migration/REVIEW-WORKSHEET.xlsx

The owner picks a category from the drop-down in column A; nothing is pre-filled, because no
category may be assigned on a guess. `merge_review.py` then copies the choices into the mapping.
"""
import ast, csv, re
from openpyxl import Workbook
from openpyxl.styles import Alignment, Font, PatternFill
from openpyxl.worksheet.datavalidation import DataValidation

OLD_SITE = 'http://takhtejamshidcup.com'
KEEP = 'آرشیو (همین‌جا بماند)'


def plan_tables():
    """MAIN and SUB from apply_plan.py, without running the plan."""
    ns = {}
    for node in ast.parse(open('migration/scripts/apply_plan.py', encoding='utf-8').read()).body:
        if isinstance(node, ast.Assign) and getattr(node.targets[0], 'id', '') in ('MAIN', 'SUB'):
            exec(compile(ast.Module([node], []), 'apply_plan', 'exec'), ns)
    return ns['MAIN'], ns['SUB']


def choices():
    """label shown to the owner -> (main slug, sub slug as written in the mapping)"""
    MAIN, SUB = plan_tables()
    out = {}
    for main, (name, _) in MAIN.items():
        out[name] = (main, '')
        for (m, sub), (_, subname) in SUB.items():
            if m == main:
                out[f'{name} › {subname}'] = (main, sub)
    out[KEEP] = ('', '')
    return out


def group(r):
    ev = r['evidence']
    if r['non_binding_hint']: return 1, 'شبیه نام شخص'
    if 'Latin' in ev: return 3, 'عنوان لاتین'
    if 'فروشگاه' in r['title']: return 4, 'فروشگاه'
    return 2, 'بدون کلمه موضوعی در عنوان'


def top_sport(r):
    m = re.match(r'(\w[\w-]*):(\d+)', r['sport_words_in_body'])
    return (m.group(1), -int(m.group(2))) if m else ('~', 0)


if __name__ == '__main__':
    rows = [r for r in csv.DictReader(open('migration/CATEGORY-MAPPING.csv', encoding='utf-8-sig')) if r['confidence'] == 'review']
    rows.sort(key=lambda r: (group(r)[0], top_sport(r), r['title']))
    labels = list(choices())

    wb = Workbook()
    ws = wb.active; ws.title = 'بازبینی'; ws.sheet_view.rightToLeft = True
    head = ['دسته انتخابی شما', 'عنوان مقاله', 'سال', 'وضعیت', 'گروه', 'کلمات ورزشی در متن (فقط راهنما)', 'مقاله در سایت قدیم', 'یادداشت شما', 'joomla_id']
    ws.append(head)
    for c in ws[1]:
        c.font = Font(bold=True, color='FFFFFF'); c.fill = PatternFill('solid', fgColor='3B2F12')
        c.alignment = Alignment(horizontal='center', vertical='center', wrap_text=True)
    for r in rows:
        ws.append(['', r['title'], int(r['year']) if r['year'].isdigit() else r['year'],
                   'منتشرشده' if r['status'] == 'publish' else 'پیش‌نویس', group(r)[1],
                   r['sport_words_in_body'], 'باز کردن', '', int(r['joomla_id'])])
        link = ws.cell(ws.max_row, 7); link.hyperlink = OLD_SITE + r['old_url']; link.font = Font(color='0563C1', underline='single')
        ws.cell(ws.max_row, 1).fill = PatternFill('solid', fgColor='FFF4CC')
    for col, w in zip('ABCDEFGHI', (34, 52, 8, 12, 24, 34, 16, 30, 10)):
        ws.column_dimensions[col].width = w
    ws.freeze_panes = 'C2'; ws.auto_filter.ref = f'A1:I{ws.max_row}'

    ls = wb.create_sheet('دسته‌ها'); ls.sheet_view.rightToLeft = True
    for lab in labels: ls.append([lab])
    ls.column_dimensions['A'].width = 44
    dv = DataValidation(type='list', formula1=f"'دسته‌ها'!$A$1:$A${len(labels)}", allow_blank=True, showErrorMessage=True,
                        errorTitle='دسته نامعتبر', error='یکی از گزینه‌های فهرست را انتخاب کنید.')
    ws.add_data_validation(dv); dv.add(f'A2:A{ws.max_row}')
    wb.save('migration/REVIEW-WORKSHEET.xlsx')
    print('rows:', len(rows), '| choices:', len(labels))
