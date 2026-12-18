/* WBW Orbit Search – settings: tabs, icon manager, colour pickers and live preview. */
(function ($) {
	'use strict';
	var A = window.WBWOS_ADMIN || {};
	var LIB = A.library || {};
	var T = A.i18n || {};
	var $json = $('#wbwos-icons-json');
	var $list = $('#wbwos-icons');
	var $pv = $('#wbwosSearch');
	var icons = [];
	try { icons = JSON.parse($json.val()) || []; } catch (e) { icons = []; }
	var DEFAULT = ['pen', 'eraser', 'highlighter', 'clip', 'pencil', 'sharpener', 'clipboard'];
	var editing = -1; // index being changed, -1 = add new

	function esc(s) {
		return String(s).replace(/[&<>"']/g, function (m) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]; });
	}
	function iconHTML(icon, cls) {
		if (icon.type === 'image') { return '<img class="' + cls + '" src="' + esc(icon.value) + '" alt="">'; }
		var l = LIB[icon.value];
		return l ? l.svg.replace('<svg ', '<svg class="' + cls + '" ') : '';
	}
	function label(icon) {
		if (icon.type === 'image') { return icon.value.split('/').pop().split('?')[0]; }
		return LIB[icon.value] ? LIB[icon.value].label : icon.value;
	}

	/* ---------- tabs ---------- */
	function showTab(id) {
		var $t = $('.wbwos-tabs a[href="#' + id + '"]');
		if (!$t.length) { return; }
		$('.wbwos-tabs a').removeClass('is-active');
		$t.addClass('is-active');
		$('.wbwos-panel').removeClass('is-active').filter('[data-panel="' + id + '"]').addClass('is-active');
		$('.wbwos-save').toggle(id !== 'how-to');
	}
	$('.wbwos-tabs a').on('click', function (e) {
		e.preventDefault();
		var id = this.getAttribute('href').slice(1);
		showTab(id);
		history.replaceState(null, '', '#' + id);
	});
	if (location.hash) { showTab(location.hash.slice(1)); }

	/* ---------- icon list ---------- */
	function sync() {
		$json.val(JSON.stringify(icons));
		$('#wbwos-count').text(icons.length);
		renderList();
		renderOrbit();
	}
	function renderList() {
		$list.html(icons.map(function (ic, i) {
			return '<div class="wbwos-icon" data-i="' + i + '">' +
				'<span class="wbwos-icon-n">' + (i + 1) + '</span>' +
				'<button type="button" class="wbwos-icon-img" title="' + esc(T.change || 'Change') + '">' + iconHTML(ic, '') + '</button>' +
				'<span class="wbwos-icon-l">' + esc(label(ic)) + '</span>' +
				'<span class="wbwos-icon-b"><button type="button" class="button-link wbwos-change">' + esc(T.change || 'Change') + '</button>' +
				'<button type="button" class="button-link wbwos-remove">' + esc(T.remove || 'Remove') + '</button></span></div>';
		}).join(''));
	}
	$list.sortable({
		items: '.wbwos-icon',
		tolerance: 'pointer',
		placeholder: 'wbwos-icon wbwos-icon-ph',
		update: function () {
			var next = [];
			$list.children('.wbwos-icon').each(function () { next.push(icons[+this.getAttribute('data-i')]); });
			icons = next;
			sync();
		}
	});
	$list.on('click', '.wbwos-change, .wbwos-icon-img', function () {
		editing = +$(this).closest('.wbwos-icon').attr('data-i');
		openPicker();
	});
	$list.on('click', '.wbwos-remove', function () {
		icons.splice(+$(this).closest('.wbwos-icon').attr('data-i'), 1);
		sync();
	});
	function canAdd() {
		if (icons.length >= (A.max || 40)) { window.alert(T.max || 'Maximum reached'); return false; }
		return true;
	}
	$('#wbwos-add-builtin').on('click', function () { if (canAdd()) { editing = -1; openPicker(); } });
	$('#wbwos-add-upload').on('click', function () { if (canAdd()) { editing = -1; openMedia(); } });
	$('#wbwos-reset').on('click', function () {
		icons = DEFAULT.map(function (v) { return { type: 'builtin', value: v }; });
		sync();
	});
	function put(icon) {
		if (editing > -1 && icons[editing]) { icons[editing] = icon; } else { icons.push(icon); }
		sync();
	}

	/* ---------- icon picker (built-in library) ---------- */
	var $picker = $('#wbwos-picker');
	function renderPicker(q) {
		q = (q || '').toLowerCase();
		var groups = {};
		Object.keys(LIB).forEach(function (id) {
			var l = LIB[id];
			if (q && (l.label + ' ' + l.group + ' ' + id).toLowerCase().indexOf(q) === -1) { return; }
			(groups[l.group] = groups[l.group] || []).push(id);
		});
		$('#wbwos-picker-b').html(Object.keys(groups).map(function (g) {
			return '<h3>' + esc(g) + '</h3><div class="wbwos-picker-g">' + groups[g].map(function (id) {
				return '<button type="button" class="wbwos-pick" data-id="' + esc(id) + '">' + LIB[id].svg + '<span>' + esc(LIB[id].label) + '</span></button>';
			}).join('') + '</div>';
		}).join(''));
	}
	function openPicker() {
		renderPicker('');
		$('#wbwos-picker-q').val('');
		$picker.prop('hidden', false);
		setTimeout(function () { $('#wbwos-picker-q').trigger('focus'); }, 30);
	}
	function closePicker() { $picker.prop('hidden', true); }
	$('#wbwos-picker-q').on('input', function () { renderPicker(this.value); });
	$picker.on('click', '.wbwos-pick', function () {
		put({ type: 'builtin', value: this.getAttribute('data-id') });
		closePicker();
	});
	$picker.on('click', function (e) { if (e.target === this) { closePicker(); } });
	$('.wbwos-picker-x').on('click', closePicker);
	$(document).on('keydown', function (e) { if (e.key === 'Escape' && !$picker.prop('hidden')) { closePicker(); } });
	$('#wbwos-picker-upload').on('click', function () { closePicker(); openMedia(); });

	/* ---------- media library upload ---------- */
	var frame = null;
	function openMedia() {
		if (!window.wp || !wp.media) { return; }
		if (!frame) {
			frame = wp.media({ title: T.choose || 'Choose an orbit icon', button: { text: T.use || 'Use this image' }, library: { type: 'image' }, multiple: false });
			frame.on('select', function () {
				var a = frame.state().get('selection').first().toJSON();
				var url = (a.sizes && a.sizes.thumbnail && a.mime !== 'image/svg+xml') ? a.sizes.thumbnail.url : a.url;
				put({ type: 'image', value: url });
			});
		}
		frame.open();
	}

	/* ---------- preview orbit ---------- */
	var orbit = $pv.find('.wbwos-orbit')[0], els = [], g = null, raf = 0;
	var reduce = window.matchMedia('(prefers-reduced-motion:reduce)').matches;
	function renderOrbit() {
		if (!orbit) { return; }
		var show = $('input[name$="[orbit]"]').is(':checked');
		orbit.innerHTML = show ? icons.map(function (ic) { return iconHTML(ic, 'wbwos-ic'); }).join('') : '';
		els = [].slice.call(orbit.children);
		g = null;
	}
	function measure() {
		if (!els.length) { return false; }
		var w = orbit.clientWidth, h = orbit.clientHeight;
		if (!w || !h) { return false; }
		var r = h / 2, s = Math.max(0, w - 2 * r);
		g = { w: w, h: h, r: r, s: s, half: Math.PI * r, L: 2 * s + 2 * Math.PI * r, sz: parseFloat(getComputedStyle(els[0]).width) || 30 };
		return true;
	}
	function point(d) {
		d = ((d % g.L) + g.L) % g.L; var a;
		if (d < g.s) { return [g.r + d, 0]; }
		if (d < g.s + g.half) { a = (d - g.s) / g.r; return [g.r + g.s + g.r * Math.sin(a), g.r - g.r * Math.cos(a)]; }
		if (d < 2 * g.s + g.half) { return [g.r + g.s - (d - g.s - g.half), g.h]; }
		a = (d - 2 * g.s - g.half) / g.r; return [g.r - g.r * Math.sin(a), g.r + g.r * Math.cos(a)];
	}
	function frameLoop(t) {
		if (!g) { measure(); }
		if (g) {
			var lap = +$('#wbwos-speed').val() || 24;
			var base = reduce ? 0 : (t / 1000) * (g.L / lap), gap = g.L / els.length, half = g.sz / 2;
			for (var i = 0; i < els.length; i++) {
				var p = point(base + i * gap);
				els[i].style.transform = 'translate3d(' + (p[0] - half).toFixed(1) + 'px,' + (p[1] - half).toFixed(1) + 'px,0)';
			}
		}
		raf = requestAnimationFrame(frameLoop);
	}
	$(window).on('resize', function () { g = null; });

	/* ---------- live controls ---------- */
	function setVar(k, v) { if ($pv[0]) { $pv[0].style.setProperty(k, v); } }
	$('#wbwos-size').on('input', function () { $(this).next('output').text(this.value); setVar('--wbwos-ic', this.value + 'px'); g = null; });
	$('#wbwos-speed').on('input', function () { $(this).next('output').text(this.value); });
	$('#wbwos-maxw').on('input', function () { setVar('--wbwos-max', this.value + 'px'); g = null; });
	$('input[name$="[orbit]"]').on('change', renderOrbit);
	$('[data-pv="button"]').on('input', function () { $pv.find('[data-pv-text="button"]').text(this.value); });
	$('[data-pv="hints"]').on('input', function () { $pv.find('.wbwos-input').attr('placeholder', (this.value.split('\n')[0] || '').trim()); });

	function ring() {
		var c = $('.wbwos-color[data-var="ring"]').map(function () { return this.value; }).get().filter(Boolean);
		if (c.length) { c.push(c[0]); setVar('--wbwos-ring', c.join(',')); }
	}
	$('.wbwos-color').wpColorPicker({
		change: function (e, ui) {
			this.value = ui.color.toString();
			var v = this.getAttribute('data-var');
			if (v === 'ring') { ring(); } else if (v) { setVar(v, this.value); if (v === '--wbwos-btn1') { setVar('--wbwos-brand', this.value); } }
		}
	});

	renderList();
	renderOrbit();
	raf = requestAnimationFrame(frameLoop);
})(jQuery);
