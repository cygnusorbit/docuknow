/**
 * Glossary screen: search, bulk delete, toggle, slide-over add/edit. Plain ES5.
 */
( function () {
	'use strict';

	var root = document.querySelector( '[data-dkc]' );
	if ( ! root || ! window.dkGloss ) {
		return;
	}
	var cfg = window.dkGloss;
	var body = root.querySelector( '[data-dkc-body]' );
	var panel = root.querySelector( '[data-dkc-panel]' );
	var overlay = root.querySelector( '[data-dkc-overlay]' );
	var form = root.querySelector( '[data-dkc-form]' );
	var errorBox = root.querySelector( '[data-dkc-error]' );
	var apply = root.querySelector( '[data-dkc-apply]' );
	var lastFocus = null;

	function post( data ) {
		var fd = new window.FormData();
		fd.append( 'nonce', cfg.nonce );
		Object.keys( data ).forEach( function ( k ) {
			fd.append( k, data[ k ] );
		} );
		return window.fetch( cfg.ajax, { method: 'POST', credentials: 'same-origin', body: fd } ).then( function ( r ) {
			return r.json();
		} );
	}

	function open( row ) {
		lastFocus = document.activeElement;
		form.reset();
		errorBox.hidden = true;
		form.elements.id.value = row ? row.getAttribute( 'data-dkc-row' ) : '0';
		root.querySelector( '[data-dkc-title]' ).textContent = row ? cfg.editTitle : cfg.addTitle;
		root.querySelector( '[data-dkc-submit]' ).textContent = row ? cfg.editBtn : cfg.addBtn;
		if ( row ) {
			form.elements.name.value = row.getAttribute( 'data-name' );
			form.elements.definition.value = row.getAttribute( 'data-def' );
			form.elements.on.checked = row.getAttribute( 'data-on' ) === '1';
		}
		if ( form.elements.kb ) {
			form.elements.kb.value = row ? ( row.getAttribute( 'data-kb' ) || '' ) : '';
		}
		panel.hidden = false;
		overlay.hidden = false;
		form.elements.name.focus();
	}

	function close() {
		panel.hidden = true;
		overlay.hidden = true;
		if ( lastFocus && lastFocus.focus ) {
			lastFocus.focus();
		}
	}

	function reload() {
		window.location.reload();
	}

	function syncApply() {
		apply.disabled = ! root.querySelector( '[data-dkc-check]:checked' ) || ! root.querySelector( '[data-dkc-bulk]' ).value;
	}

	document.querySelector( '[data-dkc-new]' ).addEventListener( 'click', function ( e ) {
		e.preventDefault();
		open( null );
	} );

	var scheme = root.closest( '.dkx' );
	document.querySelector( '[data-dkc-scheme]' ).addEventListener( 'click', function () {
		scheme.setAttribute( 'data-dk-scheme', scheme.getAttribute( 'data-dk-scheme' ) === 'dark' ? 'light' : 'dark' );
	} );

	root.addEventListener( 'change', function ( e ) {
		var t = e.target;
		if ( t.hasAttribute && t.hasAttribute( 'data-dkg-toggle' ) ) {
			var row = t.closest( '[data-dkc-row]' );
			row.setAttribute( 'data-on', t.checked ? '1' : '0' );
			post( { action: 'docuknow_term_toggle', id: row.getAttribute( 'data-dkc-row' ), on: t.checked ? '1' : '' } ).then( function ( res ) {
				if ( ! res || ! res.success ) {
					t.checked = ! t.checked;
					row.setAttribute( 'data-on', t.checked ? '1' : '0' );
				}
			} );
		}
		syncApply();
	} );

	root.addEventListener( 'click', function ( e ) {
		var t = e.target.closest ? e.target.closest( 'button' ) : null;
		var row = e.target.closest ? e.target.closest( '[data-dkc-row]' ) : null;
		if ( ! t ) {
			return;
		}
		if ( t.hasAttribute( 'data-dkc-close' ) ) {
			close();
		} else if ( t.hasAttribute( 'data-dkc-edit' ) && row ) {
			open( row );
		} else if ( t.hasAttribute( 'data-dkc-del' ) && row ) {
			if ( window.confirm( cfg.confirm ) ) {
				post( { action: 'docuknow_term_delete', ids: row.getAttribute( 'data-dkc-row' ) } ).then( reload );
			}
		} else if ( t.hasAttribute( 'data-dkc-apply' ) ) {
			var ids = Array.prototype.map.call( root.querySelectorAll( '[data-dkc-check]:checked' ), function ( c ) {
				return c.value;
			} );
			if ( root.querySelector( '[data-dkc-bulk]' ).value === 'delete' && ids.length && window.confirm( cfg.confirm ) ) {
				post( { action: 'docuknow_term_delete', ids: ids.join( ',' ) } ).then( reload );
			}
		}
	} );
	overlay.addEventListener( 'click', close );
	document.addEventListener( 'keydown', function ( e ) {
		if ( e.key === 'Escape' && ! panel.hidden ) {
			close();
		}
	} );

	form.addEventListener( 'submit', function ( e ) {
		e.preventDefault();
		post( {
			action: 'docuknow_term_save',
			id: form.elements.id.value,
			name: form.elements.name.value,
			definition: form.elements.definition.value,
			product: form.elements.product ? form.elements.product.value : '',
			kb: form.elements.kb ? form.elements.kb.value : '',
			on: form.elements.on.checked ? '1' : ''
		} ).then( function ( res ) {
			if ( res && res.success ) {
				reload();
				return;
			}
			errorBox.textContent = res && res.data && res.data.message ? res.data.message : cfg.error;
			errorBox.hidden = false;
		} ).catch( function () {
			errorBox.textContent = cfg.error;
			errorBox.hidden = false;
		} );
	} );

	root.querySelector( '[data-dkc-search]' ).addEventListener( 'input', function () {
		var q = this.value.toLowerCase();
		Array.prototype.forEach.call( body.querySelectorAll( '[data-dkc-row]' ), function ( row ) {
			var hay = ( row.getAttribute( 'data-name' ) + ' ' + row.getAttribute( 'data-def' ) ).toLowerCase();
			row.hidden = q !== '' && hay.indexOf( q ) === -1;
		} );
	} );

	root.querySelector( '[data-dkc-all]' ).addEventListener( 'change', function () {
		var on = this.checked;
		Array.prototype.forEach.call( root.querySelectorAll( '[data-dkc-check]' ), function ( c ) {
			c.checked = on;
		} );
	} );
}() );
