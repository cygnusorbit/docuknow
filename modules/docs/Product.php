<?php
/**
 * Products for Documentation, Categories, Knowledge Bases and Glossary: the first step of each screen.
 * Shares the hidden taxonomy dk_product with the Changelog, so one product holds its releases, docs,
 * categories, knowledge bases and glossary terms.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Modules\Docs;

use DocuKnow\Core\Admin\Ui;
use DocuKnow\Core\Icons;
use DocuKnow\Modules\Changelog\Products;

defined( 'ABSPATH' ) || exit;

final class Product {

	public const TAX   = 'dk_product';
	public const META  = 'dk_product';
	public const ADOPT = 'docuknow_docs_products_v';
	public const USER  = 'docuknow_current_product';
	public const SLUG  = 'docuknow-products';

	/**
	 * Product ID that front-end output is limited to while a product shortcode renders (0 = none).
	 *
	 * @var int
	 */
	private static $active = 0;

	/**
	 * Hook registration.
	 */
	public static function init(): void {
		add_action( 'init', array( self::class, 'register' ), 20 );
		add_action( 'admin_menu', array( self::class, 'menu' ), 19 );
		add_action( 'save_post_' . Components::POST_TYPE, array( self::class, 'ensure_default' ), 20, 2 );
		add_action( 'save_post_' . Glossary::POST_TYPE, array( self::class, 'ensure_default' ), 20, 2 );
		add_action( 'save_post_' . Faq::POST_TYPE, array( self::class, 'ensure_default' ), 20, 2 );
		add_action( 'docuknow_product_deleted', array( self::class, 'purge' ) );
		add_filter( 'docuknow_doc_query_args', array( self::class, 'scope_query' ) );
		add_filter( 'get_terms_args', array( self::class, 'scope_terms' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( self::class, 'enqueue_copy' ) );
		add_action( 'enqueue_block_editor_assets', array( self::class, 'editor_assets' ) );
		if ( is_admin() ) {
			add_action( 'wp_insert_post', array( self::class, 'preset' ), 10, 3 );
			add_action( 'admin_post_docuknow_docs_multi', array( self::class, 'multi_save' ) );
		}
	}

	/**
	 * Attach the shared product taxonomy to docs and glossary terms.
	 */
	public static function register(): void {
		if ( ! taxonomy_exists( self::TAX ) ) {
			register_taxonomy(
				self::TAX,
				array( Components::POST_TYPE, Glossary::POST_TYPE, Faq::POST_TYPE ),
				array(
					'labels'            => array(
						'name'          => __( 'Products', 'docuknow' ),
						'singular_name' => __( 'Product', 'docuknow' ),
					),
					'public'            => false,
					'show_ui'           => false,
					'show_in_rest'      => false,
					'show_admin_column' => false,
					'hierarchical'      => false,
					'rewrite'           => false,
				)
			);
			return;
		}
		register_taxonomy_for_object_type( self::TAX, Components::POST_TYPE );
		register_taxonomy_for_object_type( self::TAX, Glossary::POST_TYPE );
		register_taxonomy_for_object_type( self::TAX, Faq::POST_TYPE );
	}

	/**
	 * Product chosen on the current screen (0 = none, show step one).
	 */
	public static function current(): int {
		$id   = isset( $_GET['product'] ) ? self::valid( absint( wp_unslash( $_GET['product'] ) ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- screen switch only.
		$user = get_current_user_id();
		if ( $id ) {
			if ( $user && (int) get_user_meta( $user, self::USER, true ) !== $id ) {
				update_user_meta( $user, self::USER, $id );
			}
			return $id;
		}
		$saved = $user ? self::valid( (int) get_user_meta( $user, self::USER, true ) ) : 0;
		return $saved ? $saved : self::existing();
	}

	/**
	 * Oldest product, or 0 when there is none yet.
	 */
	private static function existing(): int {
		if ( ! taxonomy_exists( self::TAX ) ) {
			return 0;
		}
		$found = get_terms(
			array(
				'taxonomy'   => self::TAX,
				'hide_empty' => false,
				'orderby'    => 'term_id',
				'order'      => 'ASC',
				'number'     => 1,
				'fields'     => 'ids',
			)
		);
		return ( is_array( $found ) && $found ) ? (int) $found[0] : 0;
	}

	/**
	 * Products screen: add, rename and delete products, and pick the one every module works in.
	 */
	public static function menu(): void {
		add_submenu_page( \DocuKnow\Core\Admin\Menu::SLUG, __( 'Products', 'docuknow' ), __( 'Products', 'docuknow' ), 'edit_posts', self::SLUG, array( self::class, 'products_page' ) );
	}

	/**
	 * Render the Products screen.
	 */
	public static function products_page(): void {
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_die( esc_html__( 'You do not have permission to open this page.', 'docuknow' ) );
		}
		self::render_step(
			Board::SLUG,
			__( 'Products', 'docuknow' ),
			__( 'Documentations', 'docuknow' ),
			static function ( int $id ): int {
				return self::count_posts( Components::POST_TYPE, $id );
			}
		);
	}

	/**
	 * Product sent with a save request. Callers verify the nonce first.
	 */
	public static function posted(): int {
		$id = isset( $_POST['product'] ) ? absint( wp_unslash( $_POST['product'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- the caller checks the nonce.
		return self::valid( $id );
	}

	/**
	 * Product id when it exists, otherwise 0.
	 *
	 * @param int $id Product ID.
	 */
	private static function valid( int $id ): int {
		return ( $id && taxonomy_exists( self::TAX ) && term_exists( $id, self::TAX ) ) ? $id : 0;
	}

	/**
	 * Oldest product, created as "My product" when there is none yet.
	 */
	private static function first(): int {
		$found = get_terms(
			array(
				'taxonomy'   => self::TAX,
				'hide_empty' => false,
				'orderby'    => 'term_id',
				'order'      => 'ASC',
				'number'     => 1,
				'fields'     => 'ids',
			)
		);
		if ( is_array( $found ) && $found ) {
			return (int) $found[0];
		}
		$made = wp_insert_term( __( 'My product', 'docuknow' ), self::TAX );
		return is_wp_error( $made ) ? 0 : (int) $made['term_id'];
	}

	/**
	 * Docs, terms, categories and knowledge bases saved before products existed go into the first product, once.
	 */
	public static function adopt(): void {
		if ( get_option( self::ADOPT ) ) {
			return;
		}
		update_option( self::ADOPT, '1', false );
		Products::adopt();
		$posts = array();
		foreach ( array( Components::POST_TYPE, Glossary::POST_TYPE ) as $type ) {
			$posts = array_merge(
				$posts,
				get_posts(
					array(
						'post_type'      => $type,
						'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
						'posts_per_page' => 500,
						'fields'         => 'ids',
						'no_found_rows'  => true,
						'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- one-time migration, max 500 rows per type.
							array(
								'taxonomy' => self::TAX,
								'operator' => 'NOT EXISTS',
							),
						),
					)
				)
			);
		}
		$terms = array();
		foreach ( array( Components::TAX_CAT, Components::TAX_KB ) as $tax ) {
			$found = get_terms(
				array(
					'taxonomy'   => $tax,
					'hide_empty' => false,
					'fields'     => 'ids',
					'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- one-time migration.
						array(
							'key'     => self::META,
							'compare' => 'NOT EXISTS',
						),
					),
				)
			);
			$terms = array_merge( $terms, is_array( $found ) ? $found : array() );
		}
		if ( ! $posts && ! $terms ) {
			return;
		}
		$product = self::first();
		if ( ! $product ) {
			return;
		}
		foreach ( $posts as $id ) {
			wp_set_object_terms( (int) $id, array( $product ), self::TAX );
		}
		foreach ( $terms as $id ) {
			update_term_meta( (int) $id, self::META, $product );
		}
	}

	/**
	 * Ids of the categories or knowledge bases that belong to a product.
	 *
	 * @param string $taxonomy Components::TAX_CAT or Components::TAX_KB.
	 * @param int    $product  Product ID.
	 * @return int[]
	 */
	public static function term_ids( string $taxonomy, int $product ): array {
		$ids = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => false,
				'fields'     => 'ids',
				'meta_key'   => self::META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- small admin-only list.
				'meta_value' => $product, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			)
		);
		return is_array( $ids ) ? array_map( 'intval', $ids ) : array();
	}

	/**
	 * Number of posts of a type inside a product.
	 *
	 * @param string $type    Post type.
	 * @param int    $product Product ID.
	 */
	public static function count_posts( string $type, int $product ): int {
		$query = new \WP_Query(
			array(
				'post_type'      => $type,
				'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- one product.
					array(
						'taxonomy' => self::TAX,
						'terms'    => array( $product ),
					),
				),
			)
		);
		return (int) $query->found_posts;
	}

	/**
	 * A doc or term saved without a product goes into its category's product, or the first product.
	 *
	 * @param int      $post_id Post ID.
	 * @param \WP_Post $post    Post.
	 */
	public static function ensure_default( $post_id, $post ): void {
		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) || in_array( $post->post_status, array( 'auto-draft', 'trash' ), true ) || ! taxonomy_exists( self::TAX ) ) {
			return;
		}
		$have = wp_get_object_terms( $post_id, self::TAX, array( 'fields' => 'ids' ) );
		if ( is_array( $have ) && $have ) {
			return;
		}
		$product = 0;
		if ( Components::POST_TYPE === $post->post_type ) {
			$cats = get_the_terms( $post_id, Components::TAX_CAT );
			foreach ( is_array( $cats ) ? $cats : array() as $cat ) {
				$product = (int) get_term_meta( $cat->term_id, self::META, true );
				if ( $product ) {
					break;
				}
			}
		}
		$product = $product ? $product : self::first();
		if ( $product ) {
			wp_set_object_terms( $post_id, array( $product ), self::TAX );
		}
	}

	/**
	 * New docs started from a product screen belong to that product.
	 *
	 * @param int      $post_id Post ID.
	 * @param \WP_Post $post    Post.
	 * @param bool     $update  Whether this is an update.
	 */
	public static function preset( $post_id, $post, $update ): void {
		if ( $update || Components::POST_TYPE !== $post->post_type || 'auto-draft' !== $post->post_status || ! isset( $_GET['dk_product'] ) || ! current_user_can( 'edit_post', $post_id ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- presets a term on a new auto-draft only.
			return;
		}
		$product = self::valid( absint( wp_unslash( $_GET['dk_product'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( $product ) {
			wp_set_object_terms( $post_id, array( $product ), self::TAX );
		}
	}

	/**
	 * Delete everything that lives inside a product. Runs before the product itself is removed.
	 *
	 * @param int $product Product ID.
	 */
	public static function purge( $product ): void {
		$product = (int) $product;
		foreach ( array( Components::POST_TYPE, Glossary::POST_TYPE, Faq::POST_TYPE, \DocuKnow\Modules\Pricing\Module::POST_TYPE ) as $type ) {
			$ids = get_posts(
				array(
					'post_type'      => $type,
					'post_status'    => 'any',
					'posts_per_page' => 500,
					'fields'         => 'ids',
					'no_found_rows'  => true,
					'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- one product.
						array(
							'taxonomy' => self::TAX,
							'terms'    => array( $product ),
						),
					),
				)
			);
			foreach ( $ids as $id ) {
				if ( current_user_can( 'delete_post', $id ) ) {
					wp_delete_post( (int) $id, true );
				}
			}
		}
		foreach ( array( Components::TAX_CAT, Components::TAX_KB ) as $tax ) {
			foreach ( self::term_ids( $tax, $product ) as $term_id ) {
				wp_delete_term( $term_id, $tax );
			}
		}
	}

	/**
	 * Block editor: the product dropdown script and the list of products it offers.
	 */
	public static function editor_assets(): void {
		$terms = get_terms(
			array(
				'taxonomy'   => self::TAX,
				'hide_empty' => false,
				'orderby'    => 'name',
			)
		);
		$list  = array();
		foreach ( is_array( $terms ) ? $terms : array() as $term ) {
			$list[] = array(
				'slug' => $term->slug,
				'name' => $term->name,
			);
		}
		wp_enqueue_script( 'docuknow-block-product', DOCUKNOW_URL . 'assets/js/block-product.js', array( 'wp-element', 'wp-i18n', 'wp-components' ), \DocuKnow\Core\Assets::ver( 'assets/js/block-product.js' ), true );
		wp_add_inline_script( 'docuknow-block-product', 'window.dkProducts = ' . wp_json_encode( $list ) . ';', 'before' );
	}

	/**
	 * Turn the short form [docuknow_docs="my-product"] into a product attribute.
	 *
	 * @param mixed $atts Raw shortcode attributes.
	 */
	public static function short_form( $atts ): array {
		$atts = is_array( $atts ) ? $atts : array();
		if ( isset( $atts[0] ) && empty( $atts['product'] ) ) {
			$atts['product'] = trim( (string) $atts[0], "=\"' \t" );
		}
		return $atts;
	}

	/**
	 * Product ID for a slug (0 when empty or unknown).
	 *
	 * @param string $slug Product slug.
	 */
	public static function slug_id( string $slug ): int {
		$slug = sanitize_title( $slug );
		if ( '' === $slug || ! taxonomy_exists( self::TAX ) ) {
			return 0;
		}
		$term = get_term_by( 'slug', $slug, self::TAX );
		return $term instanceof \WP_Term ? (int) $term->term_id : 0;
	}

	/**
	 * Run a render callback with front-end output limited to one product.
	 *
	 * @param string   $slug   Product slug ('' = no limit).
	 * @param callable $render Returns the HTML.
	 */
	public static function scope( string $slug, callable $render ): string {
		$previous     = self::$active;
		self::$active = self::slug_id( $slug );
		try {
			return (string) call_user_func( $render );
		} finally {
			self::$active = $previous;
		}
	}

	/**
	 * Product the front end is limited to: the shortcode's product, or the product of the doc being read.
	 *
	 * @param bool $from_doc Also use the product of the current doc page.
	 */
	public static function context( bool $from_doc = true ): int {
		if ( self::$active ) {
			return self::$active;
		}
		if ( $from_doc && ! is_admin() && did_action( 'wp' ) && is_singular( Components::POST_TYPE ) ) {
			$ids = wp_get_object_terms( (int) get_queried_object_id(), self::TAX, array( 'fields' => 'ids' ) );
			return ( is_array( $ids ) && $ids ) ? (int) $ids[0] : 0;
		}
		return 0;
	}

	/**
	 * tax_query clause for a product (empty when no product).
	 *
	 * @param int $product Product ID.
	 * @return array<int,array<string,mixed>>
	 */
	public static function scope_tax( int $product ): array {
		return $product ? array(
			array(
				'taxonomy' => self::TAX,
				'field'    => 'term_id',
				'terms'    => array( $product ),
			),
		) : array();
	}

	/**
	 * Filter 'docuknow_doc_query_args': keep doc lists inside the current product.
	 *
	 * @param mixed $args WP_Query arguments.
	 */
	public static function scope_query( $args ) {
		$product = self::context();
		if ( ! $product || ! is_array( $args ) ) {
			return $args;
		}
		$tax = isset( $args['tax_query'] ) && is_array( $args['tax_query'] ) ? $args['tax_query'] : array();
		$tax = array_merge( $tax, self::scope_tax( $product ) );
		if ( ! isset( $tax['relation'] ) ) {
			$tax['relation'] = 'AND';
		}
		$args['tax_query'] = $tax; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- one product.
		return $args;
	}

	/**
	 * Filter 'get_terms_args': inside a product shortcode, only that product's categories and knowledge bases.
	 *
	 * @param mixed $args       Term query arguments.
	 * @param mixed $taxonomies Taxonomies.
	 */
	public static function scope_terms( $args, $taxonomies ) {
		if ( ! self::$active || ! is_array( $args ) || isset( $args['meta_key'] ) || ! array_intersect( (array) $taxonomies, array( Components::TAX_CAT, Components::TAX_KB ) ) ) {
			return $args;
		}
		$args['meta_key']   = self::META; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- small list, one product.
		$args['meta_value'] = self::$active; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
		return $args;
	}

	/**
	 * Shortcodes of one product, by module.
	 *
	 * @param string $slug Product slug.
	 * @return array<string,array{label:string,code:string}>
	 */
	public static function shortcodes( string $slug ): array {
		return array(
			'docs'      => array(
				'label' => __( 'Documentation', 'docuknow' ),
				'code'  => '[docuknow_docs="' . $slug . '"]',
			),
			'kb'        => array(
				'label' => __( 'Knowledge bases', 'docuknow' ),
				'code'  => '[docuknow_kb="' . $slug . '"]',
			),
			'glossary'  => array(
				'label' => __( 'Glossary', 'docuknow' ),
				'code'  => '[docuknow_glossary="' . $slug . '"]',
			),
			'faq'       => array(
				'label' => __( 'FAQs', 'docuknow' ),
				'code'  => '[docuknow_faq="' . $slug . '"]',
			),
			'changelog' => array(
				'label' => __( 'Changelog', 'docuknow' ),
				'code'  => '[docuknow_changelog="' . $slug . '"]',
			),
			'pricing'   => array(
				'label' => __( 'Price Table', 'docuknow' ),
				'code'  => '[docuknow_pricing="' . $slug . '"]',
			),
		);
	}

	/**
	 * Shortcode chip with a Copy button for one module of the current product.
	 *
	 * @param int    $product Product ID.
	 * @param string $module  docs, kb, glossary or changelog ('' = no chip).
	 */
	private static function chip( int $product, string $module ): string {
		$term  = get_term( $product, self::TAX );
		$codes = ( $term instanceof \WP_Term ) ? self::shortcodes( $term->slug ) : array();
		if ( '' === $module || ! isset( $codes[ $module ] ) ) {
			return '';
		}
		$code = $codes[ $module ]['code'];
		return '<span class="dkc-sc"><code>' . esc_html( $code ) . '</code><button type="button" class="dk-btn dk-btn--outline dkc-sc__copy" data-dkc-copy="' . esc_attr( $code ) . '">' . esc_html__( 'Copy', 'docuknow' ) . '</button></span>';
	}

	/**
	 * Copy-button script on DocuKnow admin screens.
	 *
	 * @param string $hook Admin page hook.
	 */
	public static function enqueue_copy( $hook ): void {
		if ( false === strpos( (string) $hook, 'docuknow' ) ) {
			return;
		}
		wp_enqueue_script( 'docuknow-copy', DOCUKNOW_URL . 'assets/js/copy.js', array(), \DocuKnow\Core\Assets::ver( 'assets/js/copy.js' ), true );
		wp_localize_script( 'docuknow-copy', 'dkCopy', array( 'copied' => __( 'Copied', 'docuknow' ) ) );
	}

	/**
	 * Breadcrumb back to step one.
	 *
	 * @param int    $product Product ID.
	 * @param string $slug    Page slug of the screen.
	 */
	public static function crumb( int $product, string $slug, string $module = '' ): string {
		$terms = get_terms(
			array(
				'taxonomy'   => self::TAX,
				'hide_empty' => false,
				'orderby'    => 'name',
			)
		);
		if ( ! is_array( $terms ) || ! $terms ) {
			return '';
		}
		$out = '<form class="dkc-crumb dkc-switch" method="get" action="' . esc_url( admin_url( 'admin.php' ) ) . '"><input type="hidden" name="page" value="' . esc_attr( $slug ) . '" /><label>' . esc_html__( 'Product', 'docuknow' ) . '<select name="product">';
		foreach ( $terms as $term ) {
			$out .= '<option value="' . esc_attr( (string) $term->term_id ) . '"' . selected( $product, (int) $term->term_id, false ) . '>' . esc_html( $term->name ) . '</option>';
		}
		return $out . '</select></label><button type="submit" class="dk-btn dk-btn--outline">' . esc_html__( 'Switch', 'docuknow' ) . '</button>' . self::chip( $product, $module ) . '<a href="' . esc_url( admin_url( 'admin.php?page=' . self::SLUG ) ) . '">' . esc_html__( 'Manage products', 'docuknow' ) . '</a></form>';
	}

	/**
	 * Step one of a screen: the list of products, with the number of items each one holds.
	 *
	 * @param string   $slug  Page slug of the screen.
	 * @param string   $title Screen title.
	 * @param string   $noun  Heading of the count column.
	 * @param callable $count Receives a product ID, returns how many items it holds.
	 */
	public static function render_step( string $slug, string $title, string $noun, callable $count ): void {
		self::adopt();
		Products::enqueue();
		$terms = get_terms(
			array(
				'taxonomy'   => self::TAX,
				'hide_empty' => false,
				'orderby'    => 'name',
			)
		);
		$terms = is_array( $terms ) ? $terms : array();
		Ui::brand( __( 'Add Product', 'docuknow' ), $title );
		echo '<div data-dkc>';
		Ui::bar( count( $terms ), __( 'Search products...', 'docuknow' ) );
		echo '<div class="dkx-card dkt"><div class="dkt-wrap"><table class="dkt-table dkc-table"><thead><tr><th class="dkt-check"><input type="checkbox" data-dkc-all aria-label="' . esc_attr__( 'Select all', 'docuknow' ) . '" /></th><th>' . esc_html__( 'Product', 'docuknow' ) . '</th><th>' . esc_html__( 'Shortcodes', 'docuknow' ) . '</th><th class="dkc-num">' . esc_html( $noun ) . '</th><th class="dkt-act">' . esc_html__( 'Actions', 'docuknow' ) . '</th></tr></thead><tbody data-dkc-body>';
		if ( ! $terms ) {
			echo '<tr><td colspan="5" class="dkt-none">' . esc_html__( 'No products yet. Add your first product, then add its content.', 'docuknow' ) . '</td></tr>';
		}
		foreach ( $terms as $term ) {
			$id   = (int) $term->term_id;
			$open = admin_url( 'admin.php?page=' . $slug . '&product=' . $id );
			echo '<tr data-dkc-row="' . esc_attr( (string) $id ) . '" data-hay="' . esc_attr( $term->name ) . '" data-f-name="' . esc_attr( $term->name ) . '" data-f-desc="' . esc_attr( $term->description ) . '" data-f-theme="' . esc_attr( \DocuKnow\Core\ProductTheme::get( $id ) ) . '" data-f-image="' . esc_attr( (string) Products::image_id( $id ) ) . '" data-image-url="' . esc_url( Products::image_url( $id ) ) . '">';
			echo '<td class="dkt-check"><input type="checkbox" data-dkc-check value="' . esc_attr( (string) $id ) . '" aria-label="' . esc_attr( $term->name ) . '" /></td>';
			echo '<td>' . wp_kses_post( Products::image_thumb( $id ) ) . '<a class="dkt-title" href="' . esc_url( $open ) . '"><strong>' . esc_html( $term->name ) . '</strong></a><br /><span class="dkc-desc">' . ( '' !== trim( $term->description ) ? esc_html( wp_trim_words( $term->description, 14 ) ) : esc_html__( 'No description', 'docuknow' ) ) . '</span>' . wp_kses_post( \DocuKnow\Core\ProductTheme::note( $id ) ) . '</td>';
			$modal = 'dkc-sc-' . $id;
			echo '<td><button type="button" class="dk-btn dk-btn--outline" data-dk-modal="' . esc_attr( $modal ) . '" aria-haspopup="dialog">' . esc_html__( 'Shortcodes', 'docuknow' ) . '</button>';
			/* translators: %s: product name. */
			echo '<dialog class="dkc-modal" id="' . esc_attr( $modal ) . '" aria-labelledby="' . esc_attr( $modal ) . '-title"><header class="dkc-modal__head"><h2 id="' . esc_attr( $modal ) . '-title">' . esc_html( sprintf( __( 'Shortcodes: %s', 'docuknow' ), $term->name ) ) . '</h2><button type="button" class="dkc-icon" data-dk-modal-close aria-label="' . esc_attr__( 'Close', 'docuknow' ) . '">' . Icons::get( 'x' ) . '</button></header><div class="dkc-modal__body">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icons builds its own markup.
			foreach ( self::shortcodes( $term->slug ) as $row ) {
				echo '<div class="dkc-scs__row"><b>' . esc_html( $row['label'] ) . '</b><span class="dkc-sc"><code>' . esc_html( $row['code'] ) . '</code><button type="button" class="dk-btn dk-btn--outline dkc-sc__copy" data-dkc-copy="' . esc_attr( $row['code'] ) . '">' . esc_html__( 'Copy', 'docuknow' ) . '</button></span></div>';
			}
			echo '</div></dialog></td>';
			echo '<td class="dkc-num">' . esc_html( (string) (int) call_user_func( $count, $id ) ) . '</td>';
			echo '<td class="dkt-act"><span class="dkc-actions"><a class="dk-btn dk-btn--outline" href="' . esc_url( $open ) . '">' . esc_html__( 'Open', 'docuknow' ) . ' ' . Icons::get( 'arrow-right' ) . '</a><button type="button" class="dkc-icon" data-dkc-edit title="' . esc_attr__( 'Edit', 'docuknow' ) . '" aria-label="' . esc_attr__( 'Edit', 'docuknow' ) . '">' . Icons::get( 'edit' ) . '</button><button type="button" class="dkc-icon dkc-icon--danger" data-dkc-del title="' . esc_attr__( 'Delete', 'docuknow' ) . '" aria-label="' . esc_attr__( 'Delete', 'docuknow' ) . '">' . Icons::get( 'trash' ) . '</button></span></td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icons builds its own markup.
		}
		echo '</tbody></table></div></div>';
		ob_start();
		echo '<p><label>' . esc_html__( 'Product name', 'docuknow' ) . ' *<input type="text" name="name" required /></label></p>';
		echo '<p><label>' . esc_html__( 'Description', 'docuknow' ) . '<textarea name="desc" rows="4"></textarea></label></p>';
		echo Products::image_field(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in image_field().
		echo \DocuKnow\Core\ProductTheme::field(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in field().
		Ui::panel( (string) ob_get_clean() );
		echo '</div>';
		Ui::cards();
		Ui::close();
	}

	/**
	 * "Add multiple docs": one title per line, all created inside the product (and an optional category).
	 *
	 * @param int $product Product ID.
	 */
	public static function multi_form( int $product ): void {
		$made = isset( $_GET['dk_made'] ) ? absint( wp_unslash( $_GET['dk_made'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- message only.
		if ( $made ) {
			/* translators: %d: number of docs created. */
			echo '<div class="notice notice-success inline"><p>' . esc_html( sprintf( _n( '%d doc added.', '%d docs added.', $made, 'docuknow' ), $made ) ) . '</p></div>';
		}
		echo '<details class="dkx-card dkq"><summary>' . Icons::get( 'plus' ) . '<span>' . esc_html__( 'Add multiple docs', 'docuknow' ) . '</span></summary>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icons builds its own markup.
		echo '<form class="dkq__body" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="docuknow_docs_multi" /><input type="hidden" name="product" value="' . esc_attr( (string) $product ) . '" />';
		wp_nonce_field( 'docuknow_docs_multi' );
		echo '<label>' . esc_html__( 'Doc titles, one per line', 'docuknow' ) . '<textarea name="titles" rows="6" required></textarea></label>';
		echo '<div class="dkq__row"><label>' . esc_html__( 'Category', 'docuknow' );
		wp_dropdown_categories(
			array(
				'taxonomy'          => Components::TAX_CAT,
				'name'              => 'cat',
				'include'           => self::term_ids( Components::TAX_CAT, $product ) ? self::term_ids( Components::TAX_CAT, $product ) : array( 0 ),
				'show_option_none'  => __( '— None —', 'docuknow' ),
				'option_none_value' => '0',
				'hide_empty'        => false,
				'hierarchical'      => true,
			)
		);
		echo '</label><label>' . esc_html__( 'Status', 'docuknow' ) . '<select name="status"><option value="draft">' . esc_html__( 'Draft', 'docuknow' ) . '</option><option value="publish">' . esc_html__( 'Published', 'docuknow' ) . '</option></select></label></div>';
		echo '<p><button type="submit" class="dk-btn dk-btn--primary">' . esc_html__( 'Add docs', 'docuknow' ) . '</button></p></form></details>';
	}

	/**
	 * Create the docs typed into the "Add multiple docs" form.
	 */
	public static function multi_save(): void {
		check_admin_referer( 'docuknow_docs_multi' );
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'docuknow' ) );
		}
		$product = self::posted();
		$cat     = isset( $_POST['cat'] ) ? absint( wp_unslash( $_POST['cat'] ) ) : 0;
		$cat     = ( $cat && term_exists( $cat, Components::TAX_CAT ) ) ? $cat : 0;
		$status  = ( isset( $_POST['status'] ) && 'publish' === sanitize_key( wp_unslash( $_POST['status'] ) ) && current_user_can( 'publish_posts' ) ) ? 'publish' : 'draft';
		$titles  = isset( $_POST['titles'] ) ? sanitize_textarea_field( wp_unslash( $_POST['titles'] ) ) : '';
		$made    = 0;
		foreach ( array_slice( (array) preg_split( '/\r\n|\r|\n/', $titles ), 0, 100 ) as $line ) {
			$title = trim( (string) $line );
			if ( '' === $title ) {
				continue;
			}
			$id = wp_insert_post(
				array(
					'post_type'   => Components::POST_TYPE,
					'post_title'  => $title,
					'post_status' => $status,
					'post_author' => get_current_user_id(),
				),
				true
			);
			if ( is_wp_error( $id ) || ! $id ) {
				continue;
			}
			if ( $product ) {
				wp_set_object_terms( (int) $id, array( $product ), self::TAX );
			}
			if ( $cat ) {
				wp_set_object_terms( (int) $id, array( $cat ), Components::TAX_CAT );
			}
			++$made;
		}
		wp_safe_redirect(
			add_query_arg(
				array(
					'page'    => Board::SLUG,
					'product' => $product ? $product : '',
					'dk_made' => $made,
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}
}
