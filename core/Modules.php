<?php
/**
 * Module registry and extension API (internal in v1, versioned from v0.1).
 *
 * A module definition:
 *   id (a-z, 0-9, underscore), name, api (must equal DOCUKNOW_API_VERSION), min_core (version string),
 *   init (callable, runs on 'init'), file (optional plugin file, used to deactivate an incompatible add-on).
 *
 * @package DocuKnow
 */

namespace DocuKnow\Core;

defined( 'ABSPATH' ) || exit;

final class Modules {

	private const NOTICE = 'docuknow_incompat';

	/** @var array<string,array> */
	private static array $defs = array();

	/** @var string[] Plugin files to deactivate. */
	private static array $deactivate = array();

	/**
	 * Hook registration.
	 */
	public static function init(): void {
		add_action( 'init', array( self::class, 'run' ), 5 );
		add_action( 'admin_init', array( self::class, 'deactivate_incompatible' ) );
		add_action( 'admin_notices', array( self::class, 'notices' ) );
	}

	/**
	 * Why a definition cannot load, or null if it can.
	 *
	 * @param array $def Module definition.
	 */
	public static function check( array $def ): ?string {
		$id = isset( $def['id'] ) && is_string( $def['id'] ) ? $def['id'] : '';
		if ( ! preg_match( '/^[a-z][a-z0-9_]{1,30}$/', $id ) ) {
			return 'invalid module id';
		}
		if ( empty( $def['name'] ) || ! is_string( $def['name'] ) ) {
			return 'missing name';
		}
		if ( empty( $def['init'] ) || ! is_callable( $def['init'] ) ) {
			return 'init is not callable';
		}
		if ( ! isset( $def['api'] ) || (int) $def['api'] !== (int) DOCUKNOW_API_VERSION ) {
			return 'built for extension API ' . (int) ( $def['api'] ?? 0 ) . ', core has ' . (int) DOCUKNOW_API_VERSION;
		}
		$min = isset( $def['min_core'] ) && is_string( $def['min_core'] ) ? $def['min_core'] : '0.1.0';
		if ( version_compare( DOCUKNOW_VERSION, $min, '<' ) ) {
			return 'needs DocuKnow ' . $min . ' or newer';
		}
		return null;
	}

	/**
	 * Register a module. Returns false (and records a notice) when it is incompatible.
	 * Core and other modules keep working.
	 *
	 * @param array $def Module definition.
	 */
	public static function register( array $def ): bool {
		$reason = self::check( $def );
		if ( null === $reason && isset( self::$defs[ $def['id'] ] ) ) {
			$reason = 'a module with this id is already registered';
		}
		if ( null !== $reason ) {
			self::report( (string) ( $def['name'] ?? ( $def['id'] ?? 'unknown' ) ), $reason );
			if ( ! empty( $def['file'] ) && is_string( $def['file'] ) ) {
				self::$deactivate[] = $def['file'];
			}
			return false;
		}
		self::$defs[ $def['id'] ] = $def;
		return true;
	}

	/**
	 * Let add-ons register, then start every module.
	 */
	public static function run(): void {
		do_action( 'docuknow_register_modules' );
		foreach ( self::$defs as $def ) {
			call_user_func( $def['init'] );
		}
		do_action( 'docuknow_modules_ready' );
	}

	/**
	 * Registered module ids.
	 *
	 * @return string[]
	 */
	public static function ids(): array {
		return array_keys( self::$defs );
	}

	/**
	 * Whether a module is registered.
	 *
	 * @param string $id Module id.
	 */
	public static function has( string $id ): bool {
		return isset( self::$defs[ $id ] );
	}

	/**
	 * Remember a refusal for the admin notice (survives the redirect after deactivation).
	 *
	 * @param string $name   Module name.
	 * @param string $reason Why it was refused.
	 */
	private static function report( string $name, string $reason ): void {
		$list = get_transient( self::NOTICE );
		$list = is_array( $list ) ? $list : array();
		$list[ md5( $name ) ] = array(
			'name'   => $name,
			'reason' => $reason,
		);
		set_transient( self::NOTICE, $list, HOUR_IN_SECONDS );
	}

	/**
	 * Deactivate add-on plugins that failed the version check.
	 */
	public static function deactivate_incompatible(): void {
		if ( ! self::$deactivate || ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		if ( ! function_exists( 'deactivate_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		foreach ( array_unique( self::$deactivate ) as $file ) {
			deactivate_plugins( plugin_basename( $file ) );
		}
		self::$deactivate = array();
	}

	/**
	 * Admin notice for refused modules.
	 */
	public static function notices(): void {
		$list = get_transient( self::NOTICE );
		if ( ! is_array( $list ) || ! $list || ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		foreach ( $list as $item ) {
			printf(
				'<div class="notice notice-warning"><p>%s</p></div>',
				esc_html(
					sprintf(
						/* translators: 1: add-on name, 2: reason. */
						__( 'DocuKnow did not load "%1$s": %2$s. DocuKnow and your other add-ons keep working.', 'docuknow' ),
						$item['name'],
						$item['reason']
					)
				)
			);
		}
		delete_transient( self::NOTICE );
	}
}
