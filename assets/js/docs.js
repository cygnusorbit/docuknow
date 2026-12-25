/**
 * DocuKnow front end: live search, code copy buttons, helpful votes.
 * No dependencies. Works in current Chrome, Safari, Firefox and Edge.
 */
( function () {
	'use strict';

	function ready( fn ) {
		if ( 'loading' !== document.readyState ) {
			fn();
		} else {
			document.addEventListener( 'DOMContentLoaded', fn );
		}
	}

	function clear( node ) {
		while ( node.firstChild ) {
			node.removeChild( node.firstChild );
		}
	}

	function initSearch( box ) {
		var input = box.querySelector( 'input[type="search"]' );
		var list = box.querySelector( '.dk-live__results' );
		var rest = box.getAttribute( 'data-dk-rest' );
		var kb = box.getAttribute( 'data-dk-kb' ) || '';
		var product = box.getAttribute( 'data-dk-product' ) || '';
		var none = box.getAttribute( 'data-dk-none' ) || '';
		var timer = null;
		var seq = 0;
		var settle = null;
		if ( ! input || ! list || ! rest || ! window.fetch ) {
			return;
		}

		function hide() {
			list.hidden = true;
			clear( list );
		}

		function show( items ) {
			var i;
			var li;
			var a;
			var p;
			clear( list );
			if ( ! items.length ) {
				li = document.createElement( 'li' );
				li.className = 'dk-live__none';
				li.textContent = none;
				list.appendChild( li );
			}
			for ( i = 0; i < items.length; i++ ) {
				li = document.createElement( 'li' );
				a = document.createElement( 'a' );
				a.href = items[ i ].url;
				a.textContent = items[ i ].title;
				li.appendChild( a );
				if ( items[ i ].excerpt ) {
					p = document.createElement( 'span' );
					p.className = 'dk-live__excerpt';
					p.textContent = items[ i ].excerpt;
					li.appendChild( p );
				}
				list.appendChild( li );
			}
			list.hidden = false;
		}

		function run() {
			var q = input.value.trim();
			var mine = ++seq;
			var url;
			if ( q.length < 2 ) {
				hide();
				return;
			}
			url = rest + ( rest.indexOf( '?' ) < 0 ? '?' : '&' ) + 'q=' + encodeURIComponent( q ) + ( kb ? '&kb=' + encodeURIComponent( kb ) : '' ) + ( product ? '&product=' + encodeURIComponent( product ) : '' );
			window.fetch( url, { credentials: 'same-origin' } )
				.then( function ( r ) {
					return r.ok ? r.json() : [];
				} )
				.then( function ( items ) {
					if ( mine === seq ) {
						show( Array.isArray( items ) ? items : [] );
						window.clearTimeout( settle );
						settle = window.setTimeout( function () {
							if ( input.value.trim() === q ) {
								window.fetch( url + '&log=1', { credentials: 'same-origin' } ).catch( function () {} );
							}
						}, 1500 );
					}
				} )
				.catch( hide );
		}

		input.addEventListener( 'input', function () {
			window.clearTimeout( timer );
			timer = window.setTimeout( run, 250 );
		} );
		input.addEventListener( 'keydown', function ( e ) {
			if ( 'Escape' === e.key ) {
				hide();
			}
		} );
		document.addEventListener( 'click', function ( e ) {
			if ( ! box.contains( e.target ) ) {
				hide();
			}
		} );
	}

	function legacyCopy( text ) {
		return new Promise( function ( resolve, reject ) {
			var ta = document.createElement( 'textarea' );
			ta.value = text;
			ta.setAttribute( 'readonly', '' );
			ta.style.position = 'fixed';
			ta.style.opacity = '0';
			document.body.appendChild( ta );
			ta.select();
			try {
				document.execCommand( 'copy' ) ? resolve() : reject( new Error( 'copy' ) );
			} catch ( err ) {
				reject( err );
			}
			document.body.removeChild( ta );
		} );
	}

	function copyText( text ) {
		if ( navigator.clipboard && navigator.clipboard.writeText ) {
			return navigator.clipboard.writeText( text ).catch( function () {
				return legacyCopy( text );
			} );
		}
		return legacyCopy( text );
	}

	function initCopy( root ) {
		var label = root.getAttribute( 'data-dk-copy-label' ) || 'Copy';
		var done = root.getAttribute( 'data-dk-copied-label' ) || 'Copied';
		var blocks = root.querySelectorAll( 'pre' );
		Array.prototype.forEach.call( blocks, function ( pre ) {
			var btn;
			if ( pre.parentNode.classList.contains( 'dk-code' ) ) {
				return;
			}
			var wrap = document.createElement( 'div' );
			wrap.className = 'dk-code';
			pre.parentNode.insertBefore( wrap, pre );
			wrap.appendChild( pre );
			btn = document.createElement( 'button' );
			btn.type = 'button';
			btn.className = 'dk-code__copy dk-btn dk-btn--outline dk-btn--sm';
			btn.textContent = label;
			btn.addEventListener( 'click', function () {
				copyText( pre.textContent || '' ).then( function () {
					btn.textContent = done;
					window.setTimeout( function () {
						btn.textContent = label;
					}, 1600 );
				}, function () {} );
			} );
			wrap.appendChild( btn );
		} );
	}

	function initFeedback( box ) {
		var rest = box.getAttribute( 'data-dk-rest' );
		var id = parseInt( box.getAttribute( 'data-dk-id' ), 10 );
		var thanks = box.getAttribute( 'data-dk-thanks' ) || '';
		if ( ! rest || ! id || ! window.fetch ) {
			return;
		}
		Array.prototype.forEach.call( box.querySelectorAll( '[data-dk-vote]' ), function ( btn ) {
			btn.addEventListener( 'click', function () {
				var helpful = '1' === btn.getAttribute( 'data-dk-vote' );
				window.fetch( rest, {
					method: 'POST',
					credentials: 'same-origin',
					headers: { 'Content-Type': 'application/json' },
					body: JSON.stringify( { id: id, helpful: helpful } )
				} ).then( function ( r ) {
					return r.json().then( function ( data ) {
						return { ok: r.ok, data: data };
					} );
				} ).then( function ( res ) {
					clear( box );
					box.textContent = res.ok ? thanks : ( res.data && res.data.message ? res.data.message : thanks );
				} ).catch( function () {} );
			} );
		} );
	}

	function initSpy( side ) {
		var links = side.querySelectorAll( 'a[href^="#"]' );
		if ( ! links.length || ! window.IntersectionObserver ) {
			return;
		}
		var map = {};
		var heads = [];
		Array.prototype.forEach.call( links, function ( a ) {
			var el = document.getElementById( a.getAttribute( 'href' ).slice( 1 ) );
			if ( el ) {
				map[ el.id ] = a;
				heads.push( el );
			}
		} );
		function mark( a ) {
			Array.prototype.forEach.call( links, function ( l ) {
				l.classList.remove( 'is-active' );
			} );
			if ( a ) {
				a.classList.add( 'is-active' );
			}
		}
		mark( links[ 0 ] );
		Array.prototype.forEach.call( links, function ( a ) {
			a.addEventListener( 'click', function () {
				mark( a );
			} );
		} );
		var io = new window.IntersectionObserver( function ( entries ) {
			entries.forEach( function ( en ) {
				if ( ! en.isIntersecting ) {
					return;
				}
				mark( map[ en.target.id ] || null );
			} );
		}, { rootMargin: '0px 0px -75% 0px' } );
		heads.forEach( function ( h ) {
			io.observe( h );
		} );
	}

	function initView( toggle ) {
		var grids = document.querySelectorAll( '[data-dk-view]' );
		var on = false;
		try {
			on = 'list' === window.localStorage.getItem( 'dkView' );
		} catch ( e ) {}
		function apply( list ) {
			toggle.checked = list;
			Array.prototype.forEach.call( grids, function ( g ) {
				g.classList.toggle( 'dk-catgrid--list', list );
			} );
		}
		apply( on );
		toggle.addEventListener( 'change', function () {
			apply( toggle.checked );
			try {
				window.localStorage.setItem( 'dkView', toggle.checked ? 'list' : 'grid' );
			} catch ( e ) {}
		} );
	}

	// Category titles open and close their section. Without this script everything stays visible.
	function initCollapse( grid ) {
		if ( grid.closest( '[inert]' ) ) {
			return;
		}
		Array.prototype.forEach.call( grid.querySelectorAll( '.dk-cat' ), function ( cat ) {
			var head = cat.querySelector( '.dk-cat__head' );
			var title = head ? head.querySelector( '.dk-cat__title' ) : null;
			var btn;
			if ( ! title ) {
				return;
			}
			btn = document.createElement( 'button' );
			btn.type = 'button';
			btn.className = 'dk-cat__toggle';
			btn.setAttribute( 'aria-label', title.textContent );
			head.appendChild( btn );
			head.classList.add( 'has-toggle' );
			function set( open ) {
				cat.classList.toggle( 'is-closed', ! open );
				btn.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
			}
			set( grid.hasAttribute( 'data-dk-subs-open' ) || ! cat.parentElement.closest( '.dk-cat' ) );
			head.addEventListener( 'click', function ( e ) {
				// Ctrl, Cmd and Shift clicks still open the category page.
				if ( e.ctrlKey || e.metaKey || e.shiftKey ) {
					return;
				}
				e.preventDefault();
				set( cat.classList.contains( 'is-closed' ) );
			} );
		} );
	}

	ready( function () {
		Array.prototype.forEach.call( document.querySelectorAll( '[data-dk-view]' ), initCollapse );
		Array.prototype.forEach.call( document.querySelectorAll( '[data-dk-view-toggle]' ), initView );
		Array.prototype.forEach.call( document.querySelectorAll( '[data-dk-print]' ), function ( b ) {
			b.addEventListener( 'click', function () {
				window.print();
			} );
		} );
		Array.prototype.forEach.call( document.querySelectorAll( '.dk-doc__side' ), initSpy );
		Array.prototype.forEach.call( document.querySelectorAll( '[data-dk-live]' ), initSearch );
		Array.prototype.forEach.call( document.querySelectorAll( '[data-dk-copy]' ), initCopy );
		Array.prototype.forEach.call( document.querySelectorAll( '[data-dk-feedback]' ), initFeedback );
	} );
}() );
