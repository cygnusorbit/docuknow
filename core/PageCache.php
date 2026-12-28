<?php
/**
 * Cache plugins clear a page when its post changes, but not when an option or term order does.
 * Purge them when DocuKnow's series, colours, settings or category order change.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Core;

defined( 'ABSPATH' ) || exit;

final class PageCache {

	private const OPTIONS = array( 'docuknow_series', 'docuknow_series_opts', 'docuknow_series_colors', 'docuknow_settings', 'docuknow_templates', 'docuknow_texts' );

	/**
	 * Whether a purge is already queued.
	 *
	 * @var bool
	 */
	private static $queued = false;

	/**
	 * Hook registration.
	 */
	public static function init(): void {
		foreach ( self::OPTIONS as $option ) {
			add_action( 'add_option_' . $option, array( self::class, 'queue' ), 10, 0 );
			add_action( 'update_option_' . $option, array( self::class, 'queue' ), 10, 0 );
			add_action( 'delete_option_' . $option, array( self::class, 'queue' ), 10, 0 );
		}
		add_action( 'added_term_meta', array( self::class, 'term_meta' ), 10, 3 );
		add_action( 'updated_term_meta', array( self::class, 'term_meta' ), 10, 3 );
	}

	/**
	 * Category order changed.
	 *
	 * @param mixed  $meta_id Meta row id.
	 * @param mixed  $term_id Term id.
	 * @param string $key     Meta key.
	 */
	public static function term_meta( $meta_id, $term_id, $key ): void {
		if ( 'docuknow_order' === $key || 'docuknow_series' === $key ) {
			self::queue();
		}
	}

	/**
	 * Purge once, at the end of the request.
	 */
	public static function queue(): void {
		if ( ! self::$queued ) {
			self::$queued = true;
			add_action( 'shutdown', array( self::class, 'purge' ), 0 );
		}
	}

	/**
	 * Ask the common cache plugins to clear.
	 */
	public static function purge(): void {
		do_action( 'litespeed_purge_all' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- LiteSpeed Cache's own hook.
		foreach ( array( 'rocket_clean_domain', 'w3tc_flush_all', 'wp_cache_clear_cache', 'sg_cachepress_purge_cache' ) as $purge ) {
			if ( function_exists( $purge ) ) {
				$purge();
			}
		}
	}
}
