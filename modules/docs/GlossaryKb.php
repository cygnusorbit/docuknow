<?php
/**
 * Glossary per knowledge base: a term can belong to one knowledge base. Such a term only gets a tooltip
 * in docs of that knowledge base; a term without one works everywhere. [docuknow_glossary kb="slug"]
 * lists the terms of that knowledge base plus the shared ones.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Modules\Docs;

defined( 'ABSPATH' ) || exit;

final class GlossaryKb {

	/**
	 * Hooks (called on 'init').
	 */
	public static function init(): void {
		add_action( 'init', array( self::class, 'attach' ), 99 );
		add_filter( 'docuknow_glossary_terms_args', array( self::class, 'for_doc' ), 10, 2 );
		add_filter( 'docuknow_glossary_list_args', array( self::class, 'for_list' ), 10, 2 );
	}

	/**
	 * Let terms use the knowledge base taxonomy.
	 */
	public static function attach(): void {
		if ( taxonomy_exists( Components::TAX_KB ) && post_type_exists( Glossary::POST_TYPE ) ) {
			register_taxonomy_for_object_type( Components::TAX_KB, Glossary::POST_TYPE );
		}
	}

	/**
	 * Tax clause: terms without a knowledge base, or in one of these.
	 *
	 * @param int[] $kbs Knowledge base ids.
	 */
	public static function clause( array $kbs ): array {
		$none = array(
			'taxonomy' => Components::TAX_KB,
			'operator' => 'NOT EXISTS',
		);
		if ( ! $kbs ) {
			return $none;
		}
		return array(
			'relation' => 'OR',
			$none,
			array(
				'taxonomy' => Components::TAX_KB,
				'field'    => 'term_id',
				'terms'    => array_map( 'intval', $kbs ),
			),
		);
	}

	/**
	 * Add a clause to get_posts() arguments, keeping any existing tax query.
	 *
	 * @param array $args   Arguments.
	 * @param array $clause Clause.
	 */
	private static function add( array $args, array $clause ): array {
		$have = isset( $args['tax_query'] ) && is_array( $args['tax_query'] ) ? $args['tax_query'] : array();
		$args['tax_query'] = $have ? array( 'relation' => 'AND', $have, $clause ) : array( $clause ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- max 200 terms.
		return $args;
	}

	/**
	 * Tooltips: terms for the doc's knowledge bases.
	 *
	 * @param array $args   Arguments.
	 * @param int   $doc_id Doc id.
	 */
	public static function for_doc( $args, $doc_id ): array {
		$args = (array) $args;
		if ( ! taxonomy_exists( Components::TAX_KB ) || ! is_object_in_taxonomy( Glossary::POST_TYPE, Components::TAX_KB ) ) {
			return $args;
		}
		$kbs = $doc_id ? wp_get_object_terms( (int) $doc_id, Components::TAX_KB, array( 'fields' => 'ids' ) ) : array();
		return self::add( $args, self::clause( is_array( $kbs ) ? $kbs : array() ) );
	}

	/**
	 * Glossary list: with kb="slug", that knowledge base's terms plus the shared ones.
	 *
	 * @param array $args Arguments.
	 * @param array $atts Shortcode attributes.
	 */
	public static function for_list( $args, $atts ): array {
		$args = (array) $args;
		$slug = isset( $atts['kb'] ) ? sanitize_title( (string) $atts['kb'] ) : '';
		if ( '' === $slug || ! taxonomy_exists( Components::TAX_KB ) ) {
			return $args;
		}
		$term = get_term_by( 'slug', $slug, Components::TAX_KB );
		return self::add( $args, self::clause( $term ? array( (int) $term->term_id ) : array() ) );
	}

	/**
	 * The knowledge base a term belongs to, or null.
	 *
	 * @param int $term_post Term post id.
	 */
	public static function of( int $term_post ): ?\WP_Term {
		$terms = taxonomy_exists( Components::TAX_KB ) ? get_the_terms( $term_post, Components::TAX_KB ) : false;
		return is_array( $terms ) && $terms ? $terms[0] : null;
	}

	/**
	 * Select field for the add/edit panel.
	 *
	 * @param int $product Current product.
	 */
	public static function field( int $product ): string {
		$ids  = Product::term_ids( Components::TAX_KB, $product );
		$html = '<p><label>' . esc_html__( 'Knowledge base', 'docuknow' ) . '<select name="kb"><option value="">' . esc_html__( 'All knowledge bases', 'docuknow' ) . '</option>';
		foreach ( $ids as $id ) {
			$term = get_term( $id, Components::TAX_KB );
			if ( $term && ! is_wp_error( $term ) ) {
				$html .= '<option value="' . esc_attr( (string) $term->term_id ) . '">' . esc_html( $term->name ) . '</option>';
			}
		}
		return $html . '</select></label></p><p class="dkc-desc">' . esc_html__( 'Pick one to show this term\'s tooltip only in docs of that knowledge base.', 'docuknow' ) . '</p>';
	}

	/**
	 * Save the term's knowledge base (0 = all).
	 *
	 * @param int $term_post Term post id.
	 * @param int $kb        Knowledge base id.
	 */
	public static function save( int $term_post, int $kb ): void {
		if ( ! taxonomy_exists( Components::TAX_KB ) || ! $term_post ) {
			return;
		}
		$ok = $kb && term_exists( $kb, Components::TAX_KB );
		wp_set_object_terms( $term_post, $ok ? array( $kb ) : array(), Components::TAX_KB );
	}
}
