/**
 * Layout section of the Theme page: switch parts on or off and move them up or down.
 * A part is saved only when its switch is on and the module's "Customize" switch is on.
 */
( function () {
	'use strict';

	function sync( box ) {
		var master = box.querySelector( '[data-dk-layout-on]' );
		var items = box.querySelectorAll( '[data-dk-comp]' );
		Array.prototype.forEach.call( items, function ( item ) {
			var on = item.querySelector( '[data-dk-comp-on]' );
			var value = item.querySelector( '[data-dk-comp-value]' );
			var enabled = master.checked;
			on.disabled = ! enabled;
			value.disabled = ! ( enabled && on.checked );
			item.style.opacity = enabled ? '1' : '0.5';
			item.querySelector( '[data-dk-up]' ).disabled = ! enabled;
			item.querySelector( '[data-dk-down]' ).disabled = ! enabled;
		} );
	}

	function init( box ) {
		box.addEventListener( 'change', function () {
			sync( box );
		} );
		box.addEventListener( 'click', function ( e ) {
			var target = e.target;
			var item = target.closest ? target.closest( '[data-dk-comp]' ) : null;
			if ( ! item || ! target.hasAttribute ) {
				return;
			}
			if ( target.hasAttribute( 'data-dk-up' ) && item.previousElementSibling ) {
				item.parentNode.insertBefore( item, item.previousElementSibling );
			} else if ( target.hasAttribute( 'data-dk-down' ) && item.nextElementSibling ) {
				item.parentNode.insertBefore( item.nextElementSibling, item );
			}
		} );
		sync( box );
	}

	document.addEventListener( 'DOMContentLoaded', function () {
		Array.prototype.forEach.call( document.querySelectorAll( '[data-dk-layout]' ), init );
	} );
}() );
