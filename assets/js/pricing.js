/**
 * Monthly / yearly switch for the pricing table.
 */
( function () {
	'use strict';

	function init( root ) {
		var input = root.querySelector( '[data-dk-billing] input' );
		if ( ! input ) {
			return;
		}
		function apply() {
			var mode = input.checked ? 'yearly' : 'monthly';
			Array.prototype.forEach.call( root.querySelectorAll( '[data-dk-price]' ), function ( node ) {
				node.hidden = node.getAttribute( 'data-dk-price' ) !== mode;
			} );
		}
		input.addEventListener( 'change', apply );
		apply();
	}

	function ready() {
		Array.prototype.forEach.call( document.querySelectorAll( '[data-dk-pricing]' ), init );
	}

	if ( 'loading' !== document.readyState ) {
		ready();
	} else {
		document.addEventListener( 'DOMContentLoaded', ready );
	}
}() );
