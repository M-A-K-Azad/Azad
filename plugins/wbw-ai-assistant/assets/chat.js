/* WBW AI Property Assistant – chat widget. No dependencies. */
(function () {
	'use strict';
	var C = window.wbwaiCfg;
	if (!C || !window.fetch) { return; }
	var T = C.i18n;
	var KEY = 'wbwai_chat_v1';
	var state = load();
	var busy = false;
	var els = {};

	function load() {
		try {
			var s = JSON.parse(sessionStorage.getItem(KEY) || 'null');
			if (s && Array.isArray(s.msgs)) { return s; }
		} catch (e) {}
		return { token: '', msgs: [], open: false };
	}
	function save() {
		try { sessionStorage.setItem(KEY, JSON.stringify({ token: state.token, msgs: state.msgs.slice(-40), open: state.open })); } catch (e) {}
	}
	function consent() {
		try { return localStorage.getItem('wbwai_consent'); } catch (e) { return null; }
	}
	function setConsent(v) {
		try { localStorage.setItem('wbwai_consent', v); } catch (e) {}
	}

	function el(tag, cls, text) {
		var e = document.createElement(tag);
		if (cls) { e.className = cls; }
		if (text !== undefined && text !== null) { e.textContent = text; }
		return e;
	}
	function icon(path, size) {
		var ns = 'http://www.w3.org/2000/svg';
		var s = document.createElementNS(ns, 'svg');
		s.setAttribute('viewBox', '0 0 24 24');
		s.setAttribute('width', size || 22);
		s.setAttribute('height', size || 22);
		s.setAttribute('aria-hidden', 'true');
		var p = document.createElementNS(ns, 'path');
		p.setAttribute('d', path);
		p.setAttribute('fill', 'currentColor');
		s.appendChild(p);
		return s;
	}
	var I = {
		chat: 'M4 4h16a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H8l-4 4V6a2 2 0 0 1 2-2zm3 6v2h2v-2H7zm4 0v2h2v-2h-2zm4 0v2h2v-2h-2z',
		close: 'M6.4 5 12 10.6 17.6 5 19 6.4 13.4 12l5.6 5.6-1.4 1.4L12 13.4 6.4 19 5 17.6 10.6 12 5 6.4z',
		send: 'M3 20.5 21 12 3 3.5V10l12 2-12 2z',
		reset: 'M12 5V2L7 6l5 4V7a5 5 0 1 1-5 5H5a7 7 0 1 0 7-7z',
		phone: 'M6.6 10.8a15.1 15.1 0 0 0 6.6 6.6l2.2-2.2c.3-.3.7-.4 1-.2 1.1.4 2.3.6 3.6.6.6 0 1 .4 1 1V20c0 .6-.4 1-1 1A17 17 0 0 1 3 4c0-.6.4-1 1-1h3.5c.6 0 1 .4 1 1 0 1.3.2 2.5.6 3.6.1.3 0 .7-.2 1z',
		wa: 'M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2zm5.3 14.2c-.2.6-1.3 1.2-1.8 1.2-.5.1-1 .2-3.3-.7-2.8-1.1-4.5-3.9-4.7-4.1-.1-.2-1.1-1.5-1.1-2.8s.7-2 1-2.3c.2-.3.5-.3.7-.3h.5c.2 0 .4 0 .6.5l.9 2.1c.1.2.1.4 0 .5l-.4.6-.4.4c-.1.2-.3.3-.1.6.1.3.7 1.2 1.5 1.9 1 .9 1.9 1.2 2.2 1.3.3.2.4.1.6-.1l.8-1c.2-.3.4-.2.6-.1l2 1c.3.1.5.2.5.3.1.2.1.6-.1 1z',
		form: 'M4 4h16v2H4zm0 4h16v12H4zm2 2v2h12v-2zm0 4v2h8v-2z',
		home: 'M12 3 2 12h3v8h5v-5h4v5h5v-8h3z'
	};

	/* ------------------------------------------------------------ build */

	function build() {
		var host = document.querySelector('[data-wbwai-inline]');
		C.inline = !!host;
		var root = el('div', 'wbwai wbwai-' + C.position + (C.inline ? ' wbwai-inline' : ''));
		// WBW Contact Buttons on the same side: sit above its button instead of on top of it.
		if (!C.inline && document.querySelector('.wbwcb.wbwcb-pos-' + C.position)) {
			root.className += ' wbwai-stack';
		}
		if (!C.inline && document.querySelector('.wbwcb.wbwcb-m-bar')) {
			root.className += ' wbwai-above-bar';
		}
		root.style.setProperty('--wbwai-accent', C.accent);

		var panel = el('section', 'wbwai-panel');
		panel.setAttribute('role', 'dialog');
		panel.setAttribute('aria-label', C.name);
		if (!C.inline) { panel.hidden = true; }

		var head = el('header', 'wbwai-head');
		var av = el('span', 'wbwai-av');
		av.appendChild(icon(I.home, 20));
		var ht = el('div', 'wbwai-ht');
		ht.appendChild(el('strong', '', C.name));
		ht.appendChild(el('span', 'wbwai-online', '●'));
		head.appendChild(av);
		head.appendChild(ht);
		var reset = el('button', 'wbwai-icon');
		reset.type = 'button';
		reset.title = T.clear;
		reset.setAttribute('aria-label', T.clear);
		reset.appendChild(icon(I.reset, 18));
		reset.addEventListener('click', clearChat);
		head.appendChild(reset);
		if (!C.inline) {
			var x = el('button', 'wbwai-icon');
			x.type = 'button';
			x.setAttribute('aria-label', T.close);
			x.appendChild(icon(I.close, 18));
			x.addEventListener('click', function () { toggle(false); });
			head.appendChild(x);
		}
		panel.appendChild(head);

		var log = el('div', 'wbwai-log');
		log.setAttribute('aria-live', 'polite');
		log.setAttribute('aria-relevant', 'additions');
		panel.appendChild(log);

		var form = el('form', 'wbwai-input');
		var ta = el('textarea');
		ta.rows = 1;
		ta.placeholder = T.placeholder;
		ta.setAttribute('aria-label', T.placeholder);
		ta.maxLength = C.maxChars || 600;
		ta.addEventListener('keydown', function (e) {
			if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); submit(); }
		});
		ta.addEventListener('input', function () {
			ta.style.height = 'auto';
			ta.style.height = Math.min(ta.scrollHeight, 120) + 'px';
		});
		var send = el('button', 'wbwai-send');
		send.type = 'submit';
		send.setAttribute('aria-label', T.send);
		send.appendChild(icon(I.send, 20));
		form.appendChild(ta);
		form.appendChild(send);
		form.addEventListener('submit', function (e) { e.preventDefault(); submit(); });
		panel.appendChild(form);

		if (C.disclosure) {
			panel.appendChild(el('p', 'wbwai-disc', C.disclosure));
		}
		root.appendChild(panel);

		if (!C.inline) {
			var fab = el('button', 'wbwai-fab');
			fab.type = 'button';
			fab.setAttribute('aria-label', T.open);
			fab.setAttribute('aria-expanded', 'false');
			fab.appendChild(icon(I.chat, 26));
			fab.appendChild(el('span', 'wbwai-fab-t', T.open));
			fab.addEventListener('click', function () { toggle(panel.hidden); });
			root.appendChild(fab);
			els.fab = fab;
			document.addEventListener('keydown', function (e) {
				if (e.key === 'Escape' && !panel.hidden) { toggle(false); }
			});
		}
		els.root = root;
		els.panel = panel;
		els.log = log;
		els.ta = ta;
		els.send = send;

		(host || document.body).appendChild(root);
		renderAll();
		if (!C.inline && state.open) { toggle(true); }
	}

	function toggle(open) {
		els.panel.hidden = !open;
		els.root.classList.toggle('is-open', open);
		if (els.fab) { els.fab.setAttribute('aria-expanded', open ? 'true' : 'false'); }
		state.open = open;
		save();
		if (open) { setTimeout(function () { els.ta.focus(); scroll(); }, 30); }
		else if (els.fab) { els.fab.focus(); }
	}

	/* ------------------------------------------------------------ render */

	function scroll() { els.log.scrollTop = els.log.scrollHeight; }

	function bubble(role, text) {
		var b = el('div', 'wbwai-msg wbwai-' + role);
		String(text || '').split(/\n{2,}/).forEach(function (para) {
			var p = el('p');
			para.split('\n').forEach(function (line, i) {
				if (i) { p.appendChild(document.createElement('br')); }
				p.appendChild(document.createTextNode(line));
			});
			b.appendChild(p);
		});
		return b;
	}

	function cards(list) {
		var wrap = el('div', 'wbwai-cards');
		list.forEach(function (c) {
			var a = el('a', 'wbwai-card');
			a.href = c.url;
			if (c.img) {
				var im = el('img');
				im.src = c.img;
				im.alt = '';
				im.loading = 'lazy';
				a.appendChild(im);
			} else {
				var ph = el('span', 'wbwai-noimg');
				ph.appendChild(icon(I.home, 28));
				a.appendChild(ph);
			}
			var body = el('span', 'wbwai-cb');
			if (c.badge) { body.appendChild(el('span', 'wbwai-badge', c.badge)); }
			body.appendChild(el('strong', '', c.title));
			if (c.price) { body.appendChild(el('span', 'wbwai-price', c.price)); }
			if (c.location) { body.appendChild(el('span', 'wbwai-loc', c.location)); }
			if (c.meta) { body.appendChild(el('span', 'wbwai-meta', c.meta)); }
			a.appendChild(body);
			wrap.appendChild(a);
		});
		return wrap;
	}

	function handoff(h, pid) {
		var wrap = el('div', 'wbwai-handoff');
		var c = h.contacts || {};
		if (c.phone) { wrap.appendChild(contactBtn(c.phone, I.phone, T.call, 'phone', pid)); }
		if (c.whatsapp) { wrap.appendChild(contactBtn(c.whatsapp, I.wa, T.whatsapp, 'whatsapp', pid)); }
		if (c.form && C.leadForm) {
			var f = el('button', 'wbwai-cbtn');
			f.type = 'button';
			f.appendChild(icon(I.form, 18));
			f.appendChild(document.createTextNode(T.form));
			f.addEventListener('click', function () {
				addLead({ pid: pid || C.pid, title: '', note: '' });
			});
			wrap.appendChild(f);
		}
		return wrap;
	}

	function contactBtn(href, path, label, what, pid) {
		var a = el('a', 'wbwai-cbtn');
		a.href = href;
		if (what === 'whatsapp') { a.target = '_blank'; a.rel = 'noopener'; }
		a.appendChild(icon(path, 18));
		a.appendChild(document.createTextNode(label));
		a.addEventListener('click', function () {
			post('event', { what: what, token: state.token, pid: pid || C.pid }).catch(function () {});
		});
		return a;
	}

	function leadForm(l) {
		var f = el('form', 'wbwai-lead');
		f.appendChild(el('strong', '', T.leadTitle + (l.title ? ' – ' + l.title : '')));
		function field(name, label, type, val) {
			var w = el('label');
			w.appendChild(el('span', '', label));
			var i = type === 'textarea' ? el('textarea') : el('input');
			if (type !== 'textarea') { i.type = type; }
			i.name = name;
			if (val) { i.value = val; }
			if (name === 'phone') { i.autocomplete = 'tel'; }
			if (name === 'email') { i.autocomplete = 'email'; }
			if (name === 'name') { i.autocomplete = 'name'; }
			w.appendChild(i);
			f.appendChild(w);
			return i;
		}
		var u = C.user || {};
		field('name', T.leadName, 'text', u.name);
		field('phone', T.leadPhone, 'tel', '');
		field('email', T.leadEmail, 'email', u.email);
		field('message', T.leadMsg, 'textarea', l.note || '');
		var hp = el('input');
		hp.type = 'text';
		hp.name = 'website';
		hp.tabIndex = -1;
		hp.autocomplete = 'off';
		hp.className = 'wbwai-hp';
		hp.setAttribute('aria-hidden', 'true');
		f.appendChild(hp);
		if (C.leadConsent) {
			var cl = el('label', 'wbwai-agree');
			var cb = el('input');
			cb.type = 'checkbox';
			cb.name = 'agree';
			cl.appendChild(cb);
			cl.appendChild(document.createTextNode(' ' + C.leadConsent + ' '));
			if (C.privacy) {
				var pl = el('a', '', T.privacy);
				pl.href = C.privacy;
				pl.target = '_blank';
				pl.rel = 'noopener';
				cl.appendChild(pl);
			}
			f.appendChild(cl);
		}
		var note = el('p', 'wbwai-note');
		f.appendChild(note);
		var b = el('button', 'wbwai-primary', T.leadSend);
		b.type = 'submit';
		f.appendChild(b);
		f.addEventListener('submit', function (e) {
			e.preventDefault();
			function v(n) { var i = f.querySelector('[name="' + n + '"]'); return i ? i.value.trim() : ''; }
			var ag = f.querySelector('[name="agree"]');
			var d = {
				name: v('name'), phone: v('phone'), email: v('email'),
				message: v('message'), website: v('website'), agree: ag ? ag.checked : true,
				pid: l.pid || 0, token: state.token, page: location.href
			};
			if (!d.name || (!d.phone && !d.email)) { note.textContent = T.leadNeed; return; }
			b.disabled = true;
			note.textContent = '';
			post('lead', d).then(function () {
				f.replaceWith(bubble('assistant', T.leadOk));
				push({ role: 'assistant', text: T.leadOk });
			}).catch(function (err) {
				b.disabled = false;
				note.textContent = err.message || T.error;
			});
		});
		return f;
	}

	function addLead(l) {
		var f = leadForm(l);
		els.log.appendChild(f);
		scroll();
		var first = f.querySelector('input');
		if (first) { first.focus(); }
	}

	function renderMsg(m) {
		var frag = document.createDocumentFragment();
		frag.appendChild(bubble(m.role, m.text));
		if (m.cards && m.cards.length) { frag.appendChild(cards(m.cards)); }
		var a = m.actions || {};
		if (a.handoff) { frag.appendChild(handoff(a.handoff, a.lead ? a.lead.pid : 0)); }
		return frag;
	}

	function renderAll() {
		els.log.textContent = '';
		els.log.appendChild(bubble('assistant', C.welcome));
		state.msgs.forEach(function (m) { els.log.appendChild(renderMsg(m)); });
		if (!state.msgs.length) { chips(); }
		scroll();
	}

	function chips() {
		var list = (C.suggestions || []).slice();
		if (C.pid) { list.unshift(T.aboutPage); }
		if (!list.length) { return; }
		var w = el('div', 'wbwai-chips');
		list.forEach(function (s) {
			var b = el('button', 'wbwai-chip', s);
			b.type = 'button';
			b.addEventListener('click', function () {
				w.remove();
				els.ta.value = s;
				submit();
			});
			w.appendChild(b);
		});
		els.log.appendChild(w);
	}

	function consentPrompt() {
		if (!C.askConsent || consent() || els.log.querySelector('.wbwai-consent')) { return; }
		var w = el('div', 'wbwai-consent');
		w.appendChild(el('p', '', T.consentQ));
		var y = el('button', 'wbwai-chip', T.yes);
		var n = el('button', 'wbwai-chip', T.no);
		y.type = n.type = 'button';
		y.addEventListener('click', function () { setConsent('yes'); w.remove(); });
		n.addEventListener('click', function () { setConsent('no'); w.remove(); });
		w.appendChild(y);
		w.appendChild(n);
		els.log.appendChild(w);
		scroll();
	}

	function push(m) {
		state.msgs.push(m);
		save();
	}

	function clearChat() {
		state = { token: '', msgs: [], open: state.open };
		save();
		renderAll();
		els.ta.focus();
	}

	/* ------------------------------------------------------------ network */

	function post(path, body, retried) {
		var h = { 'Content-Type': 'application/json' };
		if (C.nonce && !retried) { h['X-WP-Nonce'] = C.nonce; }
		return fetch(C.rest + path, { method: 'POST', headers: h, body: JSON.stringify(body), credentials: 'same-origin' })
			.then(function (r) {
				return r.json().catch(function () { return {}; }).then(function (j) {
					if (!r.ok) {
						// An old nonce from a cached page: try again as a guest.
						if (j && j.code === 'rest_cookie_invalid_nonce' && !retried) { return post(path, body, true); }
						var e = new Error((j && j.message) || T.error);
						e.code = j && j.code;
						throw e;
					}
					return j;
				});
			});
	}

	function typing() {
		var t = el('div', 'wbwai-msg wbwai-assistant wbwai-typing');
		t.appendChild(el('span', 'wbwai-dots'));
		t.appendChild(el('span', 'wbwai-tt', T.typing));
		els.log.appendChild(t);
		scroll();
		return t;
	}

	function submit(text) {
		var msg = (text || els.ta.value).trim();
		if (!msg || busy) { return; }
		if (msg.length > (C.maxChars || 600)) {
			els.log.appendChild(bubble('error', T.tooLong));
			scroll();
			return;
		}
		var chip = els.log.querySelector('.wbwai-chips');
		if (chip) { chip.remove(); }
		els.ta.value = '';
		els.ta.style.height = 'auto';
		var history = state.msgs.map(function (m) { return { role: m.role, text: m.text }; });
		push({ role: 'user', text: msg });
		els.log.appendChild(bubble('user', msg));
		consentPrompt();
		busy = true;
		els.send.disabled = true;
		els.root.classList.add('is-busy');
		var t = typing();
		post('chat', {
			message: msg, history: history, token: state.token, pid: C.pid,
			page: location.href, consent: consent() === 'yes'
		}).then(function (r) {
			t.remove();
			state.token = r.token || state.token;
			var m = { role: 'assistant', text: r.text, cards: r.cards || [], actions: r.actions || {} };
			push(m);
			els.log.appendChild(renderMsg(m));
			if (m.actions.lead && C.leadForm) { addLead(m.actions.lead); }
			scroll();
		}).catch(function (err) {
			t.remove();
			// Take the unanswered message back out, so a retry does not repeat it.
			state.msgs.pop();
			save();
			var e = el('div', 'wbwai-msg wbwai-error');
			e.appendChild(el('p', '', navigator.onLine === false ? T.offline : (err.message || T.error)));
			var r = el('button', 'wbwai-chip', T.retry);
			r.type = 'button';
			r.addEventListener('click', function () {
				e.remove();
				var users = els.log.querySelectorAll('.wbwai-user');
				if (users.length) { users[users.length - 1].remove(); }
				submit(msg);
			});
			e.appendChild(r);
			els.log.appendChild(e);
			scroll();
		}).then(function () {
			busy = false;
			els.send.disabled = false;
			els.root.classList.remove('is-busy');
			if (!C.inline || document.activeElement === document.body) { els.ta.focus(); }
		});
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', build);
	} else {
		build();
	}
}());
