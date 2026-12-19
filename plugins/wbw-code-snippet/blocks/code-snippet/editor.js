/**
 * WBW Code Snippet - block editor UI.
 * Plain JavaScript on purpose: no Node / webpack / npm build is needed.
 */
( function ( wp, WBWCS ) {
	'use strict';

	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var be = wp.blockEditor;
	var c = wp.components;

	/** Turn { key: 'Label' } into [{ value, label }] for SelectControl. */
	function toOptions( map, first ) {
		var out = first ? [ first ] : [];
		Object.keys( map ).forEach( function ( key ) {
			out.push( { value: key, label: map[ key ] } );
		} );
		return out;
	}

	function escapeHtml( str ) {
		return String( str )
			.replace( /&/g, '&amp;' )
			.replace( /</g, '&lt;' )
			.replace( />/g, '&gt;' );
	}

	/** Highlight with the bundled Prism; fall back to escaped text. */
	function highlight( code, lang ) {
		var P = window.Prism;
		if ( code && P && P.languages && P.languages[ lang ] ) {
			try {
				return P.highlight( code, P.languages[ lang ], lang );
			} catch ( e ) {
				/* fall through */
			}
		}
		return escapeHtml( code );
	}

	/** Small helper so every control gets the modern no-margin prop. */
	function ctl( Component, props ) {
		props.__nextHasNoMarginBottom = true;
		return el( Component, props );
	}

	function Edit( props ) {
		var a = props.attributes;
		var set = props.setAttributes;
		var blockProps = be.useBlockProps();

		var theme = 'default' === a.theme ? WBWCS.defaultTheme : a.theme;
		var hasHeader = a.windowDots || a.title || a.showLanguage || a.showCopy;

		var classes = [ 'wbwcs-wrap', 'wbwcs-theme-' + theme, 'wbwcs-editor-preview' ];
		if ( a.windowDots ) {
			classes.push( 'wbwcs-has-dots' );
		}
		if ( a.wrapLines ) {
			classes.push( 'wbwcs-wrap-lines' );
		}

		var style = {};
		if ( a.fontSize ) {
			style[ '--wbwcs-font-size' ] = a.fontSize + 'px';
		}
		if ( a.maxHeight ) {
			style[ '--wbwcs-max-height' ] = a.maxHeight + 'px';
		}

		var header = hasHeader
			? el(
					'div',
					{ className: 'wbwcs-header' },
					a.windowDots
						? el( 'span', { className: 'wbwcs-dots', 'aria-hidden': 'true' }, el( 'i' ), el( 'i' ), el( 'i' ) )
						: null,
					el( 'span', { className: 'wbwcs-title' }, a.title || '' ),
					a.showLanguage ? el( 'span', { className: 'wbwcs-lang' }, WBWCS.languages[ a.language ] || a.language ) : null,
					a.showCopy ? el( 'span', { className: 'wbwcs-copy' }, WBWCS.copyLabel || 'Copy' ) : null
			  )
			: null;

		var previewHtml = a.code
			? highlight( a.code, a.language )
			: '<span class="token comment">' + escapeHtml( __( '// Select the block and paste your code above to see the preview', 'wbw-code-snippet' ) ) + '</span>';

		var licenseNotice = WBWCS.licensed
			? null
			: el(
					'div',
					{ className: 'wbwcs-license-note' },
					el( 'strong', null, __( 'WBW Code Snippet is not activated.', 'wbw-code-snippet' ) ),
					' ',
					__( 'Visitors see plain code until you add your free key.', 'wbw-code-snippet' ),
					' ',
					el( 'a', { href: WBWCS.licenseUrl, target: '_blank', rel: 'noopener' }, __( 'Get free key', 'wbw-code-snippet' ) ),
					' · ',
					el( 'a', { href: WBWCS.settingsUrl }, __( 'Enter key', 'wbw-code-snippet' ) )
			  );

		var inspector = el(
			be.InspectorControls,
			null,
			licenseNotice ? el( c.PanelBody, { title: __( 'License', 'wbw-code-snippet' ), initialOpen: true }, licenseNotice ) : null,
			el(
				c.PanelBody,
				{ title: __( 'Code settings', 'wbw-code-snippet' ), initialOpen: true },
				ctl( c.SelectControl, {
					label: __( 'Language', 'wbw-code-snippet' ),
					value: a.language,
					options: toOptions( WBWCS.languages ),
					onChange: function ( v ) {
						set( { language: v } );
					},
				} ),
				ctl( c.TextControl, {
					label: __( 'Title / file name', 'wbw-code-snippet' ),
					help: __( 'Optional, e.g. functions.php', 'wbw-code-snippet' ),
					value: a.title,
					onChange: function ( v ) {
						set( { title: v } );
					},
				} ),
				ctl( c.ToggleControl, {
					label: __( 'Show line numbers', 'wbw-code-snippet' ),
					checked: a.showLineNumbers,
					onChange: function ( v ) {
						set( { showLineNumbers: v } );
					},
				} ),
				ctl( c.TextControl, {
					label: __( 'Highlight lines', 'wbw-code-snippet' ),
					help: __( 'Example: 2,5-7 (visible on the live site)', 'wbw-code-snippet' ),
					value: a.highlightLines,
					onChange: function ( v ) {
						set( { highlightLines: v } );
					},
				} ),
				ctl( c.ToggleControl, {
					label: __( 'Wrap long lines', 'wbw-code-snippet' ),
					checked: a.wrapLines,
					onChange: function ( v ) {
						set( { wrapLines: v } );
					},
				} )
			),
			el(
				c.PanelBody,
				{ title: __( 'Appearance', 'wbw-code-snippet' ), initialOpen: true },
				ctl( c.SelectControl, {
					label: __( 'Theme', 'wbw-code-snippet' ),
					value: a.theme,
					options: toOptions( WBWCS.themes, {
						value: 'default',
						label: __( 'Use global default', 'wbw-code-snippet' ),
					} ),
					onChange: function ( v ) {
						set( { theme: v } );
					},
				} ),
				ctl( c.ToggleControl, {
					label: __( 'Mac-style window dots', 'wbw-code-snippet' ),
					checked: a.windowDots,
					onChange: function ( v ) {
						set( { windowDots: v } );
					},
				} ),
				ctl( c.ToggleControl, {
					label: __( 'Show language badge', 'wbw-code-snippet' ),
					checked: a.showLanguage,
					onChange: function ( v ) {
						set( { showLanguage: v } );
					},
				} ),
				ctl( c.ToggleControl, {
					label: __( 'Show copy button', 'wbw-code-snippet' ),
					checked: a.showCopy,
					onChange: function ( v ) {
						set( { showCopy: v } );
					},
				} ),
				ctl( c.RangeControl, {
					label: __( 'Font size (px)', 'wbw-code-snippet' ),
					value: a.fontSize,
					min: 11,
					max: 24,
					onChange: function ( v ) {
						set( { fontSize: v || 14 } );
					},
				} ),
				ctl( c.RangeControl, {
					label: __( 'Max height (px)', 'wbw-code-snippet' ),
					help: __( '0 = show the whole snippet, no scroll', 'wbw-code-snippet' ),
					value: a.maxHeight,
					min: 0,
					max: 900,
					step: 10,
					onChange: function ( v ) {
						set( { maxHeight: v || 0 } );
					},
				} )
			)
		);

		return el(
			'div',
			blockProps,
			inspector,
			licenseNotice,
			props.isSelected
				? el( be.PlainText, {
						className: 'wbwcs-editor-input',
						value: a.code,
						placeholder: __( 'Paste or type your code here…', 'wbw-code-snippet' ),
						'aria-label': __( 'Code', 'wbw-code-snippet' ),
						onChange: function ( v ) {
							set( { code: v } );
						},
				  } )
				: null,
			el(
				'div',
				{ className: classes.join( ' ' ), style: style },
				header,
				el(
					'pre',
					{ className: 'wbwcs-pre' },
					el( 'code', {
						className: 'language-' + a.language,
						dangerouslySetInnerHTML: { __html: previewHtml },
					} )
				)
			)
		);
	}

	function save() {
		return null; // Rendered on the server by PHP.
	}

	/** Decode the HTML entities core/code and core/preformatted store. */
	function decode( html ) {
		var t = document.createElement( 'textarea' );
		t.innerHTML = String( html || '' ).replace( /<br\s*\/?>/gi, '\n' ).replace( /<[^>]+>/g, '' );
		return t.value;
	}

	function fromCore( attrs ) {
		return wp.blocks.createBlock( 'wbw/code-snippet', { code: decode( attrs.content ), language: 'plain' } );
	}

	wp.blocks.registerBlockType( 'wbw/code-snippet', {
		edit: Edit,
		save: save,
		transforms: {
			from: [
				{ type: 'block', blocks: [ 'core/code', 'core/preformatted' ], transform: fromCore },
			],
			to: [
				{
					type: 'block',
					blocks: [ 'core/code' ],
					transform: function ( a ) {
						return wp.blocks.createBlock( 'core/code', {
							content: String( a.code || '' ).replace( /&/g, '&amp;' ).replace( /</g, '&lt;' ).replace( />/g, '&gt;' ),
						} );
					},
				},
			],
		},
	} );

	// Blocks made with the older "Premium Code Snippet" plugin keep working and can be edited.
	if ( WBWCS.legacyBlock && ! wp.blocks.getBlockType( 'pcs/code-snippet' ) ) {
		var meta = wp.blocks.getBlockType( 'wbw/code-snippet' );
		wp.blocks.registerBlockType( 'pcs/code-snippet', {
			apiVersion: 3,
			title: 'WBW Code Snippet (legacy)',
			category: 'text',
			icon: 'editor-code',
			attributes: meta.attributes,
			supports: { html: false, anchor: true, align: [ 'wide', 'full' ], inserter: false },
			edit: Edit,
			save: save,
			transforms: {
				to: [
					{
						type: 'block',
						blocks: [ 'wbw/code-snippet' ],
						transform: function ( a ) {
							return wp.blocks.createBlock( 'wbw/code-snippet', a );
						},
					},
				],
			},
		} );
	}
} )( window.wp, window.WBWCS_DATA || { languages: {}, themes: {}, defaultTheme: 'dark' } );
