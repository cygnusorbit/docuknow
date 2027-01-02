/**
 * Documentation find and replace: preview the matches, tick the docs, replace. Plain ES5 (Chrome, Safari, Firefox, Edge).
 */
( function () {
	'use strict';

	var panel = document.getElementById( 'dk-find-replace' );
	if ( ! panel || ! window.docuknowFr ) {
		return;
	}
	var cfg = window.docuknowFr;
	var t = cfg.i18n;
	var out = panel.querySelector( '[data-dkfr-out]' );
	var previewBtn = panel.querySelector( '[data-dkfr-preview]' );
	var form = panel.querySelector( '.dkfr__form' );
	var busy = false;

	function el( tag, cls, text ) {
		var n = document.createElement( tag );
		if ( cls ) {
			n.className = cls;
		}
		if ( undefined !== text ) {
			n.textContent = text;
		}
		return n;
	}

	function fmt( s, n, m ) {
		return s.replace( '{n}', n ).replace( '{m}', m );
	}

	function field( name ) {
		return panel.querySelector( '[name="' + name + '"]' );
	}

	function open() {
		panel.hidden = false;
		panel.scrollIntoView();
		field( 'find' ).focus();
	}

	function close() {
		panel.hidden = true;
	}

	function message( text, kind ) {
		out.innerHTML = '';
		out.appendChild( el( 'p', 'dkfr__msg' + ( kind ? ' dkfr__msg--' + kind : '' ), text ) );
	}

	function body( action ) {
		var data = new window.FormData();
		data.append( 'action', action );
		data.append( 'nonce', cfg.nonce );
		data.append( 'product', cfg.product );
		data.append( 'find', field( 'find' ).value );
		data.append( 'replace', field( 'replace' ).value );
		data.append( 'cat', field( 'cat' ).value );
		[ 'case', 'word', 'title', 'code', 'drafts' ].forEach( function ( key ) {
			data.append( 'dkfr_' + key, field( 'dkfr_' + key ).checked ? '1' : '0' );
		} );
		return data;
	}

	function send( data ) {
		return window.fetch( cfg.ajax, { method: 'POST', credentials: 'same-origin', body: data } ).then( function ( r ) {
			return r.json();
		} );
	}

	function setBusy( on ) {
		busy = on;
		previewBtn.disabled = on;
		previewBtn.textContent = on ? t.working : t.preview;
	}

	function failure( res ) {
		message( res && res.data && res.data.message ? res.data.message : t.error, 'error' );
	}

	function snippet( s ) {
		var p = el( 'span', 'dkfr__snip' );
		if ( s[ 'in' ] ) {
			p.appendChild( el( 'em', '', t.title + ': ' ) );
		}
		p.appendChild( document.createTextNode( s.b ) );
		p.appendChild( el( 'mark', '', s.m ) );
		p.appendChild( document.createTextNode( s.a ) );
		return p;
	}

	function showResults( data ) {
		var docs = data.docs;
		var picked = {};
		var per = 10;
		var page = 1;
		var wrap = el( 'div' );
		out.innerHTML = '';
		wrap.appendChild( el( 'p', 'dkfr__sum', fmt( t.found, data.matches, docs.length ) ) );
		if ( data.truncated ) {
			wrap.appendChild( el( 'p', 'dkfr__note', t.truncated ) );
		}
		if ( ! docs.length ) {
			wrap.appendChild( el( 'p', 'dkfr__note', t.none ) );
			out.appendChild( wrap );
			return;
		}
		docs.forEach( function ( doc ) {
			picked[ doc.id ] = true;
		} );

		var all = el( 'label', 'dkx-row dkfr__all' );
		var allText = el( 'span', 'dkx-row__text' );
		var allCount = el( 'span', 'dkx-row__help' );
		allText.appendChild( el( 'span', 'dkx-row__label', t.selectAll ) );
		allText.appendChild( allCount );
		var allBox = el( 'input', 'dk-switch' );
		allBox.type = 'checkbox';
		allBox.setAttribute( 'role', 'switch' );
		all.appendChild( allText );
		all.appendChild( allBox );

		var list = el( 'ul', 'dkfr__list' );
		var pager = el( 'div', 'dkfr__pager' );
		var go = el( 'button', 'dk-btn dk-btn--primary' );
		go.type = 'button';
		wrap.appendChild( all );
		wrap.appendChild( list );
		wrap.appendChild( pager );
		wrap.appendChild( go );
		out.appendChild( wrap );

		function chosen() {
			return docs.filter( function ( doc ) {
				return picked[ doc.id ];
			} );
		}

		function sync() {
			var n = chosen().length;
			go.textContent = fmt( t.replaceBtn, '', n );
			go.disabled = 0 === n;
			allBox.checked = n === docs.length;
			allCount.textContent = fmt( t.selected, n, docs.length );
		}

		function drawList() {
			list.innerHTML = '';
			docs.slice( ( page - 1 ) * per, page * per ).forEach( function ( doc ) {
				var li = el( 'li' );
				var row = el( 'label', 'dkfr__item' );
				var text = el( 'span', 'dkfr__text' );
				var link = el( 'a', 'dkfr__title', doc.title );
				link.href = doc.edit;
				link.target = '_blank';
				link.rel = 'noopener';
				text.appendChild( link );
				text.appendChild( el( 'span', 'dkfr__count', fmt( t.matches, doc.count, '' ) ) );
				doc.snips.forEach( function ( s ) {
					text.appendChild( snippet( s ) );
				} );
				var box = el( 'input', 'dk-switch' );
				box.type = 'checkbox';
				box.checked = !! picked[ doc.id ];
				box.setAttribute( 'role', 'switch' );
				box.addEventListener( 'change', function () {
					picked[ doc.id ] = box.checked;
					sync();
				} );
				row.appendChild( text );
				row.appendChild( box );
				li.appendChild( row );
				list.appendChild( li );
			} );
		}

		function drawPager() {
			pager.innerHTML = '';
			if ( docs.length <= 10 ) {
				return;
			}
			var pages = Math.ceil( docs.length / per );
			var from = ( page - 1 ) * per + 1;
			var to = Math.min( page * per, docs.length );
			pager.appendChild( el( 'span', 'dkfr__pinfo', t.showing.replace( '{a}', from ).replace( '{b}', to ).replace( '{n}', docs.length ) ) );

			var rows = el( 'label', 'dkfr__rows', t.perPage + ' ' );
			var pick = el( 'select' );
			[ 10, 20, 50 ].forEach( function ( n ) {
				var opt = el( 'option', '', String( n ) );
				opt.value = n;
				opt.selected = n === per;
				pick.appendChild( opt );
			} );
			pick.addEventListener( 'change', function () {
				per = parseInt( pick.value, 10 ) || 10;
				page = 1;
				draw();
			} );
			rows.appendChild( pick );
			pager.appendChild( rows );

			var prev = el( 'button', 'dk-btn dk-btn--outline', t.prev );
			prev.type = 'button';
			prev.disabled = 1 === page;
			prev.addEventListener( 'click', function () {
				page -= 1;
				draw();
			} );
			var next = el( 'button', 'dk-btn dk-btn--outline', t.next );
			next.type = 'button';
			next.disabled = page >= pages;
			next.addEventListener( 'click', function () {
				page += 1;
				draw();
			} );
			pager.appendChild( prev );
			pager.appendChild( next );
		}

		function draw() {
			drawList();
			drawPager();
		}

		allBox.addEventListener( 'change', function () {
			docs.forEach( function ( doc ) {
				picked[ doc.id ] = allBox.checked;
			} );
			draw();
			sync();
		} );
		go.addEventListener( 'click', function () {
			var ids = chosen();
			if ( busy || ! ids.length || ! window.confirm( fmt( t.confirm, '', ids.length ) ) ) {
				return;
			}
			var data2 = body( 'docuknow_fr_apply' );
			ids.forEach( function ( doc ) {
				data2.append( 'ids[]', doc.id );
			} );
			setBusy( true );
			go.disabled = true;
			send( data2 ).then( function ( res ) {
				setBusy( false );
				if ( ! res || ! res.success ) {
					go.disabled = false;
					return failure( res );
				}
				var done = el( 'div' );
				done.appendChild( el( 'p', 'dkfr__msg dkfr__msg--ok', fmt( t.done, res.data.matches, res.data.changed ) + ( res.data.failed ? ' ' + fmt( t.failed, res.data.failed, '' ) : '' ) ) );
				var again = el( 'button', 'dk-btn dk-btn--outline', t.reload );
				again.type = 'button';
				again.addEventListener( 'click', function () {
					window.location.reload();
				} );
				done.appendChild( again );
				out.innerHTML = '';
				out.appendChild( done );
			} ).catch( function () {
				setBusy( false );
				go.disabled = false;
				failure( null );
			} );
		} );
		draw();
		sync();
	}

	function preview() {
		if ( busy ) {
			return;
		}
		if ( '' === field( 'find' ).value.replace( /\s+/g, '' ) ) {
			message( t.needFind, 'error' );
			field( 'find' ).focus();
			return;
		}
		setBusy( true );
		send( body( 'docuknow_fr_preview' ) ).then( function ( res ) {
			setBusy( false );
			if ( ! res || ! res.success ) {
				return failure( res );
			}
			showResults( res.data );
		} ).catch( function () {
			setBusy( false );
			failure( null );
		} );
	}

	Array.prototype.forEach.call( document.querySelectorAll( 'a[href="#dk-find-replace"]' ), function ( a ) {
		a.addEventListener( 'click', function ( e ) {
			e.preventDefault();
			open();
		} );
	} );
	panel.querySelector( '[data-dkfr-close]' ).addEventListener( 'click', close );
	previewBtn.addEventListener( 'click', preview );
	panel.addEventListener( 'keydown', function ( e ) {
		if ( 'Escape' === e.key ) {
			close();
		} else if ( 'Enter' === e.key && 'INPUT' === e.target.tagName && 'text' === e.target.type ) {
			e.preventDefault();
			preview();
		}
	} );
	// Results belong to the settings that made them: change a field and they are cleared.
	form.addEventListener( 'input', function () {
		out.innerHTML = '';
	} );
	form.addEventListener( 'change', function () {
		out.innerHTML = '';
	} );
	if ( '#dk-find-replace' === window.location.hash ) {
		open();
	}
}() );
