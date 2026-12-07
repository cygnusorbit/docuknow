/**
 * DocuKnow: after "Save changes", come back to the same tab and scroll position.
 * The tab lives in the URL hash; options.php redirects to the referer, so the
 * referer field is rewritten to the current address (hash included). The scroll
 * position is kept in sessionStorage for one reload.
 */
( function () {
	'use strict';
	var KEY = 'docuknow-scroll';
	var form = document.querySelector( 'form[action="options.php"]' );

	function store( v ) {
		try { if ( v === null ) { window.sessionStorage.removeItem( KEY ); } else { window.sessionStorage.setItem( KEY, v ); } } catch ( e ) {}
	}
	function fetchStored() {
		try { return window.sessionStorage.getItem( KEY ); } catch ( e ) { return null; }
	}

	if ( form ) {
		form.addEventListener( 'submit', function () {
			var ref = form.querySelector( 'input[name="_wp_http_referer"]' );
			if ( ref ) {
				ref.value = window.location.pathname.replace( /^.*\/wp-admin\//, '' ) + window.location.search.replace( /([?&])settings-updated=[^&]*&?/, '$1' ).replace( /[?&]$/, '' ) + window.location.hash;
			}
			store( JSON.stringify( { y: window.pageYOffset, h: window.location.hash } ) );
		} );
	}

	var raw = fetchStored();
	if ( ! raw ) { return; }
	store( null );
	var saved;
	try { saved = JSON.parse( raw ); } catch ( e ) { return; }
	if ( ! saved || ( saved.h || '' ) !== window.location.hash ) { return; }
	window.addEventListener( 'load', function () {
		window.setTimeout( function () { window.scrollTo( 0, saved.y || 0 ); }, 60 );
	} );
}() );
