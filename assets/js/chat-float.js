/**
 * Floating chat button: opens and closes the slide-out panel. Escape closes it too. Plain ES5.
 */
( function () {
	'use strict';
	var root = document.querySelector( '[data-dkfc]' );
	if ( ! root ) { return; }
	var opener = root.querySelector( '[data-dkfc-open]' );

	function set( open ) {
		root.classList.toggle( 'is-open', open );
		opener.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
		if ( open ) {
			// The panel is focusable once its visibility transition has started.
			window.setTimeout( function () {
				var input = root.querySelector( '.dkfc__body input[type="text"]' );
				if ( input ) { input.focus(); }
			}, 60 );
		} else {
			opener.focus();
		}
	}

	opener.addEventListener( 'click', function () { set( ! root.classList.contains( 'is-open' ) ); } );
	var bubble = root.querySelector( '[data-dkfc-bubble]' );
	if ( bubble ) { bubble.addEventListener( 'click', function () { set( true ); } ); }
	root.querySelector( '[data-dkfc-close]' ).addEventListener( 'click', function () { set( false ); } );
	document.addEventListener( 'keydown', function ( e ) {
		if ( ( 'Escape' === e.key || 'Esc' === e.key ) && root.classList.contains( 'is-open' ) ) { set( false ); }
	} );
}() );
