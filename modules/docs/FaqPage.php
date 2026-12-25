<?php
/**
 * FAQs screen: the FAQ groups in the shared card layout, with an on/off toggle, a copy button for the shortcode and bulk delete.
 * Adding and editing a group opens the editor, where the questions and answers live. The plain WordPress list stays
 * available through the "Classic UI" button.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Modules\Docs;

use DocuKnow\Core\Admin\Menu;
use DocuKnow\Core\Admin\Ui;
use DocuKnow\Core\Assets;
use DocuKnow\Core\Icons;

defined( 'ABSPATH' ) || exit;

final class FaqPage {

	public const SLUG = 'docuknow-faqs';

	/**
	 * Hook registration (admin only).
	 */
	public static function init(): void {
		if ( ! is_admin() ) {
			return;
		}
		add_action( 'admin_menu', array( self::class, 'menu' ), 23 );
		add_action( 'admin_enqueue_scripts', array( self::class, 'enqueue' ) );
		add_action( 'wp_ajax_docuknow_faq_save', array( self::class, 'save' ) );
		add_action( 'wp_ajax_docuknow_faq_delete', array( self::class, 'delete' ) );
		add_action( 'wp_ajax_docuknow_faq_toggle', array( self::class, 'toggle' ) );
	}

	/**
	 * Menu entry: replaces the plain post list.
	 */
	public static function menu(): void {
		remove_submenu_page( Menu::SLUG, 'edit.php?post_type=' . Faq::POST_TYPE );
		add_submenu_page( Menu::SLUG, __( 'FAQs', 'docuknow' ), __( 'FAQs', 'docuknow' ), 'edit_posts', self::SLUG, array( self::class, 'render' ) );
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
		wp_enqueue_style( 'docuknow-faqs', DOCUKNOW_URL . 'assets/css/faqs.css', array( 'docuknow-admin-ui' ), Assets::ver( 'assets/css/faqs.css' ) );
		wp_enqueue_script( 'docuknow-faqs', DOCUKNOW_URL . 'assets/js/faqs.js', array(), Assets::ver( 'assets/js/faqs.js' ), true );
		wp_localize_script(
			'docuknow-faqs',
			'dkFaqs',
			array(
				'ajax'    => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'docuknow_faqs' ),
				'addUrl'  => admin_url( 'post-new.php?post_type=' . Faq::POST_TYPE ),
				'confirm' => __( 'Delete the selected FAQ groups? This cannot be undone.', 'docuknow' ),
				'error'   => __( 'Could not save the change.', 'docuknow' ),
				'listUrl'   => admin_url( 'admin.php?page=' . self::SLUG ),
				'addTitle'  => __( 'Add FAQ group', 'docuknow' ),
				'editTitle' => __( 'Edit FAQ group', 'docuknow' ),
				'addBtn'    => __( 'Add group', 'docuknow' ),
				'editBtn'   => __( 'Save group', 'docuknow' ),
				'q'         => __( 'Question', 'docuknow' ),
				'a'         => __( 'Answer', 'docuknow' ),
				'up'        => __( 'Move up', 'docuknow' ),
				'down'      => __( 'Move down', 'docuknow' ),
				'remove'    => __( 'Remove', 'docuknow' ),
			)
		);
	}

	/**
	 * Render the screen.
	 */
	public static function render(): void {
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_die( esc_html__( 'You do not have permission to open this page.', 'docuknow' ) );
		}
		$product = self::product();
		if ( ! $product ) {
			Product::render_step(
				self::SLUG,
				__( 'FAQs', 'docuknow' ),
				__( 'FAQ groups', 'docuknow' ),
				static function ( int $id ): int {
					return Product::count_posts( Faq::POST_TYPE, $id );
				}
			);
			return;
		}
		self::adopt();
		$posts = get_posts(
			array(
				'tax_query'      => Product::scope_tax( $product ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- one product.
				'post_type'      => Faq::POST_TYPE,
				'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
				'posts_per_page' => 200,
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		);
		Ui::brand( __( 'Add FAQ group', 'docuknow' ), __( 'FAQs', 'docuknow' ) );
		echo '<div data-dkc>';
		echo Product::crumb( $product, self::SLUG, 'faq' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in Product::crumb().
		Ui::bar( count( $posts ), __( 'Search FAQ groups...', 'docuknow' ) );
		echo '<div class="dkx-card dkt"><div class="dkt-wrap"><table class="dkt-table dkc-table"><thead><tr><th class="dkt-check"><input type="checkbox" data-dkc-all aria-label="' . esc_attr__( 'Select all', 'docuknow' ) . '" /></th><th>' . esc_html__( 'FAQ group', 'docuknow' ) . '</th><th>' . esc_html__( 'Questions', 'docuknow' ) . '</th><th>' . esc_html__( 'Shortcode', 'docuknow' ) . '</th><th>' . esc_html__( 'Enabled', 'docuknow' ) . '</th><th class="dkt-act">' . esc_html__( 'Actions', 'docuknow' ) . '</th></tr></thead><tbody data-dkc-body>';
		if ( ! $posts ) {
			echo '<tr><td colspan="6" class="dkt-none">' . esc_html__( 'No FAQ groups yet. Add your first group.', 'docuknow' ) . '</td></tr>';
		}
		foreach ( $posts as $post ) {
			$count = count( Faq::items( (int) $post->ID ) );
			$code  = '[docuknow_faq id="' . (int) $post->ID . '"]';
			$edit  = get_edit_post_link( $post->ID, 'raw' );
			$title = '' !== $post->post_title ? $post->post_title : __( '(no title)', 'docuknow' );
			echo '<tr data-dkc-row="' . esc_attr( (string) $post->ID ) . '" data-name="' . esc_attr( $title ) . '" data-items="' . esc_attr( (string) wp_json_encode( Faq::items( (int) $post->ID ) ) ) . '" data-on="' . ( 'publish' === $post->post_status ? '1' : '0' ) . '">';
			echo '<td class="dkt-check"><input type="checkbox" data-dkc-check value="' . esc_attr( (string) $post->ID ) . '" aria-label="' . esc_attr( $title ) . '" /></td>';
			echo '<td><a class="dkt-title" href="' . esc_url( (string) $edit ) . '" data-dkc-edit><strong>' . esc_html( $title ) . '</strong></a></td>';
			/* translators: %d: number of questions. */
			echo '<td><span class="dkx-tag dkx-tag--muted">' . esc_html( sprintf( _n( '%d question', '%d questions', $count, 'docuknow' ), $count ) ) . '</span></td>';
			echo '<td><span class="dkc-sc"><code>' . esc_html( $code ) . '</code><button type="button" class="dk-btn dk-btn--outline dkc-sc__copy" data-dkc-copy="' . esc_attr( $code ) . '">' . esc_html__( 'Copy', 'docuknow' ) . '</button></span></td>';
			echo '<td><input type="checkbox" class="dk-switch" role="switch" data-dkg-toggle aria-label="' . esc_attr__( 'Enabled', 'docuknow' ) . '"' . ( 'publish' === $post->post_status ? ' checked' : '' ) . ' /></td>';
			echo '<td class="dkt-act"><span class="dkc-actions"><a class="dkc-icon" href="' . esc_url( (string) $edit ) . '" data-dkc-edit title="' . esc_attr__( 'Edit', 'docuknow' ) . '" aria-label="' . esc_attr__( 'Edit', 'docuknow' ) . '">' . Icons::get( 'edit' ) . '</a><button type="button" class="dkc-icon dkc-icon--danger" data-dkc-del title="' . esc_attr__( 'Delete', 'docuknow' ) . '" aria-label="' . esc_attr__( 'Delete', 'docuknow' ) . '">' . Icons::get( 'trash' ) . '</button></span></td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icons builds its own markup.
		}
		echo '</tbody></table></div></div>';
		echo '<p class="dkc-desc">' . esc_html__( 'Paste the shortcode into any page, or use the FAQ block. Only enabled groups show on your site.', 'docuknow' ) . '</p>';
		ob_start();
		echo '<p><label>' . esc_html__( 'Group name', 'docuknow' ) . ' *<input type="text" name="name" required /></label></p>';
		self::product_field( $product );
		echo '<p class="dkc-desc">' . esc_html__( 'Questions and answers. Answers can use basic formatting and links.', 'docuknow' ) . '</p>';
		echo '<div data-dkfq-items></div>';
		echo '<p><button type="button" class="dk-btn dk-btn--outline" data-dkfq-add>' . esc_html__( 'Add question', 'docuknow' ) . '</button></p>';
		echo '<label class="dkx-row"><span class="dkx-row__text"><span class="dkx-row__label">' . esc_html__( 'Enabled', 'docuknow' ) . '</span><span class="dkx-row__help">' . esc_html__( 'Only enabled groups show on your site.', 'docuknow' ) . '</span></span><input type="checkbox" class="dk-switch" role="switch" name="on" value="1" checked /></label>';
		Ui::panel( (string) ob_get_clean() );
		echo '</div>';
		Ui::cards();
		Ui::close();
	}

	/**
	 * Product of this screen; a link to one group opens that group's product.
	 */
	private static function product(): int {
		$group = isset( $_GET['dkfaq'] ) && ! isset( $_GET['product'] ) ? absint( wp_unslash( $_GET['dkfaq'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- screen switch only.
		$own   = $group ? \DocuKnow\Core\ProductTheme::of_post( $group ) : 0;
		return $own ? $own : Product::current();
	}

	/**
	 * Groups saved before FAQs had products go into the oldest product, once.
	 */
	private static function adopt(): void {
		if ( get_option( 'docuknow_faq_products_v' ) ) {
			return;
		}
		$oldest = get_terms(
			array(
				'taxonomy'   => Product::TAX,
				'hide_empty' => false,
				'orderby'    => 'term_id',
				'order'      => 'ASC',
				'number'     => 1,
				'fields'     => 'ids',
			)
		);
		if ( ! is_array( $oldest ) || ! $oldest ) {
			return;
		}
		update_option( 'docuknow_faq_products_v', '1', false );
		$ids = get_posts(
			array(
				'post_type'      => Faq::POST_TYPE,
				'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
				'posts_per_page' => 500,
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);
		foreach ( $ids as $id ) {
			if ( ! \DocuKnow\Core\ProductTheme::of_post( (int) $id ) ) {
				wp_set_object_terms( (int) $id, array( (int) $oldest[0] ), Product::TAX );
			}
		}
	}

	/**
	 * Product dropdown of the group panel.
	 *
	 * @param int $current Product of the screen.
	 */
	private static function product_field( int $current ): void {
		$terms = get_terms(
			array(
				'taxonomy'   => Product::TAX,
				'hide_empty' => false,
				'orderby'    => 'name',
			)
		);
		echo '<p><label>' . esc_html__( 'Product', 'docuknow' ) . '<select name="product">';
		foreach ( is_array( $terms ) ? $terms : array() as $term ) {
			echo '<option value="' . esc_attr( (string) $term->term_id ) . '"' . selected( $current, (int) $term->term_id, false ) . '>' . esc_html( $term->name ) . '</option>';
		}
		echo '</select></label></p>';
	}

	/**
	 * AJAX: create or update a FAQ group.
	 */
	public static function save(): void {
		check_ajax_referer( 'docuknow_faqs', 'nonce' );
		$id = isset( $_POST['id'] ) ? absint( wp_unslash( $_POST['id'] ) ) : 0;
		if ( ! current_user_can( $id ? 'edit_post' : 'edit_posts', $id ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to do this.', 'docuknow' ) ), 403 );
		}
		$name = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
		if ( '' === $name ) {
			wp_send_json_error( array( 'message' => __( 'Please enter a group name.', 'docuknow' ) ), 400 );
		}
		if ( $id && Faq::POST_TYPE !== get_post_type( $id ) ) {
			wp_send_json_error( null, 400 );
		}
		$raw   = isset( $_POST['items'] ) ? json_decode( wp_unslash( $_POST['items'] ), true ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- decoded, then cleaned by Faq::clean().
		$items = Faq::clean( is_array( $raw ) ? array_values( $raw ) : array() );
		$data  = array(
			'post_type'   => Faq::POST_TYPE,
			'post_title'  => $name,
			'post_status' => ! empty( $_POST['on'] ) ? 'publish' : 'draft',
		);
		if ( $id ) {
			$data['ID'] = $id;
		}
		$result = wp_insert_post( $data, true );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
		}
		update_post_meta( (int) $result, Faq::META, $items );
		$product = Product::posted();
		if ( $product ) {
			wp_set_object_terms( (int) $result, array( $product ), Product::TAX );
		}
		wp_send_json_success( array( 'id' => (int) $result ) );
	}

	/**
	 * AJAX: delete FAQ groups.
	 */
	public static function delete(): void {
		check_ajax_referer( 'docuknow_faqs', 'nonce' );
		$ids = isset( $_POST['ids'] ) ? array_map( 'absint', explode( ',', sanitize_text_field( wp_unslash( $_POST['ids'] ) ) ) ) : array();
		foreach ( array_slice( array_filter( $ids ), 0, 100 ) as $id ) {
			if ( Faq::POST_TYPE === get_post_type( $id ) && current_user_can( 'delete_post', $id ) ) {
				wp_delete_post( $id, true );
			}
		}
		wp_send_json_success();
	}

	/**
	 * AJAX: switch a group on or off (published or draft).
	 */
	public static function toggle(): void {
		check_ajax_referer( 'docuknow_faqs', 'nonce' );
		$id = isset( $_POST['id'] ) ? absint( wp_unslash( $_POST['id'] ) ) : 0;
		if ( ! $id || Faq::POST_TYPE !== get_post_type( $id ) || ! current_user_can( 'edit_post', $id ) ) {
			wp_send_json_error( null, 403 );
		}
		wp_update_post(
			array(
				'ID'          => $id,
				'post_status' => ! empty( $_POST['on'] ) ? 'publish' : 'draft',
			)
		);
		wp_send_json_success();
	}
}
