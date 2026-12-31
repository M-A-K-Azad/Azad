/* "WBW Fuel Cost Calculator" block: the settings page holds the defaults, the block can override four of them. */
(function (blocks, el, comp, editor, i18n) {
	'use strict';
	var h = el.createElement, __ = i18n.__, D = 'wbw-fuel-cost-calculator';
	blocks.registerBlockType('wbw/fuel-cost-calculator', {
		title: __('WBW Fuel Cost Calculator', D),
		description: __('Daily, weekly, monthly and yearly fuel use and cost, and the cost per km or mile.', D),
		icon: 'car',
		category: 'widgets',
		keywords: ['fuel', 'mileage', 'mpg'],
		edit: function (p) {
			var field = function (key, label, help) {
				return h(comp.TextControl, { key: key, label: label, help: help, value: p.attributes[key], onChange: function (v) { var a = {}; a[key] = v; p.setAttributes(a); } });
			};
			return h('div', editor.useBlockProps(),
				h(editor.InspectorControls, null, h(comp.PanelBody, { title: __('Calculator', D) },
					field('title', __('Title', D), __('Leave empty to use your settings. Type none to hide it.', D)),
					field('distance', __('Driving distance', D), __('Numbers only. The unit and period come from your settings.', D)),
					field('economy', __('Fuel economy', D), __('In the unit from your settings, for example 15.', D)),
					field('price', __('Fuel price', D), __('In the unit from your settings, for example 1.2.', D))
				)),
				h(comp.Placeholder, {
					icon: 'car',
					label: __('WBW Fuel Cost Calculator', D),
					instructions: __('The calculator appears here on your page. Set the starting values in Settings → Fuel Cost Calculator, or change them for this page in the block sidebar.', D)
				})
			);
		},
		save: function () { return null; }
	});
})(window.wp.blocks, window.wp.element, window.wp.components, window.wp.blockEditor, window.wp.i18n);
