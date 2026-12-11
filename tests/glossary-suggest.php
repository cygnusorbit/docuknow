<?php
/**
 * Tests for the Glossary term finder (no WordPress needed). Run: php tests/glossary-suggest.php
 *
 * @package DocuKnow
 */

define( 'ABSPATH', __DIR__ . '/' );
if ( ! function_exists( 'wp_strip_all_tags' ) ) {
	// Same behaviour as WordPress: drop script/style contents, then tags.
	function wp_strip_all_tags( $text, $remove_breaks = false ) { // phpcs:ignore
		$text = preg_replace( '@<(script|style)[^>]*?>.*?</\\1>@si', '', (string) $text );
		$text = strip_tags( $text ); // phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags
		return $remove_breaks ? trim( preg_replace( '/[\r\n\t ]+/', ' ', $text ) ) : trim( $text );
	}
}
require dirname( __DIR__ ) . '/modules/docs/GlossarySuggest.php';

use DocuKnow\Modules\Docs\GlossarySuggest;

$pass = 0;
$fail = 0;
function check( string $name, bool $ok ): void { // phpcs:ignore
	global $pass, $fail;
	if ( $ok ) {
		++$pass;
		echo "ok   $name\n";
	} else {
		++$fail;
		echo "FAIL $name\n";
	}
}

$docs = array(
	'<p>Create an API key in the dashboard. Then paste the API key into the Webhook Secret field.</p><p>Use <strong>Webhook Secret</strong> to sign calls.</p>',
	'<p>Every request needs an API key. See Quick Start for the first steps and the Webhook Secret setup.</p><p>Install the Elementor plugin and open Elementor Pro settings.</p>',
	'<pre>FOO BAR BAZ</pre><p>An SEO plugin is not needed. Open the Elementor panel to start.</p>',
);

$all   = GlossarySuggest::find( $docs, array() );
$terms = array_column( $all, 'term' );
$map   = array_column( $all, 'docs', 'term' );

check( 'acronym in 2 docs is suggested', in_array( 'API', $terms, true ) && 2 === $map['API'] );
check( 'phrase in 2 docs is suggested', in_array( 'Webhook Secret', $terms, true ) && 2 === $map['Webhook Secret'] );
check( 'single name in 2 docs is suggested', in_array( 'Elementor', $terms, true ) );
check( 'term in one doc is left out', ! in_array( 'Quick Start', $terms, true ) && ! in_array( 'SEO', $terms, true ) );
check( 'text inside pre is ignored', ! in_array( 'FOO', $terms, true ) && ! in_array( 'BAR', $terms, true ) );
check( 'first word of a sentence is skipped', ! in_array( 'Create', $terms, true ) && ! in_array( 'Install', $terms, true ) );
check( 'most used comes first', $map[ $terms[0] ] === max( $map ) );

$known = array_column( GlossarySuggest::find( $docs, array( 'api', 'WEBHOOK SECRET' ) ), 'term' );
check( 'known and ignored terms are left out (any case)', ! in_array( 'API', $known, true ) && ! in_array( 'Webhook Secret', $known, true ) && in_array( 'Elementor', $known, true ) );

check( 'empty input gives empty list', array() === GlossarySuggest::find( array(), array() ) );
check( 'title-case headings are not phrases', array() === GlossarySuggest::find( array( '<h2>Getting Started With Docs Today</h2>', '<h2>Getting Started With Docs Today</h2>' ), array() ) );

$many = array();
for ( $i = 0; $i < 3; $i++ ) {
	$bits = array();
	foreach ( range( 0, 29 ) as $n ) {
		$bits[] = 'use Alpha' . chr( 97 + $n % 26 ) . $n . ' and Beta' . chr( 97 + $n % 26 ) . $n;
	}
	$many[] = '<p>' . implode( ' ', $bits ) . ' here today.</p>';
}
check( 'list is capped at 20', 20 === count( GlossarySuggest::find( $many, array() ) ) );

echo "\n$pass passed, $fail failed\n";
exit( $fail ? 1 : 0 );
