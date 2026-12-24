/* WBW Property Alerts blocks. */
(function (wp) {
	var el = wp.element.createElement, __ = wp.i18n.__, C = wp.components, IC = wp.blockEditor.InspectorControls, SSR = wp.serverSideRender;
	wp.blocks.registerBlockType('wbw/save-search', {
		title: __('WBW Save Search Button', 'wbw-property-alerts'), icon: 'bell', category: 'widgets',
		description: __('A "Save this search" button. Put it on the page with your property search.', 'wbw-property-alerts'),
		keywords: ['alert', 'save', 'search', 'wbw'],
		edit: function (p) {
			return el('div', {},
				el(IC, {}, el(C.PanelBody, { title: __('Button', 'wbw-property-alerts') }, el(C.TextControl, { label: __('Text (empty = from settings)', 'wbw-property-alerts'), value: p.attributes.label, onChange: function (v) { p.setAttributes({ label: v }); } }))),
				el(C.Disabled, {}, el(SSR, { block: 'wbw/save-search', attributes: p.attributes })));
		},
		save: function () { return null; }
	});
	wp.blocks.registerBlockType('wbw/property-alerts', {
		title: __('WBW My Property Alerts', 'wbw-property-alerts'), icon: 'email-alt', category: 'widgets',
		description: __('Where visitors see, pause and delete their property alerts.', 'wbw-property-alerts'),
		keywords: ['alert', 'email', 'saved search', 'wbw'],
		edit: function () { return el('div', { style: { padding: '24px', border: '1px dashed #94a3b8', borderRadius: '12px', textAlign: 'center' } }, el('strong', {}, __('My Property Alerts', 'wbw-property-alerts')), el('p', { style: { margin: '6px 0 0' } }, __('Visitors see and manage their saved searches here.', 'wbw-property-alerts'))); },
		save: function () { return null; }
	});
})(window.wp);
