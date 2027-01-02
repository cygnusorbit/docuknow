/**
 * Feature image picker for the product panel. Uses the WordPress media library.
 * Needs window.wp.media and the product list script (it fires dkc-open when the panel opens).
 */
( function () {
	'use strict';

	var cfg = window.docuknowProductImage || {};
	var form = document.querySelector( '[data-dkc-form]' );
	var box = form ? form.querySelector( '[data-dkc-image]' ) : null;
	if ( ! form || ! box || ! window.wp || ! window.wp.media ) {
		return;
	}
	var input = box.querySelector( 'input[name="image"]' );
	var prev = box.querySelector( '[data-dkc-image-prev]' );
	var pick = box.querySelector( '[data-dkc-image-pick]' );
	var remove = box.querySelector( '[data-dkc-image-remove]' );
	var frame = null;

	function show( url ) {
		prev.textContent = '';
		if ( url ) {
			var img = document.createElement( 'img' );
			img.src = url;
			img.alt = '';
			prev.appendChild( img );
		}
		remove.hidden = ! input.value;
	}

	function rowUrl() {
		var id = form.elements.id ? form.elements.id.value : '0';
		var row = id && id !== '0' ? document.querySelector( '[data-dkc-row="' + id + '"]' ) : null;
		return row ? row.getAttribute( 'data-image-url' ) || '' : '';
	}

	form.addEventListener( 'dkc-open', function () {
		show( input.value ? rowUrl() : '' );
	} );

	pick.addEventListener( 'click', function () {
		if ( ! frame ) {
			frame = window.wp.media( {
				title: cfg.title || 'Feature image',
				button: { text: cfg.button || 'Use this image' },
				library: { type: 'image' },
				multiple: false
			} );
			frame.on( 'select', function () {
				var item = frame.state().get( 'selection' ).first().toJSON();
				var sizes = item.sizes || {};
				input.value = String( item.id );
				show( ( sizes.thumbnail && sizes.thumbnail.url ) || item.url );
			} );
		}
		frame.open();
	} );

	remove.addEventListener( 'click', function () {
		input.value = '';
		show( '' );
	} );
}() );
