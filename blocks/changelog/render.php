<?php
/**
 * Server render for the docuknow/changelog block.
 *
 * @var array $attributes Block attributes.
 *
 * @package DocuKnow
 */

defined( 'ABSPATH' ) || exit;

$docuknow_limit = isset( $attributes['limit'] ) ? max( 1, min( 50, (int) $attributes['limit'] ) ) : 10;

echo wp_kses(
	\DocuKnow\Core\Layout\Renderer::module( 'changelog', array( 'limit' => $docuknow_limit ) ),
	\DocuKnow\Core\Layout\Renderer::allowed_html()
);
