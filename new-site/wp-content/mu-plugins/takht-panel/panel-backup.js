/* «پنل ← فنی ← پشتیبان‌ها» (2026-11-20): the site's own backups. Server: takht-panel/backup.php. */
(function () {
	'use strict';
	const EXT = (window.TAKHT_PANEL_EXT = window.TAKHT_PANEL_EXT || {});
	let H;
	const size = (b) => b > 1048576 ? H.fa((b / 1048576).toFixed(1)) + ' مگابایت' : H.fa(Math.max(1, Math.round(b / 1024))) + ' کیلوبایت';
	const when = (t) => t ? H.jtime(new Date(t * 1000).toISOString()) : '—';

	EXT.backup = async function (params, helpers) {
		H = helpers;
		H.main.innerHTML = H.loading(4);
		paint(await H.api({ path: '/takht-panel/v1/backups' }));
	};

	function paint(D) {
		const db = D.list.filter((f) => f.kind === 'db'), files = D.list.filter((f) => f.kind === 'files');
		const rows = (list) => list.length ? `<ul class="tp-bklist">${list.map((f, i) => `<li><span class="tp-bk-i">${H.icon(f.kind === 'db' ? 'doc' : 'archive', 18)}</span>
			<span class="tp-bk-n"><b>${when(f.time)}</b><small dir="ltr">${H.esc(f.name)}</small></span><em class="tp-pill dim">${size(f.size)}</em>${i === 0 ? '<em class="tp-pill ok">تازه‌ترین</em>' : ''}
			<a class="tp-btn ghost sm" href="${H.esc(D.download + encodeURIComponent(f.name))}">${H.icon('out', 14)}<span>دانلود</span></a></li>`).join('')}</ul>` : H.empty('هنوز پشتیبانی نیست', 'اولین پشتیبان را با دکمهٔ بالا بگیرید.');
		H.main.innerHTML = `
			<div class="tp-listbar" role="toolbar" aria-label="پشتیبان‌گیری"><div class="tp-tb-t"><h2>پشتیبان‌ها</h2><small>پایگاه داده هر روز · فایل‌ها هر هفته · خودکار</small></div>
				<button type="button" class="tp-btn gold" data-run="db">${H.icon('refresh')}<span>پشتیبان پایگاه داده، الان</span></button>
				${D.zip ? `<button type="button" class="tp-btn ghost" data-run="files">${H.icon('archive')}<span>پشتیبان فایل‌ها، الان</span></button>` : ''}</div>
			<section class="tp-card tp-devcard"><h2>${H.icon('code', 18)} وضعیت</h2>
				<ul class="tp-checks">
					<li class="${D.outside ? 'ok' : 'warn'}">${H.icon(D.outside ? 'ok' : 'warn')}<span>${D.outside ? 'پشتیبان‌ها بیرون از پوشهٔ عمومی سایت نگه داشته می‌شوند و از اینترنت قابل دانلود نیستند.' : 'پشتیبان‌ها در پوشهٔ بسته‌شده‌ای داخل uploads هستند (پوشهٔ خانهٔ حساب قابل نوشتن نبود).'}</span></li>
					<li class="${D.last_db ? 'ok' : 'warn'}">${H.icon(D.last_db ? 'ok' : 'warn')}<span>آخرین پشتیبان پایگاه داده: ${D.last_db ? `${when(D.last_db.time)} <small>${H.num(D.last_db.tables)} جدول، ${H.num(D.last_db.rows)} ردیف</small>` : 'هنوز گرفته نشده'}</span></li>
					<li class="${D.last_file ? 'ok' : 'warn'}">${H.icon(D.last_file ? 'ok' : 'warn')}<span>آخرین پشتیبان فایل‌ها: ${D.last_file ? `${when(D.last_file.time)} <small>${H.num(D.last_file.count)} فایل</small>` : 'هنوز گرفته نشده'}</span></li>
					<li class="ok">${H.icon('refresh')}<span>نوبت بعدی: پایگاه داده ${when(D.next_db)} · فایل‌ها ${when(D.next_file)}</span></li>
				</ul>
				<p class="tp-fine">${H.num(D.keep[0])} پشتیبان آخر پایگاه داده و ${H.num(D.keep[1])} پشتیبان آخر فایل‌ها نگه داشته می‌شود؛ قدیمی‌ترها خودکار پاک می‌شوند. عکس‌های پوشهٔ <code>images</code> (حدود ۱ گیگابایت، مشترک با سایت قدیم) در این فایل‌ها نیست. هر چند وقت یک بار یک نسخه را روی کامپیوتر خودتان هم دانلود کنید.</p>
				<details class="tp-fold"><summary><h2>بازگرداندن</h2><span class="tp-fold-hint">${H.icon('down', 18)}<span>نمایش</span></span></summary>
					<p class="tp-fine">پایگاه داده: در cPanel ← phpMyAdmin، پایگاه دادهٔ وردپرس را انتخاب کنید ← Import ← همین فایل <code dir="ltr">.sql.gz</code>. فایل‌ها: محتوای <code dir="ltr">.zip</code> را روی پوشهٔ <code dir="ltr">public_html/takht-new</code> باز کنید.</p></details>
			</section>
			<section class="tp-card"><h2>پایگاه داده <small class="tp-pill dim">${H.num(db.length)}</small></h2>${rows(db)}</section>
			<section class="tp-card"><h2>فایل‌ها <small class="tp-pill dim">${H.num(files.length)}</small></h2>${rows(files)}</section>`;
		H.main.querySelectorAll('[data-run]').forEach((b) => b.addEventListener('click', () => H.busy(b, async () => {
			H.toast(b.dataset.run === 'db' ? 'در حال پشتیبان‌گیری از پایگاه داده… چند ثانیه.' : 'در حال فشرده کردن فایل‌ها… ممکن است یکی دو دقیقه طول بکشد.');
			const r = await H.apiAny({ path: '/takht-panel/v1/backups', method: 'POST', data: { kind: b.dataset.run } });
			H.toast('پشتیبان ساخته شد: ' + r.file);
			paint(await H.api({ path: '/takht-panel/v1/backups' }));
		})));
	}
})();
