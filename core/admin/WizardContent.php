<?php
/**
 * Quick Setup, step 3: add a first category and doc without leaving the setup.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Core\Admin;

use DocuKnow\Modules\Docs\Components;
use DocuKnow\Modules\Docs\Product;


defined( 'ABSPATH' ) || exit;

final class WizardContent {

	private const ACTION = 'docuknow_wizard_content';

	/**
	 * Hook registration.
	 */
	public static function init(): void {
		add_action( 'admin_post_' . self::ACTION, array( self::class, 'save' ) );
	}

	/**
	 * Add the category (optional) and the doc.
	 */
	public static function save(): void {
		check_admin_referer( self::ACTION );
		if ( ! current_user_can( 'manage_options' ) || ! current_user_can( 'publish_posts' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'docuknow' ) );
		}
		$title    = isset( $_POST['doc_title'] ) ? sanitize_text_field( wp_unslash( $_POST['doc_title'] ) ) : '';
		$category = isset( $_POST['category'] ) ? sanitize_text_field( wp_unslash( $_POST['category'] ) ) : '';
		if ( '' === $title ) {
			Wizard::back( 3, 'content_none' );
		}
		$product = Product::current();
		$term_id = 0;
		if ( '' !== $category ) {
			$found = term_exists( $category, Components::TAX_CAT );
			$term  = $found ? $found : wp_insert_term( $category, Components::TAX_CAT );
			if ( is_wp_error( $term ) ) {
				Wizard::back( 3, 'content_fail' );
			}
			$term_id = (int) ( is_array( $term ) ? $term['term_id'] : $term );
			if ( ! $found && $product ) {
				update_term_meta( $term_id, Product::META, $product );
			}
		}
		$id = wp_insert_post(
			array(
				'post_type'   => Components::POST_TYPE,
				'post_status' => empty( $_POST['publish'] ) ? 'draft' : 'publish',
				'post_title'  => $title,
			)
		);
		if ( ! $id || is_wp_error( $id ) ) {
			Wizard::back( 3, 'content_fail' );
		}
		if ( $term_id ) {
			wp_set_object_terms( (int) $id, array( $term_id ), Components::TAX_CAT );
		}
		// P349: saved by "Proceed to Next Step", so carry on to Design.
		Wizard::back( empty( $_POST['next'] ) ? 3 : 4, 'content_ok', array( 'docuknow_doc' => (string) (int) $id ) );
	}

	/**
	 * Step markup.
	 */
	public static function render(): void {
		echo '<h2>' . esc_html__( 'Create your content', 'docuknow' ) . '</h2><p>' . esc_html__( 'Add your first doc here. A category groups related docs.', 'docuknow' ) . '</p>';
		$id = isset( $_GET['docuknow_doc'] ) ? absint( wp_unslash( $_GET['docuknow_doc'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read only.
		if ( $id && Components::POST_TYPE === get_post_type( $id ) && current_user_can( 'edit_post', $id ) ) {
			echo '<p class="dkx-wizard__made"><strong>' . esc_html( get_the_title( $id ) ) . '</strong> <a href="' . esc_url( (string) get_edit_post_link( $id ) ) . '">' . esc_html__( 'Write its content', 'docuknow' ) . '</a></p>';
		}
		Wizard::form_open( self::ACTION );
		echo '<p><label for="dkx-cat"><strong>' . esc_html__( 'Category (optional)', 'docuknow' ) . '</strong></label><input type="text" id="dkx-cat" name="category" maxlength="100" placeholder="' . esc_attr__( 'Getting started', 'docuknow' ) . '" /></p>';
		echo '<p><label for="dkx-doc"><strong>' . esc_html__( 'First doc title', 'docuknow' ) . '</strong></label><input type="text" id="dkx-doc" name="doc_title" maxlength="200" required placeholder="' . esc_attr__( 'How to install', 'docuknow' ) . '" /></p>';
		echo Ui::switch_row( 'publish', true, __( 'Publish right away', 'docuknow' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in switch_row().
		echo '<p><button type="submit" class="dk-btn dk-btn--primary">' . esc_html__( 'Add doc', 'docuknow' ) . '</button></p></form>';
	}
}
