/* Settings tabs and the badge designer. */
jQuery(function ($) {
	'use strict';
	var form = document.getElementById('wbwpb-form');
	if (!form || !window.WBWPB_ADMIN) { return; }
	var D = JSON.parse(window.WBWPB_ADMIN.json), T = D.t, badges = D.badges, designs = D.designs, now = badges.length ? 0 : -1, dirty = false, filling = false;
	var $list = $('.wbwpb-list').attr('data-none', T.none), $edit = $('.wbwpb-edit'), $demo = $('.wbwpb-demo'), $over = $('.wbwpb-demo .wbwpb-over'), $note = $('.wbwpb-note');

	function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return '&#' + c.charCodeAt(0) + ';'; }); }
	function copy(o) { return JSON.parse(JSON.stringify(o)); }
	function text(b) {
		var t = b.text || D.hints[b.when];
		Object.keys(D.swap).forEach(function (k) { t = t.split(k).join(D.swap[k]); });
		return t.trim();
	}
	/* The same markup as WBWPB_Badges::html(). */
	function html(b, n) {
		var css = '', pic = b.look === 'image' && b.image && D.pics[b.image], cls = 'wbwpb-b wbwpb-s-' + (pic ? 'image' : b.shape) + ' wbwpb-a-' + b.anim + ' wbwpb-on-' + (b.anim === 'fade' ? 'always' : b.anim_on);
		Object.keys(D.vars).forEach(function (k) { if (b[k] !== '') { css += D.vars[k][0] + ':' + b[k] + D.vars[k][1] + ';'; } });
		css += '--wb-s:' + b.anim_s / 10 + 's';
		['shadow', 'upper', 'italic', 'm_hide'].forEach(function (k) { if (+b[k]) { cls += ' wbwpb-' + k; } });
		return '<span class="' + cls + (n === now && n !== undefined ? ' is-now' : '') + '" style="' + esc(css) + '"' + (n === undefined ? '' : ' data-n="' + n + '"') + '><span class="wbwpb-i">' + (pic ? '<img src="' + esc(pic) + '" alt="' + esc(text(b)) + '">' : '<span class="wbwpb-x">' + esc(text(b)) + '</span>') + '</span></span>';
	}
	function spot(b) { return b.shape === 'ribbon' && /c$/.test(b.place) && !(b.look === 'image' && b.image) ? 'tl' : b.place; }
	function name(b) { return b.name || text(b); }
	function changed() { dirty = true; $('#wbwpb-json').val(JSON.stringify({ badges: badges, designs: designs })); }

	/* ---- drawing */
	function draw() {
		var solo = $('.wbwpb-solo').prop('checked'), groups = {};
		badges.forEach(function (b, n) {
			if (n === now || (!solo && +b.on)) { (groups[spot(b)] = groups[spot(b)] || []).push(html(b, n)); }
		});
		$over.html(Object.keys(groups).map(function (p) { return '<span class="wbwpb-at wbwpb-' + p + '">' + groups[p].join('') + '</span>'; }).join(''));
	}
	function rows() {
		$list.html(badges.map(function (b, n) {
			return '<li class="wbwpb-row' + (n === now ? ' is-on' : '') + (+b.on ? '' : ' is-off') + '" data-n="' + n + '"><input type="checkbox" title="' + esc(T.onoff) + '" aria-label="' + esc(T.onoff + ': ' + name(b)) + '"' + (+b.on ? ' checked' : '') + '><button type="button" class="wbwpb-name"' + (n === now ? ' aria-current="true"' : '') + '>' + esc(name(b)) + '<small>' + esc(D.kinds[b.when] + ' · ' + D.places[spot(b)]) + '</small></button><span class="wbwpb-chip" aria-hidden="true">' + html(b) + '</span><span class="wbwpb-mv"><button type="button" data-d="-1" title="' + esc(T.up) + '" aria-label="' + esc(T.up + ': ' + name(b)) + '"' + (n ? '' : ' disabled') + '>↑</button><button type="button" data-d="1" title="' + esc(T.down) + '" aria-label="' + esc(T.down + ': ' + name(b)) + '"' + (n < badges.length - 1 ? '' : ' disabled') + '>↓</button></span></li>';
		}).join(''));
	}
	function light(hex) {
		var v = [1, 3, 5].map(function (i) { var c = parseInt(hex.substr(i, 2), 16) / 255; return c <= 0.03928 ? c / 12.92 : Math.pow((c + 0.055) / 1.055, 2.4); });
		return 0.2126 * v[0] + 0.7152 * v[1] + 0.0722 * v[2];
	}
	function contrast(a, b) { a = light(a); b = light(b); return (Math.max(a, b) + 0.05) / (Math.min(a, b) + 0.05); }
	function long(c) { return c.length === 4 ? '#' + c[1] + c[1] + c[2] + c[2] + c[3] + c[3] : c; }
	function notes() {
		var b = badges[now], say = [];
		if (!b) { return; }
		if (b.look === 'image' && !+b.image) { say.push(T.nopic); }
		if (b.look === 'text' && [b.bg].concat(b.bg2 || []).some(function (c) { return contrast(long(c), long(b.color)) < 3; })) { say.push(T.weak); }
		if (b.from && b.till && b.till <= b.from) { say.push(T.dates); } else if (b.till && b.till <= T.nowsite) { say.push(T.over); }
		$note.removeClass('is-ok').text(say.join(' '));
	}
	/* Fields that belong to another choice are hidden. */
	function conditions() {
		var b = badges[now], pic = b.look === 'image';
		$edit.find('tr[data-if]').each(function () {
			var c = this.getAttribute('data-if').split('=');
			this.hidden = c[1].split('|').indexOf(String(b[c[0]])) < 0 || (pic && c[0] === 'shape');
		});
		var ribbon = b.shape === 'ribbon' && !pic;
		$edit.find('[data-b="x"],[data-b="y"],[data-b="turn"]').closest('tr').prop('hidden', ribbon);
	}
	function fill() {
		var b = badges[now];
		$edit.prop('hidden', !b);
		if (!b) { return; }
		filling = true;
		$('.wbwpb-edit-t').text(name(b));
		$edit.find('[data-b]').each(function () {
			var key = this.getAttribute('data-b'), v = b[key], $f = $(this);
			if (this.type === 'checkbox') { this.checked = !!+v;
			} else if (this.multiple) {
				if ($f.hasClass('wc-product-search')) { $f.empty(); v.forEach(function (id) { $f.append(new Option(D.names[id] || '#' + id, id, true, true)); }); } else { $f.val(v.map(String)); }
				$f.trigger('change.select2');
			} else if ($f.hasClass('wbwpb-color')) {
				if (v) { $f.wpColorPicker('color', v); } else { $f.val('').closest('.wp-picker-container').find('.wp-color-result').css('background-color', ''); }
			} else { $f.val(v); }
			if (key === 'image') { thumb(D.pics[v]); }
			if (key === 'text') { this.placeholder = D.hints[b.when]; }
		});
		filling = false;
		conditions();
		notes();
	}
	function thumb(src) { $('.wbwpb-pickimg img').attr('src', src || '').prop('hidden', !src); $('.wbwpb-unpick').prop('hidden', !src); }
	function select(n) { now = n; rows(); fill(); draw(); }
	function set(key, v) {
		if (filling || !badges[now] || JSON.stringify(badges[now][key]) === JSON.stringify(v)) { return; }
		badges[now][key] = v;
		changed(); rows(); draw(); conditions(); notes();
		$('.wbwpb-edit-t').text(name(badges[now]));
		if (key === 'when') { $edit.find('[data-b="text"]').attr('placeholder', D.hints[v]); }
	}

	/* ---- fields */
	$('.wbwpb-color').wpColorPicker({
		change: function (e, ui) { set(e.target.getAttribute('data-b'), ui.color.toString()); },
		clear: function (e) { var i = $(e.target).closest('.wp-picker-container').find('.wbwpb-color')[0]; if (i) { set(i.getAttribute('data-b'), i.getAttribute('data-default-color')); } }
	});
	$edit.on('input change', '[data-b]', function () {
		var key = this.getAttribute('data-b'), v = this.value;
		if ($(this).hasClass('wbwpb-color')) { return; }
		if (this.type === 'checkbox') { v = this.checked ? 1 : 0;
		} else if (this.multiple) {
			v = ($(this).val() || []).map(Number);
			$(this).find('option:selected').each(function () { D.names[this.value] = this.text; });
		} else if (this.type === 'number' && this.max !== '') {
			if (v === '') { return; }
			v = Math.min(+this.max, Math.max(+this.min, Math.round(+v)));
		} else if (key === 'image') { v = +v; }
		set(key, v);
	});
	$('.wbwpb-pick').on('click', function () {
		var frame = wp.media({ title: T.choose, button: { text: T.use }, library: { type: 'image' }, multiple: false });
		frame.on('select', function () {
			var a = frame.state().get('selection').first().toJSON();
			D.pics[a.id] = a.sizes && a.sizes.medium ? a.sizes.medium.url : a.url;
			$edit.find('[data-b="image"]').val(a.id);
			thumb(D.pics[a.id]);
			set('image', a.id);
		});
		frame.open();
	});
	$('.wbwpb-unpick').on('click', function () { $edit.find('[data-b="image"]').val(0); thumb(''); set('image', 0); });

	/* ---- list */
	function move(from, to) {
		var chosen = badges[now];
		badges.splice(to, 0, badges.splice(from, 1)[0]);
		now = badges.indexOf(chosen);
		changed(); rows(); draw();
	}
	$list.on('click', '.wbwpb-name', function () { select(+$(this).closest('li').attr('data-n')); });
	$list.on('change', 'input', function () {
		var n = +$(this).closest('li').attr('data-n');
		badges[n].on = this.checked ? 1 : 0;
		changed(); rows(); draw();
		$list.find('li').eq(n).find('input').trigger('focus');
	});
	$list.on('click', '[data-d]', function () {
		var n = +$(this).closest('li').attr('data-n'), d = +this.getAttribute('data-d');
		move(n, n + d);
		var $b = $list.find('li').eq(n + d).find('[data-d="' + d + '"]');
		($b.prop('disabled') ? $list.find('li').eq(n + d).find('.wbwpb-name') : $b).trigger('focus');
	});
	$list.sortable({ axis: 'y', items: 'li', cancel: 'input,[data-d]', distance: 6, update: function (e, ui) { move(+ui.item.attr('data-n'), ui.item.index()); } });

	/* ---- add, copy, keep, delete */
	function id() { return 'b' + Math.random().toString(36).slice(2, 10); }
	function add(b) { b = copy(b); b.id = id(); b.on = 1; badges.push(b); changed(); select(badges.length - 1); }
	function gallery() {
		$('.wbwpb-cards').html(D.ready.map(function (b, n) { return [b, 'r', n]; }).concat(designs.map(function (b, n) { return [b, 'd', n]; })).map(function (x) {
			var b = x[0];
			return '<div class="wbwpb-card"><button type="button" data-from="' + x[1] + '" data-i="' + x[2] + '"><span class="wbwpb-mini" aria-hidden="true"><span class="wbwpb-at wbwpb-' + spot(b) + '">' + html(b) + '</span></span>' + esc(name(b)) + '</button>' + (x[1] === 'd' ? '<button type="button" class="wbwpb-rm" data-rm="' + x[2] + '" aria-label="' + esc(T.delD + ' ' + name(b)) + '">×</button>' : '') + '</div>';
		}).join(''));
	}
	function toggle(on) { $('.wbwpb-gallery').prop('hidden', !on); $('.wbwpb-add').attr('aria-expanded', on); }
	$('.wbwpb-add').on('click', function () { gallery(); toggle($('.wbwpb-gallery').prop('hidden')); });
	$('.wbwpb-cards').on('click', '[data-from]', function () {
		add((this.getAttribute('data-from') === 'r' ? D.ready : designs)[+this.getAttribute('data-i')]);
		toggle(false);
		$list.find('.is-on .wbwpb-name').trigger('focus');
	}).on('click', '[data-rm]', function () {
		if (window.confirm(T.delD)) { designs.splice(+this.getAttribute('data-rm'), 1); changed(); gallery(); }
	});
	$('.wbwpb-copy').on('click', function () { var b = copy(badges[now]); b.name = name(b) + ' (' + T.copy + ')'; add(b); });
	$('.wbwpb-keep').on('click', function () {
		var b = copy(badges[now]);
		b.id = id(); b.name = name(b);
		designs.push(b); changed(); gallery();
		$note.addClass('is-ok').text(T.saved);
	});
	$('.wbwpb-del').on('click', function () {
		if (!window.confirm(T.del)) { return; }
		badges.splice(now, 1);
		changed(); select(Math.min(now, badges.length - 1));
		$('.wbwpb-add').trigger('focus');
	});

	/* ---- preview */
	$('.wbwpb-solo').on('change', draw);
	$('.wbwpb-back').on('change', function () { $('.wbwpb-demo-pic')[0].className = 'wbwpb-demo-pic is-' + this.value; });
	$('[data-size]').on('click', function () {
		var me = this;
		$('[data-size]').each(function () { $(this).toggleClass('is-on', this === me).attr('aria-pressed', this === me); });
		$demo.toggleClass('is-phone', this.getAttribute('data-size') === 'phone');
	});
	/* Drag a badge to one of the seven places, and near its edges to an exact distance. */
	$over.on('pointerdown', '.wbwpb-b', function (e) {
		var n = +this.getAttribute('data-n'), el, sx = e.clientX, sy = e.clientY, moved = false, area = $over[0].getBoundingClientRect(), box;
		e.preventDefault();
		if (n !== now) { select(n); }
		el = $over.find('[data-n="' + n + '"]')[0];
		box = el.getBoundingClientRect();
		function go(v) {
			if (!moved && Math.abs(v.clientX - sx) + Math.abs(v.clientY - sy) < 5) { return; }
			moved = true;
			$demo.addClass('is-drag');
			el.style.translate = (v.clientX - sx) + 'px ' + (v.clientY - sy) + 'px';
		}
		function stop(v) {
			window.removeEventListener('pointermove', go); window.removeEventListener('pointerup', stop); window.removeEventListener('pointercancel', stop);
			$demo.removeClass('is-drag');
			if (!moved) { return; }
			var l = box.left + v.clientX - sx - area.left, t = box.top + v.clientY - sy - area.top, r = area.width - l - box.width, d = area.height - t - box.height;
			var cx = (l + box.width / 2) / area.width, cy = (t + box.height / 2) / area.height, h = cx < 0.36 ? 'l' : cx > 0.64 ? 'r' : 'c', w = cy < 0.36 && h !== 'c' ? 't' : cy > 0.64 && h !== 'c' ? 'b' : cy < 0.33 ? 't' : cy > 0.67 ? 'b' : 'c';
			if (w === 'c') { if (h === 'c') { w = 'c'; } else { w = cy < 0.5 ? 't' : 'b'; } }
			var b = badges[now], k = parseFloat(getComputedStyle($demo[0]).getPropertyValue('--wbwpb-k')) || 1;
			function px(x) { return Math.max(-40, Math.min(200, Math.round(x / k))); }
			if (b.shape === 'ribbon' && b.look === 'text') { h = h === 'c' ? 'l' : h; w = w === 'c' ? 't' : w; }
			b.place = w + h;
			if (h !== 'c') { b.x = px(h === 'l' ? l : r); }
			if (w !== 'c') { b.y = px(w === 't' ? t : d); }
			changed(); rows(); fill(); draw();
		}
		window.addEventListener('pointermove', go); window.addEventListener('pointerup', stop); window.addEventListener('pointercancel', stop);
	});

	/* ---- tabs */
	var $tabs = $('.wbwpb-navtabs a'), $panels = $('[data-panel]');
	function show(tab) {
		if (!$panels.filter('[data-panel="' + tab + '"]').length) { tab = 'badges'; }
		$tabs.each(function () {
			var on = this.hash === '#' + tab;
			$(this).toggleClass('is-active', on);
			if (on) { this.setAttribute('aria-current', 'true'); } else { this.removeAttribute('aria-current'); }
		});
		$panels.each(function () { this.hidden = this.getAttribute('data-panel') !== tab; });
		$('.wbwpb-save').prop('hidden', tab === 'how-to');
		$('.wbwpb-preview').prop('hidden', tab !== 'badges');
		$('.wbwpb-body').toggleClass('is-wide', tab !== 'badges');
		/* options.php returns to this address, so saving keeps the open tab. */
		var $ref = $(form).find('input[name="_wp_http_referer"]');
		$ref.val($ref.val().replace(/[&?]wbwpb_note=\w+/, '').split('#')[0] + '#' + tab);
	}
	$tabs.on('click', function (e) { e.preventDefault(); history.replaceState(null, '', this.hash); show(this.hash.slice(1)); });
	show(location.hash.slice(1));

	$(form).on('input change', '[data-key]', function () {
		dirty = true;
		if (this.getAttribute('data-key') === 'gap') { document.documentElement.style.setProperty('--wbwpb-gap', this.value + 'px'); }
		if (this.getAttribute('data-key') === 'm_scale') { document.documentElement.style.setProperty('--wbwpb-m', this.value / 100); }
	}).on('submit', function () { dirty = false; });
	$('#wbwpb-reset').on('submit', function () { var ok = window.confirm(T.reset); dirty = dirty && !ok; return ok; });
	window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
	select(now);
});
