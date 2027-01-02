<?php
/**
 * Series: a named look (Grape, Hero, Mono, Ocean, Slate...) that bundles, for every module, its own
 * layout template, category icon and colours. A series is a pack whose manifest has a "series" block:
 *
 *   "series": { "order": 1, "icon": "folder",
 *               "layouts":  { "docs": "classic", "kb": "grid", "changelog": "timeline", "pricing": "cards" },
 *               "variants": { "docs": { "recent": "with-recent" }, "changelog": { "cards": "cards" } } }
 *
 * The owner picks a series per module. Options (slide toggles) change a series a little:
 * "recent" shows or hides the Recently updated list (Docs, Knowledge base), other flags swap in a
 * variant template the series declares. Each series has one brand colour the owner can change; it
 * applies to every module that uses that series.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Core;

use DocuKnow\Core\Layout\Library;

defined( 'ABSPATH' ) || exit;

final class Series {

	public const CHOICE  = 'docuknow_series';
	public const OPTIONS = 'docuknow_series_opts';
	public const COLORS  = 'docuknow_series_colors';
	public const BASE    = 'default';
	public const RECENT  = 'recent';

	/** Modules where the Recently updated list can be switched on or off. */
	private const RECENT_MODULES = array( 'docs', 'kb' );

	/** @var array<string,string> Preview override: module => series id. */
	private static array $preview = array();
	/** @var array<string,array<string,bool>> Preview flags: module => flag => on. */
	private static array $preview_flags = array();

	/**
	 * Hooks.
	 */
	public static function init(): void {
		add_action( 'init', array( self::class, 'maybe_migrate' ), 20 );
		add_filter( 'pre_do_shortcode_tag', array( self::class, 'shortcode_open' ), 99, 3 );
		add_filter( 'do_shortcode_tag', array( self::class, 'shortcode_close' ), 10, 3 );
	}

	/** Shortcodes that render one module, and that module. */
	private const SHORTCODES = array(
		'docuknow_docs'      => 'docs',
		'docuknow_kb'        => 'kb',
		'docuknow_changelog' => 'changelog',
		'docuknow_pricing'   => 'pricing',
	);

	/** @var array<int,array{module:string,old:?string,old_flags:?array,id:string}> Open shortcode scopes. */
	private static array $scopes = array();

	/**
	 * Before a module shortcode runs: series="hero" (and recent="yes|no") show it in that series.
	 *
	 * @param mixed  $out  Short-circuit value (left alone).
	 * @param string $tag  Shortcode tag.
	 * @param mixed  $attr Attributes.
	 * @return mixed
	 */
	public static function shortcode_open( $out, $tag, $attr ) {
		$module = self::SHORTCODES[ (string) $tag ] ?? '';
		$id     = is_array( $attr ) && isset( $attr['series'] ) ? sanitize_key( (string) $attr['series'] ) : '';
		$id     = in_array( $id, array( 'grape', 'mint' ), true ) ? self::BASE : $id; // 'mint' is the old name of Grape.
		$series = '' === $id ? null : self::get( $id );
		if ( false !== $out ) {
			return $out; // Another plugin answered: WordPress skips do_shortcode_tag, so open no scope.
		}
		if ( '' === $module || null === $series || ! self::usable( $series ) ) {
			self::$scopes[] = array();
			return $out;
		}
		self::$scopes[] = array(
			'module'    => $module,
			'old'       => self::$preview[ $module ] ?? null,
			'old_flags' => self::$preview_flags[ $module ] ?? null,
			'id'        => $series['id'],
		);
		self::$preview[ $module ] = $series['id'];
		if ( isset( $attr['recent'] ) ) {
			self::$preview_flags[ $module ] = array( self::RECENT => in_array( strtolower( (string) $attr['recent'] ), array( '1', 'yes', 'on', 'true' ), true ) );
		}
		return $out;
	}

	/**
	 * After the shortcode: restore the site's series and scope the series colours to this output.
	 *
	 * @param string $output Shortcode HTML.
	 * @param string $tag    Shortcode tag.
	 * @param mixed  $attr   Attributes.
	 */
	public static function shortcode_close( $output, $tag, $attr ): string {
		unset( $tag, $attr );
		$scope = array_pop( self::$scopes );
		if ( empty( $scope ) ) {
			return (string) $output;
		}
		$module = $scope['module'];
		if ( null === $scope['old'] ) {
			unset( self::$preview[ $module ] );
		} else {
			self::$preview[ $module ] = $scope['old'];
		}
		if ( null === $scope['old_flags'] ) {
			unset( self::$preview_flags[ $module ] );
		} else {
			self::$preview_flags[ $module ] = $scope['old_flags'];
		}
		static $count = 0;
		++$count;
		$box = 'dk-ss-' . $count;
		self::scope_css( $scope['id'], '#' . $box );
		return '<div class="dk-series-scope" id="' . $box . '">' . (string) $output . '</div>';
	}

	/**
	 * Clean the "series" block of a pack manifest. Returns null when the pack is not a series.
	 *
	 * @param mixed $raw Manifest value.
	 */
	public static function sanitize_meta( $raw ): ?array {
		if ( ! is_array( $raw ) || ! isset( $raw['layouts'] ) || ! is_array( $raw['layouts'] ) ) {
			return null;
		}
		$id   = '/^[a-z0-9-]{2,30}$/';
		$meta = array(
			'order'    => isset( $raw['order'] ) ? (int) $raw['order'] : 10,
			'icon'     => isset( $raw['icon'] ) && is_string( $raw['icon'] ) && in_array( $raw['icon'], Icons::names(), true ) ? $raw['icon'] : 'folder',
			'tagline'  => isset( $raw['tagline'] ) && is_string( $raw['tagline'] ) ? substr( $raw['tagline'], 0, 140 ) : '',
			'layouts'  => array(),
			'variants' => array(),
		);
		foreach ( Tokens::MODULES as $module ) {
			if ( isset( $raw['layouts'][ $module ] ) && is_string( $raw['layouts'][ $module ] ) && preg_match( $id, $raw['layouts'][ $module ] ) ) {
				$meta['layouts'][ $module ] = $raw['layouts'][ $module ];
			}
			$variants = isset( $raw['variants'][ $module ] ) && is_array( $raw['variants'][ $module ] ) ? $raw['variants'][ $module ] : array();
			foreach ( $variants as $flag => $tpl ) {
				if ( is_string( $flag ) && preg_match( '/^[a-z]{2,20}$/', $flag ) && is_string( $tpl ) && preg_match( $id, $tpl ) ) {
					$meta['variants'][ $module ][ $flag ] = $tpl;
				}
			}
		}
		return $meta['layouts'] ? $meta : null;
	}

	/**
	 * Every pack that is a series, in series order (free first).
	 *
	 * @return array<string,array>
	 */
	public static function all(): array {
		$list = array_filter(
			Packs::all(),
			static function ( array $pack ): bool {
				return ! empty( $pack['series'] );
			}
		);
		uasort(
			$list,
			static function ( array $a, array $b ): int {
				return array( 'pro' === $a['tier'] ? 1 : 0, $a['series']['order'], $a['name'] ) <=> array( 'pro' === $b['tier'] ? 1 : 0, $b['series']['order'], $b['name'] );
			}
		);
		return $list;
	}

	/**
	 * One series.
	 *
	 * @param string $id Series (pack) id.
	 */
	public static function get( string $id ): ?array {
		$pack = Packs::get( $id );
		return null !== $pack && ! empty( $pack['series'] ) ? $pack : null;
	}

	/**
	 * Whether a series can be used. Every registered series can.
	 *
	 * @param array $series Series.
	 */
	public static function usable( array $series ): bool {
		return Packs::is_selectable( $series );
	}

	/**
	 * Series id used by a module. Falls back to the site default pack, then to Grape.
	 *
	 * @param string $module Module id.
	 */
	public static function for_module( string $module ): string {
		if ( isset( self::$preview[ $module ] ) ) {
			return self::$preview[ $module ];
		}
		$saved = get_option( self::CHOICE, array() );
		$saved = is_array( $saved ) ? $saved : array();
		foreach ( array( $saved[ $module ] ?? '', (string) Settings::get( 'pack' ) ) as $id ) {
			$series = '' === $id ? null : self::get( sanitize_key( (string) $id ) );
			if ( null !== $series && self::usable( $series ) ) {
				return $series['id'];
			}
		}
		return self::BASE;
	}

	/**
	 * Save the series of a module.
	 *
	 * @param string $module Module id.
	 * @param string $id     Series id.
	 */
	public static function choose( string $module, string $id ): bool {
		$series = self::get( $id );
		if ( ! in_array( $module, Tokens::MODULES, true ) || null === $series || ! self::usable( $series ) ) {
			return false;
		}
		$saved            = (array) get_option( self::CHOICE, array() );
		$saved[ $module ] = $series['id'];
		update_option( self::CHOICE, $saved );
		return true;
	}

	/**
	 * Use one series for every module.
	 *
	 * @param string $id Series id.
	 */
	public static function choose_all( string $id ): bool {
		$ok = true;
		foreach ( Tokens::MODULES as $module ) {
			$ok = self::choose( $module, $id ) && $ok;
		}
		return $ok;
	}

	/**
	 * Option flags a series offers for a module, with their labels.
	 *
	 * @param string $module Module id.
	 * @param string $id     Series id.
	 * @return array<string,string> flag => label
	 */
	public static function flags( string $module, string $id ): array {
		$series = self::get( $id );
		$out    = array();
		if ( in_array( $module, self::RECENT_MODULES, true ) ) {
			$out[ self::RECENT ] = __( 'Show Recently updated', 'docuknow' );
		}
		$labels = array(
			'cards'    => __( 'Show releases as cards', 'docuknow' ),
			'outlined' => __( 'Outlined plans', 'docuknow' ),
		);
		foreach ( array_keys( (array) ( $series['series']['variants'][ $module ] ?? array() ) ) as $flag ) {
			if ( self::RECENT !== $flag ) {
				$out[ $flag ] = $labels[ $flag ] ?? ucfirst( $flag );
			}
		}
		return $out;
	}

	/**
	 * Whether an option flag is on for a module (saved choice, else what the series does by itself).
	 *
	 * @param string $module Module id.
	 * @param string $flag   Flag.
	 */
	public static function flag( string $module, string $flag ): bool {
		if ( isset( self::$preview_flags[ $module ][ $flag ] ) ) {
			return self::$preview_flags[ $module ][ $flag ];
		}
		$id    = self::for_module( $module );
		$saved = (array) get_option( self::OPTIONS, array() );
		if ( isset( $saved[ $module ][ $id ][ $flag ] ) ) {
			return (bool) $saved[ $module ][ $id ][ $flag ];
		}
		if ( self::RECENT === $flag ) {
			return self::native_recent( $module, $id );
		}
		return false;
	}

	/**
	 * Save the option flags of a module for its current series. Unknown flags are dropped.
	 *
	 * @param string $module Module id.
	 * @param array  $on     Flags that are switched on.
	 */
	public static function set_flags( string $module, array $on ): void {
		$id    = self::for_module( $module );
		$saved = (array) get_option( self::OPTIONS, array() );
		$row   = array();
		foreach ( array_keys( self::flags( $module, $id ) ) as $flag ) {
			$row[ $flag ] = in_array( $flag, $on, true );
		}
		$saved[ $module ][ $id ] = $row;
		update_option( self::OPTIONS, $saved );
	}

	/**
	 * Whether the base layout of a series already shows the Recently updated list.
	 *
	 * @param string $module Module id.
	 * @param string $id     Series id.
	 */
	private static function native_recent( string $module, string $id ): bool {
		$series = self::get( $id );
		$tpl    = null === $series ? null : Library::get( $module, (string) ( $series['series']['layouts'][ $module ] ?? '' ) );
		return null !== $tpl && self::has_component( $tpl['layout'], 'docs.list' );
	}

	/**
	 * Template id a module shows: the series layout, or a variant when one of its flags is on.
	 *
	 * @param string $module Module id.
	 */
	public static function template_id( string $module ): string {
		$series = self::get( self::for_module( $module ) );
		if ( null === $series ) {
			return '';
		}
		$tpl = (string) ( $series['series']['layouts'][ $module ] ?? '' );
		foreach ( (array) ( $series['series']['variants'][ $module ] ?? array() ) as $flag => $variant ) {
			if ( self::flag( $module, (string) $flag ) ) {
				return (string) $variant;
			}
		}
		return $tpl;
	}

	/**
	 * Apply the Recently updated switch to a layout tree when the series has no variant for it.
	 *
	 * @param string $module Module id.
	 * @param array  $tree   Layout tree.
	 */
	public static function adjust( string $module, array $tree ): array {
		if ( ! in_array( $module, self::RECENT_MODULES, true ) ) {
			return $tree;
		}
		$series = self::get( self::for_module( $module ) );
		if ( null !== $series && isset( $series['series']['variants'][ $module ][ self::RECENT ] ) ) {
			return $tree;
		}
		$want = self::flag( $module, self::RECENT );
		$has  = self::has_component( $tree, 'docs.list' );
		if ( $want === $has ) {
			return $tree;
		}
		$next = $want ? self::add_recent( $tree ) : self::remove_component( $tree, 'docs.list' );
		return \DocuKnow\Core\Layout\Tree::validate( $next )['ok'] ? $next : $tree;
	}

	/**
	 * Whether a tree holds a component.
	 *
	 * @param array  $node Tree node.
	 * @param string $name Component name.
	 */
	public static function has_component( array $node, string $name ): bool {
		if ( 'component' === ( $node['type'] ?? '' ) && $name === ( $node['component'] ?? '' ) ) {
			return true;
		}
		foreach ( (array) ( $node['children'] ?? array() ) as $child ) {
			if ( is_array( $child ) && self::has_component( $child, $name ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Remove a component everywhere. Empty columns go, a row left with one column is unwrapped.
	 *
	 * @param array  $node Tree node.
	 * @param string $name Component name.
	 */
	public static function remove_component( array $node, string $name ): array {
		if ( empty( $node['children'] ) || ! is_array( $node['children'] ) ) {
			return $node;
		}
		$kids = array();
		foreach ( $node['children'] as $child ) {
			if ( ! is_array( $child ) ) {
				continue;
			}
			if ( 'component' === ( $child['type'] ?? '' ) && $name === ( $child['component'] ?? '' ) ) {
				continue;
			}
			$child = self::remove_component( $child, $name );
			$type  = $child['type'] ?? '';
			if ( in_array( $type, array( 'column', 'row' ), true ) && empty( $child['children'] ) ) {
				continue;
			}
			if ( 'row' === $type && 1 === count( $child['children'] ) && 'column' === ( $child['children'][0]['type'] ?? '' ) ) {
				foreach ( (array) ( $child['children'][0]['children'] ?? array() ) as $inner ) {
					$kids[] = $inner;
				}
				continue;
			}
			$kids[] = $child;
		}
		$node['children'] = $kids;
		return $node;
	}

	/**
	 * Put the Recently updated list in a side column next to the main content.
	 *
	 * @param array $tree Layout tree.
	 */
	private static function add_recent( array $tree ): array {
		foreach ( (array) ( $tree['children'] ?? array() ) as $i => $region ) {
			if ( 'region' !== ( $region['type'] ?? '' ) || 'main' !== ( $region['region'] ?? '' ) ) {
				continue;
			}
			$tree['children'][ $i ]['children'] = array(
				array(
					'id'       => 'dk-rc-row',
					'type'     => 'row',
					'children' => array(
						array(
							'id'       => 'dk-rc-main',
							'type'     => 'column',
							'span'     => 8,
							'children' => (array) ( $region['children'] ?? array() ),
						),
						array(
							'id'       => 'dk-rc-side',
							'type'     => 'column',
							'span'     => 4,
							'children' => array(
								array(
									'id'        => 'dk-rc-list',
									'type'      => 'component',
									'component' => 'docs.list',
								),
							),
						),
					),
				),
			);
			return $tree;
		}
		return $tree;
	}

	/**
	 * Category icon of the series a module uses.
	 *
	 * @param string $module Module id.
	 */
	public static function icon( string $module ): string {
		$series = self::get( self::for_module( $module ) );
		return null === $series ? 'folder' : (string) $series['series']['icon'];
	}

	/**
	 * Brand colour the owner chose for a series ('' when it uses its own).
	 *
	 * @param string $id Series id.
	 */
	public static function custom_color( string $id ): string {
		$saved = (array) get_option( self::COLORS, array() );
		return Color::hex( $saved[ $id ] ?? '' );
	}

	/**
	 * Brand colour a series shows: the owner's choice, else the series' own.
	 *
	 * @param string $id Series id.
	 */
	public static function color( string $id ): string {
		$custom = self::custom_color( $id );
		if ( '' !== $custom ) {
			return $custom;
		}
		$series = self::get( $id );
		$own    = Color::hex( $series['tokens']['light']['color-primary'] ?? '' );
		return '' !== $own ? $own : Color::hex( Tokens::light_defaults()['color-primary'] ?? '#7f3f98' );
	}

	/**
	 * Save (or with '' reset) the brand colour of a series.
	 *
	 * @param string $id  Series id.
	 * @param string $hex Colour.
	 */
	public static function set_color( string $id, string $hex ): bool {
		if ( null === self::get( $id ) ) {
			return false;
		}
		$saved = (array) get_option( self::COLORS, array() );
		$hex   = Color::hex( $hex );
		$own   = self::get( $id );
		$base  = Color::hex( $own['tokens']['light']['color-primary'] ?? Tokens::light_defaults()['color-primary'] );
		if ( '' === $hex || $hex === $base ) {
			unset( $saved[ $id ] );
		} else {
			$saved[ $id ] = $hex;
		}
		update_option( self::COLORS, $saved );
		return true;
	}

	/**
	 * Token sets for one series: its own tokens plus soft surfaces, and the owner's colour if any.
	 *
	 * @param string $id Series id.
	 * @return array{0:array,1:array} Before-user block, after-user block (shape: shared/light/dark).
	 */
	public static function blocks( string $id ): array {
		$series = self::get( $id );
		$own    = null === $series ? Tokens::empty_set() : $series['tokens'];
		$light  = (array) ( $own['light'] ?? array() );
		$base   = Color::hex( $light['color-primary'] ?? '' );
		if ( '' !== $base && self::BASE !== $id ) {
			$light = array_merge( array_diff_key( Color::palette( $base ), $light ), $light );
		}
		$before = array(
			'shared' => (array) ( $own['shared'] ?? array() ),
			'light'  => $light,
			'dark'   => (array) ( $own['dark'] ?? array() ),
		);
		$custom = self::custom_color( $id );
		$after  = '' === $custom ? array() : array(
			'shared' => array(),
			'light'  => Color::palette( $custom ),
			'dark'   => Color::palette_dark( $custom ),
		);
		return array( $before, $after );
	}

	/**
	 * Token layers for every module's series. The first goes before the owner's own tokens,
	 * the second (chosen series colours) after them, so the Templates colour picker always shows.
	 *
	 * @return array{0:array,1:array}
	 */
	public static function token_layers(): array {
		$before = Tokens::empty_set();
		$after  = Tokens::empty_set();
		foreach ( Tokens::MODULES as $module ) {
			list( $b, $a ) = self::blocks( self::for_module( $module ) );
			$before['modules'][ $module ] = $b;
			if ( $a ) {
				$after['modules'][ $module ] = $a;
			}
		}
		return array( $before, $after );
	}

	/**
	 * Whether a series is being forced right now (shortcode attribute, preview or product theme).
	 */
	public static function previewing(): bool {
		return array() !== self::$preview;
	}

	/**
	 * Extra classes for the wrapper of a built-in page, so it takes the module's series.
	 *
	 * @param string $module Module id.
	 */
	public static function root_class( string $module ): string {
		return esc_attr( ' dk-module--' . $module . ' ' . \DocuKnow\Core\Layout\Library::css_class( $module ) );
	}

	/**
	 * CSS that shows one series' colours inside $selector (previews and the demo page).
	 *
	 * @param string $id       Series id.
	 * @param string $selector CSS selector of the wrapper around the module.
	 */
	public static function preview_css( string $id, string $selector ): string {
		list( $b, $a ) = self::blocks( $id );
		$vars          = array_merge( Tokens::resolve( array( Tokens::defaults(), self::density() ), 'light' ), (array) $b['shared'], (array) $b['light'], (array) ( $a['light'] ?? array() ) );
		$decl          = '';
		foreach ( $vars as $key => $value ) {
			if ( preg_match( '/^[a-z0-9-]+$/', (string) $key ) && preg_match( '/^[#(),.%\sa-zA-Z0-9-]+$/', (string) $value ) ) {
				$decl .= '--dk-' . $key . ':' . $value . ';';
			}
		}
		return $selector . ' .dk{' . $decl . '}';
	}

	/**
	 * Add the colours of one series, limited to one wrapper, to the page styles (wp_add_inline_style).
	 *
	 * @param string $id       Series id.
	 * @param string $selector CSS selector of the wrapper around the module.
	 */
	public static function scope_css( string $id, string $selector ): void {
		$handle = 'docuknow-series-scope';
		if ( ! wp_style_is( $handle, 'registered' ) ) {
			wp_register_style( $handle, false, array(), DOCUKNOW_VERSION );
		}
		wp_enqueue_style( $handle );
		wp_add_inline_style( $handle, self::preview_css( $id, $selector ) );
	}

	/**
	 * Density layer of the site (previews keep the same spacing as the real pages).
	 */
	private static function density(): array {
		return Tokens::density_set( (string) Settings::get( 'density' ) );
	}

	/**
	 * Run a callback with a module shown in another series (previews). Nothing is saved.
	 *
	 * @param string     $module Module id.
	 * @param string     $id     Series id.
	 * @param callable   $fn     Callback.
	 * @param array|null $flags  Flag overrides, flag => bool.
	 * @return mixed
	 */
	public static function with_preview( string $module, string $id, callable $fn, ?array $flags = null ) {
		$old       = self::$preview[ $module ] ?? null;
		$old_flags = self::$preview_flags[ $module ] ?? null;
		self::$preview[ $module ] = $id;
		if ( null !== $flags ) {
			self::$preview_flags[ $module ] = array_map( 'boolval', $flags );
		}
		try {
			return $fn();
		} finally {
			if ( null === $old ) {
				unset( self::$preview[ $module ] );
			} else {
				self::$preview[ $module ] = $old;
			}
			if ( null === $old_flags ) {
				unset( self::$preview_flags[ $module ] );
			} else {
				self::$preview_flags[ $module ] = $old_flags;
			}
		}
	}

	/**
	 * First run: turn the old per-module template choice into a series choice plus options.
	 */
	public static function maybe_migrate(): void {
		if ( false !== get_option( self::CHOICE, false ) ) {
			return;
		}
		$old    = (array) get_option( Library::OPTION, array() );
		$choice = array();
		$flags  = array();
		foreach ( Tokens::MODULES as $module ) {
			$tpl = isset( $old[ $module ] ) ? sanitize_key( (string) $old[ $module ] ) : '';
			if ( '' === $tpl ) {
				continue;
			}
			foreach ( self::all() as $id => $series ) {
				if ( ( $series['series']['layouts'][ $module ] ?? '' ) === $tpl ) {
					$choice[ $module ] = $id;
					break;
				}
				$flag = array_search( $tpl, (array) ( $series['series']['variants'][ $module ] ?? array() ), true );
				if ( false !== $flag ) {
					$choice[ $module ]               = $id;
					$flags[ $module ][ $id ][ $flag ] = true;
					break;
				}
			}
		}
		add_option( self::CHOICE, $choice );
		if ( $flags ) {
			update_option( self::OPTIONS, $flags );
		}
	}

	/**
	 * Forget previews (tests).
	 */
	public static function reset(): void {
		self::$preview       = array();
		self::$preview_flags = array();
	}
}
