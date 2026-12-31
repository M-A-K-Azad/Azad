/* WBW Property Listings – live preview in settings. */
(function ($) {
	'use strict';
	$(function () {
		var $live = $('#wbwpl-live');
		if (!$live.length) { return; }
		var map = { image: '.wbw-pl-media', badges: '.wbw-pl-badges', purpose: '.wbw-pl-purpose', photos: '.wbw-pl-photos', price: '.wbw-pl-price', title: '.wbw-pl-title', location: '.wbw-pl-loc', facts: '.wbw-pl-facts', type: '', code: '', excerpt: '.wbw-pl-excerpt', agent: '.wbw-pl-agent', whatsapp: '.wbw-pl-wa', call: '[data-wbw-track=call]', share: '.wbw-pl-share', quickview: '.wbw-pl-qv', details: '.wbw-pl-btn' };
		var shadows = { none: 'none', soft: '0 10px 30px -18px rgba(15,42,61,.35)', strong: '0 18px 40px -16px rgba(15,42,61,.45)' };
		var accentDefault = getComputedStyle($live[0]).getPropertyValue('--wbw-pl-accent');
		function els() {
			$('.wbwpl-el').each(function () {
				var sel = map[$(this).data('el')];
				if (sel) { $live.find(sel).toggle(this.checked); }
			});
		}
		function val(k) { return $('[data-var="' + k + '"]').val(); }
		function vars() {
			var s = $live[0].style, accent = val('accent') || accentDefault;
			s.setProperty('--wbw-pl-accent', accent);
			s.setProperty('--wbw-pl-price', val('price_color') || accent);
			s.setProperty('--wbw-pl-btn', val('btn_bg') || accent);
			s.setProperty('--wbw-pl-btn-text', val('btn_text') || '#fff');
			s.setProperty('--wbw-pl-badge', val('badge_bg') || '#f0b429');
			s.setProperty('--wbw-pl-card', val('card_bg') || '#fff');
			s.setProperty('--wbw-pl-text', val('text_color') || '#1f2933');
			s.setProperty('--wbw-pl-radius', val('radius') + 'px');
			s.setProperty('--wbw-pl-title', val('title_size') + 'px');
			s.setProperty('--wbw-pl-ratio', val('ratio'));
			s.setProperty('--wbw-pl-shadow', shadows[val('shadow')]);
			$live.removeClass('wbw-pl-hover-lift wbw-pl-hover-zoom wbw-pl-hover-none').addClass('wbw-pl-hover-' + val('hover'));
		}
		$(document).on('change input wbwre:change', '[data-var], .wbwpl-el', function () {
			var $o = $(this).next('output'); if ($o.length) { $o.text(this.value); }
			els(); vars();
		});
		$('#wbwpl-reset-colors').on('click', function () {
			var def = { accent: '', price_color: '', btn_bg: '', btn_text: '#ffffff', badge_bg: '#f0b429', card_bg: '#ffffff', text_color: '#1f2933' };
			$.each(def, function (k, v) { var $i = $('[data-var="' + k + '"]'); $i.val(v); if ($i.wpColorPicker) { $i.wpColorPicker('color', v || ''); } });
			vars();
		});
		$(document).on('wbwre:tab', function (e, id) { $('[data-preview]').toggle(id !== 'how-to'); });
		if (location.hash === '#how-to') { $('[data-preview]').hide(); }
		els(); vars();
		$live.on('click', 'a,button', function (e) { e.preventDefault(); });
	});
})(jQuery);
