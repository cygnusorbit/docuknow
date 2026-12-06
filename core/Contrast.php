<?php
/**
 * WCAG contrast checks for the Theme page, with an automatic "nudge until it passes" suggestion.
 * Alpha is ignored: colors are treated as opaque.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Core;

defined( 'ABSPATH' ) || exit;

final class Contrast {

	/**
	 * Parse hex, rgb() or hsl() into [r,g,b] (0-255).
	 *
	 * @param string $color Color string.
	 */
	public static function parse( string $color ): ?array {
		$c = strtolower( trim( $color ) );
		if ( preg_match( '/^#([0-9a-f]{3,4})$/', $c, $m ) ) {
			$h = $m[1];
			return array( hexdec( $h[0] . $h[0] ), hexdec( $h[1] . $h[1] ), hexdec( $h[2] . $h[2] ) );
		}
		if ( preg_match( '/^#([0-9a-f]{6})(?:[0-9a-f]{2})?$/', $c, $m ) ) {
			return array( hexdec( substr( $m[1], 0, 2 ) ), hexdec( substr( $m[1], 2, 2 ) ), hexdec( substr( $m[1], 4, 2 ) ) );
		}
		if ( preg_match( '/^rgba?\(\s*(\d{1,3})\s*[, ]\s*(\d{1,3})\s*[, ]\s*(\d{1,3})/', $c, $m ) ) {
			return array( (float) $m[1], (float) $m[2], (float) $m[3] );
		}
		if ( preg_match( '/^hsla?\(\s*(\d{1,3}(?:\.\d+)?)(?:deg)?\s*[, ]\s*(\d{1,3}(?:\.\d+)?)%\s*[, ]\s*(\d{1,3}(?:\.\d+)?)%/', $c, $m ) ) {
			return self::hsl_to_rgb( (float) $m[1], (float) $m[2] / 100, (float) $m[3] / 100 );
		}
		return null;
	}

	/**
	 * HSL to RGB.
	 */
	private static function hsl_to_rgb( float $h, float $s, float $l ): array {
		$h = fmod( $h, 360 ) / 360;
		if ( 0.0 === $s ) {
			$v = $l * 255;
			return array( $v, $v, $v );
		}
		$q   = $l < 0.5 ? $l * ( 1 + $s ) : $l + $s - $l * $s;
		$p   = 2 * $l - $q;
		$out = array();
		foreach ( array( $h + 1 / 3, $h, $h - 1 / 3 ) as $t ) {
			if ( $t < 0 ) {
				++$t;
			}
			if ( $t > 1 ) {
				--$t;
			}
			if ( $t < 1 / 6 ) {
				$v = $p + ( $q - $p ) * 6 * $t;
			} elseif ( $t < 1 / 2 ) {
				$v = $q;
			} elseif ( $t < 2 / 3 ) {
				$v = $p + ( $q - $p ) * ( 2 / 3 - $t ) * 6;
			} else {
				$v = $p;
			}
			$out[] = $v * 255;
		}
		return $out;
	}

	/**
	 * Relative luminance.
	 *
	 * @param array $rgb [r,g,b].
	 */
	public static function luminance( array $rgb ): float {
		$lin = array();
		foreach ( $rgb as $channel ) {
			$c     = max( 0, min( 255, $channel ) ) / 255;
			$lin[] = $c <= 0.03928 ? $c / 12.92 : pow( ( $c + 0.055 ) / 1.055, 2.4 );
		}
		return 0.2126 * $lin[0] + 0.7152 * $lin[1] + 0.0722 * $lin[2];
	}

	/**
	 * Contrast ratio of two colors, or null if either cannot be parsed.
	 */
	public static function ratio( string $a, string $b ): ?float {
		$pa = self::parse( $a );
		$pb = self::parse( $b );
		if ( null === $pa || null === $pb ) {
			return null;
		}
		$la = self::luminance( $pa );
		$lb = self::luminance( $pb );
		return ( max( $la, $lb ) + 0.05 ) / ( min( $la, $lb ) + 0.05 );
	}

	/**
	 * Text/background pairs that are checked. 'adjust' is the color that the suggestion nudges.
	 */
	public static function pairs(): array {
		return array(
			array(
				'label'  => 'Text on page background',
				'adjust' => 'color-foreground',
				'other'  => 'color-background',
			),
			array(
				'label'  => 'Text on cards',
				'adjust' => 'color-card-foreground',
				'other'  => 'color-card',
			),
			array(
				'label'  => 'Muted text on page background',
				'adjust' => 'color-muted-foreground',
				'other'  => 'color-background',
			),
			array(
				'label'  => 'Links on page background',
				'adjust' => 'color-link',
				'other'  => 'color-background',
			),
			array(
				'label'  => 'Button text on primary',
				'adjust' => 'color-primary',
				'other'  => 'color-primary-foreground',
			),
			array(
				'label'  => 'Secondary text on secondary surface',
				'adjust' => 'color-secondary-foreground',
				'other'  => 'color-secondary',
			),
		);
	}

	/**
	 * Check all pairs for one scheme.
	 *
	 * @param array  $vars   Resolved token map for the scheme.
	 * @param string $scheme 'light' or 'dark'.
	 * @param float  $min    Minimum ratio.
	 * @return array[] Each: label, scheme, adjust, other, ratio, min, pass, suggestion.
	 */
	public static function audit( array $vars, string $scheme, float $min = 4.5 ): array {
		$rows = array();
		foreach ( self::pairs() as $pair ) {
			if ( ! isset( $vars[ $pair['adjust'] ], $vars[ $pair['other'] ] ) ) {
				continue;
			}
			$ratio = self::ratio( $vars[ $pair['adjust'] ], $vars[ $pair['other'] ] );
			if ( null === $ratio ) {
				continue;
			}
			$pass   = $ratio >= $min;
			$rows[] = array(
				'label'      => $pair['label'],
				'scheme'     => $scheme,
				'adjust'     => $pair['adjust'],
				'other'      => $pair['other'],
				'ratio'      => round( $ratio, 2 ),
				'min'        => $min,
				'pass'       => $pass,
				'suggestion' => $pass ? '' : self::suggest( $vars[ $pair['adjust'] ], $vars[ $pair['other'] ], $min ),
			);
		}
		return $rows;
	}

	/**
	 * Nudge $adjust away from $other (darker on a light partner, lighter on a dark one) until it reaches $min.
	 * Returns a hex color; returns the input unchanged if it cannot be parsed.
	 */
	public static function suggest( string $adjust, string $other, float $min = 4.5 ): string {
		$rgb = self::parse( $adjust );
		$oth = self::parse( $other );
		if ( null === $rgb || null === $oth ) {
			return $adjust;
		}
		$target = self::luminance( $oth ) > 0.5 ? array( 0, 0, 0 ) : array( 255, 255, 255 );
		for ( $step = 0; $step <= 100; $step += 2 ) {
			$t    = $step / 100;
			$mix  = array(
				$rgb[0] + ( $target[0] - $rgb[0] ) * $t,
				$rgb[1] + ( $target[1] - $rgb[1] ) * $t,
				$rgb[2] + ( $target[2] - $rgb[2] ) * $t,
			);
			$hex  = self::to_hex( $mix );
			$test = self::ratio( $hex, $other );
			if ( null !== $test && $test >= $min ) {
				return $hex;
			}
		}
		return self::to_hex( $target );
	}

	/**
	 * [r,g,b] to #rrggbb.
	 *
	 * @param array $rgb Channels.
	 */
	public static function to_hex( array $rgb ): string {
		return sprintf( '#%02x%02x%02x', (int) round( $rgb[0] ), (int) round( $rgb[1] ), (int) round( $rgb[2] ) );
	}
}
