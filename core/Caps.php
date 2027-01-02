<?php
/**
 * Who may do what. Core always uses administrators for settings and analytics and editors for docs.
 * DocuKnow Pro can let the site owner pick the lowest role for each area (option docuknow_caps).
 *
 * @package DocuKnow
 */

namespace DocuKnow\Core;

use DocuKnow\Modules\Docs\Components;

defined( 'ABSPATH' ) || exit;

final class Caps {

	public const OPTION = 'docuknow_caps';

	/** Lowest role => the capability that role has and lower roles do not. */
	public const ROLES = array(
		'administrator' => 'manage_options',
		'editor'        => 'edit_others_posts',
		'author'        => 'publish_posts',
		'contributor'   => 'edit_posts',
	);

	private const DEFAULTS = array(
		'docs'      => 'contributor',
		'settings'  => 'administrator',
		'analytics' => 'administrator',
	);

	/**
	 * Hook registration.
	 */
	public static function init(): void {
		add_filter( 'map_meta_cap', array( self::class, 'map_docs' ), 10, 4 );
		add_filter( 'option_page_capability_docuknow', array( self::class, 'settings_cap' ) );
		add_filter( 'option_page_capability_docuknow_features', array( self::class, 'settings_cap' ) );
		add_action( 'load-post-new.php', array( self::class, 'guard_new' ) );
	}

	/**
	 * Status for a save from the list screens: switched on publishes only for users who may publish, others send it for review.
	 *
	 * @param bool $on Whether the item is switched on.
	 */
	public static function status( bool $on ): string {
		if ( ! $on ) {
			return 'draft';
		}
		return current_user_can( 'publish_posts' ) ? 'publish' : 'pending';
	}

	/**
	 * Author filter for admin lists: users who cannot edit other people's posts see only their own drafts and private items.
	 *
	 * @return int|string User ID, or an empty string for no filter.
	 */
	public static function list_author() {
		return current_user_can( 'edit_others_posts' ) ? '' : get_current_user_id();
	}

	/**
	 * REST: details of a password-protected item (changes, prices) are only for people who may edit it.
	 *
	 * @param \WP_REST_Response $response Response.
	 * @param \WP_Post          $post     Post.
	 */
	public static function rest_protect( $response, $post ) {
		if ( '' !== $post->post_password && ! current_user_can( 'edit_post', $post->ID ) ) {
			$data = (array) $response->get_data();
			unset( $data['meta'] );
			$response->set_data( $data );
		}
		return $response;
	}

	/**
	 * Lowest role chosen for an area, or its default.
	 *
	 * @param string $area docs, settings or analytics.
	 */
	public static function role( string $area ): string {
		$def = self::DEFAULTS[ $area ] ?? 'administrator';
		$opt  = get_option( self::OPTION, array() );
		$role = is_array( $opt ) && isset( $opt[ $area ] ) ? (string) $opt[ $area ] : $def;
		return isset( self::ROLES[ $role ] ) ? $role : $def;
	}

	/**
	 * Capability a user needs for an area.
	 *
	 * @param string $area docs, settings or analytics.
	 */
	public static function get( string $area ): string {
		$cap = self::ROLES[ self::role( $area ) ];
		return (string) apply_filters( 'docuknow_cap_' . $area, $cap );
	}

	/**
	 * Capability for options.php when saving DocuKnow settings.
	 */
	public static function settings_cap(): string {
		return self::get( 'settings' );
	}

	/**
	 * Keep users below the chosen role from changing existing docs.
	 *
	 * @param string[] $caps    Required primitive caps.
	 * @param string   $cap     Meta cap.
	 * @param int      $user_id User.
	 * @param array    $args    Args (post id first).
	 * @return string[]
	 */
	public static function map_docs( $caps, $cap, $user_id, $args ) {
		if ( ! in_array( $cap, array( 'edit_post', 'delete_post', 'publish_post' ), true ) || empty( $args[0] ) ) {
			return $caps;
		}
		if ( Components::POST_TYPE !== get_post_type( (int) $args[0] ) || 'contributor' === self::role( 'docs' ) ) {
			return $caps;
		}
		return user_can( (int) $user_id, self::get( 'docs' ) ) ? $caps : array( 'do_not_allow' );
	}

	/**
	 * Block the new-doc screen for users below the chosen role.
	 */
	public static function guard_new(): void {
		$type = isset( $_GET['post_type'] ) ? sanitize_key( wp_unslash( $_GET['post_type'] ) ) : 'post'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read only.
		if ( Components::POST_TYPE === $type && ! current_user_can( self::get( 'docs' ) ) ) {
			wp_die( esc_html__( 'You do not have permission to add docs.', 'docuknow' ), '', array( 'response' => 403 ) );
		}
	}
}
