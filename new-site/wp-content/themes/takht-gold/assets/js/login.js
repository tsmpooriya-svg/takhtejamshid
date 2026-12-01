/* Login layer (2026-11-17), adapted from the 21st.dev component "Sign In Card" (jatin-yadav05/sign-in-card-2):
   adds the border beams and a heading to WordPress's own form, tilts the card toward the pointer, and shows a
   spinner while the form submits. It never changes the form's fields or where it posts. */
(function () {
	var d = document;
	var form = d.querySelector('#loginform, #lostpasswordform, #resetpassform, #registerform');
	if (!form) return;
	form.classList.add('lg-card');

	/* round 4 (2026-12-02): background lines like the copy-code screen (calmer, blurred), a glow round the screen and a light
	   running round the card, both coloured by the state on <body data-st>: idle gold, wait yellow, ok green, bad red. */
	var body = d.body;
	var setSt = function (st) { body.setAttribute('data-st', st); };
	var lines = function (pos) {
		var h = '<svg viewBox="0 0 696 316" preserveAspectRatio="xMidYMid slice" aria-hidden="true">';
		for (var i = 0; i < 36; i += 3) { // every third line: soft and light to draw
			var x = function (n) { return n - i * 5 * pos; };
			h += '<path pathLength="1" style="stroke-width:' + (0.5 + i * 0.03).toFixed(2) + ';stroke-opacity:' + (0.08 + i * 0.016).toFixed(3) + ';animation-duration:' + (42 + ((i * 7919) % 160) / 10).toFixed(1) + 's;animation-delay:-' + ((i * 3571) % 300) / 10 + 's" d="M' + x(-380) + ' ' + (-189 - i * 6) + 'C' + x(-380) + ' ' + (-189 - i * 6) + ' ' + x(-312) + ' ' + (216 - i * 6) + ' ' + x(152) + ' ' + (343 - i * 6) + 'C' + x(616) + ' ' + (470 - i * 6) + ' ' + x(684) + ' ' + (875 - i * 6) + ' ' + x(684) + ' ' + (875 - i * 6) + '"/>';
		}
		return h + '</svg>';
	};
	var bg = d.createElement('div'); bg.className = 'lg-lines'; bg.setAttribute('aria-hidden', 'true'); bg.innerHTML = lines(1) + lines(-1);
	var halo = d.createElement('div'); halo.className = 'lg-halo'; halo.setAttribute('aria-hidden', 'true');
	body.insertBefore(halo, body.firstChild); body.insertBefore(bg, body.firstChild);
	var edge = d.createElement('span'); edge.className = 'lg-edge'; edge.setAttribute('aria-hidden', 'true');
	var shine = d.createElement('span'); shine.className = 'lg-shine'; shine.setAttribute('aria-hidden', 'true');
	form.insertBefore(shine, form.firstChild); form.insertBefore(edge, form.firstChild);
	var h1 = d.querySelector('.login h1');
	if (h1) {
		var badge = d.createElement('span'); badge.className = 'lg-badge'; badge.setAttribute('aria-hidden', 'true');
		badge.innerHTML = '<i></i><svg class="is-ok" viewBox="0 0 24 24"><path class="k" d="M6 12.5l4 4L18 8"/></svg><svg class="is-bad" viewBox="0 0 24 24"><path class="k" d="M7.5 7.5l9 9M16.5 7.5l-9 9"/></svg>';
		h1.appendChild(badge);
	}
	// WordPress answered with an error (wrong password, lockout…): red for a moment, then back to gold
	if (d.getElementById('login_error')) { setSt('bad'); setTimeout(function () { setSt('idle'); }, 4200); }
	else setSt('idle');

	var beams = d.createElement('div');
	beams.className = 'lg-beams';
	beams.setAttribute('aria-hidden', 'true');
	beams.innerHTML = '<span class="lg-b lg-b-t"></span><span class="lg-b lg-b-r"></span><span class="lg-b lg-b-b"></span><span class="lg-b lg-b-l"></span>' +
		'<i class="lg-c lg-c-1"></i><i class="lg-c lg-c-2"></i><i class="lg-c lg-c-3"></i><i class="lg-c lg-c-4"></i>';
	form.insertBefore(beams, form.firstChild);

	var titles = { loginform: 'ورود به پنل', lostpasswordform: 'بازیابی رمز', resetpassform: 'رمز تازه', registerform: 'نام‌نویسی' };
	var cfg = window.TGLogin || {};
	var head = d.createElement('div');
	head.className = 'lg-head';
	var b = d.createElement('b');
	b.textContent = titles[form.id] || cfg.title || '';
	var s = d.createElement('span');
	s.textContent = cfg.sub || '';
	head.appendChild(b);
	head.appendChild(s);
	form.insertBefore(head, beams.nextSibling);

	form.addEventListener('submit', function () { form.classList.add('is-loading'); setSt('wait'); });

	/* 2026-12-01 (owner: animation when the sign-in is accepted + a transition into the panel). Only the sign-in form:
	   it is sent in the background with the browser's own cookies. WordPress answers a right password with a redirect
	   (seen here as an «opaqueredirect»): the card shows a drawn tick, the trophy lights up, a gold iris opens and the
	   panel loads. Any other answer (wrong password, lockout, a notice) is WordPress's own page, shown exactly as it
	   came — the password is never sent twice. Without fetch the form posts normally. */
	if (form.id === 'loginform' && window.fetch && window.FormData) {
		form.addEventListener('submit', function (e) {
			if (e.defaultPrevented) return;
			e.preventDefault();
			var go = (form.querySelector('[name=redirect_to]') || {}).value || '';
			// the yellow «checking» state stays at least 1.4 s, so it is seen even when the server answers at once (2026-12-02)
			var t0 = Date.now(), hold = function (fn) { setTimeout(fn, Math.max(0, 1400 - (Date.now() - t0))); };
			fetch(form.action, { method: 'POST', body: new FormData(form), credentials: 'same-origin', redirect: 'manual' })
				.then(function (r) {
					if (r.type === 'opaqueredirect' || (r.status >= 300 && r.status < 400)) return hold(function () { success(go || '/wp-admin/'); });
					return r.text().then(function (html) { hold(function () { d.open(); d.write(html); d.close(); }); });
				})
				.catch(function () { form.classList.remove('is-loading'); HTMLFormElement.prototype.submit.call(form); });
		});
	}
	function success(to) {
		var ok = d.createElement('div');
		ok.className = 'lg-ok';
		ok.setAttribute('role', 'status');
		ok.innerHTML = '<i class="lg-ring"></i><svg viewBox="0 0 86 86" aria-hidden="true"><circle cx="43" cy="43" r="40"/><path d="M26 44l11 11 23-24"/></svg>' +
			'<b>خوش آمدید</b><span>ورود انجام شد؛ پنل باز می‌شود…</span><span class="lg-ok-bar"><i></i></span>';
		form.appendChild(ok);
		form.classList.remove('is-loading');
		form.style.transform = '';
		form.classList.add('is-ok');
		setSt('ok');
		d.body.classList.add('lg-done');
		var iris = d.createElement('div');
		iris.className = 'lg-iris';
		var cup = d.querySelector('.login h1 a');
		if (cup) {
			var r = cup.getBoundingClientRect();
			iris.style.setProperty('--ix', (r.left + r.width / 2) + 'px');
			iris.style.setProperty('--iy', (r.top + r.height / 2) + 'px');
		}
		d.body.appendChild(iris);
		var reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
		setTimeout(function () { d.body.classList.add('lg-go'); }, reduce ? 300 : 1450);
		setTimeout(function () { location.href = to; }, reduce ? 500 : 2300);
	}
	// If the browser restores the page from its cache (Back button), drop the loading state.
	addEventListener('pageshow', function (e) { form.classList.remove('is-loading'); if (e.persisted) setSt('idle'); });

	var reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
	var fine = matchMedia('(pointer: fine)').matches;
	if (reduce || !fine) return;
	var login = d.getElementById('login') || form.parentNode;
	var raf = 0;
	login.addEventListener('pointermove', function (e) {
		if (raf) return;
		raf = requestAnimationFrame(function () {
			raf = 0;
			var r = form.getBoundingClientRect();
			var x = Math.max(-1, Math.min(1, (e.clientX - r.left - r.width / 2) / (r.width / 2)));
			var y = Math.max(-1, Math.min(1, (e.clientY - r.top - r.height / 2) / (r.height / 2)));
			form.style.transform = 'rotateX(' + (-y * 7).toFixed(2) + 'deg) rotateY(' + (x * 7).toFixed(2) + 'deg) translateZ(10px)';
		});
	});
	login.addEventListener('pointerleave', function () { form.style.transform = ''; });
})();
