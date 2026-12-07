<?php
/**
 * Private daily counters: doc views, searches, reactions and AI visits.
 * No IP address, cookie or user id is ever stored. Rows are totals per day.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Core;

use DocuKnow\Modules\Docs\Components;

defined( 'ABSPATH' ) || exit;

final class Stats {

	public const DB_VERSION = '1';
	public const PRUNE_DAYS = 400;

	/** Referrer host => label for visits that arrive from an AI app. */
	private const AI_REFERRERS = array(
		'chatgpt.com'         => 'ChatGPT',
		'chat.openai.com'     => 'ChatGPT',
		'claude.ai'           => 'Claude',
		'perplexity.ai'       => 'Perplexity',
		'www.perplexity.ai'   => 'Perplexity',
		'gemini.google.com'   => 'Gemini',
		'aistudio.google.com' => 'Google AI Studio',
		'copilot.microsoft.com' => 'Copilot',
		'grok.com'            => 'Grok',
		'x.ai'                => 'Grok',
		'chat.deepseek.com'   => 'DeepSeek',
	);

	/** User agent fragment => label for AI crawlers that fetch docs. */
	private const AI_BOTS = array(
		'GPTBot'          => 'GPTBot',
		'ChatGPT-User'    => 'ChatGPT',
		'OAI-SearchBot'   => 'OpenAI Search',
		'ClaudeBot'       => 'ClaudeBot',
		'Claude-User'     => 'Claude',
		'Claude-SearchBot' => 'Claude Search',
		'anthropic-ai'    => 'Anthropic',
		'PerplexityBot'   => 'PerplexityBot',
		'Perplexity-User' => 'Perplexity',
		'Google-Extended' => 'Google-Extended',
		'Bytespider'      => 'Bytespider',
		'CCBot'           => 'CCBot',
		'Amazonbot'       => 'Amazonbot',
		'MistralAI-User'  => 'Mistral',
	);

	/**
	 * Hook registration.
	 */
	public static function init(): void {
		add_action( 'init', array( self::class, 'maybe_install' ) );
		add_action( 'template_redirect', array( self::class, 'view' ), 5 );
		add_action( 'docuknow_search', array( self::class, 'search' ), 10, 2 );
		add_action( 'docuknow_feedback', array( self::class, 'feedback' ), 10, 2 );
		add_action( 'docuknow_md_served', array( self::class, 'md' ) );
		add_action( 'docuknow_stats_prune', array( self::class, 'prune' ) );
		if ( ! wp_next_scheduled( 'docuknow_stats_prune' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'docuknow_stats_prune' );
		}
	}

	/**
	 * Table name.
	 */
	public static function table(): string {
		global $wpdb;
		return $wpdb->prefix . 'dk_stats';
	}

	/**
	 * Create or update the table once per version.
	 */
	public static function maybe_install(): void {
		if ( get_option( 'docuknow_stats_v' ) === self::DB_VERSION ) {
			return;
		}
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$table   = self::table();
		$charset = $wpdb->get_charset_collate();
		dbDelta(
			"CREATE TABLE {$table} (
  day date NOT NULL,
  doc_id bigint(20) unsigned NOT NULL DEFAULT 0,
  kind varchar(12) NOT NULL,
  ref varchar(80) NOT NULL DEFAULT '',
  n int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY  (day,doc_id,kind,ref),
  KEY kind_day (kind,day)
) {$charset};"
		);
		update_option( 'docuknow_stats_v', self::DB_VERSION, false );
	}

	/**
	 * Add one to a counter.
	 *
	 * @param string $kind   view, uview, search, nores, up, down, ai, aibot, md.
	 * @param int    $doc_id Doc id or 0.
	 * @param string $ref    Extra label (search term, AI app).
	 */
	public static function bump( string $kind, int $doc_id = 0, string $ref = '' ): void {
		if ( ! Features::on( 'stats_on' ) ) {
			return;
		}
		global $wpdb;
		$ref = function_exists( 'mb_substr' ) ? mb_substr( $ref, 0, 80 ) : substr( $ref, 0, 80 );
		$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own table, name from $wpdb->prefix.
			$wpdb->prepare( 'INSERT INTO ' . self::table() . ' (day, doc_id, kind, ref, n) VALUES (%s, %d, %s, %s, 1) ON DUPLICATE KEY UPDATE n = n + 1', gmdate( 'Y-m-d' ), $doc_id, $kind, $ref ) // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		);
	}

	/**
	 * Name of the AI crawler in a user agent, or ''.
	 *
	 * @param string $ua User agent.
	 */
	public static function ai_bot( string $ua ): string {
		foreach ( self::AI_BOTS as $frag => $label ) {
			if ( false !== stripos( $ua, $frag ) ) {
				return $label;
			}
		}
		return '';
	}

	/**
	 * Name of the AI app a referrer belongs to, or ''.
	 *
	 * @param string $referrer Referrer address.
	 */
	public static function ai_referrer( string $referrer ): string {
		$host = strtolower( (string) wp_parse_url( $referrer, PHP_URL_HOST ) );
		return self::AI_REFERRERS[ $host ] ?? '';
	}

	/**
	 * Is this user agent a crawler or script?
	 *
	 * @param string $ua User agent.
	 */
	public static function is_bot( string $ua ): bool {
		return '' === trim( $ua ) || (bool) preg_match( '/bot|crawl|spider|slurp|curl|wget|python|java|httpclient|headless|preview|facebookexternalhit|monitor|uptime|lighthouse|scrapy/i', $ua );
	}

	/**
	 * Count a doc view.
	 */
	public static function view(): void {
		if ( is_admin() || is_preview() || is_feed() || ! is_singular( Components::POST_TYPE ) || ! Features::on( 'stats_on' ) ) {
			return;
		}
		if ( current_user_can( 'edit_posts' ) ) {
			return;
		}
		$ua  = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
		$id  = (int) get_queried_object_id();
		$bot = self::ai_bot( $ua );
		if ( '' !== $bot ) {
			self::bump( 'aibot', $id, $bot );
			return;
		}
		if ( Features::on( 'stats_bots' ) && self::is_bot( $ua ) ) {
			return;
		}
		self::bump( 'view', $id );
		if ( Features::on( 'stats_unique' ) ) {
			$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
			$key = 'dk_u_' . substr( hash_hmac( 'sha256', $ip . '|' . $ua . '|' . $id . '|' . gmdate( 'Y-m-d' ), wp_salt( 'nonce' ) ), 0, 32 );
			if ( false === get_transient( $key ) ) {
				set_transient( $key, 1, DAY_IN_SECONDS );
				self::bump( 'uview', $id );
			}
		}
		$ref = isset( $_SERVER['HTTP_REFERER'] ) ? esc_url_raw( wp_unslash( $_SERVER['HTTP_REFERER'] ) ) : '';
		$ai  = '' !== $ref ? self::ai_referrer( $ref ) : '';
		if ( '' !== $ai ) {
			self::bump( 'ai', $id, $ai );
		}
	}

	/**
	 * Count a search.
	 *
	 * @param string $q     Query.
	 * @param int    $count Results.
	 */
	public static function search( $q, $count ): void {
		$term = strtolower( trim( preg_replace( '/\s+/', ' ', (string) $q ) ) );
		if ( '' === $term ) {
			return;
		}
		self::bump( 'search', 0, $term );
		if ( 0 === (int) $count ) {
			self::bump( 'nores', 0, $term );
		}
	}

	/**
	 * Count a reaction.
	 *
	 * @param int  $id      Doc.
	 * @param bool $helpful Thumb up?
	 */
	public static function feedback( $id, $helpful ): void {
		self::bump( $helpful ? 'up' : 'down', (int) $id );
	}

	/**
	 * Count a Markdown copy being read (people or AI tools).
	 *
	 * @param \WP_Post $post Doc.
	 */
	public static function md( $post ): void {
		if ( ! $post instanceof \WP_Post ) {
			return;
		}
		$ua  = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
		$bot = self::ai_bot( $ua );
		self::bump( 'md', (int) $post->ID, '' !== $bot ? $bot : 'other' );
	}

	/**
	 * Delete rows older than the keep window.
	 */
	public static function prune(): void {
		global $wpdb;
		$wpdb->query( $wpdb->prepare( 'DELETE FROM ' . self::table() . ' WHERE day < %s', gmdate( 'Y-m-d', time() - self::PRUNE_DAYS * DAY_IN_SECONDS ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own table.
	}

	/**
	 * Total per kind over the last N days.
	 *
	 * @param int $days Days.
	 * @return array<string,int>
	 */
	public static function totals( int $days = 30 ): array {
		global $wpdb;
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT kind, SUM(n) AS n FROM ' . self::table() . ' WHERE day >= %s GROUP BY kind', self::since( $days ) ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own table.
		$out  = array();
		foreach ( (array) $rows as $r ) {
			$out[ (string) $r['kind'] ] = (int) $r['n'];
		}
		return $out;
	}

	/**
	 * Per-day totals for one kind, oldest first, with empty days filled in.
	 *
	 * @param string $kind Kind.
	 * @param int    $days Days.
	 * @return array<string,int>
	 */
	public static function series( string $kind, int $days = 30 ): array {
		global $wpdb;
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT day, SUM(n) AS n FROM ' . self::table() . ' WHERE kind = %s AND day >= %s GROUP BY day', $kind, self::since( $days ) ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own table.
		$map  = array();
		foreach ( (array) $rows as $r ) {
			$map[ (string) $r['day'] ] = (int) $r['n'];
		}
		$out = array();
		for ( $i = $days - 1; $i >= 0; $i-- ) {
			$d         = gmdate( 'Y-m-d', time() - $i * DAY_IN_SECONDS );
			$out[ $d ] = $map[ $d ] ?? 0;
		}
		return $out;
	}

	/**
	 * Top docs for a kind.
	 *
	 * @param string $kind  Kind.
	 * @param int    $days  Days.
	 * @param int    $limit Rows.
	 * @return array<int,array{doc_id:int,n:int}>
	 */
	public static function top_docs( string $kind, int $days = 30, int $limit = 10 ): array {
		global $wpdb;
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT doc_id, SUM(n) AS n FROM ' . self::table() . ' WHERE kind = %s AND day >= %s AND doc_id > 0 GROUP BY doc_id ORDER BY n DESC LIMIT %d', $kind, self::since( $days ), $limit ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own table.
		$out  = array();
		foreach ( (array) $rows as $r ) {
			$out[] = array( 'doc_id' => (int) $r['doc_id'], 'n' => (int) $r['n'] );
		}
		return $out;
	}

	/**
	 * Top labels (search terms, AI apps) for a kind.
	 *
	 * @param string $kind  Kind.
	 * @param int    $days  Days.
	 * @param int    $limit Rows.
	 * @return array<int,array{ref:string,n:int}>
	 */
	public static function top_refs( string $kind, int $days = 30, int $limit = 10 ): array {
		global $wpdb;
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT ref, SUM(n) AS n FROM ' . self::table() . ' WHERE kind = %s AND day >= %s AND ref <> %s GROUP BY ref ORDER BY n DESC LIMIT %d', $kind, self::since( $days ), '', $limit ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- own table.
		$out  = array();
		foreach ( (array) $rows as $r ) {
			$out[] = array( 'ref' => (string) $r['ref'], 'n' => (int) $r['n'] );
		}
		return $out;
	}

	/**
	 * First day of a window.
	 *
	 * @param int $days Days.
	 */
	private static function since( int $days ): string {
		return gmdate( 'Y-m-d', time() - max( 1, $days - 1 ) * DAY_IN_SECONDS );
	}
}
