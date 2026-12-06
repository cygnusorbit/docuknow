<?php
/**
 * Autoloader: namespace DocuKnow\Core\Layout\Tree maps to core/layout/Tree.php.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Core;

defined( 'ABSPATH' ) || exit;

final class Autoloader {

	/**
	 * Register the autoloader for the DocuKnow\ namespace.
	 *
	 * @param string $base Plugin directory with trailing slash.
	 */
	public static function register( string $base ): void {
		$prefix = 'DocuKnow\\';
		spl_autoload_register(
			static function ( string $class_name ) use ( $base, $prefix ): void {
				if ( 0 !== strpos( $class_name, $prefix ) ) {
					return;
				}
				$parts = explode( '\\', substr( $class_name, strlen( $prefix ) ) );
				$file  = array_pop( $parts ) . '.php';
				$dir   = $parts ? strtolower( implode( '/', $parts ) ) . '/' : '';
				$path  = $base . $dir . $file;
				if ( is_readable( $path ) ) {
					require_once $path;
				}
			}
		);
	}
}
