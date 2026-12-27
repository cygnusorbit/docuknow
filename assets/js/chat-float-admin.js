/**
 * Floating chat button settings: pick or remove the icon image with the media library. Plain ES5.
 */
( function () {
	'use strict';
	var card = document.querySelector( '[data-dkfa]' );
	if ( ! card ) { return; }
	var id = card.querySelector( '[data-dkfa-id]' );
	var preview = card.querySelector( '[data-dkfa-preview]' );
	var remove = card.querySelector( '[data-dkfa-remove]' );
	var pick = card.querySelector( '[data-dkfa-pick]' );
	var frame;

	function show( imageId, url ) {
		id.value = imageId;
		preview.hidden = ! url;
		remove.hidden = ! url;
		if ( url ) { preview.src = url; }
		draw();
	}

	// The same choices as the live button, drawn in the preview box.
	function draw() {
		var form = card.closest( 'form' );
		var button = card.querySelector( '[data-dkfa-button]' );
		var field = function ( name ) { return form.querySelector( '[name="' + name + '"]' ); };
		var picked = function ( name ) { return form.querySelector( '[name="' + name + '"]:checked' ); };
		var size = parseInt( field( 'float_size' ).value, 10 ) || 56;
		var place = field( 'float_position' ).value.split( '-' );
		var x = Math.min( 100, parseInt( field( 'float_x' ).value, 10 ) || 0 );
		var y = Math.min( 150, parseInt( field( 'float_y' ).value, 10 ) || 0 );
		var own = ! form.querySelector( 'input[type="checkbox"][name="float_theme_color"]' ).checked;
		var hex = field( 'float_color' ).value;
		var light = 0.299 * parseInt( hex.substr( 1, 2 ), 16 ) + 0.587 * parseInt( hex.substr( 3, 2 ), 16 ) + 0.114 * parseInt( hex.substr( 5, 2 ), 16 );
		var s = button.style;
		var icon;

		card.querySelector( '[data-dkfa-size-out]' ).textContent = size + 'px';
		s.width = s.height = size + 'px';
		s.borderRadius = 'square' === picked( 'float_shape' ).value ? ( size * 0.28 ) + 'px' : '50%';
		s.background = own ? hex : '';
		s.color = own ? ( light > 160 ? '#111111' : '#ffffff' ) : '';
		s.left = 'left' === place[1] ? x + 'px' : '';
		s.right = 'right' === place[1] ? x + 'px' : '';
		s.top = 'top' === place[0] ? y + 'px' : ( 'middle' === place[0] ? '50%' : '' );
		s.bottom = 'bottom' === place[0] ? y + 'px' : '';
		s.transform = 'middle' === place[0] ? 'translateY(-50%)' : '';

		button.textContent = '';
		if ( Number( id.value ) && preview.getAttribute( 'src' ) ) {
			icon = document.createElement( 'img' );
			icon.src = preview.getAttribute( 'src' );
			icon.alt = '';
		} else {
			icon = picked( 'float_icon' ).parentNode.querySelector( 'svg' ).cloneNode( true );
		}
		button.appendChild( icon );

		// The bubble sits beside the button, on the side toward the middle of the screen.
		var tip = card.querySelector( '[data-dkfa-tip]' );
		var text = field( 'float_bubble_text' ).value.trim();
		var t = tip.style;
		tip.hidden = ! text || ! form.querySelector( 'input[type="checkbox"][name="float_bubble"]' ).checked;
		tip.firstChild.textContent = text;
		t.height = size + 'px';
		t.left = 'left' === place[1] ? ( x + size + 8 ) + 'px' : '';
		t.right = 'right' === place[1] ? ( x + size + 8 ) + 'px' : '';
		t.top = s.top;
		t.bottom = s.bottom;
		t.transform = s.transform;
	}

	pick.addEventListener( 'click', function () {
		if ( ! window.wp || ! window.wp.media ) { return; }
		if ( ! frame ) {
			frame = window.wp.media( { title: pick.getAttribute( 'data-title' ), library: { type: 'image' }, multiple: false } );
			frame.on( 'select', function () {
				var file = frame.state().get( 'selection' ).first().toJSON();
				show( file.id, file.sizes && file.sizes.thumbnail ? file.sizes.thumbnail.url : file.url );
			} );
		}
		frame.open();
	} );
	remove.addEventListener( 'click', function () { show( 0, '' ); } );
	// Choosing a built-in icon takes the place of an uploaded image.
	card.addEventListener( 'change', function ( e ) {
		if ( 'float_icon' === e.target.name ) { show( 0, '' ); }
		draw();
	} );
	var hex = card.querySelector( '[data-dkfa-hex]' );
	var color = card.querySelector( 'input[type="color"]' );
	var themeSwitch = card.querySelector( 'input[type="checkbox"][name="float_theme_color"]' );

	// The picker and the code field show the same color; choosing one turns the theme color off.
	card.addEventListener( 'input', function ( e ) {
		var value;
		if ( e.target === color ) {
			hex.value = color.value;
			themeSwitch.checked = false;
		} else if ( e.target === hex ) {
			value = hex.value.trim();
			if ( '#' !== value.charAt( 0 ) ) { value = '#' + value; }
			if ( /^#[0-9a-f]{6}$/i.test( value ) ) {
				color.value = value.toLowerCase();
				themeSwitch.checked = false;
			}
		}
		draw();
	} );
	hex.addEventListener( 'blur', function () { hex.value = color.value; } );
	card.querySelector( 'input[type="checkbox"][name="float_on"]' ).addEventListener( 'change', function ( e ) {
		card.classList.toggle( 'is-open', e.target.checked );
	} );

	draw();
}() );
