/* WBW Contact Buttons block. */
(function (wp) {
	var el = wp.element.createElement, __ = wp.i18n.__, C = wp.components, IC = wp.blockEditor.InspectorControls, SSR = wp.serverSideRender;
	wp.blocks.registerBlockType('wbw/contact-buttons', {
		title: __('WBW Contact Buttons', 'wbw-contact-buttons'),
		description: __('WhatsApp, Call, Email and "Call me back" buttons inside a page.', 'wbw-contact-buttons'),
		icon: 'phone', category: 'widgets', keywords: ['whatsapp', 'call', 'contact', 'wbw'],
		edit: function (p) {
			var a = p.attributes;
			return el('div', {},
				el(IC, {}, el(C.PanelBody, { title: __('Buttons', 'wbw-contact-buttons') },
					el(C.TextControl, { label: __('Only these (comma list, empty = all)', 'wbw-contact-buttons'), help: 'whatsapp, call, sms, email, messenger, telegram, callback', value: a.channels, onChange: function (v) { p.setAttributes({ channels: v }); } }),
					el(C.SelectControl, { label: __('Look', 'wbw-contact-buttons'), value: a.style, options: [{ label: __('Buttons with text', 'wbw-contact-buttons'), value: 'buttons' }, { label: __('Round icons', 'wbw-contact-buttons'), value: 'icons' }], onChange: function (v) { p.setAttributes({ style: v }); } }),
					el(C.TextControl, { type: 'number', label: __('Property ID (uses its agent)', 'wbw-contact-buttons'), value: a.property || '', onChange: function (v) { p.setAttributes({ property: parseInt(v, 10) || 0 }); } })
				)),
				el(C.Disabled, {}, el(SSR, { block: 'wbw/contact-buttons', attributes: a }))
			);
		},
		save: function () { return null; }
	});
})(window.wp);
