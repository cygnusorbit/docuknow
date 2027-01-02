<?php
/**
 * Glossary: terms (post type docuknow_term) get a tooltip on their first mention in a doc.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Modules\Docs;

defined( 'ABSPATH' ) || exit;

final class Glossary {

	public const POST_TYPE = 'docuknow_term';
	private const MAX_TERMS = 200;

	/**
	 * Hook registration (called on 'init').
	 */
	public static function init(): void {
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'              => array(
					'name'          => __( 'Glossary', 'docuknow' ),
					'singular_name' => __( 'Term', 'docuknow' ),
					'add_new_item'  => __( 'Add term', 'docuknow' ),
					'edit_item'     => __( 'Edit term', 'docuknow' ),
					'all_items'     => __( 'Glossary', 'docuknow' ),
				),
				'public'              => false,
				'show_ui'             => true,
				'show_in_menu'        => 'docuknow',
				'show_in_rest'        => true,
				'exclude_from_search' => true,
				'supports'            => array( 'title', 'excerpt' ),
				'menu_icon'           => 'dashicons-editor-help',
			)
		);
		add_shortcode( 'docuknow_glossary', array( self::class, 'shortcode' ) );
	}

	/**
	 * [docuknow_glossary product="slug"]: every published term with its definition.
	 *
	 * @param array|string $atts Attributes.
	 */
	public static function shortcode( $atts = array() ): string {
		$picked = shortcode_atts( array( 'product' => '', 'kb' => '' ), Product::short_form( $atts ), 'docuknow_glossary' );
		if ( '' === (string) $picked['product'] && '' === (string) $picked['kb'] ) {
			$choice = \DocuKnow\Core\ProductPicker::gate(
				'glossary',
				static function ( string $slug ): string {
					return self::term_list( array( 'product' => $slug ) );
				}
			);
			if ( null !== $choice ) {
				return $choice;
			}
		}
		return \DocuKnow\Core\ProductTheme::apply(
			Product::slug_id( (string) $picked['product'] ),
			static function () use ( $atts ): string {
				return self::term_list( $atts );
			}
		);
	}

	/**
	 * The term list in whatever series is current.
	 *
	 * @param array|string $atts Attributes.
	 */
	private static function term_list( $atts ): string {
		$atts    = shortcode_atts( array( 'product' => '', 'kb' => '' ), Product::short_form( $atts ), 'docuknow_glossary' );
		$product = Product::slug_id( (string) $atts['product'] );
		$posts   = get_posts(
			/**
			 * Query for the [docuknow_glossary] list.
			 *
			 * @param array $args get_posts() arguments.
			 * @param array $atts Shortcode attributes (product, kb).
			 */
			(array) apply_filters(
				'docuknow_glossary_list_args',
				array(
					'post_type'      => self::POST_TYPE,
					'post_status'    => 'publish',
					'has_password'   => false,
					'posts_per_page' => self::MAX_TERMS,
					'no_found_rows'  => true,
					'orderby'        => 'title',
					'order'          => 'ASC',
					'tax_query'      => Product::scope_tax( $product ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- one product, max 200 rows.
				),
				$atts
			)
		);
		\DocuKnow\Core\Assets::enqueue();
		$scheme = (string) apply_filters( 'docuknow_scheme', 'auto' );
		$scheme = in_array( $scheme, array( 'auto', 'light', 'dark' ), true ) ? $scheme : 'auto';
		$html   = '<div class="dk dk-glossary' . \DocuKnow\Core\Series::root_class( 'docs' ) . '" data-dk-module="docs" data-dk-scheme="' . esc_attr( $scheme ) . '">';
		if ( ! $posts ) {
			return $html . '<p class="dk-muted">' . esc_html__( 'No terms yet.', 'docuknow' ) . '</p></div>';
		}
		$html .= '<dl class="dk-glossary__list">';
		foreach ( $posts as $post ) {
			$html .= '<dt>' . esc_html( wp_strip_all_tags( get_the_title( $post ) ) ) . '</dt><dd>' . esc_html( trim( wp_strip_all_tags( (string) $post->post_excerpt ) ) ) . '</dd>';
		}
		return $html . '</dl></div>';
	}

	/**
	 * Published terms as term => definition.
	 *
	 * @param int $doc_id Doc being shown (0 = none); lets terms be limited to the doc's knowledge base.
	 * @return array<string,string>
	 */
	public static function terms( int $doc_id = 0 ): array {
		$posts = get_posts(
			/**
			 * Query for the terms used as tooltips in a doc.
			 *
			 * @param array $args   get_posts() arguments.
			 * @param int   $doc_id Doc id (0 = none).
			 */
			(array) apply_filters(
				'docuknow_glossary_terms_args',
				array(
					'post_type'      => self::POST_TYPE,
					'post_status'    => 'publish',
					'has_password'   => false,
					'posts_per_page' => self::MAX_TERMS,
					'no_found_rows'  => true,
					'orderby'        => 'title',
					'order'          => 'ASC',
					'tax_query'      => Product::scope_tax( Product::context() ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- one product, max 200 rows.
				),
				$doc_id
			)
		);
		$out   = array();
		foreach ( $posts as $post ) {
			$term = trim( wp_strip_all_tags( get_the_title( $post ) ) );
			$def  = trim( wp_strip_all_tags( (string) $post->post_excerpt ) );
			if ( '' !== $term && '' !== $def ) {
				$out[ $term ] = $def;
			}
		}
		return $out;
	}

	/**
	 * Wrap the first mention of each term in text (never inside links, code, headings or scripts).
	 *
	 * @param string               $html  Content.
	 * @param array<string,string> $terms Term => definition.
	 */
	public static function apply( string $html, array $terms ): string {
		if ( '' === $html || ! $terms ) {
			return $html;
		}
		// Longest terms first so "API key" wins over "API".
		uksort(
			$terms,
			static function ( string $a, string $b ): int {
				return strlen( $b ) <=> strlen( $a );
			}
		);
		$parts = preg_split( '/(<[^>]*>)/', $html, -1, PREG_SPLIT_DELIM_CAPTURE );
		if ( ! is_array( $parts ) ) {
			return $html;
		}
		$skip  = 0;
		$done  = array();
		$block = array( 'a', 'code', 'pre', 'script', 'style', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'button', 'abbr' );
		foreach ( $parts as $i => $part ) {
			if ( '' !== $part && '<' === $part[0] ) {
				if ( preg_match( '#^<(/?)([a-z0-9]+)#i', $part, $m ) && in_array( strtolower( $m[2] ), $block, true ) ) {
					$skip += '/' === $m[1] ? -1 : 1;
					$skip  = max( 0, $skip );
				}
				continue;
			}
			if ( $skip > 0 || '' === trim( $part ) ) {
				continue;
			}
			$wraps = array();
			foreach ( $terms as $term => $def ) {
				if ( isset( $done[ $term ] ) ) {
					continue;
				}
				$re = '/(?<![\p{L}\p{N}_])' . preg_quote( $term, '/' ) . '(?![\p{L}\p{N}_])/iu';
				if ( ! preg_match( $re, $part, $mm, PREG_OFFSET_CAPTURE ) ) {
					continue;
				}
				$done[ $term ] = true;
				$found         = $mm[0][0];
				// A placeholder keeps later terms from matching inside the markup.
				$token         = "\x01" . count( $wraps ) . "\x02";
				$wraps[ $token ] = '<span class="dk-term" tabindex="0" data-dk-def="' . esc_attr( $def ) . '">' . esc_html( $found ) . '</span>';
				$part          = substr( $part, 0, $mm[0][1] ) . $token . substr( $part, $mm[0][1] + strlen( $found ) );
			}
			$parts[ $i ] = $wraps ? strtr( $part, $wraps ) : $part;
		}
		return implode( '', $parts );
	}
}
