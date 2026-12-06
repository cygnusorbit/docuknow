/**
 * Quick Setup wizard: moves between steps without reloading. Plain ES5.
 */
( function () {
	'use strict';

	var root = document.querySelector( '[data-dkx-wizard]' );
	if ( ! root ) {
		return;
	}
	var steps = root.querySelectorAll( '[data-dkx-step]' );
	var tabs = root.querySelectorAll( '[data-dkx-step-tab]' );
	var prev = root.querySelector( '[data-dkx-prev]' );
	var next = root.querySelector( '[data-dkx-next]' );
	var total = steps.length;
	var current = parseInt( root.getAttribute( 'data-step' ), 10 ) || 1;

	function show( n ) {
		var i;
		current = Math.max( 1, Math.min( total, n ) );
		for ( i = 0; i < steps.length; i++ ) {
			steps[ i ].hidden = parseInt( steps[ i ].getAttribute( 'data-dkx-step' ), 10 ) !== current;
		}
		for ( i = 0; i < tabs.length; i++ ) {
			var index = parseInt( tabs[ i ].getAttribute( 'data-dkx-step-tab' ), 10 );
			tabs[ i ].classList.toggle( 'is-active', index === current );
			tabs[ i ].classList.toggle( 'is-done', index < current );
		}
		prev.hidden = current === 1;
		next.hidden = current === total;
	}

	prev.addEventListener( 'click', function () {
		show( current - 1 );
	} );
	next.addEventListener( 'click', function () {
		show( current + 1 );
	} );
	show( current );
}() );
