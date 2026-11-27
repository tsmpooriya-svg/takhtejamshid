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
		opts = opts || {};
		var st = { mode: opts.mode || 'login', method: 'email', step: 'start', dir: 1, mobile: '', name: '', attach: !!opts.attach, wait: 0, len: 5, created: false, t0: Date.now() };
		if (st.attach) { st.method = 'mobile'; st.mode = 'login'; }
		host.classList.add('acc-card-host');
		host.innerHTML = '<div class="acc-auth"><div class="acc-auth-in"></div></div>';
		var box = $('.acc-auth', host), inner = $('.acc-auth-in', host), timer = 0;

		function seg(name, items, value) {
			var i = Math.max(0, items.findIndex(function (x) { return x[0] === value; }));
			return '<div class="acc-seg" role="tablist" data-seg="' + name + '" style="--n:' + items.length + ';--i:' + i + '"><i class="acc-seg-pill" aria-hidden="true"></i>' +
				items.map(function (x) { return '<button type="button" role="tab" aria-selected="' + (x[0] === value) + '" data-v="' + x[0] + '">' + x[1] + '</button>'; }).join('') + '</div>';
		}
		function field(name, label, icon, attrs) {
			return '<label class="acc-in"><span class="acc-in-ico">' + svg(icon, 18) + '</span><input name="' + name + '" placeholder=" " ' + (attrs || '') + '><span class="acc-in-l">' + label + '</span>' +
				(name === 'password' ? '<button type="button" class="acc-eye" data-eye aria-label="نمایش رمز" aria-pressed="false">' + svg('eye', 18) + '</button>' : '') + '</label>';
		}
		function err(msg) { return '<p class="acc-err" role="alert"' + (msg ? '' : ' hidden') + '>' + esc(msg || '') + '</p>'; }
		var title = function (t, sub) { return '<div class="acc-t"><h2>' + t + '</h2>' + (sub ? '<p>' + sub + '</p>' : '') + '</div>'; };

		function view() {
			var s = st, h = '';
			if (s.step === 'start') {
				if (s.attach) {
					h = title('افزودن شمارهٔ موبایل', 'یک کد ۵ رقمی به این شماره پیامک می‌شود.') + '<form data-f="send" novalidate>' + field('mobile', 'شمارهٔ موبایل', 'phone', 'type="tel" inputmode="tel" dir="ltr" autocomplete="tel-national" maxlength="16"') + err() +
						'<button type="submit" class="acc-btn">فرستادن کد</button></form>';
				} else {
					h = LOGO + title(s.mode === 'login' ? 'ورود به حساب' : 'ساختن حساب', s.mode === 'login' ? 'خوش برگشتید.' : 'نشان کردن مقاله‌ها، ادامهٔ مطالعه، سفارش‌ها و نظر دادن.') +
						(A.register ? seg('mode', [['login', 'ورود'], ['register', 'ثبت‌نام']], s.mode) : '') +
						(A.sms ? seg('method', [['email', 'با ایمیل'], ['mobile', 'با موبایل']], s.method) : '');
					if (s.method === 'mobile') {
						h += '<form data-f="send" novalidate>' + (s.mode === 'register' ? field('name', 'نام شما', 'user', 'autocomplete="name" maxlength="60"') : '') +
							field('mobile', 'شمارهٔ موبایل', 'phone', 'type="tel" inputmode="tel" dir="ltr" autocomplete="tel-national" maxlength="16"') + err() +
							'<button type="submit" class="acc-btn">فرستادن کد تأیید</button><p class="acc-fine">اگر با این شماره حساب ندارید، حساب تازه ساخته می‌شود.</p></form>';
					} else if (s.mode === 'login') {
						h += '<form data-f="login" novalidate>' + field('login', 'ایمیل' + (A.sms ? ' یا شمارهٔ موبایل' : ''), 'mail', 'dir="ltr" autocomplete="username" autocapitalize="none" spellcheck="false"') +
							field('password', 'رمز', 'lock', 'type="password" dir="ltr" autocomplete="current-password"') +
							'<div class="acc-row"><label class="acc-check"><input type="checkbox" name="remember" checked><i>' + svg('check', 14) + '</i><span>مرا به خاطر بسپار</span></label><button type="button" class="acc-link" data-go="lost">رمز را فراموش کرده‌ام</button></div>' + err() +
							'<button type="submit" class="acc-btn">ورود</button></form>';
					} else {
						h += '<form data-f="register" novalidate>' + field('name', 'نام شما', 'user', 'autocomplete="name" maxlength="60"') +
							field('email', 'ایمیل', 'mail', 'type="email" dir="ltr" autocomplete="email" autocapitalize="none" spellcheck="false"') +
							field('password', 'رمز', 'lock', 'type="password" dir="ltr" autocomplete="new-password"') +
							'<ul class="acc-rules"><li data-r="len"><i>' + svg('check', 12) + '</i>دست‌کم ۸ نویسه</li><li data-r="num"><i>' + svg('check', 12) + '</i>یک عدد</li><li data-r="let"><i>' + svg('check', 12) + '</i>یک حرف</li></ul>' +
							'<div class="hp" aria-hidden="true"><input name="website" tabindex="-1" autocomplete="off"></div>' + err() +
							'<button type="submit" class="acc-btn">ساختن حساب</button></form>';
					}
				}
			} else if (s.step === 'code') {
				h = '<button type="button" class="acc-back" data-go="start">' + svg('back', 18) + 'عوض کردن شماره</button>' +
					'<div class="acc-sms" aria-hidden="true"><span class="acc-sms-phone">' + svg('phone', 40) + '</span><span class="acc-sms-bubble">' + svg('sms', 18) + '</span></div>' +
					title('کد تأیید را وارد کنید', 'کد ' + fa(s.len) + ' رقمی به <bdi dir="ltr">' + fa(s.mobile) + '</bdi> پیامک شد.') +
					'<div class="acc-otp" data-otp><input data-otp-in inputmode="numeric" autocomplete="one-time-code" maxlength="' + s.len + '" aria-label="کد ' + fa(s.len) + ' رقمی" dir="ltr">' +
					'<div class="acc-otp-boxes" aria-hidden="true">' + Array.from({ length: s.len }, function () { return '<span></span>'; }).join('') + '</div></div>' + err() +
					'<p class="acc-otp-state" aria-live="polite">کد کامل شود، خودش بررسی می‌شود.</p>' +
					'<div class="acc-row"><button type="button" class="acc-link" data-resend disabled></button><span class="acc-fine">کد تا ۵ دقیقه معتبر است.</span></div>';
			} else if (s.step === 'name') {
				h = title('خوش آمدید!', 'حساب شما ساخته شد. نامتان را بنویسید تا در نظرها و سفارش‌ها نشان داده شود.') +
					'<form data-f="name" novalidate>' + field('name', 'نام شما', 'user', 'autocomplete="name" maxlength="60"') + err() + '<button type="submit" class="acc-btn">ادامه</button><button type="button" class="acc-link acc-skip" data-done>بعداً</button></form>';
			} else if (s.step === 'lost') {
				h = '<button type="button" class="acc-back" data-go="start">' + svg('back', 18) + 'بازگشت به ورود</button>' + title('بازیابی رمز', 'ایمیل حساب را بنویسید تا پیوند ساختن رمز تازه برایتان فرستاده شود.') +
					'<form data-f="lost" novalidate>' + field('email', 'ایمیل', 'mail', 'type="email" dir="ltr" autocomplete="email"') + err() + '<button type="submit" class="acc-btn">فرستادن پیوند</button></form>';
			} else if (s.step === 'sent') {
				h = '<div class="acc-done"><span class="acc-stamp is-mail">' + svg('mail', 34) + '</span>' + title('ایمیل را ببینید', 'اگر این ایمیل حسابی داشته باشد، پیوند ساختن رمز تازه تا چند دقیقهٔ دیگر می‌رسد. پوشهٔ هرزنامه را هم ببینید.') +
					'<button type="button" class="acc-btn is-ghost" data-go="start">بازگشت به ورود</button></div>';
			} else if (s.step === 'done') {
				h = '<div class="acc-done"><span class="acc-stamp"><svg viewBox="0 0 52 52" width="46" height="46" fill="none" aria-hidden="true"><circle cx="26" cy="26" r="22"/><path d="M16 27l7 7 13-15"/></svg></span>' +
					title(s.attach ? 'شماره تأیید شد' : 'خوش آمدید' + (s.name ? '، ' + esc(s.name) : ''), s.attach ? 'از این پس می‌توانید با همین شماره و کد پیامکی وارد شوید.' : 'وارد حساب شدید.') + '</div>';
			}
			return h;
		}

		function go(step, dir) {
			st.dir = dir || 1; st.step = step; render(true);
		}
		function render(animate) {
			var from = box.offsetHeight;
			inner.innerHTML = '<div class="acc-step' + (animate && !reduce ? (st.dir > 0 ? ' in-next' : ' in-prev') : '') + '">' + view() + '</div>';
			wire();
			if (animate && !reduce && from) { var to = inner.offsetHeight; box.style.height = from + 'px'; void box.offsetHeight; box.style.height = to + 'px'; setTimeout(function () { box.style.height = ''; }, 460); }
			var first = $('input:not([type=checkbox]):not([name=website]), [data-otp-in]', inner);
			if (first && (opts.focus !== false || animate)) setTimeout(function () { try { first.focus({ preventScroll: true }); } catch (e) { first.focus(); } }, animate ? 60 : 0);
		}
		function showErr(f, msg) { var e = $('.acc-err', f || inner); if (e) { e.textContent = msg; e.hidden = !msg; } }
		function busy(btn, on) { if (btn) { btn.classList.toggle('is-busy', on); btn.disabled = on; } }

		function wire() {
			$$('[data-seg]', inner).forEach(function (sg) {
				sg.addEventListener('click', function (e) {
					var b = e.target.closest('button[data-v]'); if (!b) return;
					var k = sg.dataset.seg, v = b.dataset.v; if (st[k] === v) return;
					var old = st[k]; st[k] = v; var items = $$('button', sg).map(function (x) { return x.dataset.v; });
					sg.style.setProperty('--i', items.indexOf(v));
					$$('button', sg).forEach(function (x) { x.setAttribute('aria-selected', String(x === b)); });
					setTimeout(function () { st.dir = items.indexOf(v) > items.indexOf(old) ? -1 : 1; render(true); }, reduce ? 0 : 180);
				});
			});
			$$('[data-go]', inner).forEach(function (b) { b.addEventListener('click', function () { go(b.dataset.go, b.dataset.go === 'start' ? -1 : 1); }); });
			$$('[data-eye]', inner).forEach(function (b) { b.addEventListener('click', function () { var i = b.parentNode.querySelector('input'); var on = i.type === 'password'; i.type = on ? 'text' : 'password'; b.setAttribute('aria-pressed', String(on)); b.classList.toggle('on', on); }); });
			var pw = $('form[data-f=register] [name=password]', inner);
			if (pw) pw.addEventListener('input', function () { rules($('.acc-rules', inner), pw.value); });
			var f = $('form[data-f]', inner);
			if (f) f.addEventListener('submit', function (e) { e.preventDefault(); submit(f); });
			var done = $('[data-done]', inner); if (done) done.addEventListener('click', finish);
			if (st.step === 'code') otp();
		}

		function submit(f) {
			var k = f.dataset.f, el = f.elements, btn = $('.acc-btn', f);
			showErr(f, '');
			if (k === 'login') {
				var login = el.login.value.trim(), pass = el.password.value;
				if (!login || !pass) return showErr(f, 'ایمیل (یا شماره) و رمز را بنویسید.');
				busy(btn, true);
				api('account/login', { login: en(login), password: pass, remember: el.remember.checked }).then(signedIn, function (er) { busy(btn, false); showErr(f, er.message); shake(f); });
			} else if (k === 'register') {
				var name = el.name.value.trim(), email = el.email.value.trim(), p = el.password.value;
				if (name.length < 2) return showErr(f, 'نام خود را بنویسید.');
				if (!EMAIL.test(email)) return showErr(f, 'ایمیل درست نیست؛ مثل name@example.com.');
				if (!rules($('.acc-rules', f), p)) return showErr(f, 'رمز باید دست‌کم ۸ نویسه و شامل عدد و حرف باشد.');
				busy(btn, true);
				api('account/register', { name: name, email: email, password: p, website: el.website.value, elapsed: Date.now() - st.t0 }).then(function (r) { st.name = name; signedIn(r); }, function (er) { busy(btn, false); showErr(f, er.message); shake(f); });
			} else if (k === 'send') {
				var m = mobileOk(el.mobile.value);
				if (!m) return showErr(f, 'شمارهٔ موبایل درست نیست؛ مثل ۰۹۱۲۱۲۳۴۵۶۷.');
				st.mobile = m; st.name = el.name ? el.name.value.trim() : '';
				busy(btn, true);
				sendCode().then(function () { go('code'); }, function (er) { busy(btn, false); showErr(f, er.message); });
			} else if (k === 'name') {
				var nm = el.name.value.trim(); if (nm.length < 2) return showErr(f, 'نام دست‌کم دو حرف باشد.');
				busy(btn, true);
				api('account/profile', { name: nm }).then(function () { st.name = nm; finish(); }, function (er) { busy(btn, false); showErr(f, er.message); });
			} else if (k === 'lost') {
				var em = el.email.value.trim(); if (!EMAIL.test(em)) return showErr(f, 'ایمیل درست نیست.');
				busy(btn, true);
				api('account/lost', { email: em }).then(function () { go('sent'); }, function (er) { busy(btn, false); showErr(f, er.message); });
			}
		}
		function sendCode() {
			return api('account/sms/send', { mobile: st.mobile, attach: st.attach }).then(function (r) { st.wait = r.wait || 60; st.len = r.length || 5; st.sentAt = Date.now(); });
		}
		function otp() {
			var wrap = $('[data-otp]', inner), inp = $('[data-otp-in]', inner), boxes = $$('.acc-otp-boxes span', inner), state = $('.acc-otp-state', inner), rs = $('[data-resend]', inner), busyNow = false;
			function paint() {
				var v = inp.value, focused = document.activeElement === inp;
				boxes.forEach(function (b, i) { b.textContent = v[i] ? fa(v[i]) : ''; b.className = (v[i] ? 'has' : '') + (focused && (i === v.length || (i === st.len - 1 && v.length === st.len)) ? ' cur' : ''); });
			}
			inp.addEventListener('input', function () {
				inp.value = en(inp.value).replace(/\D/g, '').slice(0, st.len); wrap.classList.remove('bad'); showErr(inner, ''); paint();
				if (inp.value.length === st.len && !busyNow) verify(inp.value);
			});
			inp.addEventListener('focus', paint); inp.addEventListener('blur', paint);
			function verify(code) {
				busyNow = true; wrap.classList.add('is-busy'); state.textContent = 'در حال بررسی کد…';
				api('account/sms/verify', { mobile: st.mobile, code: code, name: st.name, attach: st.attach }).then(function (r) {
					wrap.classList.remove('is-busy'); wrap.classList.add('ok'); state.textContent = 'کد درست است.';
					if (st.attach) { setTimeout(function () { go('done'); setTimeout(function () { location.reload(); }, 1100); }, 350); return; }
					st.created = !!r.created; if (r.user) st.name = st.name || (r.user.name !== 'عضو تخت جمشید' ? r.user.name : '');
					A.nonce = r.nonce || A.nonce;
					setTimeout(function () { if (st.created && !st.name) go('name'); else signedIn(r); }, 350);
				}, function (er) {
					busyNow = false; wrap.classList.remove('is-busy'); wrap.classList.add('bad'); state.textContent = '';
					showErr(inner, er.message); shake(wrap);
					setTimeout(function () { inp.value = ''; paint(); inp.focus(); }, 650);
					if (er.code === 'tg_expired' || er.code === 'tg_tries') { st.wait = 0; tick(); }
				});
			}
			function tick() {
				clearInterval(timer);
				var left = function () { return Math.max(0, Math.ceil((st.sentAt + st.wait * 1000 - Date.now()) / 1000)); };
				var draw = function () { var l = st.wait ? left() : 0; rs.disabled = l > 0; rs.textContent = l > 0 ? 'فرستادن دوباره تا ' + fa(Math.floor(l / 60)) + ':' + fa(String(l % 60).padStart(2, '0')) : 'فرستادن دوبارهٔ کد'; if (!l) clearInterval(timer); };
				draw(); timer = setInterval(draw, 500);
			}
			rs.addEventListener('click', function () {
				rs.disabled = true; rs.textContent = 'در حال فرستادن…';
				sendCode().then(function () { toast('کد تازه فرستاده شد.'); inp.value = ''; paint(); inp.focus(); tick(); }, function (er) { showErr(inner, er.message); tick(); });
			});
			paint(); tick();
		}
		function signedIn(r) {
			if (r && r.nonce) A.nonce = r.nonce;
			if (r && r.user) { A.user = r.user; if (!st.name && r.user.name !== 'عضو تخت جمشید') st.name = r.user.name; }
			finish();
		}
		function finish() {
			go('done');
			if (typeof opts.onDone === 'function') opts.onDone(A.user);
			setTimeout(function () { if (opts.reloadTo) location.href = opts.reloadTo; else location.reload(); }, 1150);
		}
		render(false);
		return { destroy: function () { clearInterval(timer); } };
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
		var fromHash = function (quiet) { show((location.hash || '#home').slice(1), quiet); };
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
		var out = $('[data-acc-logout]', page);
		if (out) out.addEventListener('click', function () { out.disabled = true; api('account/logout').then(function () { location.href = A.account; }, function () { location.href = A.account; }); });
		var clr = $('[data-acc-clear]', page);
		if (clr) clr.addEventListener('click', function () { if (!confirm('تاریخچهٔ مطالعه پاک شود؟')) return; api('account/history/clear').then(function () { location.reload(); }, function (er) { toast(er.message); }); });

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
