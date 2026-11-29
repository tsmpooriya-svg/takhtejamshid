/* «پنل ← ساختار سایت ← کاربران سایت» and «پنل ← محتوا ← نظرها» (2026-11-27). Server: takht-panel/members.php.
   Members are visitor accounts made on the site (theme inc/account.php). */
(function () {
	'use strict';
	const EXT = (window.TAKHT_PANEL_EXT = window.TAKHT_PANEL_EXT || {});
	let H;
	const M = { page: 1, search: '', filter: '' };
	const C = { state: 'hold', page: 1 };
	const $ = (s) => H.main.querySelector(s);
	const $$ = (s) => Array.from(H.main.querySelectorAll(s));
	const faNum = (v) => H.fa(String(v || ''));

	/* ---------------- members ---------------- */
	EXT.members = async function (params, helpers) {
		H = helpers;
		H.main.innerHTML = H.loading(5);
		const d = await H.api({ path: '/takht-panel/v1/members?' + H.qs({ page: M.page, search: M.search, filter: M.filter }) });
		const row = (u) => `
			<article class="tp-member ${u.blocked ? 'is-blocked' : ''}" data-id="${u.id}">
				<span class="tp-mem-ava" aria-hidden="true">${H.esc((u.name || 'ع').slice(0, 1))}</span>
				<div class="tp-mem-t"><b>${H.esc(u.name)}</b>
					<small>${u.email ? `<bdi dir="ltr">${H.esc(u.email)}</bdi>` : ''}${u.mobile ? `<bdi dir="ltr">${faNum(u.mobile)}</bdi>` : ''}</small>
					<small>عضو از ${H.jdate(u.registered)}${u.last ? ` · آخرین ورود ${H.jtime(u.last)}` : ''} · ${u.via === 'sms' ? 'ثبت‌نام با پیامک' : 'ثبت‌نام با ایمیل'}</small></div>
				<div class="tp-mem-n"><span><b>${H.num(u.saves)}</b>نشان</span><span><b>${H.num(u.read)}</b>خوانده</span><span><b>${H.num(u.orders)}</b>سفارش</span><span><b>${H.num(u.comments)}</b>نظر</span></div>
				<div class="tp-mem-a">${u.blocked ? '<em class="tp-pill warn">مسدود</em>' : ''}
					<button type="button" class="tp-btn ghost sm" data-block="${u.blocked ? 0 : 1}">${H.icon(u.blocked ? 'undo' : 'trash', 15)}<span>${u.blocked ? 'باز کردن' : 'مسدود کردن'}</span></button>${d.canDelete ? `<button type="button" class="tp-btn ghost sm tp-danger" data-del>${H.icon('trash', 15)}<span>حذف کامل</span></button>` : ''}</div>
			</article>`;
		H.main.innerHTML = `
			<div class="tp-listbar" role="toolbar" aria-label="کاربران سایت"><div class="tp-tb-t"><h2>کاربران سایت</h2><small>${H.num(d.members)} عضو · ${H.num(d.week)} عضو تازه در هفتهٔ گذشته</small></div>
				<label class="tp-tb-find">${H.icon('search', 16)}<input type="search" placeholder="نام، ایمیل یا شمارهٔ موبایل…" aria-label="جست‌وجوی عضو" value="${H.esc(M.search)}" autocomplete="off"></label>
				<a class="tp-btn ghost" href="${H.esc(d.account)}" target="_blank" rel="noopener">${H.icon('out')}<span>صفحهٔ حساب در سایت</span></a></div>
			<section class="tp-card"><p>بازدیدکنندگانی که در سایت حساب ساخته‌اند. عضوها به پنل و پیشخوان وردپرس دسترسی ندارند؛ فقط صفحهٔ «حساب من» را در سایت می‌بینند (نشان‌شده‌ها، ادامهٔ مطالعه، سفارش‌ها، نظرها). عضو مسدود دیگر نمی‌تواند وارد شود و از همهٔ دستگاه‌ها بیرون می‌رود؛ چیزی پاک نمی‌شود.</p>
				<div class="tp-chips"><a href="#members" data-filter="" class="${M.filter ? '' : 'on'}">همه</a><a href="#members" data-filter="blocked" class="${M.filter === 'blocked' ? 'on' : ''}">مسدودها</a></div></section>
			<div class="tp-result">${d.items.length ? `<div class="tp-members">${d.items.map(row).join('')}</div>${H.pager(M.page, d.pages)}` : H.empty(M.search ? 'عضوی با این مشخصات نیست' : 'هنوز عضوی نیست', M.search ? '' : 'وقتی بازدیدکنندگان در سایت حساب بسازند، این‌جا دیده می‌شوند.')}</div>
			${d.settings ? settingsHtml(d.settings) : ''}`;
		const q = $('.tp-tb-find input');
		let t = 0;
		q.addEventListener('input', () => { clearTimeout(t); t = setTimeout(() => { M.search = q.value.trim(); M.page = 1; EXT.members({}, H).then(() => { const n = $('.tp-tb-find input'); n.focus(); n.setSelectionRange(n.value.length, n.value.length); }).catch(H.fail); }, 400); });
		$$('[data-filter]').forEach((a) => a.addEventListener('click', (e) => { e.preventDefault(); M.filter = a.dataset.filter; M.page = 1; EXT.members({}, H).catch(H.fail); }));
		$$('[data-go]').forEach((b) => b.addEventListener('click', () => { M.page = Number(b.dataset.go); EXT.members({}, H).catch(H.fail); }));
		$$('[data-block]').forEach((b) => b.addEventListener('click', async () => {
			const card = b.closest('[data-id]'), on = b.dataset.block === '1', name = card.querySelector('b').textContent;
			if (on && !(await H.ask('مسدود شود؟', `«${name}» دیگر نمی‌تواند وارد شود و از همهٔ دستگاه‌ها بیرون می‌رود. حساب و نظرهایش پاک نمی‌شود و هر وقت بخواهید باز می‌شود.`, { danger: true, ok: 'مسدود کن' }))) return;
			H.busy(b, async () => { await H.apiAny({ path: '/takht-panel/v1/members/' + card.dataset.id, method: 'POST', data: { blocked: on } }); H.toast(on ? 'مسدود شد.' : 'باز شد.'); EXT.members({}, H).catch(H.fail); });
		}));
		$$('[data-del]').forEach((b) => b.addEventListener('click', async () => {
			const card = b.closest('[data-id]'), name = card.querySelector('b').textContent;
			if (!(await H.ask('برای همیشه حذف شود؟', `حساب «${name}» با نشان‌شده‌ها، تاریخچهٔ خواندن و شمارهٔ موبایلش پاک می‌شود و دیگر برنمی‌گردد. نظرهایش زیر مقاله‌ها می‌ماند و سفارش‌ها در «فروشگاه» سر جایشان هستند. اگر فقط نمی‌خواهید وارد شود، «مسدود کردن» کافی است.`, { danger: true, ok: 'حذف کامل' }))) return;
			H.busy(b, async () => { await H.apiAny({ path: '/takht-panel/v1/members/' + card.dataset.id, method: 'DELETE' }); H.toast('حساب «' + name + '» حذف شد.'); EXT.members({}, H).catch(H.fail); });
		}));
		if (d.settings) wireSettings(d.settings);
	};

	function settingsHtml(s) {
		const chk = (k, l, hint) => `<label class="tp-check"><input type="checkbox" name="${k}" ${s[k] ? 'checked' : ''}><span>${l}${hint ? `<small>${hint}</small>` : ''}</span></label>`;
		const prov = [['', 'خاموش (فقط ایمیل)'], ['kavenegar', 'کاوه‌نگار'], ['smsir', 'sms.ir']];
		return `<form class="tp-memset">
			<section class="tp-card"><h2>${H.icon('gear', 20)} تنظیمات حساب‌های کاربری</h2>
				${chk('register', 'ثبت‌نام تازه باز است', 'اگر خاموش شود، عضوهای فعلی وارد می‌شوند ولی حساب تازه ساخته نمی‌شود.')}
				${chk('comments', 'عضوها می‌توانند زیر مقاله‌ها نظر بنویسند', 'هر نظر پیش از نمایش در «محتوا ← نظرها» منتظر تأیید شما می‌ماند.')}</section>
			<section class="tp-card"><h2>${H.icon('phone', 20)} ورود با پیامک</h2>
				<div class="tp-switch-row ${s.sms_ready ? '' : 'off'}"><span>${s.sms_ready ? 'ورود با کد پیامکی روشن است.' : 'ورود با پیامک خاموش است؛ بازدیدکنندگان با ایمیل و رمز وارد می‌شوند.'}</span></div>
				<p class="tp-fine">از پنل سرویس پیامک یک «قالب تأیید» (Verify / خدمات پیامک اعتبارسنجی) بسازید که یک کد در آن قرار می‌گیرد؛ مثلاً «کد ورود شما به جام تخت جمشید: %token%». بعد سرویس، کلید API و نام یا شمارهٔ قالب را این‌جا بنویسید. کلید فقط روی سرور نگه داشته می‌شود و پس از ذخیره فقط چهار نویسهٔ آخرش دیده می‌شود.</p>
				<div class="tp-form-grid">
					<label><span>سرویس پیامک</span><select name="sms_provider">${prov.map(([k, l]) => `<option value="${k}" ${k === s.sms_provider ? 'selected' : ''}>${l}</option>`).join('')}</select></label>
					<label><span>کلید API</span><input name="sms_key" type="password" dir="ltr" value="${H.esc(s.sms_key)}" autocomplete="off" spellcheck="false" placeholder="کلید را از پنل سرویس پیامک کپی کنید"></label>
					<label><span>نام قالب (کاوه‌نگار) یا شمارهٔ قالب (sms.ir)</span><input name="sms_template" dir="ltr" value="${H.esc(s.sms_template)}" autocomplete="off"></label>
					<label data-param ${s.sms_provider === 'smsir' ? '' : 'hidden'}><span>نام متغیر کد در قالب sms.ir</span><input name="sms_param" dir="ltr" value="${H.esc(s.sms_param)}" autocomplete="off"></label>
				</div>
				<div class="tp-row-actions tp-smstest"><input name="test_mobile" dir="ltr" inputmode="tel" placeholder="۰۹۱۲۰۰۰۰۰۰۰" aria-label="شماره برای پیامک آزمایشی"><button type="button" class="tp-btn ghost" data-smstest>${H.icon('phone', 15)}<span>فرستادن پیامک آزمایشی</span></button></div></section>
			<section class="tp-card"><h2>${H.icon('user', 20)} ورود با گوگل</h2>
				<div class="tp-switch-row ${s.google_ready ? '' : 'off'}" data-gsw><span>${s.google_ready ? 'دکمهٔ «ورود با گوگل» در صفحهٔ ورود نشان داده می‌شود.' : 'ورود با گوگل خاموش است.'}</span></div>
				<p class="tp-fine">در console.cloud.google.com یک پروژه بسازید، در «APIs &amp; Services ← OAuth consent screen» نام سایت را بنویسید، بعد در «Credentials ← Create credentials ← OAuth client ID» نوع <b>Web application</b> را انتخاب کنید و دو نشانی زیر را در آن بگذارید. شناسه و رمزی را که گوگل می‌دهد این‌جا بنویسید؛ رمز فقط روی سرور می‌ماند.</p>
				<div class="tp-form-grid tp-copyrows">
					<label><span>Authorized JavaScript origins</span><input readonly dir="ltr" value="${H.esc(s.google_origin || '')}" onclick="this.select()"></label>
					<label><span>Authorized redirect URIs</span><input readonly dir="ltr" value="${H.esc(s.google_back || '')}" onclick="this.select()"></label>
				</div>
				<div class="tp-form-grid">
					<label><span>Client ID</span><input name="google_id" dir="ltr" value="${H.esc(s.google_id || '')}" autocomplete="off" spellcheck="false" placeholder="….apps.googleusercontent.com"></label>
					<label><span>Client secret</span><input name="google_secret" type="password" dir="ltr" value="${H.esc(s.google_secret || '')}" autocomplete="off" spellcheck="false"></label>
				</div>
				<p class="tp-fine">گوگل در ایران فیلتر است؛ بازدیدکننده‌ای که بدون فیلترشکن روی دکمه بزند صفحهٔ گوگل برایش باز نمی‌شود و باید با ایمیل یا پیامک وارد شود.</p></section>
			<div class="tp-savebar is-stick"><button type="submit" class="tp-btn gold">${H.icon('ok')}<span>ذخیرهٔ تنظیمات</span></button></div></form>
			${s.mail ? mailHtml(s.mail) : ''}`;
	}
	// 2026-11-30: outgoing mail (sender + SMTP through the site's own mailbox); its own form and save button
	function mailState(m) {
		return m.ready ? 'ایمیل‌ها با ورود به صندوق ' + m.from + ' فرستاده می‌شوند (SMTP).' : (m.smtp ? 'SMTP روشن است ولی رمز صندوق یا سرور نوشته نشده؛ ایمیل‌ها با روش عادی سرور می‌روند.' : 'ایمیل‌ها با روش عادی سرور و با نام فرستندهٔ زیر می‌روند.');
	}
	function mailHtml(m) {
		const sec = [['ssl', 'SSL — پورت ۴۶۵'], ['tls', 'TLS — پورت ۵۸۷'], ['', 'بدون رمزگذاری — پورت ۲۵']];
		return `<form class="tp-mailset">
			<section class="tp-card"><h2>${H.icon('mail', 20)} ایمیل خروجی</h2>
				<div class="tp-switch-row ${m.ready ? '' : 'off'}" data-msw><span>${H.esc(mailState(m))}</span></div>
				<p class="tp-fine">کد ورود، ایمیل خوش‌آمد، رمز تازه و ایمیل‌های سفارش با این نشانی فرستاده می‌شوند. اگر SMTP روشن باشد، سایت با نام کاربری و رمز همین صندوق (همان رمز وب‌میل) وارد سرور ایمیل می‌شود؛ این مطمئن‌ترین راه برای نرفتن به هرزنامه است. رمز فقط روی سرور می‌ماند و پس از ذخیره دیده نمی‌شود. اگر SMTP روزی جواب ندهد، ایمیل همان لحظه با روش عادی سرور فرستاده می‌شود و خطا در «گزارش رویدادها» ثبت می‌شود.</p>
				<div class="tp-form-grid">
					<label><span>نشانی فرستنده</span><input name="from" type="email" dir="ltr" value="${H.esc(m.from)}" autocomplete="off" spellcheck="false"></label>
					<label><span>نام فرستنده</span><input name="name" value="${H.esc(m.name)}" autocomplete="off"></label>
				</div>
				<label class="tp-check"><input type="checkbox" name="smtp" ${m.smtp ? 'checked' : ''}><span>فرستادن با ورود به صندوق ایمیل (SMTP)<small>پیشنهاد می‌شود؛ رمز صندوق را در cPanel ← Email Accounts می‌توانید عوض کنید.</small></span></label>
				<div class="tp-form-grid" data-smtpf ${m.smtp ? '' : 'hidden'}>
					<label><span>سرور ایمیل</span><input name="host" dir="ltr" value="${H.esc(m.host)}" autocomplete="off" spellcheck="false"></label>
					<label><span>رمزگذاری و پورت</span><select name="secure">${sec.map(([k, l]) => `<option value="${k}" ${k === m.secure ? 'selected' : ''}>${l}</option>`).join('')}</select></label>
					<label><span>نام کاربری <small>(خالی = همان نشانی فرستنده)</small></span><input name="user" dir="ltr" value="${H.esc(m.user)}" autocomplete="off" spellcheck="false" placeholder="${H.esc(m.from)}"></label>
					<label><span>رمز صندوق ایمیل</span><input name="pass" type="password" dir="ltr" value="${H.esc(m.pass)}" autocomplete="new-password" spellcheck="false" placeholder="رمز همان صندوق در وب‌میل"></label>
				</div>
				<div class="tp-row-actions tp-smstest"><input name="test_to" type="email" dir="ltr" value="${H.esc(m.me || '')}" placeholder="name@gmail.com" aria-label="نشانی برای ایمیل آزمایشی"><button type="button" class="tp-btn ghost" data-mailtest>${H.icon('mail', 15)}<span>فرستادن ایمیل آزمایشی</span></button></div>
				<p class="tp-fine">ایمیل آزمایشی را به یک نشانی Gmail بفرستید و ببینید در «Inbox» می‌نشیند یا «Spam». اول ذخیره کنید، بعد آزمایش.</p></section>
			<div class="tp-savebar is-stick"><button type="submit" class="tp-btn gold">${H.icon('ok')}<span>ذخیرهٔ ایمیل خروجی</span></button></div></form>`;
	}
	function wireMail() {
		const f = $('.tp-mailset');
		if (!f) return;
		const PORT = { ssl: 465, tls: 587, '': 25 };
		f.smtp.addEventListener('change', () => { $('[data-smtpf]').hidden = !f.smtp.checked; });
		f.addEventListener('submit', (e) => {
			e.preventDefault();
			H.busy(f.querySelector('[type=submit]'), async () => {
				const out = { from: f.from.value.trim(), name: f.name.value.trim(), smtp: f.smtp.checked, host: f.host.value.trim(), secure: f.secure.value, port: PORT[f.secure.value], user: f.user.value.trim(), pass: f.pass.value };
				const r = await H.apiAny({ path: '/takht-panel/v1/members/mail', method: 'POST', data: { mail: out } });
				f.pass.value = r.mail.pass;
				const sw = f.querySelector('[data-msw]'); sw.classList.toggle('off', !r.mail.ready); sw.querySelector('span').textContent = mailState(r.mail);
				H.toast('ایمیل خروجی ذخیره شد.');
			});
		});
		f.querySelector('[data-mailtest]').addEventListener('click', (e) => H.busy(e.currentTarget, async () => {
			const r = await H.apiAny({ path: '/takht-panel/v1/members/mail-test', method: 'POST', data: { to: f.test_to.value.trim() } });
			H.toast(r.smtp ? 'ایمیل آزمایشی با SMTP فرستاده شد. صندوق ' + f.test_to.value.trim() + ' را ببینید.' : 'ایمیل آزمایشی با روش عادی سرور فرستاده شد.');
		}));
	}
	function wireSettings(s) {
		wireMail();
		const f = $('.tp-memset');
		f.sms_provider.addEventListener('change', () => { $('[data-param]').hidden = f.sms_provider.value !== 'smsir'; });
		f.addEventListener('submit', (e) => {
			e.preventDefault();
			H.busy(f.querySelector('[type=submit]'), async () => {
				const out = { register: f.register.checked, comments: f.comments.checked, sms_provider: f.sms_provider.value, sms_key: f.sms_key.value, sms_template: f.sms_template.value, sms_param: f.sms_param.value, google_id: f.google_id.value, google_secret: f.google_secret.value };
				const r = await H.apiAny({ path: '/takht-panel/v1/members/settings', method: 'POST', data: { settings: out } });
				H.toast('تنظیمات ذخیره شد.' + (r.settings.sms_ready ? ' ورود با پیامک روشن است.' : ''));
				f.sms_key.value = r.settings.sms_key;
				f.google_secret.value = r.settings.google_secret;
				const gw = f.querySelector('[data-gsw]'); gw.classList.toggle('off', !r.settings.google_ready);
				gw.querySelector('span').textContent = r.settings.google_ready ? 'دکمهٔ «ورود با گوگل» در صفحهٔ ورود نشان داده می‌شود.' : 'ورود با گوگل خاموش است.';
				const sw = f.querySelector('.tp-switch-row'); sw.classList.toggle('off', !r.settings.sms_ready);
				sw.querySelector('span').textContent = r.settings.sms_ready ? 'ورود با کد پیامکی روشن است.' : 'ورود با پیامک خاموش است؛ بازدیدکنندگان با ایمیل و رمز وارد می‌شوند.';
			});
		});
		f.querySelector('[data-smstest]').addEventListener('click', (e) => H.busy(e.currentTarget, async () => {
			await H.apiAny({ path: '/takht-panel/v1/members/sms-test', method: 'POST', data: { mobile: f.test_mobile.value } });
			H.toast('پیامک آزمایشی فرستاده شد (کد ۱۲۳۴۵). اگر رسید، ورود با پیامک آماده است.');
		}));
	}

	/* ---------------- comments ---------------- */
	EXT.comments = async function (params, helpers) {
		H = helpers;
		if (params.state) { C.state = params.state; C.page = 1; }
		H.main.innerHTML = H.loading(5);
		const d = await H.api({ path: '/takht-panel/v1/comments?' + H.qs({ state: C.state, page: C.page }) });
		H.setCount('comments', d.counts.hold || 0);
		const SEG = [['hold', 'منتظر تأیید'], ['approve', 'منتشرشده'], ['spam', 'هرزنامه'], ['trash', 'زباله‌دان']];
		const card = (c) => `
			<article class="tp-cmt is-${c.state}" data-id="${c.id}">
				<header><span class="tp-mem-ava" aria-hidden="true">${H.esc((c.author || 'ع').slice(0, 1))}</span><b>${H.esc(c.author)}</b>${c.staff ? '<em class="tp-pill gold">تخت جمشید</em>' : ''}<small>${H.jtime(c.date)}</small>
					<a href="${H.esc(c.link)}#${c.state === 'approve' ? 'cm-' + c.id : 'comments'}" target="_blank" rel="noopener">${H.esc(c.title)}</a></header>
				${c.parent ? `<p class="tp-cmt-parent">در پاسخ به ${H.esc(c.parent.author)}: «${H.esc(c.parent.text)}»</p>` : ''}
				<p class="tp-cmt-text">${H.esc(c.text).replace(/\n/g, '<br>')}</p>
				<footer>
					${c.state === 'hold' ? `<button type="button" class="tp-btn gold sm" data-do="approve">${H.icon('ok', 15)}<span>تأیید و انتشار</span></button>` : ''}
					${c.state === 'approve' ? `<button type="button" class="tp-btn ghost sm" data-do="hold">${H.icon('undo', 15)}<span>برداشتن از سایت</span></button>` : ''}
					${c.state === 'trash' || c.state === 'spam' ? `<button type="button" class="tp-btn ghost sm" data-do="${c.state === 'trash' ? 'restore' : 'hold'}">${H.icon('undo', 15)}<span>بازگرداندن</span></button>` : ''}
					${c.state !== 'trash' && c.state !== 'spam' ? `<button type="button" class="tp-btn ghost sm" data-reply>${H.icon('edit', 15)}<span>پاسخ</span></button>` : ''}
					${c.state !== 'spam' ? `<button type="button" class="tp-btn ghost sm" data-do="spam"><span>هرزنامه</span></button>` : ''}
					${c.state !== 'trash' ? `<button type="button" class="tp-icon" data-do="trash" title="انتقال به زباله‌دان" aria-label="انتقال به زباله‌دان">${H.icon('trash')}</button>` : ''}
				</footer>
				<form class="tp-cmt-reply" hidden><textarea name="text" rows="3" placeholder="پاسخ شما با نام «تخت جمشید» زیر همین نظر منتشر می‌شود؛ نظر هم با آن تأیید می‌شود."></textarea><div class="tp-row-actions"><button type="submit" class="tp-btn gold sm">فرستادن پاسخ</button><button type="button" class="tp-btn ghost sm" data-cancel>انصراف</button></div></form>
			</article>`;
		H.main.innerHTML = `
			<section class="tp-card"><h2>${H.icon('chat', 22)} نظرهای خوانندگان</h2>
				<p>نظرهایی که عضوهای سایت زیر مقاله‌ها نوشته‌اند. هیچ نظری بدون تأیید شما روی سایت نمی‌رود. پاسخ شما با نشان «تخت جمشید» زیر همان نظر نمایش داده می‌شود.</p>
				<div class="tp-seg">${SEG.map(([k, l]) => `<a href="#comments?state=${k}" class="${k === C.state ? 'on' : ''}"><b>${H.num(d.counts[k] || 0)}</b><span>${l}</span></a>`).join('')}</div></section>
			<div class="tp-result">${d.items.length ? `<div class="tp-cmts">${d.items.map(card).join('')}</div>${H.pager(C.page, d.pages)}` : H.empty(C.state === 'hold' ? 'نظر تازه‌ای منتظر نیست' : 'این بخش خالی است', C.state === 'hold' ? 'نظرهای تازهٔ عضوها این‌جا می‌آیند.' : '')}</div>`;
		$$('[data-go]').forEach((b) => b.addEventListener('click', () => { C.page = Number(b.dataset.go); EXT.comments({}, H).catch(H.fail); }));
		$$('.tp-cmt').forEach((el) => {
			const id = el.dataset.id, send = (data) => H.apiAny({ path: '/takht-panel/v1/comments/' + id, method: 'POST', data });
			el.querySelectorAll('[data-do]').forEach((b) => b.addEventListener('click', () => H.busy(b, async () => {
				await send({ do: b.dataset.do });
				const msg = { approve: 'منتشر شد.', hold: 'از سایت برداشته شد.', spam: 'به هرزنامه رفت.', trash: 'به زباله‌دان رفت.', restore: 'بازگردانده شد.' }[b.dataset.do];
				H.toast(msg); el.classList.add('is-gone'); setTimeout(() => EXT.comments({}, H).catch(H.fail), 280);
			})));
			const rf = el.querySelector('.tp-cmt-reply'), rb = el.querySelector('[data-reply]');
			if (rb) rb.addEventListener('click', () => { rf.hidden = false; rf.text.focus(); });
			rf.querySelector('[data-cancel]').addEventListener('click', () => { rf.hidden = true; });
			rf.addEventListener('submit', (e) => { e.preventDefault(); H.busy(rf.querySelector('[type=submit]'), async () => { await send({ do: 'reply', text: rf.text.value }); H.toast('پاسخ منتشر شد.'); EXT.comments({}, H).catch(H.fail); }); });
		});
	};
})();
