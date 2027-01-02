<?php
/**
 * The Products screen: add, rename and delete products.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Modules\Docs;

use DocuKnow\Core\Admin\Ui;
use DocuKnow\Core\Assets;
use DocuKnow\Core\Icons;
use DocuKnow\Modules\Changelog\Module as Releases;
use DocuKnow\Modules\Changelog\Products as Images;

defined( 'ABSPATH' ) || exit;

final class ProductsScreen {

	/**
	 * Hook registration.
	 */
	public static function init(): void {
		add_action( 'admin_menu', array( self::class, 'menu' ), 19 );
		add_action( 'wp_ajax_docuknow_prod_save', array( self::class, 'save' ) );
		add_action( 'wp_ajax_docuknow_prod_delete', array( self::class, 'delete' ) );
	}

	/**
	 * Add the Products submenu.
	 */
	public static function menu(): void {
		add_submenu_page( \DocuKnow\Core\Admin\Menu::SLUG, __( 'Products', 'docuknow' ), __( 'Products', 'docuknow' ), 'edit_posts', Product::SLUG, array( self::class, 'render' ) );
	}

	/**
	 * Render the Products screen.
	 */
	public static function render(): void {
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_die( esc_html__( 'You do not have permission to open this page.', 'docuknow' ) );
		}
		Product::current(); // Makes sure older content sits in a product.
		self::scripts();
		self::table(
			Board::SLUG,
			__( 'Products', 'docuknow' ),
			__( 'Documentations', 'docuknow' ),
			static function ( int $id ): int {
				return Product::count_posts( Components::POST_TYPE, $id );
			}
		);
	}

	/**
	 * Core list scripts, set up for products.
	 */
	private static function scripts(): void {
		wp_enqueue_script( 'docuknow-list', DOCUKNOW_URL . 'assets/js/list.js', array(), Assets::ver( 'assets/js/list.js' ), true );
		wp_enqueue_media();
		wp_enqueue_script( 'docuknow-product-image', DOCUKNOW_URL . 'assets/js/product-image.js', array( 'docuknow-list' ), Assets::ver( 'assets/js/product-image.js' ), true );
		wp_localize_script(
			'docuknow-product-image',
			'docuknowProductImage',
			array(
				'title'  => __( 'Feature image', 'docuknow' ),
				'button' => __( 'Use this image', 'docuknow' ),
			)
		);
		wp_localize_script(
			'docuknow-list',
			'docuknowList',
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
				'confirm'   => __( 'Delete the selected products and everything inside them: releases, price plans, docs, categories, knowledge bases, glossary terms and FAQ groups?', 'docuknow' ),
				'error'     => __( 'Could not save the change.', 'docuknow' ),
				'addTitle'  => __( 'Add Product', 'docuknow' ),
				'editTitle' => __( 'Edit Product', 'docuknow' ),
				'addBtn'    => __( 'Add Product', 'docuknow' ),
				'editBtn'   => __( 'Save Product', 'docuknow' ),
			)
		);
	}

	/**
	 * The product table with its add and edit panel.
	 *
	 * @param string   $slug  Page slug the Open button leads to.
	 * @param string   $title Screen title.
	 * @param string   $noun  Heading of the count column.
	 * @param callable $count Receives a product ID, returns how many items it holds.
	 */
	private static function table( string $slug, string $title, string $noun, callable $count ): void {
		$terms = get_terms(
			array(
				'taxonomy'   => Product::TAX,
				'hide_empty' => false,
				'orderby'    => 'name',
			)
		);
		$terms = is_array( $terms ) ? $terms : array();
		Ui::brand( __( 'Add Product', 'docuknow' ), $title );
		echo '<div data-dkc>';
		Ui::bar( count( $terms ), __( 'Search products...', 'docuknow' ) );
		echo '<div class="dkx-card dkt"><div class="dkt-wrap"><table class="dkt-table dkc-table"><thead><tr><th class="dkt-check"><input type="checkbox" data-dkc-all aria-label="' . esc_attr__( 'Select all', 'docuknow' ) . '" /></th><th>' . esc_html__( 'Product', 'docuknow' ) . '</th><th>' . esc_html__( 'Shortcodes', 'docuknow' ) . '</th><th class="dkc-num">' . esc_html( $noun ) . '</th><th class="dkt-act">' . esc_html__( 'Actions', 'docuknow' ) . '</th></tr></thead><tbody data-dkc-body>';
		if ( ! $terms ) {
			echo '<tr><td colspan="5" class="dkt-none">' . esc_html__( 'No products yet. Add your first product, then add its content.', 'docuknow' ) . '</td></tr>';
		}
		foreach ( $terms as $term ) {
			$id   = (int) $term->term_id;
			$open = wp_nonce_url( admin_url( 'admin.php?page=' . $slug . '&product=' . $id ), 'docuknow_switch_product', 'docuknow_switch' );
			echo '<tr data-dkc-row="' . esc_attr( (string) $id ) . '" data-hay="' . esc_attr( $term->name ) . '" data-f-name="' . esc_attr( $term->name ) . '" data-f-desc="' . esc_attr( $term->description ) . '" data-f-theme="' . esc_attr( \DocuKnow\Core\ProductTheme::get( $id ) ) . '" data-f-image="' . esc_attr( (string) Images::image_id( $id ) ) . '" data-image-url="' . esc_url( Images::image_url( $id ) ) . '">';
			echo '<td class="dkt-check"><input type="checkbox" data-dkc-check value="' . esc_attr( (string) $id ) . '" aria-label="' . esc_attr( $term->name ) . '" /></td>';
			echo '<td>' . wp_kses_post( Images::image_thumb( $id ) ) . '<a class="dkt-title" href="' . esc_url( $open ) . '"><strong>' . esc_html( $term->name ) . '</strong></a><br /><span class="dkc-desc">' . ( '' !== trim( $term->description ) ? esc_html( wp_trim_words( $term->description, 14 ) ) : esc_html__( 'No description', 'docuknow' ) ) . '</span>' . wp_kses_post( \DocuKnow\Core\ProductTheme::note( $id ) ) . '</td>';
			$modal = 'dkc-sc-' . $id;
			echo '<td><button type="button" class="dk-btn dk-btn--outline" data-dk-modal="' . esc_attr( $modal ) . '" aria-haspopup="dialog">' . esc_html__( 'Shortcodes', 'docuknow' ) . '</button>';
			/* translators: %s: product name. */
			echo '<dialog class="dkc-modal" id="' . esc_attr( $modal ) . '" aria-labelledby="' . esc_attr( $modal ) . '-title"><header class="dkc-modal__head"><h2 id="' . esc_attr( $modal ) . '-title">' . esc_html( sprintf( __( 'Shortcodes: %s', 'docuknow' ), $term->name ) ) . '</h2><button type="button" class="dkc-icon" data-dk-modal-close aria-label="' . esc_attr__( 'Close', 'docuknow' ) . '">' . Icons::get( 'x' ) . '</button></header><div class="dkc-modal__body">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icons builds its own markup.
			foreach ( Product::shortcodes( $term->slug ) as $row ) {
				echo '<div class="dkc-scs__row"><b>' . esc_html( $row['label'] ) . '</b><span class="dkc-sc"><code>' . esc_html( $row['code'] ) . '</code><button type="button" class="dk-btn dk-btn--outline dkc-sc__copy" data-dkc-copy="' . esc_attr( $row['code'] ) . '">' . esc_html__( 'Copy', 'docuknow' ) . '</button></span></div>';
			}
			echo '</div></dialog></td>';
			echo '<td class="dkc-num">' . esc_html( (string) (int) call_user_func( $count, $id ) ) . '</td>';
			echo '<td class="dkt-act"><span class="dkc-actions"><a class="dk-btn dk-btn--outline" href="' . esc_url( $open ) . '">' . esc_html__( 'Open', 'docuknow' ) . ' ' . Icons::get( 'arrow-right' ) . '</a><button type="button" class="dkc-icon" data-dkc-edit title="' . esc_attr__( 'Edit', 'docuknow' ) . '" aria-label="' . esc_attr__( 'Edit', 'docuknow' ) . '">' . Icons::get( 'edit' ) . '</button><button type="button" class="dkc-icon dkc-icon--danger" data-dkc-del title="' . esc_attr__( 'Delete', 'docuknow' ) . '" aria-label="' . esc_attr__( 'Delete', 'docuknow' ) . '">' . Icons::get( 'trash' ) . '</button></span></td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icons builds its own markup.
		}
		echo '</tbody></table></div></div>';
		ob_start();
		echo '<p><label>' . esc_html__( 'Product name', 'docuknow' ) . ' *<input type="text" name="name" required /></label></p>';
		echo '<p><label>' . esc_html__( 'Description', 'docuknow' ) . '<textarea name="desc" rows="4"></textarea></label></p>';
		echo Images::image_field(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in image_field().
		echo \DocuKnow\Core\ProductTheme::field(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in field().
		Ui::panel( (string) ob_get_clean() );
		echo '</div>';
		Ui::cards();
		Ui::close();
	}

	/**
	 * AJAX: create or rename a product.
	 */
	public static function save(): void {
		check_ajax_referer( 'docuknow_products', 'nonce' );
		if ( ! current_user_can( 'manage_categories' ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to do this.', 'docuknow' ) ), 403 );
		}
		$id   = isset( $_POST['id'] ) ? absint( wp_unslash( $_POST['id'] ) ) : 0;
		$name = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
		$desc = isset( $_POST['desc'] ) ? sanitize_textarea_field( wp_unslash( $_POST['desc'] ) ) : '';
		if ( '' === $name ) {
			wp_send_json_error( array( 'message' => __( 'Please enter a product name.', 'docuknow' ) ), 400 );
		}
		if ( $id ) {
			if ( ! term_exists( $id, Product::TAX ) ) {
				wp_send_json_error( null, 400 );
			}
			$result = wp_update_term( $id, Product::TAX, array( 'name' => $name, 'description' => $desc ) );
		} else {
			$result = wp_insert_term( $name, Product::TAX, array( 'description' => $desc ) );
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
				update_term_meta( $term_id, Images::IMAGE_META, $image );
			} else {
				delete_term_meta( $term_id, Images::IMAGE_META );
			}
		}
		wp_send_json_success();
	}

	/**
	 * AJAX: delete products together with their releases.
	 */
	public static function delete(): void {
		check_ajax_referer( 'docuknow_products', 'nonce' );
		if ( ! current_user_can( 'manage_categories' ) ) {
			wp_send_json_error( null, 403 );
		}
		$ids = isset( $_POST['ids'] ) ? array_map( 'absint', explode( ',', sanitize_text_field( wp_unslash( $_POST['ids'] ) ) ) ) : array();
		foreach ( array_slice( array_filter( $ids ), 0, 50 ) as $term_id ) {
			if ( ! term_exists( $term_id, Product::TAX ) ) {
				continue;
			}
			$posts = get_posts(
				array(
					'post_type'      => Releases::POST_TYPE,
					'post_status'    => 'any',
					'posts_per_page' => 200,
					'fields'         => 'ids',
					'no_found_rows'  => true,
					'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- one product.
						array(
							'taxonomy' => Product::TAX,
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
			wp_delete_term( $term_id, Product::TAX );
		}
		wp_send_json_success();
	}
}
