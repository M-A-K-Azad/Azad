/* WBW Property Favorites – heart buttons, saved page and counters. */
(function () {
	'use strict';
	var C = window.WBWFAV;
	if (!C) { return; }
	var KEY = 'wbwFavorites';
	var ids = [];

	function readLocal() {
		try {
			var v = JSON.parse(window.localStorage.getItem(KEY) || '[]');
			return Array.isArray(v) ? v.map(Number).filter(Boolean) : [];
		} catch (e) { return []; }
	}
	function writeLocal(list) {
		try {
			if (list.length) { window.localStorage.setItem(KEY, JSON.stringify(list)); } else { window.localStorage.removeItem(KEY); }
		} catch (e) { /* private mode – keep the list for this page only */ }
	}
	function api(path, method, body) {
		var opt = { method: method || 'GET', credentials: 'same-origin', headers: { 'X-WP-Nonce': C.nonce } };
		if (body) { opt.headers['Content-Type'] = 'application/json'; opt.body = JSON.stringify(body); }
		return fetch(C.rest + path, opt).then(function (r) { if (!r.ok) { throw new Error(r.status); } return r.json(); });
	}

	/* --------------------------------------------------------------- toast */
	var toastEl, toastTimer;
	function toast(text, link, linkText) {
		if (!toastEl) {
			toastEl = document.createElement('div');
			toastEl.className = 'wbwfav-toast';
			toastEl.setAttribute('role', 'status');
			toastEl.setAttribute('aria-live', 'polite');
			document.body.appendChild(toastEl);
		}
		toastEl.textContent = text;
		if (link) {
			var a = document.createElement('a');
			a.href = link; a.textContent = linkText;
			toastEl.appendChild(document.createTextNode(' '));
			toastEl.appendChild(a);
		}
		toastEl.classList.add('is-on');
		clearTimeout(toastTimer);
		toastTimer = setTimeout(function () { toastEl.classList.remove('is-on'); }, 3200);
	}

	/* --------------------------------------------------------------- paint */
	function paintButton(b) {
		var id = Number(b.getAttribute('data-wbwfav'));
		var on = ids.indexOf(id) > -1;
		b.classList.toggle('is-saved', on);
		b.setAttribute('aria-pressed', on ? 'true' : 'false');
		var t = on ? C.i18n.remA11y : C.i18n.addA11y;
		b.setAttribute('aria-label', t);
		b.setAttribute('title', t);
		var l = b.querySelector('.wbwfav-label');
		if (l) { l.textContent = on ? C.i18n.saved : C.i18n.add; }
	}
	function paint(root) {
		(root || document).querySelectorAll('[data-wbwfav]').forEach(function (b) {
			if (!b.classList.contains('wbwfav-over')) { paintButton(b); }
		});
		document.querySelectorAll('[data-wbwfav-count]').forEach(function (n) { n.textContent = ids.length; });
		document.querySelectorAll('[data-wbwfav-list]').forEach(function (l) {
			var has = ids.length > 0;
			['[data-wbwfav-clear]', '[data-wbwfav-share]'].forEach(function (s) { var e = l.querySelector(s); if (e) { e.hidden = !has; } });
			var cmp = l.querySelector('[data-wbwfav-compare]');
			if (cmp) { cmp.hidden = ids.length < 2; }
			var items = l.querySelector('[data-wbwfav-items]');
			var empty = l.querySelector('[data-wbwfav-empty]');
			if (items && empty) { empty.hidden = !!items.querySelector('.wbwfav-item'); }
		});
	}

	/* --------------------------------------------------------------- saved page */
	function loadList() {
		document.querySelectorAll('[data-wbwfav-list] [data-wbwfav-items]').forEach(function (box) {
			if (C.logged) { paint(); return; }
			if (!ids.length) { box.innerHTML = ''; paint(); return; }
			box.classList.add('is-loading');
			api('cards?ids=' + ids.join(','), 'GET').then(function (res) {
				box.innerHTML = res.html || '';
				box.classList.remove('is-loading');
				// Forget properties that were deleted or unpublished.
				if (res.ids && res.ids.length !== ids.length) { ids = res.ids.map(Number); writeLocal(ids); }
				paint();
			}).catch(function () { box.classList.remove('is-loading'); paint(); });
		});
	}
	function removeCard(id) {
		document.querySelectorAll('[data-wbwfav-items] .wbwfav-item[data-id="' + id + '"]').forEach(function (it) {
			it.classList.add('is-leaving');
			setTimeout(function () {
				var grid = it.parentNode; it.remove();
				if (grid && !grid.querySelector('.wbwfav-item')) {
					var wrap = grid.closest('.wbwfav-grid'); if (wrap) { wrap.remove(); }
				}
				paint();
			}, 260);
		});
	}

	/* --------------------------------------------------------------- toggle */
	function toggle(btn) {
		var id = Number(btn.getAttribute('data-wbwfav'));
		var was = ids.indexOf(id) > -1;
		if (!C.logged && !C.guest) { toast(C.i18n.login, C.login, C.i18n.loginBtn); return; }
		if (was) { ids = ids.filter(function (x) { return x !== id; }); } else { ids.push(id); }
		if (ids.length > C.max) { ids = ids.slice(-C.max); }
		paint();
		if (btn.classList.contains('wbwfav-over') || (was && btn.closest('[data-wbwfav-items]'))) { removeCard(id); }
		btn.classList.add('is-pop');
		setTimeout(function () { btn.classList.remove('is-pop'); }, 400);
		var done = function () {
			if (was) { toast(C.i18n.removed); } else { toast(C.i18n.added, C.page, C.page ? C.i18n.view : ''); }
			document.dispatchEvent(new CustomEvent('wbwfav:change', { detail: { id: id, saved: !was, ids: ids.slice() } }));
		};
		if (!C.logged) { writeLocal(ids); done(); return; }
		btn.disabled = true;
		api('toggle', 'POST', { id: id }).then(function (res) {
			ids = (res.ids || []).map(Number); btn.disabled = false; paint(); done();
		}).catch(function () {
			btn.disabled = false;
			if (was) { ids.push(id); } else { ids = ids.filter(function (x) { return x !== id; }); }
			paint(); toast(C.i18n.error);
		});
	}

	document.addEventListener('click', function (e) {
		var b = e.target.closest('[data-wbwfav]');
		if (b) { e.preventDefault(); e.stopPropagation(); toggle(b); return; }
		var clr = e.target.closest('[data-wbwfav-clear]');
		if (clr) {
			e.preventDefault();
			if (!window.confirm(C.i18n.confirm)) { return; }
			var all = ids.slice(); ids = [];
			if (C.logged) { api('clear', 'POST', {}).catch(function () {}); } else { writeLocal(ids); }
			all.forEach(removeCard); paint(); toast(C.i18n.cleared);
			return;
		}
		var sh = e.target.closest('[data-wbwfav-share]');
		if (sh) {
			e.preventDefault();
			var url = location.origin + location.pathname + '?saved=' + ids.join(',');
			if (navigator.share) { navigator.share({ url: url }).catch(function () {}); } else if (navigator.clipboard) { navigator.clipboard.writeText(url).then(function () { toast(url); }); } else { window.prompt('', url); }
			return;
		}
		var cmp = e.target.closest('[data-wbwfav-compare]');
		if (cmp) {
			e.preventDefault();
			document.dispatchEvent(new CustomEvent('wbwcmp:set', { detail: { ids: ids.slice(-4) } }));
		}
	}, true);

	/* --------------------------------------------------------------- start */
	function start() {
		if (C.logged) {
			ids = (C.ids || []).map(Number);
			var guestList = readLocal();
			if (guestList.length) {
				// Move favorites saved before logging in to the account.
				api('merge', 'POST', { ids: guestList }).then(function (res) {
					ids = (res.ids || []).map(Number); writeLocal([]); paint();
					if (document.querySelector('[data-wbwfav-items]')) { location.reload(); }
				}).catch(function () {});
			}
		} else {
			ids = C.guest ? readLocal() : [];
		}
		paint();
		loadList();
		// Cards loaded later (AJAX pages, quick view) get the right heart state too.
		if ('MutationObserver' in window) {
			var t;
			new MutationObserver(function () { clearTimeout(t); t = setTimeout(function () { paint(); }, 60); }).observe(document.body, { childList: true, subtree: true });
		}
		window.addEventListener('storage', function (e) { if (e.key === KEY && !C.logged) { ids = readLocal(); paint(); } });
	}
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', start); } else { start(); }
})();
