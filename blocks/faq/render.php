<?php
/**
 * Server render for the docuknow/faq block.
 *
 * @var array $attributes Block attributes.
 *
 * @package DocuKnow
 */

defined( 'ABSPATH' ) || exit;

echo wp_kses(
	empty( $attributes['id'] )
		? \DocuKnow\Modules\Docs\Faq::all( isset( $attributes['layout'] ) ? (string) $attributes['layout'] : 'accordion' )
		: \DocuKnow\Modules\Docs\Faq::render( (int) $attributes['id'], isset( $attributes['layout'] ) ? (string) $attributes['layout'] : 'accordion' ),
	\DocuKnow\Modules\Docs\Faq::allowed_html()
);
