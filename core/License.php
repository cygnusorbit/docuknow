<?php
/**
 * Tells the free plugin whether the separate Pro plugin is active ('docuknow_is_pro' filter), so it can hide its Pro notes. Nothing in the free plugin is locked.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Core;

defined( 'ABSPATH' ) || exit;

final class License {

	/**
	 * Always empty: everything in the free plugin works fully.
	 */
	public const PRO_FEATURES = array();

	/**
	 * Whether the separate Pro plugin is active.
	 */
	public static function is_pro(): bool {
		return (bool) apply_filters( 'docuknow_is_pro', false );
	}

	/**
	 * Whether a feature is available on this site.
	 *
	 * @param string $feature Feature name.
	 */
	public static function can( string $feature ): bool {
		if ( ! in_array( $feature, self::PRO_FEATURES, true ) ) {
			return true;
		}
		return (bool) apply_filters( 'docuknow_can', self::is_pro(), $feature );
	}
}
