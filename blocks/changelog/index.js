( function ( wp ) {
	'use strict';

	var el = wp.element.createElement;
	var __ = wp.i18n.__;

	wp.blocks.registerBlockType( 'docuknow/changelog', {
		edit: function ( props ) {
			return el(
				'div',
				wp.blockEditor.useBlockProps(),
				el(
					wp.blockEditor.InspectorControls,
					null,
					el(
						wp.components.PanelBody,
						{ title: __( 'Changelog settings', 'docuknow' ) },
						window.docuknowBlockProduct ? window.docuknowBlockProduct( props ) : null,
						el( wp.components.RangeControl, {
							label: __( 'Releases to show (0 = all)', 'docuknow' ),
							min: 0,
							max: 50,
							value: props.attributes.limit,
							onChange: function ( value ) {
								props.setAttributes( { limit: value || 0 } );
							}
						} )
					)
				),
				el( wp.serverSideRender, { block: 'docuknow/changelog', attributes: props.attributes } )
			);
		},
		save: function () {
			return null;
		}
	} );
}( window.wp ) );
