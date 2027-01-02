/**
 * Glossary screen: suggested terms (add with a definition, ignore, rescan). Plain ES5.
 */
( function () {
	'use strict';

	var card = document.querySelector( '[data-dkgs]' );
	if ( ! card || ! window.docuknowGloss ) {
		return;
	}
	var cfg = window.docuknowGloss;
	var product = card.getAttribute( 'data-product' );
	var errorBox = card.querySelector( '[data-dkgs-error]' );

	function post( data ) {
		var fd = new window.FormData();
		fd.append( 'nonce', cfg.nonce );
		fd.append( 'product', product );
		Object.keys( data ).forEach( function ( k ) {
			fd.append( k, data[ k ] );
		} );
		return window.fetch( cfg.ajax, { method: 'POST', credentials: 'same-origin', body: fd } ).then( function ( r ) {
			return r.json();
		} );
	}

	function busy( row, on ) {
		var buttons = row.querySelectorAll( 'button' );
		for ( var i = 0; i < buttons.length; i++ ) {
			buttons[ i ].disabled = on;
		}
	}

	function syncAdd( row ) {
		row.querySelector( '[data-dkgs-add]' ).disabled = ! row.querySelector( '[data-dkgs-def]' ).value.replace( /\s+/g, '' );
	}

	function failed( row ) {
		errorBox.textContent = card.getAttribute( 'data-error' );
		errorBox.hidden = false;
		if ( row ) {
			busy( row, false );
			syncAdd( row );
		}
	}

	function run( row, data, done ) {
		errorBox.hidden = true;
		busy( row, true );
		post( data ).then( function ( res ) {
			if ( res && res.success ) {
				done();
			} else {
				failed( row );
			}
		} ).catch( function () {
			failed( row );
		} );
	}

	card.addEventListener( 'input', function ( e ) {
		if ( e.target.hasAttribute && e.target.hasAttribute( 'data-dkgs-def' ) ) {
			syncAdd( e.target.closest( '[data-dkgs-row]' ) );
		}
	} );

	card.addEventListener( 'keydown', function ( e ) {
		if ( e.key === 'Enter' && e.target.hasAttribute && e.target.hasAttribute( 'data-dkgs-def' ) ) {
			e.preventDefault();
			var add = e.target.closest( '[data-dkgs-row]' ).querySelector( '[data-dkgs-add]' );
			if ( ! add.disabled ) {
				add.click();
			}
		}
	} );

	card.addEventListener( 'click', function ( e ) {
		var btn = e.target.closest ? e.target.closest( 'button' ) : null;
		if ( ! btn || ! card.contains( btn ) ) {
			return;
		}
		if ( btn.hasAttribute( 'data-dkgs-rescan' ) ) {
			btn.disabled = true;
			post( { action: 'docuknow_term_rescan' } ).then( function () {
				window.location.reload();
			} ).catch( function () {
				btn.disabled = false;
				failed( null );
			} );
			return;
		}
		var row = btn.closest( '[data-dkgs-row]' );
		if ( ! row ) {
			return;
		}
		var term = row.getAttribute( 'data-term' );
		if ( btn.hasAttribute( 'data-dkgs-add' ) ) {
			run( row, { action: 'docuknow_term_save', id: '0', name: term, definition: row.querySelector( '[data-dkgs-def]' ).value, on: '1' }, function () {
				window.location.reload();
			} );
		} else if ( btn.hasAttribute( 'data-dkgs-ignore' ) ) {
			run( row, { action: 'docuknow_term_ignore', term: term }, function () {
				row.parentNode.removeChild( row );
			} );
		}
	} );
}() );
