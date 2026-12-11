<?php
/**
 * Quick Setup wizard: five short steps (start, docs page, first content, design, finish).
 * The Design step writes the same settings as the Settings screen, so everything stays in sync.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Core\Admin;

use DocuKnow\Core\Assets;
use DocuKnow\Core\Packs;
use DocuKnow\Core\Settings;
use DocuKnow\Core\Tokens;

defined( 'ABSPATH' ) || exit;

final class Wizard {

	public const SLUG = 'docuknow-setup';

	/**
	 * Hook registration (admin only).
	 */
	public static function init(): void {
		add_action( 'admin_menu', array( self::class, 'menu' ), 40 );
		add_action( 'admin_post_docuknow_wizard_page', array( self::class, 'create_page' ) );
		add_action( 'admin_post_docuknow_wizard_design', array( self::class, 'save_design' ) );
		add_action( 'admin_enqueue_scripts', array( self::class, 'enqueue' ) );
	}

	/**
	 * Menu entry.
	 */
	public static function menu(): void {
		add_submenu_page( Menu::SLUG, __( 'Quick Setup', 'docuknow' ), __( 'Quick Setup', 'docuknow' ), 'manage_options', self::SLUG, array( self::class, 'render' ) );
	}

	/**
	 * Load the step script on this screen only.
	 *
	 * @param string $hook Admin page hook.
	 */
	public static function enqueue( $hook ): void {
		if ( 'docuknow_page_' . self::SLUG !== $hook ) {
			return;
		}
		wp_enqueue_script( 'docuknow-wizard', DOCUKNOW_URL . 'assets/js/wizard.js', array(), Assets::ver( 'assets/js/wizard.js' ), true );
	}

	/**
	 * Back to the wizard with a message.
	 */
	private static function back( int $step, string $msg ): void {
		wp_safe_redirect( add_query_arg( array( 'page' => self::SLUG, 'step' => $step, 'dk_msg' => $msg ), admin_url( 'admin.php' ) ) );
		exit;
	}

	/**
	 * Create a Docs page that holds the [docuknow_docs] shortcode.
	 */
	public static function create_page(): void {
		check_admin_referer( 'docuknow_wizard_page' );
		if ( ! current_user_can( 'publish_pages' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'docuknow' ) );
		}
		$id = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => __( 'Documentation', 'docuknow' ),
				'post_content' => '<!-- wp:shortcode -->[docuknow_docs]<!-- /wp:shortcode -->',
			)
		);
		self::back( 2, $id && ! is_wp_error( $id ) ? 'page_ok' : 'page_fail' );
	}

	/**
	 * Save pack, scheme and brand color through the shared settings sanitizer.
	 */
	public static function save_design(): void {
		check_admin_referer( 'docuknow_wizard_design' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'docuknow' ) );
		}
		$settings = Settings::get();
		$settings['pack']   = isset( $_POST['pack'] ) ? sanitize_key( wp_unslash( $_POST['pack'] ) ) : $settings['pack'];
		$settings['scheme'] = isset( $_POST['scheme'] ) ? sanitize_key( wp_unslash( $_POST['scheme'] ) ) : $settings['scheme'];
		$color              = isset( $_POST['primary'] ) ? Tokens::sanitize_color( sanitize_text_field( wp_unslash( $_POST['primary'] ) ) ) : '';
		$color = in_array( strtolower( $color ), array( '#00b884', '#047857', '#7f3f98' ), true ) ? '' : $color;
		$settings['tokens']['light']['color-primary'] = $color;
		$settings['tokens']['dark']['color-primary']  = $color;
		update_option( Settings::OPTION, Settings::sanitize( $settings ) );
		self::back( 5, 'design_ok' );
	}

	/**
	 * Render the wizard.
	 */
	public static function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to open this page.', 'docuknow' ) );
		}
		$step     = isset( $_GET['step'] ) ? max( 1, min( 5, absint( wp_unslash( $_GET['step'] ) ) ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read only.
		$msg      = isset( $_GET['dk_msg'] ) ? sanitize_key( wp_unslash( $_GET['dk_msg'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$settings = Settings::get();
		$steps    = array(
			1 => __( 'Getting Started', 'docuknow' ),
			2 => __( 'Setup Page', 'docuknow' ),
			3 => __( 'Create Content', 'docuknow' ),
			4 => __( 'Design', 'docuknow' ),
			5 => __( 'Finalize', 'docuknow' ),
		);
		$primary = (string) ( $settings['tokens']['light']['color-primary'] ?? '' );
		Ui::open( __( 'Settings', 'docuknow' ) );
		echo '<div class="dkx-settings">' . Ui::nav( 'setup' ) . '<div class="dkx-main dk-admin">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in Ui::nav().
		echo '<div class="dkx-card dkx-wizard" data-dkx-wizard data-step="' . esc_attr( (string) $step ) . '">';
		if ( 'page_ok' === $msg ) {
			echo '<div class="notice notice-success inline"><p>' . esc_html__( 'Documentation page created.', 'docuknow' ) . '</p></div>';
		} elseif ( 'page_fail' === $msg ) {
			echo '<div class="notice notice-error inline"><p>' . esc_html__( 'The page could not be created.', 'docuknow' ) . '</p></div>';
		}
		echo '<ol class="dkx-steps">';
		foreach ( $steps as $n => $label ) {
			echo '<li class="dkx-steps__item" data-dkx-step-tab="' . esc_attr( (string) $n ) . '"><span class="dkx-steps__n">' . esc_html( (string) $n ) . '</span><span class="dkx-steps__l">' . esc_html( $label ) . '</span></li>';
		}
		echo '</ol>';

		// 1.
		echo '<section class="dkx-step" data-dkx-step="1"><h2>' . esc_html__( 'Welcome to DocuKnow', 'docuknow' ) . '</h2><p>' . esc_html__( 'Four quick steps: add a documentation page, create your first content, choose a look, and you are live. You can change everything later in Settings.', 'docuknow' ) . '</p></section>';

		// 2.
		echo '<section class="dkx-step" data-dkx-step="2"><h2>' . esc_html__( 'Add a documentation page', 'docuknow' ) . '</h2><p>' . esc_html__( 'Create a page that shows your documentation with search and categories. Already have one? Skip this step.', 'docuknow' ) . '</p>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="docuknow_wizard_page" />';
		wp_nonce_field( 'docuknow_wizard_page' );
		echo '<button type="submit" class="dk-btn dk-btn--primary">' . esc_html__( 'Create Documentation page', 'docuknow' ) . '</button></form></section>';

		// 3.
		echo '<section class="dkx-step" data-dkx-step="3"><h2>' . esc_html__( 'Create your content', 'docuknow' ) . '</h2><p>' . esc_html__( 'Add a category to group your documentations, then write the first doc.', 'docuknow' ) . '</p><div class="dkx-actions">';
		echo Ui::button( __( 'Add a category', 'docuknow' ), admin_url( 'admin.php?page=docuknow-categories' ), false, 'folder' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo Ui::button( __( 'Write a doc', 'docuknow' ), admin_url( 'post-new.php?post_type=dk_doc' ), true, 'plus' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '</div></section>';

		// 4.
		echo '<section class="dkx-step" data-dkx-step="4"><h2>' . esc_html__( 'Choose a look', 'docuknow' ) . '</h2>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="docuknow_wizard_design" />';
		wp_nonce_field( 'docuknow_wizard_design' );
		echo '<p><label for="dkx-pack"><strong>' . esc_html__( 'Template pack', 'docuknow' ) . '</strong></label><br /><select id="dkx-pack" name="pack">';
		foreach ( Packs::all( true ) as $pack ) {
			echo '<option value="' . esc_attr( $pack['id'] ) . '"' . selected( $settings['pack'], $pack['id'], false ) . '>' . esc_html( $pack['name'] ) . '</option>';
		}
		echo '</select></p><p><label for="dkx-scheme"><strong>' . esc_html__( 'Light or dark', 'docuknow' ) . '</strong></label><br /><select id="dkx-scheme" name="scheme">';
		foreach ( array( 'auto' => __( "Follow the visitor's device", 'docuknow' ), 'light' => __( 'Always light', 'docuknow' ), 'dark' => __( 'Always dark', 'docuknow' ) ) as $value => $label ) {
			echo '<option value="' . esc_attr( $value ) . '"' . selected( $settings['scheme'], $value, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select></p><p><label for="dkx-primary"><strong>' . esc_html__( 'Brand color (optional)', 'docuknow' ) . '</strong></label><br /><input type="color" id="dkx-primary" name="primary" value="' . esc_attr( preg_match( '/^#[0-9a-f]{6}$/i', $primary ) ? $primary : '#047857' ) . '" /></p>';
		echo '<button type="submit" class="dk-btn dk-btn--primary">' . esc_html__( 'Save design', 'docuknow' ) . '</button></form></section>';

		// 5.
		echo '<section class="dkx-step" data-dkx-step="5"><h2>' . esc_html__( 'You are all set', 'docuknow' ) . '</h2>' . ( 'design_ok' === $msg ? '<p>' . esc_html__( 'Design saved.', 'docuknow' ) . '</p>' : '' ) . '<div class="dkx-actions">';
		echo Ui::button( __( 'Open Dashboard', 'docuknow' ), admin_url( 'admin.php?page=' . Menu::SLUG ), true, 'arrow-right' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo Ui::button( __( 'Open Settings', 'docuknow' ), admin_url( 'admin.php?page=' . Menu::THEME ), false, 'cog' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '</div></section>';

		echo '<div class="dkx-wizard__nav"><button type="button" class="dk-btn dk-btn--outline" data-dkx-prev>' . esc_html__( 'Back', 'docuknow' ) . '</button><button type="button" class="dk-btn dk-btn--primary" data-dkx-next>' . esc_html__( 'Proceed to Next Step', 'docuknow' ) . '</button></div>';
		echo '</div></div></div>';
		Ui::close();
	}
}
