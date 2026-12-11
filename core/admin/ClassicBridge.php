<?php
/**
 * "DocuKnow UI" button on the classic WordPress list screens of DocuKnow content. It leads back to the matching DocuKnow screen.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Core\Admin;

use DocuKnow\Core\Assets;

defined( 'ABSPATH' ) || exit;

final class ClassicBridge {

	/**
	 * Post type or taxonomy => slug of the DocuKnow screen.
	 *
	 * @var array<string,string>
	 */
	private const SCREENS = array(
		'dk_doc'     => 'docuknow-docs',
		'dk_term'    => 'docuknow-glossary',
		'dk_faq'     => 'docuknow-faqs',
		'dk_release' => 'docuknow-changelog',
		'dk_plan'    => 'docuknow-pricing',
		'dk_doc_cat' => 'docuknow-categories',
		'dk_kb'      => 'docuknow-kbs',
	);

	/**
	 * Hook registration.
	 */
	public static function init(): void {
		if ( is_admin() ) {
			add_action( 'admin_enqueue_scripts', array( self::class, 'enqueue' ) );
		}
	}

	/**
	 * Add the button on list screens only.
	 */
	public static function enqueue(): void {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen ) {
			return;
		}
		$faq_form = 'post' === (string) $screen->base && 'dk_faq' === (string) $screen->post_type; // @dk-bridge-faq
		if ( ! $faq_form && ! in_array( (string) $screen->base, array( 'edit', 'edit-tags' ), true ) ) {
			return;
		}
		$key = (string) ( 'edit-tags' === $screen->base ? $screen->taxonomy : $screen->post_type );
		if ( ! isset( self::SCREENS[ $key ] ) ) {
			return;
		}
		/**
		 * Filter the slug of the DocuKnow screen that a classic list screen links to.
		 *
		 * @param string $slug Page slug.
		 * @param string $key  Post type or taxonomy.
		 */
		$slug = (string) apply_filters( 'docuknow_classic_bridge_slug', self::SCREENS[ $key ], $key );
		$url = admin_url( 'admin.php?page=' . $slug );
		if ( $faq_form ) {
			$post_id = isset( $_GET['post'] ) ? absint( wp_unslash( $_GET['post'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read only.
			$url     = add_query_arg( 'dkfaq', $post_id ? (string) $post_id : 'new', $url );
		}
		wp_enqueue_script( 'docuknow-classic-bridge', DOCUKNOW_URL . 'assets/js/classic-bridge.js', array(), Assets::ver( 'assets/js/classic-bridge.js' ), true );
		wp_localize_script(
			'docuknow-classic-bridge',
			'dkBridge',
			array(
				'url'   => $url,
				'label' => __( 'DocuKnow UI', 'docuknow' ),
			)
		);
	}
}
