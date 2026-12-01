/* «پنل ← محتوا ← ویترین صفحهٔ اول» (rebuilt 2026-12-01; owner: «کل صفحه باگه و خیلی کم آپشنه … این صفحه برای چیه»).
   Server: takht-panel/tools.php (takht_tools_showcase_*). The theme reads the option `takht_showcase`
   (tg_showcase_opts / tg_home_latest / tg_fresh_post). Four tabs: «تازه‌های آرشیو» (featured + picks + how empty places fill,
   live preview of the cards), «تازه‌ترین مطلب», «بخش‌های صفحهٔ اول» (switches), «نسخه‌های قبلی». */
(function () {
	'use strict';
	const EXT = (window.TAKHT_PANEL_EXT = window.TAKHT_PANEL_EXT || {});
	let H, D, S, lastQ = '', tab = 'cards', pvTimer = 0, pvSeq = 0, sugTab = 'popular', found = null, dragFrom = -1;

	const SRC = { featured: ['ویژه', 'gold'], pick: ['برگزیده', 'ok'], sticky: ['سنجاق وردپرس', 'dim'], auto: ['خودکار', 'dim'] };
	const FILLS = [
		['newest', 'تازه‌ترین مقاله‌ها', 'هر مقالهٔ تازه‌ای که منتشر شود خودبه‌خود اینجا می‌آید.'],
		['popular', 'پربازدیدترین‌های ۳۰ روز اخیر', 'مقاله‌هایی که خواننده‌ها این ماه بیشتر خوانده‌اند (هر ساعت به‌روز می‌شود).'],
		['random', 'انتخاب تصادفی از کل آرشیو', 'هر روز چند مقالهٔ دیگر؛ برای دیده‌شدن مطالب قدیمی.'],
		['cat', 'فقط از یک دسته', 'مثلاً فقط «فصل ۱۳۵۴» یا «تیم ملی».'],
	];
	const UNTIL = [[0, 'همیشه'], [1, '۱ روز'], [3, '۳ روز'], [7, '۱ هفته'], [14, '۲ هفته'], [30, '۱ ماه']];

	const $ = (s) => H.main.querySelector(s);
	const $$ = (s) => Array.from(H.main.querySelectorAll(s));
	const slots = () => S.count - 1;
	const inShow = (id) => (S.featured && S.featured.id === id) || S.picks.some((p) => p.id === id);
	const catName = (id) => { const c = D.cats.find((x) => x.id === id); return c ? c.name : ''; };
	const thumb = (r, cls) => r && r.thumb ? `<img class="${cls || 'sc-th'}" src="${H.esc(r.thumb)}" alt="" loading="lazy" decoding="async">` : `<span class="${cls || 'sc-th'} is-none" aria-hidden="true">${H.icon('photo', 16)}</span>`;
	const meta = (r) => `<small class="sc-meta">${r.cat ? `<span>${H.esc(r.cat)}</span>` : ''}<span>${H.icon('eye', 13)}${H.num(r.hits)}</span>${r.pub ? `<span>${H.jdate(r.pub)}</span>` : ''}</small>`;

	EXT.showcaseDirty = (any) => !!(S && S.dirty && (any || location.hash.split('?')[0] === '#showcase'));
	EXT.showcaseDiscard = () => { if (S) S.dirty = false; };

	EXT.showcase = async function (params, helpers) {
		H = helpers;
		H.main.innerHTML = H.loading(6);
		D = await H.api({ path: '/takht-panel/v1/showcase' });
		tab = ['cards', 'fresh', 'sections', 'hist'].includes(params && params.tab) ? params.tab : tab;
		fromServer(D);
		paint();
	};

	function fromServer(d) {
		const o = d.opts;
		S = {
			dirty: false, count: o.count, fill: o.fill, fill_cat: o.fill_cat, photo_only: o.photo_only, exclude_cats: o.exclude_cats.slice(),
			fresh_mode: o.fresh_mode, hide: o.hide.slice(), featured_until: o.featured_until, untilDays: null,
			featured: d.featured, picks: d.picks.slice(), freshPin: d.freshPin,
			preview: d.preview, freshNow: d.freshNow,
		};
	}

	function payload() {
		const until = S.untilDays === null ? S.featured_until : (S.untilDays ? Math.round(Date.now() / 1000) + S.untilDays * 86400 : 0);
		return {
			count: S.count, featured: S.featured ? S.featured.id : 0, featured_until: S.featured ? until : 0, picks: S.picks.map((p) => p.id),
			fill: S.fill, fill_cat: S.fill_cat, photo_only: S.photo_only, exclude_cats: S.exclude_cats,
			fresh_mode: S.fresh_mode, fresh_pin: S.freshPin ? S.freshPin.id : 0, hide: S.hide,
		};
	}

	/* a change: mark unsaved, repaint, ask the server what the home page would show */
	function changed(repaint) {
		S.dirty = true;
		if (repaint !== false) paint();
		else paintBar();
		clearTimeout(pvTimer);
		const seq = ++pvSeq;
		const box = $('.sc-preview'); if (box) box.classList.add('is-busy');
		pvTimer = setTimeout(async () => {
			try {
				const r = await H.apiAny({ path: '/takht-panel/v1/showcase/preview', method: 'POST', data: payload() });
				if (seq !== pvSeq) return;
				S.preview = r.preview; S.freshNow = r.freshNow;
				paintPreview(); paintFreshNow();
			} catch (e) { const b = $('.sc-preview'); if (b) b.classList.remove('is-busy'); }
		}, 350);
	}

	/* ---------- page ---------- */
	function paint() {
		const hidden = S.hide.length;
		H.main.innerHTML = `
			<details class="sc-help" ${D.picks.length || D.featured ? '' : 'open'}><summary>${H.icon('sparkle', 16)}<span>این صفحه برای چیست و چه کار باید کرد؟</span></summary>
				<ol>
					<li><b>تازه‌های آرشیو</b>: بخش کارت‌های صفحهٔ اول. یک <b>مقالهٔ ویژه</b> (کارت بزرگ) و چند <b>برگزیده</b> انتخاب کنید و ترتیبشان را با کشیدن عوض کنید. جاهایی که خالی بماند خودکار پر می‌شود؛ اینکه با چه چیزی پر شود هم دست شماست.</li>
					<li><b>تازه‌ترین مطلب</b>: کارت بزرگ بالای صفحه. معمولاً آخرین مقالهٔ منتشرشده است؛ می‌توانید یک مقالهٔ ثابت بگذارید یا خاموشش کنید.</li>
					<li><b>بخش‌های صفحهٔ اول</b>: هر بخشی را که نمی‌خواهید (مثلاً فروشگاه یا مسابقهٔ «این کیست؟») خاموش کنید.</li>
					<li>تا «ذخیره» را نزنید چیزی در سایت عوض نمی‌شود. پیش‌نمایش سمت چپ همان چیزی است که بعد از ذخیره دیده می‌شود. هر ذخیره در «نسخه‌های قبلی» می‌ماند و برگشت‌پذیر است.</li>
				</ol>
			</details>
			<nav class="tp-tabs sc-tabs" role="tablist" aria-label="بخش‌های ویترین">
				${[['cards', 'تازه‌های آرشیو', 'star'], ['fresh', 'تازه‌ترین مطلب', 'pin'], ['sections', 'بخش‌های صفحهٔ اول' + (hidden ? ` (${H.fa(hidden)} خاموش)` : ''), 'layers'], ['hist', 'نسخه‌های قبلی' + (D.hist.length ? ` (${H.fa(D.hist.length)})` : ''), 'undo']]
					.map(([k, l, i]) => `<a href="#showcase?tab=${k}" role="tab" aria-selected="${tab === k}" ${tab === k ? 'aria-current="page"' : ''} data-tab="${k}">${H.icon(i, 16)}<span>${l}</span></a>`).join('')}
			</nav>
			<div class="sc-body">${tab === 'cards' ? cardsTab() : tab === 'fresh' ? freshTab() : tab === 'sections' ? sectionsTab() : histTab()}</div>
			<div class="tp-savebar sc-bar"></div>`;
		$$('[data-tab]').forEach((a) => a.addEventListener('click', (e) => { e.preventDefault(); tab = a.dataset.tab; history.replaceState(null, '', '#showcase?tab=' + tab); paint(); }));
		bind();
		paintBar(); paintPreview(); paintFreshNow();
		if (tab === 'cards' || tab === 'fresh') paintFinder();
	}

	function paintBar() {
		const bar = $('.sc-bar'); if (!bar) return;
		bar.className = S.dirty ? 'tp-savebar sc-bar is-stick' : 'sc-bar sc-bar-ok';
		bar.innerHTML = S.dirty
			? `<span>${H.icon('warn', 16)}تغییرات هنوز ذخیره نشده‌اند</span><button class="tp-btn ghost" type="button" data-undo>${H.icon('undo', 15)}<span>لغو تغییرات</span></button><button class="tp-btn gold" type="button" data-save>${H.icon('ok', 16)}<span>ذخیره و نمایش در سایت</span></button>`
			: `<span class="sc-saved">${H.icon('check', 16)}همهٔ تغییرات ذخیره شده است</span>`;
		const sv = bar.querySelector('[data-save]');
		if (sv) sv.addEventListener('click', () => H.busy(sv, async () => {
			const r = await H.apiAny({ path: '/takht-panel/v1/showcase', method: 'POST', data: payload() });
			D = r; fromServer(r); paint(); H.toast('ویترین صفحهٔ اول ذخیره شد.', false, { label: 'دیدن صفحهٔ اول', fn: () => window.open(H.C.home, '_blank', 'noopener') });
		}));
		const un = bar.querySelector('[data-undo]');
		if (un) un.addEventListener('click', () => { fromServer(D); paint(); H.toast('تغییرات کنار گذاشته شد.'); });
	}

	/* ---------- tab 1: cards ---------- */
	function cardsTab() {
		const over = S.picks.length > slots();
		const until = S.untilDays !== null ? S.untilDays : (S.featured_until ? -1 : 0);
		return `<div class="sc-cols">
			<div class="sc-main">
				<section class="tp-card"><div class="sc-h"><h3>تعداد کارت‌ها</h3><small>یک کارت بزرگ و بقیه کوچک</small></div>
					<div class="sc-seg" role="radiogroup" aria-label="تعداد کارت‌ها">${[5, 9, 13].map((n) => `<button type="button" role="radio" aria-checked="${S.count === n}" class="${S.count === n ? 'on' : ''}" data-count="${n}"><b>${H.fa(n)}</b><small>${n === 5 ? 'خلوت' : n === 9 ? 'معمول' : 'پُر'}</small></button>`).join('')}</div></section>

				<section class="tp-card sc-feat"><div class="sc-h"><h3>${H.icon('star', 17)} مقالهٔ ویژه <small>کارت بزرگ</small></h3></div>
					${S.featured ? `<div class="sc-featbox">${thumb(S.featured, 'sc-fth')}<div><a href="${H.esc(S.featured.link)}" target="_blank" rel="noopener">${H.esc(S.featured.title)}</a>${meta(S.featured)}</div>
						<button class="tp-btn ghost sm" type="button" data-unfeat>${H.icon('x', 14)}<span>برداشتن</span></button></div>
						<label class="sc-until"><span>ویژه بماند تا</span><select data-until>${until === -1 ? `<option value="-1" selected>${H.jtime(new Date(S.featured_until * 1000).toISOString())}</option>` : ''}${UNTIL.map(([d, l]) => `<option value="${d}" ${until === d ? 'selected' : ''}>${l}</option>`).join('')}</select><small>بعد از آن، کارت بزرگ خودکار به برگزیدهٔ اول یا تازه‌ترین مقاله می‌رسد.</small></label>`
						: `<p class="sc-empty">مقالهٔ ویژه‌ای انتخاب نشده؛ اولین برگزیده (یا تازه‌ترین مقاله) کارت بزرگ می‌شود. از فهرست پایین روی ${H.icon('star', 13)} «ویژه» بزنید.</p>`}
				</section>

				<section class="tp-card"><div class="sc-h"><h3>برگزیده‌ها <span class="tp-pill ${over ? 'warn' : 'dim'}">${H.fa(S.picks.length)} از ${H.fa(slots())} جا</span></h3><small>بکشید و جابه‌جا کنید</small></div>
					${over ? `<p class="sc-warn">${H.icon('warn', 15)} فقط ${H.fa(slots())} برگزیدهٔ اول دیده می‌شوند؛ تعداد کارت‌ها را بیشتر کنید یا چندتا را بردارید.</p>` : ''}
					${S.picks.length ? `<ol class="sc-picks">${S.picks.map((p, i) => `<li draggable="true" data-i="${i}" class="${i >= slots() ? 'is-out' : ''}"><span class="sc-grip" aria-hidden="true">⋮⋮</span><span class="sc-n">${H.fa(i + 1)}</span>${thumb(p)}
						<div class="sc-t"><a href="${H.esc(p.link)}" target="_blank" rel="noopener">${H.esc(p.title)}</a>${meta(p)}</div>
						<span class="sc-acts"><button class="tp-icon" type="button" data-mk="${i}" title="ویژه کن" aria-label="ویژه کن">${H.icon('star', 16)}</button><button class="tp-icon" type="button" data-up="${i}" aria-label="بالاتر" ${i === 0 ? 'disabled' : ''}>${H.icon('up', 16)}</button><button class="tp-icon" type="button" data-down="${i}" aria-label="پایین‌تر" ${i === S.picks.length - 1 ? 'disabled' : ''}>${H.icon('down', 16)}</button><button class="tp-icon" type="button" data-rm="${i}" aria-label="برداشتن">${H.icon('x', 16)}</button></span></li>`).join('')}</ol>
						<button class="tp-btn ghost sm" type="button" data-clear>${H.icon('trash', 14)}<span>خالی کردن برگزیده‌ها</span></button>`
						: `<p class="sc-empty">هنوز برگزیده‌ای ندارید. از فهرست «افزودن مقاله» روی «برگزیده» بزنید.</p>`}
				</section>

				<section class="tp-card"><div class="sc-h"><h3>جاهای خالی با چه پر شوند؟</h3><small>${H.fa(Math.max(0, slots() + 1 - S.picks.length - (S.featured ? 1 : 0)))} جای خالی</small></div>
					<div class="sc-fills" role="radiogroup" aria-label="پر کردن خودکار">${FILLS.map(([k, l, d]) => `<label class="sc-fill ${S.fill === k ? 'on' : ''}"><input type="radio" name="fill" value="${k}" ${S.fill === k ? 'checked' : ''}><b>${l}</b><small>${d}</small>
						${k === 'cat' ? `<select data-fillcat aria-label="کدام دسته"><option value="0">— انتخاب دسته —</option>${D.cats.map((c) => `<option value="${c.id}" ${S.fill_cat === c.id ? 'selected' : ''}>${H.esc(c.name)} (${H.fa(c.n)})</option>`).join('')}</select>` : ''}</label>`).join('')}</div>
					<label class="sc-sw"><input type="checkbox" data-photo ${S.photo_only ? 'checked' : ''}><span class="sc-knob" aria-hidden="true"></span><span><b>فقط مقاله‌های عکس‌دار</b><small>کارت بی‌عکس در صفحهٔ اول نیاید.</small></span></label>
					<div class="sc-ex"><b>این دسته‌ها خودکار نیایند</b><small>مثلاً «آرشیو» (مقاله‌های دسته‌بندی‌نشده) یا تبریک تولدها.</small>
						<div class="sc-chips">${S.exclude_cats.map((c) => `<span class="sc-chip">${H.esc(catName(c))}<button type="button" data-unex="${c}" aria-label="برداشتن ${H.esc(catName(c))}">${H.icon('x', 12)}</button></span>`).join('')}
						<select data-ex aria-label="افزودن دسته"><option value="0">+ افزودن دسته</option>${D.cats.filter((c) => !S.exclude_cats.includes(c.id)).map((c) => `<option value="${c.id}">${H.esc(c.name)}</option>`).join('')}</select></div></div>
					${D.sticky ? `<p class="sc-note">${H.icon('pin', 14)} ${H.fa(D.sticky)} مقاله در وردپرس «سنجاق» شده و بعد از برگزیده‌ها می‌آید.</p>` : ''}
				</section>

				${finderCard('cards')}
			</div>
			<aside class="sc-side"><section class="tp-card sc-preview"><div class="sc-h"><h3>${H.icon('eye', 17)} پیش‌نمایش</h3><small>بعد از ذخیره در صفحهٔ اول</small></div><div class="sc-pv"></div>
				<ul class="sc-legend">${Object.keys(SRC).map((k) => `<li><i class="sc-dot is-${k}"></i>${SRC[k][0]}</li>`).join('')}</ul></section></aside>
		</div>`;
	}

	function finderCard(mode) {
		return `<section class="tp-card sc-finder" data-mode="${mode}"><div class="sc-h"><h3>${H.icon('plus', 17)} ${mode === 'fresh' ? 'انتخاب مقاله' : 'افزودن مقاله'}</h3></div>
			<label class="tp-tb-find sc-find">${H.icon('search', 16)}<input type="search" data-q value="${H.esc(lastQ)}" placeholder="بخشی از عنوان مقاله…" aria-label="جست‌وجوی مقاله" autocomplete="off"></label>
			<div class="sc-sug" role="tablist">${[['popular', 'پربازدید این ماه'], ['alltime', 'پربازدید همیشه'], ['newest', 'تازه‌ترین‌ها']].map(([k, l]) => `<button type="button" role="tab" data-sug="${k}" class="${sugTab === k && !found ? 'on' : ''}">${l}</button>`).join('')}</div>
			<ul class="sc-hits"></ul></section>`;
	}

	function paintFinder() {
		const box = $('.sc-finder'); if (!box) return;
		const mode = box.dataset.mode, ul = box.querySelector('.sc-hits');
		const rows = found || D.suggest[sugTab] || [];
		box.querySelectorAll('[data-sug]').forEach((b) => b.classList.toggle('on', !found && b.dataset.sug === sugTab));
		ul.innerHTML = rows.length ? rows.map((r) => {
			const isIn = mode === 'fresh' ? S.freshPin && S.freshPin.id === r.id : inShow(r.id);
			return `<li>${thumb(r)}<div class="sc-t"><a href="${H.esc(r.link)}" target="_blank" rel="noopener">${H.esc(r.title)}</a>${meta(r)}</div>
				<span class="sc-acts">${mode === 'fresh'
					? `<button class="tp-btn ${isIn ? 'gold' : 'ghost'} sm" type="button" data-pin="${r.id}" ${isIn ? 'disabled' : ''}>${H.icon('pin', 14)}<span>${isIn ? 'انتخاب شده' : 'همین باشد'}</span></button>`
					: isIn ? `<em class="tp-pill ok">در ویترین</em>`
					: `<button class="tp-btn ghost sm" type="button" data-feat="${r.id}">${H.icon('star', 14)}<span>ویژه</span></button><button class="tp-btn ghost sm" type="button" data-add="${r.id}">${H.icon('plus', 14)}<span>برگزیده</span></button>`}</span></li>`;
		}).join('') : `<li class="sc-none">${found ? 'مقاله‌ای با این عنوان پیدا نشد.' : 'چیزی برای پیشنهاد نیست.'}</li>`;
		const pick = (id) => rows.find((x) => x.id === Number(id));
		ul.querySelectorAll('[data-feat]').forEach((b) => b.addEventListener('click', () => { const r = pick(b.dataset.feat); if (S.featured) S.picks.unshift(S.featured); S.featured = r; S.untilDays = 0; S.picks = S.picks.filter((p) => p.id !== r.id); changed(); H.toast('ویژه شد. برای نمایش در سایت «ذخیره» را بزنید.'); }));
		ul.querySelectorAll('[data-add]').forEach((b) => b.addEventListener('click', () => { const r = pick(b.dataset.add); if (S.picks.length >= 12) return H.toast('بیشتر از ۱۲ برگزیده جا نمی‌شود.', true); S.picks.push(r); changed(); }));
		ul.querySelectorAll('[data-pin]').forEach((b) => b.addEventListener('click', () => { S.freshPin = pick(b.dataset.pin); S.fresh_mode = 'pin'; changed(); }));
	}

	function paintPreview() {
		const box = $('.sc-preview'); if (!box) return;
		box.classList.remove('is-busy');
		const pv = box.querySelector('.sc-pv'), rows = S.preview || [];
		if (S.hide.includes('archive-preview')) { pv.innerHTML = `<p class="sc-empty">بخش «تازه‌های آرشیو» در «بخش‌های صفحهٔ اول» خاموش است.</p>`; return; }
		pv.innerHTML = rows.length ? rows.map((r, i) => `<a class="sc-pc ${i === 0 ? 'is-big' : ''} is-${r.src}" href="${H.esc(r.link)}" target="_blank" rel="noopener" title="${H.esc(r.title)}">${thumb(r, 'sc-pimg')}<span class="sc-pt"><i class="sc-dot is-${r.src}" title="${SRC[r.src][0]}"></i>${H.esc(r.title)}</span></a>`).join('') : `<p class="sc-empty">مقاله‌ای برای نمایش نیست.</p>`;
	}

	/* ---------- tab 2: «تازه‌ترین مطلب» ---------- */
	function freshTab() {
		const M = [['newest', 'خودکار: تازه‌ترین مقاله', 'هر بار مقالهٔ تازه‌ای منتشر کنید، همین‌جا نمایش داده می‌شود. (پیشنهاد ما)'], ['pin', 'یک مقالهٔ ثابت', 'تا وقتی خودتان عوضش نکنید همین مقاله می‌ماند؛ برای یک گزارش مهم.'], ['off', 'خاموش', 'این کارت از صفحهٔ اول برداشته می‌شود.']];
		return `<div class="sc-cols">
			<div class="sc-main"><section class="tp-card"><div class="sc-h"><h3>کارت «تازه‌ترین مطلب»</h3><small>کارت بزرگ زیر سربرگ صفحهٔ اول</small></div>
				<div class="sc-fills" role="radiogroup" aria-label="تازه‌ترین مطلب">${M.map(([k, l, d]) => `<label class="sc-fill ${S.fresh_mode === k ? 'on' : ''}"><input type="radio" name="fmode" value="${k}" ${S.fresh_mode === k ? 'checked' : ''}><b>${l}</b><small>${d}</small></label>`).join('')}</div>
				${S.fresh_mode === 'pin' && !S.freshPin ? `<p class="sc-warn">${H.icon('warn', 15)} از فهرست پایین یک مقاله انتخاب کنید؛ تا آن موقع تازه‌ترین مقاله نمایش داده می‌شود.</p>` : ''}
				<p class="sc-note">${H.icon('star', 14)} مقاله‌ای که اینجا نمایش داده شود در «تازه‌های آرشیو» تکرار نمی‌شود.</p></section>
				${S.fresh_mode === 'pin' ? finderCard('fresh') : ''}</div>
			<aside class="sc-side"><section class="tp-card sc-freshnow"><div class="sc-h"><h3>${H.icon('eye', 17)} الان نمایش داده می‌شود</h3></div><div class="sc-fn"></div></section></aside></div>`;
	}

	function paintFreshNow() {
		const box = $('.sc-fn'); if (!box) return;
		const r = S.freshNow;
		box.innerHTML = S.fresh_mode === 'off' || S.hide.includes('fresh') ? `<p class="sc-empty">این کارت خاموش است.</p>`
			: r ? `<a class="sc-fcard" href="${H.esc(r.link)}" target="_blank" rel="noopener">${thumb(r, 'sc-fimg')}<b>${H.esc(r.title)}</b>${meta(r)}</a>` : `<p class="sc-empty">مقاله‌ای نیست.</p>`;
	}

	/* ---------- tab 3: sections ---------- */
	function sectionsTab() {
		return `<section class="tp-card"><div class="sc-h"><h3>بخش‌های صفحهٔ اول</h3><small>به ترتیبی که در صفحه آمده‌اند. سربرگ (جام و عنوان) همیشه روشن است.</small></div>
			<ul class="sc-secs">${D.sections.map((s) => { const on = !S.hide.includes(s.id); return `<li class="${on ? '' : 'is-off'}"><label class="sc-sw"><input type="checkbox" data-sec="${s.id}" ${on ? 'checked' : ''}><span class="sc-knob" aria-hidden="true"></span><span><b>${H.esc(s.label)}</b><small>${on ? 'روشن' : 'خاموش'}</small></span></label>
				<a class="tp-btn ghost sm" href="${H.esc(H.C.home)}#${s.id === 'marquee' ? 'home' : s.id}" target="_blank" rel="noopener">${H.icon('out', 14)}<span>دیدن</span></a></li>`; }).join('')}</ul>
			<div class="sc-row"><button class="tp-btn ghost sm" type="button" data-allon>${H.icon('check', 14)}<span>همه روشن</span></button></div></section>`;
	}

	/* ---------- tab 4: history ---------- */
	function histTab() {
		return `<section class="tp-card"><div class="sc-h"><h3>نسخه‌های قبلی</h3><small>۱۰ ذخیرهٔ آخر؛ با «برگرداندن» همان چیدمان دوباره روی سایت می‌رود (و چیدمان فعلی هم به این فهرست اضافه می‌شود).</small></div>
			${D.hist.length ? `<ol class="sc-hist">${D.hist.map((h) => `<li><div><b>${H.jtime(new Date(h.at * 1000).toISOString())}</b>${h.by ? `<small>پیش از تغییرِ ${H.esc(h.by)}</small>` : ''}<p>${H.esc(h.text)}</p></div>
				<button class="tp-btn ghost sm" type="button" data-restore="${h.at}">${H.icon('undo', 14)}<span>برگرداندن</span></button></li>`).join('')}</ol>` : `<p class="sc-empty">هنوز نسخهٔ قبلی‌ای نیست؛ از اولین ذخیره به بعد اینجا جمع می‌شوند.</p>`}</section>`;
	}

	/* ---------- events ---------- */
	function bind() {
		const on = (sel, ev, fn) => $$(sel).forEach((el) => el.addEventListener(ev, (e) => fn(el, e)));
		on('[data-count]', 'click', (b) => { S.count = Number(b.dataset.count); changed(); });
		on('[data-unfeat]', 'click', () => { S.featured = null; changed(); });
		on('[data-until]', 'change', (s) => { const v = Number(s.value); if (v >= 0) S.untilDays = v; changed(false); });
		on('[data-mk]', 'click', (b) => { const i = Number(b.dataset.mk), r = S.picks.splice(i, 1)[0]; if (S.featured) S.picks.splice(i, 0, S.featured); S.featured = r; S.untilDays = 0; changed(); });
		const move = (i, j) => { const x = S.picks.splice(i, 1)[0]; S.picks.splice(j, 0, x); changed(); };
		on('[data-up]', 'click', (b) => move(Number(b.dataset.up), Number(b.dataset.up) - 1));
		on('[data-down]', 'click', (b) => move(Number(b.dataset.down), Number(b.dataset.down) + 1));
		on('[data-rm]', 'click', (b) => { S.picks.splice(Number(b.dataset.rm), 1); changed(); });
		on('[data-clear]', 'click', async () => { if (await H.ask('برگزیده‌ها خالی شوند؟', 'همهٔ برگزیده‌ها از ویترین برداشته می‌شوند (تا ذخیره نکنید چیزی در سایت عوض نمی‌شود).', { icon: 'trash', ok: 'خالی کن' })) { S.picks = []; changed(); } });
		// drag and drop
		on('.sc-picks li', 'dragstart', (li, e) => { dragFrom = Number(li.dataset.i); li.classList.add('is-drag'); e.dataTransfer.effectAllowed = 'move'; try { e.dataTransfer.setData('text/plain', String(dragFrom)); } catch (x) { /* old browsers */ } });
		on('.sc-picks li', 'dragend', (li) => { li.classList.remove('is-drag'); $$('.sc-picks li').forEach((x) => x.classList.remove('is-over')); });
		on('.sc-picks li', 'dragover', (li, e) => { e.preventDefault(); $$('.sc-picks li').forEach((x) => x.classList.toggle('is-over', x === li)); });
		on('.sc-picks li', 'drop', (li, e) => { e.preventDefault(); const to = Number(li.dataset.i); if (dragFrom > -1 && dragFrom !== to) move(dragFrom, to); dragFrom = -1; });
		on('input[name=fill]', 'change', (r) => { S.fill = r.value; if (r.value === 'cat' && !S.fill_cat) { paint(); const s = $('[data-fillcat]'); if (s) s.focus(); return; } changed(); });
		on('[data-fillcat]', 'change', (s) => { S.fill_cat = Number(s.value); S.fill = S.fill_cat ? 'cat' : 'newest'; changed(); });
		on('[data-photo]', 'change', (c) => { S.photo_only = c.checked; changed(false); });
		on('[data-ex]', 'change', (s) => { const v = Number(s.value); if (v) { S.exclude_cats.push(v); changed(); } });
		on('[data-unex]', 'click', (b) => { S.exclude_cats = S.exclude_cats.filter((c) => c !== Number(b.dataset.unex)); changed(); });
		on('input[name=fmode]', 'change', (r) => { S.fresh_mode = r.value; changed(); });
		on('[data-sec]', 'change', (c) => { const id = c.dataset.sec; S.hide = c.checked ? S.hide.filter((x) => x !== id) : [...S.hide, id]; changed(); });
		on('[data-allon]', 'click', () => { S.hide = []; changed(); });
		on('[data-restore]', 'click', async (b) => {
			if (S.dirty && !(await H.ask('تغییرات ذخیره‌نشده کنار گذاشته شوند؟', 'با برگرداندن یک نسخهٔ قبلی، تغییراتی که هنوز ذخیره نکرده‌اید از بین می‌رود.', { icon: 'warn', ok: 'ادامه' }))) return;
			if (!(await H.ask('این نسخه برگردد؟', 'چیدمان آن زمان همین حالا روی صفحهٔ اول سایت می‌رود. چیدمان فعلی در همین فهرست می‌ماند.', { icon: 'undo', ok: 'برگردان' }))) return;
			H.busy(b, async () => { const r = await H.apiAny({ path: '/takht-panel/v1/showcase/restore', method: 'POST', data: { at: Number(b.dataset.restore) } }); D = r; fromServer(r); tab = 'cards'; paint(); H.toast('نسخهٔ قبلی برگشت.'); });
		});
		// finder
		on('[data-sug]', 'click', (b) => { sugTab = b.dataset.sug; found = null; lastQ = ''; const q = $('[data-q]'); if (q) q.value = ''; paintFinder(); });
		const q = $('[data-q]');
		if (q) {
			let t = 0;
			q.addEventListener('input', () => {
				clearTimeout(t);
				t = setTimeout(async () => {
					const v = q.value.trim(); lastQ = q.value;
					if (v.length < 2) { found = null; paintFinder(); return; }
					try {
						const rows = await H.apiAny({ path: '/wp/v2/posts?' + H.qs({ search: v, per_page: 12, status: 'publish', orderby: 'relevance', _embed: 'wp:featuredmedia,wp:term', _fields: 'id,title,link,date,takht,_links,_embedded', context: 'edit' }) });
						if (q.value.trim() !== v) return;
						found = rows.map((r) => {
							const fm = r._embedded && r._embedded['wp:featuredmedia'] && r._embedded['wp:featuredmedia'][0];
							const tm = r._embedded && r._embedded['wp:term'] && r._embedded['wp:term'][0];
							const sz = fm && fm.media_details && fm.media_details.sizes;
							return { id: r.id, title: r.title.raw || (r.title.rendered || '').replace(/<[^>]+>/g, '').replace(/&#8211;/g, '–').replace(/&#8220;|&#8221;/g, '"').replace(/&amp;/g, '&').replace(/&#(\d+);/g, (m, n) => String.fromCharCode(n)),
								link: r.link, pub: r.date, hits: r.takht ? r.takht.hits : 0, cat: tm && tm[0] ? tm[0].name : '',
								thumb: fm ? ((sz && (sz.thumbnail || sz.medium || {}).source_url) || fm.source_url) : '' };
						});
						paintFinder();
					} catch (e) { H.fail(e); }
				}, 300);
			});
		}
	}
})();
