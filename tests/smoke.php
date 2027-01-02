<?php
/**
 * Smoke tests for the pure parts of DocuKnow (no WordPress needed): tokens, contrast, layout schema,
 * packs, hierarchy, renderer, module compatibility. Run: php tests/smoke.php
 *
 * @package DocuKnow
 */

// WordPress stand-ins, only what the tested classes call.
define( 'ABSPATH', __DIR__ . '/' );
define( 'DOCUKNOW_VERSION', '1.0.0' );
define( 'DOCUKNOW_API_VERSION', 1 );
define( 'DOCUKNOW_DIR', dirname( __DIR__ ) . '/' );
define( 'HOUR_IN_SECONDS', 3600 );

$GLOBALS['docuknow_transients'] = array();

$GLOBALS['docuknow_filters'] = array();
$GLOBALS['docuknow_options'] = array();
function add_filter( $tag, $cb, $prio = 10, $args = 1 ) { $GLOBALS['docuknow_filters'][ $tag ][] = $cb; } // phpcs:ignore
function add_action( $tag, $cb, $prio = 10, $args = 1 ) { add_filter( $tag, $cb ); } // phpcs:ignore
function remove_all_filters( $tag ) { unset( $GLOBALS['docuknow_filters'][ $tag ] ); } // phpcs:ignore
function apply_filters( $tag, $value, ...$rest ) { // phpcs:ignore
	foreach ( $GLOBALS['docuknow_filters'][ $tag ] ?? array() as $cb ) {
		$value = call_user_func( $cb, $value, ...$rest );
	}
	return $value;
}
function do_action( $tag ) {} // phpcs:ignore
function get_option( $k, $d = false ) { return $GLOBALS['docuknow_options'][ $k ] ?? $d; } // phpcs:ignore
function add_settings_error() { $GLOBALS['docuknow_settings_errors'] = ( $GLOBALS['docuknow_settings_errors'] ?? 0 ) + 1; } // phpcs:ignore
function esc_html__( $s ) { return $s; } // phpcs:ignore
function esc_attr( $v ) { return htmlspecialchars( (string) $v, ENT_QUOTES ); } // phpcs:ignore
function esc_html( $v ) { return htmlspecialchars( (string) $v, ENT_QUOTES ); } // phpcs:ignore
function __( $s ) { return $s; } // phpcs:ignore
function sanitize_key( $s ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $s ) ); } // phpcs:ignore
function get_transient( $k ) { return $GLOBALS['docuknow_transients'][ $k ] ?? false; } // phpcs:ignore
function sanitize_title( $s ) { return trim( preg_replace( '/[^a-z0-9]+/', '-', strtolower( (string) $s ) ), '-' ); } // phpcs:ignore
function sanitize_html_class( $s ) { return preg_replace( '/[^A-Za-z0-9_\-]/', '', (string) $s ); } // phpcs:ignore
function wp_strip_all_tags( $s ) { return trim( strip_tags( (string) $s ) ); } // phpcs:ignore
function set_transient( $k, $v ) { $GLOBALS['docuknow_transients'][ $k ] = $v; } // phpcs:ignore

// Style functions, collected for the scoped-colour test.
if ( ! function_exists( 'wp_style_is' ) ) {
	function wp_style_is( $h, $s = 'enqueued' ) { return ! empty( $GLOBALS['dk_style_reg'] ); }
	function wp_register_style( $h, $src, $deps = array(), $ver = false ) { $GLOBALS['dk_style_reg'] = true; return true; }
	function wp_enqueue_style( $h ) {}
	function wp_add_inline_style( $h, $css ) { $GLOBALS['dk_inline_css'] = ( $GLOBALS['dk_inline_css'] ?? '' ) . $css; return true; }
}
require DOCUKNOW_DIR . 'core/Autoloader.php';
\DocuKnow\Core\Autoloader::register( DOCUKNOW_DIR );

use DocuKnow\Core\Contrast;
use DocuKnow\Core\Layout\Choices;
use DocuKnow\Core\Layout\Components;
use DocuKnow\Core\Layout\Renderer;
use DocuKnow\Core\Layout\Tree;
use DocuKnow\Core\Modules;
use DocuKnow\Core\Packs;
use DocuKnow\Core\Settings;
use DocuKnow\Core\Theme;
use DocuKnow\Core\Tokens;
use DocuKnow\Modules\Docs\Hierarchy;
use DocuKnow\Modules\Changelog\Parser;
use DocuKnow\Modules\Docs\Glossary;
use DocuKnow\Modules\Docs\Review;
use DocuKnow\Modules\Docs\Transfer;
use DocuKnow\Modules\Pricing\Plans;
use DocuKnow\Modules\Docs\Single;

$passed = 0;
$failed = 0;

function check( string $name, bool $ok, string $detail = '' ): void {
	global $passed, $failed;
	if ( $ok ) {
		++$passed;
		return;
	}
	++$failed;
	echo "FAIL: $name" . ( $detail ? " ($detail)" : '' ) . "\n";
}

/* ---- Tokens ---- */
check( 'hex color ok', '#00b884' === Tokens::sanitize_color( ' #00B884 ' ) );
check( 'rgb color ok', 'rgb(1, 2, 3)' === Tokens::sanitize_color( 'RGB(1, 2, 3)' ) );
check( 'hsl color ok', '' !== Tokens::sanitize_color( 'hsl(330 85% 54%)' ) );
check( 'rgba color ok', '' !== Tokens::sanitize_color( 'rgba(235,36,122,.3)' ) );
check( 'rgb over 255 rejected', '' === Tokens::sanitize_color( 'rgb(300,0,0)' ) );
check( 'css injection rejected', '' === Tokens::sanitize_color( 'red;}body{display:none' ) );
check( 'url() rejected', '' === Tokens::sanitize_color( 'url(javascript:alert(1))' ) );
check( 'named color rejected', '' === Tokens::sanitize_color( 'red' ) );

$user = Tokens::sanitize_set(
	array(
		'shared'  => array(
			'font'      => 'inter',
			'fs-body'   => '99px',
			'radius'    => '10px',
		),
		'light'   => array(
			'color-primary' => '#112233',
			'color-link'    => 'nope',
			'bogus'         => '#fff',
		),
		'modules' => array(
			'docs'  => array( 'light' => array( 'color-primary' => '#445566' ) ),
			'evil'  => array( 'light' => array( 'color-primary' => '#000000' ) ),
		),
	),
	true
);
check( 'user set keeps valid color', '#112233' === ( $user['set']['light']['color-primary'] ?? '' ) );
check( 'user set drops invalid color', ! isset( $user['set']['light']['color-link'] ) && $user['errors'] );
check( 'user set drops non-editable shared token', ! isset( $user['set']['shared']['fs-body'] ) );
check( 'user set keeps editable shared token', '10px' === ( $user['set']['shared']['radius'] ?? '' ) );
check( 'user set keeps known module', '#445566' === ( $user['set']['modules']['docs']['light']['color-primary'] ?? '' ) );
check( 'user set drops unknown module', ! isset( $user['set']['modules']['evil'] ) );

$pack_mode = Tokens::sanitize_set( array( 'light' => array( 'bogus' => '#fff' ) ), false );
check( 'pack mode reports unknown token', (bool) $pack_mode['errors'] );

$css = Tokens::css( array( Tokens::defaults() ) );
check( 'css has base rule', 0 === strpos( $css, '.dk{' ) );
check( 'css has primary', false !== strpos( $css, '--dk-color-primary:#7f3f98;' ) );
check( 'css has dark rule', false !== strpos( $css, '.dk[data-dk-scheme="dark"]{' ) );
check( 'css has auto dark media (pinned roots only, P199)', false !== strpos( $css, '@media (prefers-color-scheme:dark){.dk[data-dk-scheme="auto"][data-dk-scheme-fixed]{' ) );
check( 'css maps font to font-family', false !== strpos( $css, '--dk-font-family:inherit;' ) );
check( 'compact control height is 38px', false !== strpos( $css, '--dk-control-h:38px;' ) );
check( 'css has no stray braces in values', 1 === preg_match( '/^[^<>]*$/', $css ) );

$comfortable = Tokens::css( array( Tokens::defaults(), Tokens::density_set( 'comfortable' ) ) );
check( 'comfortable control height is 44px', false !== strpos( $comfortable, '--dk-control-h:44px;' ) );

$module_layers = array(
	Tokens::defaults(),
	array(
		'shared'  => array(),
		'light'   => array(),
		'dark'    => array(),
		'modules' => array( 'docs' => array( 'light' => array( 'color-primary' => '#112233' ) ) ),
	),
);
$module_css = Tokens::css( $module_layers );
check( 'module light rule emitted', false !== strpos( $module_css, '.dk[data-dk-module="docs"]{--dk-color-primary:#112233;}' ) );
check(
	'module dark rule resets light override (no leak into dark)',
	false !== strpos( $module_css, '.dk[data-dk-scheme="dark"][data-dk-module="docs"]{--dk-color-primary:#9b57b4;}' )
);
check(
	'module dark rule comes after module light rule',
	strpos( $module_css, '[data-dk-module="docs"]{--dk-color-primary:#112233' ) < strpos( $module_css, '[data-dk-scheme="dark"][data-dk-module="docs"]' )
);

/* ---- Contrast ---- */
check( 'white on black is 21:1', abs( Contrast::ratio( '#ffffff', '#000000' ) - 21.0 ) < 0.01 );
$primary_ratio = Contrast::ratio( '#ffffff', '#00b884' );
check( 'white on #00B884 is about 2.6:1 (flagged by the audit)', $primary_ratio > 2.3 && $primary_ratio < 3.0, (string) $primary_ratio );
check( 'white on #7f3f98 passes 4.5 (AA primary)', Contrast::ratio( '#ffffff', '#7f3f98' ) >= 4.5 );
check( 'link #027A48 on white passes 4.5', Contrast::ratio( '#027a48', '#ffffff' ) >= 4.5 );
check( '#00B884 on dark background passes 4.5', Contrast::ratio( '#00b884', '#09090b' ) >= 4.5 );
$audit = Contrast::audit( Tokens::resolve( array( Tokens::defaults() ), 'light' ), 'light' );
$failing = array_filter( $audit, static function ( $row ) { return ! $row['pass']; } ); // phpcs:ignore
check( 'default light palette passes the contrast audit', 0 === count( $failing ) );
$suggest = Contrast::suggest( '#00b884', '#ffffff', 4.5 );
check( 'suggestion passes 4.5', Contrast::ratio( $suggest, '#ffffff' ) >= 4.5, $suggest );
check( 'suggestion is close to the original (stays green)', hexdec( substr( $suggest, 3, 2 ) ) > 100, $suggest );
check( 'hsl parses', null !== Contrast::parse( 'hsl(330, 85%, 54%)' ) );

/* ---- Layout tree ---- */
$ok = Tree::validate( json_decode( file_get_contents( DOCUKNOW_DIR . 'templates/free/default/layouts/docs.json' ), true ) );
check( 'default docs layout valid', $ok['ok'], implode( '; ', $ok['errors'] ) );
foreach ( array( 'docs', 'kb', 'changelog', 'pricing' ) as $m ) {
	$fb = Tree::validate( Tree::fallback( $m ) );
	check( "fallback $m valid", $fb['ok'], implode( '; ', $fb['errors'] ) );
}

$page = static function ( array $region_children, array $region_extra = array() ): array {
	return array(
		'id'       => 'page',
		'type'     => 'page',
		'children' => array(
			array_merge(
				array(
					'id'       => 'main',
					'type'     => 'region',
					'region'   => 'main',
					'children' => $region_children,
				),
				$region_extra
			),
		),
	);
};
$comp = static function ( string $id, array $extra = array() ): array {
	return array_merge( array( 'id' => $id, 'type' => 'component', 'component' => 'docs.search' ), $extra ); // phpcs:ignore
};

check( 'duplicate id rejected', ! Tree::validate( $page( array( $comp( 'a' ), $comp( 'a' ) ) ) )['ok'] );
check( 'unknown key rejected', ! Tree::validate( $page( array( $comp( 'a', array( 'onclick' => 'x' ) ) ) ) )['ok'] );
check( 'bad id rejected', ! Tree::validate( $page( array( $comp( 'A B' ) ) ) )['ok'] );
check( 'root must be page', ! Tree::validate( $comp( 'a' ) )['ok'] );
check( 'component inside page rejected', ! Tree::validate( array( 'id' => 'page', 'type' => 'page', 'children' => array( $comp( 'a' ) ) ) )['ok'] ); // phpcs:ignore
check( 'column span 13 rejected', ! Tree::validate( $page( array( array( 'id' => 'r', 'type' => 'row', 'children' => array( array( 'id' => 'c', 'type' => 'column', 'span' => 13 ) ) ) ) ) )['ok'] ); // phpcs:ignore
check( 'free child without frame rejected', ! Tree::validate( $page( array( $comp( 'a' ) ), array( 'mode' => 'free' ) ) )['ok'] );
check( 'frame outside free container rejected', ! Tree::validate( $page( array( $comp( 'a', array( 'frame' => array( 'x' => 0, 'y' => 0, 'w' => 1, 'h' => 1, 'z' => 0 ) ) ) ) ) )['ok'] ); // phpcs:ignore
check(
	'free child with frame accepted',
	Tree::validate( $page( array( $comp( 'a', array( 'frame' => array( 'x' => 10, 'y' => 20, 'w' => 300, 'h' => 80, 'z' => 1 ) ) ) ), array( 'mode' => 'free' ) ) )['ok'] // phpcs:ignore
);
check(
	'frame with string values rejected',
	! Tree::validate( $page( array( $comp( 'a', array( 'frame' => array( 'x' => '10px', 'y' => 20, 'w' => 300, 'h' => 80, 'z' => 1 ) ) ) ), array( 'mode' => 'free' ) ) )['ok'] // phpcs:ignore
);
check( 'script in props rejected (non-scalar)', ! Tree::validate( $page( array( $comp( 'a', array( 'props' => array( 'x' => array( 1 ) ) ) ) ) ) )['ok'] ); // phpcs:ignore
check( 'unknown component rejected when registry given', ! Tree::validate( $page( array( $comp( 'a' ) ) ), array( 'docs.list' ) )['ok'] );

$deep = $comp( 'leaf' );
for ( $i = 0; $i < 12; $i++ ) {
	$deep = array( 'id' => 'c' . $i, 'type' => 'column', 'children' => array( array( 'id' => 'r' . $i, 'type' => 'row', 'children' => array( $deep ) ) ) ); // phpcs:ignore
}
check( 'too-deep tree rejected', ! Tree::validate( $page( array( array( 'id' => 'r', 'type' => 'row', 'children' => array( $deep ) ) ) ) )['ok'] ); // phpcs:ignore

/* ---- Packs ---- */
$loaded = Packs::load_dir( DOCUKNOW_DIR . 'templates/free/default' );
check( 'default pack loads', $loaded['ok'], implode( '; ', $loaded['errors'] ) );
$pro_packs = '';
foreach ( array( DOCUKNOW_DIR . 'pro/templates/pro', dirname( DOCUKNOW_DIR ) . '/docuknow-pro/templates/pro' ) as $dir ) {
	if ( is_dir( $dir . '/mono' ) ) {
		$pro_packs = $dir;
		break;
	}
}
check( 'mono is a Pro series now, not in the free plugin', ! is_dir( DOCUKNOW_DIR . 'templates/free/mono' ) );
check( 'default pack is the Grape series', 'Grape' === $loaded['pack']['name'] && 'classic' === $loaded['pack']['series']['layouts']['docs'] && 'with-recent' === $loaded['pack']['series']['variants']['docs']['recent'] );
if ( '' !== $pro_packs ) {
	$loaded = Packs::load_dir( $pro_packs . '/mono' );
	check( 'mono pack loads', $loaded['ok'], implode( '; ', $loaded['errors'] ) );
	check( 'mono pack is pro', 'pro' === $loaded['pack']['tier'] );
	check( 'mono pack changes primary', '#18181b' === ( $loaded['pack']['tokens']['light']['color-primary'] ?? '' ) );
	check( 'mono pack has docs layout with two columns', 2 === count( $loaded['pack']['layouts']['docs']['children'][1]['children'][0]['children'] ) );
	foreach ( array( 'hero', 'mono', 'ocean', 'slate' ) as $sid ) {
		$one = Packs::load_dir( $pro_packs . '/' . $sid );
		check( $sid . ' series loads with a layout per module', $one['ok'] && 4 === count( (array) ( $one['pack']['series']['layouts'] ?? array() ) ), implode( '; ', $one['errors'] ) );
	}
}
foreach ( array( DOCUKNOW_DIR . 'pro/templates/pro/ocean', dirname( DOCUKNOW_DIR ) . '/docuknow-pro/templates/pro/ocean' ) as $ocean ) {
	if ( is_dir( $ocean ) ) {
		$loaded = Packs::load_dir( $ocean );
		check( 'ocean pro pack loads', $loaded['ok'], implode( '; ', $loaded['errors'] ) );
		break;
	}
}

$tmp = sys_get_temp_dir() . '/dk-pack-' . getmypid();
mkdir( $tmp . '/layouts', 0777, true );
file_put_contents( $tmp . '/manifest.json', '{"id":"bad","name":"Bad","version":"1.0.0","api":1}' );
file_put_contents( $tmp . '/tokens.json', '{"light":{"color-primary":"javascript:1"}}' );
file_put_contents( $tmp . '/evil.php', '<?php echo 1;' );
file_put_contents( $tmp . '/layouts/docs.json', '{"id":"x","type":"component"}' );
$bad = Packs::load_dir( $tmp );
check( 'pack with php file rejected', ! $bad['ok'] && (bool) preg_grep( '/evil\.php/', $bad['errors'] ) );
check( 'pack with bad color rejected', (bool) preg_grep( '/invalid color/', $bad['errors'] ) );
check( 'pack with bad layout rejected', (bool) preg_grep( '/layouts\/docs\.json/', $bad['errors'] ) );
foreach ( array( '/layouts/docs.json', '/evil.php', '/tokens.json', '/manifest.json' ) as $f ) {
	unlink( $tmp . $f );
}
rmdir( $tmp . '/layouts' );
rmdir( $tmp );
check( 'missing manifest rejected', ! Packs::load_dir( sys_get_temp_dir() . '/does-not-exist-dk' )['ok'] );

Packs::reset();
check( 'register_tree loads the free pack', 1 === Packs::register_tree( DOCUKNOW_DIR . 'templates/free', 'core' ) );
check( 'layout_for falls back for modules without a layout', 'page' === Packs::layout_for( 'pricing' )['id'] );
check( 'layout_for returns pack layout for docs', 'cats' === Packs::layout_for( 'docs' )['children'][1]['children'][0]['children'][0]['children'][0]['id'] );

/* ---- Hierarchy ---- */
$terms = array(
	array( 'id' => 1, 'parent' => 0, 'name' => 'Parent', 'url' => '' ), // phpcs:ignore
	array( 'id' => 2, 'parent' => 1, 'name' => 'Child', 'url' => '' ), // phpcs:ignore
	array( 'id' => 3, 'parent' => 99, 'name' => 'Orphan', 'url' => '' ), // phpcs:ignore
	array( 'id' => 4, 'parent' => 0, 'name' => 'Empty', 'url' => '' ), // phpcs:ignore
	array( 'id' => 5, 'parent' => 6, 'name' => 'CycleA', 'url' => '' ), // phpcs:ignore
	array( 'id' => 6, 'parent' => 5, 'name' => 'CycleB', 'url' => '' ), // phpcs:ignore
);
$doc  = static function ( int $id ): array { return array( 'id' => $id, 'title' => 'Doc ' . $id, 'url' => '#' ); }; // phpcs:ignore
$tree = Hierarchy::build( $terms, array( 1 => array( $doc( 10 ), $doc( 11 ) ), 2 => array( $doc( 11 ), $doc( 12 ) ), 3 => array( $doc( 13 ) ) ) );
$by   = array();
foreach ( $tree as $node ) {
	$by[ $node['name'] ] = $node;
}
check( 'parent lists only its own docs', 2 === count( $by['Parent']['docs'] ) && array( 10, 11 ) === array_column( $by['Parent']['docs'], 'id' ) );
check( 'child nested under parent', 'Child' === ( $by['Parent']['children'][0]['name'] ?? '' ) );
check( 'child lists its own docs', array( 11, 12 ) === array_column( $by['Parent']['children'][0]['docs'], 'id' ) );
check( 'parent total counts doc in both categories once', 3 === $by['Parent']['total'], (string) $by['Parent']['total'] );
check( 'orphan shown as a root', isset( $by['Orphan'] ) && 1 === $by['Orphan']['total'] );
check( 'empty category pruned', ! isset( $by['Empty'] ) );
check( 'cycle does not hang or crash', true );
$unpruned = Hierarchy::build( $terms, array(), false );
check( 'unpruned keeps empty categories', count( $unpruned ) >= 3 );

/* ---- Renderer ---- */
Components::register(
	'docs.search',
	static function ( array $props, array $ctx ): string { return '<form>' . esc_html( $ctx['module'] ?? '' ) . '</form>'; } // phpcs:ignore
);
$free = $page(
	array(
		$comp( 'b', array( 'frame' => array( 'x' => 10, 'y' => 200, 'w' => 300, 'h' => 80, 'z' => 5 ) ) ), // phpcs:ignore
		$comp(
			'a',
			array(
				'frame'  => array( 'x' => 0, 'y' => 0, 'w' => 400, 'h' => 100, 'z' => 1 ), // phpcs:ignore
				'device' => array( 'mobile' => array( 'frame' => array( 'x' => 0, 'y' => 0, 'w' => 320, 'h' => 100, 'z' => 1 ) ) ), // phpcs:ignore
				'hide'   => array( 'tablet' => true ),
			)
		),
	),
	array( 'mode' => 'free' )
);
check( 'free tree valid', Tree::validate( $free )['ok'], implode( '; ', Tree::validate( $free )['errors'] ) );
$rules = array();
$html  = Renderer::render( $free, array( 'module' => 'docs' ), $rules );
check( 'free canvas class present', false !== strpos( $html, 'dk-free' ) );
check( 'reading order follows z (a before b)', strpos( $html, 'dk-f-a' ) < strpos( $html, 'dk-f-b' ) );
check( 'hide class present', false !== strpos( $html, 'dk-hide-tablet' ) );
check( 'no inline style attributes', false === strpos( $html, 'style=' ) );
check( 'frame rule has mobile override', false !== strpos( implode( '', $rules ), '.dk-f-a{--x:0;--y:0;--w:400;--h:100;--z:1;--x-m:0;--y-m:0;--w-m:320;--h-m:100;--z-m:1;}' ) );
check( 'canvas height is lowest bottom edge (280)', false !== strpos( implode( '', $rules ), '.dk-n-main{--dk-free-h:280}' ) );
check( 'canvas with a mobile frame does not stack', false === strpos( $html, 'dk-free--stack' ) );

$free_no_mobile = $page( array( $comp( 'c', array( 'frame' => array( 'x' => 0, 'y' => 0, 'w' => 10, 'h' => 10, 'z' => 0 ) ) ) ), array( 'mode' => 'free' ) ); // phpcs:ignore
check( 'canvas without mobile frames stacks on phones', false !== strpos( Renderer::render( $free_no_mobile, array( 'module' => 'docs' ) ), 'dk-free--stack' ) );

$grid  = Packs::layout_for( 'docs' );
$rules = array();
$html  = Renderer::render( json_decode( file_get_contents( ( '' !== $pro_packs ? $pro_packs . '/mono' : DOCUKNOW_DIR . 'templates/free/default' ) . '/layouts/docs.json' ), true ), array( 'module' => 'docs' ), $rules );
check( 'grid columns emit span rules', false !== strpos( implode( '', $rules ), '.dk-n-col-main{--dk-span-d:8;--dk-span-t:12;--dk-span-m:12;}' ) );
check( 'header region uses header tag', false !== strpos( $html, '<header class="dk-region dk-region--header' ) );
check( 'unknown component renders nothing', '' === Components::render( 'nope.nothing', array(), array() ) );
$evil = $page( array( $comp( 'a' ) ) );
$evil['children'][0]['children'][0]['id'] = '"><script>';
check( 'renderer refuses unsafe ids', false === strpos( Renderer::render( $evil, array( 'module' => 'docs' ) ), '<script>' ) );
check( 'allowed_html lists form and input', isset( Renderer::allowed_html()['form'], Renderer::allowed_html()['input'] ) );

/* ---- Module compatibility ---- */
$good = array( 'id' => 'demo', 'name' => 'Demo', 'api' => 1, 'min_core' => '0.1.0', 'init' => 'strlen' ); // phpcs:ignore
check( 'compatible module accepted', null === Modules::check( $good ) );
check( 'newer api refused', null !== Modules::check( array_merge( $good, array( 'api' => 2 ) ) ) );
check( 'newer min_core refused', null !== Modules::check( array_merge( $good, array( 'min_core' => '9.0.0' ) ) ) );
check( 'bad id refused', null !== Modules::check( array_merge( $good, array( 'id' => 'Bad Id' ) ) ) );
check( 'missing init refused', null !== Modules::check( array_merge( $good, array( 'init' => 'no_such_function_xyz' ) ) ) );
check( 'register ok', Modules::register( $good ) );
check( 'duplicate id refused', ! Modules::register( $good ) );
check( 'refusal recorded for admin notice', ! empty( $GLOBALS['docuknow_transients']['docuknow_incompat'] ) );
check( 'incompatible module does not stop others', Modules::register( array_merge( $good, array( 'id' => 'other' ) ) ) && Modules::has( 'other' ) );


/* ---- Theme layer wired through filters: Settings -> Theme -> Tokens ---- */
Packs::reset();
Packs::register_tree( DOCUKNOW_DIR . 'templates/free', 'core' );
if ( '' !== $pro_packs ) {
	Packs::register_tree( $pro_packs, 'pro' );
}
Theme::init();

$css = Theme::css();
check( 'theme default css has purple primary', false !== strpos( $css, '--dk-color-primary:#7f3f98;' ) );
check( 'theme default is compact', false !== strpos( $css, '--dk-control-h:38px;' ) );
check( 'theme default scheme is light', 'light' === apply_filters( 'docuknow_scheme', 'auto' ) );

add_filter( 'docuknow_is_pro', static function () { return true; } ); // phpcs:ignore
$GLOBALS['docuknow_options']['docuknow_settings'] = array( 'pack' => 'mono' );
check( 'active pack comes from settings', 'mono' === Packs::active()['id'] );
check( 'mono pack colors reach the css', false !== strpos( Theme::css(), '--dk-color-primary:#18181b;' ) );
check( 'mono radius token reaches the css', false !== strpos( Theme::css(), '--dk-radius-lg:8px;' ) );

$GLOBALS['docuknow_options']['docuknow_settings'] = array(
	'pack'    => 'mono',
	'density' => 'comfortable',
	'scheme'  => 'dark',
	'tokens'  => array( 'light' => array( 'color-primary' => '#112233' ) ),
);
$css = Theme::css();
check( 'your color beats the pack color', false !== strpos( $css, '--dk-color-primary:#112233;' ) && false === strpos( $css, '--dk-color-primary:#18181b;' ) );
check( 'density setting reaches the css', false !== strpos( $css, '--dk-control-h:44px;' ) );
check( 'frontend is light only, whatever the old scheme setting says', 'light' === apply_filters( 'docuknow_scheme', 'auto' ) );
check( 'dark colors of the pack still apply when only light is overridden', false !== strpos( $css, '--dk-color-primary:#fafafa;' ) );
remove_all_filters( 'docuknow_is_pro' );
$GLOBALS['docuknow_options']['docuknow_settings'] = array( 'pack' => 'mono' );
check( 'a registered series is usable', 'mono' === \DocuKnow\Core\Series::for_module( 'docs' ) );

$GLOBALS['docuknow_options']['docuknow_settings'] = array( 'pack' => 'default', 'module_theme' => array( 'docs' => 'mono' ), 'module_layout' => array( 'docs' => 'mono' ) );
check( 'per-module theme works without Pro', false !== strpos( Theme::css(), 'data-dk-module="docs"' ) );
check( 'per-module layout works without Pro (mono has two columns)', 2 === count( Packs::layout_for( 'docs' )['children'][1]['children'][0]['children'] ) );

add_filter( 'docuknow_is_pro', static function () { return true; } ); // phpcs:ignore
$css = Theme::css();
check( 'per-module theme applies with Pro', false !== strpos( $css, '.dk[data-dk-module="docs"]{' ) && false !== strpos( $css, '--dk-color-primary:#18181b;' ) );
check( 'per-module layout applies with Pro (mono has two columns)', 2 === count( Packs::layout_for( 'docs' )['children'][1]['children'][0]['children'] ) );
remove_all_filters( 'docuknow_is_pro' );

/* ---- Settings::sanitize ---- */
$GLOBALS['docuknow_options']['docuknow_settings'] = array();
$clean = Settings::sanitize(
	array(
		'pack'        => 'does-not-exist',
		'density'     => 'huge',
		'scheme'      => 'neon',
		'icon_source' => 'kit',
		'delete_data' => '1',
		'evil'        => 'x',
		'tokens'      => array( 'light' => array( 'color-primary' => 'red;}', 'color-link' => '#abcdef' ) ),
	)
);
check( 'unknown pack falls back to default', 'default' === $clean['pack'] );
check( 'bad density falls back to compact', 'compact' === $clean['density'] );
check( 'bad scheme falls back to light', 'light' === $clean['scheme'] );
check( 'Font Awesome Kit is free', 'kit' === $clean['icon_source'] );
check( 'delete_data switch saved as 1', 1 === $clean['delete_data'] );
check( 'unknown settings keys dropped', ! isset( $clean['evil'] ) );
check( 'invalid color dropped, valid kept', ! isset( $clean['tokens']['light']['color-primary'] ) && '#abcdef' === $clean['tokens']['light']['color-link'] );
check( 'dropped color is reported to the owner', ( $GLOBALS['docuknow_settings_errors'] ?? 0 ) >= 1 );
$off = Settings::sanitize( array() );
check( 'switch off when not submitted', 0 === $off['delete_data'] );
$pro_clean = ( static function () {
	add_filter( 'docuknow_is_pro', static function () { return true; } ); // phpcs:ignore
	$r = Settings::sanitize( array( 'icon_source' => 'kit', 'module_theme' => array( 'docs' => 'mono', 'bogus' => 'mono', 'pricing' => 'nope' ) ) );
	remove_all_filters( 'docuknow_is_pro' );
	return $r;
} )();
check( 'Kit allowed with Pro', 'kit' === $pro_clean['icon_source'] );
check( 'module theme keeps valid module and pack only', array( 'docs' => 'mono' ) === $pro_clean['module_theme'] );

// Docs v0.2.
$h = Single::add_heading_ids( '<h2>Install</h2><p>x</p><h3>Install</h3><h2 id="keep">Keep</h2><h2></h2>' );
check( 'headings get ids', false !== strpos( $h['html'], '<h2 id="install">' ) );
check( 'duplicate heading gets a unique id', false !== strpos( $h['html'], 'id="install-2"' ) );
check( 'existing id is kept', false !== strpos( $h['html'], 'id="keep"' ) && 3 === count( $h['headings'] ) );
check( 'reading time is at least one minute', 1 === Single::minutes( 0 ) && 1 === Single::minutes( 200 ) && 2 === Single::minutes( 201 ) );
check( 'word count', 3 === Single::word_count( '<p>one two</p> three' ) );
check( 'review date validation', Review::valid_date( '2026-02-28' ) && ! Review::valid_date( '2026-02-30' ) && ! Review::valid_date( 'x' ) );
check( 'stale only when date is past', Review::is_stale( '2026-01-01', '2026-06-01' ) && ! Review::is_stale( '2026-06-01', '2026-06-01' ) && ! Review::is_stale( '', '2026-06-01' ) );

$g = Glossary::apply( '<p>The API key and API are used. API again.</p><h2>API</h2><a href="#">API</a><code>API</code>', array( 'API' => 'Interface', 'API key' => 'A secret' ) );
check( 'glossary wraps the longest term first', false !== strpos( $g, 'data-dk-def="A secret">API key</span>' ) );
check( 'glossary wraps each term once', 1 === substr_count( $g, 'data-dk-def="Interface"' ) );
check( 'glossary skips headings, links and code', false !== strpos( $g, '<h2>API</h2><a href="#">API</a><code>API</code>' ) );
check( 'glossary leaves text alone without terms', '<p>x</p>' === Glossary::apply( '<p>x</p>', array() ) );

$pc = Parser::parse( "new: Dark mode\nFIXED : Search hang\n- Faster boot\nunknown: Thing\n\n  \nsecurity:" );
check( 'changelog parser reads typed lines', 'new' === $pc[0]['type'] && 'Dark mode' === $pc[0]['text'] && 'fixed' === $pc[1]['type'] );
check( 'changelog parser defaults to improved and drops empty', 'improved' === $pc[2]['type'] && 'Faster boot' === $pc[2]['text'] && 'improved' === $pc[3]['type'] && 4 === count( $pc ) );
check( 'version labels are validated', '1.2.0-beta' === Parser::clean_version( '1.2.0-beta' ) && '' === Parser::clean_version( '<b>1' ) && '' === Parser::clean_version( '' ) );
check( 'next version raises the last number', '1.0.3' === Parser::next_version( array( '1.0.1', '1.0.2' ) ) && '2.2' === Parser::next_version( array( '2.1', '1.9' ) ) && '1.11' === Parser::next_version( array( '1.9', '1.10' ) ) && '1.0.002' === Parser::next_version( array( '1.0.001' ) ) && '1.0.010' === Parser::next_version( array( '1.0.009' ) ) && '1.0.1000' === Parser::next_version( array( '1.0.0999' ) ) && '' === Parser::next_version( array() ) );

check( 'price validation', '9.99' === Plans::clean_price( '9,99' ) && '10' === Plans::clean_price( ' 10 ' ) && '' === Plans::clean_price( '$10' ) && '' === Plans::clean_price( '1.234' ) && '' === Plans::clean_price( '-5' ) );
check( 'currency is short and has no markup', '$' === Plans::clean_currency( '$' ) && 'EUR' === Plans::clean_currency( 'EUR' ) && false === strpos( Plans::clean_currency( '<b>x' ), '<' ) );
$pf = Plans::features( "Unlimited docs\n- Priority support\n\n-" );
check( 'features split included and excluded', 2 === count( $pf ) && $pf[0]['included'] && ! $pf[1]['included'] && 'Priority support' === $pf[1]['text'] );
check( 'yearly saving in percent', 17 === Plans::saving( '10', '100' ) && 0 === Plans::saving( '10', '120' ) && 0 === Plans::saving( '', '100' ) );

$tr = array( array( 'title' => 'A, "quoted"', 'content' => "line1\nline2", 'excerpt' => '=SUM(1)', 'status' => 'publish', 'kb' => 'K', 'categories' => 'X|Y', 'menu_order' => '3' ) );
$csv = Transfer::to_csv( $tr );
check( 'csv guards formula cells', false !== strpos( $csv, "'=SUM(1)" ) );
$back = Transfer::from_csv( $csv );
check( 'csv round trip keeps text, multiline and formula guard', $back === $tr );
$xmlback = Transfer::from_xml( Transfer::to_xml( $tr ) );
check( 'xml round trip', $xmlback === $tr );
check( 'xml with a DTD is refused', array() === Transfer::from_xml( '<!DOCTYPE x [<!ENTITY a "b">]><docuknow><doc><title>t</title></doc></docuknow>' ) );
check( 'csv without a title is skipped', array() === Transfer::from_csv( "title,content\n,body\n" ) );
$gcols = array( 'title', 'definition', 'status' );
$grows = array( array( 'title' => 'KB', 'definition' => 'A, "quoted" =text', 'status' => 'publish' ) );
check( 'custom columns round-trip through csv', Transfer::from_csv( Transfer::to_csv( $grows, $gcols ), $gcols ) === $grows );
check( 'custom columns round-trip through xml', Transfer::from_xml( Transfer::to_xml( $grows, $gcols, 'term' ), $gcols, 'term' ) === $grows );
check( 'columns outside the set are ignored', array( array( 'title' => 'KB' ) ) === Transfer::from_csv( "title,content\nKB,x\n", array( 'title' ) ) );

check( 'layout choices keep known parts once in order', array( 'docs.list', 'docs.search' ) === Choices::clean( 'docs', array( 'docs.list', 'bogus', 'docs.search', 'docs.list', 7 ) ) );
check( 'layout choices refuse parts of other modules', array() === Choices::clean( 'pricing', array( 'docs.search' ) ) );
$lt = Choices::tree( array( 'docs.list', 'docs.search' ) );
check( 'chosen layout is a valid tree', true === Tree::validate( $lt, null )['ok'] );
$clean_lo = Settings::sanitize( array( 'layout_order' => array( 'docs' => array( 'docs.list', 'x' ), 'pricing' => array( 'docs.search' ) ) ) );
check( 'settings keep only valid layout order', array( 'docs' => array( 'docs.list' ) ) === $clean_lo['layout_order'] );

use DocuKnow\Core\Icons;
use DocuKnow\Core\Templates;

$GLOBALS['docuknow_options']['docuknow_settings'] = array( 'icon_source' => 'builtin' );
check( 'every icon has built-in svg markup', ! in_array( '', array_map( array( Icons::class, 'get' ), Icons::names() ), true ) && false !== strpos( Icons::get( 'check' ), '<svg' ) );
check( 'unknown icon gives nothing', '' === Icons::get( 'nope' ) );
$GLOBALS['docuknow_options']['docuknow_settings'] = array( 'icon_source' => 'fa-free' );
check( 'font awesome free uses classes only', false !== strpos( Icons::get( 'check' ), 'fa-check' ) && false === strpos( Icons::get( 'check' ), '<svg' ) );
$GLOBALS['docuknow_options']['docuknow_settings'] = array( 'icon_source' => 'kit' );
check( 'kit works without Pro', 'kit' === Icons::source() );
$sx = Settings::sanitize( array( 'icon_source' => 'evil', 'scheme_toggle' => '1' ) );
check( 'icon source is validated and the dark switch is stored', 'builtin' === $sx['icon_source'] && 1 === $sx['scheme_toggle'] );
check( 'dark switch defaults off', 0 === Settings::sanitize( array() )['scheme_toggle'] );
$tp = Templates::definitions();
check( 'templates use WordPress hierarchy names', isset( $tp['single-docuknow_doc'], $tp['archive-docuknow_doc'], $tp['single-docuknow_release'], $tp['archive-docuknow_release'] ) );
check( 'templates wrap header and footer', false !== strpos( Templates::wrap( 'x' ), '"slug":"header"' ) && false !== strpos( Templates::wrap( 'x' ), '"slug":"footer"' ) );
check( 'docs templates get a wider column', false !== strpos( Templates::wrap( 'x', true ), '1120px' ) && false === strpos( Templates::wrap( 'x' ), '1120px' ) );
$ah = Renderer::allowed_html();
check( 'kses allows the icon svg', isset( $ah['svg']['viewbox'], $ah['path']['d'], $ah['i']['class'] ) );


/* ---- Series (P221) ---- */
use DocuKnow\Core\Series;
use DocuKnow\Core\Color;
$GLOBALS['docuknow_options'] = array();
Series::reset();
check( 'colour: #abc expands', '#aabbcc' === Color::hex( '#ABC' ) && '' === Color::hex( 'red' ) && '' === Color::hex( '#12345' ) );
check( 'colour: mix halfway', '#808080' === Color::mix( '#000000', '#ffffff', 0.5 ) || '#7f7f7f' === Color::mix( '#000000', '#ffffff', 0.5 ) );
$pal = Color::palette( '#fde047' );
check( 'colour: light brand gets dark text on buttons', '#111827' === $pal['color-primary-foreground'] );
check( 'colour: link text stays readable on white', Color::contrast( $pal['color-link'], '#ffffff' ) >= 4.5 );
check( 'colour: palette has soft tints', isset( $pal['color-accent'], $pal['color-badge-primary-bg'], $pal['color-muted'] ) );
check( 'series: grape is the default for every module', 'default' === Series::for_module( 'docs' ) && 'default' === Series::for_module( 'pricing' ) );
check( 'series: grape docs use the classic layout', 'classic' === Series::template_id( 'docs' ) );
check( 'series: docs offer the recent switch, changelog the cards switch', isset( Series::flags( 'docs', 'default' )['recent'] ) && isset( Series::flags( 'changelog', 'default' )['cards'] ) && ! isset( Series::flags( 'changelog', 'default' )['recent'] ) );
check( 'series: recent is off for grape by default', false === Series::flag( 'docs', 'recent' ) );
$GLOBALS['docuknow_options'][ Series::OPTIONS ] = array( 'docs' => array( 'default' => array( 'recent' => true ) ), 'changelog' => array( 'default' => array( 'cards' => true ) ) );
check( 'series: recent switch swaps in the grape variant', 'with-recent' === Series::template_id( 'docs' ) );
check( 'series: cards switch swaps in release cards', 'cards' === Series::template_id( 'changelog' ) );
check( 'series: switches are kept per series', true === Series::with_preview( 'docs', 'ocean', static function () { return 'with-recent' !== Series::template_id( 'docs' ); } ) );
$GLOBALS['docuknow_options'] = array();
$side = array( 'id' => 'page', 'type' => 'page', 'children' => array( array( 'id' => 'main', 'type' => 'region', 'region' => 'main', 'children' => array( array( 'id' => 'r', 'type' => 'row', 'children' => array( array( 'id' => 'c0', 'type' => 'column', 'span' => 3, 'children' => array( array( 'id' => 'l', 'type' => 'component', 'component' => 'docs.list' ) ) ), array( 'id' => 'c1', 'type' => 'column', 'span' => 9, 'children' => array( array( 'id' => 'cats', 'type' => 'component', 'component' => 'docs.categories' ) ) ) ) ) ) ) ) ); // phpcs:ignore
$gone = Series::remove_component( $side, 'docs.list' );
check( 'series: removing recent unwraps the row', ! Series::has_component( $gone, 'docs.list' ) && 'cats' === $gone['children'][0]['children'][0]['id'] && Tree::validate( $gone )['ok'] );
if ( '' !== $pro_packs ) {
	add_filter( 'docuknow_is_pro', static function () { return true; } ); // phpcs:ignore
	$GLOBALS['docuknow_options'][ Series::CHOICE ] = array( 'docs' => 'ocean', 'kb' => 'hero' );
	check( 'series: chosen per module', 'ocean' === Series::for_module( 'docs' ) && 'hero' === Series::for_module( 'kb' ) && 'default' === Series::for_module( 'pricing' ) );
	check( 'series: ocean docs use the sidebar index', 'sidebar-index' === Series::template_id( 'docs' ) );
	check( 'series: each series has its own icon', 'layers' === Series::icon( 'docs' ) && 'book' === Series::icon( 'kb' ) && 'folder' === Series::icon( 'pricing' ) );
	$GLOBALS['docuknow_options'][ Series::COLORS ] = array( 'ocean' => '#0ea5e9' );
	$GLOBALS['docuknow_options']['docuknow_settings'] = array( 'tokens' => array( 'light' => array( 'color-primary' => '#112233' ) ) );
	$css = Theme::css();
	check( 'series: chosen colour reaches its modules', false !== strpos( $css, '.dk[data-dk-module="docs"]{' ) && false !== strpos( $css, '--dk-color-primary:#0ea5e9;' ) );
	preg_match( '/\.dk\[data-dk-module="kb"\]\{[^}]*\}/', $css, $kb_rule );
	check( 'series: chosen colour stays on its own series', false === strpos( substr( $css, 0, (int) strpos( $css, '}' ) ), '#0ea5e9' ) && false === strpos( $kb_rule[0] ?? '', '#0ea5e9' ) );
	check( 'series: preview css is scoped', 0 === strpos( Series::preview_css( 'hero', '#box' ), '#box .dk{' ) && false !== strpos( Series::preview_css( 'hero', '#box' ), '--dk-color-primary:#e11d48;' ) );
	remove_all_filters( 'docuknow_is_pro' );
	check( 'series: every registered series is usable', Series::usable( Series::get( 'hero' ) ) );
	$GLOBALS['docuknow_options'] = array();
}

/* ---- Series shortcode attribute (P225) ---- */
Series::reset();
Series::shortcode_open( false, 'docuknow_docs', array( 'series' => 'grape', 'recent' => 'yes' ) );
check( 'shortcode series: grape alias and recent flag apply inside the shortcode', 'default' === Series::for_module( 'docs' ) && 'with-recent' === Series::template_id( 'docs' ) );
$wrapped = Series::shortcode_close( '<div>x</div>', 'docuknow_docs', array() );
check( 'shortcode series: output is scoped and its colours go to wp_add_inline_style', 0 === strpos( $wrapped, '<div class="dk-series-scope" id="dk-ss-' ) && false === strpos( $wrapped, '<style' ) && false !== strpos( (string) ( $GLOBALS['dk_inline_css'] ?? '' ), ' .dk{--dk-' ) );
check( 'shortcode series: the site series comes back after the shortcode', 'classic' === Series::template_id( 'docs' ) );
Series::shortcode_open( false, 'gallery', array( 'series' => 'grape' ) );
check( 'shortcode series: other shortcodes are left alone', '<p>g</p>' === Series::shortcode_close( '<p>g</p>', 'gallery', array() ) );
check( 'shortcode series: a short-circuited shortcode opens nothing', 'done' === Series::shortcode_open( 'done', 'docuknow_docs', array( 'series' => 'grape' ) ) && 'classic' === Series::template_id( 'docs' ) );

/* ---- Demo content data (P225) ---- */
$demo = json_decode( file_get_contents( DOCUKNOW_DIR . 'templates/demo/orbit-crm.json' ), true );
check( 'demo data: product, 3 kbs, 8 categories, 18 docs', 'orbit-crm' === $demo['product']['slug'] && 3 === count( $demo['kbs'] ) && 8 === count( $demo['categories'] ) && 18 === count( $demo['docs'] ) );
$kb_slugs  = array_column( $demo['kbs'], 'slug' );
$cat_slugs = array_column( $demo['categories'], 'slug' );
$bad_links = array_filter( $demo['docs'], static function ( $d ) use ( $kb_slugs, $cat_slugs ) { return ! in_array( $d['kb'], $kb_slugs, true ) || ! in_array( $d['category'], $cat_slugs, true ); } ); // phpcs:ignore
check( 'demo data: every doc points to a real kb and category', ! $bad_links );
check( 'demo data: every doc has its own content', count( array_unique( array_column( $demo['docs'], 'content' ) ) ) === count( $demo['docs'] ) );
check( 'demo data: releases, plans, glossary and faq', 6 === count( $demo['releases'] ) && 3 === count( $demo['plans'] ) && count( $demo['glossary'] ) >= 5 && count( $demo['faq']['items'] ) >= 3 );

/* ---- Stale rule (P207) ---- */
$now = 1800000000;
check( 'stale: review date passed', 'date' === \DocuKnow\Modules\Docs\StaleRule::reason( '2026-01-01', $now, 0, '2026-12-11', $now, false, 180 ) );
check( 'stale: future review date is fine', '' === \DocuKnow\Modules\Docs\StaleRule::reason( '2027-01-01', $now - 400 * 86400, 0, '2026-12-11', $now, false, 180 ) );
check( 'stale: old doc only with age rule on', '' === \DocuKnow\Modules\Docs\StaleRule::reason( '', $now - 200 * 86400, 0, '2026-12-11', $now, false, 180 ) && 'age' === \DocuKnow\Modules\Docs\StaleRule::reason( '', $now - 200 * 86400, 0, '2026-12-11', $now, true, 180 ) );
check( 'stale: a recent review resets the age', '' === \DocuKnow\Modules\Docs\StaleRule::reason( '', $now - 200 * 86400, $now - 5 * 86400, '2026-12-11', $now, true, 180 ) );
check( 'stale: bad review date ignored', '' === \DocuKnow\Modules\Docs\StaleRule::reason( 'soon', $now, 0, '2026-12-11', $now, true, 180 ) );

/* ---- Glossary per knowledge base (P207) ---- */
$c = \DocuKnow\Modules\Docs\GlossaryKb::clause( array() );
check( 'glossary kb: no kb means shared terms only', 'NOT EXISTS' === $c['operator'] );
$c = \DocuKnow\Modules\Docs\GlossaryKb::clause( array( 4, '7' ) );
check( 'glossary kb: shared or this kb', 'OR' === $c['relation'] && 'NOT EXISTS' === $c[0]['operator'] && array( 4, 7 ) === $c[1]['terms'] );

echo "\n$passed passed, $failed failed\n";
exit( $failed ? 1 : 0 );
