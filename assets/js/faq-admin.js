( function () {
	'use strict';
	var wrap = document.querySelector( '[data-dkfaq]' );
	var tpl = document.getElementById( 'dkfaq-tpl' );
	if ( ! wrap || ! tpl ) { return; }

	function renumber() {
		var rows = wrap.querySelectorAll( '[data-dkfaq-row]' );
		Array.prototype.forEach.call( rows, function ( row, i ) {
			row.querySelector( 'input' ).name = 'docuknow_faq[' + i + '][q]';
			row.querySelector( 'textarea' ).name = 'docuknow_faq[' + i + '][a]';
		} );
	}

	document.addEventListener( 'click', function ( e ) {
		var t = e.target;
		if ( ! ( t instanceof Element ) ) { return; }
		var row = t.closest( '[data-dkfaq-row]' );
		if ( t.hasAttribute( 'data-dkfaq-add' ) ) {
			wrap.appendChild( tpl.content.cloneNode( true ) );
			renumber();
		} else if ( row && t.hasAttribute( 'data-dkfaq-del' ) ) {
			row.remove();
			renumber();
		} else if ( row && t.hasAttribute( 'data-dkfaq-up' ) && row.previousElementSibling ) {
			wrap.insertBefore( row, row.previousElementSibling );
			renumber();
		} else if ( row && t.hasAttribute( 'data-dkfaq-down' ) && row.nextElementSibling ) {
			wrap.insertBefore( row.nextElementSibling, row );
			renumber();
		}
	} );
}() );
