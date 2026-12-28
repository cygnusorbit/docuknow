<?php
/**
 * Data sets that Import / Export can move: one definition per kind of content.
 * Each set lists its columns and knows how to read rows from the site and create content from rows.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Core\Admin;

use DocuKnow\Modules\Changelog\Module as Changelog;
use DocuKnow\Modules\Changelog\Parser;
use DocuKnow\Modules\Changelog\Products as ReleaseProducts;
use DocuKnow\Modules\Docs\Components;
use DocuKnow\Modules\Docs\Glossary;
use DocuKnow\Modules\Docs\Review;
use DocuKnow\Modules\Docs\Transfer;
use DocuKnow\Modules\Pricing\Module as Pricing;
use DocuKnow\Modules\Pricing\Plans;
use DocuKnow\Modules\Pricing\Products as PlanProducts;

defined( 'ABSPATH' ) || exit;

final class DataSets {

	/**
	 * Every set: label, XML row tag, columns and a short description.
	 *
	 * @return array<string,array<string,mixed>>
	 */
	public static function all(): array {
		return array(
			'docs'      => array(
				'label'   => __( 'Documentations', 'docuknow' ),
				'tag'     => 'doc',
				'columns' => Transfer::COLUMNS,
			),
			'taxonomy'  => array(
				'label'   => __( 'Knowledge bases and categories', 'docuknow' ),
				'tag'     => 'term',
				'columns' => array( 'title', 'type', 'slug', 'description', 'parent' ),
			),
			'glossary'  => array(
				'label'   => __( 'Glossary', 'docuknow' ),
				'tag'     => 'term',
				'columns' => array( 'title', 'definition', 'status' ),
			),
			'changelog' => array(
				'label'   => __( 'Changelog (products and releases)', 'docuknow' ),
				'tag'     => 'release',
				'columns' => array( 'title', 'product', 'version', 'date', 'changes', 'status', 'menu_order' ),
			),
			'pricing'   => array(
				'label'   => __( 'Pricing (products and plans)', 'docuknow' ),
				'tag'     => 'plan',
				'columns' => array( 'title', 'product', 'excerpt', 'currency', 'monthly', 'yearly', 'features', 'cta_label', 'cta_url', 'featured', 'status', 'menu_order' ),
			),
		);
	}

	/**
	 * Valid set key from request input.
	 *
	 * @param string $key Requested key.
	 */
	public static function key( string $key ): string {
		$key = sanitize_key( $key );
		return isset( self::all()[ $key ] ) ? $key : 'docs';
	}

	/**
	 * Rows of one set.
	 *
	 * @param string $key Set key.
	 * @return array<int,array<string,string>>
	 */
	public static function collect( string $key ): array {
		switch ( $key ) {
			case 'taxonomy':
				return self::collect_taxonomy();
			case 'glossary':
				return self::collect_posts( Glossary::POST_TYPE, 'glossary' );
			case 'changelog':
				return self::collect_posts( Changelog::POST_TYPE, 'changelog' );
			case 'pricing':
				return self::collect_posts( Pricing::POST_TYPE, 'pricing' );
			default:
				return ToolsPage::collect();
		}
	}

	/**
	 * Create content from rows. Returns how many rows were created.
	 *
	 * @param string                          $key     Set key.
	 * @param array<int,array<string,string>> $rows    Rows.
	 * @param bool                            $publish Publish rows marked published (otherwise drafts).
	 */
	public static function insert( string $key, array $rows, bool $publish ): int {
		$made = 0;
		if ( 'taxonomy' === $key ) {
			usort(
				$rows,
				static function ( array $a, array $b ): int {
					return ( '' === ( $a['parent'] ?? '' ) ? 0 : 1 ) <=> ( '' === ( $b['parent'] ?? '' ) ? 0 : 1 );
				}
			);
		}
		foreach ( $rows as $row ) {
			if ( 'docs' === $key ) {
				$ok = ToolsPage::insert( $row, $publish );
			} elseif ( 'taxonomy' === $key ) {
				$ok = self::insert_term( $row );
			} else {
				$ok = self::insert_post( $key, $row, $publish );
			}
			if ( $ok ) {
				++$made;
			}
		}
		return $made;
	}

	/**
	 * Names of the terms on a post, joined with "|".
	 *
	 * @param int    $post_id  Post.
	 * @param string $taxonomy Taxonomy.
	 */
	private static function term_names( int $post_id, string $taxonomy ): string {
		$names = wp_get_object_terms( $post_id, $taxonomy, array( 'fields' => 'names' ) );
		return is_wp_error( $names ) ? '' : implode( '|', $names );
	}

	/**
	 * Knowledge bases and doc categories as rows (parent given by name).
	 *
	 * @return array<int,array<string,string>>
	 */
	private static function collect_taxonomy(): array {
		$rows = array();
		foreach ( array(
			'kb'       => Components::TAX_KB,
			'category' => Components::TAX_CAT,
		) as $type => $tax ) {
			$terms = get_terms( array( 'taxonomy' => $tax, 'hide_empty' => false ) );
			if ( ! is_array( $terms ) ) {
				continue;
			}
			foreach ( $terms as $t ) {
				$parent = $t->parent ? get_term( (int) $t->parent, $tax ) : null;
				$rows[] = array(
					'title'       => (string) $t->name,
					'type'        => $type,
					'slug'        => (string) $t->slug,
					'description' => (string) $t->description,
					'parent'      => $parent && ! is_wp_error( $parent ) ? (string) $parent->name : '',
				);
			}
		}
		return array_slice( $rows, 0, Transfer::MAX_ROWS );
	}

	/**
	 * Posts of one type as rows.
	 *
	 * @param string $post_type Post type.
	 * @param string $key       Set key.
	 * @return array<int,array<string,string>>
	 */
	private static function collect_posts( string $post_type, string $key ): array {
		$posts = get_posts(
			array(
				'post_type'      => $post_type,
				'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
				'posts_per_page' => Transfer::MAX_ROWS,
				'no_found_rows'  => true,
				'orderby'        => 'menu_order title',
				'order'          => 'ASC',
			)
		);
		$rows  = array();
		foreach ( $posts as $post ) {
			$status = 'publish' === $post->post_status ? 'publish' : 'draft';
			$meta   = static function ( string $k ) use ( $post ): string {
				return (string) get_post_meta( $post->ID, $k, true );
			};
			if ( 'glossary' === $key ) {
				$rows[] = array(
					'title'      => (string) $post->post_title,
					'definition' => (string) $post->post_excerpt,
					'status'     => $status,
				);
			} elseif ( 'changelog' === $key ) {
				$rows[] = array(
					'title'      => (string) $post->post_title,
					'product'    => self::term_names( $post->ID, ReleaseProducts::TAX ),
					'version'    => $meta( Changelog::VERSION ),
					'date'       => $meta( Changelog::DATE ),
					'changes'    => $meta( Changelog::CHANGES ),
					'status'     => $status,
					'menu_order' => (string) (int) $post->menu_order,
				);
			} else {
				$rows[] = array(
					'title'      => (string) $post->post_title,
					'product'    => self::term_names( $post->ID, PlanProducts::TAX ),
					'excerpt'    => (string) $post->post_excerpt,
					'currency'   => $meta( 'docuknow_currency' ),
					'monthly'    => $meta( 'docuknow_price_monthly' ),
					'yearly'     => $meta( 'docuknow_price_yearly' ),
					'features'   => $meta( 'docuknow_features' ),
					'cta_label'  => $meta( 'docuknow_cta_label' ),
					'cta_url'    => $meta( 'docuknow_cta_url' ),
					'featured'   => $meta( 'docuknow_featured' ) ? '1' : '0',
					'status'     => $status,
					'menu_order' => (string) (int) $post->menu_order,
				);
			}
		}
		return $rows;
	}

	/**
	 * Create one knowledge base or category. An existing name is skipped.
	 *
	 * @param array<string,string> $row Row.
	 */
	private static function insert_term( array $row ): bool {
		$tax  = 'kb' === ( $row['type'] ?? '' ) ? Components::TAX_KB : Components::TAX_CAT;
		$name = sanitize_text_field( (string) ( $row['title'] ?? '' ) );
		if ( '' === $name || term_exists( $name, $tax ) ) {
			return false;
		}
		$args   = array( 'description' => sanitize_textarea_field( (string) ( $row['description'] ?? '' ) ) );
		$slug   = sanitize_title( (string) ( $row['slug'] ?? '' ) );
		$parent = sanitize_text_field( (string) ( $row['parent'] ?? '' ) );
		if ( '' !== $slug ) {
			$args['slug'] = $slug;
		}
		if ( '' !== $parent ) {
			$found = term_exists( $parent, $tax );
			if ( $found ) {
				$args['parent'] = (int) ( is_array( $found ) ? $found['term_id'] : $found );
			}
		}
		return ! is_wp_error( wp_insert_term( wp_slash( $name ), $tax, wp_slash( $args ) ) );
	}

	/**
	 * Create one glossary term, release or plan.
	 *
	 * @param string               $key     Set key.
	 * @param array<string,string> $row     Row.
	 * @param bool                 $publish Publish rows marked published.
	 */
	private static function insert_post( string $key, array $row, bool $publish ): bool {
		$types = array(
			'glossary'  => Glossary::POST_TYPE,
			'changelog' => Changelog::POST_TYPE,
			'pricing'   => Pricing::POST_TYPE,
		);
		$data  = array(
			'post_type'    => $types[ $key ],
			'post_title'   => sanitize_text_field( (string) ( $row['title'] ?? '' ) ),
			'post_status'  => $publish && 'publish' === ( $row['status'] ?? '' ) ? 'publish' : 'draft',
			'menu_order'   => absint( $row['menu_order'] ?? 0 ),
			'post_excerpt' => sanitize_textarea_field( (string) ( 'glossary' === $key ? ( $row['definition'] ?? '' ) : ( $row['excerpt'] ?? '' ) ) ),
		);
		$id    = wp_insert_post( wp_slash( $data ), true );
		if ( is_wp_error( $id ) || ! $id ) {
			return false;
		}
		$id      = (int) $id;
		$product = sanitize_text_field( (string) ( $row['product'] ?? '' ) );
		if ( 'changelog' === $key ) {
			wp_set_object_terms( $id, array( apply_filters( 'docuknow_import_product', \DocuKnow\Modules\Docs\Product::current(), $product ) ), ReleaseProducts::TAX );
			$date = Review::clean_date( sanitize_text_field( (string) ( $row['date'] ?? '' ) ) );
			update_post_meta( $id, Changelog::VERSION, Parser::clean_version( sanitize_text_field( (string) ( $row['version'] ?? '' ) ) ) );
			update_post_meta( $id, Changelog::DATE, '' !== $date ? $date : (string) wp_date( 'Y-m-d' ) );
			update_post_meta( $id, Changelog::CHANGES, wp_slash( sanitize_textarea_field( (string) ( $row['changes'] ?? '' ) ) ) );
		} elseif ( 'pricing' === $key ) {
			wp_set_object_terms( $id, array( apply_filters( 'docuknow_import_product', \DocuKnow\Modules\Docs\Product::current(), $product ) ), PlanProducts::TAX );
			update_post_meta( $id, 'docuknow_currency', Plans::clean_currency( sanitize_text_field( (string) ( $row['currency'] ?? '' ) ) ) );
			update_post_meta( $id, 'docuknow_price_monthly', Plans::clean_price( sanitize_text_field( (string) ( $row['monthly'] ?? '' ) ) ) );
			update_post_meta( $id, 'docuknow_price_yearly', Plans::clean_price( sanitize_text_field( (string) ( $row['yearly'] ?? '' ) ) ) );
			update_post_meta( $id, 'docuknow_features', wp_slash( sanitize_textarea_field( (string) ( $row['features'] ?? '' ) ) ) );
			update_post_meta( $id, 'docuknow_cta_label', sanitize_text_field( (string) ( $row['cta_label'] ?? '' ) ) );
			update_post_meta( $id, 'docuknow_cta_url', esc_url_raw( (string) ( $row['cta_url'] ?? '' ) ) );
			update_post_meta( $id, 'docuknow_featured', ! empty( $row['featured'] ) && '0' !== $row['featured'] ? 1 : 0 );
		}
		return true;
	}
}
