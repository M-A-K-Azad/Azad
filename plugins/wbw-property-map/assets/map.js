/* WBW Property Map – Leaflet map with price markers, list view, search this area and near me. */
(function () {
	'use strict';
	var G = window.WBWMAP;
	if (!G || !window.L) { return; }
	var L = window.L;
	L.Icon.Default.imagePath = G.img;

	function esc(s) {
		return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; });
	}
	function safeUrl(u) { return /^https?:\/\//i.test(u || '') ? u : '#'; }

	function card(p, cls) {
		var facts = [];
		if (p.beds) { facts.push(esc(p.beds) + ' ' + esc(G.i18n.beds)); }
		if (p.baths) { facts.push(esc(p.baths) + ' ' + esc(G.i18n.baths)); }
		if (p.size) { facts.push(esc(p.size)); }
		return '<article class="' + cls + '" data-id="' + Number(p.id) + '">' +
			'<a class="wbwmap-card-img" href="' + esc(safeUrl(p.u)) + '" tabindex="-1">' + (p.img ? '<img src="' + esc(safeUrl(p.img)) + '" alt="" loading="lazy">' : '<span class="wbwmap-card-ph"></span>') + (p.tag ? '<span class="wbwmap-tag">' + esc(p.tag) + '</span>' : '') + '</a>' +
			'<div class="wbwmap-card-b">' + (p.price ? '<div class="wbwmap-card-p">' + esc(p.price) + '</div>' : '') +
			'<h3 class="wbwmap-card-t"><a href="' + esc(safeUrl(p.u)) + '">' + esc(p.t) + '</a></h3>' +
			(p.loc ? '<p class="wbwmap-card-l">' + esc(p.loc) + '</p>' : '') +
			(facts.length ? '<p class="wbwmap-card-f">' + facts.join(' · ') + '</p>' : '') +
			(typeof p.km === 'number' ? '<p class="wbwmap-card-d">' + esc(p.km < 1 ? Math.round(p.km * 1000) + ' m' : p.km.toFixed(1) + ' ' + G.i18n.km) + ' ' + esc(G.i18n.away) + '</p>' : '') +
			'</div></article>';
	}

	function Map(root) {
		this.root = root;
		this.cfg = JSON.parse(root.getAttribute('data-wbwmap') || '{}');
		this.el = root.querySelector('.wbwmap-map');
		this.list = root.querySelector('[data-wbwmap-list]');
		this.count = root.querySelector('.wbwmap-count');
		this.areaBtn = root.querySelector('[data-wbwmap-area]');
		this.markers = {};
		this.near = null;
		this.bounds = null;
		this.req = 0;
		this.init();
	}

	Map.prototype.init = function () {
		var c = this.cfg, self = this;
		var ph = this.el.querySelector('.wbwmap-ph');
		if (ph) { ph.remove(); }
		this.map = L.map(this.el, { scrollWheelZoom: !!c.scroll, zoomControl: true, tap: true }).setView([c.lat, c.lng], c.zoom || 12);
		L.tileLayer(G.tiles.url, { attribution: G.tiles.attr, maxZoom: G.tiles.max || 19, subdomains: 'abcd', detectRetina: false }).addTo(this.map);
		this.layer = c.cluster && L.markerClusterGroup ? L.markerClusterGroup({
			showCoverageOnHover: false, maxClusterRadius: 50, spiderfyOnMaxZoom: true,
			iconCreateFunction: function (cl) { var n = cl.getChildCount(); return L.divIcon({ html: '<span>' + n + '</span>', className: 'wbwmap-cluster' + (n > 50 ? ' is-big' : n > 10 ? ' is-mid' : ''), iconSize: L.point(44, 44) }); }
		}) : L.layerGroup();
		this.layer.addTo(this.map);
		if (!c.scroll) {
			// Scroll zoom only after a click, so the page keeps scrolling.
			this.map.once('focus click', function () { self.map.scrollWheelZoom.enable(); });
		}
		if (c.center) {
			L.marker([c.center.lat, c.center.lng], { icon: L.divIcon({ className: 'wbwmap-home', html: '<span></span>', iconSize: [26, 26] }), zIndexOffset: 1000, title: G.i18n.here, alt: G.i18n.here }).addTo(this.map).bindTooltip(esc(c.center.t || G.i18n.here));
			this.near = [c.center.lat, c.center.lng];
			this.circle = L.circle(this.near, { radius: c.radius * 1000, weight: 1, fillOpacity: 0.06, className: 'wbwmap-circle' }).addTo(this.map);
		}
		this.bind();
		this.load(true);
		if (c.fromUrl) { this.watchUrl(); }
		// The map may start hidden (tabs, accordions): fix its size when it appears.
		if ('ResizeObserver' in window) { new ResizeObserver(function () { self.map.invalidateSize(); }).observe(this.el); }
	};

	Map.prototype.params = function () {
		var c = this.cfg, q = new URLSearchParams();
		Object.keys(c.filters || {}).forEach(function (k) { q.set(k, c.filters[k]); });
		if (c.fromUrl) {
			var u = new URLSearchParams(location.search);
			(c.urlKeys || []).forEach(function (k) { var v = u.get(k); if (v) { q.set(k, v); } });
		}
		if (this.near) {
			q.set('near', this.near[0].toFixed(6) + ',' + this.near[1].toFixed(6));
			q.set('radius', String(this.radius()));
		} else if (this.bounds) {
			q.set('bounds', this.bounds);
		}
		if (c.center) { q.set('exclude', String(c.center.id)); }
		if (c.limit) { q.set('limit', String(c.limit)); }
		return q;
	};

	Map.prototype.radius = function () {
		var s = this.root.querySelector('[data-wbwmap-radius]');
		return s ? Number(s.value) : (this.cfg.radius || 5);
	};

	Map.prototype.load = function (fit) {
		var self = this, id = ++this.req;
		this.root.classList.add('is-loading');
		this.count.textContent = G.i18n.loading;
		fetch(G.rest + (G.rest.indexOf('?') > -1 ? '&' : '?') + this.params().toString(), { credentials: 'same-origin' })
			.then(function (r) { if (!r.ok) { throw new Error(r.status); } return r.json(); })
			.then(function (res) { if (id === self.req) { self.draw(res, fit); } })
			.catch(function () { if (id === self.req) { self.root.classList.remove('is-loading'); self.count.textContent = G.i18n.error; } });
	};

	Map.prototype.icon = function (p) {
		if (this.cfg.marker === 'price' && p.p) {
			return L.divIcon({ className: 'wbwmap-mk' + (p.feat ? ' is-feat' : ''), html: '<span>' + esc(p.p) + '</span>', iconSize: null, iconAnchor: [0, 0] });
		}
		return L.divIcon({ className: 'wbwmap-pin' + (p.feat ? ' is-feat' : ''), html: '<span></span>', iconSize: [28, 36], iconAnchor: [14, 36], popupAnchor: [0, -32] });
	};

	Map.prototype.draw = function (res, fit) {
		var self = this, pts = res.points || [];
		this.root.classList.remove('is-loading');
		this.layer.clearLayers();
		this.markers = {};
		var ll = [];
		pts.forEach(function (p) {
			var m = L.marker([p.lat, p.lng], { icon: self.icon(p), title: p.t, alt: p.t, riseOnHover: true, keyboard: true });
			m.bindPopup(card(p, 'wbwmap-pop'), { maxWidth: 280, minWidth: 240, className: 'wbwmap-popup', autoPanPadding: [30, 30] });
			m.on('click', function () { self.focusItem(p.id, false); });
			m.on('popupopen', function () { self.mark(p.id, true); });
			m.on('popupclose', function () { self.mark(p.id, false); });
			self.layer.addLayer(m);
			self.markers[p.id] = m;
			ll.push([p.lat, p.lng]);
		});
		var n = pts.length;
		var txt = n === 1 ? G.i18n.one : G.i18n.count.replace('%s', n);
		if (this.near && !this.cfg.center) { txt = txt + ' · ' + G.i18n.within + ' ' + this.radius() + ' ' + G.i18n.km; }
		if (res.capped) { txt += ' · ' + G.i18n.capped.replace('%s', res.capped); }
		this.count.textContent = n ? txt : G.i18n.none;
		if (this.list) {
			this.list.innerHTML = n ? pts.map(function (p) { return card(p, 'wbwmap-item'); }).join('') : '<p class="wbwmap-empty">' + esc(G.i18n.none) + '</p>';
		}
		if (fit) {
			if (this.circle) {
				this.map.fitBounds(this.circle.getBounds(), { padding: [20, 20] });
			} else if (ll.length) {
				this.map.fitBounds(ll, { padding: [40, 40], maxZoom: 15 });
			}
		}
		if (this.areaBtn) { this.areaBtn.hidden = true; }
	};

	Map.prototype.mark = function (id, on) {
		var m = this.markers[id];
		if (m && m._icon) { m._icon.classList.toggle('is-active', on); }
		if (this.list) {
			var it = this.list.querySelector('.wbwmap-item[data-id="' + id + '"]');
			if (it) { it.classList.toggle('is-active', on); }
		}
	};

	Map.prototype.focusItem = function (id, open) {
		if (this.list) {
			var it = this.list.querySelector('.wbwmap-item[data-id="' + id + '"]');
			if (it && this.list.offsetParent) { this.list.scrollTo({ top: it.offsetTop - this.list.offsetTop - 10, behavior: 'smooth' }); }
		}
		var m = this.markers[id];
		if (m && open) {
			var self = this;
			if (this.layer.zoomToShowLayer) { this.layer.zoomToShowLayer(m, function () { m.openPopup(); }); } else { m.openPopup(); self.map.panTo(m.getLatLng()); }
		}
	};

	Map.prototype.bind = function () {
		var self = this, root = this.root;
		// "Search this area" appears only after the visitor moves the map themselves.
		var user = function () { self.userMove = true; };
		this.map.on('dragstart', user);
		['wheel', 'dblclick', 'touchmove'].forEach(function (ev) { self.el.addEventListener(ev, user, { passive: true }); });
		this.el.addEventListener('click', function (e) { if (e.target.closest('.leaflet-control-zoom')) { user(); } });
		this.map.on('moveend', function () {
			if (self.userMove && self.areaBtn && !self.cfg.center) { self.areaBtn.hidden = false; }
			self.userMove = false;
		});
		if (this.areaBtn) {
			this.areaBtn.addEventListener('click', function () {
				var b = self.map.getBounds();
				self.bounds = [b.getSouth(), b.getWest(), b.getNorth(), b.getEast()].map(function (x) { return x.toFixed(6); }).join(',');
				self.clearNear();
				self.load(false);
			});
		}
		var near = root.querySelector('[data-wbwmap-near]');
		if (near) {
			near.addEventListener('click', function () {
				if (!navigator.geolocation) { self.count.textContent = G.i18n.noGeo; return; }
				near.disabled = true; self.count.textContent = G.i18n.locating;
				navigator.geolocation.getCurrentPosition(function (pos) {
					near.disabled = false;
					self.near = [pos.coords.latitude, pos.coords.longitude];
					self.bounds = null;
					self.showYou();
					self.load(true);
				}, function () { near.disabled = false; self.count.textContent = G.i18n.noGeo; }, { enableHighAccuracy: false, timeout: 12000, maximumAge: 300000 });
			});
		}
		var rad = root.querySelector('[data-wbwmap-radius]');
		if (rad) { rad.addEventListener('change', function () { if (self.near) { self.showYou(); self.load(true); } }); }
		if (this.list) {
			this.list.addEventListener('mouseover', function (e) { var it = e.target.closest('.wbwmap-item'); if (it) { self.hover(Number(it.getAttribute('data-id'))); } });
			this.list.addEventListener('mouseleave', function () { self.hover(0); });
			this.list.addEventListener('click', function (e) {
				if (e.target.closest('a')) { return; }
				var it = e.target.closest('.wbwmap-item');
				if (it) { self.showTab('map'); self.focusItem(Number(it.getAttribute('data-id')), true); }
			});
		}
		root.querySelectorAll('[data-wbwmap-show]').forEach(function (b) {
			b.addEventListener('click', function () { self.showTab(b.getAttribute('data-wbwmap-show')); });
		});
	};

	Map.prototype.showTab = function (tab) {
		this.root.setAttribute('data-tab', tab);
		this.root.querySelectorAll('[data-wbwmap-show]').forEach(function (b) { b.setAttribute('aria-selected', b.getAttribute('data-wbwmap-show') === tab ? 'true' : 'false'); });
		if (tab === 'map') { var m = this.map; setTimeout(function () { m.invalidateSize(); }, 30); }
	};

	Map.prototype.hover = function (id) {
		var self = this;
		Object.keys(this.markers).forEach(function (k) { var m = self.markers[k]; if (m._icon) { m._icon.classList.toggle('is-hover', Number(k) === id); } });
	};

	Map.prototype.showYou = function () {
		if (this.you) { this.map.removeLayer(this.you); }
		if (this.circle && !this.cfg.center) { this.map.removeLayer(this.circle); }
		this.you = L.marker(this.near, { icon: L.divIcon({ className: 'wbwmap-you', html: '<span></span>', iconSize: [20, 20] }), title: G.i18n.you, alt: G.i18n.you, zIndexOffset: 1000 }).addTo(this.map).bindTooltip(esc(G.i18n.you));
		this.circle = L.circle(this.near, { radius: this.radius() * 1000, weight: 1, fillOpacity: 0.06, className: 'wbwmap-circle' }).addTo(this.map);
	};

	Map.prototype.clearNear = function () {
		if (this.cfg.center) { return; }
		this.near = null;
		if (this.you) { this.map.removeLayer(this.you); this.you = null; }
		if (this.circle) { this.map.removeLayer(this.circle); this.circle = null; }
	};

	// Follow WBW Property Search on the same page: it changes the address when filters change.
	Map.prototype.watchUrl = function () {
		var self = this, last = location.search;
		setInterval(function () {
			if (location.search !== last) { last = location.search; self.bounds = null; self.clearNear(); self.load(true); }
		}, 700);
	};

	function start() {
		document.querySelectorAll('[data-wbwmap]').forEach(function (el) {
			if (el.__wbwmap) { return; }
			el.__wbwmap = new Map(el);
		});
	}
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', start); } else { start(); }
})();
