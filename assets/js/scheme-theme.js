/**
 * Light or dark follows the theme: reads the page background the theme paints behind DocuKnow and sets
 * every DocuKnow output to dark when that background is dark. Re-checks when the theme or the device changes
 * its color mode. No switch, no setting. Plain ES5.
 */
( function () {
	'use strict';

	var pending = false;

	function parse( value ) {
		var m = /rgba?\(\s*(\d+(?:\.\d+)?)[ ,]+(\d+(?:\.\d+)?)[ ,]+(\d+(?:\.\d+)?)(?:[ ,\/]+(\d*\.?\d+%?))?\s*\)/.exec( value || '' );
		var a;
		if ( ! m ) {
			return null;
		}
		a = undefined === m[ 4 ] ? 1 : ( '%' === m[ 4 ].slice( -1 ) ? parseFloat( m[ 4 ] ) / 100 : parseFloat( m[ 4 ] ) );
		return { r: parseFloat( m[ 1 ] ), g: parseFloat( m[ 2 ] ), b: parseFloat( m[ 3 ] ), a: a };
	}

	function luminance( c ) {
		var ch = [ c.r, c.g, c.b ].map( function ( v ) {
			v = v / 255;
			return v <= 0.03928 ? v / 12.92 : Math.pow( ( v + 0.055 ) / 1.055, 2.4 );
		} );
		return 0.2126 * ch[ 0 ] + 0.7152 * ch[ 1 ] + 0.0722 * ch[ 2 ];
	}

	function themeBackground( start ) {
		var node = start;
		var c;
		while ( node && node.nodeType === 1 ) {
			c = parse( window.getComputedStyle( node ).backgroundColor );
			if ( c && c.a > 0.5 ) {
				return c;
			}
			node = node.parentElement;
		}
		return { r: 255, g: 255, b: 255, a: 1 };
	}

	function update() {
		var roots = document.querySelectorAll( '.dk[data-dk-scheme]:not([data-dk-scheme-fixed])' );
		var i;
		var value;
		pending = false;
		for ( i = 0; i < roots.length; i++ ) {
			value = luminance( themeBackground( roots[ i ].parentElement ) ) < 0.4 ? 'dark' : 'light';
			if ( roots[ i ].getAttribute( 'data-dk-scheme' ) !== value ) {
				roots[ i ].setAttribute( 'data-dk-scheme', value );
			}
		}
	}

	function schedule() {
		if ( pending ) {
			return;
		}
		pending = true;
		( window.requestAnimationFrame || window.setTimeout )( update );
	}

	function init() {
		var opts = { attributes: true, attributeFilter: [ 'class', 'style', 'data-theme', 'data-color-scheme', 'data-bs-theme' ] };
		var mq = window.matchMedia ? window.matchMedia( '(prefers-color-scheme: dark)' ) : null;
		update();
		if ( window.MutationObserver ) {
			new window.MutationObserver( schedule ).observe( document.documentElement, opts );
			new window.MutationObserver( schedule ).observe( document.body, opts );
		}
		if ( mq ) {
			if ( mq.addEventListener ) {
				mq.addEventListener( 'change', schedule );
			} else if ( mq.addListener ) {
				mq.addListener( schedule );
			}
		}
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );
