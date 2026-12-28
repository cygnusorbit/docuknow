<?php
/**
 * Templates screen. One tab per module; each tab shows every Series (Grape free; Hero, Mono, Ocean,
 * Slate with Pro) as a live scaled preview in that series' own colours. Below the cards: the slide
 * toggles of the series in use, and the brand colour of every series (shared by all modules).
 *
 * @package DocuKnow
 */

namespace DocuKnow\Core\Admin;

use DocuKnow\Core\Assets;
use DocuKnow\Core\Icons;
use DocuKnow\Core\Layout\Renderer;
use DocuKnow\Core\Series;

defined( 'ABSPATH' ) || exit;

final class TemplatesPage {

	public const SLUG = 'docuknow-templates';

	/**
	 * Hooks.
	 */
	public static function init(): void {
		add_action( 'admin_menu', array( self::class, 'menu' ), 20 );
		add_action( 'admin_enqueue_scripts', array( self::class, 'enqueue' ) );
		add_action( 'admin_post_docuknow_series_apply', array( self::class, 'apply' ) );
		add_action( 'admin_post_docuknow_series_options', array( self::class, 'save_options' ) );
		add_action( 'admin_post_docuknow_series_colors', array( self::class, 'save_colors' ) );
		add_action( 'admin_post_docuknow_docs_masonry', array( self::class, 'save_masonry' ) );
	}

	/**
	 * Menu entry under DocuKnow, after Settings.
	 */
	public static function menu(): void {
		add_submenu_page( Menu::SLUG, __( 'Theme', 'docuknow' ), __( 'Theme', 'docuknow' ), 'manage_options', self::SLUG, array( self::class, 'render' ) );
	}

	/**
	 * Module labels.
	 *
	 * @return array<string,string>
	 */
	public static function labels(): array {
		return array(
			'docs'      => __( 'Documentation', 'docuknow' ),
			'kb'        => __( 'Knowledge base', 'docuknow' ),
			'changelog' => __( 'Changelog', 'docuknow' ),
			'pricing'   => __( 'Price Table', 'docuknow' ),
		);
	}

	/**
	 * Assets for this screen only.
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
	}

	/**
	 * Common checks for the three forms. Returns the module of the form ('' when none).
	 *
	 * @param string $action Nonce action.
	 */
	private static function guard( string $action ): string {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'docuknow' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( $action );
		$module = isset( $_POST['module'] ) ? sanitize_key( wp_unslash( $_POST['module'] ) ) : '';
		return isset( self::labels()[ $module ] ) ? $module : '';
	}

	/**
	 * Back to the same tab with a result flag.
	 *
	 * @param string $module Module id.
	 * @param string $done   Result key.
	 */
	private static function back( string $module, string $done ): void {
		wp_safe_redirect( add_query_arg( array( 'page' => self::SLUG, 'dkt_done' => $done ), admin_url( 'admin.php' ) ) . '#' . ( '' !== $module ? $module : 'docs' ) );
		exit;
	}

	/**
	 * Use a series for one module, or for every module.
	 */
	public static function apply(): void {
		$module = self::guard( 'docuknow_series_apply' );
		$id     = isset( $_POST['series'] ) ? sanitize_key( wp_unslash( $_POST['series'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked in guard().
		$all    = ! empty( $_POST['all'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked in guard().
		$ok     = $all ? Series::choose_all( $id ) : ( '' !== $module && Series::choose( $module, $id ) );
		if ( $ok ) {
			self::clear_custom_order( $all ? array_keys( self::labels() ) : array( $module ) );
		}
		self::back( $module, $ok ? ( $all ? 'all' : 'series' ) : 'fail' );
	}

	/**
	 * A series brings its own layout, so a hand-made block order from Settings no longer applies.
	 *
	 * @param string[] $modules Modules.
	 */
	private static function clear_custom_order( array $modules ): void {
		$all   = \DocuKnow\Core\Settings::get();
		$order = (array) ( $all['layout_order'] ?? array() );
		$keep  = array_diff_key( $order, array_flip( $modules ) );
		if ( count( $keep ) !== count( $order ) ) {
			$all['layout_order'] = $keep;
			update_option( \DocuKnow\Core\Settings::OPTION, $all );
		}
	}

	/**
	 * Save the slide toggles of a module.
	 */
	public static function save_options(): void {
		$module = self::guard( 'docuknow_series_options' );
		if ( '' === $module ) {
			self::back( '', 'fail' );
		}
		$on = isset( $_POST['flags'] ) && is_array( $_POST['flags'] ) ? array_map( 'sanitize_key', array_keys( wp_unslash( $_POST['flags'] ) ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- checked in guard(); keys are sanitized.
		Series::set_flags( $module, $on );
		self::back( $module, 'options' );
	}

	/**
	 * Save the brand colour of every series, or reset one.
	 */
	public static function save_colors(): void {
		$module = self::guard( 'docuknow_series_colors' );
		$reset  = isset( $_POST['reset'] ) ? sanitize_key( wp_unslash( $_POST['reset'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked in guard().
		if ( '' !== $reset ) {
			Series::set_color( $reset, '' );
			self::back( $module, 'colors' );
		}
		$colors = isset( $_POST['colors'] ) && is_array( $_POST['colors'] ) ? wp_unslash( $_POST['colors'] ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- checked in guard(); each value goes through Color::hex().
		foreach ( Series::all() as $id => $series ) {
			if ( Series::usable( $series ) && isset( $colors[ $id ] ) ) {
				Series::set_color( (string) $id, sanitize_hex_color( (string) $colors[ $id ] ) ?? '' );
			}
		}
		self::back( $module, 'colors' );
	}

	/**
	 * Save the masonry grid switch of the documentation boxes.
	 */
	public static function save_masonry(): void {
		self::guard( 'docuknow_docs_masonry' );
		$all                 = \DocuKnow\Core\Settings::get();
		$all['docs_masonry'] = empty( $_POST['docs_masonry'] ) ? 0 : 1; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked in guard().
		update_option( \DocuKnow\Core\Settings::OPTION, $all );
		self::back( 'docs', 'masonry' );
	}

	/**
	 * Draw the page.
	 */
	public static function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		Ui::open( __( 'Theme', 'docuknow' ) );
		echo '<div class="dkt-page">';
		$done     = isset( $_GET['dkt_done'] ) ? sanitize_key( wp_unslash( $_GET['dkt_done'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
		$messages = array(
			'series'  => __( 'Series applied.', 'docuknow' ),
			'all'     => __( 'Series applied to every module.', 'docuknow' ),
			'options' => __( 'Options saved.', 'docuknow' ),
			'colors'  => __( 'Series colours saved.', 'docuknow' ),
			'masonry' => __( 'Masonry grid saved.', 'docuknow' ),
		);
		if ( isset( $messages[ $done ] ) ) {
			echo '<div class="notice notice-success inline"><p>' . esc_html( $messages[ $done ] ) . '</p></div>';
		} elseif ( 'fail' === $done ) {
			echo '<div class="notice notice-error inline"><p>' . esc_html__( 'That series could not be applied.', 'docuknow' ) . '</p></div>';
		}
		echo '<p class="dkt-lead">' . esc_html__( 'Each series has its own layout, icons and colour for every part of your site. Pick a series per module, or use one everywhere. Previews use your own content.', 'docuknow' ) . '</p>';
		$demo = \DocuKnow\Core\DemoContent::loaded() ? (int) ( \DocuKnow\Core\DemoContent::state()['pages']['page:docuknow-demo'] ?? 0 ) : 0;
		if ( $demo && get_post( $demo ) ) {
			echo '<p class="dkt-lead"><a href="' . esc_url( (string) get_permalink( $demo ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'Open the demo pages', 'docuknow' ) . '</a> ' . esc_html__( 'to see every series with the Orbit CRM sample content.', 'docuknow' ) . '</p>';
		} else {
			echo '<p class="dkt-lead"><a href="' . esc_url( admin_url( 'admin.php?page=' . ToolsPage::SLUG . '#dk-demo' ) ) . '">' . esc_html__( 'Load the demo content', 'docuknow' ) . '</a> ' . esc_html__( 'to see every series with a complete sample product.', 'docuknow' ) . '</p>';
		}
		echo '<div class="dkt-tabs" role="tablist">';
		foreach ( self::labels() as $module => $label ) {
			echo '<button type="button" class="dkt-tab" role="tab" data-dkt-tab="' . esc_attr( $module ) . '">' . esc_html( $label ) . ' <span class="dkt-tab__series">' . esc_html( self::series_name( Series::for_module( $module ) ) ) . '</span></button>';
		}
		echo '</div>';
		foreach ( array_keys( self::labels() ) as $module ) {
			self::panel( $module );
		}
		echo '</div>';
		Ui::close();
	}

	/**
	 * Display name of a series.
	 *
	 * @param string $id Series id.
	 */
	private static function series_name( string $id ): string {
		$series = Series::get( $id );
		return null === $series ? $id : (string) $series['name'];
	}

	/**
	 * One module tab: series cards, then options and colours.
	 *
	 * @param string $module Module id.
	 */
	private static function panel( string $module ): void {
		$current = Series::for_module( $module );
		echo '<section class="dkt-panel" role="tabpanel" data-dkt-panel="' . esc_attr( $module ) . '" hidden><div class="dkt-grid">';
		$pro_count = 0;
		foreach ( Series::all() as $id => $series ) {
			self::card( $module, (string) $id, $series, $current === $id );
			$pro_count += 'pro' === $series['tier'] ? 1 : 0;
		}
		if ( 0 === $pro_count ) {
			echo '<article class="dkt-card dkt-card--promo"><div class="dkt-meta"><div class="dkt-name"><strong>' . esc_html__( 'Four more series with DocuKnow Pro', 'docuknow' ) . '</strong></div><p class="dk-muted">' . esc_html__( 'Hero, Mono, Ocean and Slate: each with its own layout, icons and colours for every module.', 'docuknow' ) . '</p></div></article>';
		}
		echo '</div>';
		echo '<div class="dkt-side">';
		if ( 'docs' === $module ) {
			echo '<div class="dkt-row">';
			self::options_form( $module, $current );
			self::masonry_form();
			echo '</div>';
		} else {
			self::options_form( $module, $current );
		}
		self::colors_form( $module );
		echo '</div></section>';
	}

	/**
	 * One series card with its live preview.
	 *
	 * @param string $module Module id.
	 * @param string $id     Series id.
	 * @param array  $series Series.
	 * @param bool   $on     Whether the module uses it.
	 */
	private static function card( string $module, string $id, array $series, bool $on ): void {
		$usable = Series::usable( $series );
		$box    = 'dkt-p-' . $module . '-' . $id;
		echo '<article class="dkt-card' . ( $on ? ' is-active' : '' ) . ( $usable ? '' : ' is-locked' ) . '">';
		echo '<style>' . Series::preview_css( $id, '#' . $box ) . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from sanitized tokens only.
		echo '<div class="dkt-prev" id="' . esc_attr( $box ) . '" aria-hidden="true" inert><div class="dkt-prev__in">';
		if ( $usable ) {
			$html = Series::with_preview(
				$module,
				$id,
				static function () use ( $module ): string {
					return Renderer::module( $module, array(), true );
				}
			);
			echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the renderer escapes and filters its own output.
		}
		echo '</div></div>';
		echo '<div class="dkt-meta"><div class="dkt-name"><span class="dkt-swatch" style="background:' . esc_attr( Series::color( $id ) ) . '"></span><span class="dkt-icon">' . Icons::get( (string) $series['series']['icon'] ) . '</span><strong>' . esc_html( (string) $series['name'] ) . '</strong>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icons::get returns fixed markup.
		if ( 'pro' === $series['tier'] ) {
			echo ' <span class="dk-badge dk-badge--sm dk-badge--primary">Pro</span>';
		}
		if ( $on ) {
			echo ' <span class="dk-badge dk-badge--sm dk-badge--success">' . esc_html__( 'Active', 'docuknow' ) . '</span>';
		}
		echo '</div><p class="dk-muted">' . esc_html( '' !== $series['series']['tagline'] ? $series['series']['tagline'] : (string) $series['description'] ) . '</p>';
		if ( $usable ) {
			echo '<div class="dkt-actions">';
			if ( ! $on ) {
				self::apply_button( $module, $id, false, __( 'Use this series', 'docuknow' ), 'dk-btn dk-btn--primary' );
			}
			/* translators: %s: series name, for example Ocean. */
			self::apply_button( $module, $id, true, sprintf( __( 'Use %s everywhere', 'docuknow' ), (string) $series['name'] ), 'dk-btn' );
			echo '</div>';
		} else {
			echo '<span class="dk-muted">' . esc_html__( 'Activate your DocuKnow Pro license to use this series.', 'docuknow' ) . '</span>';
		}
		echo '</div></article>';
	}

	/**
	 * A one-button form that applies a series.
	 *
	 * @param string $module Module id.
	 * @param string $id     Series id.
	 * @param bool   $all    Every module.
	 * @param string $label  Button text.
	 * @param string $class  Button class.
	 */
	private static function apply_button( string $module, string $id, bool $all, string $label, string $class ): void {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="docuknow_series_apply" /><input type="hidden" name="module" value="' . esc_attr( $module ) . '" /><input type="hidden" name="series" value="' . esc_attr( $id ) . '" />';
		if ( $all ) {
			echo '<input type="hidden" name="all" value="1" />';
		}
		wp_nonce_field( 'docuknow_series_apply' );
		echo '<button type="submit" class="' . esc_attr( $class ) . '">' . esc_html( $label ) . '</button></form>';
	}

	/**
	 * Slide toggles of the series this module uses.
	 *
	 * @param string $module Module id.
	 * @param string $id     Series id.
	 */
	private static function options_form( string $module, string $id ): void {
		$flags = Series::flags( $module, $id );
		echo '<div class="dkt-box"><h2>' . esc_html(
			/* translators: %s: series name. */
			sprintf( __( '%s options', 'docuknow' ), self::series_name( $id ) )
		) . '</h2>';
		if ( ! $flags ) {
			echo '<p class="dk-muted">' . esc_html__( 'This series has no options for this module.', 'docuknow' ) . '</p></div>';
			return;
		}
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="docuknow_series_options" /><input type="hidden" name="module" value="' . esc_attr( $module ) . '" />';
		wp_nonce_field( 'docuknow_series_options' );
		foreach ( $flags as $flag => $label ) {
			echo '<p><label class="dk dk-switch-row" data-dk-scheme="' . esc_attr( Ui::scheme() ) . '"><input type="checkbox" class="dk-switch" role="switch" name="flags[' . esc_attr( $flag ) . ']" value="1"' . checked( Series::flag( $module, $flag ), true, false ) . ' /><span class="dk-switch-row__label">' . esc_html( $label ) . '</span></label></p>';
		}
		echo '<button type="submit" class="dk-btn dk-btn--primary">' . esc_html__( 'Save options', 'docuknow' ) . '</button></form></div>';
	}

	/**
	 * Masonry switch of the documentation category boxes. It applies to every series.
	 */
	private static function masonry_form(): void {
		echo '<div class="dkt-box"><h2>' . esc_html__( 'Masonry grid', 'docuknow' ) . '</h2><p class="dk-muted">' . esc_html__( 'Each box moves up to fill the space under a shorter one. The number of columns stays the same.', 'docuknow' ) . '</p>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="docuknow_docs_masonry" />';
		wp_nonce_field( 'docuknow_docs_masonry' );
		echo '<p><label class="dk dk-switch-row" data-dk-scheme="' . esc_attr( Ui::scheme() ) . '"><input type="checkbox" class="dk-switch" role="switch" name="docs_masonry" value="1"' . checked( ! empty( \DocuKnow\Core\Settings::get( 'docs_masonry' ) ), true, false ) . ' /><span class="dk-switch-row__label">' . esc_html__( 'Use a masonry layout', 'docuknow' ) . '</span></label></p>';
		echo '<button type="submit" class="dk-btn dk-btn--primary">' . esc_html__( 'Save', 'docuknow' ) . '</button></form></div>';
	}

	/**
	 * Brand colour of every series. A colour applies to every module that uses the series.
	 *
	 * @param string $module Module id (to come back to the same tab).
	 */
	private static function colors_form( string $module ): void {
		echo '<div class="dkt-box"><h2>' . esc_html__( 'Series colours', 'docuknow' ) . '</h2><p class="dk-muted">' . esc_html__( 'One colour per series. Hover, soft tints and readable text shades are made from it. It applies to every module that uses the series.', 'docuknow' ) . '</p>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="docuknow_series_colors" /><input type="hidden" name="module" value="' . esc_attr( $module ) . '" />';
		wp_nonce_field( 'docuknow_series_colors' );
		echo '<ul class="dkt-colors">';
		foreach ( Series::all() as $id => $series ) {
			$usable = Series::usable( $series );
			$field  = 'dkt-c-' . $module . '-' . $id;
			echo '<li><label for="' . esc_attr( $field ) . '">' . esc_html( (string) $series['name'] ) . '</label><input type="color" id="' . esc_attr( $field ) . '" name="colors[' . esc_attr( (string) $id ) . ']" value="' . esc_attr( Series::color( (string) $id ) ) . '"' . disabled( ! $usable, true, false ) . ' />';
			if ( $usable && '' !== Series::custom_color( (string) $id ) ) {
				echo '<button type="submit" class="dk-btn dk-btn--sm" name="reset" value="' . esc_attr( (string) $id ) . '">' . esc_html__( 'Reset', 'docuknow' ) . '</button>';
			}
			echo '</li>';
		}
		echo '</ul><button type="submit" class="dk-btn dk-btn--primary">' . esc_html__( 'Save colours', 'docuknow' ) . '</button></form></div>';
	}
}
