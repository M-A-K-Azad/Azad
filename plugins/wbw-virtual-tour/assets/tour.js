/* WBW Virtual Property Tour – starts the Pannellum 360° viewer, the room list and the doors between rooms. */
(function () {
	'use strict';
	var T = (window.WBWVT && WBWVT.i18n) || {};
	var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	var big = window.matchMedia && window.matchMedia('(pointer: fine) and (min-width: 1024px)').matches;
	var tours = [];

	function $$(s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); }
	function esc(s) { var d = document.createElement('div'); d.textContent = s || ''; return d.innerHTML; }

	function tip(div, a) {
		div.classList.add('wbwvt-spot', a.kind === 'info' ? 'is-info' : 'is-door');
		div.setAttribute('role', 'button');
		div.setAttribute('tabindex', '0');
		div.setAttribute('aria-label', a.text);
		div.innerHTML = '<span class="wbwvt-spot-dot">' + (a.kind === 'info' ? 'i' : '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 19V5M5 12l7-7 7 7"/></svg>') + '</span><span class="wbwvt-spot-tip">' + esc(a.text) + '</span>';
		div.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); div.click(); } });
	}

	function build(t, useLo) {
		var c = t.cfg, scenes = {}, titles = {};
		c.scenes.forEach(function (s) { titles[s.id] = s.title; });
		c.scenes.forEach(function (s) {
			scenes[s.id] = {
				title: s.title, type: 'equirectangular', panorama: (!useLo && big && s.hi) ? s.hi : s.lo,
				yaw: s.yaw, pitch: s.pitch, hfov: s.hfov,
				hotSpots: s.spots.map(function (h) {
					var text = h.t || (h.k === 'door' ? (T.go || 'Go to') + ' ' + (titles[h.to] || '') : '');
					var o = { pitch: h.p, yaw: h.y, cssClass: 'wbwvt-hs', createTooltipFunc: tip, createTooltipArgs: { kind: h.k, text: text } };
					if (h.k === 'door') { o.type = 'scene'; o.sceneId = h.to; } else { o.type = 'info'; }
					return o;
				})
			};
		});
		var first = scenes[c.first] ? c.first : c.scenes[0].id;
		var at = (t.next && scenes[t.next]) ? t.next : first;
		t.el.classList.add('is-started');
		t.viewer = window.pannellum.viewer(t.view, {
			default: {
				firstScene: at, autoLoad: true, sceneFadeDuration: c.fade && !reduce ? 900 : 0,
				autoRotate: reduce ? 0 : -Math.abs(c.rotate), autoRotateInactivityDelay: 5000,
				compass: !!c.compass, showZoomCtrl: !!c.zoom, showFullscreenCtrl: !!c.full, keyboardZoom: true,
				strings: { loadingLabel: T.loading || 'Loading…', genericWebGLError: T.error, bylineLabel: '' }
			},
			scenes: scenes
		});
		t.next = '';
		t.viewer.on('scenechange', function (id) { mark(t, id); });
		t.viewer.on('error', function () {
			if (!useLo && big && c.scenes.some(function (s) { return s.hi; })) {
				t.next = t.viewer.getScene();
				t.viewer.destroy();
				build(t, true);
			}
		});
		mark(t, at);
	}

	function mark(t, id) {
		var s = t.cfg.scenes.filter(function (x) { return x.id === id; })[0];
		if (t.room && s) { t.room.textContent = s.title; }
		$$('.wbwvt-menu button', t.el).forEach(function (b) { var on = b.getAttribute('data-scene') === id; b.classList.toggle('is-active', on); b.setAttribute('aria-pressed', on ? 'true' : 'false'); });
	}

	function start(t) {
		if (t.viewer || !window.pannellum) { return; }
		var cv = t.el.querySelector('.wbwvt-cover');
		if (cv) { cv.parentNode.removeChild(cv); }
		build(t, false);
	}

	function go(t, id) {
		if (!t.viewer) { t.next = id; start(t); return; }
		if (t.viewer.getScene() !== id) { t.viewer.loadScene(id); }
	}

	function setup(el) {
		var cfg;
		try { cfg = JSON.parse(el.getAttribute('data-wbwvt')); } catch (e) { return; }
		var t = { el: el, cfg: cfg, view: el.querySelector('.wbwvt-view'), room: el.querySelector('.wbwvt-room'), viewer: null, next: '' };
		tours.push(t);
		if (!cfg.motion) { el.classList.add('no-motion'); }
		var cv = el.querySelector('.wbwvt-cover');
		if (cv) { cv.addEventListener('click', function () { start(t); }); } else { start(t); }
		$$('.wbwvt-menu button', el).forEach(function (b) { b.addEventListener('click', function () { go(t, b.getAttribute('data-scene')); }); });
	}

	function setupFrame(el) {
		var cv = el.querySelector('.wbwvt-cover'), tpl = el.querySelector('template.wbwvt-frame');
		if (!cv || !tpl) { return; }
		cv.addEventListener('click', function () {
			var stage = cv.parentNode;
			stage.appendChild(tpl.content.cloneNode(true));
			stage.removeChild(cv);
			var f = stage.querySelector('iframe,video');
			if (f) { f.focus(); }
		});
	}

	/** Opens a room of the first tour on the page that has it (used by WBW Property Floor Plans and #tour-room links). */
	function open(id, scroll) {
		for (var i = 0; i < tours.length; i++) {
			if (tours[i].cfg.scenes.some(function (s) { return s.id === id; })) {
				go(tours[i], id);
				if (scroll !== false) { tours[i].el.scrollIntoView({ behavior: reduce ? 'auto' : 'smooth', block: 'center' }); }
				return true;
			}
		}
		return false;
	}
	window.wbwvtOpen = open;
	document.addEventListener('wbwvt:go', function (e) { if (e.detail && e.detail.scene) { open(e.detail.scene); } });

	function fromHash() { var m = /^#tour-([a-z0-9_-]+)$/.exec(location.hash); if (m) { open(m[1]); } }

	function init() {
		$$('.wbwvt-panorama[data-wbwvt]:not(.is-ready)').forEach(function (el) { el.classList.add('is-ready'); setup(el); });
		$$('.wbwvt-embed:not(.is-ready), .wbwvt-video:not(.is-ready)').forEach(function (el) { el.classList.add('is-ready'); setupFrame(el); });
		fromHash();
	}
	window.addEventListener('hashchange', fromHash);
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', init); } else { init(); }
})();
