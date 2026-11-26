"""Builds the table HTML for the four articles (2026-11-23). Text copied word for word from the articles; only the
"spaces as columns" layout becomes a real table. Output: tables.json = {slug: [{first, last, count, html}]}."""
import json, html as H

def e(s):
    return H.escape(s, quote=False)

def lines(*xs):
    return '<br>'.join(e(x) for x in xs)

def spec(rows, ltr=False, caption=None):
    out = '<table class="tg-table tg-spec"' + (' dir="ltr"' if ltr else '') + '>'
    if caption:
        out += '<caption>' + e(caption) + '</caption>'
    out += '<tbody>'
    for k, v in rows:
        vv = v if isinstance(v, str) and v.startswith('<RAW>') else None
        cell = vv[5:] if vv else (lines(*v) if isinstance(v, (list, tuple)) else e(v))
        out += '<tr><th scope="row">' + e(k) + '</th><td>' + cell + '</td></tr>'
    return out + '</tbody></table>'

def grid(head, rows, ltr=False, caption=None, num=(), foot=None, cellfmt=None):
    out = '<table class="tg-table"' + (' dir="ltr"' if ltr else '') + '>'
    if caption:
        out += '<caption>' + e(caption) + '</caption>'
    out += '<thead><tr>' + ''.join('<th' + ((cellfmt or {}).get(i) or '') + '>' + e(h) + '</th>' for i, h in enumerate(head)) + '</tr></thead><tbody>'
    def row(r, tag='td'):
        cells = []
        for i, c in enumerate(r):
            attrs = ' class="num"' if i in num else ''
            if cellfmt and cellfmt.get(i):
                attrs += cellfmt[i]
            cells.append('<' + tag + attrs + '>' + e(c) + '</' + tag + '>')
        return '<tr>' + ''.join(cells) + '</tr>'
    out += ''.join(row(r) for r in rows) + '</tbody>'
    if foot:
        out += '<tfoot>' + row(foot) + '</tfoot>'
    return out + '</table>'

T = {}

# ---------- 1973 AFC Youth Championship (post 436) ----------
afc_en = spec([
    ('tournament', 'AFC Youth Championship U19 – XV'),
    ('Host country', 'Iran'),
    ('Dates', '13 April – 27 April 1973'),
    ('Special Guest', ['Sir Stanley Rous : President of FIFA', 'Koe Ewe Teik : Secretary General of Asian Football Confederation']),
    ('Stadiums', ['Azadi Stadium ( Aryamehr former ) capacity 100/000', 'Amjadiyeh stadium capacity 30/000', 'Amjadiyeh Stadium (field No. 2) capacity 3/000']),
    ('Nation', '14'),
    ('Matches played', '26'),
    ('Goals scored', '61'),
    ('Best result', 'Indonesia 7 – Pakistan 0'),
    ('Champion', 'Iran'),
    ('Grouping', ['Group A : Lebanon – South Korea – India – Bahrain', 'Group B : Burma – Saudi Arabia – Indonesia – Pakistan', 'Group C : Thailand – Singapore – Hong Kong', 'Group D : Iran – Japan – Malaysia']),
], ltr=True)
afc_fa = spec([
    ('نام تورنمنت', 'جوانان آسیا – زیر 20 سال'),
    ('میزبان', 'ایران'),
    ('تاریخ برگزاری', 'جمعه 24 فروردین الی جمعه 7 اردیبهشت 1352 ( 14 روز )'),
    ('میهمانان ویژه', 'سر استانلی راس ( رئیس فیفا ) و کو ائ تیک ( دبیرکل کنفدراسیون فوتبال آسیا'),
    ('ورزشگاهها', ['1 – استادیوم آزادی ( آریامهر سابق ) گنجایش 100/000 تن', '2 – استادیوم امجدیه گنجایش 30/000 تن', '3 – استادیوم امجدیه ( زمین شماره 2 ) گنجایش 3/000 تن']),
    ('شرکت کننده', '14 کشور'),
    ('تعداد مسابقات', '26 بازی'),
    ('تعداد گلهای زده', '61 گل'),
    ('بهترین نتیجه', 'اندونزی 7 – پاکستان 0'),
    ('قهرمان', 'ایران'),
    ('گروه بندی', ['گروه A : لبنان – کره جنوبی – هند – بحرین', 'گروه B : برمه – عربستان سعودی – اندونزی – پاکستان', 'گروه C : تایلند – سنگاپور – هنگ کنگ', 'گروه D : ایران – ژاپن – مالزی']),
])
afc_top = grid(['Player', 'Country', 'Position'], [
    ('Yoon Jong Boum', 'South Korea', 'Goalkeeper'),
    ('Esmaeil Norbakhsh', 'Iran', 'Wright Defender'),
    ('Hiromi Masayuki', 'Japan', 'Center Defende'),
    ('Sung yun Douck', 'South Korea', 'Centr Defender'),
    ('Mehdi Dinvarzadeh', 'Iran', 'Left Defender'),
    ('Benitent Aung', 'Burma', 'Right Midfield'),
    ('Cho Young-Jeung', 'South Korea', 'Center Midfiel'),
    ('Myint Kyu', 'Burma', 'Left Midfield'),
    ('Hadi Naraghi', 'Iran', 'Right Striker'),
    ('Hassan Rowshan', 'Iran', 'Left Striker'),
    ('Mitsuo Watanabe', 'Japan', 'Center Forward'),
], ltr=True, caption='Top player of the tournament Asian Youth 1973')
T['1973-afc-youth-championship'] = [
    {'first': 'tournament AFC Youth Championship U19 – XV', 'last': 'Group D : Iran – Japan – Malaysia', 'count': 17, 'html': afc_en},
    {'first': '* نام تورنمنت جوانان آسیا – زیر 20 سال', 'last': 'گروه D : ایران – ژاپن – مالزی', 'count': 16, 'html': afc_fa},
    {'first': 'Top player of the tournament Asian Youth 1973', 'last': 'Mitsuo Watanabe Japan Center Forward', 'count': 12, 'html': afc_top},
]

# ---------- 1974 Asian Games, Tehran (post 349) ----------
s74 = spec([
    ('موقعیت', 'کوشه غربی شهر تهران – کیلومتر چهارده اتوبان تهران – کرج'),
    ('وسعت تاسیات', '50000 متر مربع ( 5 کیلومتر مربع )'),
    ('وسعت پیرامون', '81000 متر مربع ( 8/1 کیلومتر مربع )'),
    ('پارک وی', 'دارای دو پارک وی در دو ضلع شرقی و غربی و دسترسی بسیار آسان هم از اتوبان و هم از جاده قدیم کرج'),
    ('درب وردی', 'دارای هشت درب ورودی که یکی از آنها به جایگاه ویژه میرسد'),
    ('پارکینگ', 'دارای 17 پارکینگ با گنجایش 13 هزار اتومبیل و 600 اتوبوس , هشت پارگینگ به پارک وی غربی و نه پارکینک به پارک وی شرقی'),
    ('فضای سبز', 'مساحت 176 هکتار جنگلکاری , جهت تلطیف آب و هوا مجموعه ورزشی و افزایش زیبایی و سرسبزی محدوده'),
    ('دریاچه', 'جهت قایقرانی به طول 1250 متر و عرض 250 متر و گنجایش 800 هزار متر مکعب آب ….. به عمق حداکثر 10 متر و حداقل 2 متر'),
    ('ملزومات دریاچه', 'حفر پنج حلقه چاه عمیق جهت تامین آب دریاچه و احداث پارک در کنار دریاچه بعنوان گردشگاه عمومی'),
    ('جایگاه ویژه', 'کنجایش 120 تن و همچنین 2000 تن در مکانهای اطراف آن'),
    ('مخابرات', 'دارای 20 خط تلفن عمومی – 20 خط تلفن ویژه خبرنگاران – 40 خط ویژه تلفنخانه – 20 خط تلفن ویژه صدا و سیمای ایران'),
    ('جایگاه خبرنگاران', 'دارای مکان ویژه , مجهز به تلویزیون های مدار بسته که همزمان بخشهای مختلف رقابتها را برای خبرنگاران پوشش دهد'),
    ('ارتباطات', 'ذارای هشت دستگاه تلکس جهت مخابره سریع وقایع ورزشی ( اسرع وقت ) به کلیه کشورهای جهان'),
    ('تابلوی نتایج', 'احداث تابلوی تمام الکترونیک جهت نمایش نتایج مسابقات به دو زبان انگلیسی و فارسی'),
], caption='مشخصات')
m74 = grid(['رشته', 'تعداد مدال'], [
    ('شنا , شیرجه و واترپلو', '180 مدال'), ('دو و میدانی', '165 مدال'), ('تیر اندازی', '165 مدال'), ('وزنه برداری', '81 مدال'),
    ('شمشیر بازی', '72 مدال'), ('ژیمناستیک', '72 مدال'), ('بسکتبال', '72 مدال'), ('والیبال', '72 مدال'), ('کشتی', '60 مدال'),
    ('فوتبال', '60 مدال'), ('هاکی', '؟ مدال'), ('بدمینتون', '60 مدال'), ('تنیس روی میز', '51 مدال'), ('تنیس', '48 مدال'),
    ('مشتزنی', '44 مدال'), ('دوچرخه سواری', '36 مدال'),
], num=(1,))
parade = [
    ('Organizer officials and heads of sports federations', 'مسئولان برگزار کننده و روسای فدراسیون های ورزشی'),
    ('Afghanistan', 'افغانستان'), ('Bahrain', 'بحرین'), ('Burma', 'برمه'), ('China', 'چین'), ('North Korea', 'کره شمالی'),
    ('Hong Kong', 'هنگ کنگ'), ('India', 'هندوستان'), ('Indonesia', 'اندونزی'), ('Iraq', 'عراق'), ('Israel', 'اسرائیل'),
    ('Japan', 'ژاپن'), ('Khmer Republic', 'کامبوج'), ('South Korea', 'کره جنوبی'), ('Kuwait', 'کویت'), ('Laos', 'لائوس'),
    ('Malaysia', 'مالزی'), ('Mongolia', 'مغولستان'), ('Nepal', 'نپال'), ('Pakistan', 'پاکستان'), ('Philippines', 'فیلیپین'),
    ('Singapore', 'سنگاپور'), ('Sri Lanka', 'سریلانکا'), ('Thailand', 'تایلند'), ('South Vietnam', 'ویتنام جنوبی'), ('Iran', 'ایران'),
]
p74 = grid(['ردیف', 'کشور', 'Country'], [(str(i + 1), fa, en) for i, (en, fa) in enumerate(parade)], num=(0,), cellfmt={2: ' dir="ltr"'})
sch = [
    ('دو و میدانی', 'استادیوم ازادی', '18 الی 25 شهریور ماه', 'هر روز دو نوبت ( صبح 9/30 و عصر 3/30 )'),
    ('بدمینتون', 'سالن امجدیه', '14 الی 23 شهریور ماه', 'هر روز یک نوبت ( عصر 3/30 )'),
    ('بسکتبال', 'سالن ورشگاه آزادی', '11 الی 24 شهریور ماه', 'هر زوز دو نوبت ( 9 صبح و 4 بعد از ظهر )'),
    ('مشتزنی', 'ورزشگاه هفتم تیر', '14 الی 21 شهریور ماه', 'هر روز یک نوبت ( 7 بعد از ظهر )'),
    ('دوچرخه سواری', 'پسیت ولودرام آزادی و اتوبان کرج', '14 الی 22 شهریور ماه', '10 صبح ( مقدماتی ) و دیگر روزها 7 بعد از ظهر'),
    ('شمشیربازی', 'سالن ورزشکاه آزادی', '12 الی 22 شهریور ماه', 'هر روز سه نوبت ( 8 صبح و بعد از ظهر 2 و 4 7 و 8/30)'),
    ('فوتبال', 'استادیوم های امجدیه , آزادی و آپادانا', '11 الی 24 شهریور ماه', 'هر روز ( 4 بعد از ظهر )'),
    ('ژیمناستیک', 'سالن ورزشگاه آزادی', '12 الی 17 شهریور ماه', 'هر روز ( 5 و 6 بعد از ظهر )'),
    ('هاکی', 'زمین هاکی مجموعه آزادی', '15 الی 23 شهریور ماه', 'هر روز دو نوبت ( 10 صبح و 4 بعد از ظهر )'),
    ('تیر اندازی', 'باشگاه شاهنشاهی و ورزشگاه آزادی', '11 الی 16 شهریور ماه', 'هر روز یک نوبت ( 9 صبح )'),
    ('شنا , شیرجه , واترپلو', 'استخر شنای مجموعه آزادی', '11 الی 16 شهریور ماه', 'هر روز دو نوبت ( 9 صبح و 4 بعد از ظهر )'),
    ('تنیس روی میز', 'سالن مجموعه آزادی', '17 الی 24 شهریور ماه', 'هر روز سه نوبت ( 8 صبح و 2 و 7 بعد از ظهر )'),
    ('والیبال', 'سالن مجموعه آزادی', '11 الی 24 شهریور ماه', 'هر روز دو نوبت ( 9 صبح و 4 بعد از ظهر )'),
    ('وزنه برداری', 'سالن مجموعه آزادی', '11 الی 14 شهریور ماه', 'هر روز دو نوبت ( 6/30 و 8/30 بعد از ظهر )'),
    ('کشتی', 'سالن مجموعه آزادی', '17 الی 22 شهریور ماه', 'هر روز بتناوب ساعات 10 صبح و 5 و 6 بعد از ظهر'),
]
c74 = grid(['رشته', 'مکان', 'زمان', 'ساعت'], sch, cellfmt={2: ' class="nw"'})
T['1974-asian-games'] = [
    {'first': 'مشخصات', 'last': 'تابلوی نتایج احداث تابلوی تمام الکترونیک جهت نمایش نتایج مسابقات به دو زبان انگلیسی و فارسی', 'count': 15, 'html': s74},
    {'first': '* شنا , شیرجه و واترپلو 180 مدال * بدمینتون 60 مدال', 'last': '* هاکی ؟ مدال', 'count': 11, 'html': m74},
    {'first': '1 – Organizer officials and heads of sports federations ( مسئولان برگزار کننده و روسای فدراسیون های ورزشی ) 14 – South Korea ( کره جنوبی )', 'last': '13 – Khmer Republic ( کامبوج ) 26 – Iran ( ایران )', 'count': 13, 'html': p74},
    {'first': 'رشته مکان زمان ساعت', 'last': 'کشتی سالن مجموعه آزادی 17 الی 22 شهریور ماه هر روز بتناوب ساعات 10 صبح و 5 و 6 بعد از ظهر', 'count': 16, 'html': c74},
]

# ---------- 1966 Asian Games, Bangkok (post 407) ----------
fa66 = spec([
    ('نام تورنمنت', 'پنجمین دوره بازیهای آسیایی'), ('شهر میزبان', 'بانکوک – تابلند'), ('تعداد کشورها', '۱۸'),
    ('تعداد ورزشکار', '۲۸۰۰ تن'), ('تعداد رشته', '۱۴ رشته در ۱۴۲ ماده'), ('افتتاحیه', 'جمعه ۱۸ آذر ماه ۱۳۴۵'),
    ('اختتامیه', 'سه شنبه ۲۹ آذر ماه ۱۳۴۵'), ('آغاز رسمی با', 'پادشاه تایلند ( هومیبای ادولیا Bhumibol Adulyadej )'),
    ('افروختن مشعل', ''), ('ورزشگاه', 'استادیوم سوپ هاجالاسیا'),
])
en66 = spec([
    ('Tournament', 'The fifth Asian Games'), ('hosts', 'Bangkok – Tablnd'), ('Nation', '18'), ('Athletes', '2800'),
    ('Event', '14 disciplines in the 142 section'), ('Opening ceremony', 'Friday, December 9, 1966'),
    ('Closing ceremony', 'Tuesday , December 20, 1966'), ('Officially opened by', 'King of Thailand Bhumibol Adulyadej'),
    ('Kindle torch', ''), ('Stadium', 'Suphachalasai Stadium'),
], ltr=True)
n66 = [('Afghanistan', 'افغانستان', '14'), ('Burma', 'برمه', '162'), ('Ceylon', 'سری لانکا', '84'), ('Hong Kong', 'هنگ کنگ', '139'),
       ('India', 'هند', '134'), ('Indonesia', 'اندونزی', '176'), ('Iran', 'ایران', '118'), ('Israel', 'اسرائیل', '42'),
       ('Japan', 'ژاپن', '279'), ('Malaysia', 'مالزی', '242'), ('Nepal', 'نپال', '42'), ('Pakistan', 'پاکستان', '107'),
       ('Philippines', 'فیلیپین', '219'), ('R. of China', 'چین تایپه', '131'), ('Singapore', 'سنگاپور', '49'),
       ('South Korea', 'کره جنوبی', '260'), ('South Vietnam', 'ویتنام جنوبی', '45'), ('Thailand', 'تایلند', '298')]
t66 = grid(['کشور', 'Nation', 'تعداد شرکت کننده / participating athletes'], [(fa, en, n) for en, fa, n in n66], num=(2,), cellfmt={1: ' dir="ltr"'})
T['1966-asian-games'] = [
    {'first': 'نام تورنمنت پنجمین دوره بازیهای آسیایی', 'last': 'ورزشگاه استادیوم سوپ هاجالاسیا', 'count': 10, 'html': fa66},
    {'first': 'Tournament The fifth Asian Games', 'last': 'Stadium Suphachalasai Stadium', 'count': 10, 'html': en66},
    {'first': 'Nation / کشور participating athletes / تعداد شرکت کننده', 'last': 'Thailand / تایلند 298 athletes / ورزشکار', 'count': 19, 'html': t66},
]

# ---------- 1970 Asian Games, Bangkok (post 364) ----------
cl_fa = spec([
    ('کره جنوبی', 'کت آبی و شلوار سفید و دامن سفید'), ('تایوان', 'کت آبی روشن و شلوار سفید . دامن سفید'),
    ('خمر', 'لباس سربازی سبز تیره'), ('ژاپن', 'کت بنفش و شلوار سپید و دامن سپید'),
    ('تایلند', 'کت نارنجی و شلوار خاکستری روشن و دامن خاکستری روشن'), ('هنگ کنگ', 'کت آبی و شلوار سفید و دامن سفید'),
    ('هند', 'کت آبی روشن و شلوار ابی روشن و دامن آبی روشن'), ('ایران', 'کت سرمه ای و شلوار سفید و دامن سفید'),
    ('فیلیپین', 'لباس دست دوز سفید'), ('اسرائیل', 'کت آبی روشن , شلوار آبی روشن و دامن آبی روشن'),
])
cl_en = spec([
    ('South Korea', 'blue coat and white pants and white skirt'), ('Taiwan', 'light blue coat and white pants. White skirt'),
    ('Khmer', 'uniform dark green'), ('Japan', 'Violet coat and white trousers and white skirt'),
    ('Thailand', 'coat of orange and light gray pants and gray skirt'), ('Hong Kong', 'blue coat and white pants and white skirt'),
    ('India', 'light blue coat and bright blue pants and blue skirt'), ('Iran', 'blue coat and white pants and white skirt'),
    ('Philippines', 'handmade dress white'), ('Israel', 'light blue coat, blue pants and blue skirt'),
], ltr=True)
med = [('Japan (JPN)', '74', '47', '23', '144'), ('South Korea (KOR)', '18', '13', '23', '54'), ('Thailand (THA)', '9', '17', '13', '39'),
       ('Iran (IRI)', '9', '7', '7', '23'), ('India (IND)', '6', '9', '10', '25'), ('Israel (ISR)', '6', '6', '5', '17'),
       ('Malaysia (MAS)', '5', '1', '7', '13'), ('Burma (BIR)', '3', '2', '7', '12'), ('Indonesia (INA)', '2', '5', '13', '20'),
       ('Ceylon (CEY)', '2', '2', '0', '4')]
m70 = grid(['Rank', 'Nation', 'Gold', 'Silver', 'Bronze', 'Total'], [(str(i + 1),) + r for i, r in enumerate(med)], ltr=True,
           caption='MEDAL TABLE', num=(0, 2, 3, 4, 5), foot=('', 'Total', '137', '133', '153', '423'))
T['1970-asian-games'] = [
    {'first': 'کره جنوبی کت آبی و شلوار سفید و دامن سفید', 'last': 'اسرائیل کت آبی روشن , شلوار آبی روشن و دامن آبی روشن', 'count': 10, 'html': cl_fa},
    {'first': 'South Korea blue coat and white pants and white skirt', 'last': 'Israel light blue coat, blue pants and blue skirt', 'count': 10, 'html': cl_en},
    {'first': 'MEDAL TABLE Rank', 'last': 'Total 137 133 153 423', 'count': 13, 'html': m70},
]

json.dump(T, open('tables.json', 'w', encoding='utf-8'), ensure_ascii=False, indent=1)
print({k: len(v) for k, v in T.items()})
