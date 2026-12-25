<?php
/**
 * Template library: ready-made layouts per module. Each template is one JSON file
 * (templates/layouts/<module>/<id>.json) holding a name, a short description, a tier and a layout tree.
 * Which template a module shows comes from its Series (see Series::template_id): every series names
 * one template per module, plus optional variants behind its slide-toggle options.
 * A folder of templates may also ship a style.css, loaded only while one of its templates is shown.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Core\Layout;

defined( 'ABSPATH' ) || exit;

use DocuKnow\Core\Tokens;

final class Library {

	public const OPTION = 'docuknow_templates';

	/** @var array<string,array<string,array>> module => id => template */
	private static array $items = array();
	/** @var array<string,array{dir:string,url:string}> tier => source */
	private static array $sources = array();
	/** @var array<string,string> Preview override: module => id. */
	private static array $preview = array();
	private static bool $loaded   = false;

	/**
	 * Register a folder tree: <root>/<module>/<id>.json. Optional <root>/style.css.
	 *
	 * @param string $root Folder.
	 * @param string $url  URL of that folder.
	 * @param string $tier free or pro.
	 */
	public static function register_tree( string $root, string $url, string $tier = 'free' ): int {
		$root = rtrim( $root, '/\\' );
		$tier = 'pro' === $tier ? 'pro' : 'free';
		$made = 0;
		self::$sources[ $tier ] = array(
			'dir' => $root,
			'url' => rtrim( $url, '/' ),
		);
		foreach ( Tokens::MODULES as $module ) {
			foreach ( (array) glob( $root . '/' . $module . '/*.json' ) as $file ) {
				$data = json_decode( (string) file_get_contents( $file ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- plugin file.
				$id   = basename( $file, '.json' );
				if ( ! is_array( $data ) || ! preg_match( '/^[a-z0-9-]{2,30}$/', $id ) || empty( $data['name'] ) || ! isset( $data['layout'] ) ) {
					continue;
				}
				if ( ! Tree::validate( $data['layout'] )['ok'] ) {
					continue;
				}
				self::$items[ $module ][ $id ] = array(
					'id'          => $id,
					'module'      => $module,
					'name'        => (string) $data['name'],
					'description' => isset( $data['description'] ) ? (string) $data['description'] : '',
					'tier'        => $tier,
					'order'       => isset( $data['order'] ) ? (int) $data['order'] : 10,
					'default'     => ! empty( $data['default'] ),
					'layout'      => $data['layout'],
				);
				++$made;
			}
		}
		return $made;
	}

	/**
	 * Let the free and Pro folders register themselves once.
	 */
	private static function load(): void {
		if ( self::$loaded ) {
			return;
		}
		self::$loaded = true;
		self::register_tree( DOCUKNOW_DIR . 'templates/layouts', ( defined( 'DOCUKNOW_URL' ) ? DOCUKNOW_URL : '' ) . 'templates/layouts', 'free' );
		do_action( 'docuknow_register_templates' );
	}

	/**
	 * Templates of one module, free first, in their own order.
	 *
	 * @param string $module Module id.
	 * @return array<string,array>
	 */
	public static function for_module( string $module ): array {
		self::load();
		$list = self::$items[ $module ] ?? array();
		uasort(
			$list,
			static function ( array $a, array $b ): int {
				return array( 'pro' === $a['tier'] ? 1 : 0, $a['order'] ) <=> array( 'pro' === $b['tier'] ? 1 : 0, $b['order'] );
			}
		);
		return $list;
	}

	/**
	 * Id of the template that matches the built-in layout (shown as active when nothing is chosen).
	 *
	 * @param string $module Module id.
	 */
	public static function default_id( string $module ): string {
		foreach ( self::for_module( $module ) as $id => $tpl ) {
			if ( $tpl['default'] ) {
				return $id;
			}
		}
		return '';
	}

	/**
	 * One template.
	 *
	 * @param string $module Module id.
	 * @param string $id     Template id.
	 */
	public static function get( string $module, string $id ): ?array {
		return self::for_module( $module )[ $id ] ?? null;
	}

	/**
	 * Whether this site may use a template (Pro ones need an active license).
	 *
	 * @param array $tpl Template.
	 */
	public static function usable( array $tpl ): bool {
		if ( 'pro' !== $tpl['tier'] ) {
			return true;
		}
		return class_exists( '\DocuKnow\Core\License' ) && \DocuKnow\Core\License::can( 'more_packs' );
	}

	/**
	 * The chosen template id of a module ('' when none is chosen or it cannot be used).
	 *
	 * @param string $module Module id.
	 */
	public static function selected( string $module ): string {
		if ( isset( self::$preview[ $module ] ) ) {
			return self::$preview[ $module ];
		}
		$id  = \DocuKnow\Core\Series::template_id( $module );
		$tpl = '' === $id ? null : self::get( $module, $id );
		return null !== $tpl && self::usable( $tpl ) ? $id : '';
	}

	/**
	 * Layout tree of the chosen template, or null to use the pack layout.
	 *
	 * @param string $module Module id.
	 */
	public static function layout( string $module ): ?array {
		$id  = self::selected( $module );
		$tpl = '' === $id || self::default_id( $module ) === $id ? null : self::get( $module, $id );
		return null === $tpl ? null : \DocuKnow\Core\Series::adjust( $module, $tpl['layout'] );
	}

	/**
	 * Save the choice. An empty id goes back to the default (pack) layout.
	 *
	 * @param string $module Module id.
	 * @param string $id     Template id.
	 */
	public static function choose( string $module, string $id ): bool {
		if ( ! in_array( $module, Tokens::MODULES, true ) ) {
			return false;
		}
		$saved = (array) get_option( self::OPTION, array() );
		if ( '' === $id || self::default_id( $module ) === $id ) {
			unset( $saved[ $module ] );
		} else {
			$tpl = self::get( $module, $id );
			if ( null === $tpl || ! self::usable( $tpl ) ) {
				return false;
			}
			$saved[ $module ] = $id;
		}
		update_option( self::OPTION, $saved, false );
		return true;
	}

	/**
	 * CSS class for the module wrapper.
	 *
	 * @param string $module Module id.
	 */
	public static function css_class( string $module ): string {
		$id     = self::selected( $module );
		$series = 'dk-series--' . sanitize_html_class( \DocuKnow\Core\Series::for_module( $module ) );
		return '' === $id || self::default_id( $module ) === $id ? $series : 'dk-tpl--' . $module . '-' . $id . ' ' . $series;
	}

	/**
	 * Run a callback with a template shown as if it were chosen (used by the previews).
	 *
	 * @param string   $module Module id.
	 * @param string   $id     Template id.
	 * @param callable $fn     Callback.
	 * @return mixed
	 */
	public static function with_preview( string $module, string $id, callable $fn ) {
		self::load();
		$old                     = self::$preview[ $module ] ?? null;
		self::$preview[ $module ] = $id;
		try {
			return $fn();
		} finally {
			if ( null === $old ) {
				unset( self::$preview[ $module ] );
			} else {
				self::$preview[ $module ] = $old;
			}
		}
	}

	/**
	 * Load the stylesheet of the template folder(s) in use. Free styles live in dk-templates.css.
	 *
	 * @param string $module Module id.
	 */
	public static function enqueue_style( string $module ): void {
		$id  = self::selected( $module );
		$tpl = '' === $id ? null : self::get( $module, $id );
		if ( null === $tpl || ! isset( self::$sources[ $tpl['tier'] ] ) ) {
			return;
		}
		$src  = self::$sources[ $tpl['tier'] ];
		$file = $src['dir'] . '/style.css';
		if ( is_file( $file ) ) {
			wp_enqueue_style( 'docuknow-templates-' . $tpl['tier'], $src['url'] . '/style.css', array( 'docuknow' ), (string) filemtime( $file ) );
		}
	}
}
