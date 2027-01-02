/**
 * Copy buttons ([data-dkc-copy]) on DocuKnow admin screens. Screens that load list.js handle their own copy buttons. Plain ES5.
 */
( function () {
	'use strict';

	var labels = window.docuknowCopy || {};

	function fallback( text, host ) {
		var box = document.createElement( 'textarea' );
		box.value = text;
		box.setAttribute( 'readonly', '' );
		box.style.position = 'fixed';
		box.style.opacity = '0';
		host = host || document.body;
		host.appendChild( box );
		box.select();
		try {
			document.execCommand( 'copy' );
		} catch ( err ) {
			// Nothing else to try.
		}
		host.removeChild( box );
	}

	document.addEventListener( 'click', function ( e ) {
		var button = e.target.closest ? e.target.closest( '[data-dkc-copy]' ) : null;
		if ( ! button || window.docuknowList ) {
			return;
		}
		e.preventDefault();
		var text = button.getAttribute( 'data-dkc-copy' );
		var label = button.getAttribute( 'data-label' ) || button.textContent;
		button.setAttribute( 'data-label', label );
		function done() {
			button.textContent = labels.copied || label;
			window.setTimeout( function () {
				button.textContent = label;
			}, 1500 );
		}
		if ( window.navigator.clipboard && window.navigator.clipboard.writeText ) {
			window.navigator.clipboard.writeText( text ).then( done, function () {
				fallback( text, button.closest( 'dialog' ) );
				done();
			} );
		} else {
			fallback( text, button.closest( 'dialog' ) );
			done();
		}
	} );
}() );
