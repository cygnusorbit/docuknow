/**
 * Doc categories screen: search, bulk delete, drag to reorder, slide-over add/edit. Plain ES5.
 */
( function () {
	'use strict';

	var root = document.querySelector( '[data-dkc]' );
	if ( ! root || ! window.dkCats ) {
		return;
	}
	var cfg = window.dkCats;
	cfg.presetKb = parseInt( cfg.presetKb, 10 ) || 0;
	var body = root.querySelector( '[data-dkc-body]' );
	var panel = root.querySelector( '[data-dkc-panel]' );
	var overlay = root.querySelector( '[data-dkc-overlay]' );
	var form = root.querySelector( '[data-dkc-form]' );
	var errorBox = root.querySelector( '[data-dkc-error]' );
	var lastFocus = null;

	function post( data ) {
		var fd = new window.FormData();
		fd.append( 'nonce', cfg.nonce );
		fd.append( 'mode', cfg.mode );
		Object.keys( data ).forEach( function ( k ) {
			fd.append( k, data[ k ] );
		} );
		return window.fetch( cfg.ajax, { method: 'POST', credentials: 'same-origin', body: fd } ).then( function ( r ) {
			return r.json();
		} );
	}

	function open( mode, row, parentId ) {
		lastFocus = document.activeElement;
		form.reset();
		errorBox.hidden = true;
		form.elements.id.value = row && mode === 'edit' ? row.getAttribute( 'data-dkc-row' ) : '0';
		root.querySelector( '[data-dkc-title]' ).textContent = mode === 'edit' ? cfg.editTitle : cfg.addTitle;
		root.querySelector( '[data-dkc-submit]' ).textContent = mode === 'edit' ? cfg.editBtn : cfg.addBtn;
		if ( mode === 'edit' && row ) {
			form.elements.name.value = row.getAttribute( 'data-name' );
			form.elements.slug.value = row.getAttribute( 'data-slug' );
			form.elements.order.value = row.getAttribute( 'data-order' );
			if ( form.elements.parent ) {
				form.elements.parent.value = row.getAttribute( 'data-parent' );
			}
			if ( form.elements.kb ) {
				form.elements.kb.value = row.getAttribute( 'data-kb' ) || '0';
			}
			var picked = ( row.getAttribute( 'data-cats' ) || '' ).split( ',' );
			Array.prototype.forEach.call( form.querySelectorAll( '[data-dkc-cat]' ), function ( c ) {
				c.checked = picked.indexOf( c.value ) !== -1;
			} );
			form.elements.description.value = row.getAttribute( 'data-desc' );
		} else if ( parentId && form.elements.parent ) {
			form.elements.parent.value = parentId;
		} else if ( cfg.presetKb && form.elements.kb && mode === 'preset' ) {
			form.elements.kb.value = cfg.presetKb;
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

	document.querySelector( '[data-dkc-new]' ).addEventListener( 'click', function ( e ) {
		e.preventDefault();
		open( 'add', null, 0 );
	} );

	var scheme = root.closest( '.dkx' );
	document.querySelector( '[data-dkc-scheme]' ).addEventListener( 'click', function () {
		var dark = scheme.getAttribute( 'data-dk-scheme' ) !== 'dark';
		scheme.setAttribute( 'data-dk-scheme', dark ? 'dark' : 'light' );
	} );

	function syncApply() {
		root.querySelector( '[data-dkc-apply]' ).disabled = ! root.querySelector( '[data-dkc-check]:checked' ) || ! root.querySelector( '[data-dkc-bulk]' ).value;
	}
	root.addEventListener( 'change', syncApply );

	root.addEventListener( 'click', function ( e ) {
		var t = e.target.closest ? e.target.closest( 'button' ) : null;
		var row = e.target.closest ? e.target.closest( '[data-dkc-row]' ) : null;
		if ( ! t ) {
			return;
		}
		if ( t.hasAttribute( 'data-dkc-close' ) ) {
			close();
		} else if ( t.hasAttribute( 'data-dkc-edit' ) && row ) {
			open( 'edit', row, 0 );
		} else if ( t.hasAttribute( 'data-dkc-sub' ) && row ) {
			open( 'add', null, row.getAttribute( 'data-dkc-row' ) );
		} else if ( t.hasAttribute( 'data-dkc-del' ) && row ) {
			if ( window.confirm( cfg.confirm ) ) {
				post( { action: 'docuknow_cat_delete', ids: row.getAttribute( 'data-dkc-row' ) } ).then( function () {
					window.location.reload();
				} );
			}
		} else if ( t.hasAttribute( 'data-dkc-apply' ) ) {
			var ids = Array.prototype.map.call( root.querySelectorAll( '[data-dkc-check]:checked' ), function ( c ) {
				return c.value;
			} );
			if ( root.querySelector( '[data-dkc-bulk]' ).value === 'delete' && ids.length && window.confirm( cfg.confirm ) ) {
				post( { action: 'docuknow_cat_delete', ids: ids.join( ',' ) } ).then( function () {
					window.location.reload();
				} );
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
		var data = { action: 'docuknow_cat_save' };
		Array.prototype.forEach.call( form.elements, function ( el ) {
			if ( el.name ) {
				data[ el.name ] = el.value;
			}
		} );
		data.cats = Array.prototype.map.call( form.querySelectorAll( '[data-dkc-cat]:checked' ), function ( c ) {
			return c.value;
		} ).join( ',' );
		post( data ).then( function ( res ) {
			if ( res && res.success ) {
				window.location.reload();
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
			var hay = ( row.getAttribute( 'data-name' ) + ' ' + row.getAttribute( 'data-slug' ) ).toLowerCase();
			row.hidden = q !== '' && hay.indexOf( q ) === -1;
		} );
	} );

	root.querySelector( '[data-dkc-all]' ).addEventListener( 'change', function () {
		var on = this.checked;
		Array.prototype.forEach.call( root.querySelectorAll( '[data-dkc-check]' ), function ( c ) {
			c.checked = on;
		} );
	} );

	var dragged = null;
	body.addEventListener( 'dragstart', function ( e ) {
		dragged = e.target.closest ? e.target.closest( '[data-dkc-row]' ) : null;
		if ( dragged ) {
			dragged.classList.add( 'is-dragging' );
			e.dataTransfer.effectAllowed = 'move';
			try {
				e.dataTransfer.setData( 'text/plain', dragged.getAttribute( 'data-dkc-row' ) );
			} catch ( err ) {
				/* Some browsers need data set. */
			}
		}
	} );
	body.addEventListener( 'dragover', function ( e ) {
		var over = e.target.closest ? e.target.closest( '[data-dkc-row]' ) : null;
		if ( ! dragged || ! over || over === dragged || over.getAttribute( 'data-parent' ) !== dragged.getAttribute( 'data-parent' ) ) {
			return;
		}
		e.preventDefault();
		var r = over.getBoundingClientRect();
		if ( e.clientY < r.top + r.height / 2 ) {
			over.parentNode.insertBefore( dragged, over );
		} else {
			over.parentNode.insertBefore( dragged, over.nextSibling );
		}
	} );
	body.addEventListener( 'dragend', function () {
		if ( ! dragged ) {
			return;
		}
		var parent = dragged.getAttribute( 'data-parent' );
		var ids = Array.prototype.filter.call( body.querySelectorAll( '[data-dkc-row]' ), function ( r ) {
			return r.getAttribute( 'data-parent' ) === parent;
		} ).map( function ( r ) {
			return r.getAttribute( 'data-dkc-row' );
		} );
		dragged.classList.remove( 'is-dragging' );
		dragged = null;
		post( { action: 'docuknow_cat_order', ids: ids.join( ',' ) } );
	} );

	if ( cfg.presetKb && cfg.mode === 'cat' ) {
		open( 'preset', null, 0 );
	}
}() );
