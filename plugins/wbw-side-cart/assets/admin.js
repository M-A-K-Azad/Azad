/* Settings tabs with live preview. The preview is a small page of its own, so its phone rules work as on a phone. */
jQuery(function ($) {
	'use strict';
	var T = window.WBWFLC_ADMIN, form = document.getElementById('wbwflc-form'), frame = document.querySelector('.wbwflc-stage'), box = document.querySelector('.wbwflc-stagebox'), doc = null, open = 'general', empty = false;
	if (!form) { return; }

	function field(key) { return form.querySelector('[data-key="' + key + '"]'); }
	function value(key) { var f = field(key); return f.type === 'checkbox' ? f.checked : f.value; }
	function text(key) { var f = field(key); return f.value.trim() || f.placeholder; }
	function q(sel) { return doc.querySelector(sel); }
	function qa(sel, fn) { Array.prototype.forEach.call(doc.querySelectorAll(sel), fn); }
	function show(sel, on) { qa(sel, function (e) { e.style.display = on ? '' : 'none'; }); }
	function put(sel, words) { qa(sel, function (e) { e.textContent = words; }); }

	/* ---- preview: everything is set again after each change */
	function paint(colour) {
		if (!doc) { return; }
		var css = doc.documentElement.style, phone = open === 'mobile', root = q('#wbwflc'), fab = q('.wbwflc-fab'), o = {};
		$('[data-var]', form).each(function () {
			var key = this.getAttribute('data-key'), v = colour && colour.key === key ? colour.value : this.value;
			css.setProperty(this.getAttribute('data-var'), (v === '' ? this.getAttribute('data-default-color') || this.defaultValue : v) + this.getAttribute('data-unit'));
		});
		$('[data-key]', form).each(function () { o[this.getAttribute('data-key')] = this.type === 'checkbox' ? this.checked : this.value; });
		var modal = o.layout !== 'drop' || phone, shown = open !== 'button';
		root.className = 'wbwflc-root' + (modal ? ' is-modal' : '') + (shown && !root.wbwflcOut ? ' is-in' : '') + ' wbwflc-l-' + o.layout + ' wbwflc-s-' + o.side + ' wbwflc-m-' + o.m_layout + ' wbwflc-a-' + o.anim + ' wbwflc-i-' + o.items + ' wbwflc-q-' + o.stepper + ' wbwflc-t-' + o.fit + ' wbwflc-f-' + o.family + (o.cascade ? ' wbwflc-cas' : '');
		fab.className = 'wbwflc-fab wbwflc-p-' + o.place + ' wbwflc-mp-' + o.m_place + ' wbwflc-sh-' + o.shape + ' wbwflc-mb-' + o.m_fab + (o.fab !== 'never' ? ' is-on is-filled' : '') + (o.sum ? ' has-sum' : '') + (o.label.trim() ? ' has-label' : '');
		show('.wbwflc-fab .wbwflc-n', o.count); show('.wbwflc-fab .wbwflc-sum', o.sum);
		var lb = q('.wbwflc-lb');
		if (!lb) { lb = doc.createElement('span'); lb.className = 'wbwflc-lb'; q('.wbwflc-face').after(lb); }
		lb.textContent = o.label; lb.style.display = o.label.trim() ? '' : 'none';
		var img = $('.wbwflc-pickimg img')[0], ic = q('.wbwflc-face .wbwflc-ic'), now;
		if (+o.icon_img && img.src) { now = doc.createElement('img'); now.src = img.src; } else { now = $('<svg viewBox="0 0 24 24">' + T.icons[o.icon] + '</svg>')[0]; }
		now.setAttribute('class', 'wbwflc-ic'); ic.replaceWith(now);

		show('.wbwflc-pic', o.s_pic); show('.wbwflc-meta', o.s_meta); show('.wbwflc-price', o.s_price); show('.wbwflc-total', o.s_total); show('.wbwflc-save, .is-save', o.s_save); show('.wbwflc-low', o.s_low); show('.wbwflc-qty', o.s_qty); show('.wbwflc-x', o.s_remove); show('.wbwflc-clear', o.s_clear);
		qa('.wbwflc-item', function (li) { li.style.gridTemplateColumns = o.s_pic ? '' : o.items === 'compact' ? 'minmax(0,1fr) auto' : 'minmax(0,1fr)'; });
		show('[data-open=coupon]', o.coupon); show('[data-open=note]', o.note); show('.wbwflc-more', o.coupon || o.note);
		var goal = q('.wbwflc-goal'), foot = q('.wbwflc-foot'), sc = q('[data-full] .wbwflc-scroll'), b = goal.querySelector('strong').cloneNode(true), p = goal.querySelector('p'), parts = text('t_goal').split('{amount}');
		goal.style.display = o.goal === 'none' ? 'none' : '';
		if (o.goal_place === 'foot') { foot.prepend(goal); } else { sc.prepend(goal); }
		p.replaceChildren(parts[0], b, parts.slice(1).join(''));
		show('[data-full] .wbwflc-recs', o.recs !== 'none'); show('[data-none] .wbwflc-recs', o.recs_empty);
		qa('.wbwflc-recs', function (r) { r.className = 'wbwflc-recs is-' + o.recs_look; });
		put('.wbwflc-recs h3', text('t_recs'));
		var t = q('#wbwflc-title'); t.firstChild.nodeValue = text('t_title') + ' '; q('[data-wbwflc-hn]').textContent = empty ? '' : '(3)';
		q('.wbwflc-btns').className = 'wbwflc-btns is-' + o.btns;
		var btn = doc.querySelectorAll('.wbwflc-btns > *'); [['b_go', 't_go'], ['b_cart', 't_cart'], ['b_shop', 't_shop']].forEach(function (k, i) { btn[i].style.display = o[k[0]] ? '' : 'none'; btn[i].textContent = text(k[1]); });
		put('.wbwflc-foot .wbwflc-small', text('t_foot')); show('.wbwflc-foot .wbwflc-small', o.sums === 'short');
		put('.wbwflc-none-t', text('t_empty')); put('.wbwflc-none-t + p', text('t_empty2')); put('.wbwflc-none .wbwflc-btn', text('t_toshop'));
		q('[data-full]').style.display = empty ? 'none' : 'contents'; q('[data-none]').style.display = empty ? 'contents' : 'none';
	}
	function fit() {
		var phone = open === 'mobile', near = !phone && (open === 'button' || value('layout') === 'panel');
		box.classList.toggle('is-phone', phone);
		box.classList.toggle('is-close', near);
		box.style.setProperty('--s', box.clientWidth / (near ? 800 : 1240));
	}
	frame.addEventListener('load', function () { doc = frame.contentDocument; paint(); fit(); });
	frame.srcdoc = T.page;

	$('.wbwflc-color').wpColorPicker({
		change: function (e, ui) { paint({ key: e.target.getAttribute('data-key'), value: ui.color.toString() }); },
		clear: function () { setTimeout(paint, 0); }
	});
	$(form).on('input change', '[data-key]', function () { if (!this.classList.contains('wbwflc-color')) { paint(); fit(); } });
	$('.wbwflc-play').on('click', function () {
		var root = q('#wbwflc');
		root.wbwflcOut = true; paint();
		setTimeout(function () { root.wbwflcOut = false; paint(); }, +value('speed') + 250);
	});
	$('.wbwflc-turn').on('click', function () { empty = !empty; this.setAttribute('aria-pressed', empty); $(this).toggleClass('active', empty); paint(); });
	$('[data-preset]').on('click', function () {
		var all = JSON.parse(this.getAttribute('data-preset'));
		Object.keys(all).forEach(function (k) {
			var f = field(k);
			f.value = all[k];
			if (f.classList.contains('wbwflc-color')) { $(f).wpColorPicker('color', all[k]); }
		});
		$(field('layout')).trigger('change');
	});

	/* ---- tabs */
	var $tabs = $('.wbwflc-navtabs a'), $panels = $('[data-panel]');
	function tab(id) {
		if (!$panels.filter('[data-panel="' + id + '"]').length) { id = 'general'; }
		open = id;
		$tabs.each(function () {
			var on = this.hash === '#' + id;
			$(this).toggleClass('is-active', on);
			if (on) { this.setAttribute('aria-current', 'true'); } else { this.removeAttribute('aria-current'); }
		});
		$panels.each(function () { this.hidden = this.getAttribute('data-panel') !== id; });
		var wide = ['rules', 'advanced', 'how-to'].indexOf(id) > -1;
		$('.wbwflc-save').prop('hidden', id === 'how-to');
		$('.wbwflc-preview').prop('hidden', wide);
		$('.wbwflc-play, .wbwflc-turn').prop('hidden', id === 'button');
		$('.wbwflc-body').toggleClass('is-wide', wide);
		paint(); fit();
		/* options.php returns to this address, so saving keeps the open tab. */
		var $ref = $('#wbwflc-form input[name="_wp_http_referer"]');
		$ref.val($ref.val().replace(/[&?]wbwflc_note=\w+/, '').split('#')[0] + '#' + id);
	}
	$tabs.on('click', function (e) {
		e.preventDefault();
		history.replaceState(null, '', this.hash);
		tab(this.hash.slice(1));
	});
	tab(location.hash.slice(1));
	$(window).on('resize', fit);

	/* ---- own icon */
	$('.wbwflc-pick').on('click', function () {
		var media = wp.media({ title: T.choose, button: { text: T.use }, library: { type: 'image' }, multiple: false });
		media.on('select', function () {
			var a = media.state().get('selection').first().toJSON();
			$('.wbwflc-pickimg img').attr('src', a.sizes && a.sizes.thumbnail ? a.sizes.thumbnail.url : a.url).prop('hidden', false);
			$('.wbwflc-unpick').prop('hidden', false);
			$(field('icon_img')).val(a.id).trigger('change');
		});
		media.open();
	});
	$('.wbwflc-unpick').on('click', function () {
		$('.wbwflc-pickimg img').prop('hidden', true);
		$(this).prop('hidden', true);
		$(field('icon_img')).val(0).trigger('change');
	});
	$('#wbwflc-reset').on('submit', function () { return window.confirm(T.reset); });
});
