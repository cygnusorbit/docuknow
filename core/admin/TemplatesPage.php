<?php
/**
 * Templates screen: one tab per module, each showing the ready-made layouts as live scaled previews.
 * Choosing one stores it through Library::choose(). Pro layouts show as locked until the Pro license is active.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Core\Admin;

use DocuKnow\Core\Assets;
use DocuKnow\Core\Layout\Library;
use DocuKnow\Core\Layout\Renderer;
use DocuKnow\Core\Tokens;

defined( 'ABSPATH' ) || exit;

final class TemplatesPage {

	public const SLUG = 'docuknow-templates';

	/**
	 * Hooks.
	 */
	public static function init(): void {
		add_action( 'admin_menu', array( self::class, 'menu' ), 20 );
		add_action( 'admin_enqueue_scripts', array( self::class, 'enqueue' ) );
		add_action( 'admin_post_docuknow_template_apply', array( self::class, 'apply' ) );
	}

	/**
	 * Menu entry under DocuKnow, after Settings.
	 */
	public static function menu(): void {
		add_submenu_page( Menu::SLUG, __( 'Templates', 'docuknow' ), __( 'Templates', 'docuknow' ), 'manage_options', self::SLUG, array( self::class, 'render' ) );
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
			'pricing'   => __( 'Pricing', 'docuknow' ),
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
	 * Save a choice, then go back to the same tab.
	 */
	public static function apply(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'docuknow' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'docuknow_template_apply' );
		$module = isset( $_POST['module'] ) ? sanitize_key( wp_unslash( $_POST['module'] ) ) : '';
		$id     = isset( $_POST['template'] ) ? sanitize_key( wp_unslash( $_POST['template'] ) ) : '';
		$ok     = Library::choose( $module, $id );
		if ( $ok ) {
			$order = (array) \DocuKnow\Core\Settings::get( 'layout_order' );
			if ( isset( $order[ $module ] ) ) {
				unset( $order[ $module ] );
				$all                 = \DocuKnow\Core\Settings::get();
				$all['layout_order'] = $order;
				update_option( \DocuKnow\Core\Settings::OPTION, $all );
			}
		}
		wp_safe_redirect( add_query_arg( array( 'page' => self::SLUG, 'dkt_done' => $ok ? '1' : '0' ), admin_url( 'admin.php' ) ) . '#' . $module );
		exit;
	}

	/**
	 * Draw the page.
	 */
	public static function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		Ui::open( __( 'Templates', 'docuknow' ) );
		echo '<div class="dkt-page">';
		$done = isset( $_GET['dkt_done'] ) ? sanitize_key( wp_unslash( $_GET['dkt_done'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
		if ( '1' === $done ) {
			echo '<div class="notice notice-success inline"><p>' . esc_html__( 'Template applied.', 'docuknow' ) . '</p></div>';
		} elseif ( '0' === $done ) {
			echo '<div class="notice notice-error inline"><p>' . esc_html__( 'That template could not be applied.', 'docuknow' ) . '</p></div>';
		}
		echo '<p class="dkt-lead">' . esc_html__( 'Pick the layout you like for each part of your site. Previews use your own content and colors. Fonts, colors and density still come from Settings, Frontend Design.', 'docuknow' ) . '</p>';
		echo '<div class="dkt-tabs" role="tablist">';
		foreach ( self::labels() as $module => $label ) {
			echo '<button type="button" class="dkt-tab" role="tab" data-dkt-tab="' . esc_attr( $module ) . '">' . esc_html( $label ) . '</button>';
		}
		echo '</div>';
		foreach ( self::labels() as $module => $label ) {
			self::panel( $module );
		}
		echo '</div>';
		Ui::close();
	}

	/**
	 * One module tab.
	 *
	 * @param string $module Module id.
	 */
	private static function panel( string $module ): void {
		$list    = Library::for_module( $module );
		$current = Library::selected( $module );
		echo '<section class="dkt-panel" role="tabpanel" data-dkt-panel="' . esc_attr( $module ) . '" hidden><div class="dkt-grid">';
		foreach ( $list as $id => $tpl ) {
			$usable = Library::usable( $tpl );
			$on     = $current === $id || ( '' === $current && Library::default_id( $module ) === $id );
			echo '<article class="dkt-card' . ( $on ? ' is-active' : '' ) . ( $usable ? '' : ' is-locked' ) . '">';
			echo '<div class="dkt-prev" aria-hidden="true" inert><div class="dkt-prev__in">';
			$preview = Library::with_preview(
				$module,
				$id,
				static function () use ( $module ): string {
					return Renderer::module( $module, array(), true );
				}
			);
			echo $preview; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the renderer escapes and filters its own output.
			echo '</div></div>';
			echo '<div class="dkt-meta"><div class="dkt-name"><strong>' . esc_html( $tpl['name'] ) . '</strong>';
			if ( 'pro' === $tpl['tier'] ) {
				echo ' <span class="dk-badge dk-badge--sm dk-badge--primary">Pro</span>';
			}
			if ( $on ) {
				echo ' <span class="dk-badge dk-badge--sm dk-badge--success">' . esc_html__( 'Active', 'docuknow' ) . '</span>';
			}
			echo '</div><p class="dk-muted">' . esc_html( $tpl['description'] ) . '</p>';
			if ( $usable && ! $on ) {
				echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="docuknow_template_apply" /><input type="hidden" name="module" value="' . esc_attr( $module ) . '" /><input type="hidden" name="template" value="' . esc_attr( $id ) . '" />';
				wp_nonce_field( 'docuknow_template_apply' );
				echo '<button type="submit" class="dk-btn dk-btn--primary">' . esc_html__( 'Use this template', 'docuknow' ) . '</button></form>';
			} elseif ( ! $usable ) {
				echo '<span class="dk-muted">' . esc_html__( 'Activate your DocuKnow Pro license to use this template.', 'docuknow' ) . '</span>';
			}
			echo '</div></article>';
		}
		if ( ! has_action( 'docuknow_page_docuknow-pro' ) ) {
			echo '<article class="dkt-card dkt-card--promo"><div class="dkt-meta"><div class="dkt-name"><strong>' . esc_html__( 'Four more designs with DocuKnow Pro', 'docuknow' ) . '</strong></div><p class="dk-muted">' . esc_html__( 'Pro adds four extra ready-made layouts for this part of your site.', 'docuknow' ) . '</p></div></article>';
		}
		echo '</div></section>';
	}
}
