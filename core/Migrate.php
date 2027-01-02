<?php
/**
 * One-time rename of the old short "dk_" names to "docuknow_" in saved data.
 *
 * Covers post types, taxonomies, post and term meta, menu items, our own options, the stats table
 * and short-lived transients. Runs once per site, before post types are registered. Safe to run twice.
 * This file is the only place that still holds the old names.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Core;

defined( 'ABSPATH' ) || exit;

final class Migrate {

	public const FLAG = 'docuknow_prefix_migrated';

	private const TYPES = array( 'dk_doc', 'dk_release', 'dk_plan', 'dk_faq', 'dk_term' );
	private const TAXES = array( 'dk_doc_cat', 'dk_kb', 'dk_product', 'dk_plan_group' );
	private const META  = array(
		'dk_internal', 'dk_review_date', 'dk_owner', 'dk_reviewed_at', 'dk_reviewed_by', 'dk_attachments', 'dk_faq_items',
		'dk_helpful_yes', 'dk_helpful_no', 'dk_version', 'dk_release_date', 'dk_changes_text', 'dk_image', 'dk_series',
		'dk_product', 'dk_kb', 'dk_order', 'dk_currency', 'dk_price_monthly', 'dk_price_yearly', 'dk_features',
		'dk_featured', 'dk_cta_label', 'dk_cta_url', 'dk_source_url', 'dk_imported_at', 'dk_bd_source',
		'dk_linked_release', 'dk_linked_to', '_dk_demo',
	);
	private const TABLE = 'dk_stats';

	/**
	 * New name for an old one.
	 *
	 * @param string $old Old name.
	 */
	public static function new_name( string $old ): string {
		return ( 0 === strpos( $old, '_dk_' ) ? '_docuknow_' : 'docuknow_' ) . preg_replace( '/^_?dk_/', '', $old );
	}

	/**
	 * Old name to new name for everything that can be saved in the database.
	 *
	 * @return array<string,string>
	 */
	public static function map(): array {
		$map = array();
		foreach ( array_merge( self::TYPES, self::TAXES, self::META ) as $old ) {
			$map[ $old ] = self::new_name( $old );
		}
		return $map;
	}

	/**
	 * Run once.
	 */
	public static function run(): void {
		if ( get_option( self::FLAG ) ) {
			return;
		}
		global $wpdb;
		// Only a site that ran an older DocuKnow has data under the old names. Anything else is left alone,
		// so another plugin that happens to use dk_ names is never touched.
		if ( ! self::had_older_version() ) {
			update_option( self::FLAG, 1, false );
			return;
		}
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- one-time rename of our own saved names.
		foreach ( self::TYPES as $old ) {
			$wpdb->update( $wpdb->posts, array( 'post_type' => self::new_name( $old ) ), array( 'post_type' => $old ) );
		}
		foreach ( self::TAXES as $old ) {
			$wpdb->update( $wpdb->term_taxonomy, array( 'taxonomy' => self::new_name( $old ) ), array( 'taxonomy' => $old ) );
		}
		foreach ( self::META as $old ) {
			$wpdb->update( $wpdb->postmeta, array( 'meta_key' => self::new_name( $old ) ), array( 'meta_key' => $old ) ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- one-time rename.
			$wpdb->update( $wpdb->termmeta, array( 'meta_key' => self::new_name( $old ) ), array( 'meta_key' => $old ) ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- one-time rename.
		}
		// Menu items that point at our post types or taxonomies.
		foreach ( array_merge( self::TYPES, self::TAXES ) as $old ) {
			$wpdb->update( $wpdb->postmeta, array( 'meta_value' => self::new_name( $old ) ), array( 'meta_key' => '_menu_item_object', 'meta_value' => $old ) ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key, WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- one-time rename.
		}
		self::rename_table( $wpdb->prefix . self::TABLE, $wpdb->prefix . self::new_name( self::TABLE ) );
		// Short-lived caches under the old names are not worth moving.
		$like = $wpdb->esc_like( '_transient_dk_' ) . '%';
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s", $like, $wpdb->esc_like( '_transient_timeout_dk_' ) . '%' ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- core table name.
		$names = $wpdb->get_col( $wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s", $wpdb->esc_like( 'docuknow_' ) . '%' ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- core table name.
		// phpcs:enable
		$map = self::map();
		foreach ( (array) $names as $name ) {
			if ( self::FLAG === $name ) {
				continue;
			}
			$val = get_option( $name );
			$new = self::remap( $val, $map );
			if ( $new !== $val ) {
				update_option( $name, $new );
			}
		}
		delete_option( 'rewrite_rules' );
		wp_cache_flush();
		update_option( self::FLAG, 1, false );
		update_option( 'docuknow_version', DOCUKNOW_VERSION, false );
	}

	/**
	 * Whether this site ran DocuKnow before the rename (saved version below 1.0.21, or our old stats table).
	 */
	private static function had_older_version(): bool {
		$saved = (string) get_option( 'docuknow_version', '' );
		if ( '' !== $saved ) {
			return version_compare( $saved, '1.0.21', '<' );
		}
		global $wpdb;
		$table = $wpdb->prefix . self::TABLE;
		return (bool) $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- checks for our own old table.
	}

	/**
	 * Rename a table when the old one exists and the new one does not.
	 *
	 * @param string $from Old table.
	 * @param string $to   New table.
	 */
	private static function rename_table( string $from, string $to ): void {
		global $wpdb;
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- one-time rename of our own table.
		$has_old = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $from ) ) );
		$has_new = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $to ) ) );
		if ( $has_old && ! $has_new ) {
			$wpdb->query( $wpdb->prepare( 'ALTER TABLE %i RENAME TO %i', $from, $to ) );
		}
		// phpcs:enable
	}

	/**
	 * Replace old names in a saved value (strings, array values and array keys).
	 *
	 * @param mixed                $v   Value.
	 * @param array<string,string> $map Old to new.
	 * @return mixed
	 */
	public static function remap( $v, array $map ) {
		if ( is_string( $v ) ) {
			return $map[ $v ] ?? $v;
		}
		if ( ! is_array( $v ) ) {
			return $v;
		}
		$out = array();
		foreach ( $v as $k => $item ) {
			$k         = is_string( $k ) && isset( $map[ $k ] ) ? $map[ $k ] : $k;
			$out[ $k ] = self::remap( $item, $map );
		}
		return $out;
	}
}
