<?php
/**
 * AI-ready docs: every public doc is also served as Markdown at its address plus .md, /llms.txt lists them,
 * and a doc page can show "Copy page", "View as Markdown", "Open in ChatGPT / Claude / ..." and a Listen button.
 * No tracking and no outside request: the buttons are plain links the reader chooses to open.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Modules\Docs;

use DocuKnow\Core\Assets;
use DocuKnow\Core\Features;
use DocuKnow\Core\Icons;

defined( 'ABSPATH' ) || exit;

final class AiReady {

	public const MAX_LLMS = 500;

	/**
	 * Hook registration.
	 */
	public static function init(): void {
		add_action( 'parse_request', array( self::class, 'serve' ), 1 );
		add_action( 'template_redirect', array( self::class, 'serve' ), 1 );
	}

	/**
	 * Whether a doc may be shown to an AI tool: published, no password, not internal, and nobody vetoed it.
	 *
	 * @param \WP_Post|null $post Doc.
	 */
	public static function allowed( ?\WP_Post $post ): bool {
		if ( ! $post || Components::POST_TYPE !== $post->post_type || 'publish' !== $post->post_status || '' !== $post->post_password ) {
			return false;
		}
		if ( 1 === (int) get_post_meta( $post->ID, 'docuknow_internal', true ) ) {
			return false;
		}
		return (bool) apply_filters( 'docuknow_doc_markdown_allowed', true, $post );
	}

	/**
	 * Address of the Markdown copy of a doc.
	 *
	 * @param \WP_Post $post Doc.
	 */
	public static function md_url( \WP_Post $post ): string {
		$link = (string) get_permalink( $post );
		if ( '' === $link || false !== strpos( $link, '?' ) ) {
			return add_query_arg( 'docuknow_md', '1', $link );
		}
		return untrailingslashit( $link ) . '.md';
	}

	/**
	 * Markdown of a doc: title, body, source line.
	 *
	 * @param \WP_Post $post Doc.
	 */
	public static function markdown( \WP_Post $post ): string {
		$previous = $GLOBALS['post'] ?? null;
		$GLOBALS['post'] = $post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- restored below; shortcodes read it.
		setup_postdata( $post );
		$html = (string) apply_filters( 'the_content', $post->post_content ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core filter.
		if ( $previous instanceof \WP_Post ) {
			$GLOBALS['post'] = $previous; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
			setup_postdata( $previous );
		} else {
			wp_reset_postdata();
		}
		$body = Markdown::from_html( $html );
		return '# ' . wp_strip_all_tags( get_the_title( $post ) ) . "\n\n" . $body . "\n---\nSource: " . get_permalink( $post ) . "\nUpdated: " . get_the_modified_date( 'Y-m-d', $post ) . "\n";
	}

	/** @var string Path of the request as it arrived, kept before other plugins rewrite it. */
	private static $orig = '';

	/**
	 * Remember the original request path. Called very early so a plugin that strips .md cannot hide it.
	 */
	public static function capture(): void {
		if ( isset( $_SERVER['REQUEST_URI'] ) ) {
			self::$orig = (string) wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH );
		}
	}

	/**
	 * Path of the current request without the site folder.
	 */
	private static function request_path(): string {
		$uri  = '' !== self::$orig ? self::$orig : ( isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH ) : '' );
		$base = (string) wp_parse_url( home_url(), PHP_URL_PATH );
		if ( '' !== $base && 0 === strpos( $uri, $base ) ) {
			$uri = substr( $uri, strlen( $base ) );
		}
		return trim( $uri, '/' );
	}

	/**
	 * Answer /llms.txt and the .md copies.
	 */
	public static function serve(): void {
		global $wp;
		$req = self::request_path();
		if ( 'llms.txt' === $req && Features::on( 'llms_on' ) ) {
			do_action( 'docuknow_llms_served' );
			self::send( self::llms(), 'text/plain' );
		}
		if ( ! Features::on( 'md_on' ) ) {
			return;
		}
		$id = 0;
		if ( '.md' === substr( $req, -3 ) && strlen( $req ) > 3 ) {
			$slug  = sanitize_title( basename( substr( $req, 0, -3 ) ) );
			$id    = ( did_action( 'wp' ) && is_singular( Components::POST_TYPE ) ) ? (int) get_queried_object_id() : 0;
			$found = $id > 0 ? array( $id ) : get_posts( array( 'post_type' => Components::POST_TYPE, 'name' => $slug, 'post_status' => 'publish', 'numberposts' => 1, 'fields' => 'ids' ) );
			$id    = $found ? (int) $found[0] : 0;
		} elseif ( did_action( 'wp' ) && isset( $_GET['docuknow_md'] ) && is_singular( Components::POST_TYPE ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read only.
			$id = (int) get_queried_object_id();
		}
		if ( $id < 1 ) {
			return;
		}
		$post = get_post( $id );
		if ( ! self::allowed( $post ) ) {
			return;
		}
		do_action( 'docuknow_md_served', $post );
		self::send( self::markdown( $post ), 'text/markdown', (string) get_permalink( $post ) );
	}

	/**
	 * Send a text response and stop.
	 *
	 * @param string $body      Body.
	 * @param string $type      Content type.
	 * @param string $canonical Canonical address of the HTML page.
	 */
	private static function send( string $body, string $type, string $canonical = '' ): void {
		status_header( 200 );
		nocache_headers();
		header( 'Content-Type: ' . $type . '; charset=utf-8' );
		header( 'X-Content-Type-Options: nosniff' );
		if ( '' !== $canonical ) {
			header( 'Link: <' . esc_url_raw( $canonical ) . '>; rel="canonical"' );
		}
		echo $body; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- plain text or Markdown, not HTML.
		exit;
	}

	/**
	 * Body of /llms.txt: site name, short description, one line per public doc.
	 */
	public static function llms(): string {
		$out = '# ' . wp_strip_all_tags( get_bloginfo( 'name' ) ) . "\n";
		$tag = trim( wp_strip_all_tags( get_bloginfo( 'description' ) ) );
		if ( '' !== $tag ) {
			$out .= "\n> " . $tag . "\n";
		}
		$out  .= "\n## Documentation\n\n";
		$posts = get_posts(
			array(
				'post_type'           => Components::POST_TYPE,
				'post_status'         => 'publish',
				'has_password'        => false,
				'posts_per_page'      => self::MAX_LLMS,
				'orderby'             => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
				'no_found_rows'       => true,
				'ignore_sticky_posts' => true,
			)
		);
		$md = Features::on( 'md_on' );
		foreach ( $posts as $post ) {
			if ( ! self::allowed( $post ) ) {
				continue;
			}
			$line = '- [' . str_replace( array( '[', ']' ), '', wp_strip_all_tags( get_the_title( $post ) ) ) . '](' . ( $md ? self::md_url( $post ) : get_permalink( $post ) ) . ')';
			$desc = trim( wp_trim_words( wp_strip_all_tags( (string) get_the_excerpt( $post ) ), 24 ) );
			$out .= $line . ( '' !== $desc ? ': ' . $desc : '' ) . "\n";
		}
		return $out;
	}

	/**
	 * The button row under the title of a doc: Copy page, an Open menu, Listen.
	 *
	 * @param \WP_Post $post Doc.
	 */
	public static function actions( \WP_Post $post ): string {
		$act    = Features::on( 'act_on' ) && self::allowed( $post );
		$listen = Features::on( 'listen_on' );
		if ( ! $act && ! $listen ) {
			return '';
		}
		Assets::script( 'doc-actions' );
		wp_enqueue_style( 'docuknow-doc-actions', DOCUKNOW_URL . 'assets/css/doc-actions.css', array( 'docuknow' ), Assets::ver( 'assets/css/doc-actions.css' ) );
		$md     = Features::on( 'md_on' ) ? self::md_url( $post ) : '';
		$target = '' !== $md ? $md : (string) get_permalink( $post );
		$prompt = rawurlencode( str_replace( '{URL}', $target, (string) Features::get( 'act_prompt' ) ) );
		$html   = '<div class="dk-doc__actions" data-dk-actions data-dk-md="' . esc_url( $md ) . '" data-dk-copied="' . esc_attr__( 'Copied', 'docuknow' ) . '" data-dk-copy-label="' . esc_attr__( 'Copy page', 'docuknow' ) . '">';
		if ( $act ) {
			if ( '' !== $md && Features::on( 'act_copy' ) ) {
				$html .= '<button type="button" class="dk-btn dk-btn--outline dk-btn--sm" data-dk-copy-page>' . Icons::get( 'copy' ) . '<span>' . esc_html__( 'Copy page', 'docuknow' ) . '</span></button>';
			}
			$items = array();
			if ( '' !== $md && Features::on( 'act_md' ) ) {
				$items[ __( 'View as Markdown', 'docuknow' ) ] = $md;
			}
			$tools = array(
				'act_chatgpt'    => array( __( 'Open in ChatGPT', 'docuknow' ), 'https://chatgpt.com/?q=' ),
				'act_claude'     => array( __( 'Open in Claude', 'docuknow' ), 'https://claude.ai/new?q=' ),
				'act_aistudio'   => array( __( 'Open in Google AI Studio', 'docuknow' ), 'https://aistudio.google.com/prompts/new_chat?prompt=' ),
				'act_perplexity' => array( __( 'Open in Perplexity', 'docuknow' ), 'https://www.perplexity.ai/search?q=' ),
				'act_grok'       => array( __( 'Open in Grok', 'docuknow' ), 'https://grok.com/?q=' ),
			);
			foreach ( $tools as $key => $tool ) {
				if ( Features::on( $key ) ) {
					$items[ $tool[0] ] = $tool[1] . $prompt;
				}
			}
			if ( $items ) {
				$html .= '<details class="dk-act-menu"><summary class="dk-btn dk-btn--outline dk-btn--sm">' . esc_html__( 'Open with', 'docuknow' ) . Icons::get( 'chevron-right' ) . '</summary><ul class="dk-act-menu__list">';
				foreach ( $items as $label => $url ) {
					$html .= '<li><a href="' . esc_url( $url, array( 'https' ) ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $label ) . '</a></li>';
				}
				$html .= '</ul></details>';
			}
		}
		if ( $listen ) {
			$html .= '<button type="button" class="dk-btn dk-btn--outline dk-btn--sm" data-dk-listen hidden data-dk-play="' . esc_attr__( 'Listen', 'docuknow' ) . '" data-dk-stop="' . esc_attr__( 'Stop', 'docuknow' ) . '"><span>' . esc_html__( 'Listen', 'docuknow' ) . '</span></button>';
			if ( Features::on( 'listen_speed' ) ) {
				$html .= '<button type="button" class="dk-btn dk-btn--outline dk-btn--sm" data-dk-speed hidden aria-label="' . esc_attr__( 'Playback speed', 'docuknow' ) . '">1×</button>';
			}
		}
		return $html . '</div>';
	}
}
