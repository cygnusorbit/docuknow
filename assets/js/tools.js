/**
 * Import / Export tabs: two levels of tabs, the export scope selector and the file name in the upload box.
 * Plain ES5, no build step. Without JavaScript every panel except the hidden ones stays as printed.
 */
( function () {
	'use strict';

	var root = document.querySelector( '[data-ie-root]' );
	if ( ! root ) {
		return;
	}

	function activate( group, name ) {
		var nav = root.querySelector( '[data-ie-nav="' + group + '"]' );
		var panels = root.querySelectorAll( '[data-ie-in="' + group + '"]' );
		var tabs = nav ? nav.querySelectorAll( '[data-ie-tab]' ) : [];
		var i;
		for ( i = 0; i < tabs.length; i++ ) {
			var on = tabs[ i ].getAttribute( 'data-ie-tab' ) === name;
			tabs[ i ].classList.toggle( 'is-active', on );
			tabs[ i ].setAttribute( 'aria-selected', on ? 'true' : 'false' );
		}
		for ( i = 0; i < panels.length; i++ ) {
			panels[ i ].hidden = panels[ i ].getAttribute( 'data-ie-panel' ) !== name;
		}
	}

	function first( group ) {
		var nav = root.querySelector( '[data-ie-nav="' + group + '"]' );
		return nav ? nav.querySelector( '[data-ie-tab]' ).getAttribute( 'data-ie-tab' ) : '';
	}

	var navs = root.querySelectorAll( '[data-ie-nav]' );
	var i;
	for ( i = 0; i < navs.length; i++ ) {
		navs[ i ].addEventListener( 'click', function ( e ) {
			var btn = e.target.closest ? e.target.closest( '[data-ie-tab]' ) : null;
			if ( btn ) {
				activate( this.getAttribute( 'data-ie-nav' ), btn.getAttribute( 'data-ie-tab' ) );
			}
		} );
	}

	var topPanels = root.querySelectorAll( '[data-ie-in="top"]' );
	var current = 'import';
	for ( i = 0; i < topPanels.length; i++ ) {
		if ( ! topPanels[ i ].hidden ) {
			current = topPanels[ i ].getAttribute( 'data-ie-panel' );
		}
	}
	activate( 'top', current );
	activate( 'import', first( 'import' ) );
	activate( 'export', first( 'export' ) );

	var scope = root.querySelector( '[data-ie-scope]' );
	function syncScope() {
		var rows = root.querySelectorAll( '[data-ie-when]' );
		for ( var r = 0; r < rows.length; r++ ) {
			rows[ r ].hidden = rows[ r ].getAttribute( 'data-ie-when' ) !== scope.value;
		}
	}
	if ( scope ) {
		scope.addEventListener( 'change', syncScope );
		syncScope();
	}

	var typeSelect = root.querySelector( '[data-ie-type-select]' );
	function syncType() {
		var boxes = root.querySelectorAll( '[data-ie-type]' );
		for ( var b = 0; b < boxes.length; b++ ) {
			boxes[ b ].hidden = boxes[ b ].getAttribute( 'data-ie-type' ) !== typeSelect.value;
		}
	}
	if ( typeSelect ) {
		typeSelect.addEventListener( 'change', syncType );
		syncType();
	}

	var importType = root.querySelector( '[data-ie-import-type]' );
	var sample = root.querySelector( '[data-ie-sample]' );
	if ( importType && sample ) {
		importType.addEventListener( 'change', function () {
			sample.setAttribute( 'href', sample.getAttribute( 'data-ie-sample' ) + '&type=' + encodeURIComponent( importType.value ) );
		} );
	}

	var files = root.querySelectorAll( '[data-ie-file]' );
	for ( i = 0; i < files.length; i++ ) {
		files[ i ].addEventListener( 'change', function () {
			var label = this.parentNode.querySelector( '[data-ie-filename]' );
			if ( label && this.files && this.files[ 0 ] ) {
				label.textContent = this.files[ 0 ].name;
			}
		} );
	}
}() );
