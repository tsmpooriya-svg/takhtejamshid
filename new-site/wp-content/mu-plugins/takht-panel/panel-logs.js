/* «پنل ← فنی ← گزارش رویدادها» (2026-11-29, owner: «یک سیستم لاگ کامل و خفن … همه چیز تمام»). Server: audit.php.
   Designs from 21st.dev searches (no code retrieved that day): «Interactive Logs Table» (animated filters, search,
   expandable rows), «Audit Log Table» (actor, mono action names, IPs, colour-coded severity), «Log Viewer» (live tail
   that pauses when you scroll and offers a jump to the newest), «Illos Audit Log Panel» (full record per row, export).
   Parts: four numbers (today, errors 24 h, failed sign-ins 24 h, people signed in today), a 24-hour chart stacked by
   level, filters (search «/», level, kind, person, time), the list grouped by day with expandable rows, live mode
   (new rows every 10 s), load more, export CSV / JSON of what the filters show. */
(function () {
	'use strict';
	const EXT = (window.TAKHT_PANEL_EXT = window.TAKHT_PANEL_EXT || {});
	let H, F, live = null, rows = [], total = 0, last = 0, busy = false, pending = [];

	const LEVEL = { 1: ['اطلاع', 'info'], 2: ['مهم', 'notice'], 3: ['هشدار', 'warn'], 4: ['خطا', 'error'], 5: ['بحرانی', 'crit'] };
	const CH = {
		auth: ['ورود و امنیت', 'shield'], users: ['کاربران', 'user'], content: ['محتوا', 'doc'], media: ['رسانه', 'photo'],
		comments: ['نظرها', 'chat'], shop: ['فروشگاه', 'bag'], settings: ['تنظیمات', 'gear'], system: ['سیستم', 'code'],
		mail: ['ایمیل', 'mail'], php: ['خطای PHP', 'bug'], rest: ['خطای سرور', 'bug'], panel: ['پنل', 'home']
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
		search: '<circle cx="11" cy="11" r="6.5"/><path d="m20 20-4-4"/>',
		live: '<circle cx="12" cy="12" r="3"/><path d="M7.8 7.8a6 6 0 0 0 0 8.4M16.2 7.8a6 6 0 0 1 0 8.4M5 5a10 10 0 0 0 0 14M19 5a10 10 0 0 1 0 14"/>',
		dl: '<path d="M12 4v11m0 0-4.5-4.5M12 15l4.5-4.5"/><path d="M4.5 16.5V19a1.5 1.5 0 0 0 1.5 1.5h12a1.5 1.5 0 0 0 1.5-1.5v-2.5"/>',
		refresh: '<path d="M20 11a8 8 0 1 0-2.3 5.7M20 4v7h-7"/>',
		chev: '<path d="m6 9 6 6 6-6"/>',
		copy: '<rect x="8" y="8" width="12" height="12" rx="2"/><path d="M16 8V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h2"/>',
		open: '<path d="M14 4h6v6M20 4l-9 9"/><path d="M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/>',
		x: '<path d="m6.5 6.5 11 11M17.5 6.5l-11 11"/>',
		up: '<path d="M12 19V5M5 12l7-7 7 7"/>',
		pulse: '<path d="M3 12h4l2-6 4 12 2-6h6"/>'
	};
	const svg = (n, s) => `<svg viewBox="0 0 24 24" width="${s || 18}" height="${s || 18}" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${P[n] || ''}</svg>`;
	const fa = (n) => String(n).replace(/\d/g, (d) => '۰۱۲۳۴۵۶۷۸۹'[d]);
	const dayKey = (ts) => { const d = new Date(ts * 1000); return d.getFullYear() + '-' + d.getMonth() + '-' + d.getDate(); };
	const fmt = (ts, o) => { try { return new Intl.DateTimeFormat('fa-IR-u-ca-persian', o).format(new Date(ts * 1000)); } catch (e) { return ''; } };
	const dayLabel = (ts) => { const now = new Date(), y = new Date(now); y.setDate(now.getDate() - 1); if (dayKey(ts) === dayKey(now / 1000)) return 'امروز'; if (dayKey(ts) === dayKey(y / 1000)) return 'دیروز'; return fmt(ts, { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }); };
	const clock = (ts) => fmt(ts, { hour: '2-digit', minute: '2-digit', second: '2-digit' });
	const ago = (ts) => { const s = Math.max(0, Date.now() / 1000 - ts); if (s < 60) return 'همین حالا'; if (s < 3600) return fa(Math.floor(s / 60)) + ' دقیقه پیش'; if (s < 86400) return fa(Math.floor(s / 3600)) + ' ساعت پیش'; return ''; };
	const qs = () => { const o = {}; ['level', 'channel', 'user', 'q', 'range'].forEach((k) => { if (F[k] !== '' && F[k] != null) o[k] = F[k]; }); return o; };

	EXT.logs = async function (params, helpers) {
		H = helpers;
		stopLive();
		F = { level: params.level || '', channel: params.channel || '', user: params.user || '', q: params.q || '', range: params.range || '7d' };
		H.main.innerHTML = H.loading(5);
		const st = await H.api({ path: '/takht-panel/v1/audit/stats' });
		paint(st);
		await load(true);
		startLive();
	};

	function paint(S) {
		const tile = (n, label, ico, cls, filter) => `<button type="button" class="lg-tile ${cls}" ${filter ? `data-quick='${JSON.stringify(filter)}'` : ''}><span class="lg-tile-i">${svg(ico, 20)}</span><span><b>${H.num(n)}</b><small>${label}</small></span></button>`;
		const chans = Object.keys(CH).filter((k) => S.channels[k] || F.channel === k);
		H.main.innerHTML = `
		<div class="tp-listbar lg-bar" role="toolbar" aria-label="گزارش رویدادها">
			<div class="tp-tb-t"><h2>گزارش رویدادها</h2><small>${H.num(S.total)} رویداد ثبت‌شده${S.first ? '؛ از ' + fmt(S.first, { day: 'numeric', month: 'long', year: 'numeric' }) : ''}</small></div>
			<button type="button" class="lg-live on" data-live aria-pressed="true"><i></i><span>زنده</span></button>
			<button type="button" class="tp-btn ghost sm" data-refresh>${svg('refresh', 15)}<span>تازه کردن</span></button>
			<div class="lg-exp"><button type="button" class="tp-btn ghost sm" data-exp-open aria-haspopup="menu">${svg('dl', 15)}<span>خروجی</span></button>
				<div class="lg-menu" role="menu" hidden><button type="button" role="menuitem" data-exp="csv">فایل CSV (اکسل)</button><button type="button" role="menuitem" data-exp="json">فایل JSON</button></div></div>
		</div>
		<div class="lg-tiles">
			${tile(S.today, 'رویداد امروز', 'pulse', '', { range: 'today', level: '' })}
			${tile(S.errors, 'خطا در ۲۴ ساعت', 'bug', S.errors ? 'is-bad' : '', { level: '4', range: '24h' })}
			${tile(S.failed, 'ورود ناموفق در ۲۴ ساعت', 'shield', S.failed ? 'is-warn' : '', { channel: 'auth', q: 'ورود ناموفق', range: '24h' })}
			${tile(S.staff, 'نفر وارد شده امروز', 'user', '', { channel: 'auth', range: 'today' })}
		</div>
		<section class="tp-card lg-chart"><div class="lg-chart-h"><h2>۲۴ ساعت گذشته</h2><div class="lg-legend">${[1, 2, 3, 4, 5].map((l) => `<span class="lv-${LEVEL[l][1]}"><i></i>${LEVEL[l][0]}</span>`).join('')}</div></div>${chart(S.series)}</section>
		<section class="lg-filters">
			<label class="lg-find">${svg('search', 16)}<input type="search" value="${H.esc(F.q)}" placeholder="جست‌وجو در عنوان، جزئیات، IP…" aria-label="جست‌وجو" data-f="q"><kbd>/</kbd></label>
			<div class="lg-seg" role="group" aria-label="سطح">${[['', 'همه'], ['2', 'مهم به بالا'], ['3', 'هشدار به بالا'], ['4', 'فقط خطا']].map(([v, l]) => `<button type="button" data-level="${v}" class="${F.level === v ? 'on' : ''}">${l}</button>`).join('')}</div>
			<select data-f="range" aria-label="زمان">${[['today', 'امروز'], ['24h', '۲۴ ساعت'], ['7d', '۷ روز'], ['30d', '۳۰ روز'], ['', 'همه']].map(([v, l]) => `<option value="${v}" ${F.range === v ? 'selected' : ''}>${l}</option>`).join('')}</select>
			<select data-f="user" aria-label="شخص"><option value="">همهٔ افراد</option><option value="0" ${F.user === '0' ? 'selected' : ''}>بازدیدکننده (بدون حساب)</option>${S.users.map((u) => `<option value="${u.id}" ${String(F.user) === String(u.id) ? 'selected' : ''}>${H.esc(u.name)}${u.staff ? ' (مدیر)' : ''}</option>`).join('')}</select>
		</section>
		<div class="lg-chips" role="group" aria-label="نوع رویداد"><button type="button" data-ch="" class="${!F.channel ? 'on' : ''}">همهٔ انواع</button>${chans.map((k) => `<button type="button" data-ch="${k}" class="${F.channel === k ? 'on' : ''}">${svg(CH[k][1], 15)}${CH[k][0]}<em>${H.num(S.channels[k] || 0)}</em></button>`).join('')}</div>
		<div class="lg-count" aria-live="polite"></div>
		<div class="lg-list"></div>
		<div class="lg-more-w"><button type="button" class="tp-btn ghost" data-more hidden>${svg('chev', 16)}<span>رویدادهای قدیمی‌تر</span></button></div>
		<button type="button" class="lg-jump" data-jump hidden>${svg('up', 15)}<span></span></button>`;
		wire();
	}

	function chart(series) {
		const W = 720, Hh = 120, bw = W / series.length, max = Math.max(1, ...series.map((s) => Object.values(s.n).reduce((a, b) => a + b, 0)));
		let bars = '';
		series.forEach((s, i) => {
			let y = Hh;
			[1, 2, 3, 4, 5].forEach((l) => {
				const n = s.n[l] || 0; if (!n) return;
				const h = Math.max(2, (n / max) * (Hh - 8)); y -= h;
				bars += `<rect class="lv-${LEVEL[l][1]}" x="${(i * bw + 2).toFixed(1)}" y="${y.toFixed(1)}" width="${(bw - 4).toFixed(1)}" height="${h.toFixed(1)}" rx="2.5"><title>${fmt(s.h, { hour: '2-digit', minute: '2-digit' })}: ${fa(n)} ${LEVEL[l][0]}</title></rect>`;
			});
		});
		const ticks = series.filter((s, i) => i % 6 === 0).map((s, i) => `<span>${fmt(s.h, { hour: '2-digit', minute: '2-digit' })}</span>`).join('');
		return `<svg class="lg-bars" viewBox="0 0 ${W} ${Hh}" preserveAspectRatio="none" role="img" aria-label="تعداد رویدادها در هر ساعت">${bars}</svg><div class="lg-ticks" dir="ltr">${ticks}<span>${'اکنون'}</span></div>`;
	}

	async function load(reset) {
		if (busy) return; busy = true;
		const list = H.main.querySelector('.lg-list');
		if (reset) { rows = []; list.innerHTML = '<div class="lg-skel"><i></i><i></i><i></i><i></i></div>'; }
		const o = qs(); if (!reset && rows.length) o.before = rows[rows.length - 1].id;
		try {
			const d = await H.api({ path: '/takht-panel/v1/audit?' + H.qs(Object.assign(o, { per: 60 })) });
			if (reset) { total = d.total || 0; last = d.last; }
			rows = rows.concat(d.rows);
			render();
			H.main.querySelector('[data-more]').hidden = d.rows.length < 60;
		} finally { busy = false; }
	}

	function rowHtml(r) {
		const ch = CH[r.channel] || [r.channel, 'pulse'], lv = LEVEL[r.level] || LEVEL[1];
		const who = r.user ? `<span class="lg-who"><i>${H.esc((r.user.name || '؟').charAt(0))}</i>${H.esc(r.user.name)}${r.user.staff ? '<em>مدیر</em>' : ''}</span>` : '<span class="lg-who is-anon"><i>؟</i>بازدیدکننده</span>';
		const meta = r.meta && typeof r.meta === 'object' ? Object.entries(r.meta).filter(([k]) => k !== 'from') : [];
		return `<li class="lg-row lv-${lv[1]}" data-id="${r.id}">
			<button type="button" class="lg-sum" aria-expanded="false">
				<span class="lg-ic">${svg(ch[1], 17)}</span>
				<span class="lg-main"><b>${H.esc(r.title)}</b><span class="lg-sub">${who}<span class="lg-ch">${H.esc(ch[0])}</span>${r.ip ? `<code dir="ltr">${H.esc(r.ip)}</code>` : ''}</span></span>
				<span class="lg-side"><em class="lg-lv">${lv[0]}</em><time title="${H.esc(fmt(r.ts, { dateStyle: 'full', timeStyle: 'medium' }))}">${ago(r.ts) || clock(r.ts)}</time></span>
				<span class="lg-chev">${svg('chev', 16)}</span>
			</button>
			<div class="lg-det" hidden>
				<dl>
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
		const list = H.main.querySelector('.lg-list');
		H.main.querySelector('.lg-count').textContent = rows.length ? `${fa(rows.length)} از ${fa(total)} رویداد` : '';
		if (!rows.length) { list.innerHTML = H.empty('رویدادی پیدا نشد', 'فیلترها یا زمان را عوض کنید.'); return; }
		let html = '', cur = '';
		rows.forEach((r) => { const k = dayKey(r.ts); if (k !== cur) { html += (cur ? '</ol>' : '') + `<h3 class="lg-day">${H.esc(dayLabel(r.ts))}</h3><ol class="lg-ol">`; cur = k; } html += rowHtml(r); });
		list.innerHTML = html + '</ol>';
	}

	function setF(patch) { Object.assign(F, patch); history.replaceState(null, '', '#logs?' + H.qs(qs())); syncControls(); load(true); }
	function syncControls() {
		const m = H.main;
		m.querySelectorAll('[data-level]').forEach((b) => b.classList.toggle('on', b.dataset.level === F.level));
		m.querySelectorAll('[data-ch]').forEach((b) => b.classList.toggle('on', b.dataset.ch === F.channel));
		m.querySelector('[data-f=range]').value = F.range; m.querySelector('[data-f=user]').value = F.user;
		const q = m.querySelector('[data-f=q]'); if (q.value !== F.q) q.value = F.q;
	}
	function wire() {
		const m = H.main;
		let t = 0;
		m.querySelector('[data-f=q]').addEventListener('input', (e) => { clearTimeout(t); t = setTimeout(() => setF({ q: e.target.value.trim() }), 300); });
		m.querySelector('[data-f=range]').addEventListener('change', (e) => setF({ range: e.target.value }));
		m.querySelector('[data-f=user]').addEventListener('change', (e) => setF({ user: e.target.value }));
		m.addEventListener('click', async (e) => {
			const el = e.target;
			if (el.closest('[data-level]')) return setF({ level: el.closest('[data-level]').dataset.level });
			if (el.closest('[data-ch]')) return setF({ channel: el.closest('[data-ch]').dataset.ch });
			if (el.closest('[data-quick]')) return setF(JSON.parse(el.closest('[data-quick]').dataset.quick));
			if (el.closest('[data-more]')) return H.busy(el.closest('[data-more]'), () => load(false));
			if (el.closest('[data-refresh]')) return EXT.logs(qs(), H);
			if (el.closest('[data-live]')) { const b = el.closest('[data-live]'), on = !b.classList.contains('on'); b.classList.toggle('on', on); b.setAttribute('aria-pressed', String(on)); on ? startLive() : stopLive(); return; }
			if (el.closest('[data-exp-open]')) { const mn = m.querySelector('.lg-menu'); mn.hidden = !mn.hidden; return; }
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
		});
		document.addEventListener('keydown', keys);
	}
	function keys(e) {
		if (location.hash.split('?')[0] !== '#logs') { document.removeEventListener('keydown', keys); return; }
		if (e.key === '/' && !/input|textarea|select/i.test(document.activeElement.tagName)) { e.preventDefault(); H.main.querySelector('[data-f=q]').focus(); }
	}

	/* ---------- live tail ---------- */
	function startLive() { stopLive(); live = setInterval(tick, 10000); }
	function stopLive() { if (live) clearInterval(live); live = null; }
	async function tick() {
		if (location.hash.split('?')[0] !== '#logs') { stopLive(); return; }
		if (document.visibilityState !== 'visible' || !rows.length) return;
		const o = qs(); o.after = Math.max(last, rows[0] ? rows[0].id : 0);
		let d; try { d = await H.api({ path: '/takht-panel/v1/audit?' + H.qs(Object.assign(o, { per: 100 })) }); } catch (e) { return; }
		last = Math.max(last, d.last);
		if (!d.rows.length) return;
		if (window.scrollY > 300) { pending = d.rows.concat(pending); const j = H.main.querySelector('[data-jump]'); j.hidden = false; j.querySelector('span').textContent = fa(pending.length) + ' رویداد تازه'; return; }
		pending = d.rows.concat(pending); flush();
	}
	function flush() {
		if (!pending.length) return;
		const ids = new Set(pending.map((r) => r.id));
		rows = pending.concat(rows.filter((r) => !ids.has(r.id))); total += pending.length; pending = [];
		render();
		H.main.querySelector('[data-jump]').hidden = true;
		ids.forEach((id) => { const li = H.main.querySelector(`.lg-row[data-id="${id}"]`); if (li) li.classList.add('is-new'); });
	}

	/* ---------- export ---------- */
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
})();
