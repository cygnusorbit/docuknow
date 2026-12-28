<?php
/**
 * Quick Setup: page detection. Run: php tests/wizard.php
 */
define( 'ABSPATH', __DIR__ );
require __DIR__ . '/../core/admin/Wizard.php';
require __DIR__ . '/../core/admin/WizardPages.php';
require __DIR__ . '/../core/admin/WizardDesign.php';

use DocuKnow\Core\Admin\WizardDesign;
use DocuKnow\Core\Admin\WizardPages;

$pass = 0;
$fail = 0;
function check( $name, $ok ) {
	global $pass, $fail;
	$ok ? $pass++ : $fail++;
	echo ( $ok ? 'ok   ' : 'FAIL ' ) . $name . "\n";
}
check( 'plain shortcode', WizardPages::has_tag( 'a [docuknow_docs] b', 'docuknow_docs' ) );
check( 'short product form', WizardPages::has_tag( '[docuknow_docs="app"]', 'docuknow_docs' ) );
check( 'with attributes', WizardPages::has_tag( '[docuknow_kb product="app"]', 'docuknow_kb' ) );
check( 'longer tag is not a match', ! WizardPages::has_tag( '[docuknow_docs_extra]', 'docuknow_docs' ) );
check( 'demo series page is not a match', ! WizardPages::has_tag( '[docuknow_kb product="app" series="grape"]', 'docuknow_kb' ) );
check( 'other module is not a match', ! WizardPages::has_tag( '[docuknow_pricing]', 'docuknow_changelog' ) );
$html = WizardDesign::inert_preview( '<form role="search"><input type="search" name="s" required/><button>Go</button></form>' );
check( 'preview has no form', false === strpos( $html, '<form' ) && false === strpos( $html, '</form' ) );
check( 'preview has no named or required field', false === strpos( $html, 'name=' ) && false === strpos( $html, 'required' ) );
// Step 2, page creation, against small stand-ins for WordPress.
require __DIR__ . '/wizard-stubs.php';

function run_pages( array $post ): string {
	$_POST = $post;
	try {
		WizardPages::save();
	} catch ( Redirected $r ) {
		return $r->getMessage();
	}
	return '';
}
$to = run_pages( array( 'page_docs' => '1', 'page_pricing' => '1' ) );
check( 'page creation makes the chosen pages only', 2 === count( $GLOBALS['docuknow_pages'] ) );
check( 'page creation goes on to step 3', false !== strpos( $to, 'step=3' ) );
run_pages( array( 'page_docs' => '1' ) );
check( 'a second click makes no duplicate', 2 === count( $GLOBALS['docuknow_pages'] ) );
$to = run_pages( array() );
check( 'nothing chosen stays on step 2', false !== strpos( $to, 'pages_none' ) );
run_pages( array( 'chat_button' => '1' ) );
check( 'chatbot switch turns on the button', 1 === $GLOBALS['docuknow_options']['docuknow_chatbot']['float']['on'] );
echo "\n$pass passed, $fail failed\n";
exit( $fail ? 1 : 0 );
