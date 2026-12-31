/* WBW Real Estate Messaging – pop-up, sending without reload, new messages every few seconds. */
(function () {
	'use strict';
	var C = window.WBWMSG || {};

	function post(data) {
		data.append('nonce', C.nonce);
		return fetch(C.ajax, { method: 'POST', body: data, credentials: 'same-origin' }).then(function (r) { return r.json(); });
	}

	/* ---------- pop-up on property pages ---------- */
	var dlg = document.getElementById('wbwmsg-dialog');
	function openDialog() {
		if (!dlg) { return; }
		if (dlg.showModal) { dlg.showModal(); } else { dlg.setAttribute('open', ''); }
		var t = dlg.querySelector('textarea');
		if (t) { t.focus(); t.setSelectionRange(t.value.length, t.value.length); }
	}
	document.addEventListener('click', function (e) {
		if (e.target.closest('[data-wbwmsg-open]')) { e.preventDefault(); openDialog(); }
		if (e.target.closest('[data-wbwmsg-close]') && dlg) { dlg.close ? dlg.close() : dlg.removeAttribute('open'); }
		var c = e.target.closest('[data-wbwmsg-confirm]');
		if (c && !window.confirm(c.getAttribute('data-wbwmsg-confirm'))) { e.preventDefault(); }
	});
	if (dlg) {
		dlg.addEventListener('click', function (e) { if (e.target === dlg) { dlg.close(); } });
		if (location.hash === '#wbwmsg-open') { setTimeout(openDialog, 300); }
		var form = dlg.querySelector('form');
		form.addEventListener('submit', function (e) {
			e.preventDefault();
			var st = form.querySelector('.wbwmsg-status'), btn = form.querySelector('[type=submit]');
			btn.disabled = true; st.className = 'wbwmsg-status'; st.textContent = C.sending;
			var fd = new FormData(form); fd.set('action', 'wbwmsg_send');
			post(fd).then(function (r) {
				btn.disabled = false;
				if (!r || !r.success) { st.className = 'wbwmsg-status is-err'; st.textContent = (r && r.data && r.data.message) || C.failed; return; }
				st.className = 'wbwmsg-status is-ok';
				st.innerHTML = '';
				st.appendChild(document.createTextNode(C.sent + ' '));
				var a = document.createElement('a'); a.href = r.data.url; a.textContent = C.open + ' →'; st.appendChild(a);
				form.querySelector('textarea').value = '';
				btn.hidden = true;
			}).catch(function () { btn.disabled = false; st.className = 'wbwmsg-status is-err'; st.textContent = C.failed; });
		});
	}

	/* ---------- inbox ---------- */
	var chat = document.querySelector('.wbwmsg-chat');
	if (!chat) { return; }
	var box = chat.querySelector('.wbwmsg-msgs');
	var tid = chat.getAttribute('data-thread');
	var after = parseInt(chat.getAttribute('data-after'), 10) || 0;
	var compose = chat.querySelector('.wbwmsg-compose');
	var tip = chat.querySelector('.wbwmsg-tip');
	var tipText = tip ? tip.textContent : '';

	function bottom() { box.scrollTop = box.scrollHeight; }
	bottom();
	box.querySelectorAll('img').forEach(function (i) { i.addEventListener('load', bottom); });

	function add(m) {
		if (box.querySelector('[data-id="' + m.id + '"]')) { return; }
		var w = document.createElement('div'); w.innerHTML = m.html;
		var el = w.firstElementChild; el.classList.add('is-new');
		box.appendChild(el);
		after = Math.max(after, m.id);
		var img = el.querySelector('img'); if (img) { img.addEventListener('load', bottom); }
		bottom();
	}

	function setUnread(n) {
		document.querySelectorAll('.wbwua-badge').forEach(function (b) { b.textContent = n; b.hidden = !n; });
		document.title = document.title.replace(/^\(\d+\)\s/, '');
		if (n) { document.title = '(' + n + ') ' + document.title; }
	}

	if (compose) {
		var ta = compose.querySelector('textarea'), file = compose.querySelector('input[type=file]'), chip = compose.querySelector('.wbwmsg-chip'), send = compose.querySelector('.wbwmsg-send');
		var grow = function () { ta.style.height = 'auto'; ta.style.height = Math.min(160, ta.scrollHeight + 2) + 'px'; };
		ta.addEventListener('input', grow);
		ta.addEventListener('keydown', function (e) {
			if (e.key === 'Enter' && !e.shiftKey && !e.isComposing && window.matchMedia('(min-width: 783px)').matches) { e.preventDefault(); compose.requestSubmit ? compose.requestSubmit() : compose.dispatchEvent(new Event('submit', { cancelable: true })); }
		});
		if (file) {
			file.addEventListener('change', function () {
				var f = file.files[0];
				if (!f) { chip.hidden = true; return; }
				if (f.size > C.maxMb * 1048576) { file.value = ''; chip.hidden = true; tip.textContent = C.tooBig; tip.className = 'wbwmsg-tip is-err'; return; }
				chip.textContent = '📎 ' + f.name + ' ';
				var x = document.createElement('button'); x.type = 'button'; x.textContent = '×'; x.setAttribute('aria-label', 'Remove');
				x.addEventListener('click', function () { file.value = ''; chip.hidden = true; });
				chip.appendChild(x); chip.hidden = false;
			});
		}
		compose.addEventListener('submit', function (e) {
			e.preventDefault();
			if (!ta.value.trim() && !(file && file.files.length)) { ta.focus(); return; }
			var fd = new FormData(compose); fd.set('action', 'wbwmsg_send');
			send.disabled = true;
			if (tip) { tip.className = 'wbwmsg-tip'; tip.textContent = C.sending; }
			post(fd).then(function (r) {
				send.disabled = false;
				if (!r || !r.success) { if (tip) { tip.className = 'wbwmsg-tip is-err'; tip.textContent = (r && r.data && r.data.message) || C.failed; } return; }
				if (tip) { tip.textContent = tipText; }
				ta.value = ''; grow();
				if (file) { file.value = ''; chip.hidden = true; }
				add(r.data.message);
				ta.focus();
			}).catch(function () { send.disabled = false; if (tip) { tip.className = 'wbwmsg-tip is-err'; tip.textContent = C.failed; } });
		});
	}

	function poll() {
		if (document.hidden) { return; }
		var fd = new FormData(); fd.append('action', 'wbwmsg_poll'); fd.append('thread', tid); fd.append('after', after);
		post(fd).then(function (r) {
			if (!r || !r.success) { return; }
			(r.data.messages || []).forEach(add);
			setUnread(r.data.unread);
			if (r.data.status && r.data.status !== 'open' && compose) { location.reload(); }
		}).catch(function () {});
	}
	setInterval(poll, (C.poll || 20) * 1000);
	document.addEventListener('visibilitychange', function () { if (!document.hidden) { poll(); } });
})();
