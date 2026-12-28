<?php
/**
 * Plugin Name:       DocuKnow
 * Description:       Documentation, knowledge base, changelog and pricing tables in one plugin with one consistent look.
 * Version:           1.0.22
 * Requires at least: 6.5
 * Requires PHP:      8.0
 * Author:            1HotDesigns
 * Author URI:        https://1hotdesigns.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       docuknow
 * Domain Path:       /languages
 *
 * @package DocuKnow
 */

defined( 'ABSPATH' ) || exit;

if ( defined( 'DOCUKNOW_VERSION' ) ) {
	return;
}

define( 'DOCUKNOW_VERSION', '1.0.22' );
define( 'DOCUKNOW_API_VERSION', 1 );
define( 'DOCUKNOW_FILE', __FILE__ );
define( 'DOCUKNOW_DIR', plugin_dir_path( __FILE__ ) );
define( 'DOCUKNOW_URL', plugin_dir_url( __FILE__ ) );

if ( version_compare( PHP_VERSION, '8.0', '<' ) ) {
	add_action(
		'admin_notices',
		static function () {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'DocuKnow needs PHP 8.0 or newer.', 'docuknow' ) . '</p></div>';
		}
	);
	return;
}

require_once DOCUKNOW_DIR . 'core/Autoloader.php';
\DocuKnow\Core\Autoloader::register( DOCUKNOW_DIR );

register_activation_hook( __FILE__, array( '\DocuKnow\Core\Plugin', 'activate' ) );
add_action( 'plugins_loaded', array( '\DocuKnow\Core\Plugin', 'boot' ), 5 );
