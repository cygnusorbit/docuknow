<?php
/**
 * HTML to Markdown for the AI-ready copy of a doc. Plain functions, no WordPress needed, so it is tested on its own.
 * Handles headings, paragraphs, lists (nested), links, images, emphasis, code and code blocks, quotes and simple tables.
 * Scripts, styles and embeds are dropped.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Modules\Docs;

defined( 'ABSPATH' ) || exit;

final class Markdown {

	/**
	 * Convert HTML.
	 *
	 * @param string $html HTML.
	 */
	public static function from_html( string $html ): string {
		if ( '' === trim( $html ) ) {
			return '';
		}
		$prev = libxml_use_internal_errors( true );
		$dom  = new \DOMDocument();
		$dom->loadHTML( '<?xml encoding="UTF-8"><div>' . $html . '</div>', LIBXML_HTML_NODEFDTD | LIBXML_HTML_NOIMPLIED );
		libxml_clear_errors();
		libxml_use_internal_errors( $prev );
		$root = $dom->getElementsByTagName( 'div' )->item( 0 );
		if ( ! $root ) {
			return '';
		}
		$out = self::children( $root );
		$out = (string) preg_replace( "/[ \t]+\n/", "\n", $out );
		$out = (string) preg_replace( "/\n{3,}/", "\n\n", $out );
		return trim( $out ) . "\n";
	}

	/**
	 * Render all children of a node.
	 *
	 * @param \DOMNode $node Parent.
	 */
	private static function children( \DOMNode $node ): string {
		$out = '';
		foreach ( $node->childNodes as $child ) {
			$out .= self::node( $child );
		}
		return $out;
	}

	/**
	 * Inline text of a node: block markers collapse to spaces.
	 *
	 * @param \DOMNode $node Node.
	 */
	private static function inline( \DOMNode $node ): string {
		return trim( (string) preg_replace( '/\s+/', ' ', self::children( $node ) ) );
	}

	/**
	 * Render one node.
	 *
	 * @param \DOMNode $n Node.
	 */
	private static function node( \DOMNode $n ): string {
		if ( XML_TEXT_NODE === $n->nodeType || XML_CDATA_SECTION_NODE === $n->nodeType ) {
			return (string) preg_replace( '/\s+/', ' ', (string) $n->nodeValue );
		}
		if ( XML_ELEMENT_NODE !== $n->nodeType ) {
			return '';
		}
		$name = strtolower( $n->nodeName );
		switch ( $name ) {
			case 'script':
			case 'style':
			case 'iframe':
			case 'noscript':
			case 'svg':
			case 'form':
			case 'button':
				return '';
			case 'h1':
			case 'h2':
			case 'h3':
			case 'h4':
			case 'h5':
			case 'h6':
				$text = self::inline( $n );
				return '' === $text ? '' : "\n\n" . str_repeat( '#', (int) substr( $name, 1 ) ) . ' ' . $text . "\n\n";
			case 'p':
			case 'figure':
			case 'figcaption':
			case 'section':
			case 'article':
			case 'aside':
			case 'header':
			case 'footer':
			case 'nav':
				return "\n\n" . trim( self::children( $n ) ) . "\n\n";
			case 'div':
				return "\n" . trim( self::children( $n ) ) . "\n";
			case 'br':
				return "  \n";
			case 'hr':
				return "\n\n---\n\n";
			case 'strong':
			case 'b':
				$text = self::inline( $n );
				return '' === $text ? '' : '**' . $text . '**';
			case 'em':
			case 'i':
				$text = self::inline( $n );
				return '' === $text ? '' : '*' . $text . '*';
			case 'code':
				$text = (string) $n->textContent;
				return '' === trim( $text ) ? '' : '`' . str_replace( '`', "'", trim( $text ) ) . '`';
			case 'pre':
				return self::pre( $n );
			case 'a':
				return self::link( $n );
			case 'img':
				$src = trim( (string) $n->getAttribute( 'src' ) );
				if ( '' === $src || ! self::safe_url( $src ) ) {
					return '';
				}
				return '![' . str_replace( array( '[', ']' ), '', (string) $n->getAttribute( 'alt' ) ) . '](' . $src . ')';
			case 'ul':
			case 'ol':
				return "\n\n" . rtrim( self::list_items( $n, 'ol' === $name, 0 ) ) . "\n\n";
			case 'blockquote':
				$text  = trim( self::children( $n ) );
				$lines = explode( "\n", (string) preg_replace( "/\n{3,}/", "\n\n", $text ) );
				return "\n\n" . implode( "\n", array_map( static function ( string $l ): string { return rtrim( '> ' . $l ); }, $lines ) ) . "\n\n";
			case 'table':
				return self::table( $n );
			default:
				return self::children( $n );
		}
	}

	/**
	 * Code block, with the language from a class such as language-php.
	 *
	 * @param \DOMNode $n The pre element.
	 */
	private static function pre( \DOMNode $n ): string {
		$lang = '';
		if ( $n instanceof \DOMElement ) {
			foreach ( $n->getElementsByTagName( 'code' ) as $code ) {
				if ( preg_match( '/(?:language|lang)-([a-z0-9+#-]+)/i', (string) $code->getAttribute( 'class' ), $m ) ) {
					$lang = strtolower( $m[1] );
				}
				break;
			}
		}
		$text = rtrim( (string) $n->textContent, "\n" );
		$text = ltrim( $text, "\n" );
		$fence = false !== strpos( $text, '```' ) ? '````' : '```';
		return "\n\n" . $fence . $lang . "\n" . $text . "\n" . $fence . "\n\n";
	}

	/**
	 * Link; unsafe schemes keep the text only.
	 *
	 * @param \DOMNode $n Anchor.
	 */
	private static function link( \DOMNode $n ): string {
		$text = self::inline( $n );
		$href = $n instanceof \DOMElement ? trim( $n->getAttribute( 'href' ) ) : '';
		if ( '' === $text ) {
			return '';
		}
		if ( '' === $href || ! self::safe_url( $href ) ) {
			return $text;
		}
		return '[' . $text . '](' . str_replace( ' ', '%20', $href ) . ')';
	}

	/**
	 * Only web, mail and relative links survive.
	 *
	 * @param string $url URL.
	 */
	public static function safe_url( string $url ): bool {
		if ( preg_match( '#^([a-z][a-z0-9+.-]*):#i', $url, $m ) ) {
			return in_array( strtolower( $m[1] ), array( 'http', 'https', 'mailto' ), true );
		}
		return true;
	}

	/**
	 * Items of a list; nested lists indent.
	 *
	 * @param \DOMNode $list    ul or ol.
	 * @param bool     $ordered Ordered list.
	 * @param int      $depth   Nesting depth.
	 */
	private static function list_items( \DOMNode $list, bool $ordered, int $depth ): string {
		$out = '';
		$i   = 0;
		$pad = str_repeat( '   ', $depth );
		foreach ( $list->childNodes as $li ) {
			if ( XML_ELEMENT_NODE !== $li->nodeType || 'li' !== strtolower( $li->nodeName ) ) {
				continue;
			}
			++$i;
			$text   = '';
			$nested = '';
			foreach ( $li->childNodes as $c ) {
				$cn = XML_ELEMENT_NODE === $c->nodeType ? strtolower( $c->nodeName ) : '';
				if ( 'ul' === $cn || 'ol' === $cn ) {
					$nested .= "\n" . rtrim( self::list_items( $c, 'ol' === $cn, $depth + 1 ) );
				} else {
					$text .= self::node( $c );
				}
			}
			$text = trim( (string) preg_replace( '/\s+/', ' ', $text ) );
			$out .= $pad . ( $ordered ? $i . '. ' : '- ' ) . $text . $nested . "\n";
		}
		return $out;
	}

	/**
	 * Simple table: first row is the header.
	 *
	 * @param \DOMNode $table Table element.
	 */
	private static function table( \DOMNode $table ): string {
		$rows = array();
		if ( $table instanceof \DOMElement ) {
			foreach ( $table->getElementsByTagName( 'tr' ) as $tr ) {
				$cells = array();
				foreach ( $tr->childNodes as $cell ) {
					if ( XML_ELEMENT_NODE === $cell->nodeType && in_array( strtolower( $cell->nodeName ), array( 'td', 'th' ), true ) ) {
						$cells[] = str_replace( '|', '\\|', self::inline( $cell ) );
					}
				}
				if ( $cells ) {
					$rows[] = $cells;
				}
			}
		}
		if ( ! $rows ) {
			return '';
		}
		$cols = max( array_map( 'count', $rows ) );
		$line = static function ( array $cells ) use ( $cols ): string {
			$cells = array_pad( $cells, $cols, '' );
			return '| ' . implode( ' | ', $cells ) . ' |';
		};
		$out = $line( $rows[0] ) . "\n| " . implode( ' | ', array_fill( 0, $cols, '---' ) ) . " |\n";
		foreach ( array_slice( $rows, 1 ) as $row ) {
			$out .= $line( $row ) . "\n";
		}
		return "\n\n" . $out . "\n";
	}
}
