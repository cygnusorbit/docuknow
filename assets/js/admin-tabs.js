/**
 * Settings tabs: show one panel at a time, driven by the URL hash. Without JavaScript every panel stays visible.
 * Plain ES5, no build step.
 */
( function () {
	'use strict';

	var tabs = document.querySelectorAll( '.dkx-tab[data-dkx-tab]' );
	var panels = document.querySelectorAll( '[data-dkx-panel]' );
	if ( ! tabs.length || ! panels.length ) {
		return;
	}

	var aliases = { layout: 'design', preview: 'design' };

	function show( key ) {
		var found = false;
		var i;
		if ( aliases[ key ] ) {
			key = aliases[ key ];
		}
		for ( i = 0; i < panels.length; i++ ) {
			if ( panels[ i ].getAttribute( 'data-dkx-panel' ) === key ) {
				found = true;
			}
		}
		if ( ! found ) {
			key = 'general';
		}
		for ( i = 0; i < panels.length; i++ ) {
			panels[ i ].hidden = panels[ i ].getAttribute( 'data-dkx-panel' ) !== key;
		}
		for ( i = 0; i < tabs.length; i++ ) {
			var on = tabs[ i ].getAttribute( 'data-dkx-tab' ) === key;
			tabs[ i ].classList.toggle( 'is-active', on );
			if ( on ) {
				tabs[ i ].setAttribute( 'aria-current', 'page' );
			} else {
				tabs[ i ].removeAttribute( 'aria-current' );
			}
		}
		// P272b: only the section holding the open tab stays expanded.
		var groups = document.querySelectorAll( '.dkx-group' );
		for ( i = 0; i < groups.length; i++ ) {
			groups[ i ].querySelector( 'details' ).open = !! groups[ i ].querySelector( '.dkx-tab.is-active' );
		}
	}

	function fromHash() {
		show( window.location.hash.replace( '#', '' ) || 'general' );
	}

	for ( var t = 0; t < tabs.length; t++ ) {
		tabs[ t ].addEventListener( 'click', function ( event ) {
			event.preventDefault();
			var key = this.getAttribute( 'data-dkx-tab' );
			if ( window.history && window.history.replaceState ) {
				window.history.replaceState( null, '', '#' + key );
			} else {
				window.location.hash = key;
			}
			show( key );
		} );
	}
	window.addEventListener( 'hashchange', fromHash );
	fromHash();

	// Collapsible cards: each card title toggles its content. State is remembered per card (best effort).
	( function collapsibleCards() {
		var cards = document.querySelectorAll( '.dkx-body__main .dkx-panel' );
		var store = {};
		var c;
		try {
			store = JSON.parse( window.localStorage.getItem( 'dkxCollapsed' ) || '{}' ) || {};
		} catch ( e ) {
			store = {};
		}
		function save() {
			try {
				window.localStorage.setItem( 'dkxCollapsed', JSON.stringify( store ) );
			} catch ( e ) {
				return;
			}
		}
		function setup( card, index ) {
			var title = card.querySelector( ':scope > h2' );
			var inner;
			var id;
			var open;
			if ( ! title ) {
				return;
			}
			id = ( card.getAttribute( 'data-dkx-panel' ) || '' ) + ':' + index;
			inner = document.createElement( 'div' );
			inner.className = 'dkx-panel__body';
			while ( title.nextSibling ) {
				inner.appendChild( title.nextSibling );
			}
			card.appendChild( inner );
			title.setAttribute( 'role', 'button' );
			title.setAttribute( 'tabindex', '0' );
			title.classList.add( 'dkx-panel__title' );
			function render( isOpen ) {
				inner.hidden = ! isOpen;
				card.classList.toggle( 'is-collapsed', ! isOpen );
				title.setAttribute( 'aria-expanded', isOpen ? 'true' : 'false' );
			}
			function toggle() {
				open = inner.hidden;
				render( open );
				if ( open ) {
					delete store[ id ];
				} else {
					store[ id ] = 1;
				}
				save();
			}
			render( ! store[ id ] );
			title.addEventListener( 'click', toggle );
			title.addEventListener( 'keydown', function ( event ) {
				if ( 'Enter' === event.key || ' ' === event.key ) {
					event.preventDefault();
					toggle();
				}
			} );
		}
		for ( c = 0; c < cards.length; c++ ) {
			setup( cards[ c ], c );
		}
	}() );
}() );
