<?php
/**
 * Quick Setup: five steps (start, pages, first content, design, finish). Each step saves through its own class.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Core\Admin;

use DocuKnow\Core\Assets;


defined( 'ABSPATH' ) || exit;

final class Wizard {

	public const SLUG = 'docuknow-setup';

	/**
	 * Hook registration (admin only).
	 */
	public static function init(): void {
		add_action( 'admin_menu', array( self::class, 'menu' ), 40 );
		add_action( 'admin_enqueue_scripts', array( self::class, 'enqueue' ) );
		WizardPages::init();
		WizardContent::init();
		WizardDesign::init();
	}

	/**
	 * Menu entry.
	 */
	public static function menu(): void {
		add_submenu_page( Menu::SLUG, __( 'Quick Setup', 'docuknow' ), __( 'Quick Setup', 'docuknow' ), 'manage_options', self::SLUG, array( self::class, 'render' ) );
	}

	/**
	 * Step script and preview assets, on this screen only.
	 *
	 * @param string $hook Admin page hook.
	 */
	public static function enqueue( $hook ): void {
		if ( 'docuknow_page_' . self::SLUG !== $hook ) {
			return;
		}
		Assets::enqueue();
		wp_enqueue_style( 'docuknow-admin-templates', DOCUKNOW_URL . 'assets/css/admin-templates.css', array( 'docuknow' ), Assets::ver( 'assets/css/admin-templates.css' ) );
		wp_enqueue_script( 'docuknow-admin-templates', DOCUKNOW_URL . 'assets/js/admin-templates.js', array(), Assets::ver( 'assets/js/admin-templates.js' ), true );
		wp_enqueue_script( 'docuknow-wizard', DOCUKNOW_URL . 'assets/js/wizard.js', array(), Assets::ver( 'assets/js/wizard.js' ), true );
	}

	/**
	 * Back to the wizard with a message.
	 *
	 * @param int                  $step  Step to open.
	 * @param string               $msg   Message key.
	 * @param array<string,string> $extra More query values.
	 */
	public static function back( int $step, string $msg, array $extra = array() ): void {
		wp_safe_redirect( add_query_arg( array_merge( array( 'page' => self::SLUG, 'step' => $step, 'docuknow_msg' => $msg ), $extra ), admin_url( 'admin.php' ) ) );
		exit;
	}

	/**
	 * Opening tag of a step form.
	 *
	 * @param string $action admin-post action.
	 */
	public static function form_open( string $action ): void {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="' . esc_attr( $action ) . '" />';
		wp_nonce_field( $action );
	}

	/**
	 * Messages shown after a save.
	 *
	 * @param string $msg Message key.
	 */
	private static function message( string $msg ): void {
		$messages = array(
			'pages_ok'     => array( 'success', __( 'Your pages are ready.', 'docuknow' ) ),
			'pages_none'   => array( 'warning', __( 'Nothing was selected, so nothing was created.', 'docuknow' ) ),
			'pages_fail'   => array( 'error', __( 'A page could not be created.', 'docuknow' ) ),
			'content_ok'   => array( 'success', __( 'Your content was added.', 'docuknow' ) ),
			'content_none' => array( 'warning', __( 'Enter a title for your first doc.', 'docuknow' ) ),
			'content_fail' => array( 'error', __( 'The content could not be added.', 'docuknow' ) ),
			'design_ok'    => array( 'success', __( 'Design saved.', 'docuknow' ) ),
		);
		if ( isset( $messages[ $msg ] ) ) {
			echo '<div class="notice notice-' . esc_attr( $messages[ $msg ][0] ) . ' inline"><p>' . esc_html( $messages[ $msg ][1] ) . '</p></div>';
		}
	}

	/**
	 * Render the wizard.
	 */
	public static function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to open this page.', 'docuknow' ) );
		}
		$step  = isset( $_GET['step'] ) ? max( 1, min( 5, absint( wp_unslash( $_GET['step'] ) ) ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read only.
		$msg   = isset( $_GET['docuknow_msg'] ) ? sanitize_key( wp_unslash( $_GET['docuknow_msg'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$steps = array(
			1 => __( 'Getting Started', 'docuknow' ),
			2 => __( 'Setup Pages', 'docuknow' ),
			3 => __( 'Create Content', 'docuknow' ),
			4 => __( 'Design', 'docuknow' ),
			5 => __( 'Finalize', 'docuknow' ),
		);
		Ui::open( __( 'Settings', 'docuknow' ) );
		echo '<div class="dkx-settings">' . Ui::nav( 'setup' ) . '<div class="dkx-main dk-admin">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in Ui::nav().
		echo '<div class="dkx-card dkx-wizard" data-dkx-wizard data-step="' . esc_attr( (string) $step ) . '">';
		self::message( $msg );
		echo '<ol class="dkx-steps">';
		foreach ( $steps as $n => $label ) {
			echo '<li class="dkx-steps__item" data-dkx-step-tab="' . esc_attr( (string) $n ) . '"><span class="dkx-steps__n">' . esc_html( (string) $n ) . '</span><span class="dkx-steps__l">' . esc_html( $label ) . '</span></li>';
		}
		echo '</ol>';

		echo '<section class="dkx-step" data-dkx-step="1"><h2>' . esc_html__( 'Welcome to DocuKnow', 'docuknow' ) . '</h2><p>' . esc_html__( 'Four quick steps: create your pages, add your first content, choose a look, and you are live. You can change everything later in Settings.', 'docuknow' ) . '</p></section>';
		echo '<section class="dkx-step" data-dkx-step="2">';
		WizardPages::render();
		echo '</section><section class="dkx-step" data-dkx-step="3">';
		WizardContent::render();
		echo '</section><section class="dkx-step" data-dkx-step="4">';
		WizardDesign::render();
		echo '</section><section class="dkx-step" data-dkx-step="5"><h2>' . esc_html__( 'You are all set', 'docuknow' ) . '</h2>';
		WizardPages::links();
		echo '<div class="dkx-actions">';
		echo Ui::button( __( 'Open Dashboard', 'docuknow' ), admin_url( 'admin.php?page=' . Menu::SLUG ), true, 'arrow-right' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside Ui::button().
		echo Ui::button( __( 'Open Settings', 'docuknow' ), admin_url( 'admin.php?page=' . Menu::THEME ), false, 'cog' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside Ui::button().
		echo '</div></section>';

		echo '<div class="dkx-wizard__nav"><button type="button" class="dk-btn dk-btn--outline" data-dkx-prev>' . esc_html__( 'Back', 'docuknow' ) . '</button><button type="button" class="dk-btn dk-btn--primary" data-dkx-next>' . esc_html__( 'Proceed to Next Step', 'docuknow' ) . '</button></div>';
		echo '</div></div></div>';
		Ui::close();
	}
}
