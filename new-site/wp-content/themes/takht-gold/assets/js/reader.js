/* Reader layer: share card (drawn in the browser, so Persian text is shaped by the site's own fonts),
   and the "report a mistake" / "do you have this photo?" forms. Without JS the share button is a plain
   Telegram share link and the report buttons stay hidden. */
(function () {
	'use strict';
	if (!window.HTMLDialogElement) return;
	var R = window.TG_READER || {};
	var $ = function (s, r) { return (r || document).querySelector(s); };
	var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
	var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
	var bar = $('.rd-actions');
	var art = null;
	try { art = bar ? JSON.parse(bar.dataset.article) : null; } catch (e) { art = null; }
	if (!art) return;

	var X = '<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>';
	function makeDialog(label, html) {
		var d = document.createElement('dialog');
		d.className = 'rd-dialog'; d.dir = 'rtl'; d.setAttribute('aria-label', label);
		d.innerHTML = '<button type="button" class="rd-x" aria-label="بستن">' + X + '</button>' + html;
		document.body.appendChild(d);
		$('.rd-x', d).addEventListener('click', function () { d.close(); });
		// a click on the backdrop (the dialog element itself, outside its padding box) closes it
		d.addEventListener('mousedown', function (e) {
			if (e.target !== d) return;
			var r = d.getBoundingClientRect();
			if (e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom) d.close();
		});
		return d;
	}
	function note(d, text, bad) { var n = $('.rd-note', d); n.textContent = text || ''; n.classList.toggle('bad', !!bad); }

	/* ============================================================
	   Share card
	   ============================================================ */
	var FORMATS = { square: [1080, 1080, 'مربع'], story: [1080, 1920, 'استوری'], wide: [1200, 630, 'افقی'] };
	var INK = '#14100b', GOLD = '#d8b24a', GOLD_BRIGHT = '#f1d27a', GOLD_DEEP = '#a9822c', PARCHMENT = '#f3e8d0', MUTED = '#9c8a67';
	var DISPLAY = "'Lalezar', 'Vazirmatn', Tahoma, sans-serif", BODY = "'Vazirmatn', Tahoma, sans-serif";
	var shareDlg = null, photo = null, photoTried = false, format = 'square';

	function cupPath(ctx, x, y, size, color, width) {
		var k = size / 32;
		ctx.save(); ctx.translate(x, y); ctx.scale(k, k);
		ctx.strokeStyle = color; ctx.lineWidth = width / k; ctx.lineJoin = 'round'; ctx.lineCap = 'round';
		['M10 7h12v3a6 6 0 0 1-12 0V7Z', 'M10 8H7v2a3 3 0 0 0 3 3M22 8h3v2a3 3 0 0 1-3 3M16 16v4M12 24h8l-1-3h-6l-1 3Z'].forEach(function (p) { ctx.stroke(new Path2D(p)); });
		ctx.restore();
	}
	function cover(ctx, img, x, y, w, h) {
		var s = Math.max(w / img.naturalWidth, h / img.naturalHeight), sw = w / s, sh = h / s;
		// keep the upper part of portraits (faces), the centre of landscapes
		ctx.drawImage(img, (img.naturalWidth - sw) / 2, (img.naturalHeight - sh) * 0.3, sw, sh, x, y, w, h);
	}
	function wrap(ctx, text, max) {
		var words = String(text).split(/\s+/), lines = [], line = '';
		words.forEach(function (w) {
			var t = line ? line + ' ' + w : w;
			if (line && ctx.measureText(t).width > max) { lines.push(line); line = w; } else line = t;
		});
		if (line) lines.push(line);
		return lines;
	}
	function drawCard(canvas) {
		var f = FORMATS[format], W = f[0], H = f[1], wide = format === 'wide';
		canvas.width = W; canvas.height = H;
		var ctx = canvas.getContext('2d');
		var P = wide ? 56 : 76;
		ctx.direction = 'rtl'; ctx.textAlign = 'right'; ctx.textBaseline = 'alphabetic';

		// ---- layout first: the text block sits on the brand row and the photo gets all the room above it ----
		var tx = W - P, tw = wide ? W * 0.5 - P * 1.2 : W - P * 2, brandY = H - P, bs = wide ? 34 : 44;
		var ruleY = brandY - bs * 1.55, cs = wide ? 24 : 30, chipH = art.cat ? cs * 1.9 : 0, gap = art.cat ? (wide ? 20 : 30) : 0;
		var bottom = ruleY - (wide ? 26 : 40);
		var room = (wide ? bottom - P * 1.4 : H * (format === 'story' ? 0.36 : 0.4)) - chipH - gap;
		var max = format === 'story' ? 104 : wide ? 62 : 84, min = wide ? 38 : 50, size = max, lines, lh;
		for (; size >= min; size -= 2) {
			ctx.font = '400 ' + size + 'px ' + DISPLAY; lh = size * 1.42;
			lines = wrap(ctx, art.title, tw);
			if (lines.length * lh <= room) break;
		}
		if (lines.length * lh > room) {
			var keep = Math.max(1, Math.floor(room / lh));
			lines = lines.slice(0, keep);
			var last = lines[keep - 1];
			while (/\s/.test(last) && ctx.measureText(last + '…').width > tw) last = last.replace(/\s+\S+$/, '');
			lines[keep - 1] = last + '…';
		}
		var blockH = chipH + gap + lines.length * lh;
		var top = wide ? Math.max(P * 1.4, (bottom + P * 0.9 - blockH) / 2) : bottom - blockH;

		// ---- background + photo: above the text (square / story) or the left half (wide) ----
		ctx.fillStyle = INK; ctx.fillRect(0, 0, W, H);
		var pw = wide ? Math.round(W * 0.5) : W, ph = wide ? H : Math.round(top + chipH * 0.5);
		if (photo) {
			cover(ctx, photo, 0, 0, pw, ph);
			ctx.fillStyle = 'rgba(52,34,10,.26)'; ctx.fillRect(0, 0, pw, ph); // the site's warm, slightly sepia tone
		} else {
			var glow = ctx.createRadialGradient(pw / 2, ph * 0.45, 10, pw / 2, ph * 0.45, Math.max(pw, ph) * 0.7);
			glow.addColorStop(0, 'rgba(216,178,74,.20)'); glow.addColorStop(1, 'rgba(216,178,74,0)');
			ctx.fillStyle = '#1b150e'; ctx.fillRect(0, 0, pw, ph);
			ctx.fillStyle = glow; ctx.fillRect(0, 0, pw, ph);
			var cup = Math.min(pw, ph) * 0.42;
			cupPath(ctx, pw / 2 - cup / 2, ph * 0.45 - cup / 2, cup, 'rgba(216,178,74,.55)', 5);
		}
		var fade = wide ? ctx.createLinearGradient(pw * 0.45, 0, pw, 0) : ctx.createLinearGradient(0, ph * 0.55, 0, ph);
		fade.addColorStop(0, 'rgba(20,16,11,0)'); fade.addColorStop(1, INK);
		ctx.fillStyle = fade; ctx.fillRect(0, 0, pw + 1, ph + 1);

		// ---- frame ----
		ctx.strokeStyle = 'rgba(216,178,74,.5)'; ctx.lineWidth = 2;
		ctx.strokeRect(P / 2.4, P / 2.4, W - P / 1.2, H - P / 1.2);

		// ---- brand row ----
		ctx.font = '400 ' + bs + 'px ' + DISPLAY; ctx.fillStyle = GOLD_BRIGHT;
		cupPath(ctx, tx - bs * 1.25, brandY - bs * 1.02, bs * 1.25, GOLD, 2.6);
		ctx.fillText(R.site || '', tx - bs * 1.5, brandY - bs * 0.12);
		if (R.host) {
			ctx.save(); ctx.direction = 'ltr'; ctx.textAlign = 'left';
			ctx.font = '400 ' + Math.round(bs * 0.6) + 'px ' + BODY; ctx.fillStyle = MUTED;
			ctx.fillText(R.host, wide ? W * 0.5 + P * 0.2 : P, brandY - bs * 0.16);
			ctx.restore();
		}
		ctx.fillStyle = 'rgba(169,130,44,.55)'; ctx.fillRect(tx - tw, ruleY, tw, 2);

		// ---- category chip ----
		if (art.cat) {
			ctx.font = '600 ' + cs + 'px ' + BODY;
			var chipW = ctx.measureText(art.cat).width + cs * 1.5;
			ctx.fillStyle = 'rgba(20,16,11,.82)'; ctx.strokeStyle = GOLD_DEEP; ctx.lineWidth = 2;
			ctx.beginPath();
			if (ctx.roundRect) ctx.roundRect(tx - chipW, top, chipW, chipH, 10); else ctx.rect(tx - chipW, top, chipW, chipH);
			ctx.fill(); ctx.stroke();
			ctx.fillStyle = GOLD; ctx.fillText(art.cat, tx - cs * 0.75, top + chipH * 0.68);
		}

		// ---- title ----
		ctx.font = '400 ' + size + 'px ' + DISPLAY; ctx.fillStyle = PARCHMENT;
		ctx.shadowColor = 'rgba(0,0,0,.6)'; ctx.shadowBlur = 18;
		lines.forEach(function (l, i) { ctx.fillText(l, tx, top + chipH + gap + size * 1.02 + i * lh); });
		ctx.shadowBlur = 0;
	}
	function loadPhoto() {
		if (photoTried || !art.img) return Promise.resolve();
		photoTried = true;
		return new Promise(function (done) {
			var im = new Image();
			try { if (new URL(art.img, location.href).origin !== location.origin) im.crossOrigin = 'anonymous'; } catch (e) { /* relative */ }
			im.onload = function () { photo = im.naturalWidth ? im : null; done(); };
			im.onerror = function () { done(); };
			im.src = art.img;
		});
	}
	function renderCard() {
		var canvas = $('canvas', shareDlg);
		var fonts = document.fonts && document.fonts.load ? Promise.all([document.fonts.load("400 80px 'Lalezar'", art.title), document.fonts.load("600 30px 'Vazirmatn'", art.title), document.fonts.load("400 30px 'Vazirmatn'", art.title)]).catch(function () {}) : Promise.resolve();
		return Promise.all([fonts, loadPhoto()]).then(function () {
			drawCard(canvas);
			canvas.setAttribute('aria-label', 'کارت اشتراک‌گذاری: ' + art.title);
		});
	}
	function cardBlob() {
		return new Promise(function (ok, no) {
			try { $('canvas', shareDlg).toBlob(function (b) { if (b) ok(b); else no(new Error('blob')); }, 'image/png'); } catch (e) { no(e); }
		});
	}
	function cardFile() { return cardBlob().then(function (b) { return new File([b], 'takhtejamshid-' + art.id + '-' + format + '.png', { type: 'image/png' }); }); }
	function copyText(text) {
		if (navigator.clipboard && window.isSecureContext) return navigator.clipboard.writeText(text);
		return new Promise(function (ok, no) {
			var t = document.createElement('textarea'); t.value = text; t.style.cssText = 'position:fixed;opacity:0'; shareDlg.appendChild(t); t.select();
			var done = false; try { done = document.execCommand('copy'); } catch (e) { done = false; }
			t.remove(); if (done) ok(); else no();
		});
	}
	function openShare() {
		if (!shareDlg) {
			var tme = 'https://t.me/share/url?url=' + encodeURIComponent(art.url) + '&text=' + encodeURIComponent(art.title);
			shareDlg = makeDialog('اشتراک‌گذاری مقاله',
				'<h2 class="rd-h">کارت اشتراک‌گذاری</h2><p class="rd-sub">تصویری آماده برای تلگرام و اینستاگرام، با نام و عکس همین مقاله.</p>' +
				'<div class="rd-formats" role="group" aria-label="اندازهٔ کارت">' + Object.keys(FORMATS).map(function (k) { return '<button type="button" class="chip' + (k === format ? ' active' : '') + '" data-f="' + k + '" aria-pressed="' + (k === format) + '">' + FORMATS[k][2] + '</button>'; }).join('') + '</div>' +
				'<div class="rd-preview"><canvas role="img"></canvas></div>' +
				'<div class="rd-share-btns"><button type="button" class="btn btn-gold" data-do="save">ذخیرهٔ تصویر</button><button type="button" class="btn btn-ghost" data-do="send" hidden>فرستادن تصویر</button>' +
				'<a class="btn btn-ghost" href="' + esc(tme) + '" target="_blank" rel="noopener">تلگرام</a><button type="button" class="btn btn-ghost" data-do="copy">کپی پیوند</button></div>' +
				'<p class="rd-note" role="status"></p>');
			shareDlg.addEventListener('click', function (e) {
				var fb = e.target.closest('[data-f]'), act = e.target.closest('[data-do]');
				if (fb) {
					format = fb.dataset.f;
					$$('[data-f]', shareDlg).forEach(function (b) { var on = b === fb; b.classList.toggle('active', on); b.setAttribute('aria-pressed', String(on)); });
					renderCard(); note(shareDlg, '');
				} else if (act && act.dataset.do === 'save') {
					cardFile().then(function (file) {
						var a = document.createElement('a'); a.href = URL.createObjectURL(file); a.download = file.name;
						shareDlg.appendChild(a); a.click(); a.remove(); setTimeout(function () { URL.revokeObjectURL(a.href); }, 4000);
						note(shareDlg, 'تصویر ذخیره شد.');
					}).catch(function () { note(shareDlg, 'ساخت تصویر ممکن نشد.', true); });
				} else if (act && act.dataset.do === 'send') {
					cardFile().then(function (file) { return navigator.share({ files: [file], title: art.title, text: art.title + '\n' + art.url }); })
						.catch(function (err) { if (!err || err.name !== 'AbortError') note(shareDlg, 'فرستادن ممکن نشد؛ تصویر را ذخیره کنید.', true); });
				} else if (act && act.dataset.do === 'copy') {
					copyText(art.url).then(function () { note(shareDlg, 'پیوند مقاله کپی شد.'); }, function () { note(shareDlg, art.url); });
				}
			});
			// "send" only where the device can share an image file (phones, mostly)
			try {
				var probe = new File([''], 'x.png', { type: 'image/png' });
				if (navigator.canShare && navigator.canShare({ files: [probe] })) $('[data-do=send]', shareDlg).hidden = false;
			} catch (e) { /* not supported */ }
		}
		note(shareDlg, '');
		shareDlg.showModal();
		renderCard();
	}

	/* ============================================================
	   Reports
	   ============================================================ */
	var KIND = {
		error: { h: 'گزارش اشتباه', label: 'چه چیزی نادرست است و درستِ آن چیست؟', ph: 'مثلاً: نام بازیکن در عکس دوم، سال بازی، نتیجه…', contact: 'راه تماس <em>(اختیاری)</em>', done: 'گزارش شما به دست مدیر آرشیو می‌رسد.' },
		photo: { h: 'این عکس را دارید؟', label: 'دربارهٔ نسخه‌ای که دارید بنویسید', ph: 'مثلاً: اسکن از مجله، عکس چاپی خانوادگی، فایل قدیمی سایت…', contact: 'راه تماس با شما <em>(اگر عکس را نمی‌فرستید)</em>', done: 'سپاس! مدیر آرشیو عکس یا پیام شما را می‌بیند و پس از تأیید، عکس در جای خودش در مقاله می‌نشیند.' }
	};
	var OK = '<svg viewBox="0 0 24 24" width="46" height="46" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="m8 12.5 2.8 2.8L16 9.8"/></svg>';
	var reportDlg = null, opened = 0, current = null;

	function openReport(kind, image, cap) {
		var k = KIND[kind];
		if (!reportDlg) {
			reportDlg = makeDialog('گزارش به مدیر آرشیو',
				'<h2 class="rd-h"></h2><p class="rd-sub"></p>' +
				'<form class="rd-form" novalidate>' +
				'<label><span data-l="message"></span><textarea name="message" rows="5" maxlength="2000" required></textarea></label>' +
				'<label class="rd-file" hidden><span>خود عکس را بفرستید <em>(اختیاری؛ JPG، PNG یا WebP تا ۸ مگابایت)</em></span><input type="file" name="photo" accept="image/jpeg,image/png,image/webp"><small class="rd-file-name"></small></label>' +
				'<div class="rd-row"><label><span>نام <em>(اختیاری)</em></span><input name="name" maxlength="80" autocomplete="name"></label>' +
				'<label><span data-l="contact"></span><input name="contact" maxlength="120" dir="auto" autocomplete="off" placeholder="ایمیل، تلگرام یا تلفن"></label></div>' +
				'<input class="rd-hp" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">' +
				'<p class="rd-fine" data-l="fine"></p><p class="rd-note" role="status"></p>' +
				'<button class="btn btn-gold" type="submit">فرستادن گزارش</button></form>' +
				'<div class="rd-done" hidden>' + OK + '<b>سپاس از شما</b><p></p><button type="button" class="btn btn-ghost" data-close>بستن</button></div>');
			$('[data-close]', reportDlg).addEventListener('click', function () { reportDlg.close(); });
			$('form', reportDlg).addEventListener('submit', sendReport);
			$('form', reportDlg).addEventListener('input', function () { if ($('.rd-note', reportDlg).classList.contains('bad')) note(reportDlg, ''); });
			$('form', reportDlg).photo.addEventListener('change', function () { var f = this.files && this.files[0]; $('.rd-file-name', reportDlg).textContent = f ? f.name + ' · ' + Math.max(1, Math.round(f.size / 1024)) + ' کیلوبایت' : ''; });
		}
		current = { kind: kind, image: image || '' };
		var form = $('form', reportDlg);
		$('.rd-h', reportDlg).textContent = k.h;
		$('.rd-sub', reportDlg).textContent = kind === 'photo' ? (cap ? '«' + cap + '» در مقالهٔ «' + art.title + '»' : 'عکسی از مقالهٔ «' + art.title + '»') : art.title;
		$('[data-l=message]', form).textContent = k.label;
		$('[data-l=contact]', form).innerHTML = k.contact;
		$('[data-l=fine]', form).textContent = kind === 'photo'
			? 'عکسی که می‌فرستید تا مدیر آرشیو آن را نبیند و تأیید نکند، جایی روی سایت نمی‌رود. اگر عکس را نمی‌فرستید، راه تماسی بنویسید تا برای گرفتنش هماهنگ کنیم. نام شما در صورت تمایل کنار عکس می‌آید.'
			: 'این گزارش فقط به دست مدیر آرشیو می‌رسد و روی سایت نمایش داده نمی‌شود. نوشتن نام و راه تماس اختیاری است.';
		form.message.placeholder = k.ph;
		form.contact.required = false;
		$('.rd-file', form).hidden = kind !== 'photo';
		form.photo.value = ''; $('.rd-file-name', form).textContent = '';
		form.hidden = false; $('.rd-done', reportDlg).hidden = true;
		note(reportDlg, '');
		opened = Date.now();
		reportDlg.showModal();
		form.message.focus();
	}
	function sendReport(e) {
		e.preventDefault();
		var form = e.target, btn = $('button[type=submit]', form), msg = form.message.value.trim();
		if (msg.length < 10) { note(reportDlg, 'لطفاً کمی بیشتر توضیح دهید (دست‌کم ۱۰ حرف).', true); form.message.focus(); return; }
		var file = current.kind === 'photo' && form.photo.files && form.photo.files[0];
		if (current.kind === 'photo' && !file && !form.contact.value.trim()) { note(reportDlg, 'یا خود عکس را بفرستید، یا راهی برای تماس با شما بنویسید تا عکس را بگیریم.', true); form.contact.focus(); return; }
		if (file && file.size > 8 * 1024 * 1024) { note(reportDlg, 'عکس بزرگ‌تر از ۸ مگابایت است. نسخهٔ کوچک‌تری انتخاب کنید.', true); return; }
		if (file && !/^image\/(jpeg|png|webp)$/.test(file.type)) { note(reportDlg, 'فقط عکس JPG، PNG یا WebP پذیرفته می‌شود.', true); return; }
		btn.disabled = true; note(reportDlg, file ? 'در حال فرستادن عکس…' : 'در حال فرستادن…');
		var fields = { post: art.id, kind: current.kind, message: msg, name: form.name.value, contact: form.contact.value, image: current.image, website: form.website.value, elapsed: Date.now() - opened };
		var body, headers = {};
		if (file) { body = new FormData(); Object.keys(fields).forEach(function (k) { body.append(k, fields[k]); }); body.append('photo', file); }
		else { body = JSON.stringify(fields); headers['Content-Type'] = 'application/json'; }
		fetch(R.report, { method: 'POST', headers: headers, body: body })
		.then(function (r) { return r.json().then(function (d) { return { ok: r.ok, d: d }; }); })
			.then(function (res) {
				btn.disabled = false;
				if (!res.ok || !res.d || !res.d.ok) { note(reportDlg, (res.d && res.d.message) || 'فرستادن گزارش ممکن نشد. کمی بعد دوباره تلاش کنید.', true); return; }
				form.reset(); form.hidden = true;
				var done = $('.rd-done', reportDlg); $('p', done).textContent = KIND[current.kind].done; done.hidden = false;
				$('[data-close]', done).focus();
			})
			.catch(function () { btn.disabled = false; note(reportDlg, 'ارتباط برقرار نشد. اینترنت را بررسی کنید و دوباره بفرستید.', true); });
	}

	/* ---------- wiring ---------- */
	if (R.report) $$('[data-rd=report],[data-rd=photo]').forEach(function (b) { b.hidden = false; });
	document.addEventListener('click', function (e) {
		var b = e.target.closest('[data-rd]'); if (!b) return;
		if (b.dataset.rd === 'share') { e.preventDefault(); openShare(); }
		else if (b.dataset.rd === 'report' && R.report) { e.preventDefault(); openReport('error'); }
		else if (b.dataset.rd === 'photo' && R.report) { e.preventDefault(); e.stopPropagation(); openReport('photo', b.dataset.image, b.dataset.cap); }
	});
})();
