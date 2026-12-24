/* WBW Property Submission – step-by-step form, photo picker and upload. */
(function () {
	'use strict';
	var C = window.WBWSUB || {};

	function setup(wrap) {
		var form = wrap.querySelector('.wbwsub-form');
		if (!form) { return; }
		var steps = Array.prototype.slice.call(form.querySelectorAll('.wbwsub-step')),
			dots = wrap.querySelectorAll('[data-step-dot]'),
			prev = form.querySelector('[data-prev]'), next = form.querySelector('[data-next]'), send = form.querySelector('[data-submit]'),
			msg = form.querySelector('.wbwsub-msg'), input = form.querySelector('#wbwsub-photos'), list = form.querySelector('.wbwsub-thumbs'),
			files = [], at = 0;

		function say(text) { msg.textContent = text || ''; msg.classList.toggle('is-on', !!text); }
		function photoCount() { return list.querySelectorAll('li').length; }

		function show(i) {
			at = Math.max(0, Math.min(steps.length - 1, i));
			steps.forEach(function (s, n) { s.hidden = n !== at; s.classList.toggle('is-current', n === at); });
			Array.prototype.forEach.call(dots, function (d, n) {
				d.classList.toggle('is-current', n === at); d.classList.toggle('is-done', n < at);
				if (n === at) { d.setAttribute('aria-current', 'step'); } else { d.removeAttribute('aria-current'); }
			});
			prev.hidden = at === 0; next.hidden = at === steps.length - 1; send.hidden = at !== steps.length - 1;
			say('');
			var top = wrap.getBoundingClientRect().top;
			if (top < 0) { wrap.scrollIntoView({ behavior: 'smooth', block: 'start' }); }
		}

		function mark(field, text) {
			var box = form.querySelector('[data-field="' + field + '"]');
			if (box) {
				box.classList.add('is-bad');
				var el = box.querySelector('input:not([type=hidden]),select,textarea');
				if (el) { el.setAttribute('aria-invalid', 'true'); el.focus(); }
			}
			say(text);
		}

		function check(step) {
			var bad = null;
			step.querySelectorAll('[required]').forEach(function (el) {
				if (bad) { return; }
				var ok = el.type === 'radio' ? !!step.querySelector('input[name="' + el.name + '"]:checked') : el.type === 'checkbox' ? el.checked : el.value.trim() !== '' && el.checkValidity();
				if (!ok) { bad = el; }
			});
			if (bad) {
				var box = bad.closest('[data-field]');
				var lab = box && box.querySelector('label,.wbwsub-lab');
				mark(box ? box.dataset.field : '', (lab ? lab.textContent.replace('*', '').trim() + ': ' : '') + (bad.validationMessage || C.required));
				return false;
			}
			var min = step.querySelector('.wbwsub-min');
			if (min && photoCount() < parseInt(min.dataset.min, 10)) { mark('photos', min.textContent); return false; }
			return true;
		}

		next.addEventListener('click', function () { if (check(steps[at])) { show(at + 1); } });
		prev.addEventListener('click', function () { show(at - 1); });
		Array.prototype.forEach.call(dots, function (d, n) {
			d.addEventListener('click', function () { if (n < at || steps.slice(at, n).every(check)) { show(n); } });
		});
		form.addEventListener('input', function (e) {
			var box = e.target.closest('[data-field]');
			if (box) { box.classList.remove('is-bad'); }
			e.target.removeAttribute('aria-invalid');
		});
		form.addEventListener('keydown', function (e) {
			if (e.key === 'Enter' && e.target.tagName === 'INPUT' && at < steps.length - 1) { e.preventDefault(); next.click(); }
		});

		function covers() {
			list.querySelectorAll('em').forEach(function (em) { em.remove(); });
			var first = list.querySelector('li');
			if (first) { var em = document.createElement('em'); em.textContent = C.cover; first.appendChild(em); }
		}
		if (input) {
			input.addEventListener('change', function () {
				var room = C.maxPhotos - photoCount(), errs = [];
				Array.prototype.forEach.call(input.files, function (f) {
					if (!/^image\/(jpeg|png|webp)$/.test(f.type)) { errs.push(f.name); return; }
					if (f.size > C.maxMb * 1048576) { errs.push(f.name + ' ' + C.tooBig + ' (' + C.maxMb + ' MB)'); return; }
					if (room <= 0) { errs.push(C.tooMany + ' ' + C.maxPhotos); return; }
					room--; files.push(f);
					var li = document.createElement('li'), img = document.createElement('img'), x = document.createElement('button');
					img.src = URL.createObjectURL(f); img.alt = ''; li.file = f;
					x.type = 'button'; x.className = 'wbwsub-x'; x.setAttribute('aria-label', C.remove); x.innerHTML = '&times;';
					li.appendChild(img); li.appendChild(x); list.appendChild(li);
				});
				input.value = '';
				covers();
				say(errs.length ? errs.filter(function (v, i, a) { return a.indexOf(v) === i; }).join(' · ') : '');
				form.querySelector('[data-field=photos]').classList.remove('is-bad');
			});
			list.addEventListener('click', function (e) {
				var x = e.target.closest('.wbwsub-x');
				if (!x) { return; }
				var li = x.closest('li');
				if (li.file) { files.splice(files.indexOf(li.file), 1); }
				li.remove(); covers();
			});
		}

		form.addEventListener('submit', function (e) {
			e.preventDefault();
			for (var i = 0; i < steps.length; i++) { if (!check(steps[i])) { show(i); check(steps[i]); return; } }
			var fd = new FormData(form);
			fd.delete('photos[]');
			files.forEach(function (f) { fd.append('photos[]', f, f.name); });
			fd.set('action', 'wbwsub_submit');
			var label = send.textContent;
			send.disabled = prev.disabled = true; send.textContent = C.sending;
			var x = new XMLHttpRequest();
			x.open('POST', C.ajax);
			x.upload.onprogress = function (ev) { if (ev.lengthComputable) { send.textContent = C.sending + ' ' + Math.round(ev.loaded / ev.total * 100) + '%'; } };
			x.onload = function () {
				var r = {};
				try { r = JSON.parse(x.responseText); } catch (err) { r = {}; }
				if (r.success) {
					var d = r.data, box = document.createElement('div');
					box.className = 'wbwsub-done';
					box.innerHTML = '<b>✓</b><div><p></p><p class="wbwsub-done-links"></p></div>';
					box.querySelector('p').textContent = d.message;
					var links = box.querySelector('.wbwsub-done-links');
					if (d.view) { var a = document.createElement('a'); a.href = d.view; a.className = 'wbwsub-btn'; a.textContent = C.view; links.appendChild(a); }
					var b = document.createElement('a'); b.href = d.dash; b.className = 'wbwsub-btn' + (d.view ? ' is-ghost' : ''); b.textContent = C.dash; links.appendChild(b);
					wrap.querySelector('.wbwsub-progress').remove(); form.replaceWith(box);
					box.scrollIntoView({ behavior: 'smooth', block: 'center' });
				} else {
					var m = (r.data && r.data.message) || C.err, f = r.data && r.data.field;
					send.disabled = prev.disabled = false; send.textContent = label;
					if (f) {
						var s = form.querySelector('[data-field="' + f + '"]');
						var st = s ? steps.indexOf(s.closest('.wbwsub-step')) : -1;
						if (st > -1) { show(st); }
						mark(f, m);
					} else { say(m); }
				}
			};
			x.onerror = function () { send.disabled = prev.disabled = false; send.textContent = label; say(C.err); };
			x.send(fd);
		});
		show(0);
	}

	document.addEventListener('click', function (e) {
		var d = e.target.closest('[data-wbwsub-del]');
		if (d && !window.confirm(C.sure)) { e.preventDefault(); }
	});
	function boot() { document.querySelectorAll('.wbwsub-wrap').forEach(setup); }
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', boot); } else { boot(); }
})();
