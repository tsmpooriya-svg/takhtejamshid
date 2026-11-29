/* «پنل ← فنی ← گزارش رویدادها». Server: audit.php (events) + audit-ops.php (pulse, uptime, issues).
   Round 1 (2026-11-29): one list with filters, a 24-hour chart, live tail, export.
   Round 2 (2026-11-29, owner: «صفحه نامرتب و باگ داره … آپشن‌های بیشتر … خطاها و باگ‌ها جدا … لاگ زنده و آپتایم روی چارت
   … هر گزینهٔ مهم چارت مخصوص خودش»): four tabs.
   - «نمای کلی»: one card per figure, each with its own chart and the change against the period before (after the 21st.dev
     «KPI Tile» (osagi) and «Stat Card» (aadixc0de)), a 90-day uptime bar (after «Status Bar» (openstatusHQ) and «Uptime
     Card» (kokonutd)), the top open issues and the addresses with the most failed sign-ins.
   - «خطاها و باگ‌ها»: errors and warnings grouped into issues with a 14-day line each, first / last seen, how many times,
     باز / حل‌شده / نادیده (after «Spark Table» (isaiahbjork)).
   - «همهٔ رویدادها»: the round-1 list (filters, kinds, day groups, expandable rows, live tail, export).
   - «زنده و آپتایم»: site status, the last check, a 60-minute chart of requests + response time, the last 24 hours of
     checks, and a live stream of events every 5 seconds.
   Designs only: the day's 21st.dev code retrievals were already used. */
(function () {
	'use strict';
	const EXT = (window.TAKHT_PANEL_EXT = window.TAKHT_PANEL_EXT || {});
	let H, F, TAB = 'overview', timer = null, rows = [], total = 0, last = 0, busy = false, pending = [], liveMax = 0, livePaused = false, KR = '24h', ISS = null, IF = { state: 'open', q: '' };

	const LEVEL = { 1: ['اطلاع', 'info'], 2: ['مهم', 'notice'], 3: ['هشدار', 'warn'], 4: ['خطا', 'error'], 5: ['بحرانی', 'crit'] };
	const CH = {
		auth: ['ورود و امنیت', 'shield'], users: ['کاربران', 'user'], content: ['محتوا', 'doc'], media: ['رسانه', 'photo'],
		comments: ['نظرها', 'chat'], shop: ['فروشگاه', 'bag'], settings: ['تنظیمات', 'gear'], system: ['سیستم', 'code'],
		mail: ['ایمیل', 'mail'], php: ['خطای PHP', 'bug'], rest: ['خطای سرور', 'bug'], db: ['پایگاه داده', 'db'],
		js: ['خطای مرورگر', 'code'], http: ['سرویس بیرونی', 'globe'], perf: ['کندی', 'clock'], uptime: ['آپتایم', 'pulse'], panel: ['پنل', 'home']
	};
	const P = {
		shield: '<path d="M12 3 5 6v5.5c0 4.4 3 8.2 7 9.5 4-1.3 7-5.1 7-9.5V6l-7-3Z"/><path d="m9 12 2 2 4-4"/>',
		user: '<circle cx="12" cy="8" r="3.6"/><path d="M5 20a7 7 0 0 1 14 0"/>',
		doc: '<path d="M7 3h7l4 4v14H7z"/><path d="M14 3v4h4M9.5 12h6M9.5 15.5h6"/>',
		photo: '<rect x="3.5" y="5" width="17" height="14" rx="2"/><circle cx="9" cy="10" r="1.8"/><path d="m4 17 5-5 4 4 2.5-2.5L20 17"/>',
		chat: '<path d="M4 5h16v11H9l-5 4V5Z"/><path d="M8 9h8M8 12h5"/>',
		bag: '<path d="M5.6 8.5h12.8l-1 10.3a2 2 0 0 1-2 1.8H8.6a2 2 0 0 1-2-1.8l-1-10.3Z"/><path d="M9 11V7.2a3 3 0 0 1 6 0V11"/>',
		gear: '<circle cx="12" cy="12" r="3"/><path d="M19.4 13.5a7.6 7.6 0 0 0 0-3l2-1.5-2-3.4-2.4.9a7.5 7.5 0 0 0-2.6-1.5L14 2.5h-4l-.4 2.5A7.5 7.5 0 0 0 7 6.5l-2.4-.9-2 3.4 2 1.5a7.6 7.6 0 0 0 0 3l-2 1.5 2 3.4 2.4-.9a7.5 7.5 0 0 0 2.6 1.5l.4 2.5h4l.4-2.5a7.5 7.5 0 0 0 2.6-1.5l2.4.9 2-3.4-2-1.5Z"/>',
		code: '<path d="m8 8-4 4 4 4M16 8l4 4-4 4M14 5l-4 14"/>',
		mail: '<rect x="3" y="5" width="18" height="14" rx="2.5"/><path d="m4 7 8 6 8-6"/>',
		bug: '<path d="M8 8h8v6a4 4 0 0 1-8 0V8Z"/><path d="M9 8V6.5a3 3 0 0 1 6 0V8M4 12h4M16 12h4M5 7l3 2M19 7l-3 2M5 18l3-2M19 18l-3-2M12 10v8"/>',
		home: '<path d="M4 11 12 4l8 7v8a1 1 0 0 1-1 1h-4v-6H9v6H5a1 1 0 0 1-1-1v-8Z"/>',
		db: '<ellipse cx="12" cy="6" rx="7" ry="2.8"/><path d="M5 6v12c0 1.5 3.1 2.8 7 2.8s7-1.3 7-2.8V6M5 12c0 1.5 3.1 2.8 7 2.8s7-1.3 7-2.8"/>',
		globe: '<circle cx="12" cy="12" r="8.5"/><path d="M3.5 12h17M12 3.5c2.5 2.6 3.6 5.4 3.6 8.5s-1.1 5.9-3.6 8.5c-2.5-2.6-3.6-5.4-3.6-8.5s1.1-5.9 3.6-8.5Z"/>',
		clock: '<circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/>',
		eye: '<path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="3"/>',
		lost: '<circle cx="11" cy="11" r="6.5"/><path d="m20 20-4-4M9 9l4 4M13 9l-4 4"/>',
		search: '<circle cx="11" cy="11" r="6.5"/><path d="m20 20-4-4"/>',
		dl: '<path d="M12 4v11m0 0-4.5-4.5M12 15l4.5-4.5"/><path d="M4.5 16.5V19a1.5 1.5 0 0 0 1.5 1.5h12a1.5 1.5 0 0 0 1.5-1.5v-2.5"/>',
		refresh: '<path d="M20 11a8 8 0 1 0-2.3 5.7M20 4v7h-7"/>',
		chev: '<path d="m6 9 6 6 6-6"/>',
		copy: '<rect x="8" y="8" width="12" height="12" rx="2"/><path d="M16 8V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h2"/>',
		open: '<path d="M14 4h6v6M20 4l-9 9"/><path d="M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/>',
		up: '<path d="M12 19V5M5 12l7-7 7 7"/>',
		check: '<path d="m5 12.5 4.5 4.5L19 7.5"/>',
		mute: '<path d="M4 9v6h4l5 4V5L8 9H4Z"/><path d="m16.5 9.5 5 5M21.5 9.5l-5 5"/>',
		undo: '<path d="M9 14 4 9l5-5"/><path d="M4 9h10.5a5.5 5.5 0 0 1 0 11H11"/>',
		pause: '<path d="M8 5v14M16 5v14"/>',
		play: '<path d="M7 5v14l12-7L7 5Z"/>',
		grid: '<rect x="4" y="4" width="7" height="7" rx="2"/><rect x="13" y="4" width="7" height="7" rx="2"/><rect x="4" y="13" width="7" height="7" rx="2"/><rect x="13" y="13" width="7" height="7" rx="2"/>',
		list: '<path d="M9 6h11M9 12h11M9 18h11"/><circle cx="4.5" cy="6" r="1"/><circle cx="4.5" cy="12" r="1"/><circle cx="4.5" cy="18" r="1"/>',
		pulse: '<path d="M3 12h4l2-6 4 12 2-6h6"/>'
	};
	const svg = (n, s) => `<svg viewBox="0 0 24 24" width="${s || 18}" height="${s || 18}" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${P[n] || ''}</svg>`;
	const fa = (n) => String(n).replace(/\d/g, (d) => '۰۱۲۳۴۵۶۷۸۹'[d]).replace(/\./g, '٫');
	const dayKey = (ts) => { const d = new Date(ts * 1000); return d.getFullYear() + '-' + d.getMonth() + '-' + d.getDate(); };
	const fmt = (ts, o) => { try { return new Intl.DateTimeFormat('fa-IR-u-ca-persian', o).format(new Date(ts * 1000)); } catch (e) { return ''; } };
	const dayLabel = (ts) => { const now = new Date(), y = new Date(now); y.setDate(now.getDate() - 1); if (dayKey(ts) === dayKey(now / 1000)) return 'امروز'; if (dayKey(ts) === dayKey(y / 1000)) return 'دیروز'; return fmt(ts, { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }); };
	const clock = (ts) => fmt(ts, { hour: '2-digit', minute: '2-digit', second: '2-digit' });
	const hm = (ts) => fmt(ts, { hour: '2-digit', minute: '2-digit' });
	const dm = (ts) => fmt(ts, { day: 'numeric', month: 'short' });
	const ago = (ts) => { const s = Math.max(0, Date.now() / 1000 - ts); if (s < 60) return 'همین حالا'; if (s < 3600) return fa(Math.floor(s / 60)) + ' دقیقه پیش'; if (s < 86400) return fa(Math.floor(s / 3600)) + ' ساعت پیش'; if (s < 30 * 86400) return fa(Math.floor(s / 86400)) + ' روز پیش'; return dm(ts); };
	const qs = () => { const o = {}; ['level', 'channel', 'user', 'q', 'range'].forEach((k) => { if (F[k] !== '' && F[k] != null) o[k] = F[k]; }); return o; };
	const here = () => location.hash.split('?')[0] === '#logs';
	const ms = (v) => (v >= 1000 ? fa((v / 1000).toFixed(1)) + ' ثانیه' : fa(v) + ' میلی‌ثانیه');
	/* Titles copied from the old activity log read «برچسب: متن»; show the label as a small tag instead. */
	const split = (t) => { const m = /^([^:]{2,26}): (.+)$/.exec(t || ''); return m ? [m[1], m[2]] : ['', t || '']; };

	const TABS = [['overview', 'نمای کلی', 'grid'], ['issues', 'خطاها و باگ‌ها', 'bug'], ['events', 'همهٔ رویدادها', 'list'], ['live', 'زنده و آپتایم', 'pulse']];

	EXT.logs = async function (params, helpers) {
		H = helpers;
		stop();
		TAB = TABS.some((t) => t[0] === params.tab) ? params.tab : 'overview';
		F = { level: params.level || '', channel: params.channel || '', user: params.user || '', q: params.q || '', range: params.range || '7d' };
		H.main.innerHTML = `
		<div class="lg-shell">
			<div class="tp-listbar lg-bar" role="toolbar" aria-label="گزارش رویدادها">
				<div class="tp-tb-t"><h2>گزارش رویدادها</h2><small data-sub>همهٔ رویدادها، خطاها و وضعیت سایت در یک جا</small></div>
				<span class="lg-status" data-status hidden></span>
				<button type="button" class="tp-btn ghost sm" data-refresh>${svg('refresh', 15)}<span>تازه کردن</span></button>
			</div>
			<nav class="lg-tabs" role="tablist" aria-label="بخش‌ها">${TABS.map(([k, l, i]) => `<button type="button" role="tab" data-tab="${k}" aria-selected="${k === TAB}" class="${k === TAB ? 'on' : ''}">${svg(i, 16)}<span>${l}</span><em data-badge="${k}" hidden></em></button>`).join('')}<i class="lg-tabs-pill" aria-hidden="true"></i></nav>
			<div class="lg-body" data-body></div>
		</div>`;
		wireShell();
		pill();
		if (document.fonts && document.fonts.ready) document.fonts.ready.then(pill);
		await show(TAB);
		status();
	};

	function stop() { if (timer) clearInterval(timer); timer = null; document.removeEventListener('keydown', keys); }
	function every(fn, msx) { if (timer) clearInterval(timer); timer = setInterval(() => { if (!here()) { stop(); return; } if (document.visibilityState === 'visible') fn(); }, msx); }
	function pill() {
		const nav = H.main.querySelector('.lg-tabs'), on = nav && nav.querySelector('.on'), p = nav && nav.querySelector('.lg-tabs-pill');
		if (!on || !p) return;
		p.style.width = on.offsetWidth + 'px'; p.style.transform = `translateX(${on.offsetLeft}px)`;
	}
	function body() { return H.main.querySelector('[data-body]'); }

	async function show(tab) {
		TAB = tab; stop();
		H.main.querySelectorAll('[data-tab]').forEach((b) => { const on = b.dataset.tab === tab; b.classList.toggle('on', on); b.setAttribute('aria-selected', String(on)); });
		pill();
		const q = tab === 'events' ? Object.assign({ tab }, qs()) : { tab };
		history.replaceState(null, '', '#logs?' + H.qs(q));
		body().innerHTML = H.loading(4);
		try {
			if (tab === 'overview') await overview();
			else if (tab === 'issues') await issues();
			else if (tab === 'events') await events();
			else await liveTab();
		} catch (e) { body().innerHTML = H.empty('بارگیری نشد', (e && e.message) || 'دوباره تلاش کنید.'); }
	}

	async function status() {
		try {
			const d = await H.api({ path: '/takht-panel/v1/audit/live' });
			const el = H.main.querySelector('[data-status]'); if (!el) return;
			const c = d.check, stale = !c || Date.now() / 1000 - c.ts > 20 * 60;
			el.hidden = false;
			el.className = 'lg-status ' + (stale ? 'is-unk' : c.ok ? 'is-up' : 'is-down');
			el.innerHTML = `<i></i><span>${stale ? 'وضعیت نامعلوم' : c.ok ? 'سایت در دسترس است' : 'سایت جواب نمی‌دهد'}</span>${c ? `<small>${ago(c.ts)}</small>` : ''}`;
			if (ISS == null) { const i = await H.api({ path: '/takht-panel/v1/audit/issues' }); ISS = i.issues; }
			badge();
		} catch (e) { /* the status pill is extra */ }
	}
	function badge() {
		const b = H.main.querySelector('[data-badge=issues]'); if (!b || !ISS) return;
		const n = ISS.filter((x) => x.state === 'open' || x.state === 'reopened').length;
		b.hidden = !n; b.textContent = fa(n > 99 ? '99+' : n);
		b.classList.toggle('is-bad', ISS.some((x) => (x.state === 'open' || x.state === 'reopened') && x.level >= 4));
	}

	function wireShell() {
		const m = H.main;
		m.querySelector('.lg-tabs').addEventListener('click', (e) => { const b = e.target.closest('[data-tab]'); if (b && b.dataset.tab !== TAB) show(b.dataset.tab); });
		m.querySelector('.lg-tabs').addEventListener('keydown', (e) => {
			if (!/Arrow(Left|Right)/.test(e.key)) return;
			const i = TABS.findIndex((t) => t[0] === TAB), n = (i + (e.key === 'ArrowLeft' ? 1 : -1) + TABS.length) % TABS.length; // RTL: left = next
			show(TABS[n][0]).then(() => m.querySelector(`[data-tab=${TABS[n][0]}]`).focus());
		});
		m.querySelector('[data-refresh]').addEventListener('click', () => { ISS = null; show(TAB); status(); });
		if (!EXT.logs.rs) { EXT.logs.rs = 1; window.addEventListener('resize', () => { if (here()) pill(); }); }
	}

	/* ---------- small charts ---------- */

	/** Area sparkline; values may be null (no data). Hover shows the value at that point. */
	function spark(series, o) {
		o = o || {};
		const W = 240, Hh = 56, n = series.length, vals = series.map((v) => (v == null ? null : +v));
		const nums = vals.filter((v) => v != null), max = Math.max(o.min || 1, ...nums, 0), lo = o.floor != null ? o.floor : 0;
		const x = (i) => (n < 2 ? W / 2 : (i / (n - 1)) * W), y = (v) => Hh - 4 - ((v - lo) / Math.max(1e-9, max - lo)) * (Hh - 10);
		let d = '', a = '', pen = false, first = 0;
		vals.forEach((v, i) => {
			if (v == null) { if (pen) a += `L${x(i - 1).toFixed(1)},${Hh}Z`; pen = false; return; }
			const px = x(i).toFixed(1), py = y(Math.max(lo, v)).toFixed(1);
			if (!pen) { d += `M${px},${py}`; a += `M${px},${Hh}L${px},${py}`; first = i; pen = true; } else { d += `L${px},${py}`; a += `L${px},${py}`; }
		});
		if (pen) a += `L${x(n - 1).toFixed(1)},${Hh}Z`;
		const lastI = vals.map((v, i) => (v == null ? -1 : i)).filter((i) => i >= 0).pop();
		const dot = lastI != null && lastI >= 0 ? `<circle class="sp-dot" cx="${x(lastI).toFixed(1)}" cy="${y(Math.max(lo, vals[lastI])).toFixed(1)}" r="3"/>` : '';
		return `<svg class="sp ${o.cls || ''}" viewBox="0 0 ${W} ${Hh}" preserveAspectRatio="none" aria-hidden="true"><path class="sp-a" d="${a}"/><path class="sp-l" d="${d}" vector-effect="non-scaling-stroke"/>${dot}<line class="sp-x" x1="0" x2="0" y1="0" y2="${Hh}" vector-effect="non-scaling-stroke"/></svg>`;
	}
	/** Bars (for counts: errors, orders …). */
	function sbars(series, o) {
		o = o || {};
		const W = 240, Hh = 56, n = series.length, max = Math.max(1, ...series.map((v) => +v || 0)), bw = W / n;
		return `<svg class="sp sp-bars ${o.cls || ''}" viewBox="0 0 ${W} ${Hh}" preserveAspectRatio="none" aria-hidden="true">${series.map((v, i) => { const h = v ? Math.max(3, (v / max) * (Hh - 6)) : 1.5; return `<rect x="${(i * bw + bw * 0.18).toFixed(1)}" y="${(Hh - h).toFixed(1)}" width="${(bw * 0.64).toFixed(1)}" height="${h.toFixed(1)}" rx="1.5" class="${v ? '' : 'z'}"/>`; }).join('')}<line class="sp-x" x1="0" x2="0" y1="0" y2="${Hh}" vector-effect="non-scaling-stroke"/></svg>`;
	}
	/** Hover readout for any .lg-kpi chart: needs data-s (JSON series), data-t0, data-step, data-unit on the card. */
	function wireHover(root) {
		root.querySelectorAll('[data-hover]').forEach((card) => {
			const box = card.querySelector('.lg-kpi-g'), tip = card.querySelector('.lg-kpi-tip'), line = card.querySelector('.sp-x');
			if (!box || !tip) return;
			const s = JSON.parse(card.dataset.s), t0 = +card.dataset.t0, step = +card.dataset.step, unit = card.dataset.unit || '', bars = !!card.querySelector('.sp-bars');
			const move = (cx) => {
				const r = box.getBoundingClientRect(), f = Math.min(1, Math.max(0, (cx - r.left) / r.width));
				const i = bars ? Math.min(s.length - 1, Math.floor(f * s.length)) : Math.round(f * (s.length - 1));
				const xx = bars ? ((i + 0.5) / s.length) * 240 : (i / Math.max(1, s.length - 1)) * 240;
				if (line) { line.setAttribute('x1', xx); line.setAttribute('x2', xx); line.style.opacity = 1; }
				const v = s[i], t = t0 + i * step;
				tip.hidden = false;
				tip.innerHTML = `<b>${v == null ? 'بدون داده' : unit === 'ms' ? ms(v) : unit === '%' ? fa(v) + '٪' : H.num(v)}</b><span>${step >= 86400 ? dm(t) : hm(t) + ' تا ' + hm(t + step)}</span>`;
				tip.style.insetInlineStart = 'auto';
				tip.style.left = Math.min(r.width - 10, Math.max(10, (xx / 240) * r.width)) + 'px';
			};
			box.addEventListener('pointermove', (e) => move(e.clientX));
			box.addEventListener('pointerdown', (e) => move(e.clientX));
			box.addEventListener('pointerleave', () => { tip.hidden = true; if (line) line.style.opacity = 0; });
		});
	}

	/* ---------- tab 1: overview ---------- */

	const KPI = [
		// key, label, icon, better (up|down|''), kind (line|bars), unit, filter for «همهٔ رویدادها», group
		['errors', 'خطاها', 'bug', 'down', 'bars', '', { level: '4' }, 'health'],
		['warns', 'هشدارها', 'bug', 'down', 'bars', '', { level: '3' }, 'health'],
		['uptime', 'در دسترس بودن', 'pulse', 'up', 'line', '%', null, 'health'],
		['ms', 'میانگین زمان پاسخ', 'clock', 'down', 'line', 'ms', null, 'health'],
		['srv', 'پاسخ خراب سرور (۵۰۰)', 'bug', 'down', 'bars', '', { channel: 'rest' }, 'health'],
		['slow', 'درخواست کند (بیش از ۲ ثانیه)', 'clock', 'down', 'bars', '', { channel: 'perf' }, 'health'],
		['jserr', 'خطای مرورگر (جاوااسکریپت)', 'code', 'down', 'bars', '', { channel: 'js' }, 'health'],
		['n404', 'صفحهٔ پیدانشده (۴۰۴)', 'lost', 'down', 'bars', '', null, 'health'],
		['failed', 'ورود ناموفق', 'shield', 'down', 'bars', '', { channel: 'auth', level: '3' }, 'security'],
		['logins', 'ورود موفق', 'user', '', 'line', '', { channel: 'auth', q: 'ورود' }, 'security'],
		['members', 'عضو تازه', 'user', 'up', 'bars', '', { channel: 'users' }, 'activity'],
		['reqs', 'بازدید صفحه‌ها', 'eye', 'up', 'line', '', null, 'activity'],
		['orders', 'سفارش تازه', 'bag', 'up', 'bars', '', { channel: 'shop' }, 'activity'],
		['comments', 'نظر تازه', 'chat', 'up', 'bars', '', { channel: 'comments' }, 'activity'],
		['content', 'تغییر در محتوا', 'doc', '', 'bars', '', { channel: 'content' }, 'activity'],
		['mails', 'ایمیل فرستاده‌شده', 'mail', '', 'bars', '', { channel: 'mail' }, 'activity'],
		['mailfail', 'ایمیل نرسیده', 'mail', 'down', 'bars', '', { channel: 'mail', level: '3' }, 'health'],
		['events', 'همهٔ رویدادها', 'list', '', 'line', '', {}, 'activity']
	];
	const GROUPS = [['health', 'سلامت سایت', 'خطاها، سرعت و در دسترس بودن'], ['security', 'امنیت', 'ورودهای موفق و ناموفق'], ['activity', 'فعالیت', 'بازدید، عضو، سفارش، نظر، ایمیل']];

	async function overview() {
		const [k, u] = await Promise.all([H.api({ path: '/takht-panel/v1/audit/kpi?range=' + KR }), H.api({ path: '/takht-panel/v1/audit/uptime' })]);
		if (ISS == null) { try { ISS = (await H.api({ path: '/takht-panel/v1/audit/issues' })).issues; } catch (e) { ISS = []; } }
		badge();
		const per = KR === '14d' ? '۱۴ روز گذشته' : '۲۴ ساعت گذشته', prevW = KR === '14d' ? '۱۴ روز قبل از آن' : '۲۴ ساعت قبل از آن';
		const card = ([key, label, ico, better, kind, unit, filter]) => {
			const x = k.kpi[key]; if (!x) return '';
			if (unit === 'ms') x.series = x.series.map((v) => v || null); // an hour with no visits has no response time
			const now = x.now, prev = x.prev, has = now != null;
			let delta = '';
			if (has && prev != null && (now || prev)) {
				const diff = unit === '%' ? +(now - prev).toFixed(2) : prev ? Math.round(((now - prev) / prev) * 100) : null;
				const dirn = now > prev ? 'up' : now < prev ? 'down' : '';
				const good = !better || !dirn ? 'flat' : dirn === better ? 'good' : 'bad';
				const txt = diff == null ? 'تازه' : unit === '%' ? (diff > 0 ? '+' : '') + fa(diff) + ' واحد' : (diff > 0 ? '+' : '') + fa(diff) + '٪';
				delta = `<span class="lg-delta is-${good}" title="نسبت به ${prevW}: ${unit === 'ms' ? ms(prev) : unit === '%' ? fa(prev) + '٪' : H.num(prev)}">${dirn ? svg('up', 12) : ''}${txt}</span>`;
			}
			const val = !has ? '—' : unit === 'ms' ? (now >= 1000 ? fa((now / 1000).toFixed(1)) + '<small>ثانیه</small>' : fa(now) + '<small>میلی‌ثانیه</small>') : unit === '%' ? fa(now) + '<small>٪</small>' : H.num(now);
			const bad = better === 'down' && now > 0, tone = key === 'uptime' ? (now == null ? '' : now >= 99.5 ? 'is-ok' : now >= 95 ? 'is-warn' : 'is-bad') : bad && /errors|srv|mailfail/.test(key) ? 'is-bad' : bad ? 'is-warn' : '';
			const g = kind === 'bars' ? sbars(x.series, { cls: tone }) : spark(x.series, { cls: tone, floor: key === 'uptime' ? Math.min(90, ...x.series.filter((v) => v != null)) : 0, min: key === 'uptime' ? 100 : 1 });
			return `<article class="lg-kpi ${tone}" data-hover data-s='${JSON.stringify(x.series)}' data-t0="${k.start}" data-step="${k.step}" data-unit="${unit}">
				<header><span class="lg-kpi-i">${svg(ico, 17)}</span><h3>${label}</h3>${filter ? `<button type="button" class="lg-kpi-go" data-go='${JSON.stringify(filter)}' title="دیدن رویدادها" aria-label="دیدن رویدادهای ${label}">${svg('open', 14)}</button>` : ''}</header>
				<div class="lg-kpi-v"><b>${val}</b>${delta}</div>
				<div class="lg-kpi-g">${g}<div class="lg-kpi-tip" hidden></div></div>
				<footer><span>${per}</span><span>${k.step >= 86400 ? 'هر ستون یک روز' : 'هر ستون یک ساعت'}</span></footer>
			</article>`;
		};
		const open = (ISS || []).filter((x) => x.state === 'open' || x.state === 'reopened').sort((a, b) => b.level - a.level || b.last - a.last).slice(0, 6);
		body().innerHTML = `
			<div class="lg-ov-h"><p>هر کارت نمودار خودش را دارد. با بردن نشانگر روی نمودار، عدد همان ساعت یا روز دیده می‌شود.</p>
				<div class="lg-seg" role="group" aria-label="بازه">${[['24h', '۲۴ ساعت'], ['14d', '۱۴ روز']].map(([v, l]) => `<button type="button" data-kr="${v}" class="${KR === v ? 'on' : ''}">${l}</button>`).join('')}</div></div>
			${GROUPS.map(([g, t, s]) => `<section class="lg-grp"><div class="lg-grp-h"><h2>${t}</h2><small>${s}</small></div><div class="lg-kpis">${KPI.filter((x) => x[7] === g).map(card).join('')}</div></section>`).join('')}
			${uptimeCard(u)}
			<div class="lg-two">
				<section class="tp-card lg-box"><div class="lg-box-h"><h2>${svg('bug', 17)}خطاهای باز</h2><button type="button" class="tp-btn ghost sm" data-goto="issues">همه</button></div>
					${open.length ? `<ol class="lg-mini">${open.map((x) => `<li class="lv-${LEVEL[x.level][1]}"><button type="button" data-iss="${x.sig}"><em>${LEVEL[x.level][0]}</em><b>${H.esc(split(x.title)[1])}</b><span>${fa(x.n)} بار؛ ${ago(x.last)}</span></button></li>`).join('')}</ol>` : `<div class="lg-ok">${svg('check', 22)}<b>خطای باز نیست</b><span>هر خطا یا هشدار تازه این‌جا دیده می‌شود.</span></div>`}
				</section>
				<section class="tp-card lg-box"><div class="lg-box-h"><h2>${svg('shield', 17)}بیشترین ورود ناموفق</h2><small>${per}</small></div>
					${k.ips.length ? `<ol class="lg-mini">${k.ips.map((x) => `<li class="lv-warn"><button type="button" data-ip="${H.esc(x.ip)}"><code dir="ltr">${H.esc(x.ip)}</code><b>${fa(x.n)} بار</b><span>${ago(x.last)}</span></button></li>`).join('')}</ol>` : `<div class="lg-ok">${svg('shield', 22)}<b>ورود ناموفقی نبود</b><span>نشانی‌هایی که پشت سر هم رمز اشتباه بزنند این‌جا می‌آیند.</span></div>`}
				</section>
			</div>`;
		wireHover(body());
		wireUptime(body());
		body().onclick = (e) => {
			const t = e.target;
			const kr = t.closest('[data-kr]'); if (kr) { KR = kr.dataset.kr; show('overview'); return; }
			const go = t.closest('[data-go]'); if (go) { F = Object.assign({ level: '', channel: '', user: '', q: '', range: KR === '14d' ? '30d' : '24h' }, JSON.parse(go.dataset.go)); show('events'); return; }
			const gt = t.closest('[data-goto]'); if (gt) { show(gt.dataset.goto); return; }
			const ip = t.closest('[data-ip]'); if (ip) { F = { level: '', channel: '', user: '', q: ip.dataset.ip, range: '' }; show('events'); return; }
			const is = t.closest('[data-iss]'); if (is) { IF.open = is.dataset.iss; IF.state = 'all'; show('issues'); }
		};
		every(() => { if (TAB === 'overview' && !document.querySelector('.lg-kpi:hover')) overview().catch(() => {}); }, 60000);
	}

	function uptimeCard(u) {
		const cls = (d) => (!d.c ? 'nd' : d.o === d.c ? 'up' : d.o / d.c >= 0.95 ? 'part' : 'down');
		const pct = u.pct30 == null ? '—' : fa(u.pct30) + '٪';
		const since = u.since ? 'بررسی از ' + dm(u.since) + ' شروع شده' : 'هنوز بررسی‌ای ثبت نشده';
		return `<section class="tp-card lg-up">
			<div class="lg-up-h"><div><h2>${svg('pulse', 17)}در دسترس بودن سایت (۹۰ روز)</h2><small>هر ۵ دقیقه سایت خودش را باز می‌کند و جواب را می‌سنجد. ${since}.</small></div>
				<div class="lg-up-n"><span><b>${pct}</b><small>۳۰ روز گذشته</small></span><span><b>${u.ms30 == null ? '—' : ms(u.ms30)}</b><small>میانگین زمان جواب</small></span></div></div>
			<div class="lg-up-bar" role="img" aria-label="وضعیت روزانه">${u.days.map((d, i) => `<i class="${cls(d)}" data-i="${i}"></i>`).join('')}<div class="lg-up-tip" hidden></div></div>
			<div class="lg-up-f"><span>۹۰ روز پیش</span><span class="lg-up-key"><i class="up"></i>بی‌مشکل<i class="part"></i>کمی قطعی<i class="down"></i>قطعی<i class="nd"></i>بدون داده</span><span>امروز</span></div>
		</section>`;
	}
	function wireUptime(root) {
		const bar = root.querySelector('.lg-up-bar'); if (!bar) return;
		const tip = bar.querySelector('.lg-up-tip');
		let days = null;
		bar.addEventListener('pointerover', async (e) => {
			const i = e.target.closest('i[data-i]'); if (!i) return;
			if (!days) { try { days = (await H.api({ path: '/takht-panel/v1/audit/uptime' })).days; } catch (er) { return; } }
			const d = days[+i.dataset.i]; if (!d) return;
			tip.hidden = false;
			tip.innerHTML = `<b>${fmt(d.t, { weekday: 'long', day: 'numeric', month: 'long' })}</b><span>${d.c ? fa((Math.round((1000 * d.o) / d.c) / 10)) + '٪ در دسترس؛ ' + fa(d.c) + ' بررسی' + (d.c - d.o ? '؛ ' + fa(d.c - d.o) + ' بی‌جواب' : '') + '؛ ' + ms(d.ms) : 'بررسی‌ای ثبت نشده (یا هنوز شروع نشده بود، یا کسی سایت را باز نکرده بود که زمان‌بند اجرا شود)'}</span>`;
			const r = bar.getBoundingClientRect(), ir = i.getBoundingClientRect();
			tip.style.left = Math.min(r.width - 120, Math.max(120, ir.left - r.left + ir.width / 2)) + 'px';
		});
		bar.addEventListener('pointerleave', () => { tip.hidden = true; });
	}

	/* ---------- tab 2: issues ---------- */

	const STATE = { open: ['باز', 'is-open'], reopened: ['دوباره رخ داد', 'is-re'], resolved: ['حل‌شده', 'is-done'], ignored: ['نادیده', 'is-mute'] };
	async function issues() {
		if (ISS == null || !IF.keep) ISS = (await H.api({ path: '/takht-panel/v1/audit/issues' })).issues;
		IF.keep = false;
		badge();
		const cnt = (s) => ISS.filter((x) => (s === 'all' ? true : s === 'open' ? x.state === 'open' || x.state === 'reopened' : x.state === s)).length;
		body().innerHTML = `
			<div class="lg-ov-h"><p>خطاها و هشدارهای ۳۰ روز گذشته، دسته‌بندی‌شده: هر ردیف یک مشکل است با تعداد دفعات و نمودار ۱۴ روزش. مشکلی که «حل‌شده» بزنید و دوباره رخ دهد، خودش باز می‌شود.</p></div>
			<div class="lg-filters">
				<div class="lg-seg" role="group" aria-label="وضعیت">${[['open', 'باز'], ['resolved', 'حل‌شده'], ['ignored', 'نادیده'], ['all', 'همه']].map(([v, l]) => `<button type="button" data-is="${v}" class="${IF.state === v ? 'on' : ''}">${l}<em>${fa(cnt(v))}</em></button>`).join('')}</div>
				<label class="lg-find">${svg('search', 16)}<input type="search" value="${H.esc(IF.q)}" placeholder="جست‌وجو در خطاها…" aria-label="جست‌وجو در خطاها" data-iq></label>
			</div>
			<div class="lg-iss" data-iss-list></div>`;
		renderIssues();
		const q = body().querySelector('[data-iq]'); let t = 0;
		q.addEventListener('input', () => { clearTimeout(t); t = setTimeout(() => { IF.q = q.value.trim(); renderIssues(); }, 200); });
		body().onclick = async (e) => {
			const s = e.target.closest('[data-is]'); if (s) { IF.state = s.dataset.is; body().querySelectorAll('[data-is]').forEach((b) => b.classList.toggle('on', b === s)); renderIssues(); return; }
			const act = e.target.closest('[data-set]');
			if (act) {
				const li = act.closest('[data-sig]'), sig = li.dataset.sig, st = act.dataset.set;
				await H.busy(act, () => H.apiAny({ path: '/takht-panel/v1/audit/issues', method: 'POST', data: { sig, state: st } }));
				const it = ISS.find((x) => x.sig === sig); if (it) it.state = st;
				H.toast(st === 'resolved' ? 'حل‌شده علامت خورد. اگر دوباره رخ دهد باز می‌شود.' : st === 'ignored' ? 'نادیده گرفته شد.' : 'دوباره باز شد.');
				IF.keep = true; issues(); return;
			}
			const ev = e.target.closest('[data-events]'); if (ev) { F = { level: '3', channel: ev.dataset.ch, user: '', q: ev.dataset.events, range: '30d' }; show('events'); return; }
			const cp = e.target.closest('[data-icopy]');
			if (cp) { const it = ISS.find((x) => x.sig === cp.closest('[data-sig]').dataset.sig); try { await navigator.clipboard.writeText(`${it.title}\n${it.channel}.${it.action}; ${it.n}x; ${new Date(it.first * 1000).toISOString()} .. ${new Date(it.last * 1000).toISOString()}`); H.toast('کپی شد.'); } catch (er) { H.toast('کپی ممکن نشد.'); } return; }
			const sum = e.target.closest('.lg-is-sum'); if (sum) { const li = sum.closest('[data-sig]'); li.classList.toggle('is-open'); sum.setAttribute('aria-expanded', String(li.classList.contains('is-open'))); }
		};
	}
	function renderIssues() {
		const box = body().querySelector('[data-iss-list]'); if (!box) return;
		const q = IF.q.toLowerCase();
		const list = ISS.filter((x) => (IF.state === 'all' ? true : IF.state === 'open' ? x.state === 'open' || x.state === 'reopened' : x.state === IF.state))
			.filter((x) => !q || (x.title + ' ' + x.channel + ' ' + x.action).toLowerCase().includes(q))
			.sort((a, b) => (b.state === 'reopened') - (a.state === 'reopened') || b.level - a.level || b.last - a.last);
		if (!list.length) { box.innerHTML = `<div class="lg-ok big">${svg('check', 30)}<b>${IF.state === 'open' ? 'خطای بازی نمانده' : 'چیزی پیدا نشد'}</b><span>${IF.state === 'open' ? 'هر خطا یا هشدار تازه خودش این‌جا اضافه می‌شود.' : 'فیلتر را عوض کنید.'}</span></div>`; return; }
		box.innerHTML = `<div class="lg-is-head" aria-hidden="true"><span>مشکل</span><span>۱۴ روز</span><span>دفعات</span><span>آخرین بار</span><span></span></div><ol>${list.map((x) => {
			const lv = LEVEL[x.level] || LEVEL[3], ch = CH[x.channel] || [x.channel, 'bug'], st = STATE[x.state] || STATE.open, [tag, txt] = split(x.title);
			return `<li class="lg-is lv-${lv[1]} ${x.sig === IF.open ? 'is-open' : ''}" data-sig="${x.sig}">
				<button type="button" class="lg-is-sum" aria-expanded="${x.sig === IF.open}">
					<span class="lg-ic">${svg(ch[1], 17)}</span>
					<span class="lg-main"><b>${H.esc(txt)}</b><span class="lg-sub"><em class="lg-lv">${lv[0]}</em><span class="lg-ch">${H.esc(tag || ch[0])}</span><span class="lg-st ${st[1]}">${st[0]}</span></span></span>
					<span class="lg-is-sp">${sbars(x.line, { cls: x.level >= 4 ? 'is-bad' : 'is-warn' })}</span>
					<span class="lg-is-n"><b>${H.num(x.n)}</b><small>بار</small></span>
					<span class="lg-is-t"><time title="${H.esc(fmt(x.last, { dateStyle: 'full', timeStyle: 'short' }))}">${ago(x.last)}</time><small>اولین: ${dm(x.first)}</small></span>
					<span class="lg-chev">${svg('chev', 16)}</span>
				</button>
				<div class="lg-is-det">
					<dl><dt>نوع</dt><dd>${H.esc(ch[0])} <code dir="ltr">${H.esc(x.channel)}.${H.esc(x.action)}</code></dd>
					<dt>اولین بار</dt><dd>${H.esc(fmt(x.first, { dateStyle: 'full', timeStyle: 'short' }))}</dd>
					<dt>آخرین بار</dt><dd>${H.esc(fmt(x.last, { dateStyle: 'full', timeStyle: 'short' }))}</dd>
					<dt>تعداد</dt><dd>${H.num(x.n)} ردیف در گزارش${x.ips ? '؛ از ' + fa(x.ips) + ' نشانی IP' : ''} (خطاهای تکراری هر ۱۰ دقیقه یک ردیف می‌شوند)</dd></dl>
					<div class="lg-det-a">
						${x.state === 'resolved' || x.state === 'ignored' ? `<button type="button" class="tp-btn ghost sm" data-set="open">${svg('undo', 14)}<span>باز کردن دوباره</span></button>` : `<button type="button" class="tp-btn sm" data-set="resolved">${svg('check', 14)}<span>حل شد</span></button><button type="button" class="tp-btn ghost sm" data-set="ignored">${svg('mute', 14)}<span>نادیده بگیر</span></button>`}
						<button type="button" class="tp-btn ghost sm" data-events="${H.esc(x.title)}" data-ch="${H.esc(x.channel)}">${svg('list', 14)}<span>دیدن رویدادها</span></button>
						<button type="button" class="tp-btn ghost sm" data-icopy>${svg('copy', 14)}<span>کپی</span></button>
					</div>
				</div></li>`;
		}).join('')}</ol>`;
		IF.open = null;
		const o = box.querySelector('.lg-is.is-open'); if (o) o.scrollIntoView({ block: 'center', behavior: 'smooth' });
	}

	/* ---------- tab 3: all events ---------- */

	async function events() {
		const S = await H.api({ path: '/takht-panel/v1/audit/stats' });
		const chans = Object.keys(CH).filter((k) => S.channels[k] || F.channel === k);
		H.main.querySelector('[data-sub]').textContent = H.num(S.total) + ' رویداد ثبت‌شده' + (S.first ? '؛ از ' + fmt(S.first, { day: 'numeric', month: 'long', year: 'numeric' }) : '');
		body().innerHTML = `
			<section class="tp-card lg-chart"><div class="lg-chart-h"><h2>۲۴ ساعت گذشته، به تفکیک سطح</h2><div class="lg-legend">${[1, 2, 3, 4, 5].map((l) => `<span class="lv-${LEVEL[l][1]}"><i></i>${LEVEL[l][0]}</span>`).join('')}</div></div>${chart(S.series)}</section>
			<div class="lg-evbar">
				<button type="button" class="lg-live on" data-live aria-pressed="true"><i></i><span>به‌روزرسانی زنده</span></button>
				<div class="lg-exp"><button type="button" class="tp-btn ghost sm" data-exp-open aria-haspopup="menu" aria-expanded="false">${svg('dl', 15)}<span>خروجی</span></button>
					<div class="lg-menu" role="menu" hidden><button type="button" role="menuitem" data-exp="csv">فایل CSV (اکسل)</button><button type="button" role="menuitem" data-exp="json">فایل JSON</button></div></div>
			</div>
			<section class="lg-filters">
				<label class="lg-find">${svg('search', 16)}<input type="search" value="${H.esc(F.q)}" placeholder="جست‌وجو در عنوان، جزئیات، IP…" aria-label="جست‌وجو" data-f="q"><kbd>/</kbd></label>
				<div class="lg-seg" role="group" aria-label="سطح">${[['', 'همه'], ['2', 'مهم به بالا'], ['3', 'هشدار به بالا'], ['4', 'فقط خطا']].map(([v, l]) => `<button type="button" data-level="${v}" class="${F.level === v ? 'on' : ''}">${l}</button>`).join('')}</div>
				<select dir="rtl" data-f="range" aria-label="زمان">${[['today', 'امروز'], ['24h', '۲۴ ساعت گذشته'], ['7d', '۷ روز گذشته'], ['30d', '۳۰ روز گذشته'], ['', 'همهٔ زمان‌ها']].map(([v, l]) => `<option value="${v}" ${F.range === v ? 'selected' : ''}>${l}</option>`).join('')}</select>
				<select dir="rtl" data-f="user" aria-label="شخص"><option value="">همهٔ افراد</option><option value="0" ${F.user === '0' ? 'selected' : ''}>بازدیدکننده (بدون حساب)</option>${S.users.map((u) => `<option value="${u.id}" ${String(F.user) === String(u.id) ? 'selected' : ''}>${H.esc(u.name)}${u.staff ? ' (مدیر)' : ''}</option>`).join('')}</select>
			</section>
			<div class="lg-chips" role="group" aria-label="نوع رویداد"><button type="button" data-ch="" class="${!F.channel ? 'on' : ''}">همهٔ انواع</button>${chans.map((k) => `<button type="button" data-ch="${k}" class="${F.channel === k ? 'on' : ''}">${svg(CH[k][1], 15)}${CH[k][0]}<em>${H.num(S.channels[k] || 0)}</em></button>`).join('')}</div>
			<div class="lg-count" aria-live="polite"></div>
			<div class="lg-list"></div>
			<div class="lg-more-w"><button type="button" class="tp-btn ghost" data-more hidden>${svg('chev', 16)}<span>رویدادهای قدیمی‌تر</span></button></div>
			<button type="button" class="lg-jump" data-jump hidden>${svg('up', 15)}<span></span></button>`;
		wireEvents();
		await load(true);
		every(tick, 10000);
	}

	function chart(series) {
		const W = 720, Hh = 120, bw = W / series.length, max = Math.max(1, ...series.map((s) => Object.values(s.n).reduce((a, b) => a + b, 0)));
		let bars = '';
		series.forEach((s, i) => {
			let y = Hh;
			[1, 2, 3, 4, 5].forEach((l) => {
				const n = s.n[l] || 0; if (!n) return;
				const h = Math.max(2, (n / max) * (Hh - 8)); y -= h;
				bars += `<rect class="lv-${LEVEL[l][1]}" x="${(i * bw + 2).toFixed(1)}" y="${y.toFixed(1)}" width="${(bw - 4).toFixed(1)}" height="${h.toFixed(1)}" rx="2.5"><title>${hm(s.h)}: ${fa(n)} ${LEVEL[l][0]}</title></rect>`;
			});
			if (y === Hh) bars += `<rect class="z" x="${(i * bw + 2).toFixed(1)}" y="${Hh - 2}" width="${(bw - 4).toFixed(1)}" height="2" rx="1"/>`;
		});
		const ticks = series.filter((s, i) => i % 6 === 0).map((s) => `<span>${hm(s.h)}</span>`).join('');
		return `<svg class="lg-bars" viewBox="0 0 ${W} ${Hh}" preserveAspectRatio="none" role="img" aria-label="تعداد رویدادها در هر ساعت">${bars}</svg><div class="lg-ticks" dir="ltr">${ticks}<span>اکنون</span></div>`;
	}

	async function load(reset) {
		if (busy) return; busy = true;
		const list = body().querySelector('.lg-list'); if (!list) { busy = false; return; }
		if (reset) { rows = []; pending = []; list.innerHTML = '<div class="lg-skel"><i></i><i></i><i></i><i></i></div>'; }
		const o = qs(); if (!reset && rows.length) o.before = rows[rows.length - 1].id;
		try {
			const d = await H.api({ path: '/takht-panel/v1/audit?' + H.qs(Object.assign(o, { per: 60 })) });
			if (reset) { total = d.total || 0; last = d.last; }
			rows = rows.concat(d.rows);
			render();
			const mb = body().querySelector('[data-more]'); if (mb) mb.hidden = d.rows.length < 60;
		} finally { busy = false; }
	}

	function rowHtml(r) {
		const ch = CH[r.channel] || [r.channel, 'pulse'], lv = LEVEL[r.level] || LEVEL[1], [tag, txt] = split(r.title);
		const who = r.user ? `<span class="lg-who"><i>${H.esc((r.user.name || '؟').charAt(0))}</i>${H.esc(r.user.name)}${r.user.staff ? '<em>مدیر</em>' : ''}</span>` : '<span class="lg-who is-anon"><i>؟</i>بازدیدکننده</span>';
		const meta = r.meta && typeof r.meta === 'object' ? Object.entries(r.meta).filter(([k]) => k !== 'from') : [];
		return `<li class="lg-row lv-${lv[1]}" data-id="${r.id}">
			<button type="button" class="lg-sum" aria-expanded="false">
				<span class="lg-ic">${svg(ch[1], 17)}</span>
				<span class="lg-main"><b>${H.esc(txt)}</b><span class="lg-sub">${who}<span class="lg-ch">${H.esc(tag || ch[0])}</span>${r.ip ? `<code dir="ltr">${H.esc(r.ip)}</code>` : ''}</span></span>
				<span class="lg-side"><em class="lg-lv">${lv[0]}</em><time title="${H.esc(fmt(r.ts, { dateStyle: 'full', timeStyle: 'medium' }))}">${Date.now() / 1000 - r.ts < 86400 ? ago(r.ts) : clock(r.ts)}</time></span>
				<span class="lg-chev">${svg('chev', 16)}</span>
			</button>
			<div class="lg-det" hidden>
				<dl>
					<dt>عنوان کامل</dt><dd>${H.esc(r.title)}</dd>
					<dt>زمان</dt><dd>${H.esc(fmt(r.ts, { dateStyle: 'full', timeStyle: 'medium' }))}</dd>
					<dt>نوع</dt><dd>${H.esc(ch[0])} <code dir="ltr">${H.esc(r.channel)}.${H.esc(r.action)}</code></dd>
					${meta.map(([k, v]) => `<dt>${H.esc(k)}</dt><dd>${H.esc(typeof v === 'object' ? JSON.stringify(v) : v)}</dd>`).join('')}
					${r.ip ? `<dt>IP</dt><dd><code dir="ltr">${H.esc(r.ip)}</code></dd>` : ''}
					${r.ua ? `<dt>مرورگر</dt><dd><code dir="ltr" class="lg-ua">${H.esc(r.ua)}</code></dd>` : ''}
					${r.url ? `<dt>نشانی</dt><dd><code dir="ltr">${H.esc(r.url)}</code></dd>` : ''}
					<dt>شمارهٔ رویداد</dt><dd>${H.num(r.id)}</dd>
				</dl>
				<div class="lg-det-a">${r.object && r.object.link ? `<a class="tp-btn ghost sm" href="${H.esc(r.object.link)}">${svg('open', 14)}<span>باز کردن</span></a>` : ''}<button type="button" class="tp-btn ghost sm" data-copy>${svg('copy', 14)}<span>کپی جزئیات</span></button>${r.ip ? `<button type="button" class="tp-btn ghost sm" data-ip="${H.esc(r.ip)}">${svg('search', 14)}<span>همهٔ رویدادهای این IP</span></button>` : ''}</div>
			</div></li>`;
	}
	function render() {
		const list = body().querySelector('.lg-list'); if (!list) return;
		body().querySelector('.lg-count').textContent = rows.length ? `${fa(rows.length)} از ${fa(total)} رویداد` : '';
		if (!rows.length) { list.innerHTML = H.empty('رویدادی پیدا نشد', 'فیلترها یا زمان را عوض کنید.'); return; }
		let html = '', cur = '';
		rows.forEach((r) => { const k = dayKey(r.ts); if (k !== cur) { html += (cur ? '</ol>' : '') + `<h3 class="lg-day">${H.esc(dayLabel(r.ts))}</h3><ol class="lg-ol">`; cur = k; } html += rowHtml(r); });
		list.innerHTML = html + '</ol>';
	}

	function setF(patch) { Object.assign(F, patch); history.replaceState(null, '', '#logs?' + H.qs(Object.assign({ tab: 'events' }, qs()))); syncControls(); load(true); }
	function syncControls() {
		const m = body();
		m.querySelectorAll('[data-level]').forEach((b) => b.classList.toggle('on', b.dataset.level === F.level));
		m.querySelectorAll('[data-ch]').forEach((b) => b.classList.toggle('on', b.dataset.ch === F.channel));
		m.querySelector('[data-f=range]').value = F.range; m.querySelector('[data-f=user]').value = F.user;
		const q = m.querySelector('[data-f=q]'); if (q.value !== F.q) q.value = F.q;
	}
	function wireEvents() {
		const m = body();
		let t = 0;
		m.querySelector('[data-f=q]').addEventListener('input', (e) => { clearTimeout(t); t = setTimeout(() => setF({ q: e.target.value.trim() }), 300); });
		m.querySelector('[data-f=range]').addEventListener('change', (e) => setF({ range: e.target.value }));
		m.querySelector('[data-f=user]').addEventListener('change', (e) => setF({ user: e.target.value }));
		m.onclick = async (e) => {
			const el = e.target;
			if (!el.closest('.lg-exp')) { const mn = m.querySelector('.lg-menu'); if (mn) mn.hidden = true; }
			if (el.closest('[data-level]')) return setF({ level: el.closest('[data-level]').dataset.level });
			if (el.closest('[data-ch]')) return setF({ channel: el.closest('[data-ch]').dataset.ch });
			if (el.closest('[data-more]')) return H.busy(el.closest('[data-more]'), () => load(false));
			if (el.closest('[data-live]')) { const b = el.closest('[data-live]'), on = !b.classList.contains('on'); b.classList.toggle('on', on); b.setAttribute('aria-pressed', String(on)); on ? every(tick, 10000) : stop(); return; }
			if (el.closest('[data-exp-open]')) { const b = el.closest('[data-exp-open]'), mn = m.querySelector('.lg-menu'); mn.hidden = !mn.hidden; b.setAttribute('aria-expanded', String(!mn.hidden)); return; }
			if (el.closest('[data-exp]')) { m.querySelector('.lg-menu').hidden = true; return exportRows(el.closest('[data-exp]').dataset.exp); }
			if (el.closest('[data-jump]')) { flush(); window.scrollTo({ top: 0, behavior: 'smooth' }); return; }
			if (el.closest('[data-ip]')) return setF({ q: el.closest('[data-ip]').dataset.ip, channel: '', range: '' });
			if (el.closest('[data-copy]')) {
				const id = +el.closest('.lg-row').dataset.id, r = rows.find((x) => x.id === id);
				try { await navigator.clipboard.writeText(JSON.stringify(r, null, 2)); H.toast('جزئیات کپی شد.'); } catch (er) { H.toast('کپی ممکن نشد.'); }
				return;
			}
			const sum = el.closest('.lg-sum');
			if (sum) { const det = sum.nextElementSibling, on = det.hidden; det.hidden = !on; sum.setAttribute('aria-expanded', String(on)); sum.parentNode.classList.toggle('is-open', on); }
		};
		document.addEventListener('keydown', keys);
	}
	function keys(e) {
		if (!here() || TAB !== 'events') { document.removeEventListener('keydown', keys); return; }
		if (e.key === '/' && !/input|textarea|select/i.test(document.activeElement.tagName)) { e.preventDefault(); body().querySelector('[data-f=q]').focus(); }
	}
	async function tick() {
		if (TAB !== 'events' || !rows.length) return;
		const o = qs(); o.after = Math.max(last, rows[0] ? rows[0].id : 0);
		let d; try { d = await H.api({ path: '/takht-panel/v1/audit?' + H.qs(Object.assign(o, { per: 100 })) }); } catch (e) { return; }
		last = Math.max(last, d.last);
		if (!d.rows.length) return;
		pending = d.rows.concat(pending);
		if (window.scrollY > 300) { const j = body().querySelector('[data-jump]'); j.hidden = false; j.querySelector('span').textContent = fa(pending.length) + ' رویداد تازه'; return; }
		flush();
	}
	function flush() {
		if (!pending.length) return;
		const ids = new Set(pending.map((r) => r.id));
		rows = pending.concat(rows.filter((r) => !ids.has(r.id))); total += pending.length; pending = [];
		render();
		body().querySelector('[data-jump]').hidden = true;
		ids.forEach((id) => { const li = body().querySelector(`.lg-row[data-id="${id}"]`); if (li) li.classList.add('is-new'); });
	}
	async function exportRows(kind) {
		H.toast('در حال آماده کردن فایل…');
		const d = await H.api({ path: '/takht-panel/v1/audit?' + H.qs(Object.assign(qs(), { per: 2000 })) });
		const stamp = new Date().toISOString().slice(0, 16).replace(/[T:]/g, '-');
		let blob;
		if (kind === 'json') blob = new Blob([JSON.stringify(d.rows, null, 2)], { type: 'application/json' });
		else {
			const cell = (v) => '"' + String(v == null ? '' : v).replace(/"/g, '""') + '"';
			const head = ['شماره', 'زمان', 'سطح', 'نوع', 'کار', 'عنوان', 'شخص', 'IP', 'نشانی', 'جزئیات'];
			const lines = d.rows.map((r) => [r.id, fmt(r.ts, { dateStyle: 'short', timeStyle: 'medium' }), (LEVEL[r.level] || [''])[0], (CH[r.channel] || [r.channel])[0], r.action, r.title, r.user ? r.user.name : 'بازدیدکننده', r.ip, r.url, r.meta ? JSON.stringify(r.meta) : ''].map(cell).join(','));
			blob = new Blob(['﻿' + head.map(cell).join(',') + '\r\n' + lines.join('\r\n')], { type: 'text/csv;charset=utf-8' });
		}
		const a = document.createElement('a'); a.href = URL.createObjectURL(blob); a.download = 'takht-log-' + stamp + '.' + kind;
		document.body.appendChild(a); a.click(); setTimeout(() => { URL.revokeObjectURL(a.href); a.remove(); }, 1500);
		H.toast(fa(d.rows.length) + ' رویداد در فایل ریخته شد.');
	}

	/* ---------- tab 4: live + uptime ---------- */

	async function liveTab() {
		const [d, u] = await Promise.all([H.api({ path: '/takht-panel/v1/audit/live' }), H.api({ path: '/takht-panel/v1/audit/uptime' })]);
		liveMax = d.max; livePaused = false;
		body().innerHTML = `
			<div class="lg-lv-top">
				<section class="tp-card lg-hb" data-hb></section>
				<section class="tp-card lg-min"><div class="lg-box-h"><h2>${svg('pulse', 17)}۶۰ دقیقهٔ گذشته</h2><div class="lg-legend"><span class="lk-r"><i></i>درخواست در دقیقه</span><span class="lk-e"><i></i>خطای سرور</span><span class="lk-ms"><i></i>زمان پاسخ</span></div></div><div class="lg-min-g" data-min></div></section>
			</div>
			<section class="tp-card lg-checks"><div class="lg-box-h"><h2>${svg('clock', 17)}بررسی‌های ۲۴ ساعت گذشته</h2><small>هر نقطه یک بررسی؛ ارتفاع = زمان جواب</small></div><div data-checks>${checks(u.checks)}</div></section>
			${uptimeCard(u)}
			<section class="tp-card lg-stream">
				<div class="lg-box-h"><h2><i class="lg-rec"></i>جریان زندهٔ رویدادها</h2>
					<div class="lg-stream-a"><span class="lg-stream-n" data-sn></span><button type="button" class="tp-btn ghost sm" data-pause>${svg('pause', 14)}<span>توقف</span></button><button type="button" class="tp-btn ghost sm" data-clear>پاک کردن صفحه</button></div></div>
				<ol class="lg-term" data-term dir="rtl">${d.rows.map(termRow).join('')}</ol>
			</section>`;
		heart(d); minutes(d);
		wireUptime(body());
		body().onclick = async (e) => {
			const p = e.target.closest('[data-pause]');
			if (p) { livePaused = !livePaused; p.innerHTML = livePaused ? `${svg('play', 14)}<span>ادامه</span>` : `${svg('pause', 14)}<span>توقف</span>`; body().querySelector('.lg-stream').classList.toggle('is-paused', livePaused); return; }
			if (e.target.closest('[data-clear]')) { body().querySelector('[data-term]').innerHTML = ''; return; }
			const ck = e.target.closest('[data-check]');
			if (ck) {
				const r = await H.busy(ck, () => H.apiAny({ path: '/takht-panel/v1/audit/uptime', method: 'POST' }));
				H.toast(r && r.ok ? 'سایت جواب داد: ' + ms(r.ms) : 'سایت جواب نداد' + (r && r.err ? ': ' + r.err : ''));
				pollLive(true); status(); return;
			}
			const row = e.target.closest('.lg-trow');
			if (row) row.classList.toggle('is-open');
		};
		every(() => pollLive(false), 5000);
	}
	async function pollLive(force) {
		if (TAB !== 'live') return;
		let d; try { d = await H.api({ path: '/takht-panel/v1/audit/live?after=' + liveMax }); } catch (e) { return; }
		heart(d); minutes(d);
		if (force) { try { const u = await H.api({ path: '/takht-panel/v1/audit/uptime' }); const c = body().querySelector('[data-checks]'); if (c) c.innerHTML = checks(u.checks); } catch (e) { /* */ } }
		if (!d.rows.length) return;
		liveMax = Math.max(liveMax, d.max);
		if (livePaused) { const n = body().querySelector('[data-sn]'); if (n) n.textContent = fa(d.rows.length) + ' رویداد تازه در صف'; return; }
		const term = body().querySelector('[data-term]'); if (!term) return;
		term.insertAdjacentHTML('afterbegin', d.rows.map((r) => termRow(r, true)).join(''));
		while (term.children.length > 200) term.lastElementChild.remove();
		const n = body().querySelector('[data-sn]'); if (n) n.textContent = '';
	}
	function termRow(r, fresh) {
		const lv = LEVEL[r.level] || LEVEL[1], ch = CH[r.channel] || [r.channel, 'pulse'];
		const meta = r.meta && typeof r.meta === 'object' ? Object.entries(r.meta).filter(([k]) => k !== 'from') : [];
		return `<li class="lg-trow lv-${lv[1]} ${fresh ? 'is-new' : ''}"><time dir="ltr">${clock(r.ts)}</time><em>${lv[0]}</em><span class="lg-tch">${H.esc(ch[0])}</span><b>${H.esc(r.title)}</b><span class="lg-twho">${r.user ? H.esc(r.user.name) : r.ip ? `<code dir="ltr">${H.esc(r.ip)}</code>` : ''}</span>${meta.length ? `<div class="lg-tmeta">${meta.map(([k, v]) => `<span><i>${H.esc(k)}:</i> ${H.esc(typeof v === 'object' ? JSON.stringify(v) : v)}</span>`).join('')}</div>` : ''}</li>`;
	}
	function heart(d) {
		const el = body().querySelector('[data-hb]'); if (!el) return;
		const c = d.check, stale = !c || Date.now() / 1000 - c.ts > 20 * 60, st = stale ? 'unk' : c.ok ? 'up' : 'down';
		const reqs = d.minutes.slice(-5).reduce((a, x) => a + x.r, 0), mm = d.minutes.filter((x) => x.r), avg = mm.length ? Math.round(mm.reduce((a, x) => a + x.ms, 0) / mm.length) : 0;
		el.className = 'tp-card lg-hb is-' + st;
		el.innerHTML = `<div class="lg-hb-ring"><i></i><i></i><span>${svg(st === 'down' ? 'bug' : 'pulse', 26)}</span></div>
			<div class="lg-hb-t"><b>${st === 'up' ? 'سایت در دسترس است' : st === 'down' ? 'سایت به آخرین بررسی جواب نداد' : 'هنوز بررسی تازه‌ای نیست'}</b>
			<span>${c ? 'آخرین بررسی: ' + ago(c.ts) + ' (' + clock(c.ts) + ')' + (c.ok ? '؛ جواب در ' + ms(c.ms) : c.err ? '؛ ' + H.esc(c.err) : '') : 'بررسی خودکار هر ۵ دقیقه اجرا می‌شود.'}</span>
			${stale && c ? '<span class="lg-hb-w">بیش از ۲۰ دقیقه بررسی‌ای ثبت نشده: یا کسی سایت را باز نکرده (زمان‌بند وردپرس با بازدید اجرا می‌شود) یا سایت قطع بوده.</span>' : ''}</div>
			<div class="lg-hb-n"><span><b>${H.num(reqs)}</b><small>درخواست در ۵ دقیقه</small></span><span><b>${avg ? ms(avg) : '—'}</b><small>میانگین پاسخ در یک ساعت</small></span></div>
			<button type="button" class="tp-btn sm" data-check>${svg('refresh', 14)}<span>بررسی همین حالا</span></button>`;
	}
	function minutes(d) {
		const el = body().querySelector('[data-min]'); if (!el) return;
		const W = 720, Hh = 150, n = d.minutes.length, bw = W / n, maxR = Math.max(2, ...d.minutes.map((x) => x.r)), maxMs = Math.max(200, ...d.minutes.map((x) => x.ms));
		let bars = '', line = '', pen = false;
		d.minutes.forEach((x, i) => {
			const h = x.r ? Math.max(3, (x.r / maxR) * (Hh - 20)) : 1.5;
			bars += `<rect class="${x.r ? 'r' : 'z'}" x="${(i * bw + 1.5).toFixed(1)}" y="${(Hh - h).toFixed(1)}" width="${(bw - 3).toFixed(1)}" height="${h.toFixed(1)}" rx="1.5"><title>${hm(d.m0 + i * 60)}: ${fa(x.r)} درخواست${x.e ? '، ' + fa(x.e) + ' خطا' : ''}${x.ms ? '، ' + ms(x.ms) : ''}</title></rect>`;
			if (x.e) { const eh = Math.max(3, (x.e / maxR) * (Hh - 20)); bars += `<rect class="e" x="${(i * bw + 1.5).toFixed(1)}" y="${(Hh - eh).toFixed(1)}" width="${(bw - 3).toFixed(1)}" height="${eh.toFixed(1)}" rx="1.5"/>`; }
			if (x.ms) { const px = (i * bw + bw / 2).toFixed(1), py = (Hh - 8 - (x.ms / maxMs) * (Hh - 28)).toFixed(1); line += (pen ? 'L' : 'M') + px + ',' + py; pen = true; } else pen = false;
		});
		el.innerHTML = `<svg class="lg-min-svg" viewBox="0 0 ${W} ${Hh}" preserveAspectRatio="none" role="img" aria-label="درخواست‌ها و زمان پاسخ در هر دقیقه">${bars}<path class="ms" d="${line}" vector-effect="non-scaling-stroke"/></svg>
			<div class="lg-ticks" dir="ltr"><span>${hm(d.m0)}</span><span>${hm(d.m0 + 15 * 60)}</span><span>${hm(d.m0 + 30 * 60)}</span><span>${hm(d.m0 + 45 * 60)}</span><span>اکنون</span></div>
			<div class="lg-min-k"><span>بیشترین: ${fa(maxR)} درخواست در دقیقه</span><span>کندترین: ${ms(maxMs === 200 && !d.minutes.some((x) => x.ms) ? 0 : maxMs)}</span></div>`;
	}
	function checks(list) {
		if (!list.length) return '<div class="lg-ok">' + svg('clock', 22) + '<b>هنوز بررسی‌ای ثبت نشده</b><span>اولین بررسی چند دقیقه بعد از بارگذاری انجام می‌شود. «بررسی همین حالا» را هم می‌شود زد.</span></div>';
		const W = 720, Hh = 70, t1 = Date.now() / 1000, t0 = t1 - 86400, max = Math.max(300, ...list.map((x) => x[2]));
		let g = '';
		for (let h = 0; h <= 24; h += 6) g += `<line class="gl" x1="${(h / 24) * W}" x2="${(h / 24) * W}" y1="0" y2="${Hh}"/>`;
		const dots = list.map(([ts, ok, m]) => { const x = ((ts - t0) / 86400) * W, y = ok ? Hh - 6 - (m / max) * (Hh - 16) : Hh / 2; return `<circle class="${ok ? 'ok' : 'bad'}" cx="${x.toFixed(1)}" cy="${y.toFixed(1)}" r="${ok ? 2.6 : 4}"><title>${hm(ts)}: ${ok ? ms(m) : 'بی‌جواب'}</title></circle>`; }).join('');
		// gaps over 15 minutes = no data
		let gaps = '', prev = t0;
		list.concat([[t1, 1, 0]]).forEach(([ts]) => { if (ts - prev > 15 * 60) gaps += `<rect class="gap" x="${(((prev - t0) / 86400) * W).toFixed(1)}" y="0" width="${(((ts - prev) / 86400) * W).toFixed(1)}" height="${Hh}"><title>بدون داده از ${hm(prev)} تا ${hm(ts)}</title></rect>`; prev = ts; });
		const ok = list.filter((x) => x[1]).length;
		return `<svg class="lg-chk" viewBox="0 0 ${W} ${Hh}" preserveAspectRatio="none" role="img" aria-label="بررسی‌های ۲۴ ساعت">${gaps}${g}${dots}</svg>
			<div class="lg-ticks" dir="ltr"><span>۲۴ ساعت پیش</span><span>۱۸</span><span>۱۲</span><span>۶ ساعت پیش</span><span>اکنون</span></div>
			<div class="lg-min-k"><span>${fa(list.length)} بررسی؛ ${fa(ok)} موفق${list.length - ok ? '؛ ' + fa(list.length - ok) + ' بی‌جواب' : ''}</span><span class="lg-gapk"><i></i>بدون داده</span></div>`;
	}
})();
