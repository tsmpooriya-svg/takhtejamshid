/* guard — see inc/guard.php. Blocks copy, right-click, image drag and save/view-source/print shortcuts
   for visitors. Form fields keep normal copy and paste. */
(function () {
	'use strict';
	var MSG = 'استفاده از مطالب و عکس‌های تخت جمشید فقط با اجازهٔ مدیر سایت و با ذکر منبع مجاز است.';
	var note, timer;
	function field(t) {
		return t && t.closest && t.closest('input, textarea, select, [contenteditable="true"]');
	}
	function tell() {
		if (!note) {
			note = document.createElement('div'); note.className = 'tg-guard-note';
			note.setAttribute('role', 'status'); note.textContent = MSG; document.body.appendChild(note);
		}
		note.classList.add('on'); clearTimeout(timer);
		timer = setTimeout(function () { note.classList.remove('on'); }, 2200);
	}
	function stop(e) { if (field(e.target)) return; e.preventDefault(); tell(); }

	document.addEventListener('copy', stop, true);
	document.addEventListener('cut', stop, true);
	document.addEventListener('contextmenu', stop, true);
	document.addEventListener('selectstart', function (e) { if (!field(e.target)) e.preventDefault(); }, true);
	document.addEventListener('dragstart', function (e) {
		if (e.target && (e.target.tagName === 'IMG' || (e.target.closest && e.target.closest('figure, .photo-wall')))) { e.preventDefault(); }
	}, true);
	document.addEventListener('keydown', function (e) {
		if (!(e.ctrlKey || e.metaKey)) return;
		var k = (e.key || '').toLowerCase();
		// s = save page, u = view source, p = print; c / x / a only outside form fields
		if (k === 's' || k === 'u' || k === 'p' || ((k === 'c' || k === 'x' || k === 'a') && !field(e.target))) { e.preventDefault(); tell(); }
	}, true);
})();
