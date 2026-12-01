/* «فنی ← اعضا و نقش‌ها» round 2 (2026-12-01; server: takht-panel/staff.php). Add a member (WordPress e-mails them a link to
   set their own password), five access levels, block / unblock, password-reset mail, delete (their articles go to another
   member first). Replaces panel.js's older team() through window.TAKHT_PANEL_EXT. */
(function () {
	'use strict';
	const EXT = (window.TAKHT_PANEL_EXT = window.TAKHT_PANEL_EXT || {});
	let H, D, filter = '', q = '', adding = false;
	const ICO = { dev: 'code', admin: 'gear', editor: 'edit', author: 'doc', contributor: 'users' };
	const $ = (s) => H.main.querySelector(s);
	const $$ = (s) => Array.from(H.main.querySelectorAll(s));
	const lvl = (k) => D.levels.find((l) => l.key === k) || { label: k, desc: '' };

	EXT.team = async function (params, helpers) {
		H = helpers;
		if (H.C.mode !== 'dev') { H.main.innerHTML = H.empty('فقط برای توسعه‌دهنده', 'اعضای پنل و سطح دسترسی‌شان را توسعه‌دهندهٔ سایت تعیین می‌کند.'); return; }
		H.main.innerHTML = H.loading(5);
		D = await H.api({ path: '/takht-panel/v1/staff' });
		paint();
	};

	function paint() {
		const rows = D.rows.filter((u) => (!filter || (filter === 'blocked' ? u.blocked : u.level === filter)) && (!q || (u.name + ' ' + u.email + ' ' + u.login).toLowerCase().includes(q.toLowerCase())));
		const count = (k) => D.rows.filter((u) => u.level === k).length;
		const blocked = D.rows.filter((u) => u.blocked).length;
		H.main.innerHTML = `
			<div class="tp-listbar" role="toolbar" aria-label="اعضای پنل"><div class="tp-tb-t"><h2>اعضا و نقش‌ها</h2><small>${H.num(D.rows.length)} عضو${blocked ? ` · ${H.num(blocked)} مسدود` : ''}</small></div>
				<label class="tp-tb-find">${H.icon('search', 16)}<input type="search" data-q value="${H.esc(q)}" placeholder="نام، ایمیل یا نام کاربری…" aria-label="جست‌وجوی عضو" autocomplete="off"></label>
				<button type="button" class="tp-btn gold" data-add>${H.icon('plus')}<span>عضو تازه</span></button></div>
			${adding ? addForm() : ''}
			<div class="st-levels" role="tablist" aria-label="سطح دسترسی">
				<button type="button" role="tab" class="${filter ? '' : 'on'}" data-f=""><b>${H.num(D.rows.length)}</b><span>همه</span></button>
				${D.levels.map((l) => `<button type="button" role="tab" class="lv-${l.key} ${filter === l.key ? 'on' : ''}" data-f="${l.key}" title="${H.esc(l.desc)}"><i>${H.icon(ICO[l.key], 16)}</i><b>${H.num(count(l.key))}</b><span>${H.esc(l.label)}</span></button>`).join('')}
				${blocked ? `<button type="button" role="tab" class="lv-blocked ${filter === 'blocked' ? 'on' : ''}" data-f="blocked"><i>${H.icon('x', 16)}</i><b>${H.num(blocked)}</b><span>مسدود</span></button>` : ''}
			</div>
			${filter && filter !== 'blocked' ? `<p class="st-desc">${H.icon(ICO[filter], 16)} <b>${H.esc(lvl(filter).label)}:</b> ${H.esc(lvl(filter).desc)}</p>` : ''}
			<ul class="st-list">${rows.map(row).join('') || `<li class="st-none">${H.empty('عضوی پیدا نشد', q ? 'جست‌وجو را عوض کنید.' : '')}</li>`}</ul>
			<details class="tp-card st-help"><summary>${H.icon('sparkle', 16)}<span>سطح‌های دسترسی چه فرقی دارند؟</span></summary>
				<ul>${D.levels.map((l) => `<li><b class="lv-${l.key}">${H.icon(ICO[l.key], 15)} ${H.esc(l.label)}</b><span>${H.esc(l.desc)}</span></li>`).join('')}
				<li><b class="lv-blocked">${H.icon('x', 15)} مسدود</b><span>نمی‌تواند وارد شود و همهٔ ورودهای فعلی‌اش همان لحظه بسته می‌شود. مقاله‌هایش سر جایشان می‌مانند.</span></li></ul></details>`;
		wire();
	}

	function row(u) {
		const l = lvl(u.level);
		return `<li class="st-row ${u.blocked ? 'is-blocked' : ''}" data-id="${u.id}">
			<img class="st-ava" src="${H.esc(u.avatar)}" alt="" width="48" height="48" loading="lazy">
			<div class="st-n"><b>${H.esc(u.name)}${u.me ? ' <em class="tp-pill dim">شما</em>' : ''}${u.blocked ? ' <em class="tp-pill warn">مسدود</em>' : ''}</b>
				<small><bdi dir="ltr">${H.esc(u.email)}</bdi> · <bdi dir="ltr">${H.esc(u.login)}</bdi></small>
				<small>${H.num(u.posts)} مقاله · عضو از ${H.jdate(u.joined)} · ${u.last ? 'آخرین ورود ' + H.jtime(u.last) : 'هنوز وارد نشده'}</small></div>
			<label class="st-lv lv-${u.level}"><span class="sr">سطح دسترسی ${H.esc(u.name)}</span><i>${H.icon(ICO[u.level] || 'users', 15)}</i>
				<select data-level aria-label="سطح دسترسی ${H.esc(u.name)}">${D.levels.map((x) => `<option value="${x.key}" ${x.key === u.level ? 'selected' : ''}>${H.esc(x.label)}</option>`).join('')}</select></label>
			<span class="tp-actions">
				<button type="button" class="tp-icon" data-reset title="فرستادن لینک تعیین رمز تازه" aria-label="فرستادن لینک رمز تازه به ${H.esc(u.name)}">${H.icon('mail', 17)}</button>
				${u.me ? '' : `<button type="button" class="tp-btn ghost sm" data-block="${u.blocked ? 0 : 1}">${H.icon(u.blocked ? 'undo' : 'x', 14)}<span>${u.blocked ? 'باز کردن' : 'مسدود کردن'}</span></button>
				<button type="button" class="tp-icon tp-danger" data-del aria-label="حذف ${H.esc(u.name)}" title="حذف">${H.icon('trash', 17)}</button>`}
			</span></li>`;
	}

	function addForm() {
		return `<form class="tp-card st-add" novalidate><h2>${H.icon('plus', 18)} عضو تازهٔ پنل</h2>
			<p class="tp-fine">یک ایمیل برای او فرستاده می‌شود که با آن رمز خودش را می‌گذارد؛ رمز را کسی جز خودش نمی‌بیند. نام کاربری از ایمیل ساخته می‌شود.</p>
			<div class="st-add-grid">
				<label><span>نام</span><input name="name" required placeholder="مثلاً: علی رضایی" autocomplete="off"></label>
				<label><span>ایمیل</span><input name="email" type="email" dir="ltr" required placeholder="name@gmail.com" autocomplete="off"></label>
			</div>
			<div class="st-pick" role="radiogroup" aria-label="سطح دسترسی">${D.levels.map((l, i) => `<label class="lv-${l.key}"><input type="radio" name="level" value="${l.key}" ${l.key === 'editor' ? 'checked' : ''}><i>${H.icon(ICO[l.key], 18)}</i><b>${H.esc(l.label)}</b><small>${H.esc(l.desc)}</small></label>`).join('')}</div>
			<label class="tp-check"><input type="checkbox" name="send" checked><span>ایمیل «تعیین رمز» همین حالا فرستاده شود</span></label>
			<div class="tp-row-actions"><button type="submit" class="tp-btn gold">${H.icon('ok')}<span>افزودن عضو</span></button><button type="button" class="tp-btn ghost" data-cancel>انصراف</button></div></form>`;
	}

	function wire() {
		$('[data-add]').addEventListener('click', () => { adding = !adding; paint(); const f = $('.st-add [name=name]'); if (f) f.focus(); });
		const qi = $('[data-q]'); let t = 0;
		qi.addEventListener('input', () => { clearTimeout(t); t = setTimeout(() => { q = qi.value.trim(); paint(); const n = $('[data-q]'); n.focus(); n.setSelectionRange(n.value.length, n.value.length); }, 200); });
		$$('[data-f]').forEach((b) => b.addEventListener('click', () => { filter = b.dataset.f; paint(); }));
		const f = $('.st-add');
		if (f) {
			f.querySelector('[data-cancel]').addEventListener('click', () => { adding = false; paint(); });
			f.addEventListener('submit', (e) => {
				e.preventDefault();
				if (!f.name.value.trim() || !f.email.value.trim()) return H.toast('نام و ایمیل را بنویسید.', true);
				H.busy(f.querySelector('[type=submit]'), async () => {
					const r = await H.apiAny({ path: '/takht-panel/v1/staff', method: 'POST', data: { name: f.name.value.trim(), email: f.email.value.trim(), level: f.level.value, send: f.send.checked } });
					D.rows.push(r.row); adding = false; paint();
					H.toast(`«${r.row.name}» اضافه شد${f.send.checked ? (r.sent ? '؛ ایمیل تعیین رمز فرستاده شد.' : '؛ ولی ایمیل فرستاده نشد — از دکمهٔ پاکت دوباره بفرستید.') : '.'}`);
				});
			});
		}
		$$('.st-row').forEach((li) => {
			const u = D.rows.find((x) => String(x.id) === li.dataset.id);
			const put = (r) => { Object.assign(u, r.row); paint(); };
			li.querySelector('[data-level]').addEventListener('change', async (e) => {
				const to = e.target.value;
				const msg = u.me ? 'سطح دسترسی خودتان عوض شود؟ اگر «توسعه‌دهنده» نباشید، این صفحه و بخش «فنی» را دیگر نمی‌بینید.' : `«${u.name}» از «${lvl(u.level).label}» به «${lvl(to).label}» برود؟ ${lvl(to).desc}`;
				if (!(await H.ask('تغییر سطح دسترسی', msg, { icon: 'users', ok: 'تغییر بده' }))) { e.target.value = u.level; return; }
				try { const r = await H.apiAny({ path: '/takht-panel/v1/staff/' + u.id, method: 'POST', data: { level: to } }); H.toast(`«${u.name}» حالا ${lvl(to).label} است.`); if (u.me) location.reload(); else put(r); }
				catch (err) { e.target.value = u.level; H.fail(err); }
			});
			li.querySelector('[data-reset]').addEventListener('click', async (e) => {
				if (!(await H.ask('ایمیل تعیین رمز فرستاده شود؟', `برای «${u.name}» (${u.email}) ایمیلی با لینک گذاشتن رمز تازه فرستاده می‌شود. رمز فعلی تا وقتی رمز تازه نگذارد کار می‌کند.`, { icon: 'mail', ok: 'بفرست' }))) return;
				H.busy(e.currentTarget, async () => { await H.apiAny({ path: '/takht-panel/v1/staff/' + u.id, method: 'POST', data: { reset: true } }); H.toast('ایمیل فرستاده شد.'); });
			});
			const bl = li.querySelector('[data-block]');
			if (bl) bl.addEventListener('click', async () => {
				const on = bl.dataset.block === '1';
				if (on && !(await H.ask(`«${u.name}» مسدود شود؟`, 'دیگر نمی‌تواند وارد شود و همهٔ ورودهای فعلی‌اش همین حالا بسته می‌شود. مقاله‌هایش سر جایشان می‌مانند و هر وقت بخواهید باز می‌شود.', { icon: 'x', ok: 'مسدود کن', danger: true }))) return;
				H.busy(bl, async () => { const r = await H.apiAny({ path: '/takht-panel/v1/staff/' + u.id, method: 'POST', data: { block: on } }); H.toast(on ? `«${u.name}» مسدود شد.` : `«${u.name}» دوباره می‌تواند وارد شود.`); put(r); });
			});
			const del = li.querySelector('[data-del]');
			if (del) del.addEventListener('click', () => delSheet(u));
		});
	}

	/* delete: choose who keeps the articles, then confirm */
	function delSheet(u) {
		const others = D.rows.filter((x) => x.id !== u.id && !x.blocked && ['dev', 'admin', 'editor', 'author'].includes(x.level));
		const back = document.createElement('div');
		back.className = 'tp-modal-back';
		back.innerHTML = `<form class="tp-modal danger st-del" role="alertdialog" aria-modal="true" aria-labelledby="stDelT">
			<span class="tp-modal-icon">${H.icon('trash', 26)}</span><h2 id="stDelT">حذف «${H.esc(u.name)}»</h2>
			<p>حساب او برای همیشه پاک می‌شود. ${u.posts ? `<b>${H.num(u.posts)} مقاله</b>ی او پاک نمی‌شود و به عضوی که انتخاب می‌کنید سپرده می‌شود.` : 'مقاله‌ای ندارد؛ اگر برگه یا پیش‌نویسی داشته باشد به عضو انتخاب‌شده سپرده می‌شود.'} اگر فقط می‌خواهید وارد نشود، «مسدود کردن» بهتر است.</p>
			<label class="st-del-to"><span>مقاله‌ها و برگه‌هایش به</span><select name="to" required>${others.map((x) => `<option value="${x.id}" ${x.me ? 'selected' : ''}>${H.esc(x.name)} (${H.esc(lvl(x.level).label)})</option>`).join('')}</select></label>
			<label class="tp-check"><input type="checkbox" name="sure"><span>می‌دانم که این کار برگشت ندارد</span></label>
			<div class="tp-modal-actions"><button type="submit" class="tp-btn danger" disabled>حذف برای همیشه</button><button type="button" class="tp-btn ghost" data-no>انصراف</button></div></form>`;
		(H.main.closest('#takht-panel') || document.body).appendChild(back);
		const f = back.querySelector('form'), ok = f.querySelector('[type=submit]');
		const close = () => { back.classList.add('out'); setTimeout(() => back.remove(), 180); document.removeEventListener('keydown', key); };
		const key = (e) => { if (e.key === 'Escape') close(); };
		document.addEventListener('keydown', key);
		back.addEventListener('click', (e) => { if (e.target === back) close(); });
		f.querySelector('[data-no]').addEventListener('click', close);
		f.sure.addEventListener('change', () => { ok.disabled = !f.sure.checked || !others.length; });
		f.querySelector('[data-no]').focus();
		f.addEventListener('submit', (e) => {
			e.preventDefault();
			H.busy(ok, async () => {
				await H.apiAny({ path: '/takht-panel/v1/staff/' + u.id + '?reassign=' + Number(f.to.value), method: 'DELETE' });
				close(); D.rows = D.rows.filter((x) => x.id !== u.id); paint();
				H.toast(`«${u.name}» حذف شد؛ مقاله‌هایش به عضو انتخاب‌شده رسید.`);
			});
		});
	}
})();
