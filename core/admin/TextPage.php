<?php
/**
 * Settings > Titles & Text: change the wording visitors see, module by module.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Core\Admin;

use DocuKnow\Core\TextCatalog;
use DocuKnow\Core\TextOverrides;

defined( 'ABSPATH' ) || exit;

final class TextPage {

	public const SLUG = 'docuknow-text';

	/**
	 * Hook registration.
	 */
	public static function init(): void {
		add_action( 'admin_menu', array( self::class, 'menu' ), 31 );
		add_action( 'admin_enqueue_scripts', array( self::class, 'enqueue' ) );
		add_action( 'admin_post_docuknow_texts', array( self::class, 'save' ) );
	}

	/**
	 * Stylesheet shared with the other settings tabs.
	 *
	 * @param string $hook Admin page hook.
	 */
	public static function enqueue( $hook ): void {
		if ( false !== strpos( (string) $hook, self::SLUG ) ) {
			wp_enqueue_style( 'docuknow-features', DOCUKNOW_URL . 'assets/css/features.css', array( 'docuknow-admin-ui' ), \DocuKnow\Core\Assets::ver( 'assets/css/features.css' ) );
		}
	}

	/**
	 * Menu entry (hidden from the sidebar like the other Settings tabs).
	 */
	public static function menu(): void {
		add_submenu_page( Menu::SLUG, __( 'Titles & Text', 'docuknow' ), __( 'Titles & Text', 'docuknow' ), 'manage_options', self::SLUG, array( self::class, 'render' ) );
	}

	/**
	 * Save the form. About 250 inputs, well under max_input_vars.
	 */
	public static function save(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'docuknow' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'docuknow_texts' );
		$rows    = isset( $_POST['texts'] ) && is_array( $_POST['texts'] ) ? map_deep( wp_unslash( $_POST['texts'] ), 'sanitize_text_field' ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- every value goes through sanitize_text_field().
		$refused = TextOverrides::save( array_values( $rows ) );
		wp_safe_redirect( add_query_arg( array( 'page' => self::SLUG, 'saved' => 1, 'refused' => $refused ), admin_url( 'admin.php' ) ) );
		exit;
	}

	/**
	 * Draw the screen.
	 */
	public static function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		Ui::open( __( 'Settings', 'docuknow' ) );
		echo '<div class="dkx-settings">' . Ui::nav( 'text' ) . '<div class="dkx-main dk-admin">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in Ui::nav().
		if ( isset( $_GET['saved'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
			echo '<div class="notice notice-success inline"><p>' . esc_html__( 'Titles and text saved.', 'docuknow' ) . '</p></div>';
		}
		if ( ! empty( $_GET['refused'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
			/* translators: 1: the text %s, 2: the text %d (marks that must stay in the wording). */
			echo '<div class="notice notice-error inline"><p>' . esc_html( sprintf( __( 'Some entries were not saved: keep the same %1$s and %2$s marks as the original.', 'docuknow' ), '%s', '%d' ) ) . '</p></div>';
		}
		/* translators: 1: the text %s, 2: the text %d (marks that must stay in the wording). */
		echo '<p class="dk-muted">' . esc_html( sprintf( __( 'Type your own wording next to any phrase. Leave a box empty to keep the original. Keep marks such as %1$s and %2$s: they are filled with names and numbers. A phrase used in several places changes everywhere.', 'docuknow' ), '%s', '%d' ) ) . '</p>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="docuknow_texts" />';
		wp_nonce_field( 'docuknow_texts' );
		$saved = TextOverrides::all();
		$i     = 0;
		$first = true;
		foreach ( TextCatalog::groups() as $group ) {
			echo '<details class="dkx-card" style="margin:0 0 12px;padding:14px 20px"' . ( $first ? ' open' : '' ) . '><summary style="cursor:pointer;font-weight:600">' . esc_html( $group['label'] ) . '</summary><div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(320px,1fr));gap:12px 20px;margin-top:14px">';
			foreach ( $group['texts'] as $source ) {
				echo '<label style="display:block"><span style="display:block;margin-bottom:4px">' . esc_html( $source ) . '</span><input type="hidden" name="texts[' . (int) $i . '][s]" value="' . esc_attr( $source ) . '" /><input type="text" class="dkf-input" style="width:100%" name="texts[' . (int) $i . '][t]" value="' . esc_attr( $saved[ $source ] ?? '' ) . '" /></label>';
				++$i;
			}
			echo '</div></details>';
			$first = false;
		}
		echo '<p><button type="submit" class="dk-btn dk-btn--primary">' . esc_html__( 'Save titles and text', 'docuknow' ) . '</button></p></form>';
		echo '</div></div>';
		Ui::close();
	}
}
