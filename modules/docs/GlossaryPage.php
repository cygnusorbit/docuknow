<?php
/**
 * Glossary screen: the terms list in the shared card layout, with a slide-over form, an on/off toggle per term and bulk delete.
 * The plain WordPress list stays available through the "Classic UI" button.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Modules\Docs;

use DocuKnow\Core\Admin\Menu;
use DocuKnow\Core\Admin\Ui;
use DocuKnow\Core\Assets;
use DocuKnow\Core\Icons;

defined( 'ABSPATH' ) || exit;

final class GlossaryPage {

	public const SLUG = 'docuknow-glossary';

	/**
	 * Hook registration (admin only).
	 */
	public static function init(): void {
		if ( ! is_admin() ) {
			return;
		}
		add_action( 'admin_menu', array( self::class, 'menu' ), 22 );
		add_action( 'admin_enqueue_scripts', array( self::class, 'enqueue' ) );
		add_action( 'wp_ajax_docuknow_term_save', array( self::class, 'save' ) );
		add_action( 'wp_ajax_docuknow_term_delete', array( self::class, 'delete' ) );
		add_action( 'wp_ajax_docuknow_term_toggle', array( self::class, 'toggle' ) );
	}

	/**
	 * Menu entry: replaces the plain post list.
	 */
	public static function menu(): void {
		remove_submenu_page( Menu::SLUG, 'edit.php?post_type=' . Glossary::POST_TYPE );
		add_submenu_page( Menu::SLUG, __( 'Glossary', 'docuknow' ), __( 'Glossary', 'docuknow' ), 'edit_posts', self::SLUG, array( self::class, 'render' ) );
	}

	/**
	 * Load the script on this screen only.
	 *
	 * @param string $hook Admin page hook.
	 */
	public static function enqueue( $hook ): void {
		if ( 'docuknow_page_' . self::SLUG !== $hook || ! Product::current() ) {
			return;
		}
		wp_enqueue_script( 'docuknow-glossary', DOCUKNOW_URL . 'assets/js/glossary.js', array(), Assets::ver( 'assets/js/glossary.js' ), true );
		wp_localize_script(
			'docuknow-glossary',
			'dkGloss',
			array(
				'ajax'      => admin_url( 'admin-ajax.php' ),
				'nonce'     => wp_create_nonce( 'docuknow_terms' ),
				'confirm'   => __( 'Delete the selected terms?', 'docuknow' ),
				'error'     => __( 'Could not save the change.', 'docuknow' ),
				'addTitle'  => __( 'Add New Term', 'docuknow' ),
				'editTitle' => __( 'Edit Term', 'docuknow' ),
				'addBtn'    => __( 'Add Term', 'docuknow' ),
				'editBtn'   => __( 'Save Term', 'docuknow' ),
			)
		);
		wp_enqueue_script( 'docuknow-glossary-suggest', DOCUKNOW_URL . 'assets/js/glossary-suggest.js', array( 'docuknow-glossary' ), Assets::ver( 'assets/js/glossary-suggest.js' ), true );
	}

	/**
	 * How many published docs mention a term.
	 *
	 * @param string $title Term.
	 */
	private static function used_in( string $title ): int {
		$query = new \WP_Query(
			array(
				'post_type'      => Components::POST_TYPE,
				'post_status'    => 'publish',
				's'              => $title,
				'posts_per_page' => 1,
				'fields'         => 'ids',
			)
		);
		return (int) $query->found_posts;
	}

	/**
	 * Render the screen.
	 */
	public static function render(): void {
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_die( esc_html__( 'You do not have permission to open this page.', 'docuknow' ) );
		}
		$product = Product::current();
		if ( ! $product ) {
			Product::render_step(
				self::SLUG,
				__( 'Glossary', 'docuknow' ),
				__( 'Terms', 'docuknow' ),
				static function ( int $id ): int {
					return Product::count_posts( Glossary::POST_TYPE, $id );
				}
			);
			return;
		}
		$posts = get_posts(
			array(
				'tax_query'      => array( array( 'taxonomy' => Product::TAX, 'field' => 'term_id', 'terms' => array( $product ) ) ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- one product.
				'post_type'      => Glossary::POST_TYPE,
				'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
				'posts_per_page' => 200,
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		);
		Ui::brand( __( 'Add New Term', 'docuknow' ), __( 'Glossary', 'docuknow' ) );
		echo '<div data-dkc>';
		echo Product::crumb( $product, self::SLUG, 'glossary' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in Product::crumb().
		GlossarySuggest::render( $product );
		Ui::bar( count( $posts ), __( 'Search terms...', 'docuknow' ) );
		echo '<div class="dkx-card dkt"><div class="dkt-wrap"><table class="dkt-table dkc-table"><thead><tr><th class="dkt-check"><input type="checkbox" data-dkc-all aria-label="' . esc_attr__( 'Select all', 'docuknow' ) . '" /></th><th>' . esc_html__( 'Term & Definition', 'docuknow' ) . '</th><th>' . esc_html__( 'Used in', 'docuknow' ) . '</th><th>' . esc_html__( 'Enabled', 'docuknow' ) . '</th><th class="dkt-act">' . esc_html__( 'Actions', 'docuknow' ) . '</th></tr></thead><tbody data-dkc-body>';
		if ( ! $posts ) {
			echo '<tr><td colspan="5" class="dkt-none">' . esc_html__( 'No terms yet. Add your first term.', 'docuknow' ) . '</td></tr>';
		}
		foreach ( $posts as $post ) {
			$used = self::used_in( $post->post_title );
			$def  = trim( wp_strip_all_tags( $post->post_excerpt ) );
			$kb   = GlossaryKb::of( (int) $post->ID );
			echo '<tr data-dkc-row="' . esc_attr( (string) $post->ID ) . '" data-name="' . esc_attr( $post->post_title ) . '" data-slug="" data-def="' . esc_attr( $post->post_excerpt ) . '" data-kb="' . esc_attr( $kb ? (string) $kb->term_id : '' ) . '" data-on="' . ( 'publish' === $post->post_status ? '1' : '0' ) . '">';
			echo '<td class="dkt-check"><input type="checkbox" data-dkc-check value="' . esc_attr( (string) $post->ID ) . '" aria-label="' . esc_attr( $post->post_title ) . '" /></td>';
			echo '<td><strong class="dkt-title">' . esc_html( $post->post_title ) . '</strong>' . ( $kb ? ' <span class="dkx-tag dkx-tag--muted">' . esc_html( $kb->name ) . '</span>' : '' ) . '<br /><span class="dkc-desc">' . ( '' !== $def ? esc_html( wp_trim_words( $def, 18 ) ) : '<em>' . esc_html__( 'No definition', 'docuknow' ) . '</em>' ) . '</span></td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- both branches escaped.
			/* translators: %d: number of docs. */
			echo '<td><span class="dkx-tag dkx-tag--muted">' . esc_html( sprintf( _n( '%d doc', '%d documentations', $used, 'docuknow' ), $used ) ) . '</span></td>';
			echo '<td><input type="checkbox" class="dk-switch" role="switch" data-dkg-toggle aria-label="' . esc_attr__( 'Enabled', 'docuknow' ) . '"' . ( 'publish' === $post->post_status ? ' checked' : '' ) . ' /></td>';
			echo '<td class="dkt-act"><span class="dkc-actions"><button type="button" class="dkc-icon" data-dkc-edit title="' . esc_attr__( 'Edit', 'docuknow' ) . '" aria-label="' . esc_attr__( 'Edit', 'docuknow' ) . '">' . Icons::get( 'edit' ) . '</button><button type="button" class="dkc-icon dkc-icon--danger" data-dkc-del title="' . esc_attr__( 'Delete', 'docuknow' ) . '" aria-label="' . esc_attr__( 'Delete', 'docuknow' ) . '">' . Icons::get( 'trash' ) . '</button></span></td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icons builds its own markup.
		}
		echo '</tbody></table></div></div>';

		ob_start();
		echo '<input type="hidden" name="product" value="' . esc_attr( (string) $product ) . '" />';
		echo '<p><label>' . esc_html__( 'Term', 'docuknow' ) . ' *<input type="text" name="name" required /></label></p>';
		echo '<p><label>' . esc_html__( 'Definition', 'docuknow' ) . '<textarea name="definition" rows="6"></textarea></label></p>';
		echo '<p class="dkc-desc">' . esc_html__( 'The definition shows in a tooltip the first time the term appears in a doc.', 'docuknow' ) . '</p>';
		echo GlossaryKb::field( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in field().
		echo '<label class="dkx-row"><span class="dkx-row__text"><span class="dkx-row__label">' . esc_html__( 'Enabled', 'docuknow' ) . '</span></span><input type="checkbox" class="dk-switch" role="switch" name="on" value="1" checked /></label>';
		Ui::panel( (string) ob_get_clean() );
		echo '</div>';
		Ui::cards();
		Ui::close();
	}

	/**
	 * AJAX: create or update a term.
	 */
	public static function save(): void {
		check_ajax_referer( 'docuknow_terms', 'nonce' );
		$id = isset( $_POST['id'] ) ? absint( wp_unslash( $_POST['id'] ) ) : 0;
		if ( ! current_user_can( $id ? 'edit_post' : 'edit_posts', $id ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to do this.', 'docuknow' ) ), 403 );
		}
		$name = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
		if ( '' === $name ) {
			wp_send_json_error( array( 'message' => __( 'Please enter a term.', 'docuknow' ) ), 400 );
		}
		if ( $id && Glossary::POST_TYPE !== get_post_type( $id ) ) {
			wp_send_json_error( null, 400 );
		}
		$data   = array(
			'post_type'    => Glossary::POST_TYPE,
			'post_title'   => $name,
			'post_excerpt' => isset( $_POST['definition'] ) ? sanitize_textarea_field( wp_unslash( $_POST['definition'] ) ) : '',
			'post_status'  => ! empty( $_POST['on'] ) ? 'publish' : 'draft',
		);
		if ( $id ) {
			$data['ID'] = $id;
		}
		$result = wp_insert_post( $data, true );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
		}
		$prod = Product::posted();
		if ( $prod ) {
			wp_set_object_terms( (int) $result, array( $prod ), Product::TAX );
		}
		GlossaryKb::save( (int) $result, isset( $_POST['kb'] ) ? absint( wp_unslash( $_POST['kb'] ) ) : 0 );
		wp_send_json_success();
	}

	/**
	 * AJAX: delete terms.
	 */
	public static function delete(): void {
		check_ajax_referer( 'docuknow_terms', 'nonce' );
		$ids = isset( $_POST['ids'] ) ? array_map( 'absint', explode( ',', sanitize_text_field( wp_unslash( $_POST['ids'] ) ) ) ) : array();
		foreach ( array_slice( array_filter( $ids ), 0, 100 ) as $id ) {
			if ( Glossary::POST_TYPE === get_post_type( $id ) && current_user_can( 'delete_post', $id ) ) {
				wp_delete_post( $id, true );
			}
		}
		wp_send_json_success();
	}

	/**
	 * AJAX: switch a term on or off (published or draft).
	 */
	public static function toggle(): void {
		check_ajax_referer( 'docuknow_terms', 'nonce' );
		$id = isset( $_POST['id'] ) ? absint( wp_unslash( $_POST['id'] ) ) : 0;
		if ( ! $id || Glossary::POST_TYPE !== get_post_type( $id ) || ! current_user_can( 'edit_post', $id ) ) {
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
