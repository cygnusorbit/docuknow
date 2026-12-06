( function ( wp ) {
	'use strict';

	var el = wp.element.createElement;

	wp.blocks.registerBlockType( 'docuknow/kb', {
		edit: function () {
			return el(
				'div',
				wp.blockEditor.useBlockProps(),
				el( wp.serverSideRender, { block: 'docuknow/kb' } )
			);
		},
		save: function () {
			return null;
		}
	} );
}( window.wp ) );
