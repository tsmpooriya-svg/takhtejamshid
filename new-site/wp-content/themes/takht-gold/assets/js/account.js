/* Visitor accounts (2026-11-27). Server: inc/account.php (REST takht/v1/account/*, takht/v1/comments).
   The sign-in card follows two 21st.dev components, code-retrieved 2026-11-27 and rewritten as plain JS in the
   site's own look: «Magic Link and OTP Code Login Form» (dhxwhy: code boxes with paste and SMS autofill, automatic
   verify, shake on a wrong code, resend countdown, success stamp) and «Sign Up Flow» (romanvasnev: email | phone
   switch with a sliding pill, password checklist, steps that slide in with a blur, the card's height easing between
   steps). Also here: «نشان کردن» buttons, reading progress + «ادامه از همان‌جا», the comment form, the /account/ page. */
(function () {
	'use strict';
	var A = window.TG_ACC;
	if (!A) return;
	// wp_localize_script sends every scalar as text: "0" / "" must not read as true
	A.resume = Number(A.resume) || 0; A.post = Number(A.post) || 0;
	A.sms = A.sms === true || A.sms === '1'; A.register = A.register === true || A.register === '1'; A.comments = A.comments === true || A.comments === '1';
	var reduce = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
	var FA = '۰۱۲۳۴۵۶۷۸۹';
	var fa = function (s) { return String(s).replace(/[0-9]/g, function (d) { return FA[d]; }); };
	var en = function (s) { return String(s).replace(/[۰-۹]/g, function (d) { return FA.indexOf(d); }).replace(/[٠-٩]/g, function (d) { return '٠١٢٣٤٥٦٧٨٩'.indexOf(d); }); };
	var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
	var $ = function (s, r) { return (r || document).querySelector(s); };
	var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
	var EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
	var mobileOk = function (v) { var d = en(v).replace(/\D/g, ''); if (/^0098/.test(d)) d = d.slice(4); else if (/^98/.test(d) && d.length === 12) d = d.slice(2); if (d.length === 10 && d[0] === '9') d = '0' + d; return /^09\d{9}$/.test(d) ? d : ''; };

	function api(path, data, method) {
		var h = { 'Content-Type': 'application/json' };
		if (A.nonce) h['X-WP-Nonce'] = A.nonce;
		return fetch(A.api + path, { method: method || 'POST', credentials: 'same-origin', headers: h, body: method === 'GET' ? undefined : JSON.stringify(data || {}) })
			.then(function (r) { return r.json().catch(function () { return {}; }).then(function (j) { if (!r.ok) { var e = new Error((j && j.message) || 'خطایی پیش آمد. دوباره تلاش کنید.'); e.code = j && j.code; throw e; } return j; }); }, function () { throw new Error('اتصال برقرار نشد. اینترنت را بررسی کنید و دوباره تلاش کنید.'); });
	}

	/* ---------- toast ---------- */
	var toastEl;
	function toast(msg) {
		if (!toastEl) { toastEl = document.createElement('div'); toastEl.className = 'acc-toast'; toastEl.setAttribute('role', 'status'); document.body.appendChild(toastEl); }
		toastEl.textContent = msg; toastEl.classList.add('on');
		clearTimeout(toastEl.t); toastEl.t = setTimeout(function () { toastEl.classList.remove('on'); }, 2600);
	}

	/* ---------- icons ---------- */
	var I = {
		user: '<circle cx="12" cy="8" r="3.6"/><path d="M5 20a7 7 0 0 1 14 0"/>',
		mail: '<rect x="3" y="5" width="18" height="14" rx="2.5"/><path d="m4 7 8 6 8-6"/>',
		phone: '<rect x="7" y="2.5" width="10" height="19" rx="2.5"/><path d="M11 18.5h2"/>',
		lock: '<rect x="5" y="10.5" width="14" height="10" rx="2"/><path d="M8 10.5V8a4 4 0 0 1 8 0v2.5"/>',
		eye: '<path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="3"/>',
		back: '<path d="m9 5 7 7-7 7"/>',
		check: '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
		sms: '<path d="M4 5h16v11H9l-5 4V5Z"/><path d="M8 9.5h.01M12 9.5h.01M16 9.5h.01"/>'
	};
	var svg = function (n, s) { return '<svg viewBox="0 0 24 24" width="' + (s || 20) + '" height="' + (s || 20) + '" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + I[n] + '</svg>'; };
	var LOGO = '<span class="acc-logo" aria-hidden="true"></span>';

	/* ================================================================
	   The sign-in / sign-up card
	   ================================================================ */
	function AuthCard(host, opts) {
		/* 2026-11-28 (owner: «برای ورود و ثبت نام کاربران از این استفاده کن», the 21st.dev «Magic Link and OTP Code Login
		   Form» by dhxwhy): one card with a header bar (logo, name, «بدون رمز» pill), steps that slide, a footer of three
		   steps. Email or mobile → a one-time code (email: 6 digits by e-mail; mobile: by SMS when the owner switched it on)
		   → in; a new address or number gets an account. The envelope opens when the code is sent, the code boxes take a
		   paste or the phone's autofill and check themselves, a wrong code shakes, «فرستادن دوباره» counts down, success
		   stamps. «ورود با رمز» is still there for members who set a password. */
		opts = opts || {};
		var st = { step: 'start', dir: 1, id: '', chan: 'mail', name: '', attach: !!opts.attach, wait: 30, len: 6, sentAt: 0, created: false, t0: Date.now() };
		host.classList.add('acc-card-host');
		host.innerHTML = '<div class="mk"><div class="mk-bar"><span class="mk-brand"><i class="mk-mark" aria-hidden="true"></i><b>جام تخت جمشید</b></span><span class="mk-pill">' + (st.attach ? 'تأیید شماره' : 'ورود با کد') + '</span></div>' +
			'<div class="acc-auth"><div class="acc-auth-in"></div></div><ol class="mk-steps" aria-label="مراحل ورود"></ol><p class="sr-only" role="status" aria-live="polite"></p></div>';
		var box = $('.acc-auth', host), inner = $('.acc-auth-in', host), stepsEl = $('.mk-steps', host), live = $('[role=status]', host), timer = 0;
		var idLabel = st.attach ? 'شمارهٔ موبایل' : A.sms ? 'ایمیل یا شمارهٔ موبایل' : 'ایمیل';

		function field(name, label, icon, attrs) {
			return '<label class="acc-in"><span class="acc-in-ico">' + svg(icon, 18) + '</span><input name="' + name + '" placeholder=" " ' + (attrs || '') + '><span class="acc-in-l">' + label + '</span>' +
				(name === 'password' ? '<button type="button" class="acc-eye" data-eye aria-label="نمایش رمز" aria-pressed="false">' + svg('eye', 18) + '</button>' : '') + '</label>';
		}
		var err = function () { return '<p class="acc-err" role="alert" hidden></p>'; };
		var title = function (t, sub, center) { return '<div class="acc-t' + (center ? ' is-c' : '') + '"><h2 tabindex="-1">' + t + '</h2>' + (sub ? '<p>' + sub + '</p>' : '') + '</div>'; };
		var envelope = '<div class="mk-env" aria-hidden="true"><i class="mk-env-back"></i><i class="mk-env-flap"></i><span class="mk-env-paper"><i class="mk-env-check">' + svg('check', 12) + '</i><i class="mk-ln"></i><i class="mk-ln s"></i></span>' +
			'<svg class="mk-env-front" viewBox="0 0 74 50"><path d="M1 2 37 26 73 2v39a8 8 0 0 1-8 8H9a8 8 0 0 1-8-8Z"/><path class="mk-env-line" d="m1 2 36 24L73 2M1 40l24-17m48 17L49 23"/></svg></div>';
		var pwBtn = '<button type="button" class="mk-alt" data-go="password">' + svg('lock', 18) + 'ورود با رمز</button>';
		var pwLink = st.attach ? '' : '<div class="mk-or is-alt"><i></i><span>یا</span><i></i></div>' + pwBtn;
		// 2026-11-28 (owner: «دکمهٔ ورود با gmail مثل عکسی که دادم»): Google's own white pill with the four-colour G, shown
		// only when the owner saved a Google client in the panel. The server does the whole OAuth exchange.
		var gG = '<svg class="mk-g" viewBox="0 0 48 48" width="20" height="20" aria-hidden="true"><path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"/><path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z"/><path fill="#FBBC05" d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z"/><path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.15 1.45-4.92 2.3-8.16 2.3-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"/></svg>';
		var gBtn = A.google && !st.attach ? '<a class="mk-google" href="' + esc(A.google + (A.google.indexOf('?') < 0 ? '?' : '&') + 'back=' + encodeURIComponent(location.href.split('#')[0].replace(/([?&])tg_g=[^&]*&?/, '$1').replace(/[?&]$/, ''))) + '">' + gG + '<span>ورود با گوگل</span></a>' : '';
		var startAlt = st.attach ? '' : '<div class="mk-or is-alt"><i></i><span>یا</span><i></i></div>' + gBtn + pwBtn;

		function view() {
			var s = st;
			if (s.step === 'start') {
				return '<form data-f="send" novalidate><div class="mk-ico" aria-hidden="true">' + svg(st.attach ? 'phone' : 'mail', 24) + '</div>' +
					title(st.attach ? 'افزودن شمارهٔ موبایل' : 'ورود به حساب',
						st.attach ? 'شماره را بنویسید تا کد تأیید برایتان پیامک شود.' : (A.sms ? 'ایمیل یا شمارهٔ موبایلتان را بنویسید تا کد ورود برایتان فرستاده شود.' : 'ایمیلتان را بنویسید تا کد ورود برایتان فرستاده شود.')) +
					field('id', idLabel, st.attach ? 'phone' : 'mail', 'dir="ltr" inputmode="' + (st.attach ? 'tel' : 'email') + '" autocomplete="' + (st.attach ? 'tel-national' : 'username') + '" autocapitalize="none" spellcheck="false"') + err() +
					'<button type="submit" class="acc-btn">' + (st.attach ? 'فرستادن کد' : 'دریافت کد ورود') + '</button>' +
					(st.attach || !A.register ? '' : '<p class="acc-fine">هنوز عضو نیستید؟ با همین کد عضو می‌شوید.</p>') + '</form>' + startAlt;
			}
			if (s.step === 'code') {
				return '<div class="mk-code">' + envelope +
					title('کد ورود را بنویسید', 'کد ' + fa(s.len) + ' رقمی به ' + (s.chan === 'sms' ? 'این شماره پیامک شد:' : 'این ایمیل فرستاده شد:'), true) +
					'<p class="mk-sent" dir="ltr">' + esc(s.chan === 'sms' ? fa(s.id) : s.id) + '</p>' +
					'<div class="mk-or"><i></i><span>کد ورود</span><i></i></div>' +
					'<div class="mk-boxes" data-boxes role="group" aria-label="کد ' + fa(s.len) + ' رقمی" style="--n:' + s.len + '" dir="ltr">' +
					Array.from({ length: s.len }, function (_, i) { return '<input data-i="' + i + '" type="text" inputmode="numeric" pattern="[0-9]*" maxlength="' + s.len + '" autocomplete="' + (i ? 'off' : 'one-time-code') + '" aria-label="رقم ' + fa(i + 1) + ' از ' + fa(s.len) + '">'; }).join('') + '</div>' +
					'<p class="mk-state" data-state>با کامل شدن کد، خودکار وارد می‌شوید.</p>' + err() +
					'<div class="mk-row"><button type="button" class="mk-link" data-go="start">' + (s.chan === 'sms' ? 'عوض کردن شماره' : 'عوض کردن ایمیل') + '</button><button type="button" class="mk-link is-b" data-resend disabled></button></div>' +
					(s.chan === 'mail' ? '<p class="acc-fine is-c">ایمیل نرسید؟ پوشهٔ Spam را هم نگاه کنید.</p>' : '') + '</div>' + pwLink;
			}
			if (s.step === 'name') {
				return title('یک قدم مانده', 'نامتان را بنویسید؛ کنار نظرها و سفارش‌هایتان نشان داده می‌شود.') +
					'<form data-f="name" novalidate>' + field('name', 'نام شما', 'user', 'autocomplete="name" maxlength="60"') + err() + '<button type="submit" class="acc-btn">ادامه</button><button type="button" class="acc-link acc-skip" data-done>بعداً</button></form>';
			}
			if (s.step === 'password') {
				return '<button type="button" class="acc-back" data-go="start">' + svg('back', 18) + 'ورود با کد</button>' + title('ورود با رمز', 'اگر در تنظیمات حسابتان رمز گذاشته‌اید.') +
					'<form data-f="login" novalidate>' + field('login', idLabel, 'mail', 'dir="ltr" autocomplete="username" autocapitalize="none" spellcheck="false"') +
					field('password', 'رمز', 'lock', 'type="password" dir="ltr" autocomplete="current-password"') +
					'<div class="acc-row"><label class="acc-check"><input type="checkbox" name="remember" checked><i>' + svg('check', 14) + '</i><span>مرا به خاطر بسپار</span></label><button type="button" class="acc-link" data-go="lost">رمز را فراموش کرده‌ام</button></div>' + err() +
					'<button type="submit" class="acc-btn">ورود</button></form>';
			}
			if (s.step === 'lost') {
				return '<button type="button" class="acc-back" data-go="password">' + svg('back', 18) + 'بازگشت</button>' + title('فراموشی رمز', 'ایمیل حسابتان را بنویسید تا پیوند ساختن رمز تازه برایتان فرستاده شود. می‌توانید با کد هم وارد شوید و از «تنظیمات حساب» رمز تازه بگذارید.') +
					'<form data-f="lost" novalidate>' + field('email', 'ایمیل', 'mail', 'type="email" dir="ltr" autocomplete="email"') + err() + '<button type="submit" class="acc-btn">فرستادن پیوند</button></form>';
			}
			if (s.step === 'sent') {
				return '<div class="acc-done"><span class="acc-stamp is-mail">' + svg('mail', 34) + '</span>' + title('ایمیل را ببینید', 'اگر این ایمیل حسابی داشته باشد، پیوند ساختن رمز تازه تا چند دقیقهٔ دیگر می‌رسد.', true) +
					'<button type="button" class="acc-btn is-ghost" data-go="start">بازگشت به ورود</button></div>';
			}
			// done
			return '<div class="acc-done mk-done"><span class="mk-stamp" aria-hidden="true">' + svg('check', 38) + '</span>' +
				title(s.attach ? 'شماره تأیید شد' : 'خوش آمدید' + (s.name ? '، ' + esc(s.name) : ''), s.attach ? 'از این به بعد با همین شماره هم می‌توانید وارد شوید.' : 'وارد حسابتان شدید.', true) +
				'<span class="mk-verified">' + svg('check', 13) + (s.chan === 'sms' ? 'شماره تأیید شد' : s.chan === 'mail' ? 'ایمیل تأیید شد' : 'ورود با رمز') + '</span></div>';
		}

		function paintSteps() {
			var order = ['start', 'code', 'done'], at = st.step === 'name' ? 2 : Math.max(0, order.indexOf(st.step === 'password' || st.step === 'lost' || st.step === 'sent' ? 'start' : st.step));
			var labels = [st.attach ? 'شماره' : A.sms ? 'ایمیل یا شماره' : 'ایمیل', 'کد', 'ورود'];
			stepsEl.innerHTML = labels.map(function (l, i) { return '<li class="' + (i === at ? 'on' : i < at ? 'done' : '') + '"' + (i === at ? ' aria-current="step"' : '') + '><span>' + (i < at ? svg('check', 10) : fa(i + 1)) + '</span>' + l + '</li>'; }).join('');
		}
		function go(step, dir) { st.dir = dir || 1; st.step = step; render(true); }
		var otpCh = null;
		var otpReply = function (m) { try { var c = new BroadcastChannel('tg-otp'); c.postMessage(m); setTimeout(function () { c.close(); }, 800); } catch (e) { /* no channel */ } };
		function render(animate) {
			clearInterval(timer);
			if (otpCh) { otpCh.close(); otpCh = null; }
			var from = box.offsetHeight;
			inner.innerHTML = '<div class="acc-step' + (animate && !reduce ? (st.dir > 0 ? ' in-next' : ' in-prev') : '') + (st.step === 'code' && animate && !reduce ? ' is-open' : '') + '">' + view() + '</div>';
			paintSteps(); wire();
			if (st.step === 'start' && A.gerr) { showErr(A.gerr); A.gerr = ''; }
			if (animate && !reduce && from) { var to = inner.offsetHeight; box.style.height = from + 'px'; void box.offsetHeight; box.style.height = to + 'px'; setTimeout(function () { box.style.height = ''; }, 460); }
			var first = st.step === 'code' ? $('[data-boxes] input', inner) : $('input:not([type=checkbox])', inner);
			if (first && (opts.focus !== false || animate)) setTimeout(function () { try { first.focus({ preventScroll: true }); } catch (e) { first.focus(); } }, animate ? 80 : 0);
			live.textContent = st.step === 'code' ? 'کد ' + fa(st.len) + ' رقمی را بنویسید.' : st.step === 'done' ? 'وارد شدید.' : '';
		}
		function showErr(msg) { var e = $('.acc-err', inner); if (e) { e.textContent = msg; e.hidden = !msg; } }
		function busy(btn, on) { if (btn) { btn.classList.toggle('is-busy', on); btn.disabled = on; } }

		function wire() {
			$$('[data-go]', inner).forEach(function (b) { b.addEventListener('click', function () { var to = b.dataset.go; go(to, to === 'start' || to === 'password' && st.step === 'lost' ? -1 : 1); }); });
			$$('[data-eye]', inner).forEach(function (b) { b.addEventListener('click', function () { var i = b.parentNode.querySelector('input'); var on = i.type === 'password'; i.type = on ? 'text' : 'password'; b.setAttribute('aria-pressed', String(on)); b.classList.toggle('on', on); }); });
			var f = $('form[data-f]', inner);
			if (f) f.addEventListener('submit', function (e) { e.preventDefault(); submit(f); });
			var done = $('[data-done]', inner); if (done) done.addEventListener('click', finish);
			if (st.step === 'start' && st.id) { var i = $('[name=id]', inner); if (i) i.value = st.chan === 'sms' ? st.id : st.id; }
			if (st.step === 'code') codeBoxes();
		}

		function sendCode() {
			return st.chan === 'sms'
				? api('account/sms/send', { mobile: st.id, attach: st.attach }).then(function (r) { st.wait = r.wait || 60; st.len = r.length || 5; st.sentAt = Date.now(); })
				: api('account/email/send', { email: st.id }).then(function (r) { st.wait = r.wait || 30; st.len = r.length || 6; st.sentAt = Date.now(); });
		}
		function submit(f) {
			var k = f.dataset.f, el = f.elements, btn = $('.acc-btn', f);
			showErr('');
			if (k === 'send') {
				var v = en(el.id.value.trim()), m = mobileOk(v);
				if (EMAIL.test(v) && !st.attach) { st.chan = 'mail'; st.id = v.toLowerCase(); }
				else if (m && (A.sms || st.attach)) { st.chan = 'sms'; st.id = m; }
				else if (m) { showErr('ورود با شمارهٔ موبایل هنوز راه نیفتاده است؛ ایمیل خود را بنویسید.'); shake(f); return; }
				else { showErr(st.attach ? 'شمارهٔ موبایل درست نیست؛ مثل ۰۹۱۲۱۲۳۴۵۶۷.' : 'ایمیل درست نیست؛ مثل name@example.com' + (A.sms ? ' یا شماره‌ای مثل ۰۹۱۲۱۲۳۴۵۶۷.' : '.')); shake(f); return; }
				busy(btn, true);
				sendCode().then(function () { go('code'); }, function (er) { busy(btn, false); showErr(er.message); shake(f); });
			} else if (k === 'login') {
				var login = el.login.value.trim(), pass = el.password.value;
				if (!login || !pass) return showErr('ایمیل (یا شماره) و رمز را بنویسید.');
				busy(btn, true);
				api('account/login', { login: en(login), password: pass, remember: el.remember.checked }).then(function (r) { st.chan = 'pass'; signedIn(r); }, function (er) { busy(btn, false); showErr(er.message); shake(f); });
			} else if (k === 'name') {
				var nm = el.name.value.trim(); if (nm.length < 2) return showErr('نام دست‌کم دو حرف باشد.');
				busy(btn, true);
				api('account/profile', { name: nm }).then(function () { st.name = nm; finish(); }, function (er) { busy(btn, false); showErr(er.message); });
			} else if (k === 'lost') {
				var em = el.email.value.trim(); if (!EMAIL.test(em)) return showErr('ایمیل درست نیست.');
				busy(btn, true);
				api('account/lost', { email: em }).then(function () { go('sent'); }, function (er) { busy(btn, false); showErr(er.message); });
			}
		}

		function codeBoxes() {
			var wrap = $('[data-boxes]', inner), ins = $$('input', wrap), state = $('[data-state]', inner), rs = $('[data-resend]', inner), pending = false, tried = '';
			var val = function () { return ins.map(function (i) { return i.value; }).join(''); };
			function paint() { ins.forEach(function (i) { i.classList.toggle('has', !!i.value); }); }
			function put(text, at) {
				var d = en(text).replace(/\D/g, ''); if (!d) return;
				var start = d.length >= st.len ? 0 : at; // a whole code (paste or SMS autofill) fills from the first box
				d.slice(0, st.len - start).split('').forEach(function (c, k) { ins[start + k].value = c; });
				var next = Math.min(start + d.length, st.len - 1); ins[next].focus(); var L = ins[next].value.length; try { ins[next].setSelectionRange(L, L); } catch (e) { /* type=text: fine */ } paint(); check(); // 2026-11-28: after a paste the last box showed its digit selected
			}
			ins.forEach(function (inp, i) {
				inp.addEventListener('focus', function () { inp.select(); });
				inp.addEventListener('input', function () { var v = inp.value; inp.value = ''; if (v) put(v, i); else paint(); wrap.classList.remove('bad'); showErr(''); });
				inp.addEventListener('paste', function (e) { e.preventDefault(); put((e.clipboardData || window.clipboardData).getData('text'), i); });
				inp.addEventListener('keydown', function (e) {
					if (pending) return;
					if (e.key === 'Backspace') { e.preventDefault(); if (inp.value) inp.value = ''; else if (i) { ins[i - 1].value = ''; ins[i - 1].focus(); } paint(); tried = ''; }
					else if (e.key === 'ArrowRight' && i < st.len - 1) { e.preventDefault(); ins[i + 1].focus(); }
					else if (e.key === 'ArrowLeft' && i) { e.preventDefault(); ins[i - 1].focus(); }
				});
			});
			function check() {
				var code = val(); if (code.length !== st.len || pending || code === tried) return;
				tried = code; pending = true; wrap.classList.add('is-busy'); ins.forEach(function (x) { x.readOnly = true; }); state.textContent = 'در حال بررسی کد…';
				var req = st.chan === 'sms' ? api('account/sms/verify', { mobile: st.id, code: code, name: st.name, attach: st.attach }) : api('account/email/verify', { email: st.id, code: code });
				req.then(function (r) {
					wrap.classList.remove('is-busy'); wrap.classList.add('ok'); state.textContent = 'کد درست است.';
					if (st.via) { otpReply({ result: 'ok', to: st.via, name: (r.user && r.user.name !== 'عضو تخت جمشید' && r.user.name) || '', created: !!r.created }); st.via = ''; }
					if (st.attach) { setTimeout(function () { go('done'); setTimeout(function () { location.reload(); }, 1200); }, 380); return; }
					if (r.nonce) A.nonce = r.nonce;
					if (r.user) { A.user = r.user; if (r.user.name && r.user.name !== 'عضو تخت جمشید') st.name = r.user.name; }
					st.created = !!r.created;
					setTimeout(function () { if (st.created && !st.name) go('name'); else finish(); }, 380);
				}, function (er) {
					pending = false; wrap.classList.remove('is-busy'); wrap.classList.add('bad'); state.textContent = '';
					if (st.via) { otpReply({ result: 'bad', to: st.via, msg: er.message }); st.via = ''; }
					ins.forEach(function (x) { x.readOnly = false; }); showErr(er.message); shake(wrap);
					setTimeout(function () { ins.forEach(function (x) { x.value = ''; }); paint(); ins[0].focus(); tried = ''; }, 650);
					if (er.code === 'tg_expired' || er.code === 'tg_tries') { st.wait = 0; tick(); }
				});
			}
			function tick() {
				clearInterval(timer);
				var left = function () { return st.wait ? Math.max(0, Math.ceil((st.sentAt + st.wait * 1000 - Date.now()) / 1000)) : 0; };
				var draw = function () { var l = left(); rs.disabled = l > 0; rs.textContent = l > 0 ? 'ارسال دوباره (' + fa(Math.floor(l / 60)) + ':' + fa(String(l % 60).padStart(2, '0')) + ')' : 'ارسال دوبارهٔ کد'; if (!l) clearInterval(timer); };
				draw(); timer = setInterval(draw, 250);
			}
			rs.addEventListener('click', function () {
				rs.disabled = true; rs.textContent = 'در حال فرستادن…';
				sendCode().then(function () { toast('کد تازه فرستاده شد.'); ins.forEach(function (x) { x.value = ''; }); paint(); ins[0].focus(); tried = ''; tick(); }, function (er) { showErr(er.message); tick(); });
			});
			paint(); tick();
			// 2026-11-28: the e-mail's «کپی کد ورود» opens /account/#otp-CODE; that page hands the code to this tab
			var take = function (c, from) { c = String(c || ''); if (!from && st.via) return; /* the same code also arrives by the storage backup */ if (st.step === 'code' && /^\d{4,8}$/.test(c)) { st.via = from || ''; if (from) otpReply({ ack: true, to: from }); tried = ''; put(c, 0); } };
			if (window.BroadcastChannel) { otpCh = new BroadcastChannel('tg-otp'); otpCh.onmessage = function (e) { if (e.data && e.data.code) take(e.data.code, e.data.from); }; }
			window.__tgOtpTake = take;
		}
		function signedIn(r) {
			if (r && r.nonce) A.nonce = r.nonce;
			if (r && r.user) { A.user = r.user; if (r.user.name !== 'عضو تخت جمشید') st.name = r.user.name; }
			finish();
		}
		function finish() {
			go('done');
			if (typeof opts.onDone === 'function') opts.onDone(A.user);
			setTimeout(function () { if (opts.reloadTo) location.href = opts.reloadTo; else location.reload(); }, 1300);
		}
		render(false);
		return { destroy: function () { clearInterval(timer); if (otpCh) otpCh.close(); } };
	}

	function rules(list, v) {
		var r = { len: v.length >= 8, num: /\d/.test(en(v)), let: /[^\d\s۰-۹]/.test(v) };
		if (list) $$('li', list).forEach(function (li) { li.classList.toggle('ok', !!r[li.dataset.r]); });
		return r.len && r.num && r.let;
	}
	function shake(el) { if (reduce || !el || !el.animate) return; el.animate([0, -9, 8, -6, 4, -2, 0].map(function (x) { return { transform: 'translateX(' + x + 'px)' }; }), { duration: 450, easing: 'ease-out' }); }

	/* ---------- the window ---------- */
	var dlg, card;
	function openAuth(reason, o) {
		o = o || {};
		if (!dlg) {
			dlg = document.createElement('dialog'); dlg.className = 'acc-dlg'; dlg.setAttribute('aria-label', 'ورود یا ثبت‌نام');
			dlg.innerHTML = '<button type="button" class="acc-x" aria-label="بستن">×</button><p class="acc-reason" hidden></p><div class="acc-dlg-body"></div>';
			document.body.appendChild(dlg);
			$('.acc-x', dlg).addEventListener('click', closeAuth);
			dlg.addEventListener('click', function (e) { if (e.target === dlg) closeAuth(); });
			dlg.addEventListener('close', function () { if (card) card.destroy(); document.documentElement.classList.remove('acc-open'); });
		}
		var rs = $('.acc-reason', dlg); rs.hidden = !reason; rs.textContent = reason || '';
		if (card) card.destroy();
		card = AuthCard($('.acc-dlg-body', dlg), o);
		document.documentElement.classList.add('acc-open');
		if (dlg.showModal) dlg.showModal(); else dlg.setAttribute('open', '');
	}
	function closeAuth() { if (!dlg) return; if (dlg.close) dlg.close(); else dlg.removeAttribute('open'); }

	document.addEventListener('click', function (e) {
		var t = e.target.closest('[data-acc-open]');
		if (!t || A.user) return;
		e.preventDefault();
		openAuth(t.dataset.accReason || '', { mode: t.dataset.accMode || 'login' });
	});

	/* ---------- the member's avatar menu in the header (2026-11-28; after the 21st.dev «User Profile Dropdown Menu») ---------- */
	var mBtn = $('[data-acc-menu]'), menu = mBtn && mBtn.parentNode.querySelector('.acc-menu');
	if (menu) {
		var setMenu = function (on) {
			mBtn.setAttribute('aria-expanded', String(on));
			if (on) { menu.hidden = false; requestAnimationFrame(function () { menu.classList.add('on'); }); var f = $('a,button', menu); if (f) f.focus({ preventScroll: true }); }
			else { menu.classList.remove('on'); setTimeout(function () { if (mBtn.getAttribute('aria-expanded') === 'false') menu.hidden = true; }, 200); }
		};
		mBtn.addEventListener('click', function (e) { e.stopPropagation(); setMenu(mBtn.getAttribute('aria-expanded') !== 'true'); });
		document.addEventListener('click', function (e) { if (!menu.hidden && !e.target.closest('.acc-menu')) setMenu(false); });
		document.addEventListener('keydown', function (e) {
			if (menu.hidden) return;
			if (e.key === 'Escape') { setMenu(false); mBtn.focus(); }
			if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { e.preventDefault(); var it = $$('[role=menuitem]', menu), i = it.indexOf(document.activeElement); it[(i + (e.key === 'ArrowDown' ? 1 : -1) + it.length) % it.length].focus(); }
		});
		$$('a', menu).forEach(function (a) { a.addEventListener('click', function () { setMenu(false); }); });
	}
	document.addEventListener('click', function (e) {
		var b = e.target.closest('[data-acc-logout]'); if (!b) return;
		b.disabled = true;
		api('account/logout').then(function () { location.href = A.account; }, function () { location.href = A.account; });
	});

	/* ---------- «کپی کد ورود» from the e-mail (2026-11-28; round 2 the same day, owner: «فقط پیام موفق بودن ورود را ببیند»)
	   The code travels after «#», which browsers never send to the server. This tab covers the page at once (an inline
	   head script hides it before paint, inc/account.php), hands the code to the sign-in card waiting in another tab of
	   this browser and waits for its answer: signed in → only «وارد شدید»; wrong / expired → the message and the code;
	   no waiting tab → the code with a copy button. */
	var om = /^#otp-(\d{4,8})$/.exec(location.hash);
	if (om) {
		var code = om[1], me = 'o' + Date.now().toString(36) + Math.random().toString(36).slice(2, 6), acked = false, settled = false;
		history.replaceState(null, '', location.pathname + location.search);
		var scr = document.createElement('div');
		scr.className = 'acc-otp-screen';
		scr.setAttribute('role', 'status');
		/* round 4 (owner: bigger trophy, a small tick somewhere else, the card's edge coloured by the result, bigger closing
		   line, a different background). Background after the 21st.dev «Modern Background Paths» / «Floating paths»
		   (uniquesonu / bundui): two mirrored sets of 36 curved lines in the site's gold that keep flowing (dash offset +
		   opacity, 20–30 s each); card after «Animated Border» — the running edge is amber while waiting, green when
		   signed in, red when the code failed. Designs only (the day's code retrievals were used). */
		var paths = function (pos) {
			var h = '<svg class="otp-paths" viewBox="0 0 696 316" preserveAspectRatio="xMidYMid slice" aria-hidden="true">';
			for (var i = 0; i < 36; i += 2) { // every second line of the 36: half the drawing work
				var x = function (n) { return n - i * 5 * pos; };
				h += '<path pathLength="1" style="stroke-width:' + (0.5 + i * 0.03).toFixed(2) + ';stroke-opacity:' + (0.1 + i * 0.022).toFixed(3) + ';animation-duration:' + (20 + ((i * 7919) % 100) / 10).toFixed(1) + 's;animation-delay:-' + ((i * 3571) % 200) / 10 + 's" d="M' + x(-380) + ' ' + (-189 - i * 6) + 'C' + x(-380) + ' ' + (-189 - i * 6) + ' ' + x(-312) + ' ' + (216 - i * 6) + ' ' + x(152) + ' ' + (343 - i * 6) + 'C' + x(616) + ' ' + (470 - i * 6) + ' ' + x(684) + ' ' + (875 - i * 6) + ' ' + x(684) + ' ' + (875 - i * 6) + '"/>';
			}
			return h + '</svg>';
		};
		scr.innerHTML = '<div class="otp-bg" aria-hidden="true">' + paths(1) + paths(-1) + '</div>' +
			'<div class="otp-card" data-st="wait"><span class="otp-edge" aria-hidden="true"></span><span class="otp-shine" aria-hidden="true"></span>' +
			'<span class="otp-cupwrap" aria-hidden="true"><span class="otp-cup"></span><span class="otp-badge"><span class="otp-wait"></span></span></span>' +
			'<div class="acc-otp-body"><h2>در حال ورود…</h2><p class="acc-otp-note">کد را به صفحهٔ ورود می‌دهیم.</p></div></div>';
		var card = scr.querySelector('.otp-card'), badge = scr.querySelector('.otp-badge');
		var setSt = function (st, icon) { card.setAttribute('data-st', st); badge.innerHTML = icon; };
		document.body.appendChild(scr);
		document.documentElement.classList.add('tg-otp-mode');
		var obody = scr.querySelector('.acc-otp-body');
		var showOk = function (name) {
			settled = true;
			setSt('ok', '<svg viewBox="0 0 24 24" aria-hidden="true"><path class="k" d="M6 12.5l4 4L18 8"/></svg>');
			obody.innerHTML = '<h2>ورود انجام شد</h2>' + (name ? '<span class="otp-who">' + esc(name) + '</span>' : '') +
				'<p class="acc-otp-note">حالا می‌توانید این صفحه را ببندید.</p>';
		};
		var showCode = function (msg) {
			settled = true;
			setSt(msg ? 'bad' : 'code', msg ? '<svg viewBox="0 0 24 24" aria-hidden="true"><path class="k" d="M7.5 7.5l9 9M16.5 7.5l-9 9"/></svg>' : '<svg viewBox="0 0 24 24" aria-hidden="true"><path class="k" d="M4 7h16v11H4zM4 7l8 6 8-6"/></svg>');
			obody.innerHTML = (msg ? '<p class="acc-err">' + esc(msg) + '</p>' : '') + '<h2>کد ورود شما</h2>' +
				'<p class="acc-otp-code" dir="ltr">' + code.split('').map(function (c) { return '<b>' + c + '</b>'; }).join('') + '</p>' +
				'<button type="button" class="acc-btn" data-otp-copy><span>کپی کد</span></button>' +
				'<p class="acc-otp-note">کد را در صفحهٔ ورود بچسبانید.</p>' +
				'<button type="button" class="acc-link" data-otp-close>بستن</button>';
			var cp = obody.querySelector('[data-otp-copy]');
			var done = function () { cp.classList.add('is-ok'); cp.innerHTML = svg('check', 18) + '<span>کپی شد</span>'; };
			var fallbackCopy = function () { var t = document.createElement('textarea'); t.value = code; t.setAttribute('readonly', ''); t.style.cssText = 'position:fixed;opacity:0'; scr.appendChild(t); t.select(); try { document.execCommand('copy'); done(); } catch (e) { /* select by hand */ } t.remove(); };
			cp.addEventListener('click', function () { if (navigator.clipboard && window.isSecureContext) navigator.clipboard.writeText(code).then(done, fallbackCopy); else fallbackCopy(); });
			obody.querySelector('[data-otp-close]').addEventListener('click', function () { scr.remove(); document.documentElement.classList.remove('tg-otp-mode'); });
		};
		var ch = null;
		try { ch = window.BroadcastChannel ? new BroadcastChannel('tg-otp') : null; } catch (e) { ch = null; }
		if (ch) {
			ch.onmessage = function (e) {
				var d = e.data || {}; if (d.to !== me || settled) return;
				if (d.ack) { acked = true; return; }
				if (d.result === 'ok') { showOk(d.name); ch.close(); }
				else if (d.result === 'bad') { showCode(d.msg); ch.close(); }
			};
			ch.postMessage({ code: code, from: me });
		}
		else { try { localStorage.setItem('tgOtp', JSON.stringify({ code: code, t: Date.now() })); } catch (e) { /* private mode */ } } // backup only for browsers without BroadcastChannel
		// nobody answered: no sign-in page is waiting in this browser (or the mail app opened its own browser)
		setTimeout(function () { if (!acked && !settled) showCode(''); }, 1600);
		// answered but no result yet (slow connection): keep waiting, then fall back
		setTimeout(function () { if (!settled) showCode(''); }, 15000);
	}
	// a code handed over while this tab was in the background (no BroadcastChannel)
	addEventListener('storage', function (e) { if (e.key === 'tgOtp' && e.newValue && window.__tgOtpTake) { try { var o = JSON.parse(e.newValue); if (Date.now() - o.t < 600000) window.__tgOtpTake(o.code); } catch (er) { /* ignore */ } } });

	var inline = $('[data-acc-inline]');
	if (inline && !A.user) AuthCard(inline, { focus: false, mode: /register/.test(location.hash) ? 'register' : 'login' });

	/* ================================================================
	   «نشان کردن»
	   ================================================================ */
	var saved = {};
	((A.user && A.user.saves) || []).forEach(function (k) { saved[k] = true; });
	function paintSaves(key) {
		$$('[data-acc-save' + (key ? '="' + key + '"' : '') + ']').forEach(function (b) {
			var on = !!saved[b.dataset.accSave]; b.setAttribute('aria-pressed', String(on)); b.classList.toggle('on', on);
			var sp = $('span[data-on]', b); if (sp) sp.textContent = on ? sp.dataset.on : sp.dataset.off;
			b.title = on ? 'برداشتن نشان' : 'نشان کردن برای بعد';
		});
	}
	paintSaves();
	document.addEventListener('click', function (e) {
		var b = e.target.closest('[data-acc-save]'); if (!b) return;
		e.preventDefault(); e.stopPropagation();
		var key = b.dataset.accSave;
		if (!A.user) { openAuth('برای نشان کردن و دیدن دوباره روی هر دستگاهی، وارد حساب شوید.'); return; }
		var p = key.split(':'), on = !saved[key];
		saved[key] = on; paintSaves(key);
		if (on && !reduce) { b.classList.remove('pop'); void b.offsetWidth; b.classList.add('pop'); }
		api('account/save', { type: p[0], id: p.slice(1).join(':'), on: on }).then(function () {
			toast(on ? 'نشان شد؛ در «حساب من ← نشان‌شده‌ها» است.' : 'نشان برداشته شد.');
			if (!on && b.closest('.acc-save-it')) { var it = b.closest('.acc-save-it'); it.classList.add('gone'); setTimeout(function () { it.remove(); }, 320); }
		}, function (er) { saved[key] = !on; paintSaves(key); toast(er.message); });
	});

	/* ================================================================
	   Reading progress + «ادامه از همان‌جا»
	   ================================================================ */
	var body = document.getElementById('artBody');
	if (A.user && A.post && body) {
		var best = 0, sent = -1;
		var pct = function () { var r = body.getBoundingClientRect(), h = body.offsetHeight || 1; return Math.max(0, Math.min(100, Math.round((innerHeight * 0.85 - r.top) / h * 100))); };
		addEventListener('scroll', function () { best = Math.max(best, pct()); }, { passive: true });
		var push = function (keep) {
			if (best === sent || best < 3) return; sent = best;
			try { fetch(A.api + 'account/progress', { method: 'POST', credentials: 'same-origin', keepalive: !!keep, headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': A.nonce }, body: JSON.stringify({ id: A.post, pct: best }) }); } catch (e) { /* ignore */ }
		};
		setInterval(push, 15000);
		document.addEventListener('visibilitychange', function () { if (document.visibilityState === 'hidden') push(true); });
		addEventListener('pagehide', function () { push(true); });
		setTimeout(function () { best = Math.max(best, pct()); push(); }, 4000);
		if (A.resume) {
			var jump = function () { var y = body.getBoundingClientRect().top + scrollY + body.offsetHeight * A.resume / 100 - innerHeight * 0.4; scrollTo({ top: Math.max(0, y), behavior: reduce ? 'auto' : 'smooth' }); };
			if (location.hash === '#resume') { history.replaceState(null, '', location.pathname + location.search); setTimeout(jump, 1400); }
			else {
				var pill = document.createElement('button'); pill.type = 'button'; pill.className = 'acc-resume';
				pill.innerHTML = svg('back', 16) + '<span>ادامه از همان‌جا که ماندید (' + fa(A.resume) + '٪)</span><i class="acc-resume-x" aria-label="بستن">×</i>';
				document.body.appendChild(pill);
				setTimeout(function () { pill.classList.add('on'); }, 1800);
				var hide = function () { pill.classList.remove('on'); setTimeout(function () { pill.remove(); }, 400); };
				pill.addEventListener('click', function (e) { if (!e.target.closest('.acc-resume-x')) jump(); hide(); });
				setTimeout(hide, 14000);
			}
		}
	}

	/* ================================================================
	   Comments
	   ================================================================ */
	var cf = $('[data-cm-form]');
	if (cf) {
		var parent = 0, rep = $('.cm-replying', cf), msg = $('.cm-msg', cf);
		$$('[data-cm-reply]').forEach(function (b) {
			b.addEventListener('click', function () {
				parent = +b.dataset.cmReply; rep.hidden = false; $('span', rep).textContent = 'پاسخ به ' + b.dataset.cmName;
				cf.scrollIntoView({ behavior: reduce ? 'auto' : 'smooth', block: 'center' }); setTimeout(function () { cf.elements.text.focus(); }, 300);
			});
		});
		$('[data-cm-cancel]', cf).addEventListener('click', function () { parent = 0; rep.hidden = true; });
		cf.addEventListener('submit', function (e) {
			e.preventDefault();
			var t = cf.elements.text.value.trim(), btn = $('button[type=submit]', cf);
			if (t.length < 3) { msg.className = 'cm-msg bad'; msg.textContent = 'نظر خیلی کوتاه است.'; return; }
			btn.disabled = true; btn.classList.add('is-busy'); msg.className = 'cm-msg'; msg.textContent = '';
			api('comments', { post: +cf.dataset.post, text: t, parent: parent }).then(function (r) {
				btn.disabled = false; btn.classList.remove('is-busy');
				cf.elements.text.value = ''; parent = 0; rep.hidden = true;
				msg.className = 'cm-msg ok'; msg.textContent = r.held ? 'نظر شما ثبت شد و پس از تأیید مدیر سایت نشان داده می‌شود. سپاس!' : 'نظر منتشر شد.';
				if (!r.held) setTimeout(function () { location.reload(); }, 900);
			}, function (er) { btn.disabled = false; btn.classList.remove('is-busy'); msg.className = 'cm-msg bad'; msg.textContent = er.message; });
		});
	}

	/* ================================================================
	   /account/ page
	   ================================================================ */
	var page = $('[data-acc-page]');
	if (page) {
		var tabs = $$('[data-acc-tab]', page), pill = $('.acc-tabs-pill', page);
		var show = function (k, quiet) {
			if (!$('[data-acc-pane="' + k + '"]', page)) k = 'home';
			$$('[data-acc-pane]', page).forEach(function (p) { var on = p.dataset.accPane === k; p.hidden = !on; if (on && !reduce && !quiet) { p.classList.remove('in'); void p.offsetWidth; p.classList.add('in'); } });
			tabs.forEach(function (t) { var on = t.dataset.accTab === k; t.setAttribute('aria-selected', String(on)); if (on && pill) { pill.style.setProperty('--y', t.offsetTop + 'px'); pill.style.setProperty('--x', t.offsetLeft + 'px'); pill.style.setProperty('--w', t.offsetWidth + 'px'); pill.style.setProperty('--h', t.offsetHeight + 'px'); pill.classList.add('on'); if (t.scrollIntoView && innerWidth < 900) t.scrollIntoView({ block: 'nearest', inline: 'center', behavior: quiet || reduce ? 'auto' : 'smooth' }); } });
		};
		var fromHash = function (quiet) { var k = (location.hash || '#home').slice(1); show(k === 'settings' ? 'profile' : k, quiet); };
		addEventListener('hashchange', function () { fromHash(false); });
		addEventListener('resize', function () { fromHash(true); });
		fromHash(true);
		page.addEventListener('click', function (e) { var a = e.target.closest('a[href^="#"]'); if (a && a.getAttribute('href').length > 1 && $('[data-acc-pane="' + a.getAttribute('href').slice(1) + '"]', page)) { e.preventDefault(); history.replaceState(null, '', a.getAttribute('href')); fromHash(false); scrollTo({ top: page.offsetTop - 80, behavior: reduce ? 'auto' : 'smooth' }); } });

		$$('[data-acc-f]', page).forEach(function (b) {
			b.addEventListener('click', function () {
				$$('[data-acc-f]', page).forEach(function (x) { x.classList.toggle('on', x === b); });
				$$('.acc-save-it', page).forEach(function (it) { it.hidden = b.dataset.accF !== 'all' && it.dataset.kind !== b.dataset.accF; });
			});
		});
		/* a styled yes/no window (instead of the browser's confirm) */
		var ask = $('[data-acc-ask]', page);
		var askYes = function (o) {
			return new Promise(function (res) {
				if (!ask || !ask.showModal) { res(confirm(o.title) ? { why: '' } : null); return; }
				$('[data-ask-t]', ask).textContent = o.title; $('[data-ask-p]', ask).textContent = o.text || '';
				$('[data-ask-ok]', ask).textContent = o.ok; $('[data-ask-why]', ask).hidden = !o.why; ask.querySelector('input[name=why]').value = '';
				ask.returnValue = ''; ask.showModal();
				ask.addEventListener('close', function done() { ask.removeEventListener('close', done); res(ask.returnValue === 'ok' ? { why: ask.querySelector('input[name=why]').value.trim() } : null); });
			});
		};
		var fade = function (el, then) { el.classList.add('gone'); setTimeout(function () { el.remove(); if (then) then(); }, 320); };

		/* history: filter, remove one, clear all */
		$$('[data-acc-hf]', page).forEach(function (b) {
			b.addEventListener('click', function () {
				$$('[data-acc-hf]', page).forEach(function (x) { x.classList.toggle('on', x === b); });
				$$('.acc-pane[data-acc-pane=history] .acc-hrow', page).forEach(function (r) { r.hidden = b.dataset.accHf !== 'all' && r.dataset.done !== b.dataset.accHf; });
			});
		});
		page.addEventListener('click', function (e) {
			var b = e.target.closest('[data-hist-rm]'); if (!b) return;
			var row = b.closest('.acc-hrow'); b.disabled = true;
			api('account/history/remove', { id: +b.dataset.histRm }).then(function (r) { fade(row); toast('از تاریخچه برداشته شد.'); if (!r.left) setTimeout(function () { location.reload(); }, 400); }, function (er) { b.disabled = false; toast(er.message); });
		});
		var clr = $('[data-acc-clear]', page);
		if (clr) clr.addEventListener('click', function () {
			askYes({ title: 'همهٔ تاریخچهٔ مطالعه پاک شود؟', text: 'فهرست مقاله‌هایی که خوانده‌اید و جای ماندنتان در هر مقاله پاک می‌شود.', ok: 'پاک کردن' }).then(function (y) {
				if (y) api('account/history/clear').then(function () { location.reload(); }, function (er) { toast(er.message); });
			});
		});

		/* search inside a list (saves) */
		$$('[data-acc-find]', page).forEach(function (inp) {
			inp.addEventListener('input', function () {
				var q = inp.value.trim().toLowerCase(), pane = inp.closest('.acc-pane'), any = false;
				$$(inp.dataset.accFind, pane).forEach(function (it) { var hit = !q || it.textContent.toLowerCase().indexOf(q) > -1; it.classList.toggle('is-miss', !hit); if (hit && !it.hidden) any = true; });
				var none = $('.acc-none', pane); if (none) none.hidden = any;
			});
		});

		/* orders: cancel, take off the list */
		page.addEventListener('click', function (e) {
			var c = e.target.closest('[data-order-cancel]'), h = e.target.closest('[data-order-hide]');
			if (c) {
				askYes({ title: 'این سفارش لغو شود؟', text: 'اگر کالا برای شما رزرو شده باشد، آزاد می‌شود و دیگران می‌توانند آن را بخرند. این کار برگشت ندارد.', ok: 'لغو سفارش', why: true }).then(function (y) {
					if (!y) return; c.disabled = true;
					api('account/order/cancel', { id: +c.dataset.orderCancel, why: y.why }).then(function () { toast('سفارش لغو شد.'); setTimeout(function () { location.reload(); }, 600); }, function (er) { c.disabled = false; toast(er.message); });
				});
			}
			if (h) {
				askYes({ title: 'این سفارش از فهرست شما برداشته شود؟', text: 'فقط از فهرست شما برداشته می‌شود؛ سابقهٔ آن برای فروشگاه می‌ماند.', ok: 'برداشتن' }).then(function (y) {
					if (!y) return; h.disabled = true;
					api('account/order/hide', { id: +h.dataset.orderHide }).then(function () { fade(h.closest('.acc-order')); toast('از فهرست برداشته شد.'); }, function (er) { h.disabled = false; toast(er.message); });
				});
			}
			var w = e.target.closest('[data-cmt-withdraw]');
			if (w) {
				askYes({ title: 'این نظر پس گرفته شود؟', text: 'نظری که هنوز منتظر تأیید است برای مدیر سایت فرستاده نمی‌شود.', ok: 'پس گرفتن' }).then(function (y) {
					if (!y) return; w.disabled = true;
					api('account/comment/withdraw', { id: +w.dataset.cmtWithdraw }).then(function () { fade(w.closest('.acc-cmt')); toast('نظر پس گرفته شد.'); }, function (er) { w.disabled = false; toast(er.message); });
				});
			}
		});

		/* other devices, my data */
		var ses = $('[data-acc-sessions]', page);
		if (ses) ses.addEventListener('click', function () {
			ses.disabled = true;
			api('account/sessions').then(function () { ses.disabled = false; toast('از همهٔ دستگاه‌های دیگر خارج شدید.'); }, function (er) { ses.disabled = false; toast(er.message); });
		});
		var exp = $('[data-acc-export]', page);
		if (exp) exp.addEventListener('click', function () {
			exp.disabled = true;
			api('account/export', null, 'GET').then(function (d) {
				exp.disabled = false;
				var a = document.createElement('a'); a.href = URL.createObjectURL(new Blob([JSON.stringify(d, null, 2)], { type: 'application/json' }));
				a.download = 'takhtejamshid-account.json'; document.body.appendChild(a); a.click(); setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 1000);
			}, function (er) { exp.disabled = false; toast(er.message); });
		});

		/* the avatar letter follows the name while typing */
		var ln = $('[data-acc-livename]', page);
		if (ln) ln.addEventListener('input', function () { var c = (ln.value.trim() || 'ع').charAt(0); $$('.ava-in').forEach(function (x) { x.textContent = c; }); });

		var formMsg = function (f, text, ok) { var m = $('.acc-msg', f); if (m) { m.textContent = text; m.className = 'acc-msg ' + (ok ? 'ok' : 'bad'); } };
		var pf = $('[data-acc-profile]', page);
		if (pf) pf.addEventListener('submit', function (e) {
			e.preventDefault(); var b = $('button', pf); b.disabled = true;
			api('account/profile', { name: pf.elements.name.value.trim(), email: pf.elements.email.value.trim() }).then(function () { b.disabled = false; formMsg(pf, 'ذخیره شد.', true); $('.acc-name', page).textContent = pf.elements.name.value.trim(); }, function (er) { b.disabled = false; formMsg(pf, er.message); });
		});
		var pwf = $('[data-acc-password]', page);
		if (pwf) {
			var nw = pwf.elements.new; nw.addEventListener('input', function () { rules($('.acc-rules', pwf), nw.value); });
			pwf.addEventListener('submit', function (e) {
				e.preventDefault(); if (!rules($('.acc-rules', pwf), nw.value)) return formMsg(pwf, 'رمز تازه باید دست‌کم ۸ نویسه و شامل عدد و حرف باشد.');
				var b = $('button', pwf); b.disabled = true;
				api('account/password', { current: pwf.elements.current ? pwf.elements.current.value : '', new: nw.value }).then(function (r) { A.nonce = r.nonce || A.nonce; b.disabled = false; pwf.reset(); rules($('.acc-rules', pwf), ''); formMsg(pwf, 'رمز ذخیره شد.', true); }, function (er) { b.disabled = false; formMsg(pwf, er.message); });
			});
		}
		var del = $('[data-acc-delete]', page);
		if (del) del.addEventListener('submit', function (e) {
			e.preventDefault(); var b = $('button', del); b.disabled = true;
			api('account/delete', { confirm: del.elements.confirm.value }).then(function () { location.href = A.account; }, function (er) { b.disabled = false; formMsg(del, er.message); });
		});
		var am = $('[data-acc-addmobile]', page);
		if (am) am.addEventListener('click', function () { openAuth('', { attach: true }); });
	}
})();
