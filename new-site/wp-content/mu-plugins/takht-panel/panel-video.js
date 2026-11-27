/* «پنل ← محتوا ← ویدیوها» (2026-11-18): the YouTube channel on the site. Server side: takht-panel/video.php.
   Loaded before panel.js, which calls this view with its own helpers (window.TAKHT_PANEL_EXT). */
(function () {
	'use strict';
	const EXT = (window.TAKHT_PANEL_EXT = window.TAKHT_PANEL_EXT || {});
	let H, D = null;
	const $ = (s, r) => (r || H.main).querySelector(s), $$ = (s, r) => [...(r || H.main).querySelectorAll(s)];
	const V = { view: 'all' };

	EXT.videos = async function (params, helpers) {
		H = helpers;
		H.main.innerHTML = H.loading(6);
		D = await H.api({ path: '/takht-panel/v1/videos' });
		if (!D.ready) { H.main.innerHTML = H.empty('قالب سایت پیدا نشد', 'قالب takht-gold باید فعال باشد.'); return; }
		paint();
	};

	const send = (data) => H.apiAny({ path: '/takht-panel/v1/videos/item', method: 'POST', data });
	const dur = (s) => { const h = Math.floor(s / 3600), m = Math.floor(s % 3600 / 60), x = s % 60; return H.fa((h ? h + ':' + String(m).padStart(2, '0') : m) + ':' + String(x).padStart(2, '0')); };
	function channelCard() {
		const c = D.info || {}, pls = D.playlists || [];
		if (!D.hasKey && !c.subs) return `<section class="tp-card tp-vapi"><h2>${H.icon('star', 20)} همهٔ امکانات یوتیوب</h2><p>با یک <b>کلید YouTube Data API</b> سایت همهٔ ویدیوهای کانال (نه فقط ۱۵ تای آخر)، فهرست‌های پخش، مدت و پسند و نظرِ هر ویدیو، عدد واقعی مشترک‌ها، عکس و بنر کانال، فصل‌های ویدیو و پخش زنده را هم می‌خواند. کلید را پایین همین صفحه در «تنظیمات ویدیو» بچسبانید و ذخیره کنید، بعد «به‌روزرسانی از کانال» را بزنید.</p></section>`;
		return `<section class="tp-card tp-vapi"><div class="tp-vch">${c.avatar ? `<img src="${H.esc(c.avatar)}" alt="">` : ''}<div><h2>${H.esc(c.title || 'کانال')}</h2><p class="tp-fine">${D.hasKey ? 'با کلید YouTube API' : 'بدون کلید'}${D.ncomments ? ' · نظرهای ' + H.num(D.ncomments) + ' ویدیو خوانده شد' : ''}</p></div></div>
			<div class="tp-seg">${[[c.subs, 'مشترک'], [c.views, 'بازدید کل'], [c.count, 'ویدیو'], [pls.length, 'فهرست پخش']].map(([n, l]) => `<a><b>${H.num(n || 0)}</b><span>${l}</span></a>`).join('')}</div>
			${pls.length ? `<h3 class="tp-vh3">فهرست‌های پخش در «سینمای تخت جمشید»</h3><p class="tp-fine">هر فهرست یک زبانه در صفحهٔ سینما می‌شود. فهرست‌های یک‌ویدیویی خودکار پنهان‌اند.</p><ul class="tp-vpls">${pls.map((p) => `<li><label class="tp-check"><input type="checkbox" data-pl="${H.esc(p.id)}" ${p.hidden ? '' : 'checked'}><span>${H.esc(p.title)} <small>${H.num(p.n)} ویدیو</small></span></label></li>`).join('')}</ul>` : ''}</section>`;
	}
	const chip = (p, kind, vid) => `<span class="tp-vchip ${kind}" data-post="${p.id}" data-vid="${H.esc(vid)}"><a href="${H.esc(p.link)}" target="_blank" rel="noopener">${H.esc(p.title)}</a>${kind === 'sug'
		? `<button type="button" data-ok title="تأیید" aria-label="تأیید پیوند">${H.icon('ok', 14)}</button><button type="button" data-no title="رد" aria-label="رد پیوند">${H.icon('x', 14)}</button>`
		: `<button type="button" data-unlink title="برداشتن پیوند" aria-label="برداشتن پیوند">${H.icon('x', 14)}</button>`}</span>`;

	function paint() {
		const vs = D.videos, sug = vs.reduce((n, v) => n + v.suggest.length, 0), st = D.state || {};
		const list = vs.filter((v) => V.view === 'all' || (V.view === 'sug' ? v.suggest.length : V.view === 'linked' ? v.posts.length : v.hidden));
		const SEG = [['all', 'همه', vs.length], ['sug', 'پیشنهاد پیوند', vs.filter((v) => v.suggest.length).length], ['linked', 'پیوند به مقاله', vs.filter((v) => v.posts.length).length], ['hidden', 'پنهان', vs.filter((v) => v.hidden).length]];
		H.main.innerHTML = `
			<section class="tp-card"><h2>${H.icon('play', 22)} ویدیوهای کانال یوتیوب</h2>
				<p>ویدیوهای کانال <a href="${H.esc(D.channel)}" target="_blank" rel="noopener" dir="ltr">${H.esc(D.channel.replace('https://www.', ''))}</a> خودکار (روزی یک بار) به «سینمای تخت جمشید»، صفحهٔ اول و زیر مقاله‌های مربوط می‌آیند. عکس هر ویدیو روی همین سایت ذخیره می‌شود تا در ایران هم دیده شود. سایت مقاله‌هایی را که نام آن‌ها در عنوان ویدیو آمده <b>پیشنهاد</b> می‌دهد؛ فقط پیوندهایی که شما تأیید کنید روی سایت نشان داده می‌شوند.</p>
				${!D.page ? `<p class="tp-note warn">برگهٔ «سینمای تخت جمشید» (/video) روی سایت نیست. <button type="button" class="tp-btn gold sm" data-mkpage>ساختن برگه</button></p>` : ''}
				<p class="tp-fine">${st.time ? 'آخرین به‌روزرسانی: ' + H.jtime(new Date(st.time * 1000).toISOString()) + (st.error ? ` · <span style="color:#f0a58e">${H.esc(st.error)}</span>` : ` · ${H.num(st.seen || 0)} ویدیو خوانده شد`) : 'هنوز از کانال خوانده نشده است.'}${D.settings.api_key ? ' · با کلید YouTube API (همهٔ ویدیوهای کانال)' : ' · بدون کلید API فقط ۱۵ ویدیوی آخر خوانده می‌شود'}</p>
				<div class="tp-row-actions" style="margin-top:12px">
					<button type="button" class="tp-btn gold" data-refresh>${H.icon('refresh')}<span>به‌روزرسانی از کانال</span></button>
					${sug ? `<button type="button" class="tp-btn ghost" data-confirm-all>${H.icon('ok')}<span>تأیید همهٔ ${H.num(sug)} پیشنهاد</span></button>` : ''}
					${D.page ? `<a class="tp-btn ghost" href="${H.esc(D.page.link)}" target="_blank" rel="noopener">${H.icon('out')}<span>دیدن سینمای تخت جمشید</span></a>` : ''}
				</div>
				<div class="tp-seg">${SEG.map(([k, l, n]) => `<a href="#videos" data-view="${k}" class="${k === V.view ? 'on' : ''}"><b>${H.num(n)}</b><span>${l}</span></a>`).join('')}</div></section>
			${channelCard()}
			<section class="tp-card tp-items-card">${list.length ? `<ol class="tp-vids">${list.map(row).join('')}</ol>` : H.empty(vs.length ? 'اینجا ویدیویی نیست' : 'هنوز ویدیویی خوانده نشده', vs.length ? '' : '«به‌روزرسانی از کانال» را بزنید.')}</section>
			${settingsCard()}`;
		$$('[data-view]').forEach((a) => a.addEventListener('click', (e) => { e.preventDefault(); V.view = a.dataset.view; paint(); }));
		const on = (sel, fn) => { const b = $(sel); if (b) b.addEventListener('click', (e) => fn(e.currentTarget)); };
		on('[data-refresh]', (b) => H.busy(b, async () => { const r = await H.apiAny({ path: '/takht-panel/v1/videos/refresh', method: 'POST' }); D = r; H.toast(r.added ? `${H.num(r.added)} ویدیوی تازه اضافه شد.` : 'به‌روز است؛ ویدیوی تازه‌ای نبود.'); paint(); }));
		on('[data-confirm-all]', async (b) => { if (!(await H.ask('همهٔ پیشنهادها تأیید شوند؟', 'هر ویدیو زیر مقاله‌هایی که پیشنهاد شده‌اند نشان داده می‌شود. پیش از تأیید، فهرست «پیشنهاد پیوند» را نگاه کنید؛ هر پیوند بعداً هم برداشتنی است.', { icon: 'ok', ok: 'تأیید همه' }))) return;
			H.busy(b, async () => { D = await H.apiAny({ path: '/takht-panel/v1/videos/confirm-all', method: 'POST' }); H.toast('پیوندها تأیید شد.'); paint(); }); });
		on('[data-mkpage]', (b) => H.busy(b, async () => { D = await H.apiAny({ path: '/takht-panel/v1/videos/page', method: 'POST' }); H.toast('برگه ساخته شد.'); paint(); }));
		$$('.tp-vid').forEach(wire);
		$$('[data-pl]').forEach((c) => c.addEventListener('change', async () => { try { D = await H.apiAny({ path: '/takht-panel/v1/videos/playlist', method: 'POST', data: { id: c.dataset.pl, hidden: !c.checked } }); H.toast(c.checked ? 'این فهرست در سینما نشان داده می‌شود.' : 'این فهرست از سینما پنهان شد.'); } catch (e) { H.fail(e); } }));
		wireSettings();
	}

	function row(v) {
		return `<li class="tp-vid${v.hidden ? ' is-hidden' : ''}" data-id="${H.esc(v.id)}">
			<a class="tp-vid-thumb" href="https://www.youtube.com/watch?v=${encodeURIComponent(v.id)}" target="_blank" rel="noopener"><img src="${H.esc(v.thumbUrl)}" alt="" loading="lazy">${v.thumb ? '' : '<em title="عکس هنوز روی سایت ذخیره نشده">!</em>'}</a>
			<div class="tp-vid-main">
				<b>${H.esc(v.title)}</b>
				<small>${H.esc(v.date)}${v.views ? ' · ' + H.num(v.views) + ' بازدید' : ''}${v.likes > 0 ? ' · ' + H.num(v.likes) + ' پسند' : ''}${v.ncomments ? ' · ' + H.num(v.ncomments) + ' نظر' : ''}${v.duration ? ' · ' + dur(v.duration) : ''}${v.live && v.live !== 'none' ? ' · <em class="tp-pill warn">' + (v.live === 'live' ? 'زنده' : 'به‌زودی') + '</em>' : ''}${v.gone ? ' · <em class="tp-pill dim">از کانال برداشته شده</em>' : ''}${v.featured ? ' · <em class="tp-pill gold">ویژه</em>' : ''}${v.hidden ? ' · <em class="tp-pill dim">پنهان</em>' : ''}</small>
				${v.playlists && v.playlists.length ? `<small class="tp-vpl">${v.playlists.map((id) => { const p = (D.playlists || []).find((x) => x.id === id); return p ? '<em class="tp-pill dim">' + H.esc(p.title) + '</em>' : ''; }).join(' ')}</small>` : ''}
				<div class="tp-vchips">${v.postsRef.map((p) => chip(p, 'ok', v.id)).join('')}${v.suggestRef.map((p) => chip(p, 'sug', v.id)).join('')}
					<button type="button" class="tp-btn ghost sm" data-link>${H.icon('link', 14)}<span>پیوند به مقاله</span></button></div>
				<label class="tp-aparat"><span>لینک آپارات همین ویدیو (اختیاری؛ برای پخش بدون فیلترشکن)</span><input name="aparat" dir="ltr" value="${v.aparat ? 'https://www.aparat.com/v/' + H.esc(v.aparat) : ''}" placeholder="https://www.aparat.com/v/..."></label>
			</div>
			<span class="tp-actions">
				<button type="button" class="tp-icon" data-feat title="${v.featured ? 'برداشتن از ویژه' : 'ویدیوی ویژه (بزرگ بالای سینما)'}" aria-label="ویژه">${H.icon('star')}</button>
				<button type="button" class="tp-icon" data-hide title="${v.hidden ? 'نمایش روی سایت' : 'پنهان از سایت'}" aria-label="پنهان یا نمایش">${H.icon(v.hidden ? 'eye' : 'archive')}</button>
			</span></li>`;
	}

	function wire(li) {
		const id = li.dataset.id, v = D.videos.find((x) => x.id === id);
		const upd = async (data, msg, btn) => { const go = async () => { D = await send(Object.assign({ id }, data)); if (msg) H.toast(msg); paint(); }; return btn ? H.busy(btn, go) : go().catch(H.fail); };
		$('[data-feat]', li).addEventListener('click', (e) => upd({ featured: !v.featured }, v.featured ? 'از ویژه برداشته شد.' : 'ویدیوی ویژه شد.', e.currentTarget));
		$('[data-hide]', li).addEventListener('click', (e) => upd({ hidden: !v.hidden }, v.hidden ? 'روی سایت نمایش داده می‌شود.' : 'از سایت پنهان شد.', e.currentTarget));
		$$('[data-ok]', li).forEach((b) => b.addEventListener('click', () => { const p = Number(b.closest('[data-post]').dataset.post); upd({ posts: v.posts.concat(p) }, 'پیوند تأیید شد.'); }));
		$$('[data-no]', li).forEach((b) => b.addEventListener('click', () => { const p = Number(b.closest('[data-post]').dataset.post); upd({ rejected: v.rejected.concat(p) }, 'پیشنهاد رد شد.'); }));
		$$('[data-unlink]', li).forEach((b) => b.addEventListener('click', () => { const p = Number(b.closest('[data-post]').dataset.post); upd({ posts: v.posts.filter((x) => x !== p), rejected: v.rejected.concat(p) }, 'پیوند برداشته شد.'); }));
		const ap = $('[name=aparat]', li); let last = ap.value;
		ap.addEventListener('change', () => { if (ap.value === last) return; last = ap.value; upd({ aparat: ap.value }, ap.value ? 'لینک آپارات ذخیره شد.' : 'لینک آپارات برداشته شد.'); });
		$('[data-link]', li).addEventListener('click', (e) => picker(li, v, e.currentTarget));
	}

	function picker(li, v, btn) {
		const old = H.main.querySelector('.tp-picker'); if (old) old.remove();
		const el = document.createElement('div'); el.className = 'tp-picker';
		el.innerHTML = `<label><span>جست‌وجوی مقاله برای پیوند به این ویدیو</span><input type="search" name="q" placeholder="بخشی از عنوان مقاله" autocomplete="off"></label><ul class="tp-hits"></ul><div class="tp-row-actions"><button type="button" class="tp-btn ghost" data-cancel>بستن</button></div>`;
		btn.closest('.tp-vchips').after(el); const q = el.querySelector('input'); q.focus();
		const hits = el.querySelector('.tp-hits'); let t;
		q.addEventListener('input', () => { clearTimeout(t); t = setTimeout(async () => {
			const s = q.value.trim(); if (s.length < 2) { hits.innerHTML = ''; return; }
			const rows = await H.apiAny({ path: '/wp/v2/posts?' + H.qs({ search: s, per_page: 8, status: 'publish', _fields: 'id,title' }) });
			hits.innerHTML = rows.map((r) => `<li><span>${H.esc(r.title.rendered.replace(/<[^>]+>/g, ''))}</span><button type="button" class="tp-btn ghost sm" data-add="${r.id}">${H.icon('plus', 14)}<span>پیوند</span></button></li>`).join('') || '<li class="tp-fine">چیزی پیدا نشد</li>';
			hits.querySelectorAll('[data-add]').forEach((b) => b.addEventListener('click', () => H.busy(b, async () => { const p = Number(b.dataset.add); D = await send({ id: v.id, posts: v.posts.concat(p), rejected: v.rejected.filter((x) => x !== p) }); H.toast('پیوند ساخته شد.'); paint(); })));
		}, 300); });
		el.querySelector('[data-cancel]').addEventListener('click', () => el.remove());
	}

	function settingsCard() {
		const s = D.settings;
		const chk = (k, l) => `<label class="tp-check"><input type="checkbox" name="${k}" ${s[k] ? 'checked' : ''}><span>${l}</span></label>`;
		return `<form class="tp-card tp-vset"><h2>${H.icon('gear', 20)} تنظیمات ویدیو</h2>
			<div class="tp-form-grid">
				<label><span>نام کانال (handle)</span><input name="handle" dir="ltr" value="${H.esc(s.handle)}"></label>
				<label><span>شمارهٔ کانال (Channel ID)</span><input name="channel_id" dir="ltr" value="${H.esc(s.channel_id)}"></label>
				<label><span>تعداد مشترک‌ها (همان‌طور که نوشته شود)</span><input name="subs" value="${H.esc(s.subs)}"></label>
				<label><span>تعداد ویدیو در صفحهٔ اول</span><select name="home_count">${[3, 4, 5, 6, 8, 10, 12].map((n) => `<option ${n === s.home_count ? 'selected' : ''}>${n}</option>`).join('')}</select></label>
				<label class="wide"><span>کلید YouTube Data API (برای همهٔ ویدیوها، فهرست‌های پخش، نظرها و آمار؛ پس از ذخیره فقط چهار نویسهٔ آخرش نشان داده می‌شود)</span><input name="api_key" type="password" dir="ltr" value="${H.esc(s.api_key)}" placeholder="AIza..." autocomplete="off" spellcheck="false"></label>
				<label class="wide"><span>معرفی بالای سینما</span><textarea name="intro" rows="2">${H.esc(s.intro)}</textarea></label>
				<label class="wide"><span>یادداشت فیلتر (زیر پخش‌کننده)</span><textarea name="note" rows="2">${H.esc(s.note)}</textarea></label>
			</div>
			${chk('home_show', 'نوار فیلم ویدیوها در صفحهٔ اول')}${chk('article_cards', 'کارت «این داستان را ببینید» زیر مقاله‌های پیوندشده')}${chk('nav_item', 'دکمهٔ سینما در منوی بالا، منوی موبایل و پاورقی')}${chk('comments', 'نظرهای برتر بینندگان یوتیوب در صفحهٔ هر ویدیو')}${chk('show_likes', 'نشان دادن تعداد پسندها')}
			<div class="tp-savebar is-stick"><button type="submit" class="tp-btn gold">${H.icon('ok')}<span>ذخیرهٔ تنظیمات</span></button></div></form>`;
	}
	function wireSettings() {
		const f = $('.tp-vset'); if (!f) return;
		f.addEventListener('submit', (e) => { e.preventDefault(); H.busy(f.querySelector('[type=submit]'), async () => {
			const out = {}; Object.keys(D.settings).forEach((k) => { const el = f.elements[k]; if (el) out[k] = el.type === 'checkbox' ? el.checked : k === 'home_count' ? Number(el.value) : el.value; });
			const r = await H.apiAny({ path: '/takht-panel/v1/videos/settings', method: 'POST', data: { settings: out } }); H.toast('تنظیمات ویدیو ذخیره شد.'); D = await H.apiAny({ path: '/takht-panel/v1/videos' }); paint();
		}); });
	}
})();
