/**
 * Adds the "DocuKnow UI" button next to the heading of a classic list screen. Plain ES5.
 */
( function () {
	'use strict';

	if ( ! window.docuknowBridge ) {
		return;
	}
	var heading = document.querySelector( '.wrap > h1' );
	if ( ! heading ) {
		return;
	}
	var link = document.createElement( 'a' );
	link.className = 'page-title-action dk-classic-bridge';
	link.href = window.docuknowBridge.url;
	link.textContent = window.docuknowBridge.label;
	var anchor = heading;
	var next = heading.nextElementSibling;
	while ( next && next.classList.contains( 'page-title-action' ) ) {
		anchor = next;
		next = next.nextElementSibling;
	}
	anchor.parentNode.insertBefore( link, anchor.nextSibling );
}() );
