/* The blocks of this plugin. Their names and options come from PHP. */
(function (blocks, el, comp, editor) {
	'use strict';
	var B = window.WBWVR_BLOCK, h = el.createElement;
	(B ? B.blocks : []).forEach(function (b) {
		blocks.registerBlockType(b.name, {
			title: b.title, description: b.about, icon: b.icon, category: 'widgets', keywords: ['wbw', 'car', 'vehicle'],
			edit: function (p) {
				var fields = b.atts.map(function (a) {
					var set = function (v) { var x = {}; x[a.key] = v || ''; p.setAttributes(x); };
					var all = { key: a.key, label: a.label, help: a.help || undefined, value: p.attributes[a.key], onChange: set };
					if (!a.options.length) { return h(comp.TextControl, all); }
					all.options = [{ value: '', label: B.usual }].concat(a.options);
					return h(comp.SelectControl, all);
				});
				return h('div', editor.useBlockProps(),
					fields.length ? h(editor.InspectorControls, null, h(comp.PanelBody, { title: B.panel }, fields)) : null,
					h(comp.Placeholder, { icon: b.icon, label: b.title, instructions: b.about + ' ' + B.note }));
			},
			save: function () { return null; }
		});
	});
})(window.wp.blocks, window.wp.element, window.wp.components, window.wp.blockEditor);
