/* Takht admin shell (2026-11-19) — one sidebar for all of wp-admin, plus a Ctrl+K command palette.
   Pattern after the 21st.dev component "Rail Panel Sidebar" (dhxwhy, code retrieved and rewritten as plain JS):
   an icon rail of sections with a sliding marker; a context panel lists the section's items and its content enters
   from the direction of travel; pin docks the panel, unpinned it folds into the rail and peeks over the page on hover.
   Phones get the same rail + panel as a drawer from the side. Data comes from shell.php (window.TK_SHELL). */
(function () {
	'use strict';
	const T = window.TK_SHELL;
	if (!T || !document.body) return;
	const html = document.documentElement;
	const fa = (v) => String(v).replace(/\d/g, (d) => '۰۱۲۳۴۵۶۷۸۹'[d]);
	const num = (n) => fa(Number(n || 0).toLocaleString('en-US')).replace(/,/g, '٬');
	const esc = (s) => String(s == null ? '' : s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
	const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
	const store = { get: (k) => { try { return localStorage.getItem(k); } catch (e) { return null; } }, set: (k, v) => { try { localStorage.setItem(k, v); } catch (e) { /* private mode */ } } };

	const ICON = {
		home: '<path d="M4 11 12 4l8 7v8a1 1 0 0 1-1 1h-4v-6H9v6H5a1 1 0 0 1-1-1v-8Z"/>',
		chart: '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
		doc: '<path d="M7 3h7l5 5v12a1 1 0 0 1-1 1H7a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1Z"/><path d="M14 3v5h5M9 13h6M9 17h6"/>',
		edit: '<path d="M4 20h4L19 9l-4-4L4 16v4Z"/>',
		sort: '<path d="M4 6h16M7 12h10M10 18h4"/>',
		play: '<rect x="2.5" y="5" width="19" height="14" rx="3"/><path d="m10 9 5 3-5 3V9Z"/>',
		star: '<path d="m12 3 2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9L12 3Z"/>',
		photo: '<rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="10" r="2"/><path d="m21 16-5-5-8 8"/>',
		chat: '<path d="M4 5h16v11H9l-5 4V5Z"/><path d="M8 9h8M8 12h5"/>',
		swap: '<path d="M4 8h13l-3-3M20 16H7l3 3"/>',
		bag: '<path d="M6 8h12l-1 12H7L6 8Z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/>',
		flag: '<path d="M5 21V4M5 4h11l-2 4 2 4H5"/>',
		gear: '<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3M4.9 4.9l2.1 2.1M17 17l2.1 2.1M19.1 4.9 17 7M7 17l-2.1 2.1"/>',
		tool: '<path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18v3h3l6.3-6.3a4 4 0 0 0 5.4-5.4l-2.5 2.5-2.4-.6-.6-2.4 2.5-2.5Z"/>',
		unlink: '<path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1"/><path d="M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/><path d="M3 3l18 18"/>',
		check: '<path d="M9 6h11M9 12h11M9 18h11"/><path d="m3 6 1.5 1.5L7 5M3 12l1.5 1.5L7 11M3 18l1.5 1.5L7 17"/>',
		layers: '<path d="m12 3 9 5-9 5-9-5 9-5Z"/><path d="m3 13 9 5 9-5"/>',
		tree: '<rect x="9" y="3" width="6" height="5" rx="1"/><rect x="3" y="16" width="6" height="5" rx="1"/><rect x="15" y="16" width="6" height="5" rx="1"/><path d="M12 8v4M6 16v-4h12v4"/>',
		page: '<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 8h8M8 12h8M8 16h5"/>',
		menu: '<path d="M4 6h16M4 12h16M4 18h10"/>',
		users: '<circle cx="9" cy="8" r="3.2"/><path d="M3 20a6 6 0 0 1 12 0"/><path d="M16 4.5a3 3 0 0 1 0 6M18 20a5 5 0 0 0-3-4.6"/>',
		user: '<circle cx="12" cy="8" r="3.6"/><path d="M5 20a7 7 0 0 1 14 0"/>',
		pulse: '<path d="M3 12h4l2-5 4 10 2-5h6"/>',
		refresh: '<path d="M20 11a8 8 0 1 0-2.3 5.7M20 4v7h-7"/>',
		plug: '<path d="M9 3v5M15 3v5M6 8h12v3a6 6 0 0 1-12 0V8ZM12 17v4"/>',
		brush: '<path d="M14 4l6 6-8 8H6v-6l8-8Z"/><path d="M11 7l6 6"/>',
		rocket: '<path d="M12 3c3 2 5 5 5 9l-2 4H9l-2-4c0-4 2-7 5-9Z"/><circle cx="12" cy="10" r="1.6"/><path d="M9 16l-2 4M15 16l2 4"/>',
		classic: '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M8 4v16M3 9h5M3 13h5"/>',
		code: '<path d="m8 8-4 4 4 4M16 8l4 4-4 4M13.5 5l-3 14"/>',
		search: '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
		pin: '<path d="M9 3h6l-1 6 4 4H6l4-4-1-6ZM12 13v8"/>',
		pinoff: '<path d="M9 3h6l-1 6 4 4H6l4-4-1-6ZM12 13v8"/><path d="M3 3l18 18"/>',
		globe: '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/>',
		logout: '<path d="M15 4h4v16h-4M10 8l-4 4 4 4M6 12h10"/>',
		plus: '<path d="M12 5v14M5 12h14"/>',
		upload: '<path d="M12 16V4M7 9l5-5 5 5M4 20h16"/>',
		arrow: '<path d="M15 6l-6 6 6 6"/>',
		x: '<path d="M6 6l12 12M18 6 6 18"/>',
		clock: '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
		bolt: '<path d="M13 3 5 14h6l-1 7 8-11h-6l1-7Z"/>',
		side: '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M15 4v16"/>',
		archive: '<rect x="3" y="4" width="18" height="5" rx="1"/><path d="M5 9v10h14V9M10 13h4"/>',
	};
	const icon = (n, s) => `<svg viewBox="0 0 24 24" width="${s || 20}" height="${s || 20}" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${ICON[n] || ''}</svg>`;
	const CUP = '<svg viewBox="0 0 32 32" width="26" height="26" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" aria-hidden="true"><path d="M10 7h12v3a6 6 0 0 1-12 0V7Z"/><path d="M10 8H7v2a3 3 0 0 0 3 3M22 8h3v2a3 3 0 0 1-3 3M16 16v4M12 24h8l-1-3h-6l-1 3Z"/></svg>';

	/* ---------- where are we? ---------- */
	// A page in wp-admin is matched to a sidebar item by file name (with a few families of related screens), and the
	// panel's own screens by their #hash.
	const FAMILY = {
		'options-writing.php': 'options-general.php', 'options-reading.php': 'options-general.php', 'options-discussion.php': 'options-general.php',
		'options-media.php': 'options-general.php', 'options-permalink.php': 'options-general.php', 'options-privacy.php': 'options-general.php',
		'plugin-install.php': 'plugins.php', 'plugin-editor.php': 'plugins.php', 'theme-install.php': 'themes.php', 'theme-editor.php': 'themes.php', 'customize.php': 'themes.php',
		'user-new.php': 'users.php', 'user-edit.php': 'users.php', 'profile.php': 'users.php', 'media-new.php': 'upload.php', 'import.php': 'tools.php', 'export.php': 'tools.php',
		'comment.php': 'edit-comments.php', 'edit-tags.php': '#categories', 'term.php': '#categories', 'post-new.php?post_type=page': '#pages', 'edit.php?post_type=page': '#pages',
	};
	const keyOf = (href) => {
		const u = new URL(href, location.href);
		if (/[?&]page=takht-panel(&|$)/.test(u.search)) return '#' + ((u.hash.slice(1) || 'dashboard').split('?')[0]);
		const file = u.pathname.split('/').pop() || 'index.php';
		const page = u.searchParams.get('page');
		if (page) return file + '?page=' + page;
		const type = u.searchParams.get('post_type');
		const full = type ? file + '?post_type=' + type : file;
		return FAMILY[full] || FAMILY[file] || full;
	};
	const ALIAS = { '#redirects': '#links' };
	function here() {
		let k = keyOf(location.href);
		k = ALIAS[k] || k;
		if (k === 'post.php') k = document.body.classList.contains('post-type-page') ? '#pages' : '#articles';
		if (k === 'admin.php?page=takht-reports') k = '#reports';
		for (const s of T.sections) for (const it of s.items) if (keyOf(it[1]) === k) return { sec: s, item: it };
		return { sec: T.sections[0], item: null };
	}
	let cur = here();
	let shown = cur.sec.id;

	/* ---------- badges ---------- */
	const B = Object.assign({ review: 0, reports: 0, links: 0, orders: 0 }, T.badges || {});
	const rest = (path) => fetch(T.rest + path.replace(/^\//, ''), { headers: { 'X-WP-Nonce': T.nonce }, credentials: 'same-origin' }).then((r) => { if (!r.ok) throw new Error(r.status); return r.json(); });
	function paintBadges() {
		side.querySelectorAll('[data-badge]').forEach((el) => { const v = B[el.dataset.badge] || 0; el.textContent = num(v); el.hidden = !v; });
		T.sections.forEach((s) => {
			const n = s.items.reduce((a, it) => a + (it[4] ? B[it[4]] || 0 : 0), 0);
			const el = side.querySelector(`[data-sbadge="${s.id}"]`);
			if (el) { el.textContent = n > 99 ? '۹۹+' : num(n); el.hidden = !n; }
		});
	}
	let lastCounts = 0;
	function loadCounts() {
		if (Date.now() - lastCounts < 30000) return;
		lastCounts = Date.now();
		rest('takht-panel/v1/counts').then((c) => { Object.assign(B, c); paintBadges(); }).catch(() => {});
	}

	/* ---------- markup ---------- */
	const modeName = T.mode === 'dev' ? 'توسعه‌دهنده' : 'ویرایشگر محتوا';
	const side = document.createElement('aside');
	side.id = 'tkSide';
	side.className = 'tk-side';
	side.setAttribute('aria-label', 'منوی مدیریت');
	side.innerHTML = `
		<nav class="tk-rail" aria-label="بخش‌ها">
			<button type="button" class="tk-rb tk-bellb" data-notes aria-label="اعلان‌ها" data-tip="اعلان‌ها"><svg class="tkb" viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><defs><linearGradient id="tkbgRail" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#fbe7a6"/><stop offset=".55" stop-color="#d8b24a"/><stop offset="1" stop-color="#9c7424"/></linearGradient></defs><g class="tkb-body"><circle cx="12" cy="3.3" r="1.25" fill="#d8b24a"/><path d="M12 4.2a5.8 5.8 0 0 0-5.8 5.8v3.1c0 .95-.32 1.86-.9 2.6L4.2 17h15.6l-1.1-1.3a4.1 4.1 0 0 1-.9-2.6V10A5.8 5.8 0 0 0 12 4.2Z" fill="url(#tkbgRail)"/><path d="M8.6 7.6a4.3 4.3 0 0 1 2.6-1.9" fill="none" stroke="#fff6da" stroke-width="1.1" stroke-linecap="round" opacity=".75"/><rect x="4.2" y="16.2" width="15.6" height="1.6" rx=".8" fill="#b8892a"/></g><g class="tkb-clap"><circle cx="12" cy="19.6" r="1.9" fill="#c99a33"/></g></svg><em class="tk-bell-n is-0"></em></button>
			<a class="tk-logo" href="${esc(T.panel)}#dashboard" aria-label="پنل تخت جمشید">${CUP}</a>
			<div class="tk-rail-list" role="list"><span class="tk-ind" aria-hidden="true"><i></i></span>
				${T.sections.map((s) => `${s.dev ? '<i class="tk-rail-sep" aria-hidden="true"></i>' : ''}<div role="listitem"><button type="button" class="tk-rb${s.dev ? ' is-dev' : ''}" data-sec="${s.id}" aria-label="${esc(s.label)}" data-tip="${esc(s.label)}">${icon(s.icon, 21)}<em class="tk-sb" data-sbadge="${s.id}" hidden></em></button></div>`).join('')}
			</div>
			<div class="tk-rail-foot">
				<button type="button" class="tk-rb" data-k aria-label="جست‌وجو و فرمان‌ها (Ctrl+K)" data-tip="جست‌وجو · Ctrl+K">${icon('search', 20)}</button>
				<a class="tk-rb" href="${esc(T.home)}" target="_blank" rel="noopener" aria-label="دیدن سایت" data-tip="دیدن سایت">${icon('globe', 20)}</a>
				<a class="tk-ava" href="${esc(T.profile)}" aria-label="نمایهٔ من" data-tip="${esc(T.user.name)}"><img src="${esc(T.user.avatar)}" alt="" width="34" height="34"></a>
			</div>
		</nav>
		<div class="tk-panel">
			<div class="tk-panel-in">
				<header class="tk-ph">
					<div class="tk-ph-t"><small data-kicker></small><h2 id="tkTitle" data-title></h2></div>
					<button type="button" class="tk-pin" aria-label="ثابت کردن منو" title="ثابت کردن یا جمع کردن منو ( [ )">${icon('pin', 17)}</button>
				</header>
				<label class="tk-find">${icon('search', 15)}<input type="search" placeholder="پیدا کردن بخش…" aria-label="پیدا کردن بخش" autocomplete="off"><kbd>Ctrl K</kbd></label>
				<div class="tk-pbody"><div class="tk-pcontent"></div></div>
				<footer class="tk-pf">
					<img src="${esc(T.user.avatar)}" alt="" width="36" height="36">
					<span><b>${esc(T.user.name)}</b><em class="tk-mode ${T.mode}">${T.mode === 'dev' ? icon('code', 12) : icon('edit', 12)}${modeName}</em></span>
					<a class="tk-pf-out" href="${esc(T.logout)}" aria-label="خروج از حساب" title="خروج">${icon('logout', 18)}</a>
				</footer>
			</div>
		</div>
		<span class="tk-sr" role="status" aria-live="polite"></span>`;
	const scrim = document.createElement('div');
	scrim.className = 'tk-scrim';
	document.body.prepend(scrim);
	document.body.prepend(side);
	const $ = (s) => side.querySelector(s);
	const content = $('.tk-pcontent'), find = $('.tk-find input');

	function itemHtml(it, s, q) {
		const on = cur.item && cur.item[1] === it[1];
		const label = q ? mark(it[0], q) : esc(it[0]);
		const ext = /^https?:/.test(it[1]) && !it[1].startsWith(T.admin) ? ' target="_blank" rel="noopener"' : '';
		return `<a class="tk-it${on ? ' is-on' : ''}" href="${esc(it[1])}"${on ? ' aria-current="page"' : ''}${ext}>
			<span class="tk-it-i">${icon(it[2], 18)}</span><span class="tk-it-t"><b>${label}</b><small>${esc(it[3])}${s ? ` · ${esc(s.label)}` : ''}</small></span>${it[4] ? `<em class="tk-badge" data-badge="${it[4]}" hidden></em>` : ''}</a>`;
	}
	function renderPanel(id, dir) {
		const s = T.sections.find((x) => x.id === id) || T.sections[0];
		shown = s.id;
		side.dataset.sec = s.id;
		side.classList.toggle('is-dev', !!s.dev);
		$('[data-title]').textContent = s.label;
		$('[data-kicker]').textContent = s.dev ? 'فقط برای توسعه‌دهنده' : s.hint;
		const q = find.value.trim();
		let body;
		if (q) {
			const hits = [];
			T.sections.forEach((x) => x.items.forEach((it) => { if (score(it[0] + ' ' + it[3], q) > 0) hits.push([it, x]); }));
			body = hits.length ? `<p class="tk-group">نتیجه در همهٔ بخش‌ها</p>${hits.map(([it, x]) => itemHtml(it, x, q)).join('')}` : `<p class="tk-none">چیزی با «${esc(q)}» پیدا نشد.<button type="button" data-k>جست‌وجو در مقاله‌ها با Ctrl+K</button></p>`;
		} else {
			body = (s.cta ? `<a class="tk-cta" href="${esc(s.cta[1])}">${icon('plus', 16)}<span>${esc(s.cta[0])}</span></a>` : '')
				+ (s.dev ? `<div class="tk-devnote">${icon('code', 15)}<span>ابزارهای فنی وردپرس. ویرایشگر محتوا این بخش را نمی‌بیند.</span></div>` : '')
				+ s.items.map((it) => itemHtml(it)).join('');
		}
		content.innerHTML = body;
		paintBadges();
		if (dir && !reduce && content.animate) content.animate([{ opacity: 0, transform: `translateY(${dir * 14}px)` }, { opacity: 1, transform: 'none' }], { duration: 230, easing: 'cubic-bezier(.22,1,.36,1)' });
		placeInd(!!dir);
		side.querySelectorAll('.tk-rb[data-sec]').forEach((b) => { b.classList.toggle('is-sel', b.dataset.sec === s.id); b.classList.toggle('is-here', b.dataset.sec === cur.sec.id); b.setAttribute('aria-current', b.dataset.sec === s.id ? 'true' : 'false'); });
		$('.tk-sr').textContent = 'بخش ' + s.label;
	}
	function placeInd(animate) {
		const b = side.querySelector(`.tk-rb[data-sec="${shown}"]`), ind = $('.tk-ind');
		if (!b || !ind) return;
		const y = b.parentNode.offsetTop, from = ind.dataset.y;
		ind.style.transform = `translateY(${y}px)`; ind.style.height = b.offsetHeight + 'px'; ind.dataset.y = y;
		if (animate && from != null && !reduce && ind.animate) ind.animate([{ transform: `translateY(${from}px)` }, { transform: `translateY(${y}px)` }], { duration: 260, easing: 'cubic-bezier(.45,0,.2,1)' });
	}

	/* ---------- pin, peek, drawer ---------- */
	const mob = matchMedia('(max-width: 960px)');
	const pinned = () => html.classList.contains('tk-pinned');
	let peekTimer = 0;
	const peek = (on) => { clearTimeout(peekTimer); html.classList.toggle('tk-peek', on && !pinned() && !mob.matches); };
	const later = () => { clearTimeout(peekTimer); peekTimer = setTimeout(() => { peek(false); if (!pinned()) renderPanel(cur.sec.id); }, 220); };
	function setPin(on) {
		html.classList.toggle('tk-pinned', on); store.set('tkPin', on ? '1' : '0'); peek(false);
		$('.tk-pin').innerHTML = icon(on ? 'pin' : 'pinoff', 17); $('.tk-pin').setAttribute('aria-pressed', String(on));
		window.dispatchEvent(new Event('resize'));
	}
	const drawer = (on) => { html.classList.toggle('tk-open', on); if (on) setTimeout(() => find.focus({ preventScroll: true }), 260); };
	function toggle() { if (mob.matches) drawer(!html.classList.contains('tk-open')); else setPin(!pinned()); }
	side.addEventListener('pointerenter', (e) => { if (e.pointerType !== 'touch' && !pinned()) peek(true); });
	side.addEventListener('pointerleave', (e) => { if (e.pointerType !== 'touch' && !pinned() && document.activeElement !== find) later(); });
	side.addEventListener('focusin', () => { if (!pinned()) peek(true); });
	side.addEventListener('focusout', (e) => { if (!pinned() && !side.contains(e.relatedTarget)) later(); });
	side.querySelectorAll('.tk-rb[data-sec]').forEach((b) => b.addEventListener('click', () => {
		const ids = T.sections.map((s) => s.id), dir = ids.indexOf(b.dataset.sec) > ids.indexOf(shown) ? 1 : -1;
		if (b.dataset.sec !== shown) { find.value = ''; renderPanel(b.dataset.sec, dir); }
		if (!pinned()) peek(true);
	}));
	$('.tk-rail-list').addEventListener('keydown', (e) => {
		const bs = [...side.querySelectorAll('.tk-rb[data-sec]')], i = bs.indexOf(document.activeElement);
		if (i < 0) return;
		const n = e.key === 'ArrowDown' ? i + 1 : e.key === 'ArrowUp' ? i - 1 : e.key === 'Home' ? 0 : e.key === 'End' ? bs.length - 1 : -2;
		if (n === -2) return;
		e.preventDefault(); bs[(n + bs.length) % bs.length].focus();
	});
	$('.tk-pin').addEventListener('click', () => setPin(!pinned()));
	scrim.addEventListener('click', () => drawer(false));
	find.addEventListener('input', () => renderPanel(shown));
	find.addEventListener('keydown', (e) => {
		if (e.key === 'Enter') { const a = content.querySelector('a.tk-it'); if (a) { e.preventDefault(); a.click(); } }
		if (e.key === 'Escape') { find.value = ''; renderPanel(shown); }
	});
	side.addEventListener('click', (e) => {
		if (e.target.closest('[data-k]')) { e.preventDefault(); palette(); return; }
		const a = e.target.closest('a.tk-it, a.tk-cta');
		// the panel's own screens change by #hash without a reload: close the drawer / peek, the page repaints itself
		if (a && a.getAttribute('href').split('#')[0] === location.href.split('#')[0]) { drawer(false); peek(false); }
	});
	// the toolbar button (see shell.php) and WordPress's own phone menu button
	document.addEventListener('click', (e) => {
		const t = e.target.closest('#wp-admin-bar-tk-toggle > a, #wp-admin-bar-menu-toggle > a');
		if (t) { e.preventDefault(); e.stopPropagation(); toggle(); }
	}, true);
	mob.addEventListener('change', () => { drawer(false); peek(false); });

	/* ---------- the panel screen follows the sidebar ---------- */
	function syncPanelHead() {
		const h = document.querySelector('#takht-panel .tp-brand h1'), p = document.querySelector('#takht-panel .tp-brand p');
		if (!h || !cur.item) return;
		h.textContent = cur.item[0];
		if (p) p.textContent = cur.sec.label + ' · ' + cur.item[3];
		document.title = cur.item[0] + ' ‹ ' + document.title.split(' ‹ ').slice(-1)[0];
	}
	window.addEventListener('hashchange', () => { cur = here(); renderPanel(cur.sec.id); setTimeout(syncPanelHead, 30); loadCounts(); });
	if (window.MutationObserver && document.getElementById('takht-panel')) {
		const mo = new MutationObserver(() => { if (document.querySelector('#takht-panel .tp-brand h1')) { syncPanelHead(); mo.disconnect(); } });
		mo.observe(document.getElementById('takht-panel'), { childList: true, subtree: true });
	}

	// a content editor who lands on a technical screen gets a short note and a way back
	const file = location.pathname.split('/').pop();
	if (T.mode === 'editor' && T.devPages.includes(file)) {
		const wrap = document.querySelector('#wpbody-content .wrap') || document.getElementById('wpbody-content');
		if (wrap) wrap.insertAdjacentHTML('afterbegin', `<div class="tk-devpage">${icon('code', 18)}<span><b>این صفحه از بخش فنی وردپرس است.</b> برای کار با محتوا لازم نیست چیزی را اینجا تغییر دهید.</span><a href="${esc(T.panel)}#dashboard">بازگشت به پیشخوان</a></div>`);
	}

	/* ============================================================
	   Ctrl+K: one box to go anywhere — sections, actions, articles, pages and categories.
	   (21st.dev "Command Palette" pattern from the catalogue: grouped results, matched letters marked, arrows / Enter / Esc.)
	   ============================================================ */
	const norm = (t) => String(t || '').toLowerCase().replace(/ي/g, 'ی').replace(/ك/g, 'ک').replace(/[ة]/g, 'ه').replace(/[‌ً-ٟ]/g, '').replace(/\s+/g, ' ').trim();
	function score(text, q) {
		const t = norm(text), n = norm(q);
		if (!n) return 1;
		if (t.startsWith(n)) return 100;
		if (t.includes(' ' + n)) return 80;
		if (t.includes(n)) return 60;
		// several words: every word must appear (in any order); no letter-by-letter matching, it found «روشن» in «فروشگاه»
		const words = n.split(' ').filter(Boolean);
		if (words.length > 1 && words.every((w) => t.includes(w))) return 40;
		return 0;
	}
	function mark(text, q) {
		const t = String(text), n = norm(q);
		if (!n) return esc(t);
		const at = norm(t).indexOf(n);
		if (at < 0 || norm(t).length !== t.length) return esc(t);
		return esc(t.slice(0, at)) + '<mark>' + esc(t.slice(at, at + n.length)) + '</mark>' + esc(t.slice(at + n.length));
	}
	const ACTIONS = [
		['مقالهٔ تازه', T.panel + '#write', 'plus', 'نوشتن و انتشار یک مقاله'],
		['دستهٔ تازه', T.panel + '#categories?new=1', 'tree', 'ساختن دسته یا زیردسته'],
		T.canPages ? ['برگهٔ تازه', T.admin + 'post-new.php?post_type=page', 'page', 'یک برگهٔ ثابت تازه'] : null,
		T.canMedia ? ['بارگذاری عکس', T.admin + 'media-new.php', 'upload', 'افزودن عکس به کتابخانهٔ رسانه'] : null,
		['سفارش‌های تازه', T.panel + '#orders', 'bag', 'درخواست‌های خرید فروشگاه'],
		['به‌روزرسانی ویدیوها از کانال', T.panel + '#videos', 'refresh', 'خواندن ویدیوهای تازهٔ یوتیوب'],
		['دیدن سایت', T.home, 'globe', 'صفحهٔ اول سایت در زبانهٔ تازه', 1],
		['باز و بسته کردن منو', 'tk:toggle', 'side', 'یا کلید [ روی صفحه‌کلید'],
		['خروج از حساب', T.logout, 'logout', 'پایان این نشست'],
	].filter(Boolean);
	let K = null;
	function palette() {
		if (!K) K = buildPalette();
		peek(false); drawer(false);
		K.open();
	}
	function buildPalette() {
		const box = document.createElement('div');
		box.className = 'tk-k';
		box.hidden = true;
		box.innerHTML = `<div class="tk-k-scrim"></div>
			<div class="tk-k-box" role="dialog" aria-modal="true" aria-label="جست‌وجو و فرمان‌ها">
				<label class="tk-k-in">${icon('search', 20)}<input type="text" role="combobox" aria-expanded="true" aria-controls="tkKList" aria-autocomplete="list" placeholder="کجا برویم؟ نام بخش، مقاله، برگه یا دسته…" autocomplete="off" spellcheck="false"><kbd>Esc</kbd></label>
				<div class="tk-k-list" id="tkKList" role="listbox" aria-label="نتیجه‌ها"></div>
				<footer class="tk-k-foot"><span><kbd>↑</kbd><kbd>↓</kbd> حرکت</span><span><kbd>Enter</kbd> رفتن</span><span><kbd>Esc</kbd> بستن</span><span class="tk-k-brand">${CUP}پنل تخت جمشید</span></footer>
			</div>`;
		document.body.appendChild(box);
		const input = box.querySelector('input'), list = box.querySelector('.tk-k-list');
		let rows = [], sel = 0, timer = 0, seq = 0, remote = [];
		const recent = () => { try { return JSON.parse(store.get('tkRecent') || '[]'); } catch (e) { return []; } };
		const remember = (r) => { const all = [r].concat(recent().filter((x) => x.href !== r.href)).slice(0, 5); store.set('tkRecent', JSON.stringify(all)); };
		function paint() {
			const q = input.value.trim();
			const nav = [];
			T.sections.forEach((s) => s.items.forEach((it) => nav.push({ label: it[0], hint: s.label + ' · ' + it[3], href: it[1], icon: it[2], s: score(it[0] + ' ' + it[3] + ' ' + s.label, q) })));
			const act = ACTIONS.map((a) => ({ label: a[0], hint: a[3], href: a[1], icon: a[2], blank: a[4], s: score(a[0] + ' ' + a[3], q) }));
			const groups = [];
			if (!q) {
				const rc = recent();
				if (rc.length) groups.push(['اخیر', rc.map((r) => Object.assign({ icon: 'clock' }, r))]);
				groups.push(['کارهای سریع', act.slice(0, 6)]);
				groups.push(['بخش‌ها', nav.slice(0, 8)]);
			} else {
				const a = act.filter((x) => x.s).sort((x, y) => y.s - x.s), n = nav.filter((x) => x.s).sort((x, y) => y.s - x.s);
				if (a.length) groups.push(['کارها', a.slice(0, 4)]);
				if (n.length) groups.push(['بخش‌ها', n.slice(0, 6)]);
				remote.forEach((g) => groups.push(g));
				if (!groups.length) groups.push(['', []]);
			}
			rows = [];
			list.innerHTML = groups.map(([g, items]) => (items.length ? `<p class="tk-k-g">${esc(g)}</p>` : (q ? `<p class="tk-k-none">${timer ? 'در حال جست‌وجو…' : `چیزی برای «${esc(q)}» پیدا نشد.`}</p>` : '')) + items.map((r) => {
				const i = rows.push(r) - 1;
				return `<a class="tk-k-row" role="option" id="tkK${i}" data-i="${i}" href="${esc(r.href.startsWith('tk:') ? '#' : r.href)}"${r.blank ? ' target="_blank" rel="noopener"' : ''}><span class="tk-k-ri">${icon(r.icon || 'doc', 18)}</span><span class="tk-k-rt"><b>${mark(r.label, q)}</b><small>${esc(r.hint || '')}</small></span>${icon('arrow', 16)}</a>`;
			}).join('')).join('');
			sel = Math.min(sel, Math.max(0, rows.length - 1));
			move(0);
		}
		function move(d) {
			if (!rows.length) return;
			sel = (sel + d + rows.length) % rows.length;
			list.querySelectorAll('.tk-k-row').forEach((el) => el.classList.toggle('is-sel', Number(el.dataset.i) === sel));
			const el = list.querySelector(`#tkK${sel}`);
			if (el) { el.scrollIntoView({ block: 'nearest' }); input.setAttribute('aria-activedescendant', el.id); }
		}
		function go(i, ev) {
			const r = rows[i];
			if (!r) return;
			remember({ label: r.label, hint: r.hint, href: r.href });
			if (r.href === 'tk:toggle') { if (ev) ev.preventDefault(); close(); toggle(); return; }
			if (r.blank) { window.open(r.href, '_blank', 'noopener'); close(); if (ev) ev.preventDefault(); return; }
			close();
			if (!ev) location.href = r.href;
		}
		function search() {
			const q = input.value.trim(), mine = ++seq;
			remote = [];
			clearTimeout(timer); timer = 0;
			if (q.length < 2) { paint(); return; }
			timer = setTimeout(async () => {
				const [found, cats] = await Promise.all([
					rest('wp/v2/search?' + new URLSearchParams({ search: q, per_page: 7, type: 'post', subtype: 'post,page', _fields: 'id,title,subtype' })).catch(() => []),
					rest('wp/v2/categories?' + new URLSearchParams({ search: q, per_page: 4, _fields: 'id,name,count' })).catch(() => []),
				]);
				timer = 0;
				if (mine !== seq) return;
				const posts = found.filter((f) => f.subtype === 'post').map((f) => ({ label: f.title || '(بی‌عنوان)', hint: 'مقاله · باز کردن در ویرایشگر', href: T.panel + '#write?id=' + f.id, icon: 'doc' }));
				const pages = found.filter((f) => f.subtype === 'page').map((f) => ({ label: f.title || '(بی‌عنوان)', hint: 'برگه', href: T.admin + 'post.php?post=' + f.id + '&action=edit', icon: 'page' }));
				remote = [];
				if (posts.length) remote.push(['مقاله‌ها', posts]);
				if (pages.length) remote.push(['برگه‌ها', pages]);
				if (cats.length) remote.push(['دسته‌ها', cats.map((c) => ({ label: c.name, hint: num(c.count) + ' مقاله · دیدن مقاله‌های این دسته', href: T.panel + '#articles?cat=' + c.id, icon: 'tree' }))]);
				paint();
			}, 220);
			paint();
		}
		let last = null;
		function open() { last = document.activeElement; box.hidden = false; html.classList.add('tk-k-on'); input.value = ''; remote = []; sel = 0; paint(); requestAnimationFrame(() => { box.classList.add('is-in'); input.focus(); }); }
		function close() { box.classList.remove('is-in'); html.classList.remove('tk-k-on'); setTimeout(() => { box.hidden = true; }, reduce ? 0 : 160); if (last && last.focus) last.focus({ preventScroll: true }); }
		input.addEventListener('input', () => { sel = 0; search(); });
		input.addEventListener('keydown', (e) => {
			if (e.key === 'ArrowDown') { e.preventDefault(); move(1); }
			else if (e.key === 'ArrowUp') { e.preventDefault(); move(-1); }
			else if (e.key === 'Enter') { e.preventDefault(); go(sel); }
			else if (e.key === 'Escape') { e.preventDefault(); close(); }
		});
		list.addEventListener('mousemove', (e) => { const r = e.target.closest('.tk-k-row'); if (r && Number(r.dataset.i) !== sel) { sel = Number(r.dataset.i); move(0); } });
		list.addEventListener('click', (e) => { const r = e.target.closest('.tk-k-row'); if (r) go(Number(r.dataset.i), e); });
		box.querySelector('.tk-k-scrim').addEventListener('click', close);
		return { open };
	}

	/* ---------- keyboard ---------- */
	const typing = (el) => el && (el.isContentEditable || /^(INPUT|TEXTAREA|SELECT)$/.test(el.tagName));
	document.addEventListener('keydown', (e) => {
		if (e.defaultPrevented) return; // the writing page uses Ctrl+K for links inside its editor
		if ((e.ctrlKey || e.metaKey) && !e.altKey && e.key.toLowerCase() === 'k' && !(document.activeElement && document.activeElement.isContentEditable)) { e.preventDefault(); palette(); return; }
		if (e.key === '[' && !e.ctrlKey && !e.metaKey && !typing(document.activeElement)) { e.preventDefault(); toggle(); return; }
		if (e.key === 'Escape') { if (html.classList.contains('tk-open')) drawer(false); else if (html.classList.contains('tk-peek')) peek(false); }
	});

	/* ---------- start ---------- */
	setPin(pinned());
	renderPanel(cur.sec.id);
	html.classList.add('tk-ready');
	loadCounts();
	if (document.fonts && document.fonts.ready) document.fonts.ready.then(() => placeInd(false));
	window.addEventListener('resize', () => placeInd(false));
})();
