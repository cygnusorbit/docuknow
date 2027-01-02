( function ( wp ) {
	'use strict';

	var el = wp.element.createElement;
	var __ = wp.i18n.__;

	wp.blocks.registerBlockType( 'docuknow/kb', {
		edit: function ( props ) {
			return el(
				'div',
				wp.blockEditor.useBlockProps(),
				el(
					wp.blockEditor.InspectorControls,
					null,
					el(
						wp.components.PanelBody,
						{ title: __( 'Knowledge bases settings', 'docuknow' ) },
						window.docuknowBlockProduct ? window.docuknowBlockProduct( props ) : null
					)
				),
				el( wp.serverSideRender, { block: 'docuknow/kb', attributes: props.attributes } )
			);
		},
		save: function () {
			return null;
		}
	} );
}( window.wp ) );
