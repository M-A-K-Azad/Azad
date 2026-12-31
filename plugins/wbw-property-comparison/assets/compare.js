/* WBW Property Comparison – compare buttons, floating bar and compare page. */
(function () {
	'use strict';
	var C = window.WBWCMP;
	if (!C) { return; }
	var KEY = 'wbwCompare';
	var list = [];

	function read() {
		try {
			var v = JSON.parse(window.localStorage.getItem(KEY) || '[]');
			return Array.isArray(v) ? v.filter(function (x) { return x && x.id; }).slice(0, C.max) : [];
		} catch (e) { return []; }
	}
	function write() {
		try { if (list.length) { window.localStorage.setItem(KEY, JSON.stringify(list)); } else { window.localStorage.removeItem(KEY); } } catch (e) { /* ignore */ }
		paint();
	}
	function has(id) { return list.some(function (x) { return x.id === id; }); }
	function ids() { return list.map(function (x) { return x.id; }); }
	function compareUrl(arr) {
		if (!C.page) { return ''; }
		return C.page + (C.page.indexOf('?') > -1 ? '&' : '?') + 'compare=' + arr.join(',');
	}

	var toastEl, toastTimer;
	function toast(text) {
		if (!toastEl) {
			toastEl = document.createElement('div');
			toastEl.className = 'wbwcmp-toast';
			toastEl.setAttribute('role', 'status');
			toastEl.setAttribute('aria-live', 'polite');
			document.body.appendChild(toastEl);
		}
		toastEl.textContent = text;
		toastEl.classList.add('is-on');
		clearTimeout(toastTimer);
		toastTimer = setTimeout(function () { toastEl.classList.remove('is-on'); }, 3000);
	}

	function paint() {
		document.querySelectorAll('[data-wbwcmp]').forEach(function (b) {
			var on = has(Number(b.getAttribute('data-wbwcmp')));
			b.classList.toggle('is-on', on);
			b.setAttribute('aria-pressed', on ? 'true' : 'false');
			var t = on ? C.i18n.remA11y : C.i18n.addA11y;
			b.setAttribute('aria-label', t); b.setAttribute('title', t);
			var l = b.querySelector('.wbwcmp-label');
			if (l) { l.textContent = on ? C.i18n.on : C.i18n.add; }
		});
		var bar = document.querySelector('[data-wbwcmp-bar]');
		if (!bar) { return; }
		var onPage = !!document.querySelector('[data-wbwcmp-page]');
		bar.hidden = !C.bar || !list.length || onPage;
		document.body.classList.toggle('wbwcmp-has-bar', !bar.hidden);
		bar.querySelector('[data-wbwcmp-n]').textContent = list.length;
		var ul = bar.querySelector('[data-wbwcmp-items]');
		ul.innerHTML = '';
		for (var i = 0; i < C.max; i++) {
			var li = document.createElement('li');
			var it = list[i];
			if (it) {
				li.className = 'is-full';
				if (it.img) { var im = document.createElement('img'); im.src = it.img; im.alt = ''; li.appendChild(im); }
				var sp = document.createElement('span'); sp.textContent = it.t || ('#' + it.id); li.appendChild(sp);
				var x = document.createElement('button'); x.type = 'button'; x.className = 'wbwcmp-bar-x'; x.setAttribute('data-wbwcmp-del', it.id);
				x.setAttribute('aria-label', C.i18n.remove + ': ' + (it.t || it.id)); x.textContent = '×'; li.appendChild(x);
			}
			ul.appendChild(li);
		}
		var go = bar.querySelector('[data-wbwcmp-go]');
		go.classList.toggle('is-off', list.length < 2);
		go.href = list.length > 1 ? compareUrl(ids()) : '#';
	}

	function toggle(b) {
		var id = Number(b.getAttribute('data-wbwcmp'));
		if (has(id)) { list = list.filter(function (x) { return x.id !== id; }); write(); return; }
		if (list.length >= C.max) { toast(C.i18n.full.replace('%d', C.max)); return; }
		list.push({ id: id, t: b.getAttribute('data-title') || '', img: b.getAttribute('data-img') || '' });
		write();
		toast(list.length < 2 ? C.i18n.need : C.i18n.added);
	}

	document.addEventListener('click', function (e) {
		var b = e.target.closest('[data-wbwcmp]');
		if (b) { e.preventDefault(); e.stopPropagation(); toggle(b); return; }
		var del = e.target.closest('[data-wbwcmp-del]');
		if (del) { var d = Number(del.getAttribute('data-wbwcmp-del')); list = list.filter(function (x) { return x.id !== d; }); write(); return; }
		if (e.target.closest('[data-wbwcmp-clear]')) { list = []; write(); return; }
		var go = e.target.closest('[data-wbwcmp-go]');
		if (go) {
			if (list.length < 2) { e.preventDefault(); toast(C.i18n.need); return; }
			if (!C.page) { e.preventDefault(); toast(C.i18n.noPage); }
			return;
		}
		var rm = e.target.closest('[data-wbwcmp-remove]');
		if (rm) {
			var r = Number(rm.getAttribute('data-wbwcmp-remove'));
			list = list.filter(function (x) { return x.id !== r; }); write();
			var page = rm.closest('[data-wbwcmp-page]');
			var left = (page.getAttribute('data-ids') || '').split(',').map(Number).filter(function (x) { return x && x !== r; });
			var url = new URL(location.href);
			if (left.length) { url.searchParams.set('compare', left.join(',')); } else { url.searchParams.delete('compare'); }
			location.href = url.toString();
			return;
		}
		if (e.target.closest('[data-wbwcmp-print]')) { window.print(); return; }
		if (e.target.closest('[data-wbwcmp-share]')) {
			var u = location.href;
			if (navigator.share) { navigator.share({ url: u, title: document.title }).catch(function () {}); } else if (navigator.clipboard) { navigator.clipboard.writeText(u).then(function () { toast(C.i18n.copied); }); }
		}
	}, true);

	document.addEventListener('change', function (e) {
		if (e.target.matches('[data-wbwcmp-diff]')) {
			e.target.closest('.wbwcmp').classList.toggle('is-diff-only', e.target.checked);
		}
	});

	// WBW Property Favorites "Compare saved" button.
	document.addEventListener('wbwcmp:set', function (e) {
		var arr = (e.detail && e.detail.ids || []).slice(-C.max);
		if (arr.length < 2) { toast(C.i18n.need); return; }
		list = arr.map(function (id) { var b = document.querySelector('[data-wbwcmp="' + id + '"]'); return { id: id, t: b ? b.getAttribute('data-title') : '', img: b ? b.getAttribute('data-img') : '' }; });
		write();
		var url = compareUrl(arr);
		if (url) { location.href = url; } else { toast(C.i18n.noPage); }
	});

	function start() {
		list = read();
		var page = document.querySelector('[data-wbwcmp-page]');
		if (page) {
			var shown = (page.getAttribute('data-ids') || '').split(',').map(Number).filter(Boolean);
			if (!shown.length && list.length > 1 && !/[?&]compare=/.test(location.search)) {
				location.replace(compareUrl(ids()) || location.href);
				return;
			}
			if (shown.length) {
				// Keep the browser list in step with what is on screen (e.g. a shared link).
				var heads = page.querySelectorAll('.wbwcmp-head[data-id]');
				list = Array.prototype.map.call(heads, function (h) {
					var img = h.querySelector('img');
					var t = h.querySelector('.wbwcmp-title');
					return { id: Number(h.getAttribute('data-id')), t: t ? t.textContent : '', img: img ? (img.currentSrc || img.src) : '' };
				}).slice(0, C.max);
				write();
			}
		}
		paint();
		if ('MutationObserver' in window) {
			var t;
			new MutationObserver(function () { clearTimeout(t); t = setTimeout(paint, 60); }).observe(document.body, { childList: true, subtree: true });
		}
		window.addEventListener('storage', function (e) { if (e.key === KEY) { list = read(); paint(); } });
	}
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', start); } else { start(); }
})();
