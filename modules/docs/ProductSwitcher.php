<?php
/**
 * Picks which product the admin screens work in.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Modules\Docs;

defined( 'ABSPATH' ) || exit;

final class ProductSwitcher {

	/**
	 * Hook registration.
	 */
	public static function init(): void {
		add_filter( 'docuknow_current_product', array( self::class, 'current' ) );
		add_filter( 'docuknow_product_bar', array( self::class, 'bar' ), 10, 4 );
		add_filter( 'docuknow_import_product', array( self::class, 'imported' ), 10, 2 );
	}

	/**
	 * The product in the address bar, else the one this user used last.
	 *
	 * @param mixed $fallback Product core would use.
	 */
	public static function current( $fallback ): int {
		$id   = isset( $_GET['product'] ) ? self::valid( absint( wp_unslash( $_GET['product'] ) ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- choosing what to look at changes nothing; remembering it below needs the nonce.
		$user = get_current_user_id();
		if ( $id ) {
			if ( $user && (int) get_user_meta( $user, Product::USER, true ) !== $id && self::switch_nonce_ok() ) {
				update_user_meta( $user, Product::USER, $id );
			}
			return $id;
		}
		$saved = $user ? self::valid( (int) get_user_meta( $user, Product::USER, true ) ) : 0;
		return $saved ? $saved : (int) $fallback;
	}

	/**
	 * Whether the address carries the nonce of the switch form or of an Open link.
	 */
	private static function switch_nonce_ok(): bool {
		$nonce = isset( $_GET['docuknow_switch'] ) ? sanitize_text_field( wp_unslash( $_GET['docuknow_switch'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- this is the nonce.
		return '' !== $nonce && (bool) wp_verify_nonce( $nonce, 'docuknow_switch_product' );
	}

	/**
	 * Product id when it exists, otherwise 0.
	 *
	 * @param int $id Product ID.
	 */
	private static function valid( int $id ): int {
		return ( $id && term_exists( $id, Product::TAX ) ) ? $id : 0;
	}

	/**
	 * A CSV row that names a product goes into that product (created when new).
	 *
	 * @param mixed  $fallback Product core would use.
	 * @param string $name     Product column of the row.
	 */
	public static function imported( $fallback, $name ) {
		return '' !== (string) $name ? (string) $name : $fallback;
	}

	/**
	 * Product switcher above the list screens.
	 *
	 * @param string $bar     Bar core would show.
	 * @param int    $product Product ID.
	 * @param string $slug    Page slug of the screen.
	 * @param string $chip    Shortcode chip, already escaped by core.
	 */
	public static function bar( $bar, $product, $slug, $chip ): string {
		$terms = get_terms(
			array(
				'taxonomy'   => Product::TAX,
				'hide_empty' => false,
				'orderby'    => 'name',
			)
		);
		if ( ! is_array( $terms ) || ! $terms ) {
			return (string) $bar;
		}
		$out = '<form class="dkc-crumb dkc-switch" method="get" action="' . esc_url( admin_url( 'admin.php' ) ) . '"><input type="hidden" name="page" value="' . esc_attr( (string) $slug ) . '" /><input type="hidden" name="docuknow_switch" value="' . esc_attr( wp_create_nonce( 'docuknow_switch_product' ) ) . '" /><label>' . esc_html__( 'Product', 'docuknow' ) . '<select name="product">';
		foreach ( $terms as $term ) {
			$out .= '<option value="' . esc_attr( (string) $term->term_id ) . '"' . selected( (int) $product, (int) $term->term_id, false ) . '>' . esc_html( $term->name ) . '</option>';
		}
		return $out . '</select></label><button type="submit" class="dk-btn dk-btn--outline">' . esc_html__( 'Switch', 'docuknow' ) . '</button>' . $chip . '<a href="' . esc_url( admin_url( 'admin.php?page=' . Product::SLUG ) ) . '">' . esc_html__( 'Manage products', 'docuknow' ) . '</a></form>';
	}
}
