<?php
/**
 * Floating chat button with a slide-out chat panel. Settings live in the chatbot option under 'float'.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Modules\Chatbot;

use DocuKnow\Core\Admin\Menu;
use DocuKnow\Core\Admin\Ui;
use DocuKnow\Core\Assets;
use DocuKnow\Core\Series;

defined( 'ABSPATH' ) || exit;

final class FloatButton {

	public const SLUG = 'docuknow-chatbot-float';

	/**
	 * Hook registration.
	 */
	public static function init(): void {
		add_action( 'admin_menu', array( self::class, 'menu' ), 32 );
		add_action( 'admin_post_docuknow_chat_float', array( self::class, 'save' ) );
		add_action( 'wp_enqueue_scripts', array( self::class, 'assets' ) );
		// Before the footer scripts print, so the chat's own script still loads.
		add_action( 'wp_footer', array( self::class, 'render' ), 5 );
	}

	/**
	 * Menu entry (hidden from the sidebar like the other Settings tabs).
	 */
	public static function menu(): void {
		add_submenu_page( Menu::SLUG, __( 'Floating chat button', 'docuknow' ), __( 'Floating chat button', 'docuknow' ), 'manage_options', self::SLUG, array( self::class, 'screen' ) );
	}

	/**
	 * Draw the screen.
	 */
	public static function screen(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		Ui::open( __( 'Settings', 'docuknow' ) );
		echo '<div class="dkx-settings">' . Ui::nav( 'chatbotfloat' ) . '<div class="dkx-main dk-admin">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in Ui::nav().
		if ( isset( $_GET['saved'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
			echo '<div class="notice notice-success inline"><p>' . esc_html__( 'Chatbot settings saved.', 'docuknow' ) . '</p></div>';
		}
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="docuknow_chat_float" />';
		wp_nonce_field( 'docuknow_chat_float' );
		self::card();
		echo '</form></div></div>';
		Ui::close();
	}

	/**
	 * Save the form. Only the floating button values change.
	 */
	public static function save(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'docuknow' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'docuknow_chat_float' );
		$option          = get_option( Settings::OPTION, array() );
		$option          = is_array( $option ) ? $option : array();
		$post            = array();
		foreach ( array( 'on', 'bubble', 'bubble_text', 'shape', 'size', 'icon', 'image', 'theme_color', 'color', 'position', 'x', 'y' ) as $field ) {
			if ( isset( $_POST[ 'float_' . $field ] ) ) {
				$post[ 'float_' . $field ] = sanitize_text_field( wp_unslash( $_POST[ 'float_' . $field ] ) );
			}
		}
		$option['float'] = self::sanitize( $post );
		update_option( Settings::OPTION, $option, false );
		wp_safe_redirect( add_query_arg( array( 'page' => self::SLUG, 'saved' => 1 ), admin_url( 'admin.php' ) ) );
		exit;
	}

	/**
	 * Stored values as they are, so other screens can keep them.
	 */
	public static function raw(): array {
		$option = get_option( Settings::OPTION, array() );
		return is_array( $option ) && isset( $option['float'] ) && is_array( $option['float'] ) ? $option['float'] : array();
	}

	/**
	 * Saved values with defaults.
	 *
	 * @return array{on:bool,shape:string,size:int,icon:string,image:int,theme_color:bool,color:string,position:string,x:int,y:int}
	 */
	public static function get(): array {
		$option = get_option( Settings::OPTION, array() );
		$s      = is_array( $option ) && isset( $option['float'] ) && is_array( $option['float'] ) ? $option['float'] : array();
		return array(
			'on'          => ! empty( $s['on'] ),
			'bubble'      => ! empty( $s['bubble'] ),
			'bubble_text' => isset( $s['bubble_text'] ) ? (string) $s['bubble_text'] : __( 'Need help? Ask me!', 'docuknow' ),
			'shape'       => isset( $s['shape'] ) && 'square' === $s['shape'] ? 'square' : 'circle',
			'size'        => isset( $s['size'] ) ? (int) $s['size'] : 56,
			'icon'        => isset( $s['icon'], self::icons()[ $s['icon'] ] ) ? (string) $s['icon'] : 'chat',
			'image'       => isset( $s['image'] ) ? (int) $s['image'] : 0,
			'theme_color' => ! isset( $s['theme_color'] ) || ! empty( $s['theme_color'] ),
			'color'       => ! empty( $s['color'] ) ? (string) $s['color'] : '#7f3f98',
			'position'    => isset( $s['position'], self::positions()[ $s['position'] ] ) ? (string) $s['position'] : 'bottom-right',
			'x'           => isset( $s['x'] ) ? (int) $s['x'] : 24,
			'y'           => isset( $s['y'] ) ? (int) $s['y'] : 24,
		);
	}

	/**
	 * Clean the posted form values. The caller has checked the nonce and the capability.
	 *
	 * @param array $post Unslashed $_POST.
	 */
	public static function sanitize( array $post ): array {
		$image    = isset( $post['float_image'] ) ? absint( $post['float_image'] ) : 0;
		$icon     = isset( $post['float_icon'] ) ? sanitize_key( $post['float_icon'] ) : '';
		$position = isset( $post['float_position'] ) ? sanitize_key( $post['float_position'] ) : '';
		return array(
			'on'          => empty( $post['float_on'] ) ? 0 : 1,
			'bubble'      => empty( $post['float_bubble'] ) ? 0 : 1,
			'bubble_text' => self::short( sanitize_text_field( isset( $post['float_bubble_text'] ) ? (string) $post['float_bubble_text'] : '' ) ),
			'shape'       => isset( $post['float_shape'] ) && 'square' === $post['float_shape'] ? 'square' : 'circle',
			'size'        => min( 80, max( 40, absint( $post['float_size'] ?? 56 ) ) ),
			'icon'        => isset( self::icons()[ $icon ] ) ? $icon : 'chat',
			'image'       => $image && wp_attachment_is_image( $image ) ? $image : 0,
			'theme_color' => empty( $post['float_theme_color'] ) ? 0 : 1,
			'color'       => (string) sanitize_hex_color( isset( $post['float_color'] ) ? (string) $post['float_color'] : '' ),
			'position'    => isset( self::positions()[ $position ] ) ? $position : 'bottom-right',
			'x'           => min( 300, absint( $post['float_x'] ?? 24 ) ),
			'y'           => min( 300, absint( $post['float_y'] ?? 24 ) ),
		);
	}

	/**
	 * Bubble text, at most 60 characters.
	 *
	 * @param string $text Clean text.
	 */
	private static function short( string $text ): string {
		return function_exists( 'mb_substr' ) ? mb_substr( $text, 0, 60 ) : substr( $text, 0, 60 );
	}

	/**
	 * Built-in icons: key => SVG paths.
	 */
	private static function icons(): array {
		return array(
			'chat'     => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
			'bubble'   => '<path d="M21 11.5a8.4 8.4 0 0 1-9 8.4 8.9 8.9 0 0 1-3.8-.9L3 21l2-5a8.3 8.3 0 0 1-1-4.5 8.4 8.4 0 0 1 8.5-8.4A8.4 8.4 0 0 1 21 11.5z"/>',
			'question' => '<circle cx="12" cy="12" r="9"/><path d="M9.1 9a3 3 0 0 1 5.8 1c0 2-3 3-3 3M12 17h.01"/>',
			'headset'  => '<path d="M3 17v-5a9 9 0 0 1 18 0v5"/><path d="M21 18a2 2 0 0 1-2 2h-1v-6h3zM3 18a2 2 0 0 0 2 2h1v-6H3z"/>',
			'bot'      => '<rect x="4" y="8" width="16" height="12" rx="3"/><path d="M12 4v4M2 14h2M20 14h2M9 13v2M15 13v2"/>',
			'sparkle'  => '<path d="M12 3l1.9 5.1L19 10l-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9zM19 16v4M17 18h4"/>',
		);
	}

	/**
	 * Screen positions: key => label.
	 */
	private static function positions(): array {
		return array(
			'bottom-right' => __( 'Bottom right', 'docuknow' ),
			'bottom-left'  => __( 'Bottom left', 'docuknow' ),
			'middle-right' => __( 'Middle right', 'docuknow' ),
			'middle-left'  => __( 'Middle left', 'docuknow' ),
			'top-right'    => __( 'Top right', 'docuknow' ),
			'top-left'     => __( 'Top left', 'docuknow' ),
		);
	}

	/**
	 * SVG for one built-in icon (static markup from this class).
	 *
	 * @param string $key Icon key.
	 */
	private static function svg( string $key ): string {
		return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . self::icons()[ $key ] . '</svg>';
	}

	/**
	 * The settings card, printed inside the chatbot settings form.
	 */
	public static function card(): void {
		$s   = self::get();
		$url = $s['image'] ? (string) wp_get_attachment_image_url( $s['image'], 'thumbnail' ) : '';
		echo '<section class="dkx-card dkx-card--sec' . ( $s['on'] ? ' is-open' : '' ) . '" data-dkfa><h2>' . esc_html__( 'Floating chat button', 'docuknow' ) . '</h2><p class="description">' . esc_html__( 'A button on every page of your site that slides out the chat. No shortcode needed. It opens the AI chatbot when that is on, otherwise the basic chatbot.', 'docuknow' ) . '</p>';
		echo Ui::switch_row( 'float_on', $s['on'], __( 'Show the floating chat button', 'docuknow' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in switch_row().
		// The rest of the card slides open while the switch above is on.
		echo '<div class="dkfa-more"><div class="dkfa-more__in"><div class="dkfa-cols"><div class="dkfa-fields">';

		self::row_open( __( 'Shape', 'docuknow' ) );
		echo '<div class="dkfa-tiles" role="radiogroup" aria-label="' . esc_attr__( 'Shape', 'docuknow' ) . '">';
		foreach ( array( 'circle' => __( 'Circle', 'docuknow' ), 'square' => __( 'Rounded square', 'docuknow' ) ) as $key => $label ) {
			echo '<label class="dkfa-tile dkfa-tile--text"><input type="radio" name="float_shape" value="' . esc_attr( $key ) . '"' . checked( $s['shape'], $key, false ) . ' /><span><i class="dkfa-mark dkfa-mark--' . esc_attr( $key ) . '" aria-hidden="true"></i>' . esc_html( $label ) . '</span></label>';
		}
		echo '</div></div>';

		self::row_open( __( 'Size', 'docuknow' ), 'dkfa-size' );
		echo '<div class="dkfa-inline"><input type="range" id="dkfa-size" name="float_size" min="40" max="80" step="2" value="' . (int) $s['size'] . '" /><output class="dkfa-out" data-dkfa-size-out>' . (int) $s['size'] . 'px</output></div></div>';

		self::row_open( __( 'Icon', 'docuknow' ) );
		echo '<div class="dkfa-tiles" role="radiogroup" aria-label="' . esc_attr__( 'Icon', 'docuknow' ) . '">';
		foreach ( array_keys( self::icons() ) as $key ) {
			echo '<label class="dkfa-tile dkfa-tile--icon"><input type="radio" name="float_icon" value="' . esc_attr( $key ) . '"' . checked( $s['icon'], $key, false ) . ' /><span>' . self::svg( $key ) . '</span><span class="screen-reader-text">' . esc_html( $key ) . '</span></label>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG.
		}
		echo '</div></div>';

		self::row_open( __( 'Own image', 'docuknow' ) );
		echo '<div class="dkfa-inline"><img class="dkfa-thumb" src="' . esc_url( $url ) . '" alt="" data-dkfa-preview' . ( $url ? '' : ' hidden' ) . ' /><input type="hidden" name="float_image" value="' . (int) $s['image'] . '" data-dkfa-id /><button type="button" class="dk-btn dk-btn--outline" data-dkfa-pick data-title="' . esc_attr__( 'Choose an icon image', 'docuknow' ) . '">' . esc_html__( 'Upload image', 'docuknow' ) . '</button><button type="button" class="dk-btn dk-btn--outline" data-dkfa-remove' . ( $url ? '' : ' hidden' ) . '>' . esc_html__( 'Remove', 'docuknow' ) . '</button></div></div>';

		self::row_open( __( 'Button color', 'docuknow' ), 'dkfa-hex' );
		echo '<div class="dkfa-inline"><input type="color" name="float_color" value="' . esc_attr( $s['color'] ) . '" aria-label="' . esc_attr__( 'Pick a button color', 'docuknow' ) . '" /><input type="text" id="dkfa-hex" class="dkfa-hex" value="' . esc_attr( $s['color'] ) . '" maxlength="7" spellcheck="false" autocomplete="off" data-dkfa-hex /></div>';
		echo Ui::switch_row( 'float_theme_color', $s['theme_color'], __( 'Use the theme color instead', 'docuknow' ) ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in switch_row().

		self::row_open( __( 'Position on screen', 'docuknow' ), 'dkfa-position' );
		echo '<select id="dkfa-position" name="float_position">';
		foreach ( self::positions() as $key => $label ) {
			echo '<option value="' . esc_attr( $key ) . '"' . selected( $s['position'], $key, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select></div>';

		self::row_open( __( 'Margin (px)', 'docuknow' ) );
		echo '<div class="dkfa-inline dkfa-margins"><label>' . esc_html__( 'Side', 'docuknow' ) . '<input type="number" name="float_x" min="0" max="300" value="' . (int) $s['x'] . '" /></label><label>' . esc_html__( 'Top or bottom', 'docuknow' ) . '<input type="number" name="float_y" min="0" max="300" value="' . (int) $s['y'] . '" /></label></div><p class="description">' . esc_html__( 'Top or bottom is not used for the middle positions.', 'docuknow' ) . '</p></div>';

		self::row_open( __( 'Speech bubble', 'docuknow' ), 'dkfa-bubble-text' );
		echo '<input type="text" id="dkfa-bubble-text" name="float_bubble_text" maxlength="60" value="' . esc_attr( $s['bubble_text'] ) . '" />';
		echo Ui::switch_row( 'float_bubble', $s['bubble'], __( 'Show the bubble beside the button', 'docuknow' ), __( 'It fades in and out every 3 seconds.', 'docuknow' ) ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in switch_row().

		echo '</div><div class="dkfa-preview"><span class="dkfa-label">' . esc_html__( 'Preview', 'docuknow' ) . '</span><div class="dk dkfa-screen' . esc_attr( Series::root_class( 'docs' ) ) . '" data-dk-module="docs" data-dk-scheme="auto" aria-hidden="true"><span class="dkfa-button" data-dkfa-button></span><span class="dkfa-tip" data-dkfa-tip hidden><span></span></span></div></div></div></div></div>';
		echo Settings::save_button() . '</section>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in save_button().
	}

	/**
	 * Start one labelled settings row (the caller closes the div).
	 *
	 * @param string $label Row label.
	 * @param string $for   Id of the control the label belongs to.
	 */
	private static function row_open( string $label, string $for = '' ): void {
		$tag = $for ? '<label class="dkfa-label" for="' . esc_attr( $for ) . '">' . esc_html( $label ) . '</label>' : '<span class="dkfa-label">' . esc_html( $label ) . '</span>';
		echo '<div class="dkfa-row">' . $tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
	}

	/**
	 * Front-end style and script.
	 */
	public static function assets(): void {
		if ( ! self::get()['on'] ) {
			return;
		}
		Assets::enqueue();
		wp_enqueue_style( 'docuknow-chat-float', DOCUKNOW_URL . 'assets/css/chat-float.css', array( 'docuknow' ), Assets::ver( 'assets/css/chat-float.css' ) );
		wp_enqueue_script( 'docuknow-chat-float', DOCUKNOW_URL . 'assets/js/chat-float.js', array(), Assets::ver( 'assets/js/chat-float.js' ), true );
	}

	/**
	 * The button and the panel, in the footer.
	 */
	public static function render(): void {
		$s = self::get();
		if ( ! $s['on'] ) {
			return;
		}
		$chat = shortcode_exists( 'docuknow_chat' ) ? do_shortcode( '[docuknow_chat]' ) : '';
		if ( '' === trim( $chat ) ) {
			$chat = Bot::shortcode();
		}
		if ( '' === $chat ) {
			return; // Both chatbots are off: no button that opens nothing.
		}
		$image = $s['image'] ? (string) wp_get_attachment_image_url( $s['image'], 'thumbnail' ) : '';
		$style = '--dkfc-x:' . $s['x'] . 'px;--dkfc-y:' . $s['y'] . 'px;--dkfc-size:' . $s['size'] . 'px;';
		if ( ! $s['theme_color'] && $s['color'] ) {
			$style .= '--dkfc-bg:' . $s['color'] . ';--dkfc-fg:' . self::contrast( $s['color'] ) . ';';
		}
		$side = false !== strpos( $s['position'], 'left' ) ? 'left' : 'right';
		echo '<div class="dk dkfc dkfc--' . esc_attr( $s['shape'] ) . ' dkfc--' . esc_attr( $s['position'] ) . ' dkfc--side-' . esc_attr( $side ) . esc_attr( Series::root_class( 'docs' ) ) . '" data-dk-module="docs" data-dk-scheme="auto" data-dkfc style="' . esc_attr( $style ) . '">';
		echo '<button type="button" class="dkfc__button" data-dkfc-open aria-expanded="false" aria-controls="dkfc-panel" aria-label="' . esc_attr__( 'Open chat', 'docuknow' ) . '">' . ( $image ? '<img src="' . esc_url( $image ) . '" alt="" />' : self::svg( $s['icon'] ) ) . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG.
		if ( $s['bubble'] && '' !== $s['bubble_text'] ) {
			// A shortcut for the mouse; keyboard and screen reader users have the chat button.
			echo '<div class="dkfc__tip"><button type="button" class="dkfc__bubble" data-dkfc-bubble tabindex="-1" aria-hidden="true">' . esc_html( $s['bubble_text'] ) . '</button></div>';
		}
		echo '<div class="dkfc__panel" id="dkfc-panel" role="dialog" aria-label="' . esc_attr__( 'Chat', 'docuknow' ) . '"><div class="dkfc__head"><strong>' . esc_html__( 'Chat', 'docuknow' ) . '</strong><button type="button" class="dkfc__close" data-dkfc-close aria-label="' . esc_attr__( 'Close chat', 'docuknow' ) . '">&#10005;</button></div><div class="dkfc__body">' . $chat . '</div></div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- chat markup is escaped where it is built.
	}

	/**
	 * White or near-black, whichever reads better on the color.
	 *
	 * @param string $hex Color like #abc or #aabbcc.
	 */
	private static function contrast( string $hex ): string {
		$h = ltrim( $hex, '#' );
		if ( 3 === strlen( $h ) ) {
			$h = $h[0] . $h[0] . $h[1] . $h[1] . $h[2] . $h[2];
		}
		$light = 0.299 * hexdec( substr( $h, 0, 2 ) ) + 0.587 * hexdec( substr( $h, 2, 2 ) ) + 0.114 * hexdec( substr( $h, 4, 2 ) );
		return $light > 160 ? '#111111' : '#ffffff';
	}
}
