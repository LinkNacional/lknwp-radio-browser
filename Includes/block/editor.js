/**
 * Editor script for the "Radio Browser Stations" block.
 *
 * The block is dynamic (rendered in PHP by the same renderer used by the
 * `[radio_browser_list]` shortcode). The canvas renders the real radio list
 * through ServerSideRender, with a loading placeholder while the preview
 * (or a configuration change) resolves.
 */
( function ( blocks, element, blockEditor, components, i18n, ServerSideRender ) {
	'use strict';

	var el = element.createElement;
	var __ = i18n.__;
	var useBlockProps = blockEditor.useBlockProps;
	var InspectorControls = blockEditor.InspectorControls;
	var PanelBody = components.PanelBody;
	var ToggleControl = components.ToggleControl;
	var SelectControl = components.SelectControl;
	var TextControl = components.TextControl;

	function LoadingPlaceholder( props ) {
		var content = el(
			'div',
			{ className: 'lknwp-radio-editor-loading' },
			el(
				'span',
				{ className: 'lknwp-radio-editor-spinner', 'aria-hidden': 'true' },
				el( 'i' ),
				el( 'i' ),
				el( 'i' ),
				el( 'i' ),
				el( 'i' )
			),
			el( 'span', { className: 'lknwp-radio-editor-loading-text' }, __( 'Loading the radio list preview…', 'lknwp-radio-browser' ) )
		);

		/* A configuration change re-renders the block: keep the previous
		   preview visible under a light veil instead of flashing a blank box. */
		if ( props.children ) {
			return el(
				'div',
				{ className: 'lknwp-radio-editor-loading-veil' },
				props.children,
				el( 'div', { className: 'lknwp-radio-editor-loading-overlay' }, content )
			);
		}

		return el(
			'div',
			{ className: 'lknwp-radio-editor-loading-box' },
			content
		);
	}

	function Edit( props ) {
		var attributes = props.attributes;
		var setAttributes = props.setAttributes;
		var blockProps = useBlockProps( { className: 'lknwp-radio-block-editor' } );

		var inspector = el(
			InspectorControls,
			null,
			el(
				PanelBody,
				{ title: __( 'Radio list settings', 'lknwp-radio-browser' ), initialOpen: true },
				el( SelectControl, {
					label: __( 'Layout', 'lknwp-radio-browser' ),
					value: attributes.layout,
					options: [
						{ label: __( 'Modern', 'lknwp-radio-browser' ), value: 'modern' },
						{ label: __( 'Legacy', 'lknwp-radio-browser' ), value: 'legacy' }
					],
					onChange: function ( value ) {
						setAttributes( { layout: value } );
					}
				} ),
				el( TextControl, {
					label: __( 'Country code', 'lknwp-radio-browser' ),
					help: __( 'Two-letter code (e.g. BR, US). Leave empty to use the site language country.', 'lknwp-radio-browser' ),
					value: attributes.countrycode || '',
					onChange: function ( value ) {
						setAttributes( { countrycode: value.toUpperCase() } );
					}
				} ),
				el( TextControl, {
					label: __( 'Player page slug', 'lknwp-radio-browser' ),
					help: __( 'Slug of the page that contains the radio player shortcode.', 'lknwp-radio-browser' ),
					value: attributes.playerPage || '',
					onChange: function ( value ) {
						setAttributes( { playerPage: value } );
					}
				} ),
				el( TextControl, {
					label: __( 'Number of stations', 'lknwp-radio-browser' ),
					type: 'number',
					min: 1,
					value: attributes.limit || 20,
					onChange: function ( value ) {
						setAttributes( { limit: parseInt( value, 10 ) || 20 } );
					}
				} ),
				el( SelectControl, {
					label: __( 'Sort by', 'lknwp-radio-browser' ),
					value: attributes.sort,
					options: [
						{ label: __( 'Most popular', 'lknwp-radio-browser' ), value: 'clickcount' },
						{ label: __( 'Name', 'lknwp-radio-browser' ), value: 'name' },
						{ label: __( 'Random', 'lknwp-radio-browser' ), value: 'random' },
						{ label: __( 'Bitrate', 'lknwp-radio-browser' ), value: 'bitrate' }
					],
					onChange: function ( value ) {
						setAttributes( { sort: value } );
					}
				} ),
				el( TextControl, {
					label: __( 'Pre-selected genre/tag', 'lknwp-radio-browser' ),
					help: __( 'Leave "all" to show every genre.', 'lknwp-radio-browser' ),
					value: attributes.genre || 'all',
					onChange: function ( value ) {
						setAttributes( { genre: value } );
					}
				} ),
				el( ToggleControl, {
					label: __( 'Reverse order', 'lknwp-radio-browser' ),
					checked: !! attributes.reverse,
					onChange: function ( value ) {
						setAttributes( { reverse: value } );
					}
				} ),
				el( ToggleControl, {
					label: __( 'Hide all filters', 'lknwp-radio-browser' ),
					checked: !! attributes.hideAllFilters,
					onChange: function ( value ) {
						setAttributes( { hideAllFilters: value } );
					}
				} ),
				el( ToggleControl, {
					label: __( 'Hide search', 'lknwp-radio-browser' ),
					checked: !! attributes.hideSearch,
					onChange: function ( value ) {
						setAttributes( { hideSearch: value } );
					}
				} ),
				el( ToggleControl, {
					label: __( 'Hide country filter', 'lknwp-radio-browser' ),
					checked: !! attributes.hideCountry,
					onChange: function ( value ) {
						setAttributes( { hideCountry: value } );
					}
				} ),
				el( ToggleControl, {
					label: __( 'Hide genre filter', 'lknwp-radio-browser' ),
					checked: !! attributes.hideGenre,
					onChange: function ( value ) {
						setAttributes( { hideGenre: value } );
					}
				} ),
				el( ToggleControl, {
					label: __( 'Hide sort filter', 'lknwp-radio-browser' ),
					checked: !! attributes.hideSort,
					onChange: function ( value ) {
						setAttributes( { hideSort: value } );
					}
				} ),
				el( ToggleControl, {
					label: __( 'Hide order toggle', 'lknwp-radio-browser' ),
					checked: !! attributes.hideOrder,
					onChange: function ( value ) {
						setAttributes( { hideOrder: value } );
					}
				} )
			)
		);

		return el(
			element.Fragment,
			null,
			inspector,
			el(
				'div',
				blockProps,
				el( ServerSideRender, {
					block: 'lknwp-radio-browser/radio-list',
					attributes: attributes,
					LoadingResponsePlaceholder: LoadingPlaceholder
				} )
			)
		);
	}

	blocks.registerBlockType( 'lknwp-radio-browser/radio-list', {
		edit: Edit,
		save: function () {
			return null;
		}
	} );
} )(
	window.wp.blocks,
	window.wp.element,
	window.wp.blockEditor,
	window.wp.components,
	window.wp.i18n,
	window.wp.serverSideRender
);
