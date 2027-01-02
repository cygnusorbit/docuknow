<?php
/**
 * Changelog screen: releases in the shared card layout with a slide-over form, an on/off switch and bulk delete.
 * The plain WordPress list stays available through "Classic UI".
 *
 * @package DocuKnow
 */

namespace DocuKnow\Modules\Changelog;

use DocuKnow\Core\Admin\Menu;
use DocuKnow\Core\Admin\Ui;
use DocuKnow\Core\Assets;
use DocuKnow\Core\Icons;
use DocuKnow\Modules\Docs\Review;

defined( 'ABSPATH' ) || exit;

final class ChangelogPage {

	public const SLUG = 'docuknow-changelog';

	/**
	 * Hook registration (admin only).
	 */
	public static function init(): void {
		if ( ! is_admin() ) {
			return;
		}
		add_action( 'admin_menu', array( self::class, 'menu' ), 23 );
		add_action( 'admin_enqueue_scripts', array( self::class, 'enqueue' ) );
		add_action( 'wp_ajax_docuknow_rel_save', array( self::class, 'save' ) );
		add_action( 'wp_ajax_docuknow_rel_delete', array( self::class, 'delete' ) );
		add_action( 'wp_ajax_docuknow_rel_toggle', array( self::class, 'toggle' ) );
		add_action( 'wp_ajax_docuknow_rel_order', array( self::class, 'reorder' ) );
	}

	/**
	 * Menu entry: replaces the plain post list.
	 */
	public static function menu(): void {
		remove_submenu_page( Menu::SLUG, 'edit.php?post_type=' . Module::POST_TYPE );
		add_submenu_page( Menu::SLUG, __( 'Changelog', 'docuknow' ), __( 'Changelog', 'docuknow' ), 'edit_posts', self::SLUG, array( self::class, 'render' ) );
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
		$product = self::current_product();
		if ( ! $product ) {
			return;
		}
		$versions = array();
		$ids      = get_posts(
			array(
				'post_type'      => Module::POST_TYPE,
				'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
				'posts_per_page' => 200,
				'fields'         => 'ids',
				'no_found_rows'  => true,
				'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- one product, max 200 rows.
					array(
						'taxonomy' => Products::TAX,
						'terms'    => array( (int) $product->term_id ),
					),
				),
			)
		);
		foreach ( $ids as $release_id ) {
			$versions[] = (string) get_post_meta( (int) $release_id, Module::VERSION, true );
		}
		wp_enqueue_script( 'docuknow-list', DOCUKNOW_URL . 'assets/js/list.js', array(), Assets::ver( 'assets/js/list.js' ), true );
		wp_enqueue_script( 'docuknow-changes-builder', DOCUKNOW_URL . 'assets/js/changes-builder.js', array(), Assets::ver( 'assets/js/changes-builder.js' ), true );
		$types = array();
		foreach ( Parser::TYPES as $type ) {
			$types[ $type ] = Module::type_label( $type );
		}
		wp_localize_script(
			'docuknow-changes-builder',
			'docuknowChanges',
			array(
				'types'       => $types,
				'title'       => __( 'Changes', 'docuknow' ),
				'typeLabel'   => __( 'Type of change', 'docuknow' ),
				'textLabel'   => __( 'What changed', 'docuknow' ),
				'placeholder' => __( 'Describe the change, then press + or Enter', 'docuknow' ),
				'addLabel'    => __( 'Add change', 'docuknow' ),
				'removeLabel' => __( 'Remove change', 'docuknow' ),
			)
		);
		wp_localize_script(
			'docuknow-list',
			'docuknowList',
			array(
				'ajax'      => admin_url( 'admin-ajax.php' ),
				'nonce'     => wp_create_nonce( 'docuknow_releases' ),
				'actions'   => array(
					'save'   => 'docuknow_rel_save',
					'del'    => 'docuknow_rel_delete',
					'toggle' => 'docuknow_rel_toggle',
					'order'  => 'docuknow_rel_order',
				),
				'nextVersion' => Parser::next_version( $versions ),
				'fields'    => array( 'name', 'version', 'date', 'changes', 'product' ),
				'switches'  => array( 'on' ),
				'confirm'   => __( 'Delete the selected releases?', 'docuknow' ),
				'error'     => __( 'Could not save the change.', 'docuknow' ),
				'addTitle'  => __( 'Add New Release', 'docuknow' ),
				'editTitle' => __( 'Edit Release', 'docuknow' ),
				'addBtn'    => __( 'Add Release', 'docuknow' ),
				'editBtn'   => __( 'Save Release', 'docuknow' ),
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
			return;
		}
		$posts = get_posts(
			array(
				'post_type'      => Module::POST_TYPE,
				'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
				'author'         => \DocuKnow\Core\Caps::list_author(),
				'posts_per_page' => 200,
				'orderby'        => array(
					'menu_order' => 'ASC',
					'date'       => 'DESC',
				),
				'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- one product, max 200 rows.
					array(
						'taxonomy' => Products::TAX,
						'terms'    => array( (int) $product->term_id ),
					),
				),
			)
		);
		Ui::brand( __( 'Add New Release', 'docuknow' ), __( 'Changelog', 'docuknow' ) );
		echo '<div data-dkc>';
		echo \DocuKnow\Modules\Docs\Product::crumb( (int) $product->term_id, self::SLUG, 'changelog' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in Product::crumb().
		Ui::bar( count( $posts ), __( 'Search releases...', 'docuknow' ) );
		echo '<div class="dkx-card dkt"><div class="dkt-wrap"><table class="dkt-table dkc-table"><thead><tr><th class="dkc-grip"></th><th class="dkt-check"><input type="checkbox" data-dkc-all aria-label="' . esc_attr__( 'Select all', 'docuknow' ) . '" /></th><th>' . esc_html__( 'Release', 'docuknow' ) . '</th><th>' . esc_html__( 'Date', 'docuknow' ) . '</th><th class="dkc-num">' . esc_html__( 'Changes', 'docuknow' ) . '</th><th>' . esc_html__( 'Enabled', 'docuknow' ) . '</th><th class="dkt-act">' . esc_html__( 'Actions', 'docuknow' ) . '</th></tr></thead><tbody data-dkc-body>';
		if ( ! $posts ) {
			echo '<tr><td colspan="7" class="dkt-none">' . esc_html__( 'No releases yet. Add your first release.', 'docuknow' ) . '</td></tr>';
		}
		foreach ( $posts as $post ) {
			$version = (string) get_post_meta( $post->ID, Module::VERSION, true );
			$date    = (string) get_post_meta( $post->ID, Module::DATE, true );
			$changes = (string) get_post_meta( $post->ID, Module::CHANGES, true );
			$lines   = array_values( array_filter( array_map( 'trim', explode( "\n", $changes ) ) ) );
			$live    = 'publish' === $post->post_status;
			echo '<tr draggable="true" data-dkc-row="' . esc_attr( (string) $post->ID ) . '" data-hay="' . esc_attr( $post->post_title . ' ' . $version ) . '" data-f-product="' . esc_attr( (string) $product->term_id ) . '" data-f-name="' . esc_attr( $post->post_title ) . '" data-f-version="' . esc_attr( $version ) . '" data-f-date="' . esc_attr( $date ) . '" data-f-changes="' . esc_attr( $changes ) . '" data-f-on="' . ( $live ? '1' : '0' ) . '">';
			echo '<td class="dkc-grip" aria-hidden="true">&#8942;&#8942;</td>';
			echo '<td class="dkt-check"><input type="checkbox" data-dkc-check value="' . esc_attr( (string) $post->ID ) . '" aria-label="' . esc_attr( $post->post_title ) . '" /></td>';
			echo '<td><strong class="dkt-title">' . esc_html( $post->post_title ) . '</strong>' . ( '' !== $version ? ' <code class="dkc-slug">v' . esc_html( $version ) . '</code>' : '' ) . '<br /><span class="dkc-desc">' . ( $lines ? esc_html( wp_trim_words( (string) $lines[0], 14 ) ) : '<em>' . esc_html__( 'No changes listed', 'docuknow' ) . '</em>' ) . '</span></td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- every branch escaped.
			echo '<td>' . ( '' !== $date ? esc_html( $date ) : '&mdash;' ) . '</td>';
			echo '<td class="dkc-num">' . esc_html( (string) count( $lines ) ) . '</td>';
			echo '<td><input type="checkbox" class="dk-switch" role="switch" data-dkg-toggle="on" aria-label="' . esc_attr__( 'Enabled', 'docuknow' ) . '"' . ( $live ? ' checked' : '' ) . ' /></td>';
			echo '<td class="dkt-act"><span class="dkc-actions"><button type="button" class="dkc-icon" data-dkc-edit title="' . esc_attr__( 'Edit', 'docuknow' ) . '" aria-label="' . esc_attr__( 'Edit', 'docuknow' ) . '">' . Icons::get( 'edit' ) . '</button><button type="button" class="dkc-icon dkc-icon--danger" data-dkc-del title="' . esc_attr__( 'Delete', 'docuknow' ) . '" aria-label="' . esc_attr__( 'Delete', 'docuknow' ) . '">' . Icons::get( 'trash' ) . '</button></span></td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icons builds its own markup.
		}
		echo '</tbody></table></div></div>';

		ob_start();
		echo '<input type="hidden" name="product" value="' . esc_attr( (string) $product->term_id ) . '" />';
		echo '<p><label>' . esc_html__( 'Title', 'docuknow' ) . ' *<input type="text" name="name" required /></label></p>';
		echo '<p><label>' . esc_html__( 'Version', 'docuknow' ) . '<input type="text" name="version" placeholder="1.2.0" /></label></p>';
		echo '<p><label>' . esc_html__( 'Release date', 'docuknow' ) . '<input type="date" name="date" /></label></p>';
		echo '<p><label>' . esc_html__( 'Changes', 'docuknow' ) . '<textarea name="changes" rows="8" placeholder="new: Added dark mode&#10;fixed: Search no longer hangs"></textarea></label></p>';
		echo '<p class="dkc-desc">' . esc_html__( 'One per line: new, improved, fixed, security or removed, then a colon.', 'docuknow' ) . '</p>';
		echo '<label class="dkx-row"><span class="dkx-row__text"><span class="dkx-row__label">' . esc_html__( 'Enabled', 'docuknow' ) . '</span></span><input type="checkbox" class="dk-switch" role="switch" name="on" value="1" checked /></label>';
		Ui::panel( (string) ob_get_clean() );
		echo '</div>';
		Ui::cards();
		Ui::close();
	}

	/**
	 * AJAX: create or update a release.
	 */
	public static function save(): void {
		check_ajax_referer( 'docuknow_releases', 'nonce' );
		$id = isset( $_POST['id'] ) ? absint( wp_unslash( $_POST['id'] ) ) : 0;
		if ( ! current_user_can( $id ? 'edit_post' : 'edit_posts', $id ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to do this.', 'docuknow' ) ), 403 );
		}
		if ( $id && Module::POST_TYPE !== get_post_type( $id ) ) {
			wp_send_json_error( null, 400 );
		}
		$name = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
		if ( '' === $name ) {
			wp_send_json_error( array( 'message' => __( 'Please enter a title.', 'docuknow' ) ), 400 );
		}
		$product = isset( $_POST['product'] ) ? absint( wp_unslash( $_POST['product'] ) ) : 0;
		if ( ! $product || ! term_exists( $product, Products::TAX ) ) {
			wp_send_json_error( array( 'message' => __( 'Choose a product first.', 'docuknow' ) ), 400 );
		}
		$data = array(
			'post_type'   => Module::POST_TYPE,
			'post_title'  => $name,
			'post_status' => \DocuKnow\Core\Caps::status( ! empty( $_POST['on'] ) ),
		);
		if ( $id ) {
			$data['ID'] = $id;
		}
		$result = wp_insert_post( $data, true );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
		}
		wp_set_object_terms( (int) $result, array( $product ), Products::TAX );
		$date = isset( $_POST['date'] ) ? Review::clean_date( sanitize_text_field( wp_unslash( $_POST['date'] ) ) ) : '';
		update_post_meta( (int) $result, Module::VERSION, isset( $_POST['version'] ) ? Parser::clean_version( sanitize_text_field( wp_unslash( $_POST['version'] ) ) ) : '' );
		update_post_meta( (int) $result, Module::DATE, '' !== $date ? $date : (string) wp_date( 'Y-m-d' ) );
		update_post_meta( (int) $result, Module::CHANGES, isset( $_POST['changes'] ) ? sanitize_textarea_field( wp_unslash( $_POST['changes'] ) ) : '' );
		wp_send_json_success();
	}

	/**
	 * AJAX: delete releases.
	 */
	public static function delete(): void {
		check_ajax_referer( 'docuknow_releases', 'nonce' );
		$ids = isset( $_POST['ids'] ) ? array_map( 'absint', explode( ',', sanitize_text_field( wp_unslash( $_POST['ids'] ) ) ) ) : array();
		foreach ( array_slice( array_filter( $ids ), 0, 100 ) as $id ) {
			if ( Module::POST_TYPE === get_post_type( $id ) && current_user_can( 'delete_post', $id ) ) {
				wp_delete_post( $id, true );
			}
		}
		wp_send_json_success();
	}

	/**
	 * AJAX: switch a release on or off (published or draft).
	 */
	public static function toggle(): void {
		check_ajax_referer( 'docuknow_releases', 'nonce' );
		$id = isset( $_POST['id'] ) ? absint( wp_unslash( $_POST['id'] ) ) : 0;
		if ( ! $id || Module::POST_TYPE !== get_post_type( $id ) || ! current_user_can( 'edit_post', $id ) ) {
			wp_send_json_error( null, 403 );
		}
		wp_update_post(
			array(
				'ID'          => $id,
				'post_status' => \DocuKnow\Core\Caps::status( ! empty( $_POST['on'] ) ),
			)
		);
		wp_send_json_success();
	}

	/**
	 * AJAX: save the dragged order of the releases of one product.
	 */
	public static function reorder(): void {
		global $wpdb;
		check_ajax_referer( 'docuknow_releases', 'nonce' );
		$ids = isset( $_POST['ids'] ) ? array_map( 'absint', explode( ',', sanitize_text_field( wp_unslash( $_POST['ids'] ) ) ) ) : array();
		$pos = 1;
		foreach ( array_slice( array_filter( $ids ), 0, 200 ) as $id ) {
			if ( Module::POST_TYPE === get_post_type( $id ) && current_user_can( 'edit_post', $id ) ) {
				$wpdb->update( $wpdb->posts, array( 'menu_order' => $pos ), array( 'ID' => $id ), array( '%d' ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- order only, avoids save hooks; cache is cleaned below.
				clean_post_cache( $id );
				++$pos;
			}
		}
		wp_send_json_success();
	}
}
