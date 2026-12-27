/**
 * DocuKnow admin modals: [data-dk-modal="id"] opens the dialog with that id; the close button,
 * a click outside the box or Escape closes it. Plain ES5.
 */
( function () {
	'use strict';

	document.addEventListener( 'click', function ( e ) {
		var t = e.target;
		var opener = t.closest ? t.closest( '[data-dk-modal]' ) : null;
		var dialog;
		if ( opener ) {
			dialog = document.getElementById( opener.getAttribute( 'data-dk-modal' ) );
			if ( dialog && dialog.showModal ) {
				dialog.showModal();
			}
			return;
		}
		if ( t.closest && t.closest( '[data-dk-modal-close]' ) ) {
			t.closest( 'dialog' ).close();
		} else if ( 'DIALOG' === t.tagName && t.classList.contains( 'dkc-modal' ) ) {
			// Only the backdrop reaches the dialog itself: its content covers the box.
			t.close();
		}
	} );
}() );
