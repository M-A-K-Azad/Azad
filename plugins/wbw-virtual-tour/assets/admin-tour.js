/* WBW Virtual Property Tour – the tour editor on the property screen. */
(function ($) {
	'use strict';
	var L = window.WBWVTA || {};

	$(function () {
		var $ed = $('.wbwvt-ed');
		if (!$ed.length) { return; }
		var $json = $ed.find('.wbwvt-json'), tour, cur = 0, viewer = null;
		try { tour = JSON.parse($json.val()) || {}; } catch (e) { tour = {}; }
		tour.mode = tour.mode || 'panorama';
		tour.scenes = tour.scenes || [];

		function esc(s) { return $('<div>').text(s == null ? '' : String(s)).html(); }
		function sync() {
			var out = $.extend({}, tour, { scenes: tour.scenes.map(function (s) { return { id: s.id, title: s.title, image: s.image, yaw: s.yaw, pitch: s.pitch, hfov: s.hfov, spots: s.spots }; }) });
			$json.val(JSON.stringify(out));
		}
		function slug(t) {
			var b = String(t || L.room || 'room').toLowerCase().normalize('NFKD').replace(/[\u0300-\u036f]/g, '').replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 30) || 'room', id = b, n = 2;
			while (tour.scenes.some(function (s) { return s.id === id; })) { id = b + '-' + n++; }
			return id;
		}
		function msg(t) { $ed.find('.wbwvt-ed-msg').text(t || ''); }
		function title(id) { var s = tour.scenes.filter(function (x) { return x.id === id; })[0]; return s ? s.title || s.id : id; }

		/* mode */
		function mode() { $ed.attr('data-mode', tour.mode); if (tour.mode === 'panorama') { preview(); } }
		$ed.on('change', 'input[name="wbwvt_mode"]', function () { tour.mode = this.value; sync(); mode(); });
		$ed.on('input', '.wbwvt-embed-url', function () { tour.embed = this.value.trim(); sync(); });
		$ed.on('input', '.wbwvt-video-url', function () { tour.video = this.value.trim(); sync(); });

		/* rooms */
		function rooms() {
			var $l = $ed.find('.wbwvt-ed-rooms').empty();
			if (!tour.scenes.length) { $l.append('<li class="wbwvt-ed-empty">' + esc(L.empty) + '</li>'); }
			tour.scenes.forEach(function (s, i) {
				var bad = s.w && s.h && Math.abs(s.w / s.h - 2) > 0.1;
				$l.append('<li class="' + (i === cur ? 'is-cur' : '') + '" data-i="' + i + '">' +
					'<button type="button" class="wbwvt-ed-pick"><img src="' + esc(s.thumb || s.url) + '" alt=""></button>' +
					'<div><input type="text" class="wbwvt-ed-title" value="' + esc(s.title) + '" aria-label="' + esc(L.room) + '"><code>' + esc(s.id) + '</code>' +
					(bad ? '<em class="wbwvt-ed-warn">' + esc(L.notPano) + '</em>' : '') +
					'<span class="wbwvt-ed-row"><label><input type="radio" name="wbwvt_first" ' + ((tour.first || (tour.scenes[0] && tour.scenes[0].id)) === s.id ? 'checked' : '') + '> ' + esc(L.start) + '</label>' +
					(i ? '<button type="button" class="button-link wbwvt-ed-up">↑ ' + esc(L.up) + '</button>' : '') +
					'<button type="button" class="button-link wbwvt-ed-del">' + esc(L.remove) + '</button></span></div></li>');
			});
			var $to = $ed.find('.wbwvt-door-to').empty();
			tour.scenes.forEach(function (s, i) { if (i !== cur) { $to.append($('<option>').val(s.id).text(s.title || s.id)); } });
			$ed.find('.wbwvt-ed-door').toggle(tour.scenes.length > 1);
			$ed.find('.wbwvt-ed-tools').toggle(tour.scenes.length > 0);
		}
		$ed.on('click', '.wbwvt-ed-pick', function () { cur = +$(this).closest('li').data('i'); rooms(); preview(); });
		$ed.on('input', '.wbwvt-ed-title', function () { tour.scenes[+$(this).closest('li').data('i')].title = this.value; sync(); });
		$ed.on('change', '.wbwvt-ed-title', function () { rooms(); spots(); });
		$ed.on('change', 'input[name="wbwvt_first"]', function () { tour.first = tour.scenes[+$(this).closest('li').data('i')].id; sync(); });
		$ed.on('click', '.wbwvt-ed-up', function () { var i = +$(this).closest('li').data('i'), s = tour.scenes.splice(i, 1)[0]; tour.scenes.splice(i - 1, 0, s); cur = i - 1; sync(); rooms(); });
		$ed.on('click', '.wbwvt-ed-del', function () {
			var i = +$(this).closest('li').data('i'), id = tour.scenes[i].id;
			tour.scenes.splice(i, 1);
			tour.scenes.forEach(function (s) { s.spots = s.spots.filter(function (h) { return h.to !== id; }); });
			if (tour.first === id) { tour.first = tour.scenes[0] ? tour.scenes[0].id : ''; }
			cur = Math.max(0, Math.min(cur, tour.scenes.length - 1));
			sync(); rooms(); preview();
		});
		$ed.on('click', '.wbwvt-add', function (e) {
			e.preventDefault();
			var frame = wp.media({ title: L.pick, button: { text: L.use }, library: { type: 'image' }, multiple: 'add' });
			frame.on('select', function () {
				frame.state().get('selection').each(function (m) {
					var a = m.toJSON();
					if (tour.scenes.some(function (s) { return s.image === a.id; })) { return; }
					var t = a.title || L.room;
					tour.scenes.push({ id: slug(t), title: t, image: a.id, yaw: 0, pitch: 0, hfov: 0, spots: [], url: a.url, thumb: (a.sizes && a.sizes.thumbnail ? a.sizes.thumbnail.url : a.url), w: a.width, h: a.height });
				});
				if (!tour.first && tour.scenes[0]) { tour.first = tour.scenes[0].id; }
				cur = Math.max(0, Math.min(cur, tour.scenes.length - 1));
				sync(); rooms(); preview();
			});
			frame.open();
		});

		/* preview and hot spots */
		function tip(div, a) {
			div.classList.add('wbwvt-spot', a.k === 'info' ? 'is-info' : 'is-door');
			div.innerHTML = '<span class="wbwvt-spot-dot">' + (a.k === 'info' ? 'i' : '↑') + '</span><span class="wbwvt-spot-tip">' + esc(a.t) + '</span>';
		}
		function preview(keep) {
			var s = tour.scenes[cur], el = document.getElementById('wbwvt-ed-pnlm'), view = null;
			if (viewer) { if (keep) { view = { yaw: viewer.getYaw(), pitch: viewer.getPitch(), hfov: viewer.getHfov() }; } viewer.destroy(); viewer = null; }
			spots();
			if (!s || !window.pannellum || tour.mode !== 'panorama') { return; }
			viewer = window.pannellum.viewer(el, {
				type: 'equirectangular', panorama: s.url, autoLoad: true, showControls: true, showFullscreenCtrl: false,
				yaw: view ? view.yaw : s.yaw || 0, pitch: view ? view.pitch : s.pitch || 0, hfov: view ? view.hfov : s.hfov || 100,
				hotSpots: s.spots.map(function (h) { return { pitch: h.pitch, yaw: h.yaw, cssClass: 'wbwvt-hs', createTooltipFunc: tip, createTooltipArgs: { k: h.kind, t: h.kind === 'door' ? (h.text || L.door + ' ' + title(h.to)) : h.text } }; })
			});
		}
		function spots() {
			var s = tour.scenes[cur], $u = $ed.find('.wbwvt-ed-spots').empty();
			if (!s) { return; }
			if (!s.spots.length) { $u.append('<li class="wbwvt-ed-empty">' + esc(tour.scenes.length > 1 ? L.noSpots : L.needTwo) + '</li>'); }
			s.spots.forEach(function (h, i) {
				var head = h.kind === 'door' ? '<span class="wbwvt-ed-k is-door">↑</span>' + esc(L.door) + ' <b>' + esc(title(h.to)) + '</b>' : '<span class="wbwvt-ed-k">i</span>' + esc(L.info);
				$u.append('<li data-i="' + i + '">' + head + ' <input type="text" class="wbwvt-ed-spot-text" value="' + esc(h.text) + '" placeholder="' + esc(h.kind === 'door' ? L.label : '') + '"> <button type="button" class="button-link wbwvt-ed-spot-del">' + esc(L.remove) + '</button></li>');
			});
		}
		function center() { return { yaw: Math.round(viewer.getYaw() * 10) / 10, pitch: Math.round(viewer.getPitch() * 10) / 10 }; }
		$ed.on('click', '.wbwvt-set-view', function () {
			var s = tour.scenes[cur]; if (!s || !viewer) { return; }
			var c = center(); s.yaw = c.yaw; s.pitch = c.pitch; s.hfov = Math.round(viewer.getHfov());
			sync(); msg(L.saved);
		});
		$ed.on('click', '.wbwvt-add-door', function () {
			var s = tour.scenes[cur], to = $ed.find('.wbwvt-door-to').val(); if (!s || !viewer || !to) { return; }
			var c = center(); s.spots.push({ kind: 'door', yaw: c.yaw, pitch: c.pitch, text: '', to: to });
			sync(); preview(true);
		});
		$ed.on('click', '.wbwvt-add-info', function () {
			var s = tour.scenes[cur]; if (!s || !viewer) { return; }
			var t = window.prompt(L.infoAsk, ''); if (!t) { return; }
			var c = center(); s.spots.push({ kind: 'info', yaw: c.yaw, pitch: c.pitch, text: t, to: '' });
			sync(); preview(true);
		});
		$ed.on('input', '.wbwvt-ed-spot-text', function () { tour.scenes[cur].spots[+$(this).closest('li').data('i')].text = this.value; sync(); });
		$ed.on('change', '.wbwvt-ed-spot-text', function () { preview(true); });
		$ed.on('click', '.wbwvt-ed-spot-del', function () { tour.scenes[cur].spots.splice(+$(this).closest('li').data('i'), 1); sync(); preview(true); });

		sync(); rooms(); mode();
	});
})(jQuery);
