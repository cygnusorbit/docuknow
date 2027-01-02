/**
 * DocuKnow admin screens: the header button switches light and dark for the whole screen and remembers it.
 * Plain ES5.
 */
( function () {
	'use strict';

	// Switch rows carry their own scheme, so bring them in line with the screen.
	function paint( value ) {
		var roots = document.querySelectorAll( '.dkx[data-dk-scheme], .dkx .dk-switch-row[data-dk-scheme]' );
		var i;
		for ( i = 0; i < roots.length; i++ ) {
			roots[ i ].setAttribute( 'data-dk-scheme', value );
		}
	}
	paint( document.body.classList.contains( 'dkx-dark' ) ? 'dark' : 'light' );

	var button = document.querySelector( '[data-dk-admin-scheme]' );
	if ( ! button || ! window.docuknowAdminScheme ) {
		return;
	}

	button.addEventListener( 'click', function () {
		var dark = ! document.body.classList.contains( 'dkx-dark' );
		var value = dark ? 'dark' : 'light';
		var body = 'action=docuknow_scheme&scheme=' + value + '&_ajax_nonce=' + encodeURIComponent( window.docuknowAdminScheme.nonce );
		var request = new window.XMLHttpRequest();
		document.body.classList.toggle( 'dkx-dark', dark );
		paint( value );
		button.setAttribute( 'aria-pressed', dark ? 'true' : 'false' );
		request.open( 'POST', window.docuknowAdminScheme.url );
		request.setRequestHeader( 'Content-Type', 'application/x-www-form-urlencoded' );
		request.send( body );
	} );
}() );
