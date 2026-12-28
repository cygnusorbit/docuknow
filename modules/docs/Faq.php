<?php
/**
 * FAQ groups: a question and answer list you can place with a shortcode or block, with FAQ schema.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Modules\Docs;

use DocuKnow\Core\Assets;
use DocuKnow\Core\Features;

defined( 'ABSPATH' ) || exit;

final class Faq {

	public const POST_TYPE = 'docuknow_faq';
	public const META      = 'docuknow_faq_items';

	/** @var array<int,array{q:string,a:string}> Questions printed on this page, for the schema. */
	private static $schema = array();

	/** @var array<int,bool> Groups already printed (avoids repeated schema). */
	private static $done = array();

	/**
	 * Hook registration.
	 */
	public static function init(): void {
		add_action( 'init', array( self::class, 'register' ) );
		add_action( 'add_meta_boxes_' . self::POST_TYPE, array( self::class, 'metabox' ) );
		add_action( 'save_post_' . self::POST_TYPE, array( self::class, 'save' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( self::class, 'admin_assets' ) );
		add_action( 'wp_footer', array( self::class, 'print_schema' ), 30 );
		add_filter( 'manage_' . self::POST_TYPE . '_posts_columns', array( self::class, 'columns' ) );
		add_action( 'manage_' . self::POST_TYPE . '_posts_custom_column', array( self::class, 'column' ), 10, 2 );
	}

	/**
	 * Post type, shortcode and block.
	 */
	public static function register(): void {
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'              => array(
					'name'          => __( 'FAQs', 'docuknow' ),
					'singular_name' => __( 'FAQ group', 'docuknow' ),
					'add_new_item'  => __( 'Add FAQ group', 'docuknow' ),
					'edit_item'     => __( 'Edit FAQ group', 'docuknow' ),
					'all_items'     => __( 'FAQs', 'docuknow' ),
				),
				'public'              => false,
				'show_ui'             => true,
				'show_in_menu'        => 'docuknow',
				'show_in_rest'        => false,
				'exclude_from_search' => true,
				'supports'            => array( 'title' ),
				'menu_icon'           => 'dashicons-editor-help',
			)
		);
		add_shortcode( 'docuknow_faq', array( self::class, 'shortcode' ) );
		if ( is_readable( DOCUKNOW_DIR . 'blocks/faq/block.json' ) ) {
			register_block_type( DOCUKNOW_DIR . 'blocks/faq' );
		}
	}

	/**
	 * Items of a group.
	 *
	 * @param int $id Group id.
	 * @return array<int,array{q:string,a:string}>
	 */
	public static function items( int $id ): array {
		$raw = get_post_meta( $id, self::META, true );
		return is_array( $raw ) ? self::clean( $raw ) : array();
	}

	/**
	 * Keep only rows with a question and an answer.
	 *
	 * @param array $rows Rows.
	 * @return array<int,array{q:string,a:string}>
	 */
	public static function clean( array $rows ): array {
		$out = array();
		foreach ( $rows as $r ) {
			if ( ! is_array( $r ) ) {
				continue;
			}
			$q = isset( $r['q'] ) ? trim( sanitize_text_field( (string) $r['q'] ) ) : '';
			$a = isset( $r['a'] ) ? trim( wp_kses_post( (string) $r['a'] ) ) : '';
			if ( '' !== $q && '' !== $a ) {
				$out[] = array( 'q' => $q, 'a' => $a );
			}
		}
		return $out;
	}

	/**
	 * Editor box.
	 */
	public static function metabox(): void {
		add_meta_box( 'dk-faq-items', __( 'Questions and answers', 'docuknow' ), array( self::class, 'box' ), self::POST_TYPE, 'normal', 'high' );
	}

	/**
	 * Render the editor box.
	 *
	 * @param \WP_Post $post Group.
	 */
	public static function box( \WP_Post $post ): void {
		wp_nonce_field( 'docuknow_faq_save', 'docuknow_faq_nonce' );
		$items = self::items( $post->ID );
		if ( ! $items ) {
			$items = array( array( 'q' => '', 'a' => '' ) );
		}
		echo '<p class="description">' . esc_html__( 'Add the questions in the order you want them shown. Answers can use basic formatting and links.', 'docuknow' ) . '</p>';
		echo '<div class="dkfaq" data-dkfaq>';
		foreach ( $items as $i => $it ) {
			echo self::row( (int) $i, $it ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in row().
		}
		echo '</div><p><button type="button" class="button" data-dkfaq-add>' . esc_html__( 'Add question', 'docuknow' ) . '</button></p>';
		echo '<p class="description">' . esc_html__( 'Shortcode:', 'docuknow' ) . ' <code>[docuknow_faq id="' . (int) $post->ID . '"]</code></p>';
		echo '<template id="dkfaq-tpl">' . self::row( 9999, array( 'q' => '', 'a' => '' ) ) . '</template>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Faq::row() escapes every value.
	}

	/**
	 * One editor row.
	 *
	 * @param int   $i  Index.
	 * @param array $it Item.
	 */
	private static function row( int $i, array $it ): string {
		return '<div class="dkfaq__row" data-dkfaq-row><input type="text" class="widefat" name="docuknow_faq[' . $i . '][q]" value="' . esc_attr( $it['q'] ) . '" placeholder="' . esc_attr__( 'Question', 'docuknow' ) . '" />'
			. '<textarea class="widefat" rows="4" name="docuknow_faq[' . $i . '][a]" placeholder="' . esc_attr__( 'Answer', 'docuknow' ) . '">' . esc_textarea( $it['a'] ) . '</textarea>'
			. '<p class="dkfaq__tools"><button type="button" class="button-link" data-dkfaq-up>' . esc_html__( 'Move up', 'docuknow' ) . '</button> <button type="button" class="button-link" data-dkfaq-down>' . esc_html__( 'Move down', 'docuknow' ) . '</button> <button type="button" class="button-link button-link-delete" data-dkfaq-del>' . esc_html__( 'Remove', 'docuknow' ) . '</button></p></div>';
	}

	/**
	 * Save the rows.
	 *
	 * @param int      $id   Post id.
	 * @param \WP_Post $post Post.
	 */
	public static function save( $id, $post ): void {
		if ( ! isset( $_POST['docuknow_faq_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['docuknow_faq_nonce'] ) ), 'docuknow_faq_save' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', (int) $id ) ) {
			return;
		}
		$rows = isset( $_POST['docuknow_faq'] ) && is_array( $_POST['docuknow_faq'] ) ? wp_unslash( $_POST['docuknow_faq'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized in clean().
		update_post_meta( (int) $id, self::META, self::clean( array_values( $rows ) ) );
	}

	/**
	 * Editor script and style.
	 *
	 * @param string $hook Hook.
	 */
	public static function admin_assets( $hook ): void {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || self::POST_TYPE !== $screen->post_type ) {
			return;
		}
		wp_enqueue_style( 'docuknow-faq-admin', DOCUKNOW_URL . 'assets/css/faq-admin.css', array(), Assets::ver( 'assets/css/faq-admin.css' ) );
		wp_enqueue_script( 'docuknow-faq-admin', DOCUKNOW_URL . 'assets/js/faq-admin.js', array(), Assets::ver( 'assets/js/faq-admin.js' ), true );
	}

	/**
	 * List table: question count and shortcode.
	 *
	 * @param array $cols Columns.
	 */
	public static function columns( $cols ): array {
		$cols = (array) $cols;
		$cols['docuknow_count'] = __( 'Questions', 'docuknow' );
		$cols['docuknow_code']  = __( 'Shortcode', 'docuknow' );
		return $cols;
	}

	/**
	 * Column output.
	 *
	 * @param string $col Column.
	 * @param int    $id  Post id.
	 */
	public static function column( $col, $id ): void {
		if ( 'docuknow_count' === $col ) {
			echo (int) count( self::items( (int) $id ) );
		} elseif ( 'docuknow_code' === $col ) {
			echo '<code>[docuknow_faq id="' . (int) $id . '"]</code>';
		}
	}

	/**
	 * Shortcode.
	 *
	 * @param array|string $atts Attributes.
	 */
	public static function shortcode( $atts ): string {
		$a = shortcode_atts( array( 'id' => 0, 'product' => '', 'layout' => 'accordion', 'open' => '' ), Product::short_form( $atts ), 'docuknow_faq' );
		if ( (int) $a['id'] < 1 && '' !== (string) $a['product'] ) {
			return self::render_product( Product::slug_id( (string) $a['product'] ), (string) $a['layout'], '' !== (string) $a['open'] );
		}
		if ( (int) $a['id'] < 1 ) {
			return self::all( (string) $a['layout'], '' !== (string) $a['open'] );
		}
		return self::render( (int) $a['id'], (string) $a['layout'], '' !== (string) $a['open'] );
	}

	/**
	 * Every enabled group of one product, each under its name.
	 *
	 * @param int    $product Product ID.
	 * @param string $layout  accordion, list or columns.
	 * @param bool   $open    Open the first answer.
	 */
	public static function all( string $layout = 'accordion', bool $open = false ): string {
		$picked = \DocuKnow\Core\ProductPicker::gate(
			'faq',
			static function ( string $slug ) use ( $layout, $open ): string {
				return self::render_product( Product::slug_id( $slug ), $layout, $open );
			}
		);
		return $picked ?? self::render( 0, $layout, $open );
	}

	/**
	 * Every FAQ group of one product.
	 *
	 * @param int    $product Product ID.
	 * @param string $layout  Layout.
	 * @param bool   $open    Open the first answer.
	 */
	public static function render_product( int $product, string $layout = 'accordion', bool $open = false ): string {
		if ( $product < 1 ) {
			return '';
		}
		$groups = get_posts(
			array(
				'post_type'      => self::POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => 100,
				'orderby'        => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
				'no_found_rows'  => true,
				'tax_query'      => Product::scope_tax( $product ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- one product, max 100 rows.
			)
		);
		$out    = '';
		foreach ( $groups as $group ) {
			$html = self::render( (int) $group->ID, $layout, $open && '' === $out );
			if ( '' !== $html ) {
				$out .= ( count( $groups ) > 1 ? '<h3 class="dk-faq-group">' . esc_html( $group->post_title ) . '</h3>' : '' ) . $html;
			}
		}
		return $out;
	}

	/**
	 * HTML for a group.
	 *
	 * @param int    $id     Group id.
	 * @param string $layout accordion, list or columns.
	 * @param bool   $open   Open the first answer.
	 */
	public static function render( int $id, string $layout = 'accordion', bool $open = false ): string {
		return \DocuKnow\Core\ProductTheme::apply(
			$id > 0 ? \DocuKnow\Core\ProductTheme::of_post( $id ) : 0,
			static function () use ( $id, $layout, $open ): string {
				return self::build( $id, $layout, $open );
			}
		);
	}

	/**
	 * The group markup in whatever series is current.
	 */
	private static function build( int $id, string $layout, bool $open ): string {
		$post = $id > 0 ? get_post( $id ) : null;
		if ( ! $post || self::POST_TYPE !== $post->post_type || 'publish' !== $post->post_status ) {
			return '';
		}
		$items = self::items( $id );
		if ( ! $items ) {
			return '';
		}
		$layout = in_array( $layout, array( 'accordion', 'list', 'columns' ), true ) ? $layout : 'accordion';
		wp_enqueue_style( 'docuknow-faq', DOCUKNOW_URL . 'assets/css/faq.css', array(), Assets::ver( 'assets/css/faq.css' ) );
		$html = '<div class="dk dk-faq dk-faq--' . esc_attr( $layout ) . '" data-dk-scheme="' . esc_attr( (string) apply_filters( 'docuknow_scheme', 'auto' ) ) . '">';
		foreach ( $items as $n => $it ) {
			if ( 'accordion' === $layout ) {
				$html .= '<details class="dk-faq__item"' . ( $open && 0 === $n ? ' open' : '' ) . '><summary class="dk-faq__q">' . esc_html( $it['q'] ) . '</summary><div class="dk-faq__a">' . wp_kses_post( wpautop( $it['a'] ) ) . '</div></details>';
			} else {
				$html .= '<div class="dk-faq__item"><h3 class="dk-faq__q">' . esc_html( $it['q'] ) . '</h3><div class="dk-faq__a">' . wp_kses_post( wpautop( $it['a'] ) ) . '</div></div>';
			}
		}
		$html .= '</div>';
		if ( ! isset( self::$done[ $id ] ) ) {
			self::$done[ $id ] = true;
			foreach ( $items as $it ) {
				self::$schema[] = $it;
			}
		}
		return $html;
	}

	/**
	 * HTML tags the block output may keep.
	 */
	public static function allowed_html(): array {
		$tags = wp_kses_allowed_html( 'post' );
		$tags['details'] = array( 'class' => true, 'open' => true );
		$tags['summary'] = array( 'class' => true );
		$tags['div']['data-dk-scheme'] = true;
		return $tags;
	}

	/**
	 * FAQPage JSON-LD for the groups printed on this page.
	 *
	 * @return array<string,mixed>
	 */
	public static function schema(): array {
		$main = array();
		foreach ( self::$schema as $it ) {
			$main[] = array( '@type' => 'Question', 'name' => $it['q'], 'acceptedAnswer' => array( '@type' => 'Answer', 'text' => wp_kses_post( $it['a'] ) ) );
		}
		return $main ? array( '@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $main ) : array();
	}

	/**
	 * Print the schema once, when switched on.
	 */
	public static function print_schema(): void {
		if ( ! Features::on( 'faq_schema' ) ) {
			return;
		}
		$data = self::schema();
		if ( $data ) {
			echo '<script type="application/ld+json">' . wp_json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP ) . '</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON encoded with hex-escaped tags.
		}
	}
}
