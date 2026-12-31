/* WBW Inquiry Form block. */
(function (wp) {
	var el = wp.element.createElement, __ = wp.i18n.__, C = wp.components, IC = wp.blockEditor.InspectorControls, SSR = wp.serverSideRender;
	wp.blocks.registerBlockType('wbw/inquiry-form', {
		title: __('WBW Inquiry Form', 'wbw-inquiry-manager'),
		description: __('Buy, rent or sell inquiry form. Leads go to Properties → Inquiries.', 'wbw-inquiry-manager'),
		icon: 'email-alt', category: 'widgets', keywords: ['inquiry', 'enquiry', 'contact', 'lead', 'wbw'],
		edit: function (p) {
			var a = p.attributes;
			return el('div', {},
				el(IC, {},
					el(C.PanelBody, { title: __('Form', 'wbw-inquiry-manager') },
						el(C.TextControl, { label: __('Heading (empty = from settings)', 'wbw-inquiry-manager'), value: a.title, onChange: function (v) { p.setAttributes({ title: v }); } }),
						el(C.SelectControl, { label: __('Selected choice', 'wbw-inquiry-manager'), value: a.type, options: [
							{ label: __('First one', 'wbw-inquiry-manager'), value: '' }, { label: __('Buy', 'wbw-inquiry-manager'), value: 'buy' },
							{ label: __('Rent', 'wbw-inquiry-manager'), value: 'rent' }, { label: __('Sell / let', 'wbw-inquiry-manager'), value: 'sell' }, { label: __('Other', 'wbw-inquiry-manager'), value: 'other' }
						], onChange: function (v) { p.setAttributes({ type: v }); } }),
						el(C.TextControl, { type: 'number', label: __('About this property (ID, optional)', 'wbw-inquiry-manager'), value: a.property || '', onChange: function (v) { p.setAttributes({ property: parseInt(v, 10) || 0 }); } })
					)
				),
				el(wp.components.Disabled, {}, el(SSR, { block: 'wbw/inquiry-form', attributes: a }))
			);
		},
		save: function () { return null; }
	});
})(window.wp);
