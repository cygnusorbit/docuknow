<?php
/**
 * Template gallery for the front end: [docuknow_template_demo] shows every series (Grape, Hero, Mono,
 * Ocean, Slate...) of every module, one after another, each in its own colours, so a site owner can
 * compare them on a real page with the real theme.
 * Only people who can manage options see it, unless the docuknow_demo_public filter says otherwise.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Core\Layout;

defined( 'ABSPATH' ) || exit;

use DocuKnow\Core\Series;

final class Demo {

	/**
	 * Hook the shortcode.
	 */
	public static function init(): void {
		add_shortcode( 'docuknow_template_demo', array( self::class, 'shortcode' ) );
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
	 * Render the gallery: every series of every module, each in its own colours.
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
		$series = Series::all();
		$out    = '<div class="dk dk-demo" data-dk-scheme="auto"><nav class="dk-demo__nav" aria-label="' . esc_attr__( 'Modules', 'docuknow' ) . '">';
		foreach ( $labels as $module => $label ) {
			$out .= '<a class="dk-btn dk-btn--sm" href="#dk-demo-' . esc_attr( $module ) . '">' . esc_html( $label ) . '</a> ';
		}
		$out .= '</nav><nav class="dk-demo__nav dk-demo__packs" aria-label="' . esc_attr__( 'Series', 'docuknow' ) . '"><strong>' . esc_html__( 'Series:', 'docuknow' ) . '</strong> ';
		foreach ( $series as $id => $one ) {
			$out .= '<span class="dk-btn dk-btn--sm"><span class="dk-demo__swatch" style="background:' . esc_attr( Series::color( (string) $id ) ) . '"></span>' . esc_html( (string) $one['name'] ) . '</span> ';
		}
		$out .= '</nav>';
		foreach ( $labels as $module => $label ) {
			$out .= '<section class="dk-demo__module" id="dk-demo-' . esc_attr( $module ) . '"><h2 class="dk-demo__module-title">' . esc_html( $label ) . '</h2>';
			foreach ( $series as $id => $one ) {
				$id   = (string) $id;
				$box  = 'dk-demo-' . $module . '-' . $id;
				$out .= '<div class="dk-demo__item" id="' . esc_attr( $box ) . '"><p class="dk-demo__meta"><strong>' . esc_html( (string) $one['name'] ) . '</strong>';
				if ( 'pro' === $one['tier'] ) {
					$out .= ' <span class="dk-badge dk-badge--sm dk-badge--primary">Pro</span>';
				}
				$tpl  = (string) ( $one['series']['layouts'][ $module ] ?? '' );
				$out .= ' <code>' . esc_html( $module . '/' . sanitize_title( (string) $one['name'] ) ) . '</code> <span class="dk-muted">' . esc_html( '' !== $one['series']['tagline'] ? $one['series']['tagline'] : (string) $one['description'] ) . '</span></p>';
				if ( Series::usable( $one ) && '' !== $tpl ) {
					$out .= '<style>' . Series::preview_css( $id, '#' . $box ) . '</style>';
					$out .= Series::with_preview(
						$module,
						$id,
						static function () use ( $module ): string {
							return Renderer::module( $module, array(), true );
						}
					);
				} else {
					$out .= '<p class="dk-muted">' . esc_html__( 'This series needs DocuKnow Pro.', 'docuknow' ) . '</p>';
				}
				$out .= '</div>';
			}
			$out .= '</section>';
		}
		return $out . '</div>';
	}
}
