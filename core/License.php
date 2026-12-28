<?php
/**
 * Licensing gate. The Pro plugin turns it on through the 'docuknow_is_pro' filter. Core makes no license checks of its own.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Core;

defined( 'ABSPATH' ) || exit;

final class License {

	/**
	 * Features that need Pro. None: everything in the free plugin works fully; Pro adds its own.
	 */
	public const PRO_FEATURES = array();

	/**
	 * Whether Pro is active (license valid).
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
