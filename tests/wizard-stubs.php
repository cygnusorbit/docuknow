<?php
/**
 * Stand-ins for the WordPress functions used by Quick Setup step 2. Loaded by tests/wizard.php.
 */
namespace DocuKnow\Modules\Chatbot {
	final class Settings {
		public const OPTION = 'docuknow_chatbot';
	}
}

namespace {
	$GLOBALS['docuknow_pages']   = array();
	$GLOBALS['docuknow_options'] = array();

	class Redirected extends Exception {}

	function __( $text ) { return $text; }
	function check_admin_referer() { return true; }
	function current_user_can() { return true; }
	function get_posts( $args ) {
		return array_values( array_filter( $GLOBALS['docuknow_pages'], static function ( $p ) use ( $args ) {
			return false !== strpos( $p->post_content, $args['s'] );
		} ) );
	}
	function wp_insert_post( $data ) {
		$data['ID'] = count( $GLOBALS['docuknow_pages'] ) + 1;
		$GLOBALS['docuknow_pages'][] = (object) $data;
		return $data['ID'];
	}
	function is_wp_error() { return false; }
	function get_option( $name, $default = false ) { return $GLOBALS['docuknow_options'][ $name ] ?? $default; }
	function update_option( $name, $value ) { $GLOBALS['docuknow_options'][ $name ] = $value; return true; }
	function admin_url( $path = '' ) { return $path; }
	function add_query_arg( $args, $url ) { return $url . '?' . http_build_query( $args ); }
	function wp_safe_redirect( $url ) { throw new Redirected( $url ); }
}
