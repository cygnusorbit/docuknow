<?php
/**
 * Knowledge base landing: a card per knowledge base, shortcode [docuknow_kb] and block docuknow/kb.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Modules\Docs;

use DocuKnow\Core\Icons;
use DocuKnow\Core\Layout\Components as Registry;
use DocuKnow\Core\Layout\Renderer;

defined( 'ABSPATH' ) || exit;

final class Kb {

	/**
	 * Hook registration (called on 'init').
	 */
	public static function init(): void {
		Registry::register( 'kb.grid', array( self::class, 'grid' ) );
		add_shortcode( 'docuknow_kb', array( self::class, 'shortcode' ) );
		if ( is_readable( DOCUKNOW_DIR . 'blocks/kb/block.json' ) ) {
			register_block_type( DOCUKNOW_DIR . 'blocks/kb' );
		}
	}

	/**
	 * [docuknow_kb]
	 */
	public static function shortcode( $atts = array() ): string {
		$atts    = shortcode_atts( array( 'product' => '' ), Product::short_form( $atts ), 'docuknow_kb' );
		$product = sanitize_title( (string) $atts['product'] );
		return Product::scope(
			$product,
			static function () use ( $product ): string {
				return Renderer::module( 'kb', array( 'product' => $product ) );
			}
		);
	}

	/**
	 * Card per knowledge base. With a "kb" argument the docs of that knowledge base are listed instead.
	 *
	 * @param array $props Props.
	 * @param array $ctx   Context.
	 */
	public static function grid( array $props, array $ctx ): string {
		unset( $props );
		$kb = isset( $ctx['args']['kb'] ) ? sanitize_title( (string) $ctx['args']['kb'] ) : '';
		if ( '' !== $kb ) {
			return Components::categories( array(), $ctx );
		}
		$terms = get_terms(
			array(
				'taxonomy'   => Components::TAX_KB,
				'hide_empty' => false,
			)
		);
		if ( is_wp_error( $terms ) || ! $terms ) {
			return ! empty( $ctx['sample'] ) ? '<p class="dk-sample-note">' . esc_html__( 'Sample content', 'docuknow' ) . '</p><div class="dk-kbgrid"><div class="dk-card"><div class="dk-card__body"><h3 class="dk-cat__title">' . esc_html__( 'Product guide', 'docuknow' ) . '</h3><p class="dk-muted">' . esc_html__( 'A knowledge base groups documentations for one product or topic.', 'docuknow' ) . '</p></div></div></div>' : '<p class="dk-muted">' . esc_html__( 'No knowledge bases yet.', 'docuknow' ) . '</p>';
		}
		$html = '<div class="dk-kbgrid">';
		foreach ( $terms as $term ) {
			$url   = get_term_link( $term );
			$title = esc_html( $term->name );
			if ( ! is_wp_error( $url ) ) {
				$title = '<a href="' . esc_url( $url ) . '">' . $title . '</a>';
			}
			/* translators: %d: number of docs. */
			$count = sprintf( _n( '%d doc', '%d documentations', (int) $term->count, 'docuknow' ), (int) $term->count );
			$html .= '<div class="dk-kbcard dk-card"><div class="dk-card__body"><div class="dk-cat__head"><span class="dk-cat__icon">' . Icons::get( \DocuKnow\Core\Series::icon( 'kb' ) ) . '</span><div class="dk-cat__text"><h3 class="dk-cat__title">' . $title . '</h3><span class="dk-cat__count">' . esc_html( $count ) . '</span></div></div>';
			if ( '' !== trim( (string) $term->description ) ) {
				$html .= '<p class="dk-muted">' . esc_html( wp_trim_words( wp_strip_all_tags( $term->description ), 24 ) ) . '</p>';
			}
			$html .= '</div></div>';
		}
		return $html . '</div>';
	}
}
