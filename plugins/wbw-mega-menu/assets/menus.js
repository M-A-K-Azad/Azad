/* WBW Mega Menu: the settings of menu items */
(function () {
	'use strict';
	var D = window.wbwmmMenus, form = document.querySelector('.wbwmm-edit'), now = 0, dirty = false;
	if (!form) { return; }
	var F = form.elements, msg = form.querySelector('.wbwmm-msg'), icons = form.querySelector('.wbwmm-icons'), ibtn = form.querySelector('.wbwmm-ibtn'), none = document.querySelector('.wbwmm-empty');
	function svg(k) { return D.icons[k] ? '<svg viewBox="0 0 24 24" aria-hidden="true">' + D.icons[k] + '</svg>' : ''; }
	function btn(id) { return document.querySelector('[data-item="' + id + '"]'); }

	/* What an item has, in short, beside its name. */
	function label(id) {
		var m = D.items[id], b = btn(id), s = b.querySelector('span'), t = [];
		s.innerHTML = svg(m.icon);
		if (m.badge) { t.push(m.badge); }
		if (m.type !== 'sub' && b.dataset.level === '0') { t.push(D.types[m.type]); }
		if (m.who !== 'all' || m.dev !== 'all' || m.from || m.to) { t.push(D.limited); }
		t.forEach(function (x) { var i = document.createElement('i'); i.textContent = x; s.appendChild(i); });
	}
	function rules() {
		form.querySelectorAll('[data-if]').forEach(function (e) {
			var p = e.dataset.if.split('=');
			e.hidden = p[1].split(',').indexOf(F[p[0]].value) < 0 || (p[0] !== 'type' && p[0] !== 'who' && F.type.value === 'sub');
		});
		if (ibtn.dataset.now !== F.icon.value) {
			ibtn.dataset.now = F.icon.value;
			ibtn.innerHTML = svg(F.icon.value) + '<span></span>';
			ibtn.lastChild.textContent = F.icon.value ? F.icon.value.replace(/-/g, ' ') : '—';
		}
	}
	function pic(name, id, url) {
		var w = form.querySelector('[data-media="' + name + '"]'), i = w.querySelector('img');
		F[name].value = id || 0;
		i.hidden = !url;
		if (url) { i.src = url; }
		w.querySelector('.is-del').hidden = !id;
	}
	function open(id, focus) {
		var m = D.items[id], b = btn(id);
		if (!m || !b) { return; }
		now = id;
		document.querySelectorAll('.wbwmm-items [aria-current]').forEach(function (x) { x.removeAttribute('aria-current'); });
		b.setAttribute('aria-current', 'true');
		form.hidden = false; none.hidden = true; msg.textContent = '';
		form.querySelector('h2').textContent = b.querySelector('b').textContent;
		form.querySelector('[data-top]').hidden = b.dataset.level !== '0';
		Object.keys(D.std).forEach(function (k) {
			if (k === 'img' || k === 'bg') { pic(k, +m[k], m[k + '_url']); return; }
			if (k === 'roles') { form.querySelectorAll('[name="roles[]"]').forEach(function (c) { c.checked = m.roles.indexOf(c.value) >= 0; }); return; }
			if (k === 'notext') { F.notext.checked = !!+m.notext; return; }
			F[k].value = m[k];
			if (F[k].tagName === 'SELECT' && F[k].selectedIndex < 0) { F[k].selectedIndex = 0; }
		});
		icons.hidden = true; ibtn.setAttribute('aria-expanded', 'false');
		rules(); dirty = false;
		if (focus) { form.querySelector('h2').focus({ preventScroll: true }); if (innerWidth < 900) { form.scrollIntoView(); } }
	}

	icons.innerHTML = '<button type="button" data-icon="">—</button>' + Object.keys(D.icons).map(function (k) { return '<button type="button" data-icon="' + k + '" title="' + k.replace(/-/g, ' ') + '">' + svg(k) + '<span class="screen-reader-text">' + k.replace(/-/g, ' ') + '</span></button>'; }).join('');
	ibtn.addEventListener('click', function () { icons.hidden = !icons.hidden; ibtn.setAttribute('aria-expanded', String(!icons.hidden)); });
	icons.addEventListener('click', function (e) {
		var b = e.target.closest('[data-icon]');
		if (b) { F.icon.value = b.dataset.icon; icons.hidden = true; ibtn.setAttribute('aria-expanded', 'false'); dirty = true; rules(); ibtn.focus(); }
	});
	form.querySelectorAll('[data-media]').forEach(function (w) {
		var name = w.dataset.media, frame;
		w.addEventListener('click', function (e) {
			if (!e.target.closest('button')) { return; }
			e.preventDefault();
			dirty = true;
			if (e.target.closest('.is-del')) { pic(name, 0, ''); return; }
			if (!frame) {
				frame = window.wp.media({ title: D.pick, library: { type: 'image' }, multiple: false });
				frame.on('select', function () { var a = frame.state().get('selection').first().toJSON(); pic(name, a.id, a.sizes && a.sizes.thumbnail ? a.sizes.thumbnail.url : a.url); });
			}
			frame.open();
		});
	});
	form.addEventListener('input', function () { dirty = true; msg.textContent = ''; rules(); });
	form.addEventListener('change', rules);
	function save() {
		var d = new FormData(), id = now, urls = {};
		d.append('action', 'wbwmm_item'); d.append('_ajax_nonce', D.nonce); d.append('item', id);
		new FormData(form).forEach(function (v, k) { d.append(k === 'roles[]' ? 'm[roles][]' : 'm[' + k + ']', v); });
		form.querySelectorAll('[data-media] img').forEach(function (i) { urls[i.parentNode.dataset.media + '_url'] = i.hidden ? '' : i.src; });
		return fetch(D.ajax, { method: 'POST', body: d, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (r) {
			if (!r.success) { throw 0; }
			D.items[id] = Object.assign(r.data, urls);
			label(id);
			if (now === id) { dirty = false; msg.className = 'wbwmm-msg is-ok'; msg.textContent = D.saved; }
			return true;
		}).catch(function () { msg.className = 'wbwmm-msg is-bad'; msg.textContent = D.failed; return false; });
	}
	form.addEventListener('submit', function (e) { e.preventDefault(); save(); });
	/* Changes are saved before another item opens, so nothing is lost. */
	document.querySelector('.wbwmm-items').addEventListener('click', function (e) {
		var b = e.target.closest('[data-item]');
		if (!b) { return; }
		if (dirty && now) { save().then(function (ok) { if (ok) { open(+b.dataset.item, true); } }); } else { open(+b.dataset.item, true); }
	});
	window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
	Object.keys(D.items).forEach(function (id) { if (btn(id)) { label(id); } });
	if (D.one) { open(D.one, true); }
})();
