/* WBW Property Appointment Booking – day / time picker, booking, move and cancel. */
(function () {
	'use strict';
	var C = window.WBWBK || {};

	function api(path, opts) {
		opts = opts || {};
		opts.credentials = 'same-origin';
		opts.headers = { 'X-WP-Nonce': C.nonce || '' };
		return fetch(C.rest + path, opts).then(function (r) {
			return r.json().then(function (j) { return { ok: r.ok, j: j }; }, function () { return { ok: false, j: {} }; });
		});
	}
	function msg(box, text, ok) {
		var m = box.querySelector(':scope > .wbwbk-msg');
		m.textContent = text;
		m.className = 'wbwbk-msg ' + (ok ? 'is-ok' : 'is-err');
	}
	function press(group, btn) {
		group.querySelectorAll('[aria-pressed]').forEach(function (b) { b.setAttribute('aria-pressed', 'false'); });
		btn.setAttribute('aria-pressed', 'true');
	}

	function setup(w) {
		if (w.dataset.ready) { return; }
		w.dataset.ready = 1;
		var days = w.querySelector('.wbwbk-days'), wrap = w.querySelector('.wbwbk-timewrap'), times = w.querySelector('.wbwbk-times'),
			form = w.querySelector('.wbwbk-form'), sum = w.querySelector('.wbwbk-sum'), dayLabel = '';
		if (!days) { return; }

		days.addEventListener('click', function (e) {
			var b = e.target.closest('.wbwbk-day');
			if (!b || b.disabled) { return; }
			press(days, b);
			form.hidden = true; wrap.hidden = false;
			times.innerHTML = '<p class="wbwbk-wait">' + (C.loading || '…') + '</p>';
			var q = 'slots?property=' + w.dataset.property + '&date=' + b.dataset.date + (w.dataset.token ? '&token=' + encodeURIComponent(w.dataset.token) : '');
			api(q).then(function (res) {
				times.innerHTML = '';
				dayLabel = res.j.day || '';
				var list = (res.ok && res.j.times) || [];
				if (!list.length) { times.innerHTML = '<p class="wbwbk-none">' + C.none + '</p>'; return; }
				list.forEach(function (t) {
					var x = document.createElement('button');
					x.type = 'button'; x.className = 'wbwbk-time'; x.dataset.time = t.time; x.textContent = t.label; x.setAttribute('aria-pressed', 'false');
					times.appendChild(x);
				});
				form.elements.date.value = b.dataset.date;
			});
		});

		times.addEventListener('click', function (e) {
			var b = e.target.closest('.wbwbk-time');
			if (!b) { return; }
			press(times, b);
			form.elements.time.value = b.dataset.time;
			sum.textContent = dayLabel + ' · ' + b.textContent;
			form.hidden = false;
			var first = form.querySelector('input:not([type=hidden]):not([name=website])');
			if (first && !first.value) { first.focus({ preventScroll: true }); }
			form.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
		});

		form.addEventListener('submit', function (e) {
			e.preventDefault();
			var bad = Array.prototype.find.call(form.querySelectorAll('[required]'), function (i) { return !i.value.trim() || (i.type === 'email' && !/^\S+@\S+\.\S+$/.test(i.value)); });
			if (bad) { bad.setAttribute('aria-invalid', 'true'); bad.focus(); return; }
			var btn = form.querySelector('.wbwbk-btn'), label = btn.textContent, fd = new FormData(form);
			btn.disabled = true; btn.textContent = C.wait;
			var path = 'book';
			if (w.dataset.token) { path = 'manage'; fd.append('token', w.dataset.token); fd.append('do', 'move'); } else { fd.append('property', w.dataset.property); }
			api(path, { method: 'POST', body: fd }).then(function (res) {
				var box = w.closest('.wbwbk-manage') || w;
				if (res.ok && res.j.ok) {
					var body = w.querySelector('.wbwbk-body');
					body.innerHTML = '<div class="wbwbk-done"><b>✓</b><p>' + (res.j.when ? '<strong></strong><br>' : '') + '<span></span></p></div>';
					if (res.j.when) { body.querySelector('strong').textContent = res.j.when; }
					body.querySelector('span').textContent = res.j.message;
					if (box !== w) { box.querySelector('.wbwbk-actions') && box.querySelector('.wbwbk-actions').remove(); }
				} else {
					msg(box, (res.j && res.j.message) || C.err, false);
					btn.disabled = false; btn.textContent = label;
					if (res.j && res.j.code === 'wbwbk_slot') { var d = days.querySelector('[aria-pressed=true]'); if (d) { d.click(); } }
				}
			}, function () { msg(w, C.err, false); btn.disabled = false; btn.textContent = label; });
		});
	}

	document.addEventListener('click', function (e) {
		var open = e.target.closest('[data-wbwbk-open]');
		if (open) {
			var dlg = document.getElementById('wbwbk-dialog');
			if (dlg && dlg.showModal) { e.preventDefault(); dlg.showModal(); var f = dlg.querySelector('.wbwbk-day:not([disabled])'); if (f) { f.focus(); } }
			return;
		}
		if (e.target.closest('[data-wbwbk-close]')) { e.target.closest('dialog').close(); return; }
		if (e.target.tagName === 'DIALOG' && e.target.classList.contains('wbwbk-dialog')) { e.target.close(); return; }
		var mv = e.target.closest('[data-wbwbk-move]');
		if (mv) { var m = mv.closest('.wbwbk-manage').querySelector('.wbwbk-move'); m.hidden = !m.hidden; return; }
		var cx = e.target.closest('[data-wbwbk-cancel]');
		if (cx) {
			if (!window.confirm(C.sure)) { return; }
			var box = cx.closest('.wbwbk-manage'), fd = new FormData();
			fd.append('token', box.dataset.token); fd.append('do', 'cancel'); cx.disabled = true;
			api('manage', { method: 'POST', body: fd }).then(function (res) {
				msg(box, (res.j && res.j.message) || C.err, res.ok && res.j.ok);
				if (res.ok && res.j.ok) { box.querySelector('.wbwbk-actions').remove(); var mvw = box.querySelector('.wbwbk-move'); if (mvw) { mvw.remove(); } var bd = box.querySelector('.wbwbk-badge'); if (bd) { bd.className = 'wbwbk-badge is-cancelled'; bd.textContent = '✕'; } } else { cx.disabled = false; }
			});
		}
	});
	document.addEventListener('input', function (e) { if (e.target.removeAttribute) { e.target.removeAttribute('aria-invalid'); } });

	function boot() { document.querySelectorAll('.wbwbk[data-property]').forEach(setup); }
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', boot); } else { boot(); }
})();
