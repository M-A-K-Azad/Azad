/*!
 * WBW Smart Cart – front-end
 * - Finds every product (shop, categories, blocks, Elementor, related, single, cross-sells …)
 * - Hides any other qty / add-to-cart / buy-now controls
 * - Renders its own control inside a Shadow DOM so theme CSS can't restyle or hide it
 * - Keeps re-enforcing visibility if other scripts/CSS try to hide it
 */
(function () {
	'use strict';

	var C = window.WBWSC || {};
	var I = C.i18n || {};
	var L = C.labels || {};
	var root = document.documentElement;
	var TAG = 'wbwsc-box';

	// Unsupported browser → give the original buttons back.
	if (!window.fetch || !window.Promise || !window.MutationObserver || !Element.prototype.attachShadow || !window.URLSearchParams) {
		root.classList.remove('wbwsc-js');
		return;
	}

	/* ====================================================================
	 * Shadow DOM styles
	 * ==================================================================== */
	var CSS = [
		':host{display:block!important;visibility:visible!important;opacity:1!important;width:100%;max-width:100%;margin:10px 0 0;padding:0;font-family:inherit;font-size:14px;line-height:1.2;text-align:left;text-transform:none;letter-spacing:normal;color:var(--wbwsc-text,#1d2147);clear:both}',
		'*,*::before,*::after{box-sizing:border-box}',
		'button,input,a{font:inherit;color:inherit;margin:0;text-transform:none;letter-spacing:inherit}',
		'.root{container-type:inline-size;width:100%}',
		'.box{display:flex;flex-direction:column;gap:10px;width:100%}',

		/* Quantity stepper */
		'.qty{position:relative;display:flex;align-items:center;justify-content:space-between;gap:4px;height:46px;padding:4px;background:var(--wbwsc-qbg,#fff);border:2px solid var(--wbwsc-qbd,rgba(0,184,169,.28));border-radius:calc(var(--wbwsc-r,14px) + 4px);transition:border-color .2s,box-shadow .2s}',
		'.qty:focus-within{border-color:var(--wbwsc-pb,#00b8a9);box-shadow:0 0 0 4px rgba(var(--wbwsc-pb-rgb,0,184,169),.16)}',
		'.qty.hide{display:none}',
		'.q{position:relative;overflow:hidden;flex:none;display:grid;place-items:center;width:36px;height:36px;padding:0;border:0;border-radius:calc(var(--wbwsc-r,14px) - 2px);cursor:pointer;color:#fff;box-shadow:0 6px 12px -6px rgba(0,0,0,.35);transition:transform .15s,box-shadow .2s,opacity .2s}',
		'.q.minus{color:var(--wbwsc-mi,#fff);background:linear-gradient(135deg,var(--wbwsc-mb,#00b8a9),var(--wbwsc-mb2,#00968a));box-shadow:0 6px 12px -6px rgba(var(--wbwsc-mb-rgb,0,184,169),.9)}',
		'.q.plus{color:var(--wbwsc-pi,#fff);background:linear-gradient(135deg,var(--wbwsc-pb,#00b8a9),var(--wbwsc-pb2,#00968a));box-shadow:0 6px 12px -6px rgba(var(--wbwsc-pb-rgb,0,184,169),.9)}',
		'.q:hover:not(:disabled){transform:scale(1.08)}',
		'.q:active:not(:disabled){transform:scale(.9)}',
		'.q:disabled{opacity:.3;cursor:not-allowed;box-shadow:none}',
		'.q:focus-visible,.btn:focus-visible{outline:3px solid rgba(var(--wbwsc-c1-rgb,47,107,255),.5);outline-offset:2px}',
		'.q .ico{width:16px;height:16px}',
		'.num{flex:1;min-width:0;height:100%;padding:0;border:0;background:transparent;outline:0;text-align:center;font-weight:800;font-size:18px;color:var(--wbwsc-qn,var(--wbwsc-text,#1d2147));-moz-appearance:textfield;appearance:textfield}',
		'.num.up{animation:wbwsc-up .28s cubic-bezier(.2,.9,.3,1.2)}',
		'.num.down{animation:wbwsc-down .28s cubic-bezier(.2,.9,.3,1.2)}',

		/* Buttons */
		'.actions{display:grid;grid-template-columns:1fr 1fr;gap:8px}',
		'.actions.one{grid-template-columns:1fr}',
		'.btn{position:relative;overflow:hidden;display:flex;align-items:center;justify-content:center;gap:8px;min-height:46px;padding:0 14px;border:0;border-radius:var(--wbwsc-r,14px);cursor:pointer;font-weight:700;font-size:14px;color:#fff;text-decoration:none;white-space:nowrap;background-size:220% 100%;background-position:0 0;transition:background-position .6s ease,transform .18s,box-shadow .25s,filter .2s}',
		'.btn::after{content:"";position:absolute;inset:0;background:linear-gradient(110deg,transparent 30%,rgba(255,255,255,.5) 50%,transparent 70%);transform:translateX(-130%);pointer-events:none}',
		'.btn:hover:not(:disabled)::after{transform:translateX(130%);transition:transform .75s ease}',
		'.btn:hover:not(:disabled){background-position:100% 0;transform:translateY(-2px)}',
		'.btn:active:not(:disabled){transform:translateY(0) scale(.97)}',
		'.add{color:var(--wbwsc-ct,#fff);background-image:linear-gradient(100deg,var(--wbwsc-c1,#2f6bff),var(--wbwsc-c2,#7a3cf0),var(--wbwsc-c1,#2f6bff));box-shadow:0 12px 22px -12px rgba(var(--wbwsc-c1-rgb,47,107,255),.95)}',
		'.buy{color:var(--wbwsc-bt,#fff);background-image:linear-gradient(100deg,var(--wbwsc-b1,#ff9500),var(--wbwsc-b2,#ff3d71),var(--wbwsc-b1,#ff9500));box-shadow:0 12px 22px -12px rgba(var(--wbwsc-b1-rgb,255,149,0),.95)}',
		'.ic{display:grid;place-items:center;flex:none}',
		'.ico{width:18px;height:18px;flex:none;display:block}',
		'.add:hover .ico-cart{animation:wbwsc-wig .6s}',
		'.buy .ico-bolt{animation:wbwsc-zap 2.6s ease-in-out infinite}',
		'.lbl{overflow:hidden;text-overflow:ellipsis}',

		/* States */
		'.btn.loading{pointer-events:none}',
		'.btn.loading .ic,.btn.loading .lbl{opacity:0}',
		'.btn.loading::before{content:"";position:absolute;left:50%;top:50%;width:20px;height:20px;margin:-10px 0 0 -10px;border-radius:50%;border:3px solid rgba(255,255,255,.4);border-top-color:#fff;animation:wbwsc-spin .7s linear infinite}',
		'.btn.done{background-image:none;background-color:var(--wbwsc-ok,#12b76a);box-shadow:0 12px 22px -12px rgba(var(--wbwsc-ok-rgb,18,183,106),.95);animation:wbwsc-pop .45s cubic-bezier(.2,.9,.3,1.3)}',
		'.btn.done .ico{animation:wbwsc-pop .5s cubic-bezier(.2,.9,.3,1.5)}',
		'.tick{stroke-dasharray:30;stroke-dashoffset:30;animation:wbwsc-draw .45s .05s ease forwards}',
		'.btn.off,.btn:disabled.off{background:#e7e9f2;color:#7b809a;box-shadow:none;cursor:not-allowed}',
		'.btn.off::after{display:none}',
		'.rip{position:absolute;border-radius:50%;background:rgba(255,255,255,.55);transform:scale(0);animation:wbwsc-rip .6s ease-out forwards;pointer-events:none}',

		/* Message line */
		'.msg{display:none;align-items:center;flex-wrap:wrap;gap:6px;font-size:12.5px;font-weight:600;line-height:1.35}',
		'.msg.show{display:flex;animation:wbwsc-fade .3s ease}',
		'.msg.ok{color:var(--wbwsc-ok,#12b76a)}',
		'.msg.err{color:#d92d4a}',
		'.msg a{color:var(--wbwsc-c1,#2f6bff);font-weight:800;text-decoration:underline}',
		'.shake{animation:wbwsc-shake .4s}',

		/* Single product page */
		'.single{flex-direction:row;flex-wrap:wrap;align-items:center;gap:12px}',
		'.single .qty{width:168px;height:54px;flex:none}',
		'.single .q{width:42px;height:42px}',
		'.single .actions{flex:1 1 260px}',
		'.single .btn{min-height:54px;font-size:15px}',
		'.single .msg{flex:1 1 100%}',

		/* Narrow product cards */
		'@container (max-width:250px){.actions{grid-template-columns:1fr}.btn{min-height:44px}}',
		'@container (max-width:170px){.btn{font-size:13px;padding:0 8px}.qty{height:42px}.q{width:32px;height:32px}.num{font-size:16px}}',

		/* Keyframes */
		'@keyframes wbwsc-up{0%{transform:translateY(10px) scale(.8);opacity:.1}100%{transform:none;opacity:1}}',
		'@keyframes wbwsc-down{0%{transform:translateY(-10px) scale(.8);opacity:.1}100%{transform:none;opacity:1}}',
		'@keyframes wbwsc-spin{to{transform:rotate(360deg)}}',
		'@keyframes wbwsc-pop{0%{transform:scale(.85)}60%{transform:scale(1.07)}100%{transform:scale(1)}}',
		'@keyframes wbwsc-draw{to{stroke-dashoffset:0}}',
		'@keyframes wbwsc-wig{0%,100%{transform:rotate(0)}25%{transform:rotate(-14deg)}75%{transform:rotate(12deg)}}',
		'@keyframes wbwsc-zap{0%,70%,100%{transform:scale(1);filter:none}80%{transform:scale(1.25) rotate(-8deg);filter:drop-shadow(0 0 4px rgba(255,255,255,.9))}90%{transform:scale(1)}}',
		'@keyframes wbwsc-rip{to{transform:scale(1);opacity:0}}',
		'@keyframes wbwsc-fade{from{opacity:0;transform:translateY(-3px)}to{opacity:1;transform:none}}',
		'@keyframes wbwsc-shake{0%,100%{transform:translateX(0)}20%{transform:translateX(-6px)}40%{transform:translateX(6px)}60%{transform:translateX(-4px)}80%{transform:translateX(4px)}}',
		'@media (prefers-reduced-motion:reduce){*,*::before,*::after{animation:none!important;transition:none!important}.tick{stroke-dashoffset:0}}'
	].join('\n');

	var sheet = null;
	try {
		sheet = new CSSStyleSheet();
		sheet.replaceSync(CSS);
	} catch (e) {
		sheet = null;
	}

	/* ====================================================================
	 * Icons
	 * ==================================================================== */
	function svg(cls, inner, fill) {
		return '<svg class="ico ' + cls + '" viewBox="0 0 24 24" aria-hidden="true" focusable="false" ' +
			(fill ? 'fill="currentColor" stroke="currentColor" stroke-width="1.5"' : 'fill="none" stroke="currentColor" stroke-width="2.4"') +
			' stroke-linecap="round" stroke-linejoin="round">' + inner + '</svg>';
	}
	var ICON = {
		cart: svg('ico-cart', '<circle cx="9" cy="20" r="1.4"/><circle cx="18" cy="20" r="1.4"/><path d="M2 3h3l2.4 12.2a2 2 0 0 0 2 1.6h8.2a2 2 0 0 0 2-1.5L21.5 8H6"/>'),
		bolt: svg('ico-bolt', '<polygon points="13 2 4 14 11 14 10 22 20 9 13 9 13 2"/>', true),
		plus: svg('ico-plus', '<path d="M12 5v14M5 12h14"/>'),
		minus: svg('ico-minus', '<path d="M5 12h14"/>'),
		check: svg('ico-check', '<path class="tick" d="M5 12.5l4.5 4.5L19 7.5"/>'),
		list: svg('ico-list', '<path d="M4 6h16M4 12h16M4 18h10"/>'),
		link: svg('ico-link', '<path d="M7 17L17 7M8 7h9v9"/>')
	};

	/* ====================================================================
	 * Selectors
	 * ==================================================================== */
	var ANCHOR_SEL = [
		'a.add_to_cart_button', 'a.ajax_add_to_cart', 'a[href*="add-to-cart="]',
		'button.single_add_to_cart_button', '.single_add_to_cart_button',
		'form.cart button[name="add-to-cart"]', 'form.cart [type="submit"]',
		'.wp-block-woocommerce-product-button a', '.wp-block-woocommerce-product-button button',
		'.wc-block-components-product-button a', '.wc-block-components-product-button button',
		'.wc-block-grid__product-add-to-cart a', '.wc-block-grid__product-add-to-cart button'
	].join(',');

	var CARD_SEL = 'li.product, .wc-block-grid__product, .wc-block-product, .wp-block-post.product, article.product, .products .product, .product-grid-item, .product-item, .elementor-widget-woocommerce-products .elementor-grid-item, .type-product';

	var SKIP_ZONE = '.woocommerce-mini-cart, .widget_shopping_cart, .wc-block-mini-cart, .wc-block-cart, .wc-block-checkout, .woocommerce-cart-form, form.checkout, .elementor-menu-cart__container, .wbwsc-ignore';

	// Wrappers around a button that are safe to hide as a whole.
	var HIDE_ROOT = '.wp-block-woocommerce-product-button, .wc-block-components-product-button, .wc-block-grid__product-add-to-cart';

	var HIDE_SEL = [
		'.quantity', '.wc-block-components-quantity-selector', '.wp-block-woocommerce-add-to-cart-with-options-quantity-selector',
		'.quantity-wrapper', '.qty-wrapper', '.qty-box', '.qty-container', '.quantity-box', '.quantity-nav', '.quantity-controls',
		'.quantity-button', '.qty-controls', '.qty-btn', '.qty_button', '.qtyplus', '.qtyminus', '.qty-plus', '.qty-minus',
		'.quantity-plus', '.quantity-minus', '.ui-spinner',
		'input.qty', 'input[name="quantity"]',
		'button.plus', 'button.minus', 'span.plus', 'span.minus', 'a.plus', 'a.minus', 'input.plus', 'input.minus',
		'a.add_to_cart_button', 'a.ajax_add_to_cart', 'a.added_to_cart', 'button.single_add_to_cart_button', '.single_add_to_cart_button',
		'form.cart button[name="add-to-cart"]',
		HIDE_ROOT,
		'a[class*="buy-now"]', 'a[class*="buy_now"]', 'a[class*="buynow"]', 'a[class*="quick-buy"]', 'a[class*="direct-checkout"]',
		'button[class*="buy-now"]', 'button[class*="buy_now"]', 'button[class*="buynow"]', 'button[class*="quick-buy"]', 'button[class*="direct-checkout"]',
		'input[class*="buy-now"]', 'input[class*="buy_now"]', 'input[class*="buynow"]',
		'.buy-now-wrapper', '.buy_now_wrapper', '.buynow-wrapper', '.wc-buy-now', '.wc-buy-now-btn'
	].join(',');

	var TEXT_RE = /(buy\s*(it\s*)?now|add\s*to\s*(the\s*)?(cart|basket)|select\s*options?|choose\s*options?|read\s*more|order\s*now|quick\s*buy|কার্টে\s*যোগ|কিনুন|অর্ডার\s*করুন)/i;
	var BTNISH_RE = /(^|[\s_-])(btn|button|cart|buy|add)/i;

	/* ====================================================================
	 * State
	 * ==================================================================== */
	var boxes = [];
	var hidden = new Set();
	var stopped = false;
	var observer = null;
	var fullTimer = 0;
	var lightTimer = 0;

	/* ====================================================================
	 * Helpers
	 * ==================================================================== */
	function num(v, d) {
		var n = parseFloat(v);
		return isNaN(n) ? d : n;
	}
	function decimals(step) {
		var s = String(step);
		return s.indexOf('.') > -1 ? s.split('.')[1].length : 0;
	}
	function setImp(el, prop, val) {
		var s = el.style;
		if (s.getPropertyValue(prop) !== val || s.getPropertyPriority(prop) !== 'important') {
			s.setProperty(prop, val, 'important');
		}
	}
	function fmt(tpl, n) {
		return String(tpl || '').replace('%s', n);
	}
	function inIgnored(el) {
		var z = null;
		try {
			z = el.closest(SKIP_ZONE + (C.ignore ? ',' + C.ignore : ''));
		} catch (e) {
			z = el.closest(SKIP_ZONE);
		}
		return z;
	}

	/* ====================================================================
	 * Hiding engine
	 * ==================================================================== */
	function safe(el) {
		if (!el || el === document.body || el === root) return false;
		if (el.tagName && el.tagName.toLowerCase() === TAG) return false;
		if (el.matches('li.product,.product,form.cart,.summary,.type-product,main,article,section,body,html,ul.products')) return false;
		if (el.querySelector(TAG + ',select,h1,h2,h3,.price,.woocommerce-loop-product__title,input[name="variation_id"],table.variations,.wp-post-image,.attachment-woocommerce_thumbnail')) return false;
		return true;
	}

	function enforceHidden(el) {
		if (el.getAttribute('data-wbwsc-hidden') !== '1') el.setAttribute('data-wbwsc-hidden', '1');
		setImp(el, 'display', 'none');
	}

	function hide(el) {
		if (!hidden.has(el)) hidden.add(el);
		enforceHidden(el);
	}

	function sweep(scope) {
		if (!scope || !scope.querySelectorAll) return;
		var i, n, list;

		list = scope.querySelectorAll(HIDE_SEL);
		for (i = 0; i < list.length; i++) {
			n = list[i];
			if (n.hasAttribute('data-wbwsc-hidden') && hidden.has(n)) continue;
			if (inIgnored(n)) continue;
			if (safe(n)) hide(n);
		}

		list = scope.querySelectorAll('a,button,input[type="submit"],input[type="button"],[role="button"]');
		for (i = 0; i < list.length; i++) {
			n = list[i];
			if (hidden.has(n) || n.closest('[data-wbwsc-hidden]')) continue;
			var tag = n.tagName.toLowerCase();
			var cls = typeof n.className === 'string' ? n.className : '';
			if (!(tag === 'button' || tag === 'input' || BTNISH_RE.test(cls))) continue;
			var label = (tag === 'input' ? n.value : n.textContent) || n.getAttribute('aria-label') || n.getAttribute('title') || '';
			label = label.replace(/\s+/g, ' ').trim();
			if (!label || label.length > 40 || !TEXT_RE.test(label)) continue;
			if (inIgnored(n)) continue;
			if (safe(n)) hide(n);
		}
	}

	function forceVisible(b) {
		var h = b.host;
		if (!h.isConnected) return;

		// never live inside something we hid
		var hid = h.parentElement && h.parentElement.closest('[data-wbwsc-hidden]');
		if (hid && hid.parentNode) hid.parentNode.insertBefore(h, hid);

		setImp(h, 'display', 'block');
		setImp(h, 'visibility', 'visible');
		setImp(h, 'opacity', '1');
		setImp(h, 'position', 'relative');
		setImp(h, 'height', 'auto');
		setImp(h, 'min-height', '0');
		setImp(h, 'max-height', 'none');
		setImp(h, 'overflow', 'visible');
		setImp(h, 'transform', 'none');
		setImp(h, 'clip-path', 'none');
		setImp(h, 'pointer-events', 'auto');
		setImp(h, 'width', '100%');

		// ancestors (inside the product card / form) that CSS or scripts hid
		var p = h.parentElement, depth = 0;
		while (p && p !== b.container && depth++ < 8) {
			var cs = window.getComputedStyle(p);
			if (cs.display === 'none') setImp(p, 'display', 'block');
			if (cs.visibility === 'hidden') setImp(p, 'visibility', 'visible');
			if (cs.opacity === '0') setImp(p, 'opacity', '1');
			if (cs.pointerEvents === 'none') setImp(p, 'pointer-events', 'auto');
			if (cs.maxHeight === '0px') setImp(p, 'max-height', 'none');
			if (cs.height === '0px' && cs.overflow !== 'visible') setImp(p, 'overflow', 'visible');
			p = p.parentElement;
		}
	}

	/* ====================================================================
	 * Product facts (batched)
	 * ==================================================================== */
	var cache = {}, waiting = {}, queue = [], flushTimer = 0;

	function getInfo(id) {
		if (cache[id] !== undefined) return Promise.resolve(cache[id]);
		return new Promise(function (resolve) {
			(waiting[id] = waiting[id] || []).push(resolve);
			if (queue.indexOf(id) < 0) queue.push(id);
			if (!flushTimer) flushTimer = setTimeout(flush, 25);
		});
	}

	function settle(ids, data) {
		ids.forEach(function (id) {
			var v = data ? (data[id] || null) : undefined;
			if (data) cache[id] = v;
			(waiting[id] || []).forEach(function (r) { r(v); });
			delete waiting[id];
		});
	}

	function flush() {
		flushTimer = 0;
		var ids = queue.splice(0, 80);
		if (queue.length) flushTimer = setTimeout(flush, 25);
		if (!ids.length) return;

		var body = new URLSearchParams();
		body.set('action', 'wbwsc_products');
		ids.forEach(function (id) { body.append('ids[]', id); });

		fetch(C.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
			body: body.toString()
		}).then(function (r) { return r.json(); }).then(function (j) {
			if (!j || !j.success) throw new Error('bad response');
			settle(ids, j.data || {});
		}).catch(function () {
			settle(ids, null);
			failSafe();
		});
	}

	// If we cannot talk to the server, never leave the shop without buttons.
	function failSafe() {
		if (stopped) return;
		stopped = true;
		if (observer) observer.disconnect();
		root.classList.remove('wbwsc-js');
		hidden.forEach(function (el) {
			el.removeAttribute('data-wbwsc-hidden');
			el.style.removeProperty('display');
		});
		hidden.clear();
		boxes.forEach(function (b) { if (b.host.parentNode) b.host.parentNode.removeChild(b.host); });
		boxes = [];
	}

	/* ====================================================================
	 * Cart actions
	 * ==================================================================== */
	function ajaxAdd(id, qty) {
		var tpl = (window.wc_add_to_cart_params && window.wc_add_to_cart_params.wc_ajax_url) || C.wcAjax || '';
		var url = tpl ? tpl.replace('%%endpoint%%', 'add_to_cart') : (C.ajaxUrl + '?action=woocommerce_add_to_cart');
		var body = new URLSearchParams();
		body.set('product_id', id);
		body.set('quantity', qty);
		return fetch(url, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
			body: body.toString()
		}).then(function (r) { return r.json(); });
	}

	function announceAdded(res) {
		var $ = window.jQuery;
		if ($) {
			var dummy = $(document.createElement('a')); // keeps Woo from injecting its "View cart" link into our UI
			$(document.body).trigger('added_to_cart', [res && res.fragments, res && res.cart_hash, dummy]);
			$(document.body).trigger('wc_fragment_refresh');
		}
		try {
			document.body.dispatchEvent(new CustomEvent('wc-blocks_added_to_cart', { bubbles: true }));
		} catch (e) { /* ignore */ }
	}

	function buyUrl(id, qty) {
		var base = C.homeUrl || '/';
		return base + (base.indexOf('?') > -1 ? '&' : '?') + 'add-to-cart=' + encodeURIComponent(id) + '&quantity=' + encodeURIComponent(qty) + '&wbwsc_buy_now=1';
	}

	/* ====================================================================
	 * Box
	 * ==================================================================== */
	function adopt(sr) {
		if (sheet) {
			sr.adoptedStyleSheets = [sheet];
		} else {
			var st = document.createElement('style');
			st.textContent = CSS;
			sr.appendChild(st);
		}
	}

	function btnHtml(kind, icon, label) {
		return '<button type="button" class="btn ' + kind + '"><span class="ic">' + icon + '</span><span class="lbl"></span></button>';
	}

	function createBox(ctx) {
		var info = ctx.info;
		var single = !!ctx.form;
		var type = info.type;
		var host = document.createElement(TAG);
		host.setAttribute('data-wbwsc', '1');
		var sr = host.attachShadow({ mode: 'open' });
		adopt(sr);

		var b = { host: host, container: ctx.container, scope: ctx.scope, form: ctx.form, anchor: ctx.anchor, single: single };

		/* ---------- decide which UI ---------- */
		var mode;
		if (!info.in_stock) mode = 'off';
		else if (type === 'external') mode = 'external';
		else if (!single && type !== 'simple' && type !== 'variation') mode = 'select';
		else if (!single && !info.purchasable) mode = 'select';
		else mode = 'full';

		/* ---------- simple link / status modes ---------- */
		if (mode !== 'full') {
			var inner = '';
			if (mode === 'off') {
				inner = '<button type="button" class="btn off" disabled><span class="lbl"></span></button>';
			} else if (mode === 'external') {
				inner = '<a class="btn buy" target="_blank" rel="noopener"><span class="ic">' + ICON.link + '</span><span class="lbl"></span></a>';
			} else {
				inner = '<a class="btn add"><span class="ic">' + ICON.list + '</span><span class="lbl"></span></a>';
			}
			sr.innerHTML += '<div class="root"><div class="box' + (single ? ' single' : '') + '"><div class="actions one">' + inner + '</div></div></div>';
			var el = sr.querySelector('.btn');
			var lbl = sr.querySelector('.lbl');
			if (mode === 'off') {
				lbl.textContent = I.oos || 'Out of stock';
			} else if (mode === 'external') {
				lbl.textContent = I.external || 'Buy product';
				var href = info.ext || (ctx.form && ctx.form.getAttribute('action')) || ctx.anchor.getAttribute('href') || info.url;
				el.setAttribute('href', href);
			} else {
				lbl.textContent = info.type === 'variable' ? (L.select || 'Select options') : (L.view || 'View product');
				el.setAttribute('href', info.url);
			}
			ripple(sr);
			return b;
		}

		/* ---------- full UI ---------- */
		var showBuy = !!C.showBuy;
		sr.innerHTML += '<div class="root"><div class="box' + (single ? ' single' : '') + '">' +
			'<div class="qty" role="group"><button type="button" class="q minus">' + ICON.minus + '</button>' +
			'<input class="num" type="text" inputmode="decimal" autocomplete="off" value="1">' +
			'<button type="button" class="q plus">' + ICON.plus + '</button></div>' +
			'<div class="actions' + (showBuy ? '' : ' one') + '">' +
			btnHtml('add', ICON.cart) + (showBuy ? btnHtml('buy', ICON.bolt) : '') +
			'</div><div class="msg" role="status" aria-live="polite"></div></div></div>';

		var qtyBox = sr.querySelector('.qty');
		var minus = sr.querySelector('.minus');
		var plus = sr.querySelector('.plus');
		var input = sr.querySelector('.num');
		var addBtn = sr.querySelector('.btn.add');
		var buyBtn = sr.querySelector('.btn.buy');
		var msgEl = sr.querySelector('.msg');
		var boxEl = sr.querySelector('.box');

		sr.querySelector('.qty').setAttribute('aria-label', I.qty || 'Quantity');
		minus.setAttribute('aria-label', I.dec || 'Decrease quantity');
		plus.setAttribute('aria-label', I.inc || 'Increase quantity');
		input.setAttribute('aria-label', I.qty || 'Quantity');
		addBtn.querySelector('.lbl').textContent = L.cart || 'Add to cart';
		if (buyBtn) buyBtn.querySelector('.lbl').textContent = L.buy || 'Buy now';

		var realQty = single ? ctx.form.querySelector('input.qty, input[name="quantity"]') : null;
		var lim = { min: 1, max: -1, step: 1 };
		var qty = 1;
		var busy = false;
		var msgTimer = 0;

		function readLimits() {
			var mn = info.min > 0 ? info.min : 1;
			var mx = info.max;
			var st = info.step > 0 ? info.step : 1;
			if (realQty) {
				var a = num(realQty.getAttribute('min'), NaN);
				if (!isNaN(a) && a > 0) mn = a;
				var m = realQty.getAttribute('max');
				mx = (m === null || m === '') ? -1 : num(m, -1);
				var s = num(realQty.getAttribute('step'), NaN);
				if (!isNaN(s) && s > 0) st = s;
			}
			if (info.single) mx = 1;
			lim.min = mn; lim.max = mx; lim.step = st;
			qtyBox.classList.toggle('hide', lim.max > 0 && lim.max <= lim.min);
		}

		function clamp(v) {
			if (isNaN(v)) v = lim.min;
			var d = decimals(lim.step);
			if (lim.step > 0) v = lim.min + Math.round((v - lim.min) / lim.step) * lim.step;
			v = parseFloat(v.toFixed(d));
			if (v < lim.min) v = lim.min;
			if (lim.max > 0 && v > lim.max) v = lim.max;
			return v;
		}

		function show(dir) {
			input.value = qty;
			minus.disabled = qty <= lim.min;
			plus.disabled = lim.max > 0 && qty >= lim.max;
			if (dir) {
				input.classList.remove('up', 'down');
				void input.offsetWidth;
				input.classList.add(dir);
			}
			if (realQty && String(realQty.value) !== String(qty)) {
				realQty.value = qty;
				realQty.dispatchEvent(new Event('change', { bubbles: true }));
			}
		}

		function say(text, kind, html) {
			clearTimeout(msgTimer);
			if (html) msgEl.innerHTML = text; else msgEl.textContent = text;
			msgEl.className = 'msg show ' + (kind || '');
			if (kind === 'err') {
				boxEl.classList.remove('shake');
				void boxEl.offsetWidth;
				boxEl.classList.add('shake');
				msgTimer = setTimeout(clearMsg, 4500);
			}
		}
		function clearMsg() {
			msgEl.className = 'msg';
		}

		function setQty(v, dir) {
			qty = clamp(v);
			show(dir);
		}

		function setState(btn, state) {
			var ic = btn.querySelector('.ic'), lb = btn.querySelector('.lbl');
			if (!btn.__orig) btn.__orig = { ic: ic.innerHTML, lb: lb.textContent };
			btn.classList.remove('loading', 'done');
			if (state === 'loading') {
				btn.classList.add('loading');
			} else if (state === 'done') {
				btn.classList.add('done');
				ic.innerHTML = ICON.check;
				lb.textContent = L.added || 'Added';
			} else {
				ic.innerHTML = btn.__orig.ic;
				lb.textContent = btn.__orig.lb;
			}
		}

		function reset() {
			busy = false;
			setState(addBtn, '');
			if (buyBtn) setState(buyBtn, '');
		}

		/* ---------- events: quantity ---------- */
		minus.addEventListener('click', function () {
			if (qty - lim.step < lim.min - 1e-9) { say(fmt(I.min, lim.min), 'err'); return; }
			clearMsg();
			setQty(qty - lim.step, 'down');
		});
		plus.addEventListener('click', function () {
			if (lim.max > 0 && qty + lim.step > lim.max + 1e-9) { say(fmt(I.max, lim.max), 'err'); return; }
			clearMsg();
			setQty(qty + lim.step, 'up');
		});
		input.addEventListener('input', function () {
			var cleaned = input.value.replace(/[^0-9.]/g, '');
			if (cleaned !== input.value) input.value = cleaned;
		});
		input.addEventListener('change', function () {
			var before = qty;
			var want = num(input.value, lim.min);
			if (lim.max > 0 && want > lim.max) say(fmt(I.max, lim.max), 'err');
			else if (want < lim.min) say(fmt(I.min, lim.min), 'err');
			setQty(want, want > before ? 'up' : (want < before ? 'down' : ''));
		});
		input.addEventListener('keydown', function (e) {
			if (e.key === 'Enter') {
				e.preventDefault();
				input.dispatchEvent(new Event('change'));
				addBtn.click();
			} else if (e.key === 'ArrowUp') {
				e.preventDefault(); plus.click();
			} else if (e.key === 'ArrowDown') {
				e.preventDefault(); minus.click();
			}
		});
		input.addEventListener('focus', function () { input.select(); });

		/* ---------- events: Add to cart / Buy now ---------- */
		function singleSubmit(buy) {
			var f = ctx.form;
			var variable = f.classList.contains('variations_form');
			if (variable) {
				var v = f.querySelector('input[name="variation_id"]');
				if (!v || !parseInt(v.value, 10)) {
					say(I.select_option || 'Please choose the product options first.', 'err');
					var t = f.querySelector('table.variations, .variations');
					if (t && t.scrollIntoView) t.scrollIntoView({ behavior: 'smooth', block: 'center' });
					return false;
				}
			}
			var real = f.querySelector('button.single_add_to_cart_button, .single_add_to_cart_button, button[name="add-to-cart"], button[type="submit"], input[type="submit"]');
			if (real && /(^|\s)(disabled|wc-variation-is-unavailable)(\s|$)/.test(real.className || '')) {
				say(I.unavailable || 'Sorry, this combination is not available.', 'err');
				return false;
			}
			if (realQty) {
				realQty.value = qty;
				realQty.dispatchEvent(new Event('change', { bubbles: true }));
			}
			var flag = f.querySelector('input[name="wbwsc_buy_now"]');
			if (buy) {
				if (!flag) {
					flag = document.createElement('input');
					flag.type = 'hidden'; flag.name = 'wbwsc_buy_now';
					f.appendChild(flag);
				}
				flag.value = '1';
				if (!f.querySelector('input[name="add-to-cart"]')) {
					var h = document.createElement('input');
					h.type = 'hidden'; h.name = 'add-to-cart'; h.value = ctx.id;
					f.appendChild(h);
				}
				HTMLFormElement.prototype.submit.call(f);
			} else {
				if (flag) flag.parentNode.removeChild(flag);
				if (real) real.click();
				else if (f.requestSubmit) f.requestSubmit();
				else HTMLFormElement.prototype.submit.call(f);
			}
			return true;
		}

		addBtn.addEventListener('click', function () {
			if (busy) return;
			clearMsg();

			if (single) {
				busy = true;
				setState(addBtn, 'loading');
				if (!singleSubmit(false)) { reset(); return; }
				var $ = window.jQuery, finished = false;
				var done = function () {
					if (finished) return; finished = true;
					setState(addBtn, 'done');
					say((I.added_msg || 'Added to your cart.') + ' <a href="' + C.cartUrl + '">' + (I.view_cart || 'View cart') + '</a>', 'ok', true);
					setTimeout(reset, 2200);
				};
				if ($) $(document.body).one('added_to_cart', done);
				setTimeout(function () { if (!finished) { finished = true; if ($) $(document.body).off('added_to_cart', done); reset(); } }, 3500);
				return;
			}

			busy = true;
			setState(addBtn, 'loading');
			ajaxAdd(ctx.id, qty).then(function (res) {
				if (res && res.error) {
					setState(addBtn, '');
					busy = false;
					if (res.product_url) { window.location.href = res.product_url; return; }
					say(I.error || 'Could not add this item.', 'err');
					return;
				}
				announceAdded(res);
				setState(addBtn, 'done');
				say((I.added_msg || 'Added to your cart.') + ' <a href="' + C.cartUrl + '">' + (I.view_cart || 'View cart') + '</a>', 'ok', true);
				setTimeout(reset, 2200);
			}).catch(function () {
				reset();
				say(I.error || 'Could not add this item.', 'err');
			});
		});

		if (buyBtn) {
			buyBtn.addEventListener('click', function () {
				if (busy) return;
				clearMsg();
				busy = true;
				setState(buyBtn, 'loading');
				if (single) {
					if (!singleSubmit(true)) reset();
					else setTimeout(reset, 6000);
					return;
				}
				window.location.href = buyUrl(ctx.id, qty);
				setTimeout(reset, 6000);
			});
		}

		/* ---------- variable products on the single page ---------- */
		if (single) {
			var $j = window.jQuery;
			var relimit = function () {
				setTimeout(function () { readLimits(); setQty(qty); }, 0);
			};
			if ($j) {
				$j(ctx.form).on('found_variation show_variation hide_variation reset_data', relimit);
			}
			if (realQty && 'MutationObserver' in window) {
				new MutationObserver(function () { readLimits(); setQty(qty); }).observe(realQty, { attributes: true, attributeFilter: ['min', 'max', 'step'] });
			}
			if (realQty) qty = num(realQty.value, 1);
		}

		readLimits();
		setQty(qty);
		ripple(sr);
		return b;
	}

	function ripple(sr) {
		sr.addEventListener('pointerdown', function (e) {
			var t = e.target.closest ? e.target.closest('.btn,.q') : null;
			if (!t || t.disabled || t.classList.contains('off')) return;
			var r = t.getBoundingClientRect();
			var d = Math.max(r.width, r.height) * 1.6;
			var s = document.createElement('span');
			s.className = 'rip';
			s.style.cssText = 'width:' + d + 'px;height:' + d + 'px;left:' + (e.clientX - r.left - d / 2) + 'px;top:' + (e.clientY - r.top - d / 2) + 'px';
			t.appendChild(s);
			setTimeout(function () { if (s.parentNode) s.parentNode.removeChild(s); }, 650);
		});
	}

	/* ====================================================================
	 * Discovery
	 * ==================================================================== */
	function getId(el, form) {
		var v = el.getAttribute('data-product_id') || el.getAttribute('data-product-id');
		if (v && +v > 0) return +v;

		var m = (el.getAttribute('href') || '').match(/[?&]add-to-cart=(\d+)/);
		if (m) return +m[1];

		if (el.name === 'add-to-cart' && el.value && +el.value > 0) return +el.value;

		if (form) {
			var i = form.querySelector('[name="add-to-cart"]');
			if (i && i.value && +i.value > 0) return +i.value;
			v = form.getAttribute('data-product_id');
			if (v && +v > 0) return +v;
			var pi = form.querySelector('input[name="product_id"]');
			if (pi && +pi.value > 0) return +pi.value;
		}

		var c = el.closest('[data-product-id],[data-product_id]');
		if (c) {
			v = c.getAttribute('data-product-id') || c.getAttribute('data-product_id');
			if (v && +v > 0) return +v;
		}

		c = el.closest(CARD_SEL);
		if (c) {
			m = (c.className || '').toString().match(/(?:^|\s)post-(\d+)(?:\s|$)/);
			if (m) return +m[1];
		}

		if (form && document.body.className) {
			m = document.body.className.match(/(?:^|\s)postid-(\d+)(?:\s|$)/);
			if (m) return +m[1];
		}
		return 0;
	}

	function place(b) {
		var h = b.host;
		if (b.single) {
			b.form.appendChild(h);
			return;
		}
		var up = b.anchor;
		if (!up || !up.isConnected || !b.container.contains(up)) {
			b.container.appendChild(h);
			return;
		}
		while (up.parentElement && up.parentElement !== b.container && up.parentElement.matches(HIDE_ROOT)) {
			up = up.parentElement;
		}
		if (up.parentNode) up.parentNode.insertBefore(h, up);
		else b.container.appendChild(h);
	}

	function mount(anchor) {
		if (stopped || anchor.closest(TAG)) return;

		var form = anchor.closest('form.cart');
		if (form && form.classList.contains('grouped_form')) return;

		var skipZone = inIgnored(anchor);
		if (skipZone) { skipZone.setAttribute('data-wbwsc-fail', '1'); return; }

		var container, scope;
		if (form) {
			container = form;
			scope = form.parentElement || form;
		} else {
			container = anchor.closest(CARD_SEL);
			if (!container) return;
			if (container.querySelector('form.cart')) {
				// product wrapper of a single page (or card with its own form) – not ours
				return;
			}
			scope = container;
		}

		if (container.__wbwsc && container.__wbwsc.host.isConnected) return;
		container.__wbwsc = null;
		if (container.__wbwscP) return;

		var id = getId(anchor, form);
		if (!id) { container.setAttribute('data-wbwsc-fail', '1'); return; }

		container.__wbwscP = true;
		getInfo(id).then(function (info) {
			container.__wbwscP = false;
			if (stopped) return;
			if (!info) { container.setAttribute('data-wbwsc-fail', '1'); return; }
			if (!container.isConnected) return;
			var b = createBox({ id: id, info: info, form: form, container: container, scope: scope, anchor: anchor });
			container.__wbwsc = b;
			boxes.push(b);
			place(b);
			if (C.hideOthers) sweep(scope);
			forceVisible(b);
		});
	}

	/* ====================================================================
	 * Passes
	 * ==================================================================== */
	function fullPass() {
		fullTimer = 0;
		if (stopped) return;

		var list = document.querySelectorAll(ANCHOR_SEL);
		for (var i = 0; i < list.length; i++) mount(list[i]);

		boxes = boxes.filter(function (b) { return b.container.isConnected && b.host.isConnected; });

		for (var k = 0; k < boxes.length; k++) {
			if (C.hideOthers) sweep(boxes[k].scope);
			forceVisible(boxes[k]);
		}
		lightPass();
	}

	function lightPass() {
		lightTimer = 0;
		if (stopped) return;
		hidden.forEach(function (el) {
			if (!el.isConnected) { hidden.delete(el); return; }
			enforceHidden(el);
		});
		boxes.forEach(forceVisible);
	}

	function scheduleFull() {
		if (fullTimer || stopped) return;
		fullTimer = setTimeout(fullPass, 60);
	}
	function scheduleLight() {
		if (lightTimer || fullTimer || stopped) return;
		lightTimer = setTimeout(lightPass, 150);
	}

	function onMutations(list) {
		var added = false;
		for (var i = 0; i < list.length; i++) {
			if (list[i].type === 'childList' && list[i].addedNodes.length) { added = true; break; }
		}
		if (added) scheduleFull(); else scheduleLight();
	}

	function init() {
		fullPass();
		observer = new MutationObserver(onMutations);
		observer.observe(document.documentElement, {
			childList: true, subtree: true,
			attributes: true, attributeFilter: ['style', 'class', 'hidden']
		});
		window.__wbwscOk = true;

		// Also re-scan after typical late events (filters, infinite scroll, quick view …)
		var $ = window.jQuery;
		if ($) {
			$(document).on('ajaxComplete updated_wc_div wc_fragments_refreshed yith-wcan-ajax-filtered', scheduleFull);
		}
		window.addEventListener('load', scheduleFull);
		window.addEventListener('pageshow', scheduleFull);
	}

	window.WBWSC_REFRESH = scheduleFull;

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
