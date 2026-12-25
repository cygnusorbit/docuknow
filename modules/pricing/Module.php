<?php
/**
 * Pricing module: plans (post type dk_plan), monthly/yearly switch, shortcode and block.
 * Free sites can publish a limited number of plans; Pro lifts the limit.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Modules\Pricing;

use DocuKnow\Core\Assets;
use DocuKnow\Core\Icons;
use DocuKnow\Core\Layout\Components as Registry;
use DocuKnow\Core\Layout\Renderer;
use DocuKnow\Core\License;
use DocuKnow\Core\Modules;

defined( 'ABSPATH' ) || exit;

final class Module {

	public const POST_TYPE = 'dk_plan';
	public const FREE_LIMIT = 3;
	private const NONCE    = 'docuknow_plan';
	private const FIELDS   = array( 'dk_price_monthly', 'dk_price_yearly', 'dk_currency', 'dk_features', 'dk_cta_label', 'dk_cta_url', 'dk_featured' );

	/**
	 * Add the module to the registry.
	 */
	public static function register(): void {
		Modules::register(
			array(
				'id'       => 'pricing',
				'name'     => 'Price Table',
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
		PricingPage::init();
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'       => array(
					'name'          => __( 'Plans', 'docuknow' ),
					'singular_name' => __( 'Plan', 'docuknow' ),
					'add_new_item'  => __( 'Add plan', 'docuknow' ),
					'edit_item'     => __( 'Edit plan', 'docuknow' ),
					'all_items'     => __( 'Price Table', 'docuknow' ),
				),
				'public'       => false,
				'show_ui'      => true,
				'show_in_rest' => true,
				'show_in_menu' => 'docuknow',
				'supports'     => array( 'title', 'excerpt', 'page-attributes', 'custom-fields' ),
				'menu_icon'    => 'dashicons-tickets-alt',
			)
		);
		self::register_meta();
		Products::register();
		Registry::register( 'pricing.plans', array( self::class, 'component' ) );
		add_shortcode( 'docuknow_pricing', array( self::class, 'shortcode' ) );
		if ( is_readable( DOCUKNOW_DIR . 'blocks/pricing/block.json' ) ) {
			register_block_type( DOCUKNOW_DIR . 'blocks/pricing' );
		}
		add_filter( 'wp_insert_post_data', array( self::class, 'limit' ), 10, 2 );
		if ( is_admin() ) {
			add_action( 'add_meta_boxes_' . self::POST_TYPE, array( self::class, 'add_box' ) );
			add_action( 'save_post_' . self::POST_TYPE, array( self::class, 'save' ) );
			add_action( 'admin_notices', array( self::class, 'notice' ) );
			add_action( 'admin_enqueue_scripts', array( self::class, 'admin_assets' ) );
		}
	}

	/**
	 * Meta fields, readable and writable through REST for editors.
	 */
	private static function register_meta(): void {
		$auth = static function (): bool {
			return current_user_can( 'edit_posts' );
		};
		$defs = array(
			'dk_price_monthly' => array( 'string', array( Plans::class, 'clean_price' ) ),
			'dk_price_yearly'  => array( 'string', array( Plans::class, 'clean_price' ) ),
			'dk_currency'      => array( 'string', array( Plans::class, 'clean_currency' ) ),
			'dk_features'      => array( 'string', 'sanitize_textarea_field' ),
			'dk_cta_label'     => array( 'string', 'sanitize_text_field' ),
			'dk_cta_url'       => array( 'string', 'esc_url_raw' ),
			'dk_featured'      => array( 'integer', 'absint' ),
		);
		foreach ( $defs as $key => $def ) {
			register_post_meta(
				self::POST_TYPE,
				$key,
				array(
					'type'              => $def[0],
					'single'            => true,
					'show_in_rest'      => true,
					'sanitize_callback' => $def[1],
					'auth_callback'     => $auth,
				)
			);
		}
	}

	/**
	 * Product the plan being saved belongs to (set by the Pricing screen before it saves).
	 *
	 * @var int
	 */
	private static $product = 0;

	/**
	 * Tell the free limit which product a plan is being saved into.
	 *
	 * @param int $product Product ID.
	 */
	public static function for_product( int $product ): void {
		self::$product = $product;
	}

	/**
	 * Number of published plans other than one post.
	 *
	 * @param int $except Post ID to leave out.
	 */
	private static function published_count( int $except, int $product = 0 ): int {
		$ids = get_posts(
			array(
				'tax_query'      => $product ? array( array( 'taxonomy' => Products::TAX, 'terms' => array( $product ) ) ) : array(), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- one product, max 4 rows.
				'post_type'      => self::POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => self::FREE_LIMIT + 1,
				'fields'         => 'ids',
				'post__not_in'   => array( $except ), // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in -- a single ID.
				'no_found_rows'  => true,
			)
		);
		return is_array( $ids ) ? count( $ids ) : 0;
	}

	/**
	 * Free sites: a plan beyond the limit stays a draft.
	 *
	 * @param array $data    Post data.
	 * @param array $postarr Raw post array.
	 */
	public static function limit( $data, $postarr ) {
		if ( ! is_array( $data ) || self::POST_TYPE !== ( $data['post_type'] ?? '' ) || 'publish' !== ( $data['post_status'] ?? '' ) ) {
			return $data;
		}
		if ( License::can( 'pricing_extras' ) ) {
			return $data;
		}
		$id = is_array( $postarr ) && isset( $postarr['ID'] ) ? (int) $postarr['ID'] : 0;
		$product = self::$product;
		if ( ! $product && $id ) {
			$own     = wp_get_object_terms( $id, Products::TAX, array( 'fields' => 'ids' ) );
			$product = ( is_array( $own ) && $own ) ? (int) $own[0] : 0;
		}
		if ( self::published_count( $id, $product ) >= self::FREE_LIMIT ) {
			$data['post_status'] = 'draft';
			set_transient( 'docuknow_plan_limit_' . get_current_user_id(), 1, 60 );
		}
		return $data;
	}

	/**
	 * Explain the limit once.
	 */
	public static function notice(): void {
		$key = 'docuknow_plan_limit_' . get_current_user_id();
		if ( ! get_transient( $key ) ) {
			return;
		}
		delete_transient( $key );
		echo '<div class="notice notice-warning is-dismissible"><p>' . esc_html(
			sprintf(
				/* translators: %d: number of plans. */
				__( 'The free version publishes up to %d plans. This plan was saved as a draft. DocuKnow Pro removes the limit.', 'docuknow' ),
				self::FREE_LIMIT
			)
		) . '</p></div>';
	}

	/**
	 * Load switch styles on the plan editor.
	 *
	 * @param string $hook Admin hook.
	 */
	public static function admin_assets( string $hook ): void {
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			return;
		}
		$screen = get_current_screen();
		if ( $screen && self::POST_TYPE === $screen->post_type ) {
			Assets::enqueue();
		}
	}

	/**
	 * Meta box.
	 */
	public static function add_box(): void {
		add_meta_box( 'docuknow_plan', __( 'Plan details', 'docuknow' ), array( self::class, 'render_box' ), self::POST_TYPE, 'normal', 'high' );
	}

	/**
	 * Meta box output.
	 *
	 * @param \WP_Post $post Plan.
	 */
	public static function render_box( \WP_Post $post ): void {
		wp_nonce_field( self::NONCE, self::NONCE . '_nonce' );
		$v = static function ( string $key ) use ( $post ): string {
			return (string) get_post_meta( $post->ID, $key, true );
		};
		echo '<p><label>' . esc_html__( 'Currency symbol', 'docuknow' ) . '<br /><input type="text" name="dk_currency" size="4" value="' . esc_attr( '' !== $v( 'dk_currency' ) ? $v( 'dk_currency' ) : '$' ) . '" /></label></p>';
		echo '<p><label>' . esc_html__( 'Monthly price', 'docuknow' ) . '<br /><input type="text" name="dk_price_monthly" value="' . esc_attr( $v( 'dk_price_monthly' ) ) . '" /></label> ';
		echo '<label>' . esc_html__( 'Yearly price', 'docuknow' ) . '<br /><input type="text" name="dk_price_yearly" value="' . esc_attr( $v( 'dk_price_yearly' ) ) . '" /></label></p>';
		echo '<p><label>' . esc_html__( 'Features (one per line, start a line with - for a feature the plan does not include)', 'docuknow' ) . '<br /><textarea class="large-text" rows="7" name="dk_features">' . esc_textarea( $v( 'dk_features' ) ) . '</textarea></label></p>';
		echo '<p><label>' . esc_html__( 'Button label', 'docuknow' ) . '<br /><input type="text" name="dk_cta_label" value="' . esc_attr( $v( 'dk_cta_label' ) ) . '" /></label> ';
		echo '<label>' . esc_html__( 'Button link', 'docuknow' ) . '<br /><input type="url" class="regular-text" name="dk_cta_url" value="' . esc_attr( $v( 'dk_cta_url' ) ) . '" /></label></p>';
		echo '<label class="dk dk-switch-row" data-dk-scheme="light"><input type="checkbox" class="dk-switch" role="switch" name="dk_featured" value="1"' . checked( (int) $v( 'dk_featured' ), 1, false ) . ' /> <span class="dk-switch-row__label">' . esc_html__( 'Highlight this plan', 'docuknow' ) . '</span></label>';
	}

	/**
	 * Save.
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
		$get = static function ( string $key ): string {
			return isset( $_POST[ $key ] ) ? wp_unslash( (string) $_POST[ $key ] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- nonce checked above; each value is sanitized below.
		};
		update_post_meta( $post_id, 'dk_currency', Plans::clean_currency( sanitize_text_field( $get( 'dk_currency' ) ) ) );
		update_post_meta( $post_id, 'dk_price_monthly', Plans::clean_price( sanitize_text_field( $get( 'dk_price_monthly' ) ) ) );
		update_post_meta( $post_id, 'dk_price_yearly', Plans::clean_price( sanitize_text_field( $get( 'dk_price_yearly' ) ) ) );
		update_post_meta( $post_id, 'dk_features', sanitize_textarea_field( $get( 'dk_features' ) ) );
		update_post_meta( $post_id, 'dk_cta_label', sanitize_text_field( $get( 'dk_cta_label' ) ) );
		update_post_meta( $post_id, 'dk_cta_url', esc_url_raw( $get( 'dk_cta_url' ) ) );
		update_post_meta( $post_id, 'dk_featured', '1' === $get( 'dk_featured' ) ? 1 : 0 );
	}

	/**
	 * [docuknow_pricing]
	 */
	public static function shortcode( $atts = array() ): string {
		$atts = self::product_atts( $atts );
		return Renderer::module( 'pricing', array( 'product' => sanitize_title( (string) $atts['product'] ) ) );
	}


	/**
	 * Attributes with the short form [docuknow_pricing="my-product"] understood as the product.
	 *
	 * @param mixed $atts Raw shortcode attributes.
	 * @return array{product:string}
	 */
	private static function product_atts( $atts ): array {
		return shortcode_atts( array( 'product' => '' ), self::short_form( $atts ), 'docuknow_pricing' );
	}

	/**
	 * Turn the short form [tag="my-product"] into a product attribute.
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
	 * Published plans in menu order.
	 *
	 * @param string $product Optional product slug.
	 * @return \WP_Post[]
	 */
	public static function plans( string $product = '' ): array {
		$query = array(
			'post_type'      => self::POST_TYPE,
			'post_status'    => 'publish',
			'posts_per_page' => 12,
			'no_found_rows'  => true,
			'orderby'        => array(
				'menu_order' => 'ASC',
				'ID'         => 'ASC',
			),
		);
		if ( '' !== $product ) {
			$query['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- one product, max 12 rows.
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
	 * Price block for one period.
	 *
	 * @param string $currency Currency.
	 * @param string $price    Price.
	 * @param string $period   Period label.
	 * @param string $mode     "monthly" or "yearly".
	 * @param bool   $hidden   Start hidden.
	 */
	private static function price_html( string $currency, string $price, string $period, string $mode, bool $hidden ): string {
		$body = '' === $price ? esc_html__( 'Free', 'docuknow' ) : '<span class="dk-price__cur">' . esc_html( $currency ) . '</span>' . esc_html( $price ) . '<span class="dk-price__per"> / ' . esc_html( $period ) . '</span>';
		return '<p class="dk-price" data-dk-price="' . esc_attr( $mode ) . '"' . ( $hidden ? ' hidden' : '' ) . '>' . $body . '</p>';
	}

	/**
	 * Plans component.
	 *
	 * @param array $props Props.
	 * @param array $ctx   Context.
	 */
	public static function component( array $props, array $ctx ): string {
		unset( $props );
		$plans = self::plans( isset( $ctx['args']['product'] ) ? (string) $ctx['args']['product'] : '' );
		if ( ! $plans ) {
			if ( empty( $ctx['sample'] ) ) {
				return '<p class="dk-muted">' . esc_html__( 'No plans yet.', 'docuknow' ) . '</p>';
			}
			return '<p class="dk-sample-note">' . esc_html__( 'Sample content', 'docuknow' ) . '</p><div class="dk-plans"><div class="dk-plan dk-card"><div class="dk-card__body"><h3 class="dk-cat__title">' . esc_html__( 'Starter', 'docuknow' ) . '</h3><p class="dk-price">$9<span class="dk-price__per"> / ' . esc_html__( 'month', 'docuknow' ) . '</span></p></div></div></div>';
		}
		Assets::script( 'pricing' );
		$has_yearly = false;
		$cards      = '';
		foreach ( $plans as $post ) {
			$m        = (string) get_post_meta( $post->ID, 'dk_price_monthly', true );
			$y        = (string) get_post_meta( $post->ID, 'dk_price_yearly', true );
			$cur      = (string) get_post_meta( $post->ID, 'dk_currency', true );
			$cur      = '' !== $cur ? $cur : '$';
			$featured = (int) get_post_meta( $post->ID, 'dk_featured', true ) === 1;
			$has_yearly = $has_yearly || '' !== $y;
			$saving   = Plans::saving( $m, $y );
			$cards   .= '<div class="dk-plan dk-card' . ( $featured ? ' dk-plan--featured' : '' ) . '"><div class="dk-card__body">';
			$cards   .= '<h3 class="dk-cat__title">' . esc_html( get_the_title( $post ) ) . '</h3>';
			if ( $featured ) {
				$cards .= '<span class="dk-badge dk-badge--sm dk-badge--primary">' . esc_html__( 'Popular', 'docuknow' ) . '</span>';
			}
			$cards .= self::price_html( $cur, $m, __( 'month', 'docuknow' ), 'monthly', false );
			$cards .= self::price_html( $cur, '' !== $y ? $y : $m, '' !== $y ? __( 'year', 'docuknow' ) : __( 'month', 'docuknow' ), 'yearly', true );
			if ( $saving > 0 ) {
				/* translators: %d: percent saved. */
				$cards .= '<p class="dk-muted dk-price__save" data-dk-price="yearly" hidden>' . esc_html( sprintf( __( 'Save %d%% with yearly billing', 'docuknow' ), $saving ) ) . '</p>';
			}
			$excerpt = trim( wp_strip_all_tags( (string) $post->post_excerpt ) );
			if ( '' !== $excerpt ) {
				$cards .= '<p class="dk-muted">' . esc_html( $excerpt ) . '</p>';
			}
			$cards .= '<ul class="dk-features">';
			foreach ( Plans::features( (string) get_post_meta( $post->ID, 'dk_features', true ) ) as $f ) {
				$cards .= '<li class="' . ( $f['included'] ? 'is-in' : 'is-out' ) . '">' . ( $f['included'] ? Icons::get( 'check' ) : Icons::get( 'x' ) ) . esc_html( $f['text'] ) . '</li>';
			}
			$cards .= '</ul>';
			$url    = (string) get_post_meta( $post->ID, 'dk_cta_url', true );
			$label  = (string) get_post_meta( $post->ID, 'dk_cta_label', true );
			if ( '' !== $url && '' !== $label ) {
				$cards .= '<a class="dk-btn ' . ( $featured ? 'dk-btn--primary' : 'dk-btn--outline' ) . '" href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a>';
			}
			$cards .= '</div></div>';
		}
		$toggle = '';
		if ( $has_yearly ) {
			$toggle = '<div class="dk-billing" data-dk-billing><span>' . esc_html__( 'Monthly', 'docuknow' ) . '</span><label class="dk-switch-row"><input type="checkbox" class="dk-switch" role="switch" aria-label="' . esc_attr__( 'Bill yearly', 'docuknow' ) . '" /></label><span>' . esc_html__( 'Yearly', 'docuknow' ) . '</span></div>';
		}
		return '<div class="dk-pricing" data-dk-pricing>' . $toggle . '<div class="dk-plans">' . $cards . '</div></div>';
	}
}
