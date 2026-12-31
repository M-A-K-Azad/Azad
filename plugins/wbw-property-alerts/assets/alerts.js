/* WBW Property Alerts – "Save this search" button and pop-up. */
(function (start) {
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', start); } else { start(); }
})(function () {
	'use strict';
	var A = window.WBWAL || {};
	var dlg = document.getElementById('wbwal-dialog');
	if (!dlg) { return; }
	var form = dlg.querySelector('form'), st = dlg.querySelector('.wbwal-d-status'), go = dlg.querySelector('.wbwal-d-go');
	var bell = '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 8a6 6 0 1 1 12 0c0 7 3 8 3 8H3s3-1 3-8M10 21h4"/></svg>';

	// What the visitor searched for, in words, from the filter chips above the results.
	function summary() {
		var out = [];
		document.querySelectorAll('.wbw-ps-chip:not(.wbw-ps-chip-clear)').forEach(function (c) {
			var t = c.firstChild && c.firstChild.nodeType === 3 ? c.firstChild.textContent.trim() : '';
			if (t && out.indexOf(t) < 0) { out.push(t); }
		});
		return out.length ? out.join(' · ') : A.all;
	}

	function open() {
		var s = summary();
		dlg.querySelector('.wbwal-d-sum').textContent = s;
		var n = dlg.querySelector('#wbwal-name'); n.value = s.slice(0, 120);
		st.textContent = ''; st.className = 'wbwal-d-status';
		if (go) { go.hidden = false; go.disabled = false; }
		form.querySelectorAll('input,fieldset,label,.wbwal-d-to').forEach(function (x) { x.hidden = false; });
		if (dlg.showModal) { dlg.showModal(); } else { dlg.setAttribute('open', ''); }
		var e = dlg.querySelector('#wbwal-email'); (e || n).focus();
	}
	function close() { if (dlg.close) { dlg.close(); } else { dlg.removeAttribute('open'); } }

	document.addEventListener('click', function (e) {
		if (e.target.closest('.wbwal-save')) { e.preventDefault(); open(); }
	});
	dlg.querySelectorAll('.wbwal-d-x, .wbwal-d-cancel').forEach(function (b) { b.addEventListener('click', close); });
	dlg.addEventListener('click', function (e) { if (e.target === dlg) { close(); } });

	form.addEventListener('submit', function (e) {
		e.preventDefault();
		var email = form.querySelector('[name=email]');
		if (email && !email.checkValidity()) { email.reportValidity(); return; }
		var consent = form.querySelector('[name=consent]');
		if (consent && !consent.checked) { consent.reportValidity(); return; }
		var fd = new FormData(form);
		fd.append('action', 'wbwal_save'); fd.append('nonce', A.nonce);
		fd.append('q', location.search); fd.append('page', location.href);
		go.disabled = true; st.className = 'wbwal-d-status'; st.textContent = A.saving;
		fetch(A.ajax, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (r) {
			var ok = r && r.success, d = (r && r.data) || {};
			st.className = 'wbwal-d-status ' + (ok ? 'is-ok' : 'is-err');
			st.textContent = d.message || A.failed;
			if (ok && d.manage) { var a = document.createElement('a'); a.href = d.manage; a.textContent = A.manage + ' →'; st.appendChild(document.createTextNode(' ')); st.appendChild(a); }
			if (ok) { go.hidden = true; form.querySelectorAll('.wbwal-d-body > input, .wbwal-d-body > label, .wbwal-d-body > fieldset, .wbwal-d-to').forEach(function (x) { x.hidden = true; }); }
			else { go.disabled = false; }
		}).catch(function () { go.disabled = false; st.className = 'wbwal-d-status is-err'; st.textContent = A.failed; });
	});

	// Put the button next to "Sort by" above search results (again after each new search).
	function addButtons() {
		if (!A.auto) { return; }
		document.querySelectorAll('.wbw-ps-bar').forEach(function (bar) {
			if (bar.querySelector('.wbwal-save')) { return; }
			var b = document.createElement('button');
			b.type = 'button'; b.className = 'wbwal-save is-auto';
			b.innerHTML = bell + '<span></span>'; b.lastChild.textContent = A.button;
			var sort = bar.querySelector('.wbw-ps-sort');
			var box = document.createElement('div'); box.className = 'wbwal-bar-r';
			if (sort) { bar.insertBefore(box, sort); box.appendChild(b); box.appendChild(sort); } else { bar.appendChild(b); }
		});
	}
	addButtons();
	if (window.MutationObserver) { new MutationObserver(addButtons).observe(document.body, { childList: true, subtree: true }); }
});
