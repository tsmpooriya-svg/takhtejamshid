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

	/* ---------- search overlay (live results from the REST endpoint) ---------- */
	var so = $('#searchOverlay'), si = $('#searchInput'), sMeta = $('#searchMeta'), sBox = $('#searchResults');
	var items = [], sel = -1, req = 0;
	function openSearch() { so.inert = false; so.classList.add('open'); so.setAttribute('aria-hidden', 'false'); lockScroll(true); si.focus(); setTimeout(function () { si.focus(); }, 60); }
	function closeSearch() { blurInside(so); so.inert = true; so.classList.remove('open'); so.setAttribute('aria-hidden', 'true'); lockScroll(false); }
	function mark(title, q) {
		var out = esc(title);
		q.split(/\s+/).filter(function (t) { return t.length > 1; }).forEach(function (t) {
			out = out.replace(new RegExp('(' + esc(t).replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + ')', 'gi'), '<mark>$1</mark>');
		});
		return out;
	}
	var cup = '<svg viewBox="0 0 32 32" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M10 7h12v3a6 6 0 0 1-12 0V7Z"/><path d="M10 8H7v2a3 3 0 0 0 3 3M22 8h3v2a3 3 0 0 1-3 3M16 16v4M12 24h8l-1-3h-6l-1 3Z"/></svg>';
	var runSearch = debounce(function (q) {
		q = q.trim();
		if (!q) { sMeta.textContent = 'برای جستجو تایپ کنید'; sBox.innerHTML = ''; items = []; return; }
		var mine = ++req;
		sMeta.textContent = 'در حال جستجو…';
		fetch(TG.search + (TG.search.indexOf('?') < 0 ? '?' : '&') + 'q=' + encodeURIComponent(q))
			.then(function (r) { return r.json(); })
			.then(function (d) {
				if (mine !== req) return;
				items = d.items || []; sel = items.length ? 0 : -1;
				sMeta.textContent = items.length ? faNum(d.total) + ' نتیجه برای «' + q + '»' : 'نتیجه‌ای برای «' + q + '» یافت نشد';
				sBox.innerHTML = items.map(function (it, i) {
					return '<a class="search-item' + (i === sel ? ' sel' : '') + '" href="' + esc(it.link) + '">' +
						(it.thumb ? '<img src="' + esc(it.thumb) + '" alt="" loading="lazy">' : '<div class="si-noimg">' + cup + '</div>') +
						'<div><b>' + mark(it.title, q) + '</b><small>' + esc(it.cat) + (it.date ? ' · ' + esc(it.date) : '') + '</small></div></a>';
				}).join('') + (d.total > items.length ? '<a class="search-all" href="' + esc(TG.searchUrl) + '?s=' + encodeURIComponent(q) + '">همهٔ ' + faNum(d.total) + ' نتیجه ←</a>' : '');
			})
			.catch(function () { if (mine === req) sMeta.textContent = 'جستجو ممکن نشد؛ Enter را بزنید تا صفحهٔ نتایج باز شود'; });
	}, 180);
	function moveSel(d) {
		if (!items.length) return;
		sel = (sel + d + items.length) % items.length;
		$$('.search-item', sBox).forEach(function (el, i) { el.classList.toggle('sel', i === sel); });
		var cur = $$('.search-item', sBox)[sel]; if (cur) cur.scrollIntoView({ block: 'nearest' });
	}
	$('#searchBtn').addEventListener('click', function (e) { e.preventDefault(); openSearch(); });
	$$('[data-open-search]').forEach(function (a) { a.addEventListener('click', function (e) { e.preventDefault(); openSearch(); }); });
	$('#mmSearch').addEventListener('click', function () { setMenu(false); openSearch(); });
	$('#searchClose').addEventListener('click', closeSearch);
	so.addEventListener('click', function (e) { if (e.target === so) closeSearch(); });
	si.addEventListener('input', function () { runSearch(si.value); });
	si.addEventListener('keydown', function (e) {
		if (e.key === 'ArrowDown') { e.preventDefault(); moveSel(1); }
		else if (e.key === 'ArrowUp') { e.preventDefault(); moveSel(-1); }
		else if (e.key === 'Enter' && items[sel]) { e.preventDefault(); location.href = items[sel].link; }
		else if (e.key === 'Escape') closeSearch();
	});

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
	function openLb(list, i) {
		if (!list.length) return;
		lbList = list; lbI = Math.max(0, i); renderLb();
		lb.inert = false; lb.classList.add('open'); lb.setAttribute('aria-hidden', 'false'); lockScroll(true);
		$('#lbClose').focus();
	}
	function closeLb() { blurInside(lb); lb.inert = true; lb.classList.remove('open'); lb.setAttribute('aria-hidden', 'true'); lockScroll(false); }
	var lbMove = function (d) { lbI = (lbI + d + lbList.length) % lbList.length; renderLb(); };
	$('#lbClose').addEventListener('click', closeLb);
	$('#lbPrev').addEventListener('click', function () { lbMove(-1); });
	$('#lbNext').addEventListener('click', function () { lbMove(1); });
	lb.addEventListener('click', function (e) { if (e.target === lb) closeLb(); });

	// photo walls (home + gallery page)
	function wallList(wall) {
		return $$('figure', wall).map(function (f) { return { src: f.dataset.src, cap: f.dataset.cap, link: f.dataset.link }; });
	}
	$$('[data-lightbox-wall]').forEach(function (wall) {
		wall.addEventListener('click', function (e) {
			var f = e.target.closest('figure'); if (!f) return;
			var figs = $$('figure', wall);
			openLb(wallList(wall), figs.indexOf(f));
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
			var open = function (e) { e.preventDefault(); openLb(list, i); };
			(im.closest('a') || im).addEventListener('click', open);
			im.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') open(e); });
		});
		// hide images whose file was already missing on the old site
		$$('img', body).forEach(function (im) { im.addEventListener('error', function () { im.style.display = 'none'; }); });
	}

	/* ---------- gallery page: search, captions-only, show more ---------- */
	var gWall = $('#galWall');
	if (gWall && TG.gallery) {
		var gState = { q: '', cap: false, page: 1 };
		var maximize = '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 3H5a2 2 0 0 0-2 2v3M16 3h3a2 2 0 0 1 2 2v3M8 21H5a2 2 0 0 1-2-2v-3M16 21h3a2 2 0 0 0 2-2v-3"/></svg>';
		var fig = function (g) {
			return '<figure data-src="' + esc(g.src) + '" data-cap="' + esc(g.cap) + '" data-link="' + esc(g.link) + '"><img src="' + esc(g.src) + '" alt="' + esc(g.cap) + '" loading="lazy"><span class="zoom">' + maximize + '</span>' + (g.cap ? '<figcaption>' + esc(g.cap) + '</figcaption>' : '') + '</figure>';
		};
		var load = function (append) {
			var u = TG.gallery + (TG.gallery.indexOf('?') < 0 ? '?' : '&') + 'page=' + gState.page + '&q=' + encodeURIComponent(gState.q) + (gState.cap ? '&cap=1' : '');
			fetch(u).then(function (r) { return r.json(); }).then(function (d) {
				var html = d.items.map(fig).join('');
				if (append) gWall.insertAdjacentHTML('beforeend', html); else gWall.innerHTML = html || '<div class="empty"><h3>عکسی یافت نشد</h3><p>عبارت دیگری را جستجو کنید.</p></div>';
				$('#galCount').innerHTML = '<b>' + faNum(d.total) + '</b> عکس';
				$('#galMore').innerHTML = d.more ? '<button class="btn btn-ghost" id="galLoad">نمایش بیشتر</button>' : '';
			});
		};
		$('#galMore').addEventListener('click', function (e) { if (e.target.id === 'galLoad') { gState.page++; load(true); } });
		$('#galQ').addEventListener('input', debounce(function (e) { gState.q = e.target.value; gState.page = 1; load(false); }, 250));
		$('#galCap').addEventListener('click', function (e) { gState.cap = !gState.cap; e.target.classList.toggle('active', gState.cap); e.target.setAttribute('aria-pressed', String(gState.cap)); gState.page = 1; load(false); });
	}

	/* ---------- archive toolbar: sort select submits its form ---------- */
	$$('[data-autosubmit]').forEach(function (s) { s.addEventListener('change', function () { s.form.submit(); }); });

	/* ---------- keyboard ---------- */
	document.addEventListener('keydown', function (e) {
		if (lb.classList.contains('open')) {
			if (e.key === 'Escape') closeLb();
			else if (e.key === 'ArrowLeft') lbMove(1);
			else if (e.key === 'ArrowRight') lbMove(-1);
		} else if (e.key === '/' && !/input|textarea|select/i.test(document.activeElement.tagName)) {
			e.preventDefault(); openSearch();
		} else if (e.key === 'Escape') { closeSearch(); setMenu(false); }
	});

	/* broken images in cards / plates fade out instead of showing a broken icon */
	document.addEventListener('error', function (e) {
		var t = e.target;
		if (t.tagName === 'IMG' && t.closest('.card-thumb,.search-item,.legend-card,.season-card,.plate,.photo-wall')) t.style.opacity = '0';
	}, true);
})();
