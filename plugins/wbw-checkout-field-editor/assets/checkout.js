/* The checkout form: conditions, prices, checks while typing, and uploads. The server decides in the end (class-wbwcf-rules.php). */
jQuery(function ($) {
	'use strict';
	var D = window.WBWCF, form = document.querySelector('form.checkout');
	if (!D || !form) { return; }
	var fields = D.fields, by = {}, shown = {}, busy = 0, last = '';
	fields.forEach(function (f) { by[f.id] = f; f.name = f.core ? f.id : 'wbwcf_' + f.id; });

	function row(f) { return document.getElementById(f.name + '_field'); }
	function inputs(f) { var r = row(f); return r ? Array.prototype.slice.call(r.querySelectorAll('input:not([type=file]):not([type=button]),select,textarea')) : []; }
	function value(f) {
		var out = [];
		inputs(f).forEach(function (i) {
			if (i.name !== f.name && i.name !== f.name + '[]') { return; }
			if (i.type === 'checkbox' || i.type === 'radio') { if (i.checked) { out.push(i.value); } } else if (i.value !== '') { out.push(i.value); }
		});
		if (f.type === 'file') { return out.length ? out[0].split(',') : []; }
		return out;
	}

	/* ---- conditions */
	function facts() {
		var el = document.getElementById('wbwcf-facts'), c = {};
		try { c = JSON.parse(el.getAttribute('data-facts')); } catch (e) { c = {}; }
		function field(n) { var i = form.querySelector('[name="' + n + '"]'); return i ? i.value : ''; }
		var to = document.getElementById('ship-to-different-address-checkbox'), ship = [], pay = form.querySelector('[name=payment_method]:checked');
		c.elsewhere = !!(c.ship && to && to.checked);
		c.country = [field(c.elsewhere ? 'shipping_country' : 'billing_country')].filter(Boolean);
		c.payment = pay ? [pay.value] : [];
		form.querySelectorAll('[name^="shipping_method"]').forEach(function (i) { if (i.type === 'hidden' || i.checked || i.tagName === 'SELECT') { ship.push(i.value, i.value.split(':')[0]); } });
		c.shipping = ship;
		return c;
	}
	function test(have, op, want) {
		have = [].concat(have === undefined || have === null ? [] : have).map(String).filter(Boolean);
		if (op === 'empty') { return !have.length; }
		if (op === 'filled') { return !!have.length; }
		if (op === 'ge' || op === 'le') {
			var a = have.length ? Number(have[0].replace(',', '.')) : NaN, b = want === '' ? NaN : Number(want.replace(',', '.'));
			return op === 'ge' ? a >= b : a <= b;
		}
		have = have.map(function (h) { return h.toLowerCase(); });
		var list = want.toLowerCase().split(',').map(function (w) { return w.trim(); }).filter(Boolean);
		if (op === 'has') { return have.some(function (h) { return list.some(function (l) { return h.indexOf(l) >= 0; }); }); }
		return (op === 'is') === have.some(function (h) { return list.indexOf(h) >= 0; });
	}
	function match(cond, c, now) {
		if (!cond || !cond.rules.length) { return true; }
		var yes = cond.rules.filter(function (r) { return test(r.s.indexOf('f:') === 0 ? now[r.s.slice(2)] : c[r.s], r.o, r.v); }).length;
		return (cond.act === 'show') === (cond.join === 'any' ? yes > 0 : yes === cond.rules.length);
	}
	function apply() {
		var c = facts(), val = {}, vis = {}, i, same;
		fields.forEach(function (f) { val[f.id] = value(f); vis[f.id] = f.sec !== 'shipping' || c.elsewhere; });
		var base = $.extend({}, vis);
		for (i = 0; i < 12; i++) {
			var now = {};
			fields.forEach(function (f) { now[f.id] = vis[f.id] ? val[f.id] : []; });
			same = true;
			fields.map(function (f) { return [f.id, base[f.id] && match(D.secs[f.sec], c, now) && match(f.cond, c, now)]; }).forEach(function (x) { if (vis[x[0]] !== x[1]) { same = false; vis[x[0]] = x[1]; } });
			if (same) { break; }
		}
		fields.forEach(function (f) {
			var r = row(f);
			/* The shipping address is folded away as a whole by WooCommerce. */
			if (r && (f.cond.rules.length || (D.secs[f.sec] && D.secs[f.sec].rules.length))) { r.classList.toggle('wbwcf-hide', !vis[f.id] && !(f.sec === 'shipping' && !c.elsewhere)); }
		});
		Object.keys(D.secs).forEach(function (s) {
			var box = document.getElementById('wbwcf_' + s);
			if (box) { box.classList.toggle('wbwcf-hide', !fields.some(function (f) { return f.sec === s && vis[f.id]; })); }
		});
		shown = vis;
		/* What the order costs may be different now. */
		var sum = JSON.stringify(fields.filter(function (f) { return f.price && vis[f.id]; }).map(function (f) { return [f.id, val[f.id]]; }).filter(function (x) { return x[1].length; }));
		if (sum !== last) { var first = last === ''; last = sum; if (!first) { $(document.body).trigger('update_checkout'); } }
	}

	/* ---- checks while typing */
	function say(f, text) {
		var r = row(f), el = r && r.querySelector('.wbwcf-err');
		if (!r) { return; }
		if (!text) { if (el) { el.remove(); r.classList.remove('wbwcf-bad'); inputs(f).forEach(function (i) { i.removeAttribute('aria-invalid'); }); } return; }
		if (!el) { el = document.createElement('span'); el.className = 'wbwcf-err'; el.setAttribute('role', 'alert'); r.appendChild(el); }
		el.textContent = text;
		r.classList.add('wbwcf-bad');
		inputs(f).forEach(function (i) { i.setAttribute('aria-invalid', 'true'); });
	}
	function wrong(f) {
		var v = value(f), x = v[0] || '', T = D.t, a = f.val.min, b = f.val.max, own = f.val.msg, n, re;
		if (!v.length) { return !f.core && f.req === '1' ? T.req.replace('%s', f.label) : ''; }
		if (f.type === 'checks') {
			if (a !== '' && v.length < +a) { return own || T.cmin.replace('%n', a); }
			return b !== '' && v.length > +b ? own || T.cmax.replace('%n', b) : '';
		}
		if (f.type === 'number') {
			n = Number(x.replace(',', '.'));
			if (isNaN(n)) { return own || T.bad.replace('%s', f.label); }
			if (a !== '' && n < +a) { return own || T.ge.replace('%n', a); }
			return b !== '' && n > +b ? own || T.le.replace('%n', b) : '';
		}
		if (f.type === 'date' && f.date) {
			if (f.date.from && x < f.date.from) { return own || T.from.replace('%n', f.date.fromT); }
			if (f.date.to && x > f.date.to) { return own || T.to.replace('%n', f.date.toT); }
			var p = x.split('-'), off = f.date.off.split(/,\s*/);
			return f.date.days.indexOf(new Date(+p[0], p[1] - 1, +p[2]).getDay()) >= 0 || off.indexOf(x) >= 0 || off.indexOf(x.slice(5)) >= 0 ? own || T.day : '';
		}
		if (f.type === 'time') { return (a !== '' && x < a) || (b !== '' && x > b) ? own || T.bad.replace('%s', f.label) : ''; }
		if (['select', 'radio', 'checkbox', 'color', 'file', 'country', 'state'].indexOf(f.type) >= 0) { return ''; }
		if (a !== '' && x.length < +a) { return own || T.min.replace('%n', a); }
		if (b !== '' && x.length > +b) { return own || T.max.replace('%n', b); }
		if ((f.val.rule === 'email' || (f.type === 'email' && !f.core)) && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(x)) { return own || T.bad.replace('%s', f.label); }
		if (f.val.re) {
			try { re = new RegExp('^(?:' + f.val.re + ')$', 'u'); } catch (e) { re = null; } /* A pattern that only PHP knows is checked by the server. */
			if (re && !re.test(x)) { return own || T.bad.replace('%s', f.label); }
		}
		return '';
	}
	function of(el) {
		var n = el.name ? el.name.replace(/\[\]$/, '') : '';
		return by[n.indexOf('wbwcf_') === 0 ? n.slice(6) : n];
	}
	form.addEventListener('input', function (e) { var n = e.target.getAttribute('data-name'); if (n) { e.target.name = n; e.target.removeAttribute('data-name'); } }, true);
	$(form).on('input change', ':input', function (e) {
		var f = of(this);
		if (f && f.type !== 'file' && row(f) && row(f).classList.contains('wbwcf-bad') && !wrong(f)) { say(f, ''); }
		if (e.type === 'change' || (f && f.price)) { window.clearTimeout(form.wbwcf); form.wbwcf = window.setTimeout(apply, e.type === 'change' ? 0 : 500); }
	}).on('focusout', ':input', function () {
		var f = of(this), el = this;
		if (!f || !row(f) || row(f).querySelector('.checkout-inline-error-message') || !D.live || this.type === 'file') { return; }
		window.setTimeout(function () { /* Not while going from one choice of the group to the next. */
			if (!row(f) || row(f).contains(document.activeElement) && el.type !== 'text') { return; }
			var v = value(f);
			say(f, shown[f.id] && (v.length || f.type === 'checks') && !(f.type === 'checks' && !v.length) ? wrong(f) : '');
		}, 10);
	});
	form.addEventListener('submit', function (e) {
		if (busy) { e.preventDefault(); e.stopImmediatePropagation(); window.alert(D.t.wait); }
	}, true);
	$(form).on('checkout_place_order', function () { return !busy; });

	/* ---- WooCommerce puts its own texts back when the country changes; the owner's stay */
	function mine(wrap) {
		fields.forEach(function (f) {
			var r = f.core && row(f), label, mark;
			if (!r || (wrap && !$(wrap).has(r).length && !r.parentNode)) { return; }
			if (f.set.label) {
				label = r.querySelector('label');
				if (label) {
					mark = Array.prototype.slice.call(label.querySelectorAll('.required,.optional'));
					label.innerHTML = f.set.label + '&nbsp;';
					mark.forEach(function (m) { label.appendChild(m); });
					label.classList.remove('screen-reader-text');
				}
			}
			if (f.set.ph) { $(r).find('input,textarea').attr('placeholder', f.set.ph); }
			if (f.req !== 'auto') {
				label = r.querySelector('label');
				r.classList.toggle('validate-required', f.req === '1');
				if (label) {
					label.querySelectorAll('.required,.optional').forEach(function (m) { m.remove(); });
					$(label).append(f.req === '1' ? '<abbr class="required" aria-hidden="true">*</abbr>' : '<span class="optional">(' + (window.wc_address_i18n_params ? window.wc_address_i18n_params.i18n_optional_text : 'optional') + ')</span>');
				}
				inputs(f).forEach(function (i) { if (f.req === '1') { i.setAttribute('aria-required', 'true'); } else { i.removeAttribute('aria-required'); } });
			}
			if (f.set.pr) { $(r).data('priority', f.set.pr); }
			r.classList.remove('form-row-first', 'form-row-last', 'form-row-wide');
			r.classList.add(f.set.width);
		});
		['billing', 'shipping'].forEach(function (s) {
			var box = document.querySelector('.woocommerce-' + s + '-fields__field-wrapper');
			if (!box || !fields.some(function (f) { return f.sec === s && f.core && f.set.pr; })) { return; }
			$(box).children('.form-row').sort(function (a, b) { return (+$(a).data('priority') || 0) - (+$(b).data('priority') || 0); }).appendTo(box);
		});
	}
	$(document.body).on('country_to_state_changing', function (e, c, wrap) { window.setTimeout(function () { mine(wrap); apply(); }, 0); })
		.on('updated_checkout payment_method_selected', apply)
		.on('checkout_error', function () { /* Newer versions of WooCommerce write the server's message under the field as well. */
			window.setTimeout(function () { fields.forEach(function (f) { var r = row(f); if (r && r.querySelector('.checkout-inline-error-message')) { say(f, ''); } }); }, 0);
		});

	/* ---- uploads */
	$(form).find('.wbwcf-files').each(function () {
		var box = this, keep = box.querySelector('input[type=hidden]'), pick = box.querySelector('input[type=file]'), list = box.querySelector('.wbwcf-list'), drop = box.querySelector('.wbwcf-drop'), f = by[keep.name.slice(6)];
		function save() {
			keep.value = Array.prototype.map.call(list.querySelectorAll('[data-token]'), function (x) { return x.getAttribute('data-token'); }).join(',');
			drop.classList.toggle('is-full', list.children.length >= f.file.max);
			$(keep).trigger('change');
		}
		function cross(item) {
			var b = document.createElement('button');
			b.type = 'button';
			b.className = 'wbwcf-x';
			b.textContent = '×';
			b.setAttribute('aria-label', D.t.remove + ': ' + item.firstChild.textContent);
			b.addEventListener('click', function () { if (item.wbwcf) { item.wbwcf.abort(); } item.remove(); say(f, ''); save(); pick.focus(); });
			item.appendChild(b);
		}
		function send(file) {
			var ext = (file.name.split('.').pop() || '').toLowerCase();
			if (list.children.length >= f.file.max) { say(f, D.t.many.replace('%n', f.file.max)); return; }
			if (f.file.ext.split(/,\s*/).indexOf(ext) < 0) { say(f, D.t.kind); return; }
			if (file.size > f.file.mb * 1048576) { say(f, D.t.big); return; }
			var item = document.createElement('span'), name = document.createElement('span'), bar = document.createElement('i'), data = new FormData(), x = new XMLHttpRequest();
			item.className = 'wbwcf-file is-busy';
			name.textContent = file.name;
			item.appendChild(name);
			item.appendChild(bar);
			cross(item);
			list.appendChild(item);
			say(f, '');
			data.append('field', f.id);
			data.append('nonce', D.nonce);
			data.append('file', file);
			busy++;
			item.wbwcf = x;
			x.open('POST', D.url);
			x.upload.onprogress = function (e) { if (e.lengthComputable) { bar.style.width = Math.round(e.loaded / e.total * 100) + '%'; } };
			x.onloadend = function () {
				var r = null;
				busy--;
				item.wbwcf = null;
				try { r = JSON.parse(x.responseText); } catch (e) { r = null; }
				if (!item.parentNode) { return; }
				if (r && r.success) { item.classList.remove('is-busy'); item.setAttribute('data-token', r.data.token); $(document.body).trigger('update_checkout'); /* The store remembers the file now. */ } else { item.remove(); say(f, r && r.data && r.data.text ? r.data.text : D.t.fail); }
				save();
			};
			x.send(data);
		}
		Array.prototype.forEach.call(list.children, cross);
		drop.classList.toggle('is-full', list.children.length >= f.file.max);
		pick.addEventListener('change', function () { Array.prototype.slice.call(pick.files).forEach(send); pick.value = ''; });
		['dragover', 'dragleave', 'drop'].forEach(function (n) {
			drop.addEventListener(n, function (e) {
				e.preventDefault();
				drop.classList.toggle('is-over', n === 'dragover');
				if (n === 'drop') { Array.prototype.slice.call(e.dataTransfer.files).forEach(send); }
			});
		});
	});

	mine();
	apply();
	if (last === '') { last = '[]'; }
});
