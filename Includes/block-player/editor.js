/**
 * Editor script for the "Radio Browser Player" block.
 *
 * The block is dynamic (rendered in PHP by the same renderer used by the
 * `[radio_browser_player]` shortcode). The canvas renders the real radio
 * player through ServerSideRender, with a loading placeholder while the
 * preview (or a configuration change) resolves.
 */
( function ( blocks, element, blockEditor, components, i18n, ServerSideRender ) {
	'use strict';

	var el = element.createElement;
	var __ = i18n.__;
	var useBlockProps = blockEditor.useBlockProps;
	var InspectorControls = blockEditor.InspectorControls;
	var PanelBody = components.PanelBody;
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
			el( 'span', { className: 'lknwp-radio-editor-loading-text' }, __( 'Loading the radio player preview…', 'lknwp-radio-browser' ) )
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
		var blockProps = useBlockProps( { className: 'lknwp-radio-player-block-editor' } );

		var inspector = el(
			InspectorControls,
			null,
			el(
				PanelBody,
				{ title: __( 'Radio player settings', 'lknwp-radio-browser' ), initialOpen: true },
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
					label: __( 'Station for the preview', 'lknwp-radio-browser' ),
					help: __( 'Only used in the editor preview. On the front-end the player reads the station from the page URL.', 'lknwp-radio-browser' ),
					value: attributes.station || '',
					onChange: function ( value ) {
						setAttributes( { station: value } );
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
					block: 'lknwp-radio-browser/radio-player',
					attributes: attributes,
					LoadingResponsePlaceholder: LoadingPlaceholder
				} )
			)
		);
	}

	blocks.registerBlockType( 'lknwp-radio-browser/radio-player', {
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
