<?php
/**
 * Plugin settings: one option, sanitized on save.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Core;

defined( 'ABSPATH' ) || exit;

final class Settings {

	public const OPTION = 'docuknow_settings';
	public const GROUP  = 'docuknow';

	/**
	 * Hook registration.
	 */
	public static function init(): void {
		add_action( 'admin_init', array( self::class, 'register' ) );
	}

	/**
	 * Register the option with the Settings API.
	 */
	public static function register(): void {
		register_setting(
			self::GROUP,
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( self::class, 'sanitize' ),
				'default'           => self::defaults(),
				'show_in_rest'      => false,
			)
		);
	}

	/**
	 * Default values.
	 */
	public static function defaults(): array {
		return array(
			'pack'         => 'default',
			'density'      => 'compact',
			'scheme'       => 'light',
			'icon_source'  => 'builtin',
			'scheme_toggle' => 0,
			'admin_dark'   => 0,
			'theme_type'   => 1,
			'link_underline' => 0,
			'open_subcats' => 0,
			'docs_masonry' => 0,
			'recent_per_page' => 5,
			'delete_data'  => 0,
			'tokens'       => Tokens::empty_set(),
			'module_theme' => array(),
			'module_layout' => array(),
			'layout_order' => array(),
			'help_cards'   => array(),
			'admin_design' => array(),
		);
	}

	/**
	 * Read all settings (merged with defaults) or one key.
	 *
	 * @param string|null $key Setting name.
	 * @return mixed
	 */
	public static function get( ?string $key = null ) {
		$stored = get_option( self::OPTION, array() );
		$all    = array_merge( self::defaults(), is_array( $stored ) ? $stored : array() );
		if ( null === $key ) {
			return $all;
		}
		return $all[ $key ] ?? null;
	}

	/**
	 * Color tokens the Backend Design tab can override.
	 */
	public const ADMIN_COLORS = array( 'color-primary', 'color-primary-foreground', 'color-foreground', 'color-muted-foreground', 'color-border', 'color-divider', 'color-input', 'color-link' );

	/**
	 * Sanitize the Backend Design values (admin screens only). Empty values are dropped.
	 *
	 * @param mixed $raw Submitted value.
	 */
	public static function sanitize_admin_design( $raw ): array {
		$raw = is_array( $raw ) ? $raw : array();
		$out = array();
		foreach ( self::ADMIN_COLORS as $key ) {
			$value = isset( $raw['colors'][ $key ] ) ? Tokens::sanitize_color( $raw['colors'][ $key ] ) : '';
			if ( '' !== $value ) {
				$out['colors'][ $key ] = $value;
			}
		}
		$font = isset( $raw['font'] ) ? sanitize_key( (string) $raw['font'] ) : '';
		if ( in_array( $font, array( 'system', 'inter', 'wp' ), true ) ) {
			$out['font'] = $font;
		}
		$size = isset( $raw['size'] ) ? (int) $raw['size'] : 0;
		if ( $size >= 12 && $size <= 16 ) {
			$out['size'] = $size;
		}
		if ( isset( $raw['radius'] ) && '' !== trim( (string) $raw['radius'] ) ) {
			$radius = (int) $raw['radius'];
			if ( $radius >= 0 && $radius <= 16 ) {
				$out['radius'] = $radius;
			}
		}
		return $out;
	}

	/**
	 * Sanitize the whole option. Unknown keys are dropped.
	 *
	 * @param mixed $raw Submitted value.
	 */
	public static function sanitize( $raw ): array {
		$raw = is_array( $raw ) ? $raw : array();
		$old = self::get();
		$out = self::defaults();

		$pack         = isset( $raw['pack'] ) ? sanitize_key( (string) $raw['pack'] ) : $old['pack'];
		$known        = Packs::all( true );
		$out['pack']  = isset( $known[ $pack ] ) ? $pack : ( isset( $known[ $old['pack'] ] ) ? $old['pack'] : 'default' );

		$out['density'] = isset( $raw['density'] ) && in_array( $raw['density'], array( 'compact', 'comfortable' ), true ) ? $raw['density'] : 'compact';
		$out['scheme']  = isset( $raw['scheme'] ) && in_array( $raw['scheme'], array( 'auto', 'light', 'dark' ), true ) ? $raw['scheme'] : 'light';

		$icons = isset( $raw['icon_source'] ) ? (string) $raw['icon_source'] : 'builtin';
		if ( 'kit' === $icons && ! License::can( 'fa_kit' ) ) {
			$icons = 'builtin';
		}
		$out['icon_source'] = in_array( $icons, array( 'builtin', 'fa-free', 'kit' ), true ) ? $icons : 'builtin';
		$out['scheme_toggle'] = empty( $raw['scheme_toggle'] ) ? 0 : 1;
		$out['delete_data'] = empty( $raw['delete_data'] ) ? 0 : 1;
		$out['theme_type']  = isset( $raw['theme_type'] ) ? ( empty( $raw['theme_type'] ) ? 0 : 1 ) : (int) $old['theme_type'];
		$out['link_underline'] = isset( $raw['link_underline'] ) ? ( empty( $raw['link_underline'] ) ? 0 : 1 ) : (int) $old['link_underline'];
		$out['open_subcats'] = isset( $raw['open_subcats'] ) ? ( empty( $raw['open_subcats'] ) ? 0 : 1 ) : (int) $old['open_subcats'];
		$out['docs_masonry'] = isset( $raw['docs_masonry'] ) ? ( empty( $raw['docs_masonry'] ) ? 0 : 1 ) : (int) $old['docs_masonry'];
		$out['recent_per_page'] = isset( $raw['recent_per_page'] ) ? max( 0, min( 50, (int) $raw['recent_per_page'] ) ) : (int) $old['recent_per_page'];
		$out['admin_dark']  = isset( $raw['admin_dark'] ) ? ( empty( $raw['admin_dark'] ) ? 0 : 1 ) : (int) $old['admin_dark'];

		$result        = Tokens::sanitize_set( $raw['tokens'] ?? array(), true );
		$out['tokens'] = $result['set'];
		foreach ( $result['errors'] as $message ) {
			add_settings_error(
				self::OPTION,
				'docuknow_token',
				/* translators: %s: technical description of the rejected value. */
				sprintf( esc_html__( 'A theme value was ignored: %s', 'docuknow' ), esc_html( $message ) ),
				'warning'
			);
		}

		foreach ( array( 'module_theme', 'module_layout' ) as $field ) {
			$out[ $field ] = array();
			$list          = isset( $raw[ $field ] ) && is_array( $raw[ $field ] ) ? $raw[ $field ] : array();
			foreach ( $list as $module => $pack_id ) {
				$pack_id = sanitize_key( (string) $pack_id );
				if ( in_array( $module, Tokens::MODULES, true ) && '' !== $pack_id && isset( $known[ $pack_id ] ) ) {
					$out[ $field ][ $module ] = $pack_id;
				}
			}
		}
		$out['layout_order'] = array();
		$order               = isset( $raw['layout_order'] ) && is_array( $raw['layout_order'] ) ? $raw['layout_order'] : array();
		foreach ( Tokens::MODULES as $module ) {
			$names = isset( $order[ $module ] ) ? \DocuKnow\Core\Layout\Choices::clean( $module, $order[ $module ] ) : array();
			if ( $names ) {
				$out['layout_order'][ $module ] = $names;
			}
		}
		$out['help_cards'] = isset( $raw['help_cards'] ) ? \DocuKnow\Core\Admin\HelpCards::sanitize( $raw['help_cards'] ) : ( is_array( $old['help_cards'] ) ? $old['help_cards'] : array() );
		$out['admin_design'] = isset( $raw['admin_design'] ) ? self::sanitize_admin_design( $raw['admin_design'] ) : ( is_array( $old['admin_design'] ?? null ) ? $old['admin_design'] : array() );
		static $noticed = false;
		if ( ! $noticed ) {
			$noticed = true;
			add_settings_error( self::OPTION, 'docuknow_saved', esc_html__( 'Settings saved.', 'docuknow' ), 'success' );
		}
		return $out;
	}
}
