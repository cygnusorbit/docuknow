<?php
/**
 * Block patterns for the Site Editor: ready pages for docs, knowledge bases, changelog and pricing.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Modules\Docs;

defined( 'ABSPATH' ) || exit;

final class Patterns {

	/**
	 * Hook registration (called on 'init').
	 */
	public static function init(): void {
		if ( ! function_exists( 'register_block_pattern' ) ) {
			return;
		}
		register_block_pattern_category( 'docuknow', array( 'label' => __( 'DocuKnow', 'docuknow' ) ) );
		$items = array(
			'docs'      => array( __( 'Documentation home', 'docuknow' ), '<!-- wp:heading {"level":1} --><h1 class="wp-block-heading">' . esc_html__( 'Documentation', 'docuknow' ) . '</h1><!-- /wp:heading --><!-- wp:docuknow/docs /-->' ),
			'kb'        => array( __( 'Knowledge bases', 'docuknow' ), '<!-- wp:heading {"level":1} --><h1 class="wp-block-heading">' . esc_html__( 'Knowledge base', 'docuknow' ) . '</h1><!-- /wp:heading --><!-- wp:docuknow/kb /-->' ),
			'changelog' => array( __( 'Changelog page', 'docuknow' ), '<!-- wp:heading {"level":1} --><h1 class="wp-block-heading">' . esc_html__( 'What is new', 'docuknow' ) . '</h1><!-- /wp:heading --><!-- wp:docuknow/changelog /-->' ),
			'pricing'   => array( __( 'Pricing page', 'docuknow' ), '<!-- wp:heading {"level":1} --><h1 class="wp-block-heading">' . esc_html__( 'Pricing', 'docuknow' ) . '</h1><!-- /wp:heading --><!-- wp:docuknow/pricing /-->' ),
		);
		foreach ( $items as $id => $item ) {
			register_block_pattern(
				'docuknow/' . $id,
				array(
					'title'      => $item[0],
					'categories' => array( 'docuknow' ),
					'content'    => $item[1],
				)
			);
		}
	}
}
