/* WBW Booking block. */
(function (wp) {
	var el = wp.element.createElement, __ = wp.i18n.__, C = wp.components, IC = wp.blockEditor.InspectorControls, SSR = wp.serverSideRender;
	wp.blocks.registerBlockType('wbw/booking', {
		title: __('WBW Book a Viewing', 'wbw-property-booking'),
		description: __('Day and time picker to book a property viewing.', 'wbw-property-booking'),
		icon: 'calendar-alt', category: 'widgets', keywords: ['booking', 'viewing', 'appointment', 'calendar', 'wbw'],
		edit: function (p) {
			var a = p.attributes;
			return el('div', {},
				el(IC, {},
					el(C.PanelBody, { title: __('Booking', 'wbw-property-booking') },
						el(C.TextControl, { type: 'number', label: __('Property ID (empty on property pages)', 'wbw-property-booking'), value: a.property || '', onChange: function (v) { p.setAttributes({ property: parseInt(v, 10) || 0 }); } }),
						el(C.TextControl, { label: __('Heading (empty = from settings)', 'wbw-property-booking'), value: a.title, onChange: function (v) { p.setAttributes({ title: v }); } })
					)
				),
				el(C.Disabled, {}, el(SSR, { block: 'wbw/booking', attributes: a }))
			);
		},
		save: function () { return null; }
	});
})(window.wp);
