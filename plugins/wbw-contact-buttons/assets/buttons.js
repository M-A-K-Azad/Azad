/* WBW Real Estate Contact Buttons – panel, greeting, call-back form and click counts. */
(function (start) {
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', start); } else { start(); }
})(function () {
	'use strict';
	var C = window.WBWCB || {};
	var w = document.querySelector('.wbwcb');
	var phone = window.matchMedia('(max-width: 782px)');

	function track(ch, pid) {
		if (!C.track || !ch) { return; }
		var fd = new FormData(); fd.append('action', 'wbwcb_click'); fd.append('channel', ch); fd.append('property', pid || 0);
		if (navigator.sendBeacon) { navigator.sendBeacon(C.ajax, fd); } else { fetch(C.ajax, { method: 'POST', body: fd, keepalive: true }); }
	}

	function showForm(scope) {
		var f = scope.querySelector('.wbwcb-cb');
		if (!f) { return; }
		f.hidden = false;
		var list = scope.querySelector('.wbwcb-list'); if (list) { list.hidden = true; }
		var i = f.querySelector('input[name=name]'); if (i) { i.focus(); }
	}

	document.addEventListener('click', function (e) {
		var a = e.target.closest('[data-ch]');
		if (!a) { return; }
		var scope = a.closest('.wbwcb, .wbwcb-inline');
		track(a.getAttribute('data-ch'), scope && scope.getAttribute('data-property'));
		if (a.getAttribute('data-ch') === 'callback') {
			e.preventDefault();
			if (scope.classList.contains('wbwcb')) { open(true); }
			showForm(scope);
		}
	});

	document.addEventListener('submit', function (e) {
		var f = e.target.closest('.wbwcb-cb');
		if (!f) { return; }
		e.preventDefault();
		var st = f.querySelector('.wbwcb-status'), btn = f.querySelector('.wbwcb-submit');
		var fd = new FormData(f); fd.append('action', 'wbwcb_callback'); fd.append('nonce', C.nonce);
		btn.disabled = true; st.className = 'wbwcb-status'; st.textContent = C.sending;
		fetch(C.ajax, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (r) {
			btn.disabled = false;
			st.className = 'wbwcb-status ' + (r && r.success ? 'is-ok' : 'is-err');
			st.textContent = (r && r.data && r.data.message) || C.failed;
			if (r && r.success) { f.querySelectorAll('input:not([type=hidden]),select,label,.wbwcb-submit').forEach(function (x) { x.hidden = true; }); }
		}).catch(function () { btn.disabled = false; st.className = 'wbwcb-status is-err'; st.textContent = C.failed; });
	});

	if (!w) { return; }
	var panel = w.querySelector('.wbwcb-panel'), launch = w.querySelector('.wbwcb-launch'), greet = w.querySelector('.wbwcb-greet');

	function open(state) {
		var isOpen = typeof state === 'boolean' ? state : panel.hidden;
		panel.hidden = !isOpen;
		w.classList.toggle('is-open', isOpen);
		if (launch) { launch.setAttribute('aria-expanded', isOpen ? 'true' : 'false'); }
		if (isOpen) {
			if (greet) { greet.hidden = true; }
			var list = panel.querySelector('.wbwcb-list'), f = panel.querySelector('.wbwcb-cb');
			if (list) { list.hidden = false; }
			if (f && !f.querySelector('.wbwcb-status.is-ok')) { f.hidden = true; }
			var first = panel.querySelector('.wbwcb-item'); if (first && !phone.matches) { first.focus({ preventScroll: true }); }
		}
	}
	w.addEventListener('click', function (e) {
		if (e.target.closest('[data-wbwcb-toggle]')) { e.preventDefault(); open(); }
		else if (e.target === w && w.classList.contains('is-open')) { open(false); }
	});
	document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !panel.hidden) { open(false); if (launch) { launch.focus(); } } });
	document.addEventListener('click', function (e) {
		if (!panel.hidden && !w.contains(e.target)) { open(false); }
	});
	// Tapping the dimmed background on phones closes the sheet.
	w.addEventListener('pointerdown', function (e) { if (phone.matches && w.classList.contains('is-open') && !e.target.closest('.wbwcb-panel, .wbwcb-bar')) { open(false); } });

	// Keep page content above the phone bar.
	var bar = w.querySelector('.wbwcb-bar');
	function pad() { document.body.style.paddingBottom = bar && phone.matches && w.classList.contains('wbwcb-m-bar') ? (bar.offsetHeight + 'px') : ''; }
	pad(); if (phone.addEventListener) { phone.addEventListener('change', pad); }

	// Greeting bubble: once a day, after a few seconds.
	var after = parseInt(w.getAttribute('data-greet'), 10) || 0;
	var key = 'wbwcb_greet_' + new Date().toISOString().slice(0, 10);
	var seen = false; try { seen = !!localStorage.getItem(key); } catch (x) {}
	if (greet && after > 0 && !seen && !phone.matches) {
		setTimeout(function () { if (panel.hidden) { greet.hidden = false; } }, after * 1000);
		greet.querySelector('.wbwcb-greet-x').addEventListener('click', function () { greet.hidden = true; try { localStorage.setItem(key, '1'); } catch (x) {} });
		greet.querySelector('.wbwcb-greet-b').addEventListener('click', function () { try { localStorage.setItem(key, '1'); } catch (x) {} });
	}
});
