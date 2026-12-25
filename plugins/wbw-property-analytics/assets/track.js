/* WBW Property Analytics – counts views, card impressions and button clicks. No cookies. */
(function () {
	'use strict';
	var C = window.wbwanCfg;
	if (!C || !C.url) { return; }
	var on = {}; (C.events || []).forEach(function (e) { on[e] = 1; });
	var LS = 'wbwan_consent';

	function consented() {
		if (C.dnt && (navigator.doNotTrack === '1' || window.doNotTrack === '1' || navigator.globalPrivacyControl === true)) { return false; }
		if (C.consent === 'js') { try { return localStorage.getItem(LS) === '1'; } catch (e) { return false; } }
		if (C.consent === 'cookie' && C.cookie) {
			var m = document.cookie.match(new RegExp('(?:^|; )' + C.cookie.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + '=([^;]*)'));
			if (!m) { return false; }
			var v = decodeURIComponent(m[1]);
			return !C.cookieV || v.toLowerCase().indexOf(C.cookieV.toLowerCase()) !== -1;
		}
		return true;
	}

	var queue = [], timer = null, sentCards = {};
	function flush() {
		timer = null;
		if (!queue.length) { return; }
		var body = JSON.stringify({ e: queue.splice(0, 40) });
		var ok = false;
		if (navigator.sendBeacon) {
			try { ok = navigator.sendBeacon(C.url, new Blob([body], { type: 'application/json' })); } catch (e) { ok = false; }
		}
		if (!ok && window.fetch) {
			fetch(C.url, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: body, keepalive: true, credentials: 'same-origin' }).catch(function () {});
		}
		if (queue.length) { flush(); }
	}
	function track(t, p, s) {
		if (!on[t] || !consented()) { return; }
		queue.push({ t: t, p: parseInt(p, 10) || 0, s: s || '' });
		if (!timer) { timer = setTimeout(flush, 1500); }
	}
	window.wbwAnalyticsTrack = track;
	window.wbwAnalyticsConsent = function (yes) {
		try { localStorage.setItem(LS, yes === false ? '0' : '1'); } catch (e) {}
		if (yes !== false) { start(); }
	};
	document.addEventListener('visibilitychange', function () { if (document.visibilityState === 'hidden') { flush(); } });
	window.addEventListener('pagehide', flush);

	/* Property ID for an element: the closest card/data-id, or the page's property. */
	function pidFor(el) {
		var x = el.closest('[data-wbwan-id]');
		if (x) { return x.getAttribute('data-wbwan-id'); }
		x = el.closest('[data-wbwfav],[data-wbwcmp]');
		if (x) { return x.getAttribute('data-wbwfav') || x.getAttribute('data-wbwcmp'); }
		x = el.closest('article[data-id],[data-property-id]');
		if (x) { return x.getAttribute('data-id') || x.getAttribute('data-property-id'); }
		return C.pid || 0;
	}

	var started = false;
	function start() {
		if (started || !consented()) { return; }
		started = true;
		if (C.pid) { track('view', C.pid); }
		// Impressions: a property card at least half on screen for one second.
		if ('IntersectionObserver' in window && on.impression) {
			var timers = new WeakMap();
			var io = new IntersectionObserver(function (entries) {
				entries.forEach(function (en) {
					var el = en.target, id = el.getAttribute('data-id');
					if (en.isIntersecting) {
						timers.set(el, setTimeout(function () {
							if (!sentCards[id]) { sentCards[id] = 1; track('impression', id); }
							io.unobserve(el);
						}, 1000));
					} else if (timers.get(el)) { clearTimeout(timers.get(el)); }
				});
			}, { threshold: 0.5 });
			var scan = function () {
				document.querySelectorAll('article[data-id]').forEach(function (el) {
					if (el.__wbwan || String(el.getAttribute('data-id')) === String(C.pid)) { return; }
					el.__wbwan = 1; io.observe(el);
				});
			};
			scan();
			if ('MutationObserver' in window) {
				var mt = null;
				new MutationObserver(function () { clearTimeout(mt); mt = setTimeout(scan, 300); }).observe(document.body, { childList: true, subtree: true });
			}
		}
	}

	document.addEventListener('click', function (e) {
		var el = e.target.closest('a,button,[data-wbwan]');
		if (!el) { return; }
		var own = el.getAttribute('data-wbwan');
		if (own) { track(own, pidFor(el), 'custom'); return; }
		if (el.matches('[data-wbwfav]')) {
			// Count only saving, not un-saving (the button is pressed after the click).
			if (!el.classList.contains('is-saved') && el.getAttribute('aria-pressed') !== 'true') { track('favorite', pidFor(el)); }
			return;
		}
		if (el.matches('[data-wbwcmp]')) { track('compare', pidFor(el)); return; }
		var href = (el.getAttribute('href') || '').toLowerCase();
		var onProperty = C.pid || el.closest('article[data-id],[data-wbwan-id],[data-property-id]');
		if (!href || !onProperty) { return; }
		var src = el.closest('[class*="wbwcb"]') ? 'contact-buttons' : '';
		if (href.indexOf('tel:') === 0) { track('phone', pidFor(el), src); }
		else if (href.indexOf('wa.me') !== -1 || href.indexOf('whatsapp') !== -1) { track('whatsapp', pidFor(el), src); }
		else if (href.indexOf('mailto:') === 0) { track('email', pidFor(el), src); }
	}, true);

	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', start); } else { start(); }
})();
