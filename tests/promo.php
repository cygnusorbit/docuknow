<?php
/**
 * Pro promotion: hidden only with a valid license (no WordPress needed). Run: php tests/promo.php
 * The license cases use the real Pro classes when ../docuknow-pro is next to this folder.
 *
 * @package DocuKnow
 */

// phpcs:disable
namespace DocuKnow\Core {
	final class Settings { public static function get() { return 'builtin'; } }
}

namespace DocuKnowPro {
	final class Keylion { public static $valid = false; public static function is_valid(): bool { return self::$valid; } }
}

namespace {
	define( 'ABSPATH', __DIR__ . '/' );
	define( 'DOCUKNOW_DIR', dirname( __DIR__ ) . '/' );
	define( 'DOCUKNOW_URL', 'http://x/' );
	define( 'DOCUKNOW_FILE', DOCUKNOW_DIR . 'docuknow.php' );
	define( 'DAY_IN_SECONDS', 86400 );

	$GLOBALS['f'] = array(); $GLOBALS['meta'] = array(); $GLOBALS['screen'] = null;
	function add_filter( $t, $c ) { $GLOBALS['f'][ $t ][] = $c; }
	function apply_filters( $t, $v ) { foreach ( $GLOBALS['f'][ $t ] ?? array() as $c ) { $v = $c( $v ); } return $v; }
	function __( $s ) { return $s; } function esc_attr__( $s ) { return $s; }
	function esc_html( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); }
	function esc_attr( $s ) { return esc_html( $s ); } function esc_url( $s ) { return esc_html( $s ); }
	function current_user_can() { return true; }
	function get_current_user_id() { return 1; }
	function get_user_meta( $u, $k ) { return $GLOBALS['meta'][ $k ] ?? ''; }
	function get_current_screen() { return $GLOBALS['screen']; }

	require DOCUKNOW_DIR . 'core/Icons.php';
	require DOCUKNOW_DIR . 'core/License.php';
	add_filter( 'docuknow_promo_config', function ( $c ) { $c['enabled'] = true; return $c; } ); // The shipped default is off; the tests need it on.
	require DOCUKNOW_DIR . 'core/admin/Promo.php';

	$pass = 0; $fail = 0;
	function ok( $c, $m ) { global $pass, $fail; if ( $c ) { $pass++; } else { $fail++; echo "FAIL: $m\n"; } }
	function out( $base, $type ) {
		$GLOBALS['screen'] = (object) array( 'base' => $base, 'post_type' => $type );
		ob_start(); \DocuKnow\Core\Admin\Promo::list_bar(); return ob_get_clean();
	}

	ok( false !== strpos( out( 'edit', 'docuknow_doc' ), 'dkp-list' ), 'free: bar on the docs list' );
	ok( false !== strpos( out( 'edit-tags', 'docuknow_doc' ), 'dkp-list' ), 'free: bar on a DocuKnow taxonomy list' );
	ok( '' === out( 'edit', 'post' ), 'no bar on the Posts list' );
	ok( '' === out( 'post', 'docuknow_doc' ), 'no bar in the editor' );
	$GLOBALS['meta']['docuknow_promo_closed_header_text'] = time();
	ok( '' === out( 'edit', 'docuknow_doc' ), 'closed bar stays closed' );
	$GLOBALS['meta']['docuknow_promo_closed_header_text'] = time() - 15 * DAY_IN_SECONDS;
	ok( '' !== out( 'edit', 'docuknow_doc' ), 'closed bar returns after 14 days' );
	$GLOBALS['meta'] = array();

	$pro = dirname( __DIR__, 2 ) . '/docuknow-pro/includes/';
	if ( is_readable( $pro . 'License.php' ) ) {
		require $pro . 'License.php';
		require $pro . 'Pro.php';
		add_filter( 'docuknow_is_pro', array( 'DocuKnowPro\\Pro', 'is_pro' ) );
		ok( '' !== out( 'edit', 'docuknow_doc' ), 'Pro installed, no license: bar shows' );
		\DocuKnowPro\Keylion::$valid = true;
		ok( '' === out( 'edit', 'docuknow_doc' ), 'Pro licensed: no bar' );
	} else {
		echo "skipped: license cases (no docuknow-pro folder)\n";
	}

	echo "$pass passed, $fail failed\n";
	exit( $fail ? 1 : 0 );
}
