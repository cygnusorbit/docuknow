<?php
// @dk-brand-assets: header logo is assets/images/logo.png
/**
 * Admin UI kit: small helpers that print the shared DocuKnow admin look (cards, stat cards, tags, switches).
 * Every admin screen is wrapped in `.dk.dkx` so it uses the same design tokens as the front end.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Core\Admin;

use DocuKnow\Core\Assets;
use DocuKnow\Core\Icons;

defined( 'ABSPATH' ) || exit;

final class Ui {

	public const SCHEME_META = 'docuknow_admin_scheme';

	/**
	 * Scheme of the admin screens: dark only when the setting is on and the screen is a DocuKnow page.
	 */
	public static function scheme(): string {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || false === strpos( (string) $screen->id, 'docuknow' ) ) {
			return 'light';
		}
		// The header button stores a choice per user; until then the Backend Design setting decides.
		$own = (string) get_user_meta( get_current_user_id(), self::SCHEME_META, true );
		if ( 'dark' === $own || 'light' === $own ) {
			return $own;
		}
		return \DocuKnow\Core\Settings::get( 'admin_dark' ) ? 'dark' : 'light';
	}

	/**
	 * Light and dark button for the screen headers.
	 */
	public static function scheme_button(): string {
		return '<button type="button" class="dkc-icon dkc-icon--lg" data-dk-admin-scheme aria-pressed="' . ( 'dark' === self::scheme() ? 'true' : 'false' ) . '" aria-label="' . esc_attr__( 'Toggle dark mode', 'docuknow' ) . '">' . Icons::get( 'sun' ) . '</button>';
	}

	/**
	 * Ajax: remember the current user's light or dark choice.
	 */
	public static function save_scheme(): void {
		check_ajax_referer( 'docuknow_scheme' );
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error( null, 403 );
		}
		$scheme = isset( $_POST['scheme'] ) && 'dark' === sanitize_key( wp_unslash( $_POST['scheme'] ) ) ? 'dark' : 'light';
		update_user_meta( get_current_user_id(), self::SCHEME_META, $scheme );
		wp_send_json_success();
	}

	/**
	 * Changing the Backend Design setting wins over the current user's earlier button choice.
	 *
	 * @param mixed $old Old settings.
	 * @param mixed $new New settings.
	 */
	public static function scheme_setting_changed( $old, $new ): void {
		if ( (int) ( $old['admin_dark'] ?? 0 ) !== (int) ( $new['admin_dark'] ?? 0 ) ) {
			delete_user_meta( get_current_user_id(), self::SCHEME_META );
		}
	}

	/**
	 * Filter: mark the page body so the WordPress chrome around a dark DocuKnow screen is dark too.
	 *
	 * @param string $classes Admin body classes.
	 */
	public static function body_class( $classes ) {
		return 'dark' === self::scheme() ? $classes . ' dkx-dark' : $classes;
	}

	/**
	 * Hook: load the admin stylesheet on every DocuKnow screen.
	 *
	 * @param string $hook Admin page hook.
	 */
	public static function enqueue( $hook ): void {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		$ours   = $screen && ( 0 === strpos( (string) $screen->post_type, 'docuknow_' ) || 0 === strpos( (string) $screen->taxonomy, 'docuknow_' ) );
		if ( $ours || false !== strpos( (string) $hook, 'docuknow' ) ) {
			wp_enqueue_style( 'docuknow-admin-toast', DOCUKNOW_URL . 'assets/css/admin-toast.css', array(), Assets::ver( 'assets/css/admin-toast.css' ) );
			wp_enqueue_script( 'docuknow-admin-toast', DOCUKNOW_URL . 'assets/js/admin-toast.js', array(), Assets::ver( 'assets/js/admin-toast.js' ), true );
			wp_localize_script( 'docuknow-admin-toast', 'dkToast', array( 'dismiss' => __( 'Dismiss this notice.', 'docuknow' ) ) );
			wp_add_inline_style( 'docuknow-admin-toast', self::admin_global_css() );
		}
		if ( $ours ) {
			wp_enqueue_style( 'docuknow-admin-lists', DOCUKNOW_URL . 'assets/css/admin-lists.css', array(), Assets::ver( 'assets/css/admin-lists.css' ) );
		}
		if ( false === strpos( (string) $hook, 'docuknow' ) ) {
			return;
		}
		Assets::enqueue();
		wp_enqueue_style( 'docuknow-admin-ui', DOCUKNOW_URL . 'assets/css/admin-ui.css', array( 'docuknow' ), Assets::ver( 'assets/css/admin-ui.css' ) );
		wp_add_inline_style( 'docuknow-admin-ui', self::admin_css() );
		// Always loaded (every rule is scoped to dark), so the button can switch without a reload.
		wp_enqueue_style( 'docuknow-admin-dark', DOCUKNOW_URL . 'assets/css/admin-dark.css', array( 'docuknow-admin-ui' ), Assets::ver( 'assets/css/admin-dark.css' ) );
		wp_enqueue_script( 'docuknow-admin-modal', DOCUKNOW_URL . 'assets/js/admin-modal.js', array(), Assets::ver( 'assets/js/admin-modal.js' ), true );
		wp_enqueue_script( 'docuknow-admin-scheme', DOCUKNOW_URL . 'assets/js/admin-scheme.js', array(), Assets::ver( 'assets/js/admin-scheme.js' ), true );
		wp_localize_script( 'docuknow-admin-scheme', 'dkAdminScheme', array( 'url' => admin_url( 'admin-ajax.php' ), 'nonce' => wp_create_nonce( 'docuknow_scheme' ) ) );
	}

	/**
	 * CSS for the Backend Design settings. Scoped to the admin wrapper, so the front end is never touched.
	 */
	public static function admin_css(): string {
		$design = \DocuKnow\Core\Settings::get( 'admin_design' );
		if ( ! is_array( $design ) || ! $design ) {
			return '';
		}
		$base   = '';
		$stacks = array(
			'system' => \DocuKnow\Core\Tokens::font_stack( 'system' ),
			'inter'  => \DocuKnow\Core\Tokens::font_stack( 'inter' ),
			'wp'     => '-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Oxygen-Sans,Ubuntu,Cantarell,"Helvetica Neue",sans-serif',
		);
		if ( ! empty( $design['font'] ) && isset( $stacks[ $design['font'] ] ) ) {
			$base .= 'font-family:' . $stacks[ $design['font'] ] . ';';
		}
		if ( ! empty( $design['size'] ) ) {
			$base .= 'font-size:' . (int) $design['size'] . 'px;';
		}
		if ( isset( $design['radius'] ) ) {
			$radius = (int) $design['radius'];
			$base  .= '--dk-radius:' . $radius . 'px;--dk-radius-md:' . $radius . 'px;--dk-radius-sm:' . (int) round( $radius / 2 ) . 'px;--dk-radius-lg:' . ( $radius + 4 ) . 'px;';
		}
		$css = '' !== $base ? '.dk.dkx{' . $base . '}' : '';
		if ( ! empty( $design['colors'] ) && is_array( $design['colors'] ) ) {
			$vars = '';
			foreach ( $design['colors'] as $key => $value ) {
				if ( in_array( $key, \DocuKnow\Core\Settings::ADMIN_COLORS, true ) ) {
					$vars .= '--dk-' . $key . ':' . $value . ';';
				}
			}
			if ( isset( $design['colors']['color-primary'] ) ) {
				$vars .= '--dk-color-primary-hover:' . $design['colors']['color-primary'] . ';--dk-color-primary-hover:color-mix(in srgb,' . $design['colors']['color-primary'] . ' 88%,#000);';
			}
			$css .= '.dk.dkx[data-dk-scheme="light"]{' . $vars . '}';
		}
		return $css;
	}

	/**
	 * Backend Design colors and corner radius for screens outside the DocuKnow wrapper: the WordPress list and
	 * category screens of DocuKnow, and the toast notices. Admin only, the front end is never touched.
	 */
	public static function admin_global_css(): string {
		$design = \DocuKnow\Core\Settings::get( 'admin_design' );
		if ( ! is_array( $design ) || ! $design ) {
			return '';
		}
		$vars = '';
		if ( isset( $design['radius'] ) ) {
			$radius = (int) $design['radius'];
			$vars  .= '--dk-radius-md:' . $radius . 'px;--dk-radius-sm:' . (int) round( $radius / 2 ) . 'px;';
		}
		if ( ! empty( $design['colors'] ) && is_array( $design['colors'] ) ) {
			foreach ( $design['colors'] as $key => $value ) {
				if ( in_array( $key, \DocuKnow\Core\Settings::ADMIN_COLORS, true ) ) {
					$vars .= '--dk-' . $key . ':' . $value . ';';
				}
			}
			if ( isset( $design['colors']['color-primary'] ) ) {
				$vars .= '--dk-color-primary-hover:' . $design['colors']['color-primary'] . ';--dk-color-primary-hover:color-mix(in srgb,' . $design['colors']['color-primary'] . ' 88%,#000);';
			}
		}
		return '' === $vars ? '' : 'body[class*="post-type-docuknow_"],body[class*="taxonomy-docuknow_"],.dk-toasts{' . $vars . '}';
	}

	/**
	 * Open a screen: wrapper, title and action buttons.
	 *
	 * @param string $title   Heading.
	 * @param array  $actions List of array( label, url, primary(bool), icon ).
	 */
	public static function open( string $title, array $actions = array() ): void {
		echo '<div class="wrap dkx-wrap"><div class="dk dkx" data-dk-scheme="' . esc_attr( self::scheme() ) . '" data-dk-scheme-fixed>';
		echo '<header class="dkx-head"><div class="dkx-brandline"><span class="dkc-logo dkc-logo--img"><img src="' . esc_url( DOCUKNOW_URL . 'assets/images/logo.png' ) . '" alt="' . esc_attr__( 'DocuKnow', 'docuknow' ) . '" width="58" height="34" /></span><span class="dkx-sep" aria-hidden="true"></span><h1 class="dkx-title">' . esc_html( $title ) . '</h1></div><div class="dkx-actions">' . self::scheme_button(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icons and scheme_button() build their own markup.
		foreach ( $actions as $action ) {
			echo self::button( $action[0], $action[1], ! empty( $action[2] ), $action[3] ?? '', $action[4] ?? '' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in button().
		}
		echo '</div></header>';
		Promo::bar();
		// P268: draw the Settings tab list around the screens that moved out of the sidebar.
		$page  = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read only.
		$moved = array(
			TemplatesPage::SLUG  => 'templates',
			'docuknow-insights'  => 'insights',
			'docuknow-analytics' => 'analytics',
		);
		if ( isset( $moved[ $page ] ) && current_user_can( \DocuKnow\Core\Caps::get( 'settings' ) ) ) {
			self::$in_settings = true;
			echo '<div class="dkx-settings">' . self::nav( $moved[ $page ] ) . '<div class="dkx-main dk-admin">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in nav().
		}
	}

	/** @var bool Whether open() started the Settings layout. */
	private static $in_settings = false;

	/**
	 * Branded header used by the card-style list screens (Categories, Knowledge bases, Glossary).
	 * Pair with close().
	 *
	 * @param string $add_label Label of the primary add button.
	 */
	public static function brand( string $add_label, string $title = '' ): void {
		echo '<div class="wrap dkx-wrap"><div class="dk dkx" data-dk-scheme="' . esc_attr( self::scheme() ) . '" data-dk-scheme-fixed>';
		echo '<header class="dkx-head dkc-brand"><div class="dkx-brandline"><span class="dkc-logo dkc-logo--img"><img src="' . esc_url( DOCUKNOW_URL . 'assets/images/logo.png' ) . '" alt="' . esc_attr__( 'DocuKnow', 'docuknow' ) . '" width="58" height="34" /></span>' . ( '' !== $title ? '<span class="dkx-sep" aria-hidden="true"></span><h1 class="dkx-title">' . esc_html( $title ) . '</h1>' : '' ) . '</div><div class="dkx-actions">' . self::scheme_button() . '<a href="#" class="dk-btn dk-btn--primary" data-dkc-new>' . Icons::get( 'plus' ) . ' ' . esc_html( $add_label ) . '</a></div></header>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icons builds its own markup.
		Promo::bar();
	}

	/**
	 * One toolbar row: bulk actions on the left, item count and search box on the right.
	 *
	 * @param int    $total       Number of items.
	 * @param string $placeholder Search placeholder.
	 */
	public static function bar( int $total, string $placeholder ): void {
		echo '<div class="dkc-bulkrow"><select data-dkc-bulk aria-label="' . esc_attr__( 'Bulk actions', 'docuknow' ) . '"><option value="">' . esc_html__( 'Bulk actions', 'docuknow' ) . '</option><option value="delete">' . esc_html__( 'Delete', 'docuknow' ) . '</option></select><button type="button" class="dk-btn dk-btn--outline" data-dkc-apply disabled>' . esc_html__( 'Apply', 'docuknow' ) . '</button><span class="dkx-tag dkx-tag--muted dkc-total">' . Icons::get( 'file' ) . esc_html( sprintf( /* translators: %d: number of items. */ _n( '%d total', '%d total', $total, 'docuknow' ), $total ) ) . '</span><label class="dkc-searchbox">' . Icons::get( 'search' ) . '<input type="search" class="dkc-search" data-dkc-search placeholder="' . esc_attr( $placeholder ) . '" aria-label="' . esc_attr__( 'Search', 'docuknow' ) . '" /></label></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icons builds its own markup.
	}

	/**
	 * Four help cards under the list screens.
	 */
	public static function cards(): void {
		HelpCards::render();
	}

	/**
	 * Slide-over panel shell. The caller supplies the form fields.
	 *
	 * @param string $fields_html Already-escaped field markup.
	 */
	public static function panel( string $fields_html ): void {
		echo '<div class="dkc-overlay" data-dkc-overlay hidden></div><aside class="dkc-panel" data-dkc-panel role="dialog" aria-modal="true" aria-labelledby="dkc-title" hidden><form data-dkc-form><header class="dkc-panel__head"><h2 id="dkc-title" data-dkc-title></h2><button type="button" class="dkc-icon" data-dkc-close aria-label="' . esc_attr__( 'Close', 'docuknow' ) . '">' . Icons::get( 'x' ) . '</button></header><div class="dkc-panel__body"><input type="hidden" name="id" value="0" />' . $fields_html . '<p class="dkc-error" data-dkc-error hidden></p></div><footer class="dkc-panel__foot"><button type="button" class="dk-btn dk-btn--outline" data-dkc-close>' . esc_html__( 'Cancel', 'docuknow' ) . '</button><button type="submit" class="dk-btn dk-btn--primary" data-dkc-submit></button></footer></form></aside>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- caller passes escaped markup; Icons builds its own.
	}

	/**
	 * Close a screen.
	 */
	public static function close(): void {
		if ( self::$in_settings ) {
			self::$in_settings = false;
			echo '</div></div>';
		}
		echo '</div></div>';
	}

	/**
	 * Link styled as a button.
	 */
	public static function button( string $label, string $url, bool $primary = false, string $icon = '', string $aria = '' ): string {
		$class = 'dk-btn' . ( $primary ? ' dk-btn--primary' : ' dk-btn--outline' ) . ( '' === $label && '' !== $aria ? ' dkx-iconbtn' : '' );
		$attr  = '' !== $aria ? ' aria-label="' . esc_attr( $aria ) . '" title="' . esc_attr( $aria ) . '"' : '';
		return '<a class="' . esc_attr( $class ) . '" href="' . esc_url( $url ) . '"' . $attr . '>' . ( $icon ? Icons::get( $icon ) : '' ) . esc_html( $label ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- icon markup is built by Icons.
	}

	/**
	 * Stat card: icon box, number, label.
	 */
	public static function stat( string $label, int $value, string $icon ): string {
		return '<div class="dkx-card dkx-stat"><div class="dkx-stat__text"><strong class="dkx-stat__n">' . esc_html( number_format_i18n( $value ) ) . '</strong><span class="dkx-stat__l">' . esc_html( $label ) . '</span></div><span class="dkx-stat__icon">' . Icons::get( $icon ) . '</span></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- label and number escaped inline; Icons::get() returns fixed markup.
	}

	/**
	 * Status tag (published, draft).
	 */
	public static function tag( string $status ): string {
		$label = 'publish' === $status ? __( 'Published', 'docuknow' ) : ucfirst( $status );
		return '<span class="dkx-tag dkx-tag--' . esc_attr( 'publish' === $status ? 'published' : 'muted' ) . '">' . esc_html( $label ) . '</span>';
	}

	/**
	 * Toggle-slide switch with label and optional description (never a check mark).
	 */
	public static function switch_row( string $name, bool $on, string $label, string $help = '' ): string {
		return '<label class="dkx-row"><span class="dkx-row__text"><span class="dkx-row__label">' . esc_html( $label ) . '</span>' . ( $help ? '<span class="dkx-row__help">' . esc_html( $help ) . '</span>' : '' ) . '</span><input type="checkbox" class="dk-switch" role="switch" name="' . esc_attr( $name ) . '" value="1"' . ( $on ? ' checked' : '' ) . ' /></label>';
	}

	/**
	 * Left tab list shared by every settings screen. Panel tabs switch in place on the Settings page; the others are links.
	 *
	 * @param string $current Key of the active tab.
	 */
	public static function nav( string $current = 'general' ): string {
		$base = admin_url( 'admin.php?page=' . Menu::THEME );
		$tabs = array(
			'setup'   => array( __( 'Quick Setup', 'docuknow' ), admin_url( 'admin.php?page=' . Wizard::SLUG ), false ),
			'general' => array( __( 'General', 'docuknow' ), $base . '#general', true ),
			'design'  => array( __( 'Frontend Design', 'docuknow' ), $base . '#design', true ),
			'backend' => array( __( 'Backend Design', 'docuknow' ), $base . '#backend', true ),
			'templates' => array( __( 'Theme', 'docuknow' ), admin_url( 'admin.php?page=' . TemplatesPage::SLUG ), false ),
			'help'    => array( __( 'Help cards', 'docuknow' ), $base . '#help', true ),
			'text'    => array( __( 'Titles & Text', 'docuknow' ), admin_url( 'admin.php?page=' . TextPage::SLUG ), false ),
			'docpage' => array( __( 'Doc Page', 'docuknow' ), admin_url( 'admin.php?page=' . FeaturesPage::DOC_SLUG ), false ),
			'features' => array( __( 'Module Settings', 'docuknow' ), admin_url( 'admin.php?page=' . FeaturesPage::SLUG ), false ),
			'chatbot' => array( __( 'Chatbot', 'docuknow' ), admin_url( 'admin.php?page=' . \DocuKnow\Modules\Chatbot\Settings::SLUG ), false ),
			'chatbotset' => array( __( 'Chatbot Settings', 'docuknow' ), admin_url( 'admin.php?page=' . \DocuKnow\Modules\Chatbot\Settings::SLUG ), false ),
			'chatbotfloat' => array( __( 'Floating Button', 'docuknow' ), admin_url( 'admin.php?page=' . \DocuKnow\Modules\Chatbot\FloatButton::SLUG ), false ),
			'aidocs'  => array( __( 'AI-ready docs', 'docuknow' ), admin_url( 'admin.php?page=' . FeaturesPage::AI_SLUG ), false ),
			'mcp'     => array( __( 'MCP', 'docuknow' ), admin_url( 'admin.php?page=' . McpPage::SLUG ), false ),
			'tools'   => array( __( 'Import / Export', 'docuknow' ), admin_url( 'admin.php?page=' . ToolsPage::SLUG ), false ),
			'stale'   => array( __( 'Stale documentations', 'docuknow' ), admin_url( 'admin.php?page=docuknow-stale' ), false ),
		);
		if ( has_action( 'docuknow_page_docuknow-pro' ) ) {
			$tabs['pro'] = array( __( 'Pro tools', 'docuknow' ), admin_url( 'admin.php?page=docuknow-pro' ), false );
		}
		// P268: Insights and Analytics come from Pro; list them only when their screens exist.
		foreach ( array( 'insights' => __( 'Insights', 'docuknow' ), 'analytics' => __( 'Analytics', 'docuknow' ) ) as $key => $label ) {
			if ( has_action( 'docuknow_page_docuknow-' . $key ) && current_user_can( \DocuKnow\Core\Caps::get( 'analytics' ) ) ) {
				$tabs[ $key ] = array( $label, admin_url( 'admin.php?page=docuknow-' . $key ), false );
			}
		}
		// @dk-settings-tabs: add-ons can add tabs as key => array( label, url, false ).
		$tabs = (array) apply_filters( 'docuknow_settings_tabs', $tabs );
		// Chatbot, then Import / Export, sit near the end: just above License when Pro adds it.
		foreach ( array( 'chatbot', 'tools' ) as $move ) {
			if ( isset( $tabs[ $move ] ) ) {
				$item = $tabs[ $move ];
				unset( $tabs[ $move ] );
				$at   = array_search( 'license', array_keys( $tabs ), true );
				$at   = false === $at ? count( $tabs ) : (int) $at;
				$tabs = array_slice( $tabs, 0, $at, true ) + array( $move => $item ) + array_slice( $tabs, $at, null, true );
			}
		}
		$out  = '<nav class="dkx-tabs" aria-label="' . esc_attr__( 'Settings sections', 'docuknow' ) . '">';
		// Sections listed under a parent tab, when the parent is there.
		$groups = array(
			'general' => array( 'help', 'text', 'docpage', 'features', 'stale' ),
			'ai'      => array( 'aidocs', 'aipro', 'ailay', 'mcp' ),
			'templates' => array( 'design', 'backend', 'mypacks' ),
			'analytics' => array( 'insights' ),
			'chatbot' => array( 'chatbotset', 'chatbotfloat' ),
			'pro' => array( 'addons', 'integrations', 'recorder' ),
			'tools' => array( 'webimport', 'imgimport', 'mdexport' ),
		);
		$nested = array();
		foreach ( $groups as $parent => $keys ) {
			if ( isset( $tabs[ $parent ] ) ) {
				$groups[ $parent ] = array_keys( array_intersect_key( array_flip( $keys ), $tabs ) );
				$nested            = array_merge( $nested, $groups[ $parent ] );
			} else {
				unset( $groups[ $parent ] );
			}
		}
		foreach ( $tabs as $key => $tab ) {
			if ( in_array( $key, $nested, true ) ) {
				continue;
			}
			if ( empty( $groups[ $key ] ) ) {
				$out .= self::nav_link( (string) $key, $tab, $current );
				continue;
			}
			$sub = '';
			foreach ( $groups[ $key ] as $child ) {
				$sub .= self::nav_link( $child, $tabs[ $child ], $current );
			}
			$open = $key === $current || in_array( $current, $groups[ $key ], true );
			/* translators: %s: name of a settings section. */
			$label = sprintf( __( 'Show %s sections', 'docuknow' ), $tab[0] );
			$out  .= '<div class="dkx-group">' . self::nav_link( (string) $key, $tab, $current )
				. '<details class="dkx-group__more"' . ( $open ? ' open' : '' ) . '><summary class="dkx-group__toggle" aria-label="' . esc_attr( $label ) . '"></summary><div class="dkx-group__list">' . $sub . '</div></details></div>';
		}
		return $out . '</nav>';
	}

	/**
	 * One entry of the settings tab list.
	 *
	 * @param string $key     Tab key.
	 * @param array  $tab     array( label, url, in-page panel ).
	 * @param string $current Key of the active tab.
	 */
	private static function nav_link( string $key, array $tab, string $current ): string {
		$on = $key === $current;
		return '<a class="dkx-tab' . ( $on ? ' is-active' : '' ) . '" href="' . esc_url( $tab[1] ) . '"' . ( $tab[2] ? ' data-dkx-tab="' . esc_attr( $key ) . '"' : '' ) . ( $on ? ' aria-current="page"' : '' ) . '>' . esc_html( $tab[0] )
			. ( in_array( $key, array( 'ai', 'aipro', 'ailay', 'recorder', 'pro', 'addons', 'webimport', 'imgimport', 'mdexport', 'mypacks', 'insights', 'analytics', 'integrations' ), true ) ? ' <span class="dkx-pro">' . esc_html__( 'Pro', 'docuknow' ) . '</span>' : '' ) // These tabs only exist when DocuKnow Pro adds them.
			. '</a>';
	}
}
