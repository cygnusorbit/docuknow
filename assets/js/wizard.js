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
	// P349: "Proceed" saves what was filled in on this step. The server then opens the next step.
	var dirty = {};
	function mark( event ) {
		var section = event.target.closest( '[data-dkx-step]' );
		if ( section ) {
			dirty[ section.getAttribute( 'data-dkx-step' ) ] = true;
		}
	}
	root.addEventListener( 'input', mark );
	root.addEventListener( 'change', mark );

	function pending( section ) {
		var form = section.querySelector( 'form' );
		if ( ! form || ! form.querySelector( 'button[type="submit"]' ) ) {
			return null;
		}
		var title = form.querySelector( 'input[name="doc_title"]' );
		if ( title ) {
			var category = form.querySelector( 'input[name="category"]' );
			return title.value.trim() || category.value.trim() ? form : null;
		}
		if ( form.querySelector( 'input[name="series"]' ) ) {
			return dirty[ section.getAttribute( 'data-dkx-step' ) ] ? form : null;
		}
		return form.querySelector( 'input[type="checkbox"]:checked' ) ? form : null;
	}

	next.addEventListener( 'click', function () {
		var section = root.querySelector( '[data-dkx-step="' + current + '"]' );
		var form = section ? pending( section ) : null;
		if ( ! form ) {
			show( current + 1 );
			return;
		}
		if ( ! form.checkValidity() ) {
			form.reportValidity();
			return;
		}
		var flag = document.createElement( 'input' );
		flag.type = 'hidden';
		flag.name = 'next';
		flag.value = '1';
		form.appendChild( flag );
		next.disabled = true;
		form.querySelector( 'button[type="submit"]' ).click();
	} );
	// Coming back with the browser's Back button must not leave the button locked.
	window.addEventListener( 'pageshow', function () {
		next.disabled = false;
	} );
	show( current );

	// The colour box follows the chosen look until the owner switches on their own colour.
	var own = root.querySelector( 'input[name="own_color"]' );
	var color = root.querySelector( 'input[name="primary"]' );
	root.addEventListener( 'change', function ( event ) {
		if ( event.target.name === 'series' && own && color && ! own.checked ) {
			color.value = event.target.getAttribute( 'data-color' );
		}
	} );
	if ( own && color ) {
		color.addEventListener( 'input', function () {
			own.checked = true;
		} );
	}
}() );
