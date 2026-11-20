/* «پنل ← ساختار سایت ← فهرست تاریخی» (2026-11-20): links for the archive tree menu (the owner's «تیم ملی / مسابقات /
   ورزش بانوان» trees in the header's «دسته‌ها» panel). Server: themes/takht-gold/inc/archive-tree.php
   (REST takht-panel/v1/tree-review). Suggestions come from migration/scripts/tree_suggest.py; a suggestion only becomes
   a link when it is accepted here. Loaded before panel.js, which calls this view with its helpers. */
(function () {
	'use strict';
	const EXT = (window.TAKHT_PANEL_EXT = window.TAKHT_PANEL_EXT || {});
	let H, D = null;
	const F = { filter: 'sugg', topic: '', q: '', shown: 60 };
	const LEVEL = { strong: ['قوی', 'ok'], medium: ['متوسط', 'gold'], weak: ['ضعیف', 'dim'] };
	const SRC = { auto: ['خودکار', 'ok'], pin: ['ثابت', 'ok'], chosen: ['انتخاب شما', 'gold'], none: ['بدون لینک', 'dim'], lost: ['پیوند از دست رفته', 'warn'], '': ['به‌زودی', 'dim'] };
	const norm = (s) => String(s || '').replace(/ي/g, 'ی').replace(/ك/g, 'ک').replace(/[‌\s]+/g, '').toLowerCase();
	const hasLink = (n) => !!(n.post || n.cat) && n.src !== 'none';

	EXT.tree = async function (params, helpers) {
		H = helpers;
		H.main.innerHTML = H.loading(6);
		D = await H.api({ path: '/takht-panel/v1/tree-review' });
		paint();
	};

	function list() {
		const q = norm(F.q);
		return D.nodes.filter((n) => {
			if (F.topic !== '' && (n.path[0] || n.label) !== F.topic) return false;
			if (q && norm(n.key).indexOf(q) < 0) return false;
			if (F.filter === 'sugg') return !hasLink(n) && n.src !== 'none' && n.sugg.length;
			if (F.filter === 'empty') return !hasLink(n) && n.src !== 'none' && !n.sugg.length;
			if (F.filter === 'linked') return hasLink(n);
			if (F.filter === 'none') return n.src === 'none';
			return true;
		});
	}
	const strongOpen = () => D.nodes.filter((n) => !hasLink(n) && n.src !== 'none' && n.sugg[0] && n.sugg[0].level === 'strong');

	function target(t) { // a post or a category, as a small link
		if (!t) return '';
		return `<a class="tp-tlink" href="${H.esc(t.url)}" target="_blank" rel="noopener">${t.name ? H.icon('tree', 14) + 'دستهٔ ' : H.icon('doc', 14)}${H.esc(t.title || t.name)}${H.icon('out', 13)}</a>`;
	}
	function row(n) {
		const st = SRC[n.src] || SRC[''];
		const cur = n.src === 'none' ? '' : target(n.post || n.cat);
		const sugg = !hasLink(n) && n.src !== 'none' ? n.sugg.map((s, i) => `<div class="tp-tsug ${s.level}">
				<em class="tp-pill ${LEVEL[s.level][1]}">${LEVEL[s.level][0]}</em>${target(s.post || s.cat)}
				<button type="button" class="tp-btn gold sm" data-accept="${i}">${H.icon('ok', 14)}<span>پذیرفتن</span></button>
				<small>${H.esc(s.why)}</small></div>`).join('') : '';
		return `<article class="tp-trow${hasLink(n) ? ' is-linked' : ''}" data-key="${H.esc(n.key)}">
			<header><small>${n.path.map(H.esc).join(' › ') || 'سرشاخه'}</small><b>${H.esc(H.fa(n.label))}</b>${n.kids ? `<em class="tp-pill dim">${H.num(n.kids)} زیرشاخه</em>` : ''}<em class="tp-pill ${st[1]}">${st[0]}</em></header>
			${cur ? `<div class="tp-tcur">${cur}</div>` : ''}
			${sugg ? `<div class="tp-tsugs">${sugg}</div>` : ''}
			<footer>
				<button type="button" class="tp-btn ghost sm" data-pick>${H.icon('search', 14)}<span>${hasLink(n) ? 'مقالهٔ دیگر' : 'جست‌وجوی مقاله'}</span></button>
				${n.src !== 'none' ? `<button type="button" class="tp-btn ghost sm" data-none>${H.icon('x', 14)}<span>بدون لینک بماند</span></button>` : ''}
				${n.src === 'chosen' || n.src === 'none' || n.src === 'lost' ? `<button type="button" class="tp-btn ghost sm" data-clear>${H.icon('undo', 14)}<span>برگشت به حالت خودکار</span></button>` : ''}
			</footer>
			<div class="tp-tpick" hidden><label class="tp-tb-find">${H.icon('search', 15)}<input type="search" placeholder="عنوان مقاله…" autocomplete="off"></label><div class="tp-tres"></div></div>
		</article>`;
	}

	function paint() {
		const L = list(), pct = D.total ? Math.round((D.linked / D.total) * 100) : 0, strong = strongOpen();
		const topics = [...new Set(D.nodes.filter((n) => n.depth === 0).map((n) => n.label))];
		const count = (f) => { const o = F.filter; F.filter = f; const c = list().length; F.filter = o; return c; };
		H.main.innerHTML = `
			<div class="tp-listbar" role="toolbar" aria-label="ابزار فهرست تاریخی">
				<div class="tp-tb-t"><h2>فهرست تاریخی</h2><small>${H.num(D.linked)} از ${H.num(D.total)} مورد لینک دارد · ${H.fa(pct)}٪</small></div>
				<label class="tp-tb-find">${H.icon('search', 16)}<input type="search" data-q placeholder="پیدا کردن مورد…" value="${H.esc(F.q)}" autocomplete="off"></label>
				<select data-topic aria-label="درخت"><option value="">هر سه درخت</option>${topics.map((t) => `<option${F.topic === t ? ' selected' : ''}>${H.esc(t)}</option>`).join('')}</select>
				${strong.length ? `<button type="button" class="tp-btn gold" data-strong>${H.icon('ok')}<span>پذیرفتن ${H.num(strong.length)} پیشنهاد قوی</span></button>` : ''}
			</div>
			<div class="tp-tprog" role="progressbar" aria-valuenow="${pct}" aria-valuemin="0" aria-valuemax="100" aria-label="پیشرفت لینک‌ها"><i style="width:${pct}%"></i></div>
			<p class="tp-fine tp-tintro">این سه درخت در منوی «دسته‌ها»ی سایت نمایش داده می‌شوند. موردی که لینک ندارد در منو کم‌رنگ و با «به‌زودی» دیده می‌شود. پیشنهادها از روی <b>منوی قدیم جوملا</b>، <b>عنوان مقاله‌ها</b> و <b>دسته‌ها</b> ساخته شده‌اند و تا شما نپذیرید، هیچ‌کدام در سایت اعمال نمی‌شود. هر انتخاب فوراً در منو دیده می‌شود.</p>
			<div class="tp-seg tp-seg-btn tp-tfilter" role="radiogroup" aria-label="نمایش">
				${[['sugg', 'پیشنهاد دارد'], ['empty', 'بی‌پیشنهاد'], ['linked', 'لینک‌دار'], ['none', 'بدون لینک'], ['all', 'همه']].map(([k, l]) => `<button type="button" role="radio" aria-checked="${F.filter === k}" data-filter="${k}">${l} <b>${H.num(count(k))}</b></button>`).join('')}
			</div>
			<section class="tp-tlist">${L.length ? L.slice(0, F.shown).map(row).join('') : H.empty('موردی نیست', F.filter === 'sugg' ? 'همهٔ پیشنهادها بررسی شده‌اند.' : '')}</section>
			${L.length > F.shown ? `<p class="tp-tmore"><button type="button" class="tp-btn ghost" data-more>نمایش ${H.num(Math.min(60, L.length - F.shown))} مورد دیگر</button></p>` : ''}`;
		wire();
	}

	async function save(data, msg) {
		const r = await H.apiAny({ path: '/takht-panel/v1/tree-review', method: 'POST', data });
		D = r.tree;
		const y = window.scrollY;
		paint();
		window.scrollTo(0, y);
		H.toast(msg || 'ذخیره شد؛ منوی سایت به‌روز شد.');
	}

	function wire() {
		const m = H.main;
		m.querySelector('[data-q]').addEventListener('input', (e) => { F.q = e.target.value; F.shown = 60; clearTimeout(wire.t); wire.t = setTimeout(() => { paint(); const i = H.main.querySelector('[data-q]'); i.focus(); i.setSelectionRange(i.value.length, i.value.length); }, 250); });
		m.querySelector('[data-topic]').addEventListener('change', (e) => { F.topic = e.target.value; F.shown = 60; paint(); });
		m.querySelectorAll('[data-filter]').forEach((b) => b.addEventListener('click', () => { F.filter = b.dataset.filter; F.shown = 60; paint(); }));
		const more = m.querySelector('[data-more]');
		if (more) more.addEventListener('click', () => { F.shown += 60; paint(); });
		const strong = m.querySelector('[data-strong]');
		if (strong) strong.addEventListener('click', async () => {
			const s = strongOpen();
			if (!(await H.ask(`${H.num(s.length)} پیشنهاد قوی پذیرفته شود؟`, 'هر مورد به اولین پیشنهاد «قوی» خودش وصل می‌شود. بعداً هر کدام را می‌توانید تک‌تک عوض کنید یا به حالت خودکار برگردانید.', { icon: 'ok', ok: 'بله، بپذیر' }))) return;
			H.busy(strong, () => save({ items: s.map((n) => Object.assign({ key: n.key }, n.sugg[0].post ? { post: n.sugg[0].post.id } : { cat: n.sugg[0].cat.id })) }, `${H.num(s.length)} مورد لینک شد.`));
		});
		m.querySelectorAll('.tp-trow').forEach((el) => {
			const n = D.nodes.find((x) => x.key === el.dataset.key);
			el.querySelectorAll('[data-accept]').forEach((b) => b.addEventListener('click', () => {
				const s = n.sugg[Number(b.dataset.accept)];
				H.busy(b, () => save(Object.assign({ key: n.key }, s.post ? { post: s.post.id } : { cat: s.cat.id }), `«${n.label}» لینک شد.`));
			}));
			const none = el.querySelector('[data-none]');
			if (none) none.addEventListener('click', () => H.busy(none, () => save({ key: n.key, none: 1 }, `«${n.label}» بدون لینک می‌ماند.`)));
			const clear = el.querySelector('[data-clear]');
			if (clear) clear.addEventListener('click', () => H.busy(clear, () => save({ key: n.key, clear: 1 }, 'به حالت خودکار برگشت.')));
			const pick = el.querySelector('[data-pick]'), box = el.querySelector('.tp-tpick');
			pick.addEventListener('click', () => {
				box.hidden = !box.hidden;
				if (box.hidden) return;
				const inp = box.querySelector('input'), res = box.querySelector('.tp-tres');
				inp.value = n.label; inp.focus(); inp.select();
				let t, seq = 0;
				const run = async () => {
					const mine = ++seq, q = inp.value.trim();
					if (q.length < 2) { res.innerHTML = ''; return; }
					res.innerHTML = '<p class="tp-fine">در حال جست‌وجو…</p>';
					const r = await H.apiAny({ path: '/wp/v2/search?' + H.qs({ search: q, type: 'post', subtype: 'post', per_page: 8, _fields: 'id,title,url' }) }).catch(() => []);
					if (mine !== seq) return;
					res.innerHTML = r.length ? r.map((p) => `<button type="button" class="tp-tres-i" data-id="${p.id}">${H.icon('doc', 14)}<span>${H.esc(p.title)}</span><a href="${H.esc(p.url)}" target="_blank" rel="noopener" aria-label="دیدن مقاله">${H.icon('out', 13)}</a></button>`).join('') : '<p class="tp-fine">مقاله‌ای پیدا نشد. کلمهٔ کوتاه‌تری امتحان کنید.</p>';
					res.querySelectorAll('[data-id]').forEach((b) => b.addEventListener('click', (e) => {
						if (e.target.closest('a')) return;
						H.busy(b, () => save({ key: n.key, post: Number(b.dataset.id) }, `«${n.label}» به «${b.textContent.trim()}» لینک شد.`));
					}));
				};
				inp.oninput = () => { clearTimeout(t); t = setTimeout(run, 250); };
				run();
			});
		});
	}
})();
