<?php
/**
 * Uninstall: always remove settings; remove content only if the owner switched it on.
 *
 * @package DocuKnow
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$docuknow_settings = get_option( 'docuknow_settings' );

if ( is_array( $docuknow_settings ) && ! empty( $docuknow_settings['delete_data'] ) ) {
	$docuknow_ids = get_posts(
		array(
			'post_type'   => array( 'dk_doc', 'dk_release', 'dk_plan', 'dk_term', 'dk_faq' ),
			'post_status' => 'any',
			'numberposts' => -1,
			'fields'      => 'ids',
		)
	);
	foreach ( $docuknow_ids as $docuknow_id ) {
		wp_delete_post( $docuknow_id, true );
	}
	foreach ( array( 'dk_kb', 'dk_doc_cat', 'dk_product', 'dk_plan_group' ) as $docuknow_tax ) {
		register_taxonomy( $docuknow_tax, 'dk_doc' );
		$docuknow_terms = get_terms(
			array(
				'taxonomy'   => $docuknow_tax,
				'hide_empty' => false,
				'fields'     => 'ids',
			)
		);
		if ( is_array( $docuknow_terms ) ) {
			foreach ( $docuknow_terms as $docuknow_term_id ) {
				wp_delete_term( (int) $docuknow_term_id, $docuknow_tax );
			}
		}
	}
}

delete_option( 'docuknow_settings' );
delete_option( 'docuknow_texts' );
delete_option( 'docuknow_version' );
delete_option( 'docuknow_flush' );
delete_option( 'docuknow_rewrite_v' );
delete_option( 'docuknow_products_v' );
delete_option( 'docuknow_plan_products_v' );
delete_option( 'docuknow_plan_products_v2' );
delete_option( 'docuknow_templates' );
delete_option( 'docuknow_series' );
delete_option( 'docuknow_series_opts' );
delete_option( 'docuknow_series_colors' );
delete_option( 'docuknow_demo' );
delete_option( 'docuknow_features' );
delete_option( 'docuknow_mcp' );
delete_option( 'docuknow_stats_v' );
wp_clear_scheduled_hook( 'docuknow_stats_prune' );
delete_option( 'docuknow_stale' );
delete_option( 'docuknow_slug_prev' );
delete_option( 'docuknow_slug_used' );
wp_clear_scheduled_hook( 'docuknow_stale_remind' );
if ( is_array( $docuknow_settings ) && ! empty( $docuknow_settings['delete_data'] ) ) {
	global $wpdb;
	$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . 'dk_stats' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.DirectDatabaseQuery.SchemaChange -- own table, uninstall.
}
delete_transient( 'docuknow_incompat' );
