<?php
/**
 * Chatbot answers from the glossary, changelog and price tables, and the list of things it can search.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Modules\Chatbot;

use DocuKnow\Modules\Changelog\Module as Changelog;
use DocuKnow\Modules\Changelog\Parser;
use DocuKnow\Modules\Docs\Glossary;
use DocuKnow\Modules\Docs\Product;
use DocuKnow\Modules\Pricing\Module as Pricing;
use DocuKnow\Modules\Pricing\Plans;

defined( 'ABSPATH' ) || exit;

final class Sources {

	public const KEYS = array( 'docs', 'faqs', 'glossary', 'changelog', 'pricing' );

	/** Words that only ask "what is new" or "what does it cost". */
	private const NEWS  = array( 'new', 'latest', 'changelog', 'release', 'update', 'version', 'change' );
	private const MONEY = array( 'price', 'pricing', 'cost', 'much', 'plan' );

	/**
	 * Matching glossary terms.
	 *
	 * @param string[] $terms Question words.
	 */
	public static function glossary( array $terms ): array {
		if ( ! post_type_exists( Glossary::POST_TYPE ) ) {
			return array();
		}
		$out = array();
		foreach ( self::posts( Glossary::POST_TYPE, 200 ) as $post ) {
			$name  = self::title( $post );
			$def   = Matcher::plain( (string) $post->post_excerpt );
			$score = '' !== $def ? Matcher::score( $terms, '', $name, $def ) : 0;
			if ( $score ) {
				$out[] = self::item( 'glossary', $name, Matcher::snippet( $def, array(), 80 ), '', $score + 4 );
			}
		}
		return $out;
	}

	/**
	 * Matching releases. A plain "what is new?" answers with the newest one.
	 *
	 * @param string[] $terms Question words.
	 */
	public static function changelog( array $terms ): array {
		if ( ! post_type_exists( Changelog::POST_TYPE ) ) {
			return array();
		}
		$latest = ! array_diff( $terms, self::NEWS );
		$out    = array();
		foreach ( self::posts( Changelog::POST_TYPE, 100 ) as $post ) {
			$version = (string) get_post_meta( $post->ID, Changelog::VERSION, true );
			$name    = trim( $version . ' ' . self::title( $post ) );
			$lines   = array();
			foreach ( Parser::parse( (string) get_post_meta( $post->ID, Changelog::CHANGES, true ) ) as $change ) {
				$lines[] = ucfirst( $change['type'] ) . ': ' . rtrim( $change['text'], '.' ) . '.';
			}
			$body  = trim( implode( ' ', $lines ) . ' ' . Matcher::plain( (string) $post->post_content ) );
			$score = $latest ? 100 : Matcher::score( $terms, '', $name, $body );
			if ( $score ) {
				$out[] = self::item( 'changelog', $name, Matcher::snippet( $body, $latest ? array() : $terms ), esc_url_raw( get_permalink( $post ) ), $score );
			}
			if ( $latest ) {
				break; // Posts come newest first.
			}
		}
		return $out;
	}

	/**
	 * One answer listing the matching plans, so a price is never shown without its plan.
	 *
	 * @param string[] $terms Question words.
	 */
	public static function pricing( array $terms ): array {
		if ( ! post_type_exists( Pricing::POST_TYPE ) ) {
			return array();
		}
		$plans = array();
		foreach ( self::posts( Pricing::POST_TYPE, 50, array( 'menu_order' => 'ASC', 'ID' => 'ASC' ) ) as $post ) {
			$currency = (string) get_post_meta( $post->ID, 'docuknow_currency', true );
			$products = wp_get_object_terms( $post->ID, Product::TAX, array( 'fields' => 'names' ) );
			$plans[]  = array(
				'name'     => self::title( $post ),
				'product'  => is_array( $products ) && $products ? html_entity_decode( (string) $products[0], ENT_QUOTES | ENT_HTML5, 'UTF-8' ) : '',
				'currency' => '' !== $currency ? $currency : '$',
				'monthly'  => (string) get_post_meta( $post->ID, 'docuknow_price_monthly', true ),
				'yearly'   => (string) get_post_meta( $post->ID, 'docuknow_price_yearly', true ),
				'about'    => Matcher::plain( (string) $post->post_excerpt ),
				'features' => Plans::features( (string) get_post_meta( $post->ID, 'docuknow_features', true ) ),
			);
		}
		$answer = self::pricing_answer(
			$plans,
			$terms,
			array(
				'free'    => __( 'Free', 'docuknow' ),
				'month'   => __( 'month', 'docuknow' ),
				'year'    => __( 'year', 'docuknow' ),
				'with'    => __( 'Includes', 'docuknow' ),
				'without' => __( 'Not included', 'docuknow' ),
			)
		);
		return $answer ? array( self::item( 'pricing', __( 'Pricing', 'docuknow' ), $answer['text'], '', $answer['score'] ) ) : array();
	}

	/**
	 * Pick the plans a question is about and write them out. No WordPress calls, so it can be tested alone.
	 *
	 * @param array    $plans Plans: name, product, currency, monthly, yearly, about, features.
	 * @param string[] $terms Question words.
	 * @param array    $words free, month, year, with, without.
	 * @return array{text:string,score:int}|array{}
	 */
	public static function pricing_answer( array $plans, array $terms, array $words ): array {
		$general = ! array_diff( $terms, self::MONEY );
		$named   = array();
		foreach ( $plans as $i => $plan ) {
			$own = Matcher::terms( $plan['name'] );
			if ( $own && ! array_diff( $own, $terms ) ) {
				$named[ $i ] = $plan;
			}
		}
		$score = 0;
		foreach ( $plans as $plan ) {
			$body  = $plan['about'] . ' ' . implode( '. ', array_column( $plan['features'], 'text' ) );
			$score = max( $score, Matcher::score( $terms, implode( ' ', self::MONEY ), $plan['name'] . ' ' . $plan['product'], $body ) );
		}
		if ( $general ) {
			$score = 100;
		}
		if ( ! $score || ! $plans ) {
			return array();
		}
		$lines = array();
		foreach ( $named ? $named : $plans as $plan ) {
			if ( '' === $plan['monthly'] ) {
				$price = $words['free'];
			} else {
				$price = $plan['currency'] . $plan['monthly'] . ' / ' . $words['month'];
				if ( '' !== $plan['yearly'] ) {
					$price .= ', ' . $plan['currency'] . $plan['yearly'] . ' / ' . $words['year'];
				}
			}
			$line = trim( $plan['product'] . ' ' . $plan['name'] ) . ': ' . $price . '.';
			// A named plan lists all its features; otherwise only the ones asked about.
			$with    = array();
			$without = array();
			foreach ( $plan['features'] as $feature ) {
				$asked = false;
				foreach ( array_diff( $terms, self::MONEY ) as $term ) {
					$asked = $asked || Matcher::count( $term, $feature['text'] ) > 0;
				}
				if ( $named || $asked ) {
					if ( $feature['included'] ) {
						$with[] = $feature['text'];
					} else {
						$without[] = $feature['text'];
					}
				}
			}
			$line   .= $with ? ' ' . $words['with'] . ': ' . implode( ', ', $with ) . '.' : '';
			$line   .= $without ? ' ' . $words['without'] . ': ' . implode( ', ', $without ) . '.' : '';
			$lines[] = $line;
		}
		return array(
			'text'  => implode( ' ', $lines ),
			'score' => $score,
		);
	}

	/**
	 * Published posts of one type without a password.
	 *
	 * @param string $type    Post type.
	 * @param int    $limit   Most posts.
	 * @param array  $orderby Sort order; newest first by default.
	 * @return \WP_Post[]
	 */
	private static function posts( string $type, int $limit, array $orderby = array( 'date' => 'DESC' ) ): array {
		return get_posts(
			array(
				'post_type'      => $type,
				'post_status'    => 'publish',
				'has_password'   => false,
				'posts_per_page' => $limit,
				'orderby'        => $orderby,
				'no_found_rows'  => true,
			)
		);
	}

	/**
	 * Plain post title.
	 *
	 * @param \WP_Post $post Post.
	 */
	private static function title( $post ): string {
		return html_entity_decode( wp_strip_all_tags( get_the_title( $post ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	}

	/**
	 * One answer.
	 *
	 * @param string $type  Source.
	 * @param string $title Title.
	 * @param string $text  Answer text.
	 * @param string $url   Link, may be empty.
	 * @param int    $score Rank.
	 */
	private static function item( string $type, string $title, string $text, string $url, int $score ): array {
		return compact( 'type', 'title', 'text', 'url', 'score' );
	}
}
