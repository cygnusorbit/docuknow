<?php
/**
 * Replaces DocuKnow's visitor-facing phrases with the site owner's wording. Admin screens keep the original text.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Core;

defined( 'ABSPATH' ) || exit;

final class TextOverrides {

	public const OPTION = 'docuknow_texts';

	/**
	 * Saved wording as source => replacement.
	 *
	 * @var array|null
	 */
	private static $map = null;

	/**
	 * Hook registration.
	 */
	public static function init(): void {
		add_filter( 'gettext_docuknow', array( self::class, 'single' ), 20, 2 );
		add_filter( 'ngettext_docuknow', array( self::class, 'plural' ), 20, 4 );
	}

	/**
	 * Saved wording.
	 */
	public static function all(): array {
		if ( null === self::$map ) {
			$stored    = get_option( self::OPTION, array() );
			self::$map = is_array( $stored ) ? $stored : array();
		}
		return self::$map;
	}

	/**
	 * Store the submitted wording. Empty means default; a changed set of placeholders is refused.
	 *
	 * @param array $raw Rows of array( source, text ).
	 * @return int Number of rows refused.
	 */
	public static function save( array $raw ): int {
		$known = array();
		foreach ( TextCatalog::groups() as $group ) {
			$known = array_merge( $known, $group['texts'] );
		}
		$out     = array();
		$refused = 0;
		$by_key  = array_combine( array_map( 'sanitize_text_field', $known ), $known ); // The form values are sanitized, so match on the sanitized text.
		foreach ( $raw as $row ) {
			$source = isset( $row['s'] ) ? ( $by_key[ sanitize_text_field( (string) $row['s'] ) ] ?? '' ) : '';
			$text   = isset( $row['t'] ) ? trim( wp_strip_all_tags( (string) $row['t'] ) ) : '';
			if ( '' === $text || ! in_array( $source, $known, true ) ) {
				continue;
			}
			if ( ! self::safe( $source, $text ) ) {
				++$refused;
				continue;
			}
			$out[ $source ] = mb_substr( $text, 0, 300 );
		}
		update_option( self::OPTION, $out );
		self::$map = $out;
		return $refused;
	}

	/**
	 * Whether the replacement keeps the placeholders of the source, so formatting it cannot fail.
	 */
	public static function safe( string $source, string $text ): bool {
		$find = '/%(?:\\d+\\$)?[sd]/';
		preg_match_all( $find, $source, $want );
		preg_match_all( $find, str_replace( '%%', '', $text ), $have );
		$a = $want[0];
		$b = $have[0];
		sort( $a );
		sort( $b );
		if ( $a !== $b ) {
			return false;
		}
		return ! $a || false === strpos( (string) preg_replace( $find, '', str_replace( '%%', '', $text ) ), '%' );
	}

	/**
	 * Visitor requests only: pages and front-end AJAX.
	 */
	private static function active(): bool {
		return ! is_admin() || wp_doing_ajax();
	}

	/**
	 * Filter gettext_docuknow.
	 *
	 * @param mixed $translation Translated text.
	 * @param mixed $text        Source text.
	 */
	public static function single( $translation, $text ) {
		if ( ! self::active() ) {
			return $translation;
		}
		$map = self::all();
		return $map[ (string) $text ] ?? $translation;
	}

	/**
	 * Filter ngettext_docuknow.
	 *
	 * @param mixed $translation Translated text.
	 * @param mixed $single      Singular source.
	 * @param mixed $plural      Plural source.
	 * @param mixed $number      Count.
	 */
	public static function plural( $translation, $single, $plural, $number ) {
		return self::single( $translation, 1 === (int) $number ? $single : $plural );
	}
}
