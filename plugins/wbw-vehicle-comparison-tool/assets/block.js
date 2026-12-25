/* The vehicle comparison block. */
(function (blocks, el, comp, editor, i18n) {
	'use strict';
	var B = window.WBWVC_BLOCK || { vehicles: [] }, h = el.createElement, __ = i18n.__, D = 'wbw-vehicle-comparison-tool';

	blocks.registerBlockType('wbw/vehicle-comparison', {
		title: __('WBW Vehicle Comparison', D),
		description: __('Visitors choose two to four vehicles and compare them side by side.', D),
		icon: 'columns',
		category: 'widgets',
		keywords: ['car', 'vehicle', 'compare', 'specs'],
		edit: function (p) {
			var ids = (p.attributes.ids.match(/\d+/g) || []).slice(0, 4);
			var set = function (key) { return function (v) { var a = {}; a[key] = v || ''; p.setAttributes(a); }; };
			var pick = function (key, label, options, help) { return h(comp.SelectControl, { label: label, help: help, value: p.attributes[key], options: options, onChange: set(key) }); };
			var slots = ids.concat(ids.length < 4 ? [''] : []).map(function (id, i) {
				return h(comp.ComboboxControl, {
					key: i + '-' + id,
					/* translators: %d: number from 1 to 4 */
					label: i18n.sprintf(__('Vehicle %d', D), i + 1),
					value: id,
					options: B.vehicles.filter(function (v) { return v.value === id || ids.indexOf(v.value) < 0; }),
					onChange: function (v) {
						var next = ids.slice();
						if (v) { next[i] = v; } else { next.splice(i, 1); }
						p.setAttributes({ ids: next.join(',') });
					}
				});
			});
			return h('div', editor.useBlockProps(),
				h(editor.InspectorControls, null, h(comp.PanelBody, { title: __('Comparison', D) },
					h(comp.TextControl, { label: __('Title', D), help: __('Type none to hide it.', D), value: p.attributes.title, onChange: set('title') }),
					pick('picker', __('Visitors choose vehicles', D), [{ value: '', label: __('Yes', D) }, { value: 'no', label: __('No, only show the vehicles chosen here', D) }]),
					pick('max', __('Highest number of vehicles', D), [{ value: '', label: __('Use your settings', D) }, { value: '2', label: '2' }, { value: '3', label: '3' }, { value: '4', label: '4' }])
				)),
				h(comp.Placeholder, { icon: 'columns', label: __('WBW Vehicle Comparison', D), instructions: B.vehicles.length ? __('Choose the vehicles that are shown first. Leave this empty to let visitors start with their own.', D) : __('Add and publish vehicles first.', D) },
					B.vehicles.length ? h('div', { style: { width: '100%', maxWidth: 420, display: 'grid', gap: 12 } }, slots) : null
				)
			);
		},
		save: function () { return null; }
	});
})(window.wp.blocks, window.wp.element, window.wp.components, window.wp.blockEditor, window.wp.i18n);
