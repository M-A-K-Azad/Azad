/* The basket, the free times, the guest's order page and the order board.
   The website calculates every price again when the order arrives. */
(function () {
	'use strict';
	var W = window.WBWQQ, T = W.text || {}, all = function (box, q) { return [].slice.call(box.querySelectorAll(q)); };
	function el(tag, cls, text) { var e = document.createElement(tag); if (cls) { e.className = cls; } if (text != null) { e.textContent = text; } return e; }
	function put(text, words) { return String(text).replace(/\{(\w+)\}/g, function (m, k) { return k in words ? words[k] : m; }); }
	function round(n, d) { return Number(Math.round(Number(Number(n).toFixed(8) + 'e' + d)) + 'e-' + d); }
	function read(key) { try { return JSON.parse(localStorage.getItem(key)); } catch (e) { return null; } }
	function save(key, v) { try { if (v) { localStorage.setItem(key, JSON.stringify(v)); } else { localStorage.removeItem(key); } } catch (e) { /* Without storage the basket lasts until the page is closed. */ } }

	/* ---- the menu and the basket ---- */
	W.on('.wbwqq-order[data-order]', function (root) {
		var O = JSON.parse(root.getAttribute('data-order')), form = root.querySelector('form'), dishes = {}, basket = [];
		var box = root.querySelector('[data-basket]'), aside = root.querySelector('.wbwqq-basket'), go = root.querySelector('[data-go]'), float = root.querySelector('[data-float]'), last = root.querySelector('[data-last]');
		var say = el('p', 'wbwqq-sr'), total = null, blocked = '';
		if (!form) { return; }
		say.setAttribute('role', 'status');
		aside.appendChild(say);
		root.classList.add('is-live');

		function pick(list, name) { return list.filter(function (o) { return o[0] === name; })[0]; }
		/* Price of one piece, or null when this choice is not on the menu any more. */
		function unit(l) {
			var d = dishes[l.id], n, bad = false;
			if (!d || d.sold) { return null; }
			n = d.price;
			if (d.sizes.length) { var s = pick(d.sizes, l.size); if (!s) { return null; } n = s[1]; }
			d.groups.forEach(function (g, i) { var o = pick(g[1], l.groups[i]); if (o) { n += o[1]; } else { bad = true; } });
			l.extras.forEach(function (x) { var o = pick(d.extras, x); if (o) { n += o[1]; } else { bad = true; } });
			return bad ? null : n;
		}
		function kind() { var k = form.querySelector('[data-kind]:checked') || form.querySelector('[data-kind]'); return k.value; }
		function control(key) { var f = form.querySelector('[data-field="' + key + '"]'); return f && f.querySelector('input,select,textarea'); }
		function code(v) { return String(v || '').toUpperCase().replace(/[\s\-.]+/g, ''); }
		/* The area of the address: an area, null when it is not delivered there, undefined while nothing is typed. */
		function area() {
			var c = control(O.list ? 'area' : 'postcode'), v = c ? c.value.trim() : '', hit = null;
			if (O.usual) { return O.usual; }
			if (!v) { return undefined; }
			O.areas.forEach(function (a) {
				if (hit) { return; }
				if (O.list) { if (a.name === v) { hit = a; } return; }
				var k = code(v);
				if (a.codes.some(function (x) { return Array.isArray(x) ? /^\d+$/.test(k) && k.length === x[0].length && k >= x[0] && k <= x[1] : (x.slice(-1) === '*' ? k.indexOf(x.slice(0, -1)) === 0 : k === x); })) { hit = a; }
			});
			return hit;
		}
		function store() { save(O.store, basket.length ? basket : null); }
		function change(i, by) {
			var l = basket[i], name = dishes[l.id].name;
			l.qty = Math.min(O.max, l.qty + by);
			if (l.qty < 1) { basket.splice(i, 1); say.textContent = put(T.removed, { name: name }); }
			store();
			draw();
			var b = box.querySelectorAll('li [data-by="' + by + '"]')[Math.min(i, basket.length - 1)];
			(b || aside).focus();
		}
		function draw(keep) {
			var sum = 0, count = 0, k = kind(), a = k === 'delivery' ? area() : null, off, fee = 0, min = O.min, ul = el('ul', 'wbwqq-lines-b'), sums = el('ul', 'wbwqq-lines'), hint = '';
			box.textContent = '';
			basket.forEach(function (l, i) {
				var d = dishes[l.id], each = unit(l), li = el('li'), what = el('div'), more = [], q = el('span', 'wbwqq-count');
				if (l.size) { more.push(l.size); }
				d.groups.forEach(function (g, n) { more.push(g[0] + ': ' + l.groups[n]); });
				l.extras.forEach(function (x) { more.push('+ ' + x); });
				if (l.note) { more.push('“' + l.note + '”'); }
				what.appendChild(el('strong', '', d.name));
				if (more.length) { what.appendChild(el('small', '', more.join(', '))); }
				[-1, 1].forEach(function (by) {
					var b = el('button', '', by < 0 ? '−' : '+');
					b.type = 'button';
					b.setAttribute('data-by', by);
					b.setAttribute('aria-label', put(by < 0 ? T.less : T.more, { name: d.name }));
					b.disabled = by > 0 && l.qty >= O.max;
					b.addEventListener('click', function () { change(i, by); });
					if (by > 0) { q.appendChild(el('b', '', W.format(l.qty))); }
					q.appendChild(b);
				});
				li.appendChild(what);
				li.appendChild(q);
				li.appendChild(el('span', 'wbwqq-sum', W.money(round(each * l.qty, 2))));
				ul.appendChild(li);
				sum += round(each * l.qty, 2);
				count += l.qty;
			});
			sum = round(sum, O.dec);
			off = k === 'pickup' ? round(sum * O.off / 100, O.dec) : 0;
			if (k === 'delivery') {
				min = a ? a.min : 0;
				fee = a ? (a.free > 0 && sum >= a.free ? 0 : round(a.fee, O.dec)) : 0;
			}
			total = round(sum - off + fee, O.dec);
			blocked = '';
			function row(label, text, cls) { var li = el('li', cls); li.appendChild(el('span', '', label)); li.appendChild(el('span', '', text)); sums.appendChild(li); }
			if (!basket.length) {
				box.appendChild(el('p', 'wbwqq-empty', T.empty));
			} else {
				if (off || k === 'delivery') { row(T.dishes, W.money(sum)); }
				if (off) { row(T.discount, W.money(-off)); }
				if (k === 'delivery' && a) { row(T.fee, fee ? W.money(fee) : T.nofee); }
				row(T.total, W.money(total), 'is-sum');
				if (k === 'delivery' && a === undefined) { hint = T.where; }
				if (k === 'delivery' && a === null) { hint = blocked = T.noarea; }
				if (sum < min) { hint = blocked = put(T.min, { price: W.money(min), more: W.money(round(min - sum, 2)) }); } else if (fee && a && a.free > sum) { hint = put(T.nofree, { more: W.money(round(a.free - sum, 2)) }); }
				box.appendChild(ul);
				box.appendChild(sums);
				if (hint) { box.appendChild(el('p', 'wbwqq-hint-b' + (blocked ? ' is-bad' : ''), hint)); }
			}
			var err = aside.querySelector('.wbwqq-err');
			if (keep !== true) { err.hidden = true; }
			go.hidden = !basket.length;
			float.hidden = !basket.length;
			float.querySelector('[data-count]').textContent = count === 1 ? T.one : put(T.many, { n: W.format(count) });
			float.querySelector('[data-sum]').textContent = W.money(total);
			last.textContent = '';
			if (basket.length) { var p = el('p'); p.appendChild(el('span', '', T.total + ' ')); p.appendChild(el('strong', '', W.money(total))); last.appendChild(p); if (hint) { last.appendChild(el('p', 'wbwqq-hint-b' + (blocked ? ' is-bad' : ''), hint)); } }
			form.elements['wbwqq[basket]'].value = JSON.stringify(basket);
			form.elements['wbwqq[seen]'].value = basket.length ? String(total) : '';
		}

		function same(a, b) { return a.id === b.id && a.size === b.size && a.note === b.note && a.groups.join('|') === b.groups.join('|') && a.extras.join('|') === b.extras.join('|'); }
		all(root, '[data-dish]').forEach(function (li) {
			var d = JSON.parse(li.getAttribute('data-dish')), add = li.querySelector('[data-add]'), qty = li.querySelector('[data-qty]'), details = li.querySelector('details');
			dishes[d.id] = d;
			d.li = li;
			if (!add) { return; }
			/* The basket carries the choices, so these fields are not sent. */
			all(li, 'input').forEach(function (c) { c.setAttribute('form', 'wbwqq-none'); });
			function line() {
				var size = li.querySelector('[data-size]:checked'), note = li.querySelector('[data-note]');
				return {
					id: d.id, size: size ? size.value : '', qty: Math.max(1, Math.min(O.max, parseInt(qty.value, 10) || 1)), note: note ? note.value.trim() : '',
					groups: d.groups.map(function (g, i) { var c = li.querySelector('[data-group="' + i + '"]:checked'); return c ? c.value : ''; }),
					extras: all(li, '[data-extra]:checked').map(function (c) { return c.value; })
				};
			}
			function label() { var l = line(); add.textContent = details ? put(T.addfor, { price: W.money(round(unit(l) * l.qty, 2)) }) : T.add; }
			if (details) {
				qty.value = '1';
				li.addEventListener('input', label);
			} else {
				qty.closest('.wbwqq-qty').hidden = true;
				add.setAttribute('aria-label', T.add + ': ' + d.name);
			}
			li.addEventListener('keydown', function (e) { if (e.key === 'Enter' && e.target.matches('input[type=text]')) { e.preventDefault(); add.click(); } });
			add.hidden = false;
			label();
			add.addEventListener('click', function () {
				var l = line(), old = basket.filter(function (b) { return same(b, l); })[0];
				if (unit(l) === null) { return; }
				if (old) { old.qty = Math.min(O.max, old.qty + l.qty); } else { basket.push(l); }
				store();
				draw();
				say.textContent = put(T.added, { name: d.name });
				li.classList.add('is-added');
				setTimeout(function () { li.classList.remove('is-added'); }, 900);
				if (details) {
					var first = {};
					all(li, 'input[type=radio]').forEach(function (c) { if (!first[c.name]) { first[c.name] = c.checked = true; } });
					all(li, '[data-extra]').forEach(function (c) { c.checked = false; });
					li.querySelector('[data-note]').value = '';
					qty.value = '1';
					details.open = false;
					details.querySelector('summary').focus();
					label();
				}
			});
		});

		/* Takes out what cannot be ordered any more and names it. */
		function tidy() {
			var gone = [];
			basket = basket.filter(function (l) {
				if (unit(l) !== null) { return true; }
				gone.push(dishes[l.id] ? dishes[l.id].name : l.name || '?');
				return false;
			});
			store();
			draw(true);
			if (gone.length) { var err = aside.querySelector('.wbwqq-err'); err.textContent = put(T.gone, { name: gone.join(', ') }); err.hidden = false; }
		}
		(read(O.store) || []).slice(0, 60).forEach(function (l) {
			/* Dishes of another section page stay out of this basket. */
			if (l && dishes[l.id] && Array.isArray(l.groups) && Array.isArray(l.extras) && l.qty > 0) { basket.push({ id: l.id, size: String(l.size || ''), qty: Math.min(O.max, Math.floor(l.qty)), note: String(l.note || '').slice(0, 120), groups: l.groups.map(String), extras: l.extras.map(String) }); }
		});

		/* ---- pickup or delivery ---- */
		function fields() {
			var home = kind() === 'delivery', pay = control('pay'), now = pay.value;
			['address', 'postcode', 'area', 'city'].forEach(function (key) {
				var c = control(key);
				if (!c) { return; }
				var f = c.closest('[data-field]'), help = f.querySelector('.wbwqq-help');
				f.hidden = !home;
				if (help) { help.hidden = true; }
				if (home && (key !== 'postcode' || O.areas.length)) { c.setAttribute('required', ''); c.setAttribute('aria-required', 'true'); } else { c.removeAttribute('required'); c.removeAttribute('aria-required'); }
			});
			pay.textContent = '';
			O.ways[kind()].forEach(function (w) { var o = el('option', '', w); o.value = w; pay.appendChild(o); });
			if (O.ways[kind()].indexOf(now) > -1) { pay.value = now; }
		}

		/* ---- times: asked for when the page opens, because a cache can hold old ones ---- */
		var when = root.querySelector('[data-when]'), time = when.querySelector('select'), day = el('select'), days = [], turn = 0;
		day.setAttribute('aria-label', T.day);
		function hours(keep) {
			var d = days[day.selectedIndex];
			time.textContent = '';
			(d ? d[1] : []).forEach(function (t) { var o = el('option', '', t[1]); o.value = t[0]; time.appendChild(o); });
			if (keep) { all(time, 'option').forEach(function (o) { if (o.value === keep) { o.selected = true; } }); }
			time.hidden = !d || d[1].length < 2;
		}
		function times() {
			var me = ++turn, keep = time.value, a = control('area'), p = control('postcode');
			fetch(W.ajax + '?action=wbwqq_times&kind=' + kind() + '&area=' + encodeURIComponent(a ? a.value : '') + '&postcode=' + encodeURIComponent(p ? p.value : '') + '&t=' + Date.now()).then(function (r) { return r.json(); }).then(function (r) {
				if (me !== turn || !r.ok) { return; }
				days = r.days.slice();
				if (r.asap) { days.unshift([T.asap + ' (' + put(T.about, { time: r.asap }) + ')', [['asap', '']]]); }
				if (!days.length) { days.push([T.none, [['', '']]]); }
				if (!day.parentNode) { when.insertBefore(day, time); day.id = time.id; time.removeAttribute('id'); time.setAttribute('aria-label', when.closest('[data-field]').querySelector('label').textContent); }
				day.textContent = '';
				days.forEach(function (d, i) { var o = el('option', '', d[0]); if (keep && d[1].some(function (t) { return t[0] === keep; })) { o.selected = true; } day.appendChild(o); });
				hours(keep);
				var now = root.querySelector('[data-now]');
				now.textContent = r.now;
				now.classList.toggle('is-open', r.tone === 'good');
				r.sold.forEach(function (id) {
					var d = dishes[id], b;
					if (!d || d.sold) { return; }
					d.sold = true;
					d.li.classList.add('is-sold');
					d.li.querySelector('[data-sold]').hidden = false;
					b = d.li.querySelector('.wbwqq-buy');
					if (b) { b.hidden = true; }
				});
				tidy();
			}).catch(function () { /* The times of the page stay. */ });
		}
		day.addEventListener('change', function () { hours(''); });
		all(form, '[data-kind]').forEach(function (c) { c.addEventListener('change', function () { fields(); draw(); times(); }); });
		['postcode', 'area'].forEach(function (key) {
			var c = control(key);
			if (c) { c.addEventListener('input', draw); c.addEventListener('change', times); }
		});
		/* An order that cannot be accepted is stopped before it is sent. */
		form.addEventListener('submit', function (e) {
			if (basket.length && !blocked) { return; }
			e.preventDefault();
			e.stopImmediatePropagation();
			var err = aside.querySelector('.wbwqq-err');
			err.textContent = blocked || T.empty;
			err.hidden = false;
			aside.focus();
			aside.scrollIntoView({ block: 'center' });
		}, true);
		if (window.IntersectionObserver) {
			/* The bar at the bottom is not needed while the basket or the form is on the screen. */
			var inView = [], seen = new IntersectionObserver(function (list) {
				list.forEach(function (x) { inView = inView.filter(function (t) { return t !== x.target; }); if (x.isIntersecting) { inView.push(x.target); } });
				float.classList.toggle('is-away', inView.length > 0);
			});
			seen.observe(aside);
			seen.observe(root.querySelector('.wbwqq-check'));
		}
		/* The word "required" that the name has, for the address too. */
		var word = control('name').closest('[data-field]').querySelector('label .wbwqq-need');
		if (word) {
			['address', 'postcode', 'area', 'city'].forEach(function (key) {
				var c = control(key), label = c && c.closest('[data-field]').querySelector('label');
				if (label && !label.querySelector('.wbwqq-need') && (key !== 'postcode' || O.areas.length)) { label.appendChild(document.createTextNode(' ')); label.appendChild(word.cloneNode(true)); }
			});
		}
		/* A message goes as soon as its field is filled in. */
		form.addEventListener('input', function (e) {
			var f = e.target.closest('.wbwqq-f'), err = f && f.querySelector('.wbwqq-err');
			if (err && !err.hidden && (e.target.type === 'checkbox' ? e.target.checked : e.target.value.trim())) { err.hidden = true; e.target.removeAttribute('aria-invalid'); }
		});
		fields();
		tidy();
		times();
	});

	/* ---- the guest's own page ---- */
	W.on('.wbwqq-own[data-own]', function (root) {
		var look = root.querySelector('[data-look]'), again = root.querySelector('[data-again]'), key = root.getAttribute('data-store'), timer;
		if (root.getAttribute('data-sent') === '1') {
			save(key, null);
			/* A reload does not empty a new basket. */
			if (window.history.replaceState) { history.replaceState(null, '', location.href.replace(/([?&])wbwqq_sent=1&?/, '$1').replace(/[?&]$/, '')); }
		}
		if (again) {
			again.hidden = false;
			again.addEventListener('click', function () { save(key, JSON.parse(again.getAttribute('data-again'))); location.href = root.getAttribute('data-home'); });
		}
		function ask() {
			if (document.hidden) { return; }
			fetch(W.ajax + '?action=wbwqq_look&key=' + root.getAttribute('data-own') + '&mark=' + look.getAttribute('data-look') + '&t=' + Date.now()).then(function (r) { return r.json(); }).then(function (r) {
				if (!r.ok) { return; }
				/* Made and escaped by the plugin on this website. */
				if (r.html && !look.contains(document.activeElement)) { look.innerHTML = r.html; look.setAttribute('data-look', r.mark); W.run(); }
				if (r.end) { clearInterval(timer); }
			}).catch(function () { /* The next try follows. */ });
		}
		timer = setInterval(ask, 20000);
		document.addEventListener('visibilitychange', ask);
	});

	/* ---- the order board in the dashboard ---- */
	W.on('[data-board]', function (root) {
		var html = root.querySelector('[data-boardhtml]'), live = root.querySelector('[data-live]'), sound = root.querySelector('[data-sound]'), title = document.title, known, on = false, ctx = null;
		function fresh() { return all(html, '[data-s="new"]').map(function (o) { return o.getAttribute('data-o'); }); }
		function beep() {
			if (!on || !ctx) { return; }
			[0, 0.25, 0.5].forEach(function (at, i) {
				var o = ctx.createOscillator(), g = ctx.createGain(), t = ctx.currentTime + at;
				o.frequency.value = [660, 880, 1100][i];
				g.gain.setValueAtTime(0.0001, t);
				g.gain.exponentialRampToValueAtTime(0.4, t + 0.02);
				g.gain.exponentialRampToValueAtTime(0.0001, t + 0.22);
				o.connect(g); g.connect(ctx.destination);
				o.start(t); o.stop(t + 0.24);
			});
		}
		function count() { var n = fresh().length; document.title = (n ? '(' + n + ') ' : '') + title; }
		function set(v) {
			var A = window.AudioContext || window.webkitAudioContext;
			on = v && !!A;
			if (on) { ctx = ctx || new A(); ctx.resume(); }
			sound.setAttribute('aria-pressed', on ? 'true' : 'false');
			save('wbwqq:sound', on ? 1 : null);
		}
		sound.addEventListener('click', function () { set(!on); beep(); });
		/* Browsers allow sound only after a click, so the choice of last time starts with the first click. */
		if (read('wbwqq:sound')) {
			set(true);
			document.addEventListener('click', function (e) { if (!sound.contains(e.target) && on) { ctx.resume(); } }, { once: true });
		}
		function busy() { return html.querySelector('article details[open]') || (html.contains(document.activeElement) && /^(SELECT|TEXTAREA|INPUT)$/.test(document.activeElement.tagName)); }
		function ask() {
			fetch(root.getAttribute('data-board') + '&t=' + Date.now(), { credentials: 'same-origin' }).then(function (r) { if (!r.ok) { throw r; } return r.json(); }).then(function (r) {
				var ids = (r.html.match(/data-o="\d+" data-s="new"/g) || []).map(function (s) { return s.match(/\d+/)[0]; }), more = ids.filter(function (id) { return known.indexOf(id) < 0; });
				live.className = '';
				if (more.length) { live.textContent = live.getAttribute('data-new'); live.className = 'is-new'; beep(); } else { live.textContent = ''; }
				known = ids;
				/* Nothing moves while someone is choosing or typing. */
				if (!busy()) { var open = html.querySelector('.wbwqq-ended[open]'); html.innerHTML = r.html; if (open && html.querySelector('.wbwqq-ended')) { html.querySelector('.wbwqq-ended').open = true; } }
				document.title = (ids.length ? '(' + ids.length + ') ' : '') + title;
			}).catch(function () { live.textContent = live.getAttribute('data-lost'); live.className = 'is-lost'; });
		}
		known = fresh();
		count();
		setInterval(ask, 15000);
	});
})();
