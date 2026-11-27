/* shop — filters, detail view and purchase request for «فروشگاه جام تخت جمشید» (see inc/shop.php).
   A request is sent to the site's visitor-report endpoint as kind «order» and lands in «پنل ← فروشگاه ← سفارش‌ها»;
   nothing is paid online. */
(function () {
	'use strict';
	var dataEl = document.getElementById('shopData');
	if (!dataEl) return;
	var data = {};
	try { data = JSON.parse(dataEl.textContent) || {}; } catch (e) { return; }
	var cfg = window.TGShop || {}, t0 = Date.now();
	var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
	// signed-in members (inc/account.php): their nonce goes along, so an order is linked to the account and «حساب من» can open its payment step
	var accH = function (h) { h = h || {}; if (window.TG_ACC && window.TG_ACC.nonce) h['X-WP-Nonce'] = window.TG_ACC.nonce; return h; };
	var svg = function (d, s) { return '<svg viewBox="0 0 24 24" width="' + (s || 18) + '" height="' + (s || 18) + '" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + d + '</svg>'; };
	var I = {
		user: '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
		phone: '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2Z"/>',
		note: '<path d="M4 5h16v11H8l-4 4V5Z"/>',
		send: '<path d="M21 3 10 14M21 3l-7 18-4-7-7-4 18-7Z"/>',
		photo: '<rect x="3" y="5" width="18" height="15" rx="2"/><circle cx="9" cy="11" r="2"/><path d="m21 17-5-5-9 8"/>'
	};

	/* ---------- filters ---------- */
	var bar = document.getElementById('shopFilters'), grid = document.getElementById('shopGrid'), empty = document.getElementById('shopEmpty');
	if (bar && grid) {
		bar.addEventListener('click', function (e) {
			var b = e.target.closest('[data-f]'); if (!b) return;
			var f = b.dataset.f, shown = 0;
			bar.querySelectorAll('[data-f]').forEach(function (x) { var on = x === b; x.classList.toggle('active', on); x.setAttribute('aria-pressed', String(on)); });
			grid.querySelectorAll('.shop-card').forEach(function (c) {
				var ok = f === 'all' || (f === 'avail' && c.dataset.sold === '0') || (f === 'sold' && c.dataset.sold === '1') || c.dataset.kind === f;
				c.classList.toggle('is-hidden', !ok);
				c.classList.remove('is-in');
				if (ok) { void c.offsetWidth; c.style.animationDelay = Math.min(shown, 10) * 40 + 'ms'; c.classList.add('is-in'); shown++; }
			});
			if (empty) empty.hidden = shown > 0;
		});
	}

	/* ---------- dialog ---------- */
	var dlg = document.createElement('dialog');
	dlg.className = 'shop-dlg'; dlg.dir = 'rtl';
	document.body.appendChild(dlg);
	dlg.addEventListener('click', function (e) {
		if (e.target === dlg || e.target.closest('[data-x]')) { dlg.close(); return; }
		var o = e.target.closest('[data-go-order]'); if (o) order(o.dataset.goOrder);
	});
	function show(html, label) {
		dlg.setAttribute('aria-label', label);
		dlg.innerHTML = '<button type="button" class="shop-dlg-x" data-x aria-label="بستن">×</button>' + html;
		if (!dlg.open) { if (dlg.showModal) dlg.showModal(); else dlg.setAttribute('open', ''); }
		dlg.scrollTop = 0;
	}
	function priceHtml(it) {
		return it.price ? '<b class="shop-price">' + esc(it.price.replace(/ تومان$/, '')) + ' <small>تومان</small></b>' : '<b class="shop-price is-ask">قیمت با استعلام</b>';
	}
	var BAG = '<path d="M5.6 8.5h12.8l-1 10.3a2 2 0 0 1-2 1.8H8.6a2 2 0 0 1-2-1.8l-1-10.3Z"/><path d="M9 11V7.2a3 3 0 0 1 6 0V11"/>', BOLT = '<path d="M5.6 8.5h12.8l-1 10.3a2 2 0 0 1-2 1.8H8.6a2 2 0 0 1-2-1.8l-1-10.3Z"/><path d="M9.2 8.5V7.2a2.8 2.8 0 0 1 5.6 0v1.3"/><path d="m12.9 11.2-2.6 3.9h2.2l-.9 3 2.8-4.1h-2.2l.7-2.8Z" fill="currentColor" stroke-width="1.1"/>';
	function buyBtn(code, sold, attr, now, held) {
		return '<button type="button" class="shop-buy is-lg' + (sold || held ? ' is-alt' : '') + (now ? ' is-now' : '') + '" ' + attr + '="' + esc(code) + '"><span class="shop-buy-ico">' + svg(now ? BOLT : BAG, 18) + '</span><span class="shop-buy-t">' + (sold ? 'سراغ مشابهش را بگیرید' : held ? 'رزرو شده؛ خبرم کنید' : now ? 'خرید آنی' : 'درخواست خرید') + '</span></button>';
	}
	function contactsHtml(title) {
		var c = cfg.contacts || [];
		if (!c.length) return '';
		return '<div class="shop-contacts"><span>' + esc(title) + '</span>' + c.map(function (x) {
			var ext = x.type === 'telegram' || x.type === 'whatsapp';
			return '<a class="shop-contact" href="' + esc(x.href) + '"' + (ext ? ' target="_blank" rel="noopener"' : '') + '><small>' + esc(x.label) + '</small><bdi>' + esc(x.text) + '</bdi></a>';
		}).join('') + '</div>';
	}

	function detail(code) {
		var it = data[code]; if (!it) return;
		var specs = it.specs.map(function (s) { return '<dt>' + esc(s[0]) + '</dt><dd>' + esc(s[1]) + '</dd>'; }).join('');
		var pts = it.points.length ? '<ul class="shop-points">' + it.points.map(function (p) { return '<li>' + esc(p) + '</li>'; }).join('') + '</ul>' : '';
		show('<div class="shop-detail"><div class="shop-detail-art"><img src="' + esc(it.img) + '" alt="' + esc(it.title) + '"></div>' +
			'<div class="shop-detail-copy"><span class="shop-kind">' + esc(it.kind) + ' · آیتم ' + esc(it.code) + (it.sold ? ' · <span style="color:var(--brick)">فروخته شد</span>' : '') + '</span>' +
			'<h3>' + esc(it.title) + '</h3><dl>' + specs + '</dl>' + pts +
			(it.note ? '<p class="shop-featured-note">' + esc(it.note) + '</p>' : '') +
			(it.link ? '<a class="shop-src" href="' + esc(it.link) + '">متن کامل این آیتم در آرشیو ←</a>' : '') +
			'<div class="shop-foot">' + priceHtml(it) + (cfg.report ? buyBtn(code, it.sold, 'data-go-order', !!(cfg.pay && it.pay && !it.held && !it.sold), !!it.held) : '') + '</div>' +
			'</div></div>', it.title);
	}

	function field(name, label, icon, opts) {
		opts = opts || {};
		var tag = opts.area ? '<textarea name="' + name + '" rows="3" maxlength="1500" placeholder=" "></textarea>'
			: '<input name="' + name + '" maxlength="' + (opts.max || 120) + '" placeholder=" "' + (opts.attrs || '') + '>';
		return '<label class="shop-field">' + svg(I[icon], 18) + tag + '<span>' + label + '</span></label>';
	}

	function order(code) {
		var it = data[code]; if (!it) return;
		if (!cfg.report) { detail(code); return; }
		var pays = !!(cfg.pay && it.pay && !it.held && !it.sold);
		var title = it.sold ? 'درخواست آیتم مشابه' : it.held ? 'خبرم کنید اگر آزاد شد' : pays ? 'خرید آنی' : 'درخواست خرید';
		show('<div class="shop-order">' +
			'<div class="shop-order-art"><img src="' + esc(it.img) + '" alt=""><div class="shop-order-cap"><small>' + esc(it.kind) + ' · آیتم ' + esc(it.code) + '</small><b>' + esc(it.title) + '</b>' +
				(it.price ? '<span class="shop-order-tag">' + esc(it.price) + '</span>' : '<span class="shop-order-tag is-ask">قیمت با استعلام</span>') + '</div></div>' +
			'<form class="shop-form" novalidate><h3>' + title + '</h3>' +
				(pays ? '<ol class="shop-steps"><li class="on">ثبت سفارش</li><li>کارت‌به‌کارت</li><li>تأیید و ارسال</li></ol>'
					: '<ol class="shop-steps"><li class="on">ثبت درخواست</li><li>تماس و تأیید</li><li>واریز و ارسال</li></ol>') +
				(it.held ? '<p class="shop-held-note">این آیتم برای خریدار دیگری رزرو شده و منتظر واریز اوست. اگر مهلتش بگذرد یا لغو شود، با شما تماس می‌گیریم.</p>' : '') +
				field('name', 'نام شما', 'user', { max: 80, attrs: ' autocomplete="name"' }) +
				field('contact', 'شمارهٔ تماس یا ایمیل <em>(ضروری)</em>', 'phone', { attrs: ' autocomplete="tel" dir="auto" required' }) +
				field('note', 'توضیح (اختیاری): شهر شما، یا شماره‌های خاصی که می‌خواهید', 'note', { area: true }) +
				'<div class="hp" aria-hidden="true"><label>وب‌سایت<input name="website" tabindex="-1" autocomplete="off"></label></div>' +
				'<button type="submit" class="shop-send">' + svg(I.send, 18) + '<i class="spin" aria-hidden="true"></i><span>' + (pays ? 'ثبت سفارش و دیدن شمارهٔ کارت' : 'فرستادن درخواست') + '</span></button>' +
				'<p class="shop-form-msg" role="status"></p>' +
				(pays ? '<p class="shop-form-fine">پس از ثبت، مبلغ و شمارهٔ کارت فروشگاه نشان داده می‌شود و آیتم ' + esc(cfg.payHours || '۲۴') + ' ساعت برای شما رزرو می‌ماند. راه تماس شما فقط برای همین سفارش به کار می‌رود.</p>'
					: '<p class="shop-form-fine">این درخواست، خرید قطعی نیست. پس از تماس ما و تأیید موجودی و قیمت، خرید با واریز به حساب مجموعه انجام می‌شود. راه تماس شما فقط برای همین درخواست به کار می‌رود.</p>') +
			'</form></div>', title + ' ' + it.title);
		var f = dlg.querySelector('form'), msg = f.querySelector('.shop-form-msg'), btn = f.querySelector('.shop-send');
		var me = window.TG_ACC && window.TG_ACC.user;
		if (me) { f.elements.name.value = me.name !== 'عضو تخت جمشید' ? me.name : ''; f.elements.contact.value = me.mobile || me.email || ''; }
		setTimeout(function () { (me && f.elements.name.value ? f.elements.note || f.elements.name : f.elements.name).focus(); }, 80);
		f.elements.contact.addEventListener('input', function () { this.closest('.shop-field').classList.remove('bad'); });
		f.addEventListener('submit', function (e) {
			e.preventDefault();
			var contact = f.elements.contact.value.trim();
			if (contact.length < 5) { msg.className = 'shop-form-msg bad'; msg.textContent = 'لطفاً شمارهٔ تماس یا ایمیل خود را بنویسید تا بتوانیم با شما تماس بگیریم.'; f.elements.contact.closest('.shop-field').classList.add('bad'); f.elements.contact.focus(); return; }
			btn.classList.add('is-busy'); btn.querySelector('span').textContent = 'در حال فرستادن…'; msg.className = 'shop-form-msg'; msg.textContent = '';
			var text = title + ' — آیتم ' + it.code + ': ' + it.title + (it.price ? '\nقیمت درج‌شده: ' + it.price : '\nقیمت: با استعلام') +
				(f.elements.note.value.trim() ? '\n\nتوضیح خریدار:\n' + f.elements.note.value.trim() : '');
			fetch(cfg.report, {
				method: 'POST', credentials: 'same-origin', headers: accH({ 'Content-Type': 'application/json' }),
				body: JSON.stringify({ kind: 'order', post: cfg.page, item: it.raw || code, message: text, name: f.elements.name.value.trim(), contact: contact, website: f.elements.website.value, elapsed: Date.now() - t0 })
			}).then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); }).then(function (res) {
				if (!res.ok) throw new Error((res.j && res.j.message) || 'خطا');
				if (res.j && res.j.pay) payStep(res.j.pay, res.j.pay.token); else done(it);
			}).catch(function (err) {
				btn.classList.remove('is-busy'); btn.querySelector('span').textContent = 'فرستادن درخواست'; msg.className = 'shop-form-msg bad';
				msg.textContent = err && err.message && err.message !== 'Failed to fetch' ? err.message : 'فرستادن ممکن نشد. اتصال اینترنت را بررسی کنید و دوباره تلاش کنید.';
			});
		});
	}

	function done(it) {
		var bits = '';
		if (!reduce) for (var k = 0; k < 18; k++) {
			var a = (k / 18) * Math.PI * 2, d = 90 + (k % 3) * 40;
			bits += '<i style="--x:' + Math.round(Math.cos(a) * d) + 'px;--y:' + Math.round(Math.sin(a) * d - 30) + 'px;--r:' + (k * 47) + 'deg;--d:' + (k % 4) * 40 + 'ms;' + (k % 2 ? 'background:#c65f3f' : '') + '"></i>';
		}
		show('<div class="shop-done"><div class="shop-confetti" aria-hidden="true">' + bits + '</div>' +
			'<svg class="check" viewBox="0 0 84 84" aria-hidden="true"><circle class="ring" cx="42" cy="42" r="38"/><path class="tick" d="m27 43 10 10 20-22"/></svg>' +
			'<h3>درخواست شما رسید</h3><p>«' + esc(it.title) + '»<br>' + esc(cfg.success || 'به‌زودی با شما تماس می‌گیریم.') + '</p>' +
			contactsHtml('اگر عجله دارید:') +
			'<button type="button" class="btn btn-ghost" data-x>بستن</button></div>', 'درخواست ثبت شد');
	}

	/* ---------- card-to-card (2026-11-27; server: inc/shop-pay.php) ----------
	   After the order: amount + the shop's card + deadline, then the buyer reports the transfer (tracking number, last 4
	   digits of their own card, time). A link with the order's secret brings the buyer back to this step later. */
	function backLink(p, token) { var u = cfg.url || (location.origin + location.pathname); return u + (u.indexOf('?') < 0 ? '?' : '&') + 'tg_pay=' + p.order + '.' + encodeURIComponent(token); }
	function copyBtn(v, label) { return '<button type="button" class="shop-copy" data-copy="' + esc(v) + '">' + esc(label || 'کپی') + '</button>'; }
	dlg.addEventListener('click', function (e) {
		var c = e.target.closest('[data-copy]'); if (!c) return;
		var v = /^https?:/.test(c.dataset.copy) ? c.dataset.copy : c.dataset.copy.replace(/\s/g, '');
		(navigator.clipboard ? navigator.clipboard.writeText(v) : Promise.reject()).then(function () { var was = c.dataset.label || (c.dataset.label = c.textContent); c.textContent = 'کپی شد ✓'; setTimeout(function () { c.textContent = was; }, 1600); }, function () { window.prompt('کپی کنید:', v); });
	});
	function payStep(p, token) {
		if (p.state === 'reported') { payDone(p, token); return; }
		if (p.state === 'paid' || p.state === 'sent' || p.state === 'cancelled') {
			show('<div class="shop-done"><h3>' + (p.state === 'cancelled' ? 'این سفارش لغو شده است' : p.state === 'sent' ? 'سفارش شما فرستاده شد' : 'واریز شما تأیید شد') + '</h3><p>سفارش ' + esc(p.number) + (p.item ? '، «' + esc(p.item.title) + '»' : '') + '</p>' + contactsHtml('پرسشی دارید؟') + '<button type="button" class="btn btn-ghost" data-x>بستن</button></div>', 'سفارش ' + p.number);
			return;
		}
		var it = p.item || {};
		show('<div class="shop-pay">' +
			'<ol class="shop-steps"><li class="done">ثبت سفارش</li><li class="on">کارت‌به‌کارت</li><li>تأیید و ارسال</li></ol>' +
			'<header class="shop-pay-head"><small>سفارش شمارهٔ ' + esc(p.number) + (it.title ? '<br><b>' + esc(it.title) + '</b>' : '') + '</small>' +
				'<div class="shop-pay-amount"><span>مبلغ قابل پرداخت</span><b>' + esc(p.amount_fa) + ' <small>تومان</small></b>' + copyBtn(String(p.amount)) + '</div>' +
				(p.ship ? '<p class="shop-pay-ship">شامل ' + esc(p.ship) + ' تومان هزینهٔ ارسال</p>' : '<p class="shop-pay-ship">هزینهٔ ارسال جداگانه حساب می‌شود.</p>') + '</header>' +
			(p.card && cfg.banks && /پاسارگاد/.test(p.bank || '') ? '<div class="shop-paycard is-photo" role="img" aria-label="' + esc('کارت ' + p.bank) + '" style="--card:url(' + esc(cfg.banks) + 'card-pasargad.webp)">' +
				'<b class="pcp-num" dir="ltr">' + esc(p.card).split(' ').map(function (g) { return '<span>' + g + '</span>'; }).join('') + '</b>' +
				(p.holder ? '<span class="pcp-name">' + esc(p.holder) + '</span>' : '') + '</div>' +
				'<div class="shop-paycard-acts">' + copyBtn(p.card, 'کپی شمارهٔ کارت') + '</div>'
			: p.card ? '<div class="shop-paycard is-bank"><i class="pc-streak" aria-hidden="true"></i>' +
				'<div class="pc-head"><b>' + esc(p.bank || 'کارت فروشگاه') + '</b><small>کارت نقدی</small></div>' +
				(cfg.banks ? '<img class="pc-badge" src="' + esc(cfg.banks) + 'card-chip-blue.webp" alt="" aria-hidden="true">' : '') +
				(/پاسارگاد/.test(p.bank || '') && cfg.banks ? '<img class="pc-logo2" src="' + esc(cfg.banks) + 'bank-pasargad.webp" alt="" aria-hidden="true">' : '') +
				'<i class="pc-arrow2" aria-hidden="true"></i>' +
				'<b class="pc-box" dir="ltr">' + esc(p.card).split(' ').map(function (g) { return '<span>' + g + '</span>'; }).join('') + '</b>' +
				(p.holder ? '<span class="pc-name">' + esc(p.holder) + '</span>' : '') +
				(cfg.banks ? '<span class="pc-roses" aria-hidden="true">' + new Array(11).join('<img src="' + esc(cfg.banks) + 'card-rosette.webp" alt="">') + '</span>' : '') + '</div>' +
				'<div class="shop-paycard-acts">' + copyBtn(p.card, 'کپی شمارهٔ کارت') + '</div>' : '') +
			(p.sheba ? '<p class="shop-pay-sheba">شبا: <bdi dir="ltr">' + esc(p.sheba) + '</bdi> ' + copyBtn(p.sheba) + '</p>' : '') +
			'<p class="shop-pay-until' + (p.expired ? ' bad' : '') + '">' + (p.expired ? 'مهلت رزرو این سفارش گذشته است؛ اگر هنوز واریز نکرده‌اید، پیش از واریز با فروشگاه تماس بگیرید.' : 'این آیتم تا ' + esc(p.until) + ' برای شما رزرو است.') + '</p>' +
			(p.note ? '<p class="shop-pay-note">' + esc(p.note) + '</p>' : '') +
			'<form class="shop-form shop-payform" novalidate><h3>واریز کردید؟ عکس رسید را بفرستید</h3>' +
				'<label class="shop-rdrop"><input type="file" name="receipt" accept="image/jpeg,image/png,image/webp">' +
					'<span class="shop-rdrop-in">' + svg(I.photo, 30) + '<b>عکس یا اسکرین‌شات رسید را انتخاب کنید</b><small>JPG، PNG یا WebP؛ تا ۸ مگابایت</small></span>' +
					'<img class="shop-rdrop-img" alt="پیش‌نمایش رسید" hidden><span class="shop-rdrop-change" hidden>عوض کردن عکس</span></label>' +
				'<button type="submit" class="shop-send" disabled>' + svg(I.send, 18) + '<i class="spin" aria-hidden="true"></i><span>فرستادن رسید</span></button>' +
				'<p class="shop-form-msg" role="status"></p>' +
				'<p class="shop-form-fine">اگر الان واریز نمی‌کنید، این نشانی را نگه دارید تا بعداً برگردید: ' +
					'<a href="' + esc(backLink(p, token)) + '">پیوند همین سفارش</a> ' + copyBtn(backLink(p, token), 'کپی پیوند') + '</p>' +
			'</form></div>', 'پرداخت سفارش ' + p.number);
		var f = dlg.querySelector('.shop-payform'), msg = f.querySelector('.shop-form-msg'), btn = f.querySelector('.shop-send');
		var inp = f.elements.receipt, drop = f.querySelector('.shop-rdrop'), prev = f.querySelector('.shop-rdrop-img'), url = '';
		function pick(file) {
			msg.className = 'shop-form-msg'; msg.textContent = '';
			if (!file) return;
			if (!/^image\/(jpeg|png|webp)$/.test(file.type)) { msg.className = 'shop-form-msg bad'; msg.textContent = 'فقط عکس JPG، PNG یا WebP.'; btn.disabled = true; return; }
			if (file.size > 8 * 1024 * 1024) { msg.className = 'shop-form-msg bad'; msg.textContent = 'عکس بزرگ‌تر از ۸ مگابایت است.'; btn.disabled = true; return; }
			if (url) URL.revokeObjectURL(url);
			url = URL.createObjectURL(file); prev.src = url; prev.hidden = false; drop.classList.add('has');
			f.querySelector('.shop-rdrop-change').hidden = false; btn.disabled = false;
		}
		inp.addEventListener('change', function () { pick(inp.files[0]); });
		['dragenter', 'dragover'].forEach(function (t) { drop.addEventListener(t, function (e) { e.preventDefault(); drop.classList.add('over'); }); });
		['dragleave', 'drop'].forEach(function (t) { drop.addEventListener(t, function () { drop.classList.remove('over'); }); });
		drop.addEventListener('drop', function (e) { e.preventDefault(); var fl = e.dataTransfer && e.dataTransfer.files; if (fl && fl[0]) { try { inp.files = fl; } catch (er) { /* old browsers */ } pick(fl[0]); } });
		f.addEventListener('submit', function (e) {
			e.preventDefault();
			var file = inp.files && inp.files[0];
			if (!file) { msg.className = 'shop-form-msg bad'; msg.textContent = 'اول عکس رسید را انتخاب کنید.'; return; }
			var fd = new FormData(); fd.append('order', p.order); fd.append('t', token); fd.append('receipt', file);
			btn.classList.add('is-busy'); btn.disabled = true; msg.className = 'shop-form-msg'; msg.textContent = 'در حال فرستادن…';
			fetch(cfg.pay, { method: 'POST', credentials: 'same-origin', headers: accH(), body: fd })
				.then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
				.then(function (res) { if (!res.ok) throw new Error((res.j && res.j.message) || 'خطا'); payDone(res.j, token); })
				.catch(function (err) { btn.classList.remove('is-busy'); btn.disabled = false; msg.className = 'shop-form-msg bad'; msg.textContent = err && err.message && err.message !== 'Failed to fetch' ? err.message : 'فرستادن ممکن نشد. اتصال اینترنت را بررسی کنید و دوباره تلاش کنید.'; });
		});
	}
	function payDone(p, token) {
		show('<div class="shop-done"><svg class="check" viewBox="0 0 84 84" aria-hidden="true"><circle class="ring" cx="42" cy="42" r="38"/><path class="tick" d="m27 43 10 10 20-22"/></svg>' +
			'<ol class="shop-steps"><li class="done">ثبت سفارش</li><li class="done">کارت‌به‌کارت</li><li class="on">تأیید و ارسال</li></ol>' +
			'<h3>رسید شما ثبت شد</h3><p>سفارش ' + esc(p.number) + (p.item ? '، «' + esc(p.item.title) + '»' : '') + '<br>' +
			(p.reported && p.reported.receipt ? 'عکس رسید شما به دست ما رسید.<br>' : p.reported && p.reported.ref ? 'شمارهٔ پیگیری: <bdi dir="ltr">' + esc(p.reported.ref) + '</bdi><br>' : '') +
			'پس از بررسی حساب، سفارش تأیید و با پست سفارشی فرستاده می‌شود. آیتم تا آن موقع برای شما رزرو است.</p>' +
			contactsHtml('پرسشی دارید؟') +
			'<button type="button" class="btn btn-ghost" data-x>بستن</button></div>', 'واریز ثبت شد');
	}
	// back from the order's link (?tg_pay=ID.TOKEN): open its payment step
	(function () {
		var m = /[?&]tg_pay=(\d+)\.([^&#]+)/.exec(location.search); if (!m || !cfg.pay) return;
		var id = m[1], token = decodeURIComponent(m[2]);
		fetch(cfg.pay + (cfg.pay.indexOf('?') < 0 ? '?' : '&') + 'order=' + id + '&t=' + encodeURIComponent(token), { credentials: 'same-origin', headers: accH() })
			.then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
			.then(function (res) { if (!res.ok) throw new Error((res.j && res.j.message) || ''); payStep(res.j, token); })
			.catch(function (err) { show('<div class="shop-done"><h3>سفارش پیدا نشد</h3><p>' + esc(err.message || 'این پیوند کامل نیست.') + '</p>' + contactsHtml('برای پیگیری:') + '<button type="button" class="btn btn-ghost" data-x>بستن</button></div>', 'سفارش'); });
	})();

	document.addEventListener('click', function (e) {
		var host = e.target.closest('[data-code]'); if (!host || dlg.contains(host)) return;
		if (e.target.closest('[data-shop-order]')) { order(host.dataset.code); }
		else if (e.target.closest('[data-shop-open]')) { detail(host.dataset.code); }
	});
})();
