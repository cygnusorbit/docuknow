<?php
/**
 * Theme composition. Connects settings, the active pack and the token engine through filters,
 * so Assets, Packs and the renderer never depend on Settings directly.
 *
 * Layer order, later wins: defaults, pack, per-module pack themes (Pro), density, user choices.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Core;

defined( 'ABSPATH' ) || exit;

final class Theme {

	/**
	 * Hook registration.
	 */
	public static function init(): void {
		add_filter( 'docuknow_inline_css', array( self::class, 'css' ) );
		add_filter( 'docuknow_scheme', array( self::class, 'scheme' ) );
		add_filter( 'docuknow_active_pack', array( self::class, 'active_pack' ) );
		add_filter( 'docuknow_layout_pack_id', array( self::class, 'layout_pack' ), 10, 2 );
	}

	/**
	 * Active pack id from settings.
	 *
	 * @param string $id Default id.
	 */
	public static function active_pack( $id ): string {
		$pack = Settings::get( 'pack' );
		return is_string( $pack ) && '' !== $pack ? $pack : (string) $id;
	}

	/**
	 * Color scheme for wrappers: auto, light or dark.
	 *
	 * @param string $scheme Default scheme.
	 */
	public static function scheme( $scheme ): string {
		// P149: the public templates are light only; there is no dark mode on the frontend.
		return 'light';
	}

	/**
	 * Per-module layout pack (Pro). Returns '' when not set or not allowed.
	 *
	 * @param string $id     Default id.
	 * @param string $module Module id.
	 */
	public static function layout_pack( $id, $module = '' ): string {
		if ( ! License::can( 'pack_overrides' ) ) {
			return (string) $id;
		}
		$map = (array) Settings::get( 'module_layout' );
		return isset( $map[ $module ] ) ? (string) $map[ $module ] : (string) $id;
	}

	/**
	 * Token layers for the current site.
	 *
	 * @param bool $with_user Include the owner's own choices.
	 */
	public static function layers( bool $with_user = true ): array {
		$layers = array( Tokens::defaults() );

		$pack = Packs::active();
		if ( null !== $pack ) {
			$layers[] = $pack['tokens'];
		}

		if ( License::can( 'pack_overrides' ) ) {
			foreach ( (array) Settings::get( 'module_theme' ) as $module => $pack_id ) {
				$themed = Packs::get( (string) $pack_id );
				if ( null !== $themed && in_array( $module, Tokens::MODULES, true ) ) {
					$layers[] = array_merge(
						Tokens::empty_set(),
						array(
							'modules' => array(
								$module => array(
									'shared' => $themed['tokens']['shared'],
									'light'  => $themed['tokens']['light'],
									'dark'   => $themed['tokens']['dark'],
								),
							),
						)
					);
				}
			}
		}

		list( $series_before, $series_after ) = Series::token_layers();
		$layers[] = $series_before;
		$layers[] = Tokens::density_set( (string) Settings::get( 'density' ) );
		if ( $with_user ) {
			$layers[] = array_merge( Tokens::empty_set(), (array) Settings::get( 'tokens' ) );
		}
		$layers[] = $series_after;
		return $layers;
	}

	/**
	 * Category box columns chosen in Frontend Design (1 to 4). Empty when the template decides.
	 * Fewer columns on narrow screens: 4 and 3 become 2, then 1.
	 */
	private static function columns_css(): string {
		$tokens = (array) Settings::get( 'tokens' );
		$cols   = (string) ( $tokens['shared']['cat-cols'] ?? '' );
		if ( ! preg_match( '/^[1-4]$/', $cols ) ) {
			return '';
		}
		$sel = '.dk .dk-catgrid';
		$css = $sel . '{grid-template-columns:repeat(' . $cols . ',minmax(0,1fr));}';
		if ( (int) $cols > 2 ) {
			$css .= '@media (max-width:900px){' . $sel . '{grid-template-columns:repeat(2,minmax(0,1fr));}}';
		}
		if ( (int) $cols > 1 ) {
			$css .= '@media (max-width:600px){' . $sel . '{grid-template-columns:minmax(0,1fr);}}';
		}
		return $css;
	}

	/**
	 * Token CSS for the front end and the Theme page preview.
	 *
	 * @param string $css CSS so far.
	 */
	public static function css( $css = '' ): string {
		return (string) $css . Tokens::css( self::layers() ) . ProductTheme::css() . self::columns_css() . ( Settings::get( 'link_underline' ) ? '.dk a:not(.dk-btn):not(.dk-card):hover{text-decoration:underline}' : '' );
	}
}
