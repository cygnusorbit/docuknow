/* DocuKnow Pro promotion: close the bar or banner and remember it for the current user. */
( function () {
	'use strict';
	var cfg = window.dkPromo;
	// List screens: the bar is printed above the page, so move it under the title.
	var list = document.querySelector( '.dkp-list' );
	var end = document.querySelector( '.wrap .wp-header-end' );
	if ( list && end ) {
		end.parentNode.insertBefore( list, end.nextSibling );
	}
	// Image sliders: rotate, pause while hovered or focused, dots jump to a slide.
	document.querySelectorAll( '.dkp-slider' ).forEach( function ( box ) {
		var slides = box.querySelectorAll( '.dkp-slide' );
		var dots = box.querySelectorAll( '.dkp-dot' );
		var now = 0;
		function show( n ) {
			now = n % slides.length;
			slides.forEach( function ( s, i ) { s.classList.toggle( 'is-on', i === now ); } );
			dots.forEach( function ( d, i ) { d.classList.toggle( 'is-on', i === now ); } );
		}
		dots.forEach( function ( d, i ) { d.addEventListener( 'click', function () { show( i ); } ); } );
		if ( slides.length > 1 && ! window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ) {
			window.setInterval( function () {
				if ( ! box.matches( ':hover, :focus-within' ) ) {
					show( now + 1 );
				}
			}, parseInt( box.getAttribute( 'data-dkp-interval' ), 10 ) || 5000 );
		}
	} );
	document.addEventListener( 'click', function ( e ) {
		var btn = e.target.closest ? e.target.closest( '[data-dkp-close]' ) : null;
		if ( ! btn || ! cfg ) {
			return;
		}
		var box = btn.closest( '[data-dkp]' );
		if ( box ) {
			box.remove();
		}
		var body = new URLSearchParams( { action: cfg.action, nonce: cfg.nonce, slot: btn.getAttribute( 'data-dkp-close' ) } );
		window.fetch( cfg.ajax, { method: 'POST', credentials: 'same-origin', body: body } );
	} );
}() );
