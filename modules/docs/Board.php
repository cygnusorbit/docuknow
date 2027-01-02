<?php
/**
 * Documentation board: one column per top-level category, drag a doc to reorder it or move it to another category.
 * The classic WordPress list stays available through the "Classic UI" button.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Modules\Docs;

use DocuKnow\Core\Admin\Menu;
use DocuKnow\Core\Admin\Ui;
use DocuKnow\Core\Assets;
use DocuKnow\Core\Icons;

defined( 'ABSPATH' ) || exit;

final class Board {

	public const SLUG = 'docuknow-docs';

	/**
	 * Hook registration (admin only).
	 */
	public static function init(): void {
		if ( ! is_admin() ) {
			return;
		}
		add_action( 'admin_menu', array( self::class, 'menu' ), 20 );
		add_action( 'admin_menu', array( self::class, 'order_menu' ), 999 );
		add_action( 'admin_enqueue_scripts', array( self::class, 'enqueue' ) );
		add_filter( 'parent_file', array( self::class, 'parent_file' ) );
		add_filter( 'submenu_file', array( self::class, 'submenu_file' ) );
		add_action( 'admin_post_docuknow_board_bulk', array( self::class, 'bulk' ) );
		add_action( 'wp_ajax_docuknow_board_move', array( self::class, 'move' ) );
		add_action( 'wp_insert_post', array( self::class, 'preset_category' ), 10, 3 );
		add_action( Components::TAX_CAT . '_add_form_fields', array( self::class, 'order_field_add' ) );
		add_action( Components::TAX_CAT . '_edit_form_fields', array( self::class, 'order_field_edit' ) );
		add_action( 'created_' . Components::TAX_CAT, array( self::class, 'save_order' ) );
		add_action( 'edited_' . Components::TAX_CAT, array( self::class, 'save_order' ) );
		add_filter( 'manage_edit-' . Components::TAX_CAT . '_columns', array( self::class, 'order_column' ) );
		add_filter( 'manage_' . Components::TAX_CAT . '_custom_column', array( self::class, 'order_cell' ), 10, 3 );
	}

	/**
	 * Menu entries: the board replaces the plain Docs entry; Add New and the two taxonomies get their own entries.
	 */
	public static function menu(): void {
		remove_submenu_page( Menu::SLUG, 'edit.php?post_type=' . Components::POST_TYPE );
		add_submenu_page( Menu::SLUG, __( 'Documentation', 'docuknow' ), __( 'Documentation', 'docuknow' ), 'edit_posts', self::SLUG, array( self::class, 'render' ) );
		// New docs start from the "Add New Doc" button on Documentation; the screen itself stays reachable.
		remove_submenu_page( Menu::SLUG, 'post-new.php?post_type=' . Components::POST_TYPE );
	}

	/**
	 * Put the DocuKnow submenu in a fixed, readable order.
	 */
	public static function order_menu(): void {
		global $submenu;
		if ( empty( $submenu[ Menu::SLUG ] ) ) {
			return;
		}
		$order = array(
			Menu::SLUG,
			Product::SLUG,
			self::SLUG,
			CategoriesPage::SLUG,
			CategoriesPage::KB_SLUG,
			GlossaryPage::SLUG,
			FaqPage::SLUG,
			'docuknow-changelog',
			'docuknow-pricing',
			Menu::THEME,
		);
		$items = $submenu[ Menu::SLUG ]; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- reading and reordering the menu.
		usort(
			$items,
			static function ( $a, $b ) use ( $order ): int {
				$pa = array_search( $a[2], $order, true );
				$pb = array_search( $b[2], $order, true );
				$pa = false === $pa ? 100 : $pa;
				$pb = false === $pb ? 100 : $pb;
				return $pa <=> $pb;
			}
		);
		$submenu[ Menu::SLUG ] = array_values( $items ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
	}

	/**
	 * Load the board script on its screen only.
	 *
	 * @param string $hook Admin page hook.
	 */
	public static function enqueue( $hook ): void {
		if ( 'docuknow_page_' . self::SLUG !== $hook || ! Product::current() ) {
			return;
		}
		wp_enqueue_script( 'docuknow-board', DOCUKNOW_URL . 'assets/js/board.js', array(), Assets::ver( 'assets/js/board.js' ), true );
		wp_localize_script(
			'docuknow-board',
			'docuknowBoard',
			array(
				'ajax'  => admin_url( 'admin-ajax.php' ),
				'nonce' => wp_create_nonce( 'docuknow_board' ),
				'error' => __( 'Could not save the change. The page will reload.', 'docuknow' ),
			)
		);
	}

	/**
	 * Keep the DocuKnow menu open on every DocuKnow content screen.
	 *
	 * @param string $parent Parent file.
	 */
	public static function parent_file( $parent ): string {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $screen && ( 0 === strpos( (string) $screen->post_type, 'docuknow_' ) || 0 === strpos( (string) $screen->taxonomy, 'docuknow_' ) ) ) {
			return Menu::SLUG;
		}
		return (string) $parent;
	}

	/**
	 * Highlight the matching submenu entry.
	 *
	 * @param string|null $file Submenu file.
	 */
	public static function submenu_file( $file ) {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen ) {
			return $file;
		}
		$tax = (string) $screen->taxonomy;
		if ( Components::TAX_CAT === $tax ) {
			return CategoriesPage::SLUG;
		}
		if ( Components::TAX_KB === $tax ) {
			return CategoriesPage::KB_SLUG;
		}
		if ( Components::POST_TYPE === $screen->post_type ) {
			return self::SLUG;
		}
		$screens = array(
			'docuknow_term'    => GlossaryPage::SLUG,
			'docuknow_faq'     => FaqPage::SLUG,
			'docuknow_release' => 'docuknow-changelog',
			'docuknow_plan'    => 'docuknow-pricing',
		);
		if ( isset( $screens[ $screen->post_type ] ) && ( 'edit' === $screen->base || 'post' === $screen->base ) ) {
			return $screens[ $screen->post_type ];
		}
		if ( 0 === strpos( (string) $screen->post_type, 'docuknow_' ) && ( 'edit' === $screen->base || 'post' === $screen->base ) ) {
			return 'edit.php?post_type=' . $screen->post_type;
		}
		return $file;
	}

	/**
	 * Order field on the add form.
	 */
	public static function order_field_add(): void {
		wp_nonce_field( 'docuknow_cat_order', 'docuknow_order_nonce' );
		echo '<div class="form-field"><label for="dk-order">' . esc_html__( 'Order', 'docuknow' ) . '</label><input type="number" name="docuknow_order" id="dk-order" value="0" min="0" step="1" /><p>' . esc_html__( 'Lower numbers come first on the Documentation board.', 'docuknow' ) . '</p></div>';
	}

	/**
	 * Order field on the edit form.
	 *
	 * @param \WP_Term $term Term.
	 */
	public static function order_field_edit( $term ): void {
		wp_nonce_field( 'docuknow_cat_order', 'docuknow_order_nonce' );
		echo '<tr class="form-field"><th scope="row"><label for="dk-order">' . esc_html__( 'Order', 'docuknow' ) . '</label></th><td><input type="number" name="docuknow_order" id="dk-order" value="' . esc_attr( (string) self::order_of( (int) $term->term_id ) ) . '" min="0" step="1" /><p class="description">' . esc_html__( 'Lower numbers come first on the Documentation board.', 'docuknow' ) . '</p></td></tr>';
	}

	/**
	 * Save the order.
	 *
	 * @param int $term_id Term ID.
	 */
	public static function save_order( $term_id ): void {
		if ( ! isset( $_POST['docuknow_order_nonce'], $_POST['docuknow_order'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['docuknow_order_nonce'] ) ), 'docuknow_cat_order' ) || ! current_user_can( 'manage_categories' ) ) {
			return;
		}
		update_term_meta( (int) $term_id, 'docuknow_order', absint( wp_unslash( $_POST['docuknow_order'] ) ) );
	}

	/**
	 * Order of a category (0 when unset).
	 *
	 * @param int $term_id Term ID.
	 */
	public static function order_of( int $term_id ): int {
		return (int) get_term_meta( $term_id, 'docuknow_order', true );
	}

	/**
	 * Add an Order column to the category list.
	 *
	 * @param array $columns Columns.
	 */
	public static function order_column( $columns ): array {
		$columns = (array) $columns;
		$columns['docuknow_order'] = __( 'Order', 'docuknow' );
		return $columns;
	}

	/**
	 * Order column cell.
	 *
	 * @param string $content Cell content.
	 * @param string $column  Column key.
	 * @param int    $term_id Term ID.
	 */
	public static function order_cell( $content, $column, $term_id ): string {
		return 'docuknow_order' === $column ? (string) self::order_of( (int) $term_id ) : (string) $content;
	}

	/**
	 * New docs started from a column button get that category.
	 *
	 * @param int      $post_id Post ID.
	 * @param \WP_Post $post    Post.
	 * @param bool     $update  Whether this is an update.
	 */
	public static function preset_category( $post_id, $post, $update ): void {
		if ( $update || Components::POST_TYPE !== $post->post_type || 'auto-draft' !== $post->post_status || ! isset( $_GET['docuknow_cat'] ) || ! current_user_can( 'edit_post', $post_id ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- presets a term on a new auto-draft only.
			return;
		}
		$term = absint( wp_unslash( $_GET['docuknow_cat'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( $term && term_exists( $term, Components::TAX_CAT ) ) {
			wp_set_object_terms( $post_id, array( $term ), Components::TAX_CAT );
		}
	}

	/**
	 * Top-level category id of a doc (0 when it has none).
	 *
	 * @param int $doc_id Doc ID.
	 */
	private static function root_of( int $doc_id ): int {
		$terms = get_the_terms( $doc_id, Components::TAX_CAT );
		if ( ! is_array( $terms ) || ! $terms ) {
			return 0;
		}
		$term = reset( $terms );
		$anc  = get_ancestors( $term->term_id, Components::TAX_CAT, 'taxonomy' );
		return (int) ( $anc ? end( $anc ) : $term->term_id );
	}

	/**
	 * AJAX: move a doc to a column and save the column order.
	 */
	public static function move(): void {
		check_ajax_referer( 'docuknow_board', 'nonce' );
		$doc   = isset( $_POST['doc'] ) ? absint( wp_unslash( $_POST['doc'] ) ) : 0;
		$term  = isset( $_POST['term'] ) ? absint( wp_unslash( $_POST['term'] ) ) : 0;
		$order = isset( $_POST['order'] ) ? array_map( 'absint', explode( ',', sanitize_text_field( wp_unslash( $_POST['order'] ) ) ) ) : array();
		if ( ! $doc || ! current_user_can( 'edit_post', $doc ) || Components::POST_TYPE !== get_post_type( $doc ) ) {
			wp_send_json_error( null, 403 );
		}
		if ( $term && ! term_exists( $term, Components::TAX_CAT ) ) {
			wp_send_json_error( null, 400 );
		}
		if ( self::root_of( $doc ) !== $term ) {
			wp_set_object_terms( $doc, $term ? array( $term ) : array(), Components::TAX_CAT );
		}
		$position = 0;
		foreach ( array_slice( array_filter( $order ), 0, 300 ) as $id ) {
			if ( Components::POST_TYPE === get_post_type( $id ) && current_user_can( 'edit_post', $id ) ) {
				wp_update_post( array( 'ID' => $id, 'menu_order' => $position ) );
				$position += 10;
			}
		}
		wp_send_json_success();
	}

	/**
	 * Table view: search, filters, sortable columns, row actions, bulk actions and paging.
	 */
	private static function table(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only filters.
		$q      = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
		$order  = isset( $_GET['orderby'] ) ? sanitize_key( wp_unslash( $_GET['orderby'] ) ) : 'date';
		$dir    = isset( $_GET['order'] ) && 'asc' === strtolower( sanitize_key( wp_unslash( $_GET['order'] ) ) ) ? 'ASC' : 'DESC';
		$author = isset( $_GET['author'] ) ? absint( wp_unslash( $_GET['author'] ) ) : 0;
		$cat    = isset( $_GET['cat'] ) ? absint( wp_unslash( $_GET['cat'] ) ) : 0;
		$status = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '';
		$per    = isset( $_GET['per'] ) ? absint( wp_unslash( $_GET['per'] ) ) : 20;
		$per    = in_array( $per, array( 10, 20, 50, 100 ), true ) ? $per : 20;
		$paged  = isset( $_GET['paged'] ) ? max( 1, absint( wp_unslash( $_GET['paged'] ) ) ) : 1;
		$msg    = isset( $_GET['docuknow_msg'] ) ? sanitize_key( wp_unslash( $_GET['docuknow_msg'] ) ) : '';
		// phpcs:enable
		$product = Product::current();
		if ( ! in_array( $order, array( 'date', 'title', 'modified', 'author' ), true ) ) {
			$order = 'date';
		}
		$args = array(
			'post_type'           => Components::POST_TYPE,
			'post_status'         => in_array( $status, array( 'publish', 'draft', 'pending', 'private', 'trash' ), true ) ? $status : array( 'publish', 'draft', 'pending', 'private' ),
			'posts_per_page'      => $per,
			'paged'               => $paged,
			'orderby'             => $order,
			'order'               => $dir,
			's'                   => $q,
			'author'              => $author ?: '',
			'ignore_sticky_posts' => true,
		);
		if ( \DocuKnow\Core\Caps::list_author() ) {
			$args['author'] = \DocuKnow\Core\Caps::list_author();
		}
		$tax_query = array();
		if ( $cat ) {
			$tax_query[] = array( 'taxonomy' => Components::TAX_CAT, 'field' => 'term_id', 'terms' => array( $cat ) );
		}
		if ( $product ) {
			$tax_query[] = array( 'taxonomy' => Product::TAX, 'field' => 'term_id', 'terms' => array( $product ) );
		}
		if ( $tax_query ) {
			$args['tax_query'] = $tax_query; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- admin filter.
		}
		$query = new \WP_Query( $args );
		$base  = admin_url( 'admin.php' );
		$keep  = array_filter( array( 'page' => self::SLUG, 'product' => $product ? $product : '', 's' => $q, 'author' => $author, 'cat' => $cat, 'status' => $status, 'per' => 20 === $per ? '' : $per, 'orderby' => 'date' === $order ? '' : $order, 'order' => 'DESC' === $dir ? '' : 'asc' ) );
		$sort  = static function ( string $key ) use ( $base, $keep, $order, $dir ): string {
			$next = ( $order === $key && 'ASC' === $dir ) ? 'desc' : 'asc';
			return esc_url( add_query_arg( array_merge( $keep, array( 'orderby' => $key, 'order' => $next ) ), $base ) );
		};

		if ( 'done' === $msg ) {
			echo '<div class="notice notice-success inline"><p>' . esc_html__( 'Documentations updated.', 'docuknow' ) . '</p></div>';
		}
		echo '<form class="dkx-card dkt-filters" method="get" action="' . esc_url( $base ) . '"><input type="hidden" name="page" value="' . esc_attr( self::SLUG ) . '" />' . ( $product ? '<input type="hidden" name="product" value="' . esc_attr( (string) $product ) . '" />' : '' );
		echo '<input type="search" name="s" value="' . esc_attr( $q ) . '" placeholder="' . esc_attr__( 'Search Doc', 'docuknow' ) . '" aria-label="' . esc_attr__( 'Search Doc', 'docuknow' ) . '" />';
		echo '<select name="orderby" aria-label="' . esc_attr__( 'Order', 'docuknow' ) . '">';
		foreach ( array( 'date' => __( 'Order: Date', 'docuknow' ), 'title' => __( 'Order: Title', 'docuknow' ), 'modified' => __( 'Order: Last modified', 'docuknow' ) ) as $k => $label ) {
			echo '<option value="' . esc_attr( $k ) . '"' . selected( $order, $k, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select>';
		if ( ! \DocuKnow\Core\Caps::list_author() ) {
			wp_dropdown_users( array( 'name' => 'author', 'selected' => $author, 'show_option_all' => __( 'All Authors', 'docuknow' ), 'capability' => 'edit_posts' ) );
		}
		wp_dropdown_categories( array( 'taxonomy' => Components::TAX_CAT, 'name' => 'cat', 'selected' => $cat, 'show_option_all' => __( 'All Categories', 'docuknow' ), 'show_option_none' => $product && ! Product::term_ids( Components::TAX_CAT, $product ) ? __( 'All Categories', 'docuknow' ) : '', 'option_none_value' => '0', 'hide_empty' => false, 'hierarchical' => true, 'include' => $product ? ( Product::term_ids( Components::TAX_CAT, $product ) ? Product::term_ids( Components::TAX_CAT, $product ) : array( 0 ) ) : array() ) );
		echo '<select name="status" aria-label="' . esc_attr__( 'Doc Status', 'docuknow' ) . '"><option value="">' . esc_html__( 'Doc Status', 'docuknow' ) . '</option>';
		foreach ( array( 'publish' => __( 'Published', 'docuknow' ), 'draft' => __( 'Draft', 'docuknow' ), 'pending' => __( 'Pending', 'docuknow' ), 'private' => __( 'Private', 'docuknow' ), 'trash' => __( 'Trash', 'docuknow' ) ) as $k => $label ) {
			echo '<option value="' . esc_attr( $k ) . '"' . selected( $status, $k, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select><button type="submit" class="dk-btn dk-btn--primary">' . esc_html__( 'Filter', 'docuknow' ) . '</button></form>';

		echo '<form class="dkx-card dkt" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="docuknow_board_bulk" /><input type="hidden" name="product" value="' . esc_attr( (string) $product ) . '" />';
		wp_nonce_field( 'docuknow_board_bulk' );
		$count = static function ( $st ) use ( $product ): int {
			$q_args = array( 'post_type' => Components::POST_TYPE, 'post_status' => $st, 'posts_per_page' => 1, 'fields' => 'ids', 'ignore_sticky_posts' => true );
			if ( \DocuKnow\Core\Caps::list_author() ) {
				$q_args['author'] = \DocuKnow\Core\Caps::list_author();
			}
			if ( $product ) {
				$q_args['tax_query'] = array( array( 'taxonomy' => Product::TAX, 'field' => 'term_id', 'terms' => array( $product ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- admin count.
			}
			return (int) ( new \WP_Query( $q_args ) )->found_posts;
		};
		$views = array(
			'' => array( __( 'All', 'docuknow' ), $count( array( 'publish', 'draft', 'pending', 'private' ) ) ),
			'publish' => array( __( 'Published', 'docuknow' ), $count( 'publish' ) ),
			'draft' => array( __( 'Drafts', 'docuknow' ), $count( 'draft' ) ),
		);
		$links = array();
		foreach ( $views as $key => $view ) {
			$url     = add_query_arg( array_filter( array( 'page' => self::SLUG, 'product' => $product ? $product : '', 'status' => $key ) ), $base );
			$links[] = '<a href="' . esc_url( $url ) . '"' . ( $status === $key ? ' class="is-current" aria-current="page"' : '' ) . '>' . esc_html( $view[0] ) . ' <span class="dkt-views__n">(' . (int) $view[1] . ')</span></a>';
		}
		$trashed = $count( 'trash' );
		if ( $trashed || 'trash' === $status ) {
			$links[] = '<a href="' . esc_url( add_query_arg( array_filter( array( 'page' => self::SLUG, 'product' => $product ? $product : '', 'status' => 'trash' ) ), $base ) ) . '"' . ( 'trash' === $status ? ' class="is-current" aria-current="page"' : '' ) . '>' . esc_html__( 'Trash', 'docuknow' ) . ' <span class="dkt-views__n">(' . $trashed . ')</span></a>';
		}
		$views_html = '<nav class="dkt-views" aria-label="' . esc_attr__( 'Filter by status', 'docuknow' ) . '">' . implode( '<span class="dkt-views__sep" aria-hidden="true">|</span>', $links ) . '</nav>';
		echo '<div class="dkt-bulk"><select name="bulk" aria-label="' . esc_attr__( 'Bulk action', 'docuknow' ) . '"><option value="">' . esc_html__( 'Bulk actions', 'docuknow' ) . '</option>' . ( 'trash' === $status ? '<option value="untrash">' . esc_html__( 'Restore', 'docuknow' ) . '</option><option value="delete">' . esc_html__( 'Delete permanently', 'docuknow' ) . '</option>' : '<option value="publish">' . esc_html__( 'Publish', 'docuknow' ) . '</option><option value="draft">' . esc_html__( 'Move to draft', 'docuknow' ) . '</option><option value="trash">' . esc_html__( 'Move to Trash', 'docuknow' ) . '</option>' ) . '</select><button type="submit" class="dk-btn dk-btn--outline">' . esc_html__( 'Apply', 'docuknow' ) . '</button>' . $views_html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
		echo '<div class="dkt-wrap"><table class="dkt-table"><thead><tr><th class="dkt-check"><input type="checkbox" data-dkt-all aria-label="' . esc_attr__( 'Select all', 'docuknow' ) . '" /></th>';
		echo '<th><a href="' . $sort( 'title' ) . '">' . esc_html__( 'Title', 'docuknow' ) . '</a></th><th>' . esc_html__( 'Author', 'docuknow' ) . '</th><th>' . esc_html__( 'Doc Category', 'docuknow' ) . '</th><th>' . esc_html__( 'Knowledge Base', 'docuknow' ) . '</th><th>' . esc_html__( 'Helpful', 'docuknow' ) . '</th><th><a href="' . $sort( 'date' ) . '">' . esc_html__( 'Date', 'docuknow' ) . '</a></th><th class="dkt-act">' . esc_html__( 'Action', 'docuknow' ) . '</th></tr></thead><tbody>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $sort() escapes.
		if ( ! $query->have_posts() ) {
			echo '<tr><td colspan="8" class="dkt-none">' . esc_html__( 'No documentations found.', 'docuknow' ) . '</td></tr>';
		}
		foreach ( $query->posts as $doc ) {
			$cats = get_the_term_list( $doc->ID, Components::TAX_CAT, '', ', ' );
			$kbs  = get_the_term_list( $doc->ID, Components::TAX_KB, '', ', ' );
			$yes  = (int) get_post_meta( $doc->ID, Feedback::YES, true );
			$no   = (int) get_post_meta( $doc->ID, Feedback::NO, true );
			$edit = get_edit_post_link( $doc, 'raw' );
			$view = get_permalink( $doc );
			$trash = get_delete_post_link( $doc->ID );
			$is_trash = 'trash' === $doc->post_status;
			$menu = $is_trash
				? '<a href="' . esc_url( wp_nonce_url( admin_url( 'post.php?post=' . $doc->ID . '&action=untrash' ), 'untrash-post_' . $doc->ID ) ) . '">' . esc_html__( 'Restore', 'docuknow' ) . '</a><a href="' . esc_url( (string) get_delete_post_link( $doc->ID, '', true ) ) . '">' . esc_html__( 'Delete permanently', 'docuknow' ) . '</a>'
				: '<a href="' . esc_url( (string) $edit ) . '">' . esc_html__( 'Edit', 'docuknow' ) . '</a><a href="' . esc_url( (string) $view ) . '">' . esc_html__( 'View', 'docuknow' ) . '</a>' . ( $trash ? '<a href="' . esc_url( $trash ) . '">' . esc_html__( 'Trash', 'docuknow' ) . '</a>' : '' );
			echo '<tr><td class="dkt-check"><input type="checkbox" name="docs[]" value="' . esc_attr( (string) $doc->ID ) . '" aria-label="' . esc_attr( get_the_title( $doc ) ) . '" /></td>';
			echo '<td>' . ( $is_trash ? '<span class="dkt-title">' : '<a class="dkt-title" href="' . esc_url( (string) $edit ) . '">' ) . esc_html( get_the_title( $doc ) ?: __( '(no title)', 'docuknow' ) ) . ( $is_trash ? '</span>' : '</a>' ) . ( 'publish' === $doc->post_status ? '' : ' ' . Ui::tag( $doc->post_status ) ) . '</td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- values escaped inline; Ui::tag() and Icons::get() return escaped markup.
			echo '<td>' . esc_html( (string) get_the_author_meta( 'display_name', (int) $doc->post_author ) ) . '</td>';
			echo '<td>' . ( is_string( $cats ) && $cats ? wp_kses_post( $cats ) : '&mdash;' ) . '</td><td>' . ( is_string( $kbs ) && $kbs ? wp_kses_post( $kbs ) : '&mdash;' ) . '</td>';
			echo '<td>' . esc_html( (string) $yes ) . ' / ' . esc_html( (string) $no ) . '</td>';
			echo '<td>' . esc_html( get_the_date( 'n/j/Y', $doc ) ) . '</td>';
			echo '<td class="dkt-act"><details class="dkt-menu"><summary aria-label="' . esc_attr__( 'Actions', 'docuknow' ) . '">' . Icons::get( 'dots' ) . '</summary><div class="dkt-menu__box">' . $menu . '</div></details></td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icons builds its own markup.
		}
		echo '</tbody></table></div>';
		$total = (int) $query->found_posts;
		$pages = max( 1, (int) $query->max_num_pages );
		$from  = $total ? ( $paged - 1 ) * $per + 1 : 0;
		$to    = min( $total, $paged * $per );
		$links = paginate_links( array( 'base' => add_query_arg( 'paged', '%#%', add_query_arg( $keep, $base ) ), 'format' => '', 'current' => $paged, 'total' => $pages, 'type' => 'array', 'prev_text' => '&lsaquo;', 'next_text' => '&rsaquo;', 'mid_size' => 1 ) );
		echo '<div class="dkt-foot"><span class="dkt-count">' . esc_html( sprintf( /* translators: 1: first row, 2: last row, 3: total docs. */ __( 'Showing %1$s-%2$s of %3$s', 'docuknow' ), number_format_i18n( $from ), number_format_i18n( $to ), number_format_i18n( $total ) ) ) . '</span>';
		echo '<span class="dkt-per">' . esc_html__( 'Rows per page', 'docuknow' ) . ' ';
		foreach ( array( 10, 20, 50, 100 ) as $n ) {
			echo '<a class="page-numbers' . ( $n === $per ? ' current' : '' ) . '" href="' . esc_url( add_query_arg( array_merge( $keep, array( 'per' => $n ) ), $base ) ) . '">' . esc_html( (string) $n ) . '</a>';
		}
		echo '</span><nav class="dkt-pages" aria-label="' . esc_attr__( 'Pagination', 'docuknow' ) . '">';
		foreach ( (array) $links as $link ) {
			echo wp_kses_post( $link );
		}
		echo '</nav></div>';
		echo '</form>';
		wp_reset_postdata();
	}

	/**
	 * Bulk action from the table: publish, draft or trash.
	 */
	public static function bulk(): void {
		check_admin_referer( 'docuknow_board_bulk' );
		$action = isset( $_POST['bulk'] ) ? sanitize_key( wp_unslash( $_POST['bulk'] ) ) : '';
		$ids    = isset( $_POST['docs'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['docs'] ) ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- absint on each value.
		foreach ( array_slice( $ids, 0, 200 ) as $id ) {
			if ( Components::POST_TYPE !== get_post_type( $id ) || ! current_user_can( 'edit_post', $id ) ) {
				continue;
			}
			if ( 'trash' === $action && current_user_can( 'delete_post', $id ) ) {
				wp_trash_post( $id );
			} elseif ( 'untrash' === $action && current_user_can( 'delete_post', $id ) ) {
				wp_untrash_post( $id );
			} elseif ( 'delete' === $action && current_user_can( 'delete_post', $id ) && 'trash' === get_post_status( $id ) ) {
				wp_delete_post( $id, true );
			} elseif ( in_array( $action, array( 'publish', 'draft' ), true ) && ( 'draft' === $action || current_user_can( 'publish_post', $id ) ) ) {
				wp_update_post( array( 'ID' => $id, 'post_status' => $action ) );
			}
		}
		wp_safe_redirect( add_query_arg( array( 'page' => self::SLUG, 'product' => Product::posted() ? Product::posted() : '', 'docuknow_msg' => 'done' ), admin_url( 'admin.php' ) ) );
		exit;
	}

	/**
	 * Render the board.
	 */
	public static function render(): void {
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_die( esc_html__( 'You do not have permission to open this page.', 'docuknow' ) );
		}
		$product = Product::current();
		$docs = get_posts(
			array(
				'post_type'           => Components::POST_TYPE,
				'post_status'         => array( 'publish', 'draft', 'pending', 'private' ),
				'author'              => \DocuKnow\Core\Caps::list_author(),
				'posts_per_page'      => 500,
				'tax_query'           => array( array( 'taxonomy' => Product::TAX, 'field' => 'term_id', 'terms' => array( $product ) ) ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- one product.
				'orderby'             => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
				'no_found_rows'       => true,
				'ignore_sticky_posts' => true,
			)
		);
		update_object_term_cache( wp_list_pluck( $docs, 'ID' ), Components::POST_TYPE );
		$groups = array();
		foreach ( $docs as $doc ) {
			$groups[ self::root_of( (int) $doc->ID ) ][] = $doc;
		}
		$cats = get_terms( array( 'taxonomy' => Components::TAX_CAT, 'parent' => 0, 'hide_empty' => false, 'include' => Product::term_ids( Components::TAX_CAT, $product ) ? Product::term_ids( Components::TAX_CAT, $product ) : array( 0 ) ) );
		$cols = array();
		if ( is_array( $cats ) ) {
			usort(
				$cats,
				static function ( $a, $b ): int {
					return array( self::order_of( (int) $a->term_id ), $a->name ) <=> array( self::order_of( (int) $b->term_id ), $b->name );
				}
			);
			foreach ( $cats as $cat ) {
				$cols[ (int) $cat->term_id ] = $cat->name;
			}
		}
		if ( ! empty( $groups[0] ) || ! $cols ) {
			$cols[0] = __( 'Uncategorized', 'docuknow' );
		}
		$grid = isset( $_GET['mode'] ) && 'grid' === sanitize_key( wp_unslash( $_GET['mode'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- view choice only.
		Ui::open(
			__( 'Documentation', 'docuknow' ),
			array(
				array( __( 'Find and replace', 'docuknow' ), '#' . FindReplace::ANCHOR, false, 'search' ),
				array( __( 'Classic UI', 'docuknow' ), admin_url( 'edit.php?post_type=' . Components::POST_TYPE ), false, 'file' ),
				$grid
					? array( '', admin_url( 'admin.php?page=' . self::SLUG . '&product=' . $product ), false, 'list', __( 'Table view', 'docuknow' ) )
					: array( '', admin_url( 'admin.php?page=' . self::SLUG . '&mode=grid&product=' . $product ), false, 'grid', __( 'Board view', 'docuknow' ) ),
				array( __( 'Add New Doc', 'docuknow' ), admin_url( 'post-new.php?post_type=' . Components::POST_TYPE . '&docuknow_product=' . $product ), true, 'plus' ),
			)
		);
		echo Product::crumb( $product, self::SLUG, 'docs' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in Product::crumb().
		Product::multi_form( $product );
		FindReplace::panel( $product );
		if ( ! $grid ) {
			self::table();
			Ui::close();
			return;
		}
		echo '<div class="dkb-bar"><span class="dkb-hint">' . esc_html__( 'Drag a doc to reorder it or move it to another category. Keyboard: focus a doc and press Alt + Up or Down.', 'docuknow' ) . '</span></div>';
		echo '<div class="dkb" data-dkb>';
		foreach ( $cols as $term_id => $name ) {
			$list = $groups[ $term_id ] ?? array();
			echo '<section class="dkx-card dkb-col" data-dkb-term="' . esc_attr( (string) $term_id ) . '"><header class="dkb-col__head"><h2>' . esc_html( $name ) . '</h2><span class="dkb-col__n">' . esc_html( (string) count( $list ) ) . '</span></header><ul class="dkb-list" data-dkb-list-box>';
			foreach ( $list as $doc ) {
				$edit = get_edit_post_link( $doc, 'raw' );
				echo '<li class="dkb-doc" draggable="true" tabindex="0" data-dkb-doc="' . esc_attr( (string) $doc->ID ) . '"><span class="dkb-doc__grip" aria-hidden="true">&#8942;&#8942;</span><a href="' . esc_url( (string) $edit ) . '">' . esc_html( get_the_title( $doc ) ?: __( '(no title)', 'docuknow' ) ) . '</a>' . ( 'publish' === $doc->post_status ? '' : Ui::tag( $doc->post_status ) ) . '</li>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Ui::tag() escapes.
			}
			echo '</ul><footer class="dkb-col__foot"><a class="dk-btn dk-btn--outline" href="' . esc_url( admin_url( 'post-new.php?post_type=' . Components::POST_TYPE . ( $term_id ? '&docuknow_cat=' . $term_id : '' ) . '&docuknow_product=' . $product ) ) . '">' . Icons::get( 'plus' ) . esc_html__( 'Add New Doc', 'docuknow' ) . '</a></footer></section>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icons builds its own markup.
		}
		echo '</div>';
		Ui::close();
	}
}
