/* List, settings and chart editor. The previews are made by the server with the code of the store. */
jQuery(function ($) {
	'use strict';
	if (!window.WBWSZ_ADMIN) { return; }
	var D = JSON.parse(window.WBWSZ_ADMIN.json), T = D.t, $form = $('#wbwsz-form'), $chart = $('#wbwsz-chart'), frame = $('.wbwsz-stage')[0], $box = $('.wbwsz-stagebox');
	var phone = false, part = 'popup', turn = 0, timer = 0, dirty = false, C = null, now = 0;

	function el(tag, attrs, text) { var e = document.createElement(tag); Object.keys(attrs || {}).forEach(function (k) { if (attrs[k] !== null) { e.setAttribute(k, attrs[k]); } }); if (text !== undefined) { e.textContent = text; } return e; }
	function copy(o) { return JSON.parse(JSON.stringify(o)); }

	/* ---- preview */
	function fit() {
		var w = phone ? 390 : 1040, h = phone ? 760 : 800, room = phone ? Math.min(300, $box.parent().width()) : $box.parent().width(), s = room / w;
		$box.css({ width: room, height: h * s });
		$(frame).css({ width: w, height: h, transform: 'scale(' + s + ')' });
	}
	function draw() {
		var mine = ++turn, send = C ? [{ name: 'data', value: JSON.stringify(C) }] : $form.serializeArray().filter(function (x) { return x.name.indexOf('wbwsz_options') === 0; });
		send.push({ name: 'action', value: 'wbwsz_preview' }, { name: 'nonce', value: D.nonce }, { name: 'open', value: now });
		$.post(D.ajax, send).done(function (r) {
			if (mine !== turn) { return; }
			$('.wbwsz-fail').text(r && r.success ? '' : T.fail);
			if (r && r.success) { frame.srcdoc = part === 'button' ? r.data.replace('<body>', '<body class="is-button">') : r.data; }
		}).fail(function () { if (mine === turn) { $('.wbwsz-fail').text(T.fail); } });
	}
	function redraw() { clearTimeout(timer); timer = setTimeout(draw, 300); }
	function press($group, b) { $group.find('button').each(function () { var on = this === b; $(this).toggleClass('is-on', on).attr('aria-pressed', on); }); }
	function show(p) { if (part !== p) { part = p; press($('[data-part]').parent(), $('[data-part="' + p + '"]')[0]); } }
	$('[data-size]').on('click', function () { phone = $(this).data('size') === 'phone'; press($(this).parent(), this); fit(); draw(); });
	$('[data-part]').on('click', function () { show($(this).data('part')); draw(); });
	$(window).on('resize', fit);

	/* ---- pictures */
	$('.wbwsz-pickimg').each(function () {
		var $p = $(this), key = $p.data('pic');
		function set(id, url) { C[key] = id; $p.find('img').attr('src', url || '').prop('hidden', !url); $p.find('.wbwsz-unpick').prop('hidden', !id); }
		$p.data('set', set);
		$p.find('.button').on('click', function () {
			var media = wp.media({ title: T.choose, button: { text: T.use }, library: { type: 'image' }, multiple: false });
			media.on('select', function () { var a = media.state().get('selection').first().toJSON(); set(a.id, a.sizes && a.sizes.medium ? a.sizes.medium.url : a.url); touched(); });
			media.open();
		});
		$p.find('.wbwsz-unpick').on('click', function () { set(0, ''); touched(); });
	});

	/* ================================================================ list and settings */
	if ($form.length) {
		var $tabs = $('.wbwsz-navtabs a'), $panels = $('[data-panel]');
		var tab = function (id) {
			if (!$panels.filter('[data-panel="' + id + '"]').length) { id = 'charts'; }
			$tabs.each(function () { var on = this.hash === '#' + id; $(this).toggleClass('is-active', on); if (on) { this.setAttribute('aria-current', 'true'); } else { this.removeAttribute('aria-current'); } });
			$panels.each(function () { this.hidden = this.getAttribute('data-panel') !== id; });
			$('.wbwsz-save').prop('hidden', !/general|design|advanced/.test(id));
			$('.wbwsz-preview').prop('hidden', id !== 'design');
			$('.wbwsz-body').toggleClass('is-wide', id !== 'design');
			if (id === 'design') { fit(); draw(); }
			/* options.php returns to this address, so saving keeps the open tab. */
			var $ref = $form.find('input[name="_wp_http_referer"]');
			$ref.val($ref.val().replace(/[&?]wbwsz_note=\w+/, '').split('#')[0] + '#' + id);
		};
		$tabs.on('click', function (e) { e.preventDefault(); history.replaceState(null, '', this.hash); tab(this.hash.slice(1)); });
		$(window).on('hashchange', function () { tab(location.hash.slice(1)); });

		$('.wbwsz-color').wpColorPicker({ change: function (e) { show(/c_btn/.test(e.target.id) ? 'button' : 'popup'); redraw(); }, clear: redraw });
		$form.on('input change', '[data-key]', function () { if (!$(this).hasClass('wbwsz-color')) { show(/^(btn|icon|f_btn|t_button)$/.test($(this).data('key')) ? 'button' : 'popup'); redraw(); } });
		$('[data-design]').on('click', function () {
			var want = $.extend({}, D.defaults, D.designs[$(this).data('design')]);
			$form.find('[data-panel="design"] [data-key]').each(function () {
				var v = want[$(this).data('key')];
				if (this.type === 'checkbox') { this.checked = !!+v; } else if ($(this).hasClass('wbwsz-color')) { $(this).wpColorPicker('color', v); } else { this.value = v; }
			});
			show('popup');
			redraw();
		});
		$('#wbwsz-reset').on('submit', function () { return window.confirm(T.reset); });
		$('.wbwsz-acts .is-del').on('click', function () { return window.confirm(T.del); });

		var $rows = $('.wbwsz-list tbody');
		var order = function () {
			$rows.children().each(function (i) { $(this).find('[data-go=up]').prop('disabled', i === 0); $(this).find('[data-go=down]').prop('disabled', i === $rows.children().length - 1); });
		};
		var store = function () {
			order();
			$.post(D.ajax, { action: 'wbwsz_order', nonce: D.nonce, ids: $rows.children().map(function () { return $(this).data('id'); }).get() }).fail(function () { window.alert(T.order); });
		};
		if ($rows.length) {
			$rows.sortable({ axis: 'y', cancel: 'a,button,code', update: store, helper: function (e, tr) { tr.children().each(function () { $(this).width($(this).width()); }); return tr; } });
			$rows.on('click', '[data-go]', function () {
				var $r = $(this).closest('tr'), up = $(this).data('go') === 'up';
				if (up) { $r.prev().before($r); } else { $r.next().after($r); }
				store();
				if (this.disabled) { $r.find('[data-go]').not(this).trigger('focus'); } else { this.focus(); }
			});
			order();
		}
		$('.wbwsz-find').on('input', function () { var q = this.value.trim().toLowerCase(); $rows.children().each(function () { this.hidden = q !== '' && this.textContent.toLowerCase().indexOf(q) < 0; }); });
		tab(location.hash.slice(1));
	}

	/* ================================================================ editor */
	if (!$chart.length) { return; }
	var MAXR = 300, MAXC = 40, $grid = $('.wbwsz-gridbox');

	function touched() { dirty = true; warn(); redraw(); }
	function warn() {
		var none = C.on && C.who === 'rules' && !(C.cats.length + C.tags.length + C.brands.length + C.ids.length);
		$('.wbwsz-warn').text(none ? T.norule : '');
	}
	function table() { return C.tables[now]; }
	function label(t, i) { return t.name || T.table.replace('%d', i + 1); }

	/* Every field with data-c belongs to the value of the same name. */
	$chart.on('input change', '[data-c]', function () {
		var key = $(this).data('c'), v = this.type === 'checkbox' ? (this.checked ? 1 : 0) : this.multiple ? ($(this).val() || []).map(Number) : this.value;
		if (JSON.stringify(C[key]) === JSON.stringify(v)) { return; }
		var was = C[key];
		C[key] = v;
		if (key === 'who') { who(); }
		if (key === 'figure') { figure(was); }
		if (key === 'button' || key === 'place') { show('button'); } else if (!/^(on|who|cats|tags|brands|ids|cats_not|ids_not)$/.test(key)) { show('popup'); }
		touched();
	});
	function who() { $('[data-who]').each(function () { this.hidden = this.getAttribute('data-who').split(' ').indexOf(C.who) < 0; }); }

	/* ---- tables */
	function tabsT(focus) {
		var $l = $('.wbwsz-tlist').empty();
		C.tables.forEach(function (t, i) { $l.append($(el('button', { type: 'button', role: 'tab', 'aria-selected': i === now, tabindex: i === now ? 0 : -1, 'data-t': i }, label(t, i)))); });
		$('.wbwsz-table1').prop('hidden', !C.tables.length);
		$('.wbwsz-addt').prop('disabled', C.tables.length >= 20);
		if (focus) { $l.children().eq(now).trigger('focus'); }
	}
	function openT(i, focus) {
		now = Math.max(0, Math.min(i, C.tables.length - 1));
		tabsT(focus);
		var t = table();
		if (!t) { return; }
		$('#wbwsz-tname').val(t.name);
		$('#wbwsz-tnote').val(t.note);
		$('#wbwsz-tland').val(t.countries).trigger('change.select2');
		grid();
	}
	function small(text, name, go, off) { var b = el('button', { type: 'button', 'aria-label': name, title: name, 'data-g': go }, text); b.disabled = !!off; return b; }
	function grid() {
		var t = table(), tab1 = el('table', { 'class': 'wbwsz-grid' }), head = el('tr'), body = el('tbody'), thead = el('thead');
		t.cols.forEach(function (c, x) {
			var th = el('th', { scope: 'col' }), sel = el('select', { 'data-u': x, 'aria-label': T.unit }), tools = el('div', { 'class': 'wbwsz-ct' });
			th.appendChild(el('input', { type: 'text', 'data-h': x, value: c.h, maxlength: 200, placeholder: T.head, 'aria-label': T.head + ' ' + (x + 1) }));
			Object.keys(D.units).forEach(function (u) { var o = el('option', { value: u }, D.units[u]); o.selected = u === c.u; sel.appendChild(o); });
			tools.appendChild(sel);
			tools.appendChild(small('←', T.left, 'left:' + x, x === 0));
			tools.appendChild(small('→', T.right, 'right:' + x, x === t.cols.length - 1));
			tools.appendChild(small('×', T.delC, 'delc:' + x, t.cols.length < 2));
			th.appendChild(tools);
			head.appendChild(th);
		});
		head.appendChild(el('td'));
		thead.appendChild(head);
		t.rows.forEach(function (r, y) {
			var tr = el('tr');
			r.forEach(function (v, x) { var td = el('td'); td.appendChild(el('input', { type: 'text', 'data-y': y, 'data-x': x, value: v, maxlength: 200, 'aria-label': T.cell.replace('%1$d', y + 1).replace('%2$d', x + 1) })); tr.appendChild(td); });
			var last = el('td', { 'class': 'wbwsz-rt' });
			last.appendChild(small('↑', T.up, 'up:' + y, y === 0));
			last.appendChild(small('↓', T.down, 'down:' + y, y === t.rows.length - 1));
			last.appendChild(small('×', T.delR, 'delr:' + y));
			tr.appendChild(last);
			body.appendChild(tr);
		});
		tab1.appendChild(thead);
		tab1.appendChild(body);
		$grid.empty().append(tab1);
		$('.wbwsz-addr').prop('disabled', t.rows.length >= MAXR);
		$('.wbwsz-addc').prop('disabled', t.cols.length >= MAXC);
	}
	function cell(y, x) { var i = $grid.find('[data-y="' + y + '"][data-x="' + x + '"]')[0]; if (i) { i.focus(); i.select(); } return !!i; }
	function addRow() { var t = table(); if (t.rows.length < MAXR) { t.rows.push(t.cols.map(function () { return ''; })); } }
	function addCol() { var t = table(); if (t.cols.length < MAXC) { t.cols.push({ h: '', u: '' }); t.rows.forEach(function (r) { r.push(''); }); } }
	function swap(a, i, j) { var x = a[i]; a[i] = a[j]; a[j] = x; }
	function change() { grid(); show('popup'); touched(); }

	$grid.on('input change', 'input,select', function () {
		var t = table(), d = this.dataset;
		if (d.h !== undefined) { t.cols[d.h].h = this.value; } else if (d.u !== undefined) { t.cols[d.u].u = this.value; } else { t.rows[d.y][d.x] = this.value; }
		show('popup');
		touched();
	});
	$grid.on('click', '[data-g]', function () {
		var a = this.dataset.g.split(':'), i = +a[1], t = table(), again = this.dataset.g;
		if (a[0] === 'delc') { t.cols.splice(i, 1); t.rows.forEach(function (r) { r.splice(i, 1); }); }
		if (a[0] === 'delr') { t.rows.splice(i, 1); }
		if (a[0] === 'left' || a[0] === 'right') { var x = a[0] === 'left' ? i - 1 : i + 1; swap(t.cols, i, x); t.rows.forEach(function (r) { swap(r, i, x); }); again = a[0] + ':' + x; }
		if (a[0] === 'up' || a[0] === 'down') { var y = a[0] === 'up' ? i - 1 : i + 1; swap(t.rows, i, y); again = a[0] + ':' + y; }
		change();
		var b = $grid.find('[data-g="' + again + '"]')[0];
		if (b && !b.disabled) { b.focus(); } else { ($grid.find('[data-g^="' + a[0] + '"]:enabled').last()[0] || $('.wbwsz-addr')[0]).focus(); }
	});
	/* Enter goes down and makes a new row at the end; the arrows go up and down. */
	$grid.on('keydown', 'input', function (e) {
		var d = this.dataset, y = d.y === undefined ? -1 : +d.y, x = d.y === undefined ? +d.h : +d.x;
		if (e.key === 'Enter') {
			e.preventDefault();
			if (!cell(y + 1, x) && table().rows.length < MAXR) { addRow(); change(); cell(y + 1, x); }
		} else if (e.key === 'ArrowDown') { if (cell(y + 1, x)) { e.preventDefault(); } } else if (e.key === 'ArrowUp' && y > -1) { e.preventDefault(); if (!cell(y - 1, x)) { $grid.find('[data-h="' + x + '"]').trigger('focus'); } }
	});
	/* Text from a spreadsheet: tabs between cells, quotes around cells with line breaks. */
	function parse(text, sep) {
		var rows = [[]], v = '', q = false, i, c;
		text = text.replace(/^\uFEFF/, '').replace(/\r\n?/g, '\n').replace(/\n+$/, '');
		for (i = 0; i < text.length; i++) {
			c = text[i];
			if (q) { if (c === '"') { if (text[i + 1] === '"') { v += '"'; i++; } else { q = false; } } else { v += c === '\n' ? ' ' : c; } } else if (c === '"' && v === '') { q = true; } else if (c === sep) { rows[rows.length - 1].push(v.trim()); v = ''; } else if (c === '\n') { rows[rows.length - 1].push(v.trim()); v = ''; rows.push([]); } else { v += c; }
		}
		rows[rows.length - 1].push(v.trim());
		return rows;
	}
	$grid.on('paste', 'input', function (e) {
		var text = (e.originalEvent.clipboardData || window.clipboardData).getData('text');
		if (!/[\t\n]/.test(text.replace(/\s+$/, ''))) { return; }
		e.preventDefault();
		var d = this.dataset, y0 = d.y === undefined ? -1 : +d.y, x0 = d.y === undefined ? +d.h : +d.x, t = table();
		parse(text, '\t').forEach(function (r, y) {
			r.forEach(function (v, x) {
				while (t.cols.length <= x0 + x && t.cols.length < MAXC) { addCol(); }
				while (t.rows.length <= y0 + y && t.rows.length < MAXR) { addRow(); }
				if (x0 + x >= t.cols.length) { return; }
				v = v.slice(0, 200);
				if (y0 + y < 0) { t.cols[x0 + x].h = v; } else if (t.rows[y0 + y]) { t.rows[y0 + y][x0 + x] = v; }
			});
		});
		change();
		if (y0 < 0) { $grid.find('[data-h="' + x0 + '"]').trigger('focus'); } else { cell(y0, x0); }
	});
	$('.wbwsz-tlist').on('click', 'button', function () { openT(+this.dataset.t, true); show('popup'); redraw(); }).on('keydown', function (e) {
		var go = { ArrowRight: 1, ArrowLeft: -1 }[e.key];
		if (go) { e.preventDefault(); openT((now + go + C.tables.length) % C.tables.length, true); redraw(); }
	});
	$('.wbwsz-addt').on('click', function () {
		var like = table();
		C.tables.push(like ? { name: '', countries: [], cols: copy(like.cols), rows: like.rows.map(function (r) { return r.map(function (v, i) { return i ? '' : v; }); }), note: '' } : { name: '', countries: [], cols: [{ h: '', u: '' }, { h: '', u: '' }], rows: [['', ''], ['', '']], note: '' });
		openT(C.tables.length - 1);
		$('#wbwsz-tname').trigger('focus');
		show('popup');
		touched();
	});
	$('.wbwsz-delt').on('click', function () { if (window.confirm(T.delT)) { C.tables.splice(now, 1); openT(now); touched(); $('.wbwsz-addt').trigger('focus'); } });
	$('.wbwsz-addr').on('click', function () { addRow(); change(); cell(table().rows.length - 1, 0); });
	$('.wbwsz-addc').on('click', function () { addCol(); change(); $grid.find('[data-h="' + (table().cols.length - 1) + '"]').trigger('focus'); });
	$('.wbwsz-turn').on('click', function () {
		var t = table(), all = [t.cols.map(function (c) { return c.h; })].concat(t.rows), units = t.cols.slice(1).map(function (c) { return c.u; });
		if (all.length > MAXC) { return; }
		var side = all[0].map(function (v, x) { return all.map(function (r) { return r[x]; }); });
		var one = units.length && units.every(function (u) { return u === units[0]; }) ? units[0] : '';
		if (!one && units.some(Boolean)) { side.slice(1).forEach(function (r, i) { if (units[i]) { r[0] += ' (' + D.units[units[i]] + ')'; } }); }
		t.cols = side[0].map(function (h, i) { return { h: h, u: i ? one : '' }; });
		t.rows = side.slice(1);
		change();
	});
	$('.wbwsz-csvin').on('click', function () { $('.wbwsz-csvfile').val('').trigger('click'); });
	$('.wbwsz-csvfile').on('change', function () {
		var f = this.files[0];
		if (!f || f.size > 1e6) { if (f) { window.alert(T.badcsv); } return; }
		f.text().then(function (text) {
			var first = text.split(/\r?\n/)[0], sep = ['\t', ';', ','].sort(function (a, b) { return first.split(b).length - first.split(a).length; })[0], rows = parse(text, sep).filter(function (r) { return r.join('') !== ''; }), n = Math.min(MAXC, Math.max.apply(null, rows.map(function (r) { return r.length; }).concat(0)));
			if (rows.length < 2 || !n || /\u0000/.test(text)) { window.alert(T.badcsv); return; }
			var t = table(), pad = function (r) { var out = []; for (var i = 0; i < n; i++) { out.push((r[i] || '').slice(0, 200)); } return out; };
			/* "Chest (cm)" becomes the heading Chest with the unit cm. */
			t.cols = pad(rows[0]).map(function (h) { var m = /^(.*?)\s*\((cm|mm|in|kg|lb)\)$/i.exec(h); return m ? { h: m[1], u: m[2].toLowerCase() } : { h: h, u: '' }; });
			t.rows = rows.slice(1, MAXR + 1).map(pad);
			change();
		});
	});
	$('.wbwsz-csvout').on('click', function () {
		/* A sign in front keeps spreadsheets from reading a cell as a formula. */
		var t = table(), q = function (v) { v = String(v); if (/^[=+@]/.test(v)) { v = "'" + v; } return /[",\n]/.test(v) ? '"' + v.replace(/"/g, '""') + '"' : v; };
		var text = [t.cols.map(function (c) { return q(c.h + (c.u ? ' (' + c.u + ')' : '')); })].concat(t.rows.map(function (r) { return r.map(q); })).map(function (r) { return r.join(','); }).join('\r\n');
		var a = el('a', { href: URL.createObjectURL(new Blob(['\uFEFF' + text], { type: 'text/csv' })), download: ((C.title || 'size-chart') + '-' + label(t, now)).toLowerCase().replace(/[^\w\u00C0-\uFFFF]+/g, '-') + '.csv' });
		document.body.appendChild(a);
		a.click();
		a.remove();
	});
	$('#wbwsz-tname').on('input', function () { table().name = this.value; $('.wbwsz-tlist').children().eq(now).text(label(table(), now)); touched(); });
	$('#wbwsz-tnote').on('input', function () { table().note = this.value; touched(); });
	$('#wbwsz-tland').on('change', function (e) { if (table() && !(e.namespace === 'select2')) { table().countries = $(this).val() || []; touched(); } });

	/* ---- steps */
	function steps() {
		var $s = $('.wbwsz-steps1').empty();
		C.steps.forEach(function (s, i) {
			var li = el('li'), box = el('div'), x = el('textarea', { rows: 2, 'data-s': i + ':x', placeholder: T.text, 'aria-label': T.text + ' ' + String.fromCharCode(65 + i), maxlength: 1000 }, s.x), tools = el('div', { 'class': 'wbwsz-rt' });
			li.appendChild(el('b', {}, String.fromCharCode(65 + i)));
			box.appendChild(el('input', { type: 'text', 'data-s': i + ':t', value: s.t, placeholder: T.title, 'aria-label': T.title + ' ' + String.fromCharCode(65 + i), maxlength: 200 }));
			box.appendChild(x);
			li.appendChild(box);
			tools.appendChild(small('↑', T.up, 'up:' + i, i === 0));
			tools.appendChild(small('↓', T.down, 'down:' + i, i === C.steps.length - 1));
			tools.appendChild(small('×', T.delS, 'del:' + i));
			li.appendChild(tools);
			$s.append(li);
		});
		$('.wbwsz-adds').prop('disabled', C.steps.length >= 12);
		$('.wbwsz-figown').prop('hidden', C.figure !== 'own');
	}
	function figure(was) {
		var usual = D.figures[C.figure];
		if (usual) {
			var old = D.figures[was] || [], own = C.steps.some(function (s, i) { return !old[i] || old[i].t !== s.t || old[i].x !== s.x; });
			if (!C.steps.length || !own || window.confirm(T.steps)) { C.steps = copy(usual); }
		}
		steps();
	}
	$('.wbwsz-steps1').on('input', '[data-s]', function () { var a = this.dataset.s.split(':'); C.steps[a[0]][a[1]] = this.value; show('popup'); touched(); }).on('click', '[data-g]', function () {
		var a = this.dataset.g.split(':'), i = +a[1];
		if (a[0] === 'del') { C.steps.splice(i, 1); } else { swap(C.steps, i, a[0] === 'up' ? i - 1 : i + 1); }
		steps();
		touched();
		$('.wbwsz-adds').trigger('focus');
	});
	$('.wbwsz-adds').on('click', function () { C.steps.push({ t: '', x: '' }); steps(); $('.wbwsz-steps1 input').last().trigger('focus'); });

	/* ---- start */
	function begin(chart) {
		C = chart;
		var $land = $('#wbwsz-tland');
		Object.keys(D.countries).forEach(function (k) { $land.append(new Option($('<i>').html(D.countries[k]).text(), k)); });
		$('.wbwsz-body').prop('hidden', false);
		$chart.find('[data-c]').each(function () { var k = $(this).data('c'); if (k === 'title') { this.value = C.title; } else if (!this.multiple && this.type !== 'checkbox') { this.value = C[k]; } });
		$('.wbwsz-pickimg').each(function () { var k = $(this).data('pic'); $(this).data('set')(C[k], D.pics ? D.pics[k] : ''); });
		who();
		steps();
		openT(0);
		warn();
		fit();
		draw();
	}
	if (D.chart) { begin(D.chart); } else {
		D.templates.forEach(function (t) {
			var b = el('button', { type: 'button', 'data-tpl': t.id }), first = t.chart.tables[0], mini = el('span', { 'class': 'wbwsz-mini', 'aria-hidden': 'true' });
			if (first) { [first.cols.map(function (c) { return c.h; })].concat(first.rows).slice(0, 4).forEach(function (r) { var line = el('span'); r.slice(0, 4).forEach(function (v) { line.appendChild(el('i', {}, v)); }); mini.appendChild(line); }); } else { mini.innerHTML = '<svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="m3 17 5-5 4 4 3-3 6 5"/><circle cx="15.5" cy="9" r="1.5"/></svg>'; }
			b.appendChild(mini);
			b.appendChild(el('strong', {}, t.name));
			$('.wbwsz-cards').append(b);
		});
		$('.wbwsz-cards').on('click', 'button', function () {
			var id = this.dataset.tpl, t = D.templates.filter(function (x) { return x.id === id; })[0];
			$('.wbwsz-start').prop('hidden', true);
			begin($.extend(copy(t.chart), { title: id === 'blank' || id === 'image' ? '' : t.name, on: 1 }));
			dirty = true;
			window.scrollTo(0, 0);
			$('#wbwsz-title').trigger('focus');
		});
	}
	$chart.on('submit', function () { this.elements.data.value = JSON.stringify(C); dirty = false; });
	$chart.on('keydown', 'input', function (e) { if (e.key === 'Enter') { e.preventDefault(); } });
	window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
});
