/* video — «سینمای تخت جمشید», the home strip, article cards and the page of each video (inc/video.php, video-api.php).
   - Player: halo play button + centre-spring dialog after the 21st.dev "Hero Video Dialog" (magicui). Nothing loads from
     YouTube until a visitor presses play; Aparat first when the owner added an Aparat link.
   - The YouTube IFrame API (postMessage, no extra script) reports the playing time: it is kept in this browser only
     (localStorage) for «ادامهٔ تماشا», the progress bar on tiles and resuming where the visitor stopped; chapters seek.
   - Playlist tabs: sliding pill, overflow arrows, active tab kept in view, after the 21st.dev "Animated Tabs". */
(function () {
	'use strict';
	var data = {};
	document.querySelectorAll('.vid-data').forEach(function (el) {
		try { var d = JSON.parse(el.textContent) || {}; Object.keys(d).forEach(function (k) { data[k] = d[k]; }); } catch (e) { /* ignore */ }
	});
	var cfg = window.TGVideo || {};
	var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
	var fa = function (s) { return String(s).replace(/\d/g, function (d) { return '۰۱۲۳۴۵۶۷۸۹'[d]; }); };
	var ts = function (t) { t = Math.max(0, Math.floor(t)); var h = Math.floor(t / 3600), m = Math.floor(t % 3600 / 60), s = t % 60; return fa((h ? h + ':' + (m < 10 ? '0' : '') : '') + m + ':' + (s < 10 ? '0' : '') + s); };
	var svgPlay = '<svg viewBox="0 0 24 24" width="14" height="14" aria-hidden="true"><path d="M8 5.5v13a1 1 0 0 0 1.5.86l10.4-6.5a1 1 0 0 0 0-1.72L9.5 4.64A1 1 0 0 0 8 5.5Z" fill="currentColor"/></svg>';

	/* ---------- watch progress (this browser only) ---------- */
	var KEY = 'tgVidProg';
	var prog = (function () { try { return JSON.parse(localStorage.getItem(KEY)) || {}; } catch (e) { return {}; } })();
	function saveProg(id, t, d) {
		if (!id || !d || d < 30) return;
		prog[id] = { t: Math.floor(t), d: Math.floor(d), at: Date.now() };
		if (t / d > 0.95) prog[id].done = 1;
		try { localStorage.setItem(KEY, JSON.stringify(prog)); } catch (e) { /* private mode */ }
		paintProg();
	}
	function startAt(id) { var p = prog[id]; return p && !p.done && p.t > 20 && p.t < p.d - 20 ? p.t : 0; }
	function paintProg() {
		document.querySelectorAll('.vid-tile[data-vid]').forEach(function (t) {
			var p = prog[t.dataset.vid], bar = t.querySelector('.vid-prog');
			if (!bar) return;
			var r = p ? (p.done ? 1 : Math.min(1, p.t / p.d)) : 0;
			bar.style.setProperty('--p', r.toFixed(3)); bar.classList.toggle('on', r > 0.02);
		});
		var row = document.getElementById('vidContinue'), grid = document.getElementById('vidGrid');
		if (!row || !grid) return;
		var ids = Object.keys(prog).filter(function (id) { var p = prog[id]; return !p.done && p.t > 20 && grid.querySelector('.vid-tile[data-vid="' + id + '"]'); })
			.sort(function (a, b) { return prog[b].at - prog[a].at; }).slice(0, 6);
		var track = row.querySelector('.vid-track');
		track.innerHTML = '';
		ids.forEach(function (id) { var c = grid.querySelector('.vid-tile[data-vid="' + id + '"]').cloneNode(true); c.hidden = false; c.classList.remove('is-in'); track.appendChild(c); });
		row.hidden = !ids.length;
	}

	/* ---------- YouTube IFrame API over postMessage ---------- */
	var frames = []; // {win, id, el}
	function ytUrl(id, start) {
		return 'https://www.youtube.com/embed/' + encodeURIComponent(id) + '?autoplay=1&rel=0&playsinline=1&enablejsapi=1&origin=' + encodeURIComponent(location.origin) + (start ? '&start=' + start : '');
	}
	function iframeHtml(id, src, start) {
		var u = src === 'aparat'
			? 'https://www.aparat.com/video/video/embed/videohash/' + encodeURIComponent(data[id].aparat) + '/vt/frame?autoplay=true'
			: ytUrl(id, start);
		return '<iframe src="' + u + '" title="' + esc(data[id] ? data[id].title : '') + '" referrerpolicy="strict-origin-when-cross-origin" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen></iframe>';
	}
	function mount(box, id, src, start) {
		box.innerHTML = iframeHtml(id, src, start);
		var f = box.querySelector('iframe');
		if (src === 'aparat') return f;
		frames = frames.filter(function (x) { return document.body.contains(x.el); });
		var rec = { el: f, id: id };
		frames.push(rec);
		f.addEventListener('load', function () {
			rec.win = f.contentWindow;
			var hello = function () { try { rec.win.postMessage(JSON.stringify({ event: 'listening', id: id, channel: 'widget' }), '*'); } catch (e) { /* ignore */ } };
			hello(); setTimeout(hello, 1000);
		});
		return f;
	}
	var lastSave = 0;
	window.addEventListener('message', function (e) {
		if (!/^https:\/\/www\.youtube\.com$/.test(e.origin)) return;
		var m; try { m = typeof e.data === 'string' ? JSON.parse(e.data) : e.data; } catch (x) { return; }
		if (!m || m.event !== 'infoDelivery' || !m.info) return;
		var rec = frames.filter(function (x) { return x.win === e.source; })[0];
		if (!rec) return;
		if (typeof m.info.duration === 'number' && m.info.duration > 0) rec.d = m.info.duration;
		if (typeof m.info.currentTime === 'number') {
			rec.t = m.info.currentTime;
			if (Date.now() - lastSave > 4000) { lastSave = Date.now(); saveProg(rec.id, rec.t, rec.d); }
			markChapter(rec);
		}
	});
	function seek(id, t) {
		var rec = frames.filter(function (x) { return x.id === id && document.body.contains(x.el); })[0];
		if (rec && rec.win) { rec.win.postMessage(JSON.stringify({ event: 'command', func: 'seekTo', args: [t, true] }), '*'); rec.win.postMessage(JSON.stringify({ event: 'command', func: 'playVideo', args: [] }), '*'); return true; }
		return false;
	}
	function markChapter(rec) {
		document.querySelectorAll('[data-seek]').forEach(function (b, i, all) {
			var t = +b.dataset.seek, next = all[i + 1] ? +all[i + 1].dataset.seek : 1e9;
			b.classList.toggle('on', rec.t >= t && rec.t < next);
		});
	}

	/* ---------- dialog player ---------- */
	var dlg = document.createElement('dialog');
	dlg.className = 'vid-dlg'; dlg.dir = 'rtl';
	document.body.appendChild(dlg);
	dlg.addEventListener('click', function (e) {
		if (e.target === dlg || e.target.closest('[data-x]')) { close(); return; }
		var src = e.target.closest('[data-src]');
		if (src) { load(dlg.dataset.vid, src.dataset.src); return; }
		var sk = e.target.closest('[data-seek]');
		if (sk) seek(dlg.dataset.vid, +sk.dataset.seek);
	});
	dlg.addEventListener('close', function () {
		var rec = frames.filter(function (x) { return dlg.contains(x.el); })[0];
		if (rec && rec.t) saveProg(rec.id, rec.t, rec.d);
		var f = dlg.querySelector('.vid-frame'); if (f) f.innerHTML = '';
	});
	function close() { if (dlg.open) dlg.close(); }
	function load(id, src) {
		mount(dlg.querySelector('.vid-frame'), id, src, src === 'youtube' ? startAt(id) : 0);
		dlg.querySelectorAll('[data-src]').forEach(function (b) { b.classList.toggle('on', b.dataset.src === src); });
		var n = dlg.querySelector('.vid-dlg-note'); if (n) n.hidden = src !== 'youtube';
	}
	function open(id) {
		var v = data[id] || { title: '', posts: [] };
		var hasAparat = !!v.aparat, st = startAt(id);
		dlg.dataset.vid = id;
		dlg.innerHTML =
			'<button type="button" class="vid-dlg-x" data-x aria-label="بستن">×</button>' +
			'<div class="vid-screen"><div class="vid-frame"></div></div>' +
			'<div class="vid-dlg-foot">' +
				'<div class="vid-dlg-copy"><b>' + esc(v.title) + '</b><small>' + [v.date, v.views ? v.views + ' بازدید' : '', v.likes ? v.likes + ' پسند' : '', v.dur].filter(Boolean).map(esc).join(' · ') + (st ? ' · <span class="vid-resume">ادامه از ' + ts(st) + '</span>' : '') + '</small>' +
					(v.posts && v.posts.length ? '<div class="vid-dlg-posts">' + v.posts.map(function (p) { return '<a href="' + esc(p.link) + '">بخوانید: ' + esc(p.title) + ' ←</a>'; }).join('') + '</div>' : '') + '</div>' +
				'<div class="vid-dlg-acts">' +
					(hasAparat ? '<div class="vid-src" role="group" aria-label="پخش از"><button type="button" data-src="aparat">آپارات</button><button type="button" data-src="youtube">یوتیوب</button></div>' : '') +
					(v.page ? '<a class="vid-chip" href="' + esc(v.page) + '">صفحهٔ ویدیو و نظرها</a>' : '') +
					'<a class="vid-yt" href="https://www.youtube.com/watch?v=' + encodeURIComponent(id) + (st ? '&t=' + st + 's' : '') + '" target="_blank" rel="noopener">' + svgPlay + 'تماشا در یوتیوب</a>' +
				'</div>' +
				(v.chapters && v.chapters.length ? '<div class="vid-dlg-chapters">' + v.chapters.map(function (c) { return '<button type="button" data-seek="' + c[0] + '"><b>' + ts(c[0]) + '</b>' + esc(c[1]) + '</button>'; }).join('') + '</div>' : '') +
				(v.comments && v.comments.length ? '<div class="vid-dlg-comments">' + v.comments.map(function (c) { return '<p><b dir="auto">' + esc(c.a) + '</b><span dir="auto">' + esc(c.t.length > 160 ? c.t.slice(0, 160) + '…' : c.t) + '</span></p>'; }).join('') + '</div>' : '') +
			'</div>' +
			'<p class="vid-dlg-note"' + (hasAparat ? ' hidden' : '') + '>' + esc(cfg.note || '') + ' اگر یوتیوب به‌جای ویدیو پیام «Sign in» نشان داد، دکمهٔ «تماشا در یوتیوب» را بزنید.</p>';
		if (dlg.showModal) dlg.showModal(); else dlg.setAttribute('open', '');
		load(id, hasAparat ? 'aparat' : 'youtube');
	}
	document.addEventListener('click', function (e) {
		var b = e.target.closest('[data-vid-play]'); if (!b || dlg.contains(b)) return;
		if (b.tagName === 'A' && b.getAttribute('href')) return; // tiles open the video's own page (owner's choice, 2026-11-18)
		var host = b.dataset.vid ? b : b.closest('[data-vid]');
		if (host) { e.preventDefault(); open(host.dataset.vid); }
	});

	/* ---------- the page of one video: inline player, chapters, copy link ---------- */
	var watch = document.querySelector('.vid-watch');
	if (watch) {
		var wid = watch.dataset.vid, box = watch.querySelector('[data-inline-player]');
		var defSrc = function () { return data[wid] && data[wid].aparat ? 'aparat' : 'youtube'; }; // Aparat plays in Iran without a VPN
		var play = function (src, at) {
			box.classList.add('is-playing');
			mount(box.querySelector('.vid-frame'), wid, src || 'youtube', at != null ? at : startAt(wid));
		};
		watch.addEventListener('click', function (e) {
			var p = e.target.closest('[data-inline-play]');
			if (p) { e.preventDefault(); play(p.dataset.src || defSrc()); if (p.dataset.src) box.scrollIntoView({ block: 'center', behavior: reduce ? 'auto' : 'smooth' }); return; }
			var sk = e.target.closest('[data-seek]');
			if (sk) { e.preventDefault(); if (!box.classList.contains('is-playing') || !seek(wid, +sk.dataset.seek)) play('youtube', +sk.dataset.seek); box.scrollIntoView({ block: 'start', behavior: reduce ? 'auto' : 'smooth' }); return; }
			var at = e.target.closest('[data-about-toggle]');
			if (at) { var box2 = at.closest('.vid-about'), open = !box2.classList.contains('is-open'); box2.classList.toggle('is-open', open); at.setAttribute('aria-expanded', String(open)); at.querySelector('span').textContent = open ? 'بستن توضیح' : 'ادامهٔ توضیح'; return; }
			var cp = e.target.closest('[data-copy]');
			if (cp) {
				var done = function () { var t = cp.textContent; cp.textContent = 'کپی شد ✓'; setTimeout(function () { cp.textContent = t; }, 1600); };
				if (navigator.clipboard) navigator.clipboard.writeText(cp.dataset.copy).then(done, done); else done();
			}
		});
		var st0 = startAt(wid), poster = box.querySelector('.vid-inline-poster');
		if (st0 && poster) poster.insertAdjacentHTML('beforeend', '<span class="vid-resume-tag">ادامه از ' + ts(st0) + '</span>');
		// arrived from a tile («#play»): start the video right away, and drop the hash so a reload or a shared link stays plain
		if (location.hash === '#play') {
			history.replaceState(null, '', location.pathname + location.search);
			play(defSrc());
		}
	}

	/* ---------- cinema: tabs (sliding pill) + sort + search ---------- */
	var grid = document.getElementById('vidGrid'), tabs = document.getElementById('vidTabs'), q = document.getElementById('vidQ'), sortSel = document.getElementById('vidSort'), none = document.getElementById('vidNone');
	var norm = function (t) { return String(t || '').replace(/ي/g, 'ی').replace(/ك/g, 'ک').replace(/[‌]/g, ' ').replace(/[^\p{L}\p{N}]+/gu, ' ').trim().toLowerCase(); };
	var tab = '';
	function apply() {
		if (!grid) return;
		var t = norm(q ? q.value : ''), n = 0, tiles = [].slice.call(grid.querySelectorAll('.vid-tile'));
		var key = sortSel ? sortSel.value : 'new';
		var val = function (el) { return key === 'views' ? -el.dataset.views : key === 'likes' ? -el.dataset.likes : key === 'short' ? (+el.dataset.dur || 1e9) : key === 'long' ? -el.dataset.dur : 0; };
		tiles.sort(function (a, b) {
			if (key === 'new' || key === 'old') { var c = String(a.dataset.date).localeCompare(String(b.dataset.date)); return key === 'new' ? -c : c; }
			return val(a) - val(b);
		}).forEach(function (el) { grid.appendChild(el); });
		tiles.forEach(function (c) {
			var okTab = !tab || (tab.indexOf('pl:') === 0 ? (' ' + c.dataset.pl + ' ').indexOf(' ' + tab.slice(3) + ' ') > -1 : tab.indexOf('se:') === 0 ? c.dataset.series === tab.slice(3) : tab === 'posts' ? !!c.querySelector('.vid-flag') : true);
			var ok = okTab && (!t || c.dataset.q.indexOf(t) > -1);
			c.hidden = !ok;
			if (ok) { c.style.animationDelay = Math.min(n, 10) * 35 + 'ms'; c.classList.remove('is-in'); void c.offsetWidth; c.classList.add('is-in'); n++; }
		});
		if (none) none.hidden = n > 0;
		if (qn) { var on = !!(t || tab); qn.textContent = on ? fa(n) + ' ویدیو' : ''; qn.classList.toggle('on', on); }
		if (qx) qx.hidden = !(q && q.value);
	}
	var qn = document.getElementById('vidN'), qx = document.getElementById('vidQx');
	if (tabs) {
		var view = tabs.querySelector('.vid-tabs-view'), pill = tabs.querySelector('.vid-tabs-pill');
		var placePill = function () {
			var on = view.querySelector('[role=tab].on'); if (!on) return;
			pill.style.width = on.offsetWidth + 'px'; pill.style.transform = 'translateX(' + (on.offsetLeft) + 'px)';
		};
		var edges = function () {
			var max = view.scrollWidth - view.clientWidth, over = max > 2, x = Math.abs(view.scrollLeft);
			tabs.dataset.overflow = over;
			tabs.querySelectorAll('[data-tabs-dir]').forEach(function (b) { b.hidden = !over; b.disabled = b.dataset.tabsDir === '-1' ? x < 2 : x > max - 2; });
		};
		view.addEventListener('click', function (e) {
			var b = e.target.closest('[role=tab]'); if (!b) return;
			view.querySelectorAll('[role=tab]').forEach(function (x) { var on = x === b; x.classList.toggle('on', on); x.setAttribute('aria-selected', String(on)); });
			tab = b.dataset.tab; placePill(); apply();
			b.scrollIntoView({ block: 'nearest', inline: 'nearest', behavior: reduce ? 'auto' : 'smooth' });
		});
		tabs.querySelectorAll('[data-tabs-dir]').forEach(function (b) { b.addEventListener('click', function () { view.scrollBy({ left: -b.dataset.tabsDir * view.clientWidth * 0.7, behavior: reduce ? 'auto' : 'smooth' }); }); });
		view.addEventListener('scroll', edges, { passive: true });
		if (window.ResizeObserver) new ResizeObserver(function () { placePill(); edges(); }).observe(view);
		if (document.fonts && document.fonts.ready) document.fonts.ready.then(function () { placePill(); edges(); });
		placePill(); edges();
	}
	if (sortSel) sortSel.addEventListener('change', apply);
	if (q) {
		var qt; q.addEventListener('input', function () { if (qx) qx.hidden = !q.value; clearTimeout(qt); qt = setTimeout(apply, 180); });
		var clearQ = function () { q.value = ''; apply(); q.focus(); };
		if (qx) qx.addEventListener('click', function (e) { e.preventDefault(); clearQ(); });
		q.addEventListener('keydown', function (e) { if (e.key === 'Escape' && q.value) { e.preventDefault(); clearQ(); } });
		// «/» jumps to the search box (not while typing elsewhere)
		document.addEventListener('keydown', function (e) {
			if (e.key !== '/' || e.ctrlKey || e.metaKey || e.altKey) return;
			var el = document.activeElement; if (el && (/^(INPUT|TEXTAREA|SELECT)$/.test(el.tagName) || el.isContentEditable)) return;
			e.preventDefault(); q.focus(); q.select();
		});
		document.querySelectorAll('[data-vid-reset]').forEach(function (b) { b.addEventListener('click', function () {
			q.value = ''; var all = tabs && tabs.querySelector('[role=tab][data-tab=""]'); if (all && !all.classList.contains('on')) { all.click(); } else { apply(); }
		}); });
	}

	/* ---------- home strip: arrows ---------- */
	document.querySelectorAll('.vid-strip').forEach(function (strip) {
		var track = strip.querySelector('.vid-track');
		var arrows = strip.parentNode.querySelectorAll('[data-dir]');
		arrows.forEach(function (b) {
			b.addEventListener('click', function () { track.scrollBy({ left: track.clientWidth * 0.8 * (b.dataset.dir === 'next' ? -1 : 1), behavior: reduce ? 'auto' : 'smooth' }); });
		});
	});

	paintProg();
})();
