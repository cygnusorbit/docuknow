<?php
/**
 * Import from BetterDocs on the same site: knowledge bases, nested categories and docs are read straight
 * from the database. Every copy remembers its source, so a second run only adds what is new.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Core\Admin;

use DocuKnow\Modules\Docs\Components;
use DocuKnow\Modules\Docs\Product;

defined( 'ABSPATH' ) || exit;

final class BetterDocsImport {

	private const SOURCE   = 'docuknow_bd_source';
	private const BATCH    = 200;
	private const TYPE     = 'docs';
	private const STATUSES = array( 'publish', 'draft', 'pending', 'private', 'future' );

	/**
	 * Hook registration.
	 */
	public static function init(): void {
		add_action( 'admin_post_docuknow_bd_import', array( self::class, 'run' ) );
	}

	/**
	 * BetterDocs taxonomies are unknown to WordPress while the plugin is off.
	 */
	private static function register_source(): void {
		foreach ( array( 'doc_category', 'knowledge_base' ) as $tax ) {
			if ( ! taxonomy_exists( $tax ) ) {
				register_taxonomy( $tax, self::TYPE, array( 'public' => false, 'rewrite' => false, 'hierarchical' => true ) );
			}
		}
	}

	/**
	 * Ids of every BetterDocs doc, or an empty list when this site never used BetterDocs.
	 *
	 * @return int[]
	 */
	private static function source_ids(): array {
		self::register_source();
		$cats = wp_count_terms( array( 'taxonomy' => 'doc_category', 'hide_empty' => false ) );
		if ( ! defined( 'BETTERDOCS_VERSION' ) && ( is_wp_error( $cats ) || ! (int) $cats ) ) {
			return array();
		}
		return array_map(
			'intval',
			get_posts(
				array(
					'post_type'        => self::TYPE,
					'post_status'      => self::STATUSES,
					'posts_per_page'   => -1,
					'orderby'          => 'ID',
					'order'            => 'ASC',
					'fields'           => 'ids',
				)
			)
		);
	}

	/**
	 * Source doc ids that already have a DocuKnow copy (a copy in the bin still counts).
	 *
	 * @return int[]
	 */
	private static function done_ids(): array {
		$copies = get_posts(
			array(
				'post_type'      => Components::POST_TYPE,
				'post_status'    => array_merge( self::STATUSES, array( 'trash' ) ),
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'meta_key'       => self::SOURCE, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- admin import only.
			)
		);
		$done = array();
		foreach ( $copies as $id ) {
			$done[] = (int) get_post_meta( (int) $id, self::SOURCE, true );
		}
		return $done;
	}

	/**
	 * Copy one taxonomy, parents first. Returns source term id => new term id.
	 *
	 * @param string $from    BetterDocs taxonomy.
	 * @param string $to      DocuKnow taxonomy.
	 * @param int    $product Product id.
	 * @param int    $failed  Count of terms that could not be made.
	 * @return array<int,int>
	 */
	private static function copy_terms( string $from, string $to, int $product, int &$failed ): array {
		$terms = get_terms( array( 'taxonomy' => $from, 'hide_empty' => false ) );
		if ( ! is_array( $terms ) ) {
			return array();
		}
		$map  = array();
		$left = $terms;
		do {
			$moved = false;
			foreach ( $left as $i => $term ) {
				$parent = (int) $term->parent;
				if ( $parent && ! isset( $map[ $parent ] ) ) {
					continue;
				}
				unset( $left[ $i ] );
				$moved = true;
				$new   = self::term( $term, $to, $parent ? $map[ $parent ] : 0, $product );
				if ( $new ) {
					$map[ (int) $term->term_id ] = $new;
				} else {
					++$failed;
				}
			}
		} while ( $moved && $left );
		$failed += count( $left );
		return $map;
	}

	/**
	 * Find the copy of a term, or make it.
	 *
	 * @param \WP_Term $term    Source term.
	 * @param string   $to      DocuKnow taxonomy.
	 * @param int      $parent  New parent id.
	 * @param int      $product Product id.
	 * @return int Term id, or 0.
	 */
	private static function term( $term, string $to, int $parent, int $product ): int {
		$mine = get_terms(
			array(
				'taxonomy'   => $to,
				'hide_empty' => false,
				'fields'     => 'ids',
				'meta_query' => array( array( 'key' => self::SOURCE, 'value' => (int) $term->term_id ) ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- admin import only.
			)
		);
		if ( is_array( $mine ) && $mine ) {
			return (int) $mine[0];
		}
		$name  = wp_specialchars_decode( $term->name, ENT_QUOTES );
		$same  = get_terms( array( 'taxonomy' => $to, 'hide_empty' => false, 'name' => $name, 'parent' => $parent, 'fields' => 'ids' ) );
		foreach ( is_array( $same ) ? $same : array() as $id ) {
			$own = (int) get_term_meta( (int) $id, Product::META, true );
			if ( ! $own || ! $product || $own === $product ) {
				update_term_meta( (int) $id, self::SOURCE, (int) $term->term_id );
				return (int) $id;
			}
		}
		$args = array(
			'parent'      => $parent,
			'description' => $term->description,
			'slug'        => term_exists( $term->slug, $to ) ? $term->slug . '-' . (int) $term->term_id : $term->slug,
		);
		$made = wp_insert_term( wp_slash( $name ), $to, wp_slash( $args ) );
		if ( is_wp_error( $made ) ) {
			return 0;
		}
		$id = (int) $made['term_id'];
		update_term_meta( $id, self::SOURCE, (int) $term->term_id );
		if ( 'doc_category' === $term->taxonomy ) {
			update_term_meta( $id, 'docuknow_order', absint( get_term_meta( (int) $term->term_id, 'doc_category_order', true ) ) );
		}
		if ( $product ) {
			update_term_meta( $id, Product::META, $product );
		}
		return $id;
	}

	/**
	 * Place of a doc inside its BetterDocs category (kept there as a list of ids).
	 *
	 * @param int $source   BetterDocs post id.
	 * @param int $fallback Menu order to use when the doc is in no list.
	 */
	private static function position( int $source, int $fallback ): int {
		$cats = wp_get_object_terms( $source, 'doc_category', array( 'fields' => 'ids' ) );
		foreach ( is_array( $cats ) ? $cats : array() as $cat ) {
			$list = array_filter( array_map( 'intval', explode( ',', (string) get_term_meta( (int) $cat, '_docs_order', true ) ) ) );
			$at   = array_search( $source, array_values( $list ), true );
			if ( false !== $at ) {
				return (int) $at + 1;
			}
		}
		return $fallback;
	}

	/**
	 * Copy one doc.
	 *
	 * @param int                          $source  BetterDocs post id.
	 * @param array<string,array<int,int>> $maps    DocuKnow taxonomy => term id map.
	 * @param int                          $product Product id.
	 * @param bool                         $keep    Keep the source status (otherwise draft).
	 */
	private static function doc( int $source, array $maps, int $product, bool $keep ): bool {
		$post = get_post( $source );
		if ( ! $post ) {
			return false;
		}
		$id = wp_insert_post(
			wp_slash(
				array(
					'post_type'     => Components::POST_TYPE,
					'post_title'    => $post->post_title,
					'post_name'     => $post->post_name,
					'post_content'  => $post->post_content,
					'post_excerpt'  => $post->post_excerpt,
					'post_status'   => $keep ? $post->post_status : 'draft',
					'post_author'   => (int) $post->post_author,
					'post_date'     => $post->post_date,
					'post_date_gmt' => $post->post_date_gmt,
					'post_password' => $post->post_password,
					'menu_order'    => self::position( $source, (int) $post->menu_order ),
				)
			),
			true
		);
		if ( is_wp_error( $id ) || ! $id ) {
			return false;
		}
		$id = (int) $id;
		update_post_meta( $id, self::SOURCE, $source );
		$thumb = (int) get_post_thumbnail_id( $source );
		if ( $thumb ) {
			set_post_thumbnail( $id, $thumb );
		}
		if ( $product ) {
			wp_set_object_terms( $id, array( $product ), Product::TAX );
		}
		foreach ( array( 'knowledge_base' => Components::TAX_KB, 'doc_category' => Components::TAX_CAT ) as $from => $to ) {
			$have = wp_get_object_terms( $source, $from, array( 'fields' => 'ids' ) );
			$ids  = array();
			foreach ( is_array( $have ) ? $have : array() as $old ) {
				if ( isset( $maps[ $to ][ (int) $old ] ) ) {
					$ids[] = $maps[ $to ][ (int) $old ];
				}
			}
			if ( $ids ) {
				wp_set_object_terms( $id, $ids, $to );
			}
		}
		return true;
	}

	/**
	 * Handle the form.
	 */
	public static function run(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'docuknow' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'docuknow_bd_import' );
		$keep    = isset( $_POST['docuknow_bd_publish'] );
		$product = isset( $_POST['docuknow_product_id'] ) ? absint( wp_unslash( $_POST['docuknow_product_id'] ) ) : 0;
		$product = $product && term_exists( $product, Product::TAX ) ? $product : Product::current();
		$todo    = array_values( array_diff( self::source_ids(), self::done_ids() ) );
		$failed  = 0;
		$maps    = array(
			Components::TAX_KB  => self::copy_terms( 'knowledge_base', Components::TAX_KB, $product, $failed ),
			Components::TAX_CAT => self::copy_terms( 'doc_category', Components::TAX_CAT, $product, $failed ),
		);
		$made    = 0;
		foreach ( array_slice( $todo, 0, self::BATCH ) as $source ) {
			$made += self::doc( $source, $maps, $product, $keep ) ? 1 : 0;
		}
		wp_safe_redirect(
			add_query_arg(
				array( 'docuknow_msg' => 'bd_done', 'docuknow_n' => $made, 'docuknow_bad' => $failed, 'docuknow_left' => count( $todo ) - $made ),
				admin_url( 'admin.php?page=' . ToolsPage::SLUG )
			) . '#dk-betterdocs'
		);
		exit;
	}

	/**
	 * Card on the Import / Export screen. Hidden when there is nothing from BetterDocs.
	 *
	 * @param string $msg Result key.
	 * @param int    $n   Docs imported.
	 */
	public static function card( string $msg, int $n ): void {
		$all = self::source_ids();
		if ( ! $all ) {
			return;
		}
		$left = count( array_diff( $all, self::done_ids() ) );
		echo '<div class="dkx-card dkx-card--sec" id="dk-betterdocs"><h2>' . esc_html__( 'Import from BetterDocs', 'docuknow' ) . '</h2>';
		if ( 'bd_done' === $msg ) {
			$bad = isset( $_GET['docuknow_bad'] ) ? absint( wp_unslash( $_GET['docuknow_bad'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read only message.
			/* translators: 1: docs imported, 2: categories or knowledge bases skipped. */
			echo '<div class="notice notice-success inline"><p>' . esc_html( sprintf( __( '%1$d docs imported. %2$d categories or knowledge bases skipped.', 'docuknow' ), $n, $bad ) ) . '</p></div>';
		}
		/* translators: 1: docs found, 2: docs not imported yet. */
		echo '<p class="dkc-desc">' . esc_html( sprintf( __( '%1$d docs found, %2$d not imported yet. Categories, knowledge bases and featured images come with them. BetterDocs content is not changed.', 'docuknow' ), count( $all ), $left ) ) . '</p>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="docuknow_bd_import" /><input type="hidden" name="docuknow_product_id" value="' . esc_attr( (string) Product::current() ) . '" />';
		wp_nonce_field( 'docuknow_bd_import' );
		echo Ui::switch_row( 'docuknow_bd_publish', false, __( 'Keep BetterDocs status', 'docuknow' ), __( 'Off: every imported doc is saved as a draft.', 'docuknow' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in switch_row().
		/* translators: %d: docs per run. */
		echo '<p class="dkc-desc">' . esc_html( sprintf( __( 'Up to %d docs per run. Run it again for the rest.', 'docuknow' ), self::BATCH ) ) . '</p>';
		echo '<p><button type="submit" class="dk-btn dk-btn--primary"' . ( $left ? '' : ' disabled' ) . '>' . esc_html__( 'Import from BetterDocs', 'docuknow' ) . '</button></p></form></div>';
	}
}
