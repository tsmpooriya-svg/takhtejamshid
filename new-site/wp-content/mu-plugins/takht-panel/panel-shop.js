/* «پنل ← فروشگاه» (2026-11-17): orders, products and shop settings. Server side: takht-panel/shop.php.
   Loaded before panel.js, which calls these views with its own helpers (window.TAKHT_PANEL_EXT). */
(function () {
	'use strict';
	const EXT = (window.TAKHT_PANEL_EXT = window.TAKHT_PANEL_EXT || {});
	let H; // helpers from panel.js
	const $ = (s, r) => (r || H.main).querySelector(s), $$ = (s, r) => [...(r || H.main).querySelectorAll(s)];
	const STATUS = { avail: ['موجود', 'ok'], sold: ['فروخته شد', 'warn'], hidden: ['پنهان', 'dim'], trash: ['در سطل', 'arch'] };
	const STATE_PILL = { new: 'gold', await: 'dim', reported: 'gold', contacted: 'dim', paid: 'ok', sent: 'ok', cancelled: 'warn' };
	const faDigits = (v) => String(v).replace(/[۰-۹]/g, (d) => '۰۱۲۳۴۵۶۷۸۹'.indexOf(d));
	const money = (n) => (n == null || n === '' ? 'با استعلام' : H.num(n) + ' تومان');
	const img = (src) => (src ? `<img src="${H.esc(src)}" alt="" loading="lazy">` : `<span class="tp-noimg">${H.icon('photo', 22)}</span>`);

	/* =====================================================================
	   سفارش‌ها
	   ===================================================================== */
	const O = { state: 'new', page: 1 };
	EXT.orders = async function (params, helpers) {
		H = helpers;
		if (params.state) { O.state = params.state; O.page = 1; }
		H.main.innerHTML = H.loading(5);
		const d = await H.api({ path: '/takht-panel/v1/shop/orders?' + H.qs({ state: O.state, page: O.page }) });
		if (d.missing) { H.main.innerHTML = H.empty('بخش گزارش‌ها نصب نیست', 'فایل takht-reports.php باید در mu-plugins باشد.'); return; }
		H.setCount('orders', (d.counts.new || 0) + (d.counts.reported || 0));
		const total = Object.keys(d.states).reduce((a, k) => a + d.counts[k], 0);
		const SEG = [['new', 'تازه'], ['reported', 'واریز اعلام شد'], ['await', 'در انتظار واریز'], ['contacted', 'تماس گرفته شد'], ['paid', 'واریز شد'], ['sent', 'ارسال شد'], ['cancelled', 'لغو شد'], ['all', 'همه'], ['trash', 'زباله‌دان']];
		const cnt = (k) => (k === 'all' ? total : d.counts[k] || 0);
		H.main.innerHTML = `
			<section class="tp-card"><h2>${H.icon('bag', 22)} سفارش‌های فروشگاه</h2>
				<p>درخواست‌های خرید بازدیدکنندگان. با خریدار تماس بگیرید، موجودی و قیمت را تأیید کنید و وضعیت هر سفارش را جلو ببرید. سفارش «تازه» روی نشان قرمز پنل شمرده می‌شود تا جواب بگیرد. حذف فقط به زباله‌دان می‌برد.</p>
				<div class="tp-seg">${SEG.map(([k, l]) => `<a href="#orders?state=${k}" class="${k === O.state ? 'on' : ''}"><b>${H.num(cnt(k))}</b><span>${l}</span></a>`).join('')}</div></section>
			<div class="tp-result">${d.rows.length ? `<div class="tp-orders">${d.rows.map((r, i) => orderCard(r, i, d.states)).join('')}</div>${H.pager(O.page, d.pages)}`
				: H.empty(O.state === 'new' ? 'سفارش تازه‌ای نیست' : 'این بخش خالی است', O.state === 'new' ? 'درخواست‌های خرید از صفحهٔ فروشگاه اینجا می‌آیند.' : '')}</div>`;
		$$('[data-go]').forEach((b) => b.addEventListener('click', () => { O.page = Number(b.dataset.go); EXT.orders({}, H).catch(H.fail); }));
		$$('.tp-order').forEach(wireOrder);
	};
	function phoneOf(c) {
		const t = faDigits(c).replace(/[^\d+]/g, '');
		return t.length >= 8 && !/@/.test(c) ? t : '';
	}
	function orderCard(r, i, states) {
		const it = r.item || {}, ph = phoneOf(r.contact), wa = ph ? ph.replace(/^\+/, '').replace(/^0/, '98') : '';
		const mail = /@/.test(r.contact) ? r.contact.trim() : '';
		const trash = r.status === 'trash';
		return `<article class="tp-order" style="--i:${i}" data-id="${r.id}" data-state="${r.state}">
			<div class="tp-order-item">${img(it.img)}<div><small>${it.code ? 'آیتم ' + H.fa(it.code) : 'آیتم نامشخص'}${it.status === 'sold' ? ' · <em class="tp-pill warn">فروخته شد</em>' : ''}</small>
				<b>${H.esc(it.title || (r.message.split('\n')[0] || ''))}</b>${it.title ? `<span>${money(it.price)}</span>` : ''}</div></div>
			<div class="tp-order-body">
				<header><em class="tp-pill ${STATE_PILL[r.state] || 'dim'}">${H.esc(states[r.state] || r.state)}</em>${r.byBuyer ? '<small class="tp-bybuyer">به دست خریدار</small>' : ''}<time>${H.jtime(r.date)}</time></header>
				<div class="tp-buyer"><b>${H.esc(r.name || 'بی‌نام')}</b><bdi dir="ltr">${H.esc(r.contact)}</bdi>
					<span class="tp-quick-contact">${ph ? `<a class="tp-btn ghost sm" href="tel:${H.esc(ph)}">${H.icon('phone', 15)}<span>تماس</span></a><a class="tp-btn ghost sm" href="https://wa.me/${H.esc(wa)}" target="_blank" rel="noopener">واتس‌اپ</a>` : ''}${mail ? `<a class="tp-btn ghost sm" href="mailto:${H.esc(mail)}">${H.icon('mail', 15)}<span>ایمیل</span></a>` : ''}<button type="button" class="tp-btn ghost sm" data-copy="${H.esc(r.contact)}">کپی</button></span></div>
				${(() => { const m = r.message.split('توضیح خریدار:'); return m[1] ? `<p class="tp-order-msg">${H.esc(m[1].trim()).replace(/\n/g, '<br>')}</p>` : ''; })()}
				${payBox(r)}
				<label class="tp-order-note"><span>یادداشت شما (فقط در پنل دیده می‌شود)</span><textarea rows="2" data-note placeholder="مثلاً: قیمت امروز ۲ میلیون، پنجشنبه تماس دوباره">${H.esc(r.note)}</textarea></label>
				<footer>${trash ? `<button type="button" class="tp-btn ghost sm" data-restore>${H.icon('undo', 15)}<span>بازگردانی</span></button>`
					: `<div class="tp-states" role="group" aria-label="وضعیت سفارش">${Object.entries(states).map(([k, l]) => `<button type="button" class="${k === r.state ? 'on' : ''}" data-state="${k}">${l}</button>`).join('')}</div>
					<button type="button" class="tp-icon" data-trash title="انتقال به زباله‌دان" aria-label="انتقال به زباله‌دان">${H.icon('trash')}</button>`}</footer>
			</div></article>`;
	}
	// card-to-card (theme inc/shop-pay.php): amount, the buyer's tracking number and last 4 digits, the hold deadline
	function payBox(r) {
		const p = r.pay; if (!p) return '';
		const got = !!(p.ref || p.receipt);
		return `<div class="tp-paybox ${got ? 'is-got' : ''}">
			<div><small>مبلغ کارت‌به‌کارت</small><b>${H.num(p.amount)} <small>تومان</small></b></div>
			${p.receipt ? `<a class="tp-receipt" href="${H.esc(p.receipt)}" target="_blank" rel="noopener"><img src="${H.esc(p.receipt)}" alt="عکس رسید واریز"><span>${H.icon('photo', 15)} عکس رسید؛ برای بزرگ‌دیدن بزنید${p.at ? ' (' + H.jtime(p.at) + ')' : ''}</span></a>
				<p class="tp-fine">در حساب بانکی نگاه کنید؛ اگر مبلغ رسیده، «واریز شد» را بزنید تا آیتم فروخته‌شده علامت بخورد. اگر نرسیده، با خریدار تماس بگیرید.</p>`
			: got ? `<div><small>شمارهٔ پیگیری</small><b dir="ltr">${H.esc(p.ref)}</b><button type="button" class="tp-btn ghost sm" data-copy="${H.esc(p.ref)}">کپی</button></div>
				<div><small>۴ رقم آخر کارت خریدار</small><b dir="ltr">${H.esc(p.last4)}</b></div>
				<div><small>زمان واریز (به گفتهٔ خریدار)</small><b>${H.esc(p.when || '—')}</b></div>
				<p class="tp-fine">در حساب بانکی نگاه کنید؛ اگر مبلغ رسیده، «واریز شد» را بزنید تا آیتم فروخته‌شده علامت بخورد. اگر نرسیده، با خریدار تماس بگیرید.</p>`
			: `<div><small>مهلت واریز و رزرو آیتم</small><b>${p.until ? H.jtime(p.until) : '—'}</b>${p.expired ? '<em class="tp-pill warn">مهلت گذشته؛ آیتم دوباره آزاد است</em>' : '<em class="tp-pill dim">آیتم رزرو است</em>'}</div>
				<p class="tp-fine">خریدار شمارهٔ کارت را دیده و هنوز واریز را اعلام نکرده است.</p>`}
		</div>`;
	}
	function wireOrder(card) {
		const id = card.dataset.id;
		const send = (data) => H.apiAny({ path: '/takht-panel/v1/shop/orders/' + id, method: 'POST', data });
		const note = $('[data-note]', card);
		if (note) { let last = note.value; note.addEventListener('blur', () => { if (note.value === last) return; last = note.value; send({ note: note.value }).then(() => H.toast('یادداشت ذخیره شد.')).catch(H.fail); }); }
		$$('[data-copy]', card).forEach((cp) => cp.addEventListener('click', () => { (navigator.clipboard ? navigator.clipboard.writeText(cp.dataset.copy) : Promise.reject()).then(() => H.toast('کپی شد.'), () => H.toast(cp.dataset.copy)); }));
		$$('[data-state]', card).forEach((b) => b.tagName === 'BUTTON' && b.addEventListener('click', () => H.busy(b, async () => {
			const st = b.dataset.state;
			let sold = false;
			if ((st === 'paid' || st === 'sent') && card.querySelector('.tp-order-item small') && !/فروخته شد/.test(card.querySelector('.tp-order-item small').textContent)) {
				sold = await H.ask('آیتم «فروخته شد» شود؟', 'این آیتم در فروشگاه با برچسب «فروخته شد» نشان داده شود و دیگر درخواست خرید نگیرد؟ (هر وقت بخواهید از «محصولات» برمی‌گردد.)', { icon: 'bag', ok: 'بله، فروخته شد' });
			}
			const r = await send({ state: st, sold });
			H.toast(r.sold ? 'وضعیت عوض شد و آیتم «فروخته شد» علامت خورد.' : 'وضعیت سفارش عوض شد.');
			H.loadCounts(); EXT.orders({}, H).catch(H.fail);
		})));
		const tr = $('[data-trash]', card);
		if (tr) tr.addEventListener('click', async () => {
			if (!(await H.ask('سفارش به زباله‌دان برود؟', 'از فهرست برداشته می‌شود و از «زباله‌دان» برمی‌گردد.', { danger: true, ok: 'انتقال به زباله‌دان' }))) return;
			H.busy(tr, async () => { await send({ do: 'trash' }); card.classList.add('gone'); H.toast('به زباله‌دان رفت.', false, { label: 'برگرداندن', fn: () => send({ do: 'restore' }).then(() => { H.toast('برگشت.'); EXT.orders({}, H); }) }); H.loadCounts(); setTimeout(() => EXT.orders({}, H).catch(H.fail), 320); });
		});
		const rs = $('[data-restore]', card);
		if (rs) rs.addEventListener('click', () => H.busy(rs, async () => { await send({ do: 'restore' }); H.toast('سفارش برگشت.'); H.loadCounts(); EXT.orders({}, H).catch(H.fail); }));
	}

	/* =====================================================================
	   محصولات
	   ===================================================================== */
	const P = { items: [], kinds: {}, view: 'all', q: '', dirty: false, open: null, data: null };
	EXT.shop = async function (params, helpers) {
		H = helpers;
		if (P.dirty && P.items.length) { paintItems(); return; }
		H.main.innerHTML = H.loading(6);
		const d = await H.api({ path: '/takht-panel/v1/shop' });
		if (!d.ready) { H.main.innerHTML = H.empty('قالب فروشگاه پیدا نشد', 'قالب takht-gold باید فعال باشد.'); return; }
		P.data = d; P.items = d.items.map((x) => JSON.parse(JSON.stringify(x))); P.kinds = d.kinds; P.dirty = false; P.open = null;
		paintItems();
	};
	EXT.shopDirty = () => P.dirty;
	function counts() { const c = { all: 0, avail: 0, sold: 0, hidden: 0, trash: 0 }; P.items.forEach((x) => { c[x.status]++; if (x.status !== 'trash') c.all++; }); return c; }
	function visible() {
		const q = P.q.trim();
		return P.items.map((x, i) => [x, i]).filter(([x]) => (P.view === 'all' ? x.status !== 'trash' : x.status === P.view) && (!q || (x.title + ' ' + x.code).includes(q) || faDigits(q) === x.code));
	}
	function paintItems() {
		const d = P.data, c = counts(), rows = visible();
		const SEG = [['all', 'همه'], ['avail', 'موجود'], ['sold', 'فروخته‌شده'], ['hidden', 'پنهان'], ['trash', 'سطل']];
		H.main.innerHTML = `
			<section class="tp-card"><h2>${H.icon('bag', 22)} محصولات فروشگاه</h2>
				<p>آیتم‌های صفحهٔ «فروشگاه» و بخش فروشگاه صفحهٔ اول. ترتیب همین فهرست، ترتیب روی سایت است. «پنهان» از سایت برداشته می‌شود ولی می‌ماند؛ «حذف» به سطل فروشگاه می‌برد و از همان‌جا برمی‌گردد. تغییرات تا «ذخیره» نزنید روی سایت نمی‌رود.</p>
				${!d.custom ? '<p class="tp-note">این فهرست هنوز همان فهرست اولیه است که از فروشگاه سایت قدیمی آمده؛ با اولین ذخیره در پایگاه داده نگه داشته می‌شود.</p>' : ''}
				${!d.page ? `<p class="tp-note warn">برگهٔ فروشگاه (/shop) روی سایت نیست. <button type="button" class="tp-btn gold sm" data-mkpage>ساختن برگهٔ فروشگاه</button></p>` : ''}
				<div class="tp-seg">${SEG.map(([k, l]) => `<a href="#shop" data-view="${k}" class="${k === P.view ? 'on' : ''}"><b>${H.num(c[k])}</b><span>${l}</span></a>`).join('')}</div>
				<div class="tp-shop-tools"><label class="tp-search"><span>جست‌وجو</span><input type="search" name="q" value="${H.esc(P.q)}" placeholder="عنوان یا کد آیتم" autocomplete="off"></label>
					<button type="button" class="tp-btn gold" data-new>${H.icon('plus')}<span>آیتم تازه</span></button>
					${d.page ? `<a class="tp-btn ghost" href="${H.esc(d.page.link)}" target="_blank" rel="noopener">${H.icon('out')}<span>دیدن فروشگاه</span></a>` : ''}</div></section>
			<section class="tp-card tp-items-card">${rows.length ? `<ol class="tp-items">${rows.map(([x, i]) => itemRow(x, i)).join('')}</ol>` : H.empty('آیتمی اینجا نیست', P.view === 'trash' ? 'سطل خالی است.' : '')}</section>
			<div class="tp-savebar" ${P.dirty ? '' : 'hidden'}><span>${H.icon('warn', 18)} تغییرات هنوز روی سایت نرفته‌اند</span><button type="button" class="tp-btn ghost" data-discard>لغو تغییرات</button><button type="button" class="tp-btn gold" data-save>${H.icon('ok')}<span>ذخیره و انتشار</span></button></div>`;
		$$('[data-view]').forEach((a) => a.addEventListener('click', (e) => { e.preventDefault(); P.view = a.dataset.view; P.open = null; paintItems(); }));
		const q = $('[name=q]'); let t;
		q.addEventListener('input', () => { clearTimeout(t); t = setTimeout(() => { P.q = q.value; const pos = q.selectionStart; paintItems(); const n = $('[name=q]'); n.focus(); n.setSelectionRange(pos, pos); }, 250); });
		$('[data-new]').addEventListener('click', addItem);
		const mk = $('[data-mkpage]'); if (mk) mk.addEventListener('click', () => H.busy(mk, async () => { const r = await H.apiAny({ path: '/takht-panel/v1/shop/page', method: 'POST' }); P.data.page = r.page; H.toast('برگهٔ فروشگاه ساخته شد.'); paintItems(); }));
		$('[data-save]').addEventListener('click', (e) => H.busy(e.currentTarget, save));
		$('[data-discard]').addEventListener('click', async () => { if (await H.ask('تغییرات کنار گذاشته شوند؟', 'فهرست به آخرین نسخهٔ ذخیره‌شده برمی‌گردد.', { ok: 'کنار بگذار' })) { P.dirty = false; EXT.shop({}, H).catch(H.fail); } });
		$$('.tp-item').forEach(wireRow);
		if (P.open != null) { const r = $(`.tp-item[data-i="${P.open}"]`); if (r) openEditor(r, Number(P.open)); }
	}
	function itemRow(x, i) {
		const st = STATUS[x.status] || STATUS.avail, list = visible(), pos = list.findIndex(([, j]) => j === i);
		return `<li class="tp-item${x.status === 'trash' ? ' is-trash' : ''}" data-i="${i}">
			<span class="tp-item-thumb">${img(x.img)}</span>
			<div class="tp-item-main"><b>${H.esc(x.title || 'بی‌عنوان')}</b>
				<small>آیتم ${H.fa(x.code)} · ${H.esc(P.kinds[x.kind] || x.kind)} · ${money(x.price)}${x.per ? ' (' + H.esc(x.per) + ')' : ''}</small></div>
			<div class="tp-item-flags">
				<em class="tp-pill ${st[1]}">${st[0]}</em>
				${x.featured ? `<em class="tp-pill gold">${H.icon('star', 12)} ویژه</em>` : ''}
				${x.ask && x.price != null ? '<em class="tp-pill warn" title="قیمت ثبت شده ولی در سایت «قیمت با استعلام» نوشته می‌شود">استعلامی</em>' : ''}
				${x.home && x.status === 'avail' ? '<em class="tp-pill dim">صفحهٔ اول</em>' : ''}
			</div>
			<span class="tp-actions">
				${x.status === 'trash' ? `<button type="button" class="tp-btn ghost sm" data-untrash>${H.icon('undo', 15)}<span>بازگردانی</span></button>` : `
				<button class="tp-icon" type="button" data-up aria-label="بالاتر" ${pos <= 0 ? 'disabled' : ''}>${H.icon('up')}</button>
				<button class="tp-icon" type="button" data-down aria-label="پایین‌تر" ${pos >= list.length - 1 ? 'disabled' : ''}>${H.icon('down')}</button>
				<button class="tp-btn ghost sm" type="button" data-edit>${H.icon('edit', 15)}<span>ویرایش</span></button>
				<span class="tp-menu"><button type="button" class="tp-icon" data-menu2 aria-haspopup="menu" aria-expanded="false" aria-label="کارهای بیشتر">${H.icon('dots')}</button>
					<span class="tp-menu-list" role="menu" hidden>
						${x.status !== 'avail' ? `<button type="button" role="menuitem" data-st="avail">${H.icon('ok', 16)}<span>موجود</span></button>` : ''}
						${x.status !== 'sold' ? `<button type="button" role="menuitem" data-st="sold">${H.icon('bag', 16)}<span>فروخته شد</span></button>` : ''}
						${x.status !== 'hidden' ? `<button type="button" role="menuitem" data-st="hidden">${H.icon('eye', 16)}<span>پنهان از سایت</span></button>` : ''}
						<button type="button" role="menuitem" data-feat>${H.icon('star', 16)}<span>${x.featured ? 'برداشتن از ویژه' : 'آیتم ویژهٔ فروشگاه'}</span></button>
						<button type="button" role="menuitem" data-home>${H.icon('home', 16)}<span>${x.home ? 'نشان ندادن در صفحهٔ اول' : 'نشان دادن در صفحهٔ اول'}</span></button>
						<button type="button" role="menuitem" data-dup>${H.icon('layers', 16)}<span>نسخهٔ تکراری</span></button>
						<button type="button" role="menuitem" class="danger" data-del>${H.icon('trash', 16)}<span>حذف (به سطل)</span></button>
					</span></span>`}
			</span>
		</li>`;
	}
	function touch() { P.dirty = true; const b = $('.tp-savebar'); if (b) b.hidden = false; }
	function move(i, dir) {
		const list = visible().map(([, j]) => j), pos = list.indexOf(i), j = list[pos + dir];
		if (j == null) return;
		const a = P.items[i]; P.items[i] = P.items[j]; P.items[j] = a; touch(); P.open = null; paintItems();
	}
	function wireRow(row) {
		const i = Number(row.dataset.i), x = P.items[i];
		const on = (sel, fn) => { const b = $(sel, row); if (b) b.addEventListener('click', fn); };
		on('[data-up]', () => move(i, -1));
		on('[data-down]', () => move(i, 1));
		on('[data-edit]', () => { P.open = P.open === i ? null : i; paintItems(); });
		on('[data-untrash]', () => { x.status = 'hidden'; touch(); H.toast('برگشت (پنهان). برای نمایش روی سایت «موجود» کنید و ذخیره بزنید.'); paintItems(); });
		const mb = $('[data-menu2]', row);
		if (mb) mb.addEventListener('click', (e) => { e.stopPropagation(); const l = mb.nextElementSibling, open = l.hidden; $$('.tp-menu-list').forEach((m) => (m.hidden = true)); l.hidden = !open; mb.setAttribute('aria-expanded', String(open)); });
		$$('[data-st]', row).forEach((b) => b.addEventListener('click', () => { x.status = b.dataset.st; touch(); paintItems(); }));
		on('[data-feat]', () => { const v = !x.featured; P.items.forEach((y) => (y.featured = false)); x.featured = v; touch(); paintItems(); });
		on('[data-home]', () => { x.home = !x.home; touch(); paintItems(); });
		on('[data-dup]', () => { const y = JSON.parse(JSON.stringify(x)); y.code = nextCode(); y.title = x.title + ' (نسخهٔ دوم)'; y.featured = false; y.status = 'hidden'; P.items.splice(i + 1, 0, y); touch(); P.open = i + 1; paintItems(); });
		on('[data-del]', async () => { if (!(await H.ask('آیتم به سطل برود؟', `«${x.title}» از سایت برداشته می‌شود و در «سطل» فروشگاه می‌ماند؛ هر وقت بخواهید برمی‌گردد. پس از «ذخیره و انتشار» روی سایت اعمال می‌شود.`, { danger: true, ok: 'به سطل' }))) return; x.status = 'trash'; x.featured = false; touch(); paintItems(); });
	}
	function nextCode() { return String(P.items.reduce((m, x) => Math.max(m, /^\d+$/.test(x.code) && x.code.length < 6 ? Number(x.code) : 0), 9000) + 1); }
	function addItem() {
		const x = { code: nextCode(), kind: 'keyhan', title: '', img: '', price: null, per: '', ask: false, status: 'hidden', featured: false, home: true, specs: [], points: [], note: '', jid: 0, link: '' };
		P.items.unshift(x); P.view = 'all'; P.q = ''; P.open = 0; touch(); paintItems();
		const t = $('.tp-editor-shop [name=title]'); if (t) t.focus();
	}
	function openEditor(row, i) {
		const x = P.items[i];
		const ed = document.createElement('li'); ed.className = 'tp-editor-shop';
		ed.innerHTML = `
			<div class="tp-ed-grid">
				<div class="tp-ed-photo"><div class="tp-ed-img">${img(x.img)}</div>
					<label class="tp-btn ghost sm tp-upload">${H.icon('upload', 15)}<span>بارگذاری عکس</span><input type="file" accept="image/*" hidden></label>
					<label><span>یا نشانی عکس</span><input name="img" dir="ltr" value="${H.esc(x.img)}" placeholder="/images/... یا https://..."></label></div>
				<div class="tp-ed-fields">
					<label class="wide"><span>عنوان</span><input name="title" value="${H.esc(x.title)}" placeholder="مثلاً: یک جلد صحافی کیهان ورزشی سال ۱۳۵۰"></label>
					<label><span>کد آیتم</span><input name="code" dir="ltr" value="${H.esc(x.code)}"></label>
					<label><span>گونه</span><select name="kind">${Object.entries(P.kinds).map(([k, l]) => `<option value="${k}" ${k === x.kind ? 'selected' : ''}>${H.esc(l)}</option>`).join('')}</select></label>
					<label><span>وضعیت</span><select name="status">${['avail', 'sold', 'hidden'].map((k) => `<option value="${k}" ${k === x.status ? 'selected' : ''}>${STATUS[k][0]}</option>`).join('')}</select></label>
					<label><span>قیمت (تومان)</span><input name="price" inputmode="numeric" dir="ltr" value="${x.price == null ? '' : H.esc(x.price)}" placeholder="خالی = قیمت با استعلام"><small data-price-preview>${money(x.price)}</small></label>
					<label class="tp-check wide"><input type="checkbox" name="ask" ${x.ask ? 'checked' : ''}><span>در سایت «قیمت با استعلام» نوشته شود<small>قیمت همین‌جا می‌ماند ولی به بازدیدکننده نشان داده نمی‌شود و خرید آنی (کارت‌به‌کارت) برای این آیتم خاموش است. هر وقت تیک را بردارید، همین قیمت دوباره دیده می‌شود.</small></span></label>
					<label><span>پیشوند قیمت (اختیاری)</span><input name="per" value="${H.esc(x.per)}" placeholder="مثلاً: هر شماره"></label>
					<label class="wide"><span>یادداشت زیر قیمت (اختیاری)</span><input name="note" value="${H.esc(x.note)}" placeholder="مثلاً: پنج صفحه ناقص دارد"></label>
					<label class="wide"><span>پیوند «متن کامل در آرشیو» (اختیاری)</span><input name="link" dir="ltr" value="${H.esc(x.link)}" placeholder="${x.jid ? 'خودکار: مقالهٔ قدیمی شمارهٔ ' + x.jid : 'https://takhtejamshidcup.com/...'}"></label>
				</div>
			</div>
			<div class="tp-ed-lists">
				<div><b>مشخصات <small>(برچسب و مقدار؛ دو مورد اول روی کارت دیده می‌شود)</small></b><div class="tp-specs">${x.specs.map((s) => specRow(s)).join('')}</div><button type="button" class="tp-btn ghost sm" data-addspec>${H.icon('plus', 14)}<span>افزودن مشخصه</span></button></div>
				<div><b>ویژگی‌ها و محتوا <small>(هر خط یک مورد؛ در جزئیات و کارت ویژه)</small></b><textarea name="points" rows="5" placeholder="مثلاً: پوستر دوصفحه‌ای رنگی پرسپولیس">${H.esc(x.points.join('\n'))}</textarea></div>
			</div>
			<div class="tp-ed-foot"><label class="tp-check"><input type="checkbox" name="featured" ${x.featured ? 'checked' : ''}><span>آیتم ویژهٔ فروشگاه (کارت بزرگ بالای صفحه)</span></label>
				<label class="tp-check"><input type="checkbox" name="home" ${x.home ? 'checked' : ''}><span>در بخش فروشگاه صفحهٔ اول</span></label>
				<button type="button" class="tp-btn gold sm" data-close>${H.icon('ok', 15)}<span>بستن ویرایشگر</span></button></div>`;
		row.after(ed); row.classList.add('is-open');
		const set = (k, v) => { x[k] = v; touch(); };
		$$('input[name], select[name], textarea[name]', ed).forEach((el) => el.addEventListener('input', () => {
			const k = el.name, v = el.type === 'checkbox' ? el.checked : el.value;
			if (k === 'price') { const n = faDigits(v).replace(/[^\d]/g, ''); set('price', n === '' ? null : Number(n)); $('[data-price-preview]', ed).textContent = money(x.price); return; }
			if (k === 'points') { set('points', v.split('\n').map((s) => s.trim()).filter(Boolean)); return; }
			if (k === 'code') { set('code', faDigits(v).replace(/[^0-9A-Za-z-]/g, '')); return; }
			if (k === 'featured') { if (v) P.items.forEach((y) => (y.featured = false)); set('featured', v); return; }
			if (k === 'img') { set('img', v.trim()); $('.tp-ed-img', ed).innerHTML = img(x.img); return; }
			set(k, v);
		}));
		const titleIn = $('[name=title]', ed), rowB = $('.tp-item-main b', row);
		titleIn.addEventListener('input', () => { rowB.textContent = titleIn.value || 'بی‌عنوان'; });
		const specs = $('.tp-specs', ed);
		const syncSpecs = () => { x.specs = $$('.tp-spec', specs).map((r) => [r.querySelector('[data-l]').value.trim(), r.querySelector('[data-v]').value.trim()]).filter((p) => p[0] && p[1]); touch(); };
		const wireSpecs = () => $$('.tp-spec', specs).forEach((r) => { if (r.dataset.w) return; r.dataset.w = 1; r.querySelectorAll('input').forEach((n) => n.addEventListener('input', syncSpecs)); r.querySelector('[data-rm]').addEventListener('click', () => { r.remove(); syncSpecs(); }); });
		wireSpecs();
		$('[data-addspec]', ed).addEventListener('click', () => { specs.insertAdjacentHTML('beforeend', specRow(['', ''])); wireSpecs(); specs.lastElementChild.querySelector('input').focus(); });
		const up = $('.tp-upload input', ed);
		up.addEventListener('change', () => { const f = up.files[0]; if (!f || !H.checkFile(f)) return; const lab = up.closest('label'); lab.classList.add('is-busy');
			H.uploadMedia(f).then((m) => { x.img = m.url; $('[name=img]', ed).value = m.url; $('.tp-ed-img', ed).innerHTML = img(m.url); touch(); H.toast('عکس بارگذاری شد.'); }).catch(H.fail).finally(() => lab.classList.remove('is-busy')); });
		$('[data-close]', ed).addEventListener('click', () => { P.open = null; paintItems(); });
	}
	const specRow = (s) => `<div class="tp-spec"><input data-l value="${H.esc(s[0])}" placeholder="برچسب (مثلاً: تعداد)"><input data-v value="${H.esc(s[1])}" placeholder="مقدار (مثلاً: ۱۷ شماره)"><button type="button" class="tp-icon" data-rm aria-label="برداشتن">${H.icon('x', 16)}</button></div>`;
	async function save() {
		const bad = P.items.find((x) => x.status !== 'trash' && !x.title.trim());
		if (bad) { P.open = P.items.indexOf(bad); paintItems(); H.toast('یک آیتم عنوان ندارد.', true); return; }
		const r = await H.apiAny({ path: '/takht-panel/v1/shop/items', method: 'POST', data: { items: P.items } });
		P.items = r.items; P.data.custom = true; P.dirty = false; P.open = null; paintItems(); H.toast('فهرست فروشگاه ذخیره شد و روی سایت است.');
	}

	/* =====================================================================
	   تنظیمات فروشگاه
	   ===================================================================== */
	EXT.shopset = async function (params, helpers) {
		H = helpers;
		H.main.innerHTML = H.loading(5);
		const d = await H.api({ path: '/takht-panel/v1/shop' });
		if (!d.ready) { H.main.innerHTML = H.empty('قالب فروشگاه پیدا نشد', 'قالب takht-gold باید فعال باشد.'); return; }
		const s = d.settings;
		const chk = (k, l, hint) => `<label class="tp-check"><input type="checkbox" name="${k}" ${s[k] ? 'checked' : ''}><span>${l}${hint ? `<small>${hint}</small>` : ''}</span></label>`;
		const txt = (k, l, ph, attrs) => `<label><span>${l}</span><input name="${k}" value="${H.esc(s[k])}" placeholder="${H.esc(ph || '')}" ${attrs || ''}></label>`;
		const area = (k, l, rows) => `<label class="wide"><span>${l}</span><textarea name="${k}" rows="${rows || 3}">${H.esc(Array.isArray(s[k]) ? s[k].join('\n') : s[k])}</textarea></label>`;
		H.main.innerHTML = `
			<form class="tp-shopset">
			<section class="tp-card"><h2>${H.icon('gear', 22)} تنظیمات فروشگاه</h2><p>همهٔ متن‌ها و راه‌های تماسی که بازدیدکننده در فروشگاه می‌بیند، و جای فروشگاه در صفحهٔ اول.</p>
				<div class="tp-switch-row ${s.enabled ? '' : 'off'}">${chk('enabled', 'فروشگاه باز است', 'اگر خاموش شود، صفحهٔ فروشگاه با پیام زیر نمایش داده می‌شود، دکمه‌های خرید برداشته می‌شوند و بخش صفحهٔ اول پنهان می‌شود.')}</div>
				<div class="tp-form-grid">${area('closed_msg', 'پیام هنگام بسته بودن', 2)}</div></section>
			<div class="tp-grid2">
				<section class="tp-card"><h2>${H.icon('phone', 20)} راه‌های تماس</h2><p>در صفحهٔ فروشگاه و پس از ثبت درخواست نشان داده می‌شوند. هر کدام خالی بماند، نمایش داده نمی‌شود.</p>
					<div class="tp-form-grid">${txt('phone', 'تلفن', '۰۹۱۲۰۰۰۰۰۰۰', 'dir="ltr"')}${txt('whatsapp', 'واتس‌اپ', '۰۹۱۲۰۰۰۰۰۰۰', 'dir="ltr"')}${txt('telegram', 'تلگرام', '@username', 'dir="ltr"')}${txt('email', 'ایمیل', 'shop@example.com', 'dir="ltr"')}${txt('hours', 'ساعت پاسخ‌گویی', 'مثلاً: عصرها ۱۶ تا ۲۱')}</div></section>
				<section class="tp-card"><h2>${H.icon('home', 20)} صفحهٔ اول و منو</h2>
					${chk('home_show', 'بخش فروشگاه زیر سربرگ صفحهٔ اول')}
					<label><span>تعداد کارت‌ها در صفحهٔ اول</span><select name="home_count">${[2, 3, 4, 5, 6, 7, 8].map((n) => `<option ${n === s.home_count ? 'selected' : ''}>${n}</option>`).join('')}</select></label>
					${chk('hero_badge', 'نوار «تازه · فروشگاه» بالای عنوان صفحهٔ اول')}
					${chk('nav_item', '«فروشگاه» در منوی بالا و منوی موبایل')}
					${chk('ask_all', 'همهٔ قیمت‌ها با استعلام', 'قیمت هیچ آیتمی نشان داده نمی‌شود و خرید آنی خاموش است؛ قیمت‌های ثبت‌شده پاک نمی‌شوند و با برداشتن تیک برمی‌گردند.')}</section>
			</div>
				<section class="tp-card tp-paycard"><h2>${H.icon('bag', 20)} پرداخت کارت‌به‌کارت</h2>
					<p>وقتی شمارهٔ کارت درست وارد شود، خریدار پس از ثبت سفارشِ آیتمی که قیمت دارد، مبلغ و همین کارت را می‌بیند، واریز می‌کند و شمارهٔ پیگیری را می‌فرستد؛ آیتم تا پایان مهلت برای او رزرو می‌ماند. شما در «سفارش‌ها ← واریز اعلام شد» حساب را بررسی و تأیید می‌کنید. اگر کارت خالی بماند، فروشگاه مثل قبل فقط درخواست خرید می‌گیرد. آیتم‌های «قیمت با استعلام» یا با پیشوند (مثل «هر شماره») همیشه درخواستی می‌مانند.</p>
					<div class="tp-switch-row ${s.pay_card ? '' : 'off'}"><span>${s.pay_card ? 'کارت‌به‌کارت روشن است.' : 'کارت‌به‌کارت خاموش است (شمارهٔ کارت وارد نشده).'}</span></div>
					<div class="tp-form-grid">${txt('pay_card', 'شمارهٔ کارت (۱۶ رقم)', '۶۰۳۷ ۹۹۰۰ ۰۰۰۰ ۰۰۰۰', 'dir="ltr" inputmode="numeric" autocomplete="off"')}${txt('pay_holder', 'نام صاحب کارت', 'همان نامی که بانک هنگام واریز نشان می‌دهد')}${txt('pay_bank', 'بانک', 'مثلاً: ملی')}${txt('pay_sheba', 'شمارهٔ شبا (اختیاری)', 'IR…', 'dir="ltr" autocomplete="off"')}
						<label><span>مهلت واریز و رزرو آیتم (ساعت)</span><input name="pay_hold" inputmode="numeric" dir="ltr" value="${H.esc(s.pay_hold)}"></label>
						<label><span>هزینهٔ ارسال (تومان؛ ۰ = جداگانه یا پس‌کرایه)</span><input name="pay_ship" inputmode="numeric" dir="ltr" value="${H.esc(s.pay_ship)}"></label>
						${area('pay_note', 'راهنمای خریدار زیر شمارهٔ کارت', 2)}</div></section>
			<section class="tp-card"><h2>${H.icon('doc', 20)} متن‌ها</h2><div class="tp-form-grid">
				${area('intro', 'معرفی زیر عنوان فروشگاه', 3)}
				${area('price_note', 'یادداشت قیمت‌ها', 2)}
				${area('success', 'پیام پس از ثبت درخواست', 2)}
				${area('terms', 'شرایط فروشگاه (هر خط یک بند)', 8)}</div></section>
			<section class="tp-card"><h2>${H.icon('mail', 20)} خبر سفارش تازه</h2>
				${chk('notify', 'برای هر درخواست خرید تازه ایمیل بفرست')}
				<div class="tp-form-grid">${txt('notify_to', 'به این نشانی', d.admin, 'dir="ltr"')}</div>
				<p class="tp-fine">خالی بماند، به ایمیل مدیر سایت (${H.esc(d.admin)}) فرستاده می‌شود. اگر ایمیل نرسید، پوشهٔ هرزنامه را ببینید؛ سفارش در هر حال در «سفارش‌ها» ثبت است.</p></section>
			<div class="tp-savebar is-static"><button type="submit" class="tp-btn gold">${H.icon('ok')}<span>ذخیرهٔ تنظیمات</span></button>${d.page ? `<a class="tp-btn ghost" href="${H.esc(d.page.link)}" target="_blank" rel="noopener">${H.icon('out')}<span>دیدن فروشگاه</span></a>` : ''}</div>
			</form>`;
		const f = $('.tp-shopset');
		$('[name=enabled]').addEventListener('change', (e) => $('.tp-switch-row').classList.toggle('off', !e.target.checked));
		f.addEventListener('submit', (e) => { e.preventDefault(); H.busy(f.querySelector('[type=submit]'), async () => {
			const out = {};
			Object.keys(s).forEach((k) => { const el = f.elements[k]; if (!el) return; out[k] = el.type === 'checkbox' ? el.checked : k === 'terms' ? el.value.split('\n').map((t) => t.trim()).filter(Boolean) : k === 'home_count' ? Number(el.value) : el.value; });
			await H.apiAny({ path: '/takht-panel/v1/shop/settings', method: 'POST', data: { settings: out } });
			H.toast('تنظیمات فروشگاه ذخیره شد.');
		}); });
	};
})();
