/* "WBW Fuel vs EV Savings Calculator" block: the settings page holds the defaults, the block can override five of them. */
(function (blocks, el, comp, editor, i18n) {
	'use strict';
	var h = el.createElement, __ = i18n.__, D = 'wbw-fuel-vs-ev-savings';
	blocks.registerBlockType('wbw/fuel-vs-ev-savings', {
		title: __('WBW Fuel vs EV Savings Calculator', D),
		description: __('Compare a petrol or diesel car with an EV: yearly costs, savings and the break-even point.', D),
		icon: 'car',
		category: 'widgets',
		keywords: ['ev', 'electric', 'petrol'],
		edit: function (p) {
			var field = function (key, label, help) {
				return h(comp.TextControl, { key: key, label: label, help: help, value: p.attributes[key], onChange: function (v) { var a = {}; a[key] = v; p.setAttributes(a); } });
			};
			return h('div', editor.useBlockProps(),
				h(editor.InspectorControls, null, h(comp.PanelBody, { title: __('Calculator', D) },
					field('title', __('Title', D), __('Leave empty to use your settings. Type none to hide it.', D)),
					field('distance', __('Distance per year', D), __('Numbers only, in the units from your settings.', D)),
					field('economy', __('Fuel economy', D)),
					field('consumption', __('EV energy use', D)),
					field('price_difference', __('EV price minus fuel car price', D), __('Below zero when the EV costs less.', D))
				)),
				h(comp.Placeholder, {
					icon: 'car',
					label: __('WBW Fuel vs EV Savings Calculator', D),
					instructions: __('The calculator appears here on your page. Set the starting values in Settings → Fuel vs EV Savings Calculator, or change them for this page in the block sidebar.', D)
				})
			);
		},
		save: function () { return null; }
	});
})(window.wp.blocks, window.wp.element, window.wp.components, window.wp.blockEditor, window.wp.i18n);
