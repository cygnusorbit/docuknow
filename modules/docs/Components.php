<?php
/**
 * Docs components: search, nested categories, recent docs list.
 * Every callback returns escaped HTML. With $ctx['sample'] set and no docs, labelled sample content is shown.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Modules\Docs;

use DocuKnow\Core\Assets;
use DocuKnow\Core\Icons;
use DocuKnow\Core\Layout\Components as Registry;

defined( 'ABSPATH' ) || exit;

final class Components {

	public const POST_TYPE = 'docuknow_doc';
	public const TAX_KB    = 'docuknow_kb';
	public const TAX_CAT   = 'docuknow_doc_cat';
	private const MAX_DOCS = 300;

	/**
	 * Register all docs components.
	 */
	public static function register(): void {
		Registry::register( 'docs.search', array( self::class, 'search' ) );
		Registry::register( 'docs.categories', array( self::class, 'categories' ) );
		Registry::register( 'docs.list', array( self::class, 'recent' ) );
	}

	/**
	 * Knowledge base slug: the explicit argument, else the one being viewed on its archive page.
	 *
	 * @param array $ctx Context.
	 */
	public static function kb_of( array $ctx ): string {
		$arg = isset( $ctx['args']['kb'] ) ? sanitize_title( (string) $ctx['args']['kb'] ) : '';
		if ( '' !== $arg ) {
			return $arg;
		}
		if ( is_tax( self::TAX_KB ) ) {
			$term = get_queried_object();
			return $term instanceof \WP_Term ? $term->slug : '';
		}
		return '';
	}

	/**
	 * Search form limited to docs.
	 *
	 * @param array $props Props.
	 * @param array $ctx   Context.
	 */
	public static function search( array $props, array $ctx ): string {
		unset( $props );
		$kb = self::kb_of( $ctx );
		Assets::script( 'docs' );
		return '<div class="dk-hero"><h2 class="dk-hero__title">' . esc_html__( 'How can we help you?', 'docuknow' ) . '</h2><p class="dk-hero__sub">' . esc_html__( 'Search the documentations or browse a topic below.', 'docuknow' ) . '</p>'
			. '<div class="dk-live" data-dk-live data-dk-rest="' . esc_url( rest_url( 'docuknow/v1/search' ) ) . '" data-dk-kb="' . esc_attr( $kb ) . '" data-dk-product="' . esc_attr( isset( $ctx['args']['product'] ) ? sanitize_title( (string) $ctx['args']['product'] ) : '' ) . '" data-dk-none="' . esc_attr__( 'No results', 'docuknow' ) . '">'
			. '<form class="dk-search" role="search" method="get" action="' . esc_url( home_url( '/' ) ) . '">'
			. '<input class="dk-input" type="search" name="s" autocomplete="off" placeholder="' . esc_attr__( 'Search the documentations', 'docuknow' ) . '" aria-label="' . esc_attr__( 'Search the documentations', 'docuknow' ) . '" />'
			. '<input type="hidden" name="post_type" value="' . esc_attr( self::POST_TYPE ) . '" />'
			. '<button class="dk-btn dk-btn--primary" type="submit">' . Icons::get( 'search' ) . esc_html__( 'Search', 'docuknow' ) . '</button>'
			. '</form>'
			. '<ul class="dk-live__results dk-card" role="listbox" hidden></ul>'
			. '</div></div>';
	}

	/**
	 * Nested category sections, each with its own docs only.
	 *
	 * @param array $props Props.
	 * @param array $ctx   Context.
	 */
	public static function categories( array $props, array $ctx ): string {
		unset( $props );
		$kb   = self::kb_of( $ctx );
		$docs = self::query_docs( $kb, self::MAX_DOCS );

		if ( ! $docs ) {
			return ! empty( $ctx['sample'] ) ? self::sample_categories() : '<p class="dk-muted">' . esc_html__( 'No documentations yet.', 'docuknow' ) . '</p>';
		}

		$ids = wp_list_pluck( $docs, 'ID' );
		update_object_term_cache( $ids, self::POST_TYPE );
		$docs_by_term = array();
		$uncategorized = array();
		foreach ( $docs as $doc ) {
			$item  = array(
				'id'    => (int) $doc->ID,
				'title' => get_the_title( $doc ),
				'url'   => (string) get_permalink( $doc ),
			);
			$terms = get_the_terms( $doc, self::TAX_CAT );
			if ( ! is_array( $terms ) || ! $terms ) {
				$uncategorized[] = $item;
				continue;
			}
			foreach ( $terms as $term ) {
				$docs_by_term[ $term->term_id ][] = $item;
			}
		}

		$list = array();
		$all  = get_terms(
			array(
				'taxonomy'   => self::TAX_CAT,
				'hide_empty' => false,
			)
		);
		$all = is_array( $all ) ? $all : array();
		usort( $all, static fn( $a, $b ) => Hierarchy::compare( (int) $a->term_id, (int) $b->term_id ) );
		foreach ( $all as $term ) {
			$url    = get_term_link( $term );
			$list[] = array(
				'id'     => (int) $term->term_id,
				'parent' => (int) $term->parent,
				'name'   => $term->name,
				'url'    => is_wp_error( $url ) ? '' : $url,
			);
		}

		$scope = is_tax( self::TAX_CAT ) ? get_queried_object() : null;
		if ( $scope instanceof \WP_Term ) {
			$list          = self::subtree( $list, (int) $scope->term_id );
			$uncategorized = array();
		}
		$html = self::render_nodes( Hierarchy::build( $list, $docs_by_term ), 0 );
		if ( $uncategorized ) {
			$html .= self::render_section( __( 'General', 'docuknow' ), '', $uncategorized, '', count( $uncategorized ), 0 );
		}
		return self::grid_open() . $html . '</div>';
	}

	/**
	 * Opening tag of the category grid; docs.js reads the data attributes.
	 */
	private static function grid_open(): string {
		Assets::script( 'docs' );
		$subs = \DocuKnow\Core\Settings::get( 'open_subcats' ) ? ' data-dk-subs-open' : '';
		$masonry = '';
		if ( \DocuKnow\Core\Settings::get( 'docs_masonry' ) ) {
			Assets::script( 'masonry' );
			$masonry = ' data-dk-masonry';
		}
		return '<div class="dk-catgrid" data-dk-view' . $subs . $masonry . '>';
	}

	/**
	 * Keep one category and its descendants; the kept category becomes the root.
	 *
	 * @param array[] $list Terms: id, parent, name, url.
	 * @param int     $root Category id.
	 * @return array[]
	 */
	private static function subtree( array $list, int $root ): array {
		$keep = array( $root => true );
		do {
			$added = false;
			foreach ( $list as $term ) {
				if ( ! isset( $keep[ $term['id'] ] ) && isset( $keep[ $term['parent'] ] ) ) {
					$keep[ $term['id'] ] = true;
					$added               = true;
				}
			}
		} while ( $added );
		$out = array();
		foreach ( $list as $term ) {
			if ( ! isset( $keep[ $term['id'] ] ) ) {
				continue;
			}
			if ( $term['id'] === $root ) {
				$term['parent'] = 0;
			}
			$out[] = $term;
		}
		return $out;
	}

	/**
	 * Recent docs.
	 *
	 * @param array $props Props: limit (1-50, default 10).
	 * @param array $ctx   Context.
	 */
	public static function recent( array $props, array $ctx ): string {
		$limit = isset( $props['limit'] ) ? max( 1, min( 50, (int) $props['limit'] ) ) : 10;
		$per   = max( 0, (int) \DocuKnow\Core\Settings::get( 'recent_per_page' ) );
		if ( $per > 0 ) {
			$limit = 50; // With pagination the visitor can page through the newest 50.
		}
		$kb    = self::kb_of( $ctx );
		$docs  = self::query_docs( $kb, $limit, true );
		if ( ! $docs ) {
			if ( empty( $ctx['sample'] ) ) {
				return '';
			}
			return self::sample_note() . '<div class="dk-cat dk-card"><div class="dk-card__body"><ul class="dk-list"><li><a href="#">' . esc_html__( 'Installing the plugin', 'docuknow' ) . '</a></li><li><a href="#">' . esc_html__( 'Your first doc', 'docuknow' ) . '</a></li></ul></div></div>';
		}
		$html = '<div class="dk-cat dk-card dk-recent"><div class="dk-card__body"><h3 class="dk-recent__title">' . Icons::get( 'clock' ) . esc_html__( 'Recently updated', 'docuknow' ) . '</h3><ul class="dk-list"';
		if ( $per > 0 && count( $docs ) > $per ) {
			Assets::script( 'docs' );
			$html .= ' data-dk-per="' . esc_attr( (string) $per ) . '" data-dk-label="' . esc_attr__( 'Recently updated', 'docuknow' ) . '" data-dk-prev="' . esc_attr__( 'Previous page', 'docuknow' ) . '" data-dk-next="' . esc_attr__( 'Next page', 'docuknow' ) . '"';
		}
		$html .= '>';
		foreach ( $docs as $doc ) {
			$html .= '<li><a href="' . esc_url( (string) get_permalink( $doc ) ) . '">' . esc_html( get_the_title( $doc ) ) . '</a>';
			$excerpt = wp_trim_words( wp_strip_all_tags( (string) get_the_excerpt( $doc ) ), 18 );
			if ( '' !== $excerpt ) {
				$html .= '<p class="dk-list__excerpt">' . esc_html( $excerpt ) . '</p>';
			}
			$html .= '</li>';
		}
		return $html . '</ul></div></div>';
	}

	/**
	 * Published docs, optionally inside one knowledge base.
	 *
	 * @param string $kb     Knowledge base slug or ''.
	 * @param int    $limit  Maximum docs.
	 * @param bool   $recent Newest first instead of menu order.
	 * @return \WP_Post[]
	 */
	private static function query_docs( string $kb, int $limit, bool $recent = false ): array {
		$args = array(
			'post_type'           => self::POST_TYPE,
			'post_status'         => 'publish',
			'posts_per_page'      => $limit,
			'no_found_rows'       => true,
			'ignore_sticky_posts' => true,
		);
		if ( $recent ) {
			$args['orderby'] = 'date';
			$args['order']   = 'DESC';
		} else {
			$args['orderby'] = array(
				'menu_order' => 'ASC',
				'title'      => 'ASC',
			);
		}
		if ( '' !== $kb ) {
			$args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- needed to scope one knowledge base; limited result set.
				array(
					'taxonomy' => self::TAX_KB,
					'field'    => 'slug',
					'terms'    => $kb,
				),
			);
		}
		/**
		 * Filter the arguments of every docs list query (Pro uses it to hide internal docs).
		 *
		 * @param array $args WP_Query arguments.
		 */
		$args  = (array) apply_filters( 'docuknow_doc_query_args', $args );
		$posts = get_posts( $args );
		return is_array( $posts ) ? $posts : array();
	}

	/**
	 * Render nested nodes.
	 *
	 * @param array[] $nodes Hierarchy nodes.
	 * @param int     $depth Depth for card styling.
	 */
	private static function render_nodes( array $nodes, int $depth ): string {
		$html = '';
		foreach ( $nodes as $node ) {
			$html .= self::render_section( $node['name'], $node['url'], $node['docs'], self::render_nodes( $node['children'], $depth + 1 ), $node['total'], $depth );
		}
		return $html;
	}

	/**
	 * One category section. Top level sections are cards.
	 *
	 * @param string  $name     Category name.
	 * @param string  $url      Category link or ''.
	 * @param array[] $docs     Its own docs.
	 * @param string  $nested   Rendered child sections.
	 * @param int     $total    Docs in the whole subtree.
	 * @param int     $depth    Depth.
	 */
	private static function render_section( string $name, string $url, array $docs, string $nested, int $total, int $depth ): string {
		$title = '' !== $url ? '<a href="' . esc_url( $url ) . '">' . esc_html( $name ) . '</a>' : esc_html( $name );
		/* translators: %d: number of docs. */
		$count = sprintf( _n( '%d doc', '%d documentations', $total, 'docuknow' ), $total );
		$limit = 0 === $depth ? 5 : 0;
		$more  = '';
		if ( $limit && count( $docs ) > $limit ) {
			$docs = array_slice( $docs, 0, $limit );
			if ( '' !== $url ) {
				$more = '<a class="dk-cat__more" href="' . esc_url( $url ) . '">' . esc_html__( 'View all', 'docuknow' ) . Icons::get( 'arrow-right' ) . '</a>';
			}
		}
		$list = '';
		if ( $docs ) {
			$list = '<ul class="dk-list">';
			foreach ( $docs as $doc ) {
				$list .= '<li>' . Icons::get( 'file' ) . '<a href="' . esc_url( $doc['url'] ) . '">' . esc_html( $doc['title'] ) . '</a></li>';
			}
			$list .= '</ul>';
		}
		if ( 0 === $depth ) {
			$head = '<div class="dk-cat__head"><span class="dk-cat__icon">' . Icons::get( \DocuKnow\Core\Series::icon( 'docs' ) ) . '</span><div class="dk-cat__text"><h3 class="dk-cat__title">' . $title . '</h3><span class="dk-badge dk-badge--sm dk-badge--primary dk-badge--outline"><span aria-hidden="true">' . esc_html( (string) $total ) . '</span><span class="dk-sr">' . esc_html( $count ) . '</span></span></div></div>';
			return '<section class="dk-cat dk-card"><div class="dk-card__body">' . $head . $list . $nested . $more . '</div></section>';
		}
		$head = '<div class="dk-cat__head"><h4 class="dk-cat__title">' . $title . '</h4><span class="dk-badge dk-badge--sm dk-badge--primary dk-badge--outline">' . esc_html( (string) $total ) . '</span></div>';
		return '<section class="dk-cat">' . $head . $list . $nested . '</section>';
	}

	/**
	 * Small label so owners know sample content is not real.
	 */
	private static function sample_note(): string {
		return '<p class="dk-sample-note">' . esc_html__( 'Sample content', 'docuknow' ) . '</p>';
	}

	/**
	 * Sample hierarchy for empty sites (Theme page preview).
	 */
	private static function sample_categories(): string {
		$terms = array(
			array(
				'id'     => 1,
				'parent' => 0,
				'name'   => __( 'Getting started', 'docuknow' ),
				'url'    => '',
			),
			array(
				'id'     => 2,
				'parent' => 1,
				'name'   => __( 'Setup', 'docuknow' ),
				'url'    => '',
			),
			array(
				'id'     => 3,
				'parent' => 0,
				'name'   => __( 'Guides', 'docuknow' ),
				'url'    => '',
			),
		);
		$docs  = array(
			1 => array(
				array(
					'id'    => 1,
					'title' => __( 'Installing the plugin', 'docuknow' ),
					'url'   => '#',
				),
			),
			2 => array(
				array(
					'id'    => 2,
					'title' => __( 'Requirements', 'docuknow' ),
					'url'   => '#',
				),
			),
			3 => array(
				array(
					'id'    => 3,
					'title' => __( 'Write your first doc', 'docuknow' ),
					'url'   => '#',
				),
			),
		);
		return self::sample_note() . self::grid_open() . self::render_nodes( Hierarchy::build( $terms, $docs ), 0 ) . '</div>';
	}
}
