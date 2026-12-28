<?php
/**
 * Demo content: one click loads a complete sample product (Orbit CRM) with knowledge bases,
 * categories, docs, releases, plans, glossary terms and an FAQ, plus a demo page for every
 * series this site can use. Data comes from templates/demo/<id>.json (no code, no remote calls).
 *
 * Everything it makes is marked with the _docuknow_demo meta and listed in the docuknow_demo option,
 * so loading again updates in place and "Remove demo content" takes away only what it made.
 * An existing product, knowledge base or category with the same slug is reused when it holds no
 * published docs, so an old hand-made demo is repaired instead of duplicated.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Core;

use DocuKnow\Modules\Docs\CategoriesPage;
use DocuKnow\Modules\Docs\Components;
use DocuKnow\Modules\Docs\Product;

defined( 'ABSPATH' ) || exit;

final class DemoContent {

	public const OPTION = 'docuknow_demo';
	public const MARK   = '_docuknow_demo';
	public const SET    = 'orbit-crm';

	/** Shortcode tag per module, in page order. */
	private const MODULES = array(
		'docs'      => 'docuknow_docs',
		'kb'        => 'docuknow_kb',
		'changelog' => 'docuknow_changelog',
		'pricing'   => 'docuknow_pricing',
	);

	/**
	 * The demo data set.
	 */
	public static function data(): array {
		$file = DOCUKNOW_DIR . 'templates/demo/' . self::SET . '.json';
		$raw  = is_readable( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- plugin file.
		return is_array( $raw ) ? $raw : array();
	}

	/**
	 * What the last load made: product, terms, posts, pages.
	 */
	public static function state(): array {
		$state = get_option( self::OPTION, array() );
		return is_array( $state ) ? $state : array();
	}

	/**
	 * Whether the demo is loaded.
	 */
	public static function loaded(): bool {
		return ! empty( self::state()['product'] );
	}

	/**
	 * Load or update the demo. Returns counts for the notice.
	 *
	 * @return array{docs:int,pages:int,ok:bool}
	 */
	public static function load(): array {
		$data = self::data();
		if ( ! $data || ! taxonomy_exists( Product::TAX ) ) {
			return array( 'docs' => 0, 'pages' => 0, 'ok' => false );
		}
		$state = self::state();
		$state = array(
			'product' => 0,
			'adopted' => (array) ( $state['adopted'] ?? array() ),
			'terms'   => (array) ( $state['terms'] ?? array() ),
			'posts'   => (array) ( $state['posts'] ?? array() ),
			'pages'   => (array) ( $state['pages'] ?? array() ),
		);

		$product = apply_filters( 'docuknow_demo_own_product', false ) ? self::term( Product::TAX, $data['product'], 0, $state ) : Product::current();
		if ( ! $product ) {
			return array( 'docs' => 0, 'pages' => 0, 'ok' => false );
		}
		$state['product'] = $product;

		$kbs = array();
		foreach ( (array) ( $data['kbs'] ?? array() ) as $row ) {
			$id = self::term( Components::TAX_KB, $row, 0, $state );
			if ( $id ) {
				update_term_meta( $id, Product::META, $product );
				update_term_meta( $id, 'docuknow_order', (int) ( $row['order'] ?? 0 ) );
				$kbs[ $row['slug'] ] = $id;
			}
		}

		$cats = array();
		foreach ( (array) ( $data['categories'] ?? array() ) as $row ) {
			$parent = isset( $row['parent'], $cats[ $row['parent'] ] ) ? $cats[ $row['parent'] ] : 0;
			$id     = self::term( Components::TAX_CAT, $row, $parent, $state );
			if ( $id ) {
				update_term_meta( $id, Product::META, $product );
				update_term_meta( $id, 'docuknow_order', (int) ( $row['order'] ?? 0 ) );
				if ( isset( $kbs[ $row['kb'] ?? '' ] ) ) {
					update_term_meta( $id, CategoriesPage::META_KB, $kbs[ $row['kb'] ] );
				}
				$cats[ $row['slug'] ] = $id;
			}
		}

		$docs = 0;
		foreach ( (array) ( $data['docs'] ?? array() ) as $row ) {
			$id = self::post( Components::POST_TYPE, $row['slug'], $row['title'], (string) $row['content'], (string) ( $row['excerpt'] ?? '' ), (int) ( $row['order'] ?? 0 ), $state );
			if ( $id ) {
				wp_set_object_terms( $id, isset( $kbs[ $row['kb'] ] ) ? array( $kbs[ $row['kb'] ] ) : array(), Components::TAX_KB );
				wp_set_object_terms( $id, isset( $cats[ $row['category'] ] ) ? array( $cats[ $row['category'] ] ) : array(), Components::TAX_CAT );
				wp_set_object_terms( $id, array( $product ), Product::TAX );
				++$docs;
			}
		}

		foreach ( (array) ( $data['releases'] ?? array() ) as $row ) {
			$id = self::post( 'docuknow_release', $row['slug'], $row['title'], '', '', 0, $state, (string) $row['date'] . ' 09:00:00' );
			if ( $id ) {
				update_post_meta( $id, 'docuknow_version', sanitize_text_field( (string) $row['version'] ) );
				update_post_meta( $id, 'docuknow_release_date', sanitize_text_field( (string) $row['date'] ) );
				update_post_meta( $id, 'docuknow_changes_text', sanitize_textarea_field( implode( "\n", (array) $row['changes'] ) ) );
				wp_set_object_terms( $id, array( $product ), Product::TAX );
			}
		}

		foreach ( (array) ( $data['plans'] ?? array() ) as $row ) {
			$id = self::post( 'docuknow_plan', $row['slug'], $row['title'], '', (string) $row['excerpt'], (int) $row['order'], $state );
			if ( $id ) {
				update_post_meta( $id, 'docuknow_price_monthly', sanitize_text_field( (string) $row['monthly'] ) );
				update_post_meta( $id, 'docuknow_price_yearly', sanitize_text_field( (string) $row['yearly'] ) );
				update_post_meta( $id, 'docuknow_currency', sanitize_text_field( (string) $row['currency'] ) );
				update_post_meta( $id, 'docuknow_features', sanitize_textarea_field( implode( "\n", (array) $row['features'] ) ) );
				update_post_meta( $id, 'docuknow_cta_label', sanitize_text_field( (string) $row['cta'] ) );
				update_post_meta( $id, 'docuknow_cta_url', '#' );
				update_post_meta( $id, 'docuknow_featured', (int) $row['featured'] );
				wp_set_object_terms( $id, array( $product ), Product::TAX );
			}
		}

		foreach ( (array) ( $data['glossary'] ?? array() ) as $row ) {
			$id = self::post( 'docuknow_term', $row['slug'], $row['title'], '', (string) $row['definition'], 0, $state );
			if ( $id ) {
				wp_set_object_terms( $id, array( $product ), Product::TAX );
			}
		}

		$faq = 0;
		if ( ! empty( $data['faq']['items'] ) ) {
			$faq = self::post( 'docuknow_faq', self::SET . '-faq', (string) $data['faq']['title'], '', '', 0, $state );
			if ( $faq ) {
				$items = array();
				foreach ( (array) $data['faq']['items'] as $item ) {
					$items[] = array(
						'q' => sanitize_text_field( (string) $item['q'] ),
						'a' => wp_kses_post( (string) $item['a'] ),
					);
				}
				update_post_meta( $faq, 'docuknow_faq_items', $items );
			}
		}

		$pages = self::pages( (string) get_term( $product, Product::TAX )->slug, $faq, $state );

		update_option( self::OPTION, $state, false );
		do_action( 'docuknow_demo_loaded', $state );
		return array( 'docs' => $docs, 'pages' => $pages, 'ok' => true );
	}

	/**
	 * Demo pages: an index page, then one page per series with every module in that series.
	 *
	 * @param string $product Product slug.
	 * @param int    $faq     FAQ group id.
	 * @param array  $state   State (by reference).
	 * @return int Pages made or updated.
	 */
	private static function pages( string $product, int $faq, array &$state ): int {
		$labels = array(
			'docs'      => __( 'Documentation', 'docuknow' ),
			'kb'        => __( 'Knowledge base', 'docuknow' ),
			'changelog' => __( 'Changelog', 'docuknow' ),
			'pricing'   => __( 'Pricing', 'docuknow' ),
		);
		$index = self::post( 'page', 'docuknow-demo', __( 'DocuKnow demo', 'docuknow' ), '', '', 0, $state );
		if ( ! $index ) {
			return 0;
		}
		$made  = 1;
		$links = '';
		foreach ( Series::all() as $id => $series ) {
			if ( ! Series::usable( $series ) ) {
				continue;
			}
			$name = (string) $series['name'];
			$slug = 'docuknow-demo-' . sanitize_title( $name );
			$body = '<!-- wp:paragraph --><p>' . esc_html( (string) ( $series['series']['tagline'] ?? '' ) ) . '</p><!-- /wp:paragraph -->';
			foreach ( self::MODULES as $module => $tag ) {
				$body .= "\n" . '<!-- wp:heading --><h2 class="wp-block-heading">' . esc_html( $labels[ $module ] ) . '</h2><!-- /wp:heading -->';
				$body .= "\n" . '<!-- wp:shortcode -->[' . $tag . ' product="' . esc_attr( $product ) . '" series="' . esc_attr( sanitize_title( $name ) ) . '"]<!-- /wp:shortcode -->';
				if ( 'pricing' === $module && $faq ) {
					$body .= "\n" . '<!-- wp:shortcode -->[docuknow_faq id="' . (int) $faq . '"]<!-- /wp:shortcode -->';
				}
			}
			$body .= "\n" . '<!-- wp:heading --><h2 class="wp-block-heading">' . esc_html__( 'Glossary', 'docuknow' ) . '</h2><!-- /wp:heading -->';
			$body .= "\n" . '<!-- wp:shortcode -->[docuknow_glossary product="' . esc_attr( $product ) . '"]<!-- /wp:shortcode -->';
			/* translators: %s: series name, for example Ocean. */
			$page = self::post( 'page', $slug, sprintf( __( '%s series', 'docuknow' ), $name ), $body, '', 0, $state, '', $index );
			if ( $page ) {
				++$made;
				$links .= '<li><a href="' . esc_url( (string) get_permalink( $page ) ) . '"><strong>' . esc_html( $name ) . '</strong></a> - ' . esc_html( (string) ( $series['series']['tagline'] ?? '' ) ) . '</li>';
			}
		}
		$intro  = '<!-- wp:paragraph --><p>' . esc_html__( 'Orbit CRM is sample content made by DocuKnow. Each page below shows the same content in one series: documentation, knowledge base, changelog, pricing with FAQ, and glossary.', 'docuknow' ) . '</p><!-- /wp:paragraph -->';
		$intro .= "\n" . '<!-- wp:list --><ul class="wp-block-list">' . $links . '</ul><!-- /wp:list -->';
		$intro .= "\n" . '<!-- wp:paragraph --><p>' . esc_html__( 'Remove the demo any time from DocuKnow, Import / Export.', 'docuknow' ) . '</p><!-- /wp:paragraph -->';
		wp_update_post(
			array(
				'ID'           => $index,
				'post_content' => $intro,
			)
		);
		return $made;
	}

	/**
	 * Find or make a term. Reuses a demo term, or a term with the same slug that holds no published posts.
	 *
	 * @param string $taxonomy Taxonomy.
	 * @param array  $row      slug, name, description.
	 * @param int    $parent   Parent term id.
	 * @param array  $state    State (by reference).
	 */
	private static function term( string $taxonomy, array $row, int $parent, array &$state ): int {
		$slug = sanitize_title( (string) ( $row['slug'] ?? '' ) );
		$name = sanitize_text_field( (string) ( $row['name'] ?? '' ) );
		if ( '' === $slug || '' === $name ) {
			return 0;
		}
		$args = array(
			'description' => sanitize_textarea_field( (string) ( $row['description'] ?? '' ) ),
			'parent'      => $parent,
		);
		$key  = $taxonomy . ':' . $slug;
		$id   = (int) ( $state['terms'][ $key ] ?? 0 );
		$term = $id ? get_term( $id, $taxonomy ) : null;
		if ( ! $term instanceof \WP_Term ) {
			$found = get_term_by( 'slug', $slug, $taxonomy );
			if ( $found instanceof \WP_Term && ( get_term_meta( $found->term_id, self::MARK, true ) || 0 === (int) $found->count ) ) {
				$term                     = $found;
				$state['adopted'][ $key ] = (int) $found->term_id;
			}
		}
		if ( $term instanceof \WP_Term ) {
			wp_update_term( $term->term_id, $taxonomy, array_merge( $args, array( 'name' => $name ) ) );
			$id = (int) $term->term_id;
		} else {
			$made = wp_insert_term( $name, $taxonomy, array_merge( $args, array( 'slug' => $slug ) ) );
			if ( is_wp_error( $made ) ) {
				$made = wp_insert_term( $name, $taxonomy, array_merge( $args, array( 'slug' => $slug . '-demo' ) ) );
			}
			if ( is_wp_error( $made ) ) {
				return 0;
			}
			$id = (int) $made['term_id'];
			unset( $state['adopted'][ $key ] );
		}
		update_term_meta( $id, self::MARK, self::SET );
		$state['terms'][ $key ] = $id;
		return $id;
	}

	/**
	 * Find (by the demo list) or make a published post.
	 *
	 * @param string $type    Post type.
	 * @param string $slug    Slug.
	 * @param string $title   Title.
	 * @param string $content Content (HTML).
	 * @param string $excerpt Excerpt.
	 * @param int    $order   Menu order.
	 * @param array  $state   State (by reference).
	 * @param string $date    Optional post date (Y-m-d H:i:s).
	 * @param int    $parent  Parent post id (pages).
	 */
	private static function post( string $type, string $slug, string $title, string $content, string $excerpt, int $order, array &$state, string $date = '', int $parent = 0 ): int {
		if ( ! post_type_exists( $type ) ) {
			return 0;
		}
		$key  = $type . ':' . $slug;
		$list = 'page' === $type ? 'pages' : 'posts';
		$id   = (int) ( $state[ $list ][ $key ] ?? 0 );
		$old  = $id ? get_post( $id ) : null;
		$post = array(
			'post_type'    => $type,
			'post_title'   => $title,
			'post_name'    => $slug,
			'post_content' => wp_kses_post( $content ),
			'post_excerpt' => sanitize_textarea_field( $excerpt ),
			'post_status'  => 'publish',
			'menu_order'   => $order,
			'post_parent'  => $parent,
		);
		if ( '' !== $date ) {
			$post['post_date'] = $date;
		}
		if ( $old instanceof \WP_Post && 'trash' !== $old->post_status && $type === $old->post_type ) {
			$post['ID'] = $old->ID;
			if ( 'page' === $type && '' === $content ) {
				unset( $post['post_content'] );
			}
			$id = wp_update_post( wp_slash( $post ), true );
		} else {
			$id = wp_insert_post( wp_slash( $post ), true );
		}
		if ( is_wp_error( $id ) || ! $id ) {
			return 0;
		}
		update_post_meta( (int) $id, self::MARK, self::SET );
		$state[ $list ][ $key ] = (int) $id;
		return (int) $id;
	}

	/**
	 * Remove what the demo made: posts and pages go to the trash, its own terms are deleted.
	 * Terms it reused from before are kept, only their demo mark is removed.
	 *
	 * @return int Items removed.
	 */
	public static function remove(): int {
		$state = self::state();
		$count = 0;
		foreach ( array_merge( (array) ( $state['posts'] ?? array() ), (array) ( $state['pages'] ?? array() ) ) as $id ) {
			if ( get_post( (int) $id ) instanceof \WP_Post && wp_trash_post( (int) $id ) ) {
				++$count;
			}
		}
		$adopted = (array) ( $state['adopted'] ?? array() );
		foreach ( array_reverse( (array) ( $state['terms'] ?? array() ), true ) as $key => $id ) {
			$taxonomy = (string) strtok( (string) $key, ':' );
			if ( isset( $adopted[ $key ] ) ) {
				delete_term_meta( (int) $id, self::MARK );
				continue;
			}
			if ( taxonomy_exists( $taxonomy ) && true === wp_delete_term( (int) $id, $taxonomy ) ) {
				++$count;
			}
		}
		delete_option( self::OPTION );
		return $count;
	}
}
