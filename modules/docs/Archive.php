<?php
/**
 * Archive pages: /documentation/, a doc category and a knowledge base get the DocuKnow layout inside
 * the theme's own header and footer, instead of the theme's plain post list. One switch in
 * Settings, Features turns it off; the docuknow_style_archives filter can too.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Modules\Docs;

use DocuKnow\Core\Assets;
use DocuKnow\Core\Features;
use DocuKnow\Core\Icons;
use DocuKnow\Core\Layout\Renderer;

defined( 'ABSPATH' ) || exit;

final class Archive {

	/**
	 * Hook registration.
	 */
	public static function init(): void {
		add_filter( 'template_include', array( self::class, 'template' ), 99 );
	}

	/**
	 * Which DocuKnow archive is being viewed: docs, category, kb, or an empty string.
	 */
	private static function kind(): string {
		if ( is_singular( Components::POST_TYPE ) ) {
			return 'single';
		}
		if ( is_search() && Components::POST_TYPE === get_query_var( 'post_type' ) ) {
			return 'search';
		}
		if ( is_post_type_archive( Components::POST_TYPE ) ) {
			return 'docs';
		}
		if ( is_post_type_archive( 'dk_release' ) ) {
			return 'releases';
		}
		if ( is_tax( Components::TAX_CAT ) ) {
			return 'category';
		}
		if ( is_tax( Components::TAX_KB ) ) {
			return 'kb';
		}
		return '';
	}

	/**
	 * Swap the theme template for ours on DocuKnow archives.
	 *
	 * @param string $template Template path chosen by WordPress.
	 */
	public static function template( $template ) {
		$kind = is_admin() ? '' : self::kind();
		if ( '' === $kind ) {
			return $template;
		}
		if ( 'single' === $kind ) {
			if ( ! Features::on( 'single_styled' ) || ! (bool) apply_filters( 'docuknow_style_single', true ) ) {
				return $template;
			}
		} elseif ( ! Features::on( 'archive_styled' ) || ! (bool) apply_filters( 'docuknow_style_archives', true ) ) {
			return $template;
		}
		return __DIR__ . '/archive-template.php';
	}

	/**
	 * The module HTML for the archive being viewed.
	 */
	public static function html(): string {
		switch ( self::kind() ) {
			case 'single':
				return self::single_html();
			case 'search':
				return self::search_html();
			case 'category':
				return CategoryPage::render();
			case 'kb':
				return Renderer::module( 'kb' );
			case 'releases':
				return Renderer::module( 'changelog', array( 'limit' => 50, 'product' => '' ) );
			default:
				return self::docs_html();
		}
	}

	/**
	 * The doc being viewed, printed through the normal content filters with the page flag on so the
	 * DocuKnow layout adds the doc title.
	 */
	private static function single_html(): string {
		$out = '';
		while ( have_posts() ) {
			the_post();
			if ( post_password_required() ) {
				$out .= '<div class="dk dk-doc alignwide">' . get_the_password_form() . '</div>';
				continue;
			}
			Single::$page = true;
			$out         .= (string) apply_filters( 'the_content', get_the_content() ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core filter.
			Single::$page = false;
		}
		return $out;
	}

	/**
	 * Search results for docs: hero search, count, result cards, pagination, empty state.
	 */
	private static function search_html(): string {
		global $wp_query;
		Assets::enqueue();
		$query = get_search_query();
		$hero  = Components::search( array(), array( 'args' => array() ) );
		$hero  = str_replace( 'name="s" ', 'name="s" value="' . esc_attr( $query ) . '" ', $hero );
		$total = isset( $wp_query->found_posts ) ? (int) $wp_query->found_posts : 0;
		/* translators: %s: search words. */
		$title = sprintf( __( 'Search results for "%s"', 'docuknow' ), $query );
		/* translators: %s: number of results. */
		$count = sprintf( _n( '%s result', '%s results', $total, 'docuknow' ), number_format_i18n( $total ) );
		$html  = '<div class="dk dk-searchpage alignwide' . \DocuKnow\Core\Series::root_class( 'docs' ) . '" data-dk-module="docs" data-dk-scheme="auto">' . $hero
			. '<header class="dk-searchpage__head"><h1 class="dk-searchpage__title">' . esc_html( $title ) . '</h1><span class="dk-muted">' . esc_html( $count ) . '</span></header>';
		if ( ! have_posts() ) {
			$base = (string) get_post_type_archive_link( Components::POST_TYPE );
			return $html . '<div class="dk-card dk-searchpage__empty"><div class="dk-card__body"><span class="dk-searchpage__empty-icon">' . Icons::get( 'search' ) . '</span><p class="dk-searchpage__empty-title">' . esc_html__( 'No docs matched your search.', 'docuknow' ) . '</p><p class="dk-muted">' . esc_html__( 'Try different or fewer words.', 'docuknow' ) . '</p>'
				. ( '' !== $base ? '<a class="dk-btn dk-btn--outline dk-btn--sm" href="' . esc_url( $base ) . '">' . esc_html__( 'Browse all docs', 'docuknow' ) . '</a>' : '' ) . '</div></div></div>';
		}
		$html .= '<ul class="dk-results">';
		while ( have_posts() ) {
			the_post();
			$post  = get_post();
			$terms = get_the_terms( $post, Components::TAX_CAT );
			$cat   = is_array( $terms ) && $terms ? $terms[0]->name : '';
			$text  = '' !== trim( (string) $post->post_excerpt ) ? (string) $post->post_excerpt : excerpt_remove_blocks( strip_shortcodes( (string) $post->post_content ) );
			$text  = wp_trim_words( wp_strip_all_tags( (string) preg_replace( '/<\/?(p|h[1-6]|li|div|br|td|th|tr|blockquote|pre)\b[^>]*>/i', ' ', $text ) ), 28 );
			$html .= '<li class="dk-card dk-result"><a class="dk-result__link" href="' . esc_url( (string) get_permalink( $post ) ) . '">'
				. ( '' !== $cat ? '<span class="dk-result__cat">' . Icons::get( 'folder' ) . esc_html( $cat ) . '</span>' : '' )
				. '<h3 class="dk-result__title">' . esc_html( get_the_title( $post ) ) . '</h3>'
				. ( '' !== $text ? '<p class="dk-result__excerpt">' . esc_html( $text ) . '</p>' : '' )
				. '</a></li>';
		}
		$html .= '</ul>';
		$links = paginate_links( array( 'type' => 'array', 'prev_text' => '&lsaquo;', 'next_text' => '&rsaquo;', 'mid_size' => 1 ) );
		if ( is_array( $links ) && $links ) {
			$html .= '<nav class="dk-pager" aria-label="' . esc_attr__( 'Search results pages', 'docuknow' ) . '">' . implode( '', $links ) . '</nav>';
		}
		wp_reset_postdata();
		return $html . '</div>';
	}

	/**
	 * Products that have at least one published doc, as id => array( name, slug, description, count ).
	 */
	private static function products(): array {
		if ( ! taxonomy_exists( Product::TAX ) ) {
			return array();
		}
		$terms = get_terms(
			array(
				'taxonomy'   => Product::TAX,
				'hide_empty' => false,
			)
		);
		$out   = array();
		foreach ( is_array( $terms ) ? $terms : array() as $term ) {
			$query = new \WP_Query(
				(array) apply_filters(
					'docuknow_doc_query_args',
					array(
						'post_type'      => Components::POST_TYPE,
						'post_status'    => 'publish',
						'posts_per_page' => 1,
						'orderby'        => 'modified',
						'order'          => 'DESC',
						'fields'         => 'ids',
						'tax_query'      => Product::scope_tax( (int) $term->term_id ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- one product.
					)
				)
			);
			if ( $query->found_posts > 0 ) {
				$out[ (int) $term->term_id ] = array(
					'name'  => $term->name,
					'slug'  => $term->slug,
					'desc'  => trim( (string) $term->description ),
					'count' => (int) $query->found_posts,
					'cats'  => count( Product::term_ids( Components::TAX_CAT, (int) $term->term_id ) ),
					'when'  => $query->posts ? (string) get_the_modified_date( '', (int) $query->posts[0] ) : '',
					'image' => \DocuKnow\Modules\Changelog\Products::image_id( (int) $term->term_id ),
				);
			}
		}
		return $out;
	}

	/**
	 * Docs archive: a product picker when there are two or more products, the docs of the chosen
	 * product (?dk_product=slug) with a link back, or just the docs when there is one product.
	 */
	private static function docs_html(): string {
		$list = (bool) apply_filters( 'docuknow_archive_products', Features::on( 'archive_products' ) ) ? self::products() : array();
		if ( count( $list ) < 2 ) {
			return Renderer::module( 'docs' );
		}
		$base   = (string) get_post_type_archive_link( Components::POST_TYPE );
		$chosen = isset( $_GET['dk_product'] ) ? sanitize_title( wp_unslash( $_GET['dk_product'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only display choice.
		foreach ( $list as $item ) {
			if ( $item['slug'] === $chosen ) {
				return \DocuKnow\Core\ProductTheme::apply(
					Product::slug_id( $chosen ),
					static function () use ( $base, $item, $chosen ): string {
						return '<div class="dk dk-products__bar alignwide' . \DocuKnow\Core\Series::root_class( 'docs' ) . '" data-dk-module="docs" data-dk-scheme="auto"><a class="dk-btn dk-btn--sm dk-btn--outline" href="' . esc_url( $base ) . '">&larr; ' . esc_html__( 'All products', 'docuknow' ) . '</a> <strong class="dk-products__current">' . esc_html( $item['name'] ) . '</strong></div>'
					. Product::scope(
						$chosen,
						static function (): string {
							return Renderer::module( 'docs' );
						}
					);
					}
				);
			}
		}
		Assets::enqueue();
		$html = '<div class="dk dk-products alignwide' . \DocuKnow\Core\Series::root_class( 'docs' ) . '" data-dk-module="docs" data-dk-scheme="auto"><header class="dk-products__head"><h1 class="dk-products__title">' . esc_html__( 'Choose a product', 'docuknow' ) . '</h1><p class="dk-products__sub">' . esc_html__( 'Pick a product to read its documentation.', 'docuknow' ) . '</p></header><div class="dk-catgrid">';
		foreach ( $list as $item ) {
			/* translators: %s: number of docs. */
			$count = sprintf( _n( '%s doc', '%s docs', $item['count'], 'docuknow' ), number_format_i18n( $item['count'] ) );
			/* translators: %s: number of categories. */
			$count = sprintf( _n( '%s category', '%s categories', $item['cats'], 'docuknow' ), number_format_i18n( $item['cats'] ) ) . ' · ' . $count;
			if ( '' !== $item['when'] ) {
				/* translators: %s: date. */
				$count .= ' · ' . sprintf( __( 'Updated %s', 'docuknow' ), $item['when'] );
			}
			$html .= '<a class="dk-card dk-cat dk-product" href="' . esc_url( add_query_arg( 'dk_product', $item['slug'], $base ) ) . '">' . ( $item['image'] ? '<div class="dk-product__img">' . wp_get_attachment_image( $item['image'], 'medium_large', false, array( 'loading' => 'lazy' ) ) . '</div>' : '<div class="dk-product__img dk-product__img--empty" aria-hidden="true">' . Icons::get( 'folder' ) . '</div>' ) . '<div class="dk-card__body"><div class="dk-cat__head"><span class="dk-cat__icon">' . Icons::get( 'folder' ) . '</span><div class="dk-cat__text"><h3 class="dk-cat__title">' . esc_html( $item['name'] ) . '</h3><span class="dk-cat__count">' . esc_html( $count ) . '</span></div></div>'
				. ( '' !== $item['desc'] ? '<p class="dk-muted">' . esc_html( $item['desc'] ) . '</p>' : '' ) . '</div></a>';
		}
		return $html . '</div></div>';
	}

	/**
	 * Print the whole page: theme header, module, theme footer. Block themes use their header and
	 * footer template parts; classic themes use get_header() and get_footer().
	 */
	public static function output(): void {
		$html = self::html();
		if ( function_exists( 'wp_is_block_theme' ) && wp_is_block_theme() ) {
			echo '<!doctype html><html ' . get_language_attributes() . '><head><meta charset="' . esc_attr( get_bloginfo( 'charset' ) ) . '" /><meta name="viewport" content="width=device-width, initial-scale=1" />'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core helper.
			wp_head();
			echo '</head><body class="' . esc_attr( implode( ' ', get_body_class( 'dk-archive-page' ) ) ) . '">';
			wp_body_open();
			echo '<div class="wp-site-blocks">' . do_blocks( '<!-- wp:template-part {"slug":"header","tagName":"header"} /-->' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- block output.
			echo '<main class="dk-archive wp-block-group">' . $html . '</main>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the renderer escapes its own output.
			echo do_blocks( '<!-- wp:template-part {"slug":"footer","tagName":"footer"} /-->' ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- block output.
			wp_footer();
			echo '</body></html>';
			return;
		}
		get_header();
		\DocuKnow\Core\ThemeCompat::open();
		echo '<main id="dk-archive-main" class="dk-archive site-main">' . $html . '</main>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the renderer escapes its own output.
		\DocuKnow\Core\ThemeCompat::close();
		get_footer();
	}
}
