<?php
/**
 * Find and replace for the Documentation screen: preview the matches, tick the docs, replace.
 * Only visible text is changed. HTML tags, block comments, shortcodes, script and style are never touched,
 * and code blocks are skipped unless asked for. The replacement is plain text. Earlier versions stay in revisions.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Modules\Docs;

use DocuKnow\Core\Admin\Ui;
use DocuKnow\Core\Assets;

defined( 'ABSPATH' ) || exit;

final class FindReplace {

	public const ANCHOR = 'dk-find-replace';

	private const NONCE = 'docuknow_find_replace';

	private const LIMIT = 500;

	/**
	 * Hook registration (admin only).
	 */
	public static function init(): void {
		if ( ! is_admin() ) {
			return;
		}
		add_action( 'admin_enqueue_scripts', array( self::class, 'enqueue' ) );
		add_action( 'wp_ajax_docuknow_fr_preview', array( self::class, 'preview' ) );
		add_action( 'wp_ajax_docuknow_fr_apply', array( self::class, 'apply' ) );
	}

	/**
	 * Load the panel script and styles on the Documentation screen only.
	 *
	 * @param string $hook Admin page hook.
	 */
	public static function enqueue( $hook ): void {
		if ( 'docuknow_page_' . Board::SLUG !== $hook || ! Product::current() ) {
			return;
		}
		wp_enqueue_style( 'docuknow-find-replace', DOCUKNOW_URL . 'assets/css/find-replace.css', array(), Assets::ver( 'assets/css/find-replace.css' ) );
		wp_enqueue_script( 'docuknow-find-replace', DOCUKNOW_URL . 'assets/js/find-replace.js', array(), Assets::ver( 'assets/js/find-replace.js' ), true );
		wp_localize_script(
			'docuknow-find-replace',
			'dkFr',
			array(
				'ajax'    => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( self::NONCE ),
				'product' => Product::current(),
				'i18n'    => array(
					'needFind'   => __( 'Enter the word or phrase to find.', 'docuknow' ),
					'working'    => __( 'Working...', 'docuknow' ),
					'preview'    => __( 'Preview', 'docuknow' ),
					'found'      => __( 'Matches found: {n}. Docs affected: {m}.', 'docuknow' ),
					'none'       => __( 'Nothing found. Check the spelling, or turn off Match case and Whole words only.', 'docuknow' ),
					'truncated'  => __( 'Only the first 500 docs were searched. Narrow it down with a category.', 'docuknow' ),
					'selectAll'  => __( 'Select all', 'docuknow' ),
					'replaceBtn' => __( 'Replace in selected docs ({m})', 'docuknow' ),
					'confirm'    => __( 'Replace in {m} docs? Earlier versions stay in each doc\'s revisions.', 'docuknow' ),
					'done'       => __( 'Done. Matches replaced: {n}. Docs changed: {m}.', 'docuknow' ),
					'failed'     => __( 'Docs that could not be saved: {n}.', 'docuknow' ),
					'reload'     => __( 'Reload the page', 'docuknow' ),
					'title'      => __( 'Title', 'docuknow' ),
					'matches'    => __( 'Matches: {n}', 'docuknow' ),
					'showing'    => __( 'Showing {a}-{b} of {n}', 'docuknow' ),
					'perPage'    => __( 'Rows per page', 'docuknow' ),
					'prev'       => __( 'Previous', 'docuknow' ),
					'next'       => __( 'Next', 'docuknow' ),
					'selected'   => __( '{n} of {m} selected', 'docuknow' ),
					'error'      => __( 'Something went wrong. Reload the page and try again.', 'docuknow' ),
				),
			)
		);
	}

	/**
	 * The panel itself (hidden until the Find and replace button is used).
	 *
	 * @param int $product Product ID.
	 */
	public static function panel( int $product ): void {
		$ids = Product::term_ids( Components::TAX_CAT, $product );
		echo '<section class="dkx-card dkfr" id="' . esc_attr( self::ANCHOR ) . '" aria-labelledby="dkfr-title" hidden>';
		echo '<header class="dkfr__head"><h2 id="dkfr-title">' . esc_html__( 'Find and replace', 'docuknow' ) . '</h2><button type="button" class="dk-btn dk-btn--outline" data-dkfr-close>' . esc_html__( 'Close', 'docuknow' ) . '</button></header>';
		echo '<p class="dkfr__intro">' . esc_html__( 'Search the docs of this product, check the preview, then replace. The replacement is plain text. Earlier versions stay in each doc\'s revisions.', 'docuknow' ) . '</p>';
		echo '<div class="dkfr__form"><div class="dkfr__fields">';
		echo '<label for="dkfr-find"><span>' . esc_html__( 'Find', 'docuknow' ) . '</span><input type="text" id="dkfr-find" name="find" maxlength="200" autocomplete="off" /></label>';
		echo '<label for="dkfr-replace"><span>' . esc_html__( 'Replace with', 'docuknow' ) . '</span><input type="text" id="dkfr-replace" name="replace" maxlength="500" autocomplete="off" /></label>';
		echo '<label for="dkfr-cat"><span>' . esc_html__( 'Category', 'docuknow' ) . '</span>';
		echo wp_dropdown_categories( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- core builds and escapes the select.
			array(
				'taxonomy'        => Components::TAX_CAT,
				'name'            => 'cat',
				'id'              => 'dkfr-cat',
				'show_option_all' => __( 'All categories', 'docuknow' ),
				'hide_empty'      => 0,
				'hierarchical'    => true,
				'orderby'         => 'name',
				'include'         => $ids ? $ids : array( 0 ),
				'echo'            => 0,
			)
		);
		echo '</label></div><div class="dkfr__opts">';
		echo Ui::switch_row( 'dkfr_case', false, __( 'Match case', 'docuknow' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in switch_row().
		echo Ui::switch_row( 'dkfr_word', false, __( 'Whole words only', 'docuknow' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside Ui::switch_row().
		echo Ui::switch_row( 'dkfr_title', true, __( 'Include doc titles', 'docuknow' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside Ui::switch_row().
		echo Ui::switch_row( 'dkfr_code', false, __( 'Include code blocks', 'docuknow' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside Ui::switch_row().
		echo Ui::switch_row( 'dkfr_drafts', true, __( 'Include drafts and private docs', 'docuknow' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside Ui::switch_row().
		echo '</div><div class="dkfr__actions"><button type="button" class="dk-btn dk-btn--primary" data-dkfr-preview>' . esc_html__( 'Preview', 'docuknow' ) . '</button></div></div>';
		echo '<div class="dkfr__out" data-dkfr-out aria-live="polite"></div>';
		echo '</section>';
	}

	/**
	 * Verify the request and read the fields.
	 *
	 * @return array<string,mixed>
	 */
	private static function input(): array {
		check_ajax_referer( self::NONCE, 'nonce' );
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to do this.', 'docuknow' ) ), 403 );
		}
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- verified above.
		// phpcs:disable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- plain text that is matched, never printed as HTML.
		$find    = isset( $_POST['find'] ) ? wp_check_invalid_utf8( (string) wp_unslash( $_POST['find'] ) ) : '';
		$replace = isset( $_POST['replace'] ) ? wp_check_invalid_utf8( (string) wp_unslash( $_POST['replace'] ) ) : '';
		// phpcs:enable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		if ( '' === trim( $find ) || mb_strlen( $find ) > 200 || mb_strlen( $replace ) > 500 ) {
			wp_send_json_error( array( 'message' => __( 'Enter the word or phrase to find (up to 200 characters).', 'docuknow' ) ), 400 );
		}
		$product = Product::posted();
		if ( ! $product ) {
			wp_send_json_error( array( 'message' => __( 'Choose a product first.', 'docuknow' ) ), 400 );
		}
		$cat  = isset( $_POST['cat'] ) ? absint( wp_unslash( $_POST['cat'] ) ) : 0;
		$cat  = ( $cat && term_exists( $cat, Components::TAX_CAT ) ) ? $cat : 0;
		$flag = static function ( string $key ): bool {
			return isset( $_POST[ $key ] ) && '1' === sanitize_text_field( wp_unslash( $_POST[ $key ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified in input().
		};
		$ids  = isset( $_POST['ids'] ) ? array_values( array_unique( array_filter( array_map( 'absint', (array) wp_unslash( $_POST['ids'] ) ) ) ) ) : array();
		// phpcs:enable WordPress.Security.NonceVerification.Missing
		return array(
			'find'    => $find,
			'replace' => $replace,
			'product' => $product,
			'cat'     => $cat,
			'case'    => $flag( 'dkfr_case' ),
			'word'    => $flag( 'dkfr_word' ),
			'title'   => $flag( 'dkfr_title' ),
			'code'    => $flag( 'dkfr_code' ),
			'drafts'  => $flag( 'dkfr_drafts' ),
			'ids'     => array_slice( $ids, 0, self::LIMIT ),
		);
	}

	/**
	 * Regular expressions for one request.
	 *
	 * @param array<string,mixed> $in Request fields.
	 * @return array<string,mixed>
	 */
	private static function options( array $in ): array {
		$variants = array_values( array_unique( array( $in['find'], htmlspecialchars( $in['find'], ENT_NOQUOTES, 'UTF-8', false ) ) ) );
		usort(
			$variants,
			static function ( $a, $b ): int {
				return strlen( $b ) <=> strlen( $a );
			}
		);
		$core = '(?:' . implode(
			'|',
			array_map(
				static function ( $v ): string {
					return preg_quote( $v, '/' );
				},
				$variants
			)
		) . ')';
		if ( $in['word'] ) {
			$core = '(?<![\p{L}\p{N}_])' . $core . '(?![\p{L}\p{N}_])';
		}
		$mod = 'u' . ( $in['case'] ? '' : 'i' );
		global $shortcode_tags;
		$names = is_array( $shortcode_tags ) ? array_map(
			static function ( $n ): string {
				return preg_quote( (string) $n, '/' );
			},
			array_keys( $shortcode_tags )
		) : array();
		$sc = $names ? '|\[\/?(?:' . implode( '|', $names ) . ')(?:\s[^\]]*)?\]' : '';
		return array(
			'pattern'  => '/' . $core . '/' . $mod,
			'ctx'      => '/(.{0,40})(' . $core . ')(.{0,40})/s' . $mod,
			'split'    => '/(<!--.*?-->|<[^>]*>' . $sc . ')/s',
			'repl'     => htmlspecialchars( $in['replace'], ENT_NOQUOTES, 'UTF-8', false ),
			'repl_raw' => $in['replace'],
			'title'    => $in['title'],
			'code'     => $in['code'],
		);
	}

	/**
	 * Replace inside one piece of text.
	 *
	 * @param string              $text Text.
	 * @param array<string,mixed> $o    Options.
	 * @param string              $key  Replacement key (repl for HTML, repl_raw for titles).
	 * @return array{0:string,1:int}
	 */
	private static function in_text( string $text, array $o, string $key ): array {
		$n   = 0;
		$out = preg_replace_callback(
			$o['pattern'],
			static function () use ( &$n, $o, $key ): string {
				++$n;
				return (string) $o[ $key ];
			},
			$text
		);
		return null === $out ? array( $text, 0 ) : array( $out, $n );
	}

	/**
	 * Short context around the first match, for the preview.
	 *
	 * @param string              $text Text.
	 * @param array<string,mixed> $o    Options.
	 * @return array<string,string>|null
	 */
	private static function snippet( string $text, array $o ): ?array {
		if ( ! preg_match( $o['ctx'], $text, $m ) ) {
			return null;
		}
		$clean = static function ( string $s ): string {
			return (string) preg_replace( '/\s+/u', ' ', html_entity_decode( $s, ENT_QUOTES, 'UTF-8' ) );
		};
		return array(
			'b' => $clean( $m[1] ),
			'm' => $clean( $m[2] ),
			'a' => $clean( $m[3] ),
		);
	}

	/**
	 * Replace in the visible text of an HTML string.
	 *
	 * @param string              $html  Post content.
	 * @param array<string,mixed> $o     Options.
	 * @param array<int,mixed>    $snips Collected snippets (preview).
	 * @param bool                $want  Collect snippets.
	 * @return array{0:string,1:int}
	 */
	private static function in_html( string $html, array $o, array &$snips, bool $want ): array {
		$parts = preg_split( $o['split'], $html, -1, PREG_SPLIT_DELIM_CAPTURE );
		if ( ! is_array( $parts ) ) {
			return array( $html, 0 );
		}
		$skip  = 0;
		$count = 0;
		$tag   = '#^<(/?)(script|style' . ( $o['code'] ? '' : '|pre|code' ) . ')\b#i';
		foreach ( $parts as $i => $part ) {
			if ( $i % 2 ) {
				if ( preg_match( $tag, $part, $m ) && '/>' !== substr( $part, -2 ) ) {
					$skip = '/' === $m[1] ? max( 0, $skip - 1 ) : $skip + 1;
				}
				continue;
			}
			if ( $skip > 0 || '' === $part ) {
				continue;
			}
			list( $new, $n ) = self::in_text( $part, $o, 'repl' );
			if ( $n ) {
				$parts[ $i ] = $new;
				$count      += $n;
				if ( $want && count( $snips ) < 2 ) {
					$s = self::snippet( $part, $o );
					if ( $s ) {
						$snips[] = $s;
					}
				}
			}
		}
		return array( implode( '', $parts ), $count );
	}

	/**
	 * Work out the new title and content of one doc.
	 *
	 * @param \WP_Post            $doc  Doc.
	 * @param array<string,mixed> $o    Options.
	 * @param bool                $want Collect snippets.
	 * @return array<string,mixed>
	 */
	private static function scan( \WP_Post $doc, array $o, bool $want ): array {
		$snips = array();
		$title = (string) $doc->post_title;
		$count = 0;
		if ( $o['title'] ) {
			list( $new_title, $t ) = self::in_text( $title, $o, 'repl_raw' );
			if ( $t ) {
				$count += $t;
				$title  = $new_title;
				$s      = $want ? self::snippet( (string) $doc->post_title, $o ) : null;
				if ( $s ) {
					$s['in'] = 'title';
					$snips[] = $s;
				}
			}
		}
		list( $content, $c ) = self::in_html( (string) $doc->post_content, $o, $snips, $want );
		return array(
			'title'   => $title,
			'content' => $content,
			'count'   => $count + $c,
			'snips'   => array_slice( $snips, 0, 2 ),
		);
	}

	/**
	 * Docs of the product (and category) in scope.
	 *
	 * @param array<string,mixed> $in Request fields.
	 * @return array{posts:array<int,\WP_Post>,truncated:bool}
	 */
	private static function docs( array $in ): array {
		$tax = array( array( 'taxonomy' => Product::TAX, 'field' => 'term_id', 'terms' => array( $in['product'] ) ) );
		if ( $in['cat'] ) {
			$tax[] = array( 'taxonomy' => Components::TAX_CAT, 'field' => 'term_id', 'terms' => array( $in['cat'] ) );
		}
		$posts = get_posts(
			array(
				'post_type'           => Components::POST_TYPE,
				'post_status'         => $in['drafts'] ? array( 'publish', 'draft', 'pending', 'private' ) : array( 'publish' ),
				'posts_per_page'      => self::LIMIT + 1,
				'orderby'             => 'title',
				'order'               => 'ASC',
				'tax_query'           => $tax, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- one product, admin only.
				'no_found_rows'       => true,
				'ignore_sticky_posts' => true,
			)
		);
		return array(
			'posts'     => array_slice( $posts, 0, self::LIMIT ),
			'truncated' => count( $posts ) > self::LIMIT,
		);
	}

	/**
	 * AJAX: list the docs that contain the text, with a little context. Changes nothing.
	 */
	public static function preview(): void {
		$in   = self::input();
		$o    = self::options( $in );
		$docs = self::docs( $in );
		$rows = array();
		$all  = 0;
		foreach ( $docs['posts'] as $doc ) {
			if ( ! current_user_can( 'edit_post', $doc->ID ) ) {
				continue;
			}
			$res = self::scan( $doc, $o, true );
			if ( ! $res['count'] ) {
				continue;
			}
			$rows[] = array(
				'id'    => (int) $doc->ID,
				'title' => get_the_title( $doc ) ? get_the_title( $doc ) : __( '(no title)', 'docuknow' ),
				'edit'  => (string) get_edit_post_link( $doc, 'raw' ),
				'count' => (int) $res['count'],
				'snips' => $res['snips'],
			);
			$all   += (int) $res['count'];
		}
		wp_send_json_success(
			array(
				'docs'      => $rows,
				'matches'   => $all,
				'truncated' => $docs['truncated'],
			)
		);
	}

	/**
	 * AJAX: replace in the ticked docs. The text is searched again here, so only what matches now is changed.
	 */
	public static function apply(): void {
		$in = self::input();
		$o  = self::options( $in );
		if ( ! $in['ids'] ) {
			wp_send_json_error( array( 'message' => __( 'Tick at least one doc.', 'docuknow' ) ), 400 );
		}
		$allowed = $in['drafts'] ? array( 'publish', 'draft', 'pending', 'private' ) : array( 'publish' );
		$changed = 0;
		$matches = 0;
		$failed  = 0;
		foreach ( $in['ids'] as $id ) {
			$doc = get_post( $id );
			if ( ! $doc || Components::POST_TYPE !== $doc->post_type || ! in_array( $doc->post_status, $allowed, true ) || ! has_term( $in['product'], Product::TAX, $doc ) || ! current_user_can( 'edit_post', $id ) ) {
				continue;
			}
			$res = self::scan( $doc, $o, false );
			if ( ! $res['count'] ) {
				continue;
			}
			$saved = wp_update_post(
				wp_slash(
					array(
						'ID'           => $id,
						'post_title'   => $res['title'],
						'post_content' => $res['content'],
					)
				),
				true
			);
			if ( is_wp_error( $saved ) || ! $saved ) {
				++$failed;
				continue;
			}
			++$changed;
			$matches += (int) $res['count'];
		}
		wp_send_json_success(
			array(
				'changed' => $changed,
				'matches' => $matches,
				'failed'  => $failed,
			)
		);
	}
}
