<?php
/**
 * Server render for the docuknow/docs block.
 *
 * @var array $attributes Block attributes.
 *
 * @package DocuKnow
 */

defined( 'ABSPATH' ) || exit;

$docuknow_product = isset( $attributes['product'] ) ? sanitize_title( (string) $attributes['product'] ) : '';
$docuknow_kb      = isset( $attributes['kb'] ) ? sanitize_title( (string) $attributes['kb'] ) : '';

echo wp_kses(
	\DocuKnow\Modules\Docs\Product::scope(
		$docuknow_product,
		static function () use ( $docuknow_product, $docuknow_kb ): string {
			return \DocuKnow\Core\Layout\Renderer::module( 'docs', array(
				'kb'      => $docuknow_kb,
				'product' => $docuknow_product,
			) );
		}
	),
	\DocuKnow\Core\Layout\Renderer::allowed_html()
);
