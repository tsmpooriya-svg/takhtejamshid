/* پنل تخت جمشید — one screen, plain JavaScript, WordPress REST API only.
   2026-11-17: statistics, bulk actions, content quality, missing photos, visitor reports, broken links, home showcase,
   search & replace (server side in takht-panel/tools.php).
   2026-11-17 (later): grouped two-level navigation, styled confirm dialog, undo toast, and draft / archive (private) /
   trash / restore actions. "Delete" only ever moves to WordPress's trash; nothing is erased for good from the panel.
   Patterns after 21st.dev components (from their catalogue descriptions): "Segmented Tabs" (sliding highlight),
   "Icon Button Actions" (ellipsis row menu with a red delete item) and the destructive "Alert Dialog".
   2026-11-17 (later): «فروشگاه» group (orders, products, shop settings) from takht-panel/panel-shop.js via window.TAKHT_PANEL_EXT. */
(function () {
	'use strict';
	const C = window.TAKHT_PANEL, root = document.getElementById('takht-panel');
	if (!root) return;
	// A reply that arrives after the user moved to another tab is dropped, so a slow request can never repaint the wrong screen.
	let screen = 0;
	const api = (o) => { const mine = screen; return wp.apiFetch(o).then((r) => (mine === screen ? r : new Promise(() => {}))); };
	const apiAny = (o) => wp.apiFetch(o); // for actions whose result must arrive even if the tab changed

	/* ---------- helpers ---------- */
	const fa = (v) => String(v).replace(/\d/g, (d) => '۰۱۲۳۴۵۶۷۸۹'[d]);
	const num = (n) => fa(Number(n || 0).toLocaleString('en-US')).replace(/,/g, '٬');
	const esc = (s) => String(s == null ? '' : s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
	const plain = (html) => { const d = document.createElement('div'); d.innerHTML = html || ''; return d.textContent.trim(); };
	const jdate = (iso) => { try { return new Intl.DateTimeFormat('fa-IR-u-ca-persian', { year: 'numeric', month: 'long', day: 'numeric' }).format(new Date(iso)); } catch (e) { return iso; } };
	const jshort = (iso) => { try { return new Intl.DateTimeFormat('fa-IR-u-ca-persian', { month: 'short', day: 'numeric' }).format(new Date(iso)); } catch (e) { return iso; } };
	const jtime = (iso) => { try { return new Intl.DateTimeFormat('fa-IR-u-ca-persian', { month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' }).format(new Date(iso)); } catch (e) { return iso; } };
	const qs = (o) => Object.entries(o).filter(([, v]) => v !== '' && v != null).map(([k, v]) => k + '=' + encodeURIComponent(v)).join('&');
	const ICON = {
		home: '<path d="M4 11 12 4l8 7v8a1 1 0 0 1-1 1h-4v-6H9v6H5a1 1 0 0 1-1-1v-8Z"/>',
		doc: '<path d="M7 3h7l5 5v12a1 1 0 0 1-1 1H7a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1Z"/><path d="M14 3v5h5M9 13h6M9 17h6"/>',
		sort: '<path d="M4 6h16M7 12h10M10 18h4"/>',
		table: '<rect x="3.5" y="4.5" width="17" height="15" rx="2"/><path d="M3.5 9.5h17M3.5 14.5h17M9.5 9.5v10"/>',
		tree: '<rect x="9" y="3" width="6" height="5" rx="1"/><rect x="3" y="16" width="6" height="5" rx="1"/><rect x="15" y="16" width="6" height="5" rx="1"/><path d="M12 8v4M6 16v-4h12v4"/>',
		page: '<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 8h8M8 12h8M8 16h5"/>',
		link: '<path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1"/><path d="M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/>',
		unlink: '<path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1"/><path d="M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/><path d="M3 3l18 18"/>',
		gear: '<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3M4.9 4.9l2.1 2.1M17 17l2.1 2.1M19.1 4.9 17 7M7 17l-2.1 2.1"/>',
		ok: '<path d="m5 12 5 5 9-10"/>', warn: '<path d="M12 4 2.5 20h19L12 4Z"/><path d="M12 10v5M12 17.5v.5"/>',
		out: '<path d="M14 5h5v5M19 5l-8 8M11 6H6a1 1 0 0 0-1 1v11a1 1 0 0 0 1 1h11a1 1 0 0 0 1-1v-5"/>',
		edit: '<path d="M4 20h4L19 9l-4-4L4 16v4Z"/>', plus: '<path d="M12 5v14M5 12h14"/>', eye: '<path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6-10-6-10-6Z"/><circle cx="12" cy="12" r="2.5"/>',
		pin: '<path d="M9 3h6l-1 6 4 4H6l4-4-1-6ZM12 13v8"/>',
		chart: '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
		photo: '<rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="10" r="2"/><path d="m21 16-5-5-8 8"/>',
		flag: '<path d="M5 21V4M5 4h11l-2 4 2 4H5"/>',
		check: '<path d="M9 6h11M9 12h11M9 18h11"/><path d="m3 6 1.5 1.5L7 5M3 12l1.5 1.5L7 11M3 18l1.5 1.5L7 17"/>',
		star: '<path d="m12 3 2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9L12 3Z"/>',
		swap: '<path d="M4 8h13l-3-3M20 16H7l3 3"/>',
		alr: '<path d="M4 6h16M9 10h11M4 14h16M11 18h9"/>', alc: '<path d="M4 6h16M7 10h10M4 14h16M8 18h8"/>', all: '<path d="M4 6h16M4 10h11M4 14h16M4 18h9"/>',
		up: '<path d="m6 15 6-6 6 6"/>', down: '<path d="m6 9 6 6 6-6"/>', x: '<path d="M6 6l12 12M18 6 6 18"/>',
		upload: '<path d="M12 16V4M7 9l5-5 5 5M4 20h16"/>', refresh: '<path d="M20 11a8 8 0 1 0-2.3 5.7M20 4v7h-7"/>',
		search: '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
		dots: '<circle cx="5" cy="12" r="1.3"/><circle cx="12" cy="12" r="1.3"/><circle cx="19" cy="12" r="1.3"/>',
		trash: '<path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/>',
		archive: '<rect x="3" y="4" width="18" height="5" rx="1"/><path d="M5 9v10h14V9M10 13h4"/>',
		undo: '<path d="M9 14 4 9l5-5"/><path d="M4 9h11a5 5 0 0 1 0 10h-3"/>',
		draft: '<path d="M4 20h4L19 9l-4-4L4 16v4Z"/><path d="M14 6l4 4"/>',
		globe: '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/>',
		layers: '<path d="m12 3 9 5-9 5-9-5 9-5Z"/><path d="m3 13 9 5 9-5"/>',
		tool: '<path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18v3h3l6.3-6.3a4 4 0 0 0 5.4-5.4l-2.5 2.5-2.4-.6-.6-2.4 2.5-2.5Z"/>',
		bag: '<path d="M6 8h12l-1 12H7L6 8Z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/>',
		play: '<rect x="2.5" y="5" width="19" height="14" rx="3"/><path d="m10 9 5 3-5 3V9Z"/>',
		phone: '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2Z"/>',
		mail: '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
		chat: '<path d="M4 5h16v11H9l-5 4V5Z"/><path d="M8 9h8M8 12h5"/>',
		users: '<circle cx="9" cy="8" r="3.2"/><path d="M3 20a6 6 0 0 1 12 0"/><path d="M16 4.5a3 3 0 0 1 0 6M18 20a5 5 0 0 0-3-4.6"/>',
		code: '<path d="m8 8-4 4 4 4M16 8l4 4-4 4M13.5 5l-3 14"/>',
		sparkle: '<path d="M12 3v4M12 17v4M3 12h4M17 12h4M6 6l2.5 2.5M15.5 15.5 18 18M18 6l-2.5 2.5M8.5 15.5 6 18"/>',
	};
	const icon = (n, s) => `<svg viewBox="0 0 24 24" width="${s || 18}" height="${s || 18}" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${ICON[n]}</svg>`;
	const CUP = '<svg viewBox="0 0 32 32" width="34" height="34" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" aria-hidden="true"><path d="M10 7h12v3a6 6 0 0 1-12 0V7Z"/><path d="M10 8H7v2a3 3 0 0 0 3 3M22 8h3v2a3 3 0 0 1-3 3M16 16v4M12 24h8l-1-3h-6l-1 3Z"/></svg>';

	let toastTimer;
	/** Short message at the bottom. With `action` ({label, fn}) it shows a button too, e.g. «برگرداندن» after a delete. */
	function toast(msg, bad, action) {
		const t = root.querySelector('.tp-toast');
		t.innerHTML = `<span>${esc(msg)}</span>` + (action ? `<button type="button">${icon('undo', 16)}<span>${esc(action.label)}</span></button>` : '');
		t.className = 'tp-toast show' + (bad ? ' bad' : '') + (action ? ' has-action' : '');
		if (action) t.querySelector('button').addEventListener('click', () => { t.className = 'tp-toast'; action.fn(); }, { once: true });
		clearTimeout(toastTimer); toastTimer = setTimeout(() => (t.className = 'tp-toast'), action ? 8000 : bad ? 6000 : 3200);
	}
	/** Styled confirmation (after the 21st.dev destructive "Alert Dialog"). Resolves true / false. */
	function ask(title, text, opts) {
		opts = opts || {};
		return new Promise((resolve) => {
			const back = document.createElement('div');
			back.className = 'tp-modal-back';
			back.innerHTML = `<div class="tp-modal ${opts.danger ? 'danger' : ''}" role="alertdialog" aria-modal="true" aria-labelledby="tp-m-t" aria-describedby="tp-m-d">
				<span class="tp-modal-icon">${icon(opts.icon || (opts.danger ? 'trash' : 'warn'), 26)}</span>
				<h2 id="tp-m-t">${esc(title)}</h2><p id="tp-m-d">${esc(text || '')}</p>
				<div class="tp-modal-actions"><button type="button" class="tp-btn ${opts.danger ? 'danger' : 'gold'}" data-ok>${esc(opts.ok || 'تأیید')}</button><button type="button" class="tp-btn ghost" data-no>انصراف</button></div></div>`;
			root.appendChild(back);
			const prev = document.activeElement;
			const done = (v) => { back.classList.add('out'); setTimeout(() => back.remove(), 180); document.removeEventListener('keydown', key); if (prev && prev.focus) prev.focus(); resolve(v); };
			const key = (e) => { if (e.key === 'Escape') done(false); };
			document.addEventListener('keydown', key);
			back.addEventListener('click', (e) => { if (e.target === back) done(false); });
			back.querySelector('[data-ok]').addEventListener('click', () => done(true));
			back.querySelector('[data-no]').addEventListener('click', () => done(false));
			back.querySelector(opts.danger ? '[data-no]' : '[data-ok]').focus();
		});
	}

	/* ---------- one action menu for articles and pages (after the 21st.dev "Icon Button Actions" pattern) ---------- */
	const STATUS = { publish: ['منتشرشده', 'ok'], draft: ['پیش‌نویس', 'dim'], private: ['بایگانی‌شده', 'arch'], trash: ['در زباله‌دان', 'warn'], pending: ['در انتظار بازبینی', 'dim'] };
	// Pages the theme fills by itself (and the site's own pages): no trash/archive from the panel.
	const LOCKED_PAGES = ['archive', 'seasons', 'legends', 'gallery', 'about'];
	function postMenu(p, type) {
		const locked = type === 'pages' && (p.template || LOCKED_PAGES.includes(decodeURIComponent(p.slug || '')));
		if (p.status === 'trash') return `<button type="button" class="tp-btn ghost sm" data-act="restore" data-id="${p.id}" data-type="${type}">${icon('undo', 16)}<span>بازگردانی</span></button>`;
		const items = [
			p.status !== 'publish' ? ['publish', 'globe', 'انتشار'] : !locked ? ['draft', 'draft', 'برگرداندن به پیش‌نویس'] : null,
			!locked && p.status !== 'private' ? ['private', 'archive', 'بایگانی (پنهان از سایت)'] : null,
			p.status === 'private' ? ['publish', 'globe', 'خارج کردن از بایگانی'] : null,
			!locked ? ['trash', 'trash', 'انتقال به زباله‌دان', 'danger'] : null,
		].filter(Boolean);
		const title = esc((p.title && (p.title.raw != null ? p.title.raw : p.title)) || '');
		return `<span class="tp-menu"><button type="button" class="tp-icon" data-menu aria-haspopup="menu" aria-expanded="false" aria-label="کارهای بیشتر برای ${title}" title="کارهای بیشتر">${icon('dots')}</button>
			<span class="tp-menu-list" role="menu" hidden>${items.map(([a, i, l, d]) => `<button type="button" role="menuitem" class="${d || ''}" data-act="${a}" data-id="${p.id}" data-type="${type}">${icon(i, 16)}<span>${l}</span></button>`).join('')}
			${locked ? '<small>از برگه‌های اصلی سایت است و پیوندهای منو به آن وابسته‌اند؛ پیش‌نویس، بایگانی و حذف ندارد.</small>' : ''}</span></span>`;
	}
	/** Opens/closes menus and runs their actions. `after(id, act)` repaints the screen. */
	function wireMenus(box, after) {
		box.querySelectorAll('[data-menu]').forEach((b) => b.addEventListener('click', (e) => {
			e.stopPropagation();
			const list = b.nextElementSibling, open = list.hidden;
			closeMenus(); list.hidden = !open; b.setAttribute('aria-expanded', String(open));
			if (open) { const first = list.querySelector('button'); if (first) first.focus(); }
		}));
		box.querySelectorAll('[data-act]').forEach((b) => b.addEventListener('click', () => { closeMenus(); postAction(b, after); }));
	}
	function closeMenus() { root.querySelectorAll('.tp-menu-list').forEach((l) => { l.hidden = true; const t = l.previousElementSibling; if (t) t.setAttribute('aria-expanded', 'false'); }); }
	document.addEventListener('click', (e) => { if (!e.target.closest('.tp-menu')) closeMenus(); });
	document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeMenus(); });
	async function postAction(btn, after) {
		const id = Number(btn.dataset.id), act = btn.dataset.act, base = '/wp/v2/' + (btn.dataset.type === 'pages' ? 'pages' : 'posts') + '/' + id;
		const name = (btn.closest('[data-title]') && btn.closest('[data-title]').dataset.title) || 'این مورد';
		try {
			if (act === 'trash') {
				if (!(await ask('انتقال به زباله‌دان؟', `«${name}» از سایت برداشته و به زباله‌دان منتقل می‌شود. تا ۳۰ روز از «زباله‌دان» برمی‌گردد؛ بعد از آن وردپرس خودش پاکش می‌کند.`, { danger: true, ok: 'انتقال به زباله‌دان' }))) return;
				await apiAny({ path: base, method: 'DELETE' });
				toast('به زباله‌دان رفت.', false, { label: 'برگرداندن', fn: () => apiAny({ path: '/takht-panel/v1/restore/' + id, method: 'POST' }).then(() => { toast('برگردانده شد.'); after(id, 'restore'); }).catch(fail) });
			} else if (act === 'restore') {
				await apiAny({ path: '/takht-panel/v1/restore/' + id, method: 'POST' }); toast('از زباله‌دان برگشت.');
			} else if (act === 'private') {
				if (!(await ask('بایگانی شود؟', `«${name}» از سایت پنهان می‌شود ولی پاک نمی‌شود؛ فقط مدیران آن را می‌بینند و هر وقت بخواهید برمی‌گردد.`, { icon: 'archive', ok: 'بایگانی کن' }))) return;
				await apiAny({ path: base, method: 'POST', data: { status: 'private' } }); toast('بایگانی شد.');
			} else if (act === 'draft') {
				if (!(await ask('به پیش‌نویس برگردد؟', `«${name}» تا وقتی دوباره منتشرش کنید روی سایت دیده نمی‌شود.`, { icon: 'draft', ok: 'پیش‌نویس کن' }))) return;
				await apiAny({ path: base, method: 'POST', data: { status: 'draft' } }); toast('پیش‌نویس شد.');
			} else if (act === 'publish') {
				await apiAny({ path: base, method: 'POST', data: { status: 'publish' } }); toast('منتشر شد.');
			}
			loadOverview().catch(() => {});
			after(id, act);
		} catch (e) { fail(e); }
	}
	const fail = (e) => toast('انجام نشد: ' + ((e && e.message) || 'خطای ناشناخته'), true);
	const loading = (n) => '<div class="tp-skel" aria-busy="true" aria-label="در حال بارگذاری">' + '<i></i>'.repeat(n || 5) + '</div>';
	const empty = (title, text) => `<div class="tp-empty">${CUP}<b>${esc(title)}</b><span>${esc(text || '')}</span></div>`;
	async function busy(btn, fn) {
		btn.disabled = true; btn.classList.add('is-busy');
		try { return await fn(); } catch (e) { fail(e); } finally { btn.disabled = false; btn.classList.remove('is-busy'); }
	}
	const statusPill = (s) => { const x = STATUS[s] || [s, 'dim']; return `<em class="tp-pill ${x[1]}">${x[0]}</em>`; };
	// Articles open in the panel's own writing page; pages (and the fallback link) in WordPress's editor.
	const editUrl = (id) => `#write?id=${id}`;
	const wpEditUrl = (id) => `${esc(C.admin)}post.php?post=${id}&action=edit`;

	/* ---------- side sheet (2026-11-19): add / edit forms open beside the list instead of at the bottom of the page ----------
	   (21st.dev "Sheet" / "Edit Profile Sheet" pattern from the catalogue: header, form, footer actions; Esc and the dim
	   background close it.) */
	function sheet(o) {
		const back = document.createElement('div');
		back.className = 'tp-sheet';
		back.innerHTML = `<div class="tp-sheet-scrim"></div><form class="tp-sheet-box" role="dialog" aria-modal="true" aria-labelledby="tpSheetT" novalidate>
			<header class="tp-sheet-h"><span class="tp-sheet-i">${icon(o.icon || 'edit', 20)}</span><div><h2 id="tpSheetT">${esc(o.title)}</h2>${o.sub ? `<p>${esc(o.sub)}</p>` : ''}</div><button type="button" class="tp-icon" data-close aria-label="بستن">${icon('x')}</button></header>
			<div class="tp-sheet-b">${o.body}</div>
			<footer class="tp-sheet-f"><button class="tp-btn gold" type="submit">${icon(o.okIcon || 'ok', 16)}<span>${esc(o.ok || 'ذخیره')}</span></button><button class="tp-btn ghost" type="button" data-close>انصراف</button></footer></form>`;
		root.appendChild(back);
		const f = back.querySelector('form'), prev = document.activeElement;
		const close = () => { back.classList.remove('is-in'); document.removeEventListener('keydown', key); setTimeout(() => back.remove(), 260); if (prev && prev.focus) prev.focus({ preventScroll: true }); };
		const key = (e) => { if (e.key === 'Escape') { e.preventDefault(); close(); } };
		document.addEventListener('keydown', key);
		back.querySelectorAll('[data-close]').forEach((b) => b.addEventListener('click', close));
		back.querySelector('.tp-sheet-scrim').addEventListener('click', close);
		f.addEventListener('submit', (e) => {
			e.preventDefault();
			const bad = [...f.elements].find((el) => el.willValidate && !el.checkValidity());
			if (bad) { bad.focus(); toast(bad.title || bad.validationMessage, true); return; }
			busy(f.querySelector('[type=submit]'), async () => { if ((await o.onSubmit(f)) !== false) close(); });
		});
		requestAnimationFrame(() => { back.classList.add('is-in'); const first = f.querySelector('input:not([type=radio]),textarea,select'); if (first) first.focus(); });
		return { form: f, close };
	}
	// Persian → Latin suggestion for a category address ("جام باشگاه‌های آسیا" → "jam-bashgah-hai-asia"); always editable.
	const LAT = { 'ا': 'a', 'آ': 'a', 'أ': 'a', 'إ': 'e', 'ب': 'b', 'پ': 'p', 'ت': 't', 'ث': 's', 'ج': 'j', 'چ': 'ch', 'ح': 'h', 'خ': 'kh', 'د': 'd', 'ذ': 'z', 'ر': 'r', 'ز': 'z', 'ژ': 'zh', 'س': 's', 'ش': 'sh', 'ص': 's', 'ض': 'z', 'ط': 't', 'ظ': 'z', 'ع': '', 'غ': 'gh', 'ف': 'f', 'ق': 'gh', 'ک': 'k', 'ك': 'k', 'گ': 'g', 'ل': 'l', 'م': 'm', 'ن': 'n', 'و': 'v', 'ه': 'h', 'ة': 'h', 'ی': 'i', 'ي': 'i', 'ئ': 'i', 'ء': '', 'ؤ': 'o' };
	const slugify = (t) => String(t || '').toLowerCase().replace(/[۰-۹]/g, (d) => '۰۱۲۳۴۵۶۷۸۹'.indexOf(d)).replace(/[٠-٩]/g, (d) => '٠١٢٣٤٥٦٧٨٩'.indexOf(d))
		.split('').map((ch) => (ch in LAT ? LAT[ch] : ch)).join('').replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').replace(/-{2,}/g, '-').slice(0, 60);
	const openPalette = () => document.dispatchEvent(new KeyboardEvent('keydown', { key: 'k', ctrlKey: true, bubbles: true }));

	/* ---------- shared data ---------- */
	const S = { cats: [], tags: [], overview: null, counts: { reports: 0, links: 0 } };
	async function loadCats() {
		S.cats = await api({ path: '/wp/v2/categories?per_page=100&orderby=id&_fields=id,name,slug,parent,count,description' });
		return S.cats;
	}
	async function loadTags() {
		S.tags = await api({ path: '/wp/v2/tags?per_page=100&orderby=count&order=desc&_fields=id,name,count,link' });
		return S.tags;
	}
	const catById = (id) => S.cats.find((c) => c.id === id);
	// 2026-11-27 (employer): a second row of sub-categories. 2026-11-29 (owner): ANY depth — a sub-category can be added
	// under any category, as many levels as the admin wants (WordPress itself has no limit). 0 = main, 1 = sub, 2 = …
	const catDepth = (c) => { let d = 0, p = c; while (p && p.parent && d < 60) { p = catById(p.parent); d++; } return d; };
	const catPath = (id) => { const c = catById(id); if (!c) return '—'; const names = []; let p = c, n = 0; while (p && n < 60) { names.unshift(p.name); p = p.parent ? catById(p.parent) : null; n++; } return names.join(' › '); };
	// 2026-11-29 (owner): an article can sit in more than one category (e.g. its home + «تالار مشاهیر رسانه › … › بیژن رفیعی»).
	// The FIRST category stays the article's home (cards, breadcrumbs); the others are extra links. «آرشیو» is only kept
	// when it is the article's single category.
	const archiveId = () => (S.cats.find((c) => c.slug === 'archive') || {}).id || 0;
	const homeOf = (p) => (p.takht && p.takht.home && p.categories.includes(p.takht.home) ? p.takht.home : p.categories[0]);
	const ordered = (p) => { if (p && p.categories && p.categories.length > 1) { const h = homeOf(p); p.categories = [h, ...p.categories.filter((c) => c !== h)]; } return p; };
	const withHome = (home, cats) => { const a = archiveId(); const out = [...new Set([home, ...(cats || []).slice(1)])].filter((c) => c && (c !== a || c === home)); return out.length ? out : [a]; };
	const catUnderArchive = (c) => { let p = c; while (p) { if (p.slug === 'archive') return true; p = p.parent ? catById(p.parent) : null; } return false; };
	const LEVEL = ['اصلی', 'زیردسته', 'سطح ۳', 'سطح ۴', 'سطح ۵', 'سطح ۶', 'سطح ۷', 'سطح ۸', 'سطح ۹'];
	const levelName = (d) => LEVEL[d] || ('سطح ' + num(d + 1));
	function catOptions(selected, placeholder) {
		const mains = S.cats.filter((c) => !c.parent).sort((a, b) => (a.slug === 'archive') - (b.slug === 'archive'));
		let h = placeholder ? `<option value="">${esc(placeholder)}</option>` : '';
		const walk = (c, d) => {
			h += `<option value="${c.id}"${c.id === selected ? ' selected' : ''}>${d ? '&nbsp;&nbsp;&nbsp;'.repeat(d) + '↳ ' : ''}${esc(c.name)}</option>`;
			S.cats.filter((k) => k.parent === c.id).forEach((k) => walk(k, d + 1));
		};
		mains.forEach((m) => walk(m, 0));
		return h;
	}
	async function loadOverview() { S.overview = await apiAny({ path: '/takht-panel/v1/overview' }); paintBadges(); return S.overview; }
	async function loadCounts() { try { S.counts = await apiAny({ path: '/takht-panel/v1/counts' }); paintBadges(); } catch (e) { /* badges are optional */ } }
	function paintBadges() {
		const n = { review: S.overview ? S.overview.waiting : (S.counts.review || 0), reports: S.counts.reports, links: S.counts.links, orders: S.counts.orders || 0 };
		const set = (el, v) => { if (el) { el.textContent = num(v); el.hidden = !v; } };
		Object.keys(n).forEach((k) => set(root.querySelector(`[data-badge="${k}"]`), n[k]));
		set(root.querySelector('[data-gbadge="content"]'), n.review);
		set(root.querySelector('[data-gbadge="care"]'), n.reports + n.links);
		set(root.querySelector('[data-gbadge="shop"]'), n.orders);
	}

	/* ---------- shell ---------- */
	// Four groups instead of thirteen tabs in a row: the group row is always short, and the active group's sections
	// appear under it as a segmented control with a sliding highlight.
	const themeNow = () => { try { return localStorage.getItem('tkTheme') === 'ps' ? 'ps' : 'gold'; } catch (e) { return 'gold'; } };
	document.documentElement.classList.toggle('tk-th-ps', themeNow() === 'ps'); // also without the sidebar (?tk_classic=1)
	const GROUPS = [
		{ key: 'home', label: 'خانه', icon: 'home', hint: 'نمای کلی و آمار', items: [['dashboard', 'پیشخوان', 'home'], ['stats', 'آمار و فعالیت', 'chart']] },
		{ key: 'content', label: 'محتوا', icon: 'doc', hint: 'نوشتن، مقاله‌ها، صفحهٔ اول', items: [['write', 'نوشتن مقاله', 'edit'], ['articles', 'مقاله‌ها', 'doc'], ['review', 'بازبینی دسته‌ها', 'sort'], ['showcase', 'ویترین صفحهٔ اول', 'star'], ['videos', 'ویدیوها', 'play'], ['replace', 'جست‌وجو و جایگزینی', 'swap'], ['comments', 'نظرها', 'chat']] },
		{ key: 'shop', label: 'فروشگاه', icon: 'bag', hint: 'سفارش‌ها و محصولات', items: [['orders', 'سفارش‌ها', 'flag'], ['shop', 'محصولات', 'bag'], ['shopset', 'تنظیمات فروشگاه', 'gear']] },
		{ key: 'care', label: 'رسیدگی', icon: 'tool', hint: 'خرابی‌ها و گزارش‌ها', items: [['reports', 'گزارش‌های خوانندگان', 'flag'], ['links', 'لینک‌های شکسته', 'unlink'], ['photos', 'عکس‌های گم‌شده', 'photo'], ['quality', 'کیفیت محتوا', 'check']] },
		{ key: 'site', label: 'ساختار و تنظیمات', icon: 'layers', hint: 'دسته‌ها، برگه‌ها، تنظیمات', items: [['categories', 'دسته‌ها و برچسب‌ها', 'tree'], ['members', 'کاربران سایت', 'users'], ['pages', 'برگه‌ها', 'page'], ['settings', 'تنظیمات', 'gear']] },
	];
	const BADGED = { review: 1, reports: 1, links: 1, orders: 1, comments: 1 };
	const groupOf = (view) => GROUPS.find((g) => g.items.some(([k]) => k === view)) || GROUPS[0];
	root.innerHTML = `
		<header class="tp-head">
			<div class="tp-brand"><span class="tp-cup">${CUP}</span><div><h1>پنل تخت جمشید</h1><p>مدیریت آرشیو · ${esc(C.user)}</p></div></div>
			<div class="tp-head-actions">
				<span class="tp-theme" role="group" aria-label="رنگ پنل"><small>رنگ پنل</small>${[['gold', 'طلایی'], ['ps', 'خاکستری']].map(([k, l]) => `<button type="button" data-theme="${k}" aria-pressed="${themeNow() === k}"><i aria-hidden="true"></i>${l}</button>`).join('')}</span>
				<a class="tp-btn ghost" href="${esc(C.home)}" target="_blank" rel="noopener">${icon('out')}<span>دیدن سایت</span></a>
				<a class="tp-btn gold" href="#write">${icon('plus')}<span>مقالهٔ تازه</span></a>
			</div>
		</header>
		<nav class="tp-nav" aria-label="بخش‌های پنل">
			<div class="tp-groups" role="tablist">${GROUPS.map((g) => `<a href="#${g.items[0][0]}" data-group="${g.key}" role="tab">${icon(g.icon, 20)}<span><b>${g.label}</b><small>${g.hint}</small></span><em data-gbadge="${g.key}" hidden></em></a>`).join('')}</div>
			<div class="tp-sub"><i class="tp-sub-glow" aria-hidden="true"></i><div class="tp-sub-row"></div></div>
		</nav>
		<main class="tp-main" tabindex="-1"></main>
		<div class="tp-toast" role="status" aria-live="polite"></div>`;
	// panel colour (2026-11-27, employer): «طلایی» (the site's own) or «خاکستری» (Photoshop-like grey + #0B2631), per browser
	root.querySelectorAll('[data-theme]').forEach((b) => b.addEventListener('click', () => {
		const k = b.dataset.theme;
		try { localStorage.setItem('tkTheme', k); } catch (e) { /* private mode */ }
		document.documentElement.classList.toggle('tk-th-ps', k === 'ps');
		root.querySelectorAll('[data-theme]').forEach((x) => x.setAttribute('aria-pressed', String(x === b)));
	}));
	function paintNav(view) {
		const g = groupOf(view);
		root.querySelectorAll('.tp-groups a').forEach((a) => (a.dataset.group === g.key ? a.setAttribute('aria-selected', 'true') : a.removeAttribute('aria-selected')));
		const row = root.querySelector('.tp-sub-row');
		if (row.dataset.group !== g.key) {
			row.dataset.group = g.key;
			row.innerHTML = g.items.map(([k, l, i]) => `<a href="#${k}" data-tab="${k}">${icon(i, 16)}<span>${l}</span>${BADGED[k] ? `<em data-badge="${k}" hidden></em>` : ''}</a>`).join('');
			paintBadges();
		}
		row.querySelectorAll('a').forEach((a) => (a.dataset.tab === view ? a.setAttribute('aria-current', 'page') : a.removeAttribute('aria-current')));
		requestAnimationFrame(placeGlow);
	}
	// slide the highlight under the current section (21st.dev "Segmented Tabs" pattern); re-measured when fonts
	// finish loading and whenever the row changes size, so it never sits under the wrong item.
	function placeGlow() {
		const row = root.querySelector('.tp-sub-row'), cur = row && row.querySelector('[aria-current]'), glow = root.querySelector('.tp-sub-glow');
		if (!cur || !glow) { if (glow) glow.style.opacity = '0'; return; }
		const r = cur.getBoundingClientRect(), p = row.parentNode.getBoundingClientRect();
		glow.style.width = r.width + 'px'; glow.style.top = (r.top - p.top) + 'px'; glow.style.transform = `translateX(${r.left - p.left}px)`; glow.style.opacity = '1';
	}
	if (document.fonts && document.fonts.ready) document.fonts.ready.then(placeGlow);
	if (window.ResizeObserver) new ResizeObserver(placeGlow).observe(root.querySelector('.tp-sub-row'));
	window.addEventListener('resize', placeGlow);
	const main = root.querySelector('.tp-main');

	/* ---------- dashboard ---------- */
	async function dashboard() {
		main.innerHTML = loading(6);
		const [o, st] = await Promise.all([loadOverview(), api({ path: '/takht-panel/v1/stats' }).catch(() => null)]);
		const total = o.waiting + o.reviewed, pct = total ? Math.round((o.reviewed / total) * 100) : 100;
		const list = (rows, meta) => rows.length ? '<ol class="tp-list">' + rows.map((r) => `<li><a href="${editUrl(r.id)}">${esc(r.title)}</a><span>${meta(r)}</span></li>`).join('') + '</ol>' : empty('چیزی برای نمایش نیست');
		// 2026-12-01 (owner): «منتظر دسته‌بندی» and «نشانی شکسته» moved from the top row into «وضعیت فنی» (developer view)
		const devTodo = [
			o.waiting ? [`${num(o.waiting)} مقاله منتظر دسته‌بندی`, '#review', 'sort', 'در «بازبینی دسته‌ها» دستهٔ هر کدام را تعیین کنید.'] : null,
			S.counts.links ? [`${num(S.counts.links)} نشانی شکسته که بیش از یک بار دیده شده`, '#links', 'unlink', 'در «نشانی‌های شکسته» به صفحهٔ درست بفرستیدشان.'] : null,
		].filter(Boolean);
		const bad = o.checks.filter((c) => !c.ok).length + (C.mode === 'dev' ? devTodo.length : 0);
		const todo = [
			C.mode === 'dev' ? null : devTodo[0] || null,
			S.counts.reports ? [`${num(S.counts.reports)} گزارش تازهٔ بازدیدکننده`, '#reports', 'flag'] : null,
			C.mode === 'dev' ? null : devTodo[1] || null,
		].filter(Boolean);
		const h = new Date().getHours(), greet = h < 12 ? 'صبح بخیر' : h < 17 ? 'روز بخیر' : 'عصر بخیر';
		let today = ''; try { today = new Intl.DateTimeFormat('fa-IR-u-ca-persian', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }).format(new Date()); } catch (e) { /* old browser */ }
		const QUICK = [
			['نوشتن مقاله', '#write', 'edit', 'مقالهٔ تازه بنویسید'],
			['ویدیوها', '#videos', 'play', 'کانال یوتیوب و پیوند با مقاله‌ها'],
			['سفارش‌ها', '#orders', 'bag', S.counts.orders ? `${num(S.counts.orders)} سفارش تازه منتظر شماست` : 'درخواست‌های خرید فروشگاه', S.counts.orders],
			['گزارش خوانندگان', '#reports', 'flag', S.counts.reports ? `${num(S.counts.reports)} گزارش تازه` : 'غلط‌ها و پیشنهادهای خوانندگان', S.counts.reports],
			C.canTerms ? ['دستهٔ تازه', '#categories?new=1', 'tree', 'ساختن دسته یا زیردسته'] : null,
			C.canUpload ? ['کتابخانهٔ رسانه', C.admin + 'upload.php', 'photo', 'همهٔ عکس‌ها و فایل‌ها'] : null,
		].filter(Boolean);
		main.innerHTML = `
			<section class="tp-hello">
				<div class="tp-hello-t"><small>${esc(today)}</small><h2>${greet}، ${esc(C.user)}</h2>
					<p>${C.mode === 'dev' ? 'شما توسعه‌دهندهٔ سایت هستید؛ ابزارهای فنی در بخش «فنی» منوی کنار است.' : 'از منوی کنار یا کارت‌های زیر شروع کنید. هر چیزی را هم می‌توانید با جست‌وجو پیدا کنید.'}</p>
					<button type="button" class="tp-kbtn" data-open-k>${icon('search', 17)}<span>جست‌وجو در همه‌جا: بخش، مقاله، دسته…</span><kbd>Ctrl K</kbd></button></div>
				<div class="tp-quickgrid">${QUICK.map(([t, href, ic, d, n], i) => `<a class="tp-q" href="${esc(href)}" style="--i:${i}"><span class="tp-q-i">${icon(ic, 22)}</span><b>${esc(t)}</b><small>${esc(d)}</small>${n ? `<em>${num(n)}</em>` : ''}</a>`).join('')}</div>
			</section>
			${todo.length ? `<section class="tp-todo">${todo.map(([t, h, i]) => `<a href="${h}">${icon(i)}<span>${t}</span>${icon('out', 14)}</a>`).join('')}</section>` : ''}
			<section class="tp-stats">
				${[['published', 'مقالهٔ منتشرشده', '#articles?status=publish'], ['drafts', 'پیش‌نویس', '#articles?status=draft'], ['waiting', 'در انتظار دسته‌بندی', '#review'], ['archived', 'بایگانی‌شده', '#articles?status=private'], ['trashed', 'در زباله‌دان', '#articles?status=trash'], ['categories', 'دسته', '#categories'], ['tags', 'برچسب باشگاه', '#categories'], ['pages', 'برگه', '#pages']]
					.map(([k, l, h], i) => `<a class="tp-stat${k === 'waiting' && o.waiting ? ' hot' : ''}" href="${h}" style="--i:${i}"><b data-n="${Number(o[k]) || 0}">${num(o[k])}</b><span>${l}</span></a>`).join('')}
			</section>
			${st ? `<section class="tp-card tp-mini-chart"><div class="tp-card-head"><h2>بازدید ۳۰ روز اخیر</h2><a class="tp-btn ghost" href="#stats">${icon('chart')}<span>آمار کامل</span></a></div>
				<div class="tp-kpis"><div><b>${num(st.today)}</b><span>امروز</span></div><div><b>${num(st.week)}</b><span>۷ روز</span></div><div><b>${num(st.month)}</b><span>۳۰ روز</span></div></div>${chart(st.series, 120)}</section>` : ''}
			<section class="tp-card tp-progress">
				<div><h2>بازبینی دسته‌ها</h2><p>${o.waiting ? `${num(o.waiting)} مقاله هنوز در «آرشیو» است و دسته‌اش را شما باید تعیین کنید.` : 'همهٔ مقاله‌ها دسته دارند.'} تا امروز ${num(o.reviewed)} مقاله را در این پنل دسته‌بندی کرده‌اید.</p></div>
				<div class="tp-bar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="${pct}" aria-label="پیشرفت بازبینی"><i style="width:${pct}%"></i></div>
				<div class="tp-progress-foot"><strong>${fa(pct)}٪</strong>${o.waiting ? '<a class="tp-btn gold" href="#review">ادامهٔ بازبینی</a>' : ''}</div>
			</section>
			<div class="tp-grid2">
				<section class="tp-card"><h2>پربازدیدترین‌ها (از ابتدا)</h2>${list(o.top, (r) => num(r.hits) + ' بازدید')}</section>
				<section class="tp-card"><h2>آخرین ویرایش‌ها</h2>${list(o.recent, (r) => jdate(r.date))}</section>
			</div>
			${C.mode === 'dev' ? `<details class="tp-card tp-fold tp-devcard"><summary><h2>${icon('code', 18)} وضعیت فنی ${bad ? `<small class="tp-pill warn">${num(bad)} مورد نیاز به توجه</small>` : '<small class="tp-pill ok">همه‌چیز درست است</small>'}</h2><span class="tp-fold-hint">${icon('down', 18)}<span>نمایش</span></span></summary>
				${devTodo.length ? `<ul class="tp-checks tp-devtodo">${devTodo.map(([t, h, i, hint]) => `<li class="warn">${icon(i)}<span><a href="${h}">${t}</a><small>${hint}</small></span></li>`).join('')}</ul>` : ''}
				<ul class="tp-checks">${o.checks.map((c) => `<li class="${c.ok ? 'ok' : 'warn'}">${icon(c.ok ? 'ok' : 'warn')}<span>${esc(c.label)}${c.ok ? '' : `<small>${esc(c.hint)}</small>`}</span></li>`).join('')}</ul>
				<p class="tp-fine">وردپرس ${fa(o.versions.wp)} · PHP ${fa(o.versions.php)}</p>
			</details>
			<section class="tp-card tp-devcard"><h2>${icon('code', 18)} دسترسی سریع به وردپرس</h2><div class="tp-quick">
				${[['upload.php', 'کتابخانهٔ رسانه'], ['nav-menus.php', 'فهرست‌ها (منو)'], ['users.php', 'کاربران و رمزها'], ['update-core.php', 'به‌روزرسانی‌ها'], ['edit.php', 'فهرست کامل نوشته‌ها'], ['site-health.php', 'سلامت سایت']]
					.map(([u, l]) => `<a class="tp-btn ghost" href="${esc(C.admin + u)}">${l}</a>`).join('')}</div></section>` : ''}`;
		main.querySelectorAll('[data-open-k]').forEach((b) => b.addEventListener('click', openPalette));
		ticker();
	}
	// stat numbers count up once (the 21st.dev "Number Ticker" pattern)
	function ticker() {
		if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
		main.querySelectorAll('.tp-stat b[data-n]').forEach((el) => {
			const target = Number(el.dataset.n), t0 = performance.now();
			const step = (now) => { const p = Math.min(1, (now - t0) / 800); el.textContent = num(Math.round(target * (1 - Math.pow(1 - p, 3)))); if (p < 1 && el.isConnected) requestAnimationFrame(step); };
			requestAnimationFrame(step);
		});
	}
	/** Bar chart of daily views as inline SVG (right-to-left: newest day on the left end like a Persian timeline reads from right). */
	function chart(series, h) {
		const max = Math.max(1, ...series.map((d) => d.n)), w = 100 / series.length;
		const bars = series.map((d, i) => {
			const bh = Math.max(d.n ? 2 : 0.6, (d.n / max) * (h - 18));
			const x = 100 - (i + 1) * w;
			return `<g class="tp-barg"><rect x="${x + w * 0.14}%" y="${h - bh}" width="${w * 0.72}%" height="${bh}" rx="3"></rect><title>${jdate(d.day)}: ${num(d.n)} بازدید</title></g>`;
		}).join('');
		const ticks = [0, 7, 14, 21, 29].map((i) => `<span style="right:${(i + 0.5) * w}%">${jshort(series[i].day)}</span>`).join('');
		return `<div class="tp-chart"><svg viewBox="0 0 100 ${h}" preserveAspectRatio="none" width="100%" height="${h}" role="img" aria-label="نمودار بازدید روزانه">${bars}</svg><div class="tp-ticks">${ticks}</div></div>`;
	}

	/* ---------- statistics & activity ---------- */
	const ACT = {
		publish: ['انتشار', 'ok'], unpublish: ['برگشت به پیش‌نویس', 'dim'], trash: ['انتقال به زباله‌دان', 'warn'], edit: ['ویرایش متن یا عنوان', ''],
		archive: ['بایگانی', 'arch'], restore: ['بازگردانی از زباله‌دان', 'ok'], shop: ['فروشگاه', 'gold'], video: ['ویدیو', 'gold'],
		category: ['تغییر دسته', ''], redirect: ['ریدایرکت تازه', 'ok'], 'redirect-off': ['برداشتن ریدایرکت', 'dim'], photo: ['جایگزینی عکس', 'ok'],
		showcase: ['تغییر ویترین صفحهٔ اول', ''], replace: ['جست‌وجو و جایگزینی', 'warn'], 'report-done': ['گزارش رسیدگی شد', 'ok'],
		'report-reopen': ['گزارش دوباره باز شد', 'dim'], 'report-trash': ['گزارش به زباله‌دان', 'dim'], 'report-restore': ['بازگردانی گزارش', 'dim'],
	};
	async function stats() {
		main.innerHTML = loading(6);
		const st = await api({ path: '/takht-panel/v1/stats' });
		const rows = (list) => list.length ? '<ol class="tp-list">' + list.map((r) => `<li><a href="${esc(r.link)}" target="_blank" rel="noopener">${esc(r.title)}</a><span>${num(r.views)} بازدید</span></li>`).join('') + '</ol>' : empty('هنوز بازدیدی ثبت نشده', 'شمارش از امروز شروع شده است.');
		const maxCat = Math.max(1, ...st.cats.map((c) => c.n));
		main.innerHTML = `
			<section class="tp-card"><div class="tp-card-head"><h2>بازدید روزانه</h2><p class="tp-fine">${st.since ? `شمارش از ${jdate(st.since)}` : 'شمارش تازه شروع شده است'} · ربات‌ها، پیش‌نمایش‌ها و مدیرانِ واردشده شمرده نمی‌شوند. نه IP ذخیره می‌شود نه کوکی.</p></div>
				<div class="tp-kpis big"><div><b>${num(st.today)}</b><span>امروز</span></div><div><b>${num(st.week)}</b><span>۷ روز اخیر</span></div><div><b>${num(st.month)}</b><span>۳۰ روز اخیر</span></div></div>
				${chart(st.series, 180)}</section>
			<div class="tp-grid2">
				<section class="tp-card"><h2>پربازدیدترین‌های این هفته</h2>${rows(st.top7)}</section>
				<section class="tp-card"><h2>پربازدیدترین‌های این ماه</h2>${rows(st.top30)}</section>
			</div>
			<section class="tp-card"><h2>دسته‌های پرخواننده (۳۰ روز)</h2>${st.cats.length ? `<div class="tp-hbars">${st.cats.map((c) => `<a href="${esc(c.link)}" target="_blank" rel="noopener"><span>${esc(c.name)}</span><i style="--w:${(c.n / maxCat) * 100}%"></i><b>${num(c.n)}</b></a>`).join('')}</div>` : empty('هنوز داده‌ای نیست')}</section>
			<section class="tp-card"><h2>تاریخچهٔ تغییرات</h2><p class="tp-fine">هر کاری که کاربران سایت روی مقاله‌ها و برگه‌ها، ریدایرکت‌ها، ویترین و گزارش‌ها انجام می‌دهند اینجا ثبت می‌شود.</p>
				${st.log.length ? `<ul class="tp-log">${st.log.map((l) => { const a = ACT[l.action] || [l.action, '']; return `<li><time>${jtime(l.time)}</time><em class="tp-pill ${a[1]}">${esc(a[0])}</em><span>${l.object ? `<a href="${editUrl(l.object)}">${esc(l.detail)}</a>` : esc(l.detail)}</span><small>${esc(l.user)}</small></li>`; }).join('')}</ul>` : empty('هنوز تغییری ثبت نشده')}</section>`;
	}

	/* ---------- articles (with bulk actions) ---------- */
	const A = { page: 1, search: '', cat: '', status: 'publish,draft', orderby: 'modified' };
	const SEL = new Set();
	async function articles(params) {
		if (params.status) A.status = params.status;
		await Promise.all([S.cats.length ? null : loadCats(), S.tags.length ? null : loadTags()]);
		SEL.clear();
		main.innerHTML = `
			<form class="tp-filters" role="search">
				<label><span>جست‌وجو در عنوان و متن</span><input type="search" name="search" value="${esc(A.search)}" placeholder="مثلاً: حجازی"></label>
				<label><span>دسته</span><select name="cat">${catOptions(Number(A.cat) || 0, 'همهٔ دسته‌ها')}</select></label>
				<label><span>وضعیت</span><select name="status"><option value="publish,draft">منتشرشده و پیش‌نویس</option><option value="publish">منتشرشده</option><option value="draft">پیش‌نویس</option><option value="private">بایگانی‌شده</option><option value="trash">زباله‌دان</option></select></label>
				<label><span>ترتیب</span><select name="orderby"><option value="modified">آخرین ویرایش</option><option value="date">تاریخ انتشار</option><option value="title">عنوان</option></select></label>
				<button class="tp-btn gold" type="submit">${icon('search', 16)}<span>نمایش</span></button>
			</form>
			<form class="tp-bulkbar" hidden>
				<b class="tp-selcount"></b>
				<label><span>دسته</span><select name="bcat">${catOptions(0, 'بدون تغییر')}</select></label>
				<label><span>افزودن برچسب باشگاه</span><input name="btag" list="tp-taglist" placeholder="نام برچسب"><datalist id="tp-taglist">${S.tags.map((t) => `<option value="${esc(t.name)}">`).join('')}</datalist></label>
				<label><span>وضعیت</span><select name="bstatus"><option value="">بدون تغییر</option><option value="publish">منتشر شود</option><option value="draft">پیش‌نویس شود</option><option value="private">بایگانی شود</option></select></label>
				<label class="tp-check"><input type="checkbox" name="bshow"><span>افزودن به ویترین صفحهٔ اول</span></label>
				<div class="tp-row-actions"><button class="tp-btn gold" type="submit">${icon('ok', 16)}<span>اعمال روی انتخاب‌ها</span></button><button class="tp-btn ghost" type="button" data-clear>لغو انتخاب</button>
					<button class="tp-btn danger push" type="button" data-btrash>${icon('trash', 16)}<span>انتقال به زباله‌دان</span></button></div>
			</form>
			<div class="tp-result"></div>`;
		const f = main.querySelector('.tp-filters'); f.status.value = A.status; f.orderby.value = A.orderby;
		f.addEventListener('submit', (e) => { e.preventDefault(); Object.assign(A, { page: 1, search: f.search.value.trim(), cat: f.cat.value, status: f.status.value, orderby: f.orderby.value }); articleList().catch(fail); });
		const bar = main.querySelector('.tp-bulkbar');
		bar.querySelector('[data-clear]').addEventListener('click', () => { SEL.clear(); main.querySelectorAll('.tp-table input[type=checkbox]').forEach((c) => (c.checked = false)); paintSel(); });
		bar.addEventListener('submit', (e) => { e.preventDefault(); bulkApply(bar).catch(fail); });
		bar.querySelector('[data-btrash]').addEventListener('click', (e) => bulkTrash(e.currentTarget).catch(fail));
		await articleList();
	}
	async function bulkTrash(btn) {
		const ids = [...SEL]; if (!ids.length) return;
		if (!(await ask(`${num(ids.length)} مقاله به زباله‌دان برود؟`, 'از سایت برداشته می‌شوند و تا ۳۰ روز از «زباله‌دان» (فیلتر وضعیت) قابل بازگردانی‌اند.', { danger: true, ok: 'انتقال به زباله‌دان' }))) return;
		btn.disabled = true; let done = 0;
		try { for (const id of ids) { await apiAny({ path: '/wp/v2/posts/' + id, method: 'DELETE' }); done++; } }
		catch (e) { fail(e); }
		finally { btn.disabled = false; }
		const gone = ids.slice(0, done);
		toast(`${num(done)} مقاله به زباله‌دان رفت.`, false, { label: 'برگرداندن همه', fn: async () => { for (const id of gone) await apiAny({ path: '/takht-panel/v1/restore/' + id, method: 'POST' }); toast('برگردانده شدند.'); loadOverview(); articleList(); } });
		SEL.clear(); loadOverview(); articleList();
	}
	function paintSel() {
		const bar = main.querySelector('.tp-bulkbar'); if (!bar) return;
		bar.hidden = !SEL.size; bar.querySelector('.tp-selcount').textContent = num(SEL.size) + ' مقاله انتخاب شده';
	}
	async function articleList() {
		const box = main.querySelector('.tp-result'); box.innerHTML = loading(8);
		const res = await api({ path: '/wp/v2/posts?' + qs({ context: 'edit', per_page: 20, page: A.page, search: A.search, categories: A.cat, status: A.status, orderby: A.orderby, order: A.orderby === 'title' ? 'asc' : 'desc', _fields: 'id,title,status,categories,tags,date,modified,link,sticky,takht' }), parse: false });
		const total = Number(res.headers.get('X-WP-Total')), pages = Number(res.headers.get('X-WP-TotalPages')), rows = await res.json();
		rows.forEach(ordered); A.rows = rows;
		if (!rows.length) { box.innerHTML = empty('مقاله‌ای پیدا نشد', 'جست‌وجو یا فیلتر را عوض کنید.'); return; }
		box.innerHTML = `<p class="tp-count">${num(total)} مقاله · برای کار گروهی تیک بزنید</p>
			<div class="tp-table sel" role="table" aria-label="مقاله‌ها">
				<div class="tp-tr tp-th" role="row"><span role="columnheader"><input type="checkbox" data-all aria-label="انتخاب همهٔ این صفحه"></span><span role="columnheader">عنوان</span><span role="columnheader">دسته</span><span role="columnheader">وضعیت</span><span role="columnheader">بازدید</span><span role="columnheader">تاریخ انتشار</span><span role="columnheader">کارها</span></div>
				${rows.map(articleRow).join('')}
			</div>${pager(A.page, pages)}`;
		box.querySelectorAll('[data-go]').forEach((b) => b.addEventListener('click', () => { A.page = Number(b.dataset.go); articleList().catch(fail); main.focus(); window.scrollTo({ top: 0 }); }));
		box.querySelectorAll('[data-quick]').forEach((b) => b.addEventListener('click', () => quickEdit(rows.find((r) => r.id === Number(b.dataset.quick)), b.closest('.tp-tr'))));
		wireMenus(box, () => articleList().catch(fail));
		box.querySelectorAll('[data-pick]').forEach((c) => { c.checked = SEL.has(Number(c.value)); c.addEventListener('change', () => { c.checked ? SEL.add(Number(c.value)) : SEL.delete(Number(c.value)); paintSel(); }); });
		box.querySelector('[data-all]').addEventListener('change', (e) => { box.querySelectorAll('[data-pick]').forEach((c) => { c.checked = e.target.checked; c.checked ? SEL.add(Number(c.value)) : SEL.delete(Number(c.value)); }); paintSel(); });
		paintSel();
	}
	function articleRow(p) {
		const t = esc(p.title.raw || '(بدون عنوان)'), trash = p.status === 'trash';
		return `<div class="tp-tr${trash ? ' is-trash' : ''}" role="row" data-id="${p.id}" data-title="${t}">
			<span role="cell" class="tp-sel">${trash ? '' : `<input type="checkbox" data-pick value="${p.id}" aria-label="انتخاب ${t}">`}</span>
			<span role="cell" class="tp-title" data-label="عنوان">${p.sticky ? `<i class="tp-pin" title="سنجاق‌شده">${icon('pin', 14)}</i>` : ''}${trash ? `<b>${t}</b>` : `<a href="${editUrl(p.id)}">${t}</a>`}</span>
			<span role="cell" data-label="دسته">${esc(catPath(p.categories[0]))}${p.categories.length > 1 ? ` <small class="tp-pill dim" title="${esc(p.categories.slice(1).map(catPath).join('\n'))}">+${num(p.categories.length - 1)} دستهٔ دیگر</small>` : ''}</span>
			<span role="cell" data-label="وضعیت">${statusPill(p.status)}</span>
			<span role="cell" data-label="بازدید" class="tp-num">${num(p.takht.hits)}</span>
			<span role="cell" data-label="تاریخ انتشار" class="tp-dates">${jdate(p.date)}<small title="آخرین ویرایش">ویرایش: ${jdate(p.modified)}</small></span>
			<span role="cell" class="tp-actions">${trash ? postMenu(p, 'posts') : `<a class="tp-btn ghost sm" href="${editUrl(p.id)}" title="ویرایش متن، عکس‌ها و همه‌چیز">${icon('edit', 15)}<span>ویرایش</span></a><button type="button" class="tp-icon" data-quick="${p.id}" title="ویرایش سریع عنوان، دسته و وضعیت" aria-label="ویرایش سریع ${t}">${icon('sort')}</button>
				${p.status === 'publish' ? `<a class="tp-icon" href="${esc(p.link)}" target="_blank" rel="noopener" aria-label="دیدن ${t} در سایت" title="دیدن در سایت">${icon('eye')}</a>` : ''}${postMenu(p, 'posts')}`}</span>
		</div>`;
	}
	async function tagIdFor(name) {
		name = name.trim(); if (!name) return 0;
		const known = S.tags.find((t) => t.name === name); if (known) return known.id;
		const found = await apiAny({ path: '/wp/v2/tags?' + qs({ search: name, per_page: 20, _fields: 'id,name' }) });
		const exact = found.find((t) => t.name === name); if (exact) return exact.id;
		if (!(await ask('برچسب تازه ساخته شود؟', `برچسب «${name}» هنوز وجود ندارد.`, { icon: 'plus', ok: 'بساز' }))) return -1;
		const t = await apiAny({ path: '/wp/v2/tags', method: 'POST', data: { name } }); S.tags.push(t); return t.id;
	}
	async function bulkApply(bar) {
		const ids = [...SEL], cat = Number(bar.bcat.value), status = bar.bstatus.value, show = bar.bshow.checked;
		if (!ids.length) return;
		if (!cat && !bar.btag.value.trim() && !status && !show) return toast('چیزی برای اعمال انتخاب نکرده‌اید.', true);
		const tag = await tagIdFor(bar.btag.value); if (tag < 0) return;
		const what = [cat && `دسته: «${catPath(cat)}»`, tag && `برچسب: «${bar.btag.value.trim()}»`, status && (status === 'publish' ? 'انتشار' : 'پیش‌نویس'), show && 'افزودن به ویترین'].filter(Boolean).join('، ');
		if (!(await ask(`${num(ids.length)} مقاله تغییر کند؟`, what, { icon: 'ok', ok: 'اعمال کن' }))) return;
		const btn = bar.querySelector('[type=submit]'); const label = btn.textContent; btn.disabled = true;
		let done = 0;
		try {
			for (const id of ids) {
				const row = (A.rows || []).find((r) => r.id === id);
				const data = {};
				if (cat) { data.categories = withHome(cat, row ? row.categories : []); data.takht = { home: data.categories.length > 1 ? cat : 0 }; if (!row || row.categories[0] !== cat) data.takht.reviewed = true; }
				if (tag) data.tags = [...new Set([...(row ? row.tags : []), tag])];
				if (status) data.status = status;
				if (Object.keys(data).length) await apiAny({ path: '/wp/v2/posts/' + id, method: 'POST', data });
				done++; btn.textContent = `${num(done)} از ${num(ids.length)}…`;
			}
			if (show) {
				const sc = await apiAny({ path: '/takht-panel/v1/showcase' });
				const picks = [...new Set([...sc.picks.map((p) => p.id), ...ids])].slice(0, 8);
				await apiAny({ path: '/takht-panel/v1/showcase', method: 'POST', data: { featured: sc.featured ? sc.featured.id : 0, picks } });
			}
			toast(`${num(done)} مقاله به‌روز شد.`); SEL.clear(); loadOverview(); articleList();
		} catch (e) { fail(e); toast(`${num(done)} مقاله انجام شد، بقیه نه: ${e.message || ''}`, true); }
		finally { btn.disabled = false; btn.textContent = label; }
	}
	function pager(page, pages) {
		if (pages < 2) return '';
		return `<nav class="tp-pager" aria-label="صفحه‌ها"><button class="tp-btn ghost" data-go="${page - 1}" ${page <= 1 ? 'disabled' : ''}>قبلی</button><span>صفحهٔ ${fa(page)} از ${fa(pages)}</span><button class="tp-btn ghost" data-go="${page + 1}" ${page >= pages ? 'disabled' : ''}>بعدی</button></nav>`;
	}
	function quickEdit(p, row) {
		const open = main.querySelector('.tp-quick-edit'); if (open) open.remove();
		const el = document.createElement('form'); el.className = 'tp-quick-edit';
		el.innerHTML = `
			<label class="wide"><span>عنوان</span><input name="title" required value="${esc(p.title.raw)}"></label>
			<label><span>دسته</span><select name="cat">${catOptions(p.categories[0])}</select></label>
			<label><span>وضعیت</span><select name="status"><option value="publish">منتشرشده</option><option value="draft">پیش‌نویس</option><option value="private">بایگانی‌شده (پنهان از سایت)</option></select></label>
			<label class="tp-check"><input type="checkbox" name="sticky" ${p.sticky ? 'checked' : ''}><span>سنجاق (بعد از ویترین، اول «تازه‌های آرشیو»)</span></label>
			<div class="tp-row-actions"><button class="tp-btn gold" type="submit">ذخیره</button><button class="tp-btn ghost" type="button" data-cancel>انصراف</button>
			<a class="tp-btn ghost" href="${editUrl(p.id)}">${icon('edit', 15)}<span>باز کردن در صفحهٔ نوشتن</span></a></div>`;
		el.status.value = p.status; row.after(el); el.title.focus();
		el.querySelector('[data-cancel]').addEventListener('click', () => el.remove());
		el.addEventListener('submit', (e) => {
			e.preventDefault();
			const cat = Number(el.cat.value), data = { title: el.title.value, status: el.status.value, sticky: el.sticky.checked, categories: withHome(cat, p.categories) };
			data.takht = { home: data.categories.length > 1 ? cat : 0 };
			if (cat !== p.categories[0]) data.takht.reviewed = true;
			busy(el.querySelector('[type=submit]'), async () => { await api({ path: '/wp/v2/posts/' + p.id, method: 'POST', data }); toast('ذخیره شد.'); loadCats(); articleList(); });
		});
	}

	/* ---------- category review ---------- */
	const R = { page: 1, search: '' };
	async function review() {
		main.innerHTML = loading(6);
		const [o] = await Promise.all([S.overview || loadOverview(), loadCats()]);
		if (!o.archive_id) { main.innerHTML = empty('دستهٔ «آرشیو» پیدا نشد', 'اول فایل مقاله‌ها را درون‌ریزی کنید.'); return; }
		main.innerHTML = `
			<section class="tp-card tp-review-head">
				<div><h2>بازبینی دسته‌ها</h2><p>این مقاله‌ها از روی عنوانشان قابل دسته‌بندی نبودند. برای هر کدام دسته را انتخاب کنید؛ هر چه را دست نزنید در «آرشیو» می‌ماند. هیچ دسته‌ای از پیش انتخاب نشده است.</p></div>
				<div class="tp-bulk"><label><span>جست‌وجو</span><input type="search" name="rs" value="${esc(R.search)}" placeholder="نام یا کلمه‌ای از عنوان"></label>
				<label><span>دسته برای موارد تیک‌خورده</span><select name="bulk">${catOptions(0, 'انتخاب دسته…')}</select></label>
				<button class="tp-btn gold" type="button" data-bulk>ثبت برای تیک‌خورده‌ها</button>
				<button class="tp-btn ghost" type="button" data-export>خروجی انتخاب‌های من (CSV)</button></div>
			</section><div class="tp-result"></div>`;
		const s = main.querySelector('[name=rs]'); let t;
		s.addEventListener('input', () => { clearTimeout(t); t = setTimeout(() => { R.search = s.value.trim(); R.page = 1; reviewList().catch(fail); }, 350); });
		main.querySelector('[data-bulk]').addEventListener('click', (e) => {
			const cat = Number(main.querySelector('[name=bulk]').value), ids = [...main.querySelectorAll('.tp-rcard input[type=checkbox]:checked')].map((c) => Number(c.value));
			if (!cat) return toast('اول دسته را انتخاب کنید.', true);
			if (!ids.length) return toast('هیچ مقاله‌ای تیک نخورده است.', true);
			busy(e.currentTarget, async () => { for (const id of ids) await assign(id, cat); toast(`${num(ids.length)} مقاله در «${catPath(cat)}» ثبت شد.`); await loadOverview(); reviewList(); });
		});
		main.querySelector('[data-export]').addEventListener('click', (e) => busy(e.currentTarget, exportReviewed));
		await reviewList();
	}
	const assign = (id, cat) => api({ path: '/wp/v2/posts/' + id, method: 'POST', data: { categories: [cat], takht: { reviewed: true } } });
	async function reviewList() {
		const box = main.querySelector('.tp-result'); box.innerHTML = loading(6);
		const res = await api({ path: '/wp/v2/posts?' + qs({ context: 'edit', per_page: 12, page: R.page, search: R.search, categories: S.overview.archive_id, status: 'publish,draft', orderby: 'title', order: 'asc', _fields: 'id,title,status,date,link,excerpt,takht' }), parse: false });
		const total = Number(res.headers.get('X-WP-Total')), pages = Number(res.headers.get('X-WP-TotalPages')), rows = await res.json();
		if (!rows.length) { box.innerHTML = R.search ? empty('موردی با این جست‌وجو نیست') : empty('بازبینی تمام شد', 'هیچ مقاله‌ای در «آرشیو» منتظر دسته نیست.'); return; }
		box.innerHTML = `<p class="tp-count">${num(total)} مقاله در انتظار</p><div class="tp-rcards">${rows.map((p, i) => `
			<article class="tp-rcard" data-id="${p.id}" style="--i:${i}">
				<label class="tp-tick"><input type="checkbox" value="${p.id}" aria-label="انتخاب ${esc(p.title.raw)}"></label>
				<div class="tp-rbody"><h3>${esc(p.title.raw)}</h3>
					<p class="tp-meta">${fa(new Date(p.date).getFullYear())} میلادی · ${num(p.takht.hits)} بازدید${p.status === 'draft' ? ' · پیش‌نویس' : ''} · <a href="${esc(p.link)}" target="_blank" rel="noopener">باز کردن مقاله</a></p>
					<p class="tp-excerpt">${esc(plain(p.excerpt.rendered).slice(0, 220))}</p></div>
				<div class="tp-rpick"><label><span>دسته</span><select>${catOptions(0, 'انتخاب دسته…')}</select></label><button type="button" class="tp-btn gold" data-save>ثبت</button></div>
			</article>`).join('')}</div>${pager(R.page, pages)}`;
		box.querySelectorAll('[data-go]').forEach((b) => b.addEventListener('click', () => { R.page = Number(b.dataset.go); reviewList().catch(fail); window.scrollTo({ top: 0 }); }));
		box.querySelectorAll('[data-save]').forEach((b) => b.addEventListener('click', () => {
			const card = b.closest('.tp-rcard'), cat = Number(card.querySelector('select').value);
			if (!cat) return toast('اول دسته را انتخاب کنید.', true);
			if (cat === S.overview.archive_id) return toast('این مقاله همین حالا در «آرشیو» است.', true);
			busy(b, async () => {
				await assign(Number(card.dataset.id), cat); card.classList.add('gone'); toast(`در «${catPath(cat)}» ثبت شد.`);
				await loadOverview(); setTimeout(() => { card.remove(); if (!box.querySelector('.tp-rcard')) reviewList(); else box.querySelector('.tp-count').textContent = num(S.overview.waiting) + ' مقاله در انتظار'; }, 320);
			});
		}));
	}
	async function exportReviewed() {
		const rows = await api({ path: '/takht-panel/v1/reviewed' });
		if (!rows.length) return toast('هنوز چیزی در این پنل دسته‌بندی نکرده‌اید.', true);
		const q = (v) => '"' + String(v).replace(/"/g, '""') + '"';
		const csv = '﻿joomla_id,title,main_slug,sub_slug,reviewed\r\n' + rows.map((r) => [r.joomla_id, q(r.title), r.main_slug, r.sub_slug, r.reviewed].join(',')).join('\r\n') + '\r\n';
		const a = document.createElement('a'); a.href = URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8' })); a.download = 'takht-reviewed-categories.csv'; a.click(); URL.revokeObjectURL(a.href);
		toast(`${num(rows.length)} ردیف در فایل CSV ذخیره شد.`);
	}

	/* ---------- content quality ---------- */
	const Q = { list: 'noimg' };
	async function quality(params) {
		if (params.list) Q.list = params.list;
		main.innerHTML = loading(6);
		const d = await api({ path: '/takht-panel/v1/quality' + (params.fresh ? '?fresh=1' : '') });
		const LISTS = [['noimg', 'بی‌عکس', 'مقاله‌های منتشرشده‌ای که هیچ عکس سالمی ندارند؛ در فهرست‌ها کارت بی‌تصویر نشان داده می‌شوند.'], ['short', 'متن خیلی کوتاه', 'کمتر از ۴۰۰ حرف متن؛ شاید ناقص منتقل شده‌اند یا فقط یک عکس‌اند.'], ['dups', 'عنوان تکراری', 'مقاله‌هایی با عنوان یکسان (بدون توجه به فاصله و نشانه‌ها). شاید یکی تکراری است، یا عنوان‌ها باید متمایز شوند.'], ['drafts', 'پیش‌نویس‌ها', 'مقاله‌هایی که منتشر نشده‌اند.']];
		const cur = LISTS.find((l) => l[0] === Q.list) || LISTS[0];
		const row = (r) => `<li data-title="${esc(r.title)}"><a href="${editUrl(r.id)}">${esc(r.title || '(بدون عنوان)')}</a><span>${Q.list === 'short' ? num(r.len) + ' حرف' : jdate(r.date)} · ${statusPill(r.status)}</span>
			<span class="tp-actions"><a class="tp-btn ghost sm" href="${editUrl(r.id)}">${icon('edit', 15)}<span>ویرایش</span></a>${r.status === 'publish' ? `<a class="tp-icon" href="${esc(r.link)}" target="_blank" rel="noopener" aria-label="دیدن در سایت" title="دیدن در سایت">${icon('eye')}</a>` : ''}${postMenu(r, 'posts')}</span></li>`;
		const body = Q.list === 'dups'
			? (d.dups.length ? d.dups.map((g) => `<div class="tp-group"><h3>${esc(g[0].title)} <small class="tp-pill dim">${num(g.length)} مقاله</small></h3><ul class="tp-rows">${g.map(row).join('')}</ul></div>`).join('') : empty('عنوان تکراری پیدا نشد'))
			: (d[Q.list].length ? `<ul class="tp-rows">${d[Q.list].map(row).join('')}</ul>${d.counts[Q.list] > d[Q.list].length ? `<p class="tp-fine">${num(d[Q.list].length)} مورد اول از ${num(d.counts[Q.list])} نمایش داده شده است.</p>` : ''}` : empty('موردی نیست', 'این بخش تمیز است.'));
		main.innerHTML = `
			<section class="tp-card"><div class="tp-card-head"><h2>بازبینی کیفیت محتوا</h2><button class="tp-btn ghost" type="button" data-fresh>${icon('refresh')}<span>بررسی دوباره</span></button></div>
				<p>${num(d.counts.all)} مقاله بررسی شد · ${jtime(d.scanned)}. روی هر بخش بزنید تا فهرستش را ببینید؛ چیزی خودکار عوض نمی‌شود.</p>
				<div class="tp-seg">${LISTS.map(([k, l]) => `<a href="#quality?list=${k}" class="${k === Q.list ? 'on' : ''}"><b>${num(d.counts[k])}</b><span>${l}</span></a>`).join('')}</div></section>
			<section class="tp-card"><h2>${cur[1]}</h2><p class="tp-fine">${cur[2]}</p>${body}</section>`;
		main.querySelector('[data-fresh]').addEventListener('click', () => quality({ fresh: 1 }).catch(fail));
		wireMenus(main, () => quality({ fresh: 1 }).catch(fail));
	}

	/* ---------- missing photos ---------- */
	const P = { page: 1, q: '' };
	async function photos(params) {
		main.innerHTML = loading(6);
		const d = await api({ path: '/takht-panel/v1/photos' + (params.fresh ? '?fresh=1' : '') });
		main.innerHTML = `
			<section class="tp-card"><div class="tp-card-head"><h2>عکس‌های گم‌شده</h2><button class="tp-btn ghost" type="button" data-fresh>${icon('refresh')}<span>بررسی دوباره</span></button></div>
				<div class="tp-kpis"><div class="warn"><b>${num(d.images)}</b><span>عکس پیدا نشد</span></div><div><b>${num(d.posts.length)}</b><span>مقاله</span></div><div><b>${num(d.checked)}</b><span>عکس بررسی‌شده</span></div></div>
				<p class="tp-fine">فایل این عکس‌ها روی سرور نیست (بیشترشان در سایت قدیم هم گم بودند). اگر عکس را پیدا کردید، همین‌جا بارگذاری کنید تا جای آن در مقاله بنشیند. در صفحهٔ مقاله، به‌جای عکس گم‌شده کادر «این عکس را دارید؟» دیده می‌شود. آخرین بررسی: ${jtime(d.scanned)}</p>
				${d.posts.length ? `<label class="tp-search"><span>جست‌وجو در عنوان مقاله یا نام فایل</span><input type="search" name="pq" value="${esc(P.q)}" placeholder="مثلاً: پروین"></label>` : ''}</section>
			<div class="tp-result"></div>`;
		main.querySelector('[data-fresh]').addEventListener('click', () => photos({ fresh: 1 }).catch(fail));
		const s = main.querySelector('[name=pq]'); let t;
		if (s) s.addEventListener('input', () => { clearTimeout(t); t = setTimeout(() => { P.q = s.value.trim(); P.page = 1; photoList(d); }, 250); });
		photoList(d);
	}
	function photoList(d) {
		const box = main.querySelector('.tp-result');
		const q = P.q.toLowerCase();
		const list = q ? d.posts.filter((p) => p.title.toLowerCase().includes(q) || p.images.some((i) => i.src.toLowerCase().includes(q))) : d.posts;
		if (!list.length) { box.innerHTML = d.posts.length ? empty('موردی با این جست‌وجو نیست') : empty('همهٔ عکس‌ها سر جایشان هستند', 'هیچ عکس گم‌شده‌ای پیدا نشد.'); return; }
		const per = 15, pages = Math.ceil(list.length / per); P.page = Math.min(P.page, pages);
		const part = list.slice((P.page - 1) * per, P.page * per);
		box.innerHTML = `<div class="tp-rcards">${part.map((p, i) => `
			<article class="tp-pcard" style="--i:${i}" data-post="${p.id}">
				<header><h3><a href="${editUrl(p.id)}">${esc(p.title)}</a></h3><span>${statusPill(p.status)} <a class="tp-icon" href="${esc(p.link)}" target="_blank" rel="noopener" aria-label="دیدن مقاله">${icon('eye')}</a></span></header>
				<ul>${p.images.map((im, k) => `<li data-k="${k}"><span class="tp-ph">${icon('photo', 22)}</span><div><code dir="ltr">${esc(im.src)}</code>${im.alt ? `<small>${esc(im.alt)}</small>` : ''}</div>
					${C.canUpload ? `<label class="tp-btn ghost tp-upload">${icon('upload')}<span>بارگذاری جایگزین</span><input type="file" accept="image/*" hidden></label>` : ''}</li>`).join('')}</ul>
			</article>`).join('')}</div>${pager(P.page, pages)}`;
		box.querySelectorAll('[data-go]').forEach((b) => b.addEventListener('click', () => { P.page = Number(b.dataset.go); photoList(d); window.scrollTo({ top: 0 }); }));
		box.querySelectorAll('.tp-upload input').forEach((inp) => inp.addEventListener('change', () => {
			const file = inp.files[0]; if (!file) return;
			const li = inp.closest('li'), card = inp.closest('.tp-pcard'), post = d.posts.find((p) => p.id === Number(card.dataset.post)), im = post.images[Number(li.dataset.k)];
			const lab = inp.closest('label'); lab.classList.add('is-busy');
			(async () => {
				const fd = new FormData(); fd.append('file', file, file.name); if (im.alt) fd.append('alt_text', im.alt); fd.append('post', String(post.id));
				const media = await apiAny({ path: '/wp/v2/media', method: 'POST', body: fd });
				const r = await apiAny({ path: '/takht-panel/v1/photos/replace', method: 'POST', data: { post: post.id, raw: im.raw, media: media.id } });
				post.images.splice(Number(li.dataset.k), 1); d.images--;
				if (!post.images.length) d.posts.splice(d.posts.indexOf(post), 1);
				li.innerHTML = `<span class="tp-ph ok"><img src="${esc(r.url)}" alt=""></span><div><b>عکس جایگزین شد.</b><small dir="ltr">${esc(r.url)}</small></div>`;
				toast('عکس در مقاله جایگزین شد.');
			})().catch(fail).finally(() => lab.classList.remove('is-busy'));
		}));
	}

	/* ---------- visitor reports ---------- */
	const RP = { status: 'pending', page: 1 };
	async function reports(params) {
		if (params.status) { RP.status = params.status; RP.page = 1; }
		main.innerHTML = loading(5);
		const d = await api({ path: '/takht-panel/v1/reports?' + qs({ status: RP.status, page: RP.page }) });
		if (d.missing) { main.innerHTML = empty('بخش گزارش‌ها نصب نیست', 'فایل takht-reports.php باید در mu-plugins باشد.'); return; }
		S.counts.reports = d.counts.pending; paintBadges();
		const VIEWS_ = [['pending', 'تازه'], ['private', 'رسیدگی‌شده'], ['trash', 'زباله‌دان']];
		const acts = { pending: [['done', 'رسیدگی شد', 'gold'], ['trash', 'زباله‌دان', 'ghost']], private: [['reopen', 'برگرداندن به تازه‌ها', 'ghost']], trash: [['restore', 'بازگردانی', 'ghost']] }[RP.status];
		main.innerHTML = `
			<section class="tp-card"><h2>گزارش‌های بازدیدکنندگان</h2><p>خوانندگان از پایین هر مقاله اشتباهی را گزارش می‌کنند یا می‌گویند عکس گم‌شده‌ای را دارند. گزارش‌ها روی سایت نمایش داده نمی‌شوند و مقاله‌ای را خودبه‌خود تغییر نمی‌دهند. IP فرستنده ذخیره نمی‌شود.</p>
				<div class="tp-seg">${VIEWS_.map(([k, l]) => `<a href="#reports?status=${k}" class="${k === RP.status ? 'on' : ''}"><b>${num(d.counts[k])}</b><span>${l}</span></a>`).join('')}</div></section>
			<div class="tp-result">${d.rows.length ? `<div class="tp-rcards">${d.rows.map((r, i) => `
				<article class="tp-report" style="--i:${i}" data-id="${r.id}">
					<header><em class="tp-pill ${r.kind === 'photo' ? 'gold' : 'warn'}">${esc(r.kindL)}</em><time>${jtime(r.date)}</time>${r.article ? `<a href="${esc(r.article.link)}" target="_blank" rel="noopener">${esc(r.article.title)}</a>` : ''}</header>
					<p>${esc(r.message).replace(/\n/g, '<br>')}</p>
					${r.image ? `<p class="tp-fine">عکس: <code dir="ltr">${esc(r.image)}</code></p>` : ''}
					${r.file ? `<figure class="tp-visitor-photo"><a href="${esc(r.file)}" target="_blank" rel="noopener"><img src="${esc(r.file)}" alt="عکسی که بازدیدکننده فرستاده" loading="lazy"></a>
						<figcaption>${r.placed ? `${icon('ok', 15)} این عکس در کتابخانهٔ رسانه است.` : `عکسی که بازدیدکننده فرستاده؛ تا شما تأیید نکنید، جایی روی سایت نیست.${r.inText ? '' : ' (عکس گم‌شده‌ای در متن مقاله برای جایگزینی پیدا نشد؛ با تأیید، فقط به کتابخانهٔ رسانه می‌رود.)'}`}</figcaption>
						${r.placed ? '' : `<button class="tp-btn gold" type="button" data-place>${icon('photo')}<span>${r.inText ? 'جای عکس گم‌شده بگذار' : 'به کتابخانهٔ رسانه بیفزا'}</span></button>`}</figure>` : ''}
					<footer><span>${esc(r.name || 'بی‌نام')}${r.contact ? ` · <bdi>${esc(r.contact)}</bdi>` : ''}</span>
						<div class="tp-row-actions">${r.article ? `<a class="tp-btn ghost" href="${editUrl(r.article.id)}">${icon('edit')}<span>ویرایش مقاله</span></a>` : ''}${acts.map(([k, l, c]) => `<button class="tp-btn ${c}" type="button" data-do="${k}">${l}</button>`).join('')}</div></footer>
				</article>`).join('')}</div>${pager(RP.page, d.pages)}` : empty(RP.status === 'pending' ? 'گزارش تازه‌ای نیست' : 'این بخش خالی است')}</div>`;
		main.querySelectorAll('[data-go]').forEach((b) => b.addEventListener('click', () => { RP.page = Number(b.dataset.go); reports({}).catch(fail); }));
		main.querySelectorAll('[data-place]').forEach((b) => b.addEventListener('click', async () => {
			const card = b.closest('.tp-report');
			if (!(await ask('عکس بازدیدکننده روی سایت برود؟', 'عکس به کتابخانهٔ رسانه می‌رود و اگر عکس گم‌شدهٔ همین گزارش هنوز در متن مقاله باشد، جای آن را می‌گیرد. نسخهٔ قبلی متن در بازبینی‌های وردپرس می‌ماند.', { icon: 'photo', ok: 'بله، بگذار' }))) return;
			busy(b, async () => {
				const r = await apiAny({ path: '/takht-panel/v1/reports/' + card.dataset.id, method: 'POST', data: { do: 'place' } });
				toast(r.placed ? 'عکس جای عکس گم‌شده نشست و گزارش رسیدگی شد.' : 'عکس به کتابخانهٔ رسانه رفت؛ آن را از ویرایش مقاله در جایش بگذارید.');
				loadCounts(); reports({}).catch(fail);
			});
		}));
		main.querySelectorAll('[data-do]').forEach((b) => b.addEventListener('click', () => busy(b, async () => {
			const card = b.closest('.tp-report');
			await apiAny({ path: '/takht-panel/v1/reports/' + card.dataset.id, method: 'POST', data: { do: b.dataset.do } });
			card.classList.add('gone'); toast('انجام شد.'); loadCounts(); setTimeout(() => reports({}).catch(fail), 320);
		})));
	}

	/* ---------- broken links & redirects ---------- */
	const L = { state: '0', junk: '0' };
	async function links(params) {
		if (params.state) L.state = params.state;
		main.innerHTML = loading(6);
		const d = await api({ path: '/takht-panel/v1/links?' + qs({ state: L.state, junk: L.junk }) });
		const SEG = [['0', 'باز', d.counts.open], ['1', 'نادیده‌گرفته', d.counts.ignored], ['2', 'ریدایرکت‌شده', d.counts.fixed]];
		main.innerHTML = `
			<section class="tp-card"><h2>لینک‌های شکسته</h2>
				<p>هر بار کسی به نشانی‌ای از سایت برسد که وجود ندارد (خطای ۴۰۴)، اینجا ثبت می‌شود: پیوند قدیمی در سایتی دیگر، نشانی اشتباه تایپ‌شده، یا مقاله‌ای که نشانی‌اش عوض شده. پرتکرارها را با یک کلیک به مقالهٔ درست بفرستید (ریدایرکت ۳۰۱، که گوگل هم آن را دنبال می‌کند). فقط نشانی و نام سایتِ ارجاع‌دهنده ثبت می‌شود، نه IP.</p>
				<div class="tp-seg">${SEG.map(([k, l, n]) => `<a href="#links?state=${k}" class="${k === L.state ? 'on' : ''}"><b>${num(n)}</b><span>${l}</span></a>`).join('')}</div>
				<label class="tp-check"><input type="checkbox" name="junk" ${L.junk === '1' ? 'checked' : ''}><span>نشان دادن نشانی‌هایی که ربات‌ها برای پیدا کردن حفره امتحان می‌کنند (wp-login، ‎.php و…)</span></label></section>
			<section class="tp-card"><h2>${L.state === '0' ? 'نشانی‌های شکسته' : L.state === '1' ? 'نادیده‌گرفته‌ها' : 'ریدایرکت‌شده‌ها'}</h2>
				${d.rows.length ? `<div class="tp-table links" role="table"><div class="tp-tr tp-th" role="row"><span>نشانی</span><span>دفعات</span><span>آخرین بار</span><span>از کجا</span><span>کار</span></div>
				${d.rows.map((r) => `<div class="tp-tr" role="row" data-hash="${r.hash}" data-path="${esc(r.path)}"><span class="tp-path" data-label="نشانی"><code dir="ltr">${esc(r.path)}</code></span><span class="tp-num" data-label="دفعات">${num(r.hits)}</span><span data-label="آخرین بار">${jtime(r.last_seen)}</span><span data-label="از کجا" dir="ltr">${esc(r.referrer || '—')}</span>
					<span class="tp-actions">${L.state === '0' ? `<button class="tp-btn gold sm" type="button" data-fix>${icon('link')}<span>ریدایرکت</span></button><button class="tp-btn ghost sm" type="button" data-state="1">نادیده</button>` : L.state === '1' ? '<button class="tp-btn ghost sm" type="button" data-state="0">برگرداندن</button>' : ''}</span></div>`).join('')}</div>` : empty(L.state === '0' ? 'لینک شکسته‌ای ثبت نشده' : 'این بخش خالی است', L.state === '0' ? 'از این به بعد هر نشانی ناموجود اینجا می‌آید.' : '')}
			</section>
			<section class="tp-card"><h2>ریدایرکت‌های شما <small class="tp-pill dim">${num(d.rules.length)}</small></h2>
				${d.rules.length ? `<ul class="tp-rules">${d.rules.map((r) => `<li><code dir="ltr">${esc(r.from)}</code><span>←</span><a href="${esc(r.to)}" target="_blank" rel="noopener">${esc(r.title || decodeURI(r.to))}</a><small>${num(r.hits)} بار استفاده</small><button class="tp-icon" type="button" data-unrule="${esc(r.from)}" aria-label="برداشتن این ریدایرکت">${icon('x')}</button></li>`).join('')}</ul>` : '<p class="tp-fine">هنوز ریدایرکتی نساخته‌اید. ریدایرکت‌های خودکار نشانی‌های قدیمی جوملا جدا هستند و همیشه کار می‌کنند.</p>'}
				<form class="tp-inline" data-newrule><label class="wide"><span>ریدایرکت دستی: نشانی قدیمی</span><input name="from" dir="ltr" required placeholder="/some-old-address"></label><button class="tp-btn ghost" type="submit">انتخاب مقصد…</button></form></section>
			<section class="tp-card"><h2>امتحان نشانی قدیمی جوملا</h2>
				<p>آدرس‌های سایت قدیم خودکار به مقالهٔ جدید می‌روند. یک آدرس قدیمی (یا فقط شمارهٔ مقاله) را امتحان کنید؛ چیزی تغییر نمی‌کند.</p>
				<form class="tp-inline" data-test><label class="wide"><span>آدرس قدیمی یا شمارهٔ مقاله</span><input name="url" dir="ltr" required placeholder="index.php?option=com_content&amp;view=article&amp;id=97"></label><button class="tp-btn gold" type="submit">امتحان</button></form>
				<div class="tp-redirect-out" aria-live="polite"></div></section>`;
		main.querySelector('[name=junk]').addEventListener('change', (e) => { L.junk = e.target.checked ? '1' : '0'; links({}).catch(fail); });
		main.querySelectorAll('[data-state]').forEach((b) => b.addEventListener('click', () => busy(b, async () => {
			const row = b.closest('.tp-tr'); await apiAny({ path: '/takht-panel/v1/links/state', method: 'POST', data: { hashes: [row.dataset.hash], state: Number(b.dataset.state) } });
			row.classList.add('gone'); loadCounts(); setTimeout(() => links({}).catch(fail), 300);
		})));
		main.querySelectorAll('[data-fix]').forEach((b) => b.addEventListener('click', () => targetPicker(b.closest('.tp-tr'), b.closest('.tp-tr').dataset.path)));
		main.querySelectorAll('[data-unrule]').forEach((b) => b.addEventListener('click', async () => {
			if (!(await ask('ریدایرکت برداشته شود؟', 'این نشانی دوباره خطای ۴۰۴ می‌دهد.', { danger: true, ok: 'بردار' }))) return;
			busy(b, async () => { await apiAny({ path: '/takht-panel/v1/links/rule?' + qs({ from: b.dataset.unrule }), method: 'DELETE' }); toast('ریدایرکت برداشته شد.'); links({}).catch(fail); });
		}));
		const nr = main.querySelector('[data-newrule]');
		nr.addEventListener('submit', (e) => { e.preventDefault(); let v = nr.from.value.trim(); try { if (/^https?:/i.test(v)) { const u = new URL(v); v = u.pathname + u.search; } } catch (x) { /* keep as typed */ } targetPicker(nr, v.startsWith('/') ? v : '/' + v); });
		const tf = main.querySelector('[data-test]'), out = main.querySelector('.tp-redirect-out');
		tf.addEventListener('submit', (e) => { e.preventDefault(); busy(tf.querySelector('button'), async () => {
			const r = await apiAny({ path: '/takht-panel/v1/redirect?' + qs({ url: tf.url.value.trim() }) });
			out.innerHTML = `<div class="tp-verdict ${r.status === 301 ? 'ok' : r.status === 410 ? 'warn' : 'dim'}"><b>${r.status ? fa(r.status) : '—'}</b><div><p>${esc(r.note)}</p>${r.target ? `<a href="${esc(r.target)}" target="_blank" rel="noopener" dir="ltr">${esc(decodeURI(r.target))}</a>` : ''}</div></div>`;
		}); });
	}
	/** Inline "where should this go?" box: search an article, or type an address. */
	function targetPicker(anchor, from) {
		const open = main.querySelector('.tp-picker'); if (open) open.remove();
		const el = document.createElement('form'); el.className = 'tp-picker';
		el.innerHTML = `<p><b>مقصد برای</b> <code dir="ltr">${esc(from)}</code></p>
			<label><span>جست‌وجوی مقاله</span><input type="search" name="q" placeholder="بخشی از عنوان مقاله" autocomplete="off"></label>
			<ul class="tp-hits" role="listbox"></ul>
			<label><span>یا نشانی کامل</span><input name="url" dir="ltr" placeholder="https://takhtejamshidcup.com/..."></label>
			<div class="tp-row-actions"><button class="tp-btn gold" type="submit">ساختن ریدایرکت</button><button class="tp-btn ghost" type="button" data-cancel>انصراف</button></div>`;
		anchor.after(el); el.q.focus();
		let pick = 0, t;
		const hits = el.querySelector('.tp-hits');
		el.q.addEventListener('input', () => { clearTimeout(t); t = setTimeout(async () => {
			const q = el.q.value.trim(); if (q.length < 2) { hits.innerHTML = ''; return; }
			const rows = await apiAny({ path: '/wp/v2/posts?' + qs({ search: q, per_page: 8, status: 'publish', orderby: 'relevance', _fields: 'id,title,link' }) });
			hits.innerHTML = rows.map((r) => `<li><button type="button" data-id="${r.id}" role="option">${esc(plain(r.title.rendered))}</button></li>`).join('') || '<li class="tp-fine">چیزی پیدا نشد</li>';
			hits.querySelectorAll('[data-id]').forEach((b) => b.addEventListener('click', () => { pick = Number(b.dataset.id); hits.querySelectorAll('button').forEach((x) => x.classList.toggle('on', x === b)); el.url.value = ''; }));
		}, 300); });
		el.url.addEventListener('input', () => { if (el.url.value) { pick = 0; hits.querySelectorAll('button').forEach((x) => x.classList.remove('on')); } });
		el.querySelector('[data-cancel]').addEventListener('click', () => el.remove());
		el.addEventListener('submit', (e) => { e.preventDefault();
			if (!pick && !el.url.value.trim()) return toast('یک مقاله انتخاب کنید یا نشانی بنویسید.', true);
			busy(el.querySelector('[type=submit]'), async () => { await apiAny({ path: '/takht-panel/v1/links/redirect', method: 'POST', data: { from, post: pick, url: el.url.value.trim() } }); toast('ریدایرکت ساخته شد.'); loadCounts(); links({}).catch(fail); });
		});
	}

	/* ---------- home showcase ---------- */
	async function showcase() {
		main.innerHTML = loading(5);
		const d = await api({ path: '/takht-panel/v1/showcase' });
		const SC = { featured: d.featured, picks: d.picks };
		const card = (r, i) => `<li><span class="tp-ord">${fa(i + 1)}</span><a href="${esc(r.link)}" target="_blank" rel="noopener">${esc(r.title)}</a><small>${num(r.hits)} بازدید</small>
			<span class="tp-actions"><button class="tp-icon" type="button" data-up="${i}" aria-label="بالاتر" ${i === 0 ? 'disabled' : ''}>${icon('up')}</button><button class="tp-icon" type="button" data-down="${i}" aria-label="پایین‌تر" ${i === SC.picks.length - 1 ? 'disabled' : ''}>${icon('down')}</button><button class="tp-icon" type="button" data-rm="${i}" aria-label="برداشتن">${icon('x')}</button></span></li>`;
		function paint() {
			main.innerHTML = `
				<section class="tp-card"><h2>ویترین صفحهٔ اول</h2><p>بخش «تازه‌های آرشیو» در صفحهٔ اول ۹ کارت دارد: یک کارت بزرگ ویژه و هشت کارت کوچک. اینجا مقالهٔ ویژه و تا ۸ مقالهٔ برگزیده را به ترتیب دلخواه بچینید؛ جاهای خالی با تازه‌ترین مقاله‌ها پر می‌شوند. اگر چیزی انتخاب نکنید، مثل همیشه تازه‌ترین‌ها نمایش داده می‌شوند.</p></section>
				<div class="tp-grid2">
					<section class="tp-card tp-feat"><h2>${icon('star')} مقالهٔ ویژه</h2>${SC.featured ? `<div class="tp-featbox"><a href="${esc(SC.featured.link)}" target="_blank" rel="noopener">${esc(SC.featured.title)}</a><small>${num(SC.featured.hits)} بازدید</small><button class="tp-btn ghost sm" type="button" data-unfeat>برداشتن</button></div>` : '<p class="tp-fine">انتخاب نشده؛ تازه‌ترین مقاله کارت بزرگ می‌شود.</p>'}</section>
					<section class="tp-card"><h2>برگزیده‌ها <small class="tp-pill dim">${fa(SC.picks.length)} از ۸</small></h2>${SC.picks.length ? `<ol class="tp-order">${SC.picks.map(card).join('')}</ol>` : '<p class="tp-fine">هنوز مقاله‌ای برنگزیده‌اید.</p>'}</section>
				</div>
				<section class="tp-card"><h2>افزودن مقاله</h2><label class="tp-search"><span>جست‌وجوی مقاله</span><input type="search" name="q" placeholder="بخشی از عنوان" autocomplete="off"></label><ul class="tp-hits wide"></ul>
					<div class="tp-row-actions tp-savebar is-stick"><button class="tp-btn gold" type="button" data-save>ذخیرهٔ ویترین</button><a class="tp-btn ghost" href="${esc(C.home)}#archive-preview" target="_blank" rel="noopener">${icon('out')}<span>دیدن صفحهٔ اول</span></a></div></section>`;
			const move = (i, j) => { const x = SC.picks.splice(i, 1)[0]; SC.picks.splice(j, 0, x); paint(); };
			main.querySelectorAll('[data-up]').forEach((b) => b.addEventListener('click', () => move(Number(b.dataset.up), Number(b.dataset.up) - 1)));
			main.querySelectorAll('[data-down]').forEach((b) => b.addEventListener('click', () => move(Number(b.dataset.down), Number(b.dataset.down) + 1)));
			main.querySelectorAll('[data-rm]').forEach((b) => b.addEventListener('click', () => { SC.picks.splice(Number(b.dataset.rm), 1); paint(); }));
			const un = main.querySelector('[data-unfeat]'); if (un) un.addEventListener('click', () => { SC.featured = null; paint(); });
			const q = main.querySelector('[name=q]'), hits = main.querySelector('.tp-hits'); let t;
			q.addEventListener('input', () => { clearTimeout(t); t = setTimeout(async () => {
				const v = q.value.trim(); if (v.length < 2) { hits.innerHTML = ''; return; }
				const rows = await apiAny({ path: '/wp/v2/posts?' + qs({ search: v, per_page: 10, status: 'publish', orderby: 'relevance', _fields: 'id,title,link,takht', context: 'edit' }) });
				hits.innerHTML = rows.map((r) => `<li><span>${esc(r.title.raw)}</span><button class="tp-btn ghost sm" type="button" data-feat="${r.id}">${icon('star', 14)}<span>ویژه</span></button><button class="tp-btn ghost sm" type="button" data-add="${r.id}" ${SC.picks.length >= 8 ? 'disabled' : ''}>${icon('plus', 14)}<span>برگزیده</span></button></li>`).join('') || '<li class="tp-fine">چیزی پیدا نشد</li>';
				const asRow = (r) => ({ id: r.id, title: r.title.raw, link: r.link, hits: r.takht ? r.takht.hits : 0 });
				hits.querySelectorAll('[data-feat]').forEach((b) => b.addEventListener('click', () => { const r = rows.find((x) => x.id === Number(b.dataset.feat)); SC.featured = asRow(r); SC.picks = SC.picks.filter((p) => p.id !== r.id); paint(); toast('ویژه شد؛ برای ثبت «ذخیرهٔ ویترین» را بزنید.'); }));
				hits.querySelectorAll('[data-add]').forEach((b) => b.addEventListener('click', () => { const r = rows.find((x) => x.id === Number(b.dataset.add)); if (SC.picks.some((p) => p.id === r.id) || (SC.featured && SC.featured.id === r.id)) return toast('این مقاله همین حالا در ویترین است.', true); SC.picks.push(asRow(r)); paint(); }));
			}, 300); });
			main.querySelector('[data-save]').addEventListener('click', (e) => busy(e.currentTarget, async () => {
				const r = await apiAny({ path: '/takht-panel/v1/showcase', method: 'POST', data: { featured: SC.featured ? SC.featured.id : 0, picks: SC.picks.map((p) => p.id) } });
				SC.featured = r.featured; SC.picks = r.picks; paint(); toast('ویترین صفحهٔ اول ذخیره شد.');
			}));
		}
		paint();
	}

	/* ---------- search & replace ---------- */
	async function replace() {
		if (!S.cats.length) await loadCats();
		main.innerHTML = `
			<section class="tp-card"><h2>جست‌وجو و جایگزینی در متن مقاله‌ها</h2>
				<p>برای اصلاح یک نام یا املا در همهٔ مقاله‌ها. اول پیش‌نمایش را ببینید، بعد مقاله‌هایی را که می‌خواهید تیک بزنید و اعمال کنید. فقط متنِ خواندنی عوض می‌شود، نه کدهای HTML و نشانی عکس‌ها. وردپرس از متن قبلی هر مقاله نسخهٔ پشتیبان (Revision) نگه می‌دارد، پس هر تغییر از صفحهٔ ویرایش همان مقاله برگشت‌پذیر است.</p>
				<form class="tp-filters" data-rf>
					<label><span>پیدا کن</span><input name="find" required minlength="2" placeholder="مثلاً: علی پروین"></label>
					<label><span>جایگزین کن با</span><input name="replace" placeholder="خالی = حذف آن عبارت"></label>
					<label><span>کجا</span><select name="field"><option value="content">متن مقاله</option><option value="title">عنوان</option><option value="both">عنوان و متن</option></select></label>
					<label><span>فقط در دستهٔ</span><select name="cat">${catOptions(0, 'همهٔ دسته‌ها')}</select></label>
					<button class="tp-btn gold" type="submit">${icon('search')}<span>پیش‌نمایش</span></button>
				</form></section>
			<div class="tp-result"></div>`;
		const f = main.querySelector('[data-rf]'), box = main.querySelector('.tp-result');
		f.addEventListener('submit', (e) => { e.preventDefault(); busy(f.querySelector('[type=submit]'), async () => {
			const q = { find: f.find.value, replace: f.replace.value, field: f.field.value, cat: Number(f.cat.value) || 0 };
			box.innerHTML = loading(4);
			const d = await api({ path: '/takht-panel/v1/replace/preview', method: 'POST', data: q });
			if (!d.rows.length) { box.innerHTML = empty('چیزی پیدا نشد', 'این عبارت در متن خواندنی هیچ مقاله‌ای نیست.'); return; }
			box.innerHTML = `<section class="tp-card"><div class="tp-card-head"><h2>${num(d.total)} مورد در ${num(d.posts)} مقاله</h2>
					<div class="tp-row-actions"><label class="tp-check"><input type="checkbox" data-all checked><span>همه</span></label><button class="tp-btn gold" type="button" data-apply>اعمال روی تیک‌خورده‌ها</button></div></div>
				${d.capped ? '<p class="tp-fine">فقط ۵۰۰ مقالهٔ اول بررسی شد؛ بعد از اعمال، دوباره پیش‌نمایش بگیرید.</p>' : ''}
				<ul class="tp-diff">${d.rows.map((r) => `<li><label class="tp-tick"><input type="checkbox" value="${r.id}" checked aria-label="انتخاب ${esc(r.title)}"></label>
					<div><a href="${editUrl(r.id)}">${esc(r.title)}</a> <small class="tp-pill dim">${num(r.n)} مورد</small> ${r.status === 'draft' ? statusPill('draft') : ''}
					${r.newTitle && r.newTitle !== r.title ? `<p>عنوان تازه: <ins>${esc(r.newTitle)}</ins></p>` : ''}
					${r.snip ? `<p class="tp-snip">${esc(r.snip.pre)}<del>${esc(r.snip.old)}</del><ins>${esc(r.snip.new)}</ins>${esc(r.snip.post)}</p>` : ''}</div></li>`).join('')}</ul></section>`;
			box.querySelector('[data-all]').addEventListener('change', (ev) => box.querySelectorAll('.tp-diff input').forEach((c) => (c.checked = ev.target.checked)));
			box.querySelector('[data-apply]').addEventListener('click', async (ev) => {
				const btn = ev.currentTarget, ids = [...box.querySelectorAll('.tp-diff input:checked')].map((c) => Number(c.value));
				if (!ids.length) return toast('هیچ مقاله‌ای تیک نخورده است.', true);
				if (!(await ask('جایگزینی انجام شود؟', `در ${num(ids.length)} مقاله، «${q.find}» به «${q.replace || '(هیچ)'}» تبدیل می‌شود. متن قبلی هر مقاله در «نسخه‌ها» می‌ماند.`, { icon: 'swap', ok: 'جایگزین کن' }))) return;
				busy(btn, async () => { const r = await apiAny({ path: '/takht-panel/v1/replace/apply', method: 'POST', data: Object.assign({ ids }, q) }); box.innerHTML = empty(`${num(r.total)} مورد در ${num(r.posts)} مقاله عوض شد`, 'برای برگرداندن یک مقاله، در صفحهٔ ویرایش آن از «نسخه‌ها» (Revisions) استفاده کنید.'); toast('جایگزینی انجام شد.'); });
			});
		}); });
	}

	/* ---------- categories & tags ---------- */
	/* ---------- categories (2026-11-19): a toolbar on top (search, fold, «دستهٔ تازه»), a foldable tree, and every add /
	   edit in a side sheet. Addresses (slugs) stay fixed after creation so old links and redirects never break. ---------- */
	const CAT_OPEN = new Set(JSON.parse((() => { try { return localStorage.getItem('tpCatOpen') || '[]'; } catch (e) { return '[]'; } })()));
	const saveOpen = () => { try { localStorage.setItem('tpCatOpen', JSON.stringify([...CAT_OPEN])); } catch (e) { /* private mode */ } };
	async function categories(params) {
		params = params || {};
		main.innerHTML = loading(8);
		const [cats, tags] = await Promise.all([loadCats(), loadTags()]);
		const kids = (id) => cats.filter((c) => c.parent === id);
		const mains = cats.filter((c) => !c.parent).sort((x, y) => (x.slug === 'archive') - (y.slug === 'archive'));
		const canDel = (c) => C.canTerms && !c.count && c.slug !== 'archive' && !kids(c.id).length;
		const acts = (c, depth) => `<a class="tp-icon" href="#articles?cat=${c.id}" aria-label="مقاله‌های ${esc(c.name)}" title="مقاله‌های این دسته">${icon('doc')}</a>`
			+ (c.slug !== 'archive' ? `<button type="button" class="tp-icon" data-linkpost="${c.id}" aria-label="وصل کردن مقاله به ${esc(c.name)}" title="وصل کردن مقاله به این دسته">${icon('link')}</button>` : '')
			+ (C.canTerms && c.slug !== 'archive' ? `<button type="button" class="tp-icon" data-addsub="${c.id}" aria-label="زیرشاخهٔ تازه برای ${esc(c.name)}" title="زیرشاخهٔ تازه زیرِ «${esc(c.name)}» (${esc(levelName(depth + 1))})">${icon('plus')}</button>` : '')
			+ (C.canTerms ? `<button type="button" class="tp-icon" data-edit="${c.id}" aria-label="ویرایش ${esc(c.name)}" title="ویرایش نام و توضیح">${icon('edit')}</button>` : '')
			+ (canDel(c) ? `<button type="button" class="tp-icon danger" data-delcat="${c.id}" aria-label="حذف دستهٔ خالی ${esc(c.name)}" title="حذف این دستهٔ خالی">${icon('trash')}</button>` : '');
		const row = (c, depth) => {
			const n = kids(c.id).length, sub = depth > 0;
			return `<div class="tp-crow${sub ? ' sub' : ''}${depth > 1 ? ' sub2' : ''}" data-id="${c.id}" data-depth="${depth}" data-q="${esc(c.name + ' ' + decodeURIComponent(c.slug))}">
				${n ? `<button type="button" class="tp-cfold" data-fold="${c.id}" aria-expanded="${CAT_OPEN.has(c.id)}" aria-label="زیردسته‌های ${esc(c.name)}">${icon('down', 16)}</button>` : '<span class="tp-cfold-sp" aria-hidden="true"></span>'}
				<span class="tp-cn"><b>${esc(c.name)}</b>${depth > 1 ? `<small class="tp-clevel">${esc(levelName(depth))}</small>` : ''}${n ? `<small>${num(n)} زیرشاخه</small>` : ''}${c.description ? `<small class="tp-cdesc">${esc(c.description)}</small>` : ''}</span>
				<code dir="ltr">${esc(decodeURIComponent(c.slug))}</code><b class="tp-num" title="مقالهٔ منتشرشده">${num(c.count)}</b><span class="tp-cact">${acts(c, depth)}</span></div>`;
		};
		// a category with children is its own foldable group; its children sit one step deeper
		const group = (c, depth) => kids(c.id).length
			? `<div class="tp-cgroup${depth ? ' is-nested' : ''}${CAT_OPEN.has(c.id) ? ' is-open' : ''}" data-g="${c.id}">${row(c, depth)}<div class="tp-csubs">${kids(c.id).map((k) => group(k, depth + 1)).join('')}</div></div>`
			: (depth ? row(c, depth) : `<div class="tp-cgroup" data-g="${c.id}">${row(c, 0)}<div class="tp-csubs"></div></div>`);
		main.innerHTML = `
			<div class="tp-listbar" role="toolbar" aria-label="ابزار دسته‌ها">
				<div class="tp-tb-t"><h2>دسته‌ها</h2><small>${num(cats.length)} دسته · ${num(mains.length)} دستهٔ اصلی</small></div>
				<label class="tp-tb-find">${icon('search', 16)}<input type="search" placeholder="پیدا کردن دسته…" aria-label="پیدا کردن دسته" autocomplete="off"></label>
				<button type="button" class="tp-btn ghost" data-allfold>${icon('down', 16)}<span>باز کردن همه</span></button>
				${C.canTerms ? `<button type="button" class="tp-btn gold" data-new>${icon('plus')}<span>دستهٔ تازه</span></button>` : ''}
			</div>
			<section class="tp-card tp-ctree">
				<div class="tp-chead" aria-hidden="true"><span></span><span>نام</span><span>نشانی</span><span>مقاله</span><span></span></div>
				${mains.map((m) => group(m, 0)).join('')}
				<p class="tp-cnone" hidden>دسته‌ای با این نام پیدا نشد.</p>
			</section>
			<p class="tp-fine tp-cnote">${icon('link', 15)}<span>نشانی (slug) هر دسته بخشی از آدرس صفحه‌هاست و بعد از ساختن ثابت می‌ماند تا لینک‌ها و ریدایرکت‌ها خراب نشوند. نام و توضیح را همیشه می‌توانید عوض کنید.</span></p>
			<section class="tp-card"><h2>برچسب‌های باشگاه <small class="tp-pill dim">${num(tags.length)}</small></h2>
				<div class="tp-chips">${tags.map((t) => `<a href="${esc(t.link)}" target="_blank" rel="noopener">${esc(t.name)}<b>${num(t.count)}</b></a>`).join('') || empty('برچسبی نیست')}</div>
				<p class="tp-fine">برای افزودن برچسب به چند مقاله با هم، در «مقاله‌ها» تیک بزنید. <a href="${esc(C.admin)}edit-tags.php?taxonomy=post_tag">مدیریت برچسب‌ها در وردپرس</a></p></section>`;
		const tree = main.querySelector('.tp-ctree');
		const setOpen = (g, on) => { g.classList.toggle('is-open', on); const b = g.querySelector(':scope > .tp-crow [data-fold]'); if (b) b.setAttribute('aria-expanded', String(on)); const id = Number(g.dataset.g); if (on) CAT_OPEN.add(id); else CAT_OPEN.delete(id); };
		const allBtn = main.querySelector('[data-allfold]');
		const paintAll = () => { const any = [...tree.querySelectorAll('.tp-cgroup')].some((g) => g.querySelector(':scope > .tp-crow [data-fold]') && !g.classList.contains('is-open')); allBtn.querySelector('span').textContent = any ? 'باز کردن همه' : 'بستن همه'; allBtn.classList.toggle('is-up', !any); };
		tree.addEventListener('click', (e) => {
			const fold = e.target.closest('[data-fold]');
			if (fold) { const g = fold.closest('.tp-cgroup'); setOpen(g, !g.classList.contains('is-open')); saveOpen(); paintAll(); return; }
			const add = e.target.closest('[data-addsub]'), ed = e.target.closest('[data-edit]'), del = e.target.closest('[data-delcat]');
			const lp = e.target.closest('[data-linkpost]');
			if (lp) { linkSheet(catById(Number(lp.dataset.linkpost))); return; }
			if (add) catSheet({ parent: Number(add.dataset.addsub) });
			if (ed) catSheet({ cat: catById(Number(ed.dataset.edit)) });
			if (del) delCat(del);
		});
		allBtn.addEventListener('click', () => { const open = allBtn.classList.contains('is-up'); tree.querySelectorAll('.tp-cgroup').forEach((g) => { if (g.querySelector(':scope > .tp-crow [data-fold]')) setOpen(g, !open); }); saveOpen(); paintAll(); });
		paintAll();
		const nb = main.querySelector('[data-new]');
		if (nb) nb.addEventListener('click', () => catSheet({}));
		// live search: a group stays when its main category or any of its sub-categories matches
		const q = main.querySelector('.tp-tb-find input');
		q.addEventListener('input', () => {
			const t = q.value.trim().toLowerCase().replace(/ي/g, 'ی').replace(/ك/g, 'ک');
			const rows = [...tree.querySelectorAll('.tp-crow')], hit = (r) => r.dataset.q.toLowerCase().includes(t);
			const own = (g) => g.querySelector(':scope > .tp-crow');
			const above = (r) => { const out = []; let g = r.parentElement.closest('.tp-cgroup'); if (g && own(g) === r) g = g.parentElement.closest('.tp-cgroup'); while (g) { out.push(own(g)); g = g.parentElement.closest('.tp-cgroup'); } return out; };
			const below = (r) => { const g = r.parentElement; return g.classList.contains('tp-cgroup') && own(g) === r ? [...g.querySelectorAll('.tp-crow')].filter((x) => x !== r) : []; };
			rows.forEach((r) => { r.hidden = !!t && !hit(r) && !above(r).some(hit) && !below(r).some(hit); });
			let shown = 0;
			tree.querySelectorAll('.tp-cgroup').forEach((g) => {
				const any = [...g.querySelectorAll('.tp-crow')].some((r) => !r.hidden);
				g.hidden = !!t && !any;
				g.classList.toggle('is-search', !!t && any);
				if (!g.hidden && !g.parentElement.closest('.tp-cgroup')) shown++;
			});
			tree.querySelector('.tp-cnone').hidden = shown > 0;
		});
		if (params.new && C.canTerms) { history.replaceState(null, '', '#categories'); catSheet({ parent: Number(params.parent) || 0 }); }
	}
	async function delCat(b) {
		const c = catById(Number(b.dataset.delcat));
		// the category's own count covers published articles only: check drafts and archived ones too
		const res = await apiAny({ path: '/wp/v2/posts?' + qs({ categories: c.id, status: 'publish,draft,private,pending', per_page: 1, _fields: 'id' }), parse: false });
		if (Number(res.headers.get('X-WP-Total'))) return toast('این دسته هنوز مقالهٔ پیش‌نویس یا بایگانی‌شده دارد؛ اول آن‌ها را جابه‌جا کنید.', true);
		if (!(await ask(`دستهٔ «${c.name}» حذف شود؟`, 'این دسته خالی است و هیچ مقاله‌ای ندارد. نشانی آن از سایت برداشته می‌شود.', { danger: true, ok: 'حذف دسته' }))) return;
		busy(b, async () => { await apiAny({ path: '/wp/v2/categories/' + c.id + '?force=true', method: 'DELETE' }); toast('دسته حذف شد.'); loadOverview(); categories(); });
	}
	/* «وصل کردن مقاله» (2026-11-29, owner): attach any article to this category without taking it out of its own.
	   An article that sits only in «آرشیو» moves here (that is its first real category). «جدا کردن» removes only this
	   category; an article left with none goes back to «آرشیو». Nothing is deleted. */
	function linkSheet(cat) {
		const body = `
			<div class="tp-field"><span>مسیر</span><b class="tp-lk-path">${esc(catPath(cat.id))}</b></div>
			<label class="tp-field"><span>پیدا کردن مقاله</span><input name="q" type="search" placeholder="بخشی از عنوان مقاله، مثلاً «بیژن رفیعی»" autocomplete="off"></label>
			<div class="tp-lk-res" data-res aria-live="polite"></div>
			<div class="tp-field"><span>مقاله‌های وصل‌شده به این دسته</span><div class="tp-lk-in" data-inbox></div></div>`;
		const sh = sheet({ title: `وصل کردن مقاله به «${cat.name}»`, sub: 'مقاله در دستهٔ خودش هم می‌ماند؛ فقط این‌جا هم دیده می‌شود.', icon: 'link', ok: 'تمام', okIcon: 'ok', body, onSubmit: () => true });
		const f = sh.form, res = f.querySelector('[data-res]'), inBox = f.querySelector('[data-inbox]');
		const F = 'id,title,categories,status,link,takht';
		const line = (p, act) => (ordered(p), 0) ||  `<div class="tp-lk-row" data-pid="${p.id}"><span class="tp-lk-t"><b>${esc(p.title.raw || p.title.rendered || '')}</b><small>${esc(p.categories.map(catPath).join('  •  '))}${p.status !== 'publish' ? ' (' + esc((STATUS[p.status] || [p.status])[0]) + ')' : ''}</small></span>${act}</div>`;
		const loadIn = async () => {
			const rows = await api({ path: '/wp/v2/posts?' + qs({ categories: cat.id, context: 'edit', status: 'publish,draft,private,pending,future', per_page: 50, _fields: F }) });
			inBox.innerHTML = rows.length ? rows.map((p) => line(p, `<button type="button" class="tp-btn ghost sm" data-out="${p.id}">${icon('unlink', 14)}<span>جدا کردن</span></button>`)).join('') : '<p class="tp-fine">هنوز مقاله‌ای وصل نشده.</p>';
			inBox._rows = rows;
		};
		let t = 0, last = [];
		const find = async () => {
			const q = f.q.value.trim();
			if (q.length < 2) { res.innerHTML = ''; return; }
			last = await api({ path: '/wp/v2/posts?' + qs({ search: q, context: 'edit', status: 'publish,draft,private,pending,future', per_page: 12, _fields: F }) });
			res.innerHTML = last.length ? last.map((p) => line(p, p.categories.includes(cat.id) ? '<em class="tp-pill ok">وصل است</em>' : `<button type="button" class="tp-btn gold sm" data-in="${p.id}">${icon('link', 14)}<span>وصل کن</span></button>`)).join('') : '<p class="tp-fine">مقاله‌ای با این عنوان پیدا نشد.</p>';
		};
		f.q.addEventListener('input', () => { clearTimeout(t); t = setTimeout(() => find().catch(fail), 300); });
		f.q.addEventListener('keydown', (e) => { if (e.key === 'Enter') { e.preventDefault(); clearTimeout(t); find().catch(fail); } });
		f.addEventListener('click', async (e) => {
			const a = e.target.closest('button[data-in]'), o = e.target.closest('[data-out]');
			if (!a && !o) return;
			e.preventDefault();
			const b = a || o, id = Number(b.dataset.in || b.dataset.out);
			const p = (a ? last : inBox._rows).find((x) => x.id === id); if (!p) return;
			const arch = archiveId();
			let cats, home = homeOf(p);
			if (a) { cats = p.categories.length === 1 && p.categories[0] === arch ? [cat.id] : [...new Set([...p.categories.filter((c) => c !== arch), cat.id])]; if (home === arch) home = cat.id; }
			else { cats = p.categories.filter((c) => c !== cat.id); if (!cats.length) cats = [arch]; if (!cats.includes(home)) home = cats[0]; }
			await busy(b, async () => {
				await api({ path: '/wp/v2/posts/' + id, method: 'POST', data: { categories: cats, takht: { reviewed: true, home: cats.length > 1 ? home : 0 } } });
				toast(a ? `«${p.title.raw}» به «${cat.name}» وصل شد.` : `«${p.title.raw}» از «${cat.name}» جدا شد.`);
				await Promise.all([loadIn(), f.q.value.trim().length > 1 ? find() : null]);
				loadCats().then(() => { if (location.hash.split('?')[0] === '#categories') categories(); }); loadOverview();
			});
		});
		loadIn().catch(fail);
	}
	function catSheet(o) {
		const cat = o.cat, editing = !!cat, parent = o.parent || 0;
		// any category can be the parent (2026-11-29): the list walks the whole tree, each with its full path
		const kind0 = parent ? 'sub' : 'main';
		const parentOpts = () => {
			const out = [];
			const walk = (c, d) => { if (catUnderArchive(c)) return; out.push(`<option value="${c.id}"${c.id === parent ? ' selected' : ''}>${'\u00a0\u00a0'.repeat(d)}${d ? '↳ ' : ''}${esc(catPath(c.id))}</option>`); S.cats.filter((k) => k.parent === c.id).sort((a, b) => a.name.localeCompare(b.name, 'fa')).forEach((k) => walk(k, d + 1)); };
			S.cats.filter((c) => !c.parent).forEach((m) => walk(m, 0));
			return out.join('');
		};
		const SLUG = '^[a-z0-9]+(-[a-z0-9]+)*$';
		const body = `
			<label class="tp-field"><span>نام دسته</span><input name="name" required maxlength="120" value="${esc(cat ? cat.name : '')}" placeholder="مثلاً: جام باشگاه‌های آسیا" title="نام دسته را بنویسید"></label>
			${editing ? `<div class="tp-field"><span>نشانی</span><code dir="ltr" class="tp-slugro">${esc(decodeURIComponent(cat.slug))}</code><small>نشانی ثابت است تا لینک‌های قدیمی و ریدایرکت‌ها خراب نشوند.</small></div>`
				: `<div class="tp-field"><span>جای دسته</span><div class="tp-seg" role="radiogroup" aria-label="جای دسته">
							<label><input type="radio" name="kind" value="main"${kind0 === 'main' ? ' checked' : ''}><span>${icon('tree', 16)}دستهٔ اصلی</span></label>
							<label><input type="radio" name="kind" value="sub"${kind0 === 'sub' ? ' checked' : ''}><span>${icon('layers', 16)}زیرشاخه</span></label></div>
						<select name="parent" aria-label="زیرِ کدام دسته"${parent ? '' : ' hidden'}>${parentOpts()}</select>
						<small class="tp-kindhint" data-kindhint></small></div>
				<label class="tp-field"><span>نشانی انگلیسی</span><div class="tp-slugrow"><input name="slug" dir="ltr" required pattern="${SLUG}" title="نشانی: فقط حروف کوچک انگلیسی، عدد و خط تیره" placeholder="for-example" autocapitalize="off" spellcheck="false"><button type="button" class="tp-btn ghost sm" data-suggest title="ساختن نشانی از روی نام">${icon('sparkle', 15)}<span>پیشنهاد</span></button></div>
					<small>فقط حروف کوچک انگلیسی، عدد و خط تیره. آدرس صفحهٔ دسته: <bdi dir="ltr" class="tp-slugprev" data-preview></bdi></small></label>`}
			<label class="tp-field"><span>توضیح کوتاه <em>اختیاری</em></span><textarea name="description" rows="3" maxlength="400" placeholder="یک جمله دربارهٔ این دسته؛ در صفحهٔ دسته زیر عنوان نمایش داده می‌شود.">${esc(cat ? cat.description : '')}</textarea></label>`;
		const sh = sheet({
			title: editing ? `ویرایش «${cat.name}»` : (parent ? `زیرشاخهٔ تازه برای «${catPath(parent)}»` : 'دستهٔ تازه'),
			sub: editing ? `${num(cat.count)} مقالهٔ منتشرشده در این دسته` : 'بعد از ساختن، از «مقاله‌ها» یا صفحهٔ نوشتن می‌توانید مقاله‌ها را در آن بگذارید.',
			icon: editing ? 'edit' : 'tree', ok: editing ? 'ذخیرهٔ تغییرات' : 'ساختن دسته', body,
			onSubmit: async (f) => {
				const data = { name: f.name.value.trim(), description: f.description.value.trim() };
				if (editing) {
					await api({ path: '/wp/v2/categories/' + cat.id, method: 'POST', data });
					toast('دسته به‌روز شد.');
				} else {
					if (S.cats.some((c) => c.slug === f.slug.value)) { f.slug.focus(); toast('دسته‌ای با این نشانی از قبل هست؛ نشانی دیگری بنویسید.', true); return false; }
					data.slug = f.slug.value;
					data.parent = f.kind.value !== 'main' ? Number(f.parent.value) : 0;
					await api({ path: '/wp/v2/categories', method: 'POST', data });
					if (data.parent) { let p = catById(data.parent); while (p) { CAT_OPEN.add(p.id); p = p.parent ? catById(p.parent) : null; } saveOpen(); }
					toast(data.parent ? 'زیردسته ساخته شد.' : 'دسته ساخته شد.');
				}
				loadOverview(); categories();
			},
		});
		if (editing) return;
		const f = sh.form;
		let touched = false;
		const preview = () => {
			const par = f.kind.value !== 'main' ? catById(Number(f.parent.value)) : null;
			const chain = []; let p = par; while (p) { chain.unshift(decodeURIComponent(p.slug)); p = p.parent ? catById(p.parent) : null; }
			f.querySelector('[data-preview]').textContent = C.home.replace(/^https?:\/\//, '') + 'category/' + (chain.length ? chain.join('/') + '/' : '') + (f.slug.value || '…') + '/';
			const hint = f.querySelector('[data-kindhint]');
			if (hint) hint.textContent = par ? `این دسته در «${levelName(catDepth(par) + 1)}» می‌نشیند: ${catPath(par.id)} › ${f.name.value.trim() || '…'}. هر دسته‌ای را می‌شود باز هم زیرشاخه داد؛ مقاله‌هایش در صفحهٔ همهٔ دسته‌های بالاتر هم دیده می‌شوند.` : '';
		};
		f.name.addEventListener('input', () => { if (!touched) f.slug.value = slugify(f.name.value); preview(); });
		f.slug.addEventListener('input', () => { touched = !!f.slug.value; f.slug.value = f.slug.value.toLowerCase().replace(/\s+/g, '-'); preview(); });
		f.querySelector('[data-suggest]').addEventListener('click', () => { f.slug.value = slugify(f.name.value); touched = false; preview(); f.slug.focus(); });
		f.querySelectorAll('[name=kind]').forEach((r) => r.addEventListener('change', () => { f.parent.hidden = f.kind.value === 'main'; preview(); }));
		f.parent.addEventListener('change', preview);
		preview();
	}

	/* ---------- team (2026-11-19, developer only): who is a content editor and who is a developer ---------- */
	async function team() {
		if (C.mode !== 'dev') { main.innerHTML = empty('فقط برای توسعه‌دهنده', 'نقش اعضای پنل را توسعه‌دهندهٔ سایت تعیین می‌کند.'); return; }
		main.innerHTML = loading(3);
		const rows = await api({ path: '/takht-panel/v1/team' });
		main.innerHTML = `<section class="tp-card"><div class="tp-card-head"><h2>اعضای پنل <small class="tp-pill dim">${num(rows.length)}</small></h2></div>
			<p class="tp-fine">نقش فقط منوی کنار را می‌چیند تا هر کس کار خودش را ببیند؛ دسترسی‌های وردپرس عوض نمی‌شود.</p>
			<div class="tp-roles">
				<div class="tp-role editor"><span>${icon('edit', 20)}</span><b>ویرایشگر محتوا</b><small>محتوا، ویدیو، فروشگاه، رسیدگی و ساختار سایت. بخش «فنی» برایش پنهان است.</small></div>
				<div class="tp-role dev"><span>${icon('code', 20)}</span><b>توسعه‌دهنده</b><small>همه‌چیز، به‌اضافهٔ بخش «فنی»: افزونه‌ها، پوسته‌ها، کاربران، تنظیمات وردپرس و سلامت سایت.</small></div>
			</div>
			<ul class="tp-team">${rows.map((u) => `<li><img src="${esc(u.avatar)}" alt="" width="48" height="48" loading="lazy"><span class="tp-team-n"><b>${esc(u.name)}${u.me ? ' <em class="tp-pill dim">شما</em>' : ''}</b><small dir="ltr">${esc(u.login)}</small><small>${esc(u.role)} · ${num(u.posts)} مقاله</small></span>
				<div class="tp-seg tp-seg-btn" role="radiogroup" aria-label="نقش ${esc(u.name)}">
					<button type="button" role="radio" aria-checked="${u.mode === 'editor'}" data-uid="${u.id}" data-mode="editor">${icon('edit', 15)}<span>ویرایشگر محتوا</span></button>
					<button type="button" role="radio" aria-checked="${u.mode === 'dev'}" data-uid="${u.id}" data-mode="dev" class="dev">${icon('code', 15)}<span>توسعه‌دهنده</span></button></div></li>`).join('')}</ul></section>`;
		main.querySelectorAll('[data-uid]').forEach((b) => b.addEventListener('click', async () => {
			if (b.getAttribute('aria-checked') === 'true') return;
			const u = rows.find((x) => String(x.id) === b.dataset.uid);
			if (u.me && b.dataset.mode === 'editor' && !(await ask('نقش خودتان «ویرایشگر محتوا» شود؟', 'بعد از این، بخش «فنی» و همین صفحه در منوی شما دیده نمی‌شود. برای برگشتن، توسعه‌دهندهٔ دیگری باید نقش شما را عوض کند.', { icon: 'warn', ok: 'بله، عوض کن' }))) return;
			busy(b, async () => {
				await apiAny({ path: '/takht-panel/v1/team', method: 'POST', data: { id: Number(b.dataset.uid), mode: b.dataset.mode } });
				toast(`«${u.name}» حالا ${b.dataset.mode === 'dev' ? 'توسعه‌دهنده' : 'ویرایشگر محتوا'} است.`);
				if (u.me) location.reload(); else team();
			});
		}));
	}

	/* ---------- pages ---------- */
	async function pages() {
		main.innerHTML = loading(5);
		const rows = await api({ path: '/wp/v2/pages?context=edit&status=publish,draft,private,trash&per_page=50&orderby=title&order=asc&_fields=id,title,status,link,modified,template,slug' });
		main.innerHTML = `<div class="tp-listbar" role="toolbar" aria-label="ابزار برگه‌ها"><div class="tp-tb-t"><h2>برگه‌ها</h2><small>${num(rows.filter((p) => p.status !== 'trash').length)} برگه</small></div>
				<a class="tp-btn gold" href="${esc(C.admin)}post-new.php?post_type=page">${icon('plus')}<span>برگهٔ تازه</span></a></div>
			<section class="tp-card"><p class="tp-fine">برگه‌های «آرشیو کامل»، «فصل‌ها»، «افسانه‌ها» و «گالری» را قالب خودش پر می‌کند؛ متنشان خالی است و نباید پاک شوند.</p>
			<div class="tp-table pages" role="table" aria-label="برگه‌ها"><div class="tp-tr tp-th" role="row"><span role="columnheader">عنوان</span><span role="columnheader">وضعیت</span><span role="columnheader">ویرایش</span><span role="columnheader">کارها</span></div>
			${rows.map((p) => `<div class="tp-tr${p.status === 'trash' ? ' is-trash' : ''}" role="row" data-title="${esc(p.title.raw)}"><span role="cell" class="tp-title" data-label="عنوان"><a href="${wpEditUrl(p.id)}">${esc(p.title.raw)}</a>${p.template || LOCKED_PAGES.includes(decodeURIComponent(p.slug)) ? '<small>برگهٔ اصلی سایت</small>' : ''}</span>
				<span role="cell" data-label="وضعیت">${statusPill(p.status)}</span><span role="cell" data-label="ویرایش">${jdate(p.modified)}</span>
				<span role="cell" class="tp-actions">${p.status === 'trash' ? postMenu(p, 'pages') : `${p.status === 'draft' ? `<button type="button" class="tp-btn gold sm" data-publish="${p.id}">${icon('globe', 15)}<span>انتشار</span></button>` : ''}
					<a class="tp-btn ghost sm" href="${wpEditUrl(p.id)}">${icon('edit', 15)}<span>ویرایش</span></a>${p.status === 'publish' ? `<a class="tp-icon" href="${esc(p.link)}" target="_blank" rel="noopener" aria-label="دیدن ${esc(p.title.raw)}" title="دیدن در سایت">${icon('eye')}</a>` : ''}${postMenu(p, 'pages')}`}</span></div>`).join('')}
			</div></section>`;
		main.querySelectorAll('[data-publish]').forEach((b) => b.addEventListener('click', async () => {
			if (!(await ask('برگه منتشر شود؟', 'این برگه برای همه دیده می‌شود. متنش را خوانده‌اید؟', { icon: 'globe', ok: 'منتشر کن' }))) return;
			busy(b, async () => { await api({ path: '/wp/v2/pages/' + b.dataset.publish, method: 'POST', data: { status: 'publish' } }); toast('برگه منتشر شد.'); loadOverview(); pages(); });
		}));
		wireMenus(main, () => pages().catch(fail));
	}

	/* ---------- settings ---------- */
	async function settings() {
		if (!C.isAdmin) { main.innerHTML = empty('فقط مدیر کل', 'تنظیمات سایت را فقط کاربر مدیر می‌تواند عوض کند.'); return; }
		main.innerHTML = loading(4);
		const s = await api({ path: '/wp/v2/settings' });
		main.innerHTML = `<section class="tp-card"><h2>تنظیمات سایت</h2><form class="tp-form">
				<label><span>نام سایت</span><input name="title" required value="${esc(s.title)}"></label>
				<label><span>شعار زیر نام</span><input name="description" value="${esc(s.description)}"></label>
				<label><span>تعداد مقاله در هر صفحهٔ فهرست</span><input name="posts_per_page" type="number" min="1" max="50" required value="${esc(s.posts_per_page)}"><small>بین ۱ تا ۵۰</small></label>
				<div class="tp-savebar is-stick"><button class="tp-btn gold" type="submit">${icon('ok')}<span>ذخیرهٔ تنظیمات</span></button></div></form></section>
			<section class="tp-card"><h2>بقیهٔ تنظیمات وردپرس</h2><div class="tp-quick">${[['options-general.php', 'عمومی'], ['options-reading.php', 'خواندن'], ['options-permalink.php', 'پیوندهای یکتا'], ['options-privacy.php', 'حریم خصوصی'], ['profile.php', 'نمایه و رمز من'], ['tools.php', 'ابزارها']].map(([u, l]) => `<a class="tp-btn ghost" href="${esc(C.admin + u)}">${l}</a>`).join('')}</div></section>`;
		const f = main.querySelector('form');
		f.addEventListener('submit', (e) => { e.preventDefault(); busy(f.querySelector('[type=submit]'), async () => { await api({ path: '/wp/v2/settings', method: 'POST', data: { title: f.title.value, description: f.description.value, posts_per_page: Number(f.posts_per_page.value) } }); toast('تنظیمات ذخیره شد.'); }); });
	}

	/* ============================================================
	   Writing page (2026-11-17): a calm editor for new and existing articles, instead of WordPress's block editor.
	   Patterns after 21st.dev components (catalogue descriptions): "Rich Text Editor" (toolbar, Markdown-style shortcuts,
	   inline link field instead of a browser prompt) and "File Dropzone" (drag-and-drop with preview and checks).
	   Saves through WordPress's own REST API; WordPress keeps revisions of every saved version.
	   ============================================================ */
	const W = { id: 0, dirty: false, status: 'draft', saving: false, timer: 0, media: 0, mediaUrl: '', tags: [], showcase: '', post: null };
	const ZWNJ = '‌';
	async function write(params) {
		Object.assign(W, { id: Number(params.id) || 0, dirty: false, status: 'draft', media: 0, mediaUrl: '', tags: [], showcase: '', post: null });
		main.innerHTML = loading(6);
		await Promise.all([S.cats.length ? null : loadCats(), S.tags.length ? null : loadTags()]);
		let p = null;
		if (W.id) {
			p = await api({ path: `/wp/v2/posts/${W.id}?context=edit&_fields=id,title,content,excerpt,status,categories,tags,featured_media,slug,date,date_gmt,modified,link,sticky,takht` });
			ordered(p); W.post = p; W.status = p.status; W.media = p.featured_media || 0;
			W.tags = p.tags.map((id) => (S.tags.find((t) => t.id === id) || {}).name).filter(Boolean);
			if (p.tags.length && W.tags.length < p.tags.length) {
				const extra = await api({ path: '/wp/v2/tags?' + qs({ include: p.tags.join(','), per_page: 100, _fields: 'id,name' }) });
				W.tags = extra.map((t) => t.name);
			}
			if (W.media) { try { const m = await api({ path: `/wp/v2/media/${W.media}?_fields=source_url,media_details` }); W.mediaUrl = (m.media_details && m.media_details.sizes && (m.media_details.sizes.medium_large || m.media_details.sizes.large || {}).source_url) || m.source_url; } catch (e) { W.media = 0; } }
		}
		const local = readLocal();
		const isNew = !W.id;
		const title = p ? p.title.raw : '', body = p ? p.content.raw : '', excerpt = p ? p.excerpt.raw : '';
		const cat = p ? p.categories[0] : 0;
		const sched = p && p.status === 'future' ? p.date.slice(0, 16) : '';
		main.innerHTML = `
			<div class="tp-write${paperOn() ? ' is-paper' : ''}" style="--tp-wz:${WSIZES[wsize()]}">
				<header class="tp-wbar">
					<a class="tp-btn ghost sm" href="#articles">${icon('up', 16)}<span>مقاله‌ها</span></a>
					<span class="tp-wstate"><em class="tp-pill ${(STATUS[W.status] || ['', 'dim'])[1]}">${isNew ? 'مقالهٔ تازه' : (STATUS[W.status] || [W.status])[0]}</em><small data-saved>${isNew ? 'هنوز ذخیره نشده' : 'آخرین ذخیره: ' + jtime(new Date().toISOString())}</small></span>
					<span class="tp-wbar-actions">
						<button type="button" class="tp-btn ghost sm tp-paperbtn" data-paper aria-pressed="${paperOn()}" title="صفحهٔ کاغذی روشن برای نوشتن طولانی (چشم کمتر خسته می‌شود)">${icon('page', 15)}<span>کاغذی</span></button>
						<button type="button" class="tp-icon" data-focus title="حالت تمرکز (فقط متن)" aria-label="حالت تمرکز">${icon('eye')}</button>
						<a class="tp-btn ghost sm" data-preview href="#" target="_blank" rel="noopener" ${W.id ? '' : 'hidden'}>${icon('out', 15)}<span>پیش‌نمایش</span></a>
						<button type="button" class="tp-btn ghost sm" data-save="draft">${icon('draft', 15)}<span>ذخیرهٔ پیش‌نویس</span></button>
						<button type="button" class="tp-btn gold" data-save="publish">${icon('globe', 16)}<span>${W.status === 'publish' ? 'به‌روزرسانی' : 'انتشار'}</span></button>
					</span>
				</header>
				${local && local.t > (p ? Date.parse(p.modified || 0) || 0 : 0) && (local.title !== title || local.html !== body) ? `<div class="tp-recover">${icon('undo', 18)}<span>نسخهٔ ذخیره‌نشده‌ای از ${jtime(new Date(local.t).toISOString())} در همین مرورگر پیدا شد.</span><button type="button" class="tp-btn gold sm" data-recover>بازیابی</button><button type="button" class="tp-btn ghost sm" data-drop>نادیده بگیر</button></div>` : ''}
				<div class="tp-wgrid">
					<section class="tp-wmain">
						<textarea class="tp-wtitle" rows="1" placeholder="عنوان مقاله" aria-label="عنوان مقاله">${esc(title)}</textarea>
						<textarea class="tp-wlead" rows="2" placeholder="لید یا خلاصهٔ کوتاه (در کارت‌ها و اشتراک‌گذاری دیده می‌شود)" aria-label="خلاصه">${esc(excerpt)}</textarea>
						<div class="tp-toolbar" role="toolbar" aria-label="قالب‌بندی متن">
							<select data-block aria-label="نوع بند"><option value="p">متن</option><option value="h2">تیتر بزرگ</option><option value="h3">تیتر کوچک</option><option value="blockquote">نقل‌قول</option></select>
							<span class="tp-tsep"></span>
							${[['bold', 'B', 'پررنگ (Ctrl+B)'], ['italic', 'I', 'کج (Ctrl+I)'], ['underline', 'U', 'زیرخط (Ctrl+U)']].map(([c, l, t]) => `<button type="button" data-cmd="${c}" title="${t}" aria-label="${t}"><b class="tp-t-${c}">${l}</b></button>`).join('')}
							<span class="tp-tsep"></span>
							<button type="button" data-cmd="insertUnorderedList" title="فهرست نقطه‌ای" aria-label="فهرست نقطه‌ای">${icon('sort', 17)}</button>
							<button type="button" data-cmd="insertOrderedList" title="فهرست شماره‌دار" aria-label="فهرست شماره‌دار"><b>۱.</b></button>
							<span class="tp-tsep"></span>
							<span class="tp-colwrap tp-fswrap">
								<button type="button" data-fsbtn title="اندازهٔ نوشتهٔ انتخاب‌شده" aria-label="اندازهٔ نوشتهٔ انتخاب‌شده" aria-haspopup="dialog" aria-expanded="false"><b class="tp-fsnow" data-fsnow>۱۷</b>${icon('down', 13)}</button>
								<div class="tp-colpop tp-fspop" role="dialog" aria-label="اندازهٔ نوشته" hidden>
									<div class="tp-fsstep"><button type="button" data-fsstep="-1" title="یک پله کوچک‌تر" aria-label="یک پله کوچک‌تر"><b>−</b></button><output data-fsval>۱۷ (عادی)</output><button type="button" data-fsstep="1" title="یک پله بزرگ‌تر" aria-label="یک پله بزرگ‌تر"><b>+</b></button></div>
									<div class="tp-fsgrid" data-fsgrid></div>
									<div class="tp-colfoot"><span class="tp-fine">متن عادی ۱۷ است. این پنجره تا وقتی خودتان ببندید باز می‌ماند.</span><button type="button" class="tp-colnone" data-fs="0">${icon('x', 13)}<span>عادی (۱۷)</span></button></div>
								</div>
							</span>
							<button type="button" data-cmd="justifyRight" title="راست‌چین" aria-label="راست‌چین">${icon('alr', 17)}</button>
							<button type="button" data-cmd="justifyCenter" title="وسط‌چین" aria-label="وسط‌چین">${icon('alc', 17)}</button>
							<button type="button" data-cmd="justifyLeft" title="چپ‌چین" aria-label="چپ‌چین">${icon('all', 17)}</button>
							<span class="tp-tsep"></span>
							<button type="button" data-link title="پیوند (Ctrl+K)" aria-label="پیوند">${icon('link', 17)}</button>
							<button type="button" data-img title="افزودن عکس به متن" aria-label="افزودن عکس">${icon('photo', 17)}</button>
							<span class="tp-colwrap tp-tblwrap">
								<button type="button" data-tbl title="جدول" aria-label="جدول" aria-haspopup="dialog" aria-expanded="false">${icon('table', 17)}</button>
								<div class="tp-colpop tp-tblpop" role="dialog" aria-label="جدول" hidden>
									<div data-tblnew>
										<p class="tp-tblhint">جدول تازه: اندازه را انتخاب کنید <b data-tblsize>۳ × ۳</b></p>
										<div class="tp-tblgrid" data-tblgrid></div>
										<button type="button" class="tp-tblconv" data-tblconv>${icon('table', 15)}<span>تبدیل سطرهای انتخاب‌شده به جدول</span></button>
										<p class="tp-tblhint small">چند سطر را انتخاب کنید؛ هر جا چهار فاصله یا بیشتر پشت سر هم (یا Tab) باشد، ستون جدا می‌شود.</p>
									</div>
									<div data-tbledit hidden>
										<p class="tp-tblhint">این جدول</p>
										<div class="tp-tblacts">
											<button type="button" data-tact="rowB">+ سطر بالا</button><button type="button" data-tact="rowA">+ سطر پایین</button>
											<button type="button" data-tact="colB">+ ستون قبل</button><button type="button" data-tact="colA">+ ستون بعد</button>
											<button type="button" data-tact="rowX">− حذف سطر</button><button type="button" data-tact="colX">− حذف ستون</button>
											<button type="button" data-tact="head">سطر عنوان</button><button type="button" data-tact="spec">ستون اول برچسب</button>
											<button type="button" data-tact="cap">عنوان جدول</button><button type="button" data-tact="dir">چپ‌به‌راست</button>
										</div>
										<button type="button" class="tp-tbldel" data-tact="del">${icon('trash', 14)}<span>حذف کل جدول</span></button>
									</div>
								</div>
							</span>
							<button type="button" data-cmd="insertHorizontalRule" title="خط جداکننده" aria-label="خط جداکننده"><b>—</b></button>
							<span class="tp-tsep"></span>
							<button type="button" data-zwnj title="نیم‌فاصله (Shift+Space)" aria-label="نیم‌فاصله"><b>‌|‌</b></button>
							<button type="button" data-fixfa title="یکسان‌سازی ی و ک عربی و اعداد فارسی" aria-label="یکسان‌سازی حروف فارسی"><b>ی‌ک</b></button>
							<button type="button" data-cmd="removeFormat" title="پاک کردن قالب‌بندی" aria-label="پاک کردن قالب‌بندی">${icon('x', 16)}</button>
							<span class="tp-tsep"></span>
							<span class="tp-colwrap tp-clrwrap">
								<button type="button" data-colors title="رنگ نوشته و رنگ زمینه" aria-label="رنگ" aria-haspopup="dialog" aria-expanded="false"><span class="tp-colbtn"><b>آ</b><i data-colnow></i></span></button>
								<div class="tp-colpop tp-clrpop" role="dialog" aria-label="رنگ" hidden>
									<div class="tp-coltabs" role="tablist"><button type="button" role="tab" data-coltab="fore" aria-selected="true">رنگ نوشته</button><button type="button" role="tab" data-coltab="back" aria-selected="false">رنگ زمینه</button></div>
									<div class="tp-colgrid" data-colgrid></div>
									<div class="tp-colfoot"><label class="tp-colpick" title="رنگ دلخواه"><input type="color" data-colpick value="#f1d27a"><span>رنگ دلخواه</span></label><button type="button" class="tp-colnone" data-colnone>${icon('x', 13)}<span>بدون رنگ</span></button></div>
								</div>
							</span>
							<span class="tp-tsep"></span>
							<button type="button" data-tsize="-1" title="کوچک‌تر کردن نوشتهٔ این صفحه (فقط برای خودتان)" aria-label="کوچک‌تر کردن نوشته"><b class="tp-t-sz">A−</b></button>
							<button type="button" data-tsize="1" title="بزرگ‌تر کردن نوشتهٔ این صفحه (فقط برای خودتان)" aria-label="بزرگ‌تر کردن نوشته"><b class="tp-t-sz big">A+</b></button>
							<span class="tp-tsep"></span>
							<button type="button" data-cmd="undo" title="برگشت (Ctrl+Z)" aria-label="برگشت">${icon('undo', 17)}</button>
							<input type="file" accept="image/*" data-imgfile hidden>
						</div>
						<form class="tp-linkbox" hidden><input name="url" dir="ltr" placeholder="https://… یا نشانی یک مقالهٔ سایت" aria-label="نشانی پیوند"><button class="tp-btn gold sm" type="submit">افزودن</button><button class="tp-btn ghost sm" type="button" data-unlink>برداشتن پیوند</button></form>
						<div class="tp-editor" contenteditable="true" dir="rtl" role="textbox" aria-multiline="true" aria-label="متن مقاله" data-ph="متن را اینجا بنویسید… میان‌بُرها: «## » تیتر، «> » نقل‌قول، «- » فهرست. عکس را می‌توانید همین‌جا بکشید و رها کنید.">${body || '<p><br></p>'}</div>
						<footer class="tp-wfoot"><span data-words>۰ کلمه</span><span data-read></span><span class="tp-fine">Ctrl+S ذخیره · Shift+Space نیم‌فاصله</span></footer>
					</section>
					<aside class="tp-wside">
						${p ? `<section class="tp-wcard tp-facts"><h3>این مقاله</h3><dl>
							<dt>تاریخ انتشار</dt><dd>${p.status === 'publish' || p.status === 'future' || p.status === 'private' ? jdate(p.date) : (p.date_gmt && !/^0000/.test(p.date_gmt) ? jdate(p.date) + ' <small>(هنوز منتشر نشده)</small>' : '<small>هنوز منتشر نشده</small>')}</dd>
							<dt>آخرین ویرایش</dt><dd>${jdate(p.modified)}</dd>
							<dt>بازدید</dt><dd><b>${num(p.takht ? p.takht.hits : 0)}</b></dd>
							${p.takht && p.takht.joomla_id ? `<dt>شمارهٔ جوملا</dt><dd>${fa(p.takht.joomla_id)}</dd>` : ''}</dl>
							<p class="tp-fine">ویرایش، تاریخ انتشار و بازدیدها را عوض نمی‌کند؛ فقط «آخرین ویرایش» به‌روز می‌شود.</p></section>` : ''}
						<section class="tp-wcard"><h3>انتشار</h3>
							<label class="tp-radio"><input type="radio" name="when" value="now" ${sched ? '' : 'checked'}><span>همین حالا</span></label>
							<label class="tp-radio"><input type="radio" name="when" value="later" ${sched ? 'checked' : ''}><span>زمان‌بندی</span></label>
							<input type="datetime-local" name="date" value="${esc(sched)}" ${sched ? '' : 'hidden'} aria-label="زمان انتشار">
							<ul class="tp-check-list" data-checks></ul></section>
						<section class="tp-wcard"><h3>دسته</h3><select name="cat">${catOptions(cat, 'انتخاب دسته…')}</select>
							<div class="tp-wextra" data-extra-wrap><small>دسته‌های دیگرِ این مقاله (وصل‌شده):</small><span data-extra></span>
								<select name="addcat" aria-label="وصل کردن به دستهٔ دیگر">${catOptions(0, '+ وصل کردن به دستهٔ دیگر…')}</select></div></section>
						<section class="tp-wcard"><h3>برچسب باشگاه</h3><div class="tp-chipbox"><span data-chips></span><input name="tag" list="tp-wtags" placeholder="نام باشگاه + Enter"><datalist id="tp-wtags">${S.tags.map((t) => `<option value="${esc(t.name)}">`).join('')}</datalist></div></section>
						<section class="tp-wcard"><h3>عکس اصلی</h3>
							<label class="tp-drop${W.mediaUrl ? ' has' : ''}" data-dropzone>${W.mediaUrl ? `<img src="${esc(W.mediaUrl)}" alt="">` : ''}<span>${icon('upload', 22)}<b>عکس را اینجا بکشید یا بزنید</b><small>JPG یا PNG، تا ۸ مگابایت. در کارت‌ها و بالای مقاله دیده می‌شود.</small></span><input type="file" accept="image/*" hidden data-leadfile></label>
							<button type="button" class="tp-btn ghost sm" data-unlead ${W.media ? '' : 'hidden'}>${icon('x', 14)}<span>برداشتن عکس</span></button></section>
						<section class="tp-wcard"><h3>صفحهٔ اول</h3>
							<select name="show"><option value="">عادی (در تازه‌ها به ترتیب تاریخ)</option><option value="pick">برگزیدهٔ ویترین</option><option value="featured">مقالهٔ ویژهٔ ویترین (کارت بزرگ)</option></select>
							<label class="tp-check"><input type="checkbox" name="sticky" ${p && p.sticky ? 'checked' : ''}><span>سنجاق</span></label></section>
						<details class="tp-wcard"><summary>پیشرفته</summary>
							<label><span>نشانی (اختیاری)</span><input name="slug" value="${esc(p ? decodeURIComponent(p.slug) : '')}" placeholder="خودکار از روی عنوان"></label>
							<p class="tp-fine"><a href="${esc(C.admin)}${W.id ? `post.php?post=${W.id}&action=edit` : 'post-new.php?wp=1'}">باز کردن در ویرایشگر وردپرس</a></p></details>
					</aside>
				</div>
			</div>`;

		const $ = (s) => main.querySelector(s);
		if (p) twinCheck(p);
		const ed = $('.tp-editor'), ti = $('.tp-wtitle'), le = $('.tp-wlead');
		const grow = (t) => { t.style.height = 'auto'; t.style.height = t.scrollHeight + 'px'; };
		[ti, le].forEach((t) => { grow(t); t.addEventListener('input', () => { grow(t); touch(); }); });
		document.execCommand('defaultParagraphSeparator', false, 'p');
		paintChips(); stats(); checks(); updatePreview();

		// recovery from the browser's own copy
		const rec = $('[data-recover]');
		if (rec) {
			rec.addEventListener('click', () => { ti.value = local.title; le.value = local.lead || ''; ed.innerHTML = local.html; grow(ti); grow(le); $('.tp-recover').remove(); touch(); toast('نسخهٔ ذخیره‌نشده برگردانده شد.'); });
			$('[data-drop]').addEventListener('click', () => { dropLocal(); $('.tp-recover').remove(); });
		}

		/* --- editor behaviour --- */
		let range = null;
		const keep = () => { const s = getSelection(); if (s.rangeCount && ed.contains(s.anchorNode)) range = s.getRangeAt(0).cloneRange(); };
		const restore = () => { ed.focus(); if (range) { const s = getSelection(); s.removeAllRanges(); s.addRange(range); } };
		ed.addEventListener('keyup', keep); ed.addEventListener('mouseup', keep); ed.addEventListener('input', () => { keep(); touch(); markdown(); });
		document.addEventListener('selectionchange', syncToolbar);
		ed.addEventListener('keydown', (e) => {
			if (e.key === ' ' && e.shiftKey) { e.preventDefault(); document.execCommand('insertText', false, ZWNJ); }
			if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); openLink(); }
		});
		// Markdown-style shortcuts at the start of a paragraph
		function markdown() {
			const s = getSelection(); if (!s.rangeCount) return;
			let n = s.anchorNode; if (n.nodeType === 3) n = n.parentNode;
			const blk = n.closest && n.closest('p,div'); if (!blk || !ed.contains(blk)) return;
			const t = blk.textContent;
			const rules = [[/^##\s$/, 'h2'], [/^###\s$/, 'h3'], [/^>\s$/, 'blockquote'], [/^[-*]\s$/, 'ul'], [/^(1|۱)[.)]\s$/, 'ol']];
			for (const [re, tag] of rules) {
				if (!re.test(t.replace(/ /g, ' '))) continue;
				if (tag === 'ul' || tag === 'ol') { // build the list in place of the paragraph (no <ul> inside <p>)
					const list = document.createElement(tag), li = document.createElement('li');
					li.appendChild(document.createElement('br')); list.appendChild(li); blk.replaceWith(list);
					const lr = document.createRange(); lr.setStart(li, 0); lr.collapse(true); s.removeAllRanges(); s.addRange(lr);
					keep(); syncToolbar(); return;
				}
				blk.textContent = ''; blk.appendChild(document.createElement('br'));
				const r = document.createRange(); r.setStart(blk, 0); r.collapse(true); s.removeAllRanges(); s.addRange(r);
				// a formatting command issued inside the input event is ignored by the browser: run it right after
				setTimeout(() => {
					if (tag === 'ul') document.execCommand('insertUnorderedList'); else if (tag === 'ol') document.execCommand('insertOrderedList'); else document.execCommand('formatBlock', false, tag);
					keep(); syncToolbar();
				}, 0);
				return;
			}
		}
		/* Chrome's list buttons put the new list inside the paragraph (<p><ul>…</ul></p>), which is invalid HTML and shows
		   with broken spacing on the site (found 2026-11-26). Lift every such list out of its paragraph; text before it stays
		   in the paragraph, text after it goes into a new one. With keepSel the caret/selection is put back where it was. */
		function liftLists(root) {
			let moved = false;
			root.querySelectorAll('p > ul, p > ol, div > ul, div > ol').forEach((L) => {
				const p = L.parentNode; if (p === root || !root.contains(p)) return;
				const after = document.createElement(p.nodeName);
				while (L.nextSibling) after.appendChild(L.nextSibling);
				p.after(L);
				if (after.textContent.trim() || after.querySelector('img')) L.after(after);
				if (!p.textContent.trim() && !p.querySelector('img')) p.remove();
				moved = true;
			});
			return moved;
		}
		/* After a list button. Turning a list OFF, Chrome leaves the lines loose in the editor as
		   <span style="font-family:…; background-color:…">text</span><br> — the editor's own font and dark background would be
		   saved into the article. Only the nodes the command itself created (not in `before`) are tidied: the copied style is
		   dropped and each line becomes a paragraph. The selection is put back where it was. */
		function tidyList(before) {
			const s = getSelection(), r0 = s.rangeCount ? s.getRangeAt(0) : null;
			const mark = r0 && [r0.startContainer, r0.startOffset, r0.endContainer, r0.endOffset];
			let moved = liftLists(ed);
			const fresh = new Set([...ed.childNodes].filter((n) => !before.has(n)));
			fresh.forEach((n) => {
				if (n.nodeType !== 1) return;
				[n, ...n.querySelectorAll('span')].forEach((sp) => {
					if (sp.nodeName !== 'SPAN' || !/font-family/i.test(sp.getAttribute('style') || '')) return;
					sp.removeAttribute('style'); moved = true;
					if (!sp.attributes.length) { if (fresh.has(sp)) { sp.childNodes.forEach((c) => fresh.add(c)); fresh.delete(sp); } sp.replaceWith(...sp.childNodes); }
				});
			});
			let run = [];
			const flush = () => {
				if (run.some((n) => fresh.has(n)) && run.some((n) => (n.nodeType === 3 ? n.nodeValue.trim() : true))) {
					const p = document.createElement('p'); run[0].before(p); run.forEach((n) => p.appendChild(n)); moved = true;
				}
				run = [];
			};
			[...ed.childNodes].forEach((n) => {
				if (n.nodeType === 1 && /^(P|DIV|H[1-6]|UL|OL|TABLE|FIGURE|BLOCKQUOTE|HR|PRE)$/.test(n.nodeName)) flush();
				else if (n.nodeName === 'BR') { const ours = run.some((x) => fresh.has(x)); flush(); if (ours && fresh.has(n)) { n.remove(); moved = true; } }
				else if (n.nodeType === 3 || n.nodeType === 1) run.push(n);
			});
			flush();
			if (moved && mark && ed.contains(mark[0]) && ed.contains(mark[2])) {
				const len = (n) => (n.nodeType === 3 ? n.length : n.childNodes.length);
				const r = document.createRange();
				r.setStart(mark[0], Math.min(mark[1], len(mark[0]))); r.setEnd(mark[2], Math.min(mark[3], len(mark[2])));
				s.removeAllRanges(); s.addRange(r);
			}
		}
		/* toolbar shows the state of the selected text (2026-12-01, owner: «روی هر متن سلکت شد باید نوار بالا وضعیتشو نشون بده»):
		   bold / italic / underline / lists / alignment from the text itself (computed style, so old <strong>, <b> and
		   font-weight spans count), block kind, size (tg-fs), and the colour swatch shows the text's own colour. */
		function syncToolbar() {
			if (!ed.isConnected) { document.removeEventListener('selectionchange', syncToolbar); return; }
			const s = getSelection(); if (!s.rangeCount || !ed.contains(s.anchorNode)) return;
			const el = elAt(s.getRangeAt(0)) || ed, cs = getComputedStyle(el);
			const blk = el.closest('p,h1,h2,h3,h4,blockquote,li,div,figure,td,th') || ed, ba = getComputedStyle(blk).textAlign;
			const st = {
				bold: parseInt(cs.fontWeight, 10) >= 600,
				italic: cs.fontStyle === 'italic',
				underline: !!el.closest('u') || /underline/.test(cs.textDecorationLine) || document.queryCommandState('underline'),
				insertUnorderedList: !!el.closest('ul'),
				insertOrderedList: !!el.closest('ol'),
				justifyCenter: ba === 'center',
				justifyLeft: ba === 'left' || ba === 'end',
				justifyRight: ba === 'right' || (ba === 'start' && !!blk.getAttribute('style') && /text-align/.test(blk.getAttribute('style'))),
			};
			Object.keys(st).forEach((c) => { const b = main.querySelector(`[data-cmd="${c}"]`); if (b) b.classList.toggle('on', st[c]); });
			const v = (el.closest('h2,h3,blockquote') || { nodeName: 'p' }).nodeName.toLowerCase();
			$('[data-block]').value = ['h2', 'h3', 'blockquote'].includes(v) ? v : 'p';
			const n = sizeOf(el), fn = $('[data-fsnow]'), fsb = $('[data-fsbtn]'), cp = $('.tp-clrpop'), fp = $('.tp-fspop');
			if (fn) { fn.textContent = fa(n || baseOf(el)); fsb.classList.toggle('has-val', !!n); fsb.title = n ? 'اندازهٔ این نوشته: ' + fa(n) : 'اندازهٔ عادی همین نوشته: ' + fa(baseOf(el)); }
			if (fp && !fp.hidden) paintSize();
			const ink = el.closest('[style*="color"]'), now = $('[data-colnow]');
			const fg = ink && ed.contains(ink) && ink.style.color && !/inherit|initial/.test(ink.style.color) ? ink.style.color : '';
			if (now) now.style.background = fg || '';
			$('[data-colors]').classList.toggle('has-val', !!fg);
			if (cp && !cp.hidden) markSwatch();
		}
		main.querySelectorAll('[data-cmd]').forEach((b) => b.addEventListener('mousedown', (e) => {
			e.preventDefault(); restore();
			const list = /List$/.test(b.dataset.cmd), before = list ? new Set(ed.childNodes) : null;
			document.execCommand(b.dataset.cmd, false, null);
			if (list) tidyList(before);
			keep(); touch(); syncToolbar();
		}));
		$('[data-block]').addEventListener('change', (e) => { restore(); document.execCommand('formatBlock', false, e.target.value); touch(); });
		/* 2026-12-01 (owner: «دکمه برای تغییر سایز یک متن خاص سلکت شده»; round 2: show the size of the selected text, and the
		   box must stay open until the writer closes it). Font size of the selected text: the browser's own fontSize command
		   only knows 7 steps, so it marks the selection with <font size="7"> and those (only the ones made now) become
		   <span class="tg-fs" style="font-size:Npx">; the site keeps tg-fs sizes (theme tg_keep_ink). The new text stays
		   selected, so another size or a step can follow. «عادی» takes the size off the selected text. */
		/* round 3 (owner: «عادی یعنی چند؟»): every size is a real number. The site's text follows the visitor's own browser
		   setting (rem), so a size is stored relative to the text it sits in — font-size in em plus data-fs="N" — where N is
		   the size in a standard browser: normal text 17, small heading 20, large heading 26, quote 19 (measured on the
		   site). The same text therefore looks alike on the site, in any browser and in this editor. */
		const FSIZES = [10, 12, 14, 16, 17, 18, 20, 22, 24, 26, 28, 32, 36, 40, 48];
		const baseOf = (el) => { const bl = el && el.closest && el.closest('h2,h3,blockquote'); return bl && ed.contains(bl) ? ({ H2: 26, H3: 20, BLOCKQUOTE: 19 })[bl.nodeName] : 17; };
		const fsw = $('.tp-fswrap'), fsbtn = $('[data-fsbtn]'), fspop = $('.tp-fspop'), fsgrid = $('[data-fsgrid]');
		fsgrid.innerHTML = FSIZES.map((n) => `<button type="button" data-fs="${n}" style="--fs:${Math.min(n, 26)}px" aria-label="اندازهٔ ${fa(n)}">${fa(n)}</button>`).join('');
		const elAt = (r) => { if (!r) return null; const n = r.startContainer; const el = n.nodeType === 3 ? n.parentNode : (n.childNodes[r.startOffset] && n.childNodes[r.startOffset].nodeType === 1 ? n.childNodes[r.startOffset] : n); return el && ed.contains(el) ? el : null; };
		const sizeOf = (el) => { // the chosen size of this text (0 = none chosen)
			const s = el && el.closest && el.closest('span.tg-fs'); if (!s || !ed.contains(s)) return 0;
			if (s.dataset.fs) return Number(s.dataset.fs) || 0;
			const f = s.style.fontSize || '';
			if (/px$/.test(f)) return parseInt(f, 10) || 0;
			if (/em$/.test(f)) return Math.round(parseFloat(f) * baseOf(s.parentNode));
			return 0;
		};
		const shownSize = (el) => sizeOf(el) || baseOf(el);
		function paintSize() {
			const el = elAt(range), cur = sizeOf(el), base = baseOf(el), now = cur || base;
			$('[data-fsval]').textContent = fa(now) + (cur ? '' : ' (عادی)');
			fspop.querySelectorAll('[data-fs]').forEach((x) => x.classList.toggle('is-on', Number(x.dataset.fs) === now && x.dataset.fs !== '0'));
			const nb = fspop.querySelector('[data-fs="0"] span'); if (nb) nb.textContent = 'عادی (' + fa(base) + ')';
		}
		function openSize(open) {
			if (open) { keep(); openColors(false); }
			fspop.hidden = !open; fsbtn.setAttribute('aria-expanded', String(open)); fsbtn.classList.toggle('on', open);
			if (open) paintSize();
		}
		fsbtn.addEventListener('mousedown', (e) => { e.preventDefault(); openSize(fspop.hidden); });
		document.addEventListener('mousedown', function off(e) { if (!fsw.isConnected) { document.removeEventListener('mousedown', off); return; } if (!fspop.hidden && !fsw.contains(e.target)) openSize(false); });
		fspop.addEventListener('mousedown', (e) => {
			const b = e.target.closest('[data-fs],[data-fsstep]'); if (!b) return;
			e.preventDefault();
			if (b.dataset.fsstep) {
				const cur = shownSize(elAt(range)), up = b.dataset.fsstep === '1';
				const next = up ? FSIZES.find((n) => n > cur) : FSIZES.slice().reverse().find((n) => n < cur);
				if (next) applySize(next);
			} else applySize(Number(b.dataset.fs));
		});
		function applySize(v) {
			if (!range || range.collapsed || !ed.contains(range.commonAncestorContainer)) { toast('اول بخشی از متن را انتخاب کنید، بعد اندازه را بزنید.', true); return; }
			restore();
			if (!v) {
				const r0 = range;
				ed.querySelectorAll('span.tg-fs').forEach((n) => {
					if (!r0.intersectsNode(n)) return;
					n.style.removeProperty('font-size'); n.classList.remove('tg-fs');
					if (!n.classList.length) n.removeAttribute('class');
					if (!n.getAttribute('style') || !n.getAttribute('style').trim()) n.removeAttribute('style');
					if (!n.attributes.length) n.replaceWith(...n.childNodes);
				});
				keep(); touch(); paintSize(); syncToolbar(); return;
			}
			const before = new Set(ed.querySelectorAll('font[size="7"]')), made = [];
			document.execCommand('styleWithCSS', false, false);
			document.execCommand('fontSize', false, '7');
			ed.querySelectorAll('font[size="7"]').forEach((f) => {
				if (before.has(f)) return;
				const s = document.createElement('span');
				s.className = 'tg-fs'; s.dataset.fs = String(v); s.style.fontSize = +(v / baseOf(f)).toFixed(4) + 'em';
				if (f.getAttribute('color')) s.style.color = f.getAttribute('color');
				s.append(...f.childNodes); f.replaceWith(s);
				s.querySelectorAll('span.tg-fs').forEach((inner) => { inner.style.removeProperty('font-size'); inner.classList.remove('tg-fs'); if (!inner.classList.length) inner.removeAttribute('class'); if (!inner.getAttribute('style')) inner.removeAttribute('style'); if (!inner.attributes.length) inner.replaceWith(...inner.childNodes); });
				made.push(s);
			});
			if (made.length) { // keep the same text selected for the next choice
				const r = document.createRange(), last = made[made.length - 1];
				r.setStart(made[0], 0); r.setEnd(last, last.childNodes.length);
				const s = getSelection(); s.removeAllRanges(); s.addRange(r);
			}
			keep(); touch(); paintSize(); syncToolbar();
		}
		/* 2026-12-01 (owner: «یه ضربدری کنار هر عکسی که توی نوشتار مقاله میزاریم»): a × appears on the photo under the pointer
		   (or the photo tapped on a phone) and takes that photo out of the text with its caption. It is done as an edit
		   (execCommand delete), so Ctrl+Z and «برگرداندن» bring it back; the file stays in the media library. The button
		   lives outside the text, so it is never saved into the article. */
		const imx = document.createElement('button');
		imx.type = 'button'; imx.className = 'tp-imgx'; imx.hidden = true;
		imx.title = 'حذف این عکس از متن'; imx.setAttribute('aria-label', 'حذف این عکس از متن');
		imx.innerHTML = icon('x', 18);
		document.body.appendChild(imx);
		let imxFor = null, imxHide = 0;
		const imxPlace = () => {
			if (!imxFor || !imxFor.isConnected || !ed.isConnected) { imx.hidden = true; imxFor = null; return; }
			const r = imxFor.getBoundingClientRect();
			if (r.bottom < 0 || r.top > innerHeight) { imx.hidden = true; return; }
			imx.style.top = Math.max(6, r.top + 10) + 'px'; imx.style.left = (r.left + 10) + 'px'; imx.hidden = false;
		};
		const imxShow = (img) => { clearTimeout(imxHide); imxFor = img; imxPlace(); };
		ed.addEventListener('mouseover', (e) => { const img = e.target.closest && e.target.closest('img'); if (img && ed.contains(img) && !img.closest('.tp-uploading')) imxShow(img); });
		ed.addEventListener('mouseout', (e) => { if (e.target.closest && e.target.closest('img') && e.relatedTarget !== imx) imxHide = setTimeout(() => { imx.hidden = true; }, 350); });
		ed.addEventListener('click', (e) => { const img = e.target.closest && e.target.closest('img'); if (img && ed.contains(img)) imxShow(img); });
		imx.addEventListener('mouseenter', () => clearTimeout(imxHide));
		imx.addEventListener('mouseleave', () => { imxHide = setTimeout(() => { imx.hidden = true; }, 350); });
		addEventListener('scroll', imxPlace, true); addEventListener('resize', imxPlace);
		imx.addEventListener('mousedown', (e) => e.preventDefault());
		imx.addEventListener('click', () => {
			const img = imxFor; if (!img || !ed.contains(img)) return;
			const fig = img.closest('figure'), node = fig && ed.contains(fig) ? fig : (img.parentNode && img.parentNode.nodeName === 'A' ? img.parentNode : img);
			ed.focus();
			const r = document.createRange(); r.selectNode(node);
			const s = getSelection(); s.removeAllRanges(); s.addRange(r);
			document.execCommand('delete', false, null);
			if (node.isConnected) node.remove(); // the browser refused: take it out directly
			imx.hidden = true; imxFor = null; range = null; touch();
			toast('عکس از متن برداشته شد.', false, { label: 'برگرداندن', fn: () => { ed.focus(); document.execCommand('undo', false, null); touch(); } });
		});
		const imxGone = new MutationObserver(() => { if (!ed.isConnected) { imx.remove(); imxGone.disconnect(); } });
		imxGone.observe(document.body, { childList: true, subtree: true });
		$('[data-zwnj]').addEventListener('mousedown', (e) => { e.preventDefault(); restore(); document.execCommand('insertText', false, ZWNJ); });
		/* «ی‌ک» (fixed 2026-11-27, owner: it said «چیزی برای یکسان‌سازی نبود» and did nothing). Before, it knew only ي / ك and
		   Latin digits: Arabic-keyboard text (ى at word ends, ٠١٢…٩ digits, ڪ) was left as it was, a change in the title or
		   summary alone was not counted, and English text / tables had their digits turned Persian. Now:
		   ي ى → ی، ك ڪ → ک، ٠–٩ → ۰–۹ everywhere; Latin digits → Persian only in Persian text (not inside dir="ltr", not in a
		   text with more Latin than Persian letters, not inside a Latin word such as «A4» or a link address).
		   The toast says what changed (and the title / summary too). */
		$('[data-fixfa]').addEventListener('mousedown', (e) => e.preventDefault()); // keep the editor's selection
		$('[data-fixfa]').addEventListener('click', () => {
			const tally = { ar: 0, dig: 0 };
			const AR = /[يىكڪ]/g, ARDIG = /[٠-٩]/g;
			const persianish = (s) => (s.match(/[؀-ۿ]/g) || []).length >= (s.match(/[A-Za-z]/g) || []).length;
			const fix = (s, ltr) => {
				let out = s.replace(AR, (ch) => { tally.ar++; return ch === 'ك' || ch === 'ڪ' ? 'ک' : 'ی'; });
				out = out.replace(ARDIG, (d) => { tally.dig++; return '۰۱۲۳۴۵۶۷۸۹'[d.charCodeAt(0) - 0x660]; });
				if (!ltr && persianish(out)) {
					// a digit run that touches a Latin letter, «/», «:», «.» between digits or «@» stays as it is (A4, 2:1, 1.5, www…)
					out = out.replace(/(^|[^A-Za-z0-9_@/:.])([0-9]+)(?![A-Za-z0-9_@]|[/:.][0-9])/g, (m, pre, num) => { tally.dig += num.length; return pre + num.replace(/[0-9]/g, (d) => '۰۱۲۳۴۵۶۷۸۹'[d]); });
				}
				return out;
			};
			const walk = document.createTreeWalker(ed, NodeFilter.SHOW_TEXT); let n, nodes = 0;
			while ((n = walk.nextNode())) {
				const el = n.parentElement, ltr = !!(el && el.closest('[dir="ltr"], code, pre, a[href^="http"]'));
				const v = fix(n.nodeValue, ltr);
				if (v !== n.nodeValue) { n.nodeValue = v; nodes++; }
			}
			const t0 = ti.value, l0 = le.value;
			ti.value = fix(ti.value, false); le.value = fix(le.value, false);
			const head = ti.value !== t0 || le.value !== l0;
			if (!nodes && !head) { toast('همهٔ حرف‌ها و عددها از قبل فارسی بود؛ چیزی برای یکسان‌سازی نبود.'); return; }
			touch(); grow(ti); grow(le);
			const parts = [];
			if (tally.ar) parts.push(`${num(tally.ar)} حرف عربی (ي ى ك) به ی و ک`);
			if (tally.dig) parts.push(`${num(tally.dig)} رقم عربی یا انگلیسی به رقم فارسی`);
			toast('یکسان شد: ' + parts.join('، ') + (head ? ' (عنوان یا خلاصه هم).' : '.'));
		});
		// text size of the writing page (2026-11-23, the employer's eyes): one step larger by default, A−/A+ per browser
		const wz = $('.tp-write');
		main.querySelectorAll('[data-tsize]').forEach((b) => b.addEventListener('mousedown', (e) => {
			e.preventDefault();
			const i = Math.max(0, Math.min(WSIZES.length - 1, wsize() + Number(b.dataset.tsize)));
			try { localStorage.setItem('tpWriteSize', String(i)); } catch (er) { /* private mode */ }
			wz.style.setProperty('--tp-wz', WSIZES[i]); grow(ti); grow(le);
			paintSize(); toast('اندازهٔ نوشته: ' + WSIZE_NAMES[i]);
		}));
		function paintSize() { const i = wsize(); $('[data-tsize="-1"]').disabled = i === 0; $('[data-tsize="1"]').disabled = i === WSIZES.length - 1; }
		paintSize();

		// colours (2026-11-23, the employer): text colour and highlight, swatches that read well on the site's dark page
		// own classes: the table box (added later) also carries tp-colwrap/tp-colpop for its look and comes first in the toolbar,
		// so '.tp-colwrap' picked the table box and the colour button did nothing (fixed 2026-11-26)
		const cw = $('.tp-clrwrap'), cbtn = $('[data-colors]'), cpop = $('.tp-clrpop'), cgrid = $('[data-colgrid]');
		let cmode = 'fore';
		const COLORS = {
			fore: [['#f1d27a', 'طلایی'], ['#d8b24a', 'طلایی تیره'], ['#f3e9d2', 'کرم'], ['#ffffff', 'سفید'], ['#e8734f', 'نارنجی آجری'], ['#e05252', 'قرمز'],
				['#ff9bb3', 'صورتی'], ['#7fcf86', 'سبز چمن'], ['#5fc4b8', 'فیروزه‌ای'], ['#7fb2e8', 'آبی'], ['#b79bf0', 'بنفش'], ['#a8a090', 'خاکستری']],
			back: [['#5a4614', 'طلایی'], ['#6b3a1c', 'قهوه‌ای'], ['#6a2323', 'زرشکی'], ['#5b2340', 'آلبالویی'], ['#24472c', 'سبز'], ['#1d4a47', 'فیروزه‌ای'],
				['#1f3b5c', 'آبی'], ['#3b2c5c', 'بنفش'], ['#3a3a3a', 'خاکستری'], ['#8a6d1f', 'عسلی'], ['#2f5d34', 'سبز روشن'], ['#7a2e48', 'صورتی تیره']],
		};
		try { const lc = localStorage.getItem('tpLastCol'); if (lc) $('[data-colnow]').style.background = lc; } catch (e) { /* private mode */ }
		function paintColors() {
			cgrid.innerHTML = COLORS[cmode].map(([c, n]) => `<button type="button" class="tp-sw ${cmode}" data-col="${c}" title="${n}" aria-label="${n}" style="--c:${c}"><b>آ</b></button>`).join('');
			cpop.querySelectorAll('[data-coltab]').forEach((t) => t.setAttribute('aria-selected', String(t.dataset.coltab === cmode)));
			cgrid.querySelectorAll('[data-col]').forEach((b) => b.addEventListener('mousedown', (e) => { e.preventDefault(); applyColor(b.dataset.col); }));
			markSwatch();
		}
		function markSwatch() { // the swatch of the selected text's own colour is outlined
			const el = elAt(range), prop = cmode === 'fore' ? 'color' : 'backgroundColor';
			const owner = el && el.closest(cmode === 'fore' ? '[style*="color"]' : '[style*="background"]');
			const cur = owner && ed.contains(owner) ? owner.style[prop] : '';
			const probe = document.createElement('span');
			cgrid.querySelectorAll('[data-col]').forEach((x) => { probe.style[prop] = x.dataset.col; x.classList.toggle('is-on', !!cur && probe.style[prop] === cur); });
		}
		function openColors(open) {
			if (open) { keep(); if (typeof openSize === 'function' && !fspop.hidden) openSize(false); }
			cpop.hidden = !open; cbtn.setAttribute('aria-expanded', String(open)); cbtn.classList.toggle('on', open);
			if (open) paintColors();
		}
		cbtn.addEventListener('mousedown', (e) => { e.preventDefault(); openColors(cpop.hidden); });
		cpop.querySelectorAll('[data-coltab]').forEach((t) => t.addEventListener('mousedown', (e) => { e.preventDefault(); cmode = t.dataset.coltab; paintColors(); }));
		document.addEventListener('mousedown', function off(e) { if (!cw.isConnected) { document.removeEventListener('mousedown', off); return; } if (!cpop.hidden && !cw.contains(e.target)) openColors(false); });
		cpop.addEventListener('keydown', (e) => { if (e.key === 'Escape') { openColors(false); restore(); } });
		document.addEventListener('keydown', function esc(e) { if (!cw.isConnected) { document.removeEventListener('keydown', esc); return; } if (e.key === 'Escape') { if (!cpop.hidden) openColors(false); if (!fspop.hidden) openSize(false); } });
		$('[data-colpick]').addEventListener('change', (e) => applyColor(e.target.value));
		$('[data-colnone]').addEventListener('mousedown', (e) => { e.preventDefault(); clearColor(); });
		const hasText = () => range && !range.collapsed && ed.contains(range.commonAncestorContainer);
		function applyColor(c) {
			if (!hasText()) { toast('اول بخشی از متن را انتخاب کنید، بعد رنگ را بزنید.', true); return; }
			restore();
			document.execCommand('styleWithCSS', false, true);
			document.execCommand(cmode === 'fore' ? 'foreColor' : 'hiliteColor', false, c);
			document.execCommand('styleWithCSS', false, false);
			// 2026-12-01 (owner: colours did not show on the site): the theme neutralises span colours that came from the old
			// Joomla articles, so the colours set here are marked (tg-ink = text, tg-hl = background) and the site keeps them
			const probe = document.createElement('span'), prop = cmode === 'fore' ? 'color' : 'backgroundColor';
			probe.style[prop] = c;
			const sel = window.getSelection(), now = sel && sel.rangeCount ? sel.getRangeAt(0) : null;
			ed.querySelectorAll('span[style]').forEach((s) => {
				if (now && now.intersectsNode(s) && s.style[prop] === probe.style[prop]) s.classList.add(cmode === 'fore' ? 'tg-ink' : 'tg-hl');
			});
			if (cmode === 'fore') { $('[data-colnow]').style.background = c; try { localStorage.setItem('tpLastCol', c); } catch (e) { /* private mode */ } }
			keep(); touch(); markSwatch(); syncToolbar(); // the box stays open (owner, 2026-12-01): close it with a click outside or Esc
		}
		function clearColor() {
			if (!hasText()) { toast('اول بخشی از متن را انتخاب کنید.', true); return; }
			const prop = cmode === 'fore' ? 'color' : 'background-color';
			ed.querySelectorAll('[style], font[color]').forEach((n) => {
				if (!range.intersectsNode(n)) return;
				if (n.nodeName === 'FONT') { if (cmode === 'fore') n.removeAttribute('color'); } else { n.style.removeProperty(prop); n.classList.remove(cmode === 'fore' ? 'tg-ink' : 'tg-hl'); if (!n.classList.length) n.removeAttribute('class'); }
				if (n.hasAttribute('style') && !n.getAttribute('style').trim()) n.removeAttribute('style');
				if ((n.nodeName === 'SPAN' || n.nodeName === 'FONT') && !n.attributes.length) n.replaceWith(...n.childNodes);
			});
			ed.focus(); keep(); touch(); markSwatch(); syncToolbar();
			toast(cmode === 'fore' ? 'رنگ نوشته برداشته شد.' : 'رنگ زمینه برداشته شد.');
		}

		/* tables (2026-11-23, the employer: specs, parade orders, medal counts…). Every table carries class "tg-table";
		   the site frames and styles it (theme style.css), "tg-spec" = first column is the label. */
		const tw = $('.tp-tblwrap'), tbtn = $('[data-tbl]'), tpop = $('.tp-tblpop'), tgrid = $('[data-tblgrid]');
		const cellOf = () => { const n = range && range.startContainer; const el = n && (n.nodeType === 3 ? n.parentNode : n); return el && el.closest && ed.contains(el) ? el.closest('td,th') : null; };
		tgrid.innerHTML = Array.from({ length: 48 }, (_, i) => `<button type="button" data-r="${Math.floor(i / 8) + 1}" data-c="${(i % 8) + 1}" aria-label="${fa(Math.floor(i / 8) + 1)} سطر و ${fa((i % 8) + 1)} ستون"></button>`).join('');
		tgrid.addEventListener('mouseover', (e) => {
			const b = e.target.closest('[data-r]'); if (!b) return;
			tgrid.querySelectorAll('[data-r]').forEach((x) => x.classList.toggle('on', +x.dataset.r <= +b.dataset.r && +x.dataset.c <= +b.dataset.c));
			$('[data-tblsize]').textContent = fa(b.dataset.r) + ' × ' + fa(b.dataset.c);
		});
		tgrid.addEventListener('mousedown', (e) => {
			const b = e.target.closest('[data-r]'); if (!b) return; e.preventDefault();
			const R = +b.dataset.r, Cn = +b.dataset.c, t = document.createElement('table');
			t.className = 'tg-table';
			t.innerHTML = `<thead><tr>${'<th>عنوان</th>'.repeat(Cn)}</tr></thead><tbody>${`<tr>${'<td><br></td>'.repeat(Cn)}</tr>`.repeat(Math.max(1, R - 1))}</tbody>`;
			openTbl(false); placeBlock(t); focusCell(t.querySelector('th')); touch();
		});
		function focusCell(c, end) { if (!c) return; const r = document.createRange(); r.selectNodeContents(c); r.collapse(!end); const s = getSelection(); s.removeAllRanges(); s.addRange(r); ed.focus(); keep(); }
		function openTbl(open) {
			if (open) keep();
			const inT = !!cellOf();
			tpop.hidden = !open; tbtn.setAttribute('aria-expanded', String(open)); tbtn.classList.toggle('on', open);
			$('[data-tblnew]').hidden = inT; $('[data-tbledit]').hidden = !inT;
			if (open && inT) { const t = cellOf().closest('table'); tpop.querySelector('[data-tact="dir"]').classList.toggle('on', t.getAttribute('dir') === 'ltr'); tpop.querySelector('[data-tact="spec"]').classList.toggle('on', t.classList.contains('tg-spec')); tpop.querySelector('[data-tact="head"]').classList.toggle('on', !!t.tHead); tpop.querySelector('[data-tact="cap"]').classList.toggle('on', !!t.caption); }
		}
		tbtn.addEventListener('mousedown', (e) => { e.preventDefault(); openTbl(tpop.hidden); });
		document.addEventListener('mousedown', function off(e) { if (!tw.isConnected) { document.removeEventListener('mousedown', off); return; } if (!tpop.hidden && !tw.contains(e.target)) openTbl(false); });
		tpop.addEventListener('keydown', (e) => { if (e.key === 'Escape') { openTbl(false); restore(); } });
		// selected paragraphs → table: columns split at 2+ spaces / no-break spaces, or a Tab
		$('[data-tblconv]').addEventListener('mousedown', (e) => {
			e.preventDefault();
			if (!range) { toast('اول سطرهایی را که باید جدول شوند انتخاب کنید.', true); return; }
			const blocks = [...ed.children].filter((n) => /^(P|DIV|H[2-4]|LI|UL|OL)$/.test(n.nodeName) && range.intersectsNode(n));
			const lines = [];
			blocks.forEach((b) => { (/^(UL|OL)$/.test(b.nodeName) ? [...b.children] : [b]).forEach((x) => { const t = x.textContent; if (t.replace(/[\s\u00a0]/g, '')) lines.push(t); }); });
			if (lines.length < 2) { toast('دست‌کم دو سطر را انتخاب کنید.', true); return; }
			const rows = lines.map((t) => t.replace(/^[\s\u00a0]*\*[\s\u00a0]*/, '').split(/[ \u00a0]{4,}|\t+/).map((c) => c.replace(/[\s\u00a0]+/g, ' ').trim()).filter((c, i, a) => c || (i > 0 && i < a.length - 1)));
			const n = Math.max(...rows.map((r) => r.length));
			if (n < 2) { toast('در این سطرها جای ستون پیدا نشد (چند فاصلهٔ پشت سر هم یا Tab). جدول خالی بسازید و متن را در خانه‌ها بچینید.', true); return; }
			const t = document.createElement('table'), spec = n === 2;
			t.className = spec ? 'tg-table tg-spec' : 'tg-table';
			if (rows.every((r) => !/[\u0600-\u06ff]/.test(r.join('')))) t.setAttribute('dir', 'ltr');
			const cell = (tag, v, extra) => `<${tag}${extra || ''}>${esc(v || '')}</${tag}>`;
			const body = (spec ? rows : rows.slice(1)).map((r) => '<tr>' + Array.from({ length: n }, (_, i) => spec && i === 0 ? cell('th', r[i], ' scope="row"') : cell('td', r[i])).join('') + '</tr>').join('');
			t.innerHTML = (spec ? '' : `<thead><tr>${Array.from({ length: n }, (_, i) => cell('th', rows[0][i])).join('')}</tr></thead>`) + `<tbody>${body}</tbody>`;
			blocks[0].before(t); blocks.forEach((b) => b.remove());
			openTbl(false); focusCell(t.querySelector('td,th')); touch();
			toast(`${fa(lines.length)} سطر به جدول ${fa(n)} ستونی تبدیل شد. اگر جایی درست جدا نشده، با Ctrl+Z برگردید.`);
		});
		tpop.querySelectorAll('[data-tact]').forEach((b) => b.addEventListener('mousedown', (e) => {
			e.preventDefault();
			const c = cellOf(); if (!c) { openTbl(false); return; }
			const tr = c.parentNode, t = c.closest('table'), ci = [...tr.children].indexOf(c), act = b.dataset.tact;
			const rowsAll = [...t.rows];
			const blank = (tag) => { const x = document.createElement(tag); x.appendChild(document.createElement('br')); return x; };
			if (act === 'rowB' || act === 'rowA') {
				const nr = document.createElement('tr'); [...tr.children].forEach((x) => nr.appendChild(blank(tr.parentNode.nodeName === 'THEAD' ? 'td' : x.nodeName.toLowerCase())));
				if (tr.parentNode.nodeName === 'THEAD') { (t.tBodies[0] || t.createTBody()).prepend(nr); } else if (act === 'rowB') tr.before(nr); else tr.after(nr);
				focusCell(nr.children[ci]);
			} else if (act === 'colB' || act === 'colA') {
				rowsAll.forEach((r) => { const ref = r.children[Math.min(ci, r.children.length - 1)]; const x = blank(r.parentNode.nodeName === 'THEAD' ? 'th' : 'td'); if (act === 'colB') ref.before(x); else ref.after(x); });
				focusCell(tr.children[act === 'colB' ? ci : ci + 1]);
			} else if (act === 'rowX') {
				if (rowsAll.length <= 1) { t.remove(); } else { const next = tr.nextElementSibling || tr.previousElementSibling; tr.remove(); if (t.tHead && !t.tHead.rows.length) t.tHead.remove(); if (next) focusCell(next.children[Math.min(ci, next.children.length - 1)]); }
			} else if (act === 'colX') {
				if (tr.children.length <= 1) t.remove(); else { rowsAll.forEach((r) => { if (r.children[ci]) r.children[ci].remove(); }); focusCell(tr.children[Math.max(0, ci - 1)]); }
			} else if (act === 'head') {
				if (t.tHead) { const hr = t.tHead.rows[0]; const nr = document.createElement('tr'); [...hr.children].forEach((x) => { const d = document.createElement('td'); d.innerHTML = x.innerHTML; nr.appendChild(d); }); (t.tBodies[0] || t.createTBody()).prepend(nr); t.tHead.remove(); }
				else { const first = (t.tBodies[0] || t).rows[0]; const th = t.createTHead(); const nr = th.insertRow(); [...first.children].forEach((x) => { const h = document.createElement('th'); h.innerHTML = x.innerHTML; nr.appendChild(h); }); first.remove(); }
			} else if (act === 'spec') {
				const on = !t.classList.contains('tg-spec'); t.classList.toggle('tg-spec', on);
				[...(t.tBodies[0] ? t.tBodies[0].rows : [])].forEach((r) => { const f = r.children[0]; if (!f) return; const x = document.createElement(on ? 'th' : 'td'); x.innerHTML = f.innerHTML; if (on) x.setAttribute('scope', 'row'); f.replaceWith(x); });
			} else if (act === 'cap') {
				if (t.caption) t.caption.remove(); else { const cp = t.createCaption(); cp.textContent = 'عنوان جدول'; focusCell(cp); const r = document.createRange(); r.selectNodeContents(cp); getSelection().removeAllRanges(); getSelection().addRange(r); keep(); }
			} else if (act === 'dir') {
				if (t.getAttribute('dir') === 'ltr') t.removeAttribute('dir'); else t.setAttribute('dir', 'ltr');
			} else if (act === 'del') {
				openTbl(false);
				ask('جدول حذف شود؟', 'همهٔ خانه‌های این جدول پاک می‌شود (با Ctrl+Z برمی‌گردد).', { danger: true, ok: 'حذف جدول' }).then((ok) => { if (ok) { t.remove(); touch(); } });
				return;
			}
			touch(); openTbl(act !== 'rowX' && act !== 'colX' && act !== 'cap' ? true : false);
		}));
		// Tab / Shift+Tab move between cells; Tab in the last cell adds a row
		ed.addEventListener('keydown', (e) => {
			if (e.key !== 'Tab') return;
			const s = getSelection(); const n = s.anchorNode && (s.anchorNode.nodeType === 3 ? s.anchorNode.parentNode : s.anchorNode); const c = n && n.closest && n.closest('td,th'); if (!c || !ed.contains(c)) return;
			e.preventDefault();
			const cells = [...c.closest('table').querySelectorAll('th,td')], i = cells.indexOf(c);
			if (e.shiftKey) { focusCell(cells[Math.max(0, i - 1)]); return; }
			if (i < cells.length - 1) { focusCell(cells[i + 1]); return; }
			const tr = document.createElement('tr'); [...c.parentNode.children].forEach((x) => { const d = document.createElement(x.nodeName === 'TH' && x.getAttribute('scope') === 'row' ? 'th' : 'td'); if (d.nodeName === 'TH') d.setAttribute('scope', 'row'); d.appendChild(document.createElement('br')); tr.appendChild(d); });
			(c.closest('tbody') || c.closest('table').createTBody()).appendChild(tr); focusCell(tr.children[0]); touch();
		});

		// inline link field
		const lb = $('.tp-linkbox');
		function openLink() { keep(); lb.hidden = false; const a = range && (range.startContainer.parentNode.closest ? range.startContainer.parentNode.closest('a') : null); lb.url.value = a ? a.getAttribute('href') : ''; lb.url.focus(); }
		$('[data-link]').addEventListener('mousedown', (e) => { e.preventDefault(); openLink(); });
		lb.addEventListener('submit', (e) => { e.preventDefault(); let u = lb.url.value.trim(); if (!u) return; if (!/^(https?:|\/|#|mailto:)/i.test(u)) u = 'https://' + u; restore(); if (range && range.collapsed) document.execCommand('insertHTML', false, `<a href="${esc(u)}">${esc(u)}</a>`); else document.execCommand('createLink', false, u); lb.hidden = true; touch(); });
		$('[data-unlink]').addEventListener('click', () => { restore(); document.execCommand('unlink'); lb.hidden = true; touch(); });
		lb.url.addEventListener('keydown', (e) => { if (e.key === 'Escape') { lb.hidden = true; restore(); } });
		// pictures inside the text: button, drag & drop, paste
		const imgFile = $('[data-imgfile]');
		$('[data-img]').addEventListener('mousedown', (e) => { e.preventDefault(); keep(); imgFile.click(); });
		imgFile.addEventListener('change', () => { if (imgFile.files[0]) insertImage(imgFile.files[0]); imgFile.value = ''; });
		ed.addEventListener('dragover', (e) => { if ([...e.dataTransfer.items].some((i) => i.kind === 'file')) { e.preventDefault(); ed.classList.add('drag'); } });
		ed.addEventListener('dragleave', () => ed.classList.remove('drag'));
		ed.addEventListener('drop', (e) => {
			const f = [...e.dataTransfer.files].find((x) => x.type.startsWith('image/')); ed.classList.remove('drag'); if (!f) return;
			e.preventDefault();
			const pos = document.caretRangeFromPoint ? document.caretRangeFromPoint(e.clientX, e.clientY) : null; if (pos) range = pos;
			insertImage(f);
		});
		ed.addEventListener('paste', (e) => {
			const f = [...(e.clipboardData.files || [])].find((x) => x.type.startsWith('image/'));
			if (f) { e.preventDefault(); keep(); insertImage(f); return; }
			const html = e.clipboardData.getData('text/html');
			if (html) { e.preventDefault(); document.execCommand('insertHTML', false, cleanPaste(html)); touch(); }
		});
		/** Puts a block (a picture) after the paragraph, heading or list where the caret is; an empty paragraph is replaced. */
		function placeBlock(node) {
			let n = range && ed.contains(range.startContainer) ? range.startContainer : ed.lastChild;
			while (n && n.parentNode !== ed) n = n.parentNode;
			if (!n) ed.appendChild(node);
			else if (n.nodeName === 'P' && !n.textContent.trim() && !n.querySelector('img')) n.replaceWith(node);
			else n.after(node);
			if (!node.nextElementSibling || node.nextElementSibling.nodeName !== 'P') { const p = document.createElement('p'); p.appendChild(document.createElement('br')); node.after(p); }
			const r = document.createRange(); r.setStart(node.nextElementSibling, 0); r.collapse(true); const s = getSelection(); s.removeAllRanges(); s.addRange(r); keep();
		}
		async function insertImage(file) {
			if (!checkFile(file)) return;
			const fig = document.createElement('figure');
			fig.className = 'tp-uploading'; fig.contentEditable = 'false'; fig.innerHTML = '<span>در حال بارگذاری عکس…</span>';
			placeBlock(fig); touch();
			try {
				const m = await upload(file);
				fig.className = 'wp-caption'; fig.removeAttribute('contenteditable');
				fig.innerHTML = `<img src="${esc(m.url)}" alt="" loading="lazy"><figcaption>توضیح عکس (اختیاری)</figcaption>`;
				toast('عکس اضافه شد. زیرش توضیح بنویسید.'); touch();
			} catch (e) { fig.remove(); fail(e); }
		}

		/* --- sidebar --- */
		main.querySelectorAll('[name=when]').forEach((r) => r.addEventListener('change', () => { const later = $('[name=when]:checked').value === 'later'; $('[name=date]').hidden = !later; if (later) $('[name=date]').focus(); checks(); touch(); }));
		['[name=cat]', '[name=date]', '[name=show]', '[name=sticky]', '[name=slug]'].forEach((s) => $(s).addEventListener('change', () => { checks(); touch(); }));
		const tagIn = $('[name=tag]');
		tagIn.addEventListener('keydown', (e) => { if (e.key === 'Enter' || e.key === '،' || e.key === ',') { e.preventDefault(); addTag(tagIn.value); } });
		tagIn.addEventListener('change', () => { if (S.tags.some((t) => t.name === tagIn.value.trim())) addTag(tagIn.value); });
		// extra categories (2026-11-29): chips under the home category; saved after it
		W.extra = W.post && W.id ? W.post.categories.slice(1) : [];
		const paintExtra = () => {
			const box = $('[data-extra]'); if (!box) return;
			box.innerHTML = W.extra.map((id) => `<span class="tp-chip">${esc(catPath(id))}<button type="button" data-rmcat="${id}" aria-label="جدا کردن از ${esc(catPath(id))}">${icon('x', 12)}</button></span>`).join('') || '<em class="tp-fine">—</em>';
			box.querySelectorAll('[data-rmcat]').forEach((b) => b.addEventListener('click', () => { W.extra = W.extra.filter((x) => x !== Number(b.dataset.rmcat)); paintExtra(); touch(); }));
		};
		const addSel = $('[name=addcat]');
		if (addSel) addSel.addEventListener('change', () => { const v = Number(addSel.value); addSel.value = ''; if (v && v !== Number($('[name=cat]').value) && v !== archiveId() && !W.extra.includes(v)) { W.extra.push(v); paintExtra(); touch(); } });
		paintExtra();
		function addTag(v) { v = v.trim(); if (v && !W.tags.includes(v)) { W.tags.push(v); paintChips(); touch(); } tagIn.value = ''; }
		function paintChips() {
			const box = $('[data-chips]');
			box.innerHTML = W.tags.map((t, i) => `<span class="tp-chip">${esc(t)}<button type="button" data-rmtag="${i}" aria-label="برداشتن ${esc(t)}">${icon('x', 12)}</button></span>`).join('');
			box.querySelectorAll('[data-rmtag]').forEach((b) => b.addEventListener('click', () => { W.tags.splice(Number(b.dataset.rmtag), 1); paintChips(); touch(); }));
		}
		// lead picture dropzone
		const dz = $('[data-dropzone]'), lead = $('[data-leadfile]');
		dz.addEventListener('dragover', (e) => { e.preventDefault(); dz.classList.add('over'); });
		dz.addEventListener('dragleave', () => dz.classList.remove('over'));
		dz.addEventListener('drop', (e) => { e.preventDefault(); dz.classList.remove('over'); const f = e.dataTransfer.files[0]; if (f) setLead(f); });
		lead.addEventListener('change', () => { if (lead.files[0]) setLead(lead.files[0]); lead.value = ''; });
		$('[data-unlead]').addEventListener('click', () => { W.media = 0; W.mediaUrl = ''; dz.classList.remove('has'); const im = dz.querySelector('img'); if (im) im.remove(); $('[data-unlead]').hidden = true; checks(); touch(); });
		async function setLead(file) {
			if (!checkFile(file)) return;
			dz.classList.add('busy');
			try {
				const m = await upload(file);
				W.media = m.id; W.mediaUrl = m.url; dz.classList.add('has');
				let im = dz.querySelector('img'); if (!im) { im = document.createElement('img'); im.alt = ''; dz.prepend(im); } im.src = m.url;
				$('[data-unlead]').hidden = false; checks(); touch(); toast('عکس اصلی گذاشته شد.');
			} catch (e) { fail(e); } finally { dz.classList.remove('busy'); }
		}
		$('[data-focus]').addEventListener('click', () => document.body.classList.toggle('tp-focus'));
		// paper sheet (2026-11-27, the employer's eyes): cream page + dark-brown ink, on by default, remembered per browser
		$('[data-paper]').addEventListener('click', (e) => {
			const on = !$('.tp-write').classList.contains('is-paper');
			$('.tp-write').classList.toggle('is-paper', on); e.currentTarget.setAttribute('aria-pressed', String(on));
			try { localStorage.setItem('tpPaper', on ? '1' : '0'); } catch (er) { /* private mode */ }
			toast(on ? 'صفحهٔ کاغذی روشن شد.' : 'صفحهٔ تیره برگشت.');
		});

		/* --- saving --- */
		main.querySelectorAll('[data-save]').forEach((b) => b.addEventListener('click', () => save(b.dataset.save, b)));
		const onKey = (e) => { if (!ed.isConnected) { document.removeEventListener('keydown', onKey); return; } if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') { e.preventDefault(); save(W.status === 'publish' ? 'publish' : 'draft'); } };
		document.addEventListener('keydown', onKey);

		function touch() {
			W.dirty = true; stats(); checks();
			const sv = $('[data-saved]'); if (sv) sv.textContent = 'تغییرات ذخیره نشده';
			clearTimeout(W.timer);
			W.timer = setTimeout(() => {
				writeLocal();
				// server autosave only for drafts: a published article changes on the site only when you press «به‌روزرسانی»
				if (W.dirty && !W.saving && W.status !== 'publish' && W.status !== 'future' && ti.value.trim()) save('draft', null, true);
			}, 4000);
		}
		function plainWords() { return (ed.innerText || '').replace(new RegExp(ZWNJ, 'g'), '').trim().split(/\s+/).filter(Boolean).length; }
		function stats() { ed.classList.toggle('is-empty', !ed.textContent.trim() && !ed.querySelector('img,figure,hr')); const w = plainWords(); $('[data-words]').textContent = num(w) + ' کلمه'; $('[data-read]').textContent = w ? `حدود ${num(Math.max(1, Math.round(w / 200)))} دقیقه مطالعه` : ''; }
		function checks() {
			const w = plainWords(), later = $('[name=when]:checked').value === 'later';
			const list = [
				[ti.value.trim().length > 3, 'عنوان'], [w >= 80, `متن (${num(w)} کلمه)`], [!!Number($('[name=cat]').value), 'دسته'],
				[!!W.media, 'عکس اصلی'], [le.value.trim().length > 20, 'لید یا خلاصه'], [!later || !!$('[name=date]').value, 'زمان انتشار'],
			];
			$('[data-checks]').innerHTML = list.map(([ok, l]) => `<li class="${ok ? 'ok' : 'warn'}">${icon(ok ? 'ok' : 'warn', 15)}<span>${l}</span></li>`).join('');
			return list;
		}
		function updatePreview() { const a = $('[data-preview]'); if (W.id) { a.hidden = false; a.href = `${C.home}?p=${W.id}&preview=true`; } }
		function writeLocal() { try { localStorage.setItem('takht-write-' + (W.id || 'new'), JSON.stringify({ t: Date.now(), title: ti.value, lead: le.value, html: ed.innerHTML })); } catch (e) { /* private mode */ } }
		function readLocal() { try { return JSON.parse(localStorage.getItem('takht-write-' + (W.id || 'new')) || 'null'); } catch (e) { return null; } }
		function dropLocal() { try { localStorage.removeItem('takht-write-' + (W.id || 'new')); localStorage.removeItem('takht-write-new'); } catch (e) { /* ignore */ } }
		function cleanHtml() {
			const box = ed.cloneNode(true);
			box.querySelectorAll('.tp-uploading').forEach((n) => n.remove());
			box.querySelectorAll('figcaption').forEach((c) => { if (/^توضیح عکس/.test(c.textContent.trim())) c.remove(); });
			// a photo dragged into a heading or quote (2026-11-23: «طوفان آبی در انزلی» had <h2><img></h2>, shown twice on the
			// site): give it its own figure before that block; then drop figures without a photo and fully empty paragraphs
			box.querySelectorAll('h1 img,h2 img,h3 img,h4 img,blockquote img').forEach((im) => {
				const host = im.closest('h1,h2,h3,h4,blockquote'), fig = document.createElement('figure');
				fig.className = 'wp-caption'; im.removeAttribute('style'); fig.appendChild(im); host.before(fig);
				if (!host.textContent.trim() && !host.querySelector('img')) host.remove();
			});
			liftLists(box); // a list left inside a paragraph (older drafts) gets its own place
			box.querySelectorAll('figure').forEach((f) => { if (!f.querySelector('img,iframe,video')) f.remove(); });
			box.querySelectorAll('table').forEach((t) => { t.classList.add('tg-table'); t.removeAttribute('style'); if (t.caption && (!t.caption.textContent.trim() || t.caption.textContent.trim() === 'عنوان جدول')) t.caption.remove(); t.querySelectorAll('td,th').forEach((c) => { if (c.innerHTML === '<br>') c.innerHTML = ''; }); });
			box.querySelectorAll('p').forEach((p) => { if (!p.innerHTML.trim()) p.remove(); });
			let h = box.innerHTML.replace(/(<p><br><\/p>\s*)+$/g, '').trim();
			return h === '<p><br></p>' ? '' : h;
		}
		async function save(mode, btn, auto) {
			if (W.saving) return;
			if (!ti.value.trim()) { if (!auto) { toast('اول عنوان را بنویسید.', true); ti.focus(); } return; }
			const later = $('[name=when]:checked').value === 'later', date = $('[name=date]').value;
			let status = mode === 'publish' ? (later ? 'future' : 'publish') : (W.status === 'private' ? 'private' : 'draft');
			if (mode === 'publish' && !auto) {
				const missing = checks().filter(([ok]) => !ok).map(([, l]) => l.replace(/ \(.*\)$/, ''));
				if (later && !date) return toast('زمان انتشار را مشخص کنید.', true);
				if (later && new Date(date) <= new Date()) return toast('زمان انتشار باید در آینده باشد.', true);
				const verb = W.status === 'publish' ? 'به‌روزرسانی' : later ? 'زمان‌بندی' : 'انتشار';
				if (!(await ask(`${verb} شود؟`, missing.length ? `این موارد هنوز کامل نیست: ${missing.join('، ')}. با این حال ${verb} شود؟` : (later ? `در ${jtime(new Date(date).toISOString())} خودکار منتشر می‌شود.` : 'مقاله برای همه دیده می‌شود.'), { icon: 'globe', ok: verb }))) return;
			}
			W.saving = true; if (btn) btn.classList.add('is-busy');
			const sv = $('[data-saved]'); if (sv) sv.textContent = 'در حال ذخیره…';
			try {
				const tagIds = [];
				for (const name of W.tags) { const known = S.tags.find((t) => t.name === name); if (known) tagIds.push(known.id); else { const found = (await apiAny({ path: '/wp/v2/tags?' + qs({ search: name, per_page: 20, _fields: 'id,name' }) })).find((t) => t.name === name); const t = found || await apiAny({ path: '/wp/v2/tags', method: 'POST', data: { name } }); S.tags.push(t); tagIds.push(t.id); } }
				const cat = Number($('[name=cat]').value);
				const data = { title: ti.value.trim(), content: cleanHtml(), excerpt: le.value.trim(), status, tags: tagIds, featured_media: W.media || 0, sticky: $('[name=sticky]').checked };
				if (cat) { data.categories = withHome(cat, [cat, ...W.extra.filter((x) => x !== cat)]); data.takht = { home: data.categories.length > 1 ? cat : 0 }; }
				if (status === 'future') data.date = date + ':00';
				const slug = $('[name=slug]').value.trim(); if (slug) data.slug = slug;
				if (W.post && cat && W.post.categories[0] !== cat) data.takht = Object.assign(data.takht || {}, { reviewed: true });
				const r = await apiAny({ path: '/wp/v2/posts' + (W.id ? '/' + W.id : ''), method: 'POST', data });
				const wasNew = !W.id;
				W.id = r.id; W.post = r; W.status = r.status; W.dirty = false;
				if (wasNew) { dropLocal(); history.replaceState(null, '', '#write?id=' + r.id); here = location.hash; } else dropLocal();
				const show = $('[name=show]').value;
				if (show && (r.status === 'publish' || r.status === 'future') && !auto) {
					const sc = await apiAny({ path: '/takht-panel/v1/showcase' });
					const picks = sc.picks.map((x) => x.id).filter((x) => x !== r.id);
					const body = show === 'featured' ? { featured: r.id, picks } : { featured: sc.featured ? sc.featured.id : 0, picks: [...picks, r.id].slice(-8) };
					if (r.status === 'publish') await apiAny({ path: '/takht-panel/v1/showcase', method: 'POST', data: body });
				}
				const st = main.querySelector('.tp-wstate em'); if (st) { const x = STATUS[r.status] || [r.status, 'dim']; st.className = 'tp-pill ' + x[1]; st.textContent = x[0]; }
				const pub = main.querySelector('[data-save="publish"] span'); if (pub && r.status === 'publish') pub.textContent = 'به‌روزرسانی';
				if (sv) sv.textContent = (auto ? 'خودکار ذخیره شد · ' : 'ذخیره شد · ') + jtime(new Date().toISOString());
				updatePreview(); loadOverview().catch(() => {});
				if (!auto) toast(r.status === 'publish' ? 'منتشر شد.' : r.status === 'future' ? 'زمان‌بندی شد.' : 'پیش‌نویس ذخیره شد.', false, r.status === 'publish' ? { label: 'دیدن در سایت', fn: () => window.open(r.link, '_blank', 'noopener') } : null);
			} catch (e) { if (sv) sv.textContent = 'ذخیره نشد'; fail(e); }
			finally { W.saving = false; if (btn) btn.classList.remove('is-busy'); }
		}
	}
	/** Another article with the same title (the archive has a few, e.g. an unpublished second copy): say so clearly. */
	async function twinCheck(p) {
		const norm = (t) => String(t || '').replace(/[\s‌]+/g, ' ').trim();
		try {
			const rows = await api({ path: '/wp/v2/posts?' + qs({ search: norm(p.title.raw), search_columns: 'post_title', status: 'publish,draft,private', context: 'edit', per_page: 20, _fields: 'id,title,status,date,takht' }) });
			const twins = rows.filter((r) => r.id !== p.id && norm(r.title.raw) === norm(p.title.raw));
			if (!twins.length || !main.querySelector('.tp-write')) return;
			const box = document.createElement('div'); box.className = 'tp-twin';
			box.innerHTML = `${icon('warn', 20)}<div><b>مقالهٔ دیگری با همین عنوان هست.</b> مطمئن شوید همان را ویرایش می‌کنید که می‌خواهید:
				<ul>${twins.map((t) => `<li><a href="#write?id=${t.id}">${esc(t.title.raw)}</a> · ${statusPill(t.status)} · ${num(t.takht ? t.takht.hits : 0)} بازدید · ${jdate(t.date)}</li>`).join('')}</ul>
				<small>این یکی: ${statusPill(p.status)} · ${num(p.takht ? p.takht.hits : 0)} بازدید · ${jdate(p.date)}</small></div>`;
			main.querySelector('.tp-wbar').after(box);
		} catch (e) { /* the warning is optional */ }
	}
	function checkFile(f) {
		if (!f.type.startsWith('image/')) { toast('فقط عکس می‌شود بارگذاری کرد.', true); return false; }
		if (f.size > 8 * 1024 * 1024) { toast('عکس بزرگ‌تر از ۸ مگابایت است؛ کوچک‌ترش کنید.', true); return false; }
		return true;
	}
	async function upload(file) {
		const fd = new FormData(); fd.append('file', file, file.name); if (W.id) fd.append('post', String(W.id));
		const m = await apiAny({ path: '/wp/v2/media', method: 'POST', body: fd });
		const sizes = m.media_details && m.media_details.sizes;
		return { id: m.id, url: (sizes && (sizes.large || sizes.medium_large || {}).source_url) || m.source_url };
	}
	/** Pasted HTML (Word, other sites) reduced to plain structure: no styles, classes or scripts. */
	// writing-page text size steps (multipliers of the CSS sizes); index 2 = the default, already one step larger than before
	const WSIZES = [0.86, 0.93, 1, 1.1, 1.22, 1.36];
	const paperOn = () => { try { return localStorage.getItem('tpPaper') !== '0'; } catch (e) { return true; } };
	const WSIZE_NAMES = ['خیلی کوچک', 'کوچک', 'معمولی', 'بزرگ', 'خیلی بزرگ', 'بسیار بزرگ'];
	const wsize = () => { try { const v = parseInt(localStorage.getItem('tpWriteSize'), 10); return v >= 0 && v < WSIZES.length ? v : 2; } catch (e) { return 2; } };

	function cleanPaste(html) {
		const doc = new DOMParser().parseFromString(html, 'text/html');
		const OK = { P: 1, H2: 1, H3: 1, H4: 1, STRONG: 1, B: 1, EM: 1, I: 1, U: 1, A: 1, UL: 1, OL: 1, LI: 1, BLOCKQUOTE: 1, BR: 1, IMG: 1, FIGURE: 1, FIGCAPTION: 1, HR: 1, TABLE: 1, THEAD: 1, TBODY: 1, TR: 1, TD: 1, TH: 1, CAPTION: 1 };
		const walk = (node) => {
			[...node.childNodes].forEach((n) => {
				if (n.nodeType === 8) { n.remove(); return; }
				if (n.nodeType !== 1) return;
				walk(n);
				if (/^(SCRIPT|STYLE|META|LINK|TITLE|XML)$/.test(n.tagName)) { n.remove(); return; }
				if (n.tagName === 'H1') { const h = doc.createElement('h2'); h.innerHTML = n.innerHTML; n.replaceWith(h); return; }
				if (!OK[n.tagName]) { n.replaceWith(...n.childNodes); return; }
				[...n.attributes].forEach((a) => { if (!((n.tagName === 'A' && a.name === 'href') || (n.tagName === 'IMG' && (a.name === 'src' || a.name === 'alt')) || (/^T[DH]$/.test(n.tagName) && /^(colspan|rowspan)$/.test(a.name)))) n.removeAttribute(a.name); });
				if (n.tagName === 'TABLE') n.className = 'tg-table';
			});
		};
		walk(doc.body);
		return doc.body.innerHTML;
	}

	/* ---------- router ---------- */
	const VIEWS = { dashboard, stats, articles, review, quality, photos, reports, links, showcase, replace, categories, pages, settings, write, team, redirects: links };
	// Extra screens from separate files (takht-panel/panel-shop.js), called with the panel's own helpers.
	const EXT = window.TAKHT_PANEL_EXT || {};
	const uploadMedia = async (file) => {
		const fd = new FormData(); fd.append('file', file, file.name);
		const m = await apiAny({ path: '/wp/v2/media', method: 'POST', body: fd });
		const sz = m.media_details && m.media_details.sizes;
		return { id: m.id, url: (sz && (sz.large || sz.medium_large || {}).source_url) || m.source_url };
	};
	const HELP = { C, main, api, apiAny, toast, ask, icon, esc, num, fa, busy, loading, empty, fail, jtime, jdate, qs, pager, checkFile, uploadMedia, loadCounts,
		setCount: (k, v) => { S.counts[k] = v; paintBadges(); } };
	['orders', 'shop', 'shopset', 'videos', 'tree', 'backup', 'members', 'comments', 'logs', 'showcase', 'team'].forEach((k) => { if (typeof EXT[k] === 'function') VIEWS[k] = (params) => EXT[k](params, HELP); });
	const shopDirty = () => (typeof EXT.shopDirty === 'function' && EXT.shopDirty()) || (typeof EXT.showcaseDirty === 'function' && EXT.showcaseDirty());
	let here = location.hash, skip = false;
	window.addEventListener('beforeunload', (e) => { if ((W.dirty && main.querySelector('.tp-editor')) || shopDirty()) { e.preventDefault(); e.returnValue = ''; } });
	async function route() {
		if (skip) { skip = false; return; }
		if (W.dirty && main.querySelector('.tp-editor') && location.hash !== here) {
			const target = location.hash;
			skip = true; history.replaceState(null, '', here); skip = false;
			if (!(await ask('تغییرات ذخیره نشده‌اند', 'یک نسخه در همین مرورگر نگه داشته شده و دفعهٔ بعد پیشنهاد بازیابی می‌شود، ولی روی سایت ذخیره نشده است. بیرون بروید؟', { icon: 'warn', ok: 'بیرون برو' }))) return;
			W.dirty = false; history.replaceState(null, '', target);
		}
		if (shopDirty() && here.split('?')[0] === '#shop' && location.hash.split('?')[0] !== '#shop') {
			const target = location.hash;
			skip = true; history.replaceState(null, '', here); skip = false;
			if (!(await ask('تغییرات فروشگاه ذخیره نشده‌اند', 'تغییرات فهرست محصولات هنوز روی سایت نرفته است. بدون ذخیره بیرون بروید؟', { icon: 'warn', ok: 'بیرون برو' }))) return;
			history.replaceState(null, '', target);
		}
		if (typeof EXT.showcaseDirty === 'function' && here.split('?')[0] === '#showcase' && location.hash.split('?')[0] !== '#showcase' && EXT.showcaseDirty.call(null, true)) {
			const target = location.hash;
			skip = true; history.replaceState(null, '', here); skip = false;
			if (!(await ask('تغییرات ویترین ذخیره نشده‌اند', 'چیدمان تازهٔ صفحهٔ اول هنوز روی سایت نرفته است. بدون ذخیره بیرون بروید؟', { icon: 'warn', ok: 'بیرون برو' }))) return;
			EXT.showcaseDiscard(); history.replaceState(null, '', target);
		}
		here = location.hash;
		document.body.classList.remove('tp-focus');
		screen++;
		const [name, query] = (location.hash.slice(1) || 'dashboard').split('?');
		const view = VIEWS[name] ? name : 'dashboard', params = Object.fromEntries(new URLSearchParams(query || ''));
		paintNav(view === 'redirects' ? 'links' : view);
		root.classList.toggle('is-writing', view === 'write');
		closeMenus();
		if (view === 'articles' && params.cat) { A.cat = params.cat; A.page = 1; }
		try { await VIEWS[view](params); } catch (e) { main.innerHTML = empty('بارگذاری انجام نشد', (e && e.message) || ''); }
	}
	window.addEventListener('hashchange', route);
	loadCounts();
	route(); if (!S.overview) loadOverview().catch(() => {});
})();
