<?php
/**
 * Template packs. A pack is a folder: manifest.json, tokens.json, layouts/<module>.json, optional images.
 * One format for built-in, Pro, add-on and user-made packs. No code is allowed in a pack.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Core;

use DocuKnow\Core\Layout\Choices;
use DocuKnow\Core\Layout\Tree;

defined( 'ABSPATH' ) || exit;

final class Packs {

	private const ALLOWED_EXT = array( 'json', 'png', 'jpg', 'jpeg', 'webp', 'gif', 'md', 'txt' );
	private const MAX_JSON    = 524288;

	/** @var array<string,array> */
	private static array $packs = array();

	/** @var array<string,string[]> */
	private static array $errors = array();

	/** @var bool */
	private static bool $loaded = false;

	/**
	 * Load and validate one pack folder.
	 *
	 * @param string $dir Pack directory.
	 * @return array{ok:bool,errors:string[],pack:?array}
	 */
	public static function load_dir( string $dir ): array {
		$dir    = rtrim( $dir, '/\\' );
		$errors = array();

		$manifest = self::read_json( $dir . '/manifest.json', $errors );
		if ( null === $manifest ) {
			return array(
				'ok'     => false,
				'errors' => $errors,
				'pack'   => null,
			);
		}
		$id = isset( $manifest['id'] ) && is_string( $manifest['id'] ) ? $manifest['id'] : '';
		if ( ! preg_match( '/^[a-z0-9-]{2,40}$/', $id ) ) {
			$errors[] = 'manifest.id must be 2-40 characters: a-z, 0-9, dash';
		}
		if ( empty( $manifest['name'] ) || ! is_string( $manifest['name'] ) || strlen( $manifest['name'] ) > 60 ) {
			$errors[] = 'manifest.name is required (60 characters at most)';
		}
		$version = isset( $manifest['version'] ) && is_string( $manifest['version'] ) ? $manifest['version'] : '';
		if ( ! preg_match( '/^\d+\.\d+\.\d+$/', $version ) ) {
			$errors[] = 'manifest.version must look like 1.0.0';
		}
		$api = $manifest['api'] ?? null;
		if ( ! is_int( $api ) || $api < 1 ) {
			$errors[] = 'manifest.api must be a whole number';
		} elseif ( defined( 'DOCUKNOW_API_VERSION' ) && $api > DOCUKNOW_API_VERSION ) {
			$errors[] = 'pack needs a newer DocuKnow (api ' . $api . ')';
		}
		$tier = $manifest['tier'] ?? 'free';
		if ( ! in_array( $tier, array( 'free', 'pro' ), true ) ) {
			$errors[] = 'manifest.tier must be free or pro';
		}
		$modules = $manifest['modules'] ?? Tokens::MODULES;
		if ( ! is_array( $modules ) || array_diff( $modules, Tokens::MODULES ) ) {
			$errors[] = 'manifest.modules may only list: ' . implode( ', ', Tokens::MODULES );
		}

		foreach ( self::forbidden_files( $dir ) as $file ) {
			$errors[] = 'file type not allowed in a pack: ' . $file;
		}

		$tokens_raw = self::read_json( $dir . '/tokens.json', $errors );
		$tokens     = Tokens::empty_set();
		if ( null !== $tokens_raw ) {
			$result = Tokens::sanitize_set( $tokens_raw, false );
			$tokens = $result['set'];
			$errors = array_merge( $errors, $result['errors'] );
		}

		$layouts = array();
		$files   = glob( $dir . '/layouts/*.json' );
		foreach ( is_array( $files ) ? $files : array() as $file ) {
			$module = basename( $file, '.json' );
			if ( ! in_array( $module, Tokens::MODULES, true ) ) {
				$errors[] = 'layouts/' . basename( $file ) . ': unknown module';
				continue;
			}
			$tree = self::read_json( $file, $errors );
			if ( null === $tree ) {
				continue;
			}
			$check = Tree::validate( $tree );
			if ( ! $check['ok'] ) {
				foreach ( $check['errors'] as $message ) {
					$errors[] = 'layouts/' . $module . '.json: ' . $message;
				}
				continue;
			}
			$layouts[ $module ] = $tree;
		}

		if ( $errors ) {
			return array(
				'ok'     => false,
				'errors' => $errors,
				'pack'   => null,
			);
		}
		return array(
			'ok'     => true,
			'errors' => array(),
			'pack'   => array(
				'id'          => $id,
				'name'        => (string) $manifest['name'],
				'version'     => $version,
				'tier'        => (string) $tier,
				'description' => isset( $manifest['description'] ) && is_string( $manifest['description'] ) ? $manifest['description'] : '',
				'modules'     => array_values( $modules ),
				'tokens'      => $tokens,
				'layouts'     => $layouts,
				'series'      => Series::sanitize_meta( $manifest['series'] ?? null ),
				'dir'         => $dir,
			),
		);
	}

	/**
	 * Read a JSON file into an array. Adds to $errors and returns null on failure.
	 *
	 * @param string $file   Path.
	 * @param array  $errors Errors.
	 */
	private static function read_json( string $file, array &$errors ): ?array {
		$name = basename( $file );
		if ( ! is_file( $file ) || ! is_readable( $file ) ) {
			$errors[] = $name . ': missing';
			return null;
		}
		if ( filesize( $file ) > self::MAX_JSON ) {
			$errors[] = $name . ': larger than 512 KB';
			return null;
		}
		$data = json_decode( (string) file_get_contents( $file ), true, 32 ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local pack file.
		if ( JSON_ERROR_NONE !== json_last_error() || ! is_array( $data ) ) {
			$errors[] = $name . ': not valid JSON';
			return null;
		}
		return $data;
	}

	/**
	 * Files in a pack that are not on the allow-list (code, scripts, svg, hidden files).
	 *
	 * @param string $dir Pack directory.
	 * @return string[] Relative paths.
	 */
	private static function forbidden_files( string $dir ): array {
		$bad = array();
		if ( ! is_dir( $dir ) ) {
			return $bad;
		}
		$iterator = new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $dir, \FilesystemIterator::SKIP_DOTS ) );
		foreach ( $iterator as $file ) {
			if ( ! $file->isFile() || '.DS_Store' === $file->getFilename() ) {
				continue;
			}
			$ext = strtolower( pathinfo( $file->getFilename(), PATHINFO_EXTENSION ) );
			if ( 0 === strpos( $file->getFilename(), '.' ) || ! in_array( $ext, self::ALLOWED_EXT, true ) ) {
				$bad[] = ltrim( substr( $file->getPathname(), strlen( $dir ) ), '/\\' );
			}
		}
		return $bad;
	}

	/**
	 * Register one pack folder. Returns false and keeps the errors if it fails validation.
	 *
	 * @param string $dir    Pack directory.
	 * @param string $source 'core', 'pro', 'addon' or 'user'.
	 */
	public static function register_dir( string $dir, string $source = 'core' ): bool {
		$result = self::load_dir( $dir );
		if ( ! $result['ok'] ) {
			self::$errors[ $dir ] = $result['errors'];
			return false;
		}
		$pack           = $result['pack'];
		$pack['source'] = $source;
		self::$packs[ $pack['id'] ] = $pack;
		return true;
	}

	/**
	 * Register every pack folder inside a root folder.
	 *
	 * @param string $root   Folder that holds pack folders.
	 * @param string $source Source label.
	 * @return int Number registered.
	 */
	public static function register_tree( string $root, string $source = 'core' ): int {
		$count = 0;
		$dirs  = glob( rtrim( $root, '/\\' ) . '/*', GLOB_ONLYDIR );
		foreach ( is_array( $dirs ) ? $dirs : array() as $dir ) {
			if ( is_file( $dir . '/manifest.json' ) && self::register_dir( $dir, $source ) ) {
				++$count;
			}
		}
		return $count;
	}

	/**
	 * Load built-in packs once, then let Pro and add-ons register theirs.
	 */
	private static function ensure_loaded(): void {
		if ( self::$loaded ) {
			return;
		}
		self::$loaded = true;
		if ( defined( 'DOCUKNOW_DIR' ) ) {
			self::register_tree( DOCUKNOW_DIR . 'templates/free', 'core' );
		}
		do_action( 'docuknow_register_packs' );
	}

	/**
	 * All registered packs.
	 *
	 * @param bool $selectable_only Hide Pro packs when Pro is not active.
	 * @return array<string,array>
	 */
	public static function all( bool $selectable_only = false ): array {
		self::ensure_loaded();
		if ( ! $selectable_only ) {
			return self::$packs;
		}
		return array_filter( self::$packs, array( self::class, 'is_selectable' ) );
	}

	/**
	 * Whether a pack can be chosen on this site.
	 *
	 * @param array $pack Pack.
	 */
	public static function is_selectable( array $pack ): bool {
		if ( 'pro' !== $pack['tier'] ) {
			return true;
		}
		return class_exists( License::class ) && License::can( 'more_packs' );
	}

	/**
	 * One pack by id.
	 *
	 * @param string $id Pack id.
	 */
	public static function get( string $id ): ?array {
		self::ensure_loaded();
		return self::$packs[ $id ] ?? null;
	}

	/**
	 * Id of the active pack (Theme sets it from settings through the filter).
	 */
	public static function active_id(): string {
		return sanitize_key( (string) apply_filters( 'docuknow_active_pack', 'default' ) );
	}

	/**
	 * The active pack, or the first selectable one, or null if none loaded.
	 */
	public static function active(): ?array {
		$all = self::all( true );
		$id  = self::active_id();
		if ( isset( $all[ $id ] ) ) {
			return $all[ $id ];
		}
		if ( isset( $all['default'] ) ) {
			return $all['default'];
		}
		$first = reset( $all );
		return false === $first ? null : $first;
	}

	/**
	 * Layout tree for a module. A per-module layout pack (Pro) can override the active one.
	 *
	 * @param string $module Module id.
	 */
	public static function layout_for( string $module ): array {
		$chosen = \DocuKnow\Core\Layout\Library::layout( $module );
		if ( null !== $chosen ) {
			return $chosen;
		}
		$order = Settings::get( 'layout_order' );
		if ( is_array( $order ) && ! empty( $order[ $module ] ) ) {
			$names = Choices::clean( $module, $order[ $module ] );
			if ( $names ) {
				return Choices::tree( $names );
			}
		}
		$override = apply_filters( 'docuknow_layout_pack_id', '', $module );
		$pack     = '' !== $override ? self::get( sanitize_key( (string) $override ) ) : null;
		if ( null === $pack || ! self::is_selectable( $pack ) ) {
			$pack = self::get( Series::for_module( $module ) );
		}
		if ( null === $pack || ! self::is_selectable( $pack ) ) {
			$pack = self::active();
		}
		if ( null !== $pack && isset( $pack['layouts'][ $module ] ) ) {
			return $pack['layouts'][ $module ];
		}
		$base = self::get( 'default' );
		if ( null !== $base && isset( $base['layouts'][ $module ] ) ) {
			return $base['layouts'][ $module ];
		}
		return Tree::fallback( $module );
	}

	/**
	 * Validation errors of packs that failed to load, by folder.
	 *
	 * @return array<string,string[]>
	 */
	public static function errors(): array {
		self::ensure_loaded();
		return self::$errors;
	}

	/**
	 * Forget everything (tests).
	 */
	public static function reset(): void {
		self::$packs  = array();
		self::$errors = array();
		self::$loaded = false;
	}
}
