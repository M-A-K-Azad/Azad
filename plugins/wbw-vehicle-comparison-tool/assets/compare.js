/* Loads the next step of the comparison without a page reload. Everything also works without this file. */
(function () {
	'use strict';
	var box = null, busy = null, timer = 0;

	function each(list, fn) { Array.prototype.forEach.call(list, fn); }
	function say(root, text) {
		var s = root.querySelector('[role=status]');
		s.textContent = '';
		setTimeout(function () { s.textContent = text; }, 60);
	}

	/* Print, copy and share only exist with JavaScript. */
	function ready(root) {
		each(root.querySelectorAll('[data-wbwvc-copy],[data-wbwvc-print]'), function (b) { b.hidden = false; });
		each(root.querySelectorAll('[data-wbwvc-share]'), function (b) { b.hidden = !navigator.share; });
		models(root);
	}

	/* The list of models follows the make; years follow both. */
	function models(root) {
		var form = root.querySelector('.wbwvc-form');
		if (!form) { return; }
		var rows = JSON.parse(form.getAttribute('data-rows')), make = form.elements.vc_make, model = form.elements.vc_model, year = form.elements.vc_year;
		if (!model.wbwvcAll) { model.wbwvcAll = model.innerHTML; year.wbwvcAll = year.innerHTML; }
		var m = model.value, y = year.value;
		model.innerHTML = model.wbwvcAll;
		if (make.value) {
			var name = make.options[make.selectedIndex].text;
			each(model.querySelectorAll('optgroup'), function (g) { if (g.label !== name) { g.parentNode.removeChild(g); } });
		}
		model.value = m;
		if (model.selectedIndex < 0) { model.value = ''; }
		year.innerHTML = year.wbwvcAll;
		each(year.querySelectorAll('option'), function (o) {
			if (o.value && !rows.some(function (r) { return (!make.value || r[0] === make.value) && (!model.value || r[1] === model.value) && String(r[2]) === o.value; })) { o.parentNode.removeChild(o); }
		});
		year.value = y;
		if (year.selectedIndex < 0) { year.value = ''; }
	}

	/* part: the CSS class of what is replaced. Falls back to a normal page load. */
	function load(root, url, part, after) {
		if (busy) { busy.abort(); }
		var c = busy = new AbortController();
		root.setAttribute('aria-busy', 'true');
		fetch(url, { signal: c.signal, credentials: 'same-origin' }).then(function (r) {
			if (!r.ok) { throw new Error(r.status); }
			return r.text();
		}).then(function (html) {
			var next = new DOMParser().parseFromString(html, 'text/html').getElementById(root.id);
			var from = next && next.querySelector(part), to = root.querySelector(part);
			if (!from || !to) { throw new Error('part'); }
			to.innerHTML = from.innerHTML;
			root.removeAttribute('aria-busy');
			if (part === '.wbwvc-in') { ready(root); }
			after();
		}).catch(function (e) {
			if (e.name !== 'AbortError') { location.href = url; if (url.split('#')[0] === location.href.split('#')[0]) { location.reload(); } }
		});
	}

	function go(root, url, push) {
		load(root, url, '.wbwvc-in', function () {
			if (push) { history.pushState({ wbwvc: 1 }, '', url); }
			var pick = root.querySelector('.wbwvc-picker h3'), count = root.querySelector('.wbwvc-count');
			var to = pick && /[?&]vc_at=/.test(url) ? pick : count;
			if (to) { to.focus({ preventScroll: true }); }
			var top = (to || root).getBoundingClientRect().top;
			if (top < 0 || top > window.innerHeight * 0.7) { (to || root).scrollIntoView({ block: 'start' }); }
			if (count) { say(root, count.textContent); }
		});
	}

	function search(root) {
		var form = root.querySelector('.wbwvc-form'), q = new URLSearchParams(new FormData(form)).toString();
		load(root, form.action.split('#')[0].split('?')[0] + '?' + q + '#' + root.id, '.wbwvc-results', function () {
			say(root, root.querySelector('.wbwvc-found').textContent);
		});
	}

	function print(root) {
		var copy = document.createElement('div');
		copy.className = 'wbwvc-paper';
		copy.appendChild(root.cloneNode(true));
		copy.firstChild.removeAttribute('id');
		document.body.appendChild(copy);
		document.documentElement.classList.add('wbwvc-printing');
		var done = function () {
			document.documentElement.classList.remove('wbwvc-printing');
			if (copy.parentNode) { copy.parentNode.removeChild(copy); }
			window.removeEventListener('afterprint', done);
		};
		window.addEventListener('afterprint', done);
		window.print();
	}

	document.addEventListener('click', function (e) {
		var t = e.target.closest ? e.target.closest('.wbwvc a[data-wbwvc-go],.wbwvc button[type=button]') : null;
		if (!t) { return; }
		var root = t.closest('.wbwvc'), text = JSON.parse(root.getAttribute('data-text') || '{}');
		if (t.hasAttribute('data-wbwvc-go')) {
			if (e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) { return; }
			e.preventDefault();
			if (t.classList.contains('wbwvc-turn')) {
				load(root, t.href, '.wbwvc-results', function () {
					var f = root.querySelector('.wbwvc-found');
					f.tabIndex = -1;
					f.focus();
				});
			} else { go(root, t.href, true); }
		} else if (t.hasAttribute('data-wbwvc-print')) {
			print(root);
		} else if (t.hasAttribute('data-wbwvc-share')) {
			navigator.share({ title: t.getAttribute('data-title'), url: t.getAttribute('data-wbwvc-share') }).catch(function () {});
		} else if (t.hasAttribute('data-wbwvc-copy')) {
			var url = t.getAttribute('data-wbwvc-copy'), old = t.wbwvcOld || (t.wbwvcOld = t.textContent);
			var ok = function () {
				t.textContent = text.copied;
				say(root, text.copied);
				setTimeout(function () { t.textContent = old; }, 2500);
			};
			/* Without permission or https: show the link, ready to copy. */
			var no = function () {
				var label = root.querySelector('.wbwvc-url') || t.parentNode.appendChild(document.createElement('label'));
				label.className = 'wbwvc-url';
				label.textContent = text.copy + ' ';
				var input = label.appendChild(document.createElement('input'));
				input.type = 'text';
				input.readOnly = true;
				input.value = url;
				input.focus();
				input.select();
			};
			if (navigator.clipboard && window.isSecureContext) { navigator.clipboard.writeText(url).then(ok, no); } else { no(); }
		}
	});
	document.addEventListener('submit', function (e) {
		if (e.target.classList.contains('wbwvc-form')) { e.preventDefault(); clearTimeout(timer); search(e.target.closest('.wbwvc')); }
	});
	document.addEventListener('input', function (e) {
		if (e.target.name !== 'vc_s' || !e.target.closest('.wbwvc-form')) { return; }
		var root = e.target.closest('.wbwvc');
		clearTimeout(timer);
		timer = setTimeout(function () { search(root); }, 350);
	});
	document.addEventListener('change', function (e) {
		if (e.target.tagName !== 'SELECT' || !e.target.closest('.wbwvc-form')) { return; }
		var root = e.target.closest('.wbwvc');
		models(root);
		clearTimeout(timer);
		search(root);
	});
	window.addEventListener('popstate', function () {
		if (box) { go(box, location.href, false); }
	});

	function start() {
		each(document.querySelectorAll('.wbwvc[id]'), function (root) {
			ready(root);
			if (root.querySelector('.wbwvc-count')) { box = root; }
		});
	}
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', start); } else { start(); }
})();
