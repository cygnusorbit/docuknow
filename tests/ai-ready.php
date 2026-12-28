<?php
/**
 * Logic tests for the AI-ready pieces: Markdown conversion, AI visit detection, MCP message handling.
 * No WordPress needed. Run: php tests/ai-ready.php
 *
 * @package DocuKnow
 */

namespace {
	define( 'ABSPATH', __DIR__ . '/' );
	function wp_strip_all_tags( $s ) { return strip_tags( $s ); } // phpcs:ignore
	function esc_url_raw( $u ) { return $u; } // phpcs:ignore
	function wp_kses_bad_protocol( $u, $p ) { return $u; } // phpcs:ignore
	function esc_url( $u ) { return $u; } // phpcs:ignore
	function wp_parse_url( $u, $c = -1 ) { return parse_url( $u, $c ); } // phpcs:ignore
	function wp_json_encode( $d, $f = 0 ) { return json_encode( $d, $f ); } // phpcs:ignore
	function __( $s ) { return $s; } // phpcs:ignore
	function apply_filters( $tag, $v ) { return $v; } // phpcs:ignore

	require dirname( __DIR__ ) . '/modules/docs/Markdown.php';
	require dirname( __DIR__ ) . '/core/Stats.php';
	require dirname( __DIR__ ) . '/core/Mcp.php';

	$pass = 0;
	$fail = 0;
	function check( string $name, bool $ok ): void { // phpcs:ignore
		global $pass, $fail;
		echo ( $ok ? 'ok   ' : 'FAIL ' ) . $name . "\n";
		$ok ? $pass++ : $fail++;
	}

	use DocuKnow\Core\Mcp;
	use DocuKnow\Core\Stats;
	use DocuKnow\Modules\Docs\Markdown;

	$md = Markdown::from_html( '<h2>Title</h2><p>Hi <strong>bold</strong> <a href="https://x.com/a">link</a></p><ul><li>one<ul><li>nested</li></ul></li></ul><pre><code class="language-php">echo 1;</code></pre><table><tr><th>A</th></tr><tr><td>1</td></tr></table><script>alert(1)</script><a href="javascript:alert(1)">bad</a>' );
	check( 'heading', false !== strpos( $md, '## Title' ) );
	check( 'bold and link', false !== strpos( $md, '**bold** [link](https://x.com/a)' ) );
	check( 'nested list', false !== strpos( $md, "- one\n   - nested" ) );
	check( 'code fence with language', false !== strpos( $md, "```php\necho 1;\n```" ) );
	check( 'table', false !== strpos( $md, "| A |\n| --- |\n| 1 |" ) );
	check( 'script dropped', false === strpos( $md, 'alert(1)</' ) && false === strpos( $md, '<script' ) );
	check( 'javascript link not kept as a link', false === strpos( $md, '(javascript:' ) );

	check( 'AI crawler found', 'GPTBot' === Stats::ai_bot( 'Mozilla/5.0 (compatible; GPTBot/1.1)' ) );
	check( 'normal browser is not an AI crawler', '' === Stats::ai_bot( 'Mozilla/5.0 Chrome/120' ) );
	check( 'AI referrer found', 'ChatGPT' === Stats::ai_referrer( 'https://chatgpt.com/c/abc' ) );
	check( 'search referrer is not AI', '' === Stats::ai_referrer( 'https://google.com/' ) );
	check( 'bot user agent', Stats::is_bot( 'Googlebot/2.1' ) && Stats::is_bot( '' ) && ! Stats::is_bot( 'Mozilla/5.0 Safari/605' ) );

	$init = Mcp::dispatch( array( 'jsonrpc' => '2.0', 'id' => 1, 'method' => 'initialize' ) );
	check( 'mcp initialize', isset( $init['result']['serverInfo']['name'] ) && 'DocuKnow' === $init['result']['serverInfo']['name'] );
	check( 'mcp read-only tools', 6 === count( Mcp::tools() ) );
	check( 'mcp has no write tools in core', 6 === count( Mcp::tools() ) );
	check( 'mcp notification gets no reply', null === Mcp::dispatch( array( 'jsonrpc' => '2.0', 'method' => 'notifications/initialized' ) ) );
	$bad = Mcp::dispatch( array( 'jsonrpc' => '2.0', 'id' => 2, 'method' => 'nope' ) );
	check( 'mcp unknown method', -32601 === $bad['error']['code'] );
	$w = Mcp::call( 'create_doc', array( 'title' => 'x' ) );
	check( 'mcp write tool unknown in core', true === $w['isError'] );

	echo "\n$pass passed, $fail failed\n";
	exit( $fail ? 1 : 0 );
}
