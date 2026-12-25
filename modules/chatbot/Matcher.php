<?php
/**
 * Word matching for the chatbot. No AI and no WordPress calls, so it can be tested alone.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Modules\Chatbot;

defined( 'ABSPATH' ) || exit;

final class Matcher {

	private const STOP = 'a about am an and any are as at be been but by can could did do does for from get got had has have hello help hi how i if in into is it its may me my need no not of on or our please should so some tell than that the their them then there these they this those to us use want was we were what when where which who why will with would you your';

	/**
	 * Meaningful words of a question, lower case, simple plurals cut.
	 *
	 * @param string $q Question.
	 * @return string[]
	 */
	public static function terms( string $q ): array {
		$q     = function_exists( 'mb_strtolower' ) ? mb_strtolower( $q ) : strtolower( $q );
		$words = (array) preg_split( '/[^\p{L}\p{M}\p{N}]+/u', $q, -1, PREG_SPLIT_NO_EMPTY );
		$stop  = array_flip( explode( ' ', self::STOP ) );
		$keep  = array();
		foreach ( $words as $w ) {
			if ( strlen( $w ) > 1 && ! isset( $stop[ $w ] ) ) {
				$keep[] = (string) preg_replace( '/^([a-z]{3,}[^s])s$/', '$1', $w );
			}
		}
		return array_slice( array_values( array_unique( $keep ) ), 0, 8 );
	}

	/**
	 * How often a word appears. English words match whole words and simple endings; other scripts match anywhere.
	 *
	 * @param string $term Word.
	 * @param string $text Text.
	 */
	public static function count( string $term, string $text ): int {
		if ( preg_match( '/^[a-z0-9]+$/', $term ) ) {
			return (int) preg_match_all( '/(?<![a-z0-9])' . $term . '(?:s|es|ing|ed)?(?![a-z0-9])/i', $text );
		}
		return function_exists( 'mb_substr_count' ) ? mb_substr_count( mb_strtolower( $text ), $term ) : substr_count( strtolower( $text ), $term );
	}

	/**
	 * Score one piece of content. 0 means it does not answer: too few of the words were found.
	 *
	 * @param string[] $terms   Question words.
	 * @param string   $title   Doc or group title.
	 * @param string   $heading Section heading or FAQ question.
	 * @param string   $body    Plain text.
	 */
	public static function score( array $terms, string $title, string $heading, string $body ): int {
		$n = count( $terms );
		if ( ! $n ) {
			return 0;
		}
		$found  = 0;
		$strong = 0;
		$score  = 0;
		foreach ( $terms as $term ) {
			$in_head  = self::count( $term, $heading ) > 0;
			$in_title = self::count( $term, $title ) > 0;
			$in_body  = min( 3, self::count( $term, $body ) );
			if ( ! $in_head && ! $in_title && ! $in_body ) {
				continue;
			}
			++$found;
			$strong += ( $in_head || $in_title ) ? 1 : 0;
			$score  += 20 + ( $in_head ? 12 : 0 ) + ( $in_title ? 6 : 0 ) + $in_body;
		}
		$need = $n <= 2 ? $n : (int) ceil( $n * 0.6 );
		if ( $found >= $need || ( 2 === $n && 1 === $strong ) ) {
			return $score;
		}
		return 0;
	}

	/**
	 * A short piece of the text, starting at the sentence with the most question words.
	 *
	 * @param string   $text  Plain text.
	 * @param string[] $terms Question words.
	 * @param int      $max   Most words.
	 */
	public static function snippet( string $text, array $terms, int $max = 60 ): string {
		$text      = trim( (string) preg_replace( '/\s+/u', ' ', $text ) );
		$sentences = (array) preg_split( '/(?<=[.!?])\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY );
		$best      = 0;
		$top       = 0;
		foreach ( $sentences as $i => $sentence ) {
			$hits = 0;
			foreach ( $terms as $term ) {
				$hits += self::count( $term, $sentence ) > 0 ? 1 : 0;
			}
			if ( $hits > $top ) {
				$top  = $hits;
				$best = $i;
			}
		}
		$words = explode( ' ', implode( ' ', array_slice( $sentences, $best ) ) );
		if ( count( $words ) <= $max ) {
			return implode( ' ', $words );
		}
		return implode( ' ', array_slice( $words, 0, $max ) ) . '…';
	}

	/**
	 * Cut HTML into sections at headings.
	 *
	 * @param string $html Content whose headings may carry ids.
	 * @return array<int,array{id:string,heading:string,text:string}>
	 */
	public static function sections( string $html ): array {
		$parts = (array) preg_split( '#(<h[1-4][^>]*>.*?</h[1-4]>)#is', $html, -1, PREG_SPLIT_DELIM_CAPTURE );
		$out   = array();
		$id    = '';
		$head  = '';
		foreach ( $parts as $part ) {
			if ( preg_match( '#^<h[1-4]([^>]*)>(.*?)</h[1-4]>$#is', $part, $m ) ) {
				$head = self::plain( $m[2] );
				$id   = preg_match( '/\sid=["\']([^"\']+)["\']/i', $m[1], $found ) ? $found[1] : '';
				continue;
			}
			$text = self::plain( $part );
			if ( '' !== $text ) {
				$out[] = array(
					'id'      => $id,
					'heading' => $head,
					'text'    => $text,
				);
			}
		}
		return $out;
	}

	/**
	 * Text without markup, comments or shortcodes.
	 *
	 * @param string $html HTML.
	 */
	public static function plain( string $html ): string {
		$html = (string) preg_replace( array( '/<!--.*?-->/s', '#<(script|style)\b[^>]*>.*?</\1>#is', '/\[\/?[a-z][a-z0-9_-]*[^\]]*\]/i' ), ' ', $html );
		$html = (string) preg_replace( '#</(p|li|div|td|th|pre|blockquote)>|<br\s*/?>#i', '$0 ', $html );
		$text = html_entity_decode( strip_tags( $html ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags -- scripts removed above.
		return trim( (string) preg_replace( '/[\s\x{00a0}]+/u', ' ', $text ) );
	}
}
