/* The field editor: list on the left, settings of the chosen field on the right. Everything is kept as JSON until "Save changes". */
jQuery(function ($) {
	'use strict';
	var D = window.WBWCF_ADMIN, form = document.getElementById('wbwcf-form');
	if (!D || !form) { return; }
	var T = D.t, S = D.secs, json = document.getElementById('wbwcf-json'), $list = $('.wbwcf-secs'), $side = $('.wbwcf-side');
	var at = null /* {s: section, f: field or null, add: choosing a type} */, dirty = false, open = { basic: 1, opts: 1 };

	function esc(s) { return String(s === undefined || s === null ? '' : s).replace(/[&<>"']/g, function (c) { return '&#' + c.charCodeAt(0) + ';'; }); }
	function copy(o) { return JSON.parse(JSON.stringify(o)); }
	function plain(h) { var d = new DOMParser().parseFromString(String(h), 'text/html'); return d.body.textContent.trim(); }
	function sec(id) { return S.filter(function (s) { return s.id === id; })[0]; }
	function all() { return [].concat.apply([], S.map(function (s) { return s.fields; })); }
	function find(id) { return all().filter(function (f) { return f.id === id; })[0]; }
	function name(f) { return plain(f.label) || (f.core ? D.core[f.id][0] : (f.type === 'note' ? plain(f.help).slice(0, 60) : '')) || (D.types[f.type] ? D.types[f.type][0] : f.id); }
	function title(s) { return s.title || (s.core ? D.std[s.id] : T.newsec); }
	function kind(f) { return D.types[f.type] ? D.types[f.type][0] : (f.type === 'country' || f.type === 'state' ? D.types.select[0] : f.type); }
	function choice(f) { return ['select', 'radio', 'checks'].indexOf(f.type) >= 0; }
	function priced(f) { return !f.core && ((f.price.t !== 'none' && f.price.a !== '') || (choice(f) && f.opts.some(function (o) { return o.p !== ''; }))); }
	function inBlock(f, s) { return f.core || (['text', 'email', 'tel', 'number', 'url', 'select', 'checkbox'].indexOf(f.type) >= 0 && !f.cond.rules.length && !s.cond.rules.length && !priced(f)); }
	function changed() { dirty = true; json.value = JSON.stringify(S); $('.wbwcf-dirty').text(T.leave); }
	function slug(text) {
		var id = plain(text).replace(/ß/g, 'ss').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().replace(/[^a-z0-9]+/g, '_').slice(0, 40).replace(/^_+|_+$/g, '');
		return !id || /^(billing|shipping|account|order)_/.test(id) ? 'field_' + (id || '1') : id;
	}
	function free(id, me) { var base = id, n = 2; while (all().some(function (f) { return f !== me && f.id === id; })) { id = base + '_' + n++; } return id; }
	function rename(f, id) {
		var old = 'f:' + f.id;
		S.forEach(function (s) { [s].concat(s.fields).forEach(function (x) { x.cond.rules.forEach(function (r) { if (r.s === old) { r.s = 'f:' + id; } }); }); });
		f.id = id;
	}

	/* ---- the list */
	function tags(f, s) {
		var h = '';
		if (f.cond.rules.length) { h += '<span class="wbwcf-tag">' + esc(T.cond) + '</span>'; }
		if (priced(f)) { h += '<span class="wbwcf-tag">' + esc(T.price) + '</span>'; }
		if (D.block && +f.on && !inBlock(f, s)) { h += '<span class="wbwcf-tag is-warn">' + esc(T.noblock) + '</span>'; }
		return h;
	}
	function item(f, s) {
		var must = f.req === '1' || (f.req === 'auto' && D.core[f.id][2]), n = name(f);
		return '<li class="wbwcf-row' + (f.width === 'full' ? '' : ' is-' + f.width) + (+f.on ? '' : ' is-off') + (at && at.f === f ? ' is-on' : '') + '" data-id="' + esc(f.id) + '"><span class="wbwcf-grip" title="' + esc(T.drag) + '" aria-hidden="true">⠿</span><button type="button" class="wbwcf-name"' + (at && at.f === f ? ' aria-current="true"' : '') + '>' + esc(n) + (must ? ' <em>*</em>' : '') + '<small>' + esc(kind(f)) + (f.core ? ' · ' + esc(T.wc) : '') + tags(f, s) + '</small></button><span class="wbwcf-sw" title="' + esc(T.onoff) + '"><input type="checkbox" role="switch" aria-label="' + esc(T.onoff + ': ' + n) + '"' + (+f.on ? ' checked' : '') + '><i></i></span></li>';
	}
	function draw() {
		$list.html(S.map(function (s) {
			return '<div class="wbwcf-sec' + (at && at.s === s && !at.f && !at.add ? ' is-on' : '') + '" data-sec="' + esc(s.id) + '"><div class="wbwcf-sh"><h2>' + esc(title(s)) + (s.core ? '' : '<small>' + esc(D.places[s.place]) + (s.cond.rules.length ? '<span class="wbwcf-tag">' + esc(T.cond) + '</span>' : '') + '</small>') + '</h2><button type="button" class="button button-small wbwcf-se">' + esc(T.edit) + '</button></div><ul class="wbwcf-list">' + (s.fields.map(function (f) { return item(f, s); }).join('') || '<li class="wbwcf-none">' + esc(T.empty) + '</li>') + '</ul><div class="wbwcf-sf"><button type="button" class="button wbwcf-add">+ ' + esc(T.add) + '</button></div></div>';
		}).join('') + '<button type="button" class="button button-secondary wbwcf-adds">+ ' + esc(T.addsec) + '</button>');
		$list.find('.wbwcf-list').sortable({
			handle: '.wbwcf-grip', items: '.wbwcf-row', connectWith: '.wbwcf-list', placeholder: 'wbwcf-hole', tolerance: 'pointer',
			start: function (e, ui) { ui.placeholder.toggleClass('is-half', !ui.item.hasClass('is-full')); },
			receive: function (e, ui) { /* WooCommerce's own fields stay in their address. */
				if (find(ui.item.attr('data-id')).core) { $(ui.sender).sortable('cancel'); }
			},
			stop: function () {
				var map = {};
				all().forEach(function (f) { map[f.id] = f; });
				$list.children('.wbwcf-sec').each(function () { sec(this.getAttribute('data-sec')).fields = $(this).find('.wbwcf-row').map(function () { return map[this.getAttribute('data-id')]; }).get(); });
				if (at && at.f) { at.s = S.filter(function (s) { return s.fields.indexOf(at.f) >= 0; })[0]; }
				changed();
				draw();
			}
		});
	}
	function row(f) { return $list.find('.wbwcf-row').filter(function () { return this.getAttribute('data-id') === f.id; }); }
	function redraw(f) { var s = S.filter(function (x) { return x.fields.indexOf(f) >= 0; })[0]; row(f).replaceWith(item(f, s)); }

	/* ---- the panel */
	function get(o, path) { return path.split('.').reduce(function (a, k) { return a[k]; }, o); }
	function put(o, path, v) { var k = path.split('.'), l = k.pop(); k.reduce(function (a, x) { return a[x]; }, o)[l] = v; }
	var uid = 0;
	function wrap(label, inner, o) {
		o = o || {};
		return '<div class="wbwcf-f' + (o.half ? ' is-half' : '') + '"' + (o.when ? ' data-when="' + esc(o.when) + '"' : '') + '><label for="wbwcf-i' + uid + '">' + esc(label) + '</label>' + inner + (o.help ? '<p class="description">' + esc(o.help) + '</p>' : '') + '</div>';
	}
	function text(x, path, label, o) { o = o || {}; uid++; return wrap(label, '<input type="' + (o.type || 'text') + '" id="wbwcf-i' + uid + '" data-p="' + path + '" value="' + esc(get(x, path)) + '"' + (o.ph ? ' placeholder="' + esc(o.ph) + '"' : '') + (o.attr || '') + '>', o); }
	function area(x, path, label, o) { o = o || {}; uid++; return wrap(label, '<textarea rows="' + (o.rows || 3) + '" id="wbwcf-i' + uid + '" data-p="' + path + '">' + esc(get(x, path)) + '</textarea>', o); }
	function options(list, now) { return list.map(function (c) { return '<option value="' + esc(c[0]) + '"' + (String(now) === String(c[0]) ? ' selected' : '') + '>' + esc(c[1]) + '</option>'; }).join(''); }
	function select(x, path, label, list, o) { uid++; return wrap(label, '<select id="wbwcf-i' + uid + '" data-p="' + path + '">' + options(list, get(x, path)) + '</select>', o); }
	function tick(x, path, label, help) { return '<div class="wbwcf-f"><label class="is-ck"><input type="checkbox" data-p="' + path + '"' + (+get(x, path) ? ' checked' : '') + '> ' + esc(label) + '</label>' + (help ? '<p class="description">' + esc(help) + '</p>' : '') + '</div>'; }
	function group(key, label, html, count) { return '<details data-g="' + key + '"' + (open[key] ? ' open' : '') + '><summary>' + esc(label) + (count ? ' <span class="wbwcf-tag">' + count + '</span>' : '') + '</summary><div class="wbwcf-g">' + html + '</div></details>'; }

	function sources(me) {
		var fs = all().filter(function (f) { return f !== me && ['heading', 'note', 'hidden'].indexOf(f.type) < 0; });
		return [[T.s_order, [['total', T.s_total + ' (' + D.cur + ')'], ['qty', T.s_qty], ['product', T.s_prod], ['category', T.s_cat], ['shipping', T.s_ship], ['payment', T.s_pay], ['country', T.s_land], ['role', T.s_role], ['coupon', T.s_coup]]], [T.s_field, fs.map(function (f) { return ['f:' + f.id, name(f)]; })]];
	}
	function ops(r) {
		var f = r.s.indexOf('f:') === 0 ? find(r.s.slice(2)) : null, k;
		if (r.s === 'total' || r.s === 'qty') { k = ['ge', 'le', 'is', 'not']; } else if (!f) { k = r.s === 'coupon' ? ['is', 'not', 'filled', 'empty'] : ['is', 'not']; } else if (f.type === 'checkbox' || f.type === 'file') { k = ['filled', 'empty']; } else if (choice(f) || f.type === 'country' || f.type === 'state' || f.type === 'color') { k = ['is', 'not', 'filled', 'empty']; } else if (f.type === 'number') { k = ['ge', 'le', 'is', 'not', 'filled', 'empty']; } else { k = ['filled', 'empty', 'is', 'not', 'has']; }
		return k.map(function (o) { return [o, T['o_' + o]]; });
	}
	function norm(o) { if (!o.v) { o.v = o.l.replace(/[\s,]+/g, ' ').trim().slice(0, 100).trim(); } return o.v; }
	function val(r, n) {
		var f = r.s.indexOf('f:') === 0 ? find(r.s.slice(2)) : null, list = D.pick[f && f.type === 'country' ? 'country' : r.s], now = r.v.split(',').map(function (v) { return v.trim(); }).filter(Boolean);
		if (r.o === 'empty' || r.o === 'filled') { return ''; }
		if (f && choice(f)) { list = f.opts.filter(function (o) { return o.l; }).map(function (o) { return [norm(o), o.l]; }); }
		if (r.s === 'product') { return '<select multiple class="wc-product-search" data-n="' + n + '" data-rv data-action="woocommerce_json_search_products_and_variations" data-placeholder="' + esc(T.pickp) + '" aria-label="' + esc(T.s_prod) + '">' + now.map(function (id) { return '<option value="' + esc(id) + '" selected>' + esc(D.names[id] || '#' + id) + '</option>'; }).join('') + '</select>'; }
		if (list) { return '<select multiple class="wc-enhanced-select" data-n="' + n + '" data-rv data-placeholder="' + esc(T.choose) + '" aria-label="' + esc(T.choose) + '">' + list.map(function (c) { return '<option value="' + esc(c[0]) + '"' + (now.indexOf(String(c[0])) >= 0 ? ' selected' : '') + '>' + esc(c[1]) + '</option>'; }).join('') + '</select>'; }
		return '<input type="text" data-n="' + n + '" data-rv value="' + esc(r.v) + '" aria-label="' + esc(T.choose) + '">';
	}
	function conditions(x, me) {
		var c = x.cond, src = sources(me);
		return '<div class="wbwcf-f">' + (c.rules.length ? '<div class="wbwcf-ifs"><select data-p="cond.act" aria-label="' + esc(T.cset) + '">' + options([['show', T.c_show], ['hide', T.c_hide]], c.act) + '</select><select data-p="cond.join" aria-label="' + esc(T.cset) + '">' + options([['all', T.c_all], ['any', T.c_any]], c.join) + '</select></div>' + c.rules.map(function (r, n) {
			return '<div class="wbwcf-rule"><select data-n="' + n + '" data-rs aria-label="' + esc(T.cond) + '">' + src.map(function (g) { return '<optgroup label="' + esc(g[0]) + '">' + options(g[1], r.s) + '</optgroup>'; }).join('') + '</select><select data-n="' + n + '" data-ro aria-label="' + esc(T.cond) + '">' + options(ops(r), r.o) + '</select><div class="wbwcf-v">' + val(r, n) + '</div><button type="button" class="wbwcf-gone" data-rx="' + n + '" aria-label="' + esc(T.del) + '">×</button></div>';
		}).join('') : '<p class="description">' + esc(T.c_none) + '</p><br>') + '<button type="button" class="button wbwcf-radd">+ ' + esc(T.c_add) + '</button>' + (c.rules.length ? '<p class="description">' + esc(T.c_hid) + '</p>' : '') + '</div>';
	}
	function choices(f) {
		return '<div class="wbwcf-f"><div class="wbwcf-opt is-h"><span></span><span>' + esc(T.optl) + '</span><span>' + esc(T.optp) + '</span><span></span></div><div class="wbwcf-os">' + f.opts.map(function (o, n) {
			return '<div class="wbwcf-opt" data-o="' + n + '"><span class="wbwcf-grip" aria-hidden="true">⠿</span><input type="text" data-ol value="' + esc(o.l) + '" aria-label="' + esc(T.optl) + '"><input type="text" data-op value="' + esc(o.p) + '" aria-label="' + esc(T.optp) + '"><button type="button" class="wbwcf-gone" data-ox aria-label="' + esc(T.del + ': ' + o.l) + '">×</button></div>';
		}).join('') + '</div><button type="button" class="button wbwcf-oadd">+ ' + esc(T.addopt) + '</button> <button type="button" class="button-link wbwcf-bulk">' + esc(T.bulk) + '</button><div class="wbwcf-bulkbox" hidden><p class="description">' + esc(T.bulkh) + '</p><textarea rows="5" aria-label="' + esc(T.bulk) + '"></textarea><button type="button" class="button wbwcf-bulkgo">' + esc(T.bulkgo) + '</button></div><p class="description">' + esc(T.opth) + '</p></div>';
	}
	function panel() {
		var x, f, s, h, half = { half: 1 }, yn, show;
		if (!at) { $side.html('<p>' + esc(T.none) + '</p>'); return; }
		s = at.s;
		if (at.add) {
			h = '<div class="wbwcf-ph"><h2 tabindex="-1">' + esc(T.add) + ': ' + esc(title(s)) + '</h2></div><div class="wbwcf-types">';
			['text', 'choice', 'more', 'show'].forEach(function (g) { h += '<h3>' + esc(T['g_' + g]) + '</h3><div>' + Object.keys(D.types).filter(function (t) { return D.types[t][1] === g; }).map(function (t) { return '<button type="button" data-type="' + t + '">' + esc(D.types[t][0]) + '</button>'; }).join('') + '</div>'; });
			$side.html(h + '</div>').scrollTop(0);
			return;
		}
		if (!at.f) {
			h = '<div class="wbwcf-ph"><h2 tabindex="-1">' + esc(T.sec) + ': ' + esc(title(s)) + '</h2>';
			if (!s.core) { h += '<button type="button" class="button-link" data-smv="-1" aria-label="' + esc(T.up) + '">↑</button><button type="button" class="button-link" data-smv="1" aria-label="' + esc(T.down) + '">↓</button><button type="button" class="button-link button-link-delete" data-sdel>' + esc(T.del) + '</button>'; }
			h += '</div>' + group('basic', T.sec, text(s, 'title', T.stitle, { ph: s.core ? D.std[s.id] : '' }) + (s.core ? '' : area(s, 'text', T.stext, { rows: 2 }) + select(s, 'place', T.splace, Object.keys(D.places).map(function (k) { return [k, D.places[k]]; }))));
			if (!s.core) { h += group('cset', T.cset, conditions(s, null), s.cond.rules.length); }
			$side.html(h);
			$(document.body).trigger('wc-enhanced-select-init');
			return;
		}
		f = x = at.f;
		show = f.type === 'heading' || f.type === 'note';
		h = '<div class="wbwcf-ph"><h2 tabindex="-1">' + esc(name(f)) + '</h2><button type="button" class="button-link" data-mv="-1" aria-label="' + esc(T.up) + '">↑</button><button type="button" class="button-link" data-mv="1" aria-label="' + esc(T.down) + '">↓</button>' + (f.core ? '' : '<button type="button" class="button-link" data-copy>' + esc(T.copy) + '</button><button type="button" class="button-link button-link-delete" data-del>' + esc(T.del) + '</button>') + '</div>';
		var b = f.core ? '' : select(f, 'type', T.type, Object.keys(D.types).map(function (k) { return [k, D.types[k][0]]; }));
		if (f.type !== 'note') { b += text(f, 'label', T.label, { ph: f.core ? D.core[f.id][0] : '', help: f.type === 'checkbox' ? T.labelh : '' }); }
		if (show) { b += area(f, 'help', f.type === 'note' ? T.text : T.htext, { rows: 4 }); }
		if (f.type === 'hidden') { b += text(f, 'def', T.defh); }
		if (!show && f.type !== 'hidden') {
			if (['radio', 'checks', 'checkbox', 'date', 'time', 'color', 'country', 'state'].indexOf(f.type) < 0) { b += text(f, 'ph', f.type === 'select' ? T.phs : (f.type === 'file' ? T.phf : T.ph), { ph: f.core ? D.core[f.id][1] : '' }); }
			b += text(f, 'help', T.help);
			if (f.type === 'checkbox') { b += tick(f, 'def', T.ticked); } else if (['file', 'country', 'state', 'color'].indexOf(f.type) < 0) { b += text(f, 'def', T.def, { help: f.type === 'date' ? T.defd : (choice(f) ? T.defc : '') }); }
			yn = [['1', T.yes], ['0', T.no]];
			b += f.id === 'billing_country' || f.id === 'shipping_country' ? '' : select(f, 'req', T.req, f.core ? [['auto', T.auto]].concat(yn) : yn.slice().reverse(), half);
		}
		if (f.type !== 'hidden') { b += select(f, 'width', T.width, [['full', T.full], ['first', T.first], ['last', T.last]], half); }
		if (f.id === 'billing_email') { b += '<p class="wbwcf-warn" data-off>' + esc(T.nomail) + '</p>'; }
		if (/_country$/.test(f.id) && f.core) { b += '<p class="wbwcf-warn" data-off>' + esc(T.noland) + '</p>'; }
		h += group('basic', T.basic, b);
		if (choice(f)) { h += group('opts', T.opts, choices(f) + (f.type === 'select' ? '' : select(f, 'view', T.view, [['list', T.v_list], ['pills', T.v_pills]], half)), f.opts.length); }
		if (f.type === 'date') {
			h += group('date', T.date, text(f, 'date.from', T.d_from, { half: 1, type: 'number' }) + text(f, 'date.to', T.d_to, { half: 1, type: 'number' }) + text(f, 'date.cut', T.d_cut, { half: 1, type: 'time' }) + '<div class="wbwcf-f wbwcf-days"><b>' + esc(T.d_days) + '</b>' + D.days.map(function (d, n) { return '<label><input type="checkbox" data-day="' + n + '"' + (f.date.days.indexOf(n) >= 0 ? ' checked' : '') + '> ' + esc(d) + '</label>'; }).join('') + '</div>' + text(f, 'date.off', T.d_off, { help: T.d_offh }) + text(f, 'val.msg', T.msg));
		}
		if (f.type === 'file') { h += group('file', T.file, text(f, 'file.ext', T.f_ext, { help: T.f_exth + ' ' + D.ext }) + text(f, 'file.mb', T.f_mb, { half: 1, type: 'number', attr: ' min="1" max="500"' }) + text(f, 'file.max', T.f_max, { half: 1, type: 'number', attr: ' min="1" max="20"' })); }
		if (!f.core && !show && f.type !== 'hidden') {
			h += group('pr', T.pr, select(f, 'price.t', T.prt, [['none', T.p_none], ['fixed', T.p_fixed], ['percent', T.p_perc]].concat(f.type === 'number' ? [['each', T.p_each]] : (f.type === 'checks' ? [['each', T.p_eachc]] : []))) + text(f, 'price.a', T.p_a, { half: 1, help: T.p_neg, when: 'price.t' }) + text(f, 'price.name', T.p_name, { half: 1, ph: plain(f.label) }) + tick(f, 'price.tax', T.p_tax), priced(f) ? '✓' : '');
		}
		if (['text', 'textarea', 'tel', 'email', 'url', 'number', 'time', 'checks'].indexOf(f.type) >= 0) {
			var k = { number: 'num', time: 'tim', checks: 'cnt' }[f.type] || 'len', v = '';
			if (k === 'len' && !(f.type === 'email' || f.type === 'url')) { v = select(f, 'val.rule', T.rule, [['none', T.r_none], ['letters', T.r_let], ['digits', T.r_dig], ['alnum', T.r_aln], ['email', T.r_mail], ['phone', T.r_tel], ['url', T.r_url], ['postcode', T.r_post], ['regex', T.r_re]]) + text(f, 'val.re', T.re, { when: 'val.rule', ph: '[A-Z]{2}[0-9]{6}' }); }
			v += text(f, 'val.min', T[k + '0'], { half: 1, type: k === 'tim' ? 'time' : 'number', attr: ' step="any"' }) + text(f, 'val.max', T[k + '1'], { half: 1, type: k === 'tim' ? 'time' : 'number', attr: ' step="any"' }) + text(f, 'val.msg', T.msg);
			h += group('val', T.val, v);
		}
		if (!/_country$/.test(f.id) || !f.core) { h += group('cset', T.cset, conditions(f, f), f.cond.rules.length); }
		if (!f.core && !show) { h += group('showin', T.showin, tick(f, 'show.email', T.w_email) + tick(f, 'show.order', T.w_order) + tick(f, 'show.list', T.w_list, T.w_admin)); }
		h += group('more', T.more, (f.core || show || f.type === 'file' || f.type === 'hidden' ? '' : tick(f, 'keep', T.keep)) + text(f, 'cls', T.cls) + (show ? '' : '<div class="wbwcf-f"><b>' + esc(T.id) + '</b><code class="wbwcf-idc">' + esc(f.core ? f.id : '_wbwcf_' + f.id) + '</code></div>'));
		$side.html(h);
		state();
		$side.find('.wbwcf-os').sortable({ handle: '.wbwcf-grip', axis: 'y', stop: function () { f.opts = $side.find('.wbwcf-os .wbwcf-opt').map(function () { return f.opts[this.getAttribute('data-o')]; }).get(); changed(); panel(); } });
		$(document.body).trigger('wc-enhanced-select-init');
	}
	/* Parts of the panel that depend on other parts. */
	function state() {
		var f = at && at.f, re, bad = false;
		if (!f) { return; }
		$side.find('[data-when="price.t"]').prop('hidden', f.price.t === 'none');
		$side.find('[data-when="val.rule"]').prop('hidden', f.val.rule !== 'regex');
		$side.find('[data-off]').prop('hidden', !!+f.on);
		$side.find('.wbwcf-ph h2').text(name(f));
		$side.find('.wbwcf-idc').text(f.core ? f.id : '_wbwcf_' + f.id);
		re = $side.find('[data-p="val.re"]')[0];
		if (re) {
			try { bad = !!f.val.re && !new RegExp('^(?:' + f.val.re + ')$', 'u'); } catch (e) { bad = true; }
			$(re).nextAll('.is-bad').remove();
			if (bad) { $(re).after('<p class="description is-bad">' + esc(T.rebad) + '</p>'); }
		}
	}
	function go(to, focus) {
		at = to;
		draw();
		panel();
		if (focus) { $side.find('[data-p=label],h2').first().trigger('focus'); if (window.innerWidth < 1100) { $side[0].scrollIntoView({ block: 'start' }); } }
	}

	$side.on('click', 'summary', function () { var d = this.parentNode; open[d.getAttribute('data-g')] = d.open ? 0 : 1; });
	$side.on('input change', '[data-p]', function (e) {
		var x = at.f || at.s, p = this.getAttribute('data-p'), v = this.type === 'checkbox' ? (this.checked ? (p === 'def' ? '1' : 1) : (p === 'def' ? '' : 0)) : this.value;
		put(x, p, v);
		if (p === 'label' && at.f.fresh) { rename(at.f, free(slug(v), at.f)); }
		changed();
		if (p === 'type' && e.type === 'change') { if (choice(at.f) && !at.f.opts.length) { at.f.opts = [{ v: '', l: '', p: '' }]; } if (at.f.type !== 'number' && at.f.type !== 'checks' && at.f.price.t === 'each') { at.f.price.t = 'fixed'; } at.f.def = ''; panel(); }
		if (e.type === 'input') { draw(); } /* Not on change: that comes with the click on the next button, which must stay where it is. */
		if (at.f) { state(); }
	}).on('change', '[data-day]', function () {
		at.f.date.days = $side.find('[data-day]:checked').map(function () { return +this.getAttribute('data-day'); }).get();
		changed();
	}).on('input', '[data-ol],[data-op]', function () {
		at.f.opts[this.closest('.wbwcf-opt').getAttribute('data-o')][this.hasAttribute('data-ol') ? 'l' : 'p'] = this.value;
		changed();
		draw();
	}).on('keydown', '[data-ol],[data-op]', function (e) {
		if (e.key === 'Enter') { e.preventDefault(); $side.find('.wbwcf-oadd').trigger('click'); }
	}).on('click', '[data-ox]', function () { at.f.opts.splice(this.closest('.wbwcf-opt').getAttribute('data-o'), 1); changed(); panel(); draw();
	}).on('click', '.wbwcf-oadd', function () { at.f.opts.push({ v: '', l: '', p: '' }); changed(); panel(); $side.find('[data-ol]').last().trigger('focus');
	}).on('click', '.wbwcf-bulk', function () { $side.find('.wbwcf-bulkbox').prop('hidden', function (i, h) { return !h; }).find('textarea').trigger('focus');
	}).on('click', '.wbwcf-bulkgo', function () {
		at.f.opts = at.f.opts.filter(function (o) { return o.l; });
		$side.find('.wbwcf-bulkbox textarea').val().split('\n').forEach(function (l) { var p = l.split('|'); if (p[0].trim()) { at.f.opts.push({ v: '', l: p[0].trim(), p: (p[1] || '').trim() }); } });
		changed(); panel(); draw();
	}).on('click', '.wbwcf-radd', function () { (at.f || at.s).cond.rules.push({ s: 'total', o: 'ge', v: '' }); open.cset = 1; changed(); panel(); draw();
	}).on('click', '[data-rx]', function () { (at.f || at.s).cond.rules.splice(this.getAttribute('data-rx'), 1); changed(); panel(); draw();
	}).on('change', '[data-rs],[data-ro]', function () {
		var r = (at.f || at.s).cond.rules[this.getAttribute('data-n')];
		if (this.hasAttribute('data-rs')) { r.s = this.value; r.v = ''; r.o = ops(r)[0][0]; } else { r.o = this.value; }
		changed(); panel();
	}).on('change input', '[data-rv]', function () {
		var v = $(this).val();
		$(this).find('option:selected').each(function () { if (this.closest('.wc-product-search')) { D.names[this.value] = this.textContent; } });
		(at.f || at.s).cond.rules[this.getAttribute('data-n')].v = Array.isArray(v) ? v.join(',') : v;
		changed();
	}).on('click', '[data-type]', function () {
		var f = copy(D.blank), t = this.getAttribute('data-type');
		f.type = t;
		f.fresh = 1;
		f.label = t === 'note' ? '' : D.types[t][0];
		f.id = free(slug(t === 'note' ? 'note' : f.label), f);
		if (t === 'hidden') { f.show = { email: 0, order: 0, list: 0 }; }
		if (choice(f)) { f.opts = [{ v: '', l: '', p: '' }, { v: '', l: '', p: '' }]; }
		at.s.fields.push(f);
		changed();
		go({ s: at.s, f: f }, true);
		$side.find('[data-p=label]').trigger('select');
	}).on('click', '[data-del]', function () {
		if (window.confirm(T.delf)) { at.s.fields.splice(at.s.fields.indexOf(at.f), 1); changed(); go(null); }
	}).on('click', '[data-copy]', function () {
		var f = copy(at.f);
		f.fresh = 1;
		if (f.label) { f.label += ' (' + T.copied + ')'; }
		f.id = free(slug(f.label || 'note'), null);
		at.s.fields.splice(at.s.fields.indexOf(at.f) + 1, 0, f);
		changed();
		go({ s: at.s, f: f }, true);
	}).on('click', '[data-mv]', function () {
		var l = at.s.fields, i = l.indexOf(at.f), d = +this.getAttribute('data-mv');
		if (l[i + d]) { l.splice(i, 1); l.splice(i + d, 0, at.f); changed(); draw(); }
	}).on('click', '[data-smv]', function () {
		var i = S.indexOf(at.s), d = +this.getAttribute('data-smv');
		if (S[i + d] && !S[i + d].core) { S.splice(i, 1); S.splice(i + d, 0, at.s); changed(); draw(); }
	}).on('click', '[data-sdel]', function () {
		if (window.confirm(T.dels)) { S.splice(S.indexOf(at.s), 1); changed(); go(null); }
	});

	$list.on('click', '.wbwcf-name', function () { var s = sec(this.closest('.wbwcf-sec').getAttribute('data-sec')); go({ s: s, f: find(this.closest('.wbwcf-row').getAttribute('data-id')) }, true); })
		.on('change', '.wbwcf-sw input', function () { var f = find(this.closest('.wbwcf-row').getAttribute('data-id')); f.on = this.checked ? 1 : 0; changed(); redraw(f); row(f).find('input').trigger('focus'); if (at && at.f === f) { state(); } })
		.on('click', '.wbwcf-se', function () { go({ s: sec(this.closest('.wbwcf-sec').getAttribute('data-sec')) }, true); })
		.on('click', '.wbwcf-add', function () { go({ s: sec(this.closest('.wbwcf-sec').getAttribute('data-sec')), add: 1 }, true); })
		.on('click', '.wbwcf-adds', function () {
			var s = { id: 's_' + Math.random().toString(36).slice(2, 8), core: 0, title: T.newsec, text: '', place: 'notes1', cond: { act: 'show', join: 'all', rules: [] }, fields: [] };
			S.push(s);
			changed();
			go({ s: s }, true);
		});

	/* ---- tabs, saving */
	var $tabs = $('.wbwcf-navtabs a'), $panels = $('[data-panel]');
	function show(id) {
		if (!$panels.filter('[data-panel="' + id + '"]').length) { id = 'fields'; }
		$tabs.each(function () { var on = this.hash === '#' + id; $(this).toggleClass('is-active', on); if (on) { this.setAttribute('aria-current', 'true'); } else { this.removeAttribute('aria-current'); } });
		$panels.each(function () { this.hidden = this.getAttribute('data-panel') !== id; });
		$('.wbwcf-save').prop('hidden', id === 'how-to');
		var $ref = $(form).find('input[name="_wp_http_referer"]');
		$ref.val($ref.val().replace(/[&?]wbwcf_note=\w+/, '').split('#')[0] + '#' + id);
	}
	$tabs.on('click', function (e) { e.preventDefault(); history.replaceState(null, '', this.hash); show(this.hash.slice(1)); });
	window.addEventListener('hashchange', function () { show(location.hash.slice(1)); });
	$('.wbwcf-color').wpColorPicker({ change: function () { dirty = true; }, clear: function () { dirty = true; } });
	function look() { $('.wbwcf-own').prop('hidden', $('#wbwcf_look').val() !== 'own'); }
	$('#wbwcf_look').on('change', look);
	$(form).on('change', '[name^="wbwcf_options"]', function () { dirty = true; $('.wbwcf-dirty').text(T.leave); });
	form.addEventListener('keydown', function (e) { if (e.key === 'Enter' && e.target.tagName === 'INPUT' && e.target.closest('.wbwcf-side')) { e.preventDefault(); } });
	$(form).on('submit', function (e) {
		var bad = null, say = '';
		S.forEach(function (s) { s.fields.forEach(function (f) {
			if (bad || f.core) { return; }
			if (f.type !== 'note' && !plain(f.label)) { bad = { s: s, f: f }; say = T.nolabel; } else if (choice(f) && !f.opts.some(function (o) { return o.l.trim(); })) { bad = { s: s, f: f }; say = T.noopts; }
		}); });
		if (bad) { e.preventDefault(); show('fields'); go(bad, true); window.alert(say); return; }
		json.value = JSON.stringify(S);
		dirty = false;
	});
	window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
	$('#wbwcf-do-reset').on('submit', function () { if (!window.confirm(T.reset)) { return false; } dirty = false; return true; });

	draw();
	panel();
	look();
	show(location.hash.slice(1));
});
