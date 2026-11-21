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
		if ('MutationObserver' in window) new MutationObserver(function () { watchTiles(wall); }).observe(wall, { childList: true });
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
		$$('a', links).forEach(function (a) { a.addEventListener('mouseenter', function () { to(a); }); a.addEventListener('focus', function () { to(a); }); });
		links.addEventListener('mouseleave', function () { to(null); });
		links.addEventListener('focusout', function (e) { if (!links.contains(e.relatedTarget)) to(null); });
	}

	/* «سال به سال»: year tabs (21st.dev "Interactive Timeline") */
	$$('[data-tl]').forEach(function (tl) {
		var tabs = $$('[role=tab]', tl), panels = $$('.tl-panel', tl);
		function pick(i, focus) {
			i = (i + tabs.length) % tabs.length;
			tabs.forEach(function (t, n) { t.setAttribute('aria-selected', n === i ? 'true' : 'false'); t.tabIndex = n === i ? 0 : -1; });
			panels.forEach(function (p, n) { p.classList.toggle('on', n === i); });
			var row = tabs[i].parentNode;
			if (row.scrollWidth > row.clientWidth) row.scrollTo({ left: tabs[i].offsetLeft - (row.clientWidth - tabs[i].offsetWidth) / 2, behavior: reduce ? 'auto' : 'smooth' });
			if (focus) tabs[i].focus();
		}
		tabs.forEach(function (t, i) {
			t.addEventListener('click', function () { pick(i); });
			t.addEventListener('keydown', function (e) {
				var k = e.key, d = (k === 'ArrowDown' || k === 'ArrowLeft') ? 1 : (k === 'ArrowUp' || k === 'ArrowRight') ? -1 : 0;
				if (d) { e.preventDefault(); pick(i + d, true); }
				else if (k === 'Home') { e.preventDefault(); pick(0, true); }
				else if (k === 'End') { e.preventDefault(); pick(tabs.length - 1, true); }
			});
		});
	});

	/* «عکس‌های کمیاب»: photos spread from a stack into an ellipse while the section scrolls by
	   (21st.dev "Cinematic Orbit Hero"; same geometry, springs replaced by a simple easing loop) */
	$$('[data-orbit]').forEach(function (sec) {
		var cards = $$('.orbit-card', sec), n = cards.length, copy = $('.orbit-copy', sec), glow = $('.orbit-glow', sec);
		if (reduce || !n || !window.requestAnimationFrame) { sec.classList.add('flat'); return; }
		var geo = cards.map(function (c, i) {
			var a = i * Math.PI * 2 / n - Math.PI / 2, depth = Math.sin(a), k = i - n / 2;
			c.style.zIndex = Math.round((depth + 1) * 100);
			return { x: Math.cos(a) * 42, y: depth * 15 + 16, xs: Math.cos(a) * 42 * 0.7, ys: depth * 15 * 1.3 + 14, rot: Math.cos(a) * 15, sc: 0.8 + depth * 0.25, ox: k * 4, oy: k * 3, orot: k * 3, df: 0.2 + (depth + 1) / 2 };
		});
		var target = 0, p = -1, px = 0, py = 0, tx = 0, ty = 0, raf = 0, seen = false;
		function measure() {
			var r = sec.getBoundingClientRect(), span = r.height - window.innerHeight;
			var raw = span > 0 ? Math.min(1, Math.max(0, -r.top / span)) : 1;
			target = Math.min(1, Math.max(0, (raw - 0.1) / 0.8));
		}
		function frame() {
			raf = 0;
			var np = p < 0 ? target : p + (target - p) * 0.09;
			if (Math.abs(target - np) < 0.0006) np = target;
			px += (tx - px) * 0.06; py += (ty - py) * 0.06;
			var moving = np !== p || Math.abs(tx - px) > 0.002 || Math.abs(ty - py) > 0.002;
			p = np;
			var e = p < 0.5 ? 4 * p * p * p : 1 - Math.pow(-2 * p + 2, 3) / 2, small = window.innerWidth < 768;
			geo.forEach(function (g, i) {
				var gx = small ? g.xs : g.x, gy = small ? g.ys : g.y, s = cards[i].style;
				s.setProperty('--x', (g.ox + (gx - g.ox) * e - px * 5 * g.df * p).toFixed(3) + 'vw');
				s.setProperty('--y', (g.oy + (gy - g.oy) * e - py * 5 * g.df * p).toFixed(3) + 'vh');
				s.setProperty('--r', (g.orot + (g.rot - g.orot) * p).toFixed(2) + 'deg');
				s.setProperty('--s', (0.6 + (g.sc - 0.6) * p).toFixed(3));
			});
			var ts = (0.85 + 0.15 * p).toFixed(3);
			copy.style.setProperty('--to', Math.min(1, Math.max(0, (p - 0.2) / 0.6)).toFixed(3)); copy.style.setProperty('--ts', ts); glow.style.setProperty('--ts', ts);
			sec.classList.toggle('spread', p > 0.95);
			if (moving && seen) raf = requestAnimationFrame(frame);
		}
		function kick() { measure(); if (!raf) raf = requestAnimationFrame(frame); }
		window.addEventListener('scroll', kick, { passive: true }); window.addEventListener('resize', kick);
		if (fine) window.addEventListener('pointermove', function (ev) {
			if (!seen || p < 0.95) { tx = ty = 0; return; }
			tx = (ev.clientX / window.innerWidth - 0.5) * 2; ty = (ev.clientY / window.innerHeight - 0.5) * 2;
			if (!raf) raf = requestAnimationFrame(frame);
		}, { passive: true });
		if ('IntersectionObserver' in window) new IntersectionObserver(function (en) { seen = en[0].isIntersecting; if (seen) kick(); }).observe(sec); else seen = true;
		measure(); frame();
	});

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
