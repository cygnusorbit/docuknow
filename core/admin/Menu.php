<?php
/**
 * Admin menu: top-level DocuKnow, first item is the Theme page. Docs and other content types attach to it.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Core\Admin;

defined( 'ABSPATH' ) || exit;

final class Menu {

	public const SLUG  = 'docuknow';
	public const THEME = 'docuknow-theme';

	/**
	 * Hook registration (admin only).
	 */
	public static function init(): void {
		if ( ! is_admin() ) {
			return;
		}
		add_action( 'admin_menu', array( self::class, 'register' ), 5 );
		ToolsPage::init();
		Wizard::init();
		ClassicBridge::init();
		add_action( 'admin_head', array( self::class, 'hide_utility_items' ) );
		add_filter( 'submenu_file', array( self::class, 'highlight_settings' ) );
		add_action( 'admin_enqueue_scripts', array( ThemePage::class, 'enqueue' ) );
		add_action( 'admin_enqueue_scripts', array( Ui::class, 'enqueue' ) );
		add_action( 'admin_enqueue_scripts', array( self::class, 'flyout' ) );
		add_filter( 'admin_body_class', array( Ui::class, 'body_class' ) );
		add_action( 'wp_ajax_docuknow_scheme', array( Ui::class, 'save_scheme' ) );
		add_action( 'update_option_' . \DocuKnow\Core\Settings::OPTION, array( Ui::class, 'scheme_setting_changed' ), 10, 2 );
	}

	/**
	 * The menu shows on every admin screen, so the small flyout files load on all of them.
	 */
	public static function flyout(): void {
		wp_enqueue_style( 'docuknow-admin-flyout', DOCUKNOW_URL . 'assets/css/admin-flyout.css', array(), \DocuKnow\Core\Assets::ver( 'assets/css/admin-flyout.css' ) );
		wp_enqueue_script( 'docuknow-admin-flyout', DOCUKNOW_URL . 'assets/js/admin-flyout.js', array(), \DocuKnow\Core\Assets::ver( 'assets/js/admin-flyout.js' ), true );
	}

	/**
	 * Screens that live as tabs inside Settings.
	 *
	 * @return string[]
	 */
	public static function tab_slugs(): array {
		$slugs = array( 'docuknow-stale', ToolsPage::SLUG, Wizard::SLUG, 'docuknow-pro', FeaturesPage::SLUG, FeaturesPage::AI_SLUG, FeaturesPage::DOC_SLUG, McpPage::SLUG, TextPage::SLUG, \DocuKnow\Modules\Chatbot\Settings::SLUG, \DocuKnow\Modules\Chatbot\FloatButton::SLUG );
		// P268: these screens are Settings tabs too, for people who can open Settings.
		if ( current_user_can( \DocuKnow\Core\Caps::get( 'settings' ) ) ) {
			$slugs = array_merge( $slugs, array( TemplatesPage::SLUG, 'docuknow-insights', 'docuknow-analytics', 'docuknow-pro-integrations' ) );
		}
		// @dk-settings-tabs: add-ons add their own Settings tab pages here.
		return array_values( array_unique( array_merge( $slugs, (array) apply_filters( 'docuknow_settings_tab_slugs', array() ) ) ) );
	}

	/**
	 * Take the Settings tab screens out of the sidebar. Runs after WordPress has checked access, so the URLs keep working.
	 */
	public static function hide_utility_items(): void {
		foreach ( self::tab_slugs() as $slug ) {
			remove_submenu_page( self::SLUG, $slug );
		}
	}

	/**
	 * Keep Settings lit in the sidebar while one of its tabs is open.
	 *
	 * @param string|null $file Current submenu file.
	 */
	public static function highlight_settings( $file ) {
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read only.
		return in_array( $page, self::tab_slugs(), true ) ? self::THEME : $file;
	}

	/**
	 * Menu icon: the bundled SVG as a data URI, or a dashicon if the file is missing.
	 *
	 * @return string
	 */
	private static function icon(): string {
		$file = DOCUKNOW_DIR . 'assets/images/menu-icon.svg';
		if ( ! is_readable( $file ) ) {
			return 'dashicons-book-alt';
		}
		$svg = file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local plugin file.
		return $svg ? 'data:image/svg+xml;base64,' . base64_encode( $svg ) : 'dashicons-book-alt'; // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- inline menu icon.
	}

	/**
	 * Add the menu entries.
	 */
	public static function register(): void {
		add_menu_page(
			__( 'DocuKnow', 'docuknow' ),
			__( 'DocuKnow', 'docuknow' ),
			'manage_options',
			self::SLUG,
			array( Dashboard::class, 'render' ),
			self::icon(), // @dk-brand-assets
			58
		);
		add_submenu_page(
			self::SLUG,
			__( 'Dashboard', 'docuknow' ),
			__( 'Dashboard', 'docuknow' ),
			'edit_posts',
			self::SLUG,
			array( Dashboard::class, 'render' )
		);
		add_submenu_page(
			self::SLUG,
			__( 'Settings', 'docuknow' ),
			__( 'Settings', 'docuknow' ),
			\DocuKnow\Core\Caps::get( 'settings' ),
			self::THEME,
			array( ThemePage::class, 'render' )
		);
	}
}
