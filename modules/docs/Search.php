<?php
/**
 * Live search REST route. Public, read only, published docs only.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Modules\Docs;

defined( 'ABSPATH' ) || exit;

final class Search {

	/**
	 * Hook registration.
	 */
	public static function init(): void {
		add_action( 'rest_api_init', array( self::class, 'routes' ) );
	}

	/**
	 * Register GET docuknow/v1/search.
	 */
	public static function routes(): void {
		register_rest_route(
			'docuknow/v1',
			'/search',
			array(
				'methods'             => 'GET',
				'callback'            => array( self::class, 'handle' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'q'  => array(
						'type'              => 'string',
						'required'          => true,
						'sanitize_callback' => static function ( $value ): string {
							return sanitize_text_field( (string) $value );
						},
					),
					'product' => array(
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => static function ( $value ): string {
							return sanitize_title( (string) $value );
						},
					),
					'kb' => array(
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => static function ( $value ): string {
							return sanitize_title( (string) $value );
						},
					),
				),
			)
		);
	}

	/**
	 * Run the search.
	 *
	 * @param \WP_REST_Request $request Request.
	 */
	public static function handle( \WP_REST_Request $request ): \WP_REST_Response {
		$q = trim( (string) $request->get_param( 'q' ) );
		if ( strlen( $q ) < max( 1, (int) \DocuKnow\Core\Features::get( 'search_min' ) ) || strlen( $q ) > 100 ) {
			return new \WP_REST_Response( array(), 200 );
		}
		$args = array(
			'post_type'           => Components::POST_TYPE,
			'post_status'         => 'publish',
			'has_password'        => false,
			's'                   => $q,
			'posts_per_page'      => max( 1, min( 50, (int) \DocuKnow\Core\Features::get( 'search_max' ) ) ),
			'no_found_rows'       => true,
			'ignore_sticky_posts' => true,
		);
		$kb   = (string) $request->get_param( 'kb' );
		if ( '' !== $kb ) {
			$args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- scoped to one knowledge base; 8 rows.
				array(
					'taxonomy' => Components::TAX_KB,
					'field'    => 'slug',
					'terms'    => $kb,
				),
			);
		}
		$product = Product::slug_id( (string) $request->get_param( 'product' ) );
		if ( $product ) {
			$args['tax_query'] = array_merge( isset( $args['tax_query'] ) && is_array( $args['tax_query'] ) ? $args['tax_query'] : array(), Product::scope_tax( $product ) ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- scoped to one product; 8 rows.
		}
		$args = (array) apply_filters( 'docuknow_doc_query_args', $args );
		$out  = array();
		$guest = ! is_user_logged_in();
		foreach ( get_posts( $args ) as $post ) {
			if ( $guest && 1 === (int) get_post_meta( $post->ID, 'docuknow_internal', true ) ) {
				continue; // Internal docs are for logged-in users only.
			}
			$out[] = array(
				'id'      => (int) $post->ID,
				'title'   => html_entity_decode( wp_strip_all_tags( get_the_title( $post ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ),
				'url'     => (string) get_permalink( $post ),
				'excerpt' => html_entity_decode( wp_trim_words( wp_strip_all_tags( (string) get_the_excerpt( $post ) ), 16 ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ),
			);
		}
		/**
		 * A visitor's search has settled (the live search sends log=1 once typing stops). No personal data is passed.
		 *
		 * @param string $q       Search text.
		 * @param int    $count   Number of docs found.
		 * @param string $product Product slug ('' = none).
		 * @param string $kb      Knowledge base slug ('' = none).
		 */
		if ( '1' === (string) $request->get_param( 'log' ) ) {
			do_action( 'docuknow_search', $q, count( $out ), (string) $request->get_param( 'product' ), $kb );
		}
		return new \WP_REST_Response( $out, 200 );
	}
}
