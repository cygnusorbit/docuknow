<?php
/**
 * Server render for the docuknow/docs block.
 *
 * @var array $attributes Block attributes.
 *
 * @package DocuKnow
 */

defined( 'ABSPATH' ) || exit;

$docuknow_kb = isset( $attributes['kb'] ) ? sanitize_title( (string) $attributes['kb'] ) : '';

echo wp_kses(
	\DocuKnow\Core\Layout\Renderer::module( 'docs', array( 'kb' => $docuknow_kb ) ),
	\DocuKnow\Core\Layout\Renderer::allowed_html()
);
