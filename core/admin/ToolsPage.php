<?php
/**
 * Import / Export page: docs as CSV or XML. Admin only, nonce checked, size and row limits.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Core\Admin;

use DocuKnow\Core\Assets;
use DocuKnow\Core\DemoContent;
use DocuKnow\Core\Icons;
use DocuKnow\Core\Settings;
use DocuKnow\Modules\Docs\Components;
use DocuKnow\Modules\Docs\Transfer;

defined( 'ABSPATH' ) || exit;

final class ToolsPage {

	public const SLUG  = 'docuknow-tools';
	private const MAX_BYTES = 2097152;

	/**
	 * Hook registration (admin only).
	 */
	public static function init(): void {
		if ( ! is_admin() ) {
			return;
		}
		add_action( 'admin_menu', array( self::class, 'menu' ), 30 );
		add_action( 'admin_post_docuknow_export', array( self::class, 'export' ) );
		add_action( 'admin_post_docuknow_import', array( self::class, 'import' ) );
		BetterDocsImport::init();
		add_action( 'admin_post_docuknow_sample_csv', array( self::class, 'sample_csv' ) );
		add_action( 'admin_post_docuknow_export_settings', array( self::class, 'export_settings' ) );
		add_action( 'admin_post_docuknow_import_settings', array( self::class, 'import_settings' ) );
		add_action( 'admin_post_docuknow_demo_load', array( self::class, 'demo_load' ) );
		add_action( 'admin_post_docuknow_demo_remove', array( self::class, 'demo_remove' ) );
		add_action( 'admin_enqueue_scripts', array( self::class, 'enqueue' ) );
	}

	/**
	 * Menu entry.
	 */
	public static function menu(): void {
		add_submenu_page( Menu::SLUG, __( 'Import / Export', 'docuknow' ), __( 'Import / Export', 'docuknow' ), 'manage_options', self::SLUG, array( self::class, 'render' ) );
	}

	/**
	 * Docs as rows.
	 *
	 * @param string $taxonomy Optional taxonomy to filter by.
	 * @param int    $term     Term id inside that taxonomy.
	 * @return array<int,array<string,string>>
	 */
	public static function collect( string $taxonomy = '', int $term = 0 ): array {
		$args = array(
			'post_type'      => Components::POST_TYPE,
			'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
			'posts_per_page' => Transfer::MAX_ROWS,
			'no_found_rows'  => true,
			'orderby'        => 'menu_order title',
			'order'          => 'ASC',
		);
		if ( '' !== $taxonomy && $term > 0 ) {
			$args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- admin export, row limit applies.
				array(
					'taxonomy' => $taxonomy,
					'field'    => 'term_id',
					'terms'    => array( $term ),
				),
			);
		}
		$posts = get_posts( $args );
		$rows  = array();
		foreach ( $posts as $post ) {
			$kb   = wp_get_object_terms( $post->ID, Components::TAX_KB, array( 'fields' => 'names' ) );
			$cats = wp_get_object_terms( $post->ID, Components::TAX_CAT, array( 'fields' => 'names' ) );
			$rows[] = array(
				'title'      => (string) $post->post_title,
				'content'    => (string) $post->post_content,
				'excerpt'    => (string) $post->post_excerpt,
				'status'     => 'publish' === $post->post_status ? 'publish' : 'draft',
				'kb'         => is_wp_error( $kb ) ? '' : implode( '|', $kb ),
				'categories' => is_wp_error( $cats ) ? '' : implode( '|', $cats ),
				'menu_order' => (string) (int) $post->menu_order,
			);
		}
		return $rows;
	}

	/**
	 * Send a file download.
	 */
	public static function export(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'docuknow' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'docuknow_export' );
		$format = isset( $_POST['format'] ) && 'xml' === sanitize_key( wp_unslash( $_POST['format'] ) ) ? 'xml' : 'csv';
		$type   = DataSets::key( isset( $_POST['type'] ) ? sanitize_key( wp_unslash( $_POST['type'] ) ) : 'docs' );
		$set    = DataSets::all()[ $type ];
		$scope  = isset( $_POST['scope'] ) ? sanitize_key( wp_unslash( $_POST['scope'] ) ) : 'all';
		$tax    = 'kb' === $scope ? Components::TAX_KB : ( 'cat' === $scope ? Components::TAX_CAT : '' );
		$term   = $tax ? absint( wp_unslash( $_POST[ 'kb' === $scope ? 'kb_term' : 'cat_term' ] ?? 0 ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked above.
		$rows   = 'docs' === $type ? self::collect( $tax, $term ) : DataSets::collect( $type );
		$body   = 'xml' === $format ? Transfer::to_xml( $rows, $set['columns'], $set['tag'] ) : Transfer::to_csv( $rows, $set['columns'] );
		nocache_headers();
		header( 'Content-Type: ' . ( 'xml' === $format ? 'application/xml' : 'text/csv' ) . '; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="docuknow-' . $type . '-' . gmdate( 'Ymd' ) . '.' . $format . '"' );
		echo $body; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- file download, not HTML.
		exit;
	}

	/**
	 * Read the uploaded file and create docs.
	 */
	public static function import(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'docuknow' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'docuknow_import' );
		$back    = add_query_arg( 'ie', 'import', admin_url( 'admin.php?page=' . self::SLUG ) );
		$file    = isset( $_FILES['docuknow_file'] ) && is_array( $_FILES['docuknow_file'] ) ? $_FILES['docuknow_file'] : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- validated below.
		$tmp     = isset( $file['tmp_name'] ) ? (string) $file['tmp_name'] : '';
		$name    = isset( $file['name'] ) ? sanitize_file_name( (string) $file['name'] ) : '';
		$ext     = strtolower( pathinfo( $name, PATHINFO_EXTENSION ) );
		$size    = isset( $file['size'] ) ? (int) $file['size'] : 0;
		if ( UPLOAD_ERR_OK !== (int) ( $file['error'] ?? UPLOAD_ERR_NO_FILE ) || '' === $tmp || ! is_uploaded_file( $tmp ) || ! in_array( $ext, array( 'csv', 'xml' ), true ) || $size < 1 || $size > self::MAX_BYTES ) {
			wp_safe_redirect( add_query_arg( 'docuknow_msg', 'bad_file', $back ) );
			exit;
		}
		$text = (string) file_get_contents( $tmp ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- uploaded temp file, size limited.
		$type    = DataSets::key( isset( $_POST['type'] ) ? sanitize_key( wp_unslash( $_POST['type'] ) ) : 'docs' );
		$set     = DataSets::all()[ $type ];
		$rows    = 'xml' === $ext ? Transfer::from_xml( $text, $set['columns'], $set['tag'] ) : Transfer::from_csv( $text, $set['columns'] );
		$publish = isset( $_POST['docuknow_publish'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['docuknow_publish'] ) );
		$made    = DataSets::insert( $type, $rows, $publish );
		wp_safe_redirect( add_query_arg( array( 'docuknow_msg' => 'imported', 'docuknow_n' => $made ), $back ) );
		exit;
	}

	/**
	 * Load the tab script on this screen only.
	 *
	 * @param string $hook Admin page hook.
	 */
	public static function enqueue( $hook ): void {
		if ( 'docuknow_page_' . self::SLUG !== $hook ) {
			return;
		}
		wp_enqueue_script( 'docuknow-tools', DOCUKNOW_URL . 'assets/js/tools.js', array(), Assets::ver( 'assets/js/tools.js' ), true );
		wp_enqueue_style( 'docuknow-features', DOCUKNOW_URL . 'assets/css/features.css', array( 'docuknow-admin-ui' ), Assets::ver( 'assets/css/features.css' ) );
	}

	/**
	 * Download a small example file with the right columns.
	 */
	public static function sample_csv(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'docuknow' ), '', array( 'response' => 403 ) );
		}
		$type = DataSets::key( isset( $_GET['type'] ) ? sanitize_key( wp_unslash( $_GET['type'] ) ) : 'docs' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- static example file.
		$set  = DataSets::all()[ $type ];
		$rows = array(
			array(
				'title'      => 'Getting started',
				'content'    => '<p>Welcome to the docs.</p>',
				'excerpt'    => 'A short intro.',
				'status'     => 'publish',
				'kb'         => 'Main',
				'categories' => 'Basics|Setup',
				'menu_order' => '1',
			),
			array(
				'title'      => 'Install the plugin',
				'content'    => '<p>Step by step.</p>',
				'excerpt'    => '',
				'status'     => 'draft',
				'kb'         => 'Main',
				'categories' => 'Setup',
				'menu_order' => '2',
			),
		);
		$samples = array(
			'taxonomy'  => array(
				array( 'title' => 'Main', 'type' => 'kb', 'slug' => 'main', 'description' => 'The main knowledge base.', 'parent' => '' ),
				array( 'title' => 'Basics', 'type' => 'category', 'slug' => 'basics', 'description' => '', 'parent' => '' ),
				array( 'title' => 'Setup', 'type' => 'category', 'slug' => 'setup', 'description' => '', 'parent' => 'Basics' ),
			),
			'glossary'  => array(
				array( 'title' => 'Knowledge base', 'definition' => 'A library of help articles.', 'status' => 'publish' ),
			),
			'changelog' => array(
				array( 'title' => 'Version 1.0.0', 'product' => 'My product', 'version' => 'v1.0.0', 'date' => '2026-01-15', 'changes' => "new: First release\nfixed: A small bug", 'status' => 'publish', 'menu_order' => '0' ),
			),
			'pricing'   => array(
				array( 'title' => 'Starter', 'product' => 'My product', 'excerpt' => 'For one site.', 'currency' => 'USD', 'monthly' => '9', 'yearly' => '90', 'features' => "1 site\nEmail support", 'cta_label' => 'Get started', 'cta_url' => 'https://example.com/buy', 'featured' => '0', 'status' => 'publish', 'menu_order' => '1' ),
			),
		);
		if ( isset( $samples[ $type ] ) ) {
			$rows = $samples[ $type ];
		}
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="docuknow-sample-' . $type . '.csv"' );
		echo Transfer::to_csv( $rows, $set['columns'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- file download, not HTML.
		exit;
	}

	/**
	 * Download the plugin settings as JSON.
	 */
	public static function export_settings(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'docuknow' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'docuknow_export_settings' );
		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="docuknow-settings-' . gmdate( 'Ymd' ) . '.json"' );
		echo wp_json_encode( array( 'docuknow_settings' => 1, 'settings' => Settings::get() ), JSON_PRETTY_PRINT ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- file download, not HTML.
		exit;
	}

	/**
	 * Read an uploaded settings file. Values go through the normal sanitizer.
	 */
	public static function import_settings(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'docuknow' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'docuknow_import_settings' );
		$back = add_query_arg( 'ie', 'import', admin_url( 'admin.php?page=' . self::SLUG ) );
		$file = isset( $_FILES['docuknow_file'] ) && is_array( $_FILES['docuknow_file'] ) ? $_FILES['docuknow_file'] : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- validated below.
		$tmp  = isset( $file['tmp_name'] ) ? (string) $file['tmp_name'] : '';
		$ext  = isset( $file['name'] ) ? strtolower( pathinfo( sanitize_file_name( (string) $file['name'] ), PATHINFO_EXTENSION ) ) : '';
		$size = isset( $file['size'] ) ? (int) $file['size'] : 0;
		if ( UPLOAD_ERR_OK !== (int) ( $file['error'] ?? UPLOAD_ERR_NO_FILE ) || '' === $tmp || ! is_uploaded_file( $tmp ) || 'json' !== $ext || $size < 1 || $size > 262144 ) {
			wp_safe_redirect( add_query_arg( 'docuknow_msg', 'bad_settings', $back ) );
			exit;
		}
		$data = json_decode( (string) file_get_contents( $tmp ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- uploaded temp file, size limited.
		if ( ! is_array( $data ) || empty( $data['docuknow_settings'] ) || ! isset( $data['settings'] ) || ! is_array( $data['settings'] ) ) {
			wp_safe_redirect( add_query_arg( 'docuknow_msg', 'bad_settings', $back ) );
			exit;
		}
		update_option( Settings::OPTION, Settings::sanitize( $data['settings'] ) );
		wp_safe_redirect( add_query_arg( 'docuknow_msg', 'settings_in', $back ) );
		exit;
	}

	/**
	 * Create one doc from a row.
	 *
	 * @param array<string,string> $row     Row.
	 * @param bool                 $publish Publish instead of draft.
	 */
	public static function insert( array $row, bool $publish ): bool {
		$id = wp_insert_post(
			wp_slash( array(
				'post_type'    => Components::POST_TYPE,
				'post_title'   => sanitize_text_field( (string) ( $row['title'] ?? '' ) ),
				'post_content' => wp_kses_post( (string) ( $row['content'] ?? '' ) ),
				'post_excerpt' => sanitize_textarea_field( (string) ( $row['excerpt'] ?? '' ) ),
				'post_status'  => $publish && 'publish' === ( $row['status'] ?? '' ) ? 'publish' : 'draft',
				'menu_order'   => (int) ( $row['menu_order'] ?? 0 ),
			) ),
			true
		);
		if ( is_wp_error( $id ) || ! $id ) {
			return false;
		}
		foreach ( array(
			'kb'         => Components::TAX_KB,
			'categories' => Components::TAX_CAT,
		) as $col => $tax ) {
			$names = array_filter( array_map( 'sanitize_text_field', explode( '|', (string) ( $row[ $col ] ?? '' ) ) ) );
			if ( $names ) {
				wp_set_object_terms( (int) $id, array_values( $names ), $tax );
			}
		}
		return true;
	}

	/**
	 * One label-and-control row.
	 *
	 * @param string $label   Row title.
	 * @param string $help    Short description.
	 * @param string $control Control markup (already escaped).
	 * @param string $attr    Extra attributes for the row (already escaped).
	 */
	private static function row( string $label, string $help, string $control, string $attr = '' ): string {
		return '<div class="dkx-ierow"' . $attr . '><div class="dkx-ierow__text"><strong>' . esc_html( $label ) . '</strong>' . ( '' !== $help ? '<span>' . esc_html( $help ) . '</span>' : '' ) . '</div><div class="dkx-ierow__ctl">' . $control . '</div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- label and help escaped above, control escaped by the caller.
	}

	/**
	 * File picker box.
	 *
	 * @param string $accept Accepted extensions.
	 * @param string $label  Prompt.
	 */
	private static function drop( string $accept, string $label ): string {
		return '<label class="dkx-drop"><input type="file" name="docuknow_file" accept="' . esc_attr( $accept ) . '" required data-ie-file />' . Icons::get( 'plus' ) . '<span data-ie-filename>' . esc_html( $label ) . '</span></label>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icons builds its own markup.
	}

	/**
	 * Select list of data sets.
	 *
	 * @param string $name   Field name.
	 * @param bool   $filter Mark it as the export switch that shows the docs filter.
	 */
	private static function type_select( string $name, bool $filter = false ): string {
		$out = '<select name="' . esc_attr( $name ) . '"' . ( $filter ? ' data-ie-type-select' : ' data-ie-import-type' ) . '>';
		foreach ( DataSets::all() as $key => $set ) {
			$out .= '<option value="' . esc_attr( $key ) . '">' . esc_html( $set['label'] ) . '</option>';
		}
		return $out . '</select>';
	}

	/**
	 * Select list of terms.
	 *
	 * @param string $name     Field name.
	 * @param string $taxonomy Taxonomy.
	 */
	private static function term_select( string $name, string $taxonomy ): string {
		$terms = get_terms( array( 'taxonomy' => $taxonomy, 'hide_empty' => false ) );
		$out   = '<select name="' . esc_attr( $name ) . '">';
		if ( is_array( $terms ) ) {
			foreach ( $terms as $t ) {
				$out .= '<option value="' . esc_attr( (string) $t->term_id ) . '">' . esc_html( $t->name ) . '</option>';
			}
		}
		return $out . '</select>';
	}

	/**
	 * Page output.
	 */
	public static function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		Assets::enqueue();
		$msg  = isset( $_GET['docuknow_msg'] ) ? sanitize_key( wp_unslash( $_GET['docuknow_msg'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read only message.
		$n    = isset( $_GET['docuknow_n'] ) ? absint( wp_unslash( $_GET['docuknow_n'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$post = admin_url( 'admin-post.php' );
		Ui::open( __( 'Settings', 'docuknow' ) );
		echo '<div class="dkx-settings">' . Ui::nav( 'tools' ) . '<div class="dkx-main dk-admin"><div class="dkx-card dkx-card--sec dkx-ie" data-ie-root>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in Ui::nav().
		echo '<h2>' . esc_html__( 'Import / Export', 'docuknow' ) . '</h2>';
		if ( 'imported' === $msg ) {
			/* translators: %d: number of items. */
			echo '<div class="notice notice-success inline"><p>' . esc_html( sprintf( _n( '%d item imported.', '%d items imported.', $n, 'docuknow' ), $n ) ) . '</p></div>';
		} elseif ( 'bad_file' === $msg ) {
			echo '<div class="notice notice-error inline"><p>' . esc_html__( 'Choose a .csv or .xml file up to 2 MB.', 'docuknow' ) . '</p></div>';
		} elseif ( 'settings_in' === $msg ) {
			echo '<div class="notice notice-success inline"><p>' . esc_html__( 'Settings imported.', 'docuknow' ) . '</p></div>';
		} elseif ( 'bad_settings' === $msg ) {
			echo '<div class="notice notice-error inline"><p>' . esc_html__( 'Choose a DocuKnow settings .json file up to 256 KB.', 'docuknow' ) . '</p></div>';
		}

		$tab = isset( $_GET['ie'] ) && 'export' === sanitize_key( wp_unslash( $_GET['ie'] ) ) ? 'export' : 'import'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read only.
		echo '<div class="dkx-seg" role="tablist" data-ie-nav="top"><button type="button" role="tab" data-ie-tab="import">' . esc_html__( 'Import', 'docuknow' ) . '</button><button type="button" role="tab" data-ie-tab="export">' . esc_html__( 'Export', 'docuknow' ) . '</button></div>';

		// Import.
		echo '<div data-ie-panel="import" data-ie-in="top"' . ( 'import' === $tab ? '' : ' hidden' ) . '>';
		echo '<div class="dkx-seg dkx-seg--sub" role="tablist" data-ie-nav="import"><button type="button" role="tab" data-ie-tab="idocs">' . esc_html__( 'Import Data', 'docuknow' ) . '</button><button type="button" role="tab" data-ie-tab="iset">' . esc_html__( 'Import Settings', 'docuknow' ) . '</button></div>';
		echo '<div data-ie-panel="idocs" data-ie-in="import"><form method="post" enctype="multipart/form-data" action="' . esc_url( $post ) . '"><input type="hidden" name="action" value="docuknow_import" />';
		wp_nonce_field( 'docuknow_import' );
		$sample = '<a href="' . esc_url( add_query_arg( array( 'action' => 'docuknow_sample_csv', 'type' => 'docs' ), $post ) ) . '" data-ie-sample="' . esc_url( add_query_arg( 'action', 'docuknow_sample_csv', $post ) ) . '">' . esc_html__( 'Download sample csv file', 'docuknow' ) . '</a>';
		echo self::row( __( 'Select Data Type', 'docuknow' ), __( 'Choose what the file contains.', 'docuknow' ), self::type_select( 'type' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in row().
		echo '<div class="dkx-ierow"><div class="dkx-ierow__text"><strong>' . esc_html__( 'Import File', 'docuknow' ) . '</strong><span>' . esc_html__( 'Upload a .csv or .xml file.', 'docuknow' ) . ' ' . $sample . '</span></div><div class="dkx-ierow__ctl">' . self::drop( '.csv,.xml', __( 'Click to upload', 'docuknow' ) ) . '</div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- every part is escaped where it is built.
		echo Ui::switch_row( 'docuknow_publish', false, __( 'Publish imported items', 'docuknow' ), __( 'Off: everything is saved as a draft. Does not apply to knowledge bases and categories.', 'docuknow' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in switch_row().
		echo '<p class="dkc-desc">' . esc_html( sprintf( /* translators: %d: row limit. */ __( 'Up to %d rows per file. Download the sample file to see the columns for each data type. The free limits for knowledge bases and pricing plans still apply.', 'docuknow' ), Transfer::MAX_ROWS ) ) . '</p>';
		echo '<p><button type="submit" class="dk-btn dk-btn--primary">' . esc_html__( 'Import', 'docuknow' ) . '</button></p></form></div>';
		echo '<div data-ie-panel="iset" data-ie-in="import" hidden><form method="post" enctype="multipart/form-data" action="' . esc_url( $post ) . '"><input type="hidden" name="action" value="docuknow_import_settings" />';
		wp_nonce_field( 'docuknow_import_settings' );
		echo self::row( __( 'Import Settings', 'docuknow' ), __( 'Upload a settings .json file exported from DocuKnow. It replaces the current settings.', 'docuknow' ), self::drop( '.json', __( 'Click to upload', 'docuknow' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in row() and drop().
		echo '<p><button type="submit" class="dk-btn dk-btn--primary">' . esc_html__( 'Import settings', 'docuknow' ) . '</button></p></form></div>';
		echo '</div>';

		// Export.
		echo '<div data-ie-panel="export" data-ie-in="top"' . ( 'export' === $tab ? '' : ' hidden' ) . '>';
		echo '<div class="dkx-seg dkx-seg--sub" role="tablist" data-ie-nav="export"><button type="button" role="tab" data-ie-tab="edocs">' . esc_html__( 'Export Data', 'docuknow' ) . '</button><button type="button" role="tab" data-ie-tab="eset">' . esc_html__( 'Export Settings', 'docuknow' ) . '</button></div>';
		echo '<div data-ie-panel="edocs" data-ie-in="export"><form method="post" action="' . esc_url( $post ) . '"><input type="hidden" name="action" value="docuknow_export" />';
		wp_nonce_field( 'docuknow_export' );
		echo self::row( __( 'Select Data Type', 'docuknow' ), __( 'Choose what to export.', 'docuknow' ), self::type_select( 'type', true ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in row().
		echo '<div data-ie-type="docs">';
		echo self::row( __( 'Select Documentations', 'docuknow' ), __( 'Export all documentations, one knowledge base, or one doc category.', 'docuknow' ), '<select name="scope" data-ie-scope><option value="all">' . esc_html__( 'All documentations', 'docuknow' ) . '</option><option value="kb">' . esc_html__( 'Knowledge base', 'docuknow' ) . '</option><option value="cat">' . esc_html__( 'Doc category', 'docuknow' ) . '</option></select>' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in row().
		echo self::row( __( 'Select Knowledge Base', 'docuknow' ), __( 'Only documentations in this knowledge base are exported.', 'docuknow' ), self::term_select( 'kb_term', Components::TAX_KB ), ' data-ie-when="kb" hidden' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in row().
		echo self::row( __( 'Select Category', 'docuknow' ), __( 'Only documentations in this category are exported.', 'docuknow' ), self::term_select( 'cat_term', Components::TAX_CAT ), ' data-ie-when="cat" hidden' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in row().
		echo '</div>';
		echo self::row( __( 'Select File Type', 'docuknow' ), __( 'Choose a file type.', 'docuknow' ), '<select name="format"><option value="csv">.csv</option><option value="xml">.xml</option></select>' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in row().
		echo '<p><button type="submit" class="dk-btn dk-btn--primary">' . esc_html__( 'Proceed', 'docuknow' ) . '</button></p></form></div>';
		echo '<div data-ie-panel="eset" data-ie-in="export" hidden><form method="post" action="' . esc_url( $post ) . '"><input type="hidden" name="action" value="docuknow_export_settings" />';
		wp_nonce_field( 'docuknow_export_settings' );
		echo self::row( __( 'Export Settings', 'docuknow' ), __( 'Download your DocuKnow settings (pack, colors, layout, help cards) as a .json file.', 'docuknow' ), '<button type="submit" class="dk-btn dk-btn--primary">' . esc_html__( 'Download settings', 'docuknow' ) . '</button>' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in row().
		echo '</form></div></div>';

		echo '</div>';
		BetterDocsImport::card( $msg, $n );
		self::demo_card( $msg, $n );
		echo '</div></div>';
		Ui::close();
	}

	/**
	 * Demo content card: load, update or remove the Orbit CRM sample.
	 *
	 * @param string $msg Result key.
	 * @param int    $n   Count for the result.
	 */
	private static function demo_card( string $msg, int $n ): void {
		$post   = admin_url( 'admin-post.php' );
		$loaded = DemoContent::loaded();
		echo '<div class="dkx-card dkx-card--sec dkx-demo" id="dk-demo"><h2>' . esc_html__( 'Demo content', 'docuknow' ) . '</h2>';
		if ( 'demo_loaded' === $msg ) {
			/* translators: %d: number of docs. */
			echo '<div class="notice notice-success inline"><p>' . esc_html( sprintf( __( 'Demo loaded: %d docs, with a demo page for every series.', 'docuknow' ), $n ) ) . '</p></div>';
		} elseif ( 'demo_removed' === $msg ) {
			echo '<div class="notice notice-success inline"><p>' . esc_html__( 'Demo removed. Its posts and pages are in the trash.', 'docuknow' ) . '</p></div>';
		} elseif ( 'demo_fail' === $msg ) {
			echo '<div class="notice notice-error inline"><p>' . esc_html__( 'The demo could not be loaded.', 'docuknow' ) . '</p></div>';
		} elseif ( 'demo_confirm' === $msg ) {
			echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'Switch on "Yes, remove the demo" first.', 'docuknow' ) . '</p></div>';
		}
		echo '<p class="dkc-desc">' . esc_html__( 'Orbit CRM is a complete sample product: 3 knowledge bases, 8 categories, 18 docs, 6 releases, 3 pricing plans with an FAQ, and a glossary. A demo page is made for every series you can use, so you can compare them with real content.', 'docuknow' ) . '</p>';
		echo '<div class="dkx-demo__actions">';
		if ( $loaded ) {
			$index = (int) ( DemoContent::state()['pages']['page:docuknow-demo'] ?? 0 );
			if ( $index && get_post( $index ) ) {
				echo '<p><a class="dk-btn dk-btn--outline" href="' . esc_url( (string) get_permalink( $index ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'Open the demo pages', 'docuknow' ) . '</a></p>';
			}
		}
		echo '<form method="post" action="' . esc_url( $post ) . '"><input type="hidden" name="action" value="docuknow_demo_load" />';
		wp_nonce_field( 'docuknow_demo_load' );
		echo '<p><button type="submit" class="dk-btn dk-btn--primary">' . esc_html( $loaded ? __( 'Update demo content', 'docuknow' ) : __( 'Load demo content', 'docuknow' ) ) . '</button></p></form></div>';
		if ( $loaded ) {
			echo '<form method="post" action="' . esc_url( $post ) . '" class="dkx-demo__remove"><input type="hidden" name="action" value="docuknow_demo_remove" />';
			wp_nonce_field( 'docuknow_demo_remove' );
			echo Ui::switch_row( 'docuknow_demo_confirm', false, __( 'Yes, remove the demo', 'docuknow' ), __( 'Its posts and pages go to the trash; its knowledge bases, categories and product are deleted.', 'docuknow' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in switch_row().
			echo '<p class="dkx-card__actions"><button type="submit" class="dk-btn dk-btn--outline">' . esc_html__( 'Remove demo content', 'docuknow' ) . '</button></p></form>';
		}
		echo '</div>';
	}

	/**
	 * Load or update the demo.
	 */
	public static function demo_load(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'docuknow' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'docuknow_demo_load' );
		$result = DemoContent::load();
		self::demo_back( $result['ok'] ? 'demo_loaded' : 'demo_fail', $result['docs'] );
	}

	/**
	 * Remove the demo (needs the confirm switch).
	 */
	public static function demo_remove(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'docuknow' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'docuknow_demo_remove' );
		if ( empty( $_POST['docuknow_demo_confirm'] ) ) {
			self::demo_back( 'demo_confirm', 0 );
		}
		self::demo_back( 'demo_removed', DemoContent::remove() );
	}

	/**
	 * Back to the demo card.
	 *
	 * @param string $msg Result key.
	 * @param int    $n   Count.
	 */
	private static function demo_back( string $msg, int $n ): void {
		wp_safe_redirect( add_query_arg( array( 'page' => self::SLUG, 'docuknow_msg' => $msg, 'docuknow_n' => $n ), admin_url( 'admin.php' ) ) . '#dk-demo' );
		exit;
	}
}
