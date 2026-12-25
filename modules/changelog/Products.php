<?php
/**
 * Changelog products: the first step of the Changelog screen. Each product holds its own releases.
 * Stored as the hidden taxonomy dk_product on the release post type.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Modules\Changelog;

use DocuKnow\Core\Admin\Ui;
use DocuKnow\Core\Assets;
use DocuKnow\Core\Icons;

defined( 'ABSPATH' ) || exit;

final class Products {

	public const SHORTCODE = 'docuknow_changelog';
	public const TAX = 'dk_product';
	public const IMAGE_META = 'dk_image';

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
		if ( is_admin() ) {
			add_action( 'wp_ajax_docuknow_prod_save', array( self::class, 'save' ) );
			add_action( 'wp_ajax_docuknow_prod_delete', array( self::class, 'delete' ) );
		}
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

	/**
	 * URL of a product's releases.
	 *
	 * @param int $term_id Product ID.
	 */
	public static function url( int $term_id ): string {
		return admin_url( 'admin.php?page=' . ChangelogPage::SLUG . '&product=' . $term_id );
	}

	/**
	 * Script config for the product list.
	 *
	 * @param string $hook Unused.
	 */
	public static function enqueue(): void {
		wp_enqueue_script( 'docuknow-list', DOCUKNOW_URL . 'assets/js/list.js', array(), Assets::ver( 'assets/js/list.js' ), true );
		wp_enqueue_media();
		wp_enqueue_script( 'docuknow-product-image', DOCUKNOW_URL . 'assets/js/product-image.js', array( 'docuknow-list' ), Assets::ver( 'assets/js/product-image.js' ), true );
		wp_localize_script(
			'docuknow-product-image',
			'dkProductImage',
			array(
				'title'  => __( 'Feature image', 'docuknow' ),
				'button' => __( 'Use this image', 'docuknow' ),
			)
		);
		wp_localize_script(
			'docuknow-list',
			'dkList',
			array(
				'ajax'      => admin_url( 'admin-ajax.php' ),
				'nonce'     => wp_create_nonce( 'docuknow_products' ),
				'actions'   => array(
					'save'   => 'docuknow_prod_save',
					'del'    => 'docuknow_prod_delete',
					'toggle' => 'docuknow_prod_save',
				),
				'fields'    => array( 'name', 'desc', 'image', 'theme' ),
				'switches'  => array(),
				'copied'    => __( 'Copied', 'docuknow' ),
				'confirm'   => __( 'Delete the selected products and everything inside them: releases, docs, categories, knowledge bases, glossary terms and FAQ groups?', 'docuknow' ),
				'error'     => __( 'Could not save the change.', 'docuknow' ),
				'addTitle'  => __( 'Add Product', 'docuknow' ),
				'editTitle' => __( 'Edit Product', 'docuknow' ),
				'addBtn'    => __( 'Add Product', 'docuknow' ),
				'editBtn'   => __( 'Save Product', 'docuknow' ),
			)
		);
	}

	/**
	 * Step one of the Changelog screen: the list of products.
	 */
	public static function render(): void {
		self::adopt();
		$terms = get_terms(
			array(
				'taxonomy'   => self::TAX,
				'hide_empty' => false,
				'orderby'    => 'name',
			)
		);
		$terms = is_array( $terms ) ? $terms : array();
		Ui::brand( __( 'Add Product', 'docuknow' ), __( 'Changelog', 'docuknow' ) );
		echo '<div data-dkc>';
		Ui::bar( count( $terms ), __( 'Search products...', 'docuknow' ) );
		echo '<div class="dkx-card dkt"><div class="dkt-wrap"><table class="dkt-table dkc-table"><thead><tr><th class="dkt-check"><input type="checkbox" data-dkc-all aria-label="' . esc_attr__( 'Select all', 'docuknow' ) . '" /></th><th>' . esc_html__( 'Product', 'docuknow' ) . '</th><th>' . esc_html__( 'Shortcode', 'docuknow' ) . '</th><th class="dkc-num">' . esc_html__( 'Releases', 'docuknow' ) . '</th><th>' . esc_html__( 'Latest', 'docuknow' ) . '</th><th class="dkt-act">' . esc_html__( 'Actions', 'docuknow' ) . '</th></tr></thead><tbody data-dkc-body>';
		if ( ! $terms ) {
			echo '<tr><td colspan="6" class="dkt-none">' . esc_html__( 'No products yet. Add your first product, then add its releases.', 'docuknow' ) . '</td></tr>';
		}
		foreach ( $terms as $term ) {
			$stats = self::stats( (int) $term->term_id );
			echo '<tr data-dkc-row="' . esc_attr( (string) $term->term_id ) . '" data-hay="' . esc_attr( $term->name ) . '" data-f-name="' . esc_attr( $term->name ) . '" data-f-desc="' . esc_attr( $term->description ) . '" data-f-theme="' . esc_attr( \DocuKnow\Core\ProductTheme::get( (int) $term->term_id ) ) . '" data-f-image="' . esc_attr( (string) self::image_id( (int) $term->term_id ) ) . '" data-image-url="' . esc_url( self::image_url( (int) $term->term_id ) ) . '">';
			echo '<td class="dkt-check"><input type="checkbox" data-dkc-check value="' . esc_attr( (string) $term->term_id ) . '" aria-label="' . esc_attr( $term->name ) . '" /></td>';
			echo '<td>' . wp_kses_post( self::image_thumb( (int) $term->term_id ) ) . '<a class="dkt-title" href="' . esc_url( self::url( (int) $term->term_id ) ) . '"><strong>' . esc_html( $term->name ) . '</strong></a><br /><span class="dkc-desc">' . ( '' !== trim( $term->description ) ? esc_html( wp_trim_words( $term->description, 14 ) ) : esc_html__( 'No description', 'docuknow' ) ) . '</span>' . wp_kses_post( \DocuKnow\Core\ProductTheme::note( (int) $term->term_id ) ) . '</td>';
			$code = '[' . self::SHORTCODE . '="' . $term->slug . '"]';
			echo '<td><span class="dkc-sc"><code>' . esc_html( $code ) . '</code><button type="button" class="dk-btn dk-btn--outline dkc-sc__copy" data-dkc-copy="' . esc_attr( $code ) . '">' . esc_html__( 'Copy', 'docuknow' ) . '</button></span></td>';
			echo '<td class="dkc-num">' . esc_html( (string) $stats['count'] ) . '</td>';
			echo '<td>' . ( '' !== $stats['latest'] ? '<code class="dkc-slug">v' . esc_html( $stats['latest'] ) . '</code>' : '&mdash;' ) . '</td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inline.
			echo '<td class="dkt-act"><span class="dkc-actions"><a class="dk-btn dk-btn--outline" href="' . esc_url( self::url( (int) $term->term_id ) ) . '">' . esc_html__( 'Releases', 'docuknow' ) . ' ' . Icons::get( 'arrow-right' ) . '</a><button type="button" class="dkc-icon" data-dkc-edit title="' . esc_attr__( 'Edit', 'docuknow' ) . '" aria-label="' . esc_attr__( 'Edit', 'docuknow' ) . '">' . Icons::get( 'edit' ) . '</button><button type="button" class="dkc-icon dkc-icon--danger" data-dkc-del title="' . esc_attr__( 'Delete', 'docuknow' ) . '" aria-label="' . esc_attr__( 'Delete', 'docuknow' ) . '">' . Icons::get( 'trash' ) . '</button></span></td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icons builds its own markup.
		}
		echo '</tbody></table></div></div>';
		ob_start();
		echo '<p><label>' . esc_html__( 'Product name', 'docuknow' ) . ' *<input type="text" name="name" required /></label></p>';
		echo '<p><label>' . esc_html__( 'Description', 'docuknow' ) . '<textarea name="desc" rows="4"></textarea></label></p>';
		echo self::image_field(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in image_field().
		echo \DocuKnow\Core\ProductTheme::field(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in field().
		Ui::panel( (string) ob_get_clean() );
		echo '</div>';
		Ui::cards();
		Ui::close();
	}

	/**
	 * Release count and newest version of a product.
	 *
	 * @param int $term_id Product ID.
	 * @return array{count:int,latest:string}
	 */
	public static function stats( int $term_id ): array {
		$q      = new \WP_Query(
			array(
				'post_type'           => Module::POST_TYPE,
				'post_status'         => array( 'publish', 'draft', 'pending', 'private' ),
				'posts_per_page'      => 1,
				'ignore_sticky_posts' => true,
				'meta_key'            => Module::DATE, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- ordering, one row.
				'orderby'             => 'meta_value',
				'order'               => 'DESC',
				'tax_query'           => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- one product.
					array(
						'taxonomy' => self::TAX,
						'terms'    => array( $term_id ),
					),
				),
			)
		);
		$latest = $q->posts ? (string) get_post_meta( $q->posts[0]->ID, Module::VERSION, true ) : '';
		return array(
			'count'  => (int) $q->found_posts,
			'latest' => $latest,
		);
	}

	/**
	 * AJAX: create or rename a product.
	 */
	public static function save(): void {
		check_ajax_referer( 'docuknow_products', 'nonce' );
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to do this.', 'docuknow' ) ), 403 );
		}
		$id   = isset( $_POST['id'] ) ? absint( wp_unslash( $_POST['id'] ) ) : 0;
		$name = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
		$desc = isset( $_POST['desc'] ) ? sanitize_textarea_field( wp_unslash( $_POST['desc'] ) ) : '';
		if ( '' === $name ) {
			wp_send_json_error( array( 'message' => __( 'Please enter a product name.', 'docuknow' ) ), 400 );
		}
		if ( $id ) {
			if ( ! term_exists( $id, self::TAX ) ) {
				wp_send_json_error( null, 400 );
			}
			$result = wp_update_term( $id, self::TAX, array( 'name' => $name, 'description' => $desc ) );
		} else {
			$result = wp_insert_term( $name, self::TAX, array( 'description' => $desc ) );
		}
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
		}
		$term_id = (int) ( is_array( $result ) && isset( $result['term_id'] ) ? $result['term_id'] : 0 );
		$image   = isset( $_POST['image'] ) ? absint( wp_unslash( $_POST['image'] ) ) : 0;
		if ( $term_id && isset( $_POST['theme'] ) ) {
			\DocuKnow\Core\ProductTheme::set( $term_id, sanitize_key( wp_unslash( $_POST['theme'] ) ) );
		}
		if ( $term_id ) {
			if ( $image > 0 && wp_attachment_is_image( $image ) && current_user_can( 'edit_post', $image ) ) {
				update_term_meta( $term_id, self::IMAGE_META, $image );
			} else {
				delete_term_meta( $term_id, self::IMAGE_META );
			}
		}
		wp_send_json_success();
	}

	/**
	 * AJAX: delete products together with their releases.
	 */
	public static function delete(): void {
		check_ajax_referer( 'docuknow_products', 'nonce' );
		if ( ! current_user_can( 'delete_posts' ) ) {
			wp_send_json_error( null, 403 );
		}
		$ids = isset( $_POST['ids'] ) ? array_map( 'absint', explode( ',', sanitize_text_field( wp_unslash( $_POST['ids'] ) ) ) ) : array();
		foreach ( array_slice( array_filter( $ids ), 0, 50 ) as $term_id ) {
			if ( ! term_exists( $term_id, self::TAX ) ) {
				continue;
			}
			$posts = get_posts(
				array(
					'post_type'      => Module::POST_TYPE,
					'post_status'    => 'any',
					'posts_per_page' => 200,
					'fields'         => 'ids',
					'no_found_rows'  => true,
					'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- one product.
						array(
							'taxonomy' => self::TAX,
							'terms'    => array( $term_id ),
						),
					),
				)
			);
			foreach ( $posts as $post_id ) {
				if ( current_user_can( 'delete_post', $post_id ) ) {
					wp_delete_post( (int) $post_id, true );
				}
			}
			do_action( 'docuknow_product_deleted', $term_id );
			wp_delete_term( $term_id, self::TAX );
		}
		wp_send_json_success();
	}
}
