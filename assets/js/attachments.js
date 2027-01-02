/**
 * Media picker for the Downloads meta box on doc screens.
 */
( function () {
	'use strict';

	document.addEventListener( 'DOMContentLoaded', function () {
		var box = document.querySelector( '[data-dk-attach]' );
		var frame;
		if ( ! box || ! window.wp || ! window.wp.media ) {
			return;
		}
		var input = box.querySelector( 'input[type="hidden"]' );
		var list = box.querySelector( '.dk-attach__list' );
		var button = box.querySelector( '[data-dk-pick]' );

		button.addEventListener( 'click', function () {
			if ( ! frame ) {
				frame = window.wp.media( {
					title: ( window.docuknowAttach && window.docuknowAttach.title ) || '',
					multiple: true
				} );
				frame.on( 'select', function () {
					var ids = [];
					while ( list.firstChild ) {
						list.removeChild( list.firstChild );
					}
					frame.state().get( 'selection' ).each( function ( file ) {
						var li = document.createElement( 'li' );
						ids.push( file.get( 'id' ) );
						li.textContent = file.get( 'title' ) || file.get( 'filename' );
						list.appendChild( li );
					} );
					input.value = ids.join( ',' );
				} );
			}
			frame.open();
		} );
	} );
}() );
