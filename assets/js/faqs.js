/**
 * FAQs screen: search, bulk delete, on/off toggle, and a slide-over to add or edit a group. Plain ES5.
 */
( function () {
	'use strict';

	var root = document.querySelector( '[data-dkc]' );
	if ( ! root || ! window.dkFaqs ) {
		return;
	}
	var cfg = window.dkFaqs;
	var body = root.querySelector( '[data-dkc-body]' );
	var panel = root.querySelector( '[data-dkc-panel]' );
	var overlay = root.querySelector( '[data-dkc-overlay]' );
	var form = root.querySelector( '[data-dkc-form]' );
	var errorBox = root.querySelector( '[data-dkc-error]' );
	var list = root.querySelector( '[data-dkfq-items]' );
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

	function reload() {
		window.location.reload();
	}

	function el( tag, cls, text ) {
		var n = document.createElement( tag );
		if ( cls ) {
			n.className = cls;
		}
		if ( text ) {
			n.textContent = text;
		}
		return n;
	}

	function addItem( q, a ) {
		var box = el( 'div', 'dkfq-item' );
		box.setAttribute( 'data-dkfq-item', '' );
		var qi = el( 'input' );
		qi.type = 'text';
		qi.placeholder = cfg.q;
		qi.value = q || '';
		qi.setAttribute( 'data-dkfq-q', '' );
		qi.setAttribute( 'aria-label', cfg.q );
		var ai = el( 'textarea' );
		ai.rows = 4;
		ai.placeholder = cfg.a;
		ai.value = a || '';
		ai.setAttribute( 'data-dkfq-a', '' );
		ai.setAttribute( 'aria-label', cfg.a );
		var bar = el( 'div', 'dkfq-item__bar' );
		[ [ 'up', cfg.up ], [ 'down', cfg.down ], [ 'remove', cfg.remove ] ].forEach( function ( b ) {
			var btn = el( 'button', 'dkfq-link' + ( b[ 0 ] === 'remove' ? ' dkfq-link--danger' : '' ), b[ 1 ] );
			btn.type = 'button';
			btn.setAttribute( 'data-dkfq-' + b[ 0 ], '' );
			bar.appendChild( btn );
		} );
		box.appendChild( qi );
		box.appendChild( ai );
		box.appendChild( bar );
		list.appendChild( box );
		return qi;
	}

	function open( row ) {
		lastFocus = document.activeElement;
		form.reset();
		errorBox.hidden = true;
		list.innerHTML = '';
		form.elements.id.value = row ? row.getAttribute( 'data-dkc-row' ) : '0';
		root.querySelector( '[data-dkc-title]' ).textContent = row ? cfg.editTitle : cfg.addTitle;
		root.querySelector( '[data-dkc-submit]' ).textContent = row ? cfg.editBtn : cfg.addBtn;
		var items = [];
		if ( row ) {
			form.elements.name.value = row.getAttribute( 'data-name' );
			form.elements.on.checked = row.getAttribute( 'data-on' ) === '1';
			try {
				items = JSON.parse( row.getAttribute( 'data-items' ) || '[]' );
			} catch ( err ) {
				items = [];
			}
		}
		if ( ! items.length ) {
			items = [ { q: '', a: '' } ];
		}
		items.forEach( function ( it ) {
			addItem( it.q, it.a );
		} );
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

	function syncApply() {
		if ( apply ) {
			apply.disabled = ! root.querySelector( '[data-dkc-check]:checked' ) || ! root.querySelector( '[data-dkc-bulk]' ).value;
		}
	}

	var add = document.querySelector( '[data-dkc-new]' );
	if ( add ) {
		add.addEventListener( 'click', function ( e ) {
			e.preventDefault();
			open( null );
		} );
	}

	var scheme = root.closest( '.dkx' );
	var toggle = document.querySelector( '[data-dkc-scheme]' );
	if ( toggle && scheme ) {
		toggle.addEventListener( 'click', function () {
			scheme.setAttribute( 'data-dk-scheme', scheme.getAttribute( 'data-dk-scheme' ) === 'dark' ? 'light' : 'dark' );
		} );
	}

	root.addEventListener( 'change', function ( e ) {
		var t = e.target;
		if ( t.hasAttribute && t.hasAttribute( 'data-dkg-toggle' ) ) {
			var row = t.closest( '[data-dkc-row]' );
			row.setAttribute( 'data-on', t.checked ? '1' : '0' );
			post( { action: 'docuknow_faq_toggle', id: row.getAttribute( 'data-dkc-row' ), on: t.checked ? '1' : '' } ).then( function ( res ) {
				if ( ! res || ! res.success ) {
					t.checked = ! t.checked;
					row.setAttribute( 'data-on', t.checked ? '1' : '0' );
					window.alert( cfg.error );
				}
			} );
		}
		syncApply();
	} );

	root.addEventListener( 'click', function ( e ) {
		var t = e.target.closest ? e.target.closest( 'button, a' ) : null;
		var row = e.target.closest ? e.target.closest( '[data-dkc-row]' ) : null;
		if ( ! t ) {
			return;
		}
		if ( t.hasAttribute( 'data-dkc-close' ) ) {
			close();
		} else if ( t.hasAttribute( 'data-dkc-edit' ) && row ) {
			e.preventDefault();
			open( row );
		} else if ( t.hasAttribute( 'data-dkfq-add' ) ) {
			addItem( '', '' ).focus();
		} else if ( t.hasAttribute( 'data-dkfq-remove' ) ) {
			var item = t.closest( '[data-dkfq-item]' );
			if ( list.children.length > 1 ) {
				list.removeChild( item );
			} else {
				item.querySelector( '[data-dkfq-q]' ).value = '';
				item.querySelector( '[data-dkfq-a]' ).value = '';
			}
		} else if ( t.hasAttribute( 'data-dkfq-up' ) ) {
			var cur = t.closest( '[data-dkfq-item]' );
			if ( cur.previousElementSibling ) {
				list.insertBefore( cur, cur.previousElementSibling );
			}
		} else if ( t.hasAttribute( 'data-dkfq-down' ) ) {
			var me = t.closest( '[data-dkfq-item]' );
			if ( me.nextElementSibling ) {
				list.insertBefore( me.nextElementSibling, me );
			}
		} else if ( t.hasAttribute( 'data-dkc-del' ) && row ) {
			if ( window.confirm( cfg.confirm ) ) {
				post( { action: 'docuknow_faq_delete', ids: row.getAttribute( 'data-dkc-row' ) } ).then( reload );
			}
		} else if ( t.hasAttribute( 'data-dkc-apply' ) ) {
			var ids = Array.prototype.map.call( root.querySelectorAll( '[data-dkc-check]:checked' ), function ( c ) {
				return c.value;
			} );
			if ( root.querySelector( '[data-dkc-bulk]' ).value === 'delete' && ids.length && window.confirm( cfg.confirm ) ) {
				post( { action: 'docuknow_faq_delete', ids: ids.join( ',' ) } ).then( reload );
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
		var items = Array.prototype.map.call( list.querySelectorAll( '[data-dkfq-item]' ), function ( box ) {
			return { q: box.querySelector( '[data-dkfq-q]' ).value, a: box.querySelector( '[data-dkfq-a]' ).value };
		} );
		post( {
			action: 'docuknow_faq_save',
			id: form.elements.id.value,
			name: form.elements.name.value,
			product: form.elements.product ? form.elements.product.value : '',
			items: JSON.stringify( items ),
			on: form.elements.on.checked ? '1' : ''
		} ).then( function ( res ) {
			if ( res && res.success ) {
				if ( window.history && window.history.replaceState ) {
					window.history.replaceState( null, '', cfg.listUrl );
				}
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

	var search = root.querySelector( '[data-dkc-search]' );
	if ( search ) {
		search.addEventListener( 'input', function () {
			var q = this.value.toLowerCase();
			Array.prototype.forEach.call( body.querySelectorAll( '[data-dkc-row]' ), function ( row ) {
				row.hidden = q !== '' && row.getAttribute( 'data-name' ).toLowerCase().indexOf( q ) === -1;
			} );
		} );
	}

	var all = root.querySelector( '[data-dkc-all]' );
	if ( all ) {
		all.addEventListener( 'change', function () {
			var on = this.checked;
			Array.prototype.forEach.call( root.querySelectorAll( '[data-dkc-check]' ), function ( c ) {
				c.checked = on;
			} );
			syncApply();
		} );
	}

	// Opened from the classic add or edit screen: ?dkfaq=new or ?dkfaq=<id>.
	var want = ( window.location.search.match( /[?&]dkfaq=([^&]+)/ ) || [] )[ 1 ];
	if ( want === 'new' ) {
		open( null );
	} else if ( want ) {
		var target = body.querySelector( '[data-dkc-row="' + String( want ).replace( /\D/g, '' ) + '"]' );
		if ( target ) {
			open( target );
		}
	}
}() );
