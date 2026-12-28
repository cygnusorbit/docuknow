<?php
/**
 * Product choice. With two or more products that have published items, a list first shows a card per
 * product, then the chosen product's items (?docuknow_product=slug) with a link back.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Core;

use DocuKnow\Core\Layout\Renderer;
use DocuKnow\Modules\Changelog\Module as Changelog;
use DocuKnow\Modules\Changelog\Products as ProductImages;
use DocuKnow\Modules\Docs\Components;
use DocuKnow\Modules\Docs\Faq;
use DocuKnow\Modules\Docs\Glossary;
use DocuKnow\Modules\Docs\Product;
use DocuKnow\Modules\Pricing\Module as Pricing;

defined( 'ABSPATH' ) || exit;

final class ProductPicker {

	public const ARG = 'docuknow_product';

	/** Lists that start with a product choice. */
	public const MODULES = array( 'docs', 'kb', 'changelog', 'pricing', 'faq', 'glossary' );

	/**
	 * The choice (or the chosen product's list), or null when no choice is needed.
	 *
	 * @param string   $module One of self::MODULES.
	 * @param callable $render Receives the chosen product slug and returns its HTML.
	 */
	public static function gate( string $module, callable $render ): ?string {
		if ( ! self::wanted( $module ) ) {
			return null;
		}
		$list = self::products( $module );
		if ( count( $list ) < 2 ) {
			return null;
		}
		$chosen = isset( $_GET[ self::ARG ] ) ? sanitize_title( wp_unslash( $_GET[ self::ARG ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only display choice.
		foreach ( $list as $id => $item ) {
			if ( $item['slug'] === $chosen ) {
				return ProductTheme::apply(
					(int) $id,
					static function () use ( $module, $item, $chosen, $render ): string {
						return self::bar( $module, $item['name'] ) . Product::scope(
							$chosen,
							static function () use ( $chosen, $render ): string {
								return (string) $render( $chosen );
							}
						);
					}
				);
			}
		}
		return self::cards( $module, $list );
	}

	/**
	 * Whether this request may show a choice: switched on, a visitor page, and not already about
	 * one product, doc, category or knowledge base.
	 */
	private static function wanted( string $module ): bool {
		if ( ! in_array( $module, self::MODULES, true ) || is_admin() || ! taxonomy_exists( Product::TAX ) || Product::context( false ) ) {
			return false;
		}
		if ( ! Features::on( 'archive_products' ) || ! (bool) apply_filters( 'docuknow_product_picker', true, $module ) ) {
			return false;
		}
		if ( 'docs' === $module && ! (bool) apply_filters( 'docuknow_archive_products', true ) ) {
			return false;
		}
		if ( did_action( 'wp' ) && ( is_tax( array( Components::TAX_CAT, Components::TAX_KB ) ) || is_singular( array( Components::POST_TYPE, 'docuknow_release' ) ) ) ) {
			return false;
		}
		return true;
	}

	/**
	 * Products with something published for this list, as id => array.
	 */
	private static function products( string $module ): array {
		$terms = get_terms(
			array(
				'taxonomy'   => Product::TAX,
				'hide_empty' => false,
				'orderby'    => 'name',
			)
		);
		$out = array();
		foreach ( is_array( $terms ) ? $terms : array() as $term ) {
			$meta = self::meta( $module, (int) $term->term_id, (string) $term->slug );
			if ( '' === $meta ) {
				continue;
			}
			$out[ (int) $term->term_id ] = array(
				'name'  => $term->name,
				'slug'  => $term->slug,
				'desc'  => trim( (string) $term->description ),
				'meta'  => $meta,
				'image' => ProductImages::image_id( (int) $term->term_id ),
			);
		}
		return $out;
	}

	/**
	 * Published items of one type in a product: how many, and the last changed ID.
	 *
	 * @return array{0:int,1:int}
	 */
	private static function found( string $type, int $product ): array {
		$args = array(
			'post_type'      => $type,
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'orderby'        => 'modified',
			'order'          => 'DESC',
			'fields'         => 'ids',
			'tax_query'      => Product::scope_tax( $product ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- one product.
		);
		if ( Components::POST_TYPE === $type ) {
			$args = (array) apply_filters( 'docuknow_doc_query_args', $args );
		}
		$query = new \WP_Query( $args );
		return array( (int) $query->found_posts, $query->posts ? (int) $query->posts[0] : 0 );
	}

	/**
	 * The small line under a product name; empty when the product has nothing to show here.
	 */
	private static function meta( string $module, int $product, string $slug ): string {
		if ( 'kb' === $module ) {
			$count = count( Product::term_ids( Components::TAX_KB, $product ) );
			/* translators: %s: number of knowledge bases. */
			return $count ? sprintf( _n( '%s knowledge base', '%s knowledge bases', $count, 'docuknow' ), number_format_i18n( $count ) ) : '';
		}
		$types = array(
			'docs'      => Components::POST_TYPE,
			'changelog' => 'docuknow_release',
			'pricing'   => Pricing::POST_TYPE,
			'faq'       => Faq::POST_TYPE,
			'glossary'  => Glossary::POST_TYPE,
		);
		list( $count, $last ) = self::found( $types[ $module ], $product );
		if ( ! $count ) {
			return '';
		}
		$n = number_format_i18n( $count );
		if ( 'changelog' === $module ) {
			/* translators: %s: number of releases. */
			$line   = sprintf( _n( '%s release', '%s releases', $count, 'docuknow' ), $n );
			$newest = Changelog::releases( 1, $slug );
			$version = $newest ? (string) get_post_meta( $newest[0]->ID, Changelog::VERSION, true ) : '';
			/* translators: %s: version number. */
			return '' !== $version ? $line . ' · ' . sprintf( __( 'Latest %s', 'docuknow' ), $version ) : $line;
		}
		if ( 'pricing' === $module ) {
			/* translators: %s: number of plans. */
			return sprintf( _n( '%s plan', '%s plans', $count, 'docuknow' ), $n );
		}
		if ( 'faq' === $module ) {
			/* translators: %s: number of FAQ groups. */
			return sprintf( _n( '%s FAQ group', '%s FAQ groups', $count, 'docuknow' ), $n );
		}
		if ( 'glossary' === $module ) {
			/* translators: %s: number of glossary terms. */
			return sprintf( _n( '%s term', '%s terms', $count, 'docuknow' ), $n );
		}
		$cats = count( Product::term_ids( Components::TAX_CAT, $product ) );
		/* translators: %s: number of docs. */
		$line = sprintf( _n( '%s doc', '%s docs', $count, 'docuknow' ), $n );
		/* translators: %s: number of categories. */
		$line = sprintf( _n( '%s category', '%s categories', $cats, 'docuknow' ), number_format_i18n( $cats ) ) . ' · ' . $line;
		/* translators: %s: date. */
		return $last ? $line . ' · ' . sprintf( __( 'Updated %s', 'docuknow' ), (string) get_the_modified_date( '', $last ) ) : $line;
	}

	/**
	 * Sentence under "Choose a product".
	 */
	private static function sub( string $module ): string {
		$subs = array(
			'docs'      => __( 'Pick a product to read its documentation.', 'docuknow' ),
			'kb'        => __( 'Pick a product to see its knowledge bases.', 'docuknow' ),
			'changelog' => __( 'Pick a product to see what is new.', 'docuknow' ),
			'pricing'   => __( 'Pick a product to see its plans.', 'docuknow' ),
			'faq'       => __( 'Pick a product to read its questions and answers.', 'docuknow' ),
			'glossary'  => __( 'Pick a product to read its glossary.', 'docuknow' ),
		);
		return $subs[ $module ];
	}

	/**
	 * Wrapper attributes shared by the bar and the cards.
	 */
	private static function open( string $css, string $module ): string {
		$look = in_array( $module, Tokens::MODULES, true ) ? $module : 'docs';
		return '<div class="dk ' . $css . ' alignwide' . Series::root_class( $look ) . '" data-dk-module="' . esc_attr( $look ) . '" data-dk-scheme="auto">';
	}

	/**
	 * "All products" link and the chosen name.
	 */
	private static function bar( string $module, string $name ): string {
		return self::open( 'dk-products__bar', $module ) . '<a class="dk-btn dk-btn--sm dk-btn--outline" href="' . esc_url( remove_query_arg( self::ARG ) ) . '">&larr; ' . esc_html__( 'All products', 'docuknow' ) . '</a> <strong class="dk-products__current">' . esc_html( $name ) . '</strong></div>';
	}

	/**
	 * One card per product.
	 */
	private static function cards( string $module, array $list ): string {
		Assets::enqueue();
		$html = self::open( 'dk-products', $module ) . '<header class="dk-products__head"><h2 class="dk-products__title">' . esc_html__( 'Choose a product', 'docuknow' ) . '</h2><p class="dk-products__sub">' . esc_html( self::sub( $module ) ) . '</p></header><div class="dk-catgrid">';
		foreach ( $list as $item ) {
			$image = $item['image']
				? '<div class="dk-product__img">' . wp_get_attachment_image( $item['image'], 'medium_large', false, array( 'loading' => 'lazy' ) ) . '</div>'
				: '<div class="dk-product__img dk-product__img--empty" aria-hidden="true">' . Icons::get( 'folder' ) . '</div>';
			$html .= '<a class="dk-card dk-cat dk-product" href="' . esc_url( add_query_arg( self::ARG, $item['slug'] ) ) . '">' . $image . '<div class="dk-card__body"><div class="dk-cat__head"><span class="dk-cat__icon">' . Icons::get( 'folder' ) . '</span><div class="dk-cat__text"><h3 class="dk-cat__title">' . esc_html( $item['name'] ) . '</h3><span class="dk-cat__count">' . esc_html( $item['meta'] ) . '</span></div></div>'
				. ( '' !== $item['desc'] ? '<p class="dk-muted">' . esc_html( $item['desc'] ) . '</p>' : '' ) . '</div></a>';
		}
		return $html . '</div></div>';
	}
}
