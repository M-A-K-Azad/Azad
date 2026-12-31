/* "WBW EV Charging Cost Calculator" block: the settings page holds the defaults, the block can override five of them. */
(function (blocks, el, comp, editor, i18n) {
	'use strict';
	var h = el.createElement, __ = i18n.__, D = 'wbw-ev-charging-calculator';
	blocks.registerBlockType('wbw/ev-charging-calculator', {
		title: __('WBW EV Charging Cost Calculator', D),
		description: __('Charging cost and time, energy needed, and the cost per 100 km or 100 miles.', D),
		icon: 'car',
		category: 'widgets',
		keywords: ['ev', 'electric', 'charging'],
		edit: function (p) {
			var field = function (key, label, help) {
				return h(comp.TextControl, { key: key, label: label, help: help, value: p.attributes[key], onChange: function (v) { var a = {}; a[key] = v; p.setAttributes(a); } });
			};
			return h('div', editor.useBlockProps(),
				h(editor.InspectorControls, null, h(comp.PanelBody, { title: __('Calculator', D) },
					field('title', __('Title', D), __('Leave empty to use your settings. Type none to hide it.', D)),
					field('battery', __('Battery size (kWh)', D), __('Numbers only, for example 60.', D)),
					field('from', __('Battery now (%)', D)),
					field('to', __('Charge to (%)', D)),
					field('price', __('Price per kWh', D), __('Leave empty to use the charger from your settings.', D))
				)),
				h(comp.Placeholder, {
					icon: 'car',
					label: __('WBW EV Charging Cost Calculator', D),
					instructions: __('The calculator appears here on your page. Set the starting values in Settings → EV Charging Cost Calculator, or change them for this page in the block sidebar.', D)
				})
			);
		},
		save: function () { return null; }
	});
})(window.wp.blocks, window.wp.element, window.wp.components, window.wp.blockEditor, window.wp.i18n);
