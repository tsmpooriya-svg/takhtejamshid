/* Staff notifications, round 2 (2026-11-28, owner: the bell's place «اصلاً خوب نیست», the list must be nicer and «پرآپشن‌تر»,
   «اعلان به دسکتاپ کار نمی‌کند»).
   In wp-admin the bell sits in the sidebar under the logo (shell.js) and opens a full-height sheet beside it; on the public
   site it stays in the top bar and opens a dropdown. Designs from 21st.dev: «Notification Center» (infiniterraetincelle,
   code retrieved 2026-11-28: tabs with a sliding pill, day groups, read toggle, dismiss + Undo), «Notification Panel»
   (uvain: filter by kind; «seen» apart from «dealt with»), «Sheet» (kevingirelli), «Notification Settings Field» /
   «Notification Preferences Matrix» (settings view).
   Options: tabs تازه / همه / انجام‌شده, kind chips with counts, search, per-item read / done / dismiss, quick actions
   (approve or spam a comment, open the order / members / reports), «همه خوانده شد», «پاک کردن خوانده‌شده‌ها», settings:
   desktop notifications (with a test and a clear message when the browser blocks them), sound, the small in-page card,
   and a matrix of which kinds alert how. Desktop notices now show whenever the window is not in front (they only showed
   for a hidden tab before, so turning them on looked like nothing happened).
   Server: notes.php (REST takht-panel/v1/notes …). */
(function () {
	'use strict';
	var C = window.TK_NOTES;
	if (!C) return;
	var reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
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
		done: '<circle cx="12" cy="12" r="8.5"/><path d="m8.3 12.3 2.6 2.6 5-5.3"/>',
		mail: '<rect x="3" y="5" width="18" height="14" rx="2.5"/><path d="m4 7 8 6 8-6"/>',
		monitor: '<rect x="3" y="4.5" width="18" height="12" rx="2"/><path d="M8.5 20h7M12 16.5V20"/>',
		gear: '<path d="M10.3 3.6a1.8 1.8 0 0 1 3.4 0l.3.9a1.8 1.8 0 0 0 2.5 1l.9-.4a1.8 1.8 0 0 1 2.4 2.4l-.4.9a1.8 1.8 0 0 0 1 2.5l.9.3a1.8 1.8 0 0 1 0 3.4l-.9.3a1.8 1.8 0 0 0-1 2.5l.4.9a1.8 1.8 0 0 1-2.4 2.4l-.9-.4a1.8 1.8 0 0 0-2.5 1l-.3.9a1.8 1.8 0 0 1-3.4 0l-.3-.9a1.8 1.8 0 0 0-2.5-1l-.9.4a1.8 1.8 0 0 1-2.4-2.4l.4-.9a1.8 1.8 0 0 0-1-2.5l-.9-.3a1.8 1.8 0 0 1 0-3.4l.9-.3a1.8 1.8 0 0 0 1-2.5l-.4-.9a1.8 1.8 0 0 1 2.4-2.4l.9.4a1.8 1.8 0 0 0 2.5-1l.3-.9Z"/><circle cx="12" cy="12" r="3"/>',
		back: '<path d="m9 5 7 7-7 7"/>',
		search: '<circle cx="11" cy="11" r="6.5"/><path d="m20 20-4-4"/>',
		sound: '<path d="M4 9.5h3.5L12 5.5v13l-4.5-4H4z"/><path d="M15.5 9a4 4 0 0 1 0 6M18 6.5a7.5 7.5 0 0 1 0 11"/>',
		broom: '<path d="M14.5 3.5 10 12M7 12h8l1.5 8.5h-11z"/><path d="M9 16.5v4M12.5 16.5v4"/>',
		spam: '<circle cx="12" cy="12" r="8.5"/><path d="m6 6 12 12"/>',
		open: '<path d="M14 4h6v6M20 4l-9 9"/><path d="M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/>'
	};
	var svg = function (n, s) { return '<svg viewBox="0 0 24 24" width="' + (s || 18) + '" height="' + (s || 18) + '" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + P[n] + '</svg>'; };
	var KIND = {
		order: { ico: 'bag', name: 'سفارش', open: 'دیدن سفارش' },
		pay: { ico: 'receipt', name: 'رسید', open: 'بررسی رسید' },
		cancel: { ico: 'x', name: 'لغو', open: 'دیدن سفارش' },
		comment: { ico: 'chat', name: 'نظر', open: 'همهٔ نظرها' },
		member: { ico: 'user', name: 'عضو', open: 'کاربران سایت' },
		report: { ico: 'flag', name: 'گزارش', open: 'دیدن گزارش' }
	};
	var KINDS = Object.keys(KIND);

	/* ---------- preferences (this browser) ---------- */
	var PREF_KEY = 'tkNotePrefs';
	var prefs = (function () {
		var d = { desk: false, sound: false, toast: true, k: {} };
		KINDS.forEach(function (k) { d.k[k] = { toast: true, desk: true, sound: k === 'order' || k === 'pay' }; });
		try { var s = JSON.parse(localStorage.getItem(PREF_KEY) || 'null'); if (s) { d.desk = !!s.desk; d.sound = !!s.sound; d.toast = s.toast !== false; KINDS.forEach(function (k) { if (s.k && s.k[k]) d.k[k] = Object.assign(d.k[k], s.k[k]); }); } } catch (e) { /* defaults */ }
		try { if (localStorage.getItem('tkNoteDesk') === '1') d.desk = true; } catch (e) { /* old switch */ }
		return d;
	})();
	var savePrefs = function () { try { localStorage.setItem(PREF_KEY, JSON.stringify(prefs)); } catch (e) { /* private mode */ } };

	/* ---------- server ---------- */
	var chain = Promise.resolve(); // writes one after another: each request rewrites this user's whole read state
	function send(path, method, data) {
		return fetch((path.indexOf('http') === 0 ? '' : C.api) + path, { method: method || 'GET', keepalive: method === 'POST', credentials: 'same-origin', headers: { 'X-WP-Nonce': C.nonce, 'Content-Type': 'application/json' }, body: data ? JSON.stringify(data) : undefined })
			.then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); });
	}
	function api(path, method, data) {
		if (method !== 'POST') return send(path, method, data);
		var run = function () { return send(path, method, data); };
		var pr = chain.then(run, run); chain = pr.catch(function () {}); return pr;
	}

	/* ---------- state ---------- */
	var items = [], unread = +C.unread || 0, last = 0, loaded = false, tab = 'new', kind = 'all', q = '', undo = null, undoT = 0, open = false;
	var baseTitle = document.title;
	var trigger, badge, mode, pane;

	var dayKey = function (ts) { var d = new Date(ts * 1000); return d.getFullYear() + '-' + d.getMonth() + '-' + d.getDate(); };
	function dayLabel(ts) {
		var now = new Date(), y = new Date(now); y.setDate(now.getDate() - 1);
		if (dayKey(ts) === dayKey(now / 1000)) return 'امروز';
		if (dayKey(ts) === dayKey(y / 1000)) return 'دیروز';
		try { return new Intl.DateTimeFormat('fa-IR-u-ca-persian', { weekday: 'long', day: 'numeric', month: 'long' }).format(new Date(ts * 1000)); } catch (e) { return ''; }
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
		if (badge) { badge.textContent = t; badge.classList.toggle('is-0', !unread); badge.hidden = false; if (bump && !reduce) { badge.classList.remove('pop'); void badge.offsetWidth; badge.classList.add('pop'); } }
		if (bump && !reduce && trigger) { trigger.classList.remove('ring'); void trigger.offsetWidth; trigger.classList.add('ring'); }
		document.title = (unread ? '(' + t + ') ' : '') + baseTitle;
		var hb = pane && pane.querySelector('.tkn-hbell b');
		if (hb) { hb.textContent = t; hb.hidden = !unread; }
		var sub = pane && pane.querySelector('[data-sub]');
		if (sub) { var openN = items.filter(function (i) { return !i.done && (i.kind === 'order' || i.kind === 'pay' || i.kind === 'comment' || i.kind === 'report'); }).length; sub.textContent = (unread ? fa(unread) + ' خوانده‌نشده' : 'همه را دیده‌اید') + (openN ? '؛ ' + fa(openN) + ' کار باز' : ''); }
	}

	/* ---------- the panel ---------- */
	function build() {
		pane = document.createElement('div');
		pane.className = 'tkn' + (mode === 'sheet' ? ' is-sheet' : ' is-drop');
		pane.setAttribute('role', 'dialog');
		pane.setAttribute('aria-label', 'اعلان‌ها');
		pane.hidden = true;
		pane.innerHTML =
			'<div class="tkn-view" data-view="list">' +
			'<div class="tkn-h"><span class="tkn-hbell">' + svg('bell', 20) + '<b hidden></b></span><div class="tkn-ht"><h3>اعلان‌ها</h3><p data-sub></p></div>' +
			'<div class="tkn-hacts"><button type="button" class="tkn-ib" data-all title="همه خوانده شد" aria-label="همه خوانده شد">' + svg('checks', 18) + '</button>' +
			'<button type="button" class="tkn-ib" data-go="settings" title="تنظیمات اعلان" aria-label="تنظیمات اعلان">' + svg('gear', 18) + '</button>' +
			'<button type="button" class="tkn-ib" data-close title="بستن" aria-label="بستن">' + svg('x', 18) + '</button></div></div>' +
			'<div class="tkn-tabs" role="tablist" aria-label="نمایش"><i class="tkn-pill" aria-hidden="true"></i>' +
			'<button type="button" role="tab" data-tab="new">تازه <em data-c="new">۰</em></button>' +
			'<button type="button" role="tab" data-tab="all">همه <em data-c="all">۰</em></button>' +
			'<button type="button" role="tab" data-tab="done">انجام‌شده <em data-c="done">۰</em></button></div>' +
			'<div class="tkn-kinds" role="group" aria-label="نوع"></div>' +
			'<label class="tkn-find">' + svg('search', 16) + '<input type="search" placeholder="جست‌وجو در اعلان‌ها" aria-label="جست‌وجو در اعلان‌ها"></label>' +
			'<div class="tkn-list" role="tabpanel"></div>' +
			'<div class="tkn-undo" hidden><span></span><button type="button" data-undo>برگرداندن</button></div>' +
			'<div class="tkn-f"><button type="button" class="tkn-lnk" data-clear>' + svg('broom', 15) + 'پاک کردن خوانده‌شده‌ها</button><button type="button" class="tkn-deskpill" data-go="settings"></button></div>' +
			'</div>' +
			'<div class="tkn-view" data-view="settings" hidden>' +
			'<div class="tkn-h"><button type="button" class="tkn-ib" data-go="list" aria-label="بازگشت">' + svg('back', 18) + '</button><div class="tkn-ht"><h3>تنظیمات اعلان</h3><p>برای همین مرورگر</p></div>' +
			'<div class="tkn-hacts"><button type="button" class="tkn-ib" data-close aria-label="بستن">' + svg('x', 18) + '</button></div></div>' +
			'<div class="tkn-set"></div></div>' +
			'<p class="screen-reader-text" aria-live="polite"></p>';
		document.body.appendChild(pane);
		if (mode === 'sheet') { var scrim = document.createElement('div'); scrim.className = 'tkn-scrim'; scrim.hidden = true; document.body.appendChild(scrim); scrim.addEventListener('click', function () { show(false); }); pane._scrim = scrim; }
		wire();
	}
	var say = function (t) { var l = pane && pane.querySelector('[aria-live]'); if (l) l.textContent = t; };

	function visible() {
		var s = q.trim().toLowerCase();
		return items.filter(function (i) {
			if (tab === 'new' && (i.read || i.done)) return false;
			if (tab === 'done' && !i.done) return false;
			if (kind !== 'all' && i.kind !== kind) return false;
			if (s && (i.title + ' ' + i.body).toLowerCase().indexOf(s) < 0) return false;
			return true;
		});
	}
	function renderKinds() {
		var base = items.filter(function (i) { return tab === 'new' ? !(i.read || i.done) : tab === 'done' ? i.done : true; });
		var cnt = function (k) { return base.filter(function (i) { return k === 'all' || i.kind === k; }).length; };
		pane.querySelector('.tkn-kinds').innerHTML = ['all'].concat(KINDS).map(function (k) {
			var n = cnt(k); if (k !== 'all' && !n && kind !== k) return '';
			return '<button type="button" class="tkn-chip k-' + k + (kind === k ? ' on' : '') + '" data-kind="' + k + '">' + (k === 'all' ? 'همهٔ انواع' : svg(KIND[k].ico, 14) + KIND[k].name) + ' <em>' + fa(n) + '</em></button>';
		}).join('');
	}
	function itemHtml(it) {
		var k = KIND[it.kind] || { ico: 'bell', name: '', open: 'باز کردن' };
		var quick = '';
		if (it.kind === 'comment' && C.mod && !it.done) quick = '<button type="button" class="tkn-q ok" data-q="approve">' + svg('check', 14) + 'تأیید</button><button type="button" class="tkn-q bad" data-q="spam">' + svg('spam', 14) + 'اسپم</button>';
		return '<li class="tkn-it k-' + esc(it.kind) + (it.read ? '' : ' is-new') + (it.done ? ' is-done' : '') + '" data-id="' + it.id + '">' +
			'<span class="tkn-ico">' + svg(k.ico, 18) + '</span>' +
			'<div class="tkn-main"><a class="tkn-a" href="' + esc(it.url) + '"><b>' + esc(it.title) + '</b>' + (it.body ? '<small>' + esc(it.body) + '</small>' : '') + '</a>' +
			'<div class="tkn-meta"><span class="tkn-k">' + esc(k.name) + '</span><time>' + esc(ago(it.ts)) + '</time>' + (it.done ? '<span class="tkn-donetag">' + svg('done', 13) + 'انجام شد</span>' : '') + '</div>' +
			'<div class="tkn-acts">' + quick + '<a class="tkn-q" href="' + esc(it.url) + '" data-open>' + svg('open', 14) + esc(k.open) + '</a>' +
			'<span class="tkn-sp"></span>' +
			'<button type="button" class="tkn-ib sm" data-done title="' + (it.done ? 'برگرداندن به کارهای باز' : 'انجام شد') + '" aria-label="' + (it.done ? 'برگرداندن به کارهای باز' : 'انجام شد') + '" aria-pressed="' + it.done + '">' + svg('done', 16) + '</button>' +
			'<button type="button" class="tkn-ib sm" data-toggle title="' + (it.read ? 'خوانده‌نشده شود' : 'خوانده شد') + '" aria-label="' + (it.read ? 'خوانده‌نشده شود' : 'خوانده شد') + '">' + svg(it.read ? 'mail' : 'check', 16) + '</button>' +
			'<button type="button" class="tkn-ib sm" data-dismiss title="برداشتن" aria-label="برداشتن">' + svg('x', 16) + '</button></div></div>' +
			(it.read ? '' : '<i class="tkn-dot" aria-hidden="true"></i>') + '</li>';
	}
	function render() {
		if (!pane) return;
		var c = function (t) { return items.filter(function (i) { return t === 'new' ? !(i.read || i.done) : t === 'done' ? i.done : true; }).length; };
		['new', 'all', 'done'].forEach(function (t) { pane.querySelector('[data-c=' + t + ']').textContent = fa(c(t)); });
		pane.querySelector('[data-all]').disabled = !unread;
		renderKinds();
		paintDeskPill();
		var list = pane.querySelector('.tkn-list');
		if (!loaded) { list.innerHTML = '<div class="tkn-skel"><i></i><i></i><i></i></div>'; return; }
		var vis = visible();
		if (!vis.length) {
			var empty = tab === 'new' ? ['همه را دیده‌اید', 'اعلان تازه که برسد، این‌جا می‌آید.'] : tab === 'done' ? ['هنوز کاری انجام‌شده علامت نخورده', 'با دکمهٔ «انجام شد» کنار هر اعلان، آن را از کارهای باز بیرون ببرید.'] : ['اعلانی نیست', 'سفارش، رسید، نظر یا عضو تازه که برسد، این‌جا خبر می‌دهیم.'];
			if (q || kind !== 'all') empty = ['چیزی پیدا نشد', 'جست‌وجو یا نوع را عوض کنید.'];
			list.innerHTML = '<div class="tkn-empty"><span>' + svg(tab === 'new' ? 'checks' : 'bell', 24) + '</span><b>' + empty[0] + '</b><small>' + empty[1] + '</small></div>';
			return;
		}
		var html = '', cur = '';
		vis.forEach(function (it) {
			var dk = dayKey(it.ts);
			if (dk !== cur) { html += (cur ? '</ul>' : '') + '<h4>' + esc(dayLabel(it.ts)) + '<i></i></h4><ul>'; cur = dk; }
			html += itemHtml(it);
		});
		list.innerHTML = html + '</ul>';
	}
	function movePill() {
		var b = pane.querySelector('[data-tab="' + tab + '"]');
		var pill = pane.querySelector('.tkn-pill');
		pill.style.setProperty('--x', b.offsetLeft + 'px'); pill.style.setProperty('--w', b.offsetWidth + 'px');
	}
	function setTab(t, focus) {
		tab = t;
		pane.querySelectorAll('[data-tab]').forEach(function (b) { var on = b.dataset.tab === t; b.setAttribute('aria-selected', String(on)); b.tabIndex = on ? 0 : -1; if (on && focus) b.focus(); });
		movePill(); render();
	}
	function setView(v) {
		pane.querySelectorAll('[data-view]').forEach(function (x) { x.hidden = x.dataset.view !== v; });
		if (v === 'settings') renderSettings(); else movePill();
	}
	function place() {
		if (mode === 'sheet') {
			var side = document.querySelector('.tk-rail'), r = side ? side.getBoundingClientRect() : { left: innerWidth };
			var top = (document.getElementById('wpadminbar') || { offsetHeight: 0 }).offsetHeight;
			var right = Math.max(0, innerWidth - r.left); // RTL: the rail is on the right; the sheet opens to its left
			pane.style.top = top + 'px';
			pane.style.height = (innerHeight - top) + 'px';
			pane.style.right = right + 'px';
			pane.style.width = Math.min(460, innerWidth - right) + 'px';
			return;
		}
		var a = trigger.getBoundingClientRect(), w = Math.min(440, innerWidth - 16);
		pane.style.width = w + 'px'; pane.style.top = (a.bottom + 6) + 'px';
		pane.style.left = Math.max(8, Math.min(a.left + a.width / 2 - w / 2, innerWidth - w - 8)) + 'px';
		pane.style.maxHeight = (innerHeight - a.bottom - 16) + 'px';
	}
	function show(on) {
		open = on;
		if (on) {
			place(); pane.hidden = false; if (pane._scrim) pane._scrim.hidden = false;
			setView('list');
			requestAnimationFrame(function () { pane.classList.add('on'); if (pane._scrim) pane._scrim.classList.add('on'); movePill(); });
			trigger.classList.add('is-open'); trigger.setAttribute('aria-expanded', 'true');
			load();
			setTimeout(function () { var f = pane.querySelector('[data-tab="' + tab + '"]'); if (f) f.focus({ preventScroll: true }); }, 60);
		} else {
			pane.classList.remove('on'); if (pane._scrim) pane._scrim.classList.remove('on');
			trigger.classList.remove('is-open'); trigger.setAttribute('aria-expanded', 'false');
			setTimeout(function () { if (!open) { pane.hidden = true; if (pane._scrim) pane._scrim.hidden = true; } }, 260);
		}
	}

	/* ---------- data ---------- */
	function load() {
		return api('?after=0').then(function (d) { items = d.items; unread = d.unread; last = Math.max(last, d.last); loaded = true; render(); paintCount(false); }, function () { loaded = true; render(); });
	}
	function poll() {
		api('?after=' + last).then(function (d) {
			var fresh = d.items.filter(function (i) { return !items.some(function (x) { return x.id === i.id; }); });
			last = Math.max(last, d.last);
			var grew = d.unread > unread;
			unread = d.unread;
			if (fresh.length) { items = fresh.concat(items); render(); }
			paintCount(grew);
			if (fresh.length && grew) notify(fresh);
		}, function () {});
	}
	function alertOn(it, ch) { var k = prefs.k[it.kind] || {}; return k[ch] !== false; }
	function notify(fresh) {
		var it = fresh[0];
		if (prefs.toast) fresh.slice(0, 4).reverse().forEach(function (x) { if (alertOn(x, 'toast')) toast(x); });
		if (prefs.sound && fresh.some(function (x) { return alertOn(x, 'sound'); })) chime();
		fresh.slice(0, 3).forEach(function (x) { if (alertOn(x, 'desk')) desk(x); });
		say('اعلان تازه: ' + it.title);
	}

	/* ---------- actions ---------- */
	function find(id) { return items.find(function (x) { return x.id === id; }); }
	function setRead(it, read) {
		if (it.read === read) return; it.read = read; unread = Math.max(0, unread + (read ? -1 : 1)); render(); paintCount(false);
		api('/' + (read ? 'read' : 'unread'), 'POST', { id: it.id }).then(function (d) { unread = d.unread; paintCount(false); }, function () {});
	}
	function setDone(it, done) {
		it.done = done; if (done && !it.read) { it.read = true; unread = Math.max(0, unread - 1); }
		render(); paintCount(false);
		api('/' + (done ? 'done' : 'undone'), 'POST', { id: it.id }).then(function (d) { unread = d.unread; paintCount(false); }, function () {});
		say(done ? 'انجام شد.' : 'به کارهای باز برگشت.');
	}
	function dismiss(it, li) {
		var at = items.indexOf(it);
		if (li) li.classList.add('out');
		setTimeout(function () {
			items.splice(items.indexOf(it), 1); if (!it.read) unread = Math.max(0, unread - 1); render(); paintCount(false);
			undo = { it: it, at: at }; var ub = pane.querySelector('.tkn-undo'); ub.querySelector('span').textContent = '«' + it.title + '» برداشته شد.'; ub.hidden = false;
			clearTimeout(undoT); undoT = setTimeout(function () { undo = null; ub.hidden = true; }, 6000);
		}, reduce ? 0 : 220);
		api('/dismiss', 'POST', { id: it.id }).catch(function () {});
	}
	function quick(it, what, btn) {
		btn.disabled = true;
		send(C.api.replace(/notes\/?$/, '') + 'comments/' + it.ref, 'POST', { do: what }).then(function () {
			setDone(it, true); say(what === 'approve' ? 'نظر تأیید و منتشر شد.' : 'نظر اسپم شد.');
		}, function () { btn.disabled = false; say('انجام نشد؛ از بخش نظرها امتحان کنید.'); });
	}
	function wire() {
		pane.addEventListener('click', function (e) {
			var t = e.target;
			if (t.closest('[data-close]')) { show(false); trigger.focus(); return; }
			if (t.closest('[data-go]')) { setView(t.closest('[data-go]').dataset.go); return; }
			if (t.closest('[data-all]')) {
				items.forEach(function (x) { x.read = true; }); unread = 0; render(); paintCount(false);
				api('/all', 'POST', {}).then(function (d) { unread = d.unread; paintCount(false); }, function () {});
				say('همه خوانده شد.'); return;
			}
			if (t.closest('[data-clear]')) {
				var keep = items.filter(function (x) { return !x.read; }), gone = items.length - keep.length;
				items = keep; render(); paintCount(false);
				api('/clearread', 'POST', {}).catch(function () {});
				say(gone ? fa(gone) + ' اعلان خوانده‌شده برداشته شد.' : 'اعلان خوانده‌شده‌ای نبود.'); return;
			}
			if (t.closest('[data-tab]')) { setTab(t.closest('[data-tab]').dataset.tab); return; }
			if (t.closest('[data-kind]')) { kind = t.closest('[data-kind]').dataset.kind; render(); return; }
			if (t.closest('[data-undo]') && undo) {
				var u = undo; undo = null; clearTimeout(undoT); pane.querySelector('.tkn-undo').hidden = true;
				items.splice(Math.min(u.at, items.length), 0, u.it); if (!u.it.read) unread++; render(); paintCount(false);
				api('/restore', 'POST', { id: u.it.id }).then(function (d) { unread = d.unread; paintCount(false); }, function () {});
				return;
			}
			var li = t.closest('.tkn-it'), it = li && find(+li.dataset.id);
			if (!it) return;
			if (t.closest('[data-done]')) { setDone(it, !it.done); return; }
			if (t.closest('[data-toggle]')) { setRead(it, !it.read); return; }
			if (t.closest('[data-dismiss]')) { dismiss(it, li); return; }
			if (t.closest('[data-q]')) { quick(it, t.closest('[data-q]').dataset.q, t.closest('[data-q]')); return; }
			if (t.closest('.tkn-a, [data-open]')) { if (!it.read) setRead(it, true); show(false); }
		});
		pane.querySelector('.tkn-find input').addEventListener('input', function (e) { q = e.target.value; render(); });
		pane.querySelector('.tkn-tabs').addEventListener('keydown', function (e) {
			var order = ['new', 'all', 'done'], i = order.indexOf(tab);
			if (e.key === 'ArrowLeft') { e.preventDefault(); setTab(order[Math.min(2, i + 1)], true); }
			else if (e.key === 'ArrowRight') { e.preventDefault(); setTab(order[Math.max(0, i - 1)], true); }
			else if (e.key === 'Home') { e.preventDefault(); setTab('new', true); }
			else if (e.key === 'End') { e.preventDefault(); setTab('done', true); }
		});
	}

	/* ---------- settings view ---------- */
	function deskState() {
		if (!('Notification' in window)) return 'none';
		if (!window.isSecureContext) return 'insecure';
		if (Notification.permission === 'denied') return 'blocked';
		if (prefs.desk && Notification.permission === 'granted') return 'on';
		return 'off';
	}
	function paintDeskPill() {
		var p = pane && pane.querySelector('.tkn-deskpill'); if (!p) return;
		var st = deskState();
		p.className = 'tkn-deskpill st-' + st;
		p.innerHTML = svg('monitor', 14) + (st === 'on' ? 'اعلان دسکتاپ روشن' : st === 'blocked' ? 'دسکتاپ: مرورگر بسته است' : 'اعلان دسکتاپ خاموش');
	}
	function sw(name, on, label, hint) {
		return '<label class="tkn-row"><span><b>' + label + '</b>' + (hint ? '<small>' + hint + '</small>' : '') + '</span><input type="checkbox" class="tkn-sw" data-pref="' + name + '"' + (on ? ' checked' : '') + '></label>';
	}
	function renderSettings() {
		var st = deskState();
		var deskHint = st === 'blocked' ? 'مرورگر اعلان این سایت را بسته است. روی آیکون قفل کنار نشانی سایت بزنید، «Notifications» را روی «Allow» بگذارید و صفحه را دوباره باز کنید.'
			: st === 'insecure' ? 'اعلان دسکتاپ فقط روی نشانی https کار می‌کند.' : st === 'none' ? 'این مرورگر اعلان دسکتاپ ندارد.'
			: 'وقتی پنجرهٔ پنل جلوی چشم نیست، اعلان تازه گوشهٔ صفحه‌نمایش می‌آید.';
		var box = pane.querySelector('.tkn-set');
		box.innerHTML =
			'<section class="tkn-card"><div class="tkn-row"><span><b>' + svg('monitor', 16) + 'اعلان روی دسکتاپ</b><small class="' + (st === 'blocked' ? 'is-bad' : '') + '">' + deskHint + '</small></span>' +
			'<input type="checkbox" class="tkn-sw" data-desk aria-label="اعلان روی دسکتاپ"' + (st === 'on' ? ' checked' : '') + (st === 'none' || st === 'insecure' ? ' disabled' : '') + '></div>' +
			'<div class="tkn-rowbtn"><button type="button" class="tkn-btn" data-test="desk"' + (st !== 'on' ? ' disabled' : '') + '>فرستادن اعلان آزمایشی</button></div></section>' +
			'<section class="tkn-card">' +
			sw('sound', prefs.sound, svg('sound', 16) + 'صدای اعلان', 'یک صدای کوتاه برای اعلان تازه.') +
			'<div class="tkn-rowbtn"><button type="button" class="tkn-btn" data-test="sound">شنیدن صدا</button></div>' +
			sw('toast', prefs.toast, svg('bell', 16) + 'پاپ‌آپ اعلان تازه', 'اعلان تازه بالای صفحه باز می‌شود و ۹ ثانیه می‌ماند؛ با بردن موس روی آن می‌ماند.') + '</section>' +
			'<section class="tkn-card"><b class="tkn-cardt">کدام اعلان، چطور خبر بدهد</b><table class="tkn-matrix"><thead><tr><th></th><th>پاپ‌آپ</th><th>دسکتاپ</th><th>صدا</th></tr></thead><tbody>' +
			KINDS.map(function (k) { return '<tr><th>' + svg(KIND[k].ico, 15) + KIND[k].name + '</th>' + ['toast', 'desk', 'sound'].map(function (c) { return '<td><input type="checkbox" data-mx="' + k + ':' + c + '"' + (prefs.k[k][c] ? ' checked' : '') + ' aria-label="' + KIND[k].name + ' — ' + ({ toast: 'پاپ‌آپ', desk: 'دسکتاپ', sound: 'صدا' })[c] + '"></td>'; }).join('') + '</tr>'; }).join('') +
			'</tbody></table><small class="tkn-note">همهٔ اعلان‌ها در فهرست می‌آیند؛ این‌ها فقط خبر دادن را تعیین می‌کنند. تنظیمات برای همین مرورگر است.</small></section>';
		box.querySelectorAll('[data-pref]').forEach(function (i) { i.addEventListener('change', function () { prefs[i.dataset.pref] = i.checked; savePrefs(); if (i.dataset.pref === 'sound' && i.checked) chime(); }); });
		box.querySelectorAll('[data-mx]').forEach(function (i) { i.addEventListener('change', function () { var p = i.dataset.mx.split(':'); prefs.k[p[0]][p[1]] = i.checked; savePrefs(); }); });
		box.querySelector('[data-desk]').addEventListener('change', function (e) { toggleDesk(e.target.checked); });
		box.querySelector('[data-test="desk"]').addEventListener('click', function () { desk({ id: 'test' + Date.now(), title: 'اعلان آزمایشی جام تخت جمشید', body: 'اعلان دسکتاپ درست کار می‌کند.', url: C.panel }, true); });
		box.querySelector('[data-test="sound"]').addEventListener('click', chime);
	}
	function toggleDesk(on) {
		if (!on) { prefs.desk = false; savePrefs(); renderSettings(); paintDeskPill(); return; }
		if (!('Notification' in window)) return;
		var done = false;
		var after = function (p) {
			if (done) return; done = true;
			prefs.desk = p === 'granted'; savePrefs(); renderSettings(); paintDeskPill();
			if (p === 'granted') desk({ id: 'on' + Date.now(), title: 'اعلان دسکتاپ روشن شد', body: 'سفارش، رسید، نظر و عضو تازه این‌جا خبر داده می‌شود.', url: C.panel }, true);
		};
		if (Notification.permission === 'granted') { after('granted'); return; }
		var r = Notification.requestPermission(after); // older browsers use the callback, newer return a promise
		if (r && r.then) r.then(after);
	}
	function desk(it, force) {
		if (!force && (deskState() !== 'on' || (document.visibilityState === 'visible' && document.hasFocus()))) return;
		if (!('Notification' in window) || Notification.permission !== 'granted') return;
		try {
			var n = new Notification(it.title, { body: it.body || '', tag: 'tk-' + it.id, icon: C.icon, badge: C.icon, lang: 'fa', dir: 'rtl' });
			n.onclick = function () { window.focus(); if (it.url) location.href = it.url; n.close(); };
		} catch (e) { say('مرورگر اجازهٔ نمایش اعلان نداد.'); }
	}
	var actx = null;
	function chime() {
		try {
			actx = actx || new (window.AudioContext || window.webkitAudioContext)();
			var t = actx.currentTime;
			[[880, 0], [1318.5, 0.12]].forEach(function (f) {
				var o = actx.createOscillator(), g = actx.createGain();
				o.type = 'sine'; o.frequency.value = f[0];
				g.gain.setValueAtTime(0.0001, t + f[1]); g.gain.exponentialRampToValueAtTime(0.18, t + f[1] + 0.02); g.gain.exponentialRampToValueAtTime(0.0001, t + f[1] + 0.5);
				o.connect(g); g.connect(actx.destination); o.start(t + f[1]); o.stop(t + f[1] + 0.55);
			});
		} catch (e) { /* no audio */ }
	}

	/* ---------- the pop-up for a new one (2026-11-29, owner: «وقتی نوتیفیکیشن در لحظه آمد یک پاپ‌آپ به ادمین‌ها نشان بده»)
	   After the 21st.dev «Interactive Expandable Notification Stack» (themeocean: Dynamic-Island deck that fans out on hover)
	   and «Notification Stack» (sarmaasis: new ones drop in from above, dismiss one or all); designs only. Top centre,
	   newest in front, older ones peek behind; hover fans them out and pauses the timers; each has «باز کردن»,
	   «خوانده شد» and ×; up to 4 at once. */
	var isl = null;
	function island() {
		if (isl) return isl;
		isl = document.createElement('div');
		isl.className = 'tkn-island';
		isl.setAttribute('role', 'region');
		isl.setAttribute('aria-label', 'اعلان‌های تازه');
		document.body.appendChild(isl);
		isl.addEventListener('mouseenter', function () { isl.classList.add('is-fan'); isl.querySelectorAll('.tkn-pop').forEach(function (p) { p._pause && p._pause(); }); });
		isl.addEventListener('mouseleave', function () { isl.classList.remove('is-fan'); isl.querySelectorAll('.tkn-pop').forEach(function (p) { p._resume && p._resume(); }); });
		return isl;
	}
	function placeIsland() { var top = (document.getElementById('wpadminbar') || { offsetHeight: 0 }).offsetHeight; island().style.top = (top + 12) + 'px'; }
	function layout() {
		var pops = Array.prototype.slice.call(isl.querySelectorAll('.tkn-pop:not(.out)'));
		pops.forEach(function (p, i) { p.style.setProperty('--i', i); p.style.zIndex = 10 - i; p.classList.toggle('is-back', i > 0); p.hidden = i > 3; });
		var more = isl.querySelector('.tkn-more');
		if (pops.length > 1) {
			if (!more) { more = document.createElement('button'); more.type = 'button'; more.className = 'tkn-more'; isl.appendChild(more); more.addEventListener('click', function () { pops = Array.prototype.slice.call(isl.querySelectorAll('.tkn-pop')); pops.forEach(function (p) { closePop(p); }); }); }
			more.textContent = 'بستن همه (' + fa(pops.length) + ')';
		} else if (more) more.remove();
	}
	function closePop(p) {
		if (p.classList.contains('out')) return;
		clearTimeout(p._t); p.classList.add('out');
		setTimeout(function () { p.remove(); layout(); }, reduce ? 0 : 320);
		layout();
	}
	function toast(it) {
		placeIsland();
		var k = KIND[it.kind] || { ico: 'bell', name: '', open: 'باز کردن' };
		var p = document.createElement('div');
		p.className = 'tkn-pop k-' + it.kind;
		p.setAttribute('role', 'alert');
		p.innerHTML = '<span class="tkn-ico">' + svg(k.ico, 20) + '</span>' +
			'<div class="tkn-pt"><div class="tkn-pm"><b class="tkn-pk">' + esc(k.name || 'اعلان') + '</b><time>همین حالا</time></div>' +
			'<strong>' + esc(it.title) + '</strong>' + (it.body ? '<small>' + esc(it.body) + '</small>' : '') +
			'<div class="tkn-pa"><a class="tkn-q" href="' + esc(it.url) + '" data-popopen>' + svg('open', 14) + esc(k.open) + '</a><button type="button" class="tkn-q" data-popread>' + svg('check', 14) + 'خوانده شد</button></div></div>' +
			'<button type="button" class="tkn-ib sm tkn-px" aria-label="بستن">' + svg('x', 15) + '</button><i class="tkn-tbar" aria-hidden="true"></i>';
		var box = island();
		box.insertBefore(p, box.firstChild);
		var life = 9000, left = life, started = 0;
		var bar = p.querySelector('.tkn-tbar');
		p._resume = function () { started = Date.now(); bar.style.animationDuration = life + 'ms'; bar.style.animationPlayState = 'running'; p._t = setTimeout(function () { closePop(p); }, left); };
		p._pause = function () { clearTimeout(p._t); left -= Date.now() - started; bar.style.animationPlayState = 'paused'; };
		requestAnimationFrame(function () { p.classList.add('in'); });
		p._resume();
		if (box.classList.contains('is-fan')) p._pause();
		layout();
		p.addEventListener('click', function (e) {
			var item = find(it.id) || it;
			if (e.target.closest('.tkn-px')) { closePop(p); return; }
			if (e.target.closest('[data-popread]')) { setRead(item, true); closePop(p); return; }
			if (e.target.closest('[data-popopen]')) { setRead(item, true); }
		});
	}

	/* ---------- start ---------- */
	function boot(tries) {
		trigger = document.querySelector('[data-notes]');
		if (trigger) { mode = 'sheet'; badge = trigger.querySelector('.tk-bell-n'); }
		else {
			var node = document.getElementById('wp-admin-bar-tk-notes');
			if (node) { trigger = node.querySelector('a'); badge = node.querySelector('.tk-bell-n'); mode = 'drop'; }
		}
		if (!trigger) { if (tries < 20) setTimeout(function () { boot(tries + 1); }, 150); return; }
		build();
		trigger.setAttribute('aria-haspopup', 'dialog'); trigger.setAttribute('aria-expanded', 'false');
		var tapAt = 0;
		trigger.addEventListener('click', function (e) { e.preventDefault(); e.stopPropagation(); if (Date.now() - tapAt < 350) return; tapAt = Date.now(); show(!open); });
		document.addEventListener('click', function (e) { if (open && mode === 'drop' && !pane.contains(e.target) && !trigger.contains(e.target)) show(false); });
		document.addEventListener('keydown', function (e) { if (open && e.key === 'Escape') { show(false); trigger.focus(); } });
		addEventListener('resize', function () { if (open) { place(); movePill(); } });
		paintCount(false); render();
		api('?after=0').then(function (d) { last = d.last; items = d.items; unread = d.unread; loaded = true; render(); paintCount(false); }, function () {});
		setInterval(function () { if (document.visibilityState === 'visible' || deskState() === 'on') poll(); }, 15000); // every 15 s while the page is in view
		document.addEventListener('visibilitychange', function () { if (document.visibilityState === 'visible') poll(); });
	}
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', function () { boot(0); }); else boot(0);
})();
