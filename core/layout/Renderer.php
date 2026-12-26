<?php
/**
 * The one renderer. Blocks, shortcodes, the Theme page preview and (later) the Designer and
 * Elementor widgets all call this, so what you see while editing is what visitors get.
 * Per-node sizes and frames are emitted as scoped CSS rules, never as inline style attributes.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Core\Layout;

use DocuKnow\Core\Assets;
use DocuKnow\Core\Icons;
use DocuKnow\Core\Settings;
use DocuKnow\Core\Packs;
use DocuKnow\Core\ProductTheme;
use DocuKnow\Core\Tokens;

defined( 'ABSPATH' ) || exit;

final class Renderer {

	/**
	 * Render a module with the active pack's layout, wrapped for the token CSS.
	 *
	 * @param string $module Module id (docs, kb, changelog, pricing).
	 * @param array  $args   Arguments from the block or shortcode.
	 * @param bool   $sample Show labelled sample content when the module is empty.
	 */
	public static function module( string $module, array $args = array(), bool $sample = false ): string {
		if ( ! $sample && empty( $args['product'] ) && empty( $args['kb'] ) && empty( $args['widget'] ) ) {
			$picked = \DocuKnow\Core\ProductPicker::gate(
				$module,
				static function ( string $slug ) use ( $module, $args ): string {
					return self::module( $module, array( 'product' => $slug ) + $args );
				}
			);
			if ( null !== $picked ) {
				return $picked;
			}
		}
		return ProductTheme::apply(
			self::product_of( $args ),
			static function () use ( $module, $args, $sample ): string {
				return self::build_module( $module, $args, $sample );
			}
		);
	}

	/**
	 * Product being shown: the "product" argument, else the product shortcode around the output.
	 *
	 * @param array $args Arguments from the block or shortcode.
	 */
	private static function product_of( array $args ): int {
		$id = \DocuKnow\Modules\Docs\Product::slug_id( (string) ( $args['product'] ?? '' ) );
		return $id ? $id : \DocuKnow\Modules\Docs\Product::context( false );
	}

	/**
	 * Build the module markup in whatever series is current.
	 */
	private static function build_module( string $module, array $args, bool $sample ): string {
		$module = in_array( $module, Tokens::MODULES, true ) ? $module : 'docs';
		$tree   = Packs::layout_for( $module );
		$ctx    = array(
			'module' => $module,
			'args'   => $args,
			'sample' => $sample,
		);
		$css    = array();
		$html   = self::render( $tree, $ctx, $css );

		if ( class_exists( Assets::class ) ) {
			Assets::enqueue();
			Assets::add_inline( implode( '', $css ) );
			Library::enqueue_style( $module );
		}
		$scheme = (string) apply_filters( 'docuknow_scheme', 'auto' );
		$scheme = in_array( $scheme, array( 'auto', 'light', 'dark' ), true ) ? $scheme : 'auto';

		return '<div class="dk dk-layout alignwide dk-module--' . esc_attr( $module ) . esc_attr( ( '' !== Library::css_class( $module ) ? ' ' : '' ) . Library::css_class( $module ) ) . '" data-dk-scheme="' . esc_attr( $scheme ) . '" data-dk-module="' . esc_attr( $module ) . '">' . self::scheme_toggle() . $html . '</div>';
	}

	/**
	 * Render one registered component (for example "docs.search") on its own, with the same wrapper
	 * and tokens as a full module. Used by the Elementor widgets.
	 *
	 * @param string $name   Component name.
	 * @param array  $args   Arguments, such as the knowledge base slug.
	 * @param bool   $sample Show labelled sample content when empty.
	 */
	public static function component( string $name, array $args = array(), bool $sample = false ): string {
		return ProductTheme::apply(
			self::product_of( $args ),
			static function () use ( $name, $args, $sample ): string {
				return self::build_component( $name, $args, $sample );
			}
		);
	}

	/**
	 * Build the component markup in whatever series is current.
	 */
	private static function build_component( string $name, array $args, bool $sample ): string {
		$module = (string) strtok( $name, '.' );
		$module = in_array( $module, Tokens::MODULES, true ) ? $module : 'docs';
		$html   = Components::render(
			$name,
			array(),
			array(
				'module' => $module,
				'args'   => $args,
				'sample' => $sample,
			)
		);
		if ( '' === $html ) {
			return '';
		}
		if ( class_exists( Assets::class ) ) {
			Assets::enqueue();
		}
		$scheme = (string) apply_filters( 'docuknow_scheme', 'auto' );
		$scheme = in_array( $scheme, array( 'auto', 'light', 'dark' ), true ) ? $scheme : 'auto';

		return '<div class="dk dk-layout dk-module--' . esc_attr( $module ) . '" data-dk-scheme="' . esc_attr( $scheme ) . '" data-dk-module="' . esc_attr( $module ) . '"><div class="dk-comp dk-comp--' . esc_attr( str_replace( '.', '-', $name ) ) . '">' . $html . '</div></div>';
	}

	/**
	 * The visitor dark-mode switch, when the owner turned it on in the Theme page.
	 */
	private static function scheme_toggle(): string {
		// P149: no visitor dark-mode switch on the frontend.
		return '';
		// phpcs:ignore Squiz.PHP.NonExecutableCode.Unreachable -- kept for reference.
		Assets::script( 'scheme' );
		return '<div class="dk-scheme"><label class="dk-switch-row">' . Icons::get( 'moon' ) . '<span>' . esc_html__( 'Dark mode', 'docuknow' ) . '</span><input type="checkbox" class="dk-switch" role="switch" data-dk-scheme-toggle /></label></div>';
	}

	/**
	 * Render a validated tree. Scoped CSS rules are collected in $css.
	 *
	 * @param array $tree Layout tree.
	 * @param array $ctx  Render context.
	 * @param array $css  Collected CSS rules (by reference).
	 */
	public static function render( array $tree, array $ctx = array(), array &$css = array() ): string {
		return self::node( $tree, $ctx, $css, 'grid' );
	}

	/**
	 * Tags and attributes the output uses, for wp_kses on echo.
	 */
	public static function allowed_html(): array {
		$common = array(
			'class'      => true,
			'id'         => true,
			'role'       => true,
			'aria-label' => true,
			'data-*'     => true,
			'hidden'     => true,
		);
		return array(
			'div'     => $common,
			'section' => $common,
			'article' => $common,
			'time'    => $common + array( 'datetime' => true ),
			'header'  => $common,
			'footer'  => $common,
			'aside'   => $common,
			'nav'     => $common,
			'span'    => $common,
			'p'       => $common,
			'h2'      => $common,
			'h3'      => $common,
			'h4'      => $common,
			'ul'      => $common,
			'ol'      => $common,
			'li'      => $common,
			'a'       => $common + array(
				'href'  => true,
				'title' => true,
			),
			'label'   => $common + array( 'for' => true ),
			'form'    => $common + array(
				'method' => true,
				'action' => true,
			),
			'input'   => $common + array(
				'type'        => true,
				'name'        => true,
				'value'       => true,
				'placeholder' => true,
				'aria-label'  => true,
				'checked'     => true,
			),
			'button'  => $common + array(
				'type' => true,
			),
			'i'       => array(
				'class'       => true,
				'aria-hidden' => true,
			),
			'svg'     => array(
				'class'           => true,
				'viewbox'         => true,
				'width'           => true,
				'height'          => true,
				'fill'            => true,
				'stroke'          => true,
				'stroke-width'    => true,
				'stroke-linecap'  => true,
				'stroke-linejoin' => true,
				'aria-hidden'     => true,
				'focusable'       => true,
			),
			'path'    => array(
				'd' => true,
			),
			'circle'  => array(
				'cx' => true,
				'cy' => true,
				'r'  => true,
			),
			'rect'    => array(
				'x'      => true,
				'y'      => true,
				'width'  => true,
				'height' => true,
				'rx'     => true,
			),
			'g'       => array(
				'transform' => true,
			),
		);
	}

	/**
	 * Render one node.
	 *
	 * @param array  $node        Node.
	 * @param array  $ctx         Render context.
	 * @param array  $css         CSS rules.
	 * @param string $parent_mode Parent layout mode.
	 */
	private static function node( array $node, array $ctx, array &$css, string $parent_mode ): string {
		$type = (string) ( $node['type'] ?? '' );
		$id   = (string) ( $node['id'] ?? '' );
		if ( ! preg_match( '/^[a-z0-9_-]{1,40}$/', $id ) ) {
			return '';
		}
		$classes = array( 'dk-n-' . $id ) + array();
		foreach ( (array) ( $node['hide'] ?? array() ) as $device => $hidden ) {
			if ( true === $hidden && in_array( $device, Tree::DEVICES, true ) ) {
				$classes[] = 'dk-hide-' . $device;
			}
		}

		switch ( $type ) {
			case 'page':
				return '<div class="' . esc_attr( implode( ' ', array_merge( array( 'dk-page' ), $classes ) ) ) . '">' . self::children( $node, $ctx, $css, 'grid' ) . '</div>';

			case 'region':
				return self::container( $node, $ctx, $css, 'region', $classes );

			case 'row':
				$inner = self::children( $node, $ctx, $css, 'grid' );
				return '<div class="' . esc_attr( implode( ' ', array_merge( array( 'dk-row' ), $classes ) ) ) . '">' . $inner . '</div>';

			case 'column':
				self::span_rule( $node, $id, $css );
				return self::container( $node, $ctx, $css, 'column', $classes );

			case 'component':
				$name = (string) ( $node['component'] ?? '' );
				$html = Components::render( $name, (array) ( $node['props'] ?? array() ), $ctx );
				if ( '' === $html ) {
					return '';
				}
				return '<div class="' . esc_attr( implode( ' ', array_merge( array( 'dk-comp', 'dk-comp--' . str_replace( '.', '-', $name ) ), $classes ) ) ) . '">' . $html . '</div>';
		}
		return '';
	}

	/**
	 * Region or column: grid children flow normally, free children are placed by frame.
	 */
	private static function container( array $node, array $ctx, array &$css, string $kind, array $classes ): string {
		$id   = (string) $node['id'];
		$mode = Tree::mode_of( $node );
		if ( 'region' === $kind ) {
			$name = in_array( $node['region'] ?? '', Tree::REGIONS, true ) ? (string) $node['region'] : 'main';
			$tags = array(
				'header'  => 'header',
				'sidebar' => 'aside',
				'aside'   => 'aside',
				'footer'  => 'footer',
			);
			$tag     = $tags[ $name ] ?? 'div';
			$classes = array_merge( array( 'dk-region', 'dk-region--' . $name ), $classes );
		} else {
			$tag     = 'div';
			$classes = array_merge( array( 'dk-col' ), $classes );
		}

		if ( 'free' === $mode ) {
			$inner     = self::free_children( $node, $ctx, $css );
			$classes[] = 'dk-free';
			if ( ! self::has_mobile_frames( $node ) ) {
				$classes[] = 'dk-free--stack';
			}
			$css[ 'h-' . $id ] = '.dk-n-' . $id . '{--dk-free-h:' . self::free_height( $node ) . '}';
		} else {
			$inner = self::children( $node, $ctx, $css, 'grid' );
		}
		return '<' . $tag . ' class="' . esc_attr( implode( ' ', $classes ) ) . '">' . $inner . '</' . $tag . '>';
	}

	/**
	 * Render children in order.
	 */
	private static function children( array $node, array $ctx, array &$css, string $mode ): string {
		$html = '';
		foreach ( (array) ( $node['children'] ?? array() ) as $child ) {
			if ( is_array( $child ) ) {
				$html .= self::node( $child, $ctx, $css, $mode );
			}
		}
		return $html;
	}

	/**
	 * Free children: sorted by layer (z) so reading order and keyboard order follow the layers.
	 */
	private static function free_children( array $node, array $ctx, array &$css ): string {
		$children = array_values(
			array_filter(
				(array) ( $node['children'] ?? array() ),
				static function ( $child ): bool {
					return is_array( $child ) && isset( $child['frame'] ) && Tree::frame_ok( $child['frame'] );
				}
			)
		);
		usort(
			$children,
			static function ( array $a, array $b ): int {
				return $a['frame']['z'] <=> $b['frame']['z'];
			}
		);
		$html = '';
		foreach ( $children as $child ) {
			$id = (string) ( $child['id'] ?? '' );
			if ( ! preg_match( '/^[a-z0-9_-]{1,40}$/', $id ) ) {
				continue;
			}
			$css[ 'f-' . $id ] = self::frame_rule( $child, $id );
			$html             .= '<div class="dk-free__item dk-f-' . esc_attr( $id ) . '">' . self::node( $child, $ctx, $css, 'free' ) . '</div>';
		}
		return $html;
	}

	/**
	 * CSS variables for a free item: desktop frame plus tablet and mobile overrides (ints only).
	 */
	private static function frame_rule( array $child, string $id ): string {
		$decl = self::frame_vars( $child['frame'], '' );
		foreach ( array(
			'tablet' => '-t',
			'mobile' => '-m',
		) as $device => $suffix ) {
			$frame = $child['device'][ $device ]['frame'] ?? null;
			if ( null !== $frame && Tree::frame_ok( $frame ) ) {
				$decl .= self::frame_vars( $frame, $suffix );
			}
		}
		return '.dk-f-' . $id . '{' . $decl . '}';
	}

	/**
	 * Frame to CSS variables.
	 *
	 * @param array  $frame  Validated frame.
	 * @param string $suffix '' desktop, '-t' tablet, '-m' mobile.
	 */
	private static function frame_vars( array $frame, string $suffix ): string {
		$out = '';
		foreach ( array( 'x', 'y', 'w', 'h', 'z' ) as $key ) {
			$out .= '--' . $key . $suffix . ':' . (int) $frame[ $key ] . ';';
		}
		return $out;
	}

	/**
	 * Whether any child has a mobile frame (otherwise the canvas stacks on phones).
	 */
	private static function has_mobile_frames( array $node ): bool {
		foreach ( (array) ( $node['children'] ?? array() ) as $child ) {
			if ( is_array( $child ) && isset( $child['device']['mobile']['frame'] ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Height of a free canvas: the lowest bottom edge of its children.
	 */
	private static function free_height( array $node ): int {
		$height = 0;
		foreach ( (array) ( $node['children'] ?? array() ) as $child ) {
			if ( is_array( $child ) && isset( $child['frame'] ) && Tree::frame_ok( $child['frame'] ) ) {
				$height = max( $height, (int) $child['frame']['y'] + (int) $child['frame']['h'] );
			}
		}
		return $height;
	}

	/**
	 * Column span rule: desktop, tablet (inherits desktop), mobile (defaults to full width).
	 */
	private static function span_rule( array $node, string $id, array &$css ): void {
		if ( ! isset( $node['span'] ) ) {
			return;
		}
		$span = $node['span'];
		if ( is_int( $span ) ) {
			$span = array( 'desktop' => $span );
		}
		if ( ! is_array( $span ) ) {
			return;
		}
		$map  = array(
			'desktop' => '--dk-span-d',
			'tablet'  => '--dk-span-t',
			'mobile'  => '--dk-span-m',
		);
		$decl = '';
		foreach ( $map as $device => $var ) {
			$value = $span[ $device ] ?? ( $node['device'][ $device ]['span'] ?? null );
			if ( is_int( $value ) && $value >= 1 && $value <= 12 ) {
				$decl .= $var . ':' . $value . ';';
			}
		}
		if ( '' !== $decl ) {
			$css[ 's-' . $id ] = '.dk-n-' . $id . '{' . $decl . '}';
		}
	}
}
