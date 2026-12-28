<?php
/**
 * Pricing and products: plans live inside the shared product (taxonomy docuknow_product), the same product that holds
 * docs, knowledge bases, glossary terms and releases. Plans saved under the older plan-only products
 * (docuknow_plan_group) are moved into matching shared products once.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Modules\Pricing;

defined( 'ABSPATH' ) || exit;

final class Products {

	public const SHORTCODE = 'docuknow_pricing';
	public const TAX       = 'docuknow_product';
	public const LEGACY    = 'docuknow_plan_group';
	public const DONE      = 'docuknow_plan_products_v2';

	/**
	 * Attach the shared product taxonomy to plans. Called on 'init' by the module.
	 */
	public static function register(): void {
		$args = array(
			'labels'            => array(
				'name'          => __( 'Products', 'docuknow' ),
				'singular_name' => __( 'Product', 'docuknow' ),
			),
			'public'            => false,
			'show_ui'           => false,
			'show_in_rest'      => false,
			'show_admin_column' => false,
			'hierarchical'      => false,
			'rewrite'           => false,
		);
		if ( taxonomy_exists( self::TAX ) ) {
			register_taxonomy_for_object_type( self::TAX, Module::POST_TYPE );
		} else {
			register_taxonomy( self::TAX, Module::POST_TYPE, $args );
		}
		if ( ! get_option( self::DONE ) ) {
			register_taxonomy( self::LEGACY, Module::POST_TYPE, $args );
			add_action( 'wp_loaded', array( self::class, 'migrate' ) );
		}
	}

	/**
	 * Move plans from the older plan-only products into shared products, once. Plans without any product
	 * go into the current (first) product.
	 */
	public static function migrate(): void {
		if ( get_option( self::DONE ) || ! taxonomy_exists( self::TAX ) || ! taxonomy_exists( self::LEGACY ) ) {
			return;
		}
		update_option( self::DONE, '1', false );
		$old = get_terms(
			array(
				'taxonomy'   => self::LEGACY,
				'hide_empty' => false,
			)
		);
		foreach ( is_array( $old ) ? $old : array() as $term ) {
			$shared = get_term_by( 'slug', $term->slug, self::TAX );
			if ( $shared instanceof \WP_Term ) {
				$target = (int) $shared->term_id;
			} else {
				$made = wp_insert_term(
					$term->name,
					self::TAX,
					array(
						'slug'        => $term->slug,
						'description' => $term->description,
					)
				);
				if ( is_wp_error( $made ) ) {
					continue;
				}
				$target = (int) $made['term_id'];
			}
			foreach ( self::plan_ids( self::LEGACY, array( 'terms' => array( (int) $term->term_id ) ) ) as $plan_id ) {
				wp_set_object_terms( $plan_id, array( $target ), self::TAX );
			}
			wp_delete_term( (int) $term->term_id, self::LEGACY );
		}
		$loose = self::plan_ids( self::TAX, array( 'operator' => 'NOT EXISTS' ) );
		if ( ! $loose ) {
			return;
		}
		$product = \DocuKnow\Modules\Docs\Product::current();
		if ( ! $product ) {
			$made = wp_insert_term( __( 'My product', 'docuknow' ), self::TAX );
			if ( is_wp_error( $made ) ) {
				return;
			}
			$product = (int) $made['term_id'];
		}
		foreach ( $loose as $plan_id ) {
			wp_set_object_terms( $plan_id, array( $product ), self::TAX );
		}
	}

	/**
	 * Plan ids matching a taxonomy clause.
	 *
	 * @param string $taxonomy Taxonomy.
	 * @param array  $clause   Extra tax_query keys (terms or operator).
	 * @return int[]
	 */
	private static function plan_ids( string $taxonomy, array $clause ): array {
		$ids = get_posts(
			array(
				'post_type'      => Module::POST_TYPE,
				'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
				'posts_per_page' => 200,
				'fields'         => 'ids',
				'no_found_rows'  => true,
				'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- one-time migration, max 200 rows.
					array_merge( array( 'taxonomy' => $taxonomy ), $clause ),
				),
			)
		);
		return is_array( $ids ) ? array_map( 'intval', $ids ) : array();
	}
}
