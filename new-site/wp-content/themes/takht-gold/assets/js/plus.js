/* plus.js (2026-11-27): the weekly photo quiz (inc/quiz.php) and the timeline (inc/timeline.php). */
(function () {
	'use strict';
	var fa = function (n) { return String(n).replace(/\d/g, function (d) { return '۰۱۲۳۴۵۶۷۸۹'[d]; }); };
	var store = {
		get: function () { try { return JSON.parse(localStorage.getItem('tgQuiz') || '{}'); } catch (e) { return {}; } },
		set: function (v) { try { localStorage.setItem('tgQuiz', JSON.stringify(v)); } catch (e) { /* private mode */ } }
	};

	/* ---------- «این کیست؟» ---------- */
	var box = document.querySelector('[data-quiz]');
	if (box) {
		var week = box.dataset.quiz, ans = box.dataset.answer;
		var opts = box.querySelectorAll('.quiz-opt'), res = box.querySelector('.quiz-result'), more = box.querySelector('.quiz-more'), score = box.querySelector('.quiz-score');
		var reveal = function (picked, animate) {
			var ok = picked === ans;
			opts.forEach(function (b) {
				b.disabled = true;
				if (b.dataset.name === ans) b.classList.add('is-right');
				else if (b.dataset.name === picked) b.classList.add('is-wrong');
			});
			box.classList.add('is-done', ok ? 'is-ok' : 'is-no');
			if (!animate) box.classList.add('no-anim');
			var name = '';
			try { name = decodeURIComponent(escape(atob(ans))); } catch (e) { /* keep empty */ }
			res.hidden = false;
			res.textContent = ok ? 'آفرین! درست گفتید؛ ' + name + '.' : 'نه این بار؛ این عکس ' + name + ' است.';
			more.hidden = false;
			var all = store.get(), w = 0, n = 0;
			Object.keys(all).forEach(function (k) { n++; if (all[k] === 1) w++; });
			if (n > 1) { score.hidden = false; score.textContent = 'درست‌های شما تا امروز: ' + fa(w) + ' از ' + fa(n) + ' هفته'; }
		};
		var past = store.get();
		if (past[week] !== undefined && past[week + ':p']) reveal(past[week + ':p'], false);
		opts.forEach(function (b) {
			b.addEventListener('click', function () {
				var all = store.get();
				all[week] = b.dataset.name === ans ? 1 : 0;
				all[week + ':p'] = b.dataset.name;
				// keep the last 60 weeks
				var keys = Object.keys(all).filter(function (k) { return k.indexOf(':') < 0; }).sort();
				while (keys.length > 60) { var k = keys.shift(); delete all[k]; delete all[k + ':p']; }
				store.set(all);
				reveal(b.dataset.name, true);
			});
		});
	}

	/* ---------- club page: «رتبه در فصل‌ها» + «فصل به فصل» (inc/clubs.php tg_club_rank_stage) ----------
	   The curve draws in when it comes into view, dots pop in behind the drawing head, the best season pulses;
	   numbers count up; a dot shows its season (hover, focus or tap) and lights that season's card. */
	var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	var countUp = function (el) {
		var to = parseFloat(el.dataset.count), dec = el.dataset.dec ? 1 : 0;
		if (isNaN(to)) return;
		var show = function (v) { el.textContent = fa(dec ? v.toFixed(1).replace('.', '٫') : Math.round(v).toLocaleString('en-US').replace(/,/g, '٬')); };
		if (reduce) { show(to); return; }
		var t0 = null;
		var step = function (t) { t0 = t0 || t; var k = Math.min(1, (t - t0) / 1100); show(to * (1 - Math.pow(1 - k, 3))); if (k < 1) requestAnimationFrame(step); };
		requestAnimationFrame(step);
	};
	var seen = function (els, fn, th) {
		if (!els.length) return;
		if (!('IntersectionObserver' in window)) { els.forEach(fn); return; }
		var io = new IntersectionObserver(function (es) { es.forEach(function (e) { if (e.isIntersecting) { io.unobserve(e.target); fn(e.target); } }); }, { threshold: th || 0.35 });
		els.forEach(function (el) { io.observe(el); });
	};
	var stages = [].slice.call(document.querySelectorAll('[data-rk]'));
	seen(stages, function (st) {
		st.classList.add('is-in');
		setTimeout(function () { st.classList.add('is-drawn'); }, reduce ? 0 : 2300);
		st.querySelectorAll('[data-count]').forEach(countUp);
	});
	seen([].slice.call(document.querySelectorAll('.ss-card')), function (c) {
		c.classList.add('is-in');
		var b = c.querySelector('[data-count]'); if (b) countUp(b);
	}, 0.3);
	stages.forEach(function (st) {
		var tip = st.querySelector('.rk-tip'), plot = st.querySelector('.rk-plot'), cur = null;
		var show = function (g) {
			if (cur) cur.classList.remove('on');
			cur = g; g.classList.add('on');
			var dot = g.querySelector('.rk-dot').getBoundingClientRect(), box = plot.getBoundingClientRect();
			tip.textContent = g.dataset.tip; tip.hidden = false;
			var x = box.right - (dot.left + dot.width / 2);
			x = Math.max(tip.offsetWidth / 2 + 4, Math.min(box.width - tip.offsetWidth / 2 - 4, x));
			tip.style.right = x + 'px'; tip.style.top = (dot.top - box.top) + 'px';
			document.querySelectorAll('.ss-card.on').forEach(function (c) { c.classList.remove('on'); });
			var card = document.getElementById('ss-' + g.dataset.year); if (card) card.classList.add('on');
		};
		var hide = function () {
			if (cur) cur.classList.remove('on');
			cur = null; tip.hidden = true;
			document.querySelectorAll('.ss-card.on').forEach(function (c) { c.classList.remove('on'); });
		};
		st.querySelectorAll('.rk-pt').forEach(function (g) {
			g.addEventListener('pointerenter', function (e) { if (e.pointerType === 'mouse') show(g); });
			g.addEventListener('pointerleave', function (e) { if (e.pointerType === 'mouse') hide(); });
			g.addEventListener('focus', function () { show(g); });
			g.addEventListener('blur', hide);
			g.addEventListener('click', function () {
				show(g);
				var card = document.getElementById('ss-' + g.dataset.year);
				if (card && card.parentElement.scrollWidth > card.parentElement.clientWidth) card.parentElement.scrollTo({ left: card.offsetLeft - card.parentElement.offsetLeft - 16 * (getComputedStyle(card.parentElement).direction === 'rtl' ? -1 : 1), behavior: reduce ? 'auto' : 'smooth' });
			});
		});
		document.addEventListener('pointerdown', function (e) { if (cur && !st.contains(e.target)) hide(); });
	});

	/* ---------- timeline: drag to scroll, year chips, arrows ---------- */
	var track = document.querySelector('.tl-track');
	if (track) {
		var down = false, sx = 0, sl = 0, moved = false;
		track.addEventListener('pointerdown', function (e) { if (e.pointerType !== 'mouse') return; down = true; moved = false; sx = e.clientX; sl = track.scrollLeft; track.classList.add('is-drag'); });
		window.addEventListener('pointerup', function () { down = false; track.classList.remove('is-drag'); });
		track.addEventListener('pointermove', function (e) { if (!down) return; var dx = e.clientX - sx; if (Math.abs(dx) > 4) moved = true; track.scrollLeft = sl - dx; });
		track.addEventListener('click', function (e) { if (moved) { e.preventDefault(); e.stopPropagation(); moved = false; } }, true);
		var chips = document.querySelectorAll('[data-tl-go]');
		chips.forEach(function (c) {
			c.addEventListener('click', function () {
				var col = document.getElementById('tl-' + c.dataset.tlGo);
				if (col) track.scrollTo({ left: col.offsetLeft - track.offsetLeft - 12 * (getComputedStyle(track).direction === 'rtl' ? -1 : 1), behavior: 'smooth' });
			});
		});
		document.querySelectorAll('[data-tl-step]').forEach(function (b) {
			b.addEventListener('click', function () { track.scrollBy({ left: Number(b.dataset.tlStep) * track.clientWidth * 0.8, behavior: 'smooth' }); });
		});
		// the chip of the year in view lights up
		if ('IntersectionObserver' in window) {
			var io = new IntersectionObserver(function (es) {
				es.forEach(function (en) {
					if (!en.isIntersecting) return;
					chips.forEach(function (c) { c.classList.toggle('on', 'tl-' + c.dataset.tlGo === en.target.id); });
				});
			}, { root: track, threshold: 0.6 });
			track.querySelectorAll('.tl-col').forEach(function (c) { io.observe(c); });
		}
	}

	/* «در تاریخ ورزش ایران»: one event at a time, «رویداد بعدی» / قبلی, the calendar leaf follows the shown event */
	document.querySelectorAll('[data-today]').forEach(function (box) {
		var list = box.querySelector('.today-list'), items = list ? list.children : [], nav = box.querySelector('.today-nav');
		if (!list || !items.length) return;
		list.classList.add('is-one');
		var at = 0, fa = function (n) { return String(n).replace(/[0-9]/g, function (d) { return '۰۱۲۳۴۵۶۷۸۹'[d]; }); };
		function show(i) {
			at = (i + items.length) % items.length;
			for (var k = 0; k < items.length; k++) {
				items[k].classList.toggle('is-on', k === at);
				items[k].setAttribute('aria-hidden', k === at ? 'false' : 'true');
				var a = items[k].querySelector('a'); if (a) a.tabIndex = k === at ? 0 : -1;
			}
			var d = box.querySelector('[data-today-d]'), m = box.querySelector('[data-today-m]'), c = box.querySelector('[data-today-i]');
			if (d) d.textContent = items[at].dataset.d; if (m) m.textContent = items[at].dataset.m; if (c) c.textContent = fa(at + 1);
		}
		show(0);
		if (!nav) return;
		nav.hidden = false;
		nav.querySelectorAll('[data-today-step]').forEach(function (b) {
			b.addEventListener('click', function () { show(at + Number(b.dataset.todayStep)); });
		});
	});
})();
