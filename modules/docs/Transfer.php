<?php
/**
 * Import and export format for docs (CSV and XML). Pure functions, no WordPress calls.
 * A row has: title, content, excerpt, status, kb, categories (separated by "|"), menu_order.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Modules\Docs;

defined( 'ABSPATH' ) || exit;

final class Transfer {

	public const COLUMNS = array( 'title', 'content', 'excerpt', 'status', 'kb', 'categories', 'menu_order' );
	public const MAX_ROWS = 500;

	/**
	 * Stop spreadsheets from running a cell as a formula.
	 *
	 * @param string $cell Cell text.
	 */
	public static function guard_cell( string $cell ): string {
		return '' !== $cell && false !== strpos( "=+-@\t\r", $cell[0] ) ? "'" . $cell : $cell;
	}

	/**
	 * Undo guard_cell.
	 *
	 * @param string $cell Cell text.
	 */
	public static function unguard_cell( string $cell ): string {
		return strlen( $cell ) > 1 && "'" === $cell[0] && false !== strpos( "=+-@\t\r", $cell[1] ) ? substr( $cell, 1 ) : $cell;
	}

	/**
	 * Rows to CSV text.
	 *
	 * @param array<int,array<string,string>> $rows    Rows.
	 * @param string[]                        $columns Column names, in order.
	 */
	public static function to_csv( array $rows, array $columns = self::COLUMNS ): string {
		$h = fopen( 'php://temp', 'r+' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- in-memory stream, not a file.
		if ( false === $h ) {
			return '';
		}
		fputcsv( $h, $columns, ',', '"', '\\' );
		foreach ( $rows as $row ) {
			$line = array();
			foreach ( $columns as $col ) {
				$line[] = self::guard_cell( (string) ( $row[ $col ] ?? '' ) );
			}
			fputcsv( $h, $line, ',', '"', '\\' );
		}
		rewind( $h );
		$out = (string) stream_get_contents( $h );
		fclose( $h ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- in-memory stream, not a file.
		return $out;
	}

	/**
	 * CSV text to rows. Unknown columns are ignored; a header row is required.
	 *
	 * @param string   $csv     CSV text.
	 * @param string[] $columns Known column names.
	 * @return array<int,array<string,string>>
	 */
	public static function from_csv( string $csv, array $columns = self::COLUMNS ): array {
		$csv = (string) preg_replace( '/^\xEF\xBB\xBF/', '', $csv );
		$h   = fopen( 'php://temp', 'r+' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- in-memory stream, not a file.
		if ( false === $h ) {
			return array();
		}
		fwrite( $h, $csv ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- in-memory stream, not a file.
		rewind( $h );
		$head = fgetcsv( $h, 0, ',', '"', '\\' );
		$rows = array();
		if ( ! is_array( $head ) ) {
			fclose( $h ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- in-memory stream, not a file.
			return array();
		}
		$head = array_map( 'strtolower', array_map( 'trim', array_map( 'strval', $head ) ) );
		while ( count( $rows ) < self::MAX_ROWS && false !== ( $line = fgetcsv( $h, 0, ',', '"', '\\' ) ) ) { // phpcs:ignore WordPress.CodeAnalysis.AssignmentInCondition.FoundInWhileCondition -- standard fgetcsv loop.
			if ( array( null ) === $line ) {
				continue;
			}
			$row = array();
			foreach ( $head as $i => $name ) {
				if ( in_array( $name, $columns, true ) && isset( $line[ $i ] ) ) {
					$row[ $name ] = self::unguard_cell( (string) $line[ $i ] );
				}
			}
			if ( isset( $row['title'] ) && '' !== trim( $row['title'] ) ) {
				$rows[] = $row;
			}
		}
		fclose( $h ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- in-memory stream, not a file.
		return $rows;
	}

	/**
	 * Rows to XML text.
	 *
	 * @param array<int,array<string,string>> $rows     Rows.
	 * @param string[]                        $columns  Column names, in order.
	 * @param string                          $item_tag Element name of one row.
	 */
	public static function to_xml( array $rows, array $columns = self::COLUMNS, string $item_tag = 'doc' ): string {
		$doc               = new \DOMDocument( '1.0', 'UTF-8' );
		$doc->formatOutput = true; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- DOM API.
		$root              = $doc->appendChild( $doc->createElement( 'docuknow' ) );
		foreach ( $rows as $row ) {
			$item = $root->appendChild( $doc->createElement( $item_tag ) );
			foreach ( $columns as $col ) {
				$el = $item->appendChild( $doc->createElement( $col ) );
				$el->appendChild( $doc->createCDATASection( str_replace( ']]>', ']]]]><![CDATA[>', (string) ( $row[ $col ] ?? '' ) ) ) );
			}
		}
		return (string) $doc->saveXML();
	}

	/**
	 * XML text to rows. DTDs and external entities are refused.
	 *
	 * @param string   $xml      XML text.
	 * @param string[] $columns  Known column names.
	 * @param string   $item_tag Element name of one row.
	 * @return array<int,array<string,string>>
	 */
	public static function from_xml( string $xml, array $columns = self::COLUMNS, string $item_tag = 'doc' ): array {
		if ( '' === $xml || false !== stripos( $xml, '<!DOCTYPE' ) || false !== stripos( $xml, '<!ENTITY' ) ) {
			return array();
		}
		$previous = libxml_use_internal_errors( true );
		$doc      = new \DOMDocument();
		$ok       = $doc->loadXML( $xml, LIBXML_NONET );
		libxml_clear_errors();
		libxml_use_internal_errors( $previous );
		if ( ! $ok || ! $doc->documentElement || 'docuknow' !== $doc->documentElement->nodeName ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- DOM API.
			return array();
		}
		$rows = array();
		foreach ( $doc->getElementsByTagName( $item_tag ) as $item ) {
			if ( count( $rows ) >= self::MAX_ROWS ) {
				break;
			}
			$row = array();
			foreach ( $item->childNodes as $child ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- DOM API.
				if ( in_array( $child->nodeName, $columns, true ) ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- DOM API.
					$row[ $child->nodeName ] = (string) $child->textContent; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- DOM API.
				}
			}
			if ( isset( $row['title'] ) && '' !== trim( $row['title'] ) ) {
				$rows[] = $row;
			}
		}
		return $rows;
	}
}
