/* WBW Header Builder – dashboard: tabs, drag-and-drop builder, colours and live preview. */
(function ($) {
	'use strict';

	var D = window.WBWHB || {};
	var T = D.i18n || {};
	var model = JSON.parse(JSON.stringify(D.layout || []));
	var $form = $('#wbwhb-form');
	var $layout = $('#wbwhb-layout');
	var LABEL_TYPES = ['account', 'wishlist', 'cart', 'phone', 'email', 'whatsapp', 'address', 'hours', 'search', 'language'];

	function esc(s) {
		return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
		});
	}
	function find(id) {
		for (var i = 0; i < model.length; i++) { if (model[i].id === id) { return model[i]; } }
		return null;
	}

	/* ------------------------------------------------------------ tabs */
	function showTab(name) {
		var $a = $('.wbwhb-tabs a[href="#' + name + '"]');
		if (!$a.length) { return; }
		$('.wbwhb-tabs a').removeClass('is-active');
		$a.addClass('is-active');
		$('.wbwhb-panel').removeClass('is-active').filter('[data-panel="' + name + '"]').addClass('is-active');
		$('.wbwhb-preview-box').toggle(name !== 'how-to');
	}
	$('.wbwhb-tabs a').on('click', function (e) {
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
			case 'btn_text':
			case 'txt':
				return '<label>' + esc(T[key]) + '<input type="text" data-k="' + key + '" value="' + esc(v) + '"></label>';
			case 'btn_url':
			case 'url':
				return '<label>' + esc(T[key]) + '<input type="url" data-k="' + key + '" value="' + esc(v) + '" placeholder="https://"></label>';
			case 'mega':
				return '<label class="ck"><input type="checkbox" data-k="mega"' + (v ? ' checked' : '') + '> ' + esc(T.mega) + '</label>';
			case 'cd_end':
				return '<label>' + esc(T.cd_end) + '<input type="datetime-local" data-k="cd_end" value="' + esc(v) + '"></label>';
			case 'btn_newtab':
				return '<label class="ck"><input type="checkbox" data-k="btn_newtab"' + (v ? ' checked' : '') + '> ' + esc(T.newtab) + '</label>';
			case 'btn_style':
				return '<label>' + esc(T.style) + '<select data-k="btn_style"><option value="filled"' + (v !== 'outline' ? ' selected' : '') + '>' + esc(T.filled) + '</option><option value="outline"' + (v === 'outline' ? ' selected' : '') + '>' + esc(T.outline) + '</option></select></label>';
			case 'btn_icon':
			case 'icon':
				var h = '<span class="lbl">' + esc(T.btn_icon) + '</span><span class="wbwhb-iconpick">';
				$.each(D.icons, function (name, svg) {
					h += '<button type="button" data-k="' + key + '" data-v="' + esc(name) + '" class="' + (name === v ? 'is-active' : '') + '" title="' + esc(name || T.none) + '">' + (svg || '∅') + '</button>';
				});
				return '<div class="wbwhb-iconrow">' + h + '</span></div>';
			case 'html':
				return '<label>' + esc(T.html) + '<textarea data-k="html" rows="3">' + esc(v) + '</textarea></label>';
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
		if (it.type === 'button' && it.btn_text) { name += ': ' + it.btn_text; }
		if (it.type === 'text' && it.txt) { name += ': ' + it.txt; }
		var opts = '<label class="ck"><input type="checkbox" data-k="mobile"' + (it.mobile ? ' checked' : '') + '> ' + esc(T.show_m) + '</label>';
		if (LABEL_TYPES.indexOf(it.type) > -1) {
			opts += '<label class="ck"><input type="checkbox" data-k="text"' + (it.text ? ' checked' : '') + '> ' + esc(T.show_t) + '</label>';
		}
		$.each(t.opts, function (i, k) { opts += optField(it, k); });
		if (it.id.indexOf('x-') === 0) {
			opts += '<button type="button" class="button-link wbwhb-remove">' + esc(T.remove) + '</button>';
		}
		return '<li class="wbwhb-ci' + (it.on ? '' : ' is-off') + '" data-id="' + esc(it.id) + '">' +
			'<div class="wbwhb-ci-h" title="' + esc(t.desc) + '">' +
			'<span class="wbwhb-ci-drag dashicons dashicons-menu"></span>' +
			'<span class="wbwhb-ci-ic">' + t.icon + '</span>' +
			'<span class="wbwhb-ci-nm">' + esc(name) + '</span>' +
			(it.mobile ? '<span class="wbwhb-ci-m dashicons dashicons-smartphone" title="' + esc(T.show_m) + '"></span>' : '') +
			'<label class="wbwhb-switch wbwhb-switch--sm"><input type="checkbox" class="wbwhb-ci-on"' + (it.on ? ' checked' : '') + '><span></span></label>' +
			'<button type="button" class="wbwhb-ci-gear dashicons dashicons-admin-generic" aria-label="' + esc(T.settings) + '"></button>' +
			'</div><div class="wbwhb-ci-opts" hidden>' + opts + '</div></li>';
	}

	function renderBuilder() {
		var open = {};
		$('.wbwhb-ci-opts:not([hidden])').each(function () { open[$(this).closest('.wbwhb-ci').data('id')] = 1; });
		$('.wbwhb-sortable').empty();
		$.each(model, function (i, it) {
			var $list = $('.wbwhb-sortable[data-row="' + it.row + '"][data-zone="' + it.zone + '"]');
			$list.append(card(it));
		});
		$.each(open, function (id) { $('.wbwhb-ci[data-id="' + id + '"] .wbwhb-ci-opts').prop('hidden', false); });
		$('.wbwhb-sortable').each(function () { $(this).attr('data-empty', T.drop); });
	}

	function readOrder() {
		var next = [];
		$('.wbwhb-sortable').each(function () {
			var row = this.getAttribute('data-row'), zone = this.getAttribute('data-zone');
			$(this).children('.wbwhb-ci').each(function () {
				var it = find(String($(this).data('id')));
				if (it) { it.row = row; it.zone = zone; next.push(it); }
			});
		});
		model = next;
	}

	function sync(rerender) {
		$layout.val(JSON.stringify(model));
		if (rerender) { renderBuilder(); }
		schedulePreview();
	}

	$('.wbwhb-sortable').sortable({
		connectWith: '.wbwhb-sortable',
		handle: '.wbwhb-ci-h',
		cancel: 'input,button,select,textarea,label',
		placeholder: 'wbwhb-ci-ph',
		forcePlaceholderSize: true,
		tolerance: 'pointer',
		start: function () { $('.wbwhb-zones').addClass('is-dragging'); },
		stop: function () { $('.wbwhb-zones').removeClass('is-dragging'); readOrder(); sync(false); }
	});

	$(document).on('change', '.wbwhb-ci-on', function () {
		var $li = $(this).closest('.wbwhb-ci'), it = find(String($li.data('id')));
		if (!it) { return; }
		it.on = this.checked ? 1 : 0;
		$li.toggleClass('is-off', !this.checked);
		sync(false);
	});
	$(document).on('click', '.wbwhb-ci-gear', function () {
		var $o = $(this).closest('.wbwhb-ci').find('.wbwhb-ci-opts');
		$o.prop('hidden', !$o.prop('hidden'));
	});
	$(document).on('input change', '.wbwhb-ci-opts [data-k]', function (e) {
		if (this.tagName === 'BUTTON') { return; }
		var it = find(String($(this).closest('.wbwhb-ci').data('id')));
		if (!it) { return; }
		var k = this.getAttribute('data-k');
		it[k] = this.type === 'checkbox' ? (this.checked ? 1 : 0) : this.value;
		var structural = k === 'mobile' || (e.type === 'change' && (k === 'btn_text' || k === 'txt' || k === 'cd_end'));
		sync(structural);
	});
	$(document).on('click', '.wbwhb-iconpick button', function () {
		var it = find(String($(this).closest('.wbwhb-ci').data('id')));
		if (!it) { return; }
		it[this.getAttribute('data-k')] = this.getAttribute('data-v');
		$(this).addClass('is-active').siblings().removeClass('is-active');
		sync(false);
	});
	$(document).on('click', '.wbwhb-remove', function () {
		var id = String($(this).closest('.wbwhb-ci').data('id'));
		model = model.filter(function (it) { return it.id !== id; });
		sync(true);
	});
	$('#wbwhb-add-btn').on('click', function () {
		var type = $('#wbwhb-add-type').val(), row = $('#wbwhb-add-row').val();
		var it = { id: 'x-' + type + '-' + Date.now().toString(36), type: type, row: row, zone: 'right', on: 1, mobile: 0, text: 1 };
		if (type === 'button') { $.extend(it, { btn_text: 'Contact us', btn_url: '', btn_icon: 'arrow', btn_newtab: 0, btn_style: 'filled' }); }
		if (type === 'text') { $.extend(it, { txt: 'Your text', icon: 'star', url: '' }); }
		if (type === 'html') { it.html = ''; }
		if (type === 'menu') { it.menu = 0; it.mega = 0; }
		if (type === 'countdown') {
			var d = new Date(Date.now() + 7 * 864e5), p = function (n) { return (n < 10 ? '0' : '') + n; };
			$.extend(it, { txt: T.cd_txt, cd_end: d.getFullYear() + '-' + p(d.getMonth() + 1) + '-' + p(d.getDate()) + 'T23:59', url: '', mobile: 1 });
		}
		model.push(it);
		sync(true);
		$('.wbwhb-ci[data-id="' + it.id + '"]').addClass('is-new').find('.wbwhb-ci-opts').prop('hidden', false);
	});
	$('#wbwhb-reset').on('click', function () {
		if (window.confirm(T.reset)) { model = JSON.parse(JSON.stringify(D.defaults)); sync(true); }
	});

	renderBuilder();
	$layout.val(JSON.stringify(model));

	/* ------------------------------------------------------------ fields */
	$(document).on('input', '.wbwhb-range input[type=range]', function () { $(this).next('output').text(this.value); });

	$('.wbwhb-color').wpColorPicker({
		change: function (e, ui) {
			$(e.target).val(ui.color.toString());
			if (!applying) { $('#wbwhb-preset').val('custom'); $('.wbwhb-preset').removeClass('is-active'); }
			schedulePreview();
		},
		clear: function () { schedulePreview(); }
	});

	var applying = false;
	$('.wbwhb-preset').on('click', function () {
		var p = D.presets[$(this).data('preset')];
		if (!p) { return; }
		applying = true;
		$.each(D.keys, function (i, k) { $('.wbwhb-color[data-key="' + k + '"]').wpColorPicker('color', p[1][i]); });
		applying = false;
		$('#wbwhb-preset').val($(this).data('preset'));
		$(this).addClass('is-active').siblings('.wbwhb-preset').removeClass('is-active');
		schedulePreview();
	});

	// Logo picker.
	var frame;
	$('#wbwhb-logo-btn').on('click', function (e) {
		e.preventDefault();
		if (!frame) {
			frame = wp.media({ title: T.select, library: { type: 'image' }, multiple: false });
			frame.on('select', function () {
				var a = frame.state().get('selection').first().toJSON();
				$('#wbwhb-logo-id').val(a.id);
				var src = (a.sizes && a.sizes.thumbnail ? a.sizes.thumbnail.url : a.url);
				$('#wbwhb-logo-thumb').html('<img src="' + esc(src) + '" alt="">');
				schedulePreview();
			});
		}
		frame.open();
	});
	$('#wbwhb-logo-clear').on('click', function () { $('#wbwhb-logo-id').val(0); $('#wbwhb-logo-thumb').empty(); schedulePreview(); });

	/* ------------------------------------------------------------ master switch */
	var $en = $('#wbwhb-enabled');
	var confirmed = String(D.enabled) === '1';
	$en.on('change', function () {
		$('.wbwhb-master').toggleClass('is-on', this.checked);
		if (this.checked && !confirmed) {
			this.checked = false;
			$('.wbwhb-master').removeClass('is-on');
			$('#wbwhb-confirm').prop('hidden', false).find('[data-confirm="yes"]').trigger('focus');
		}
	});
	$('#wbwhb-confirm').on('click', '[data-confirm]', function () {
		$('#wbwhb-confirm').prop('hidden', true);
		if ($(this).data('confirm') === 'yes') {
			confirmed = true;
			$en.prop('checked', true);
			$('.wbwhb-master').addClass('is-on');
			HTMLFormElement.prototype.submit.call($form[0]);
		} else {
			$en.trigger('focus');
		}
	});
	$(document).on('keydown', function (e) {
		if (e.key === 'Escape' && !$('#wbwhb-confirm').prop('hidden')) { $('#wbwhb-confirm [data-confirm="no"]').trigger('click'); }
	});

	/* ------------------------------------------------------------ preview */
	var $frame = $('#wbwhb-preview');
	var device = 'desktop';
	var timer = null, req = null;

	function fit() {
		if (!$frame.length) { return; }
		var stage = $frame.parent();
		var doc = $frame[0].contentDocument;
		var h = doc && doc.body ? Math.max(doc.body.scrollHeight, 200) : 300;
		if (device === 'phone') {
			$frame.css({ width: 390, height: 680, transform: 'none' });
			stage.css('height', 700).addClass('is-phone');
		} else {
			var w = 1280, scale = Math.min(1, stage.width() / w);
			h = Math.min(h, 330);
			$frame.css({ width: w, height: h, transform: 'scale(' + scale + ')' });
			stage.css('height', Math.round(h * scale)).removeClass('is-phone');
		}
	}

	function preview() {
		if (!$frame.length) { return; }
		if (req) { req.abort(); }
		$('.wbwhb-pv-status').text(T.loading);
		var data = $form.find(':input').not('[name="option_page"],[name="action"],[name="_wpnonce"],[name="_wp_http_referer"]').serialize();
		data += '&action=wbwhb_preview&nonce=' + encodeURIComponent(D.nonce);
		req = $.post(D.ajax, data, function (html) {
			$frame.one('load', function () { $('.wbwhb-pv-status').text(''); fit(); setTimeout(fit, 300); });
			$frame[0].srcdoc = html;
		}, 'html');
	}
	function schedulePreview() {
		clearTimeout(timer);
		timer = setTimeout(preview, 450);
	}
	$form.on('input change', ':input:not(#wbwhb-enabled)', function (e) {
		if ($(e.target).closest('.wbwhb-ci-opts').length) { return; }
		schedulePreview();
	});
	$('.wbwhb-devices button').on('click', function () {
		device = $(this).data('device');
		$(this).addClass('is-active').siblings().removeClass('is-active');
		fit();
	});
	$(window).on('resize', fit);
	preview();
})(jQuery);
