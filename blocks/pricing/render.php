<?php
/**
 * Server render for the docuknow/pricing block.
 *
 * @package DocuKnow
 */

defined( 'ABSPATH' ) || exit;

echo wp_kses(
	\DocuKnow\Core\Layout\Renderer::module( 'pricing' ),
	\DocuKnow\Core\Layout\Renderer::allowed_html()
);
