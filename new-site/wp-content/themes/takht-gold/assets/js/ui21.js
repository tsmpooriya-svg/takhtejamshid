/* ui21 — small behaviours behind assets/css/ui21.css. Everything here is decoration:
   if this file fails to load, the site works exactly as before. */
(function () {
	'use strict';
	var $ = function (s, r) { return (r || document).querySelector(s); };
	var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
	var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	var fine = window.matchMedia('(hover:hover) and (pointer:fine)').matches;

	/* photo walls: tiles fade and sharpen in, a few at a time (Masonry Lightbox entrance) */
	var io = 'IntersectionObserver' in window ? new IntersectionObserver(function (entries) {
		var n = 0;
		entries.forEach(function (e) {
			if (!e.isIntersecting) return;
			var f = e.target; io.unobserve(f);
			f.style.setProperty('--d', (Math.min(n++, 11) * 50) + 'ms'); f.classList.add('in');
			setTimeout(function () { f.classList.add('settled'); }, 1300);
		});
	}, { rootMargin: '0px 0px -40px 0px' }) : null;
	function watchTiles(root) { $$('figure:not(.in)', root).forEach(function (f) { if (io) io.observe(f); else f.classList.add('in', 'settled'); }); }
	$$('.photo-wall').forEach(function (wall) {
		watchTiles(wall);
		if ('MutationObserver' in window) new MutationObserver(function () { watchTiles(wall); }).observe(wall, { childList: true, subtree: true }); // subtree: the gallery wall keeps its tiles inside column boxes
	});

	/* hero: a soft light follows the cursor */
	var hero = $('.hero');
	if (hero && fine && !reduce) {
		var layers = $('.hero-layers', hero), raf = 0;
		hero.addEventListener('mousemove', function (e) {
			if (raf) return;
			raf = requestAnimationFrame(function () {
				raf = 0; var r = hero.getBoundingClientRect();
				layers.style.setProperty('--sx', ((e.clientX - r.left) / r.width * 100).toFixed(1) + '%');
				layers.style.setProperty('--sy', ((e.clientY - r.top) / r.height * 100).toFixed(1) + '%');
			});
		});
		hero.addEventListener('mouseleave', function () { layers.style.removeProperty('--sx'); layers.style.removeProperty('--sy'); });
	}

	/* nav: a pill slides behind the hovered link and rests on the active one */
	var links = $('.nav-links');
	if (links && fine) {
		var pill = document.createElement('span'); pill.className = 'nav-pill'; pill.setAttribute('aria-hidden', 'true'); links.prepend(pill);
		var to = function (a) {
			if (!a) { links.classList.remove('has-pill'); return; }
			var r = a.getBoundingClientRect(), b = links.getBoundingClientRect();
			// measured from the inline-start edge, so the same code serves RTL and LTR
			var rtl = getComputedStyle(links).direction === 'rtl', off = rtl ? b.right - r.right : r.left - b.left;
			pill.style.width = r.width + 'px'; pill.style.transform = 'translateX(' + (rtl ? -off : off) + 'px)';
			links.classList.add('has-pill');
		};
		// the «فروشگاه» pill has its own gold hover, so the sliding pill steps aside there
		$$('a', links).forEach(function (a) { var own = a.classList.contains('nav-shop'); a.addEventListener('mouseenter', function () { to(own ? null : a); }); a.addEventListener('focus', function () { to(own ? null : a); }); });
		links.addEventListener('mouseleave', function () { to(null); });
		links.addEventListener('focusout', function (e) { if (!links.contains(e.relatedTarget)) to(null); });
	}

	/* article: reading progress under the nav */
	var body = $('#artBody');
	if (body) {
		var bar = document.createElement('div'); bar.className = 'read-progress'; bar.setAttribute('aria-hidden', 'true'); bar.innerHTML = '<i></i>';
		document.body.appendChild(bar);
		var tick = 0, paint = function () {
			tick = 0;
			var r = body.getBoundingClientRect(), total = r.height - window.innerHeight * 0.6;
			var p = total > 0 ? Math.min(1, Math.max(0, -r.top / total)) : 0;
			bar.style.setProperty('--p', p.toFixed(4)); bar.classList.toggle('on', p > 0.005);
		};
		window.addEventListener('scroll', function () { if (!tick) tick = requestAnimationFrame(paint); }, { passive: true });
		window.addEventListener('resize', paint); paint();
	}
})();
