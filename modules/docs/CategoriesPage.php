<?php
/**
 * Doc categories screen: searchable table with drag-to-reorder, bulk delete, and a slide-over form for add and edit.
 * The classic WordPress screen stays available through the "Classic UI" button.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Modules\Docs;

use DocuKnow\Core\Admin\Menu;
use DocuKnow\Core\Admin\Ui;
use DocuKnow\Core\Assets;
use DocuKnow\Core\Icons;

defined( 'ABSPATH' ) || exit;

final class CategoriesPage {

	public const SLUG    = 'docuknow-categories';
	public const KB_SLUG = 'docuknow-kbs';
	public const META_KB = 'dk_kb';

	/**
	 * Which list the current request works on: 'kb' or 'cat'.
	 */
	private static function mode(): string {
		// phpcs:disable WordPress.Security.NonceVerification -- read-only screen switch; AJAX handlers verify the nonce before using it.
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		$mode = isset( $_POST['mode'] ) ? sanitize_key( wp_unslash( $_POST['mode'] ) ) : ( self::KB_SLUG === $page ? 'kb' : 'cat' );
		// phpcs:enable WordPress.Security.NonceVerification
		return 'kb' === $mode ? 'kb' : 'cat';
	}

	/**
	 * Taxonomy for a mode.
	 *
	 * @param string $mode 'kb' or 'cat'.
	 */
	private static function tax( string $mode ): string {
		return 'kb' === $mode ? Components::TAX_KB : Components::TAX_CAT;
	}

	/**
	 * Hook registration.
	 */
	public static function init(): void {
		// Runs for REST saves (block editor) too, so it sits before the admin-only hooks.
		add_action( 'set_object_terms', array( self::class, 'sync_doc_kb' ), 10, 4 );
		if ( ! is_admin() ) {
			return;
		}
		add_action( 'admin_menu', array( self::class, 'menu' ), 21 );
		add_action( 'admin_enqueue_scripts', array( self::class, 'enqueue' ) );
		add_action( 'wp_ajax_docuknow_cat_save', array( self::class, 'save' ) );
		add_action( 'wp_ajax_docuknow_cat_delete', array( self::class, 'delete' ) );
		add_action( 'wp_ajax_docuknow_cat_order', array( self::class, 'reorder' ) );
	}

	/**
	 * Menu entries: replace the plain taxonomy links.
	 */
	public static function menu(): void {
		$pt = Components::POST_TYPE;
		remove_submenu_page( Menu::SLUG, 'edit-tags.php?taxonomy=' . Components::TAX_CAT . '&post_type=' . $pt );
		remove_submenu_page( Menu::SLUG, 'edit-tags.php?taxonomy=' . Components::TAX_KB . '&post_type=' . $pt );
		add_submenu_page( Menu::SLUG, __( 'Categories', 'docuknow' ), __( 'Categories', 'docuknow' ), 'manage_categories', self::SLUG, array( self::class, 'render' ) );
		add_submenu_page( Menu::SLUG, __( 'Knowledge bases', 'docuknow' ), __( 'Knowledge bases', 'docuknow' ), 'manage_categories', self::KB_SLUG, array( self::class, 'render' ) );
	}

	/**
	 * Load the script on these screens only.
	 *
	 * @param string $hook Admin page hook.
	 */
	public static function enqueue( $hook ): void {
		if ( 'docuknow_page_' . self::SLUG !== $hook && 'docuknow_page_' . self::KB_SLUG !== $hook ) {
			return;
		}
		if ( ! Product::current() ) {
			return;
		}
		$kb = 'docuknow_page_' . self::KB_SLUG === $hook;
		wp_enqueue_script( 'docuknow-categories', DOCUKNOW_URL . 'assets/js/categories.js', array(), Assets::ver( 'assets/js/categories.js' ), true );
		wp_localize_script(
			'docuknow-categories',
			'dkCats',
			array(
				'ajax'      => admin_url( 'admin-ajax.php' ),
				'nonce'     => wp_create_nonce( 'docuknow_cats' ),
				'mode'      => $kb ? 'kb' : 'cat',
				'presetKb'  => isset( $_GET['dk_kb'] ) ? absint( wp_unslash( $_GET['dk_kb'] ) ) : 0, // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only preselects a field.
				'confirm'   => $kb ? __( 'Delete the selected knowledge bases? Their categories and documentations stay.', 'docuknow' ) : __( 'Delete the selected categories? Documentations in them stay, but lose the category.', 'docuknow' ),
				'error'     => __( 'Could not save the change.', 'docuknow' ),
				'addTitle'  => $kb ? __( 'Add New Knowledge Base', 'docuknow' ) : __( 'Add New Category', 'docuknow' ),
				'editTitle' => $kb ? __( 'Edit Knowledge Base', 'docuknow' ) : __( 'Edit Category', 'docuknow' ),
				'addBtn'    => $kb ? __( 'Add Knowledge Base', 'docuknow' ) : __( 'Add Category', 'docuknow' ),
				'editBtn'   => $kb ? __( 'Save Knowledge Base', 'docuknow' ) : __( 'Save Category', 'docuknow' ),
			)
		);
	}

	/**
	 * Knowledge base id a category belongs to (0 = none).
	 *
	 * @param int $term_id Category id.
	 */
	public static function kb_of( int $term_id ): int {
		return (int) get_term_meta( $term_id, self::META_KB, true );
	}

	/**
	 * Keep a doc in the knowledge base that owns its categories.
	 *
	 * @param int    $object_id Post id.
	 * @param array  $terms     Terms set.
	 * @param array  $tt_ids    Term taxonomy ids.
	 * @param string $taxonomy  Taxonomy.
	 */
	public static function sync_doc_kb( $object_id, $terms, $tt_ids, $taxonomy ): void {
		unset( $terms );
		if ( Components::TAX_CAT !== $taxonomy || Components::POST_TYPE !== get_post_type( (int) $object_id ) ) {
			return;
		}
		$kbs = array();
		foreach ( (array) $tt_ids as $tt_id ) {
			$term = get_term_by( 'term_taxonomy_id', (int) $tt_id, Components::TAX_CAT );
			$kb   = $term instanceof \WP_Term ? self::kb_of( (int) $term->term_id ) : 0;
			if ( $kb ) {
				$kbs[] = $kb;
			}
		}
		if ( $kbs ) {
			wp_set_object_terms( (int) $object_id, $kbs, Components::TAX_KB, true );
		}
	}

	/**
	 * Ordered flat list of terms (parents first, children indented by depth).
	 *
	 * @param string $mode 'kb' or 'cat'.
	 * @return array<int,array{term:\WP_Term,depth:int}>
	 */
	private static function rows( string $mode ): array {
		$args    = array( 'taxonomy' => self::tax( $mode ), 'hide_empty' => false );
		$product = Product::current();
		if ( $product ) {
			$args['meta_key']   = Product::META; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- small admin-only list.
			$args['meta_value'] = $product; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
		}
		$terms = get_terms( $args );
		if ( ! is_array( $terms ) ) {
			return array();
		}
		$by_parent = array();
		foreach ( $terms as $term ) {
			$by_parent[ (int) $term->parent ][] = $term;
		}
		foreach ( $by_parent as &$list ) {
			usort(
				$list,
				static function ( $a, $b ): int {
					return array( Board::order_of( (int) $a->term_id ), $a->name ) <=> array( Board::order_of( (int) $b->term_id ), $b->name );
				}
			);
		}
		unset( $list );
		$out  = array();
		$walk = static function ( int $parent, int $depth ) use ( &$walk, &$out, $by_parent ): void {
			foreach ( $by_parent[ $parent ] ?? array() as $term ) {
				$out[] = array( 'term' => $term, 'depth' => $depth );
				$walk( (int) $term->term_id, $depth + 1 );
			}
		};
		$walk( 0, 0 );
		return $out;
	}

	/**
	 * Number of categories inside a knowledge base.
	 *
	 * @param int $kb_id Knowledge base id.
	 */
	private static function cats_in( int $kb_id ): int {
		$ids = get_terms(
			array(
				'taxonomy'   => Components::TAX_CAT,
				'hide_empty' => false,
				'fields'     => 'ids',
				'meta_key'   => self::META_KB, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- small admin-only list.
				'meta_value' => $kb_id, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			)
		);
		return is_array( $ids ) ? count( $ids ) : 0;
	}

	/**
	 * Render the screen.
	 */
	public static function render(): void {
		if ( ! current_user_can( 'manage_categories' ) ) {
			wp_die( esc_html__( 'You do not have permission to open this page.', 'docuknow' ) );
		}
		$mode    = self::mode();
		$product = Product::current();
		if ( ! $product ) {
			$tax = self::tax( $mode );
			Product::render_step(
				'kb' === $mode ? self::KB_SLUG : self::SLUG,
				'kb' === $mode ? __( 'Knowledge Bases', 'docuknow' ) : __( 'Doc Categories', 'docuknow' ),
				'kb' === $mode ? __( 'Knowledge bases', 'docuknow' ) : __( 'Categories', 'docuknow' ),
				static function ( int $id ) use ( $tax ): int {
					return count( Product::term_ids( $tax, $id ) );
				}
			);
			return;
		}
		$kb   = 'kb' === $mode;
		$rows = self::rows( $mode );
		$cats = $kb ? self::rows( 'cat' ) : array();
		$kbs  = $kb ? array() : self::rows( 'kb' );
		$t_add = $kb ? __( 'Add New Knowledge Base', 'docuknow' ) : __( 'Add New Category', 'docuknow' );
		Ui::brand( $t_add, $kb ? __( 'Knowledge Bases', 'docuknow' ) : __( 'Doc Categories', 'docuknow' ) );
		echo '<div data-dkc>';
		echo Product::crumb( $product, $kb ? self::KB_SLUG : self::SLUG, $kb ? 'kb' : 'docs' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in Product::crumb().
		Ui::bar( count( $rows ), $kb ? __( 'Search knowledge bases...', 'docuknow' ) : __( 'Search categories...', 'docuknow' ) );
		echo '<div class="dkx-card dkt"><div class="dkt-wrap"><table class="dkt-table dkc-table"><thead><tr><th class="dkc-grip"></th><th class="dkt-check"><input type="checkbox" data-dkc-all aria-label="' . esc_attr__( 'Select all', 'docuknow' ) . '" /></th><th>' . esc_html__( 'Name & Description', 'docuknow' ) . '</th>' . ( $kb ? '<th class="dkc-num">' . esc_html__( 'Categories', 'docuknow' ) . '</th>' : '<th>' . esc_html__( 'Knowledge base', 'docuknow' ) . '</th>' ) . '<th class="dkc-num">' . esc_html( $kb ? __( 'Documentations', 'docuknow' ) : __( 'Count', 'docuknow' ) ) . '</th><th class="dkt-act">' . esc_html__( 'Actions', 'docuknow' ) . '</th></tr></thead><tbody data-dkc-body>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- all parts escaped above.
		if ( ! $rows ) {
			echo '<tr><td colspan="6" class="dkt-none">' . esc_html( $kb ? __( 'No knowledge bases yet.', 'docuknow' ) : __( 'No categories yet.', 'docuknow' ) ) . '</td></tr>';
		}
		foreach ( $rows as $row ) {
			$t      = $row['term'];
			$tid    = (int) $t->term_id;
			$own_kb = $kb ? 0 : self::kb_of( $tid );
			$kb_obj = $own_kb ? get_term( $own_kb, Components::TAX_KB ) : null;
			$in_kb  = array();
			if ( $kb ) {
				foreach ( $cats as $c ) {
					if ( self::kb_of( (int) $c['term']->term_id ) === $tid ) {
						$in_kb[] = (int) $c['term']->term_id;
					}
				}
			}
			echo '<tr draggable="true" data-dkc-row="' . esc_attr( (string) $tid ) . '" data-parent="' . esc_attr( (string) $t->parent ) . '" data-name="' . esc_attr( $t->name ) . '" data-slug="' . esc_attr( $t->slug ) . '" data-order="' . esc_attr( (string) Board::order_of( $tid ) ) . '" data-desc="' . esc_attr( $t->description ) . '" data-kb="' . esc_attr( (string) $own_kb ) . '" data-cats="' . esc_attr( implode( ',', $in_kb ) ) . '">';
			echo '<td class="dkc-grip" aria-hidden="true">&#8942;&#8942;</td><td class="dkt-check"><input type="checkbox" data-dkc-check value="' . esc_attr( (string) $tid ) . '" aria-label="' . esc_attr( $t->name ) . '" /></td>';
			echo '<td class="dkc-namecell" style="padding-left:' . esc_attr( (string) ( 16 + $row['depth'] * 28 ) ) . 'px"><strong class="dkt-title">' . ( $row['depth'] > 0 ? '<span class="dkc-elbow" aria-hidden="true"><svg viewBox="0 0 16 16" width="14" height="14" focusable="false"><path d="M3 2v7a3 3 0 0 0 3 3h7M10 8.5l3.5 3.5-3.5 3.5" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg></span>' : '' ) . esc_html( $t->name ) . '</strong><br /><code class="dkc-slug">/' . esc_html( $t->slug ) . '</code><br /><span class="dkc-desc">' . ( '' !== trim( $t->description ) ? esc_html( wp_trim_words( $t->description, 16 ) ) : '<em>' . esc_html__( 'No description', 'docuknow' ) . '</em>' ) . '</span></td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- both branches are escaped.
			if ( $kb ) {
				echo '<td class="dkc-num">' . esc_html( (string) count( $in_kb ) ) . '</td>';
			} else {
				echo '<td>' . ( $kb_obj instanceof \WP_Term ? '<span class="dkx-tag dkx-tag--muted">' . esc_html( $kb_obj->name ) . '</span>' : '&mdash;' ) . '</td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inline.
			}
			echo '<td class="dkc-num">' . esc_html( (string) $t->count ) . '</td>';
			$plus = $kb ? '<a class="dkc-icon" href="' . esc_url( admin_url( 'admin.php?page=' . self::SLUG . '&product=' . $product . '&dk_kb=' . $tid ) ) . '" title="' . esc_attr__( 'Add category to this knowledge base', 'docuknow' ) . '" aria-label="' . esc_attr__( 'Add category to this knowledge base', 'docuknow' ) . '">' . Icons::get( 'plus' ) . '</a>' : '<button type="button" class="dkc-icon" data-dkc-sub title="' . esc_attr__( 'Add sub category', 'docuknow' ) . '" aria-label="' . esc_attr__( 'Add sub category', 'docuknow' ) . '">' . Icons::get( 'plus' ) . '</button>';
			echo '<td class="dkt-act"><span class="dkc-actions">' . $plus . '<button type="button" class="dkc-icon" data-dkc-edit title="' . esc_attr__( 'Edit', 'docuknow' ) . '" aria-label="' . esc_attr__( 'Edit', 'docuknow' ) . '">' . Icons::get( 'edit' ) . '</button><button type="button" class="dkc-icon dkc-icon--danger" data-dkc-del title="' . esc_attr__( 'Delete', 'docuknow' ) . '" aria-label="' . esc_attr__( 'Delete', 'docuknow' ) . '">' . Icons::get( 'trash' ) . '</button></span></td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inline; Icons builds its own markup.
		}
		echo '</tbody></table></div></div>';

		ob_start();
		echo '<input type="hidden" name="mode" value="' . esc_attr( $mode ) . '" /><input type="hidden" name="product" value="' . esc_attr( (string) $product ) . '" />';
		echo '<p><label>' . esc_html__( 'Name', 'docuknow' ) . ' *<input type="text" name="name" required /></label></p>';
		echo '<p><label>' . esc_html__( 'Slug', 'docuknow' ) . '<input type="text" name="slug" /></label></p>';
		echo '<p><label>' . esc_html__( 'Order', 'docuknow' ) . '<input type="number" name="order" min="0" step="1" value="0" /></label></p>';
		if ( $kb ) {
			echo '<fieldset class="dkc-cats"><legend>' . esc_html__( 'Categories in this knowledge base', 'docuknow' ) . '</legend>';
			if ( ! $cats ) {
				echo '<p class="dkc-desc">' . esc_html__( 'No categories yet. Add some on the Categories screen.', 'docuknow' ) . '</p>';
			}
			foreach ( $cats as $c ) {
				echo '<label class="dkx-row"><span class="dkx-row__text"><span class="dkx-row__label">' . esc_html( str_repeat( '— ', $c['depth'] ) . $c['term']->name ) . '</span></span><input type="checkbox" class="dk-switch" role="switch" data-dkc-cat value="' . esc_attr( (string) $c['term']->term_id ) . '" /></label>';
			}
			echo '</fieldset>';
		} else {
			echo '<p><label>' . esc_html__( 'Parent Category', 'docuknow' ) . '<select name="parent"><option value="0">' . esc_html__( '— None —', 'docuknow' ) . '</option>';
			foreach ( $rows as $row ) {
				echo '<option value="' . esc_attr( (string) $row['term']->term_id ) . '">' . esc_html( str_repeat( '— ', $row['depth'] ) . $row['term']->name ) . '</option>';
			}
			echo '</select></label></p>';
			echo '<p><label>' . esc_html__( 'Knowledge Base', 'docuknow' ) . '<select name="kb"><option value="0">' . esc_html__( '— None —', 'docuknow' ) . '</option>';
			foreach ( $kbs as $k ) {
				echo '<option value="' . esc_attr( (string) $k['term']->term_id ) . '">' . esc_html( $k['term']->name ) . '</option>';
			}
			echo '</select></label></p>';
		}
		echo '<p><label>' . esc_html__( 'Description', 'docuknow' ) . '<textarea name="description" rows="5"></textarea></label></p>';
		Ui::panel( (string) ob_get_clean() );
		echo '</div>';
		Ui::cards();
		Ui::close();
	}

	/**
	 * AJAX: create or update a category or knowledge base.
	 */
	public static function save(): void {
		check_ajax_referer( 'docuknow_cats', 'nonce' );
		if ( ! current_user_can( 'manage_categories' ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to do this.', 'docuknow' ) ), 403 );
		}
		$mode   = self::mode();
		$tax    = self::tax( $mode );
		$id     = isset( $_POST['id'] ) ? absint( wp_unslash( $_POST['id'] ) ) : 0;
		$name   = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
		$slug   = isset( $_POST['slug'] ) ? sanitize_title( wp_unslash( $_POST['slug'] ) ) : '';
		$parent = ( 'cat' === $mode && isset( $_POST['parent'] ) ) ? absint( wp_unslash( $_POST['parent'] ) ) : 0;
		$order  = isset( $_POST['order'] ) ? absint( wp_unslash( $_POST['order'] ) ) : 0;
		$desc   = isset( $_POST['description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['description'] ) ) : '';
		if ( '' === $name ) {
			wp_send_json_error( array( 'message' => __( 'Please enter a name.', 'docuknow' ) ), 400 );
		}
		if ( $parent && ( $parent === $id || ! term_exists( $parent, $tax ) || ( $id && in_array( $id, get_ancestors( $parent, $tax, 'taxonomy' ), true ) ) ) ) {
			wp_send_json_error( array( 'message' => __( 'Choose a different parent category.', 'docuknow' ) ), 400 );
		}
		$args   = array( 'slug' => $slug, 'parent' => $parent, 'description' => $desc );
		$result = $id ? wp_update_term( $id, $tax, array_merge( $args, array( 'name' => $name ) ) ) : wp_insert_term( $name, $tax, $args );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
		}
		$term_id = (int) $result['term_id'];
		update_term_meta( $term_id, 'dk_order', $order );
		$prod = Product::posted();
		if ( $prod ) {
			update_term_meta( $term_id, Product::META, $prod );
		}
		if ( 'cat' === $mode ) {
			$kb_id = isset( $_POST['kb'] ) ? absint( wp_unslash( $_POST['kb'] ) ) : 0;
			if ( $kb_id && term_exists( $kb_id, Components::TAX_KB ) ) {
				update_term_meta( $term_id, self::META_KB, $kb_id );
			} else {
				delete_term_meta( $term_id, self::META_KB );
			}
		} else {
			$picked = isset( $_POST['cats'] ) ? array_filter( array_map( 'absint', explode( ',', sanitize_text_field( wp_unslash( $_POST['cats'] ) ) ) ) ) : array();
			$all    = get_terms( array( 'taxonomy' => Components::TAX_CAT, 'hide_empty' => false, 'fields' => 'ids' ) );
			foreach ( is_array( $all ) ? $all : array() as $cat_id ) {
				$cat_id = (int) $cat_id;
				if ( in_array( $cat_id, $picked, true ) ) {
					update_term_meta( $cat_id, self::META_KB, $term_id );
				} elseif ( self::kb_of( $cat_id ) === $term_id ) {
					delete_term_meta( $cat_id, self::META_KB );
				}
			}
		}
		wp_send_json_success();
	}

	/**
	 * AJAX: delete terms (docs keep existing, they only lose the term).
	 */
	public static function delete(): void {
		check_ajax_referer( 'docuknow_cats', 'nonce' );
		if ( ! current_user_can( 'manage_categories' ) ) {
			wp_send_json_error( null, 403 );
		}
		$mode = self::mode();
		$ids  = isset( $_POST['ids'] ) ? array_map( 'absint', explode( ',', sanitize_text_field( wp_unslash( $_POST['ids'] ) ) ) ) : array();
		foreach ( array_slice( array_filter( $ids ), 0, 100 ) as $id ) {
			wp_delete_term( $id, self::tax( $mode ) );
			if ( 'kb' === $mode ) {
				$owned = get_terms( array( 'taxonomy' => Components::TAX_CAT, 'hide_empty' => false, 'fields' => 'ids', 'meta_key' => self::META_KB, 'meta_value' => $id ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
				foreach ( is_array( $owned ) ? $owned : array() as $cat_id ) {
					delete_term_meta( (int) $cat_id, self::META_KB );
				}
			}
		}
		wp_send_json_success();
	}

	/**
	 * AJAX: save a new order for sibling terms.
	 */
	public static function reorder(): void {
		check_ajax_referer( 'docuknow_cats', 'nonce' );
		if ( ! current_user_can( 'manage_categories' ) ) {
			wp_send_json_error( null, 403 );
		}
		$ids = isset( $_POST['ids'] ) ? array_map( 'absint', explode( ',', sanitize_text_field( wp_unslash( $_POST['ids'] ) ) ) ) : array();
		$pos = 0;
		foreach ( array_slice( array_filter( $ids ), 0, 300 ) as $id ) {
			update_term_meta( $id, 'dk_order', $pos );
			$pos += 10;
		}
		wp_send_json_success();
	}
}
