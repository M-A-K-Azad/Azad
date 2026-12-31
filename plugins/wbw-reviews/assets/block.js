/* WBW Reviews block. */
(function (wp) {
	var el = wp.element.createElement, __ = wp.i18n.__, C = wp.components, IC = wp.blockEditor.InspectorControls, SSR = wp.serverSideRender;
	wp.blocks.registerBlockType('wbw/reviews', {
		title: __('WBW Reviews', 'wbw-reviews'), icon: 'star-filled', category: 'widgets',
		description: __('Star ratings, reviews, a review form or testimonials for agents, agencies or your company.', 'wbw-reviews'),
		keywords: ['reviews', 'rating', 'testimonials', 'agent', 'wbw'],
		edit: function (p) {
			var a = p.attributes;
			function set(k) { return function (v) { var o = {}; o[k] = v; p.setAttributes(o); }; }
			return el('div', {},
				el(IC, {}, el(C.PanelBody, { title: __('Reviews', 'wbw-reviews') },
					el(C.SelectControl, { label: __('Show', 'wbw-reviews'), value: a.show, onChange: set('show'), options: [
						{ value: 'reviews', label: __('Rating summary and reviews', 'wbw-reviews') }, { value: 'form', label: __('Only the review form', 'wbw-reviews') }, { value: 'testimonials', label: __('Testimonials', 'wbw-reviews') }] }),
					el(C.SelectControl, { label: __('Reviews of', 'wbw-reviews'), value: a.type, onChange: set('type'), options: [
						{ value: 'agent', label: __('An agent', 'wbw-reviews') }, { value: 'agency', label: __('An agency', 'wbw-reviews') }, { value: 'site', label: __('Our company', 'wbw-reviews') }].concat(a.show === 'testimonials' ? [{ value: 'all', label: __('Everyone', 'wbw-reviews') }] : []) }),
					a.type === 'site' || a.type === 'all' ? null : el(C.TextControl, { type: 'number', label: __('Agent or agency ID (empty = from the page)', 'wbw-reviews'), value: a.target || '', onChange: function (v) { p.setAttributes({ target: parseInt(v, 10) || 0 }); } }),
					a.show === 'form' ? null : el(C.SelectControl, { label: __('Layout', 'wbw-reviews'), value: a.layout, onChange: set('layout'), options: [
						{ value: 'list', label: __('List', 'wbw-reviews') }, { value: 'carousel', label: __('Carousel', 'wbw-reviews') }, { value: 'grid', label: __('Grid', 'wbw-reviews') }] }))),
				el(C.Disabled, {}, el(SSR, { block: 'wbw/reviews', attributes: a })));
		},
		save: function () { return null; }
	});
})(window.wp);
