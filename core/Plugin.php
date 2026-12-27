<?php
/**
 * Plugin lifecycle. Each patch adds its own init line at the anchor below.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Core;

defined( 'ABSPATH' ) || exit;

final class Plugin {

	/**
	 * Boot all parts. Order of the lines below is the order of patches.
	 */
	public static function boot(): void {
		Assets::init();
		License::init();
		Settings::init();
		TextOverrides::init();
		Admin\TextPage::init();
		Theme::init();
		Series::init();
		Modules::init();
		Admin\Menu::init();
		Admin\Promo::init();
		Admin\TemplatesPage::init();
		\DocuKnow\Modules\Docs\Module::register();
		\DocuKnow\Modules\Changelog\Module::register();
		\DocuKnow\Modules\Pricing\Module::register();
		Templates::init();
		Features::init();
		Admin\FeaturesPage::init();
		Mcp::init();
		Admin\McpPage::init();
		\DocuKnow\Modules\Docs\AiReady::capture();
		Stats::init();
		Caps::init();
		Layout\Demo::init();
		BetterDocsRedirect::init();
		ThemeCompat::init();
		PageCache::init();
		\DocuKnow\Modules\Chatbot\Bot::init();
		// @dk-anchor:boot
		add_action( 'init', array( self::class, 'maybe_flush_rewrites' ), 99 );
		do_action( 'docuknow_loaded' );
	}

	/**
	 * Activation: single site only in v1.
	 *
	 * @param bool $network_wide Whether activated network wide.
	 */
	public static function activate( $network_wide = false ): void {
		if ( is_multisite() && $network_wide ) {
			wp_die(
				esc_html__( 'DocuKnow does not support network activation yet. Activate it on a single site.', 'docuknow' ),
				'',
				array( 'back_link' => true )
			);
		}
		update_option( 'docuknow_flush', 1, false );
		update_option( 'docuknow_version', DOCUKNOW_VERSION, false );
	}

	/**
	 * Flush rewrite rules once after activation, after post types exist.
	 */
	public static function maybe_flush_rewrites(): void {
		if ( get_option( 'docuknow_flush' ) ) {
			flush_rewrite_rules();
			delete_option( 'docuknow_flush' );
		}
	}
}
