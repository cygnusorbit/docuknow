<?php
/**
 * Pricing screen: plans in the shared card layout with a slide-over form, Featured and Enabled switches and bulk delete.
 * The plain WordPress list stays available through "Classic UI".
 *
 * @package DocuKnow
 */

namespace DocuKnow\Modules\Pricing;

use DocuKnow\Core\Admin\Menu;
use DocuKnow\Core\Admin\Ui;
use DocuKnow\Core\Assets;
use DocuKnow\Core\Icons;

defined( 'ABSPATH' ) || exit;

final class PricingPage {

	public const SLUG = 'docuknow-pricing';

	/**
	 * Hook registration (admin only).
	 */
	public static function init(): void {
		if ( ! is_admin() ) {
			return;
		}
		add_action( 'admin_menu', array( self::class, 'menu' ), 24 );
		add_action( 'admin_enqueue_scripts', array( self::class, 'enqueue' ) );
		add_action( 'wp_ajax_docuknow_plan_save', array( self::class, 'save' ) );
		add_action( 'wp_ajax_docuknow_plan_delete', array( self::class, 'delete' ) );
		add_action( 'wp_ajax_docuknow_plan_toggle', array( self::class, 'toggle' ) );
	}

	/**
	 * Menu entry: replaces the plain post list.
	 */
	public static function menu(): void {
		remove_submenu_page( Menu::SLUG, 'edit.php?post_type=' . Module::POST_TYPE );
		add_submenu_page( Menu::SLUG, __( 'Price Table', 'docuknow' ), __( 'Price Table', 'docuknow' ), 'edit_posts', self::SLUG, array( self::class, 'render' ) );
	}

	/**
	 * Load the script on this screen only.
	 *
	 * @param string $hook Admin page hook.
	 */
	public static function enqueue( $hook ): void {
		if ( 'docuknow_page_' . self::SLUG !== $hook ) {
			return;
		}
		if ( ! self::current_product() ) {
			\DocuKnow\Modules\Changelog\Products::enqueue();
			return;
		}
		wp_enqueue_script( 'docuknow-list', DOCUKNOW_URL . 'assets/js/list.js', array(), Assets::ver( 'assets/js/list.js' ), true );
		wp_localize_script(
			'docuknow-list',
			'dkList',
			array(
				'ajax'      => admin_url( 'admin-ajax.php' ),
				'nonce'     => wp_create_nonce( 'docuknow_plans' ),
				'actions'   => array(
					'save'   => 'docuknow_plan_save',
					'del'    => 'docuknow_plan_delete',
					'toggle' => 'docuknow_plan_toggle',
				),
				'fields'    => array( 'name', 'excerpt', 'currency', 'monthly', 'yearly', 'features', 'cta_label', 'cta_url', 'order', 'product' ),
				'switches'  => array( 'featured', 'on' ),
				'confirm'   => __( 'Delete the selected plans?', 'docuknow' ),
				'error'     => __( 'Could not save the change.', 'docuknow' ),
				'addTitle'  => __( 'Add New Plan', 'docuknow' ),
				'editTitle' => __( 'Edit Plan', 'docuknow' ),
				'addBtn'    => __( 'Add Plan', 'docuknow' ),
				'editBtn'   => __( 'Save Plan', 'docuknow' ),
			)
		);
	}

	/**
	 * The product chosen in the address bar, or null on the product list.
	 */
	private static function current_product(): ?\WP_Term {
		$id = \DocuKnow\Modules\Docs\Product::current();
		if ( ! $id ) {
			return null;
		}
		$term = get_term( $id, Products::TAX );
		return $term instanceof \WP_Term ? $term : null;
	}

	/**
	 * Render the screen.
	 */
	public static function render(): void {
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_die( esc_html__( 'You do not have permission to open this page.', 'docuknow' ) );
		}
		$product = self::current_product();
		if ( ! $product ) {
			\DocuKnow\Modules\Docs\Product::render_step(
				self::SLUG,
				__( 'Price Table', 'docuknow' ),
				__( 'Plans', 'docuknow' ),
				static function ( int $id ): int {
					return \DocuKnow\Modules\Docs\Product::count_posts( Module::POST_TYPE, $id );
				}
			);
			return;
		}
		$posts = get_posts(
			array(
				'post_type'      => Module::POST_TYPE,
				'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
				'posts_per_page' => 100,
				'orderby'        => array(
					'menu_order' => 'ASC',
					'title'      => 'ASC',
				),
				'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- one product, max 100 rows.
					array(
						'taxonomy' => Products::TAX,
						'terms'    => array( (int) $product->term_id ),
					),
				),
			)
		);
		Ui::brand( __( 'Add New Plan', 'docuknow' ), __( 'Price Table', 'docuknow' ) );
		echo '<div data-dkc>';
		echo \DocuKnow\Modules\Docs\Product::crumb( (int) $product->term_id, self::SLUG, 'pricing' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in Product::crumb().
		Ui::bar( count( $posts ), __( 'Search plans...', 'docuknow' ) );
		echo '<div class="dkx-card dkt"><div class="dkt-wrap"><table class="dkt-table dkc-table"><thead><tr><th class="dkt-check"><input type="checkbox" data-dkc-all aria-label="' . esc_attr__( 'Select all', 'docuknow' ) . '" /></th><th>' . esc_html__( 'Plan', 'docuknow' ) . '</th><th>' . esc_html__( 'Price', 'docuknow' ) . '</th><th>' . esc_html__( 'Featured', 'docuknow' ) . '</th><th>' . esc_html__( 'Enabled', 'docuknow' ) . '</th><th class="dkt-act">' . esc_html__( 'Actions', 'docuknow' ) . '</th></tr></thead><tbody data-dkc-body>';
		if ( ! $posts ) {
			echo '<tr><td colspan="6" class="dkt-none">' . esc_html__( 'No plans yet. Add your first plan.', 'docuknow' ) . '</td></tr>';
		}
		foreach ( $posts as $post ) {
			$meta = static function ( string $key ) use ( $post ): string {
				return (string) get_post_meta( $post->ID, $key, true );
			};
			$cur      = $meta( 'dk_currency' );
			$monthly  = $meta( 'dk_price_monthly' );
			$yearly   = $meta( 'dk_price_yearly' );
			$featured = '1' === $meta( 'dk_featured' );
			$live     = 'publish' === $post->post_status;
			$price    = '' !== $monthly ? $cur . $monthly . ' / ' . __( 'mo', 'docuknow' ) : ( '' !== $yearly ? $cur . $yearly . ' / ' . __( 'yr', 'docuknow' ) : __( 'Free', 'docuknow' ) );
			echo '<tr data-dkc-row="' . esc_attr( (string) $post->ID ) . '" data-hay="' . esc_attr( $post->post_title . ' ' . $post->post_excerpt ) . '" data-f-product="' . esc_attr( (string) $product->term_id ) . '" data-f-name="' . esc_attr( $post->post_title ) . '" data-f-excerpt="' . esc_attr( $post->post_excerpt ) . '" data-f-currency="' . esc_attr( $cur ) . '" data-f-monthly="' . esc_attr( $monthly ) . '" data-f-yearly="' . esc_attr( $yearly ) . '" data-f-features="' . esc_attr( $meta( 'dk_features' ) ) . '" data-f-cta_label="' . esc_attr( $meta( 'dk_cta_label' ) ) . '" data-f-cta_url="' . esc_attr( $meta( 'dk_cta_url' ) ) . '" data-f-order="' . esc_attr( (string) $post->menu_order ) . '" data-f-featured="' . ( $featured ? '1' : '0' ) . '" data-f-on="' . ( $live ? '1' : '0' ) . '">';
			echo '<td class="dkt-check"><input type="checkbox" data-dkc-check value="' . esc_attr( (string) $post->ID ) . '" aria-label="' . esc_attr( $post->post_title ) . '" /></td>';
			echo '<td><strong class="dkt-title">' . esc_html( $post->post_title ) . '</strong><br /><span class="dkc-desc">' . ( '' !== trim( $post->post_excerpt ) ? esc_html( wp_trim_words( wp_strip_all_tags( $post->post_excerpt ), 14 ) ) : '<em>' . esc_html__( 'No description', 'docuknow' ) . '</em>' ) . '</span></td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- both branches escaped.
			echo '<td><span class="dkx-tag dkx-tag--muted">' . esc_html( $price ) . '</span></td>';
			echo '<td><input type="checkbox" class="dk-switch" role="switch" data-dkg-toggle="featured" aria-label="' . esc_attr__( 'Featured', 'docuknow' ) . '"' . ( $featured ? ' checked' : '' ) . ' /></td>';
			echo '<td><input type="checkbox" class="dk-switch" role="switch" data-dkg-toggle="on" aria-label="' . esc_attr__( 'Enabled', 'docuknow' ) . '"' . ( $live ? ' checked' : '' ) . ' /></td>';
			echo '<td class="dkt-act"><span class="dkc-actions"><button type="button" class="dkc-icon" data-dkc-edit title="' . esc_attr__( 'Edit', 'docuknow' ) . '" aria-label="' . esc_attr__( 'Edit', 'docuknow' ) . '">' . Icons::get( 'edit' ) . '</button><button type="button" class="dkc-icon dkc-icon--danger" data-dkc-del title="' . esc_attr__( 'Delete', 'docuknow' ) . '" aria-label="' . esc_attr__( 'Delete', 'docuknow' ) . '">' . Icons::get( 'trash' ) . '</button></span></td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icons builds its own markup.
		}
		echo '</tbody></table></div></div>';

		ob_start();
		echo '<input type="hidden" name="product" value="' . esc_attr( (string) $product->term_id ) . '" />';
		echo '<p><label>' . esc_html__( 'Plan name', 'docuknow' ) . ' *<input type="text" name="name" required /></label></p>';
		echo '<p><label>' . esc_html__( 'Description', 'docuknow' ) . '<textarea name="excerpt" rows="3"></textarea></label></p>';
		echo '<p><label>' . esc_html__( 'Currency', 'docuknow' ) . '<input type="text" name="currency" maxlength="4" placeholder="$" /></label></p>';
		echo '<p><label>' . esc_html__( 'Monthly price', 'docuknow' ) . '<input type="text" name="monthly" inputmode="decimal" placeholder="19" /></label></p>';
		echo '<p><label>' . esc_html__( 'Yearly price', 'docuknow' ) . '<input type="text" name="yearly" inputmode="decimal" placeholder="190" /></label></p>';
		echo '<p><label>' . esc_html__( 'Features', 'docuknow' ) . '<textarea name="features" rows="6"></textarea></label></p>';
		echo '<p class="dkc-desc">' . esc_html__( 'One feature per line. Start a line with - for a feature the plan does not include.', 'docuknow' ) . '</p>';
		echo '<p><label>' . esc_html__( 'Button label', 'docuknow' ) . '<input type="text" name="cta_label" /></label></p>';
		echo '<p><label>' . esc_html__( 'Button link', 'docuknow' ) . '<input type="url" name="cta_url" placeholder="https://" /></label></p>';
		echo '<p><label>' . esc_html__( 'Order', 'docuknow' ) . '<input type="number" name="order" min="0" step="1" value="0" /></label></p>';
		echo '<label class="dkx-row"><span class="dkx-row__text"><span class="dkx-row__label">' . esc_html__( 'Featured', 'docuknow' ) . '</span></span><input type="checkbox" class="dk-switch" role="switch" name="featured" value="1" /></label>';
		echo '<label class="dkx-row"><span class="dkx-row__text"><span class="dkx-row__label">' . esc_html__( 'Enabled', 'docuknow' ) . '</span></span><input type="checkbox" class="dk-switch" role="switch" name="on" value="1" checked /></label>';
		Ui::panel( (string) ob_get_clean() );
		echo '</div>';
		Ui::cards();
		Ui::close();
	}

	/**
	 * Notice when the free limit kept a plan as a draft.
	 *
	 * @param int  $id        Plan id.
	 * @param bool $wanted_on Whether publishing was requested.
	 * @return string Empty when nothing to say.
	 */
	private static function limit_notice( int $id, bool $wanted_on ): string {
		delete_transient( 'docuknow_plan_limit_' . get_current_user_id() );
		if ( $wanted_on && 'publish' !== get_post_status( $id ) ) {
			/* translators: %d: number of plans. */
			return sprintf( __( 'The free version publishes up to %d plans. This plan was saved as a draft. DocuKnow Pro removes the limit.', 'docuknow' ), Module::FREE_LIMIT );
		}
		return '';
	}

	/**
	 * AJAX: create or update a plan.
	 */
	public static function save(): void {
		check_ajax_referer( 'docuknow_plans', 'nonce' );
		$id = isset( $_POST['id'] ) ? absint( wp_unslash( $_POST['id'] ) ) : 0;
		if ( ! current_user_can( $id ? 'edit_post' : 'edit_posts', $id ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to do this.', 'docuknow' ) ), 403 );
		}
		if ( $id && Module::POST_TYPE !== get_post_type( $id ) ) {
			wp_send_json_error( null, 400 );
		}
		$get  = static function ( string $key ): string {
			return isset( $_POST[ $key ] ) ? wp_unslash( (string) $_POST[ $key ] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- nonce checked above; each value is sanitized where it is used.
		};
		$name = sanitize_text_field( $get( 'name' ) );
		if ( '' === $name ) {
			wp_send_json_error( array( 'message' => __( 'Please enter a plan name.', 'docuknow' ) ), 400 );
		}
		$product = absint( $get( 'product' ) );
		if ( ! $product || ! term_exists( $product, Products::TAX ) ) {
			wp_send_json_error( array( 'message' => __( 'Choose a product first.', 'docuknow' ) ), 400 );
		}
		$on   = '' !== $get( 'on' );
		$data = array(
			'post_type'    => Module::POST_TYPE,
			'post_title'   => $name,
			'post_excerpt' => sanitize_textarea_field( $get( 'excerpt' ) ),
			'menu_order'   => absint( $get( 'order' ) ),
			'post_status'  => $on ? 'publish' : 'draft',
		);
		if ( $id ) {
			$data['ID'] = $id;
		}
		Module::for_product( $product );
		$result = wp_insert_post( $data, true );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
		}
		$pid = (int) $result;
		wp_set_object_terms( $pid, array( $product ), Products::TAX );
		update_post_meta( $pid, 'dk_currency', Plans::clean_currency( sanitize_text_field( $get( 'currency' ) ) ) );
		update_post_meta( $pid, 'dk_price_monthly', Plans::clean_price( sanitize_text_field( $get( 'monthly' ) ) ) );
		update_post_meta( $pid, 'dk_price_yearly', Plans::clean_price( sanitize_text_field( $get( 'yearly' ) ) ) );
		update_post_meta( $pid, 'dk_features', sanitize_textarea_field( $get( 'features' ) ) );
		update_post_meta( $pid, 'dk_cta_label', sanitize_text_field( $get( 'cta_label' ) ) );
		update_post_meta( $pid, 'dk_cta_url', esc_url_raw( $get( 'cta_url' ) ) );
		update_post_meta( $pid, 'dk_featured', '' !== $get( 'featured' ) ? 1 : 0 );
		wp_send_json_success( array( 'notice' => self::limit_notice( $pid, $on ) ) );
	}

	/**
	 * AJAX: delete plans.
	 */
	public static function delete(): void {
		check_ajax_referer( 'docuknow_plans', 'nonce' );
		$ids = isset( $_POST['ids'] ) ? array_map( 'absint', explode( ',', sanitize_text_field( wp_unslash( $_POST['ids'] ) ) ) ) : array();
		foreach ( array_slice( array_filter( $ids ), 0, 100 ) as $id ) {
			if ( Module::POST_TYPE === get_post_type( $id ) && current_user_can( 'delete_post', $id ) ) {
				wp_delete_post( $id, true );
			}
		}
		wp_send_json_success();
	}

	/**
	 * AJAX: switch "enabled" (published or draft) or "featured" for one plan.
	 */
	public static function toggle(): void {
		check_ajax_referer( 'docuknow_plans', 'nonce' );
		$id    = isset( $_POST['id'] ) ? absint( wp_unslash( $_POST['id'] ) ) : 0;
		$field = isset( $_POST['field'] ) ? sanitize_key( wp_unslash( $_POST['field'] ) ) : '';
		$on    = ! empty( $_POST['on'] );
		if ( ! $id || Module::POST_TYPE !== get_post_type( $id ) || ! current_user_can( 'edit_post', $id ) ) {
			wp_send_json_error( null, 403 );
		}
		if ( 'featured' === $field ) {
			update_post_meta( $id, 'dk_featured', $on ? 1 : 0 );
			wp_send_json_success();
		}
		wp_update_post(
			array(
				'ID'          => $id,
				'post_status' => $on ? 'publish' : 'draft',
			)
		);
		wp_send_json_success( array( 'notice' => self::limit_notice( $id, $on ) ) );
	}
}
