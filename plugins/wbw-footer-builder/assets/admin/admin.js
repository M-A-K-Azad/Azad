/* WBW Footer Builder – dashboard: tabs, drag-and-drop builder, colours and live preview. */
(function ($) {
	'use strict';

	var D = window.WBWFB || {};
	var T = D.i18n || {};
	var model = JSON.parse(JSON.stringify(D.layout || []));
	var $form = $('#wbwfb-form');
	var $layout = $('#wbwfb-layout');

	function esc(s) {
		return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
		});
	}
	function find(id) {
		for (var i = 0; i < model.length; i++) { if (model[i].id === id) { return model[i]; } }
		return null;
	}
	function cols(row) { return parseInt($('.wbwfb-cols[data-row="' + row + '"]').val(), 10) || 1; }

	/* ------------------------------------------------------------ tabs */
	function showTab(name) {
		var $a = $('.wbwfb-tabs a[href="#' + name + '"]');
		if (!$a.length) { return; }
		$('.wbwfb-tabs a').removeClass('is-active');
		$a.addClass('is-active');
		$('.wbwfb-panel').removeClass('is-active').filter('[data-panel="' + name + '"]').addClass('is-active');
		$('.wbwfb-preview-box').toggle(name !== 'how-to');
	}
	$('.wbwfb-tabs a').on('click', function (e) {
		e.preventDefault();
		var name = this.getAttribute('href').slice(1);
		showTab(name);
		history.replaceState(null, '', '#' + name);
		var ref = $form.find('input[name="_wp_http_referer"]');
		ref.val(ref.val().replace(/#.*$/, '') + '#' + name);
	});
	if (location.hash) { showTab(location.hash.slice(1)); }

	/* ------------------------------------------------------------ builder */
	function optField(it, key) {
		var v = it[key] == null ? '' : it[key];
		switch (key) {
			case 'title':
			case 'btn_text':
				return '<label>' + esc(T[key]) + '<input type="text" data-k="' + key + '" value="' + esc(v) + '"></label>';
			case 'btn_url':
				return '<label>' + esc(T.btn_url) + '<input type="url" data-k="btn_url" value="' + esc(v) + '" placeholder="https://"></label>';
			case 'txt':
				var help = it.type === 'copyright' ? '<small>' + esc(T.copy_h) + '</small>' : '';
				return '<label>' + esc(T.txt) + '<textarea data-k="txt" rows="2">' + esc(v) + '</textarea>' + help + '</label>';
			case 'lines':
				var isHl = it.type === 'highlights';
				var extra = '';
				if (isHl) { extra = '<small>' + esc(T.icons_h) + ' ' + esc(Object.keys(D.icons).join(', ')) + '</small>'; }
				return '<label>' + esc(T.lines) + '<textarea data-k="lines" rows="' + (isHl ? 5 : 6) + '" class="code">' + esc(v) + '</textarea><small>' + esc(isHl ? T.lines_h : T.lines_l) + '</small>' + extra + '</label>';
			case 'icon':
				var h = '<span class="lbl">' + esc(T.icon) + '</span><span class="wbwfb-iconpick">';
				$.each(D.icons, function (name, svg) {
					h += '<button type="button" data-k="icon" data-v="' + esc(name) + '" class="' + (name === v ? 'is-active' : '') + '" title="' + esc(name) + '">' + svg + '</button>';
				});
				return '<div class="wbwfb-iconrow">' + h + '</span></div>';
			case 'shape':
				var o2 = '';
				$.each(['round', 'square', 'plain'], function (i, sh) { o2 += '<option value="' + sh + '"' + ((v || 'round') === sh ? ' selected' : '') + '>' + esc(T[sh]) + '</option>'; });
				return '<label>' + esc(T.shape) + '<select data-k="shape">' + o2 + '</select></label>';
			case 'html':
				return '<label>' + esc(T.html) + '<textarea data-k="html" rows="3" class="code">' + esc(v) + '</textarea></label>';
			case 'menu':
				var o = '';
				$.each(D.menus, function (i, m) { o += '<option value="' + m[0] + '"' + (String(m[0]) === String(v || 0) ? ' selected' : '') + '>' + esc(m[1]) + '</option>'; });
				return '<label>' + esc(T.menu) + '<select data-k="menu">' + o + '</select></label>';
		}
		return '';
	}

	function card(it) {
		var t = D.types[it.type];
		if (!t) { return ''; }
		var name = t.label;
		if (it.title && (it.type === 'links' || it.type === 'menu' || it.type === 'text' || it.type === 'promo' || it.type === 'highlights')) { name = it.title; }
		var opts = '';
		$.each(t.opts, function (i, k) { opts += optField(it, k); });
		opts += '<label class="ck"><input type="checkbox" data-k="mobile"' + (it.mobile ? ' checked' : '') + '> ' + esc(T.show_m) + '</label>';
		opts += '<div class="wbwfb-ci-actions"><button type="button" class="button-link wbwfb-dup">' + esc(T.dup) + '</button>';
		if (it.id.indexOf('x-') === 0) {
			opts += '<button type="button" class="button-link wbwfb-remove">' + esc(T.remove) + '</button>';
		}
		opts += '</div>';
		return '<li class="wbwfb-ci' + (it.on ? '' : ' is-off') + '" data-id="' + esc(it.id) + '">' +
			'<div class="wbwfb-ci-h" title="' + esc(t.desc) + '">' +
			'<span class="wbwfb-ci-drag dashicons dashicons-menu"></span>' +
			'<span class="wbwfb-ci-ic">' + t.icon + '</span>' +
			'<span class="wbwfb-ci-nm">' + esc(name) + (name !== t.label ? '<em>' + esc(t.label) + '</em>' : '') + '</span>' +
			(it.mobile ? '' : '<span class="wbwfb-ci-m dashicons dashicons-hidden" title="' + esc(T.show_m) + ': ✗"></span>') +
			'<label class="wbwfb-switch wbwfb-switch--sm"><input type="checkbox" class="wbwfb-ci-on"' + (it.on ? ' checked' : '') + '><span></span></label>' +
			'<button type="button" class="wbwfb-ci-gear dashicons dashicons-admin-generic" aria-label="' + esc(T.settings) + '"></button>' +
			'</div><div class="wbwfb-ci-opts" hidden>' + opts + '</div></li>';
	}

	function buildZones() {
		$('.wbwfb-zones').each(function () {
			var row = this.getAttribute('data-row'), n = cols(row), h = '';
			for (var i = 1; i <= n; i++) {
				h += '<div class="wbwfb-zonebox"><div class="wbwfb-zonebox-h">' + esc(T.column) + ' ' + i + '</div><ul class="wbwfb-sortable" data-row="' + row + '" data-col="' + i + '"></ul></div>';
			}
			$(this).html(h).css('grid-template-columns', 'repeat(' + Math.min(n, 6) + ',minmax(0,1fr))').attr('data-n', n);
		});
		$('.wbwfb-sortable').sortable({
			connectWith: '.wbwfb-sortable',
			handle: '.wbwfb-ci-h',
			cancel: 'input,button,select,textarea,label',
			placeholder: 'wbwfb-ci-ph',
			forcePlaceholderSize: true,
			tolerance: 'pointer',
			start: function () { $('.wbwfb-zones').addClass('is-dragging'); },
			stop: function () { $('.wbwfb-zones').removeClass('is-dragging'); readOrder(); sync(false); }
		});
	}

	function renderBuilder() {
		var open = {};
		$('.wbwfb-ci-opts:not([hidden])').each(function () { open[$(this).closest('.wbwfb-ci').data('id')] = 1; });
		$('.wbwfb-sortable').empty();
		$.each(model, function (i, it) {
			var n = cols(it.row);
			if (it.col > n) { it.col = n; }
			$('.wbwfb-sortable[data-row="' + it.row + '"][data-col="' + it.col + '"]').append(card(it));
		});
		$.each(open, function (id) { $('.wbwfb-ci[data-id="' + id + '"] .wbwfb-ci-opts').prop('hidden', false); });
		$('.wbwfb-sortable').attr('data-empty', T.drop);
	}

	function readOrder() {
		var next = [];
		$('.wbwfb-sortable').each(function () {
			var row = this.getAttribute('data-row'), col = parseInt(this.getAttribute('data-col'), 10);
			$(this).children('.wbwfb-ci').each(function () {
				var it = find(String($(this).data('id')));
				if (it) { it.row = row; it.col = col; next.push(it); }
			});
		});
		model = next;
	}

	function sync(rerender) {
		if (rerender) { renderBuilder(); }
		$layout.val(JSON.stringify(model));
		schedulePreview();
	}

	$('.wbwfb-cols').on('change', function () { buildZones(); sync(true); });
	$('.wbwfb-row-on').on('change', function () { $(this).closest('.wbwfb-rowbox').toggleClass('is-off', !this.checked); });

	$(document).on('change', '.wbwfb-ci-on', function () {
		var $li = $(this).closest('.wbwfb-ci'), it = find(String($li.data('id')));
		if (!it) { return; }
		it.on = this.checked ? 1 : 0;
		$li.toggleClass('is-off', !this.checked);
		sync(false);
	});
	$(document).on('click', '.wbwfb-ci-gear', function () {
		var $o = $(this).closest('.wbwfb-ci').find('.wbwfb-ci-opts');
		$o.prop('hidden', !$o.prop('hidden'));
	});
	$(document).on('input change', '.wbwfb-ci-opts [data-k]', function (e) {
		if (this.tagName === 'BUTTON') { return; }
		var it = find(String($(this).closest('.wbwfb-ci').data('id')));
		if (!it) { return; }
		var k = this.getAttribute('data-k');
		it[k] = this.type === 'checkbox' ? (this.checked ? 1 : 0) : this.value;
		var structural = k === 'mobile' || (e.type === 'change' && k === 'title');
		sync(structural);
	});
	$(document).on('click', '.wbwfb-iconpick button', function () {
		var it = find(String($(this).closest('.wbwfb-ci').data('id')));
		if (!it) { return; }
		it.icon = this.getAttribute('data-v');
		$(this).addClass('is-active').siblings().removeClass('is-active');
		sync(false);
	});
	$(document).on('click', '.wbwfb-remove', function () {
		var id = String($(this).closest('.wbwfb-ci').data('id'));
		model = model.filter(function (it) { return it.id !== id; });
		sync(true);
	});
	$(document).on('click', '.wbwfb-dup', function () {
		var id = String($(this).closest('.wbwfb-ci').data('id')), src = find(id);
		if (!src) { return; }
		var copy = $.extend({}, src, { id: 'x-' + src.type + '-' + Date.now().toString(36) });
		model.splice(model.indexOf(src) + 1, 0, copy);
		sync(true);
		$('.wbwfb-ci[data-id="' + copy.id + '"]').addClass('is-new').find('.wbwfb-ci-opts').prop('hidden', false);
	});
	$('#wbwfb-add-btn').on('click', function () {
		var type = $('#wbwfb-add-type').val(), row = $('#wbwfb-add-row').val();
		var it = { id: 'x-' + type + '-' + Date.now().toString(36), type: type, row: row, col: cols(row), on: 1, mobile: 1 };
		var defs = {
			links: { title: 'Links', lines: 'Home | /\nContact | /contact/' },
			menu: { title: 'Menu', menu: 0 },
			text: { title: 'Heading', txt: 'Your text' },
			html: { title: '', html: '' },
			highlights: { title: '', lines: 'star | Your highlight | Short text' },
			promo: { title: 'Special offer', txt: 'Short text', btn_text: 'Learn more', btn_url: '', icon: 'gift' },
			newsletter: { title: 'Newsletter', txt: '' },
			social: { title: '', shape: 'round' },
			contact: { title: 'Contact' },
			copyright: { txt: '© {year} {site}' },
			legal: { lines: 'Privacy policy | /privacy-policy/' },
			payments: { title: '' }
		};
		$.extend(it, defs[type] || {});
		model.push(it);
		sync(true);
		$('.wbwfb-ci[data-id="' + it.id + '"]').addClass('is-new').find('.wbwfb-ci-opts').prop('hidden', false);
	});
	$('#wbwfb-reset').on('click', function () {
		if (window.confirm(T.reset)) { model = JSON.parse(JSON.stringify(D.defaults)); sync(true); }
	});

	buildZones();
	renderBuilder();
	$layout.val(JSON.stringify(model));

	/* ------------------------------------------------------------ fields */
	$(document).on('input', '.wbwfb-range input[type=range]', function () { $(this).next('output').text(this.value); });

	var applying = false;
	$('.wbwfb-color').wpColorPicker({
		change: function (e, ui) {
			$(e.target).val(ui.color.toString());
			if (!applying) { $('#wbwfb-preset').val('custom'); $('.wbwfb-preset').removeClass('is-active'); }
			schedulePreview();
		},
		clear: function () { schedulePreview(); }
	});
	$('.wbwfb-preset').on('click', function () {
		var p = D.presets[$(this).data('preset')];
		if (!p) { return; }
		applying = true;
		$.each(D.keys, function (i, k) { $('.wbwfb-color[data-key="' + k + '"]').wpColorPicker('color', p[1][i]); });
		applying = false;
		$('#wbwfb-preset').val($(this).data('preset'));
		$(this).addClass('is-active').siblings('.wbwfb-preset').removeClass('is-active');
		schedulePreview();
	});

	function nlMode() {
		var v = $('#wbwfb-nl-mode').val();
		$('.wbwfb-nl-action').toggle(v === 'action');
		$('.wbwfb-nl-save').toggle(v !== 'action');
	}
	$('#wbwfb-nl-mode').on('change', nlMode);
	nlMode();

	// Logo picker.
	var frame;
	$('#wbwfb-logo-btn').on('click', function (e) {
		e.preventDefault();
		if (!frame) {
			frame = wp.media({ title: T.select, library: { type: 'image' }, multiple: false });
			frame.on('select', function () {
				var a = frame.state().get('selection').first().toJSON();
				$('#wbwfb-logo-id').val(a.id);
				var src = (a.sizes && a.sizes.thumbnail ? a.sizes.thumbnail.url : a.url);
				$('#wbwfb-logo-thumb').html('<img src="' + esc(src) + '" alt="">');
				schedulePreview();
			});
		}
		frame.open();
	});
	$('#wbwfb-logo-clear').on('click', function () { $('#wbwfb-logo-id').val(0); $('#wbwfb-logo-thumb').empty(); schedulePreview(); });

	/* ------------------------------------------------------------ master switch */
	var $en = $('#wbwfb-enabled');
	var confirmed = String(D.enabled) === '1';
	$en.on('change', function () {
		$('.wbwfb-master').toggleClass('is-on', this.checked);
		if (this.checked && !confirmed) {
			this.checked = false;
			$('.wbwfb-master').removeClass('is-on');
			$('#wbwfb-confirm').prop('hidden', false).find('[data-confirm="yes"]').trigger('focus');
		}
	});
	$('#wbwfb-confirm').on('click', '[data-confirm]', function () {
		$('#wbwfb-confirm').prop('hidden', true);
		if ($(this).data('confirm') === 'yes') {
			confirmed = true;
			$en.prop('checked', true);
			$('.wbwfb-master').addClass('is-on');
			HTMLFormElement.prototype.submit.call($form[0]);
		} else {
			$en.trigger('focus');
		}
	});
	$(document).on('keydown', function (e) {
		if (e.key === 'Escape' && !$('#wbwfb-confirm').prop('hidden')) { $('#wbwfb-confirm [data-confirm="no"]').trigger('click'); }
	});

	/* ------------------------------------------------------------ preview */
	var $frame = $('#wbwfb-preview');
	var device = 'desktop';
	var timer = null, req = null;

	function fit() {
		if (!$frame.length) { return; }
		var stage = $frame.parent();
		var doc = $frame[0].contentDocument;
		if (device === 'phone') {
			$frame.css({ width: 390, height: 700, transform: 'none' });
			stage.css('height', 720).addClass('is-phone');
			if (doc && doc.scrollingElement) { doc.scrollingElement.scrollTop = doc.scrollingElement.scrollHeight; }
		} else {
			var w = 1320, scale = Math.min(1, stage.width() / w);
			var h = doc && doc.body ? Math.max(doc.body.scrollHeight, 200) : 500;
			$frame.css({ width: w, height: h, transform: 'scale(' + scale + ')' });
			stage.css('height', Math.round(h * scale)).removeClass('is-phone');
		}
	}

	function preview() {
		if (!$frame.length) { return; }
		if (req) { req.abort(); }
		$('.wbwfb-pv-status').text(T.loading);
		var data = $form.find(':input').not('[name="option_page"],[name="action"],[name="_wpnonce"],[name="_wp_http_referer"]').serialize();
		data += '&action=wbwfb_preview&nonce=' + encodeURIComponent(D.nonce);
		req = $.post(D.ajax, data, function (html) {
			$frame.one('load', function () { $('.wbwfb-pv-status').text(''); fit(); setTimeout(fit, 300); });
			$frame[0].srcdoc = html;
		}, 'html');
	}
	function schedulePreview() {
		clearTimeout(timer);
		timer = setTimeout(preview, 450);
	}
	$form.on('input change', ':input:not(#wbwfb-enabled)', function (e) {
		if ($(e.target).closest('.wbwfb-ci-opts').length) { return; }
		schedulePreview();
	});
	$('.wbwfb-devices button').on('click', function () {
		device = $(this).data('device');
		$(this).addClass('is-active').siblings().removeClass('is-active');
		fit();
	});
	$(window).on('resize', fit);
	preview();
})(jQuery);
