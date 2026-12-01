/* Archive tree menu (2026-11-20) — the owner's «تیم ملی / مسابقات / ورزش بانوان» trees inside the «دسته‌ها» panel
   and the mobile menu. Data: REST takht/v1/tree (inc/archive-tree.php), loaded the first time a tree is opened.
   After two 21st.dev components (code retrieved): "Drilldown Menu" (ruixen.ui) — the row you open stays where you
   read it, turns into a grey breadcrumb with a return arrow, and its children arrive one indent deeper — and
   "Drill-down Submenu Dropdown" (shadcnspace) — search inside the tree and a directional slide between levels.
   Rewritten as plain JS. Letters are not animated one by one as in the original: that would break the joining of
   Persian letters, so whole rows move instead (the opened row travels into its breadcrumb slot, FLIP).
   2026-11-29 (owner): the first tab «دسته‌های آرشیو» uses the same drill-down over the real categories (any depth),
   ending with the articles themselves. Data: REST takht/v1/cat-tree (inc/cat-tree.php), a second source. */
(function () {
	'use strict';
	var C = window.TG_ATREE;
	if (!C) return;
	var reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
	function Source(url, key) { this.url = url; this.key = key; this.data = null; this.loading = null; }
	Source.prototype.load = function () {
		var s = this;
		return s.loading || (s.loading = fetch(s.url, { credentials: 'same-origin' }).then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); }).then(function (d) { s.data = d; return d; }).catch(function (e) { s.loading = null; throw e; }));
	};
	var HIST = new Source(C.url, 'tgAtree'), CATS = C.cats ? new Source(C.cats, 'tgCtree') : null;
	var load = function () { return HIST.load(); };
	var fa = function (s) { return String(s).replace(/\d/g, function (d) { return '۰۱۲۳۴۵۶۷۸۹'[d]; }); };
	var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
	var norm = function (s) {
		return String(s || '').replace(/ي/g, 'ی').replace(/ك/g, 'ک').replace(/[۰-۹]/g, function (d) { return '۰۱۲۳۴۵۶۷۸۹'.indexOf(d); })
			.replace(/[‌\s()«»\-–]+/g, '').toLowerCase();
	};
	var ICO = {
		back: '<svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 5l5 5-5 5"/><path d="M20 10h-9a6 6 0 0 0-6 6v2"/></svg>',
		chev: '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m14 6-6 6 6 6"/></svg>',
		out: '<svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17 17 7M9 7h8v8"/></svg>',
		find: '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>',
	};
	var count = function (n) { var t = { all: 0, linked: 0, posts: 0, cats: 0 }; (function w(x) { (x.k || []).forEach(function (c) { t.all++; if (c.u) t.linked++; if (c.a) t.posts++; else if (c.k) t.cats++; w(c); }); })(n); return t; };
	var isChipLevel = function (list) { return list.length > 3 && list.every(function (n) { return !n.k && !n.a && n.l.length <= 16; }); };
	ICO.doc = '<svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 3h7l4 4v14H7z"/><path d="M14 3v4h4M9.5 12h6M9.5 15.5h6"/></svg>';

	function Tree(box, src) {
		this.box = box; this.src = src || HIST; this.topic = 0; this.trail = []; this.q = '';
		var self = this;
		box.addEventListener('click', function (e) {
			// the clicked row is replaced by the next level, so the panel's "click outside closes it" check (app.js) would
			// no longer find it inside the panel: stop the click here
			var b = e.target.closest('[data-go]');
			if (b) { e.preventDefault(); e.stopPropagation(); self.go(b); return; }
			var c = e.target.closest('[data-up]');
			if (c) { e.preventDefault(); e.stopPropagation(); self.up(Number(c.dataset.up), c); }
		});
		box.addEventListener('keydown', function (e) {
			if (e.target.matches('input')) { if (e.key === 'Escape' && self.q) { e.preventDefault(); self.q = ''; e.target.value = ''; self.render(0); } return; }
			if ((e.key === 'Backspace' || e.key === 'Escape') && self.trail.length) { e.preventDefault(); e.stopPropagation(); self.up(self.trail.length - 1); }
		});
		box.addEventListener('input', function (e) { if (e.target.matches('.at-find input')) { self.q = e.target.value; self.renderList(0); } });
	}
	Tree.prototype.root = function () { return this.src.data.tree[this.topic]; };
	Tree.prototype.level = function () { return this.trail.length ? this.trail[this.trail.length - 1].k : this.root().k; };
	Tree.prototype.open = function (topic) {
		var self = this;
		if (topic !== this.topic) { this.topic = topic; this.trail = []; this.q = ''; }
		this.box.hidden = false;
		if (!this.src.data) {
			// skeleton rows shaped like the tree's rows, shown only if loading takes > 120 ms (assets/css/skel.css; 2026-12-01)
			this.box.innerHTML = '<div class="at-wait is-sk" aria-busy="true" aria-label="در حال بارگذاری فهرست">' + [82, 64, 74, 58, 90, 68].map(function (w) { return '<span class="at-sk"><i class="sk sk-dot"></i><i class="sk sk-l" style="max-width:' + w + '%"></i><i class="sk sk-n"></i></span>'; }).join('') + '</div>';
			this.src.load().then(function () { if (self.src === CATS) self.restore(); self.render(0, true); }).catch(function () { self.box.innerHTML = '<p class="at-fail">فهرست بارگذاری نشد. دوباره امتحان کنید.</p>'; });
		} else this.render(0, true);
	};
	Tree.prototype.go = function (btn) {
		var path = btn.dataset.go.split('.').map(Number), node = null, list = this.root().k, trail = [];
		if (btn.dataset.topic) { this.topic = Number(btn.dataset.topic); list = this.root().k; }
		path.forEach(function (i) { node = list[i]; trail.push(node); list = node.k || []; });
		var from = btn.getBoundingClientRect();
		this.trail = trail; this.q = '';
		this.render(1, false, from);
	};
	Tree.prototype.up = function (depth, el) { this.trail = this.trail.slice(0, depth); this.q = ''; this.render(-1); };
	Tree.prototype.pathOf = function (node) {
		var idx = [], list = this.root().k;
		this.trail.forEach(function (t) { var i = list.indexOf(t); idx.push(i); list = t.k || []; });
		return idx;
	};
	Tree.prototype.render = function (dir, first, from) {
		var self = this, root = this.root(), t = count(root), cur = this.trail[this.trail.length - 1];
		var mobile = this.box.classList.contains('atree-m');
		this.box.innerHTML =
			(mobile ? '' : '<aside class="at-side"><b class="at-topic">' + esc(root.l) + '</b>'
				+ (root.cats
					? '<p class="at-meta"><span><b>' + fa(t.cats) + '</b> دسته</span><span><b>' + fa(this.uniquePosts()) + '</b> مقاله</span></p>'
						+ '<p class="at-legend at-legend-c"><span>' + ICO.chev + 'دسته: باز می‌شود</span><span>' + ICO.doc + 'مقاله</span></p>'
						+ (root.u ? '<a class="at-all" href="' + esc(root.u) + '">همهٔ مقاله‌ها در آرشیو ' + ICO.chev + '</a>' : '')
					: '<p class="at-meta"><span><b>' + fa(t.all) + '</b> بخش</span><span><b>' + fa(t.linked) + '</b> با مقاله</span></p>'
						+ '<p class="at-legend"><span><i class="on"></i>مقاله دارد</span><span><i></i>به‌زودی</span></p>'
						+ (root.u ? '<a class="at-all" href="' + esc(root.u) + '">همهٔ مقاله‌های «' + esc(root.l) + '» ' + ICO.chev + '</a>' : ''))
				+ '</aside>')
			+ '<div class="at-main"><label class="at-find">' + ICO.find + '<input type="search" placeholder="جست‌وجو در «' + esc(root.l) + '»…" aria-label="جست‌وجو در ' + esc(root.l) + '" value="' + esc(this.q) + '" autocomplete="off"></label>'
			+ '<div class="at-body"></div></div>';
		this.renderList(dir, from);
		if (first && !mobile && matchMedia('(hover:hover)').matches) { var i = this.box.querySelector('.at-find input'); if (i) i.focus({ preventScroll: true }); }
	};
	Tree.prototype.uniquePosts = function () { var seen = {}; (function w(x) { (x.k || []).forEach(function (c) { if (c.a) seen[c.u] = 1; else w(c); }); })(this.root()); return Object.keys(seen).length; };
	Tree.prototype.renderList = function (dir, from) {
		var self = this, body = this.box.querySelector('.at-body'), root = this.root();
		if (!body) return;
		if (this.q.trim()) { body.innerHTML = this.results(); return; }
		var trailHtml = '<ol class="at-trail">' + (this.trail.length ? '<li><button type="button" class="at-crumb" data-up="0" style="--d:0">' + ICO.back + '<span>' + esc(root.l) + '</span></button></li>' : '')
			+ this.trail.map(function (n, i) {
				var last = i === self.trail.length - 1;
				return '<li><button type="button" class="at-crumb' + (last ? ' is-here' : '') + '" data-up="' + (i + 1) + '" style="--d:' + (i + 1) + '"' + (last ? ' aria-current="true" tabindex="-1"' : '') + '>' + (last ? '' : ICO.back) + '<span>' + esc(fa(n.l)) + '</span></button>'
					+ (last && n.u ? '<a class="at-here-link" href="' + esc(n.u) + '">صفحهٔ «' + esc(fa(n.l)) + '» ' + ICO.out + '</a>' : '') + '</li>';
			}).join('') + '</ol>';
		var list = this.level(), base = this.pathOf().join('.'), chips = isChipLevel(list);
		var items = list.map(function (n, i) {
			var path = (base ? base + '.' : '') + i, st = ' style="--i:' + Math.min(i, 18) + '"';
			if (n.k) {
				var c = count(n);
				if (root.cats) return '<li><button type="button" class="at-row is-branch" data-go="' + path + '"' + st + '><span class="at-l">' + esc(fa(n.l)) + (c.cats ? '<small>' + fa(c.cats) + ' زیرشاخه</small>' : '') + '</span><em class="at-n" title="' + fa(n.n || c.posts) + ' مقاله">' + fa(n.n || c.posts) + '</em>' + ICO.chev + '</button></li>';
				return '<li><button type="button" class="at-row is-branch" data-go="' + path + '"' + st + '><span class="at-l">' + esc(fa(n.l)) + '</span><em class="at-n" title="' + fa(c.linked) + ' مورد با مقاله">' + fa(c.all) + '</em>' + ICO.chev + '</button></li>';
			}
			if (n.a) return '<li><a class="at-row is-link is-post" href="' + esc(n.u) + '"' + st + '>' + ICO.doc + '<span class="at-l">' + esc(fa(n.l)) + '</span>' + ICO.out + '</a></li>';
			if (n.u) return '<li><a class="at-row is-link" href="' + esc(n.u) + '"' + st + '><span class="at-l">' + esc(fa(n.l)) + '</span>' + ICO.out + '</a></li>';
			return '<li><span class="at-row is-soon" aria-disabled="true"' + st + '><span class="at-l">' + esc(fa(n.l)) + '</span><em class="at-soon">به‌زودی</em></span></li>';
		}).join('');
		body.innerHTML = trailHtml + '<ul class="at-list' + (chips ? ' is-chips' : '') + (this.trail.length ? ' is-deep' : '') + '" data-dir="' + (dir > 0 ? 'in' : dir < 0 ? 'out' : '') + '" style="--depth:' + Math.min(this.trail.length, 4) + '">' + items + '</ul>';
		// FLIP: the row that was opened travels into its breadcrumb slot instead of vanishing
		if (from && !reduce) {
			var here = body.querySelector('.at-crumb.is-here');
			if (here && here.animate) {
				var to = here.getBoundingClientRect();
				here.animate([{ transform: 'translate(' + (from.left - to.left) + 'px,' + (from.top - to.top) + 'px)', opacity: 0.6 }, { transform: 'none', opacity: 1 }], { duration: 420, easing: 'cubic-bezier(.22,1,.36,1)' });
			}
		}
		var focusEl = dir > 0 ? body.querySelector('.at-list .at-row') : dir < 0 ? body.querySelector('.at-crumb.is-here, .at-list .at-row') : null;
		if (focusEl && document.activeElement && this.box.contains(document.activeElement)) focusEl.focus({ preventScroll: true });
		try { sessionStorage.setItem(this.src.key, JSON.stringify({ t: this.topic, p: this.pathOf() })); } catch (e) { /* private mode */ }
	};
	Tree.prototype.results = function () {
		var q = norm(this.q), out = [], topics = this.src.data.tree;
		topics.forEach(function (tp, ti) {
			(function walk(list, path, names) {
				list.forEach(function (n, i) {
					var p = path.concat(i), nm = names.concat(n.l);
					if (norm(n.l).indexOf(q) > -1) out.push({ n: n, p: p, names: nm, t: ti });
					if (n.k) walk(n.k, p, nm);
				});
			})(tp.k, [], [tp.l]);
		});
		var cur = this.topic;
		out.sort(function (a, b) { return (a.t !== cur) - (b.t !== cur) || (!!b.n.u - !!a.n.u); });
		if (!out.length) return '<p class="at-none">چیزی با «' + esc(this.q) + '» در فهرست نیست. <a href="' + esc(C.search + encodeURIComponent(this.q)) + '">جست‌وجو در متن مقاله‌ها ' + ICO.chev + '</a></p>';
		return '<p class="at-rcount">' + fa(out.length) + ' نتیجه</p><ul class="at-list at-results">' + out.slice(0, 60).map(function (r, i) {
			var crumb = '<small>' + r.names.slice(0, -1).map(function (x) { return esc(fa(x)); }).join(' › ') + '</small>', st = ' style="--i:' + Math.min(i, 18) + '"';
			if (r.n.k) return '<li><button type="button" class="at-row is-branch" data-topic="' + r.t + '" data-go="' + r.p.join('.') + '"' + st + '><span class="at-l">' + esc(fa(r.n.l)) + crumb + '</span>' + ICO.chev + '</button></li>';
			if (r.n.u) return '<li><a class="at-row is-link' + (r.n.a ? ' is-post' : '') + '" href="' + esc(r.n.u) + '"' + st + '>' + (r.n.a ? ICO.doc : '') + '<span class="at-l">' + esc(fa(r.n.l)) + crumb + '</span>' + ICO.out + '</a></li>';
			return '<li><span class="at-row is-soon"' + st + '><span class="at-l">' + esc(fa(r.n.l)) + crumb + '</span><em class="at-soon">به‌زودی</em></span></li>';
		}).join('') + '</ul>';
	};
	Tree.prototype.restore = function () {
		var self = this;
		try {
			var s = JSON.parse(sessionStorage.getItem(this.src.key) || 'null');
			if (s && this.src.data && this.src.data.tree[s.t]) { this.topic = s.t; var list = this.root().k; this.trail = []; s.p.forEach(function (i) { var n = list && list[i]; if (n && n.k) { self.trail.push(n); list = n.k; } }); }
		} catch (e) { /* ignore */ }
	};

	/* ---------- desktop: tabs inside the «دسته‌ها» panel ---------- */
	var mega = document.getElementById('navMega');
	if (mega) {
		var box = mega.querySelector('[data-atree]'), tabs = mega.querySelector('.nm-tabs'), cols = mega.querySelector('.nav-mega-cols'), foot = mega.querySelector('.nav-mega-foot');
		var cbox = mega.querySelector('[data-ctree]'), ctree = cbox && CATS ? new Tree(cbox, CATS) : null;
		// the categories drill-down replaces the old columns (they stay in the page for visitors without JavaScript)
		if (ctree) { cols.hidden = true; mega.classList.add('has-ctree'); }
		var openCats = function () { if (ctree && cbox.hidden !== false || ctree && !cbox.firstChild) ctree.open(0); };
		if (ctree) new MutationObserver(function () { if (!mega.hasAttribute('inert') && (!tabs || (tabs.querySelector('[data-nm-tab="cats"]') || {}).getAttribute('aria-selected') === 'true')) openCats(); }).observe(mega, { attributes: true, attributeFilter: ['inert'] });
		if (box && tabs) {
			var tree = new Tree(box), pill = tabs.querySelector('.nm-tabs-pill');
			var place = function () { var on = tabs.querySelector('[aria-selected="true"]'); if (on && pill) { pill.style.width = on.offsetWidth + 'px'; pill.style.transform = 'translateX(' + on.offsetLeft + 'px)'; }
					tabs.classList.toggle('is-overflow', tabs.scrollWidth > tabs.clientWidth + 2); // eight topics: the row scrolls sideways
				};
			tabs.addEventListener('click', function (e) {
				var b = e.target.closest('[data-nm-tab]'); if (!b) return;
				tabs.querySelectorAll('[data-nm-tab]').forEach(function (x) { x.setAttribute('aria-selected', String(x === b)); });
				var k = b.dataset.nmTab, isCats = k === 'cats';
				cols.hidden = !isCats || !!ctree; if (foot) foot.hidden = !isCats; box.hidden = isCats;
				if (ctree) { cbox.hidden = !isCats; if (isCats) openCats(); }
				mega.classList.toggle('is-tree', !isCats);
				if (!isCats) tree.open(Number(k));
				place();
				b.scrollIntoView({ block: 'nearest', inline: 'nearest', behavior: 'smooth' });
			});
			// warm the data when the panel is first approached, so a tab click shows the tree at once
			var warm = function () { load().catch(function () {}); if (CATS) CATS.load().catch(function () {}); };
			var cats = document.getElementById('navCats');
			if (cats) { cats.addEventListener('pointerenter', warm, { once: true }); cats.addEventListener('focus', warm, { once: true }); }
			new MutationObserver(place).observe(mega, { attributes: true, attributeFilter: ['inert'] });
			window.addEventListener('resize', place);
			if (document.fonts && document.fonts.ready) document.fonts.ready.then(place);
		}
	}

	/* ---------- phones: the categories drill-down in the mobile menu (replaces the folding lists) ---------- */
	var mmc = document.querySelector('.mm-cats [data-ctree]');
	if (mmc && CATS) {
		var mct = new Tree(mmc, CATS), mcw = mmc.parentNode;
		mcw.classList.add('has-ctree');
		[].forEach.call(mcw.children, function (el) { if (el !== mmc && !el.classList.contains('mm-cats-title')) el.hidden = true; });
		var mopen = function () { if (!mmc.firstChild) mct.open(0); };
		var mt = document.getElementById('menuToggle');
		if (mt) mt.addEventListener('click', mopen);
	}

	/* ---------- phones: the same tree in the mobile menu ---------- */
	var mm = document.querySelector('.mm-tree');
	if (mm) {
		var mbox = mm.querySelector('[data-atree]'), mtree = new Tree(mbox), mtabs = mm.querySelector('.mm-tree-tabs');
		mtabs.addEventListener('click', function (e) {
			var b = e.target.closest('[data-mm-tab]'); if (!b) return;
			var on = b.getAttribute('aria-selected') === 'true';
			mtabs.querySelectorAll('[data-mm-tab]').forEach(function (x) { x.setAttribute('aria-selected', String(!on && x === b)); });
			if (on) { mbox.hidden = true; return; }
			mtree.open(Number(b.dataset.mmTab));
		});
	}
})();
