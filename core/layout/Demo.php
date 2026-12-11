<?php
/**
 * Template gallery for the front end: [docuknow_template_demo] shows every layout template of every
 * module, one after another, so a site owner can compare them on a real page with the real theme.
 * Only people who can manage options see it, unless the docuknow_demo_public filter says otherwise.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Core\Layout;

defined( 'ABSPATH' ) || exit;

final class Demo {

	/**
	 * Hook the shortcode.
	 */
	public static function init(): void {
		add_shortcode( 'docuknow_template_demo', array( self::class, 'shortcode' ) );
		add_filter(
			'docuknow_active_pack',
			static function ( $id ) {
				$pick = self::preview_pack();
				return '' !== $pick ? $pick : $id;
			},
			99
		);
	}

	/**
	 * Pack picked in the gallery switcher (admins only, view only, nothing is saved).
	 */
	private static function preview_pack(): string {
		if ( ! current_user_can( 'manage_options' ) ) {
			return '';
		}
		$id = isset( $_GET['dk_pack'] ) ? sanitize_key( wp_unslash( $_GET['dk_pack'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only preview.
		return ( '' !== $id && null !== \DocuKnow\Core\Packs::get( $id ) && \DocuKnow\Core\Packs::is_selectable( \DocuKnow\Core\Packs::get( $id ) ) ) ? $id : '';
	}

	/**
	 * Row of buttons that shows the gallery in each look pack.
	 */
	private static function pack_switcher(): string {
		$packs = \DocuKnow\Core\Packs::all( true );
		if ( count( $packs ) < 2 ) {
			return '';
		}
		$current = '' !== self::preview_pack() ? self::preview_pack() : \DocuKnow\Core\Packs::active_id();
		$base    = remove_query_arg( 'dk_pack' );
		$out     = '<nav class="dk-demo__nav dk-demo__packs" aria-label="' . esc_attr__( 'Look packs', 'docuknow' ) . '"><strong>' . esc_html__( 'Look:', 'docuknow' ) . '</strong> ';
		foreach ( $packs as $id => $pack ) {
			$name = isset( $pack['name'] ) ? (string) $pack['name'] : (string) $id;
			$out .= '<a class="dk-btn dk-btn--sm' . ( (string) $id === $current ? ' dk-btn--primary' : '' ) . '" href="' . esc_url( add_query_arg( 'dk_pack', $id, $base ) ) . '"' . ( (string) $id === $current ? ' aria-current="true"' : '' ) . '>' . esc_html( $name ) . '</a> ';
		}
		return $out . '</nav>';
	}

	/**
	 * Module labels in display order.
	 *
	 * @return array<string,string>
	 */
	private static function labels(): array {
		return array(
			'docs'      => __( 'Documentation', 'docuknow' ),
			'kb'        => __( 'Knowledge base', 'docuknow' ),
			'changelog' => __( 'Changelog', 'docuknow' ),
			'pricing'   => __( 'Pricing', 'docuknow' ),
		);
	}

	/**
	 * Render the gallery.
	 *
	 * @param array|string $atts Attributes: module (one module id) to show only that part.
	 */
	public static function shortcode( $atts = array() ): string {
		$public = (bool) apply_filters( 'docuknow_demo_public', false );
		if ( ! $public && ! current_user_can( 'manage_options' ) ) {
			return '';
		}
		$a      = shortcode_atts( array( 'module' => '' ), is_array( $atts ) ? $atts : array(), 'docuknow_template_demo' );
		$labels = self::labels();
		if ( '' !== $a['module'] && isset( $labels[ $a['module'] ] ) ) {
			$labels = array( $a['module'] => $labels[ $a['module'] ] );
		}
		$out  = '<div class="dk dk-demo" data-dk-scheme="auto"><nav class="dk-demo__nav" aria-label="' . esc_attr__( 'Templates', 'docuknow' ) . '">';
		foreach ( $labels as $module => $label ) {
			$out .= '<a class="dk-btn dk-btn--sm" href="#dk-demo-' . esc_attr( $module ) . '">' . esc_html( $label ) . '</a> ';
		}
		$out .= '</nav>';
		$out .= self::pack_switcher();
		foreach ( $labels as $module => $label ) {
			$out .= '<section class="dk-demo__module" id="dk-demo-' . esc_attr( $module ) . '"><h2 class="dk-demo__module-title">' . esc_html( $label ) . '</h2>';
			foreach ( Library::for_module( $module ) as $id => $tpl ) {
				$out .= '<div class="dk-demo__item" id="dk-demo-' . esc_attr( $module . '-' . $id ) . '"><p class="dk-demo__meta"><strong>' . esc_html( $tpl['name'] ) . '</strong>';
				if ( 'pro' === $tpl['tier'] ) {
					$out .= ' <span class="dk-badge dk-badge--sm dk-badge--primary">Pro</span>';
				}
				$out .= ' <code>' . esc_html( $module . '/' . $id ) . '</code> <span class="dk-muted">' . esc_html( (string) $tpl['description'] ) . '</span></p>';
				if ( Library::usable( $tpl ) ) {
					$out .= Library::with_preview(
						$module,
						$id,
						static function () use ( $module ): string {
							return Renderer::module( $module, array(), true );
						}
					);
				} else {
					$out .= '<p class="dk-muted">' . esc_html__( 'This template needs DocuKnow Pro.', 'docuknow' ) . '</p>';
				}
				$out .= '</div>';
			}
			$out .= '</section>';
		}
		return $out . '</div>';
	}
}
