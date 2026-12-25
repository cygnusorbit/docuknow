<?php
/**
 * Old BetterDocs addresses: once BetterDocs is off they 404, so send them to the published DocuKnow copy.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Core;

use DocuKnow\Modules\Docs\Components;

defined( 'ABSPATH' ) || exit;

final class BetterDocsRedirect {

	private const SOURCE = 'dk_bd_source';

	/**
	 * Hook registration.
	 */
	public static function init(): void {
		add_action( 'template_redirect', array( self::class, 'redirect' ), 2 );
	}

	/**
	 * Redirect a 404 that was a BetterDocs doc or category.
	 */
	public static function redirect(): void {
		if ( ! is_404() || empty( $_SERVER['REQUEST_URI'] ) ) {
			return;
		}
		$home = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
		$path = (string) wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH );
		if ( '' !== $home && 0 === strpos( $path, $home ) ) {
			$path = substr( $path, strlen( $home ) );
		}
		$parts = array_values( array_filter( explode( '/', $path ) ) );
		if ( count( $parts ) < 2 ) {
			return;
		}
		$set  = (array) get_option( 'betterdocs_settings', array() );
		$docs = sanitize_title( (string) ( $set['docs_slug'] ?? '' ) );
		$cats = sanitize_title( (string) ( $set['category_slug'] ?? '' ) );
		$last = sanitize_title( (string) end( $parts ) );
		$url  = '';
		if ( ( '' === $cats ? 'docs-category' : $cats ) === $parts[0] ) {
			$url = self::category_url( $last );
		} elseif ( ( '' === $docs ? 'docs' : $docs ) === $parts[0] ) {
			$url = self::doc_url( $last );
		}
		if ( '' !== $url ) {
			wp_safe_redirect( $url, 301 );
			exit;
		}
	}

	/**
	 * Published copy of the BetterDocs doc with this slug.
	 *
	 * @param string $slug Doc slug.
	 */
	private static function doc_url( string $slug ): string {
		$old = get_posts(
			array(
				'post_type'        => 'docs',
				'name'             => $slug,
				'post_status'      => 'any',
				'posts_per_page'   => 1,
				'fields'           => 'ids',
				'suppress_filters' => true,
			)
		);
		if ( ! $old ) {
			return '';
		}
		$new = get_posts(
			array(
				'post_type'      => Components::POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_key'       => self::SOURCE, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- 404 requests only.
				'meta_value'     => (int) $old[0], // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- 404 requests only.
			)
		);
		return $new ? (string) get_permalink( (int) $new[0] ) : '';
	}

	/**
	 * Imported category with this slug.
	 *
	 * @param string $slug Category slug.
	 */
	private static function category_url( string $slug ): string {
		$term = get_term_by( 'slug', $slug, Components::TAX_CAT );
		if ( ! $term || ! get_term_meta( (int) $term->term_id, self::SOURCE, true ) ) {
			return '';
		}
		$url = get_term_link( $term );
		return is_wp_error( $url ) ? '' : (string) $url;
	}
}
