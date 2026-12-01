/* lux — behaviour behind assets/css/lux.css. Pure decoration: without this file every page still
   reads and navigates the same. Nothing here runs for visitors who ask for reduced motion, and the
   pointer effects only exist for a real mouse. */
(function () {
	'use strict';
	var $ = function (s, r) { return (r || document).querySelector(s); };
	var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
	var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	var mouse = window.matchMedia('(hover:hover) and (pointer:fine)').matches;
	document.documentElement.classList.add('lux');

	/* ---------- page transitions: the photo you click becomes the article's lead photo ---------- */
	document.addEventListener('click', function (e) {
		var a = e.target.closest && e.target.closest('a.card, a.legend-card, a.search-item, a.fresh-card');
		if (!a || e.metaKey || e.ctrlKey || e.shiftKey || e.button) return;
		var img = $('.card-thumb img, .fresh-photo img, :scope > img', a), title = $('.card-title, .fresh-title, .legend-name b', a);
		$$('[data-vt]').forEach(function (el) { el.style.viewTransitionName = ''; el.removeAttribute('data-vt'); });
		if (img) { img.style.viewTransitionName = 'tg-hero'; img.setAttribute('data-vt', ''); }
		if (title) { title.style.viewTransitionName = 'tg-title'; title.setAttribute('data-vt', ''); }
	}, true);
	// a transition the browser gives up on (Back/Forward cache, an interrupted load) is not an error worth reporting
	['pageswap', 'pagereveal'].forEach(function (ev) {
		window.addEventListener(ev, function (e) { var v = e.viewTransition; if (v) { ['finished', 'ready', 'updateCallbackDone'].forEach(function (k) { if (v[k] && v[k].catch) v[k].catch(function () {}); }); } });
	});
	// coming back with the browser's Back button: clear the names so they cannot collide
	window.addEventListener('pageshow', function () { $$('[data-vt]').forEach(function (el) { el.style.viewTransitionName = ''; el.removeAttribute('data-vt'); }); });

	/* ---------- hero: floodlight beams and gold dust ---------- */
	var hero = $('.hero'), layers = hero && $('.hero-layers', hero);
	if (layers) {
		['b1', 'b2'].forEach(function (c) { var b = document.createElement('i'); b.className = 'lux-beam ' + c; layers.prepend(b); });
	}
	if (layers && !reduce) {
		var cv = document.createElement('canvas'); cv.className = 'lux-dust'; layers.appendChild(cv);
		var ctx = cv.getContext('2d'), W = 0, H = 0, dpr = Math.min(window.devicePixelRatio || 1, 2), motes = [], running = false, last = 0;
		var size = function () {
			var r = hero.getBoundingClientRect(); W = r.width; H = r.height; cv.width = W * dpr; cv.height = H * dpr; ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
			var want = Math.round(Math.min(W < 700 ? 40 : 90, W * H / 16000));
			while (motes.length < want) motes.push(mote(true));
			motes.length = want;
		};
		var mote = function (anywhere) {
			var depth = Math.random();
			return { x: Math.random() * W, y: anywhere ? Math.random() * H : H + 10, r: 0.5 + depth * 1.9, vy: -(4 + depth * 16), vx: (Math.random() - 0.5) * 6, ph: Math.random() * 6.28, tw: 0.6 + Math.random() * 1.6, a: 0.18 + depth * 0.55 };
		};
		var sprite = document.createElement('canvas'); sprite.width = sprite.height = 32;
		(function () { var sc = sprite.getContext('2d'), sg = sc.createRadialGradient(16, 16, 0, 16, 16, 16); sg.addColorStop(0, 'rgba(255,232,160,1)'); sg.addColorStop(1, 'rgba(216,178,74,0)'); sc.fillStyle = sg; sc.fillRect(0, 0, 32, 32); })();
		var frame = function (now) {
			if (!running) return;
			var dt = Math.min(0.05, (now - last) / 1000 || 0.016); last = now;
			ctx.clearRect(0, 0, W, H);
			for (var i = 0; i < motes.length; i++) {
				var m = motes[i];
				m.y += m.vy * dt; m.x += (m.vx + Math.sin(now / 1400 + m.ph) * 5) * dt;
				if (m.y < -12 || m.x < -12 || m.x > W + 12) { motes[i] = m = mote(false); }
				var alpha = m.a * (0.55 + 0.45 * Math.sin(now / 1000 * m.tw + m.ph)), rr = m.r * 3.2;
				// 2026-12-01 (performance): the glow is one pre-drawn sprite, stamped with its alpha
				ctx.globalAlpha = alpha; ctx.drawImage(sprite, m.x - rr, m.y - rr, rr * 2, rr * 2);
			}
			ctx.globalAlpha = 1;
			requestAnimationFrame(frame);
		};
		var play = function (on) { if (on && !running) { running = true; last = performance.now(); requestAnimationFrame(frame); } else if (!on) running = false; };
		size(); window.addEventListener('resize', size);
		if ('IntersectionObserver' in window) new IntersectionObserver(function (en) { play(en[0].isIntersecting && !document.hidden); }).observe(hero); else play(true);
		document.addEventListener('visibilitychange', function () { play(!document.hidden && hero.getBoundingClientRect().bottom > 0); });

		// the three prints answer the pointer with a little depth
		var art = $('.hero-art', hero);
		if (art && mouse) {
			var raf = 0;
			hero.addEventListener('mousemove', function (e) {
				if (raf) return;
				raf = requestAnimationFrame(function () {
					raf = 0; var r = hero.getBoundingClientRect();
					art.style.setProperty('--px', ((e.clientX - r.left) / r.width - 0.5).toFixed(3)); art.style.setProperty('--py', ((e.clientY - r.top) / r.height - 0.5).toFixed(3));
				});
			});
		}
	}

	/* ---------- tilt with a moving highlight (cards, legends, seasons) ---------- */
	if (mouse && !reduce) {
		var tiltable = 'a.card, a.legend-card, a.season-card';
		$$('a.legend-card, a.season-card').forEach(function (c) { var g = document.createElement('span'); g.className = 'lux-glare'; g.setAttribute('aria-hidden', 'true'); c.appendChild(g); });
		document.addEventListener('mousemove', function (e) {
			var c = e.target.closest && e.target.closest(tiltable); if (!c) return;
			var r = c.getBoundingClientRect(), x = (e.clientX - r.left) / r.width, y = (e.clientY - r.top) / r.height, big = r.width > 480 ? 0.45 : 1;
			c.classList.add('is-tilting');
			c.style.setProperty('--gx', (x * 100).toFixed(1) + '%'); c.style.setProperty('--gy', (y * 100).toFixed(1) + '%');
			c.style.setProperty('--ty', ((x - 0.5) * 9 * big).toFixed(2) + 'deg'); c.style.setProperty('--tx', ((0.5 - y) * 8 * big).toFixed(2) + 'deg');
		}, { passive: true });
		document.addEventListener('mouseout', function (e) {
			var c = e.target.closest && e.target.closest(tiltable);
			if (c && !c.contains(e.relatedTarget)) { c.classList.remove('is-tilting'); c.style.removeProperty('--tx'); c.style.removeProperty('--ty'); }
		});

		/* magnetic buttons */
		$$('.btn-gold, .btn-ghost').forEach(function (b) {
			b.addEventListener('mousemove', function (e) {
				var r = b.getBoundingClientRect();
				b.style.setProperty('--mgx', ((e.clientX - r.left - r.width / 2) * 0.22).toFixed(1) + 'px'); b.style.setProperty('--mgy', ((e.clientY - r.top - r.height / 2) * 0.3).toFixed(1) + 'px');
			});
			b.addEventListener('mouseleave', function () { b.style.removeProperty('--mgx'); b.style.removeProperty('--mgy'); });
		});

		/* pointer companion: the system pointer is replaced by a drawn gold arrow that sits exactly on the mouse.
		   Over links it brightens and a small ring with a turning dashed orbit opens round its tip; over photographs
		   a gold label rides beside it; in text fields the system text cursor comes back. A click (left or right)
		   presses the arrow in with a spring and sends a ripple and sparks out of its tip. The system pointer is
		   hidden only after the first mouse move, so there is never a moment with no pointer at all. */
		var cur = document.createElement('div'); cur.className = 'lux-cursor'; cur.setAttribute('aria-hidden', 'true');
		cur.innerHTML = '<i class="lux-tip"></i><svg viewBox="0 0 15 21" width="19" height="26.6"><defs><linearGradient id="luxCurG" x1="0" y1="0" x2="1" y2="1">' +
			'<stop offset="0" stop-color="#fbe8ad"/><stop offset=".55" stop-color="#d8b24a"/><stop offset="1" stop-color="#9c7624"/></linearGradient></defs>' +
			'<path d="M1 1 L1 16.6 L4.9 12.9 L7.6 19.2 L10.2 18.1 L7.5 11.9 L12.9 11.7 Z"' +
			' fill="url(#luxCurG)" stroke="#1b1206" stroke-width="1" stroke-linejoin="miter"/>' +
			'<path d="M2.5 4.6 L2.5 12.4" stroke="rgba(255,248,220,.7)" stroke-width=".8" stroke-linecap="round"/></svg><span></span>';
		document.body.appendChild(cur);
		// An open modal <dialog> sits in the browser's top layer, above every z-index: the pointer (and the click
		// bursts) must live inside it while it is open, or they are drawn underneath and the pointer vanishes.
		var layer = function () {
			var d = null;
			try { d = document.querySelector('dialog:modal'); } catch (e) { d = document.querySelector('dialog[open]'); }
			return d || document.body;
		};
		// re-home the pointer right after a click opens a dialog, and when one closes, without waiting for a mouse move
		var rehome = function () { var h = layer(); if (cur.parentNode !== h) h.appendChild(cur); };
		document.addEventListener('click', function () { setTimeout(rehome, 0); }, true);
		document.addEventListener('close', function () { setTimeout(rehome, 0); }, true);
		var root = document.documentElement, label = cur.querySelector('span');
		var TEXT = 'input:not([type=button]):not([type=submit]):not([type=checkbox]):not([type=radio]):not([type=range]):not([type=file]), textarea, [contenteditable="true"]';
		document.addEventListener('mousemove', function (e) {
			cur.style.transform = 'translate3d(' + e.clientX + 'px,' + e.clientY + 'px,0)';
			rehome();
			if (!cur.classList.contains('on')) { cur.classList.add('on'); root.classList.add('lux-cur'); }
			var t = e.target, text = '';
			if (!t || !t.closest) return;
			// only over photographs, so the label never sits on text someone is reading
			if (t.closest('.photo-wall figure, .article-hero, #artBody img')) text = 'بزرگ‌نمایی';
			else if (t.closest('a.card .card-thumb, a.legend-card, a.season-card')) text = 'خواندن';
			if (t.closest('.lightbox, .search-overlay, .mobile-menu')) text = '';
			cur.classList.toggle('label', !!text); if (text) label.textContent = text;
			cur.classList.toggle('link', !!t.closest('a, button, [role=button], select, label, summary, .photo-wall figure'));
			cur.classList.toggle('text', !!t.closest(TEXT));
		}, { passive: true });
		// the page moved under a still pointer: what is beneath it is no longer known
		window.addEventListener('scroll', function () { cur.classList.remove('label'); }, { passive: true });
		var burst = function (x, y, right) {
			var b = document.createElement('div'); b.className = 'lux-burst' + (right ? ' alt' : ''); b.setAttribute('aria-hidden', 'true');
			b.style.left = x + 'px'; b.style.top = y + 'px';
			var html = '<b></b><b class="b2"></b>';
			for (var k = 0; k < 8; k++) html += '<em style="--a:' + (k * 45 + (right ? 22.5 : 0)) + 'deg;--l:' + (22 + (k % 2) * 10) + 'px"></em>';
			b.innerHTML = html; layer().appendChild(b);
			setTimeout(function () { b.remove(); }, 900);
		};
		document.addEventListener('mousedown', function (e) {
			if (e.button !== 0 && e.button !== 2) return;
			cur.classList.add('down');
			if (!cur.classList.contains('text')) burst(e.clientX, e.clientY, e.button === 2);
		});
		var up = function () { cur.classList.remove('down'); };
		document.addEventListener('mouseup', up); window.addEventListener('blur', up);
		document.documentElement.addEventListener('mouseleave', function () { cur.classList.remove('on'); });
		document.documentElement.addEventListener('mouseenter', function () { if (root.classList.contains('lux-cur')) cur.classList.add('on'); });
	}

	/* ---------- article photographs unroll as they come into view ---------- */
	var body = $('#artBody');
	if (body && !reduce && 'IntersectionObserver' in window) {
		var io = new IntersectionObserver(function (entries) {
			entries.forEach(function (e) { if (e.isIntersecting) { e.target.classList.add('lux-in'); io.unobserve(e.target); } });
		}, { rootMargin: '0px 0px -8% 0px' });
		$$('img', body).forEach(function (im) {
			if (im.getBoundingClientRect().top < window.innerHeight) return; // already on screen: leave it alone
			im.classList.add('lux-wait'); io.observe(im);
		});
	}
})();
