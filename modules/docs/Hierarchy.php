<?php
/**
 * Category hierarchy for the front end.
 * A parent lists only its own docs; children nest inside it. Counts include the whole subtree,
 * and a doc that sits in two categories is counted once at the parent.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Modules\Docs;

defined( 'ABSPATH' ) || exit;

final class Hierarchy {

	private const MAX_DEPTH = 8;

	/**
	 * Saved category order (docuknow_order), then name. 0 (no category) goes last.
	 *
	 * @param int $a Term id.
	 * @param int $b Term id.
	 */
	public static function compare( int $a, int $b ): int {
		if ( ! $a || ! $b ) {
			return ( $a ? 0 : 1 ) <=> ( $b ? 0 : 1 );
		}
		$order = (int) get_term_meta( $a, 'docuknow_order', true ) <=> (int) get_term_meta( $b, 'docuknow_order', true );
		if ( $order ) {
			return $order;
		}
		$x = get_term( $a );
		$y = get_term( $b );
		return strnatcasecmp( $x->name ?? '', $y->name ?? '' );
	}

	/**
	 * Build the nested tree.
	 *
	 * @param array[] $terms        Each: id (int), parent (int), name (string), url (string).
	 * @param array   $docs_by_term term id => list of docs, each: id (int), title (string), url (string).
	 * @param bool    $prune        Drop categories with no docs anywhere inside them.
	 * @return array[] Root nodes. Each: id, name, url, docs, children, total.
	 */
	public static function build( array $terms, array $docs_by_term, bool $prune = true ): array {
		$by_id = array();
		foreach ( $terms as $term ) {
			$by_id[ (int) $term['id'] ] = $term;
		}
		$children = array();
		foreach ( $by_id as $id => $term ) {
			$parent = (int) $term['parent'];
			if ( $parent === $id || ! isset( $by_id[ $parent ] ) ) {
				$parent = 0; // Missing or self parent: show as a root instead of losing it.
			}
			$children[ $parent ][] = $id;
		}
		$roots = array();
		foreach ( $children[0] ?? array() as $id ) {
			$node = self::node( $id, $by_id, $children, $docs_by_term, 1, array( $id => true ) );
			if ( null !== $node ) {
				$roots[] = $node;
			}
		}
		return $prune ? self::prune( $roots ) : $roots;
	}

	/**
	 * Build one node and its subtree.
	 *
	 * @param int   $id           Term id.
	 * @param array $by_id        Terms by id.
	 * @param array $children     Child ids by parent id.
	 * @param array $docs_by_term Docs by term id.
	 * @param int   $depth        Current depth.
	 * @param array $path         Ids on the way down (cycle guard).
	 */
	private static function node( int $id, array $by_id, array $children, array $docs_by_term, int $depth, array $path ): ?array {
		$term = $by_id[ $id ];
		$own  = array();
		foreach ( (array) ( $docs_by_term[ $id ] ?? array() ) as $doc ) {
			$own[ (int) $doc['id'] ] = $doc; // One entry per doc id.
		}
		$node = array(
			'id'       => $id,
			'name'     => (string) $term['name'],
			'url'      => (string) ( $term['url'] ?? '' ),
			'docs'     => array_values( $own ),
			'children' => array(),
			'total'    => 0,
		);
		$seen = array_keys( $own );
		if ( $depth < self::MAX_DEPTH ) {
			foreach ( $children[ $id ] ?? array() as $child_id ) {
				if ( isset( $path[ $child_id ] ) ) {
					continue; // Cycle.
				}
				$child = self::node( $child_id, $by_id, $children, $docs_by_term, $depth + 1, $path + array( $child_id => true ) );
				if ( null !== $child ) {
					$node['children'][] = $child;
					$seen               = array_merge( $seen, $child['_ids'] );
				}
			}
		}
		$seen          = array_values( array_unique( $seen ) );
		$node['total'] = count( $seen );
		$node['_ids']  = $seen;
		return $node;
	}

	/**
	 * Remove empty branches and the internal id lists.
	 *
	 * @param array[] $nodes Nodes.
	 * @return array[]
	 */
	private static function prune( array $nodes ): array {
		$out = array();
		foreach ( $nodes as $node ) {
			$node['children'] = self::prune( $node['children'] );
			unset( $node['_ids'] );
			if ( $node['total'] > 0 ) {
				$out[] = $node;
			}
		}
		return $out;
	}
}
