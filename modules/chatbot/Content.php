<?php
/**
 * What the chatbot can answer from: published docs (all knowledge bases), FAQ groups and the sources in Sources.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Modules\Chatbot;

use DocuKnow\Modules\Docs\Components;
use DocuKnow\Modules\Docs\Faq;
use DocuKnow\Modules\Docs\Single;

defined( 'ABSPATH' ) || exit;

final class Content {

	/**
	 * Best answers for a question, best first. At most one per doc.
	 *
	 * @param string[] $terms Question words.
	 * @return array<int,array{type:string,title:string,text:string,url:string,score:int}>
	 */
	public static function find( array $terms ): array {
		if ( ! $terms ) {
			return array();
		}
		$on    = Settings::get()['sources'];
		$items = array_merge(
			$on['faqs'] ? self::faqs( $terms ) : array(),
			$on['glossary'] ? Sources::glossary( $terms ) : array(),
			$on['pricing'] ? Sources::pricing( $terms ) : array(),
			$on['changelog'] ? Sources::changelog( $terms ) : array(),
			$on['docs'] ? self::docs( $terms ) : array()
		);
		usort(
			$items,
			static function ( array $a, array $b ): int {
				return $b['score'] <=> $a['score'];
			}
		);
		if ( $items ) {
			$floor = $items[0]['score'] * 0.7; // Leave out weak "see also" links.
			$items = array_filter( $items, static fn( array $i ): bool => $i['score'] >= $floor );
		}
		return array_slice( array_values( $items ), 0, 4 );
	}

	/**
	 * Matching FAQ questions.
	 *
	 * @param string[] $terms Words.
	 */
	private static function faqs( array $terms ): array {
		$out = array();
		foreach ( get_posts( array( 'post_type' => Faq::POST_TYPE, 'post_status' => 'publish', 'has_password' => false, 'posts_per_page' => 200, 'no_found_rows' => true ) ) as $group ) {
			foreach ( Faq::items( (int) $group->ID ) as $item ) {
				$answer = Matcher::plain( $item['a'] );
				$score  = Matcher::score( $terms, '', $item['q'], $answer );
				if ( $score ) {
					$out[] = array(
						'type'  => 'faq',
						'title' => $item['q'],
						'text'  => Matcher::snippet( $answer, array(), 120 ),
						'url'   => '',
						'score' => $score + 4, // A written answer beats a doc section of equal match.
					);
				}
			}
		}
		return $out;
	}

	/**
	 * Matching doc sections.
	 *
	 * @param string[] $terms Words.
	 */
	private static function docs( array $terms ): array {
		$args  = array(
			'post_type'           => Components::POST_TYPE,
			'post_status'         => 'publish',
			'has_password'        => false,
			'no_found_rows'       => true,
			'ignore_sticky_posts' => true,
			'posts_per_page'      => 40,
			'meta_query'          => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- internal docs must stay out.
				'relation' => 'OR',
				array( 'key' => 'docuknow_internal', 'compare' => 'NOT EXISTS' ),
				array( 'key' => 'docuknow_internal', 'value' => '1', 'compare' => '!=' ),
			),
		);
		$args  = (array) apply_filters( 'docuknow_doc_query_args', $args );
		$posts = array();
		foreach ( $terms as $term ) {
			foreach ( get_posts( array_merge( $args, array( 's' => $term ) ) ) as $post ) {
				$posts[ (int) $post->ID ] = $post;
			}
		}
		$out = array();
		foreach ( $posts as $post ) {
			$title = html_entity_decode( wp_strip_all_tags( get_the_title( $post ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
			$html  = Single::add_heading_ids( wpautop( $post->post_content ) )['html'];
			$best  = null;
			foreach ( Matcher::sections( $html ) as $section ) {
				$score = Matcher::score( $terms, $title, $section['heading'], $section['text'] );
				if ( $score && ( ! $best || $score > $best['score'] ) ) {
					$best = array(
						'type'  => 'doc',
						'title' => '' !== $section['heading'] ? $title . ': ' . $section['heading'] : $title,
						'text'  => Matcher::snippet( $section['text'], $terms ),
						'url'   => esc_url_raw( get_permalink( $post ) . ( '' !== $section['id'] ? '#' . $section['id'] : '' ) ),
						'score' => $score,
					);
				}
			}
			if ( $best ) {
				$out[] = $best;
			}
		}
		return $out;
	}
}
