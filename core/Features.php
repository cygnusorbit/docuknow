<?php
/**
 * Feature settings (AI-ready docs, single doc options, permalinks, search and analytics options).
 * One option, its own sanitizer. The Features tab inside Settings edits it.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Core;

defined( 'ABSPATH' ) || exit;

final class Features {

	public const OPTION = 'docuknow_features';
	public const GROUP  = 'docuknow_features';

	/** Switch keys: stored as 1 or 0. */
	private const SWITCHES = array(
		'md_on', 'llms_on', 'act_on', 'act_copy', 'act_md', 'act_chatgpt', 'act_claude', 'act_aistudio', 'act_perplexity', 'act_grok',
		'listen_on', 'listen_speed',
		'toc', 'toc_sticky', 'toc_numbers', 'toc_collapse',
		'crumbs', 'crumb_cat', 'crumb_title',
		'read_time', 'print', 'updated', 'share', 'related',
		'faq_schema', 'stats_on', 'stats_unique', 'stats_bots', 'archive_styled', 'archive_products', 'single_styled',
	);

	/** Keys edited on the Doc Page tab. */
	private const DOC_KEYS = array(
		'toc', 'toc_levels', 'toc_min', 'toc_sticky', 'toc_numbers', 'toc_collapse', 'img_align',
		'crumbs', 'crumb_home', 'crumb_cat', 'crumb_title', 'read_time', 'updated', 'print', 'share', 'related',
		'archive_styled', 'single_styled', 'archive_products',
	);

	/** Keys edited on the AI-ready docs screen; keys in neither list belong to Module Settings. */
	private const AI_KEYS = array(
		'md_on', 'llms_on', 'act_on', 'act_copy', 'act_md', 'act_chatgpt', 'act_claude', 'act_aistudio', 'act_perplexity', 'act_grok',
		'act_prompt', 'listen_on', 'listen_speed',
	);

	/**
	 * Hook registration.
	 */
	public static function init(): void {
		add_action( 'admin_init', array( self::class, 'register' ) );
		add_filter( 'docuknow_docs_slug', array( self::class, 'docs_slug' ) );
		add_filter( 'register_taxonomy_args', array( self::class, 'taxonomy_slug' ), 10, 2 );
	}

	/**
	 * Register the option with the Settings API.
	 */
	public static function register(): void {
		register_setting(
			self::GROUP,
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( self::class, 'sanitize' ),
				'default'           => self::defaults(),
				'show_in_rest'      => false,
			)
		);
	}

	/**
	 * Default values.
	 */
	public static function defaults(): array {
		return array(
			'md_on'          => 1,
			'llms_on'        => 1,
			'act_on'         => 1,
			'act_copy'       => 1,
			'act_md'         => 1,
			'act_chatgpt'    => 1,
			'act_claude'     => 1,
			'act_aistudio'   => 1,
			'act_perplexity' => 0,
			'act_grok'       => 0,
			'act_prompt'     => 'Read {URL} and answer my questions about it.',
			'listen_on'      => 1,
			'listen_speed'   => 1,
			'toc'            => 1,
			'toc_min'        => 3,
			'toc_levels'     => '23',
			'toc_sticky'     => 1,
			'toc_numbers'    => 0,
			'toc_collapse'   => 0,
			'img_align'      => 'editor',
			'crumbs'         => 1,
			'crumb_home'     => '',
			'crumb_cat'      => 1,
			'crumb_title'    => 1,
			'read_time'      => 1,
			'print'          => 1,
			'updated'        => 1,
			'share'          => 1,
			'related'        => 1,
			'archive_styled' => 1,
			'single_styled'  => 1,
			'archive_products' => 1,
			'slug_docs'      => '',
			'slug_cat'       => '',
			'slug_kb'        => '',
			'faq_schema'     => 1,
			'search_min'     => 2,
			'search_max'     => 8,
			'stats_on'       => 1,
			'stats_unique'   => 1,
			'stats_bots'     => 1,
		);
	}

	/**
	 * All values merged with defaults, or one key.
	 *
	 * @param string|null $key Setting name.
	 * @return mixed
	 */
	public static function get( ?string $key = null ) {
		$stored = get_option( self::OPTION, array() );
		$all    = array_merge( self::defaults(), is_array( $stored ) ? $stored : array() );
		if ( null === $key ) {
			return $all;
		}
		return $all[ $key ] ?? null;
	}

	/**
	 * Whether a switch is on.
	 *
	 * @param string $key Setting name.
	 */
	public static function on( string $key ): bool {
		return ! empty( self::get( $key ) );
	}

	/**
	 * Heading levels the table of contents uses, as the digits for a regex class: 23 or 234.
	 */
	public static function toc_levels(): string {
		return '234' === (string) self::get( 'toc_levels' ) ? '234' : '23';
	}

	/**
	 * Text of the first breadcrumb link.
	 */
	public static function crumb_home(): string {
		$text = trim( (string) self::get( 'crumb_home' ) );
		return '' === $text ? __( 'Documentations', 'docuknow' ) : $text;
	}

	/**
	 * Sanitize the whole option. Unknown keys are dropped.
	 *
	 * @param mixed $raw Submitted value.
	 */
	public static function sanitize( $raw ): array {
		$raw = is_array( $raw ) ? $raw : array();
		$old = self::get();
		$out = self::defaults();
		// A screen sends only its own fields: keep the stored values of the other screen.
		$part = isset( $raw['_part'] ) ? sanitize_key( (string) $raw['_part'] ) : '';
		if ( in_array( $part, array( 'ai', 'doc', 'main' ), true ) ) {
			foreach ( $old as $key => $value ) {
				$owner = in_array( $key, self::AI_KEYS, true ) ? 'ai' : ( in_array( $key, self::DOC_KEYS, true ) ? 'doc' : 'main' );
				if ( $owner !== $part ) {
					$raw[ $key ] = $value;
				}
			}
		}
		foreach ( self::SWITCHES as $key ) {
			$out[ $key ] = empty( $raw[ $key ] ) ? 0 : 1;
		}
		$prompt            = isset( $raw['act_prompt'] ) ? trim( sanitize_text_field( (string) $raw['act_prompt'] ) ) : (string) $old['act_prompt'];
		$out['act_prompt'] = '' === $prompt ? $out['act_prompt'] : mb_substr( $prompt, 0, 300 );
		$out['toc_min']    = isset( $raw['toc_min'] ) ? max( 2, min( 10, (int) $raw['toc_min'] ) ) : 3;
		$out['toc_levels'] = isset( $raw['toc_levels'] ) && '234' === (string) $raw['toc_levels'] ? '234' : '23';
		$out['img_align']  = isset( $raw['img_align'] ) && 'center' === (string) $raw['img_align'] ? 'center' : 'editor';
		$out['crumb_home'] = isset( $raw['crumb_home'] ) ? mb_substr( sanitize_text_field( (string) $raw['crumb_home'] ), 0, 60 ) : '';
		foreach ( array( 'slug_docs', 'slug_cat', 'slug_kb' ) as $key ) {
			$out[ $key ] = isset( $raw[ $key ] ) ? sanitize_title( (string) $raw[ $key ] ) : '';
			if ( (string) $old[ $key ] !== $out[ $key ] ) {
				update_option( 'docuknow_flush', 1 );
			}
		}
		$out['search_min'] = isset( $raw['search_min'] ) ? max( 2, min( 6, (int) $raw['search_min'] ) ) : 2;
		$out['search_max'] = isset( $raw['search_max'] ) ? max( 3, min( 20, (int) $raw['search_max'] ) ) : 8;
		add_settings_error( self::OPTION, 'docuknow_features_saved', esc_html__( 'Settings saved.', 'docuknow' ), 'success' );
		return $out;
	}

	/**
	 * Filter: root slug of the docs.
	 *
	 * @param string $slug Slug so far.
	 */
	public static function docs_slug( $slug ): string {
		$mine = (string) self::get( 'slug_docs' );
		return '' !== $mine ? $mine : (string) $slug;
	}

	/**
	 * Filter: slugs of the category and knowledge base archives.
	 *
	 * @param array  $args     Taxonomy arguments.
	 * @param string $taxonomy Taxonomy name.
	 */
	public static function taxonomy_slug( $args, $taxonomy ): array {
		$args = (array) $args;
		$map  = array(
			'docuknow_doc_cat' => 'slug_cat',
			'docuknow_kb'      => 'slug_kb',
		);
		if ( isset( $map[ $taxonomy ] ) ) {
			$slug = (string) self::get( $map[ $taxonomy ] );
			if ( '' !== $slug ) {
				$rewrite         = isset( $args['rewrite'] ) && is_array( $args['rewrite'] ) ? $args['rewrite'] : array();
				$rewrite['slug'] = $slug;
				$args['rewrite'] = $rewrite;
			}
		}
		return $args;
	}
}
