/**
 * Visitor dark-mode switch. Applies light or dark to every DocuKnow output on the page and remembers the choice.
 */
( function () {
	'use strict';

	var KEY = 'dkScheme';

	function stored() {
		try {
			var value = window.localStorage.getItem( KEY );
			return 'light' === value || 'dark' === value ? value : '';
		} catch ( e ) {
			return '';
		}
	}

	function remember( value ) {
		try {
			window.localStorage.setItem( KEY, value );
		} catch ( e ) {
			/* Private mode or blocked storage: the choice lasts for this page only. */
		}
	}

	function systemDark() {
		return !! ( window.matchMedia && window.matchMedia( '(prefers-color-scheme: dark)' ).matches );
	}

	function configured() {
		var root = document.querySelector( '.dk[data-dk-scheme]:not([data-dk-scheme-fixed])' );
		var value = root ? root.getAttribute( 'data-dk-scheme' ) : '';
		if ( 'light' === value || 'dark' === value ) {
			return value;
		}
		return systemDark() ? 'dark' : 'light';
	}

	function apply( value ) {
		var roots = document.querySelectorAll( '.dk[data-dk-scheme]' );
		var boxes = document.querySelectorAll( '[data-dk-scheme-toggle]' );
		var i;
		for ( i = 0; i < roots.length; i++ ) {
			if ( ! roots[ i ].hasAttribute( 'data-dk-scheme-fixed' ) ) {
				roots[ i ].setAttribute( 'data-dk-scheme', value );
			}
		}
		for ( i = 0; i < boxes.length; i++ ) {
			boxes[ i ].checked = 'dark' === value;
		}
	}

	document.addEventListener( 'DOMContentLoaded', function () {
		var boxes = document.querySelectorAll( '[data-dk-scheme-toggle]' );
		var i;
		if ( ! boxes.length ) {
			return;
		}
		apply( stored() || configured() );
		for ( i = 0; i < boxes.length; i++ ) {
			boxes[ i ].addEventListener( 'change', function ( event ) {
				var value = event.target.checked ? 'dark' : 'light';
				remember( value );
				apply( value );
			} );
		}
	} );
}() );
