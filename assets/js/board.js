/**
 * Documentation board: drag a doc to reorder or move it, Alt + Up/Down for keyboard users, list-view switch.
 * Native HTML5 drag and drop (Chrome, Safari, Firefox, Edge). Plain ES5.
 */
( function () {
	'use strict';

	var board = document.querySelector( '[data-dkb]' );
	if ( ! board || ! window.docuknowBoard ) {
		return;
	}
	var dragged = null;

	function ids( box ) {
		return Array.prototype.map.call( box.querySelectorAll( '[data-dkb-doc]' ), function ( li ) {
			return li.getAttribute( 'data-dkb-doc' );
		} ).join( ',' );
	}

	function counts() {
		Array.prototype.forEach.call( board.querySelectorAll( '.dkb-col' ), function ( col ) {
			col.querySelector( '.dkb-col__n' ).textContent = col.querySelectorAll( '[data-dkb-doc]' ).length;
		} );
	}

	function save( li ) {
		var col = li.closest( '.dkb-col' );
		var body = new window.FormData();
		body.append( 'action', 'docuknow_board_move' );
		body.append( 'nonce', window.docuknowBoard.nonce );
		body.append( 'doc', li.getAttribute( 'data-dkb-doc' ) );
		body.append( 'term', col.getAttribute( 'data-dkb-term' ) );
		body.append( 'order', ids( col.querySelector( '[data-dkb-list-box]' ) ) );
		counts();
		window.fetch( window.docuknowBoard.ajax, { method: 'POST', credentials: 'same-origin', body: body } )
			.then( function ( r ) {
				return r.json();
			} )
			.then( function ( data ) {
				if ( ! data || ! data.success ) {
					throw new Error( 'save' );
				}
			} )
			.catch( function () {
				window.alert( window.docuknowBoard.error );
				window.location.reload();
			} );
	}

	function after( box, y ) {
		var items = Array.prototype.slice.call( box.querySelectorAll( '[data-dkb-doc]:not(.is-dragging)' ) );
		var found = null;
		var best = Number.NEGATIVE_INFINITY;
		items.forEach( function ( item ) {
			var r = item.getBoundingClientRect();
			var offset = y - r.top - r.height / 2;
			if ( offset < 0 && offset > best ) {
				best = offset;
				found = item;
			}
		} );
		return found;
	}

	board.addEventListener( 'dragstart', function ( e ) {
		var li = e.target.closest ? e.target.closest( '[data-dkb-doc]' ) : null;
		if ( ! li ) {
			return;
		}
		dragged = li;
		li.classList.add( 'is-dragging' );
		e.dataTransfer.effectAllowed = 'move';
		try {
			e.dataTransfer.setData( 'text/plain', li.getAttribute( 'data-dkb-doc' ) );
		} catch ( err ) {
			/* Some browsers need data set; ignore failures. */
		}
	} );

	board.addEventListener( 'dragover', function ( e ) {
		var box = e.target.closest ? e.target.closest( '[data-dkb-list-box]' ) : null;
		if ( ! dragged || ! box ) {
			return;
		}
		e.preventDefault();
		var next = after( box, e.clientY );
		if ( next ) {
			box.insertBefore( dragged, next );
		} else {
			box.appendChild( dragged );
		}
	} );

	board.addEventListener( 'dragend', function () {
		if ( ! dragged ) {
			return;
		}
		var li = dragged;
		li.classList.remove( 'is-dragging' );
		dragged = null;
		save( li );
	} );

	board.addEventListener( 'keydown', function ( e ) {
		var li = e.target.closest ? e.target.closest( '[data-dkb-doc]' ) : null;
		if ( ! li || ! e.altKey || ( e.key !== 'ArrowUp' && e.key !== 'ArrowDown' ) ) {
			return;
		}
		e.preventDefault();
		if ( e.key === 'ArrowUp' && li.previousElementSibling ) {
			li.parentNode.insertBefore( li, li.previousElementSibling );
		} else if ( e.key === 'ArrowDown' && li.nextElementSibling ) {
			li.parentNode.insertBefore( li.nextElementSibling, li );
		} else {
			return;
		}
		li.focus();
		save( li );
	} );

	var toggle = document.querySelector( '[data-dkb-list]' );
	if ( toggle ) {
		try {
			toggle.checked = window.localStorage.getItem( 'dkBoardList' ) === '1';
		} catch ( err ) {
			toggle.checked = false;
		}
		var apply = function () {
			board.classList.toggle( 'is-list', toggle.checked );
			try {
				window.localStorage.setItem( 'dkBoardList', toggle.checked ? '1' : '0' );
			} catch ( err ) {
				/* Storage can be blocked. */
			}
		};
		toggle.addEventListener( 'change', apply );
		apply();
	}
}() );

( function () {
	'use strict';
	var all = document.querySelector( '[data-dkt-all]' );
	if ( ! all ) {
		return;
	}
	all.addEventListener( 'change', function () {
		Array.prototype.forEach.call( document.querySelectorAll( '.dkt-table tbody input[type="checkbox"]' ), function ( box ) {
			box.checked = all.checked;
		} );
	} );
}() );
