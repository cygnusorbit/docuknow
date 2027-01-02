<?php
/**
 * Changelog module: releases (post type docuknow_release) with version, date and a typed change list.
 * Shortcode [docuknow_changelog limit="10"], block docuknow/changelog, RSS feed /feed/docuknow-changelog.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Modules\Changelog;

use DocuKnow\Core\Icons;
use DocuKnow\Core\Layout\Components as Registry;
use DocuKnow\Core\Layout\Renderer;
use DocuKnow\Core\Modules;
use DocuKnow\Modules\Docs\Review;

defined( 'ABSPATH' ) || exit;

final class Module {

	public const POST_TYPE = 'docuknow_release';
	public const VERSION   = 'docuknow_version';
	public const DATE      = 'docuknow_release_date';
	public const CHANGES   = 'docuknow_changes_text';
	private const NONCE    = 'docuknow_release';

	/**
	 * Add the module to the registry.
	 */
	public static function register(): void {
		add_action( 'widgets_init', array( self::class, 'widgets' ) );
		Modules::register(
			array(
				'id'       => 'changelog',
				'name'     => 'Changelog',
				'api'      => DOCUKNOW_API_VERSION,
				'min_core' => '0.1.0',
				'init'     => array( self::class, 'init' ),
			)
		);
	}

	/**
	 * Register the What's new widget.
	 */
	public static function widgets(): void {
		register_widget( Widget::class );
	}

	/**
	 * Start the module on 'init'.
	 */
	public static function init(): void {
		ChangelogPage::init();
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'       => array(
					'name'          => __( 'Releases', 'docuknow' ),
					'singular_name' => __( 'Release', 'docuknow' ),
					'add_new_item'  => __( 'Add release', 'docuknow' ),
					'edit_item'     => __( 'Edit release', 'docuknow' ),
					'all_items'     => __( 'Changelog', 'docuknow' ),
				),
				'public'       => true,
				'show_in_rest' => true,
				'show_in_menu' => 'docuknow',
				'has_archive'  => 'changelog',
				'rewrite'      => array(
					'slug'       => 'changelog',
					'with_front' => false,
				),
				'supports'     => array( 'title', 'editor', 'revisions', 'custom-fields' ),
				'menu_icon'    => 'dashicons-megaphone',
			)
		);
		Products::register();
		self::register_meta();
		Registry::register( 'changelog.list', array( self::class, 'component' ) );
		add_shortcode( 'docuknow_changelog', array( self::class, 'shortcode' ) );
		add_filter( 'the_content', array( self::class, 'single' ), 20 );
		add_filter( 'rest_prepare_' . self::POST_TYPE, array( \DocuKnow\Core\Caps::class, 'rest_protect' ), 10, 2 );
		add_feed( 'docuknow-changelog', array( Feed::class, 'output' ) );
		if ( is_readable( DOCUKNOW_DIR . 'blocks/changelog/block.json' ) ) {
			register_block_type( DOCUKNOW_DIR . 'blocks/changelog' );
		}
		if ( '0.4' !== get_option( 'docuknow_rewrite_v' ) ) {
			update_option( 'docuknow_rewrite_v', '0.4', false );
			update_option( 'docuknow_flush', 1, false );
		}
		if ( is_admin() ) {
			add_action( 'add_meta_boxes_' . self::POST_TYPE, array( self::class, 'add_box' ) );
			add_action( 'save_post_' . self::POST_TYPE, array( self::class, 'save' ) );
		}
	}

	/**
	 * Post meta.
	 */
	private static function register_meta(): void {
		$auth = static function (): bool {
			return current_user_can( 'edit_posts' );
		};
		register_post_meta(
			self::POST_TYPE,
			self::VERSION,
			array(
				'type'              => 'string',
				'single'            => true,
				'show_in_rest'      => true,
				'sanitize_callback' => array( Parser::class, 'clean_version' ),
				'auth_callback'     => $auth,
			)
		);
		register_post_meta(
			self::POST_TYPE,
			self::DATE,
			array(
				'type'              => 'string',
				'single'            => true,
				'show_in_rest'      => true,
				'sanitize_callback' => array( Review::class, 'clean_date' ),
				'auth_callback'     => $auth,
			)
		);
		register_post_meta(
			self::POST_TYPE,
			self::CHANGES,
			array(
				'type'              => 'string',
				'single'            => true,
				'show_in_rest'      => true,
				'sanitize_callback' => 'sanitize_textarea_field',
				'auth_callback'     => $auth,
			)
		);
	}

	/**
	 * Meta box.
	 */
	public static function add_box(): void {
		add_meta_box( 'docuknow_release', __( 'Release details', 'docuknow' ), array( self::class, 'render_box' ), self::POST_TYPE, 'normal', 'high' );
	}

	/**
	 * Meta box output.
	 *
	 * @param \WP_Post $post Release.
	 */
	public static function render_box( \WP_Post $post ): void {
		wp_nonce_field( self::NONCE, self::NONCE . '_nonce' );
		$date = (string) get_post_meta( $post->ID, self::DATE, true );
		echo '<p><label for="docuknow_version">' . esc_html__( 'Version', 'docuknow' ) . '</label><br /><input type="text" id="docuknow_version" name="docuknow_version" value="' . esc_attr( (string) get_post_meta( $post->ID, self::VERSION, true ) ) . '" placeholder="1.2.0" /></p>';
		echo '<p><label for="docuknow_release_date">' . esc_html__( 'Release date', 'docuknow' ) . '</label><br /><input type="date" id="docuknow_release_date" name="docuknow_release_date" value="' . esc_attr( $date ) . '" /></p>';
		echo '<p><label for="docuknow_changes_text">' . esc_html__( 'Changes (one per line: new, improved, fixed, security or removed, then a colon)', 'docuknow' ) . '</label><br />';
		echo '<textarea class="large-text" rows="8" id="docuknow_changes_text" name="docuknow_changes_text" placeholder="new: Added dark mode&#10;fixed: Search no longer hangs">' . esc_textarea( (string) get_post_meta( $post->ID, self::CHANGES, true ) ) . '</textarea></p>';
	}

	/**
	 * Save the meta box.
	 *
	 * @param int $post_id Post ID.
	 */
	public static function save( int $post_id ): void {
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
			return;
		}
		$nonce = isset( $_POST[ self::NONCE . '_nonce' ] ) ? sanitize_text_field( wp_unslash( $_POST[ self::NONCE . '_nonce' ] ) ) : '';
		if ( '' === $nonce || ! wp_verify_nonce( $nonce, self::NONCE ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$version = isset( $_POST['docuknow_version'] ) ? Parser::clean_version( sanitize_text_field( wp_unslash( $_POST['docuknow_version'] ) ) ) : '';
		$date    = isset( $_POST['docuknow_release_date'] ) ? Review::clean_date( sanitize_text_field( wp_unslash( $_POST['docuknow_release_date'] ) ) ) : '';
		$changes = isset( $_POST['docuknow_changes_text'] ) ? sanitize_textarea_field( wp_unslash( $_POST['docuknow_changes_text'] ) ) : '';
		if ( '' === $date ) {
			$date = (string) get_post_time( 'Y-m-d', false, $post_id );
		}
		update_post_meta( $post_id, self::VERSION, $version );
		update_post_meta( $post_id, self::DATE, $date );
		update_post_meta( $post_id, self::CHANGES, $changes );
	}

	/**
	 * [docuknow_changelog limit="10"]
	 *
	 * @param array|string $atts Attributes.
	 */
	public static function shortcode( $atts ): string {
		$atts = shortcode_atts( array( 'limit' => 0, 'product' => '' ), self::short_form( $atts ), 'docuknow_changelog' );
		return Renderer::module( 'changelog', array( 'limit' => max( 0, min( 500, (int) $atts['limit'] ) ), 'product' => sanitize_title( (string) $atts['product'] ) ) );
	}


	/**
	 * Turn the short form [docuknow_changelog="my-product"] into a product attribute.
	 *
	 * @param mixed $atts Raw shortcode attributes.
	 */
	private static function short_form( $atts ): array {
		$atts = is_array( $atts ) ? $atts : array();
		if ( isset( $atts[0] ) && empty( $atts['product'] ) ) {
			$atts['product'] = trim( (string) $atts[0], "=\"' \t" );
		}
		return $atts;
	}

	/**
	 * Newest releases.
	 *
	 * @param int    $limit   Maximum releases.
	 * @param string $product Optional product slug.
	 * @return \WP_Post[]
	 */
	public static function releases( int $limit, string $product = '' ): array {
		$query = array(
			'post_type'           => self::POST_TYPE,
			'post_status'         => 'publish',
			'has_password'        => false,
			'posts_per_page'      => $limit > 0 ? $limit : -1,
			'no_found_rows'       => true,
			'ignore_sticky_posts' => true,
			'meta_key'            => self::DATE, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- ordering, max 50 rows.
			'orderby'             => array(
				'menu_order' => 'ASC',
				'meta_value' => 'DESC', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- ordering, max 50 rows.
			),
		);
		if ( '' !== $product ) {
			$query['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- one product, max 50 rows.
				array(
					'taxonomy' => Products::TAX,
					'field'    => 'slug',
					'terms'    => array( sanitize_title( $product ) ),
				),
			);
		}
		$posts = get_posts( $query );
		return is_array( $posts ) ? $posts : array();
	}

	/**
	 * Badge class for a change type.
	 *
	 * @param string $type Type.
	 */
	public static function badge( string $type ): string {
		$map = array(
			'new'      => 'dk-badge--success',
			'improved' => 'dk-badge--info',
			'fixed'    => 'dk-badge--warning',
			'security' => 'dk-badge--danger',
			'removed'  => 'dk-badge--secondary',
		);
		return $map[ $type ] ?? 'dk-badge--secondary';
	}

	/**
	 * Typed change list HTML.
	 *
	 * @param int $post_id Release ID.
	 */
	public static function changes_html( int $post_id ): string {
		$changes = Parser::parse( (string) get_post_meta( $post_id, self::CHANGES, true ) );
		if ( ! $changes ) {
			return '';
		}
		$html = '<ul class="dk-changes">';
		foreach ( $changes as $c ) {
			$html .= '<li><span class="dk-badge dk-badge--sm dk-badge--outline ' . esc_attr( self::badge( $c['type'] ) ) . '">' . esc_html( self::type_label( $c['type'] ) ) . '</span> <span>' . esc_html( $c['text'] ) . '</span></li>';
		}
		return $html . '</ul>';
	}

	/**
	 * Translated label of a type.
	 *
	 * @param string $type Type.
	 */
	public static function type_label( string $type ): string {
		$labels = array(
			'new'      => __( 'New', 'docuknow' ),
			'improved' => __( 'Improved', 'docuknow' ),
			'fixed'    => __( 'Fixed', 'docuknow' ),
			'security' => __( 'Security', 'docuknow' ),
			'removed'  => __( 'Removed', 'docuknow' ),
		);
		return $labels[ $type ] ?? $type;
	}

	/**
	 * Timeline component.
	 *
	 * @param array $props Props: limit.
	 * @param array $ctx   Context.
	 */
	public static function component( array $props, array $ctx ): string {
		$limit = isset( $ctx['args']['limit'] ) ? (int) $ctx['args']['limit'] : ( isset( $props['limit'] ) ? (int) $props['limit'] : 0 );
		$product = isset( $ctx['args']['product'] ) ? (string) $ctx['args']['product'] : '';
		$posts   = self::releases( max( 0, min( 500, $limit ) ), $product );
		if ( ! $posts ) {
			if ( empty( $ctx['sample'] ) ) {
				return '<p class="dk-muted">' . esc_html__( 'No releases yet.', 'docuknow' ) . '</p>';
			}
			return '<p class="dk-sample-note">' . esc_html__( 'Sample content', 'docuknow' ) . '</p><div class="dk-release dk-card"><div class="dk-card__body"><div class="dk-cat__head"><h3 class="dk-cat__title">1.0.0</h3></div><ul class="dk-changes"><li><span class="dk-badge dk-badge--sm dk-badge--outline dk-badge--success">' . esc_html__( 'New', 'docuknow' ) . '</span> <span>' . esc_html__( 'First release', 'docuknow' ) . '</span></li></ul></div></div>';
		}
		$html = '<div class="dk-timeline">';
		foreach ( $posts as $post ) {
			$version = (string) get_post_meta( $post->ID, self::VERSION, true );
			$date    = (string) get_post_meta( $post->ID, self::DATE, true );
			$date    = Review::valid_date( $date ) ? $date : (string) get_post_time( 'Y-m-d', false, $post );
			$title   = '' !== $version ? $version : get_the_title( $post );
			$html   .= '<article class="dk-release dk-card" id="release-' . (int) $post->ID . '"><span class="dk-release__mark" aria-hidden="true">' . Icons::get( 'clock' ) . '</span><div class="dk-card__body"><div class="dk-cat__head"><h3 class="dk-cat__title"><span class="dk-release__ver">' . esc_html( $title ) . '</span></h3><time class="dk-muted" datetime="' . esc_attr( $date ) . '">' . esc_html( mysql2date( get_option( 'date_format' ), $date ) ) . '</time></div>';
			if ( '' !== $version && get_the_title( $post ) !== $version ) {
				$html .= '<p class="dk-release__title">' . esc_html( get_the_title( $post ) ) . '</p>';
			}
			$html .= self::changes_html( (int) $post->ID ) . '</div></article>';
		}
		return $html . '</div>';
	}

	/**
	 * Show the change list on a release page.
	 *
	 * @param string $content Content.
	 */
	public static function single( $content ): string {
		$content = (string) $content;
		if ( ! is_singular( self::POST_TYPE ) || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}
		$post = get_post();
		if ( ! $post || post_password_required( $post ) ) {
			return $content;
		}
		\DocuKnow\Core\Assets::enqueue();
		$scheme = (string) apply_filters( 'docuknow_scheme', 'auto' );
		$scheme = in_array( $scheme, array( 'light', 'dark', 'auto' ), true ) ? $scheme : 'auto';
		$changes = \DocuKnow\Core\ProductTheme::apply(
			\DocuKnow\Core\ProductTheme::of_post( (int) $post->ID ),
			static function () use ( $post, $scheme ): string {
				return '<div class="dk' . \DocuKnow\Core\Series::root_class( 'changelog' ) . '" data-dk-module="changelog" data-dk-scheme="' . esc_attr( $scheme ) . '">' . self::changes_html( (int) $post->ID ) . '</div>';
			}
		);
		return $changes . $content;
	}
}
