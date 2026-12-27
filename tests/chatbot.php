<?php
/**
 * Tests for the chatbot word matching (no WordPress needed). Run: php tests/chatbot.php
 *
 * @package DocuKnow
 */

define( 'ABSPATH', __DIR__ . '/' );
require dirname( __DIR__ ) . '/modules/chatbot/Matcher.php';

use DocuKnow\Modules\Chatbot\Matcher;

$pass = 0;
$fail = 0;
function check( string $name, bool $ok ): void { // phpcs:ignore
	global $pass, $fail;
	$ok ? ++$pass : ++$fail;
	echo ( $ok ? 'ok   ' : 'FAIL ' ) . $name . "\n";
}

$t = Matcher::terms( 'How do I add contacts?' );
check( 'small words dropped, plural cut', array( 'add', 'contact' ) === $t );
check( 'matching section scores', Matcher::score( $t, 'Contacts', 'Add a contact', 'Open Contacts and click New.' ) > 0 );
check( 'whole words only', 0 === Matcher::score( array( 'add' ), '', '', 'Type your address.' ) );
check( 'off topic is not answered', 0 === Matcher::score( Matcher::terms( 'Do you sell zebras?' ), 'Plans', 'Pricing', 'We sell three plans.' ) );
check( 'heading beats body', Matcher::score( $t, '', 'Add a contact', 'x' ) > Matcher::score( $t, '', '', 'add a contact' ) );
$s = Matcher::sections( '<p>Intro.</p><h2 id="a">Add</h2><p>One.</p><ul><li>Two</li><li>Three</li></ul>[shortcode x="1"]' );
check( 'sections split with ids', 2 === count( $s ) && 'a' === $s[1]['id'] && 'One. Two Three' === $s[1]['text'] );
check( 'snippet starts at the matching sentence', 0 === strpos( Matcher::snippet( 'First line. Add a contact here. Done.', $t ), 'Add a contact' ) );
require dirname( __DIR__ ) . '/modules/chatbot/Sources.php';
$words = array( 'free' => 'Free', 'month' => 'month', 'year' => 'year', 'with' => 'Includes', 'without' => 'Not included' );
$plan  = static function ( string $name, string $monthly, array $features ): array {
	return array( 'name' => $name, 'product' => 'Orbit', 'currency' => '$', 'monthly' => $monthly, 'yearly' => '', 'about' => '', 'features' => $features );
};
$plans = array( $plan( 'Starter', '', array() ), $plan( 'Pro', '29', array( array( 'text' => 'Single sign-on', 'included' => true ) ) ) );
$ask   = static function ( string $q ) use ( $plans, $words ): string {
	$a = \DocuKnow\Modules\Chatbot\Sources::pricing_answer( $plans, Matcher::terms( $q ), $words );
	return $a ? $a['text'] : '';
};
check( 'price question lists every plan', 'Orbit Starter: Free. Orbit Pro: $29 / month.' === $ask( 'What are your prices?' ) );
check( 'named plan shows only that plan', 'Orbit Pro: $29 / month. Includes: Single sign-on.' === $ask( 'How much is the Pro plan?' ) );
check( 'feature question shows the feature', false !== strpos( $ask( 'Which plan has single sign-on?' ), 'Includes: Single sign-on' ) );
check( 'off topic gives no price', '' === $ask( 'Do you sell zebras?' ) );
echo "$pass passed, $fail failed\n";
exit( $fail ? 1 : 0 );
