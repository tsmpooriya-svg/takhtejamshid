/* Staff notifications (2026-11-28). The bell in WordPress's top bar opens this list. After the 21st.dev «Notification
   Center» (infiniterraetincelle, id 47830; code retrieved 2026-11-28; React + motion there, plain JS here): All / Unread
   tabs with a sliding pill (arrows, Home, End), groups by day, read / unread toggle, dismiss with an Undo bar (6 s),
   mark all read, animated unread counter, empty state, live announcements. Added for the site: new rows every 45 s
   while the page is visible, a toast for each new one, the count in the tab title, optional browser notifications.
   Server: notes.php (REST takht-panel/v1/notes). */
(function () {
	'use strict';
	var C = window.TK_NOTES, node = document.getElementById('wp-admin-bar-tk-notes');
	if (!C || !node) return;
	var link = node.querySelector('a'), badge = node.querySelector('.tk-bell-n');
	var reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
	var items = [], unread = +(badge && badge.dataset.n) || 0, last = 0, loaded = false, filter = 'all', undo = null, undoT = 0, open = false;
	var baseTitle = document.title;

	var fa = function (n) { return String(n).replace(/\d/g, function (d) { return '۰۱۲۳۴۵۶۷۸۹'[d]; }); };
	var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
	var P = {
		bell: '<path d="M6 9.5a6 6 0 0 1 12 0c0 4.5 1.8 6 1.8 6H4.2S6 14 6 9.5Z"/><path d="M10.2 19a2 2 0 0 0 3.6 0"/>',
		bag: '<path d="M5.6 8.5h12.8l-1 10.3a2 2 0 0 1-2 1.8H8.6a2 2 0 0 1-2-1.8l-1-10.3Z"/><path d="M9 11V7.2a3 3 0 0 1 6 0V11"/>',
		receipt: '<path d="M6 3.5h12v17l-2-1.4-2 1.4-2-1.4-2 1.4-2-1.4-2 1.4v-17Z"/><path d="M9 8h6M9 11.5h6M9 15h3.5"/>',
		x: '<path d="m6.5 6.5 11 11M17.5 6.5l-11 11"/>',
		chat: '<path d="M4 5h16v11H9l-5 4V5Z"/><path d="M8 9h8M8 12h5"/>',
		user: '<circle cx="12" cy="8" r="3.6"/><path d="M5 20a7 7 0 0 1 14 0"/>',
		flag: '<path d="M5 21V4M5 4h11l-2 4 2 4H5"/>',
		check: '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
		checks: '<path d="M2.5 12.5 6 16l7.5-8.5M10.5 16l1 1 9-9.5"/>',
		mail: '<rect x="3" y="5" width="18" height="14" rx="2.5"/><path d="m4 7 8 6 8-6"/>',
		monitor: '<rect x="3" y="4.5" width="18" height="12" rx="2"/><path d="M8.5 20h7M12 16.5V20"/>',
		arrow: '<path d="m14 6-6 6 6 6"/>'
	};
	var svg = function (n, s) { return '<svg viewBox="0 0 24 24" width="' + (s || 18) + '" height="' + (s || 18) + '" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + P[n] + '</svg>'; };
	var KIND = { order: ['bag', 'سفارش'], pay: ['receipt', 'رسید'], cancel: ['x', 'لغو'], comment: ['chat', 'نظر'], member: ['user', 'عضو'], report: ['flag', 'گزارش'] };

	// writes go out one after another: each one reads and saves the user's whole read state, so two at once lose one
	var chain = Promise.resolve();
	function api(path, method, data) {
		if (method === 'POST') { var run = function () { return send(path, method, data); }; var pr = chain.then(run, run); chain = pr.catch(function () {}); return pr; }
		return send(path, method, data);
	}
	function send(path, method, data) {
		return fetch(C.api + path, { method: method || 'GET', keepalive: method === 'POST', credentials: 'same-origin', headers: { 'X-WP-Nonce': C.nonce, 'Content-Type': 'application/json' }, body: data ? JSON.stringify(data) : undefined })
			.then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); });
	}

	/* ---------- time and day labels ---------- */
	var dayKey = function (ts) { var d = new Date(ts * 1000); return d.getFullYear() + '-' + d.getMonth() + '-' + d.getDate(); };
	function dayLabel(ts) {
		var now = new Date(), d = new Date(ts * 1000), y = new Date(now); y.setDate(now.getDate() - 1);
		if (dayKey(ts) === dayKey(now / 1000)) return 'امروز';
		if (dayKey(ts) === dayKey(y / 1000)) return 'دیروز';
		try { return new Intl.DateTimeFormat('fa-IR-u-ca-persian', { weekday: 'long', day: 'numeric', month: 'long' }).format(d); } catch (e) { return d.toLocaleDateString('fa-IR'); }
	}
	function ago(ts) {
		var s = Math.max(0, Date.now() / 1000 - ts);
		if (s < 60) return 'همین حالا';
		if (s < 3600) return fa(Math.floor(s / 60)) + ' دقیقه پیش';
		if (s < 86400) return fa(Math.floor(s / 3600)) + ' ساعت پیش';
		try { return new Intl.DateTimeFormat('fa-IR', { hour: '2-digit', minute: '2-digit' }).format(new Date(ts * 1000)); } catch (e) { return ''; }
	}

	/* ---------- counter on the bell + tab title ---------- */
	function paintCount(bump) {
		var t = unread > 99 ? '۹۹+' : fa(unread);
		if (badge) { badge.textContent = t; badge.classList.toggle('is-0', !unread); if (bump && !reduce) { badge.classList.remove('pop'); void badge.offsetWidth; badge.classList.add('pop'); } }
		if (bump && !reduce) { node.classList.remove('ring'); void node.offsetWidth; node.classList.add('ring'); }
		document.title = (unread ? '(' + t + ') ' : '') + baseTitle;
		var hb = pane && pane.querySelector('.tkn-hbell b');
		if (hb) { hb.textContent = t; hb.hidden = !unread; if (bump && !reduce) { hb.classList.remove('pop'); void hb.offsetWidth; hb.classList.add('pop'); } }
	}

	/* ---------- the panel ---------- */
	var pane = document.createElement('div');
	pane.className = 'tkn';
	pane.setAttribute('role', 'dialog');
	pane.setAttribute('aria-label', 'اعلان‌ها');
	pane.hidden = true;
	pane.innerHTML =
		'<div class="tkn-h"><span class="tkn-hbell">' + svg('bell', 20) + '<b hidden></b></span><div class="tkn-ht"><h3>اعلان‌ها</h3><p>سفارش‌ها، رسیدها، نظرها و عضوهای تازه</p></div>' +
		'<button type="button" class="tkn-all" data-all>' + svg('checks', 16) + 'همه خوانده شد</button></div>' +
		'<div class="tkn-tabs" role="tablist" aria-label="فیلتر اعلان‌ها"><i class="tkn-pill" aria-hidden="true"></i>' +
		'<button type="button" role="tab" data-f="all" aria-selected="true">همه <em data-c="all">۰</em></button>' +
		'<button type="button" role="tab" data-f="unread" aria-selected="false" tabindex="-1">خوانده‌نشده <em data-c="unread">۰</em></button></div>' +
		'<div class="tkn-list" role="tabpanel"></div>' +
		'<div class="tkn-undo" hidden><span></span><button type="button" data-undo>برگرداندن</button></div>' +
		'<div class="tkn-f"><button type="button" class="tkn-desk" data-desk aria-pressed="false">' + svg('monitor', 16) + '<span>اعلان روی دسکتاپ</span><i class="tkn-sw"></i></button>' +
		'<a href="' + esc(C.panel) + '#dashboard">پنل ' + svg('arrow', 14) + '</a></div>' +
		'<p class="screen-reader-text" aria-live="polite"></p>';
	document.body.appendChild(pane);
	var list = pane.querySelector('.tkn-list'), live = pane.querySelector('[aria-live]'), pill = pane.querySelector('.tkn-pill');
	var say = function (t) { live.textContent = t; };

	function render() {
		var vis = filter === 'unread' ? items.filter(function (i) { return !i.read; }) : items;
		pane.querySelector('[data-c=all]').textContent = fa(items.length);
		pane.querySelector('[data-c=unread]').textContent = fa(items.filter(function (i) { return !i.read; }).length);
		pane.querySelector('[data-all]').disabled = !unread;
		if (!loaded) { list.innerHTML = '<div class="tkn-load"><i></i><i></i><i></i></div>'; return; }
		if (!vis.length) {
			list.innerHTML = '<div class="tkn-empty"><span>' + svg('checks', 22) + '</span><b>' + (filter === 'unread' ? 'همه را دیده‌اید' : 'هنوز اعلانی نیست') + '</b><small>' + (filter === 'unread' ? 'اعلان‌های تازه این‌جا می‌آیند.' : 'سفارش، رسید، نظر یا عضو تازه که برسد، این‌جا خبر می‌دهیم.') + '</small></div>';
			return;
		}
		var html = '', cur = '';
		vis.forEach(function (it) {
			var dk = dayKey(it.ts);
			if (dk !== cur) { html += (cur ? '</ul>' : '') + '<h4>' + esc(dayLabel(it.ts)) + '<i></i></h4><ul>'; cur = dk; }
			var k = KIND[it.kind] || ['bell', ''];
			html += '<li class="tkn-it k-' + esc(it.kind) + (it.read ? '' : ' is-new') + '" data-id="' + it.id + '">' +
				'<a class="tkn-a" href="' + esc(it.url) + '"><span class="tkn-ico">' + svg(k[0], 17) + '</span>' +
				'<span class="tkn-t"><b>' + esc(it.title) + (it.read ? '' : '<i class="tkn-dot" aria-hidden="true"></i><span class="screen-reader-text">خوانده‌نشده</span>') + '</b>' +
				(it.body ? '<small>' + esc(it.body) + '</small>' : '') + '</span></a>' +
				'<span class="tkn-side"><time>' + esc(ago(it.ts)) + '</time><span class="tkn-acts">' +
				'<button type="button" data-toggle title="' + (it.read ? 'خوانده‌نشده شود' : 'خوانده شد') + '" aria-label="' + (it.read ? 'خوانده‌نشده شود' : 'خوانده شد') + '">' + svg(it.read ? 'mail' : 'check', 14) + '</button>' +
				'<button type="button" data-dismiss title="برداشتن" aria-label="برداشتن">' + svg('x', 14) + '</button></span></span></li>';
		});
		list.innerHTML = html + '</ul>';
	}
	function movePill() {
		var b = pane.querySelector('[data-f="' + filter + '"]');
		pill.style.setProperty('--x', b.offsetLeft + 'px'); pill.style.setProperty('--w', b.offsetWidth + 'px');
	}
	function setFilter(f, focus) {
		filter = f;
		pane.querySelectorAll('[data-f]').forEach(function (b) { var on = b.dataset.f === f; b.setAttribute('aria-selected', String(on)); b.tabIndex = on ? 0 : -1; if (on && focus) b.focus(); });
		movePill(); render();
	}
	function place() {
		var r = link.getBoundingClientRect(), w = Math.min(420, innerWidth - 16);
		pane.style.width = w + 'px';
		pane.style.top = (r.bottom + 6) + 'px';
		pane.style.left = Math.max(8, Math.min(r.left + r.width / 2 - w / 2, innerWidth - w - 8)) + 'px';
	}
	function show(on) {
		open = on;
		if (on) {
			place(); pane.hidden = false; requestAnimationFrame(function () { pane.classList.add('on'); movePill(); });
			node.classList.add('is-open'); link.setAttribute('aria-expanded', 'true');
			load();
		} else {
			pane.classList.remove('on'); node.classList.remove('is-open'); link.setAttribute('aria-expanded', 'false');
			setTimeout(function () { if (!open) pane.hidden = true; }, 200);
		}
	}

	/* ---------- data ---------- */
	function load() {
		return api('?after=0').then(function (d) { items = d.items; unread = d.unread; last = Math.max(last, d.last); loaded = true; render(); paintCount(false); }, function () { loaded = true; render(); });
	}
	function poll() {
		if (document.visibilityState !== 'visible' && !deskOn()) return;
		api('?after=' + last).then(function (d) {
			var fresh = d.items.filter(function (i) { return !items.some(function (x) { return x.id === i.id; }); });
			last = Math.max(last, d.last);
			var grew = d.unread > unread;
			unread = d.unread;
			if (fresh.length && loaded) { items = fresh.concat(items); render(); }
			paintCount(grew);
			if (grew && fresh.length) { toast(fresh[0], fresh.length); desk(fresh[0]); say('اعلان تازه: ' + fresh[0].title); }
		}, function () {});
	}

	/* ---------- actions ---------- */
	function mark(it, read) {
		it.read = read; unread = Math.max(0, unread + (read ? -1 : 1)); render(); paintCount(false);
		api('/' + (read ? 'read' : 'unread'), 'POST', { id: it.id }).then(function (d) { unread = d.unread; paintCount(false); }, function () {});
		say(read ? 'خوانده شد.' : 'خوانده‌نشده شد.');
	}
	link.setAttribute('aria-haspopup', 'dialog');
	link.setAttribute('aria-expanded', 'false');
	var tapAt = 0; // a phone can deliver one tap twice (touch + click): ignore the echo
	link.addEventListener('click', function (e) { e.preventDefault(); e.stopPropagation(); if (Date.now() - tapAt < 350) return; tapAt = Date.now(); show(!open); });
	document.addEventListener('click', function (e) { if (open && !pane.contains(e.target) && !node.contains(e.target)) show(false); });
	document.addEventListener('keydown', function (e) { if (open && e.key === 'Escape') { show(false); link.focus(); } });
	addEventListener('resize', function () { if (open) { place(); movePill(); } });

	pane.addEventListener('click', function (e) {
		var li = e.target.closest('.tkn-it'), it = li && items.find(function (x) { return x.id === +li.dataset.id; });
		if (e.target.closest('[data-all]')) {
			items.forEach(function (x) { x.read = true; }); unread = 0; render(); paintCount(false);
			api('/all', 'POST', {}).then(function (d) { unread = d.unread; paintCount(false); }, function () {});
			say('همهٔ اعلان‌ها خوانده شد.'); return;
		}
		if (e.target.closest('[data-f]')) { setFilter(e.target.closest('[data-f]').dataset.f); return; }
		if (e.target.closest('[data-undo]') && undo) {
			var u = undo; undo = null; clearTimeout(undoT); pane.querySelector('.tkn-undo').hidden = true;
			items.splice(Math.min(u.at, items.length), 0, u.it); if (!u.it.read) unread++; render(); paintCount(false);
			api('/restore', 'POST', { id: u.it.id }).then(function (d) { unread = d.unread; paintCount(false); }, function () {});
			say('برگردانده شد.'); return;
		}
		if (e.target.closest('[data-desk]')) { toggleDesk(); return; }
		if (!it) return;
		if (e.target.closest('[data-toggle]')) { mark(it, !it.read); return; }
		if (e.target.closest('[data-dismiss]')) {
			var at = items.indexOf(it);
			li.classList.add('out');
			setTimeout(function () {
				items.splice(items.indexOf(it), 1); if (!it.read) unread = Math.max(0, unread - 1); render(); paintCount(false);
				undo = { it: it, at: at }; var ub = pane.querySelector('.tkn-undo'); ub.querySelector('span').textContent = '«' + it.title + '» برداشته شد.'; ub.hidden = false;
				clearTimeout(undoT); undoT = setTimeout(function () { undo = null; ub.hidden = true; }, 6000);
			}, reduce ? 0 : 220);
			api('/dismiss', 'POST', { id: it.id }).catch(function () {});
			return;
		}
		if (e.target.closest('.tkn-a') && !it.read) { it.read = true; unread = Math.max(0, unread - 1); paintCount(false); api('/read', 'POST', { id: it.id }).catch(function () {}); }
		if (e.target.closest('.tkn-a')) show(false);
	});
	pane.querySelector('.tkn-tabs').addEventListener('keydown', function (e) {
		var keys = ['ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown', 'Home', 'End'];
		if (keys.indexOf(e.key) < 0) return;
		e.preventDefault();
		setFilter(e.key === 'Home' ? 'all' : e.key === 'End' ? 'unread' : (filter === 'all' ? 'unread' : 'all'), true);
	});

	/* ---------- a toast for a new one ---------- */
	var tst;
	function toast(it, n) {
		if (!tst) { tst = document.createElement('a'); tst.className = 'tkn-toast'; document.body.appendChild(tst); }
		var k = KIND[it.kind] || ['bell'];
		tst.href = it.url;
		tst.className = 'tkn-toast k-' + it.kind;
		tst.innerHTML = '<span class="tkn-ico">' + svg(k[0], 18) + '</span><span class="tkn-t"><b>' + esc(it.title) + '</b><small>' + esc(n > 1 ? fa(n) + ' اعلان تازه' : (it.body || 'اعلان تازه')) + '</small></span>';
		requestAnimationFrame(function () { tst.classList.add('on'); });
		clearTimeout(tst.t); tst.t = setTimeout(function () { tst.classList.remove('on'); }, 7000);
	}

	/* ---------- browser (desktop) notifications, per browser ---------- */
	var deskOn = function () { try { return localStorage.getItem('tkNoteDesk') === '1' && 'Notification' in window && Notification.permission === 'granted'; } catch (e) { return false; } };
	function paintDesk() { var b = pane.querySelector('[data-desk]'); b.setAttribute('aria-pressed', String(deskOn())); b.hidden = !('Notification' in window); }
	function toggleDesk() {
		if (!('Notification' in window)) return;
		if (deskOn()) { try { localStorage.setItem('tkNoteDesk', '0'); } catch (e) {} paintDesk(); return; }
		Notification.requestPermission().then(function (p) {
			try { localStorage.setItem('tkNoteDesk', p === 'granted' ? '1' : '0'); } catch (e) {}
			paintDesk(); say(p === 'granted' ? 'اعلان روی دسکتاپ روشن شد.' : 'مرورگر اجازهٔ اعلان نداد.');
		});
	}
	function desk(it) {
		if (!deskOn() || document.visibilityState === 'visible') return;
		try { var n = new Notification(it.title, { body: it.body || '', tag: 'tk-' + it.id, lang: 'fa', dir: 'rtl' }); n.onclick = function () { window.focus(); location.href = it.url; n.close(); }; } catch (e) {}
	}

	/* ---------- start ---------- */
	unread = +(String(badge ? badge.textContent : '0').replace(/[۰-۹]/g, function (d) { return '۰۱۲۳۴۵۶۷۸۹'.indexOf(d); }).replace(/\D/g, '')) || 0;
	paintCount(false); paintDesk(); render();
	api('?after=0').then(function (d) { last = d.last; items = d.items; unread = d.unread; loaded = true; render(); paintCount(false); }, function () {});
	setInterval(poll, 45000);
	document.addEventListener('visibilitychange', function () { if (document.visibilityState === 'visible') poll(); });
})();
