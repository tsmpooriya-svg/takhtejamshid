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
		var a = e.target.closest && e.target.closest('a.card, a.legend-card, a.search-item');
		if (!a || e.metaKey || e.ctrlKey || e.shiftKey || e.button) return;
		var img = $('.card-thumb img, :scope > img', a), title = $('.card-title, .legend-name b', a);
		$$('[data-vt]').forEach(function (el) { el.style.viewTransitionName = ''; el.removeAttribute('data-vt'); });
		if (img) { img.style.viewTransitionName = 'tg-hero'; img.setAttribute('data-vt', ''); }
		if (title) { title.style.viewTransitionName = 'tg-title'; title.setAttribute('data-vt', ''); }
	}, true);
	// a transition the browser gives up on (Back/Forward cache, an interrupted load) is not an error worth reporting
	['pageswap', 'pagereveal'].forEach(function (ev) {
		window.addEventListener(ev, function (e) { if (e.viewTransition) { e.viewTransition.finished.catch(function () {}); if (e.viewTransition.ready) e.viewTransition.ready.catch(function () {}); } });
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
			var want = Math.round(Math.min(110, W * H / 14000));
			while (motes.length < want) motes.push(mote(true));
			motes.length = want;
		};
		var mote = function (anywhere) {
			var depth = Math.random();
			return { x: Math.random() * W, y: anywhere ? Math.random() * H : H + 10, r: 0.5 + depth * 1.9, vy: -(4 + depth * 16), vx: (Math.random() - 0.5) * 6, ph: Math.random() * 6.28, tw: 0.6 + Math.random() * 1.6, a: 0.18 + depth * 0.55 };
		};
		var frame = function (now) {
			if (!running) return;
			var dt = Math.min(0.05, (now - last) / 1000 || 0.016); last = now;
			ctx.clearRect(0, 0, W, H);
			for (var i = 0; i < motes.length; i++) {
				var m = motes[i];
				m.y += m.vy * dt; m.x += (m.vx + Math.sin(now / 1400 + m.ph) * 5) * dt;
				if (m.y < -12 || m.x < -12 || m.x > W + 12) { motes[i] = m = mote(false); }
				var alpha = m.a * (0.55 + 0.45 * Math.sin(now / 1000 * m.tw + m.ph));
				var g = ctx.createRadialGradient(m.x, m.y, 0, m.x, m.y, m.r * 3.2);
				g.addColorStop(0, 'rgba(255,232,160,' + alpha.toFixed(3) + ')'); g.addColorStop(1, 'rgba(216,178,74,0)');
				ctx.fillStyle = g; ctx.beginPath(); ctx.arc(m.x, m.y, m.r * 3.2, 0, 6.2832); ctx.fill();
			}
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

		/* pointer companion: a ring that trails the cursor and names what a click will do */
		var ring = document.createElement('div'); ring.className = 'lux-cursor'; ring.setAttribute('aria-hidden', 'true'); ring.innerHTML = '<span></span>';
		document.body.appendChild(ring);
		var label = ring.firstChild, tx = 0, ty = 0, cx = 0, cy = 0, moving = false;
		var loop = function () {
			cx += (tx - cx) * 0.2; cy += (ty - cy) * 0.2;
			ring.style.transform = 'translate(' + cx.toFixed(1) + 'px,' + cy.toFixed(1) + 'px)';
			if (Math.abs(tx - cx) + Math.abs(ty - cy) > 0.3) requestAnimationFrame(loop); else moving = false;
		};
		document.addEventListener('mousemove', function (e) {
			tx = e.clientX; ty = e.clientY;
			if (!ring.classList.contains('on')) { cx = tx; cy = ty; ring.classList.add('on'); }
			if (!moving) { moving = true; requestAnimationFrame(loop); }
			var t = e.target, text = '';
			// only over photographs, so the disc never sits on text someone is reading
			if (t.closest('.photo-wall figure, .article-hero, #artBody img')) text = 'بزرگ‌نمایی';
			else if (t.closest('a.card .card-thumb, a.legend-card, a.season-card')) text = 'خواندن';
			var overlay = t.closest('.lightbox, .search-overlay, .mobile-menu');
			if (overlay) text = '';
			ring.classList.toggle('label', !!text); if (text) label.textContent = text;
			ring.classList.toggle('link', !text && !!t.closest('a, button, [role=button], input, select, label'));
		}, { passive: true });
		// the page moved under a still pointer: what is beneath it is no longer known
		window.addEventListener('scroll', function () { ring.classList.remove('label', 'link'); }, { passive: true });
		document.addEventListener('mousedown', function () { ring.classList.add('down'); });
		document.addEventListener('mouseup', function () { ring.classList.remove('down'); });
		document.documentElement.addEventListener('mouseleave', function () { ring.classList.remove('on'); });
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
