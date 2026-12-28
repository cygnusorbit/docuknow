<?php
/**
 * A product can have its own theme (series). Its pages use that series for layout, icon and colours;
 * a product without one follows the series chosen in Templates.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Core;

use DocuKnow\Core\Layout\Library;

defined( 'ABSPATH' ) || exit;

final class ProductTheme {

	public const META = 'docuknow_series';
	public const TAX  = 'docuknow_product';

	/**
	 * Series of a product ('' = follow the site).
	 *
	 * @param int $product Product ID.
	 */
	public static function get( int $product ): string {
		if ( $product < 1 ) {
			return '';
		}
		$id     = (string) get_term_meta( $product, self::META, true );
		$series = '' === $id ? null : Series::get( $id );
		return null !== $series && Series::usable( $series ) ? $series['id'] : '';
	}

	/**
	 * Save the series of a product. Unknown or locked series mean "follow the site".
	 *
	 * @param int    $product Product ID.
	 * @param string $id      Series id or ''.
	 */
	public static function set( int $product, string $id ): void {
		$series = '' === $id ? null : Series::get( $id );
		update_term_meta( $product, self::META, null !== $series && Series::usable( $series ) ? $series['id'] : '' );
	}

	/**
	 * Product of a doc, release or other post (0 = none).
	 *
	 * @param int $post_id Post ID.
	 */
	public static function of_post( int $post_id ): int {
		$ids = wp_get_object_terms( $post_id, self::TAX, array( 'fields' => 'ids' ) );
		return ( is_array( $ids ) && $ids ) ? (int) $ids[0] : 0;
	}

	/**
	 * Render with the product's series. A series already forced (shortcode attribute, preview) wins.
	 *
	 * @param int      $product Product ID.
	 * @param callable $render  Returns the HTML.
	 */
	public static function apply( int $product, callable $render ): string {
		$id = self::get( $product );
		if ( '' === $id || Series::previewing() ) {
			return (string) $render();
		}
		// Build the site-wide CSS first, so it is not made while this product's series is active.
		Assets::enqueue();
		$html = self::with_series(
			$id,
			static function () use ( $render ): string {
				$out = (string) $render();
				foreach ( Tokens::MODULES as $module ) {
					Library::enqueue_style( $module );
				}
				return $out;
			}
		);
		return '' === $html ? '' : '<div class="dk-series-scope dk-pt--' . esc_attr( $id ) . '">' . $html . '</div>';
	}

	/**
	 * Run a callback with every module shown in one series.
	 *
	 * @param string   $id Series id.
	 * @param callable $fn Callback.
	 * @return mixed
	 */
	private static function with_series( string $id, callable $fn ) {
		foreach ( Tokens::MODULES as $module ) {
			$fn = static function () use ( $module, $id, $fn ) {
				return Series::with_preview( $module, $id, $fn );
			};
		}
		return $fn();
	}

	/**
	 * Colour variables for every series a product uses, limited to that product's wrapper.
	 */
	public static function css(): string {
		if ( ! function_exists( 'get_terms' ) || ! taxonomy_exists( self::TAX ) || Series::previewing() ) {
			return '';
		}
		$products = get_terms(
			array(
				'taxonomy'   => self::TAX,
				'hide_empty' => false,
				'fields'     => 'ids',
			)
		);
		$used = array();
		foreach ( is_array( $products ) ? $products : array() as $product ) {
			$id = self::get( (int) $product );
			if ( '' !== $id ) {
				$used[ $id ] = true;
			}
		}
		$out = '';
		foreach ( array_keys( $used ) as $id ) {
			$css  = (string) self::with_series(
				(string) $id,
				static function (): string {
					return Tokens::css( Theme::layers() );
				}
			);
			$out .= (string) preg_replace( '/(^|[{}])\.dk(?=[\[{])/', '$1.dk-series-scope.dk-pt--' . $id . ' .dk', $css );
		}
		return $out;
	}

	/**
	 * Theme dropdown of the product panel.
	 */
	public static function field(): string {
		$out = '<p><label>' . esc_html__( 'Theme', 'docuknow' ) . '<select name="theme"><option value="">' . esc_html__( 'Site default', 'docuknow' ) . '</option>';
		foreach ( Series::all() as $id => $series ) {
			if ( Series::usable( $series ) ) {
				$out .= '<option value="' . esc_attr( (string) $id ) . '">' . esc_html( $series['name'] ) . '</option>';
			}
		}
		return $out . '</select></label></p>';
	}

	/**
	 * Short note shown in the product list.
	 *
	 * @param int $product Product ID.
	 */
	public static function note( int $product ): string {
		$series = Series::get( self::get( $product ) );
		/* translators: %s: theme name. */
		return null === $series ? '' : '<br /><span class="dkc-desc">' . esc_html( sprintf( __( 'Theme: %s', 'docuknow' ), $series['name'] ) ) . '</span>';
	}
}
