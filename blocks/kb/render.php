<?php
/**
 * Server render for the docuknow/kb block.
 *
 * @package DocuKnow
 */

defined( 'ABSPATH' ) || exit;

echo wp_kses(
	\DocuKnow\Core\Layout\Renderer::module( 'kb' ),
	\DocuKnow\Core\Layout\Renderer::allowed_html()
);
