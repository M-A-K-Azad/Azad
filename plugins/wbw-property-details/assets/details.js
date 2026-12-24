/* WBW Property Details Pro – gallery slider, lightbox, read more, share, print, enquiry form. */
(function () {
	'use strict';
	var C = window.WBWPD || { i18n: {} }, T = C.i18n || {};

	function toast(msg) {
		var t = document.createElement('div');
		t.className = 'wbw-pd-toast'; t.textContent = msg;
		document.body.appendChild(t);
		setTimeout(function () { t.remove(); }, 2200);
	}

	/* ---------- lightbox ---------- */
	var lb = null, items = [], idx = 0, lastFocus = null;
	function svg(d) { return '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="' + d + '"/></svg>'; }
	function build() {
		lb = document.createElement('div');
		lb.className = 'wbw-pd-lightbox';
		lb.setAttribute('role', 'dialog'); lb.setAttribute('aria-modal', 'true');
		lb.innerHTML = '<img alt=""><button type="button" class="wbw-pd-lb-x" aria-label="Close">' + svg('M6 6l12 12M18 6L6 18') + '</button><button type="button" class="wbw-pd-lb-p" aria-label="Previous">' + svg('M15 5l-7 7 7 7') + '</button><button type="button" class="wbw-pd-lb-n" aria-label="Next">' + svg('M9 5l7 7-7 7') + '</button><div class="wbw-pd-lb-c"></div>';
		lb.addEventListener('click', function (e) {
			if (e.target === lb) { close(); }
			else if (e.target.closest('.wbw-pd-lb-x')) { close(); }
			else if (e.target.closest('.wbw-pd-lb-p')) { go(idx - 1); }
			else if (e.target.closest('.wbw-pd-lb-n')) { go(idx + 1); }
			else if (e.target.tagName === 'IMG') { lb.classList.toggle('is-zoom'); }
		});
		var sx = null;
		lb.addEventListener('touchstart', function (e) { sx = e.touches[0].clientX; }, { passive: true });
		lb.addEventListener('touchend', function (e) {
			if (sx === null || lb.classList.contains('is-zoom')) { return; }
			var dx = e.changedTouches[0].clientX - sx;
			if (Math.abs(dx) > 50) { go(idx + (dx < 0 ? 1 : -1)); }
			sx = null;
		});
		document.body.appendChild(lb);
	}
	function go(i) {
		idx = (i + items.length) % items.length;
		var it = items[idx];
		lb.classList.remove('is-zoom');
		var img = lb.querySelector('img');
		img.src = it.href; img.alt = it.caption || '';
		lb.querySelector('.wbw-pd-lb-c').textContent = (idx + 1) + ' ' + (T.of || 'of') + ' ' + items.length + (it.caption ? ' · ' + it.caption : '');
		var multi = items.length > 1;
		lb.querySelector('.wbw-pd-lb-p').hidden = !multi;
		lb.querySelector('.wbw-pd-lb-n').hidden = !multi;
		var pre = items[(idx + 1) % items.length]; if (pre) { (new Image()).src = pre.href; }
	}
	function open(list, i) {
		if (!list.length) { return; }
		if (!lb) { build(); }
		items = list; lastFocus = document.activeElement;
		lb.hidden = false;
		document.documentElement.classList.add('wbw-pd-lock');
		go(i || 0);
		lb.querySelector('.wbw-pd-lb-x').focus();
	}
	function close() {
		if (!lb) { return; }
		lb.hidden = true;
		document.documentElement.classList.remove('wbw-pd-lock');
		if (lastFocus) { lastFocus.focus(); }
	}
	document.addEventListener('keydown', function (e) {
		if (!lb || lb.hidden) { return; }
		if (e.key === 'Escape') { close(); }
		else if (e.key === 'ArrowLeft') { go(idx - 1); }
		else if (e.key === 'ArrowRight') { go(idx + 1); }
		else if (e.key === 'Tab') {
			var f = Array.prototype.filter.call(lb.querySelectorAll('button'), function (b) { return !b.hidden; });
			var first = f[0], last = f[f.length - 1];
			if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
			else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
		}
	});
	function groupItems(root, group) {
		var seen = {}, out = [];
		var nodes = root.querySelectorAll('a[data-group="' + group + '"]' + (group === 'gallery' ? ',a[data-group="gallery-rest"]' : ''));
		Array.prototype.forEach.call(nodes, function (a) {
			if (seen[a.href]) { return; }
			seen[a.href] = 1;
			out.push({ href: a.href, caption: a.getAttribute('data-caption') || '' });
		});
		return out;
	}

	function initOne(root) {
		var useLb = root.getAttribute('data-lightbox') === '1';

		root.addEventListener('click', function (e) {
			var a = e.target.closest('a.wbw-pd-lb');
			var all = e.target.closest('.wbw-pd-allphotos');
			if ((a || all) && useLb) {
				e.preventDefault();
				var group = a ? a.getAttribute('data-group') : 'gallery';
				var list = groupItems(root, group);
				var href = a ? a.href : null, start = 0;
				list.forEach(function (it, i) { if (it.href === href) { start = i; } });
				open(list, start);
			} else if (all && !useLb) {
				var first = root.querySelector('a.wbw-pd-lb');
				if (first) { window.open(first.href, '_blank'); }
			}
			var sh = e.target.closest('[data-share]');
			if (sh) {
				var url = sh.getAttribute('data-share'), title = sh.getAttribute('data-title');
				if (navigator.share) { navigator.share({ title: title, url: url }).catch(function () {}); }
				else if (navigator.clipboard) { navigator.clipboard.writeText(url).then(function () { toast(T.copied || 'Link copied'); }); }
			}
			if (e.target.closest('[data-print]')) { window.print(); }
		});

		/* slider */
		var slider = root.querySelector('.wbw-pd-slider');
		if (slider) {
			var track = slider.querySelector('.wbw-pd-track'), n = +slider.getAttribute('data-count'), cur = 0;
			var thumbs = root.querySelectorAll('.wbw-pd-thumbs button');
			var show = function (i) {
				cur = (i + n) % n;
				track.style.transform = 'translateX(' + (-100 * cur) + '%)';
				slider.querySelector('.wbw-pd-cur').textContent = cur + 1;
				Array.prototype.forEach.call(thumbs, function (t, k) { t.classList.toggle('is-active', k === cur); });
				if (thumbs[cur]) { thumbs[cur].scrollIntoView({ block: 'nearest', inline: 'nearest' }); }
			};
			slider.querySelector('.is-prev').addEventListener('click', function () { show(cur - 1); });
			slider.querySelector('.is-next').addEventListener('click', function () { show(cur + 1); });
			Array.prototype.forEach.call(thumbs, function (t) { t.addEventListener('click', function () { show(+t.getAttribute('data-go')); }); });
			var sx = null;
			track.addEventListener('touchstart', function (e) { sx = e.touches[0].clientX; }, { passive: true });
			track.addEventListener('touchend', function (e) {
				if (sx === null) { return; }
				var dx = e.changedTouches[0].clientX - sx;
				if (Math.abs(dx) > 40) { show(cur + (dx < 0 ? 1 : -1)); }
				sx = null;
			});
			slider.tabIndex = 0;
			slider.addEventListener('keydown', function (e) {
				if (e.key === 'ArrowLeft') { show(cur - 1); } else if (e.key === 'ArrowRight') { show(cur + 1); }
			});
		}

		/* read more */
		Array.prototype.forEach.call(root.querySelectorAll('.wbw-pd-desc.is-collapsible'), function (d) {
			if (d.scrollHeight < 340) { return; }
			d.classList.add('is-clamped');
			var b = document.createElement('button');
			b.type = 'button'; b.className = 'wbw-pd-readmore'; b.textContent = T.more || 'Read more';
			b.setAttribute('aria-expanded', 'false');
			b.addEventListener('click', function () {
				var open = d.classList.toggle('is-clamped');
				b.textContent = open ? (T.more || 'Read more') : (T.less || 'Show less');
				b.setAttribute('aria-expanded', open ? 'false' : 'true');
			});
			d.parentNode.insertBefore(b, d.nextSibling);
		});

		/* enquiry form */
		Array.prototype.forEach.call(root.querySelectorAll('.wbw-pd-form'), function (f) {
			f.addEventListener('submit', function (e) {
				e.preventDefault();
				var msg = f.querySelector('.wbw-pd-form-msg'), ok = true;
				['name', 'phone'].forEach(function (k) {
					var el = f.elements[k], bad = !el.value.trim();
					el.classList.toggle('is-invalid', bad); el.setAttribute('aria-invalid', bad ? 'true' : 'false');
					if (bad && ok) { el.focus(); ok = false; }
				});
				if (f.elements.email.value && !f.elements.email.checkValidity()) { f.elements.email.classList.add('is-invalid'); f.elements.email.focus(); ok = false; }
				if (!ok) { return; }
				var body = new FormData(f);
				body.append('id', f.getAttribute('data-id'));
				body.append('nonce', f.getAttribute('data-nonce'));
				f.classList.add('is-sending'); msg.className = 'wbw-pd-form-msg'; msg.textContent = T.sending || '…';
				fetch(C.rest, { method: 'POST', body: body, credentials: 'same-origin', headers: { 'X-WP-Nonce': C.nonce || '' } })
					.then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
					.then(function (res) {
						f.classList.remove('is-sending');
						if (res.ok && res.j.ok) {
							msg.className = 'wbw-pd-form-msg is-ok'; msg.textContent = res.j.message;
							f.elements.name.value = ''; f.elements.phone.value = ''; f.elements.email.value = '';
						} else {
							msg.className = 'wbw-pd-form-msg is-err'; msg.textContent = (res.j && res.j.message) || T.error;
						}
					})
					.catch(function () { f.classList.remove('is-sending'); msg.className = 'wbw-pd-form-msg is-err'; msg.textContent = T.error; });
			});
		});
	}

	function init() { Array.prototype.forEach.call(document.querySelectorAll('.wbw-pd'), initOne); }
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', init); } else { init(); }
})();
