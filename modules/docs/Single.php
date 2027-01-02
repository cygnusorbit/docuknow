<?php
/**
 * Single doc view: table of contents, reading time, owner and review date, related docs, feedback.
 * Works by filtering the content of the main query, so any theme can show it.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Modules\Docs;

use DocuKnow\Core\Assets;
use DocuKnow\Core\Icons;

defined( 'ABSPATH' ) || exit;

final class Single {

	/**
	 * True while Archive prints the whole doc page, so the doc title is part of the layout.
	 *
	 * @var bool
	 */
	public static $page = false;

	/**
	 * Hook registration.
	 */
	public static function init(): void {
		add_filter( 'the_content', array( self::class, 'filter' ), 20 );
	}

	/**
	 * Wrap a doc's content.
	 *
	 * @param string $content Post content.
	 */
	public static function filter( $content ): string {
		$content = (string) $content;
		if ( ! is_singular( Components::POST_TYPE ) || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}
		$post = get_post();
		if ( ! $post || post_password_required( $post ) ) {
			return $content; // Only the password form: no downloads, votes or related docs yet.
		}
		return \DocuKnow\Core\ProductTheme::apply(
			\DocuKnow\Core\ProductTheme::of_post( (int) $post->ID ),
			static function () use ( $post, $content ): string {
				return self::layout( $post, $content );
			}
		);
	}

	/**
	 * The doc page in whatever series is current.
	 *
	 * @param \WP_Post $post    Doc.
	 * @param string   $content Filtered content.
	 */
	private static function layout( \WP_Post $post, string $content ): string {
		Assets::enqueue();
		Assets::script( 'docs' );

		$parsed = self::add_heading_ids( $content );
		$body   = $parsed['html'];
		$terms  = Glossary::terms( (int) $post->ID );
		if ( $terms ) {
			$body = Glossary::apply( $body, $terms );
		}
		$words  = self::word_count( $body );

		$toc   = \DocuKnow\Core\Features::on( 'toc' ) ? self::toc( $parsed['headings'] ) : '';
		$nav   = (bool) apply_filters( 'docuknow_doc_sidebar', true ) ? self::sidebar( $post ) : '';
		$class = 'dk dk-doc alignwide' . \DocuKnow\Core\Series::root_class( 'docs' ) . ( '' !== $toc ? ' dk-doc--has-toc' : '' ) . ( '' !== $nav ? ' dk-doc--has-nav' : '' ) . ( \DocuKnow\Core\Features::on( 'toc_sticky' ) ? '' : ' dk-doc--toc-static' );
		$html  = '<div class="' . esc_attr( $class ) . '" data-dk-module="docs" data-dk-scheme="' . esc_attr( self::scheme() ) . '"><div class="dk-doc__grid">';
		if ( '' !== $nav ) {
			$html .= '<aside class="dk-doc__nav" aria-label="' . esc_attr__( 'Documentation', 'docuknow' ) . '">' . $nav . '</aside>';
		}
		$html .= '<div class="dk-doc__main">' . ( \DocuKnow\Core\Features::on( 'crumbs' ) ? self::crumbs( $post ) : '' );
		if ( self::$page ) {
			$html .= '<h1 class="dk-doc__title">' . esc_html( get_the_title( $post ) ) . '</h1>';
		}
		$html .= '<div class="dk-doc__bar">' . self::meta_line( $post, $words ) . '</div>';
		$html .= AiReady::actions( $post );
		$html .= '<div class="dk-doc__content' . ( 'center' === \DocuKnow\Core\Features::get( 'img_align' ) ? ' dk-doc__content--img-center' : '' ) . '" data-dk-copy data-dk-copy-label="' . esc_attr__( 'Copy', 'docuknow' ) . '" data-dk-copied-label="' . esc_attr__( 'Copied', 'docuknow' ) . '">' . $body . '</div>';
		$html .= Attachments::render( (int) $post->ID );
		$upd = \DocuKnow\Core\Features::on( 'updated' ) ? '<span>' . sprintf( /* translators: %s: date the doc was last changed. */ esc_html__( 'Updated on %s', 'docuknow' ), esc_html( get_the_modified_date( '', $post ) ) ) . '</span>' : '<span></span>';
		$prt = \DocuKnow\Core\Features::on( 'print' ) ? '<button type="button" class="dk-btn dk-btn--outline dk-btn--sm dk-print" data-dk-print>' . Icons::get( 'printer' ) . esc_html__( 'Print', 'docuknow' ) . '</button>' : '';
		if ( '' !== $prt || \DocuKnow\Core\Features::on( 'updated' ) ) {
			$html .= '<div class="dk-doc__updated">' . $upd . $prt . '</div>';
		}
		$html .= self::feedback( $post );
		if ( \DocuKnow\Core\Features::on( 'share' ) ) {
			$html .= self::share( $post );
		}
		if ( \DocuKnow\Core\Features::on( 'related' ) ) {
			$html .= self::related( $post );
		}
		$html .= '</div>';
		if ( '' !== $toc ) {
			$html .= '<aside class="dk-doc__side">' . $toc . '</aside>';
		}
		return $html . '</div></div>';
	}

	/**
	 * Left column: search box and the category tree with the current doc marked.
	 *
	 * @param \WP_Post|null $post    Current doc, or null on a category page.
	 * @param int           $term_id Category being viewed (opens its group).
	 */
	public static function sidebar( ?\WP_Post $post, int $term_id = 0 ): string {
		$docs = get_posts(
			array(
				'post_type'           => Components::POST_TYPE,
				'post_status'         => 'publish',
				'posts_per_page'      => 300,
				'orderby'             => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
				'no_found_rows'       => true,
				'ignore_sticky_posts' => true,
			)
		);
		$groups = array();
		foreach ( $docs as $doc ) {
			$terms = get_the_terms( $doc, Components::TAX_CAT );
			$root  = 0;
			$tid   = 0;
			if ( is_array( $terms ) && $terms ) {
				$term = reset( $terms );
				$tid  = (int) $term->term_id;
				$anc  = get_ancestors( $term->term_id, Components::TAX_CAT, 'taxonomy' );
				$root = $anc ? (int) end( $anc ) : (int) $term->term_id;
			}
			$groups[ $root ][ $tid ][] = $doc;
		}
		if ( ! $groups ) {
			return '';
		}
		$current = 0;
		$mine    = $post ? get_the_terms( $post, Components::TAX_CAT ) : array();
		$term_id = $term_id ?: ( is_array( $mine ) && $mine ? (int) reset( $mine )->term_id : 0 );
		if ( $term_id ) {
			$anc     = get_ancestors( $term_id, Components::TAX_CAT, 'taxonomy' );
			$current = (int) ( $anc ? end( $anc ) : $term_id );
		}
		$html  = '<form class="dk-doc__search" role="search" method="get" action="' . esc_url( home_url( '/' ) ) . '"><span class="dk-doc__search-icon">' . Icons::get( 'search' ) . '</span><input class="dk-input" type="search" name="s" placeholder="' . esc_attr__( 'Search', 'docuknow' ) . '" aria-label="' . esc_attr__( 'Search documentations', 'docuknow' ) . '" /><input type="hidden" name="post_type" value="' . esc_attr( Components::POST_TYPE ) . '" /></form>';
		$html .= '<div class="dk-tree">';
		$link = static function ( \WP_Post $doc ) use ( $post ): string {
			$on = $post && (int) $doc->ID === (int) $post->ID;
			return '<li><a class="dk-tree__link' . ( $on ? ' is-current' : '' ) . '" href="' . esc_url( (string) get_permalink( $doc ) ) . '"' . ( $on ? ' aria-current="page"' : '' ) . '>' . esc_html( get_the_title( $doc ) ) . '</a></li>';
		};
		uksort( $groups, array( Hierarchy::class, 'compare' ) );
		foreach ( $groups as $root => $by_term ) {
			uksort( $by_term, array( Hierarchy::class, 'compare' ) );
			$term  = $root ? get_term( $root, Components::TAX_CAT ) : null;
			$name  = $term && ! is_wp_error( $term ) ? $term->name : __( 'Documentations', 'docuknow' );
			$open  = ( (int) $root === (int) $current ) ? ' open' : '';
			$total = 0;
			foreach ( $by_term as $items ) {
				$total += count( $items );
			}
			$html .= '<details class="dk-tree__group' . ( $open ? ' is-current' : '' ) . '"' . $open . '><summary class="dk-tree__head"><span class="dk-tree__icon">' . Icons::get( 'folder' ) . '</span><span class="dk-tree__name">' . esc_html( $name ) . '</span><span class="dk-tree__count">' . (int) $total . '</span></summary><ul class="dk-tree__list">';
			foreach ( $by_term as $tid => $items ) {
				if ( (int) $tid === (int) $root ) {
					foreach ( $items as $doc ) {
						$html .= $link( $doc );
					}
				}
			}
			foreach ( $by_term as $tid => $items ) {
				if ( (int) $tid === (int) $root ) {
					continue;
				}
				$sub   = get_term( (int) $tid, Components::TAX_CAT );
				$label = $sub && ! is_wp_error( $sub ) ? $sub->name : __( 'More', 'docuknow' );
				$sopen = (int) $tid === (int) $term_id ? ' open' : '';
				$html .= '<li class="dk-tree__sub-item"><details class="dk-tree__sub"' . $sopen . '><summary class="dk-tree__subhead"><span class="dk-tree__name">' . esc_html( $label ) . '</span><span class="dk-tree__count">' . (int) count( $items ) . '</span></summary><ul class="dk-tree__list dk-tree__list--sub">';
				foreach ( $items as $doc ) {
					$html .= $link( $doc );
				}
				$html .= '</ul></details></li>';
			}
			$html .= '</ul></details>';
		}
		return $html . '</div>';
	}

	/**
	 * Share links (plain URLs, no scripts or trackers).
	 *
	 * @param \WP_Post $post Doc.
	 */
	private static function share( \WP_Post $post ): string {
		$url   = rawurlencode( (string) get_permalink( $post ) );
		$title = rawurlencode( get_the_title( $post ) );
		$links = array(
			__( 'Facebook', 'docuknow' ) => 'https://www.facebook.com/sharer/sharer.php?u=' . $url,
			__( 'X', 'docuknow' )        => 'https://twitter.com/intent/tweet?url=' . $url . '&text=' . $title,
			__( 'LinkedIn', 'docuknow' ) => 'https://www.linkedin.com/sharing/share-offsite/?url=' . $url,
			__( 'Email', 'docuknow' )    => 'mailto:?subject=' . $title . '&body=' . $url,
		);
		$html = '<div class="dk-share"><span class="dk-share__title">' . esc_html__( 'Share this article', 'docuknow' ) . '</span>';
		foreach ( $links as $label => $href ) {
			$html .= '<a class="dk-btn dk-btn--outline dk-btn--sm" href="' . esc_url( $href, array( 'https', 'mailto' ) ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $label ) . '</a>';
		}
		return $html . '</div>';
	}

	/**
	 * Add missing ids to h2 and h3 headings and collect them.
	 *
	 * @param string $html Content.
	 * @return array{html:string,headings:array<int,array{id:string,text:string,level:int}>}
	 */
	public static function add_heading_ids( string $html ): array {
		$headings = array();
		$used     = array();
		$html     = (string) preg_replace_callback(
			'#<h([' . \DocuKnow\Core\Features::toc_levels() . '])([^>]*)>(.*?)</h\1>#is',
			static function ( array $m ) use ( &$headings, &$used ): string {
				$text = trim( wp_strip_all_tags( $m[3] ) );
				if ( '' === $text ) {
					return $m[0];
				}
				if ( preg_match( '/\sid=["\']([^"\']+)["\']/i', $m[2], $idm ) ) {
					$id = sanitize_html_class( $idm[1] );
					$tag = $m[0];
				} else {
					$id  = sanitize_title( $text );
					$id  = '' === $id ? 'section' : $id;
					$tag = '';
				}
				$base = $id;
				$n    = 2;
				while ( isset( $used[ $id ] ) ) {
					$id = $base . '-' . $n++;
				}
				$used[ $id ] = true;
				$headings[]  = array(
					'id'    => $id,
					'text'  => $text,
					'level' => (int) $m[1],
				);
				if ( '' !== $tag ) {
					return $tag;
				}
				return '<h' . $m[1] . $m[2] . ' id="' . esc_attr( $id ) . '">' . $m[3] . '</h' . $m[1] . '>';
			},
			$html
		);
		return array(
			'html'     => $html,
			'headings' => $headings,
		);
	}

	/**
	 * Words in HTML text.
	 *
	 * @param string $html Content.
	 */
	public static function word_count( string $html ): int {
		$text = trim( wp_strip_all_tags( $html ) );
		if ( '' === $text ) {
			return 0;
		}
		$parts = preg_split( '/\s+/u', $text );
		return is_array( $parts ) ? count( $parts ) : 0;
	}

	/**
	 * Minutes to read, at least one.
	 *
	 * @param int $words Word count.
	 */
	public static function minutes( int $words ): int {
		return max( 1, (int) ceil( $words / 200 ) );
	}

	/**
	 * Breadcrumb trail: Docs, first category, title.
	 *
	 * @param \WP_Post $post Doc.
	 */
	private static function crumbs( \WP_Post $post ): string {
		$sep   = '<span class="dk-crumbs__sep">' . Icons::get( 'chevron-right' ) . '</span>';
		$items = array();
		$root  = get_post_type_archive_link( Components::POST_TYPE );
		if ( $root ) {
			$items[] = '<a href="' . esc_url( $root ) . '">' . esc_html( \DocuKnow\Core\Features::crumb_home() ) . '</a>';
		}
		$terms = get_the_terms( $post, Components::TAX_CAT );
		if ( \DocuKnow\Core\Features::on( 'crumb_cat' ) && is_array( $terms ) && $terms ) {
			$term = reset( $terms );
			$url  = get_term_link( $term );
			if ( ! is_wp_error( $url ) ) {
				$items[] = '<a href="' . esc_url( $url ) . '">' . esc_html( $term->name ) . '</a>';
			}
		}
		if ( \DocuKnow\Core\Features::on( 'crumb_title' ) ) {
			$items[] = '<span aria-current="page">' . esc_html( get_the_title( $post ) ) . '</span>';
		}
		return '<nav class="dk-crumbs" aria-label="' . esc_attr__( 'Breadcrumb', 'docuknow' ) . '">' . implode( $sep, $items ) . '</nav>';
	}

	/**
	 * Reading time, owner and review date.
	 *
	 * @param \WP_Post $post  Doc.
	 * @param int      $words Word count.
	 */
	private static function meta_line( \WP_Post $post, int $words ): string {
		$bits   = array();
		if ( \DocuKnow\Core\Features::on( 'read_time' ) ) {
			/* translators: %d: minutes. */
			$bits[] = sprintf( esc_html__( '%d min read', 'docuknow' ), self::minutes( $words ) );
		}
		$owner = (int) get_post_meta( $post->ID, Review::OWNER, true );
		if ( $owner > 0 ) {
			$user = get_userdata( $owner );
			if ( $user ) {
				/* translators: %s: person name. */
				$bits[] = sprintf( esc_html__( 'Owner: %s', 'docuknow' ), esc_html( $user->display_name ) );
			}
		}
		$review = (string) get_post_meta( $post->ID, Review::DATE, true );
		if ( Review::valid_date( $review ) ) {
			/* translators: %s: date. */
			$bits[] = sprintf( esc_html__( 'Review by %s', 'docuknow' ), esc_html( mysql2date( get_option( 'date_format' ), $review ) ) );
		}
		return $bits ? '<p class="dk-doc__meta">' . implode( ' &middot; ', $bits ) . '</p>' : '';
	}

	/**
	 * Table of contents, only for three or more headings.
	 *
	 * @param array $headings Headings.
	 */
	private static function toc( array $headings ): string {
		if ( count( $headings ) < max( 1, (int) \DocuKnow\Core\Features::get( 'toc_min' ) ) ) {
			return '';
		}
		$mods = ( \DocuKnow\Core\Features::on( 'toc_sticky' ) ? ' is-sticky' : '' ) . ( \DocuKnow\Core\Features::on( 'toc_numbers' ) ? ' is-numbered' : '' ) . ( \DocuKnow\Core\Features::on( 'toc_collapse' ) ? ' is-collapsible' : '' );
		$html = '<nav class="dk-toc dk-card' . $mods . '" aria-label="' . esc_attr__( 'Table of contents', 'docuknow' ) . '"><div class="dk-card__body"><p class="dk-toc__title">' . esc_html__( 'Table of Contents', 'docuknow' ) . '</p><ul class="dk-list">';
		foreach ( $headings as $h ) {
			$html .= '<li class="dk-toc__l' . (int) $h['level'] . '"><a href="#' . esc_attr( $h['id'] ) . '">' . esc_html( $h['text'] ) . '</a></li>';
		}
		return $html . '</ul></div></nav>';
	}

	/**
	 * Was this helpful?
	 *
	 * @param \WP_Post $post Doc.
	 */
	private static function feedback( \WP_Post $post ): string {
		return '<div class="dk-feedback" data-dk-feedback data-dk-rest="' . esc_url( rest_url( 'docuknow/v1/feedback' ) ) . '" data-dk-id="' . (int) $post->ID . '" data-dk-thanks="' . esc_attr__( 'Thanks for your feedback.', 'docuknow' ) . '">'
			. '<span class="dk-feedback__q">' . esc_html__( 'Was this helpful?', 'docuknow' ) . '</span>'
			. '<button type="button" class="dk-btn dk-btn--outline dk-btn--sm" data-dk-vote="1">' . Icons::get( 'thumb-up' ) . esc_html__( 'Yes', 'docuknow' ) . '</button>'
			. '<button type="button" class="dk-btn dk-btn--outline dk-btn--sm" data-dk-vote="0">' . Icons::get( 'thumb-down' ) . esc_html__( 'No', 'docuknow' ) . '</button>'
			. '</div>';
	}

	/**
	 * Up to five docs sharing a category with this one.
	 *
	 * @param \WP_Post $post Doc.
	 */
	private static function related( \WP_Post $post ): string {
		$terms = wp_get_object_terms( $post->ID, Components::TAX_CAT, array( 'fields' => 'ids' ) );
		if ( is_wp_error( $terms ) || ! $terms ) {
			return '';
		}
		$args  = array(
				'post_type'           => Components::POST_TYPE,
				'post_status'         => 'publish',
				'posts_per_page'      => 5,
				'post__not_in'        => array( $post->ID ), // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in -- a single ID.
				'no_found_rows'       => true,
				'ignore_sticky_posts' => true,
				'orderby'             => 'title',
				'order'               => 'ASC',
				'tax_query'           => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- five rows, same category.
					array(
						'taxonomy' => Components::TAX_CAT,
						'field'    => 'term_id',
						'terms'    => array_map( 'intval', $terms ),
					),
				),
		);
		$posts = get_posts( (array) apply_filters( 'docuknow_doc_query_args', $args ) );
		if ( ! $posts ) {
			return '';
		}
		$html = '<aside class="dk-related"><h3 class="dk-related__title">' . esc_html__( 'Related documentations', 'docuknow' ) . '</h3><ul class="dk-list">';
		foreach ( $posts as $p ) {
			$html .= '<li><a href="' . esc_url( (string) get_permalink( $p ) ) . '">' . Icons::get( 'file' ) . '<span>' . esc_html( get_the_title( $p ) ) . '</span>' . Icons::get( 'arrow-right' ) . '</a></li>';
		}
		return $html . '</ul></aside>';
	}

	/**
	 * Colour scheme from settings.
	 */
	private static function scheme(): string {
		$v = (string) apply_filters( 'docuknow_scheme', 'auto' );
		return in_array( $v, array( 'light', 'dark', 'auto' ), true ) ? $v : 'auto';
	}
}
