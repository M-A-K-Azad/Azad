/* WBW Interactive Image: dashboard */
(function () {
	'use strict';
	var box = document.querySelector('.wbwii-admin'), links = box.querySelectorAll('.wbwii-navtabs a');
	function show() {
		var key = location.hash.slice(1), hit = box.querySelector('[data-panel="' + key.replace(/[^\w-]/g, '') + '"]') ? key : box.querySelector('[data-panel]').dataset.panel;
		box.querySelectorAll('[data-panel]').forEach(function (p) { p.hidden = p.dataset.panel !== hit; });
		links.forEach(function (a) { var on = a.hash === '#' + hit; a.classList.toggle('is-active', on); if (on) { a.setAttribute('aria-current', 'page'); } else { a.removeAttribute('aria-current'); } });
	}
	window.addEventListener('hashchange', function () { show(); window.scrollTo(0, 0); });
	show();
	box.addEventListener('click', function (e) {
		var a = e.target.closest('[data-all]');
		if (a) { box.querySelectorAll('[name="on[]"]').forEach(function (c) { c.checked = !!a.dataset.all; }); }
	});
	/* Style presets: add, remove, and a small picture that follows the colours. */
	var list = box.querySelector('[data-styles]');
	function rgb(h) { return [1, 3, 5].map(function (i) { return parseInt(h.substr(i, 2), 16); }); }
	function light(h) { return rgb(h).reduce(function (n, c, i) { c /= 255; return n + [0.2126, 0.7152, 0.0722][i] * (c <= 0.03928 ? c / 12.92 : Math.pow((c + 0.055) / 1.055, 2.4)); }, 0.05); }
	function contrast(a, b) { a = light(a); b = light(b); return Math.max(a, b) / Math.min(a, b); }
	function on(h) { var w = contrast('#ffffff', h); return w >= Math.min(4.5, contrast('#0b0f19', h)) ? '#ffffff' : '#0b0f19'; }
	function draw(li) {
		var v = {}, s = li.querySelector('.wbwii-sample').style, warn = [], name = function (i) { return li.querySelector('[data-c="' + i + '"]').parentNode.textContent.trim(); };
		li.querySelectorAll('[data-c]').forEach(function (i) { v[i.dataset.c] = i.value; });
		['', 'acc', 'bg', 'ink', 'soft', 'btn'].forEach(function (k, i) { if (k) { s.setProperty('--ii-' + k, v[i]); } });
		s.setProperty('--ii-r', (+v[6] || 0) + 'px');
		s.setProperty('--ii-on', on(v[1]));
		[[3, 2], [4, 2]].forEach(function (p) { if (contrast(v[p[0]], v[p[1]]) < 4.5) { warn.push(name(p[0]) + ' / ' + name(p[1])); } });
		li.querySelector('[data-warn]').textContent = warn.length ? list.dataset.low + ' (' + warn.join(', ') + ')' : '';
	}
	function count() { var n = list.children.length; box.querySelector('[data-none]').hidden = n > 0; box.querySelector('[data-new]').disabled = n >= +list.dataset.max; }
	if (list) {
		list.addEventListener('input', function (e) { var li = e.target.closest('[data-style]'); if (li && e.target.dataset.c) { draw(li); } });
		list.addEventListener('click', function (e) { if (e.target.closest('[data-del]')) { e.target.closest('[data-style]').remove(); count(); box.querySelector('[data-new]').focus(); } });
		box.querySelector('[data-new]').addEventListener('click', function () {
			var li = box.querySelector('[data-tpl]').content.firstElementChild.cloneNode(true), v = JSON.parse(box.querySelector('[data-from]').value), key = 'own' + Date.now().toString(36);
			li.querySelectorAll('[name]').forEach(function (i) { i.name = i.name.replace('KEY', key); });
			li.querySelectorAll('[data-c]').forEach(function (i) { i.value = v[i.dataset.c]; });
			list.appendChild(li);
			draw(li);
			count();
			li.querySelector('[type=text]').select();
		});
		list.querySelectorAll('[data-style]').forEach(draw);
		count();
	}
})();
