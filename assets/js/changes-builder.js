/**
 * Release form: a type menu, a text box and a (+) button instead of a plain text area.
 * The text area stays in the form (hidden) and always holds "type: text" lines, so saving is unchanged. Plain ES5.
 */
( function () {
	'use strict';

	var cfg = window.docuknowChanges;
	var form = document.querySelector( '[data-dkc-form]' );
	var area = form ? form.querySelector( 'textarea[name="changes"]' ) : null;
	if ( ! cfg || ! area ) {
		return;
	}

	var items = [];
	var PLUS = '<svg viewBox="0 0 16 16" width="16" height="16" aria-hidden="true" focusable="false"><path d="M8 3v10M3 8h10" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>';
	var CROSS = '<svg viewBox="0 0 16 16" width="14" height="14" aria-hidden="true" focusable="false"><path d="M4 4l8 8M12 4l-8 8" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>';

	var wrap = document.createElement( 'div' );
	wrap.className = 'dkcb';
	var add = document.createElement( 'div' );
	add.className = 'dkcb__add';
	var select = document.createElement( 'select' );
	select.setAttribute( 'aria-label', cfg.typeLabel );
	Object.keys( cfg.types ).forEach( function ( key ) {
		var o = document.createElement( 'option' );
		o.value = key;
		o.textContent = cfg.types[ key ];
		select.appendChild( o );
	} );
	var input = document.createElement( 'input' );
	input.type = 'text';
	input.placeholder = cfg.placeholder;
	input.setAttribute( 'aria-label', cfg.textLabel );
	var plus = document.createElement( 'button' );
	plus.type = 'button';
	plus.className = 'dk-btn dk-btn--primary dkcb__plus';
	plus.setAttribute( 'aria-label', cfg.addLabel );
	plus.title = cfg.addLabel;
	plus.innerHTML = PLUS;
	add.appendChild( select );
	add.appendChild( input );
	add.appendChild( plus );
	var list = document.createElement( 'ul' );
	list.className = 'dkcb__list';
	wrap.appendChild( add );
	wrap.appendChild( list );

	var label = area.closest( 'label' );
	var holder = label ? label.parentNode : area.parentNode;
	var title = document.createElement( 'span' );
	title.className = 'dkcb__title';
	title.textContent = cfg.title;
	holder.parentNode.insertBefore( title, holder );
	holder.parentNode.insertBefore( wrap, holder );
	holder.hidden = true;
	var hint = holder.nextElementSibling;
	if ( hint && hint.classList.contains( 'dkc-desc' ) ) {
		hint.hidden = true;
	}

	function sync() {
		area.value = items.map( function ( it ) {
			return it.type + ': ' + it.text;
		} ).join( '\n' );
	}

	function draw() {
		list.innerHTML = '';
		items.forEach( function ( it, i ) {
			var li = document.createElement( 'li' );
			var badge = document.createElement( 'span' );
			badge.className = 'dkcb__badge dkcb__badge--' + it.type;
			badge.textContent = cfg.types[ it.type ] || it.type;
			var text = document.createElement( 'span' );
			text.className = 'dkcb__text';
			text.textContent = it.text;
			var rm = document.createElement( 'button' );
			rm.type = 'button';
			rm.className = 'dkc-icon dkcb__remove';
			rm.setAttribute( 'aria-label', cfg.removeLabel );
			rm.title = cfg.removeLabel;
			rm.innerHTML = CROSS;
			rm.addEventListener( 'click', function () {
				items.splice( i, 1 );
				sync();
				draw();
			} );
			li.appendChild( badge );
			li.appendChild( text );
			li.appendChild( rm );
			list.appendChild( li );
		} );
	}

	function parse( text ) {
		var out = [];
		String( text || '' ).split( /\r?\n/ ).forEach( function ( line ) {
			line = line.trim();
			if ( ! line ) {
				return;
			}
			var type = 'improved';
			var m = /^([A-Za-z]+)\s*:\s*(.*)$/.exec( line );
			if ( m && cfg.types[ m[ 1 ].toLowerCase() ] ) {
				type = m[ 1 ].toLowerCase();
				line = m[ 2 ].trim();
			} else {
				line = line.replace( /^[-*]\s+/, '' ).trim();
			}
			if ( line ) {
				out.push( { type: type, text: line } );
			}
		} );
		return out;
	}

	function addCurrent() {
		var value = input.value.replace( /\s+/g, ' ' ).trim();
		if ( ! value ) {
			return false;
		}
		items.push( { type: select.value, text: value } );
		input.value = '';
		sync();
		draw();
		input.focus();
		return true;
	}

	plus.addEventListener( 'click', addCurrent );
	input.addEventListener( 'keydown', function ( e ) {
		if ( e.key === 'Enter' ) {
			e.preventDefault();
			addCurrent();
		}
	} );
	form.addEventListener( 'submit', function () {
		if ( input.value.trim() ) {
			addCurrent();
		}
	}, true );
	form.addEventListener( 'dkc-open', function () {
		items = parse( area.value );
		input.value = '';
		select.selectedIndex = 0;
		draw();
	} );
	items = parse( area.value );
	draw();
}() );
