/* Settings tabs, the reference list editor, colour presets with live preview, and the reset question. */
jQuery(function ($) {
	'use strict';
	var $tabs = $('.wbwbp-tabs a'), $panels = $('[data-panel]'), preview = document.querySelector('.wbwbp-preview .wbwbp');

	function show(id) {
		if (!$panels.filter('[data-panel="' + id + '"]').length) { id = 'start'; }
		$tabs.each(function () {
			var on = this.hash === '#' + id;
			$(this).toggleClass('is-active', on);
			if (on) { this.setAttribute('aria-current', 'true'); } else { this.removeAttribute('aria-current'); }
		});
		$panels.each(function () { this.hidden = this.getAttribute('data-panel') !== id; });
		$('.wbwbp-save').prop('hidden', id === 'how-to');
		$('.wbwbp-body').toggleClass('is-list', id === 'list');
		/* options.php returns to this address, so saving keeps the open tab. */
		var $ref = $('#wbwbp-form input[name="_wp_http_referer"]');
		$ref.val($ref.val().replace(/[&?]wbwbp_reset=1/, '').split('#')[0] + '#' + id);
	}
	$tabs.on('click', function (e) {
		e.preventDefault();
		history.replaceState(null, '', this.hash);
		show(this.hash.slice(1));
	});
	show(location.hash.slice(1));

	function light(hex) {
		return [0.2126, 0.7152, 0.0722].reduce(function (sum, w, i) {
			var c = parseInt(hex.substr(1 + i * 2, 2), 16) / 255;
			return sum + w * (c <= 0.03928 ? c / 12.92 : Math.pow((c + 0.055) / 1.055, 2.4));
		}, 0);
	}
	function ratio(a, b) { a = light(a); b = light(b); return (Math.max(a, b) + 0.05) / (Math.min(a, b) + 0.05); }

	function paint(input, colour) {
		var key = input.getAttribute('data-var');
		preview.style.setProperty(key, colour);
		if (key === '--wbwbp-a') { preview.style.setProperty('--wbwbp-ai', ratio(colour, '#ffffff') >= ratio(colour, '#000000') ? '#ffffff' : '#000000'); }
		var bg = key === '--wbwbp-bg' ? colour : $('#wbwbp_background').val(), text = key === '--wbwbp-t' ? colour : $('#wbwbp_text').val();
		$('.wbwbp-contrast').prop('hidden', ratio(bg, text) >= 4.5);
	}
	$('.wbwbp-color').wpColorPicker({
		change: function (e, ui) { paint(e.target, ui.color.toString()); }
	});
	$('[data-preset]').on('click', function () {
		var colours = this.getAttribute('data-preset').split(',');
		$('.wbwbp-color').each(function (i) { $(this).wpColorPicker('color', colours[i]); });
		$('.wbwbp-color').each(function (i) { paint(this, colours[i]); });
	});

	$('#wbwbp-reset').on('submit', function () { return window.confirm(window.WBWBP_ADMIN.reset); });

	/* ------------------------------------------------------------ reference list
	   The list is edited as a table and saved as CSV text in one field, so a long list never reaches PHP's limit of form fields. */
	var A = window.WBWBP_ADMIN, L = window.WBWBP, $body = $('#wbwbp-editor tbody'), area = document.getElementById('wbwbp_patterns');

	/** CSV text (comma, semicolon or tab) → rows, without the heading and empty lines. */
	function fromCsv(text) {
		text = text.replace(/^\uFEFF/, '');
		var first = text.replace(/^\s+/, '').split(/\r|\n/)[0], cut = first.indexOf(';') > -1 ? ';' : first.indexOf('\t') > -1 ? '\t' : ',';
		var rows = [], row = [], cell = '', quoted = false, i, c;
		for (i = 0; i <= text.length; i++) {
			c = text.charAt(i);
			if (quoted && c) {
				if (c !== '"') { cell += c; } else if (text.charAt(i + 1) === '"') { cell += c; i++; } else { quoted = false; }
			} else if (c === '"' && !cell) {
				quoted = true;
			} else if (c === cut || c === '\n' || c === '\r' || !c) {
				row.push(cell.replace(/\s+/g, ' ').trim());
				cell = '';
				if (c !== cut) {
					if (row.join('')) { rows.push(row); }
					row = [];
				}
			} else { cell += c; }
		}
		if (rows.length && !/\d/.test(rows[0].join(''))) { rows.shift(); }
		return rows;
	}
	function toCsv(rows) {
		return rows.map(function (r) {
			return r.map(function (c) { return /[",;\t]/.test(c) ? '"' + c.replace(/"/g, '""') + '"' : c; }).join(',');
		}).join('\n');
	}

	function line(cells) {
		var tr = document.createElement('tr');
		A.columns.forEach(function (label, i) {
			var input = document.createElement('input');
			input.type = 'text';
			input.value = cells[i] || '';
			input.setAttribute('aria-label', label);
			input.maxLength = [30, 120, 12, 30, 200][i];
			tr.insertCell().appendChild(input);
		});
		var b = document.createElement('button');
		b.type = 'button';
		b.className = 'button-link button-link-delete';
		b.textContent = A['delete'];
		b.setAttribute('aria-label', A.remove.replace('%s', cells.slice(0, 2).join(' ').trim()));
		tr.insertCell().appendChild(b);
		return tr;
	}
	function values(tr) { return [].map.call(tr.querySelectorAll('input'), function (n) { return n.value.replace(/\s+/g, ' ').trim(); }); }
	function all() { return $body.children().get(); }
	function status(text) { $('.wbwbp-count').text(text); }
	function filter() {
		var words = L.plain($('#wbwbp-filter').val()).split(' '), shown = 0, rows = all();
		rows.forEach(function (tr) {
			var text = L.plain(values(tr).join(' '));
			tr.hidden = !words.every(function (w) { return text.indexOf(w) > -1; });
			shown += tr.hidden ? 0 : 1;
		});
		status(A.count.replace('%1$s', shown).replace('%2$s', rows.length));
	}
	function patternOf(text) { var p = L.parse(text); return p ? p[0] + 'x' + L.number(p[1], 2) : ''; }
	function boreOk(text) { var t = text.replace(/,/g, '.').replace(/mm/i, '').trim(); return !t || (/^\d{1,3}(\.\d+)?$/.test(t) && +t >= 10 && +t <= 300); }
	/** Adds the rows that are readable and new. sizes: only patterns that no entry has yet. */
	function append(rows, sizes) {
		var have = {}, added = 0, box = document.createDocumentFragment(), count = all().length;
		var key = function (r) { return sizes ? patternOf(r[0]) : [patternOf(r[0])].concat([1, 2, 3, 4].map(function (i) { return r[i] || ''; })).join('\n').toLowerCase(); };
		all().forEach(function (tr) { have[key(values(tr))] = 1; });
		rows.forEach(function (r) {
			if (!patternOf(r[0]) || !boreOk(r[2] || '') || have[key(r)] || count + added >= A.max) { return; }
			have[key(r)] = 1;
			added++;
			box.appendChild(line(r));
		});
		$body.append(box);
		$('#wbwbp-filter').val('');
		filter();
		status(A.added.replace('%1$s', added).replace('%2$s', rows.length - added));
	}
	function store() {
		area.value = toCsv([A.columns].concat(all().map(values).filter(function (r) { return r.join(''); })));
	}
	/** Marks what cannot be saved and returns the first such field. */
	function check() {
		var first = null;
		all().forEach(function (tr) {
			var r = values(tr), n = tr.querySelectorAll('input'), empty = !r.join('');
			[[0, empty || patternOf(r[0])], [2, boreOk(r[2])]].forEach(function (t) {
				if (t[1]) { n[t[0]].removeAttribute('aria-invalid'); } else { n[t[0]].setAttribute('aria-invalid', 'true'); first = first || n[t[0]]; }
			});
		});
		return first;
	}

	$body.append(fromCsv(area.value).map(line));
	$('#wbwbp-text').prop('hidden', true);
	$('#wbwbp-editor').prop('hidden', false);
	filter();
	$('#wbwbp-filter').on('input', filter).on('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); } });
	$body.on('click', 'button', function () {
		var tr = $(this).closest('tr'), next = tr.nextAll(':visible').first();
		tr.remove();
		filter();
		(next.length ? next.find('button') : $('[data-do=add]')).trigger('focus');
	});
	$('[data-do=add]').on('click', function () {
		if (all().length >= A.max) { status(A.full); return; }
		$('#wbwbp-filter').val('');
		filter();
		$body.prepend(line([])).find('input').first().trigger('focus');
	});
	$('[data-do=common]').on('click', function () { append(A.common, true); });
	$('[data-do=import]').on('click', function () { $('#wbwbp-file').trigger('click'); });
	$('#wbwbp-file').on('change', function () {
		var reader = new FileReader(), input = this;
		if (!input.files[0]) { return; }
		reader.onload = function () { append(fromCsv(String(reader.result))); input.value = ''; };
		reader.readAsText(input.files[0]);
	});
	$('[data-do=export]').on('click', function () {
		store();
		var a = document.createElement('a');
		a.href = URL.createObjectURL(new Blob(['\uFEFF' + area.value], { type: 'text/csv' }));
		a.download = 'bolt-patterns.csv';
		a.click();
		setTimeout(function () { URL.revokeObjectURL(a.href); }, 1000);
	});
	$('#wbwbp-form').on('submit', function (e) {
		var wrong = check();
		if (wrong) {
			e.preventDefault();
			history.replaceState(null, '', '#list');
			show('list');
			$('#wbwbp-filter').val('');
			filter();
			status(A.bad);
			wrong.focus();
			return;
		}
		store();
	});
});
