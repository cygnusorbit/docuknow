<?php
/**
 * The visitor-facing phrases of each module, as their English source text.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Core;

defined( 'ABSPATH' ) || exit;

final class TextCatalog {

	/**
	 * Groups as key => array( label, texts ).
	 */
	public static function groups(): array {
		return array(
			'docs' => array(
				'label' => __( 'Documentation', 'docuknow' ),
				'texts' => array( 'How can we help you?', 'Search the documentations or browse a topic below.', 'Search the documentations', 'Search', 'Search documentations', 'No results', 'Documentation', 'Documentations', 'Recently updated', 'View all', 'General', 'No documentations yet.', '%d doc', '%d documentations', '%s Doc', '%s Documentations', 'No documentations in this category yet.', 'Last Updated', 'Choose a product', 'Pick a product to read its documentation.', 'Pick a product to see its knowledge bases.', 'Pick a product to see what is new.', 'Pick a product to see its plans.', 'Pick a product to read its questions and answers.', 'Pick a product to read its glossary.', '%s knowledge base', '%s knowledge bases', '%s release', '%s releases', 'Latest %s', '%s plan', '%s plans', '%s FAQ group', '%s FAQ groups', '%s term', '%s terms', 'All products', '%s doc', '%s docs', '%s category', '%s categories', 'Updated %s', 'Search results for "%s"', 'Search results for: %s', '%s result', '%s results', 'No docs matched your search.', 'Try different or fewer words.', 'Browse all docs' ),
			),
			'doc' => array(
				'label' => __( 'Single doc page', 'docuknow' ),
				'texts' => array( 'Updated on %s', '%d min read', 'Print', 'More', 'Share this article', 'Email', 'Copy', 'Copied', 'Owner: %s', 'Review by %s', 'Table of contents', 'Table of Contents', 'Was this helpful?', 'Yes', 'No', 'Thanks for your feedback.', 'Thanks, you already voted.', 'Related documentations', 'Downloads', 'Copy page', 'View as Markdown', 'Open with', 'Open in ChatGPT', 'Open in Claude', 'Open in Google AI Studio', 'Open in Perplexity', 'Open in Grok', 'Listen', 'Stop', 'Playback speed' ),
			),
			'kb' => array(
				'label' => __( 'Knowledge base', 'docuknow' ),
				'texts' => array( 'Knowledge base', 'Knowledge bases', 'No knowledge bases yet.' ),
			),
			'changelog' => array(
				'label' => __( 'Changelog', 'docuknow' ),
				'texts' => array( 'Changelog', 'Latest releases', 'Releases', 'New', 'Improved', 'Fixed', 'Security', 'Removed', 'No releases yet.' ),
			),
			'pricing' => array(
				'label' => __( 'Price Table', 'docuknow' ),
				'texts' => array( 'Pricing', 'Monthly', 'Yearly', 'Bill yearly', 'Save %d%% with yearly billing', 'month', 'year', 'Free', 'Popular', 'No plans yet.' ),
			),
			'glossary' => array(
				'label' => __( 'Glossary', 'docuknow' ),
				'texts' => array( 'Glossary', 'No terms yet.' ),
			),
			'general' => array(
				'label' => __( 'General', 'docuknow' ),
				'texts' => array( 'Dark mode', 'Breadcrumb' ),
			),
		);
	}
}
