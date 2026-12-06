<?php
/**
 * Freemius settings. Fill in id and public_key from the Freemius dashboard, then put the SDK in vendor/freemius/.
 * While id or public_key are empty, Freemius stays off and the plugin runs normally.
 *
 * @package DocuKnow
 */

defined( 'ABSPATH' ) || exit;

return array(
	'id'                  => '',
	'slug'                => 'docuknow',
	'type'                => 'plugin',
	'public_key'          => '',
	'is_premium'          => false,
	'has_addons'          => true,
	'has_paid_plans'      => true,
	'menu'                => array(
		'slug'    => 'docuknow',
		'support' => false,
	),
);
