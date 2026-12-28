<?php
/**
 * Settings > Chatbot.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Modules\Chatbot;

use DocuKnow\Core\Admin\Menu;
use DocuKnow\Core\Admin\Ui;
use DocuKnow\Core\Assets;

defined( 'ABSPATH' ) || exit;

final class Settings {

	public const SLUG   = 'docuknow-chatbot';
	public const OPTION = 'docuknow_chatbot';
	/** Add-ons print their chatbot settings (each with its own form) on this action. */
	public const HOOK   = 'docuknow_chatbot_settings';

	/**
	 * Hook registration.
	 */
	public static function init(): void {
		add_action( 'admin_menu', array( self::class, 'menu' ), 31 );
		add_action( 'admin_enqueue_scripts', array( self::class, 'enqueue' ) );
		add_action( 'admin_post_docuknow_chatbot', array( self::class, 'save' ) );
		FloatButton::init();
	}

	/**
	 * Settings with defaults.
	 *
	 * @return array{on:bool,questions:string[],sources:array<string,bool>}
	 */
	public static function get(): array {
		$s = get_option( self::OPTION, array() );
		$s = is_array( $s ) ? $s : array();
		$sources = array();
		foreach ( Sources::KEYS as $key ) {
			$sources[ $key ] = ! isset( $s['sources'][ $key ] ) || ! empty( $s['sources'][ $key ] );
		}
		return array(
			'sources'   => $sources,
			'on'        => ! isset( $s['on'] ) || ! empty( $s['on'] ),
			'questions' => isset( $s['questions'] ) && is_array( $s['questions'] ) ? $s['questions'] : self::default_questions( $sources ),
		);
	}

	/**
	 * Quick questions shown until the owner saves their own list. A question appears only when it can be answered.
	 *
	 * @param array<string,bool> $sources What the chatbot searches.
	 * @return string[]
	 */
	private static function default_questions( array $sources ): array {
		$defaults = array(
			'pricing'   => array( 'docuknow_plan', __( 'What are your prices?', 'docuknow' ) ),
			'changelog' => array( 'docuknow_release', __( "What's new?", 'docuknow' ) ),
		);
		$out      = array();
		foreach ( $defaults as $source => $row ) {
			if ( $sources[ $source ] && post_type_exists( $row[0] ) && ! empty( wp_count_posts( $row[0] )->publish ) ) {
				$out[] = $row[1];
			}
		}
		return $out;
	}

	/**
	 * Menu entry (hidden from the sidebar like the other Settings tabs).
	 */
	public static function menu(): void {
		add_submenu_page( Menu::SLUG, __( 'Chatbot', 'docuknow' ), __( 'Chatbot', 'docuknow' ), 'manage_options', self::SLUG, array( self::class, 'render' ) );
	}

	/**
	 * Stylesheet shared with the other settings tabs.
	 *
	 * @param string $hook Admin page hook.
	 */
	public static function enqueue( $hook ): void {
		if ( false !== strpos( (string) $hook, self::SLUG ) ) {
			wp_enqueue_media();
			wp_enqueue_script( 'docuknow-chat-float-admin', DOCUKNOW_URL . 'assets/js/chat-float-admin.js', array(), Assets::ver( 'assets/js/chat-float-admin.js' ), true );
			wp_enqueue_style( 'docuknow-features', DOCUKNOW_URL . 'assets/css/features.css', array( 'docuknow-admin-ui' ), Assets::ver( 'assets/css/features.css' ) );
		}
	}

	/**
	 * Save the form.
	 */
	public static function save(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'docuknow' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'docuknow_chatbot' );
		$lines     = isset( $_POST['questions'] ) ? explode( "\n", sanitize_textarea_field( wp_unslash( $_POST['questions'] ) ) ) : array();
		$questions = array();
		foreach ( $lines as $line ) {
			$line = trim( $line );
			if ( '' !== $line ) {
				$questions[] = function_exists( 'mb_substr' ) ? mb_substr( $line, 0, 120 ) : substr( $line, 0, 120 );
			}
		}
		$sources = array();
		foreach ( Sources::KEYS as $key ) {
			$sources[ $key ] = empty( $_POST[ 'src_' . $key ] ) ? 0 : 1;
		}
		update_option(
			self::OPTION,
			array(
				'on'        => empty( $_POST['on'] ) ? 0 : 1,
				'questions' => array_slice( $questions, 0, 8 ),
				'sources'   => $sources,
				'float'     => FloatButton::raw(), // Saved on its own screen.
			),
			false
		);
		wp_safe_redirect( add_query_arg( array( 'page' => self::SLUG, 'saved' => 1 ), admin_url( 'admin.php' ) ) );
		exit;
	}

	/**
	 * Save button for each box of the form (all of them save the whole form).
	 */
	public static function save_button(): string {
		return '<p class="dkfa-save"><button type="submit" class="dk-btn dk-btn--primary">' . esc_html__( 'Save', 'docuknow' ) . '</button></p>';
	}

	/**
	 * Switches for what the chatbot searches.
	 *
	 * @param array<string,bool> $on Saved choices.
	 */
	private static function sources_card( array $on ): void {
		$rows = array(
			'docs'      => array( __( 'Documentations', 'docuknow' ), __( 'All knowledge bases. Internal docs stay out.', 'docuknow' ) ),
			'faqs'      => array( __( 'FAQs', 'docuknow' ), '' ),
			'glossary'  => array( __( 'Glossary', 'docuknow' ), '' ),
			'changelog' => array( __( 'Changelog', 'docuknow' ), '' ),
			'pricing'   => array( __( 'Price tables', 'docuknow' ), __( 'Visitors can see the price of every published plan.', 'docuknow' ) ),
		);
		echo '<section class="dkx-card dkx-card--sec"><h2>' . esc_html__( 'What the chatbot searches', 'docuknow' ) . '</h2><p class="description">' . esc_html__( 'Only published content without a password is used.', 'docuknow' ) . '</p>';
		foreach ( $rows as $key => $row ) {
			echo Ui::switch_row( 'src_' . $key, $on[ $key ], $row[0], $row[1] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in switch_row().
		}
		echo self::save_button() . '</section>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static markup.
	}

	/**
	 * Draw the screen.
	 */
	public static function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$s = self::get();
		Ui::open( __( 'Settings', 'docuknow' ) );
		echo '<div class="dkx-settings">' . Ui::nav( 'chatbotset' ) . '<div class="dkx-main dk-admin">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in Ui::nav().
		if ( isset( $_GET['saved'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
			echo '<div class="notice notice-success inline"><p>' . esc_html__( 'Chatbot settings saved.', 'docuknow' ) . '</p></div>';
		}
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="docuknow_chatbot" />';
		wp_nonce_field( 'docuknow_chatbot' );
		echo '<section class="dkx-card dkx-card--sec"><h2>' . esc_html__( 'Basic chatbot (no AI)', 'docuknow' ) . '</h2><p class="description">' . esc_html__( 'Answers visitor questions from your published content. No AI, no API key. Add it to a page with this shortcode:', 'docuknow' ) . ' <code>[docuknow_chatbot]</code></p>';
		echo Ui::switch_row( 'on', $s['on'], __( 'Turn the chatbot on', 'docuknow' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in switch_row().
		echo self::save_button() . '</section>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in save_button().
		self::sources_card( $s['sources'] );
		echo '<section class="dkx-card dkx-card--sec"><h2>' . esc_html__( 'Quick questions', 'docuknow' ) . '</h2><p class="description">' . esc_html__( 'Shown as buttons above the question box. One per line, up to 8.', 'docuknow' ) . '</p>';
		echo '<label class="screen-reader-text" for="dkcb-questions">' . esc_html__( 'Quick questions', 'docuknow' ) . '</label><textarea id="dkcb-questions" name="questions" rows="6" style="width:100%">' . esc_textarea( implode( "\n", $s['questions'] ) ) . '</textarea>' . self::save_button() . '</section>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- save_button() escapes its own output.
		echo '</form>';
		do_action( 'docuknow_chatbot_settings' );
		echo '</div></div>';
		Ui::close();
	}
}
