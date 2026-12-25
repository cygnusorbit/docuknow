<?php
/**
 * Small colour helpers: read and write #rrggbb, mix two colours, and build a full brand palette
 * (hover, soft tints, readable text) from one colour. No dependencies, no WordPress calls.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Core;

defined( 'ABSPATH' ) || exit;

final class Color {

	/**
	 * A clean #rrggbb, or '' when the value is not a colour.
	 *
	 * @param mixed $value Raw value (#rgb or #rrggbb).
	 */
	public static function hex( $value ): string {
		$value = strtolower( trim( (string) $value ) );
		if ( preg_match( '/^#([0-9a-f])([0-9a-f])([0-9a-f])$/', $value, $m ) ) {
			return '#' . $m[1] . $m[1] . $m[2] . $m[2] . $m[3] . $m[3];
		}
		return preg_match( '/^#[0-9a-f]{6}$/', $value ) ? $value : '';
	}

	/**
	 * Red, green, blue (0-255).
	 *
	 * @param string $hex Colour.
	 * @return int[]
	 */
	public static function rgb( string $hex ): array {
		$hex = self::hex( $hex );
		if ( '' === $hex ) {
			return array( 0, 0, 0 );
		}
		return array( (int) hexdec( substr( $hex, 1, 2 ) ), (int) hexdec( substr( $hex, 3, 2 ) ), (int) hexdec( substr( $hex, 5, 2 ) ) );
	}

	/**
	 * Back to #rrggbb.
	 *
	 * @param float[] $rgb Channels.
	 */
	public static function to_hex( array $rgb ): string {
		$out = '#';
		foreach ( $rgb as $channel ) {
			$out .= str_pad( dechex( (int) max( 0, min( 255, round( $channel ) ) ) ), 2, '0', STR_PAD_LEFT );
		}
		return $out;
	}

	/**
	 * Mix $a with $b. $amount 0 gives $a, 1 gives $b.
	 *
	 * @param string $a      Colour.
	 * @param string $b      Colour.
	 * @param float  $amount Share of $b.
	 */
	public static function mix( string $a, string $b, float $amount ): string {
		$ca  = self::rgb( $a );
		$cb  = self::rgb( $b );
		$out = array();
		for ( $i = 0; $i < 3; $i++ ) {
			$out[] = $ca[ $i ] + ( $cb[ $i ] - $ca[ $i ] ) * $amount;
		}
		return self::to_hex( $out );
	}

	/**
	 * Relative luminance (WCAG), 0 to 1.
	 *
	 * @param string $hex Colour.
	 */
	public static function luminance( string $hex ): float {
		$sum = 0.0;
		foreach ( self::rgb( $hex ) as $i => $channel ) {
			$c    = $channel / 255;
			$c    = $c <= 0.03928 ? $c / 12.92 : ( ( $c + 0.055 ) / 1.055 ) ** 2.4;
			$sum += array( 0.2126, 0.7152, 0.0722 )[ $i ] * $c;
		}
		return $sum;
	}

	/**
	 * WCAG contrast ratio of two colours.
	 *
	 * @param string $a Colour.
	 * @param string $b Colour.
	 */
	public static function contrast( string $a, string $b ): float {
		$la = self::luminance( $a );
		$lb = self::luminance( $b );
		return ( max( $la, $lb ) + 0.05 ) / ( min( $la, $lb ) + 0.05 );
	}

	/**
	 * Darken $hex toward black until it reaches $ratio contrast on white (for text and links).
	 *
	 * @param string $hex   Colour.
	 * @param float  $ratio Target contrast.
	 */
	public static function readable_on_white( string $hex, float $ratio = 4.5 ): string {
		$out = $hex;
		for ( $step = 0; $step < 20 && self::contrast( $out, '#ffffff' ) < $ratio; $step++ ) {
			$out = self::mix( $out, '#000000', 0.08 );
		}
		return $out;
	}

	/**
	 * Light-mode palette built from one brand colour.
	 *
	 * @param string $hex     Brand colour.
	 * @param bool   $surface Also tint the page surfaces (muted, border, input).
	 * @return array<string,string> Token map.
	 */
	public static function palette( string $hex, bool $surface = true ): array {
		$hex = self::hex( $hex );
		if ( '' === $hex ) {
			return array();
		}
		$text   = self::readable_on_white( $hex );
		$on     = self::contrast( $hex, '#ffffff' ) >= 3.0 ? '#ffffff' : '#111827';
		$deep   = self::readable_on_white( self::mix( $hex, '#000000', 0.35 ), 7.0 );
		$tokens = array(
			'color-primary'              => $hex,
			'color-primary-foreground'   => $on,
			'color-primary-hover'        => self::mix( $hex, '#000000', 0.14 ),
			'color-link'                 => $text,
			'color-ring'                 => $hex,
			'color-accent'               => self::mix( $hex, '#ffffff', 0.92 ),
			'color-accent-foreground'    => $deep,
			'color-badge-primary-bg'     => self::mix( $hex, '#ffffff', 0.93 ),
			'color-badge-primary-border' => self::mix( $hex, '#ffffff', 0.78 ),
			'color-badge-primary-fg'     => $deep,
			'color-tag-bg'               => self::mix( $hex, '#ffffff', 0.88 ),
			'color-tag-border'           => self::mix( $hex, '#ffffff', 0.68 ),
			'color-tag-fg'               => $deep,
			'color-pricing-highlight'    => $hex,
		);
		if ( $surface ) {
			$tokens['color-muted']  = self::mix( $hex, '#ffffff', 0.975 );
			$tokens['color-border'] = self::mix( self::mix( $hex, '#e5e7eb', 0.8 ), '#ffffff', 0.35 );
			$tokens['color-input']  = self::mix( self::mix( $hex, '#d1d5db', 0.8 ), '#ffffff', 0.1 );
		}
		return $tokens;
	}

	/**
	 * Dark-mode palette built from one brand colour (used where a page can be dark).
	 *
	 * @param string $hex Brand colour.
	 * @return array<string,string>
	 */
	public static function palette_dark( string $hex ): array {
		$hex = self::hex( $hex );
		if ( '' === $hex ) {
			return array();
		}
		$light = self::mix( $hex, '#ffffff', 0.45 );
		return array(
			'color-primary'              => $hex,
			'color-primary-foreground'   => self::contrast( $hex, '#ffffff' ) >= 3.0 ? '#ffffff' : '#111827',
			'color-primary-hover'        => self::mix( $hex, '#ffffff', 0.12 ),
			'color-link'                 => $light,
			'color-ring'                 => $light,
			'color-badge-primary-bg'     => self::mix( $hex, '#09090b', 0.82 ),
			'color-badge-primary-border' => self::mix( $hex, '#09090b', 0.6 ),
			'color-badge-primary-fg'     => $light,
			'color-pricing-highlight'    => $hex,
		);
	}
}
