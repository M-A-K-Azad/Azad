/* "WBW Tire and Wheel Comparison Calculator" block: the settings page holds the defaults, the block can override four of them. */
(function (blocks, el, comp, editor, i18n) {
	'use strict';
	var h = el.createElement, __ = i18n.__, D = 'wbw-tire-wheel-comparison';
	blocks.registerBlockType('wbw/tire-wheel-comparison', {
		title: __('WBW Tire and Wheel Comparison Calculator', D),
		description: __('Compare two tire and wheel sizes: diameter, speedometer and ground clearance.', D),
		icon: 'car',
		category: 'widgets',
		keywords: ['tire', 'tyre', 'wheel', 'compare'],
		edit: function (p) {
			var set = function (key) { return function (v) { var a = {}; a[key] = v; p.setAttributes(a); }; };
			return h('div', editor.useBlockProps(),
				h(editor.InspectorControls, null, h(comp.PanelBody, { title: __('Calculator', D) },
					h(comp.TextControl, { label: __('Title', D), help: __('Leave empty to use your settings. Type none to hide it.', D), value: p.attributes.title, onChange: set('title') }),
					h(comp.TextControl, { label: __('Original size', D), help: __('For example 225/45R17.', D), value: p.attributes.original, onChange: set('original') }),
					h(comp.TextControl, { label: __('New size', D), value: p.attributes.new, onChange: set('new') }),
					h(comp.SelectControl, { label: __('Show results in', D), value: p.attributes.unit, onChange: set('unit'), options: [
						{ value: '', label: __('Use your settings', D) }, { value: 'mm', label: __('Millimeters', D) }, { value: 'in', label: __('Inches', D) }
					] })
				)),
				h(comp.Placeholder, {
					icon: 'car',
					label: __('WBW Tire and Wheel Comparison Calculator', D),
					instructions: __('The calculator appears here on your page. Set the starting sizes in Settings → Tire and Wheel Comparison, or change it for this page in the block sidebar.', D)
				})
			);
		},
		save: function () { return null; }
	});
})(window.wp.blocks, window.wp.element, window.wp.components, window.wp.blockEditor, window.wp.i18n);
