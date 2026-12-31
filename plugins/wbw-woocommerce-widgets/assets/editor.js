/* WBW WooCommerce Widgets: the searched choice in the Elementor editor */
(function ($) {
	'use strict';
	var D = window.wbwewEditor, names = {};
	function ask(kind, data) {
		return $.post(D.ajax, $.extend({ action: 'wbwew_find', _ajax_nonce: D.nonce, kind: kind }, data)).then(function (r) {
			var l = r && r.success ? r.data : [];
			l.forEach(function (x) { names[kind + x.id] = x.text; });
			return l;
		});
	}
	$(window).on('elementor:init', function () {
		var Base = elementor.modules.controls.Select2;
		elementor.addControlView('wbwew_find', Base.extend({
			kind: function () { return this.model.get('kind'); },
			getSelect2DefaultOptions: function () {
				var kind = this.kind();
				return $.extend(Base.prototype.getSelect2DefaultOptions.apply(this, arguments), {
					placeholder: D.hint,
					minimumInputLength: 0,
					ajax: { delay: 250, transport: function (p, ok, no) { return ask(kind, { q: (p.data && p.data.term) || '' }).then(ok, no); }, processResults: function (l) { return { results: l }; } }
				});
			},
			/* Choices keep the order in which they were made: a list sorted by number would change it. */
			applySavedValue: function () {
				var s = this.ui.select, v = this.getControlValue(), first = !s.data('select2');
				if (Array.isArray(v)) {
					v.forEach(function (id) { s.append(s.children().filter(function () { return this.value === String(id); })); });
				}
				Base.prototype.applySavedValue.apply(this, arguments);
				if (first && this.model.get('multiple')) {
					s.on('select2:select', function (e) { s.append(s.children().filter(function () { return this.value === String(e.params.data.id); })); s.trigger('change'); });
				}
			},
			onBeforeRender: function () {
				var self = this, kind = this.kind(), v = this.getControlValue(), have = {}, miss = [];
				(Array.isArray(v) ? v : v ? [v] : []).forEach(function (id) {
					have[id] = names[kind + id] || '#' + id;
					if (!names[kind + id]) { miss.push(id); }
				});
				this.model.set('options', have, { silent: true });
				if (miss.length && !this.asked) {
					this.asked = true;
					ask(kind, { ids: miss }).then(function () { if (!self.isDestroyed) { self.render(); } });
				}
			}
		}));
	});
})(jQuery);
