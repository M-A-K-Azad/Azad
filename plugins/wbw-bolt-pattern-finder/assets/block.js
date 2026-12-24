/* "WBW Bolt Pattern Finder" block: the settings page holds the defaults, the block can override them. */
(function (blocks, el, comp, editor, i18n) {
	'use strict';
	var h = el.createElement, __ = i18n.__, D = 'wbw-bolt-pattern-finder';
	blocks.registerBlockType('wbw/bolt-pattern-finder', {
		title: __('WBW Bolt Pattern Finder', D),
		description: __('Explain and look up wheel bolt patterns such as 5x114.3, with a drawing.', D),
		icon: 'car',
		category: 'widgets',
		keywords: ['wheel', 'bolt pattern', 'lug', 'pcd'],
		edit: function (p) {
			var set = function (key) { return function (v) { var a = {}; a[key] = v; p.setAttributes(a); }; };
			return h('div', editor.useBlockProps(),
				h(editor.InspectorControls, null, h(comp.PanelBody, { title: __('Finder', D) },
					h(comp.TextControl, { label: __('Title', D), help: __('Leave empty to use your settings. Type none to hide it.', D), value: p.attributes.title, onChange: set('title') }),
					h(comp.TextControl, { label: __('Starting bolt pattern', D), help: __('For example 5x114.3', D), value: p.attributes.pattern, onChange: set('pattern') }),
					h(comp.SelectControl, { label: __('Unit', D), value: p.attributes.unit, onChange: set('unit'), options: [
						{ value: '', label: __('Use your settings', D) }, { value: 'mm', label: __('Millimeters', D) }, { value: 'in', label: __('Inches', D) }
					] })
				)),
				h(comp.Placeholder, {
					icon: 'car',
					label: __('WBW Bolt Pattern Finder', D),
					instructions: __('The finder appears here on your page. Set the starting pattern and your reference list in Settings → Bolt Pattern Finder.', D)
				})
			);
		},
		save: function () { return null; }
	});
})(window.wp.blocks, window.wp.element, window.wp.components, window.wp.blockEditor, window.wp.i18n);
