<?php
/**
 * MCP server (Model Context Protocol over HTTP, JSON-RPC 2.0) so AI apps can read the docs.
 * Off by default. Read-only unless "write access" is switched on. Tokens are stored as hashes.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Core;

use DocuKnow\Modules\Docs\AiReady;
use DocuKnow\Modules\Docs\Components;

defined( 'ABSPATH' ) || exit;

final class Mcp {

	public const OPTION  = 'docuknow_mcp';
	public const VERSION = '2025-03-26';

	/**
	 * Hook registration.
	 */
	public static function init(): void {
		add_action( 'rest_api_init', array( self::class, 'routes' ) );
	}

	/**
	 * Saved state.
	 *
	 * @return array{on:int,write:int,clients:array<string,array<string,mixed>>}
	 */
	public static function state(): array {
		$s = get_option( self::OPTION, array() );
		$s = is_array( $s ) ? $s : array();
		return array(
			'on'      => empty( $s['on'] ) ? 0 : 1,
			'write'   => empty( $s['write'] ) ? 0 : 1,
			'clients' => isset( $s['clients'] ) && is_array( $s['clients'] ) ? $s['clients'] : array(),
		);
	}

	/**
	 * Save state.
	 *
	 * @param array $s State.
	 */
	public static function save( array $s ): void {
		update_option( self::OPTION, $s, false );
	}

	/**
	 * One-way hash used to store and look up tokens.
	 *
	 * @param string $token Token.
	 */
	public static function hash( string $token ): string {
		return hash_hmac( 'sha256', $token, wp_salt( 'auth' ) );
	}

	/**
	 * Make a new connection. The token is returned once and never stored in clear.
	 *
	 * @param string $name Label for the connected app.
	 * @return array{id:string,token:string}
	 */
	public static function create_client( string $name ): array {
		$s     = self::state();
		$id    = substr( wp_generate_password( 12, false, false ), 0, 10 );
		$token = 'dkmcp_' . wp_generate_password( 40, false, false );
		$s['clients'][ $id ] = array(
			'name'    => '' === trim( $name ) ? __( 'AI app', 'docuknow' ) : sanitize_text_field( $name ),
			'hash'    => self::hash( $token ),
			'created' => time(),
			'last'    => 0,
		);
		self::save( $s );
		return array( 'id' => $id, 'token' => $token );
	}

	/**
	 * Give an existing connection a new token (the old one stops working).
	 *
	 * @param string $id Client id.
	 * @return string New token or ''.
	 */
	public static function rotate_client( string $id ): string {
		$s = self::state();
		if ( ! isset( $s['clients'][ $id ] ) ) {
			return '';
		}
		$token                       = 'dkmcp_' . wp_generate_password( 40, false, false );
		$s['clients'][ $id ]['hash'] = self::hash( $token );
		$s['clients'][ $id ]['last'] = 0;
		self::save( $s );
		return $token;
	}

	/**
	 * Remove a connection.
	 *
	 * @param string $id Client id.
	 */
	public static function revoke_client( string $id ): void {
		$s = self::state();
		unset( $s['clients'][ $id ] );
		self::save( $s );
	}

	/**
	 * Find the client that owns a token.
	 *
	 * @param string $token Clear token.
	 * @return string Client id or ''.
	 */
	public static function find_client( string $token ): string {
		if ( '' === $token ) {
			return '';
		}
		$h = self::hash( $token );
		foreach ( self::state()['clients'] as $id => $c ) {
			if ( isset( $c['hash'] ) && hash_equals( (string) $c['hash'], $h ) ) {
				return (string) $id;
			}
		}
		return '';
	}

	/**
	 * Address AI apps connect to.
	 */
	public static function endpoint(): string {
		return rest_url( 'docuknow/v1/mcp' );
	}

	/**
	 * Register the route.
	 */
	public static function routes(): void {
		register_rest_route(
			'docuknow/v1',
			'/mcp',
			array(
				'methods'             => array( 'POST', 'GET', 'DELETE' ),
				'callback'            => array( self::class, 'http' ),
				'permission_callback' => '__return_true',
			)
		);
	}

	/**
	 * Token from the request headers.
	 *
	 * @param \WP_REST_Request $r Request.
	 */
	private static function token( \WP_REST_Request $r ): string {
		$h = (string) $r->get_header( 'authorization' );
		if ( preg_match( '/^Bearer\s+(\S+)$/i', $h, $m ) ) {
			return $m[1];
		}
		return trim( (string) $r->get_header( 'x_docuknow_token' ) );
	}

	/**
	 * HTTP entry.
	 *
	 * @param \WP_REST_Request $r Request.
	 * @return \WP_REST_Response
	 */
	public static function http( \WP_REST_Request $r ): \WP_REST_Response {
		$st = self::state();
		if ( ! $st['on'] ) {
			return new \WP_REST_Response( array( 'error' => 'MCP is switched off on this site.' ), 404 );
		}
		$id = self::find_client( self::token( $r ) );
		if ( '' === $id ) {
			$res = new \WP_REST_Response( array( 'error' => 'A valid token is required.' ), 401 );
			$res->header( 'WWW-Authenticate', 'Bearer realm="docuknow"' );
			return $res;
		}
		if ( 'POST' !== $r->get_method() ) {
			$res = new \WP_REST_Response( array( 'error' => 'Use POST.' ), 405 );
			$res->header( 'Allow', 'POST' );
			return $res;
		}
		$rpc = json_decode( (string) $r->get_body(), true );
		if ( ! is_array( $rpc ) ) {
			return new \WP_REST_Response( self::error( null, -32700, 'Parse error' ), 200 );
		}
		$st['clients'][ $id ]['last'] = time();
		self::save( $st );
		$batch = isset( $rpc[0] );
		$out   = array();
		foreach ( $batch ? $rpc : array( $rpc ) as $msg ) {
			$one = is_array( $msg ) ? self::dispatch( $msg, (bool) $st['write'] ) : self::error( null, -32600, 'Invalid request' );
			if ( null !== $one ) {
				$out[] = $one;
			}
		}
		if ( ! $out ) {
			return new \WP_REST_Response( null, 202 );
		}
		return new \WP_REST_Response( $batch ? $out : $out[0], 200 );
	}

	/**
	 * JSON-RPC error object.
	 *
	 * @param mixed  $id   Request id.
	 * @param int    $code Code.
	 * @param string $msg  Message.
	 */
	private static function error( $id, int $code, string $msg ): array {
		return array( 'jsonrpc' => '2.0', 'id' => $id, 'error' => array( 'code' => $code, 'message' => $msg ) );
	}

	/**
	 * Run one JSON-RPC message. Returns null for notifications.
	 *
	 * @param array $m     Message.
	 * @param bool  $write Whether write tools are allowed.
	 */
	public static function dispatch( array $m, bool $write ): ?array {
		$method = isset( $m['method'] ) ? (string) $m['method'] : '';
		$has_id = array_key_exists( 'id', $m );
		$id     = $has_id ? $m['id'] : null;
		if ( '' === $method ) {
			return $has_id ? self::error( $id, -32600, 'Invalid request' ) : null;
		}
		if ( ! $has_id ) {
			return null;
		}
		$params = isset( $m['params'] ) && is_array( $m['params'] ) ? $m['params'] : array();
		switch ( $method ) {
			case 'initialize':
				$res = array(
					'protocolVersion' => self::VERSION,
					'capabilities'    => array( 'tools' => new \stdClass() ),
					'serverInfo'      => array( 'name' => 'DocuKnow', 'version' => defined( 'DOCUKNOW_VERSION' ) ? DOCUKNOW_VERSION : '1' ),
				);
				break;
			case 'ping':
				$res = new \stdClass();
				break;
			case 'tools/list':
				$res = array( 'tools' => self::tools( $write ) );
				break;
			case 'tools/call':
				$name = isset( $params['name'] ) ? (string) $params['name'] : '';
				$args = isset( $params['arguments'] ) && is_array( $params['arguments'] ) ? $params['arguments'] : array();
				$res  = self::call( $name, $args, $write );
				break;
			default:
				return self::error( $id, -32601, 'Method not found' );
		}
		return array( 'jsonrpc' => '2.0', 'id' => $id, 'result' => $res );
	}

	/**
	 * Tool descriptions.
	 *
	 * @param bool $write Include write tools.
	 */
	public static function tools( bool $write ): array {
		$obj = static function ( array $props = array(), array $req = array() ): array {
			return array( 'type' => 'object', 'properties' => $props ? $props : new \stdClass(), 'required' => $req );
		};
		$str = array( 'type' => 'string' );
		$int = array( 'type' => 'integer' );
		$t   = array(
			array( 'name' => 'search_docs', 'description' => 'Search public docs by keyword.', 'inputSchema' => $obj( array( 'query' => $str, 'limit' => $int ), array( 'query' ) ) ),
			array( 'name' => 'list_docs', 'description' => 'List public docs, newest first. Optional category slug or knowledge base slug.', 'inputSchema' => $obj( array( 'category' => $str, 'kb' => $str, 'limit' => $int, 'page' => $int ) ) ),
			array( 'name' => 'get_doc', 'description' => 'Get one public doc as Markdown by id or slug.', 'inputSchema' => $obj( array( 'id' => $int, 'slug' => $str ) ) ),
			array( 'name' => 'list_categories', 'description' => 'List doc categories.', 'inputSchema' => $obj() ),
			array( 'name' => 'list_knowledge_bases', 'description' => 'List knowledge bases.', 'inputSchema' => $obj() ),
			array( 'name' => 'get_site_info', 'description' => 'Site name, docs address and the public doc count.', 'inputSchema' => $obj() ),
		);
		if ( $write ) {
			$t[] = array( 'name' => 'create_doc', 'description' => 'Create a draft doc (never published by this tool).', 'inputSchema' => $obj( array( 'title' => $str, 'content' => $str, 'category' => $str ), array( 'title' ) ) );
			$t[] = array( 'name' => 'update_doc', 'description' => 'Change the title or content of an existing doc. Keeps its status.', 'inputSchema' => $obj( array( 'id' => $int, 'title' => $str, 'content' => $str ), array( 'id' ) ) );
		}
		return $t;
	}

	/**
	 * Tool result envelope.
	 *
	 * @param mixed $data  Data (array is JSON encoded, string used as is).
	 * @param bool  $error Whether this is an error.
	 */
	private static function result( $data, bool $error = false ): array {
		$text = is_string( $data ) ? $data : (string) wp_json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
		return array( 'content' => array( array( 'type' => 'text', 'text' => $text ) ), 'isError' => $error );
	}

	/**
	 * Run a tool.
	 *
	 * @param string $name  Tool.
	 * @param array  $a     Arguments.
	 * @param bool   $write Write allowed.
	 */
	public static function call( string $name, array $a, bool $write ): array {
		switch ( $name ) {
			case 'search_docs':
				$q = isset( $a['query'] ) ? sanitize_text_field( (string) $a['query'] ) : '';
				return '' === $q ? self::result( 'query is required', true ) : self::result( self::docs( array( 's' => $q ), self::limit( $a ) ) );
			case 'list_docs':
				$args = array();
				$tax  = array();
				if ( ! empty( $a['category'] ) ) {
					$tax[] = array( 'taxonomy' => Components::TAX_CAT, 'field' => 'slug', 'terms' => sanitize_title( (string) $a['category'] ) );
				}
				if ( ! empty( $a['kb'] ) ) {
					$tax[] = array( 'taxonomy' => Components::TAX_KB, 'field' => 'slug', 'terms' => sanitize_title( (string) $a['kb'] ) );
				}
				if ( $tax ) {
					$args['tax_query'] = $tax; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- filter chosen by the connected app, capped result size.
				}
				$args['paged'] = max( 1, (int) ( $a['page'] ?? 1 ) );
				return self::result( self::docs( $args, self::limit( $a ) ) );
			case 'get_doc':
				$post = self::find( $a );
				if ( ! $post || ! AiReady::allowed( $post ) ) {
					return self::result( 'Doc not found.', true );
				}
				return self::result( AiReady::markdown( $post ) );
			case 'list_categories':
				return self::result( self::terms( Components::TAX_CAT ) );
			case 'list_knowledge_bases':
				return self::result( self::terms( Components::TAX_KB ) );
			case 'get_site_info':
				$n = wp_count_posts( Components::POST_TYPE );
				return self::result( array( 'name' => get_bloginfo( 'name' ), 'docs_url' => (string) get_post_type_archive_link( Components::POST_TYPE ), 'public_docs' => isset( $n->publish ) ? (int) $n->publish : 0, 'write_access' => $write ) );
			case 'create_doc':
			case 'update_doc':
				return $write ? self::write_tool( $name, $a ) : self::result( 'Write access is off for this site.', true );
		}
		return self::result( 'Unknown tool.', true );
	}

	/**
	 * Result size from the arguments, 1 to 50.
	 *
	 * @param array $a Arguments.
	 */
	private static function limit( array $a ): int {
		return max( 1, min( 50, (int) ( $a['limit'] ?? 10 ) ) );
	}

	/**
	 * Find a doc by id or slug.
	 *
	 * @param array $a Arguments.
	 */
	private static function find( array $a ): ?\WP_Post {
		if ( ! empty( $a['id'] ) ) {
			$p = get_post( (int) $a['id'] );
			return $p instanceof \WP_Post ? $p : null;
		}
		if ( ! empty( $a['slug'] ) ) {
			$q = get_posts( array( 'post_type' => Components::POST_TYPE, 'name' => sanitize_title( (string) $a['slug'] ), 'post_status' => 'publish', 'numberposts' => 1 ) );
			return $q ? $q[0] : null;
		}
		return null;
	}

	/**
	 * Public docs list for a query.
	 *
	 * @param array $args  Extra WP_Query args.
	 * @param int   $limit Page size.
	 */
	private static function docs( array $args, int $limit ): array {
		$q   = new \WP_Query(
			array_merge(
				array(
					'post_type'           => Components::POST_TYPE,
					'post_status'         => 'publish',
					'has_password'        => false,
					'posts_per_page'      => $limit,
					'no_found_rows'       => true,
					'ignore_sticky_posts' => true,
					'meta_query'          => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- hides internal docs; capped result size.
						'relation' => 'OR',
						array( 'key' => 'dk_internal', 'compare' => 'NOT EXISTS' ),
						array( 'key' => 'dk_internal', 'value' => '1', 'compare' => '!=' ),
					),
				),
				$args
			)
		);
		$out = array();
		foreach ( $q->posts as $p ) {
			if ( ! AiReady::allowed( $p ) ) {
				continue;
			}
			$out[] = array( 'id' => $p->ID, 'title' => get_the_title( $p ), 'slug' => $p->post_name, 'url' => get_permalink( $p ), 'markdown_url' => AiReady::md_url( $p ), 'modified' => $p->post_modified_gmt, 'excerpt' => wp_trim_words( wp_strip_all_tags( $p->post_content ), 30 ) );
		}
		return $out;
	}

	/**
	 * Terms of a taxonomy.
	 *
	 * @param string $tax Taxonomy.
	 */
	private static function terms( string $tax ): array {
		$list = get_terms( array( 'taxonomy' => $tax, 'hide_empty' => false ) );
		$out  = array();
		if ( is_array( $list ) ) {
			foreach ( $list as $t ) {
				$out[] = array( 'id' => $t->term_id, 'name' => $t->name, 'slug' => $t->slug, 'docs' => (int) $t->count, 'parent' => (int) $t->parent );
			}
		}
		return $out;
	}

	/**
	 * Create or update a doc. New docs are always drafts.
	 *
	 * @param string $name Tool.
	 * @param array  $a    Arguments.
	 */
	private static function write_tool( string $name, array $a ): array {
		if ( 'create_doc' === $name ) {
			$title = isset( $a['title'] ) ? sanitize_text_field( (string) $a['title'] ) : '';
			if ( '' === $title ) {
				return self::result( 'title is required', true );
			}
			$id = wp_insert_post( array( 'post_type' => Components::POST_TYPE, 'post_status' => 'draft', 'post_title' => $title, 'post_content' => isset( $a['content'] ) ? wp_kses_post( (string) $a['content'] ) : '' ), true );
			if ( is_wp_error( $id ) ) {
				return self::result( $id->get_error_message(), true );
			}
			if ( ! empty( $a['category'] ) ) {
				wp_set_object_terms( (int) $id, sanitize_title( (string) $a['category'] ), Components::TAX_CAT );
			}
			return self::result( array( 'id' => (int) $id, 'status' => 'draft' ) );
		}
		$post = get_post( (int) ( $a['id'] ?? 0 ) );
		if ( ! $post || Components::POST_TYPE !== $post->post_type ) {
			return self::result( 'Doc not found.', true );
		}
		$upd = array( 'ID' => $post->ID );
		if ( isset( $a['title'] ) ) {
			$upd['post_title'] = sanitize_text_field( (string) $a['title'] );
		}
		if ( isset( $a['content'] ) ) {
			$upd['post_content'] = wp_kses_post( (string) $a['content'] );
		}
		$r = wp_update_post( $upd, true );
		return is_wp_error( $r ) ? self::result( $r->get_error_message(), true ) : self::result( array( 'id' => $post->ID, 'status' => $post->post_status ) );
	}
}
