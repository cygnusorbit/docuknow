( function ( wp ) {
	'use strict';

	var el = wp.element.createElement;
	var __ = wp.i18n.__;

	/**
	 * Product dropdown for the DocuKnow blocks. The list comes from window.docuknowProducts.
	 */
	window.docuknowBlockProduct = function ( props ) {
		var list = Array.isArray( window.docuknowProducts ) ? window.docuknowProducts : [];
		var options = [ { label: __( 'Automatic (all products, or the doc being read)', 'docuknow' ), value: '' } ].concat(
			list.map( function ( item ) {
				return { label: item.name, value: item.slug };
			} )
		);
		return el( wp.components.SelectControl, {
			label: __( 'Product', 'docuknow' ),
			value: props.attributes.product || '',
			options: options,
			onChange: function ( value ) {
				props.setAttributes( { product: value } );
			}
		} );
	};
}( window.wp ) );
