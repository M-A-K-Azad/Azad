/* WBW Property Gallery block. */
(function (wp) {
	var el = wp.element.createElement, __ = wp.i18n.__, C = wp.components, IC = wp.blockEditor.InspectorControls, SSR = wp.serverSideRender;
	wp.blocks.registerBlockType('wbw/property-gallery', {
		title: __('WBW Property Gallery', 'wbw-property-gallery'), icon: 'format-gallery', category: 'media',
		description: __('A photo and video gallery of a property, or of photos you choose, with a lightbox.', 'wbw-property-gallery'),
		keywords: ['gallery', 'photos', 'slider', 'carousel', 'property', 'wbw'],
		edit: function (p) {
			var a = p.attributes, set = function (k) { return function (v) { var o = {}; o[k] = v; p.setAttributes(o); }; };
			return el('div', {},
				el(IC, {}, el(C.PanelBody, { title: __('Gallery', 'wbw-property-gallery') },
					el(C.SelectControl, { label: __('Layout', 'wbw-property-gallery'), value: a.layout, onChange: set('layout'), options: [
						{ value: '', label: __('From the settings', 'wbw-property-gallery') }, { value: 'grid', label: __('Grid', 'wbw-property-gallery') },
						{ value: 'masonry', label: __('Masonry', 'wbw-property-gallery') }, { value: 'thumbs', label: __('Big photo with thumbnails', 'wbw-property-gallery') },
						{ value: 'fullwidth', label: __('Full-width slider', 'wbw-property-gallery') }, { value: 'carousel', label: __('Carousel', 'wbw-property-gallery') },
						{ value: 'beforeafter', label: __('Before and after', 'wbw-property-gallery') }] }),
					el(C.RangeControl, { label: __('Columns (0 = from the settings)', 'wbw-property-gallery'), min: 0, max: 8, value: a.columns, onChange: set('columns') }),
					el(C.SelectControl, { label: __('Photo shape', 'wbw-property-gallery'), value: a.ratio, onChange: set('ratio'), options: [
						{ value: '', label: __('From the settings', 'wbw-property-gallery') }, { value: 'original', label: __('Keep each photo\'s shape', 'wbw-property-gallery') },
						{ value: '1/1', label: '1:1' }, { value: '4/3', label: '4:3' }, { value: '3/2', label: '3:2' }, { value: '16/9', label: '16:9' }] }),
					el(C.TextControl, { type: 'number', label: __('Property ID (empty = this property)', 'wbw-property-gallery'), value: a.property || '', onChange: function (v) { p.setAttributes({ property: parseInt(v, 10) || 0 }); } }),
					el(C.TextControl, { label: __('Or photo IDs, separated by commas', 'wbw-property-gallery'), value: a.ids, onChange: set('ids') }))),
				el(C.Disabled, {}, el(SSR, { block: 'wbw/property-gallery', attributes: a })));
		},
		save: function () { return null; }
	});
})(window.wp);
