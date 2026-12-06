( function ( wp ) {
	'use strict';

	var el = wp.element.createElement;

	wp.blocks.registerBlockType( 'docuknow/pricing', {
		edit: function () {
			return el(
				'div',
				wp.blockEditor.useBlockProps(),
				el( wp.serverSideRender, { block: 'docuknow/pricing' } )
			);
		},
		save: function () {
			return null;
		}
	} );
}( window.wp ) );
