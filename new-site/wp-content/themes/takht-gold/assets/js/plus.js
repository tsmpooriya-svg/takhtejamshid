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
})();
