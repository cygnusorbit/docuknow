/* DocuKnow: move Categories into a flyout under Documentation. Without this script both stay listed. */
( function () {
	var menu = document.querySelector( '#toplevel_page_docuknow .wp-submenu' );
	if ( ! menu ) {
		return;
	}
	function item( slug ) {
		var a = menu.querySelector( 'a[href$="page=' + slug + '"]' );
		return a ? a.parentNode : null;
	}
	var parent = item( 'docuknow-docs' );
	var child = item( 'docuknow-categories' );
	if ( ! parent || ! child ) {
		return;
	}
	var list = document.createElement( 'ul' );
	list.className = 'dk-flyout';
	list.appendChild( child );
	parent.appendChild( list );
	parent.classList.add( 'dk-has-flyout' );
	if ( child.classList.contains( 'current' ) ) {
		parent.classList.add( 'current' );
	}
} )();
