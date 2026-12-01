/* Takht Jamshid Gold — behaviour of the static site, on server-rendered WordPress pages.
   Everything degrades: without JS, links and the search form still work. */
(function () {
	'use strict';
	var $ = function (s, r) { return (r || document).querySelector(s); };
	var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
	var faNum = function (n) { return Number(n || 0).toLocaleString('fa-IR'); };
	var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
	var debounce = function (fn, ms) { var t; return function () { var a = arguments; clearTimeout(t); t = setTimeout(function () { fn.apply(null, a); }, ms); }; };
	var TG = window.TG || {};
	var lockScroll = function (on) { document.body.style.overflow = on ? 'hidden' : ''; };
	var blurInside = function (el) { var a = document.activeElement; if (a && el.contains(a) && a.blur) a.blur(); };

	/* ---------- reveals ---------- */
	var io = 'IntersectionObserver' in window ? new IntersectionObserver(function (entries) {
		entries.forEach(function (e) { if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); } });
	}, { threshold: 0.12, rootMargin: '0px 0px -8% 0px' }) : null;
	function observeReveals(root) {
		$$('.reveal:not(.in)', root).forEach(function (el) { if (io) io.observe(el); else el.classList.add('in'); });
	}
	observeReveals(document);

	/* ---------- count-up (hero stats) ---------- */
	var counters = $$('[data-count]');
	if (counters.length && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
		counters.forEach(function (el) {
			var target = +el.dataset.count, t0 = performance.now();
			var step = function (now) {
				var p = Math.min(1, (now - t0) / 900);
				el.textContent = faNum(Math.round(target * (1 - Math.pow(1 - p, 3))));
				if (p < 1) requestAnimationFrame(step);
			};
			requestAnimationFrame(step);
		});
	}

	/* ---------- nav state / to-top ---------- */
	var nav = $('#nav'), toTop = $('#toTop');
	var onScroll = function () {
		nav.classList.toggle('scrolled', window.scrollY > 24);
		toTop.classList.toggle('show', window.scrollY > 700);
	};
	window.addEventListener('scroll', onScroll, { passive: true }); onScroll();
	toTop.addEventListener('click', function () { window.scrollTo({ top: 0, behavior: 'smooth' }); });

	/* ---------- mobile menu ---------- */
	var mm = $('#mobileMenu'), mmBtn = $('#menuToggle');
	function setMenu(open) {
		if (!open) blurInside(mm);
		mm.classList.toggle('open', open); mm.inert = !open;
		mm.setAttribute('aria-hidden', String(!open)); mmBtn.setAttribute('aria-expanded', String(open));
		lockScroll(open);
	}
	mmBtn.addEventListener('click', function () { setMenu(!mm.classList.contains('open')); });
	var mq = window.matchMedia('(min-width:901px)');
	(mq.addEventListener ? mq.addEventListener.bind(mq, 'change') : mq.addListener.bind(mq))(function () { if (mq.matches) setMenu(false); });

	/* ---------- «دسته‌ها» menu: opens on hover or click, closes on Esc / outside / leaving ---------- */
	var catsBtn = $('#navCats'), mega = $('#navMega'), megaT;
	function setMega(open) {
		clearTimeout(megaT);
		if (!mega || nav.classList.contains('mega-open') === open) return;
		if (!open && mega.contains(document.activeElement)) catsBtn.focus();
		nav.classList.toggle('mega-open', open); mega.inert = !open; catsBtn.setAttribute('aria-expanded', String(open));
	}
	if (catsBtn && mega) {
		var later = function (open, ms) { clearTimeout(megaT); megaT = setTimeout(function () { setMega(open); }, ms); };
		catsBtn.addEventListener('click', function (e) { e.preventDefault(); setMega(!nav.classList.contains('mega-open')); });
		catsBtn.addEventListener('keydown', function (e) { if (e.key === ' ' || e.key === 'ArrowDown') { e.preventDefault(); setMega(true); var f = $('a', mega); if (f) f.focus(); } });
		if (window.matchMedia('(hover:hover) and (pointer:fine)').matches) {
			[catsBtn, mega].forEach(function (el) {
				el.addEventListener('mouseenter', function () { later(true, 90); });
				el.addEventListener('mouseleave', function () { later(false, 260); });
			});
		}
		document.addEventListener('click', function (e) { if (!mega.contains(e.target) && !catsBtn.contains(e.target)) setMega(false); });
		nav.addEventListener('focusout', function (e) { if (e.relatedTarget && !mega.contains(e.relatedTarget) && e.relatedTarget !== catsBtn) setMega(false); });
	}

	/* ---------- search palette ----------
	   Structure and behaviour ported from the 21st.dev "Command Palette" component (vovalopuh13): grouped
	   results, fuzzy matching with the matched letters marked, a preview pane that tilts with the cursor,
	   Arrow / Home / End / Enter / Esc, combobox + listbox semantics. Pages and categories are matched in
	   the browser; articles come from the REST endpoint. */
	var so = $('#searchOverlay'), si = $('#searchInput'), sMeta = $('#searchMeta'), sBox = $('#searchResults'), sPrev = $('#searchPreview'), sPanel = $('.search-panel', so);
	var NAV = TG.nav || [], rows = [], posts = [], postsTotal = 0, sel = -1, req = 0, lastQ = '';
	var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	var norm = function (t) { return String(t || '').toLowerCase().replace(/ي/g, 'ی').replace(/ك/g, 'ک').replace(/[‌‍ً-ْ]/g, ''); };
	/** Subsequence match on normalised text: matched indexes of `text` and a score (lower is better), or null. */
	function fuzzy(text, q) {
		q = norm(q).replace(/\s+/g, '');
		if (!q) return { idx: [], score: 0 };
		var map = [], s = '';
		for (var i = 0; i < text.length; i++) { var c = norm(text[i]); if (c && c !== ' ') { s += c; map.push(i); } }
		var at = s.indexOf(q);
		if (at >= 0) return { idx: q.split('').map(function (_, k) { return map[at + k]; }), score: at * 0.5 };
		var idx = [], j = 0;
		for (var k = 0; k < s.length && j < q.length; k++) if (s[k] === q[j]) { idx.push(map[k]); j++; }
		return j === q.length ? { idx: idx, score: 20 + idx[idx.length - 1] - idx[0] } : null;
	}
	/** The title with matched letters marked; neighbouring letters share one <mark> so Persian joins survive. */
	function lit(text, idx) {
		if (!idx.length) return esc(text);
		var on = {}, out = '', open = false;
		idx.forEach(function (i) { on[i] = 1; });
		for (var i = 0; i < text.length; i++) {
			if (on[i] && !open) { out += '<mark>'; open = true; } else if (!on[i] && open) { out += '</mark>'; open = false; }
			out += esc(text[i]);
		}
		return out + (open ? '</mark>' : '');
	}
	function markWords(title, q) {
		var out = esc(title);
		q.split(/\s+/).filter(function (t) { return t.length > 1; }).forEach(function (t) {
			out = out.replace(new RegExp('(' + esc(t).replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + ')', 'gi'), '<mark>$1</mark>');
		});
		return out;
	}
	var cup = '<svg viewBox="0 0 32 32" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M10 7h12v3a6 6 0 0 1-12 0V7Z"/><path d="M10 8H7v2a3 3 0 0 0 3 3M22 8h3v2a3 3 0 0 1-3 3M16 16v4M12 24h8l-1-3h-6l-1 3Z"/></svg>';
	var goIcon = '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 6l-6 6 6 6"/></svg>';
	function navMatches(q) {
		if (!q) return NAV.map(function (n) { return { type: 'nav', group: n.g, title: n.t, sub: n.s, link: n.u, html: esc(n.t) }; });
		return NAV.map(function (n) {
			var a = fuzzy(n.t, q), b = a ? null : fuzzy((n.s || '') + ' ' + n.g, q);
			return a || b ? { type: 'nav', group: 'برو به', title: n.t, sub: n.s, link: n.u, html: lit(n.t, a ? a.idx : []), score: a ? a.score : 60 + b.score } : null;
		}).filter(Boolean).sort(function (x, y) { return x.score - y.score; }).slice(0, 5);
	}
	function renderPalette() {
		var q = lastQ, groups = [];
		rows = navMatches(q).concat(posts.map(function (it) { return { type: 'post', group: 'مقاله‌ها', title: it.title, sub: it.cat + (it.date ? ' · ' + it.date : ''), link: it.link, thumb: it.thumb, html: markWords(it.title, q) }; }));
		rows.forEach(function (r, i) {
			r.i = i;
			var g = groups.filter(function (x) { return x.name === r.group; })[0];
			if (!g) { g = { name: r.group, rows: [] }; groups.push(g); }
			g.rows.push(r);
		});
		sel = rows.length ? Math.min(Math.max(sel, 0), rows.length - 1) : -1;
		sBox.innerHTML = groups.map(function (g, gi) {
			return '<div class="search-group" role="group" aria-labelledby="sg' + gi + '"><div class="search-group-name" id="sg' + gi + '">' + esc(g.name) + '</div>' + g.rows.map(function (r) {
				return '<a class="search-item' + (r.type === 'nav' ? ' is-nav' : '') + (r.i === sel ? ' sel' : '') + '" id="so' + r.i + '" role="option" aria-selected="' + (r.i === sel) + '" data-i="' + r.i + '" href="' + esc(r.link) + '">' +
					(r.type === 'nav' ? '<div class="si-noimg si-go">' + goIcon + '</div>' : (r.thumb ? '<img src="' + esc(r.thumb) + '" alt="" loading="lazy">' : '<div class="si-noimg">' + cup + '</div>')) +
					'<div><b>' + r.html + '</b><small>' + esc(r.sub || '') + '</small></div></a>';
			}).join('') + '</div>';
		}).join('') + (q && postsTotal > posts.length ? '<a class="search-all" href="' + esc(TG.searchUrl) + '?s=' + encodeURIComponent(q) + '">همهٔ ' + faNum(postsTotal) + ' نتیجه ←</a>' : '');
		if (skOn) sBox.insertAdjacentHTML('beforeend', skRows());
		paintSel(false);
	}
	function paintSel(scroll) {
		$$('.search-item', sBox).forEach(function (el) { var on = +el.dataset.i === sel; el.classList.toggle('sel', on); el.setAttribute('aria-selected', String(on)); if (on && scroll) el.scrollIntoView({ block: 'nearest' }); });
		if (sel >= 0) si.setAttribute('aria-activedescendant', 'so' + sel); else si.removeAttribute('aria-activedescendant');
		var r = rows[sel];
		if (sPrev) sPrev.innerHTML = r ? '<div class="sp-card">' + (r.thumb ? '<img src="' + esc(r.thumb) + '" alt="">' : '<div class="sp-noimg">' + cup + '</div>') + '<span class="sp-kind">' + esc(r.group) + '</span><b>' + esc(r.title) + '</b><small>' + esc(r.sub || '') + '</small><span class="sp-hint">Enter برای باز کردن</span></div>' : '';
	}
	function setSel(i, scroll) { if (!rows.length) return; sel = (i + rows.length) % rows.length; paintSel(scroll); }
	/* skeleton (2026-12-01, assets/css/skel.css): result-shaped rows when the search takes more than 120 ms, kept at
	   least 380 ms, then the results fade in */
	var skOn = false, skAt = 0, skT = 0, pending = false, postsQ = '';
	var SKW = [[78, 46], [64, 38], [86, 52], [70, 30]];
	function skRows() {
		return '<div class="search-group sk-group" aria-hidden="true"><div class="search-group-name">مقاله‌ها</div>' + SKW.map(function (w) {
			return '<div class="search-item sk-row"><i class="sk sk-th"></i><div><i class="sk" style="width:' + w[0] + '%"></i><i class="sk sk-s" style="width:' + w[1] + '%"></i></div></div>';
		}).join('') + '</div>';
	}
	function skStop() { clearTimeout(skT); pending = false; skOn = false; }
	var fetchPosts = debounce(function (q) {
		var mine = ++req;
		fetch(TG.search + (TG.search.indexOf('?') < 0 ? '?' : '&') + 'q=' + encodeURIComponent(q))
			.then(function (r) { return r.json(); })
			.then(function (d) {
				if (mine !== req) return;
				var rest = skOn ? Math.max(0, 380 - (performance.now() - skAt)) : 0, was = skOn;
				setTimeout(function () {
					if (mine !== req) return;
					skStop();
					// titles arrive with HTML entities («&#8211;»): decode once, they are escaped again when drawn (2026-11-26)
					var dec = document.createElement('textarea');
					var un = function (s) { dec.innerHTML = s || ''; return dec.value; };
					posts = (d.items || []).map(function (it) { return Object.assign({}, it, { title: un(it.title), cat: un(it.cat) }); });
					postsTotal = d.total || 0; postsQ = q; renderPalette();
					if (was) { sBox.classList.add('sk-fresh'); setTimeout(function () { sBox.classList.remove('sk-fresh'); }, 450); }
					sMeta.textContent = rows.length ? faNum(postsTotal) + ' مقاله برای «' + q + '»' : 'نتیجه‌ای برای «' + q + '» یافت نشد';
				}, rest);
			})
			.catch(function () { if (mine === req) { skStop(); renderPalette(); sMeta.textContent = 'جستجو ممکن نشد؛ Enter را بزنید تا صفحهٔ نتایج باز شود'; } });
	}, 180);
	function runSearch(q) {
		lastQ = q = q.trim(); so.classList.toggle('has-q', !!q); sel = 0;
		if (!q) { req++; skStop(); posts = []; postsTotal = 0; renderPalette(); sMeta.textContent = 'نام بازیکن، تیم یا سال را تایپ کنید'; return; }
		pending = true;
		if (q !== postsQ) { posts = []; postsTotal = 0; } // the old query's articles leave; the skeleton takes their place
		if (!skOn) { clearTimeout(skT); skT = setTimeout(function () { if (pending) { skOn = true; skAt = performance.now(); renderPalette(); } }, 120); }
		renderPalette(); sMeta.textContent = 'در حال جستجو…'; fetchPosts(q);
	}
	function openSearch() { if (so.classList.contains('open')) return; so.inert = false; so.classList.add('open'); so.setAttribute('aria-hidden', 'false'); si.setAttribute('aria-expanded', 'true'); lockScroll(true); if (!rows.length) runSearch(si.value); si.focus(); setTimeout(function () { si.focus(); }, 60); }
	function closeSearch() { blurInside(so); so.inert = true; so.classList.remove('open'); so.setAttribute('aria-hidden', 'true'); si.setAttribute('aria-expanded', 'false'); lockScroll(false); }
	$('#searchBtn').addEventListener('click', function (e) { e.preventDefault(); openSearch(); });
	$$('[data-open-search]').forEach(function (a) { a.addEventListener('click', function (e) { e.preventDefault(); openSearch(); }); });
	$('#mmSearch').addEventListener('click', function () { setMenu(false); openSearch(); });
	$('#searchClose').addEventListener('click', closeSearch);
	so.addEventListener('click', function (e) { if (e.target === so) closeSearch(); });
	sBox.addEventListener('mousemove', function (e) { var it = e.target.closest('.search-item'); if (it && +it.dataset.i !== sel) setSel(+it.dataset.i, false); });
	si.addEventListener('input', function () { runSearch(si.value); });
	si.addEventListener('keydown', function (e) {
		if (e.key === 'ArrowDown') { e.preventDefault(); setSel(sel + 1, true); }
		else if (e.key === 'ArrowUp') { e.preventDefault(); setSel(sel - 1, true); }
		else if (e.key === 'Home' && rows.length && !si.value) { e.preventDefault(); setSel(0, true); }
		else if (e.key === 'End' && rows.length && !si.value) { e.preventDefault(); setSel(rows.length - 1, true); }
		else if (e.key === 'PageDown') { e.preventDefault(); setSel(Math.min(rows.length - 1, sel + 5), true); }
		else if (e.key === 'PageUp') { e.preventDefault(); setSel(Math.max(0, sel - 5), true); }
		else if (e.key === 'Enter' && rows[sel]) { e.preventDefault(); location.href = rows[sel].link; }
		else if (e.key === 'Escape') closeSearch();
	});
	// light that follows the cursor, and a slight tilt on the preview card
	if (sPanel && !reduceMotion && window.matchMedia('(pointer:fine)').matches) {
		sPanel.addEventListener('mousemove', function (e) {
			var r = sPanel.getBoundingClientRect(), x = (e.clientX - r.left) / r.width, y = (e.clientY - r.top) / r.height;
			sPanel.style.setProperty('--mx', (x * 100).toFixed(1) + '%'); sPanel.style.setProperty('--my', (y * 100).toFixed(1) + '%');
			sPanel.style.setProperty('--ry', ((x - 0.5) * 10).toFixed(2) + 'deg'); sPanel.style.setProperty('--rx', ((0.5 - y) * 8).toFixed(2) + 'deg');
		});
	}

	/* ---------- lightbox ---------- */
	var lb = $('#lightbox'), lbImg = $('#lbImg'), lbCap = $('#lbCap'), lbCount = $('#lbCount');
	var lbList = [], lbI = 0;
	function renderLb() {
		var it = lbList[lbI]; if (!it) return;
		lbImg.src = it.src; lbImg.alt = it.cap || '';
		var html = esc(it.cap || '');
		if (it.link) html += (html ? ' · ' : '') + '<a href="' + esc(it.link) + '">مشاهدهٔ مقاله ←</a>';
		lbCap.innerHTML = html || 'بدون توضیح';
		lbCount.textContent = faNum(lbI + 1) + ' / ' + faNum(lbList.length);
	}
	// The photo grows out of the tile that was clicked (shared-element zoom, after the 21st.dev "Masonry Lightbox").
	function zoomFrom(el) {
		if (!el || reduceMotion || !lbImg.animate) return;
		var from = el.getBoundingClientRect();
		var go = function () {
			var to = lbImg.getBoundingClientRect(); if (!to.width || !from.width) return;
			lbImg.animate([
				{ transform: 'translate(' + (from.left + from.width / 2 - to.left - to.width / 2) + 'px,' + (from.top + from.height / 2 - to.top - to.height / 2) + 'px) scale(' + (from.width / to.width) + ',' + (from.height / to.height) + ')', borderRadius: '12px', opacity: 0.6 },
				{ transform: 'none', opacity: 1 }
			], { duration: 460, easing: 'cubic-bezier(.2,.9,.25,1.08)' });
		};
		if (lbImg.complete && lbImg.naturalWidth) go(); else lbImg.addEventListener('load', go, { once: true });
	}
	function openLb(list, i, fromEl) {
		if (!list.length) return;
		lbList = list; lbI = Math.max(0, i); renderLb();
		lb.inert = false; lb.classList.add('open'); lb.setAttribute('aria-hidden', 'false'); lockScroll(true);
		zoomFrom(fromEl);
		$('#lbClose').focus();
	}
	function closeLb() { blurInside(lb); lb.inert = true; lb.classList.remove('open'); lb.setAttribute('aria-hidden', 'true'); lockScroll(false); }
	var lbMove = function (d) { lbI = (lbI + d + lbList.length) % lbList.length; renderLb(); };
	$('#lbClose').addEventListener('click', closeLb);
	$('#lbPrev').addEventListener('click', function () { lbMove(-1); });
	$('#lbNext').addEventListener('click', function () { lbMove(1); });
	lb.addEventListener('click', function (e) { if (e.target === lb) closeLb(); });

	// photo walls (home + gallery page)
	// tiles in reading order (the gallery wall stacks them in columns, so DOM order is not reading order)
	function wallFigs(wall) {
		return $$('figure', wall).sort(function (a, b) { return (Number(a.dataset.i) || 0) - (Number(b.dataset.i) || 0); });
	}
	function wallList(wall) {
		return wallFigs(wall).map(function (f) { return { src: f.dataset.src, cap: f.dataset.cap, link: f.dataset.link }; });
	}
	$$('[data-lightbox-wall]').forEach(function (wall) {
		wall.addEventListener('click', function (e) {
			var f = e.target.closest('figure'); if (!f) return;
			openLb(wallList(wall), wallFigs(wall).indexOf(f), f);
		});
	});

	// article body photos (+ hero)
	var body = $('#artBody');
	if (body) {
		var hero = $('[data-hero] img');
		var imgs = (hero ? [hero] : []).concat($$('img', body)).filter(function (im) { return im.getAttribute('src'); });
		var list = imgs.map(function (im) { return { src: im.currentSrc || im.src, cap: im.getAttribute('alt') || im.getAttribute('title') || '' }; });
		imgs.forEach(function (im, i) {
			if (im.closest('a') && !/\.(jpe?g|png|gif|webp)(\?|$)/i.test(im.closest('a').getAttribute('href') || '')) return; // real links stay links
			im.tabIndex = 0; im.setAttribute('role', 'button');
			var open = function (e) { e.preventDefault(); openLb(list, i, im); };
			(im.closest('a') || im).addEventListener('click', open);
			im.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') open(e); });
		});
		// hide images whose file was already missing on the old site
		$$('img', body).forEach(function (im) { im.addEventListener('error', function () { im.style.display = 'none'; }); });
	}

	/* ---------- gallery page: search, captions-only, show more ---------- */
	/* 2026-11-17: the wall used CSS columns, which re-deal EVERY photo into new columns whenever photos are added,
	   so «نمایش بیشتر» made the whole wall jump. Now the wall is a row of column boxes: each new photo goes to the
	   shortest column and existing photos never move. Each photo shows a shimmering placeholder until it has loaded,
	   then fades in; the button shows a spinner and cannot load the same page twice. */
	var gWall = $('#galWall');
	if (gWall && TG.gallery) {
		var gState = { q: '', cap: false, page: 1, busy: false, seq: 0 };
		var maximize = '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 3H5a2 2 0 0 0-2 2v3M16 3h3a2 2 0 0 1 2 2v3M8 21H5a2 2 0 0 1-2-2v-3M16 21h3a2 2 0 0 0 2-2v-3"/></svg>';
		var cols = [], ncols = 0, nextI = 0;
		var colCount = function () { var w = window.innerWidth; return w <= 900 ? 2 : w <= 1100 ? 4 : 5; };
		var makeFig = function (g, i) {
			var f = document.createElement('figure');
			f.dataset.i = i; f.dataset.src = g.src; f.dataset.cap = g.cap; f.dataset.link = g.link;
			f.innerHTML = '<img src="' + esc(g.thumb || g.src) + '" alt="' + esc(g.cap) + '" loading="lazy" decoding="async"><span class="zoom">' + maximize + '</span>' + (g.cap ? '<figcaption>' + esc(g.cap) + '</figcaption>' : '');
			return f;
		};
		// placeholder until the picture arrives, then a soft fade-in
		var prep = function (f) {
			var im = f.querySelector('img'); if (!im || f.dataset.prep) return; f.dataset.prep = '1';
			if (im.complete && im.naturalWidth) return;
			f.classList.add('is-loading');
			im.addEventListener('load', function () { f.classList.remove('is-loading'); f.classList.add('is-loaded'); }, { once: true });
			im.addEventListener('error', function () { f.remove(); }, { once: true });
		};
		var shortest = function () {
			var best = cols[0];
			for (var k = 1; k < cols.length; k++) if (cols[k].offsetHeight < best.offsetHeight - 2) best = cols[k];
			return best;
		};
		var place = function (f) { prep(f); shortest().appendChild(f); };
		var layout = function (force) {
			var n = colCount(); if (n === ncols && !force) return;
			var all = wallFigs(gWall), empty = $('.empty', gWall);
			gWall.innerHTML = ''; cols = []; ncols = n;
			gWall.classList.add('is-masonry');
			for (var k = 0; k < n; k++) { var c = document.createElement('div'); c.className = 'pw-col'; gWall.appendChild(c); cols.push(c); }
			all.forEach(place);
			if (empty && !all.length) gWall.appendChild(empty);
		};
		nextI = gWall.querySelectorAll('figure').length;
		layout(true);
		window.addEventListener('resize', debounce(function () { layout(false); }, 200));

		var moreBox = $('#galMore');
		var setMore = function (more, busy) {
			moreBox.innerHTML = more ? '<button class="btn btn-ghost gal-more' + (busy ? ' is-busy' : '') + '" id="galLoad"' + (busy ? ' disabled aria-busy="true"' : '') + '><span class="gal-spin" aria-hidden="true"></span><span>' + (busy ? 'در حال آوردن عکس‌های بیشتر…' : 'نمایش بیشتر') + '</span></button>' : '';
		};
		var load = function (append) {
			if (append && gState.busy) return;
			var mine = ++gState.seq;
			gState.busy = true;
			if (append) setMore(true, true); else gWall.classList.add('is-refreshing');
			var u = TG.gallery + (TG.gallery.indexOf('?') < 0 ? '?' : '&') + 'page=' + gState.page + '&q=' + encodeURIComponent(gState.q) + (gState.cap ? '&cap=1' : '');
			fetch(u).then(function (r) { return r.json(); }).then(function (d) {
				if (mine !== gState.seq) return; // a newer search replaced this one
				if (!append) { cols.forEach(function (c) { c.innerHTML = ''; }); nextI = 0; var old = $('.empty', gWall); if (old) old.remove(); }
				d.items.forEach(function (g) { place(makeFig(g, nextI++)); });
				if (!append && !d.items.length) gWall.insertAdjacentHTML('beforeend', '<div class="empty"><h3>عکسی یافت نشد</h3><p>عبارت دیگری را جستجو کنید.</p></div>');
				$('#galCount').innerHTML = '<b>' + faNum(d.total) + '</b> عکس';
				setMore(d.more, false);
			}).catch(function () {
				if (append) { gState.page--; setMore(true, false); }
			}).then(function () {
				if (mine === gState.seq) { gState.busy = false; gWall.classList.remove('is-refreshing'); }
			});
		};
		moreBox.addEventListener('click', function (e) { var b = e.target.closest('#galLoad'); if (b && !gState.busy) { gState.page++; load(true); } });
		$('#galQ').addEventListener('input', debounce(function (e) { gState.q = e.target.value; gState.page = 1; load(false); }, 250));
		$('#galCap').addEventListener('click', function (e) { gState.cap = !gState.cap; e.target.classList.toggle('active', gState.cap); e.target.setAttribute('aria-pressed', String(gState.cap)); gState.page = 1; load(false); });
		if (moreBox.querySelector('#galLoad')) setMore(true, false);
	}

	/* ---------- archive toolbar: sort select submits its form ---------- */
	$$('[data-autosubmit]').forEach(function (s) { s.addEventListener('change', function () { s.form.submit(); }); });

	/* ---------- keyboard ---------- */
	document.addEventListener('keydown', function (e) {
		if (lb.classList.contains('open')) {
			if (e.key === 'Escape') closeLb();
			else if (e.key === 'ArrowLeft') lbMove(1);
			else if (e.key === 'ArrowRight') lbMove(-1);
		} else if ((e.key === 'k' || e.key === 'K' || e.key === 'ن') && (e.ctrlKey || e.metaKey) && !e.altKey) {
			e.preventDefault(); if (so.classList.contains('open')) closeSearch(); else { setMenu(false); openSearch(); }
		} else if (e.key === '/' && !/input|textarea|select/i.test(document.activeElement.tagName)) {
			e.preventDefault(); openSearch();
		} else if (e.key === 'Escape') { closeSearch(); setMenu(false); setMega(false); }
	});

	/* broken images in cards / plates fade out instead of showing a broken icon */
	document.addEventListener('error', function (e) {
		var t = e.target;
		if (t.tagName === 'IMG' && t.closest('.card-thumb,.search-item,.legend-card,.season-card,.plate,.photo-wall')) t.style.opacity = '0';
	}, true);
})();

/* Phones (2026-11-26): the category chips are one sliding row; bring the active chip into view without moving the page */
(function () {
	var row = document.querySelector('.toolbar .filter-chips'), on = row && row.querySelector('.chip.active');
	if (!row || !on || row.scrollWidth <= row.clientWidth) return;
	var a = on.getBoundingClientRect(), c = row.getBoundingClientRect();
	row.scrollLeft += (a.left + a.width / 2) - (c.left + c.width / 2);
})();
