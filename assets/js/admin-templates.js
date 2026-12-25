/**
 * Scales each live preview to the width of its card, also while the window is resized.
 */
( function () {
	'use strict';

	function fit( box ) {
		var inner = box.querySelector( '.dkt-prev__in' );
		// A hidden tab has no width yet; the observer runs again when it is shown.
		if ( inner && box.clientWidth && inner.offsetWidth ) {
			inner.style.setProperty( '--dkt-scale', box.clientWidth / inner.offsetWidth );
		}
	}

	var boxes = document.querySelectorAll( '.dkt-prev' );
	if ( ! window.ResizeObserver ) {
		return;
	}
	var watcher = new window.ResizeObserver( function ( entries ) {
		entries.forEach( function ( entry ) {
			fit( entry.target );
		} );
	} );
	Array.prototype.forEach.call( boxes, function ( box ) {
		watcher.observe( box );
	} );
}() );

/**
 * Templates screen: one panel per module, chosen by the URL hash. Plain ES5.
 * Without JavaScript every panel stays hidden, so the page falls back to the first one in PHP-free markup only
 * when this file runs; the tabs are real buttons.
 */
( function () {
	'use strict';

	var tabs = document.querySelectorAll( '[data-dkt-tab]' );
	var panels = document.querySelectorAll( '[data-dkt-panel]' );
	if ( ! tabs.length || ! panels.length ) {
		return;
	}

	function show( key ) {
		var found = false;
		var i;
		for ( i = 0; i < panels.length; i++ ) {
			if ( panels[ i ].getAttribute( 'data-dkt-panel' ) === key ) {
				found = true;
			}
		}
		if ( ! found ) {
			key = panels[ 0 ].getAttribute( 'data-dkt-panel' );
		}
		for ( i = 0; i < panels.length; i++ ) {
			panels[ i ].hidden = panels[ i ].getAttribute( 'data-dkt-panel' ) !== key;
		}
		for ( i = 0; i < tabs.length; i++ ) {
			var on = tabs[ i ].getAttribute( 'data-dkt-tab' ) === key;
			tabs[ i ].classList.toggle( 'is-active', on );
			tabs[ i ].setAttribute( 'aria-selected', on ? 'true' : 'false' );
		}
	}

	for ( var n = 0; n < tabs.length; n++ ) {
		tabs[ n ].addEventListener( 'click', function () {
			var key = this.getAttribute( 'data-dkt-tab' );
			if ( window.history && window.history.replaceState ) {
				window.history.replaceState( null, '', '#' + key );
			} else {
				window.location.hash = key;
			}
			show( key );
		} );
	}

	window.addEventListener( 'hashchange', function () {
		show( window.location.hash.replace( '#', '' ) );
	} );
	show( window.location.hash.replace( '#', '' ) );
}() );
