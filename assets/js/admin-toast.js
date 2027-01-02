/**
 * Turns WordPress admin notices on DocuKnow screens into toasts: they slide in at the top right and leave after 3 seconds.
 * Hovering or focusing a toast pauses the timer. Plain ES5.
 */
( function () {
	'use strict';

	var DURATION = 3000;
	var SELECTOR = 'div.notice, div.updated, div.error, div.update-nag';
	var host = null;

	function container() {
		if ( ! host ) {
			host = document.createElement( 'div' );
			host.className = 'dk-toasts';
			host.setAttribute( 'role', 'region' );
			host.setAttribute( 'aria-live', 'polite' );
			document.body.appendChild( host );
		}
		return host;
	}

	function kind( el ) {
		var c = el.className;
		if ( /notice-error|(^|\s)error(\s|$)/.test( c ) ) {
			return 'error';
		}
		if ( /notice-warning|update-nag/.test( c ) ) {
			return 'warning';
		}
		if ( /notice-success|(^|\s)updated(\s|$)/.test( c ) ) {
			return 'success';
		}
		return 'info';
	}

	function leave( el ) {
		if ( el.getAttribute( 'data-dk-leaving' ) ) {
			return;
		}
		el.setAttribute( 'data-dk-leaving', '1' );
		el.classList.remove( 'is-in' );
		el.classList.add( 'is-out' );
		window.setTimeout( function () {
			if ( el.parentNode ) {
				el.parentNode.removeChild( el );
			}
		}, 320 );
	}

	function toast( el ) {
		if ( el.getAttribute( 'data-dk-toast' ) || el.classList.contains( 'inline' ) || el.hasAttribute( 'hidden' ) || el.classList.contains( 'hidden' ) || el.classList.contains( 'hide-if-js' ) || el.classList.contains( 'dk-keep' ) ) {
			return;
		}
		// Notices that are not visible (for example no-script fallbacks) stay where they are.
		if ( window.getComputedStyle( el ).display === 'none' ) {
			return;
		}
		if ( ! el.textContent || ! el.textContent.replace( /\s+/g, '' ) ) {
			return;
		}
		el.setAttribute( 'data-dk-toast', '1' );
		el.classList.add( 'dk-toast', 'dk-toast--' + kind( el ) );
		var close = el.querySelector( '.notice-dismiss' );
		if ( ! close ) {
			close = document.createElement( 'button' );
			close.type = 'button';
			close.className = 'notice-dismiss';
			el.appendChild( close );
		}
		var sr = close.querySelector( '.screen-reader-text' );
		if ( ! sr ) {
			sr = document.createElement( 'span' );
			sr.className = 'screen-reader-text';
			sr.textContent = ( window.docuknowToast && window.docuknowToast.dismiss ) || 'Dismiss this notice.';
			close.appendChild( sr );
		}
		container().appendChild( el );

		var timer = null;
		function start() {
			window.clearTimeout( timer );
			timer = window.setTimeout( function () {
				leave( el );
			}, DURATION );
		}
		function stop() {
			window.clearTimeout( timer );
		}
		el.addEventListener( 'mouseenter', stop );
		el.addEventListener( 'focusin', stop );
		el.addEventListener( 'mouseleave', start );
		el.addEventListener( 'focusout', start );
		close.addEventListener( 'click', function ( e ) {
			e.preventDefault();
			e.stopPropagation();
			stop();
			leave( el );
		} );

		// Reading offsetWidth forces a layout so the slide-in transition starts from the off-screen position.
		el.getBoundingClientRect();
		void el.offsetWidth;
		el.classList.add( 'is-in' );
		start();
	}

	function scan() {
		var list = document.querySelectorAll( '#wpbody-content ' + SELECTOR.split( ', ' ).join( ', #wpbody-content ' ) );
		Array.prototype.forEach.call( list, toast );
	}

	function boot() {
		// The block editor has its own snackbar notices.
		if ( document.body.classList.contains( 'block-editor-page' ) ) {
			return;
		}
		window.setTimeout( scan, 60 );
		var area = document.getElementById( 'wpbody-content' );
		if ( area && window.MutationObserver ) {
			new window.MutationObserver( function () {
				scan();
			} ).observe( area, { childList: true, subtree: true } );
		}
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', boot );
	} else {
		boot();
	}
}() );
