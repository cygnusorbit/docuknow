/**
 * Shared list screen script (Changelog, Pricing): search, bulk delete, switches, slide-over add/edit. Plain ES5.
 * Config comes from window.dkList: ajax, nonce, actions {save, del, toggle}, texts, fields (text inputs), switches.
 */
( function () {
	'use strict';

	var root = document.querySelector( '[data-dkc]' );
	if ( ! root || ! window.dkList ) {
		return;
	}
	var cfg = window.dkList;
	var body = root.querySelector( '[data-dkc-body]' );
	var panel = root.querySelector( '[data-dkc-panel]' );
	var overlay = root.querySelector( '[data-dkc-overlay]' );
	var form = root.querySelector( '[data-dkc-form]' );
	var errorBox = root.querySelector( '[data-dkc-error]' );
	var apply = root.querySelector( '[data-dkc-apply]' );
	var lastFocus = null;
	var pendingReload = false;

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

	function reload() {
		window.location.reload();
	}

	function copy( button ) {
		var text = button.getAttribute( 'data-dkc-copy' );
		var label = button.getAttribute( 'data-label' ) || button.textContent;
		button.setAttribute( 'data-label', label );

		function done() {
			button.textContent = cfg.copied || label;
			window.setTimeout( function () {
				button.textContent = label;
			}, 1500 );
		}

		function fallback() {
			var box = document.createElement( 'textarea' );
			box.value = text;
			box.setAttribute( 'readonly', '' );
			box.style.position = 'fixed';
			box.style.opacity = '0';
			document.body.appendChild( box );
			box.select();
			try {
				document.execCommand( 'copy' );
				done();
			} catch ( err ) {
				/* Nothing more to try. */
			}
			document.body.removeChild( box );
		}

		if ( window.navigator.clipboard && window.navigator.clipboard.writeText ) {
			window.navigator.clipboard.writeText( text ).then( done, fallback );
		} else {
			fallback();
		}
	}

	function open( row ) {
		lastFocus = document.activeElement;
		form.reset();
		errorBox.hidden = true;
		pendingReload = false;
		form.elements.id.value = row ? row.getAttribute( 'data-dkc-row' ) : '0';
		root.querySelector( '[data-dkc-title]' ).textContent = row ? cfg.editTitle : cfg.addTitle;
		root.querySelector( '[data-dkc-submit]' ).textContent = row ? cfg.editBtn : cfg.addBtn;
		if ( row ) {
			cfg.fields.forEach( function ( name ) {
				form.elements[ name ].value = row.getAttribute( 'data-f-' + name ) || '';
			} );
			cfg.switches.forEach( function ( name ) {
				form.elements[ name ].checked = row.getAttribute( 'data-f-' + name ) === '1';
			} );
		}
		form.dispatchEvent( new window.CustomEvent( 'dkc-open' ) );
		if ( ! row && cfg.nextVersion && form.elements.version ) {
			form.elements.version.value = cfg.nextVersion;
		}
		panel.hidden = false;
		overlay.hidden = false;
		form.elements[ cfg.fields[ 0 ] ].focus();
	}

	function close() {
		panel.hidden = true;
		overlay.hidden = true;
		if ( pendingReload ) {
			reload();
			return;
		}
		if ( lastFocus && lastFocus.focus ) {
			lastFocus.focus();
		}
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
			var field = t.getAttribute( 'data-dkg-toggle' );
			row.setAttribute( 'data-f-' + field, t.checked ? '1' : '0' );
			post( { action: cfg.actions.toggle, id: row.getAttribute( 'data-dkc-row' ), field: field, on: t.checked ? '1' : '' } ).then( function ( res ) {
				if ( ! res || ! res.success || ( res.data && res.data.notice ) ) {
					t.checked = res && res.data && res.data.notice ? false : ! t.checked;
					row.setAttribute( 'data-f-' + field, t.checked ? '1' : '0' );
					if ( res && res.data && res.data.notice ) {
						window.alert( res.data.notice );
					}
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
		if ( t.hasAttribute( 'data-dkc-copy' ) ) {
			copy( t );
		} else if ( t.hasAttribute( 'data-dkc-close' ) ) {
			close();
		} else if ( t.hasAttribute( 'data-dkc-edit' ) && row ) {
			open( row );
		} else if ( t.hasAttribute( 'data-dkc-del' ) && row ) {
			if ( window.confirm( cfg.confirm ) ) {
				post( { action: cfg.actions.del, ids: row.getAttribute( 'data-dkc-row' ) } ).then( reload );
			}
		} else if ( t.hasAttribute( 'data-dkc-apply' ) ) {
			var ids = Array.prototype.map.call( root.querySelectorAll( '[data-dkc-check]:checked' ), function ( c ) {
				return c.value;
			} );
			if ( root.querySelector( '[data-dkc-bulk]' ).value === 'delete' && ids.length && window.confirm( cfg.confirm ) ) {
				post( { action: cfg.actions.del, ids: ids.join( ',' ) } ).then( reload );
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
		var data = { action: cfg.actions.save, id: form.elements.id.value };
		cfg.fields.forEach( function ( name ) {
			data[ name ] = form.elements[ name ].value;
		} );
		cfg.switches.forEach( function ( name ) {
			data[ name ] = form.elements[ name ].checked ? '1' : '';
		} );
		post( data ).then( function ( res ) {
			if ( res && res.success && res.data && res.data.notice ) {
				pendingReload = true;
				errorBox.textContent = res.data.notice;
				errorBox.hidden = false;
				return;
			}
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
			row.hidden = q !== '' && ( row.getAttribute( 'data-hay' ) || '' ).toLowerCase().indexOf( q ) === -1;
		} );
	} );

	root.querySelector( '[data-dkc-all]' ).addEventListener( 'change', function () {
		var on = this.checked;
		Array.prototype.forEach.call( root.querySelectorAll( '[data-dkc-check]' ), function ( c ) {
			c.checked = on;
		} );
	} );

	if ( cfg.actions.order ) {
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
			if ( ! dragged || ! over || over === dragged ) {
				return;
			}
			e.preventDefault();
			var r = over.getBoundingClientRect();
			over.parentNode.insertBefore( dragged, e.clientY < r.top + r.height / 2 ? over : over.nextSibling );
		} );
		body.addEventListener( 'dragend', function () {
			if ( ! dragged ) {
				return;
			}
			var ids = Array.prototype.map.call( body.querySelectorAll( '[data-dkc-row]' ), function ( r ) {
				return r.getAttribute( 'data-dkc-row' );
			} );
			dragged.classList.remove( 'is-dragging' );
			dragged = null;
			post( { action: cfg.actions.order, ids: ids.join( ',' ) } );
		} );
	}
}() );
