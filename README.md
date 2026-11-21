# جام تخت جمشید — بازطراحی takhtejamshidcup.com

مهاجرت سایت قدیمی (جوملا ۲٫۵، سال ۲۰۱۳) به وردپرس، با طرح تیره و طلایی.
**وضعیت: فقط روی نسخه محلی آزمایش شده؛ هنوز روی سرور واقعی منتشر نشده.**

## ساختار

| مسیر | چیست |
|---|---|
| `new-site/wp-content/themes/takht-gold/` | **قالب فعلی سایت** (طرح تیره و طلایی) |
| `…/takht-gold/assets/css/ui21.css`, `assets/js/ui21.js` | لایه حرکت و تعامل برگرفته از کامپوننت‌های 21st.dev (پالت جست‌وجو، لایت‌باکس، کارت‌های فصل و …) |
| `…/takht-gold/inc/reader.php`, `assets/css/reader.css`, `assets/js/reader.js` | لایهٔ خواننده: کارت اشتراک‌گذاری، مقالهٔ تصادفی (`/?random=1`)، مسیر مطالعه، دکمهٔ گزارش اشتباه و «این عکس را دارید؟» |
| `new-site/wp-content/mu-plugins/takht-reports.php` | دریافت و نگهداری گزارش‌های بازدیدکنندگان (خصوصی؛ در «پنل تخت جمشید ← گزارش‌های بازدیدکنندگان») |
| `new-site/wp-content/themes/takht/` | قالب قبلی (طرح روزنامه‌ای)؛ کنار گذاشته شده، فقط برای مرجع |
| `new-site/wp-content/mu-plugins/takht-joomla-redirects.php` | ریدایرکت ۳۰۱ آدرس‌های قدیمی جوملا؛ آدرس‌های اسپم K2 کد ۴۱۰ |
| `new-site/playground/blueprint-gold.json` | راه‌اندازی خودکار سایت محلی با WordPress Playground |
| `new-site/tools/shoot.mjs` | اسکرین‌شات تمام‌صفحه با Edge بدون سر |
| `migration/export/takht-wordpress-v2.xml` | فایل درون‌ریزی وردپرس (۱٬۰۷۵ منتشرشده + ۱۸ پیش‌نویس، ۴۴ دسته، ۲۶ برچسب باشگاه) |
| `migration/export/articles.json` | همه مقالات، مستقل از CMS |
| `migration/data/` | استخراج خام جداول جوملا |
| `migration/scripts/` | اسکریپت‌های استخراج، دسته‌بندی، ساخت WXR و QA |
| `migration/CATEGORY-*.{md,csv}`, `MENU-PROPOSAL.md` | تحلیل و نگاشت دسته‌بندی‌ها |
| `migration/QA-REPORT.md`, `migration/qa-runs/` | گزارش‌های QA (آخرین: `run4-gold-*`) |
| `DEPLOY.md` | **راهنمای قدم‌به‌قدم انتشار روی هاست** و روش بازبینی دسته‌ها |
| `new-site/wp-content/mu-plugins/takht-panel.php` + `takht-panel/` | **پنل مدیریت** داخل وردپرس: پیشخوان، مقاله‌ها، بازبینی دسته‌ها، دسته‌ها، برگه‌ها، آدرس‌های قدیمی، تنظیمات |
| `new-site/wp-content/mu-plugins/takht-setup.php` | ابزار یک‌بارمصرف «راه‌اندازی تخت جمشید» برای هاست واقعی |
| `migration/REVIEW-WORKSHEET.xlsx` | برگه بازبینی ۳۳۵ مقاله‌ای که هنوز در «آرشیو» هستند |
| `design-reference/static-site/` | سورس طرح استاتیک که قالب از روی آن ساخته شد |

## چه چیزهایی در این مخزن نیست

- **بکاپ cPanel سایت قدیم** (دیتابیس، رمزها، کلیدهای SSL، ایمیل‌ها، اطلاعات ~۸۴ هزار کاربر): عمداً بیرون مانده؛ فقط روی کامپیوتر صاحب پروژه است.
- **عکس‌ها** (`images/`، حدود ۱ گیگابایت): در بکاپ هستند و هنگام انتشار مستقیم روی سرور کپی می‌شوند. بدون آن‌ها سایت محلی بالا می‌آید ولی عکس‌ها خالی‌اند.

## اجرای محلی

نیاز: Node.js 22. از ریشه مخزن:

```bash
npx -y @wp-playground/cli@3.1.22 server --port 9400 --php 8.3 --mount-dir-before-install ./new-site/wp-content/themes/takht-gold /wordpress/wp-content/themes/takht-gold --mount-dir-before-install ./new-site/wp-content/mu-plugins /wordpress/wp-content/mu-plugins --mount-dir-before-install ./migration/export /import --blueprint ./new-site/playground/blueprint-gold.json --login
```

درون‌ریزی حدود ۱۰ تا ۱۵ دقیقه طول می‌کشد؛ بعد سایت روی `http://127.0.0.1:9400` است.
اگر پوشه عکس‌ها را دارید، این را هم اضافه کنید: `--mount-dir-before-install <مسیر images> /wordpress/images`

QA کامل (حدود ۵۰ دقیقه، فقط خواندنی):

```bash
python -I -X utf8 -u migration/scripts/qa.py
```
