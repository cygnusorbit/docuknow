<?php
/**
 * The product each release belongs to, and the product image.
 * Stored as the hidden taxonomy docuknow_product on the release post type.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Modules\Changelog;

defined( 'ABSPATH' ) || exit;

final class Products {

	public const SHORTCODE = 'docuknow_changelog';
	public const TAX = 'docuknow_product';
	public const IMAGE_META = 'docuknow_image';

	/**
	 * Feature image (attachment ID) of a product, or 0.
	 *
	 * @param int $term_id Product ID.
	 */
	public static function image_id( int $term_id ): int {
		$id = (int) get_term_meta( $term_id, self::IMAGE_META, true );
		return ( $id > 0 && wp_attachment_is_image( $id ) ) ? $id : 0;
	}

	/**
	 * Thumbnail URL of the feature image, or an empty string.
	 *
	 * @param int $term_id Product ID.
	 */
	public static function image_url( int $term_id ): string {
		$id = self::image_id( $term_id );
		return $id ? (string) wp_get_attachment_image_url( $id, 'thumbnail' ) : '';
	}

	/**
	 * Markup of the feature image picker inside the add and edit panel.
	 */
	public static function image_field(): string {
		return '<div class="dkc-image" data-dkc-image><span class="dkc-image__label">' . esc_html__( 'Feature image', 'docuknow' ) . '</span><input type="hidden" name="image" value="" /><span class="dkc-image__prev" data-dkc-image-prev></span><span class="dkc-image__btns"><button type="button" class="dk-btn dk-btn--outline" data-dkc-image-pick>' . esc_html__( 'Choose image', 'docuknow' ) . '</button><button type="button" class="dk-btn dk-btn--outline" data-dkc-image-remove hidden>' . esc_html__( 'Remove', 'docuknow' ) . '</button></span></div>';
	}

	/**
	 * Small image in the product column, or an empty string.
	 *
	 * @param int $term_id Product ID.
	 */
	public static function image_thumb( int $term_id ): string {
		$url = self::image_url( $term_id );
		return '' !== $url ? '<img class="dkc-thumb" src="' . esc_url( $url ) . '" alt="" width="40" height="40" /> ' : '';
	}

	/**
	 * Register the taxonomy. Called on 'init' by the module.
	 */
	public static function register(): void {
		register_taxonomy(
			self::TAX,
			Module::POST_TYPE,
			array(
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
			)
		);
	}

	/**
	 * Releases saved before products existed go into one starter product, once.
	 */
	public static function adopt(): void {
		if ( get_option( 'docuknow_products_v' ) ) {
			return;
		}
		update_option( 'docuknow_products_v', '1', false );
		$loose = get_posts(
			array(
				'post_type'      => Module::POST_TYPE,
				'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
				'posts_per_page' => 200,
				'fields'         => 'ids',
				'no_found_rows'  => true,
				'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- one-time migration, max 200 rows.
					array(
						'taxonomy' => self::TAX,
						'operator' => 'NOT EXISTS',
					),
				),
			)
		);
		if ( ! $loose ) {
			return;
		}
		$made = wp_insert_term( __( 'My product', 'docuknow' ), self::TAX );
		if ( is_wp_error( $made ) ) {
			return;
		}
		foreach ( $loose as $id ) {
			wp_set_object_terms( (int) $id, array( (int) $made['term_id'] ), self::TAX );
		}
	}
}
