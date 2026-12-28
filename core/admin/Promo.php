<?php
/**
 * DocuKnow Pro promotion, driven by core/promo.json: a top bar on DocuKnow screens, image banners on the Dashboard,
 * a menu link and a Plugins screen link. Hidden once Pro is licensed. Loads nothing from other sites.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Core\Admin;

use DocuKnow\Core\Assets;
use DocuKnow\Core\Icons;
use DocuKnow\Core\License;

defined( 'ABSPATH' ) || exit;

final class Promo {

	private const ACTION = 'docuknow_promo_close';
	private const META   = 'docuknow_promo_closed_';

	/**
	 * Parsed promo.json.
	 *
	 * @var array<string,mixed>|null
	 */
	private static $config = null;

	/**
	 * Hook registration.
	 */
	public static function init(): void {
		if ( ! is_admin() ) {
			return;
		}
		add_action( 'admin_menu', array( self::class, 'menu' ), 9999 );
		add_action( 'all_admin_notices', array( self::class, 'list_bar' ) );
		add_action( 'admin_enqueue_scripts', array( self::class, 'enqueue' ) );
		add_action( 'wp_ajax_' . self::ACTION, array( self::class, 'close' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( DOCUKNOW_FILE ), array( self::class, 'plugin_link' ) );
	}

	/**
	 * Settings from promo.json, filterable with 'docuknow_promo_config'.
	 *
	 * @return array<string,mixed>
	 */
	private static function config(): array {
		if ( null === self::$config ) {
			$file         = DOCUKNOW_DIR . 'core/promo.json';
			$json         = is_readable( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local plugin file.
			self::$config = (array) apply_filters( 'docuknow_promo_config', is_array( $json ) ? $json : array() );
		}
		return self::$config;
	}

	/**
	 * One placement, or null when it must not show.
	 *
	 * @param string $name header_text, banner, menu_item or plugin_link.
	 * @return array<string,mixed>|null
	 */
	private static function slot( string $name ): ?array {
		$config = self::config();
		$slot   = isset( $config[ $name ] ) && is_array( $config[ $name ] ) ? $config[ $name ] : array();
		if ( License::is_pro() || empty( $config['enabled'] ) || empty( $slot['enabled'] ) ) {
			return null;
		}
		$slot['url'] = (string) apply_filters( 'docuknow_upgrade_url', (string) ( $config['url'] ?? '' ) );
		return '' !== $slot['url'] ? $slot : null;
	}

	/**
	 * Whether the current user closed a placement recently.
	 *
	 * @param string $name Placement.
	 */
	private static function closed( string $name ): bool {
		$config = self::config();
		$days   = max( 1, (int) ( $config['reshow_days'] ?? 14 ) );
		$when   = (int) get_user_meta( get_current_user_id(), self::META . $name, true );
		return $when && ( time() - $when ) < $days * DAY_IN_SECONDS;
	}

	/**
	 * Close button.
	 *
	 * @param string $name Placement.
	 */
	private static function close_button( string $name ): string {
		return '<button type="button" class="dkp-x" data-dkp-close="' . esc_attr( $name ) . '" aria-label="' . esc_attr__( 'Close', 'docuknow' ) . '">' . Icons::get( 'x' ) . '</button>';
	}

	/**
	 * Call-to-action link.
	 *
	 * @param array<string,mixed> $slot Placement.
	 */
	private static function cta( array $slot ): string {
		return '<a class="dk-btn dk-btn--primary dkp-cta" href="' . esc_url( $slot['url'] ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( (string) ( $slot['cta'] ?? '' ) ) . '</a>';
	}

	/**
	 * Slim bar under the header of DocuKnow screens. The Dashboard shows the banner instead.
	 */
	public static function bar(): void {
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read only.
		$slot = self::slot( 'header_text' );
		if ( Menu::SLUG === $page || ! $slot || ! current_user_can( 'manage_options' ) || self::closed( 'header_text' ) ) {
			return;
		}
		echo '<div class="dkp dkp--bar" data-dkp><span class="dkp__text">' . esc_html( (string) ( $slot['text'] ?? '' ) ) . '</span>' . self::cta( $slot ) . self::close_button( 'header_text' ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in cta() and close_button().
	}

	/**
	 * Whether this is a standard WordPress list screen of DocuKnow content.
	 */
	private static function is_list_screen(): bool {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		return $screen && in_array( $screen->base, array( 'edit', 'edit-tags' ), true ) && 0 === strpos( (string) $screen->post_type, 'docuknow_' );
	}

	/**
	 * The same bar on those list screens. Not a "notice": DocuKnow turns those into toasts. promo.js moves it under the title.
	 */
	public static function list_bar(): void {
		$slot = self::is_list_screen() ? self::slot( 'header_text' ) : null;
		if ( ! $slot || ! current_user_can( 'manage_options' ) || self::closed( 'header_text' ) ) {
			return;
		}
		echo '<div class="dkp-list" data-dkp><p><strong>' . esc_html( (string) ( $slot['text'] ?? '' ) ) . '</strong> <a class="button button-primary dkp-list__cta" href="' . esc_url( $slot['url'] ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( (string) ( $slot['cta'] ?? '' ) ) . '</a></p>' . self::close_button( 'header_text' ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- close_button() escapes its own output.
	}

	/**
	 * Wide image slider at the top of the Dashboard.
	 */
	public static function banner(): void {
		self::slider( 'banner', 'dkp--wide' );
	}

	/**
	 * Image slides from promo.json. Images are files inside the plugin.
	 *
	 * @param string $name  Placement.
	 * @param string $class Extra class.
	 */
	private static function slider( string $name, string $class ): void {
		$slot = self::slot( $name );
		if ( ! $slot || ! current_user_can( 'manage_options' ) || self::closed( $name ) ) {
			return;
		}
		$slides = array();
		foreach ( (array) ( $slot['slides'] ?? array() ) as $slide ) {
			$file = isset( $slide['image'] ) ? basename( (string) $slide['image'] ) : '';
			if ( '' !== $file && is_readable( DOCUKNOW_DIR . 'assets/images/promo/' . $file ) ) {
				$slides[] = array( DOCUKNOW_URL . 'assets/images/promo/' . $file, (string) ( $slide['alt'] ?? '' ) );
			}
		}
		if ( ! $slides ) {
			return;
		}
		$interval = max( 2000, (int) ( $slot['interval'] ?? 5000 ) );
		echo '<div class="dkp dkp-slider ' . esc_attr( $class ) . '" data-dkp data-dkp-interval="' . (int) $interval . '">';
		foreach ( $slides as $i => $slide ) {
			echo '<a class="dkp-slide' . ( 0 === $i ? ' is-on' : '' ) . '" href="' . esc_url( $slot['url'] ) . '" target="_blank" rel="noopener noreferrer"><img src="' . esc_url( $slide[0] ) . '" alt="' . esc_attr( $slide[1] ) . '" /></a>';
		}
		echo '<div class="dkp-dots">';
		foreach ( array_keys( $slides ) as $i ) {
			/* translators: %d: slide number. */
			echo '<button type="button" class="dkp-dot' . ( 0 === $i ? ' is-on' : '' ) . '" data-dkp-go="' . (int) $i . '" aria-label="' . esc_attr( sprintf( __( 'Show slide %d', 'docuknow' ), $i + 1 ) ) . '"></button>';
		}
		echo '</div>' . self::close_button( $name ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- close_button() escapes its own output.
	}

	/**
	 * Link at the end of the DocuKnow menu.
	 */
	public static function menu(): void {
		global $submenu;
		$slot = self::slot( 'menu_item' );
		if ( ! $slot || empty( $submenu[ Menu::SLUG ] ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$label = esc_html( (string) ( $slot['text'] ?? '' ) );
		// WordPress prints a URL used as the menu slug as it is, so it is escaped here.
		$submenu[ Menu::SLUG ][] = array( $label, 'manage_options', esc_url( $slot['url'] ), $label, 'dkp-menu' ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- appending one menu link.
	}

	/**
	 * Link on the Plugins screen.
	 *
	 * @param mixed $links Row links.
	 */
	public static function plugin_link( $links ): array {
		$links = (array) $links;
		$slot  = self::slot( 'plugin_link' );
		if ( $slot ) {
			$links['docuknow_pro'] = '<a href="' . esc_url( $slot['url'] ) . '" target="_blank" rel="noopener noreferrer" style="font-weight:600;color:#c2410c">' . esc_html( (string) ( $slot['text'] ?? '' ) ) . '</a>';
		}
		return $links;
	}

	/**
	 * Menu colour on every admin screen; bar and banner assets on DocuKnow screens.
	 *
	 * @param string $hook Admin page hook.
	 */
	public static function enqueue( $hook ): void {
		if ( self::slot( 'menu_item' ) ) {
			wp_register_style( 'docuknow-promo-menu', false, array(), DOCUKNOW_VERSION );
			wp_enqueue_style( 'docuknow-promo-menu' );
			wp_add_inline_style( 'docuknow-promo-menu', '#adminmenu .wp-submenu li.dkp-menu a,#adminmenu .wp-submenu li.dkp-menu a:hover,#adminmenu .wp-submenu li.dkp-menu a:focus{background:#c2410c;color:#fff;font-weight:600}' );
		}
		if ( ( false === strpos( (string) $hook, 'docuknow' ) && ! self::is_list_screen() ) || License::is_pro() ) {
			return;
		}
		wp_enqueue_style( 'docuknow-promo', DOCUKNOW_URL . 'assets/css/promo.css', array(), Assets::ver( 'assets/css/promo.css' ) );
		wp_enqueue_script( 'docuknow-promo', DOCUKNOW_URL . 'assets/js/promo.js', array(), Assets::ver( 'assets/js/promo.js' ), true );
		wp_localize_script(
			'docuknow-promo',
			'dkPromo',
			array(
				'ajax'   => admin_url( 'admin-ajax.php' ),
				'action' => self::ACTION,
				'nonce'  => wp_create_nonce( self::ACTION ),
			)
		);
	}

	/**
	 * AJAX: remember that the current user closed the bar or the banner.
	 */
	public static function close(): void {
		check_ajax_referer( self::ACTION, 'nonce' );
		$name = isset( $_POST['slot'] ) ? sanitize_key( wp_unslash( $_POST['slot'] ) ) : '';
		if ( ! current_user_can( 'manage_options' ) || ! in_array( $name, array( 'header_text', 'banner' ), true ) ) {
			wp_send_json_error( null, 403 );
		}
		update_user_meta( get_current_user_id(), self::META . $name, time() );
		wp_send_json_success();
	}
}
