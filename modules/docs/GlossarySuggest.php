<?php
/**
 * Glossary: suggested terms. Scans the published docs of one product for words that look like glossary terms
 * (acronyms, repeated capitalised names, bold or code words) that are not in the glossary yet.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Modules\Docs;

defined( 'ABSPATH' ) || exit;

final class GlossarySuggest {

	private const MAX_DOCS  = 200;
	private const MAX_SHOWN = 20;
	private const MIN_DOCS  = 2;
	private const MAX_IGN   = 500;
	private const IGNORED   = 'docuknow_glossary_ignored';

	/**
	 * Words that are never a term (lower case).
	 */
	private const STOP = array(
		'ok', 'am', 'pm', 'us', 'uk', 'eu', 'tv', 'note', 'tip', 'warning', 'important', 'todo', 'example', 'examples', 'the', 'this', 'that', 'these', 'those',
		'when', 'what', 'where', 'which', 'if', 'for', 'you', 'your', 'our', 'we', 'it', 'is', 'in', 'on', 'to', 'a', 'an', 'and', 'or', 'but', 'with', 'from',
		'by', 'as', 'at', 'of', 'be', 'see', 'use', 'step', 'steps', 'click', 'select', 'go', 'then', 'now', 'also', 'here', 'there', 'next', 'first', 'last',
		'all', 'any', 'each', 'more', 'most', 'not', 'no', 'yes', 'how', 'why', 'who', 'can', 'will', 'should', 'may',
	);

	/**
	 * Hook registration (admin only).
	 */
	public static function init(): void {
		if ( ! is_admin() ) {
			return;
		}
		add_action( 'wp_ajax_docuknow_term_ignore', array( self::class, 'ajax_ignore' ) );
		add_action( 'wp_ajax_docuknow_term_rescan', array( self::class, 'ajax_rescan' ) );
	}

	/**
	 * Find suggested terms in a list of doc contents. Pure: no WordPress calls.
	 *
	 * @param array<int,string> $htmls Doc contents (HTML).
	 * @param array<int,string> $known Terms to leave out (existing and ignored).
	 * @return array<int,array{term:string,docs:int}> Most used first.
	 */
	public static function find( array $htmls, array $known ): array {
		$skip = array();
		foreach ( $known as $k ) {
			$skip[ strtolower( trim( (string) $k ) ) ] = true;
		}
		$count = array();
		$label = array();
		foreach ( $htmls as $html ) {
			$seen = array();
			foreach ( self::candidates( (string) $html ) as $cand ) {
				$key = strtolower( $cand );
				if ( isset( $skip[ $key ] ) || isset( $seen[ $key ] ) ) {
					continue;
				}
				$seen[ $key ]  = true;
				$count[ $key ] = ( $count[ $key ] ?? 0 ) + 1;
				if ( ! isset( $label[ $key ] ) ) {
					$label[ $key ] = $cand;
				}
			}
		}
		$out = array();
		foreach ( $count as $key => $n ) {
			if ( $n >= self::MIN_DOCS ) {
				$out[] = array(
					'term' => $label[ $key ],
					'docs' => $n,
				);
			}
		}
		usort(
			$out,
			static function ( array $a, array $b ): int {
				return ( $b['docs'] <=> $a['docs'] ) ?: strcmp( strtolower( $a['term'] ), strtolower( $b['term'] ) );
			}
		);
		return array_slice( $out, 0, self::MAX_SHOWN );
	}

	/**
	 * Candidate terms of one doc (may repeat).
	 *
	 * @param string $html Doc content.
	 * @return array<int,string>
	 */
	private static function candidates( string $html ): array {
		$html = (string) preg_replace( '#<(pre|script|style)\b.*?</\1>#is', ' ', $html );
		$html = (string) preg_replace( '#<!--.*?-->#s', ' ', $html );
		$out  = array();

		// Words the author already made bold or code.
		if ( preg_match_all( '#<(strong|b|code)\b[^>]*>(.*?)</\1>#is', $html, $m ) ) {
			foreach ( $m[2] as $raw ) {
				$text = trim( (string) preg_replace( '/\s+/', ' ', html_entity_decode( wp_strip_all_tags( $raw ), ENT_QUOTES, 'UTF-8' ) ) );
				if ( preg_match( '/^[A-Za-z][A-Za-z0-9\- ]{1,38}$/', $text ) && ! preg_match( '/\b\d+\b/', $text ) && str_word_count( $text ) <= 4 && ! self::is_stop( $text ) ) {
					$out[] = $text;
				}
			}
		}

		$html = (string) preg_replace( '#</?(p|h[1-6]|li|ul|ol|div|br|tr|td|th|blockquote|figcaption)\b[^>]*>#i', '. ', $html );
		$text = html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES, 'UTF-8' );
		$text = trim( (string) preg_replace( '/[ \t\r\f\v]+/', ' ', $text ) );

		// Acronyms: two to six capitals, at least two letters.
		if ( preg_match_all( '/\b[A-Z][A-Z0-9]{1,5}\b/', $text, $m ) ) {
			foreach ( $m[0] as $word ) {
				if ( preg_match_all( '/[A-Z]/', $word ) >= 2 && ! self::is_stop( $word ) ) {
					$out[] = $word;
				}
			}
		}

		// Capitalised names and phrases in the middle of a sentence (the first word of a sentence is skipped).
		$word  = '[A-Z][a-z]+[A-Za-z0-9]*';
		$sents = preg_split( '/(?<=[.!?:;])\s+|\n+/', $text );
		foreach ( is_array( $sents ) ? $sents : array() as $sent ) {
			$words = preg_split( '/\s+/', trim( $sent ), -1, PREG_SPLIT_NO_EMPTY );
			if ( ! is_array( $words ) || count( $words ) < 5 ) {
				continue;
			}
			$caps = 0;
			foreach ( $words as $w ) {
				if ( preg_match( '/^[A-Z]/', $w ) ) {
					++$caps;
				}
			}
			if ( $caps / count( $words ) >= 0.8 ) {
				continue; // A title, not a sentence.
			}
			array_shift( $words );
			if ( preg_match_all( '/\b' . $word . '(?:\s+' . $word . '){0,2}\b/', implode( ' ', $words ), $m ) ) {
				foreach ( $m[0] as $phrase ) {
					$parts = preg_split( '/\s+/', $phrase );
					$parts = is_array( $parts ) ? $parts : array( $phrase );
					if ( strlen( $phrase ) >= 3 && ! self::is_stop( $parts[0] ) && ! self::is_stop( $parts[ count( $parts ) - 1 ] ) ) {
						$out[] = $phrase;
					}
				}
			}
		}
		return $out;
	}

	/**
	 * Whether a candidate is a stop word, or made only of stop words.
	 *
	 * @param string $text Candidate.
	 */
	private static function is_stop( string $text ): bool {
		$parts = preg_split( '/[\s\-]+/', strtolower( trim( $text ) ), -1, PREG_SPLIT_NO_EMPTY );
		if ( ! is_array( $parts ) || ! $parts ) {
			return true;
		}
		foreach ( $parts as $p ) {
			if ( ! in_array( $p, self::STOP, true ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Terms to leave out for a product: the ones it has and the ones the author ignored.
	 *
	 * @param int $product Product ID.
	 * @return array<int,string>
	 */
	private static function known( int $product ): array {
		$posts = get_posts(
			array(
				'post_type'      => Glossary::POST_TYPE,
				'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
				'posts_per_page' => 200,
				'no_found_rows'  => true,
				'tax_query'      => Product::scope_tax( $product ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- one product, max 200 rows.
			)
		);
		$out   = array();
		foreach ( $posts as $post ) {
			$out[] = (string) $post->post_title;
		}
		return array_merge( $out, self::ignored( $product ) );
	}

	/**
	 * Ignored terms of a product (lower case).
	 *
	 * @param int $product Product ID.
	 * @return array<int,string>
	 */
	private static function ignored( int $product ): array {
		$all = get_option( self::IGNORED, array() );
		return ( is_array( $all ) && isset( $all[ $product ] ) && is_array( $all[ $product ] ) ) ? array_map( 'strval', $all[ $product ] ) : array();
	}

	/**
	 * Suggestions for a product, cached until a doc or the term list changes.
	 *
	 * @param int $product Product ID.
	 * @return array<int,array{term:string,docs:int}>
	 */
	public static function suggestions( int $product ): array {
		$posts = get_posts(
			array(
				'post_type'              => Components::POST_TYPE,
				'post_status'            => 'publish',
				'has_password'           => false,
				'posts_per_page'         => self::MAX_DOCS,
				'no_found_rows'          => true,
				'update_post_term_cache' => false,
				'update_post_meta_cache' => false,
				'orderby'                => 'ID',
				'order'                  => 'ASC',
				'tax_query'              => Product::scope_tax( $product ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- one product, max 200 rows.
			)
		);
		$known = self::known( $product );
		$sig   = md5( (string) wp_json_encode( array( wp_list_pluck( $posts, 'post_modified_gmt', 'ID' ), $known ) ) );
		$key   = 'docuknow_gs_' . $product;
		$hit   = get_transient( $key );
		if ( is_array( $hit ) && isset( $hit['sig'], $hit['list'] ) && $hit['sig'] === $sig ) {
			return $hit['list'];
		}
		$list = self::find( wp_list_pluck( $posts, 'post_content' ), $known );
		set_transient(
			$key,
			array(
				'sig'  => $sig,
				'list' => $list,
			),
			12 * HOUR_IN_SECONDS
		);
		return $list;
	}

	/**
	 * Print the card on the Glossary screen.
	 *
	 * @param int $product Product ID.
	 */
	public static function render( int $product ): void {
		$list = self::suggestions( $product );
		echo '<div class="dkx-card dkc-suggest" data-dkgs data-product="' . esc_attr( (string) $product ) . '" data-error="' . esc_attr__( 'Could not save the change.', 'docuknow' ) . '">';
		echo '<div class="dkx-card__top"><h2>' . esc_html__( 'Suggested terms', 'docuknow' ) . '</h2><button type="button" class="dk-btn dk-btn--outline" data-dkgs-rescan>' . esc_html__( 'Rescan', 'docuknow' ) . '</button></div>';
		echo '<p class="dkc-desc">' . esc_html__( 'Words that appear in at least 2 of your docs and are not in the glossary yet. Type a definition and click Add.', 'docuknow' ) . '</p>';
		if ( ! $list ) {
			echo '<p class="dkgs-none">' . esc_html__( 'Nothing new to suggest right now.', 'docuknow' ) . '</p>';
		} else {
			echo '<ul class="dkgs-list">';
			foreach ( $list as $row ) {
				/* translators: %d: number of docs. */
				$used = sprintf( _n( '%d doc', '%d docs', $row['docs'], 'docuknow' ), $row['docs'] );
				/* translators: %s: term. */
				$aria = sprintf( __( 'Definition of %s', 'docuknow' ), $row['term'] );
				echo '<li class="dkgs-row" data-dkgs-row data-term="' . esc_attr( $row['term'] ) . '">';
				echo '<span class="dkgs-term"><strong>' . esc_html( $row['term'] ) . '</strong><span class="dkx-tag dkx-tag--muted">' . esc_html( $used ) . '</span></span>';
				echo '<input type="text" class="dkgs-def" data-dkgs-def maxlength="300" placeholder="' . esc_attr__( 'Definition', 'docuknow' ) . '" aria-label="' . esc_attr( $aria ) . '" />';
				echo '<button type="button" class="dk-btn dk-btn--primary" data-dkgs-add disabled>' . esc_html__( 'Add', 'docuknow' ) . '</button>';
				echo '<button type="button" class="dk-btn dk-btn--outline" data-dkgs-ignore>' . esc_html__( 'Ignore', 'docuknow' ) . '</button>';
				echo '</li>';
			}
			echo '</ul>';
		}
		echo '<p class="dkgs-err" data-dkgs-error hidden></p>';
		echo '</div>';
	}

	/**
	 * AJAX: never suggest a term again.
	 */
	public static function ajax_ignore(): void {
		check_ajax_referer( 'docuknow_terms', 'nonce' );
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error( null, 403 );
		}
		$product = Product::posted();
		$term    = isset( $_POST['term'] ) ? strtolower( sanitize_text_field( wp_unslash( $_POST['term'] ) ) ) : '';
		if ( ! $product || '' === $term ) {
			wp_send_json_error( null, 400 );
		}
		$all             = get_option( self::IGNORED, array() );
		$all             = is_array( $all ) ? $all : array();
		$list            = ( isset( $all[ $product ] ) && is_array( $all[ $product ] ) ) ? $all[ $product ] : array();
		$list[]          = $term;
		$all[ $product ] = array_slice( array_values( array_unique( $list ) ), -self::MAX_IGN );
		update_option( self::IGNORED, $all, false );
		wp_send_json_success();
	}

	/**
	 * AJAX: drop the cached list so the next page load scans again.
	 */
	public static function ajax_rescan(): void {
		check_ajax_referer( 'docuknow_terms', 'nonce' );
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error( null, 403 );
		}
		$product = Product::posted();
		if ( $product ) {
			delete_transient( 'docuknow_gs_' . $product );
		}
		wp_send_json_success();
	}
}
