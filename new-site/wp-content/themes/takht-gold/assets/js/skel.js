/* Skeleton loading for photos (2026-12-01; see assets/css/skel.css). A picture that is still downloading gets
   `.sk-wait` (its frame shimmers); when it arrives it settles in with `.sk-in` — only if the wait was longer than
   120 ms, so pictures already in the browser's cache just appear. Article texts, the intro curtain, the logo and the hero
   trophy are left alone. Pictures added later (gallery «نمایش بیشتر», search thumbnails, menus) are handled too. */
(function () {
	'use strict';
	var SKIP = '.article-body img, .lux-curtain img, .brand-mark img, .hero-cup-img, .acc-ava img, .fb-trust img';
	var MIN = 120;

	function done(img) {
		var waited = performance.now() - (img._skAt || 0);
		img.classList.remove('sk-wait');
		if (waited > MIN && !img.closest('.photo-wall')) {
			img.classList.add('sk-in');
			setTimeout(function () { img.classList.remove('sk-in'); }, 600);
		}
	}
	function watch(img) {
		if (img._sk || img.complete || img.matches(SKIP)) return;
		if (img.closest('.photo-wall')) return; // the gallery wall has its own shimmer (style.css)
		img._sk = 1;
		img._skAt = performance.now();
		img.classList.add('sk-wait');
		var end = function () { img.removeEventListener('load', end); img.removeEventListener('error', end); done(img); };
		img.addEventListener('load', end);
		img.addEventListener('error', end);
	}
	function scan(root) {
		if (root.tagName === 'IMG') { watch(root); return; }
		if (root.querySelectorAll) Array.prototype.forEach.call(root.querySelectorAll('img'), watch);
	}

	scan(document);
	if ('MutationObserver' in window) {
		new MutationObserver(function (list) {
			list.forEach(function (m) { Array.prototype.forEach.call(m.addedNodes, function (n) { if (n.nodeType === 1) scan(n); }); });
		}).observe(document.body, { childList: true, subtree: true });
	}
})();
