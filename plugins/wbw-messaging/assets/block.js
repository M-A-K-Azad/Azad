/* WBW Messages and WBW Message Button blocks. */
(function (wp) {
	var el = wp.element.createElement, __ = wp.i18n.__, C = wp.components, IC = wp.blockEditor.InspectorControls, SSR = wp.serverSideRender;
	wp.blocks.registerBlockType('wbw/messages', {
		title: __('WBW Messages', 'wbw-messaging'),
		description: __('The inbox: conversations between home seekers and agents or owners.', 'wbw-messaging'),
		icon: 'format-chat', category: 'widgets', keywords: ['inbox', 'chat', 'messages', 'wbw'],
		edit: function () {
			return el('div', { style: { padding: '28px', border: '1.5px dashed #cbd5e1', borderRadius: '16px', textAlign: 'center' } },
				el('strong', {}, __('WBW Messages', 'wbw-messaging')),
				el('p', { style: { margin: '6px 0 0', color: '#64748b' } }, __('Logged-in visitors see their conversations here.', 'wbw-messaging')));
		},
		save: function () { return null; }
	});
	wp.blocks.registerBlockType('wbw/message-button', {
		title: __('WBW Message Button', 'wbw-messaging'),
		description: __('"Message the agent" for one property. On a property page no ID is needed.', 'wbw-messaging'),
		icon: 'format-chat', category: 'widgets', keywords: ['contact', 'agent', 'message', 'wbw'],
		edit: function (p) {
			return el('div', {},
				el(IC, {}, el(C.PanelBody, { title: __('Button', 'wbw-messaging') },
					el(C.TextControl, { type: 'number', label: __('Property ID (empty = this property)', 'wbw-messaging'), value: p.attributes.property || '', onChange: function (v) { p.setAttributes({ property: parseInt(v, 10) || 0 }); } }),
					el(C.TextControl, { label: __('Button text', 'wbw-messaging'), value: p.attributes.label, onChange: function (v) { p.setAttributes({ label: v }); } })
				)),
				el(C.Disabled, {}, el(SSR, { block: 'wbw/message-button', attributes: p.attributes, EmptyResponsePlaceholder: function () { return el('p', {}, __('The button shows on property pages.', 'wbw-messaging')); } }))
			);
		},
		save: function () { return null; }
	});
})(window.wp);
