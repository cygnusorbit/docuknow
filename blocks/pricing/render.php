<?php
/**
 * Server render for the docuknow/pricing block.
 *
 * @var array $attributes Block attributes.
 *
 * @package DocuKnow
 */

defined( 'ABSPATH' ) || exit;

$docuknow_product = isset( $attributes['product'] ) ? sanitize_title( (string) $attributes['product'] ) : '';

echo wp_kses(
	\DocuKnow\Modules\Docs\Product::scope(
		$docuknow_product,
		static function () use ( $docuknow_product ): string {
			return \DocuKnow\Core\Layout\Renderer::module( 'pricing', array( 'product' => $docuknow_product ) );
		}
	),
	\DocuKnow\Core\Layout\Renderer::allowed_html()
);
