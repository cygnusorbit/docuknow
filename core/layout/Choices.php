<?php
/**
 * Components each module can place, and the simple linear layouts built from an owner's chosen order.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Core\Layout;

defined( 'ABSPATH' ) || exit;

final class Choices {

	/**
	 * Component names per module, in default order.
	 *
	 * @return array<string,string[]>
	 */
	public static function all(): array {
		return array(
			'docs'      => array( 'docs.search', 'docs.categories', 'docs.list' ),
			'kb'        => array( 'docs.search', 'kb.grid', 'docs.list' ),
			'changelog' => array( 'changelog.list' ),
			'pricing'   => array( 'pricing.plans' ),
		);
	}

	/**
	 * Keep only known components of a module, once each, in the given order.
	 *
	 * @param string $module Module id.
	 * @param mixed  $list   Submitted list.
	 * @return string[]
	 */
	public static function clean( string $module, $list ): array {
		$allowed = self::all()[ $module ] ?? array();
		$out     = array();
		foreach ( is_array( $list ) ? $list : array() as $name ) {
			if ( is_string( $name ) && in_array( $name, $allowed, true ) && ! in_array( $name, $out, true ) ) {
				$out[] = $name;
			}
		}
		return $out;
	}

	/**
	 * A layout tree with the components stacked in one column.
	 *
	 * @param string[] $names Component names.
	 */
	public static function tree( array $names ): array {
		$children = array();
		foreach ( array_values( $names ) as $i => $name ) {
			$children[] = array(
				'id'        => 'lc-' . $i,
				'type'      => 'component',
				'component' => $name,
			);
		}
		return array(
			'id'       => 'page',
			'type'     => 'page',
			'children' => array(
				array(
					'id'       => 'main',
					'type'     => 'region',
					'region'   => 'main',
					'children' => $children,
				),
			),
		);
	}
}
