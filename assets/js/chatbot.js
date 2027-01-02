/**
 * DocuKnow chatbot. Everything from the server is inserted as text, never as HTML. Plain ES5 + fetch.
 */
( function () {
	'use strict';
	var cfg = window.docuknowChatbot;
	if ( ! cfg ) { return; }

	function el( tag, cls, text ) {
		var node = document.createElement( tag );
		if ( cls ) { node.className = cls; }
		if ( text ) { node.textContent = text; }
		return node;
	}

	function link( url, text ) {
		var a = el( 'a', '', text );
		a.href = url;
		return a;
	}

	function fill( bot, data ) {
		bot.textContent = '';
		if ( ! data.found ) {
			bot.textContent = cfg.none;
			return;
		}
		bot.appendChild( el( 'strong', 'dkcb__title', data.answer.title ) );
		bot.appendChild( el( 'span', 'dkcb__text', data.answer.text ) );
		if ( data.answer.url ) {
			bot.appendChild( link( data.answer.url, cfg.read ) );
		}
		if ( data.more && data.more.length ) {
			bot.appendChild( el( 'span', 'dkcb__also', cfg.also ) );
			data.more.forEach( function ( item ) {
				bot.appendChild( link( item.url, item.title ) );
			} );
		}
	}

	// The conversation stays in this tab only (sessionStorage), so it follows the visitor
	// from page to page and is gone when the tab is closed. Nothing extra goes to the server.
	var KEEP = 20;
	var storeKey = 'dkChat:' + cfg.url + ':' + ( cfg.who || '0' );

	function history() {
		try {
			var list = JSON.parse( window.sessionStorage.getItem( storeKey ) || '[]' );
			return Array.isArray( list ) ? list : [];
		} catch ( e ) { return []; }
	}

	function keep( list ) {
		try { window.sessionStorage.setItem( storeKey, JSON.stringify( list.slice( -KEEP ) ) ); } catch ( e ) {}
	}

	function setup( box ) {
		var log = box.querySelector( '[data-dkcb-log]' );
		var form = box.querySelector( '[data-dkcb-form]' );
		var input = form.querySelector( 'input' );
		var busy = false;

		function say( cls, text ) {
			var node = el( 'div', 'dkcb__msg ' + cls, text );
			log.appendChild( node );
			log.scrollTop = log.scrollHeight;
			return node;
		}

		function ask( question ) {
			if ( busy || ! question ) { return; }
			busy = true;
			say( 'dkcb__msg--me', question );
			var bot = say( 'dkcb__msg--bot', cfg.working );
			window.fetch( cfg.url, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify( { q: question } ) } )
				.then( function ( r ) { return r.json().then( function ( d ) { return { ok: r.ok, d: d }; } ); } )
				.then( function ( res ) {
					if ( res.ok ) { fill( bot, res.d ); keep( history().concat( { q: question, d: res.d } ) ); } else { bot.textContent = res.d && res.d.message ? res.d.message : cfg.error; }
				} )
				.catch( function () { bot.textContent = cfg.error; } )
				.then( function () {
					busy = false;
					log.scrollTop = bot.offsetTop - log.offsetTop - 8;
				} );
		}

		history().forEach( function ( turn ) {
			if ( ! turn || ! turn.q || ! turn.d || ( turn.d.found && ! turn.d.answer ) ) { return; }
			say( 'dkcb__msg--me', turn.q );
			fill( say( 'dkcb__msg--bot', '' ), turn.d );
			log.scrollTop = log.scrollHeight;
		} );

		form.addEventListener( 'submit', function ( ev ) {
			ev.preventDefault();
			var q = input.value.trim();
			input.value = '';
			ask( q );
		} );
		Array.prototype.forEach.call( box.querySelectorAll( '[data-dkcb-q]' ), function ( chip ) {
			chip.addEventListener( 'click', function () { ask( chip.textContent ); } );
		} );
	}

	Array.prototype.forEach.call( document.querySelectorAll( '[data-dkcb]' ), setup );
}() );
