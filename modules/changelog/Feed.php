<?php
/**
 * RSS 2.0 feed of releases at /feed/docuknow-changelog.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Modules\Changelog;

defined( 'ABSPATH' ) || exit;

final class Feed {

	/**
	 * Print the feed.
	 */
	public static function output(): void {
		header( 'Content-Type: application/rss+xml; charset=' . get_option( 'blog_charset' ), true );
		echo '<?xml version="1.0" encoding="' . esc_attr( get_option( 'blog_charset' ) ) . '"?>' . "\n";
		echo '<rss version="2.0"><channel>';
		echo '<title>' . esc_html( get_bloginfo_rss( 'name' ) . ' - ' . __( 'Changelog', 'docuknow' ) ) . '</title>';
		echo '<link>' . esc_url( home_url( '/' ) ) . '</link>';
		echo '<description>' . esc_html( __( 'Latest releases', 'docuknow' ) ) . '</description>';
		foreach ( Module::releases( 20 ) as $post ) {
			$version = (string) get_post_meta( $post->ID, Module::VERSION, true );
			$title   = '' !== $version ? $version . ' - ' . get_the_title( $post ) : get_the_title( $post );
			$lines   = array();
			foreach ( Parser::parse( (string) get_post_meta( $post->ID, Module::CHANGES, true ) ) as $c ) {
				$lines[] = Module::type_label( $c['type'] ) . ': ' . $c['text'];
			}
			echo '<item><title>' . esc_html( $title ) . '</title>';
			echo '<link>' . esc_url( (string) get_permalink( $post ) ) . '</link>';
			echo '<guid isPermaLink="false">' . esc_html( 'docuknow-release-' . $post->ID ) . '</guid>';
			echo '<pubDate>' . esc_html( mysql2date( 'D, d M Y H:i:s +0000', $post->post_date_gmt, false ) ) . '</pubDate>';
			echo '<description>' . esc_html( implode( "\n", $lines ) ) . '</description></item>';
		}
		echo '</channel></rss>';
	}
}
