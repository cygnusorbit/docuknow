<?php
/**
 * Server render for the docuknow/changelog block.
 *
 * @var array $attributes Block attributes.
 *
 * @package DocuKnow
 */

defined( 'ABSPATH' ) || exit;

$docuknow_product = isset( $attributes['product'] ) ? sanitize_title( (string) $attributes['product'] ) : '';
$docuknow_limit   = isset( $attributes['limit'] ) ? max( 1, min( 50, (int) $attributes['limit'] ) ) : 10;

echo wp_kses(
	\DocuKnow\Modules\Docs\Product::scope(
		$docuknow_product,
		static function () use ( $docuknow_product, $docuknow_limit ): string {
			return \DocuKnow\Core\Layout\Renderer::module( 'changelog', array(
				'limit'   => $docuknow_limit,
				'product' => $docuknow_product,
			) );
		}
	),
	\DocuKnow\Core\Layout\Renderer::allowed_html()
);
