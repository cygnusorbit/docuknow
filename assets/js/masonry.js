/*
 * Masonry for the documentation category grid. The CSS grid keeps its own columns and left-to-right
 * order; each box only spans as many 1px rows as it is tall. Without this script the grid stays as is.
 */
( function () {
	'use strict';

	function init( grid ) {
		if ( ! window.ResizeObserver || grid.closest( '[inert]' ) ) {
			return;
		}
		var frame = 0;

		function reset() {
			grid.classList.remove( 'is-masonry' );
			grid.style.marginBottom = '';
			Array.prototype.forEach.call( grid.children, function ( box ) {
				box.style.gridRowEnd = '';
			} );
		}

		function layout() {
			frame = 0;
			reset();
			var style = window.getComputedStyle( grid );
			// One column, or a template that uses CSS columns: nothing to pack.
			if ( 'grid' !== style.display || style.gridTemplateColumns.split( ' ' ).length < 2 ) {
				return;
			}
			var gap = Math.round( parseFloat( style.columnGap ) || 0 );
			grid.classList.add( 'is-masonry' );
			var spans = Array.prototype.map.call( grid.children, function ( box ) {
				var own = window.getComputedStyle( box );
				var margins = ( parseFloat( own.marginTop ) || 0 ) + ( parseFloat( own.marginBottom ) || 0 );
				return Math.ceil( box.offsetHeight + margins ) + gap;
			} );
			Array.prototype.forEach.call( grid.children, function ( box, i ) {
				box.style.gridRowEnd = 'span ' + spans[ i ];
			} );
			// The last row carries a trailing gap; take it back.
			grid.style.marginBottom = '-' + gap + 'px';
		}

		function queue() {
			if ( ! frame ) {
				frame = window.requestAnimationFrame( layout );
			}
		}

		// Fires when a box changes height (sub-category opened, fonts loaded) or the width changes.
		var observer = new window.ResizeObserver( queue );
		observer.observe( grid );
		Array.prototype.forEach.call( grid.children, function ( box ) {
			observer.observe( box );
		} );
		queue();
	}

	function start() {
		Array.prototype.forEach.call( document.querySelectorAll( '[data-dk-masonry]' ), init );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', start );
	} else {
		start();
	}
}() );
