/* WBW Property Search and Filter – instant AJAX results, URL sync, chips, drawer. */
(function () {
	'use strict';
	var C = window.WBWPS || { rest: '', licensed: false, params: [], i18n: {} };

	function params(form, extra) {
		var p = new URLSearchParams();
		if (form) {
			new FormData(form).forEach(function (v, k) {
				if (v === '' || v === null) { return; }
				if (k === 'amenities[]') { p.append('amenities[]', v); } else { p.set(k, v); }
			});
		}
		Object.keys(extra || {}).forEach(function (k) { if (extra[k] !== '' && extra[k] != null) { p.set(k, extra[k]); } else { p.delete(k); } });
		return p;
	}

	function pageUrl(p) {
		var u = new URL(location.href);
		C.params.forEach(function (k) { u.searchParams.delete(k); u.searchParams.delete(k + '[]'); });
		p.forEach(function (v, k) { u.searchParams.append(k, v); });
		return u.toString();
	}

	function init(box) {
		var form = box.querySelector('.wbw-ps-form');
		var results = box.querySelector('.wbw-ps-results');
		var ajax = C.licensed && results && box.getAttribute('data-results') === '1';
		var instant = box.getAttribute('data-instant') === '1';
		var ctrl, state = { sort: '', pg: '' };
		var sortSel = box.querySelector('.wbw-ps-sort select');
		if (sortSel) { state.sort = sortSel.value === 'featured' ? '' : sortSel.value; }

		function go(reset) {
			if (reset) { state.pg = ''; }
			var p = params(form, { sort: state.sort, pg: state.pg });
			if (!ajax) {
				if (form && form.getAttribute('action')) { location.href = form.getAttribute('action').split('?')[0] + '?' + p.toString(); }
				else { location.href = pageUrl(p); }
				return;
			}
			if (ctrl) { ctrl.abort(); }
			ctrl = 'AbortController' in window ? new AbortController() : null;
			var q = new URLSearchParams(p);
			q.set('r_layout', box.getAttribute('data-r-layout')); q.set('r_cols', box.getAttribute('data-r-cols')); q.set('r_per', box.getAttribute('data-r-per'));
			box.classList.add('is-loading');
			fetch(C.rest + '?' + q.toString(), { signal: ctrl ? ctrl.signal : undefined, credentials: 'same-origin' })
				.then(function (r) { if (!r.ok) { throw new Error(r.status); } return r.json(); })
				.then(function (res) {
					results.querySelector('.wbw-ps-items > div').innerHTML = res.html;
					results.querySelector('.wbw-ps-count').textContent = res.label;
					results.querySelector('.wbw-ps-chips').innerHTML = res.chips;
					results.querySelector('.wbw-ps-pages').innerHTML = res.pager;
					history.replaceState(null, '', pageUrl(p));
					var badge = box.querySelector('.wbw-ps-badge');
					if (badge) { var n = 0; p.forEach(function (v, k) { if (k !== 'sort' && k !== 'pg') { n++; } }); badge.textContent = n; badge.hidden = !n; }
					box.classList.remove('is-loading');
				})
				.catch(function (e) { if (e.name !== 'AbortError') { box.classList.remove('is-loading'); console.warn(C.i18n.error, e); } });
		}

		if (form) {
			form.addEventListener('submit', function (e) { e.preventDefault(); go(true); closeDrawer(); });
			if (ajax && instant) {
				form.addEventListener('change', function (e) { if (e.target.name !== 'keyword') { go(true); } });
				var kw = form.querySelector('[name=keyword]'), t;
				if (kw) { kw.addEventListener('input', function () { clearTimeout(t); t = setTimeout(function () { go(true); }, 450); }); }
			}
			// Rent prices when "For Rent" is chosen.
			form.addEventListener('change', function (e) {
				if (e.target.name !== 'purpose') { return; }
				var pair = form.querySelector('.wbw-ps-f-price');
				if (!pair) { return; }
				var list = JSON.parse(pair.getAttribute(/rent/.test(e.target.value) ? 'data-rent' : 'data-sale'));
				pair.querySelectorAll('select').forEach(function (s) {
					var first = s.options[0].outerHTML, cur = s.value, html = first;
					Object.keys(list).forEach(function (k) { html += '<option value="' + k + '">' + list[k] + '</option>'; });
					s.innerHTML = html; s.value = list[cur] ? cur : '';
				});
			}, true);
			var reset = form.querySelector('.wbw-ps-reset');
			if (reset) {
				reset.addEventListener('click', function (e) { e.preventDefault(); clearForm(); state.sort = ''; go(true); });
			}
			var more = form.querySelector('.wbw-ps-more-btn');
			if (more) {
				var adv = form.querySelector('.wbw-ps-adv');
				more.addEventListener('click', function () { adv.hidden = !adv.hidden; more.setAttribute('aria-expanded', String(!adv.hidden)); more.classList.toggle('is-open', !adv.hidden); });
				if ([].some.call(adv.querySelectorAll('input,select'), function (i) { return (i.type === 'checkbox' || i.type === 'radio') ? (i.checked && i.value) : i.value; })) { adv.hidden = false; more.classList.add('is-open'); }
			}
		}

		function clearForm() {
			if (!form) { return; }
			form.querySelectorAll('input,select').forEach(function (i) {
				if (i.type === 'checkbox') { i.checked = false; }
				else if (i.type === 'radio') { i.checked = i.value === ''; }
				else { i.value = ''; }
			});
		}

		if (sortSel) { sortSel.addEventListener('change', function () { state.sort = sortSel.value; go(true); }); }

		box.addEventListener('click', function (e) {
			var chip = e.target.closest('.wbw-ps-chip');
			if (chip && form) {
				var k = chip.getAttribute('data-remove');
				if (k === '*') { clearForm(); }
				else if (k.indexOf('amenities:') === 0) { var c = form.querySelector('input[name="amenities[]"][value="' + k.slice(10) + '"]'); if (c) { c.checked = false; } }
				else { form.querySelectorAll('[name="' + k + '"]').forEach(function (i) { if (i.type === 'radio') { i.checked = i.value === ''; } else if (i.type === 'checkbox') { i.checked = false; } else { i.value = ''; } }); }
				go(true);
				return;
			}
			var a = e.target.closest('.wbw-ps-pages a');
			if (a && ajax) {
				e.preventDefault();
				var m = a.href.match(/[?&]pg=(\d+)/);
				state.pg = m ? m[1] : '';
				go(false);
				box.scrollIntoView({ behavior: 'smooth', block: 'start' });
			}
		});

		/* mobile drawer (sidebar layout) */
		var dbtn = box.querySelector('.wbw-ps-drawer-btn'), side = box.querySelector('.wbw-ps-side');
		function closeDrawer() { if (side) { box.classList.remove('drawer-open'); if (dbtn) { dbtn.setAttribute('aria-expanded', 'false'); } document.documentElement.classList.remove('wbw-ps-lock'); } }
		if (dbtn && side) {
			dbtn.addEventListener('click', function () { box.classList.add('drawer-open'); dbtn.setAttribute('aria-expanded', 'true'); document.documentElement.classList.add('wbw-ps-lock'); var f = side.querySelector('input,select,button'); if (f) { f.focus(); } });
			box.querySelector('.wbw-ps-drawer-x').addEventListener('click', closeDrawer);
			document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { closeDrawer(); } });
		}
	}

	function boot() { document.querySelectorAll('.wbw-ps').forEach(function (b) { if (!b._wbw) { b._wbw = 1; init(b); } }); }
	if (document.readyState !== 'loading') { boot(); } else { document.addEventListener('DOMContentLoaded', boot); }
})();
