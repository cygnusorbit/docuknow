<?php
/**
 * Pure helpers for pricing plans (no WordPress calls, unit tested).
 *
 * @package DocuKnow
 */

namespace DocuKnow\Modules\Pricing;

defined( 'ABSPATH' ) || exit;

final class Plans {

	/**
	 * A price: digits with an optional decimal part, or empty.
	 *
	 * @param mixed $value Raw value.
	 */
	public static function clean_price( $value ): string {
		$value = is_string( $value ) || is_numeric( $value ) ? trim( (string) $value ) : '';
		$value = str_replace( ',', '.', $value );
		return preg_match( '/^\d{1,7}(\.\d{1,2})?$/', $value ) ? $value : '';
	}

	/**
	 * Currency symbol or code, short, no markup.
	 *
	 * @param mixed $value Raw value.
	 */
	public static function clean_currency( $value ): string {
		$value = is_string( $value ) ? trim( $value ) : '';
		$value = (string) preg_replace( '/[<>"\'&]/u', '', $value );
		return function_exists( 'mb_substr' ) ? mb_substr( $value, 0, 4 ) : substr( $value, 0, 4 );
	}

	/**
	 * Feature lines. A leading "-" marks a feature the plan does not include.
	 *
	 * @param string $text Raw text, one feature per line.
	 * @return array<int,array{text:string,included:bool}>
	 */
	public static function features( string $text ): array {
		$out = array();
		foreach ( preg_split( '/\R/u', $text ) ?: array() as $line ) {
			$line = trim( $line );
			if ( '' === $line ) {
				continue;
			}
			$included = true;
			if ( '-' === $line[0] ) {
				$included = false;
				$line     = trim( substr( $line, 1 ) );
			}
			if ( '' !== $line ) {
				$out[] = array(
					'text'     => $line,
					'included' => $included,
				);
			}
		}
		return $out;
	}

	/**
	 * Savings of yearly against twelve months, as whole percent (0 when not cheaper).
	 *
	 * @param string $monthly Monthly price.
	 * @param string $yearly  Yearly price.
	 */
	public static function saving( string $monthly, string $yearly ): int {
		$m = (float) $monthly;
		$y = (float) $yearly;
		if ( $m <= 0 || $y <= 0 || $y >= $m * 12 ) {
			return 0;
		}
		return (int) round( ( 1 - $y / ( $m * 12 ) ) * 100 );
	}
}
