/* پنل تخت جمشید — one screen, plain JavaScript, WordPress REST API only. No delete actions anywhere. */
(function () {
	'use strict';
	const C = window.TAKHT_PANEL, root = document.getElementById('takht-panel');
	if (!root) return;
	// A reply that arrives after the user moved to another tab is dropped, so a slow request can never repaint the wrong screen.
	let screen = 0;
	const api = (o) => { const mine = screen; return wp.apiFetch(o).then((r) => (mine === screen ? r : new Promise(() => {}))); };

	/* ---------- helpers ---------- */
	const fa = (v) => String(v).replace(/\d/g, (d) => '۰۱۲۳۴۵۶۷۸۹'[d]);
	const num = (n) => fa(Number(n || 0).toLocaleString('en-US')).replace(/,/g, '٬');
	const esc = (s) => String(s == null ? '' : s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
	const plain = (html) => { const d = document.createElement('div'); d.innerHTML = html || ''; return d.textContent.trim(); };
	const jdate = (iso) => { try { return new Intl.DateTimeFormat('fa-IR-u-ca-persian', { year: 'numeric', month: 'long', day: 'numeric' }).format(new Date(iso)); } catch (e) { return iso; } };
	const qs = (o) => Object.entries(o).filter(([, v]) => v !== '' && v != null).map(([k, v]) => k + '=' + encodeURIComponent(v)).join('&');
	const ICON = {
		home: '<path d="M4 11 12 4l8 7v8a1 1 0 0 1-1 1h-4v-6H9v6H5a1 1 0 0 1-1-1v-8Z"/>',
		doc: '<path d="M7 3h7l5 5v12a1 1 0 0 1-1 1H7a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1Z"/><path d="M14 3v5h5M9 13h6M9 17h6"/>',
		sort: '<path d="M4 6h16M7 12h10M10 18h4"/>',
		tree: '<rect x="9" y="3" width="6" height="5" rx="1"/><rect x="3" y="16" width="6" height="5" rx="1"/><rect x="15" y="16" width="6" height="5" rx="1"/><path d="M12 8v4M6 16v-4h12v4"/>',
		page: '<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 8h8M8 12h8M8 16h5"/>',
		link: '<path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1"/><path d="M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/>',
		gear: '<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3M4.9 4.9l2.1 2.1M17 17l2.1 2.1M19.1 4.9 17 7M7 17l-2.1 2.1"/>',
		ok: '<path d="m5 12 5 5 9-10"/>', warn: '<path d="M12 4 2.5 20h19L12 4Z"/><path d="M12 10v5M12 17.5v.5"/>',
		out: '<path d="M14 5h5v5M19 5l-8 8M11 6H6a1 1 0 0 0-1 1v11a1 1 0 0 0 1 1h11a1 1 0 0 0 1-1v-5"/>',
		edit: '<path d="M4 20h4L19 9l-4-4L4 16v4Z"/>', plus: '<path d="M12 5v14M5 12h14"/>', eye: '<path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6-10-6-10-6Z"/><circle cx="12" cy="12" r="2.5"/>',
		pin: '<path d="M9 3h6l-1 6 4 4H6l4-4-1-6ZM12 13v8"/>',
	};
	const icon = (n, s) => `<svg viewBox="0 0 24 24" width="${s || 18}" height="${s || 18}" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${ICON[n]}</svg>`;
	const CUP = '<svg viewBox="0 0 32 32" width="34" height="34" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" aria-hidden="true"><path d="M10 7h12v3a6 6 0 0 1-12 0V7Z"/><path d="M10 8H7v2a3 3 0 0 0 3 3M22 8h3v2a3 3 0 0 1-3 3M16 16v4M12 24h8l-1-3h-6l-1 3Z"/></svg>';

	let toastTimer;
	function toast(msg, bad) {
		const t = root.querySelector('.tp-toast');
		t.textContent = msg; t.className = 'tp-toast show' + (bad ? ' bad' : '');
		clearTimeout(toastTimer); toastTimer = setTimeout(() => (t.className = 'tp-toast'), bad ? 6000 : 3200);
	}
	const fail = (e) => toast('انجام نشد: ' + ((e && e.message) || 'خطای ناشناخته'), true);
	const loading = (n) => '<div class="tp-skel" aria-busy="true" aria-label="در حال بارگذاری">' + '<i></i>'.repeat(n || 5) + '</div>';
	const empty = (title, text) => `<div class="tp-empty">${CUP}<b>${esc(title)}</b><span>${esc(text || '')}</span></div>`;
	async function busy(btn, fn) {
		btn.disabled = true; btn.classList.add('is-busy');
		try { return await fn(); } catch (e) { fail(e); } finally { btn.disabled = false; btn.classList.remove('is-busy'); }
	}

	/* ---------- shared data ---------- */
	const S = { cats: [], overview: null };
	async function loadCats() {
		S.cats = await api({ path: '/wp/v2/categories?per_page=100&orderby=id&_fields=id,name,slug,parent,count,description' });
		return S.cats;
	}
	const catById = (id) => S.cats.find((c) => c.id === id);
	const catPath = (id) => { const c = catById(id); if (!c) return '—'; const p = c.parent && catById(c.parent); return p ? p.name + ' › ' + c.name : c.name; };
	function catOptions(selected, placeholder) {
		const mains = S.cats.filter((c) => !c.parent).sort((a, b) => (a.slug === 'archive') - (b.slug === 'archive'));
		let h = placeholder ? `<option value="">${esc(placeholder)}</option>` : '';
		mains.forEach((m) => {
			h += `<option value="${m.id}"${m.id === selected ? ' selected' : ''}>${esc(m.name)}</option>`;
			S.cats.filter((c) => c.parent === m.id).forEach((c) => { h += `<option value="${c.id}"${c.id === selected ? ' selected' : ''}>&nbsp;&nbsp;&nbsp;↳ ${esc(c.name)}</option>`; });
		});
		return h;
	}
	async function loadOverview() { S.overview = await api({ path: '/takht-panel/v1/overview' }); paintBadge(); return S.overview; }
	function paintBadge() { const b = root.querySelector('[data-badge="review"]'); if (b && S.overview) { b.textContent = num(S.overview.waiting); b.hidden = !S.overview.waiting; } }

	/* ---------- shell ---------- */
	const TABS = [
		['dashboard', 'پیشخوان', 'home'], ['articles', 'مقاله‌ها', 'doc'], ['review', 'بازبینی دسته‌ها', 'sort'], ['categories', 'دسته‌ها و برچسب‌ها', 'tree'],
		['pages', 'برگه‌ها', 'page'], ['redirects', 'آدرس‌های قدیمی', 'link'], ['settings', 'تنظیمات', 'gear'],
	];
	root.innerHTML = `
		<header class="tp-head">
			<div class="tp-brand"><span class="tp-cup">${CUP}</span><div><h1>پنل تخت جمشید</h1><p>مدیریت آرشیو · ${esc(C.user)}</p></div></div>
			<div class="tp-head-actions">
				<a class="tp-btn ghost" href="${esc(C.home)}" target="_blank" rel="noopener">${icon('out')}<span>دیدن سایت</span></a>
				<a class="tp-btn gold" href="${esc(C.admin)}post-new.php">${icon('plus')}<span>مقالهٔ تازه</span></a>
			</div>
		</header>
		<nav class="tp-tabs" aria-label="بخش‌های پنل">${TABS.map(([k, l, i]) => `<a href="#${k}" data-tab="${k}">${icon(i)}<span>${l}</span>${k === 'review' ? '<em data-badge="review" hidden></em>' : ''}</a>`).join('')}</nav>
		<main class="tp-main" tabindex="-1"></main>
		<div class="tp-toast" role="status" aria-live="polite"></div>`;
	const main = root.querySelector('.tp-main');

	/* ---------- dashboard ---------- */
	async function dashboard() {
		main.innerHTML = loading(6);
		const o = await loadOverview();
		const total = o.waiting + o.reviewed, pct = total ? Math.round((o.reviewed / total) * 100) : 100;
		const list = (rows, meta) => rows.length ? '<ol class="tp-list">' + rows.map((r) => `<li><a href="${esc(C.admin)}post.php?post=${r.id}&action=edit">${esc(r.title)}</a><span>${meta(r)}</span></li>`).join('') + '</ol>' : empty('چیزی برای نمایش نیست');
		const bad = o.checks.filter((c) => !c.ok).length;
		main.innerHTML = `
			<section class="tp-stats">
				${[['published', 'مقالهٔ منتشرشده', '#articles'], ['drafts', 'پیش‌نویس', '#articles?status=draft'], ['waiting', 'در انتظار دسته‌بندی', '#review'], ['categories', 'دسته', '#categories'], ['tags', 'برچسب باشگاه', '#categories'], ['pages', 'برگه', '#pages']]
					.map(([k, l, h], i) => `<a class="tp-stat${k === 'waiting' && o.waiting ? ' hot' : ''}" href="${h}" style="--i:${i}"><b data-n="${Number(o[k]) || 0}">${num(o[k])}</b><span>${l}</span></a>`).join('')}
			</section>
			<section class="tp-card tp-progress">
				<div><h2>بازبینی دسته‌ها</h2><p>${o.waiting ? `${num(o.waiting)} مقاله هنوز در «آرشیو» است و دسته‌اش را شما باید تعیین کنید.` : 'همهٔ مقاله‌ها دسته دارند.'} تا امروز ${num(o.reviewed)} مقاله را در این پنل دسته‌بندی کرده‌اید.</p></div>
				<div class="tp-bar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="${pct}" aria-label="پیشرفت بازبینی"><i style="width:${pct}%"></i></div>
				<div class="tp-progress-foot"><strong>${fa(pct)}٪</strong>${o.waiting ? '<a class="tp-btn gold" href="#review">ادامهٔ بازبینی</a>' : ''}</div>
			</section>
			<div class="tp-grid2">
				<section class="tp-card"><h2>پربازدیدترین‌ها</h2>${list(o.top, (r) => num(r.hits) + ' بازدید')}</section>
				<section class="tp-card"><h2>آخرین ویرایش‌ها</h2>${list(o.recent, (r) => jdate(r.date))}</section>
			</div>
			<section class="tp-card"><h2>وضعیت سایت ${bad ? `<small class="tp-pill warn">${num(bad)} مورد نیاز به توجه</small>` : '<small class="tp-pill ok">همه‌چیز درست است</small>'}</h2>
				<ul class="tp-checks">${o.checks.map((c) => `<li class="${c.ok ? 'ok' : 'warn'}">${icon(c.ok ? 'ok' : 'warn')}<span>${esc(c.label)}${c.ok ? '' : `<small>${esc(c.hint)}</small>`}</span></li>`).join('')}</ul>
				<p class="tp-fine">وردپرس ${fa(o.versions.wp)} · PHP ${fa(o.versions.php)}</p>
			</section>
			<section class="tp-card"><h2>دسترسی سریع به وردپرس</h2><div class="tp-quick">
				${[['upload.php', 'کتابخانهٔ رسانه'], ['nav-menus.php', 'فهرست‌ها (منو)'], ['users.php', 'کاربران و رمزها'], ['update-core.php', 'به‌روزرسانی‌ها'], ['edit.php', 'فهرست کامل نوشته‌ها'], ['site-health.php', 'سلامت سایت']]
					.map(([u, l]) => `<a class="tp-btn ghost" href="${esc(C.admin + u)}">${l}</a>`).join('')}</div></section>`;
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

	/* ---------- articles ---------- */
	const A = { page: 1, search: '', cat: '', status: 'publish,draft', orderby: 'modified' };
	async function articles(params) {
		if (params.status) A.status = params.status;
		if (!S.cats.length) await loadCats();
		main.innerHTML = `
			<form class="tp-filters" role="search">
				<label><span>جست‌وجو در عنوان و متن</span><input type="search" name="search" value="${esc(A.search)}" placeholder="مثلاً: حجازی"></label>
				<label><span>دسته</span><select name="cat">${catOptions(Number(A.cat) || 0, 'همهٔ دسته‌ها')}</select></label>
				<label><span>وضعیت</span><select name="status"><option value="publish,draft">همه</option><option value="publish">منتشرشده</option><option value="draft">پیش‌نویس</option></select></label>
				<label><span>ترتیب</span><select name="orderby"><option value="modified">آخرین ویرایش</option><option value="date">تاریخ انتشار</option><option value="title">عنوان</option></select></label>
				<button class="tp-btn gold" type="submit">نمایش</button>
			</form><div class="tp-result"></div>`;
		const f = main.querySelector('form'); f.status.value = A.status; f.orderby.value = A.orderby;
		f.addEventListener('submit', (e) => { e.preventDefault(); Object.assign(A, { page: 1, search: f.search.value.trim(), cat: f.cat.value, status: f.status.value, orderby: f.orderby.value }); articleList().catch(fail); });
		await articleList();
	}
	async function articleList() {
		const box = main.querySelector('.tp-result'); box.innerHTML = loading(8);
		const res = await api({ path: '/wp/v2/posts?' + qs({ context: 'edit', per_page: 20, page: A.page, search: A.search, categories: A.cat, status: A.status, orderby: A.orderby, order: A.orderby === 'title' ? 'asc' : 'desc', _fields: 'id,title,status,categories,date,modified,link,sticky,takht' }), parse: false });
		const total = Number(res.headers.get('X-WP-Total')), pages = Number(res.headers.get('X-WP-TotalPages')), rows = await res.json();
		if (!rows.length) { box.innerHTML = empty('مقاله‌ای پیدا نشد', 'جست‌وجو یا فیلتر را عوض کنید.'); return; }
		box.innerHTML = `<p class="tp-count">${num(total)} مقاله</p>
			<div class="tp-table" role="table" aria-label="مقاله‌ها">
				<div class="tp-tr tp-th" role="row"><span role="columnheader">عنوان</span><span role="columnheader">دسته</span><span role="columnheader">وضعیت</span><span role="columnheader">بازدید</span><span role="columnheader">ویرایش</span><span role="columnheader">کارها</span></div>
				${rows.map(articleRow).join('')}
			</div>${pager(A.page, pages)}`;
		box.querySelectorAll('[data-go]').forEach((b) => b.addEventListener('click', () => { A.page = Number(b.dataset.go); articleList().catch(fail); main.focus(); window.scrollTo({ top: 0 }); }));
		box.querySelectorAll('[data-quick]').forEach((b) => b.addEventListener('click', () => quickEdit(rows.find((r) => r.id === Number(b.dataset.quick)), b.closest('.tp-tr'))));
	}
	function articleRow(p) {
		return `<div class="tp-tr" role="row" data-id="${p.id}">
			<span role="cell" class="tp-title" data-label="عنوان">${p.sticky ? `<i class="tp-pin" title="خبر ویژه">${icon('pin', 14)}</i>` : ''}<a href="${esc(C.admin)}post.php?post=${p.id}&action=edit">${esc(p.title.raw || '(بدون عنوان)')}</a></span>
			<span role="cell" data-label="دسته">${esc(catPath(p.categories[0]))}</span>
			<span role="cell" data-label="وضعیت"><em class="tp-pill ${p.status === 'publish' ? 'ok' : 'dim'}">${p.status === 'publish' ? 'منتشرشده' : 'پیش‌نویس'}</em></span>
			<span role="cell" data-label="بازدید" class="tp-num">${num(p.takht.hits)}</span>
			<span role="cell" data-label="ویرایش">${jdate(p.modified)}</span>
			<span role="cell" class="tp-actions"><button type="button" class="tp-icon" data-quick="${p.id}" aria-label="ویرایش سریع ${esc(p.title.raw)}">${icon('edit')}</button><a class="tp-icon" href="${esc(p.link)}" target="_blank" rel="noopener" aria-label="دیدن ${esc(p.title.raw)}">${icon('eye')}</a></span>
		</div>`;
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
			<label><span>وضعیت</span><select name="status"><option value="publish">منتشرشده</option><option value="draft">پیش‌نویس</option></select></label>
			<label class="tp-check"><input type="checkbox" name="sticky" ${p.sticky ? 'checked' : ''}><span>خبر ویژه (سنجاق در صفحهٔ اول)</span></label>
			<div class="tp-row-actions"><button class="tp-btn gold" type="submit">ذخیره</button><button class="tp-btn ghost" type="button" data-cancel>انصراف</button>
			<a class="tp-btn ghost" href="${esc(C.admin)}post.php?post=${p.id}&action=edit">ویرایش کامل متن و عکس‌ها</a></div>`;
		el.status.value = p.status; row.after(el); el.title.focus();
		el.querySelector('[data-cancel]').addEventListener('click', () => el.remove());
		el.addEventListener('submit', (e) => {
			e.preventDefault();
			const cat = Number(el.cat.value), data = { title: el.title.value, status: el.status.value, sticky: el.sticky.checked, categories: [cat] };
			if (cat !== p.categories[0]) data.takht = { reviewed: true };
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

	/* ---------- categories & tags ---------- */
	async function categories() {
		main.innerHTML = loading(8);
		const [cats, tags] = await Promise.all([loadCats(), api({ path: '/wp/v2/tags?per_page=100&orderby=count&order=desc&_fields=id,name,count,link' })]);
		const mains = cats.filter((c) => !c.parent);
		const row = (c, sub) => `<li class="${sub ? 'sub' : ''}" data-id="${c.id}"><span class="tp-cname">${esc(c.name)}</span><code dir="ltr">${esc(decodeURIComponent(c.slug))}</code><b class="tp-num">${num(c.count)}</b>
			<a class="tp-icon" href="#articles?cat=${c.id}" aria-label="مقاله‌های ${esc(c.name)}">${icon('doc')}</a>${C.canTerms ? `<button type="button" class="tp-icon" data-rename="${c.id}" aria-label="تغییر نام ${esc(c.name)}">${icon('edit')}</button>` : ''}</li>`;
		main.innerHTML = `
			<section class="tp-card"><h2>دسته‌ها <small class="tp-pill dim">${num(cats.length)}</small></h2>
				<p class="tp-fine">عدد هر ردیف تعداد مقاله‌های منتشرشدهٔ همان دسته است. نشانی (slug) دسته‌ها ثابت می‌ماند تا آدرس‌ها و ریدایرکت‌ها خراب نشوند؛ فقط نام قابل تغییر است.</p>
				<ul class="tp-tree">${mains.map((m) => row(m) + cats.filter((c) => c.parent === m.id).map((c) => row(c, true)).join('')).join('')}</ul>
				${C.canTerms ? `<form class="tp-inline" data-add><label><span>زیردستهٔ تازه</span><input name="name" required placeholder="نام فارسی"></label><label><span>نشانی انگلیسی</span><input name="slug" dir="ltr" required pattern="[a-z0-9]+(-[a-z0-9]+)*" title="فقط حروف کوچک انگلیسی، عدد و خط تیره" placeholder="for-example" autocapitalize="off" spellcheck="false"><small>فقط حروف کوچک انگلیسی، عدد و خط تیره</small></label><label><span>زیرِ</span><select name="parent">${mains.filter((m) => m.slug !== 'archive').map((m) => `<option value="${m.id}">${esc(m.name)}</option>`).join('')}</select></label><button class="tp-btn gold" type="submit">افزودن</button></form>` : ''}
			</section>
			<section class="tp-card"><h2>برچسب‌های باشگاه <small class="tp-pill dim">${num(tags.length)}</small></h2>
				<div class="tp-chips">${tags.map((t) => `<a href="${esc(t.link)}" target="_blank" rel="noopener">${esc(t.name)}<b>${num(t.count)}</b></a>`).join('') || empty('برچسبی نیست')}</div>
				<p class="tp-fine"><a href="${esc(C.admin)}edit-tags.php?taxonomy=post_tag">مدیریت برچسب‌ها در وردپرس</a></p></section>`;
		main.querySelectorAll('[data-rename]').forEach((b) => b.addEventListener('click', () => {
			const c = catById(Number(b.dataset.rename)), li = b.closest('li'), span = li.querySelector('.tp-cname');
			span.innerHTML = `<form class="tp-rename"><input value="${esc(c.name)}" required aria-label="نام تازهٔ دسته"><button class="tp-btn gold" type="submit">ذخیره</button><button class="tp-btn ghost" type="button">انصراف</button></form>`;
			const f = span.querySelector('form'); f.querySelector('input').select();
			f.querySelector('[type=button]').addEventListener('click', categories);
			f.addEventListener('submit', (e) => { e.preventDefault(); busy(f.querySelector('[type=submit]'), async () => { await api({ path: '/wp/v2/categories/' + c.id, method: 'POST', data: { name: f.querySelector('input').value } }); toast('نام دسته عوض شد.'); categories(); }); });
		}));
		const add = main.querySelector('[data-add]');
		if (add) add.addEventListener('submit', (e) => {
			e.preventDefault();
			// checked here as well: the address becomes part of public URLs and cannot be changed from the panel later
			if (!/^[a-z0-9]+(-[a-z0-9]+)*$/.test(add.slug.value)) { add.slug.focus(); return toast('نشانی انگلیسی فقط می‌تواند حروف کوچک انگلیسی، عدد و خط تیره داشته باشد.', true); }
			if (S.cats.some((c) => c.slug === add.slug.value)) { add.slug.focus(); return toast('دسته‌ای با این نشانی از قبل هست.', true); }
			busy(add.querySelector('[type=submit]'), async () => { await api({ path: '/wp/v2/categories', method: 'POST', data: { name: add.name.value, slug: add.slug.value, parent: Number(add.parent.value) } }); toast('زیردسته ساخته شد.'); loadOverview(); categories(); }); });
	}

	/* ---------- pages ---------- */
	async function pages() {
		main.innerHTML = loading(5);
		const rows = await api({ path: '/wp/v2/pages?context=edit&status=publish,draft&per_page=50&orderby=title&order=asc&_fields=id,title,status,link,modified,template' });
		main.innerHTML = `<section class="tp-card"><h2>برگه‌ها</h2><p class="tp-fine">برگه‌های «آرشیو کامل»، «فصل‌ها»، «افسانه‌ها» و «گالری» را قالب خودش پر می‌کند؛ متنشان خالی است و نباید پاک شوند.</p>
			<div class="tp-table pages" role="table" aria-label="برگه‌ها"><div class="tp-tr tp-th" role="row"><span role="columnheader">عنوان</span><span role="columnheader">وضعیت</span><span role="columnheader">ویرایش</span><span role="columnheader">کارها</span></div>
			${rows.map((p) => `<div class="tp-tr" role="row"><span role="cell" class="tp-title" data-label="عنوان"><a href="${esc(C.admin)}post.php?post=${p.id}&action=edit">${esc(p.title.raw)}</a>${p.template ? '<small>پرشده با قالب</small>' : ''}</span>
				<span role="cell" data-label="وضعیت"><em class="tp-pill ${p.status === 'publish' ? 'ok' : 'dim'}">${p.status === 'publish' ? 'منتشرشده' : 'پیش‌نویس'}</em></span><span role="cell" data-label="ویرایش">${jdate(p.modified)}</span>
				<span role="cell" class="tp-actions">${p.status === 'draft' ? `<button type="button" class="tp-btn gold" data-publish="${p.id}">انتشار</button>` : `<a class="tp-icon" href="${esc(p.link)}" target="_blank" rel="noopener" aria-label="دیدن ${esc(p.title.raw)}">${icon('eye')}</a>`}<a class="tp-icon" href="${esc(C.admin)}post.php?post=${p.id}&action=edit" aria-label="ویرایش ${esc(p.title.raw)}">${icon('edit')}</a></span></div>`).join('')}
			</div><p><a class="tp-btn ghost" href="${esc(C.admin)}post-new.php?post_type=page">${icon('plus')}<span>برگهٔ تازه</span></a></p></section>`;
		main.querySelectorAll('[data-publish]').forEach((b) => b.addEventListener('click', () => {
			if (!window.confirm('این برگه برای همه دیده می‌شود. متنش را خوانده‌اید و منتشر شود؟')) return;
			busy(b, async () => { await api({ path: '/wp/v2/pages/' + b.dataset.publish, method: 'POST', data: { status: 'publish' } }); toast('برگه منتشر شد.'); loadOverview(); pages(); });
		}));
	}

	/* ---------- old URLs ---------- */
	function redirects() {
		main.innerHTML = `<section class="tp-card"><h2>آدرس‌های قدیمی جوملا</h2>
			<p>آدرس‌های سایت قدیم خودکار به مقالهٔ جدید می‌روند. اینجا می‌توانید یک آدرس قدیمی (یا فقط شمارهٔ مقاله) را امتحان کنید؛ چیزی تغییر نمی‌کند.</p>
			<form class="tp-inline"><label class="wide"><span>آدرس قدیمی یا شمارهٔ مقاله</span><input name="url" dir="ltr" required placeholder="index.php?option=com_content&amp;view=article&amp;id=97"></label><button class="tp-btn gold" type="submit">امتحان</button></form>
			<div class="tp-redirect-out" aria-live="polite"></div></section>`;
		const f = main.querySelector('form'), out = main.querySelector('.tp-redirect-out');
		f.addEventListener('submit', (e) => { e.preventDefault(); busy(f.querySelector('button'), async () => {
			const r = await api({ path: '/takht-panel/v1/redirect?' + qs({ url: f.url.value.trim() }) });
			out.innerHTML = `<div class="tp-verdict ${r.status === 301 ? 'ok' : r.status === 410 ? 'warn' : 'dim'}"><b>${r.status ? fa(r.status) : '—'}</b><div><p>${esc(r.note)}</p>${r.target ? `<a href="${esc(r.target)}" target="_blank" rel="noopener" dir="ltr">${esc(decodeURI(r.target))}</a>` : ''}</div></div>`;
		}); });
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
				<button class="tp-btn gold" type="submit">ذخیرهٔ تنظیمات</button></form></section>
			<section class="tp-card"><h2>بقیهٔ تنظیمات وردپرس</h2><div class="tp-quick">${[['options-general.php', 'عمومی'], ['options-reading.php', 'خواندن'], ['options-permalink.php', 'پیوندهای یکتا'], ['options-privacy.php', 'حریم خصوصی'], ['profile.php', 'نمایه و رمز من'], ['tools.php', 'ابزارها']].map(([u, l]) => `<a class="tp-btn ghost" href="${esc(C.admin + u)}">${l}</a>`).join('')}</div></section>`;
		const f = main.querySelector('form');
		f.addEventListener('submit', (e) => { e.preventDefault(); busy(f.querySelector('button'), async () => { await api({ path: '/wp/v2/settings', method: 'POST', data: { title: f.title.value, description: f.description.value, posts_per_page: Number(f.posts_per_page.value) } }); toast('تنظیمات ذخیره شد.'); }); });
	}

	/* ---------- router ---------- */
	const VIEWS = { dashboard, articles, review, categories, pages, redirects, settings };
	async function route() {
		screen++;
		const [name, query] = (location.hash.slice(1) || 'dashboard').split('?');
		const view = VIEWS[name] ? name : 'dashboard', params = Object.fromEntries(new URLSearchParams(query || ''));
		root.querySelectorAll('.tp-tabs a').forEach((a) => (a.dataset.tab === view ? a.setAttribute('aria-current', 'page') : a.removeAttribute('aria-current')));
		if (view === 'articles' && params.cat) { A.cat = params.cat; A.page = 1; }
		try { await VIEWS[view](params); } catch (e) { main.innerHTML = empty('بارگذاری انجام نشد', (e && e.message) || ''); }
	}
	window.addEventListener('hashchange', route);
	route(); if (!S.overview) loadOverview().catch(() => {});
})();
