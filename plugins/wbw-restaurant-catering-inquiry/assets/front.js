/* Forms without a page load, short search addresses, the picture gallery and printing.
   Without JavaScript the forms, the search and the pictures still work. */
(function () {
	'use strict';
	var W = window.WBWCI = window.WBWCI || {};
	var each = function (list, f) { [].forEach.call(list, f); };

	/* ---- numbers, the same way as in PHP ---- */
	W.number = function (v) {
		v = String(v == null ? '' : v).replace(/[\s\u00a0\u202f']/g, '');
		var m = /^[^\d\-.,]{0,8}(-?[\d.,]*\d)[^\d]{0,12}$/.exec(v), n = m ? m[1] : '';
		if (/^-?\d{1,3}(,\d{3})+(\.\d+)?$/.test(n)) { n = n.replace(/,/g, ''); }
		else if (/^-?\d{1,3}(\.\d{3}){2,}$/.test(n) || /^-?\d{1,3}(\.\d{3})+,\d+$/.test(n)) { n = n.replace(/\./g, '').replace(',', '.'); }
		else if (/^-?\d+,\d+$/.test(n)) { n = n.replace(',', '.'); }
		n = n === '' ? NaN : Number(n);
		return isFinite(n) && Math.abs(n) < 1e12 ? n : NaN;
	};
	W.format = function (n, places) {
		try { return new Intl.NumberFormat(W.locale, { minimumFractionDigits: places || 0, maximumFractionDigits: places || 0 }).format(n); } catch (e) { return n.toFixed(places || 0); }
	};
	W.money = function (n, places) {
		var s = W.format(Math.abs(n), places == null ? W.decimals : places), c = W.currency, zero = !/[1-9]/.test(s);
		var out = { before: c + s, before_space: c + '\u00a0' + s, after: s + c, after_space: s + '\u00a0' + c };
		return (n < 0 && !zero ? '\u2212' : '') + (out[W.place] || out.before);
	};

	/* ---- forms ---- */
	function mark(form, wrong) {
		var first = null;
		each(form.querySelectorAll('[data-field]'), function (box) {
			var key = box.getAttribute('data-field'), p = box.querySelector('.wbwci-err'), text = wrong[key] || '';
			var c = box.querySelector('input:not([type=hidden]),select,textarea');
			if (!p) { return; }
			p.textContent = text;
			p.hidden = !text;
			if (c) { if (text) { c.setAttribute('aria-invalid', 'true'); first = first || c; } else { c.removeAttribute('aria-invalid'); } }
		});
		return first;
	}
	function say(form, text, tone) {
		var box = form.querySelector('.wbwci-say:last-child');
		box.className = 'wbwci-say is-' + tone;
		box.textContent = text;
		box.style.whiteSpace = 'pre-line';
		box.hidden = !text;
		return box;
	}
	function form(f) {
		f.noValidate = true;
		f.addEventListener('submit', function (e) {
			if (!window.fetch || !window.FormData) { return; }
			e.preventDefault();
			if (f.getAttribute('data-busy')) { return; }
			var ask = e.submitter && e.submitter.getAttribute('data-sure');
			if (ask && !window.confirm(ask)) { return; }
			var wrong = {}, any = false;
			each(f.querySelectorAll('[required]'), function (c) {
				if (c.closest('[hidden]')) { return; }
				if (c.type === 'checkbox' ? !c.checked : !String(c.value).trim()) { wrong[c.closest('[data-field]').getAttribute('data-field')] = c.type === 'checkbox' ? W.tick : W.needed; any = true; }
			});
			var first = mark(f, wrong);
			if (any) { say(f, '', 'bad'); if (first) { first.focus(); } return; }
			var b = e.submitter || f.querySelector('[type=submit]'), old = b.textContent;
			f.setAttribute('data-busy', '1');
			b.disabled = true;
			b.textContent = W.sending;
			var free = function () { f.removeAttribute('data-busy'); b.disabled = false; b.textContent = old; };
			/* A page from a cache can hold an old code, so a fresh one is asked for first. */
			fetch(W.ajax + '?action=wbwci_token&t=' + Date.now(), { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (t) {
				var d = new FormData(f);
				if (b.name) { d.set(b.name, b.value); }
				d.set('wbwci_nonce', t.nonce);
				d.set('wbwci_time', t.time);
				return fetch(W.ajax + '?action=wbwci_form', { method: 'POST', body: d, credentials: 'same-origin' });
			}).then(function (r) { return r.json(); }).then(function (r) {
				if (!r.ok) {
					free();
					var at = mark(f, r.wrong || {}), box = say(f, r.message, 'bad');
					(at || box).focus();
					return;
				}
				if (r.url) {
					var here = location.href.split('#')[0], to = r.url.split('#')[0];
					location.href = r.url;
					if (here === to) { location.reload(); }
					return;
				}
				free();
				if (r.stay) {
					/* Made and escaped by the plugin on this website. */
					var before = f.nextElementSibling, res = document.createElement('div');
					if (before && before.classList.contains('wbwci-html')) { before.remove(); }
					say(f, r.message, 'good');
					res.className = 'wbwci-html';
					res.innerHTML = r.html;
					f.after(res);
					run();
					f.querySelector('.wbwci-say:last-child').focus();
					return;
				}
				var done = document.createElement('div');
				done.className = 'wbwci-say is-good';
				done.setAttribute('role', 'status');
				done.tabIndex = -1;
				done.style.whiteSpace = 'pre-line';
				done.textContent = r.message;
				f.dispatchEvent(new CustomEvent('wbwci:sent', { bubbles: true, detail: r }));
				f.replaceWith(done);
				if (r.html) {
					/* Made and escaped by the plugin on this website. */
					var more = document.createElement('div');
					more.className = 'wbwci-html';
					more.innerHTML = r.html;
					done.after(more);
					run();
				}
				done.focus();
			}).catch(function () { free(); say(f, W.failed, 'bad').focus(); });
		});
	}

	/* ---- search: leave empty parts out of the address ---- */
	function search(f) {
		f.addEventListener('submit', function () {
			var off = [].filter.call(f.elements, function (c) { return c.name && c.name.indexOf('wbwci_') === 0 && (!c.value.trim() || c.value === c.getAttribute('data-usual')); });
			off.forEach(function (c) { c.disabled = true; });
			setTimeout(function () { off.forEach(function (c) { c.disabled = false; }); }, 500);
		});
	}

	function gallery(box) {
		var img = box.querySelector('.wbwci-main img'), links = box.querySelectorAll('.wbwci-thumbs a');
		each(links, function (a) {
			a.addEventListener('click', function (e) {
				if (e.ctrlKey || e.metaKey || e.shiftKey) { return; }
				e.preventDefault();
				['srcset', 'sizes', 'width', 'height'].forEach(function (k) { img.removeAttribute(k); });
				img.src = a.href;
				img.alt = a.getAttribute('data-alt');
				each(links, function (l) { l.removeAttribute('aria-current'); });
				a.setAttribute('aria-current', 'true');
			});
		});
	}

	/* ---- print only this area ---- */
	W.print = function (area) {
		document.body.classList.add('wbwci-printing');
		area.classList.add('wbwci-paper');
		var end = function () { document.body.classList.remove('wbwci-printing'); area.classList.remove('wbwci-paper'); window.removeEventListener('afterprint', end); };
		window.addEventListener('afterprint', end);
		window.print();
	};
	document.addEventListener('click', function (e) {
		var b = e.target.closest ? e.target.closest('.wbwci [data-wbwci-print]') : null;
		if (b) { W.print(b.closest('.wbwci')); }
	});

	var parts = [['form[data-wbwci-form]', form], ['form[data-wbwci-search]', search], ['.wbwci-gallery', gallery]];
	/* A plugin adds its own parts: WBWCI.on(selector, function (element) {}) */
	W.on = function (selector, f) { parts.push([selector, f]); run(); };
	function run() {
		if (document.readyState === 'loading') { return; }
		parts.forEach(function (p, i) {
			each(document.querySelectorAll(p[0]), function (el) {
				var key = 'wbwciOn' + i;
				if (!el[key]) { el[key] = true; p[1](el); }
			});
		});
	}
	W.run = run;
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', run); } else { run(); }
})();
