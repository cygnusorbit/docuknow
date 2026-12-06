<?php
/**
 * Licensing gate. The Pro plugin turns it on through the 'docuknow_is_pro' filter.
 * Freemius loads only when its SDK folder exists and core/freemius-config.php holds real ids.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Core;

defined( 'ABSPATH' ) || exit;

final class License {

	/**
	 * Features that need Pro.
	 */
	public const PRO_FEATURES = array(
		'more_packs',
		'pack_overrides',
		'pack_export',
		'custom_css',
		'build_with_ai_layout',
		'multi_kb',
		'pricing_extras',
		'fa_kit',
	);

	/**
	 * Load Freemius if it is installed and configured. Does nothing otherwise.
	 */
	public static function init(): void {
		$sdk    = DOCUKNOW_DIR . 'vendor/freemius/start.php';
		$config = DOCUKNOW_DIR . 'core/freemius-config.php';
		if ( ! is_readable( $sdk ) || ! is_readable( $config ) ) {
			return;
		}
		$settings = include $config;
		if ( ! is_array( $settings ) || empty( $settings['id'] ) || empty( $settings['public_key'] ) ) {
			return;
		}
		require_once $sdk;
		if ( function_exists( 'fs_dynamic_init' ) ) {
			$fs = fs_dynamic_init( $settings );
			do_action( 'docuknow_freemius_loaded', $fs );
		}
	}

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
