/**
 * DocuKnow doc page extras: Copy page, Listen (the browser's own voice) and a collapsible table of contents.
 * No dependencies, no network except reading the doc's own Markdown address. Chrome, Safari, Firefox, Edge.
 */
( function () {
	'use strict';

	function ready( fn ) {
		if ( 'loading' !== document.readyState ) {
			fn();
		} else {
			document.addEventListener( 'DOMContentLoaded', fn );
		}
	}

	function fallbackCopy( text ) {
		var area = document.createElement( 'textarea' );
		area.value = text;
		area.setAttribute( 'readonly', '' );
		area.style.position = 'fixed';
		area.style.opacity = '0';
		document.body.appendChild( area );
		area.select();
		try {
			document.execCommand( 'copy' );
		} catch ( e ) {}
		document.body.removeChild( area );
	}

	function copyText( text ) {
		if ( navigator.clipboard && window.isSecureContext ) {
			return navigator.clipboard.writeText( text ).catch( function () {
				fallbackCopy( text );
			} );
		}
		fallbackCopy( text );
		return Promise.resolve();
	}

	function flash( btn, label, done ) {
		var span = btn.querySelector( 'span' );
		if ( ! span ) {
			return;
		}
		span.textContent = done;
		window.setTimeout( function () {
			span.textContent = label;
		}, 1800 );
	}

	function initCopy( row ) {
		var btn = row.querySelector( '[data-dk-copy-page]' );
		var md = row.getAttribute( 'data-dk-md' );
		if ( ! btn ) {
			return;
		}
		btn.addEventListener( 'click', function () {
			var label = row.getAttribute( 'data-dk-copy-label' ) || 'Copy page';
			var done = row.getAttribute( 'data-dk-copied' ) || 'Copied';
			var body = document.querySelector( '.dk-doc__content' );
			var local = function () {
				return copyText( body ? body.innerText : '' );
			};
			if ( md && window.fetch ) {
				fetch( md, { credentials: 'same-origin' } )
					.then( function ( r ) {
						return r.ok ? r.text() : Promise.reject( new Error( 'bad' ) );
					} )
					.then( copyText, local )
					.then( function () {
						flash( btn, label, done );
					} );
			} else {
				local().then( function () {
					flash( btn, label, done );
				} );
			}
		} );
	}

	function initListen( row ) {
		var play = row.querySelector( '[data-dk-listen]' );
		var speedBtn = row.querySelector( '[data-dk-speed]' );
		var synth = window.speechSynthesis;
		var speeds = [ 1, 1.25, 1.5, 2, 0.75 ];
		var at = 0;
		var talking = false;
		if ( ! play || ! synth || 'undefined' === typeof window.SpeechSynthesisUtterance ) {
			return;
		}
		play.hidden = false;
		if ( speedBtn ) {
			speedBtn.hidden = false;
		}

		function label( on ) {
			var span = play.querySelector( 'span' );
			if ( span ) {
				span.textContent = on ? play.getAttribute( 'data-dk-stop' ) : play.getAttribute( 'data-dk-play' );
			}
			play.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
		}

		function stop() {
			talking = false;
			synth.cancel();
			label( false );
		}

		function start() {
			var body = document.querySelector( '.dk-doc__content' );
			var title = document.querySelector( '.dk-doc__main h1, h1' );
			var text = ( title ? title.textContent + '. ' : '' ) + ( body ? body.innerText : '' );
			var parts = text.replace( /\s+/g, ' ' ).match( /[^.!?]+[.!?]*\s*/g ) || [ text ];
			var i = 0;
			var chunk = '';
			var queue = [];
			for ( i = 0; i < parts.length; i++ ) {
				if ( ( chunk + parts[ i ] ).length > 220 && chunk ) {
					queue.push( chunk );
					chunk = '';
				}
				chunk += parts[ i ];
			}
			if ( chunk ) {
				queue.push( chunk );
			}
			talking = true;
			label( true );
			queue.forEach( function ( piece, n ) {
				var u = new window.SpeechSynthesisUtterance( piece );
				u.rate = speeds[ at ];
				u.lang = document.documentElement.lang || 'en';
				if ( n === queue.length - 1 ) {
					u.onend = stop;
				}
				u.onerror = function () {
					if ( talking ) {
						stop();
					}
				};
				synth.speak( u );
			} );
		}

		play.addEventListener( 'click', function () {
			if ( talking ) {
				stop();
			} else {
				start();
			}
		} );
		if ( speedBtn ) {
			speedBtn.addEventListener( 'click', function () {
				var was = talking;
				at = ( at + 1 ) % speeds.length;
				speedBtn.textContent = speeds[ at ] + '×';
				if ( was ) {
					stop();
					start();
				}
			} );
		}
		window.addEventListener( 'pagehide', function () {
			synth.cancel();
		} );
	}

	function initToc( toc ) {
		var title = toc.querySelector( '.dk-toc__title' );
		var small = window.matchMedia ? window.matchMedia( '(max-width: 900px)' ) : null;
		var btn;
		if ( ! title || ! toc.classList.contains( 'is-collapsible' ) ) {
			return;
		}
		btn = document.createElement( 'button' );
		btn.type = 'button';
		btn.className = 'dk-toc__toggle';
		btn.setAttribute( 'aria-expanded', 'false' );
		btn.textContent = title.textContent;
		title.textContent = '';
		title.appendChild( btn );
		toc.classList.add( 'is-closed' );
		btn.addEventListener( 'click', function () {
			var closed = toc.classList.toggle( 'is-closed' );
			btn.setAttribute( 'aria-expanded', closed ? 'false' : 'true' );
		} );
		if ( small && ! small.matches ) {
			toc.classList.remove( 'is-closed' );
			btn.setAttribute( 'aria-expanded', 'true' );
		}
	}

	ready( function () {
		var i;
		var rows = document.querySelectorAll( '[data-dk-actions]' );
		var tocs = document.querySelectorAll( '.dk-toc' );
		for ( i = 0; i < rows.length; i++ ) {
			initCopy( rows[ i ] );
			initListen( rows[ i ] );
		}
		for ( i = 0; i < tocs.length; i++ ) {
			initToc( tocs[ i ] );
		}
	} );
}() );
