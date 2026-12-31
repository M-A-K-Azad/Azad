/* The two blocks: the vehicle directory and the specifications of one vehicle. */
(function (blocks, el, comp, editor, i18n) {
	'use strict';
	var B = window.WBWVS_BLOCK || { vehicles: [], makes: {}, sorts: {} }, h = el.createElement, __ = i18n.__, D = 'wbw-vehicle-specification-database';

	function tools(p) {
		var set = function (key) { return function (v) { var a = {}; a[key] = v || ''; p.setAttributes(a); }; };
		return {
			set: set,
			text: function (key, label, help) { return h(comp.TextControl, { label: label, help: help, value: p.attributes[key], onChange: set(key) }); },
			pick: function (key, label, options, first) {
				return h(comp.SelectControl, { label: label, value: p.attributes[key], onChange: set(key), options: [{ value: '', label: first || __('Use your settings', D) }].concat(Object.keys(options).map(function (k) { return { value: k, label: options[k] }; })) });
			}
		};
	}
	var titleHelp = __('Type none to hide it.', D), yesNo = { yes: __('Show', D), no: __('Hide', D) };

	blocks.registerBlockType('wbw/vehicle-database', {
		title: __('WBW Vehicle Directory', D),
		description: __('A searchable list of your vehicles, or only the featured ones.', D),
		icon: 'car',
		category: 'widgets',
		keywords: ['car', 'vehicle', 'specs', 'directory'],
		edit: function (p) {
			var t = tools(p);
			return h('div', editor.useBlockProps(),
				h(editor.InspectorControls, null, h(comp.PanelBody, { title: __('Directory', D) },
					t.pick('featured', __('Vehicles', D), { yes: __('Only featured vehicles', D) }, __('All vehicles', D)),
					t.text('title', __('Title', D), titleHelp),
					t.pick('make', __('Make', D), B.makes, __('All makes', D)),
					t.text('model', __('Model', D)),
					t.text('year', __('Year', D)),
					t.pick('search', __('Search and filters', D), yesNo),
					t.pick('sort', __('Order', D), B.sorts),
					t.text('per_page', __('Vehicles per page', D)),
					t.pick('columns', __('Columns', D), { 1: '1', 2: '2', 3: '3', 4: '4' })
				)),
				h(comp.Placeholder, { icon: 'car', label: __('WBW Vehicle Directory', D), instructions: __('Your vehicles appear here on the page. Choose which ones in the block sidebar.', D) })
			);
		},
		save: function () { return null; }
	});

	blocks.registerBlockType('wbw/vehicle-specs', {
		title: __('WBW Vehicle Specifications', D),
		description: __('The pictures and specifications of one vehicle.', D),
		icon: 'list-view',
		category: 'widgets',
		keywords: ['car', 'vehicle', 'specs', 'table'],
		edit: function (p) {
			var t = tools(p);
			return h('div', editor.useBlockProps(),
				h(editor.InspectorControls, null, h(comp.PanelBody, { title: __('Vehicle', D) },
					t.text('id', __('Vehicle number', D), __('It is in the Shortcode column of your vehicle list.', D)),
					t.text('title', __('Title', D), titleHelp),
					t.pick('images', __('Pictures', D), yesNo, __('Show', D))
				)),
				h(comp.Placeholder, { icon: 'list-view', label: __('WBW Vehicle Specifications', D), instructions: B.vehicles.length ? __('Choose a vehicle. Its specifications appear here on the page.', D) : __('Add and publish a vehicle under Vehicle Specs first.', D) },
					B.vehicles.length ? h('div', { style: { width: '100%', maxWidth: 420 } }, h(comp.ComboboxControl, { label: __('Vehicle', D), value: p.attributes.id, options: B.vehicles, onChange: t.set('id') })) : null
				)
			);
		},
		save: function () { return null; }
	});
})(window.wp.blocks, window.wp.element, window.wp.components, window.wp.blockEditor, window.wp.i18n);
