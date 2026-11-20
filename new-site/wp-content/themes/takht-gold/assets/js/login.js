/* Login layer (2026-11-17), adapted from the 21st.dev component "Sign In Card" (jatin-yadav05/sign-in-card-2):
   adds the border beams and a heading to WordPress's own form, tilts the card toward the pointer, and shows a
   spinner while the form submits. It never changes the form's fields or where it posts. */
(function () {
	var d = document;
	var form = d.querySelector('#loginform, #lostpasswordform, #resetpassform, #registerform');
	if (!form) return;
	form.classList.add('lg-card');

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

	form.addEventListener('submit', function () { form.classList.add('is-loading'); });
	// If the browser restores the page from its cache (Back button), drop the loading state.
	addEventListener('pageshow', function () { form.classList.remove('is-loading'); });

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
