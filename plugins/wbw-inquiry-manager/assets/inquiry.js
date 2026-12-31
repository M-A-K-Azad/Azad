/* WBW Property Inquiry Manager – sends the inquiry form without reloading the page. */
(function () {
	'use strict';
	var C = window.WBWIQ || {};
	function show(f, text, ok) {
		var m = f.querySelector('.wbwiq-msg');
		m.textContent = text;
		m.className = 'wbwiq-msg ' + (ok ? 'is-ok' : 'is-err');
	}
	document.addEventListener('submit', function (e) {
		var f = e.target;
		if (!f.classList || !f.classList.contains('wbwiq')) { return; }
		e.preventDefault();
		var name = f.elements.name, phone = f.elements.phone, consent = f.elements.consent;
		if (!name.value.trim()) { name.focus(); name.setAttribute('aria-invalid', 'true'); return; }
		if (!phone.value.trim()) { phone.focus(); phone.setAttribute('aria-invalid', 'true'); return; }
		if (consent && !consent.checked) { consent.focus(); return; }
		var btn = f.querySelector('.wbwiq-btn'), label = btn.textContent;
		btn.disabled = true; btn.textContent = C.wait || '…';
		fetch(C.rest, { method: 'POST', body: new FormData(f), credentials: 'same-origin', headers: { 'X-WP-Nonce': C.nonce || '' } })
			.then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
			.then(function (res) {
				if (res.ok && res.j && res.j.ok) {
					show(f, res.j.message, true);
					f.querySelectorAll('input[type=text],input[type=tel],input[type=email],textarea').forEach(function (i) { if (i.name !== 'website') { i.value = ''; } });
				} else {
					show(f, (res.j && res.j.message) || C.err, false);
				}
			})
			.catch(function () { show(f, C.err, false); })
			.then(function () { btn.disabled = false; btn.textContent = label; });
	});
	document.addEventListener('input', function (e) { if (e.target.removeAttribute) { e.target.removeAttribute('aria-invalid'); } });
})();
