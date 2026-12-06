<?php
/**
 * Pricing products: the first step of the Pricing screen. Each product holds its own plans.
 * Stored as the hidden taxonomy dk_plan_group on the plan post type.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Modules\Pricing;

use DocuKnow\Core\Admin\Ui;
use DocuKnow\Core\Assets;
use DocuKnow\Core\Icons;

defined( 'ABSPATH' ) || exit;

final class Products {

	public const SHORTCODE = 'docuknow_pricing';
	public const TAX = 'dk_plan_group';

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
			add_action( 'wp_ajax_docuknow_pgroup_save', array( self::class, 'save' ) );
			add_action( 'wp_ajax_docuknow_pgroup_delete', array( self::class, 'delete' ) );
		}
	}

	/**
	 * Plans saved before products existed go into one starter product, once.
	 */
	public static function adopt(): void {
		if ( get_option( 'docuknow_plan_products_v' ) ) {
			return;
		}
		update_option( 'docuknow_plan_products_v', '1', false );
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
		return admin_url( 'admin.php?page=' . PricingPage::SLUG . '&product=' . $term_id );
	}

	/**
	 * Script config for the product list.
	 *
	 * @param string $hook Unused.
	 */
	public static function enqueue(): void {
		wp_enqueue_script( 'docuknow-list', DOCUKNOW_URL . 'assets/js/list.js', array(), Assets::ver( 'assets/js/list.js' ), true );
		wp_localize_script(
			'docuknow-list',
			'dkList',
			array(
				'ajax'      => admin_url( 'admin-ajax.php' ),
				'nonce'     => wp_create_nonce( 'docuknow_pgroups' ),
				'actions'   => array(
					'save'   => 'docuknow_pgroup_save',
					'del'    => 'docuknow_pgroup_delete',
					'toggle' => 'docuknow_pgroup_save',
				),
				'fields'    => array( 'name', 'desc' ),
				'switches'  => array(),
				'copied'    => __( 'Copied', 'docuknow' ),
				'confirm'   => __( 'Delete the selected products and all their plans?', 'docuknow' ),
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
		Ui::brand( __( 'Add Product', 'docuknow' ), __( 'Pricing Plans', 'docuknow' ) );
		echo '<div data-dkc>';
		Ui::bar( count( $terms ), __( 'Search products...', 'docuknow' ) );
		echo '<div class="dkx-card dkt"><div class="dkt-wrap"><table class="dkt-table dkc-table"><thead><tr><th class="dkt-check"><input type="checkbox" data-dkc-all aria-label="' . esc_attr__( 'Select all', 'docuknow' ) . '" /></th><th>' . esc_html__( 'Product', 'docuknow' ) . '</th><th>' . esc_html__( 'Shortcode', 'docuknow' ) . '</th><th class="dkc-num">' . esc_html__( 'Plans', 'docuknow' ) . '</th><th>' . esc_html__( 'From', 'docuknow' ) . '</th><th class="dkt-act">' . esc_html__( 'Actions', 'docuknow' ) . '</th></tr></thead><tbody data-dkc-body>';
		if ( ! $terms ) {
			echo '<tr><td colspan="6" class="dkt-none">' . esc_html__( 'No products yet. Add your first product, then add its plans.', 'docuknow' ) . '</td></tr>';
		}
		foreach ( $terms as $term ) {
			$stats = self::stats( (int) $term->term_id );
			echo '<tr data-dkc-row="' . esc_attr( (string) $term->term_id ) . '" data-hay="' . esc_attr( $term->name ) . '" data-f-name="' . esc_attr( $term->name ) . '" data-f-desc="' . esc_attr( $term->description ) . '">';
			echo '<td class="dkt-check"><input type="checkbox" data-dkc-check value="' . esc_attr( (string) $term->term_id ) . '" aria-label="' . esc_attr( $term->name ) . '" /></td>';
			echo '<td><a class="dkt-title" href="' . esc_url( self::url( (int) $term->term_id ) ) . '"><strong>' . esc_html( $term->name ) . '</strong></a><br /><span class="dkc-desc">' . ( '' !== trim( $term->description ) ? esc_html( wp_trim_words( $term->description, 14 ) ) : esc_html__( 'No description', 'docuknow' ) ) . '</span></td>';
			$code = '[' . self::SHORTCODE . '="' . $term->slug . '"]';
			echo '<td><span class="dkc-sc"><code>' . esc_html( $code ) . '</code><button type="button" class="dk-btn dk-btn--outline dkc-sc__copy" data-dkc-copy="' . esc_attr( $code ) . '">' . esc_html__( 'Copy', 'docuknow' ) . '</button></span></td>';
			echo '<td class="dkc-num">' . esc_html( (string) $stats['count'] ) . '</td>';
			echo '<td>' . ( '' !== $stats['latest'] ? '<span class="dkx-tag dkx-tag--muted">' . esc_html( $stats['latest'] ) . ' / ' . esc_html__( 'mo', 'docuknow' ) . '</span>' : '&mdash;' ) . '</td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inline.
			echo '<td class="dkt-act"><span class="dkc-actions"><a class="dk-btn dk-btn--outline" href="' . esc_url( self::url( (int) $term->term_id ) ) . '">' . esc_html__( 'Plans', 'docuknow' ) . ' ' . Icons::get( 'arrow-right' ) . '</a><button type="button" class="dkc-icon" data-dkc-edit title="' . esc_attr__( 'Edit', 'docuknow' ) . '" aria-label="' . esc_attr__( 'Edit', 'docuknow' ) . '">' . Icons::get( 'edit' ) . '</button><button type="button" class="dkc-icon dkc-icon--danger" data-dkc-del title="' . esc_attr__( 'Delete', 'docuknow' ) . '" aria-label="' . esc_attr__( 'Delete', 'docuknow' ) . '">' . Icons::get( 'trash' ) . '</button></span></td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icons builds its own markup.
		}
		echo '</tbody></table></div></div>';
		ob_start();
		echo '<p><label>' . esc_html__( 'Product name', 'docuknow' ) . ' *<input type="text" name="name" required /></label></p>';
		echo '<p><label>' . esc_html__( 'Description', 'docuknow' ) . '<textarea name="desc" rows="4"></textarea></label></p>';
		Ui::panel( (string) ob_get_clean() );
		echo '</div>';
		Ui::cards();
		Ui::close();
	}

	/**
	 * Plan count and the lowest monthly price of a product.
	 *
	 * @param int $term_id Product ID.
	 * @return array{count:int,latest:string}
	 */
	public static function stats( int $term_id ): array {
		$ids  = get_posts(
			array(
				'post_type'      => Module::POST_TYPE,
				'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
				'posts_per_page' => 100,
				'fields'         => 'ids',
				'no_found_rows'  => true,
				'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- one product, max 100 rows.
					array(
						'taxonomy' => self::TAX,
						'terms'    => array( $term_id ),
					),
				),
			)
		);
		$low  = null;
		$text = '';
		foreach ( $ids as $id ) {
			$price = (string) get_post_meta( (int) $id, 'dk_price_monthly', true );
			if ( '' !== $price && is_numeric( $price ) && ( null === $low || (float) $price < $low ) ) {
				$low  = (float) $price;
				$cur  = (string) get_post_meta( (int) $id, 'dk_currency', true );
				$text = ( '' !== $cur ? $cur : '$' ) . $price;
			}
		}
		return array(
			'count'  => count( $ids ),
			'latest' => $text,
		);
	}

	/**
	 * AJAX: create or rename a product.
	 */
	public static function save(): void {
		check_ajax_referer( 'docuknow_pgroups', 'nonce' );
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
		wp_send_json_success();
	}

	/**
	 * AJAX: delete products together with their releases.
	 */
	public static function delete(): void {
		check_ajax_referer( 'docuknow_pgroups', 'nonce' );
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
					'posts_per_page' => 100,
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
			wp_delete_term( $term_id, self::TAX );
		}
		wp_send_json_success();
	}
}
