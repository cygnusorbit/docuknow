<?php
/**
 * Parses the plain-text change list of a release. One change per line: "type: text".
 * Lines starting with "- " or with an unknown type count as "improved".
 *
 * @package DocuKnow
 */

namespace DocuKnow\Modules\Changelog;

defined( 'ABSPATH' ) || exit;

final class Parser {

	public const TYPES = array( 'new', 'improved', 'fixed', 'security', 'removed' );

	/**
	 * Parse text into changes.
	 *
	 * @param string $text Raw text.
	 * @return array<int,array{type:string,text:string}>
	 */
	public static function parse( string $text ): array {
		$out = array();
		foreach ( preg_split( '/\R/u', $text ) ?: array() as $line ) {
			$line = trim( $line );
			if ( '' === $line ) {
				continue;
			}
			$type = 'improved';
			if ( preg_match( '/^([A-Za-z]+)\s*:\s*(.*)$/u', $line, $m ) && in_array( strtolower( $m[1] ), self::TYPES, true ) ) {
				$type = strtolower( $m[1] );
				$line = trim( $m[2] );
			} else {
				$line = trim( (string) preg_replace( '/^[-*]\s+/u', '', $line ) );
			}
			if ( '' !== $line ) {
				$out[] = array(
					'type' => $type,
					'text' => $line,
				);
			}
		}
		return $out;
	}

	/**
	 * Valid version label or empty.
	 *
	 * @param mixed $value Raw value.
	 */
	public static function clean_version( $value ): string {
		$value = is_string( $value ) ? trim( $value ) : '';
		return preg_match( '/^[0-9A-Za-z][0-9A-Za-z.\-+]{0,29}$/', $value ) ? $value : '';
	}

	/**
	 * Suggest the next version: the highest one found, with its last number raised by one.
	 * 1.0.2 gives 1.0.3, 2.1 gives 2.2, 4 gives 5, 1.0.009 gives 1.0.010 (zero padding is kept). Anything else after the numbers is dropped.
	 *
	 * @param string[] $versions Existing versions.
	 */
	public static function next_version( array $versions ): string {
		$best   = '';
		$prefix = '';
		foreach ( $versions as $version ) {
			if ( ! preg_match( '/^([vV]?)([0-9]+(?:\.[0-9]+)*)/', trim( (string) $version ), $m ) ) {
				continue;
			}
			if ( '' === $best || version_compare( $m[2], $best, '>' ) ) {
				$best   = $m[2];
				$prefix = $m[1];
			}
		}
		if ( '' === $best ) {
			return '';
		}
		$parts = explode( '.', $best );
		$last  = count( $parts ) - 1;
		$width = ( strlen( $parts[ $last ] ) > 1 && '0' === $parts[ $last ][0] ) ? strlen( $parts[ $last ] ) : 0;
		$next  = (string) ( (int) $parts[ $last ] + 1 );

		$parts[ $last ] = $width ? str_pad( $next, $width, '0', STR_PAD_LEFT ) : $next;
		return $prefix . implode( '.', $parts );
	}
}
