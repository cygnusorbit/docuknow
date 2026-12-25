<?php
/**
 * Doc category page: category tree on the left, a header box and the list of docs on the right.
 * Shown by the [docuknow_category] shortcode, which the "Doc category" block template uses.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Modules\Docs;

use DocuKnow\Core\Assets;
use DocuKnow\Core\Icons;

defined( 'ABSPATH' ) || exit;

final class CategoryPage {

	/**
	 * Hook registration.
	 */
	public static function init(): void {
		add_shortcode( 'docuknow_category', array( self::class, 'render' ) );
	}

	/**
	 * Render the viewed category, or the category given as slug="...".
	 *
	 * @param array|string $atts Shortcode attributes.
	 */
	public static function render( $atts = array() ): string {
		$slug    = is_array( $atts ) && ! empty( $atts['slug'] ) ? sanitize_title( $atts['slug'] ) : '';
		$term    = '' !== $slug ? get_term_by( 'slug', $slug, Components::TAX_CAT ) : get_queried_object();
		$product = $term instanceof \WP_Term ? (int) get_term_meta( $term->term_id, Product::META, true ) : 0;
		return \DocuKnow\Core\ProductTheme::apply(
			$product,
			static function () use ( $atts ): string {
				return self::build( $atts );
			}
		);
	}

	/**
	 * The category page in whatever series is current.
	 *
	 * @param array|string $atts Attributes.
	 */
	private static function build( $atts ): string {
		$atts = shortcode_atts( array( 'slug' => '' ), (array) $atts, 'docuknow_category' );
		$term = '' !== $atts['slug'] ? get_term_by( 'slug', sanitize_title( $atts['slug'] ), Components::TAX_CAT ) : get_queried_object();
		if ( ! $term instanceof \WP_Term || Components::TAX_CAT !== $term->taxonomy ) {
			return '';
		}
		Assets::enqueue();
		$docs = get_posts(
			(array) apply_filters(
				'docuknow_doc_query_args',
				array(
					'post_type'           => Components::POST_TYPE,
					'post_status'         => 'publish',
					'posts_per_page'      => 100,
					'orderby'             => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
					'no_found_rows'       => true,
					'ignore_sticky_posts' => true,
					'tax_query'           => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- one category.
						array(
							'taxonomy' => Components::TAX_CAT,
							'field'    => 'term_id',
							'terms'    => array( (int) $term->term_id ),
						),
					),
				)
			)
		);
		$nav   = (bool) apply_filters( 'docuknow_doc_sidebar', true ) ? Single::sidebar( null, (int) $term->term_id ) : '';
		$scheme = (string) apply_filters( 'docuknow_scheme', 'auto' );
		$scheme = in_array( $scheme, array( 'light', 'dark', 'auto' ), true ) ? $scheme : 'auto';
		$count  = count( $docs );

		$html  = '<div class="dk dk-doc dk-catpage alignwide' . ( '' !== $nav ? ' dk-doc--has-nav' : '' ) . \DocuKnow\Core\Series::root_class( 'docs' ) . '" data-dk-module="docs" data-dk-scheme="' . esc_attr( $scheme ) . '"><div class="dk-doc__grid">';
		if ( '' !== $nav ) {
			$html .= '<aside class="dk-doc__nav" aria-label="' . esc_attr__( 'Documentation', 'docuknow' ) . '">' . $nav . '</aside>';
		}
		$html .= '<div class="dk-doc__main">' . self::crumbs( $term ) . '<header class="dk-cathead"><span class="dk-cathead__icon">' . Icons::get( 'folder' ) . '</span><h1 class="dk-cathead__title">' . esc_html( $term->name ) . '</h1>';
		/* translators: %s: number of docs. */
		$html .= '<p class="dk-cathead__count">' . esc_html( sprintf( _n( '%s Doc', '%s Documentations', $count, 'docuknow' ), number_format_i18n( $count ) ) ) . '</p>';
		if ( '' !== trim( (string) $term->description ) ) {
			$html .= '<p class="dk-cathead__desc">' . esc_html( $term->description ) . '</p>';
		}
		$html .= '</header>' . self::subcats( $term );
		if ( ! $docs ) {
			if ( false !== strpos( $html, 'dk-subcats' ) ) {
				return $html . '</div></div></div>';
			}
			return $html . '<p class="dk-live__none">' . esc_html__( 'No documentations in this category yet.', 'docuknow' ) . '</p></div></div></div>';
		}
		$html .= '<ul class="dk-entries">';
		foreach ( $docs as $doc ) {
			$excerpt = get_the_excerpt( $doc );
			$html   .= '<li class="dk-entry"><div class="dk-entry__top"><a class="dk-entry__title" href="' . esc_url( (string) get_permalink( $doc ) ) . '"><span class="dk-entry__icon">' . Icons::get( 'file' ) . '</span>' . esc_html( get_the_title( $doc ) ) . '</a>'
				. '<span class="dk-entry__chip">' . esc_html__( 'Last Updated', 'docuknow' ) . ': ' . esc_html( get_the_modified_date( '', $doc ) ) . '</span></div>'
				. ( '' !== $excerpt ? '<p class="dk-entry__excerpt">' . esc_html( wp_trim_words( $excerpt, 30 ) ) . '</p>' : '' ) . '</li>';
		}
		return $html . '</ul></div></div></div>';
	}

	/**
	 * Breadcrumb: docs home, the parent categories, then this one.
	 *
	 * @param \WP_Term $term Category.
	 */
	private static function crumbs( \WP_Term $term ): string {
		$sep   = '<span class="dk-crumbs__sep">' . Icons::get( 'chevron-right' ) . '</span>';
		$items = array();
		$root  = get_post_type_archive_link( Components::POST_TYPE );
		if ( $root ) {
			$items[] = '<a href="' . esc_url( $root ) . '">' . esc_html( \DocuKnow\Core\Features::crumb_home() ) . '</a>';
		}
		foreach ( array_reverse( get_ancestors( (int) $term->term_id, Components::TAX_CAT, 'taxonomy' ) ) as $id ) {
			$parent = get_term( (int) $id, Components::TAX_CAT );
			$url    = $parent && ! is_wp_error( $parent ) ? get_term_link( $parent ) : '';
			if ( $parent && ! is_wp_error( $parent ) && ! is_wp_error( $url ) ) {
				$items[] = '<a href="' . esc_url( $url ) . '">' . esc_html( $parent->name ) . '</a>';
			}
		}
		$items[] = '<span aria-current="page">' . esc_html( $term->name ) . '</span>';
		return '<nav class="dk-crumbs" aria-label="' . esc_attr__( 'Breadcrumb', 'docuknow' ) . '">' . implode( $sep, $items ) . '</nav>';
	}

	/**
	 * Subcategories of the viewed category as a row of links with their doc counts.
	 *
	 * @param \WP_Term $term Category.
	 */
	private static function subcats( \WP_Term $term ): string {
		$kids = get_terms(
			array(
				'taxonomy'   => Components::TAX_CAT,
				'parent'     => (int) $term->term_id,
				'hide_empty' => true,
			)
		);
		if ( is_wp_error( $kids ) || ! $kids ) {
			return '';
		}
		usort( $kids, static fn( $a, $b ) => Hierarchy::compare( (int) $a->term_id, (int) $b->term_id ) );
		$out = '<ul class="dk-subcats">';
		foreach ( $kids as $kid ) {
			$url = get_term_link( $kid );
			if ( is_wp_error( $url ) ) {
				continue;
			}
			$out .= '<li><a class="dk-subcats__link" href="' . esc_url( $url ) . '"><span class="dk-subcats__icon">' . Icons::get( 'folder' ) . '</span><span class="dk-subcats__name">' . esc_html( $kid->name ) . '</span><span class="dk-tree__count">' . (int) $kid->count . '</span></a></li>';
		}
		return $out . '</ul>';
	}
}
