<?php
/**
 * Front-end assets. CSS loads only on pages that render a DocuKnow output.
 * The generated token CSS arrives through the 'docuknow_inline_css' filter (added by Theme).
 *
 * @package DocuKnow
 */

namespace DocuKnow\Core;

defined( 'ABSPATH' ) || exit;

final class Assets {

	private const HANDLE = 'docuknow';

	/** @var bool */
	private static bool $tokens_added = false;

	/** @var string[] */
	private static array $added = array();

	/**
	 * Cache-busting version for a bundled file: plugin version plus the file's change time, so edits show at once.
	 *
	 * @param string $rel Path inside the plugin, for example assets/css/dk-base.css.
	 */
	public static function ver( string $rel ): string {
		$file = DOCUKNOW_DIR . $rel;
		return DOCUKNOW_VERSION . ( is_readable( $file ) ? '.' . (string) filemtime( $file ) : '' );
	}

	/**
	 * Hook registration (registering a style does not print it).
	 */
	public static function init(): void {
		add_action( 'wp_enqueue_scripts', array( self::class, 'register' ) );
	}

	/**
	 * Register the base stylesheet.
	 */
	public static function register(): void {
		if ( ! wp_style_is( self::HANDLE, 'registered' ) ) {
			wp_register_style( 'docuknow-ui', DOCUKNOW_URL . 'assets/css/dk-ui.css', array(), self::ver( 'assets/css/dk-ui.css' ) );
			wp_register_style( self::HANDLE, DOCUKNOW_URL . 'assets/css/dk-base.css', array( 'docuknow-ui' ), self::ver( 'assets/css/dk-base.css' ) );
		}
	}

	/**
	 * Enqueue the base stylesheet plus token variables. Safe to call many times.
	 */
	public static function enqueue(): void {
		self::register();
		wp_enqueue_style( self::HANDLE );
		if ( ! is_admin() ) {
			self::script( 'scheme-theme' ); // Light or dark follows the theme (P150).
		}
		if ( ! self::$tokens_added ) {
			self::$tokens_added = true;
			$css                = (string) apply_filters( 'docuknow_inline_css', '' );
			if ( '' !== $css ) {
				wp_add_inline_style( self::HANDLE, wp_strip_all_tags( $css ) );
			}
		}
	}

	/**
	 * Enqueue a front-end script from assets/js (no jQuery, loaded in the footer).
	 *
	 * @param string $name File name without extension, e.g. "docs".
	 */
	public static function script( string $name ): void {
		$name = sanitize_key( $name );
		if ( '' === $name || ! is_readable( DOCUKNOW_DIR . 'assets/js/' . $name . '.js' ) ) {
			return;
		}
		$handle = 'docuknow-' . $name;
		if ( ! wp_script_is( $handle, 'registered' ) ) {
			wp_register_script( $handle, DOCUKNOW_URL . 'assets/js/' . $name . '.js', array(), self::ver( 'assets/js/' . $name . '.js' ), true );
		}
		wp_enqueue_script( $handle );
	}

	/**
	 * Add extra CSS once (layout rules per node). Duplicates are skipped.
	 *
	 * @param string $css CSS text.
	 */
	public static function add_inline( string $css ): void {
		$key = md5( $css );
		if ( '' === $css || isset( self::$added[ $key ] ) ) {
			return;
		}
		self::$added[ $key ] = $key;
		self::register();
		wp_add_inline_style( self::HANDLE, wp_strip_all_tags( $css ) );
	}
}
