/* Font fields: show the custom font name box only when "Custom font name" is chosen. */
( function () {
	'use strict';
	function wire( row ) {
		var pick = row.querySelector( 'select' );
		var box = row.querySelector( '.dkx-font-custom' );
		var note = row.parentNode.querySelector( '.dkx-font-custom-note' );
		if ( ! pick || ! box ) {
			return;
		}
		function sync() {
			box.hidden = 'custom' !== pick.value;
			if ( note ) {
				note.hidden = box.hidden;
			}
		}
		pick.addEventListener( 'change', sync );
		sync();
	}
	function init() {
		var rows = document.querySelectorAll( '[data-dkx-fontrow]' );
		for ( var i = 0; i < rows.length; i++ ) {
			wire( rows[ i ] );
		}
	}
	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );
