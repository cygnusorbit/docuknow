<?php
/**
 * Icons. One small set of icons, drawn from the chosen source: DocuKnow's own inline SVG (default),
 * Font Awesome Free classes (the site must load Font Awesome), or a Font Awesome Kit (Pro).
 *
 * @package DocuKnow
 */

namespace DocuKnow\Core;

defined( 'ABSPATH' ) || exit;

final class Icons {

	public const SOURCES = array( 'builtin', 'fa-free', 'kit' );

	/**
	 * Inner SVG shapes on a 24 x 24 grid, stroked with currentColor.
	 */
	private const SHAPES = array(
		'check'      => '<path d="M20 6 9 17l-5-5"/>',
		'x'          => '<path d="M18 6 6 18M6 6l12 12"/>',
		'search'     => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
		'thumb-up'   => '<path d="M7 11v9H4v-9zM7 11l4-8c1.6 0 2.6 1.1 2.6 2.6V9H19a2 2 0 0 1 2 2.3l-1.2 6.5A2 2 0 0 1 17.8 19H7"/>',
		'thumb-down' => '<g transform="rotate(180 12 12)"><path d="M7 11v9H4v-9zM7 11l4-8c1.6 0 2.6 1.1 2.6 2.6V9H19a2 2 0 0 1 2 2.3l-1.2 6.5A2 2 0 0 1 17.8 19H7"/></g>',
		'copy'       => '<rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15V6a2 2 0 0 1 2-2h9"/>',
		'moon'       => '<path d="M20 14.5A8 8 0 0 1 9.5 4 8 8 0 1 0 20 14.5z"/>',
		'printer'    => '<path d="M7 9V3h10v6M7 17H5a2 2 0 0 1-2-2v-4a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v4a2 2 0 0 1-2 2h-2"/><path d="M7 14h10v7H7z"/>',
		'folder'     => '<path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>',
		'layers'     => '<path d="m12 3 9 5-9 5-9-5z"/><path d="m3 13 9 5 9-5"/>',
		'file'       => '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5M9 13h6M9 17h6"/>',
		'arrow-right' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
		'clock'      => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
		'chevron-right' => '<path d="m9 6 6 6-6 6"/>',
		'plus'       => '<path d="M12 5v14M5 12h14"/>',
		'grid'       => '<rect x="4" y="4" width="7" height="7" rx="1"/><rect x="13" y="4" width="7" height="7" rx="1"/><rect x="4" y="13" width="7" height="7" rx="1"/><rect x="13" y="13" width="7" height="7" rx="1"/>',
		'list'       => '<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>',
		'dots'       => '<path d="M5 12h.01M12 12h.01M19 12h.01"/>',
		'bolt'       => '<path d="M13 2 4 14h7l-1 8 9-12h-7z"/>',
		'tag'        => '<path d="M3 12V4h8l10 10-8 8z"/><circle cx="7.5" cy="8.5" r="1"/>',
		'cog'        => '<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3M5 5l2 2M17 17l2 2M5 19l2-2M17 7l2-2"/>',
		'trash' => '<path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/>',
		'edit' => '<path d="M4 20h4L19 9l-4-4L4 16zM13.5 6.5l4 4"/>',
		'sun' => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M2 12h2M20 12h2M5 5l1.5 1.5M17.5 17.5 19 19M5 19l1.5-1.5M17.5 6.5 19 5"/>',
		'book' => '<path d="M4 5a2 2 0 0 1 2-2h13v16H6a2 2 0 0 0-2 2zM4 19a2 2 0 0 1 2-2h13"/>',
		'users' => '<circle cx="9" cy="8" r="3"/><path d="M3 20a6 6 0 0 1 12 0M16 5a3 3 0 0 1 0 6M18 20a6 6 0 0 0-3-5"/>',
		'life' => '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="3.5"/><path d="m5.6 5.6 3.9 3.9M14.5 14.5l3.9 3.9M18.4 5.6l-3.9 3.9M9.5 14.5l-3.9 3.9"/>',
		'heart' => '<path d="M12 20s-8-5-8-11a4.5 4.5 0 0 1 8-2.5A4.5 4.5 0 0 1 20 9c0 6-8 11-8 11z"/>',
		'refresh' => '<path d="M20 11a8 8 0 0 0-14-4L4 9M4 5v4h4M4 13a8 8 0 0 0 14 4l2-2M20 19v-4h-4"/>',
	);

	/**
	 * Font Awesome class for each icon.
	 */
	private const FA = array(
		'check'      => 'fa-check',
		'clock'      => 'fa-clock',
		'x'          => 'fa-xmark',
		'search'     => 'fa-magnifying-glass',
		'thumb-up'   => 'fa-thumbs-up',
		'thumb-down' => 'fa-thumbs-down',
		'copy'       => 'fa-copy',
		'moon'       => 'fa-moon',
		'printer'    => 'fa-print',
		'folder'     => 'fa-folder',
		'layers'     => 'fa-layer-group',
		'file'       => 'fa-file-lines',
		'arrow-right' => 'fa-arrow-right',
		'chevron-right' => 'fa-chevron-right',
		'plus'       => 'fa-plus',
		'grid'       => 'fa-table-cells-large',
		'list'       => 'fa-list',
		'dots'       => 'fa-ellipsis',
		'bolt'       => 'fa-bolt',
		'tag'        => 'fa-tag',
		'cog'        => 'fa-gear',
		'trash' => 'fa-trash-can',
		'edit' => 'fa-pen-to-square',
		'sun' => 'fa-sun',
		'book' => 'fa-book',
		'users' => 'fa-users',
		'life' => 'fa-life-ring',
		'heart' => 'fa-heart',
		'refresh' => 'fa-rotate',
	);

	/**
	 * Icon names.
	 *
	 * @return string[]
	 */
	public static function names(): array {
		return array_keys( self::SHAPES );
	}

	/**
	 * The source in use. A Kit needs Pro; without it the built-in icons are used.
	 */
	public static function source(): string {
		$source = (string) Settings::get( 'icon_source' );
		if ( 'kit' === $source && ! License::can( 'fa_kit' ) ) {
			return 'builtin';
		}
		return in_array( $source, self::SOURCES, true ) ? $source : 'builtin';
	}

	/**
	 * Markup for one icon (decorative: it always sits next to text or inside a labelled control).
	 *
	 * @param string $name Icon name.
	 */
	public static function get( string $name ): string {
		if ( ! isset( self::SHAPES[ $name ] ) ) {
			return '';
		}
		if ( 'builtin' !== self::source() ) {
			return '<i class="dk-icon dk-icon--fa fa-solid ' . esc_attr( self::FA[ $name ] ) . '" aria-hidden="true"></i>';
		}
		return '<svg class="dk-icon" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . self::SHAPES[ $name ] . '</svg>';
	}
}
