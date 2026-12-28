<?php
/**
 * Product choice and full changelog timeline (no WordPress needed). Run: php tests/product-picker.php
 *
 * @package DocuKnow
 */

// phpcs:disable
define( 'ABSPATH', __DIR__ . '/' );
define( 'DOCUKNOW_VERSION', '1.0.0' );
define( 'DOCUKNOW_API_VERSION', 1 );
define( 'DOCUKNOW_DIR', dirname( __DIR__ ) . '/' );
define( 'DOCUKNOW_URL', 'http://x/' );

$GLOBALS['terms'] = array(
	(object) array( 'term_id' => 1, 'name' => 'Alpha', 'slug' => 'alpha', 'description' => '' ),
	(object) array( 'term_id' => 2, 'name' => 'Alpha Pro', 'slug' => 'alpha-pro', 'description' => '' ),
);
$GLOBALS['posts'] = array();
for ( $i = 1; $i <= 70; $i++ ) {
	$GLOBALS['posts'][] = (object) array( 'ID' => $i, 'post_type' => 'docuknow_release', 'product' => $i <= 60 ? 'alpha' : 'alpha-pro' );
}

function add_filter() {} function add_action() {} function do_action() {}
function apply_filters( $t, $v ) { return $v; }
function get_option( $k, $d = false ) { return 'date_format' === $k ? 'M j, Y' : $d; }
function __( $s ) { return $s; } function esc_html__( $s ) { return $s; } function esc_attr__( $s ) { return $s; }
function _n( $a, $b, $n ) { return 1 === $n ? $a : $b; }
function number_format_i18n( $n ) { return (string) $n; }
function esc_html( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); }
function esc_attr( $s ) { return esc_html( $s ); } function esc_url( $s ) { return esc_html( $s ); }
function sanitize_title( $s ) { return trim( preg_replace( '/[^a-z0-9]+/', '-', strtolower( (string) $s ) ), '-' ); }
function sanitize_key( $s ) { return sanitize_title( $s ); }
function sanitize_html_class( $s ) { return preg_replace( '/[^A-Za-z0-9_\-]/', '', (string) $s ); }
function wp_unslash( $s ) { return $s; }
function wp_parse_args( $a, $b = array() ) { return array_merge( $b, (array) $a ); }
function is_admin() { return false; } function is_tax() { return false; } function is_singular() { return false; }
function did_action() { return 1; }
function taxonomy_exists() { return true; }
function get_terms() { return $GLOBALS['terms']; }
function get_term_by( $f, $v ) { foreach ( $GLOBALS['terms'] as $t ) { if ( $t->slug === $v || $t->term_id === $v ) { return $t; } } return false; }
function get_term_meta() { return ''; }
function get_post_meta( $id, $k ) { return 'docuknow_version' === $k ? '1.0.' . $id : ( 'docuknow_changes_text' === $k ? "new: thing $id" : '2026-12-01' ); }
function get_the_title( $p ) { return '1.0.' . $p->ID; }
function get_post_time() { return '2026-12-01'; }
function mysql2date( $f, $d ) { return date( $f, strtotime( $d ) ); }
function get_the_modified_date() { return 'Dec 1, 2026'; }
function add_query_arg( $k, $v ) { return "/changelog/?$k=$v"; }
function remove_query_arg() { return '/changelog/'; }
function wp_enqueue_style() {} function wp_enqueue_script() {} function wp_register_style() {} function wp_register_script() {}
function wp_add_inline_style() {} function wp_style_is() { return false; } function wp_script_is() { return false; }
function get_transient() { return false; } function set_transient() {}
function filemtime_stub() {}
function match_posts( $slug, $id, $limit ) {
	$out = array_values( array_filter( $GLOBALS['posts'], static function ( $p ) use ( $slug, $id ) {
		if ( $slug ) { return $p->product === $slug; }
		if ( $id ) { return $p->product === ( 1 === $id ? 'alpha' : 'alpha-pro' ); }
		return true;
	} ) );
	return $limit > 0 ? array_slice( $out, 0, $limit ) : $out;
}
function get_posts( $a ) {
	$c = $a['tax_query'][0] ?? array();
	$slug = ( $c['field'] ?? '' ) === 'slug' ? $c['terms'][0] : '';
	$id   = ( $c['field'] ?? '' ) === 'term_id' ? $c['terms'][0] : 0;
	return match_posts( $slug, $id, $a['posts_per_page'] ?? 5 );
}
class WP_Query {
	public $found_posts = 0; public $posts = array();
	public function __construct( $a ) {
		if ( 'docuknow_release' !== $a['post_type'] ) { return; }
		$all = match_posts( '', $a['tax_query'][0]['terms'][0] ?? 0, 0 );
		$this->found_posts = count( $all ); $this->posts = $all ? array( $all[0]->ID ) : array();
	}
}

require DOCUKNOW_DIR . 'core/Autoloader.php';
\DocuKnow\Core\Autoloader::register( DOCUKNOW_DIR );

use DocuKnow\Core\ProductPicker;
use DocuKnow\Modules\Changelog\Module;

$pass = 0; $fail = 0;
function check( $name, $ok ) { global $pass, $fail; $ok ? ++$pass : ++$fail; echo ( $ok ? 'ok   ' : 'FAIL ' ) . $name . "\n"; }
$view = static function () { return ProductPicker::gate( 'changelog', static function ( $slug ) { return Module::component( array(), array( 'args' => array( 'product' => $slug ) ) ); } ); };

$html = (string) $view();
check( 'two products: choice first', false !== strpos( $html, 'Choose a product' ) && false !== strpos( $html, 'docuknow_product=alpha-pro' ) );
check( 'no releases before choosing', false === strpos( $html, 'dk-timeline' ) );
$_GET['docuknow_product'] = 'alpha';
$html = (string) $view();
check( 'chosen product: every release on one page (60, over the old 50 cap)', 60 === substr_count( $html, '<article ' ) );
check( 'only that product', false === strpos( $html, '1.0.61<' ) );
check( 'versions are not links to single pages', false === strpos( $html, '<a href' ) );
check( 'link back to all products', false !== strpos( $html, 'All products' ) );
check( 'limit still shortens', 3 === substr_count( Module::component( array(), array( 'args' => array( 'limit' => 3, 'product' => 'alpha' ) ) ), '<article ' ) );
$_GET['docuknow_product'] = 'nope';
check( 'unknown product shows the choice', false !== strpos( (string) $view(), 'Choose a product' ) );
array_pop( $GLOBALS['terms'] );
check( 'one product: no choice', null === $view() );
file_put_contents( '/tmp/v15/timeline.html', ( $_GET['docuknow_product'] = 'alpha' ) ? Module::component( array(), array( 'args' => array( 'limit' => 3, 'product' => 'alpha' ) ) ) : '' );
echo "$pass passed, $fail failed\n";
exit( $fail ? 1 : 0 );
