<?php
/**
 * Themes that expect every template to bring its own page wrapper. Block themes and ordinary
 * classic themes are left alone.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Core;

use DocuKnow\Modules\Docs\Components;

defined( 'ABSPATH' ) || exit;

final class ThemeCompat {

	/**
	 * Marks public pages that take typography from the theme.
	 *
	 * @param string[] $classes Body classes.
	 * @return string[]
	 */
	public static function body_class( $classes ) {
		if ( Settings::get( 'theme_type' ) ) {
			$classes[] = 'dk-theme-type';
		}
		return $classes;
	}

	/**
	 * Hook registration.
	 */
	public static function init(): void {
		add_filter( 'body_class', array( self::class, 'body_class' ) );
		add_filter( 'get_the_archive_title', array( self::class, 'title' ) );
	}

	/**
	 * "Documentation" instead of "Archives: Documentations" in theme title banners.
	 *
	 * @param string $title Archive title.
	 */
	public static function title( $title ) {
		if ( is_post_type_archive( 'docuknow_release' ) ) {
			return __( 'Changelog', 'docuknow' );
		}
		return is_post_type_archive( Components::POST_TYPE ) ? __( 'Documentation', 'docuknow' ) : $title;
	}

	/**
	 * Kallyas: header floats over the page, so it needs the sub-header and a container.
	 */
	private static function kallyas(): bool {
		return class_exists( '\WpkPageHelper' ) && method_exists( '\WpkPageHelper', 'zn_get_subheader' );
	}

	/**
	 * Print what goes between the theme header and our content.
	 */
	public static function open(): void {
		if ( self::kallyas() ) {
			// Single docs keep the theme's own title; listings would otherwise show the first doc's title.
			if ( is_singular() ) {
				\WpkPageHelper::zn_get_subheader();
			} else {
				if ( is_search() ) {
					/* translators: %s: search words. */
					$title = sprintf( __( 'Search results for: %s', 'docuknow' ), get_search_query( false ) );
				} else {
					$title = is_tax() ? single_term_title( '', false ) : ( is_post_type_archive( 'docuknow_release' ) ? __( 'Changelog', 'docuknow' ) : __( 'Documentation', 'docuknow' ) );
				}
				\WpkPageHelper::zn_get_subheader( array( 'title' => esc_html( $title ), 'show_date' => false ) );
			}
			echo '<section id="content" class="site-content"><div class="container"><div class="row"><div class="col-sm-12">';
		}
	}

	/**
	 * Close what open() started.
	 */
	public static function close(): void {
		if ( self::kallyas() ) {
			echo '</div></div></div></section>';
		}
	}
}
