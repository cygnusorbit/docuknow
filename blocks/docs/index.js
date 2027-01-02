( function ( wp ) {
	'use strict';

	var el = wp.element.createElement;
	var __ = wp.i18n.__;

	wp.blocks.registerBlockType( 'docuknow/docs', {
		edit: function ( props ) {
			var blockProps = wp.blockEditor.useBlockProps();

			return el(
				'div',
				blockProps,
				el(
					wp.blockEditor.InspectorControls,
					null,
					el(
						wp.components.PanelBody,
						{ title: __( 'Docs settings', 'docuknow' ) },
						window.docuknowBlockProduct ? window.docuknowBlockProduct( props ) : null,
						el( wp.components.TextControl, {
							label: __( 'Knowledge base slug', 'docuknow' ),
							help: __( 'Leave empty to show all docs.', 'docuknow' ),
							value: props.attributes.kb,
							onChange: function ( value ) {
								props.setAttributes( { kb: value } );
							}
						} )
					)
				),
				el( wp.serverSideRender, {
					block: 'docuknow/docs',
					attributes: props.attributes
				} )
			);
		},
		save: function () {
			return null;
		}
	} );
}( window.wp ) );
