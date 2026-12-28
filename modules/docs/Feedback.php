<?php
/**
 * "Was this helpful?" votes. One vote per visitor per doc per day (hashed, never stored raw).
 *
 * @package DocuKnow
 */

namespace DocuKnow\Modules\Docs;

defined( 'ABSPATH' ) || exit;

final class Feedback {

	public const YES = 'docuknow_helpful_yes';
	public const NO  = 'docuknow_helpful_no';

	/**
	 * Hook registration.
	 */
	public static function init(): void {
		add_action( 'rest_api_init', array( self::class, 'routes' ) );
	}

	/**
	 * Register POST docuknow/v1/feedback.
	 */
	public static function routes(): void {
		register_rest_route(
			'docuknow/v1',
			'/feedback',
			array(
				'methods'             => 'POST',
				'callback'            => array( self::class, 'handle' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'id'      => array(
						'type'              => 'integer',
						'required'          => true,
						'sanitize_callback' => 'absint',
					),
					'helpful' => array(
						'type'              => 'boolean',
						'required'          => true,
						'sanitize_callback' => 'rest_sanitize_boolean',
					),
				),
			)
		);
	}

	/**
	 * Record one vote.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public static function handle( \WP_REST_Request $request ) {
		$id   = (int) $request->get_param( 'id' );
		$post = get_post( $id );
		if ( ! $post || Components::POST_TYPE !== $post->post_type || 'publish' !== $post->post_status || '' !== $post->post_password ) {
			return new \WP_Error( 'docuknow_not_found', __( 'Doc not found.', 'docuknow' ), array( 'status' => 404 ) );
		}
		$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$key = 'docuknow_fb_' . md5( $id . '|' . $ip . '|' . wp_salt( 'nonce' ) );
		if ( get_transient( $key ) ) {
			return new \WP_Error( 'docuknow_voted', __( 'Thanks, you already voted.', 'docuknow' ), array( 'status' => 429 ) );
		}
		set_transient( $key, 1, DAY_IN_SECONDS );
		$meta = $request->get_param( 'helpful' ) ? self::YES : self::NO;
		update_post_meta( $id, $meta, (int) get_post_meta( $id, $meta, true ) + 1 );
		do_action( 'docuknow_feedback', $id, self::YES === $meta );
		return new \WP_REST_Response( array( 'ok' => true ), 200 );
	}

	/**
	 * Vote counts for a doc.
	 *
	 * @param int $id Post ID.
	 * @return array{yes:int,no:int}
	 */
	public static function counts( int $id ): array {
		return array(
			'yes' => (int) get_post_meta( $id, self::YES, true ),
			'no'  => (int) get_post_meta( $id, self::NO, true ),
		);
	}
}
