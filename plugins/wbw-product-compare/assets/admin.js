/* Settings tabs, the list of rows, and the live preview. */
jQuery(function ($) {
	'use strict';
	var T = window.WBWPC_ADMIN, root = document.documentElement, form = document.getElementById('wbwpc-form');
	if (!form) { return; }
	var stage = document.querySelector('.wbwpc-stage'), btn = document.querySelector('.wbwpc-demo .wbwpc'), wraps = Array.prototype.slice.call(stage.querySelectorAll('.wbwpc-wrap'));

	function field(key) { return form.querySelector('[data-key="' + key + '"]'); }
	function swap(el, prefix, value) { el.className = el.className.split(' ').filter(function (c) { return c.indexOf(prefix) !== 0; }).concat(prefix + value).join(' '); }
	function colour(input, value) {
		var v = input.getAttribute('data-var');
		if (v) { root.style.setProperty(v, value || input.getAttribute('data-default-color')); }
	}
	$('.wbwpc-color').wpColorPicker({
		change: function (e, ui) { colour(e.target, ui.color.toString()); },
		clear: function (e) { var input = $(e.target).closest('.wp-picker-container').find('.wp-color-picker')[0]; if (input) { colour(input, ''); } }
	});

	/* ---- tabs */
	var $tabs = $('.wbwpc-navtabs a'), $panels = $('[data-panel]');
	function show(id) {
		if (!$panels.filter('[data-panel="' + id + '"]').length) { id = 'general'; }
		$tabs.each(function () {
			var on = this.hash === '#' + id;
			$(this).toggleClass('is-active', on);
			if (on) { this.setAttribute('aria-current', 'true'); } else { this.removeAttribute('aria-current'); }
		});
		$panels.each(function () { this.hidden = this.getAttribute('data-panel') !== id; });
		var kind = { button: 'button', table: 'table', mobile: 'table' }[id];
		stage.classList.toggle('is-phone', id === 'mobile');
		$('.wbwpc-save').prop('hidden', id === 'how-to');
		$('.wbwpc-preview').prop('hidden', !kind);
		$('.wbwpc-body').toggleClass('is-wide', !kind);
		$('[data-show]').each(function () { this.hidden = this.getAttribute('data-show') !== kind; });
		/* options.php returns to this address, so saving keeps the open tab. */
		var $ref = $('#wbwpc-form input[name="_wp_http_referer"]');
		$ref.val($ref.val().replace(/[&?]wbwpc_note=\w+/, '').split('#')[0] + '#' + id);
	}
	$tabs.on('click', function (e) {
		e.preventDefault();
		history.replaceState(null, '', this.hash);
		show(this.hash.slice(1));
	});
	show(location.hash.slice(1));
	window.addEventListener('hashchange', function () { show(location.hash.slice(1)); });

	/* ---- preview */
	var on = false;
	function button() {
		var t = btn.querySelector('.wbwpc-tx'), f = field(on ? 't_added' : 't_add');
		btn.querySelector('.wbwpc-btn').classList.toggle('is-in', on);
		if (t) { t.textContent = f.value || f.placeholder; }
	}
	function whole() { /* The kind of button changes its parts, so it is built again. */
		var style = field('loop_style').value, b = btn.querySelector('.wbwpc-btn');
		b.innerHTML = '<span class="wbwpc-box"></span>' + (style === 'text' ? '' : '<svg class="wbwpc-ic" viewBox="0 0 24 24"><path d="' + T.icons[field('icon').value] + '"/></svg>') + (style === 'icon' ? '' : '<span class="wbwpc-tx"></span>');
		swap(btn, 'wbwpc-st-', style);
		button();
	}
	$('#wbwpc-try').on('click', function () { on = !on; button(); });
	$(form).on('input change', '[data-key]', function () {
		var key = this.getAttribute('data-key'), v = this.getAttribute('data-var'), value = this.value, tick = this.checked;
		if (key === 'loop_style' || key === 'icon') { whole();
		} else if (key === 'design') { swap(btn, 'wbwpc-d-', value);
		} else if (key === 'loop_place') { swap(btn, 'wbwpc-p-', value === 'none' ? 'after' : value);
		} else if (key === 't_add' || key === 't_added') { on = key === 't_added'; button();
		} else if (key === 'layout') { $(stage).children().each(function () { this.hidden = this.getAttribute('data-layout') !== value; });
		} else if (key === 'look') { wraps.forEach(function (w) { swap(w, 'wbwpc-k-', value); });
		} else if (key === 'm_layout') { wraps.forEach(function (w) { swap(w, 'wbwpc-m-', value); });
		} else if (key === 'marked' || key === 'only') { wraps.forEach(function (w) { w.classList.toggle('is-' + key, tick); });
		} else if (key === 'image') { $(stage).find('.wbwpc-pic').prop('hidden', !tick);
		} else if (key === 'prices') { $(stage).find('.wbwpc-low').prop('hidden', value === 'none'); $(stage).find('.wbwpc-high').prop('hidden', value !== 'both');
		} else if (v && value !== '' && !this.classList.contains('wbwpc-color')) { root.style.setProperty(v, value + (this.getAttribute('data-unit') || '')); }
	});

	/* ---- rows */
	var $rows = $('.wbwpc-rows'), out = document.getElementById('wbwpc-rows');
	function keep() {
		out.value = JSON.stringify($rows.children('li[data-id]').map(function () {
			var li = this;
			function get(k) { var i = li.querySelector('[data-f=' + k + ']'); return i ? (k === 'on' ? (i.checked ? 1 : 0) : i.value) : ''; }
			return { id: li.getAttribute('data-id'), on: get('on'), label: get('label'), key: get('key') };
		}).get());
	}
	$rows.sortable({ handle: '.wbwpc-grip', axis: 'y', placeholder: 'wbwpc-hole', update: keep });
	$rows.on('input change', 'input', keep).on('click', '[data-move]', function () {
		var li = this.closest('li'), up = this.getAttribute('data-move') < 0, to = up ? li.previousElementSibling : li.nextElementSibling;
		if (to) { li.parentNode.insertBefore(li, up ? to : to.nextElementSibling); this.focus(); keep(); }
	}).on('click', '[data-gone]', function () {
		var li = this.closest('li');
		if (li.getAttribute('data-id') === 'own' || window.confirm(T.gone)) { li.remove(); keep(); }
	});
	$('#wbwpc-add').on('click', function () {
		var li = document.getElementById('wbwpc-new').content.firstElementChild.cloneNode(true);
		$rows.append(li);
		li.querySelector('[data-f=label]').required = true;
		li.querySelector('[data-f=label]').focus();
		keep();
	});
	$('#wbwpc-reset').on('submit', function () { return window.confirm(T.reset); });
});
