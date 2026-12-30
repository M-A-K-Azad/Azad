/* The vehicle drop-downs: every choice loads the next ones. The vehicle is remembered in this browser only.
   Without JavaScript the button does the same, one step at a time. */
(function () {
	'use strict';
	var W = window.WBWQQ, T = window.WBWQQ_FIT, KEY = 'wbw_vehicle', PARTS = ['year', 'make', 'model', 'trim', 'engine'];
	var each = function (list, f) { [].forEach.call(list, f); };
	var store = {
		get: function () { try { var v = JSON.parse(localStorage.getItem(KEY)); return v && v.model ? v : null; } catch (e) { return null; } },
		set: function (v) { try { localStorage.setItem(KEY, JSON.stringify(v)); } catch (e) { /* storage is switched off */ } },
		clear: function () { try { localStorage.removeItem(KEY); } catch (e) { /* storage is switched off */ } }
	};
	function ask(v, item) {
		var q = PARTS.filter(function (p) { return v[p]; }).map(function (p) { return '&' + p + '=' + encodeURIComponent(v[p]); }).join('');
		return fetch(W.ajax + '?action=wbwqq_fit' + q + (item ? '&item=' + item : ''), { credentials: 'same-origin' }).then(function (r) { if (!r.ok) { throw new Error(r.status); } return r.json(); });
	}
	function selects(box) {
		var form = box.closest('form'), s = {}, turn = 0;
		each(box.querySelectorAll('select'), function (c) { s[c.getAttribute('data-part')] = c; });
		var api = {
			value: function () { var v = {}; PARTS.forEach(function (p) { v[p] = s[p].value; }); return v; },
			load: function (v) {
				var me = ++turn;
				box.setAttribute('aria-busy', 'true');
				return ask(v).then(function (r) {
					if (me !== turn) { return null; }
					box.removeAttribute('aria-busy');
					PARTS.forEach(function (p) {
						var c = s[p], open = p === 'trim' || p === 'engine', list = r.lists[p];
						c.textContent = '';
						c.add(new Option(open ? T.any : T.pick, ''));
						list.forEach(function (x) { c.add(new Option(x, x)); });
						c.value = r.chosen[p];
						c.disabled = !list.length;
						c.parentNode.hidden = open && !list.length;
					});
					return r;
				}).catch(function () { box.removeAttribute('aria-busy'); return null; });
			}
		};
		box.wbwqqYmm = api;
		box.addEventListener('change', function (e) {
			var p = e.target.getAttribute('data-part'), v = api.value();
			PARTS.slice(PARTS.indexOf(p) + 1).forEach(function (x) { if (!(p === 'trim' && x === 'engine')) { v[x] = ''; } });
			api.load(v);
			box.dispatchEvent(new CustomEvent('wbwqq:vehicle', { bubbles: true }));
		});
		var now = api.value(), saved = store.get();
		if (now.model) { store.set(now); }
		/* The chosen vehicle also fills a search form, but the search itself waits for the visitor. */
		else if (saved && !(form && form.getAttribute('data-wbwqq-vehicle') !== null)) { api.load(saved); }
	}
	W.on('[data-wbwqq-ymm]', selects);

	W.on('[data-wbwqq-vehicle]', function (f) {
		var api = f.querySelector('[data-wbwqq-ymm]').wbwqqYmm, item = f.getAttribute('data-item'), mine = f.querySelector('.wbwqq-mine'), box = f.querySelector('[data-answer]');
		function show(label) { mine.hidden = !label; mine.querySelector('strong').textContent = label || ''; }
		function answer(v) {
			box.innerHTML = '';
			box.textContent = T.wait;
			return ask(v, item).then(function (r) {
				show(r.label);
				/* Made and escaped by the plugin on this website. */
				box.innerHTML = r.html;
				if (r.label) { store.set(r.chosen); }
			}).catch(function () { box.textContent = T.failed; });
		}
		f.addEventListener('wbwqq:vehicle', function () { if (box) { box.innerHTML = ''; } });
		f.addEventListener('submit', function (e) {
			var v = api.value();
			if (!v.model && !(f.querySelector('input[type=search]') && f.querySelector('input[type=search]').value.trim())) {
				e.preventDefault();
				var first = ['year', 'make', 'model'].map(function (p) { return f.querySelector('[data-part=' + p + ']'); }).filter(function (c) { return !c.value; })[0];
				if (first) { first.setCustomValidity(T.choose); first.reportValidity(); first.addEventListener('change', function () { first.setCustomValidity(''); }, { once: true }); setTimeout(function () { first.setCustomValidity(''); }, 3000); }
				return;
			}
			if (v.model) { store.set(v); }
			if (item) { e.preventDefault(); answer(v); return; }
			each(f.elements, function (c) { if (c.name && c.name.indexOf('wbwqq_') === 0 && !c.value) { c.disabled = true; setTimeout(function () { if (c.options ? c.options.length > 1 : true) { c.disabled = false; } }, 500); } });
		});
		mine.querySelector('[data-clear]').addEventListener('click', function (e) {
			store.clear();
			if (!item && /[?&]wbwqq_model=/.test(location.search)) { return; }
			e.preventDefault();
			show('');
			if (box) { box.innerHTML = ''; }
			api.load({}).then(function () { f.querySelector('[data-part=year]').focus(); });
		});
		var saved = store.get();
		if (saved && !api.value().model) {
			api.load(saved).then(function (r) {
				if (!r || !r.chosen.model) { return; }
				show(r.label || PARTS.map(function (p) { return r.chosen[p]; }).filter(Boolean).join(' '));
				if (item) { answer(r.chosen); }
			});
		}
	});
})();
