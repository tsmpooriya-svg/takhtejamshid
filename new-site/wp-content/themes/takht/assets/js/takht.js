/* Takht Jamshid — small progressive enhancements. Everything works without this file. */
(function () {
	'use strict';

	// 1. Compact logo in the sticky nav once the masthead scrolls away.
	var nav = document.querySelector('.mainnav');
	var mast = document.querySelector('.mast');
	if (nav && mast && 'IntersectionObserver' in window) {
		new IntersectionObserver(function (e) {
			nav.classList.toggle('is-stuck', !e[0].isIntersecting);
		}).observe(mast);
	}

	// 2. Scroll reveal for below-the-fold blocks.
	var items = document.querySelectorAll('.reveal');
	if (items.length && 'IntersectionObserver' in window) {
		var io = new IntersectionObserver(function (entries) {
			entries.forEach(function (en) {
				if (en.isIntersecting) {
					en.target.classList.add('in');
					io.unobserve(en.target);
				}
			});
		}, { rootMargin: '0px 0px -8% 0px' });
		items.forEach(function (el) { io.observe(el); });
	} else {
		items.forEach(function (el) { el.classList.add('in'); });
	}

	// 3. Reading progress bar on articles.
	var bar = document.querySelector('.progress');
	var body = document.querySelector('.entry');
	if (bar && body) {
		var ticking = false;
		var update = function () {
			var r = body.getBoundingClientRect();
			var total = r.height - window.innerHeight * 0.6;
			var p = Math.min(1, Math.max(0, -r.top / (total > 0 ? total : 1)));
			bar.style.transform = 'scaleX(' + p + ')';
			ticking = false;
		};
		window.addEventListener('scroll', function () {
			if (!ticking) { ticking = true; requestAnimationFrame(update); }
		}, { passive: true });
		update();
	}

	// 4. Photo viewer for article images (pattern adapted from 21st.dev "Masonry Lightbox").
	//    Click or Enter opens the photo full screen with its caption; Esc closes; arrows move.
	var photos = body ? Array.prototype.filter.call(body.querySelectorAll('img'), function (im) {
		return !im.closest('a') || /\.(jpe?g|png|gif|webp)(\?|$)/i.test(im.closest('a').getAttribute('href') || '');
	}) : [];
	if (photos.length) {
		var fa = function (n) { return String(n).replace(/\d/g, function (d) { return '۰۱۲۳۴۵۶۷۸۹'[d]; }); };
		var lb, lbImg, lbCap, idx = 0, lastFocus = null, prevOverflow = '';
		var show = function (i) {
			idx = (i + photos.length) % photos.length;
			var im = photos[idx];
			lbImg.src = im.currentSrc || im.src;
			lbImg.alt = im.alt || '';
			lbCap.textContent = '';
			var c = document.createElement('span');
			c.className = 'count';
			c.textContent = fa(idx + 1) + ' از ' + fa(photos.length);
			lbCap.appendChild(c);
			var fig = im.closest('figure');
			var cap = (fig && fig.querySelector('figcaption') ? fig.querySelector('figcaption').textContent : '') || im.alt || '';
			lbCap.appendChild(document.createTextNode(cap));
		};
		var close = function () {
			if (!lb) { return; }
			lb.classList.remove('open');
			document.body.style.overflow = prevOverflow;
			document.removeEventListener('keydown', onKey);
			var el = lb; lb = null;
			setTimeout(function () { el.remove(); }, 250);
			if (lastFocus) { lastFocus.focus(); }
		};
		var onKey = function (e) {
			if (e.key === 'Escape') { close(); }
			else if (e.key === 'ArrowLeft') { show(idx + 1); }   // RTL: left = next
			else if (e.key === 'ArrowRight') { show(idx - 1); }
			else if (e.key === 'Tab') {                           // keep focus inside the dialog
				var btns = lb.querySelectorAll('button');
				var first = btns[0], last = btns[btns.length - 1];
				if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
				else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
			}
		};
		var open = function (i) {
			lastFocus = document.activeElement;
			lb = document.createElement('div');
			lb.className = 'lb';
			lb.setAttribute('role', 'dialog');
			lb.setAttribute('aria-modal', 'true');
			lb.setAttribute('aria-label', 'نمایش عکس');
			var many = photos.length > 1;
			lb.innerHTML = '<button type="button" class="x" aria-label="بستن">✕</button>' +
				(many ? '<button type="button" class="prev" aria-label="عکس قبلی">→</button><button type="button" class="next" aria-label="عکس بعدی">←</button>' : '') +
				'<figure><img alt=""><figcaption></figcaption></figure>';
			lbImg = lb.querySelector('img');
			lbCap = lb.querySelector('figcaption');
			lb.addEventListener('click', function (e) {
				if (e.target === lb || e.target.classList.contains('x')) { close(); }
				else if (e.target.classList.contains('prev')) { show(idx - 1); }
				else if (e.target.classList.contains('next')) { show(idx + 1); }
			});
			document.body.appendChild(lb);
			prevOverflow = document.body.style.overflow;
			document.body.style.overflow = 'hidden';
			document.addEventListener('keydown', onKey);
			show(i);
			requestAnimationFrame(function () { lb.classList.add('open'); });
			lb.querySelector('.x').focus();
		};
		photos.forEach(function (im, i) {
			im.tabIndex = 0;
			im.setAttribute('role', 'button');
			im.setAttribute('aria-label', (im.alt ? im.alt + ' — ' : '') + 'بزرگ‌نمایی عکس');
			var link = im.closest('a');
			(link || im).addEventListener('click', function (e) { e.preventDefault(); open(i); });
			im.addEventListener('keydown', function (e) {
				if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); open(i); }
			});
		});
	}

	// 5. Ticker speed follows its length, so long and short headline sets move at the same pace.
	var track = document.querySelector('.ticker-track');
	if (track) {
		track.parentNode.style.setProperty('--ticker-duration', Math.max(30, Math.round(track.scrollWidth / 45)) + 's');
	}

	// 6. Back-to-top button after two screens of scrolling.
	var top = document.querySelector('.totop');
	if (top) {
		var shown = false;
		window.addEventListener('scroll', function () {
			var s = window.scrollY > window.innerHeight * 1.5;
			if (s !== shown) { shown = s; top.classList.toggle('show', s); }
		}, { passive: true });
		top.addEventListener('click', function () {
			var calm = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
			window.scrollTo({ top: 0, behavior: calm ? 'auto' : 'smooth' });
		});
	}

	// 7. Copy-link button in the article share row.
	var copy = document.querySelector('[data-copy-link]');
	if (copy && navigator.clipboard) {
		copy.addEventListener('click', function () {
			var label = copy.textContent;
			navigator.clipboard.writeText(location.href).then(function () {
				copy.textContent = 'کپی شد ✓';
				setTimeout(function () { copy.textContent = label; }, 1800);
			});
		});
	} else if (copy) {
		copy.hidden = true;
	}
})();
