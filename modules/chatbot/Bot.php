<?php
/**
 * Chatbot without AI. Shortcode [docuknow_chatbot] and the public question route.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Modules\Chatbot;

use DocuKnow\Core\Assets;
use DocuKnow\Core\Series;

defined( 'ABSPATH' ) || exit;

final class Bot {

	/**
	 * Hook registration.
	 */
	public static function init(): void {
		add_shortcode( 'docuknow_chatbot', array( self::class, 'shortcode' ) );
		add_action( 'rest_api_init', array( self::class, 'routes' ) );
		Settings::init();
	}

	/**
	 * POST docuknow/v1/ask.
	 */
	public static function routes(): void {
		register_rest_route(
			'docuknow/v1',
			'/ask',
			array(
				'methods'             => 'POST',
				'callback'            => array( self::class, 'ask' ),
				'permission_callback' => '__return_true', // Public, read only; limited by rate and size.
				'args'                => array(
					'q' => array( 'type' => 'string', 'required' => true ),
				),
			)
		);
	}

	/**
	 * Answer one question.
	 *
	 * @param \WP_REST_Request $req Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public static function ask( \WP_REST_Request $req ) {
		if ( ! Settings::get()['on'] ) {
			return new \WP_Error( 'docuknow_chat_off', __( 'The chatbot is off.', 'docuknow' ), array( 'status' => 403 ) );
		}
		$q = trim( (string) preg_replace( '/\s+/', ' ', wp_strip_all_tags( (string) $req->get_param( 'q' ) ) ) );
		if ( '' === $q || strlen( $q ) > 600 ) {
			return new \WP_Error( 'docuknow_chat_q', __( 'Ask a short question.', 'docuknow' ), array( 'status' => 400 ) );
		}
		$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$key = 'docuknow_chat_rl_' . md5( wp_salt() . $ip );
		$n   = (int) get_transient( $key );
		if ( $n >= 30 ) {
			return new \WP_Error( 'docuknow_chat_rate', __( 'Too many questions. Please wait a few minutes.', 'docuknow' ), array( 'status' => 429 ) );
		}
		set_transient( $key, $n + 1, 10 * MINUTE_IN_SECONDS );

		$items = Content::find( Matcher::terms( $q ) );
		foreach ( $items as &$item ) {
			unset( $item['score'] );
		}
		unset( $item );
		return rest_ensure_response(
			array(
				'found'  => (bool) $items,
				'answer' => $items ? $items[0] : null,
				'more'   => array_values( array_filter( array_slice( $items, 1 ), static fn( array $i ): bool => '' !== $i['url'] ) ),
			)
		);
	}

	/**
	 * The chat box.
	 */
	public static function shortcode(): string {
		$s = Settings::get();
		if ( ! $s['on'] ) {
			return '';
		}
		Assets::enqueue();
		wp_enqueue_style( 'docuknow-chatbot', DOCUKNOW_URL . 'assets/css/chatbot.css', array(), Assets::ver( 'assets/css/chatbot.css' ) );
		wp_enqueue_script( 'docuknow-chatbot', DOCUKNOW_URL . 'assets/js/chatbot.js', array(), Assets::ver( 'assets/js/chatbot.js' ), true );
		wp_localize_script(
			'docuknow-chatbot',
			'docuknowChatbot',
			array(
				'url'     => esc_url_raw( rest_url( 'docuknow/v1/ask' ) ),
				'who'     => get_current_user_id(),
				'working' => __( 'Looking in the docs…', 'docuknow' ),
				'none'    => __( 'I could not find that. Try other words.', 'docuknow' ),
				'error'   => __( 'Something went wrong. Please try again.', 'docuknow' ),
				'read'    => __( 'Read more', 'docuknow' ),
				'also'    => __( 'See also:', 'docuknow' ),
			)
		);
		$chips = '';
		foreach ( $s['questions'] as $question ) {
			$chips .= '<button type="button" class="dkcb__chip" data-dkcb-q>' . esc_html( $question ) . '</button>';
		}
		static $count = 0;
		$id = 'dkcb-q-' . ( ++$count );
		return '<div class="dk dkcb' . Series::root_class( 'docs' ) . '" data-dk-module="docs" data-dk-scheme="auto" data-dkcb>'
			. '<div class="dkcb__log" data-dkcb-log aria-live="polite"></div>'
			. ( $chips ? '<div class="dkcb__chips">' . $chips . '</div>' : '' )
			. '<form class="dkcb__form" data-dkcb-form><label class="screen-reader-text" for="' . esc_attr( $id ) . '">' . esc_html__( 'Ask a question', 'docuknow' ) . '</label><input id="' . esc_attr( $id ) . '" type="text" maxlength="200" autocomplete="off" placeholder="' . esc_attr__( 'Ask a question', 'docuknow' ) . '" /><button type="submit">' . esc_html__( 'Ask', 'docuknow' ) . '</button></form></div>';
	}
}
