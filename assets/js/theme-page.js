/**
 * DocuKnow Theme page: keep color pickers and text fields in sync, reset buttons,
 * and update the live preview as colors change. Plain ES5, no build step.
 */
( function () {
	'use strict';

	var root = document.querySelector( '.dk-admin' );
	if ( ! root ) {
		return;
	}

	var preview = root.querySelector( '[data-dk-preview] .dk' );
	var currentScheme = 'light';
	var applied = [];
	var packs = {};
	var packId = '';
	var packChanged = false;

	try {
		packs = JSON.parse( root.getAttribute( 'data-dk-packs' ) || '{}' );
	} catch ( e ) {
		packs = {};
	}

	function isHex6( value ) {
		return /^#[0-9a-f]{6}$/i.test( value );
	}

	function looksLikeColor( value ) {
		return /^(#[0-9a-f]{3,8}|(rgb|hsl)a?\([^)]*\))$/i.test( value.trim() );
	}

	function clearPreview() {
		if ( ! preview ) {
			return;
		}
		while ( applied.length ) {
			preview.style.removeProperty( applied.pop() );
		}
	}

	function applyPreview() {
		var fields = root.querySelectorAll( '[data-dk-color][data-scope="' + currentScheme + '"]' );
		var i;
		var field;
		var text;
		var name;

		if ( ! preview ) {
			return;
		}
		clearPreview();
		preview.setAttribute( 'data-dk-scheme', currentScheme );
		if ( packChanged && packs[ packId ] && packs[ packId ][ currentScheme ] ) {
			var set = packs[ packId ][ currentScheme ];
			Object.keys( set ).forEach( function ( key ) {
				if ( 0 === key.indexOf( 'color-' ) && looksLikeColor( String( set[ key ] ) ) ) {
					preview.style.setProperty( '--dk-' + key, set[ key ] );
					applied.push( '--dk-' + key );
				}
			} );
		}
		for ( i = 0; i < fields.length; i++ ) {
			field = fields[ i ];
			text = field.querySelector( '.dk-color__text' );
			if ( text && text.value && looksLikeColor( text.value ) ) {
				name = '--dk-' + field.getAttribute( 'data-key' );
				preview.style.setProperty( name, text.value.trim() );
				applied.push( name );
			}
		}
	}

	function bindField( field ) {
		var picker = field.querySelector( '.dk-color__picker' );
		var text = field.querySelector( '.dk-color__text' );
		var reset = field.querySelector( '.dk-color__reset' );

		picker.addEventListener( 'input', function () {
			text.value = picker.value;
			applyPreview();
		} );
		text.addEventListener( 'input', function () {
			if ( isHex6( text.value.trim() ) ) {
				picker.value = text.value.trim();
			}
			applyPreview();
		} );
		reset.addEventListener( 'click', function () {
			text.value = '';
			if ( isHex6( text.getAttribute( 'placeholder' ) || '' ) ) {
				picker.value = text.getAttribute( 'placeholder' );
			}
			applyPreview();
		} );
	}

	function onPackChange( select ) {
		var fields = root.querySelectorAll( '[data-dk-color]' );
		var i;
		var field;
		var scope;
		var key;
		var text;
		var picker;
		var value;
		packId = select.value;
		packChanged = true;
		for ( i = 0; i < fields.length; i++ ) {
			field = fields[ i ];
			scope = field.getAttribute( 'data-scope' );
			key = field.getAttribute( 'data-key' );
			if ( 'light' !== scope && 'dark' !== scope ) {
				continue;
			}
			value = packs[ packId ] && packs[ packId ][ scope ] ? packs[ packId ][ scope ][ key ] : '';
			text = field.querySelector( '.dk-color__text' );
			picker = field.querySelector( '.dk-color__picker' );
			if ( value ) {
				text.setAttribute( 'placeholder', value );
				if ( ! text.value && isHex6( value ) ) {
					picker.value = value;
				}
			}
		}
		applyPreview();
	}

	var packSelect = root.querySelector( '#dk-pack' );
	if ( packSelect ) {
		packSelect.addEventListener( 'change', function () {
			onPackChange( packSelect );
		} );
	}

	var all = root.querySelectorAll( '[data-dk-color]' );
	var n;
	for ( n = 0; n < all.length; n++ ) {
		bindField( all[ n ] );
	}

	var buttons = root.querySelectorAll( '[data-dk-preview-scheme]' );
	function setScheme( scheme ) {
		var b;
		currentScheme = scheme;
		for ( b = 0; b < buttons.length; b++ ) {
			buttons[ b ].setAttribute( 'aria-pressed', buttons[ b ].getAttribute( 'data-dk-preview-scheme' ) === scheme ? 'true' : 'false' );
		}
		applyPreview();
	}
	for ( n = 0; n < buttons.length; n++ ) {
		( function ( button ) {
			button.addEventListener( 'click', function () {
				setScheme( button.getAttribute( 'data-dk-preview-scheme' ) );
			} );
		}( buttons[ n ] ) );
	}

	setScheme( 'light' );
}() );
