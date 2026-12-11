<?php
/**
 * Docs module: post type "dk_doc", knowledge base and category taxonomies, optional cross-module link fields,
 * components, shortcode and block.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Modules\Docs;

use DocuKnow\Core\Layout\Renderer;
use DocuKnow\Core\Modules;

defined( 'ABSPATH' ) || exit;

final class Module {

	/**
	 * Add the module to the registry (called while the plugin boots).
	 */
	public static function register(): void {
		Modules::register(
			array(
				'id'       => 'docs',
				'name'     => 'Docs',
				'api'      => DOCUKNOW_API_VERSION,
				'min_core' => '0.1.0',
				'init'     => array( self::class, 'init' ),
			)
		);
	}

	/**
	 * Start the module on 'init'.
	 */
	public static function init(): void {
		add_action( 'template_redirect', array( self::class, 'old_base_redirect' ), 1 );
		self::register_types();
		self::register_meta();
		Components::register();
		Search::init();
		Feedback::init();
		AiReady::init();
		Faq::init();
		Single::init();
		Review::init();
		StaleRule::init();
		GlossaryKb::init();
		Kb::init();
		CategoryPage::init();
		Archive::init();
		Board::init();
		FindReplace::init();
		CategoriesPage::init();
		GlossaryPage::init();
		FaqPage::init();
		GlossarySuggest::init();
		Product::init();
		Glossary::init();
		Attachments::init();
		Patterns::init();
		\DocuKnow\Modules\Elementor\Loader::init();
		add_filter( 'pre_insert_term', array( self::class, 'limit_kb' ), 10, 2 );
		add_shortcode( 'docuknow_docs', array( self::class, 'shortcode' ) );
		if ( is_readable( DOCUKNOW_DIR . 'blocks/docs/block.json' ) ) {
			register_block_type( DOCUKNOW_DIR . 'blocks/docs' );
		}
	}

	/**
	 * Free sites keep one knowledge base; Pro allows more.
	 *
	 * @param mixed  $term     Term name.
	 * @param string $taxonomy Taxonomy.
	 * @return mixed
	 */
	public static function limit_kb( $term, $taxonomy ) {
		if ( Components::TAX_KB !== $taxonomy || \DocuKnow\Core\License::can( 'multi_kb' ) ) {
			return $term;
		}
		$count = wp_count_terms(
			array(
				'taxonomy'   => Components::TAX_KB,
				'hide_empty' => false,
			)
		);
		if ( ! is_wp_error( $count ) && (int) $count >= 1 ) {
			return new \WP_Error( 'docuknow_kb_limit', __( 'The free version has one knowledge base. DocuKnow Pro allows more.', 'docuknow' ) );
		}
		return $term;
	}

	/**
	 * Avoid the /docs/ clash: when another documentation plugin already owns the slug,
	 * use "documentation" so doc links resolve. Flushes rewrites once when it changes.
	 *
	 * @param string $slug Wanted slug.
	 */
	private static function docuknow_effective_slug( string $slug ): string {
		if ( 'docs' === $slug ) {
			$active = (array) get_option( 'active_plugins', array() );
			$taken  = post_type_exists( 'docs' ) || defined( 'BETTERDOCS_VERSION' );
			foreach ( $active as $p ) {
				if ( 0 === strpos( (string) $p, 'betterdocs' ) || 0 === strpos( (string) $p, 'heroic-' ) ) {
					$taken = true;
				}
			}
			if ( $taken ) {
				$slug = 'documentation';
			}
		}
		$used = (string) get_option( 'docuknow_slug_used' );
		if ( $used !== $slug ) {
			if ( '' !== $used ) {
				update_option( 'docuknow_slug_prev', $used );
			}
			update_option( 'docuknow_slug_used', $slug );
			update_option( 'docuknow_flush', 1 );
		}
		return $slug;
	}

	/**
	 * After the docs base changed, send 404s under the old base to the same address under the new base.
	 */
	public static function old_base_redirect(): void {
		if ( ! is_404() ) {
			return;
		}
		$old = sanitize_title( (string) get_option( 'docuknow_slug_prev' ) );
		$new = sanitize_title( (string) get_option( 'docuknow_slug_used' ) );
		if ( '' === $old || '' === $new || $old === $new ) {
			return;
		}
		$home = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
		$path = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH ) : '';
		$rest = '' !== $home && 0 === strpos( $path, $home ) ? substr( $path, strlen( $home ) ) : ltrim( $path, '/' );
		if ( $rest !== $old && 0 !== strpos( $rest, $old . '/' ) ) {
			return;
		}
		$query = isset( $_SERVER['QUERY_STRING'] ) && '' !== $_SERVER['QUERY_STRING'] ? '?' . sanitize_text_field( wp_unslash( $_SERVER['QUERY_STRING'] ) ) : '';
		wp_safe_redirect( home_url( '/' . $new . substr( $rest, strlen( $old ) ) ) . $query, 301 );
		exit;
	}

	/**
	 * Post type and taxonomies. Knowledge bases are a taxonomy on the same post type.
	 */
	private static function register_types(): void {
		$slug = sanitize_title( (string) apply_filters( 'docuknow_docs_slug', 'docs' ) );
		$slug = '' === $slug ? 'docs' : $slug;
		$slug = self::docuknow_effective_slug( $slug );

		register_post_type(
			Components::POST_TYPE,
			array(
				'labels'        => array(
					'name'          => __( 'Documentations', 'docuknow' ),
					'singular_name' => __( 'Doc', 'docuknow' ),
					'add_new_item'  => __( 'Add new doc', 'docuknow' ),
					'edit_item'     => __( 'Edit doc', 'docuknow' ),
					'view_item'     => __( 'View doc', 'docuknow' ),
					'search_items'  => __( 'Search documentations', 'docuknow' ),
					'not_found'     => __( 'No documentations found', 'docuknow' ),
					'all_items'     => __( 'Documentations', 'docuknow' ),
				),
				'public'        => true,
				'show_in_rest'  => true,
				'show_in_menu'  => 'docuknow',
				'has_archive'   => $slug,
				'rewrite'       => array(
					'slug'       => $slug,
					'with_front' => false,
				),
				'supports'      => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions', 'author', 'page-attributes', 'custom-fields' ),
				'menu_icon'     => 'dashicons-media-document',
			)
		);

		register_taxonomy(
			Components::TAX_KB,
			Components::POST_TYPE,
			array(
				'labels'            => array(
					'name'          => __( 'Knowledge bases', 'docuknow' ),
					'singular_name' => __( 'Knowledge base', 'docuknow' ),
				),
				'hierarchical'      => false,
				'public'            => true,
				'show_in_rest'      => true,
				'show_admin_column' => true,
				'rewrite'           => array( 'slug' => 'knowledge-base' ),
			)
		);

		register_taxonomy(
			Components::TAX_CAT,
			Components::POST_TYPE,
			array(
				'labels'            => array(
					'name'          => __( 'Doc categories', 'docuknow' ),
					'singular_name' => __( 'Doc category', 'docuknow' ),
				),
				'hierarchical'      => true,
				'public'            => true,
				'show_in_rest'      => true,
				'show_admin_column' => true,
				'rewrite'           => array( 'slug' => 'doc-category' ),
			)
		);
	}

	/**
	 * Optional links between modules. Empty means the module works on its own.
	 */
	private static function register_meta(): void {
		register_post_meta(
			Components::POST_TYPE,
			'dk_linked_release',
			array(
				'type'              => 'integer',
				'single'            => true,
				'default'           => 0,
				'show_in_rest'      => true,
				'sanitize_callback' => 'absint',
				'auth_callback'     => static function (): bool {
					return current_user_can( 'edit_posts' );
				},
			)
		);
		register_term_meta(
			Components::TAX_KB,
			'dk_linked_to',
			array(
				'type'              => 'string',
				'single'            => true,
				'default'           => '',
				'show_in_rest'      => true,
				'sanitize_callback' => array( self::class, 'sanitize_link' ),
				'auth_callback'     => static function (): bool {
					return current_user_can( 'manage_categories' );
				},
			)
		);
	}

	/**
	 * A container link looks like "changelog:12" or "pricing:7". Anything else becomes empty.
	 *
	 * @param mixed $value Raw value.
	 */
	public static function sanitize_link( $value ): string {
		$value = is_string( $value ) ? trim( $value ) : '';
		return preg_match( '/^(changelog|pricing):[1-9]\d{0,9}$/', $value ) ? $value : '';
	}

	/**
	 * [docuknow_docs kb="slug"]
	 *
	 * @param array|string $atts Attributes.
	 */
	public static function shortcode( $atts ): string {
		$atts    = shortcode_atts(
			array(
				'kb'      => '',
				'product' => '',
			),
			Product::short_form( $atts ),
			'docuknow_docs'
		);
		$product = sanitize_title( (string) $atts['product'] );
		return Product::scope(
			$product,
			static function () use ( $atts, $product ): string {
				return Renderer::module(
					'docs',
					array(
						'kb'      => sanitize_title( (string) $atts['kb'] ),
						'product' => $product,
					)
				);
			}
		);
	}
}
