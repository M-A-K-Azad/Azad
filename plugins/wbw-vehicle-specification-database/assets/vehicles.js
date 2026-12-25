/* Models and years that fit the chosen make, short search addresses, and the picture gallery.
   Without JavaScript the search still works and the thumbnails open the pictures. */
(function () {
	'use strict';

	function filters(form) {
		var rows = JSON.parse(form.getAttribute('data-rows') || '[]');
		var make = form.elements.vs_make, model = form.elements.vs_model, year = form.elements.vs_year, sort = form.elements.vs_sort;
		var groups = model ? [].map.call(model.querySelectorAll('optgroup'), function (g) { return g.cloneNode(true); }) : [];
		var years = year ? [].map.call(year.options, function (o) { return o.cloneNode(true); }).slice(1) : [];

		/* Keeps the first line ("All models") and the choice, when it still fits. */
		function fill(select, nodes) {
			var now = select.value;
			while (select.children.length > 1) { select.removeChild(select.lastChild); }
			nodes.forEach(function (n) { n = n.cloneNode(true); [].forEach.call(n.querySelectorAll ? n.querySelectorAll('option') : [], function (o) { o.removeAttribute('selected'); }); n.removeAttribute('selected'); select.appendChild(n); });
			select.value = now;
			if (select.selectedIndex < 0) { select.selectedIndex = 0; }
		}
		function update() {
			var m = make ? make.value : '';
			if (model) {
				var name = m ? make.options[make.selectedIndex].text : '';
				fill(model, groups.filter(function (g) { return !m || g.label === name; }));
			}
			if (year) {
				var ok = {};
				rows.forEach(function (r) {
					if ((!m || r[0] === m) && (!model || !model.value || r[1].toLowerCase() === model.value.toLowerCase())) { ok[r[2]] = 1; }
				});
				fill(year, years.filter(function (o) { return ok[o.value]; }));
			}
		}
		[make, model].forEach(function (s) { if (s) { s.addEventListener('change', update); } });
		update();

		form.addEventListener('submit', function () {
			var off = [].filter.call(form.elements, function (f) { return f.name && f.name.indexOf('vs_') === 0 && (!f.value.trim() || (f === sort && f.value === f.getAttribute('data-default'))); });
			off.forEach(function (f) { f.disabled = true; });
			setTimeout(function () { off.forEach(function (f) { f.disabled = false; }); }, 500);
		});
	}

	function gallery(box) {
		var img = box.querySelector('.wbwvs-main img'), links = box.querySelectorAll('.wbwvs-thumbs a');
		[].forEach.call(links, function (a) {
			a.addEventListener('click', function (e) {
				if (e.ctrlKey || e.metaKey || e.shiftKey) { return; }
				e.preventDefault();
				img.removeAttribute('srcset');
				img.removeAttribute('sizes');
				img.removeAttribute('width');
				img.removeAttribute('height');
				img.src = a.href;
				img.alt = a.getAttribute('data-alt');
				[].forEach.call(links, function (l) { l.removeAttribute('aria-current'); });
				a.setAttribute('aria-current', 'true');
			});
		});
	}

	function start() {
		[].forEach.call(document.querySelectorAll('.wbwvs-form:not([data-on]),.wbwvs-gallery:not([data-on])'), function (el) {
			el.setAttribute('data-on', '');
			(el.tagName === 'FORM' ? filters : gallery)(el);
		});
	}
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', start); } else { start(); }
	document.addEventListener('wbwvs:refresh', start);
})();
