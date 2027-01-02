( function ( wp ) {
	'use strict';

	var el = wp.element.createElement;
	var __ = wp.i18n.__;

	wp.blocks.registerBlockType( 'docuknow/pricing', {
		edit: function ( props ) {
			return el(
				'div',
				wp.blockEditor.useBlockProps(),
				el(
					wp.blockEditor.InspectorControls,
					null,
					el(
						wp.components.PanelBody,
						{ title: __( 'Pricing settings', 'docuknow' ) },
						window.docuknowBlockProduct ? window.docuknowBlockProduct( props ) : null
					)
				),
				el( wp.serverSideRender, { block: 'docuknow/pricing', attributes: props.attributes } )
			);
		},
		save: function () {
			return null;
		}
	} );
}( window.wp ) );
