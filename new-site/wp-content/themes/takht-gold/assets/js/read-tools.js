/* Reading tools on article pages (inc/read-tools.php) — 2026-12-01.
   Choices are kept in this browser only: localStorage tgRead {fs, lh, w, font, al, th, focus}; place per article tgReadAt. */
(function () {
	'use strict';
	var body = document.getElementById('artBody');
	if (!body) return;
	var H = document.documentElement, RT = window.TG_RT || {};
	var fa = function (v) { return String(v).replace(/\d/g, function (d) { return '۰۱۲۳۴۵۶۷۸۹'[d]; }); };
	var load = function (k, d) { try { return JSON.parse(localStorage.getItem(k) || '') || d; } catch (e) { return d; } };
	var save = function (k, v) { try { localStorage.setItem(k, JSON.stringify(v)); } catch (e) { /* private mode */ } };
	var S = load('tgRead', {});
	var reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;

	function apply() {
		H.style.setProperty('--rt-fs', S.fs || 1);
		[['lh', 'rtLh'], ['w', 'rtW'], ['font', 'rtFont'], ['al', 'rtAl'], ['th', 'rtTh']].forEach(function (p) {
			if (S[p[0]]) H.dataset[p[1]] = S[p[0]]; else delete H.dataset[p[1]];
		});
		H.classList.toggle('rt-focus', !!S.focus);
		H.classList.add('rt-on');
		save('tgRead', S);
		paint();
	}

	/* ---------- the button ---------- */
	var fab = document.createElement('div');
	fab.className = 'rt-fab';
	fab.innerHTML = '<span class="rt-left" aria-live="polite"></span><button type="button" class="rt-btn" aria-haspopup="dialog" aria-expanded="false" aria-controls="rtPanel" title="تنظیمات خواندن">آ<small>آ</small></button>';
	document.body.appendChild(fab);
	var btn = fab.querySelector('.rt-btn'), left = fab.querySelector('.rt-left');

	/* ---------- the panel ---------- */
	var heads = Array.prototype.slice.call(body.querySelectorAll('h2,h3')).filter(function (h) { return h.textContent.trim().length > 1; });
	heads.forEach(function (h, i) { if (!h.id) h.id = 'rt-h' + (i + 1); });
	var seg = function (key, opts) {
		return '<div class="rt-seg" role="group" data-key="' + key + '">' + opts.map(function (o) { return '<button type="button" data-v="' + o[0] + '">' + o[1] + '</button>'; }).join('') + '</div>';
	};
	var themes = [['', 'تیره', '#15100a', '#e9dcc0'], ['paper', 'کاغذی', '#f3ead6', '#3a2e1f'], ['light', 'روشن', '#fbfaf7', '#26221c'], ['black', 'سیاه', '#000', '#d9d0bd']];
	var panel = document.createElement('section');
	panel.className = 'rt-panel'; panel.id = 'rtPanel';
	panel.setAttribute('role', 'dialog'); panel.setAttribute('aria-modal', 'false'); panel.setAttribute('aria-label', 'تنظیمات خواندن');
	panel.innerHTML =
		'<div class="rt-head"><h2>تنظیمات خواندن</h2><button type="button" class="rt-x" aria-label="بستن">✕</button></div>' +
		'<div class="rt-body">' +
		'<div class="rt-sec"><div class="rt-lbl">اندازهٔ نوشته <output data-fsout>۱۰۰٪</output></div>' +
		'<div class="rt-size"><button type="button" data-fs="-" aria-label="کوچک‌تر">آ−</button><input type="range" min="0.8" max="1.6" step="0.05" data-fsr aria-label="اندازهٔ نوشته"><button type="button" data-fs="+" aria-label="بزرگ‌تر">آ+</button></div></div>' +
		'<div class="rt-sec"><div class="rt-lbl">رنگ صفحه</div><div class="rt-themes" role="group">' + themes.map(function (t) { return '<button type="button" data-th="' + t[0] + '"><i style="background:' + t[2] + ';color:' + t[3] + '">آ</i>' + t[1] + '</button>'; }).join('') + '</div></div>' +
		'<div class="rt-sec"><div class="rt-lbl">فاصلهٔ سطرها</div>' + seg('lh', [['tight', 'کم'], ['', 'معمولی'], ['loose', 'زیاد']]) + '</div>' +
		'<div class="rt-sec"><div class="rt-lbl">پهنای متن</div>' + seg('w', [['narrow', 'باریک'], ['', 'معمولی'], ['wide', 'پهن']]) + '</div>' +
		'<div class="rt-sec"><div class="rt-lbl">قلم</div>' + seg('font', [['', 'قلم سایت'], ['plain', 'ساده (تاهوما)']]) + '</div>' +
		'<div class="rt-sec"><div class="rt-lbl">چینش بندها</div>' + seg('al', [['', 'خودکار'], ['justify', 'هم‌تراز'], ['start', 'راست‌چین']]) + '</div>' +
		'<div class="rt-sec"><label class="rt-sw"><span>حالت تمرکز<small>منو، پانویس و بخش‌های پایین صفحه پنهان می‌شوند</small></span><input type="checkbox" data-focus></label></div>' +
		'<div class="rt-sec" data-saysec hidden><div class="rt-lbl">خواندن با صدا <small>با صدای خود مرورگر</small></div><div class="rt-say"><button type="button" data-say="play">▶ شنیدن</button><button type="button" data-say="pause" hidden>❚❚ مکث</button><button type="button" data-say="stop" hidden>■ توقف</button></div></div>' +
		(heads.length >= 2 ? '<div class="rt-sec"><div class="rt-lbl">فهرست مطالب <small>' + fa(heads.length) + ' بخش</small></div><ul class="rt-toc">' + heads.map(function (h) { return '<li><a href="#' + h.id + '" class="' + h.nodeName.toLowerCase() + '">' + h.textContent.trim().replace(/[<>&]/g, '') + '</a></li>'; }).join('') + '</ul></div>' : '') +
		'<div class="rt-sec"><button type="button" class="rt-reset" data-reset>برگرداندن همهٔ تنظیمات به حالت اول</button></div>' +
		'</div>';
	var scrim = document.createElement('div'); scrim.className = 'rt-scrim';
	document.body.appendChild(scrim); document.body.appendChild(panel);
	var q = function (s) { return panel.querySelector(s); };

	function open(on) {
		panel.classList.toggle('is-on', on); scrim.classList.toggle('is-on', on && innerWidth <= 700);
		btn.setAttribute('aria-expanded', String(on));
		if (on) { paint(); setTimeout(function () { q('.rt-x').focus(); }, 60); } else btn.focus({ preventScroll: true });
	}
	btn.addEventListener('click', function () { open(!panel.classList.contains('is-on')); });
	q('.rt-x').addEventListener('click', function () { open(false); });
	scrim.addEventListener('click', function () { open(false); });
	document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && panel.classList.contains('is-on')) open(false); });
	document.addEventListener('mousedown', function (e) { if (panel.classList.contains('is-on') && innerWidth > 700 && !panel.contains(e.target) && !fab.contains(e.target)) open(false); });

	function paint() {
		var fs = Number(S.fs) || 1;
		q('[data-fsout]').textContent = fa(Math.round(fs * 100)) + '٪';
		q('[data-fsr]').value = fs;
		panel.querySelectorAll('.rt-seg').forEach(function (g) { var v = S[g.dataset.key] || ''; g.querySelectorAll('button').forEach(function (b) { b.setAttribute('aria-pressed', String(b.dataset.v === v)); }); });
		panel.querySelectorAll('[data-th]').forEach(function (b) { b.setAttribute('aria-pressed', String(b.dataset.th === (S.th || ''))); });
		q('[data-focus]').checked = !!S.focus;
	}
	var setFs = function (v) { S.fs = Math.max(0.8, Math.min(1.6, Math.round(v * 20) / 20)); if (S.fs === 1) delete S.fs; apply(); };
	q('[data-fsr]').addEventListener('input', function (e) { setFs(Number(e.target.value)); });
	panel.querySelectorAll('[data-fs]').forEach(function (b) { b.addEventListener('click', function () { setFs((Number(S.fs) || 1) + (b.dataset.fs === '+' ? 0.05 : -0.05)); }); });
	panel.querySelectorAll('.rt-seg button').forEach(function (b) { b.addEventListener('click', function () { var k = b.parentNode.dataset.key; if (b.dataset.v) S[k] = b.dataset.v; else delete S[k]; apply(); }); });
	panel.querySelectorAll('[data-th]').forEach(function (b) { b.addEventListener('click', function () { if (b.dataset.th) S.th = b.dataset.th; else delete S.th; apply(); }); });
	q('[data-focus]').addEventListener('change', function (e) { if (e.target.checked) S.focus = 1; else delete S.focus; apply(); });
	q('[data-reset]').addEventListener('click', function () { S = {}; apply(); });

	/* table of contents: smooth jump below the fixed menu, current section marked */
	var navH = function () { var n = document.getElementById('nav'); return n && getComputedStyle(n).display !== 'none' ? n.offsetHeight : 0; };
	panel.querySelectorAll('.rt-toc a').forEach(function (a) {
		a.addEventListener('click', function (e) {
			var t = document.getElementById(a.getAttribute('href').slice(1)); if (!t) return;
			e.preventDefault();
			scrollTo({ top: t.getBoundingClientRect().top + scrollY - navH() - 20, behavior: reduce ? 'auto' : 'smooth' });
			if (innerWidth <= 700) open(false);
		});
	});

	/* ---------- time left + place in the article ---------- */
	var words = (body.textContent.trim().match(/\S+/g) || []).length, perMin = 200;
	var pct = function () { var r = body.getBoundingClientRect(), h = body.offsetHeight || 1; return Math.max(0, Math.min(1, (innerHeight * 0.85 - r.top) / h)); };
	var key = 'p' + (RT.post || location.pathname), places = load('tgReadAt', {}), tick = 0;
	function onScroll() {
		if (tick) return;
		tick = requestAnimationFrame(function () {
			tick = 0;
			var p = pct(), mins = Math.ceil(words * (1 - p) / perMin);
			if (p > 0.04 && p < 0.97 && words > 250) { left.textContent = mins <= 1 ? 'کمتر از یک دقیقه مانده' : fa(mins) + ' دقیقه مانده'; left.classList.add('is-on'); } else left.classList.remove('is-on');
			var toc = panel.querySelectorAll('.rt-toc a'), here = -1;
			heads.forEach(function (h, i) { if (h.getBoundingClientRect().top < innerHeight * 0.3) here = i; });
			toc.forEach(function (a, i) { a.classList.toggle('is-here', i === here); });
			if (words > 250) { places[key] = { p: Math.round(p * 100), at: Date.now() }; }
		});
	}
	addEventListener('scroll', onScroll, { passive: true });
	var keep = function () { var ks = Object.keys(places).sort(function (a, b) { return places[b].at - places[a].at; }).slice(0, 60), o = {}; ks.forEach(function (k) { o[k] = places[k]; }); save('tgReadAt', o); };
	addEventListener('pagehide', keep); document.addEventListener('visibilitychange', function () { if (document.visibilityState === 'hidden') keep(); });

	// «ادامه از جایی که ماندید» for visitors (members get it from their account)
	var was = places[key];
	if (RT.member !== '1' && was && was.p >= 8 && was.p <= 92 && scrollY < 200 && !document.querySelector('.acc-resume')) {
		setTimeout(function () {
			if (scrollY > 400) return;
			var r = document.createElement('div'); r.className = 'rt-resume'; r.setAttribute('role', 'status');
			r.innerHTML = '<span>دفعهٔ قبل تا ' + fa(was.p) + '٪ خوانده بودید</span><button type="button" class="go">ادامه</button><button type="button" class="no" aria-label="نه، از اول">✕</button>';
			document.body.appendChild(r);
			r.querySelector('.go').addEventListener('click', function () { var y = body.getBoundingClientRect().top + scrollY + body.offsetHeight * was.p / 100 - innerHeight * 0.45; scrollTo({ top: Math.max(0, y), behavior: reduce ? 'auto' : 'smooth' }); r.remove(); });
			r.querySelector('.no').addEventListener('click', function () { r.remove(); });
			setTimeout(function () { if (r.isConnected) r.remove(); }, 12000);
		}, 1500);
	}

	/* ---------- listening (browser speech; only with a Persian voice) ---------- */
	var synth = window.speechSynthesis, voice = null, queue = [], at = 0, speaking = false;
	function findVoice() {
		if (!synth) return;
		var vs = synth.getVoices();
		voice = vs.filter(function (v) { return /^fa(-|_|$)/i.test(v.lang); })[0] || null;
		q('[data-saysec]').hidden = !voice;
	}
	if (synth) { findVoice(); synth.addEventListener && synth.addEventListener('voiceschanged', findVoice); }
	var sayBtn = function (n) { return q('[data-say="' + n + '"]'); };
	function mark(el) { body.querySelectorAll('.rt-saying').forEach(function (x) { x.classList.remove('rt-saying'); }); if (el) { el.classList.add('rt-saying'); var r = el.getBoundingClientRect(); if (r.top < navH() || r.bottom > innerHeight) el.scrollIntoView({ block: 'center', behavior: reduce ? 'auto' : 'smooth' }); } }
	function next() {
		if (!speaking || at >= queue.length) { stop(); return; }
		var el = queue[at], u = new SpeechSynthesisUtterance(el.textContent.replace(/\s+/g, ' ').trim());
		u.voice = voice; u.lang = voice.lang; u.rate = 1;
		u.onend = function () { if (!speaking) return; at++; next(); };
		u.onerror = function () { if (!speaking) return; at++; next(); };
		mark(el); synth.speak(u);
	}
	function stop() { speaking = false; synth && synth.cancel(); mark(null); sayBtn('play').hidden = false; sayBtn('play').textContent = '▶ شنیدن'; sayBtn('pause').hidden = true; sayBtn('stop').hidden = true; }
	if (synth) {
		sayBtn('play').addEventListener('click', function () {
			if (synth.paused) { synth.resume(); sayBtn('play').hidden = true; sayBtn('pause').hidden = false; return; }
			queue = Array.prototype.slice.call(body.querySelectorAll('p,h2,h3,li,blockquote')).filter(function (el) { return el.textContent.trim().length > 1 && !el.closest('table'); });
			var p = pct(); at = Math.max(0, queue.findIndex(function (el) { return el.getBoundingClientRect().bottom > innerHeight * 0.25; }));
			if (p < 0.02) at = 0;
			speaking = true; sayBtn('play').hidden = true; sayBtn('pause').hidden = false; sayBtn('stop').hidden = false;
			synth.cancel(); next();
		});
		sayBtn('pause').addEventListener('click', function () { synth.pause(); sayBtn('pause').hidden = true; sayBtn('play').hidden = false; sayBtn('play').textContent = '▶ ادامه'; });
		sayBtn('stop').addEventListener('click', stop);
		addEventListener('pagehide', function () { synth.cancel(); });
	}

	paint();
	onScroll();
})();
