<?php
/**
 * Design tokens: defaults (from the compact style guide), validation, CSS generation.
 *
 * A token set has the shape:
 *   array( 'shared' => [k=>v], 'light' => [k=>v], 'dark' => [k=>v], 'modules' => [ module => same shape without 'modules' ] )
 * Layers are merged in order, later layers win.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Core;

defined( 'ABSPATH' ) || exit;

final class Tokens {

	public const MODULES     = array( 'docs', 'kb', 'changelog', 'pricing' );
	public const USER_SHARED = array( 'font', 'font-heading', 'fs-text', 'cat-cols', 'fw-heading', 'lh-body', 'radius', 'radius-sm', 'radius-md', 'radius-lg', 'space' );

	/**
	 * Empty token set.
	 */
	public static function empty_set(): array {
		return array(
			'shared'  => array(),
			'light'   => array(),
			'dark'    => array(),
			'modules' => array(),
		);
	}

	/**
	 * Non-color tokens. Compact density is the default.
	 */
	public static function shared_defaults(): array {
		return array(
			'font'              => 'theme',
			'space'             => '4px',
			'radius'            => '8px',
			'radius-sm'         => '4px',
			'radius-md'         => '8px',
			'radius-lg'         => '12px',
			'fs-xs'             => '11px',
			'fs-sm'             => '12px',
			'fs-base'           => '14px',
			'fs-body'           => '14px',
			'fs-lg'             => '16px',
			'fs-xl'             => '18px',
			'fs-2xl'            => '20px',
			'fs-3xl'            => '24px',
			'fw-normal'         => '400',
			'fw-medium'         => '500',
			'fw-semibold'       => '600',
			'motion'            => '150ms',
			'shadow-sm'         => '0 1px 2px rgba(16,24,40,.05)',
			'control-h'         => '38px',
			'control-h-sm'      => '28px',
			'control-h-lg'      => '40px',
			'control-px'        => '14px',
			'control-fs'        => '13px',
			'control-gap'       => '6px',
			'badge-h'           => '24px',
			'badge-h-sm'        => '20px',
			'badge-px'          => '7px',
			'card-header-h'     => '56px',
			'card-px'           => '20px',
			'card-py'           => '16px',
			'card-pad'          => '20px',
			'table-head-h'      => '40px',
			'table-cell-px'     => '16px',
			'table-cell-py'     => '12px',
			'table-edge-px'     => '20px',
			'sidebar-w'         => '280px',
			'content-w'         => '760px',
		);
	}

	/**
	 * Light palette. Primary purple #7f3f98 (the DocuKnow logo color); link uses a darker purple for contrast.
	 */
	public static function light_defaults(): array {
		return array(
			'color-background'           => '#ffffff',
			'color-foreground'           => '#344054',
			'color-card'                 => '#ffffff',
			'color-card-foreground'      => '#344054',
			'color-muted'                => '#faf7fc',
			'color-muted-foreground'     => '#667085',
			'color-secondary'            => '#ffffff',
			'color-secondary-foreground' => '#344054',
			'color-accent'               => '#f6f0f9',
			'color-accent-foreground'    => '#5e2d73',
			'color-primary'              => '#7f3f98',
			'color-primary-foreground'   => '#ffffff',
			'color-primary-hover'        => '#6a3380',
			'color-link'                 => '#6b3483',
			'color-border'               => '#efe9f4',
			'color-input'                => '#d5cddc',
			'color-ring'                 => '#7f3f98',
			'color-destructive'          => '#dc2626',
			'color-badge-new'            => '#15803d',
			'color-badge-fixed'          => '#b45309',
			'color-badge-improved'       => '#027a48',
			'color-badge-removed'        => '#dc2626',
			'color-badge-primary-bg'     => '#f7f1fa',
			'color-badge-primary-border' => '#e3cfec',
			'color-badge-primary-fg'     => '#5e2d73',
			'color-tag-bg'               => '#f1e6f6',
			'color-tag-border'           => '#d8bde6',
			'color-tag-fg'               => '#5a2b6e',
			'color-pricing-highlight'    => '#7f3f98',
		);
	}

	/**
	 * Dark palette.
	 */
	public static function dark_defaults(): array {
		return array(
			'color-background'           => '#09090b',
			'color-foreground'           => '#fafafa',
			'color-card'                 => '#09090b',
			'color-card-foreground'      => '#fafafa',
			'color-muted'                => '#18181b',
			'color-muted-foreground'     => '#a1a1aa',
			'color-secondary'            => '#27272a',
			'color-secondary-foreground' => '#fafafa',
			'color-accent'               => '#27272a',
			'color-accent-foreground'    => '#fafafa',
			'color-primary'              => '#9b57b4',
			'color-primary-foreground'   => '#ffffff',
			'color-primary-hover'        => '#8a49a2',
			'color-link'                 => '#d2aee1',
			'color-border'               => '#27272a',
			'color-input'                => '#27272a',
			'color-ring'                 => '#b57fcb',
			'color-destructive'          => '#dc2626',
			'color-badge-new'            => '#4ade80',
			'color-badge-fixed'          => '#fbbf24',
			'color-badge-improved'       => '#32d583',
			'color-badge-removed'        => '#f87171',
			'color-badge-primary-bg'     => 'rgba(155,87,180,.18)',
			'color-badge-primary-border' => 'rgba(155,87,180,.35)',
			'color-badge-primary-fg'     => '#d2aee1',
			'color-tag-bg'               => 'rgba(155,87,180,.2)',
			'color-tag-border'           => 'rgba(155,87,180,.45)',
			'color-tag-fg'               => '#d2aee1',
			'color-pricing-highlight'    => '#9b57b4',
		);
	}

	/**
	 * Full defaults as one token set.
	 */
	public static function defaults(): array {
		return array(
			'shared'  => self::shared_defaults(),
			'light'   => self::light_defaults(),
			'dark'    => self::dark_defaults(),
			'modules' => array(),
		);
	}

	/**
	 * Names of all color tokens.
	 */
	public static function color_keys(): array {
		return array_keys( self::light_defaults() );
	}

	/**
	 * Comfortable density: every size goes up one 4px step. Compact is the default (no overrides).
	 */
	public static function density_set( string $density ): array {
		$set = self::empty_set();
		if ( 'comfortable' === $density ) {
			$set['shared'] = array(
				'fs-body'       => '15px',
				'control-fs'    => '14px',
				'control-h'     => '44px',
				'control-h-sm'  => '36px',
				'control-h-lg'  => '50px',
				'control-px'    => '16px',
				'badge-h'       => '28px',
				'badge-h-sm'    => '24px',
				'card-header-h' => '64px',
				'card-px'       => '24px',
				'card-py'       => '20px',
				'card-pad'      => '24px',
				'table-head-h'  => '48px',
				'table-cell-px' => '20px',
				'table-cell-py' => '16px',
				'table-edge-px' => '24px',
			);
		}
		return $set;
	}

	/**
	 * CSS font stack for a font choice.
	 */
	public static function font_stack( string $key ): string {
		$system = 'ui-sans-serif,system-ui,-apple-system,"Segoe UI",Roboto,Helvetica,Arial,sans-serif';
		switch ( $key ) {
			case 'inter':
				return '"Inter",' . $system;
			case 'system':
				return $system;
			case 'serif':
				return 'Georgia,"Times New Roman",Times,serif';
			case 'mono':
				return 'ui-monospace,SFMono-Regular,Menlo,Consolas,"Liberation Mono",monospace';
			default:
				if ( 0 === strpos( $key, 'custom:' ) ) {
					return substr( $key, 7 ) . ',' . $system;
				}
				return 'inherit';
		}
	}

	/**
	 * Validate and normalise one color. Returns '' when invalid.
	 *
	 * @param mixed $value Raw value (hex, rgb(), rgba(), hsl(), hsla()).
	 */
	public static function sanitize_color( $value ): string {
		if ( ! is_scalar( $value ) ) {
			return '';
		}
		$v = strtolower( trim( (string) $value ) );
		if ( preg_match( '/^#(?:[0-9a-f]{3,4}|[0-9a-f]{6}|[0-9a-f]{8})$/', $v ) ) {
			return $v;
		}
		$alpha = '(?:\s*[,\/]\s*(?:0|1|0?\.\d+|\d{1,3}%))?';
		if ( preg_match( '/^rgba?\(\s*(\d{1,3})\s*[, ]\s*(\d{1,3})\s*[, ]\s*(\d{1,3})' . $alpha . '\s*\)$/', $v, $m ) ) {
			return ( $m[1] <= 255 && $m[2] <= 255 && $m[3] <= 255 ) ? $v : '';
		}
		if ( preg_match( '/^hsla?\(\s*(\d{1,3}(?:\.\d+)?)(?:deg)?\s*[, ]\s*(\d{1,3}(?:\.\d+)?)%\s*[, ]\s*(\d{1,3}(?:\.\d+)?)%' . $alpha . '\s*\)$/', $v, $m ) ) {
			return ( $m[1] <= 360 && $m[2] <= 100 && $m[3] <= 100 ) ? $v : '';
		}
		return '';
	}

	/**
	 * Validate a non-color token value. Returns '' when invalid.
	 *
	 * @param string $key   Token name.
	 * @param mixed  $value Raw value.
	 */
	private static function shared_value( string $key, $value ): string {
		$value = is_scalar( $value ) ? trim( (string) $value ) : '';
		if ( 'font' === $key || 'font-heading' === $key ) {
			if ( in_array( $value, array( 'theme', 'inter', 'system', 'serif', 'mono' ), true ) ) {
				return $value;
			}
			return preg_match( '/^custom:[A-Za-z0-9 ,"\'\-]{1,100}$/', $value ) ? $value : '';
		}
		if ( 'cat-cols' === $key ) {
			return preg_match( '/^[1-4]$/', $value ) ? $value : '';
		}
		if ( 'lh-body' === $key ) {
			return preg_match( '/^(?:1(?:\.\d{1,2})?|2)$/', $value ) ? $value : '';
		}
		if ( 0 === strpos( $key, 'fw-' ) ) {
			return preg_match( '/^[1-9]00$/', $value ) ? $value : '';
		}
		if ( 'motion' === $key ) {
			return preg_match( '/^\d{1,4}ms$/', $value ) ? $value : '';
		}
		if ( 'shadow-sm' === $key ) {
			return in_array( $value, array( 'none', '0 1px 2px rgba(0,0,0,.05)' ), true ) ? $value : '';
		}
		return preg_match( '/^\d{1,4}(?:\.\d{1,2})?(?:px|rem)$/', $value ) ? $value : '';
	}

	/**
	 * Sanitize a token set from a pack file or the Theme page.
	 *
	 * @param mixed $raw  Raw token set.
	 * @param bool  $user True for Theme page input (fewer editable shared tokens, silent on unknown keys).
	 * @return array{set:array,errors:string[]}
	 */
	public static function sanitize_set( $raw, bool $user = false ): array {
		$errors = array();
		$set    = self::empty_set();
		if ( ! is_array( $raw ) ) {
			return array(
				'set'    => $set,
				'errors' => $errors,
			);
		}
		$base          = self::sanitize_block( $raw, 'tokens', $user, $errors );
		$set['shared'] = $base['shared'];
		$set['light']  = $base['light'];
		$set['dark']   = $base['dark'];

		$modules = isset( $raw['modules'] ) && is_array( $raw['modules'] ) ? $raw['modules'] : array();
		foreach ( $modules as $module => $block ) {
			$module = (string) $module;
			if ( ! in_array( $module, self::MODULES, true ) || ! is_array( $block ) ) {
				if ( ! $user ) {
					$errors[] = 'tokens.modules.' . $module . ': unknown module';
				}
				continue;
			}
			$clean = self::sanitize_block( $block, 'tokens.modules.' . $module, $user, $errors );
			if ( $clean['shared'] || $clean['light'] || $clean['dark'] ) {
				$set['modules'][ $module ] = $clean;
			}
		}
		return array(
			'set'    => $set,
			'errors' => $errors,
		);
	}

	/**
	 * Sanitize one shared/light/dark block.
	 *
	 * @param array  $in     Raw block.
	 * @param string $path   Path used in error messages.
	 * @param bool   $user   User mode.
	 * @param array  $errors Collected errors.
	 */
	private static function sanitize_block( array $in, string $path, bool $user, array &$errors ): array {
		$out            = array(
			'shared' => array(),
			'light'  => array(),
			'dark'   => array(),
		);
		$allowed_shared = $user ? self::USER_SHARED : array_keys( self::shared_defaults() );
		$shared         = isset( $in['shared'] ) && is_array( $in['shared'] ) ? $in['shared'] : array();
		foreach ( array( 'font' => 'font_custom', 'font-heading' => 'font_heading_custom' ) as $fk => $ck ) {
			if ( isset( $shared[ $fk ] ) && 'custom' === $shared[ $fk ] ) {
				$stack = isset( $shared[ $ck ] ) && is_scalar( $shared[ $ck ] ) ? trim( (string) $shared[ $ck ] ) : '';
				if ( preg_match( '/^[A-Za-z0-9 ,"\'\-]{1,100}$/', $stack ) ) {
					$shared[ $fk ] = 'custom:' . $stack;
				} else {
					unset( $shared[ $fk ] );
				}
			}
			unset( $shared[ $ck ] );
		}
		foreach ( $shared as $key => $value ) {
			$key = (string) $key;
			if ( ! in_array( $key, $allowed_shared, true ) ) {
				if ( ! $user ) {
					$errors[] = $path . '.shared.' . $key . ': unknown token';
				}
				continue;
			}
			if ( ! is_scalar( $value ) || '' === trim( (string) $value ) ) {
				continue;
			}
			$clean = self::shared_value( $key, $value );
			if ( '' === $clean ) {
				$errors[] = $path . '.shared.' . $key . ': invalid value';
				continue;
			}
			$out['shared'][ $key ] = $clean;
		}
		foreach ( array( 'light', 'dark' ) as $scheme ) {
			$colors = isset( $in[ $scheme ] ) && is_array( $in[ $scheme ] ) ? $in[ $scheme ] : array();
			foreach ( $colors as $key => $value ) {
				$key = (string) $key;
				if ( ! in_array( $key, self::color_keys(), true ) ) {
					if ( ! $user ) {
						$errors[] = $path . '.' . $scheme . '.' . $key . ': unknown token';
					}
					continue;
				}
				if ( ! is_scalar( $value ) || '' === trim( (string) $value ) ) {
					continue;
				}
				$clean = self::sanitize_color( $value );
				if ( '' === $clean ) {
					$errors[] = $path . '.' . $scheme . '.' . $key . ': invalid color';
					continue;
				}
				$out[ $scheme ][ $key ] = $clean;
			}
		}
		return $out;
	}

	/**
	 * Merge layers into one flat map for a scheme (and optionally a module).
	 *
	 * @param array       $layers Token sets, later wins.
	 * @param string      $scheme 'light' or 'dark'.
	 * @param string|null $module Module id or null for site-wide.
	 */
	public static function resolve( array $layers, string $scheme, ?string $module = null ): array {
		$out = array();
		foreach ( $layers as $layer ) {
			$out = array_merge( $out, (array) ( $layer['shared'] ?? array() ), (array) ( $layer[ $scheme ] ?? array() ) );
			if ( null !== $module && isset( $layer['modules'][ $module ] ) ) {
				$block = $layer['modules'][ $module ];
				$out   = array_merge( $out, (array) ( $block['shared'] ?? array() ), (array) ( $block[ $scheme ] ?? array() ) );
			}
		}
		return $out;
	}

	/**
	 * Generate the CSS variables for all layers.
	 * Order matters: base light, module light, base dark, module dark (dark rules reset any light leak).
	 *
	 * @param array $layers Token sets.
	 */
	public static function css( array $layers ): string {
		$light = self::resolve( $layers, 'light' );
		$dark  = self::resolve( $layers, 'dark' );

		$modules = array();
		foreach ( $layers as $layer ) {
			foreach ( array_keys( (array) ( $layer['modules'] ?? array() ) ) as $module ) {
				if ( in_array( $module, self::MODULES, true ) ) {
					$modules[ $module ] = true;
				}
			}
		}

		$module_light = array();
		$module_dark  = array();
		foreach ( array_keys( $modules ) as $module ) {
			$ml           = self::resolve( $layers, 'light', $module );
			$md           = self::resolve( $layers, 'dark', $module );
			$light_diff   = array_diff_assoc( $ml, $light );
			$keys         = array_unique( array_merge( array_keys( array_diff_assoc( $md, $dark ) ), array_keys( $light_diff ) ) );
			$dark_diff    = array_intersect_key( $md, array_flip( $keys ) );
			if ( $light_diff ) {
				$module_light[ $module ] = $light_diff;
			}
			if ( $dark_diff ) {
				$module_dark[ $module ] = $dark_diff;
			}
		}

		$out = '.dk{' . self::decl( $light ) . '}';
		foreach ( $module_light as $module => $vars ) {
			$out .= '.dk[data-dk-module="' . $module . '"]{' . self::decl( $vars ) . '}';
		}
		$base_dark = array_diff_assoc( $dark, $light );
		if ( $base_dark ) {
			$out .= '.dk[data-dk-scheme="dark"]{' . self::decl( $base_dark ) . '}';
			$out .= '@media (prefers-color-scheme:dark){.dk[data-dk-scheme="auto"][data-dk-scheme-fixed]{' . self::decl( $base_dark ) . '}}';
		}
		foreach ( $module_dark as $module => $vars ) {
			$out .= '.dk[data-dk-scheme="dark"][data-dk-module="' . $module . '"]{' . self::decl( $vars ) . '}';
			$out .= '@media (prefers-color-scheme:dark){.dk[data-dk-scheme="auto"][data-dk-scheme-fixed][data-dk-module="' . $module . '"]{' . self::decl( $vars ) . '}}';
		}
		return $out;
	}

	/**
	 * Turn a flat map into CSS declarations.
	 *
	 * @param array $vars Token map.
	 */
	private static function decl( array $vars ): string {
		$css = '';
		foreach ( $vars as $key => $value ) {
			$name  = 'font' === $key ? 'font-family' : $key;
			$value = ( 'font' === $key || 'font-heading' === $key ) ? self::font_stack( (string) $value ) : (string) $value;
			$css  .= '--dk-' . $name . ':' . str_replace( array( ';', '{', '}', '<', '>' ), '', $value ) . ';';
		}
		return $css;
	}
}
