<?php
/**
 * Downloads attached to a doc (media library files), shown as a list under the content.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Modules\Docs;

defined( 'ABSPATH' ) || exit;

final class Attachments {

	public const META   = 'docuknow_attachments';
	private const NONCE = 'docuknow_attachments';
	private const MAX   = 20;

	/**
	 * Hook registration (called on 'init').
	 */
	public static function init(): void {
		if ( ! is_admin() ) {
			return;
		}
		add_action( 'add_meta_boxes_' . Components::POST_TYPE, array( self::class, 'add_box' ) );
		add_action( 'save_post_' . Components::POST_TYPE, array( self::class, 'save' ) );
		add_action( 'admin_enqueue_scripts', array( self::class, 'assets' ) );
	}

	/**
	 * Clean a list of ids to existing attachments only.
	 *
	 * @param mixed $raw Comma separated string or array.
	 * @return int[]
	 */
	public static function clean( $raw ): array {
		$list = is_array( $raw ) ? $raw : explode( ',', (string) $raw );
		$ids  = array();
		foreach ( $list as $item ) {
			$id = absint( $item );
			if ( $id > 0 && ! in_array( $id, $ids, true ) && 'attachment' === get_post_type( $id ) ) {
				$ids[] = $id;
			}
			if ( count( $ids ) >= self::MAX ) {
				break;
			}
		}
		return $ids;
	}

	/**
	 * Stored ids.
	 *
	 * @param int $post_id Doc ID.
	 * @return int[]
	 */
	public static function ids( int $post_id ): array {
		$raw = get_post_meta( $post_id, self::META, true );
		return is_array( $raw ) ? array_values( array_filter( array_map( 'absint', $raw ) ) ) : array();
	}

	/**
	 * Meta box.
	 */
	public static function add_box(): void {
		add_meta_box( 'docuknow_attachments', __( 'Downloads', 'docuknow' ), array( self::class, 'render_box' ), Components::POST_TYPE, 'side', 'default' );
	}

	/**
	 * Meta box output.
	 *
	 * @param \WP_Post $post Doc.
	 */
	public static function render_box( \WP_Post $post ): void {
		wp_nonce_field( self::NONCE, self::NONCE . '_nonce' );
		$ids = self::ids( $post->ID );
		echo '<div data-dk-attach>';
		echo '<input type="hidden" name="docuknow_attachments" value="' . esc_attr( implode( ',', $ids ) ) . '" />';
		echo '<ul class="dk-attach__list">';
		foreach ( $ids as $id ) {
			echo '<li>' . esc_html( get_the_title( $id ) ) . '</li>';
		}
		echo '</ul><button type="button" class="button" data-dk-pick>' . esc_html__( 'Choose files', 'docuknow' ) . '</button></div>';
	}

	/**
	 * Load the media picker script on doc screens.
	 *
	 * @param string $hook Admin page hook.
	 */
	public static function assets( string $hook ): void {
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			return;
		}
		$screen = get_current_screen();
		if ( ! $screen || Components::POST_TYPE !== $screen->post_type ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_script( 'docuknow-attachments', DOCUKNOW_URL . 'assets/js/attachments.js', array(), \DocuKnow\Core\Assets::ver( 'assets/js/attachments.js' ), true );
		wp_localize_script( 'docuknow-attachments', 'docuknowAttach', array( 'title' => __( 'Choose files', 'docuknow' ) ) );
	}

	/**
	 * Save.
	 *
	 * @param int $post_id Post ID.
	 */
	public static function save( int $post_id ): void {
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
			return;
		}
		$nonce = isset( $_POST[ self::NONCE . '_nonce' ] ) ? sanitize_text_field( wp_unslash( $_POST[ self::NONCE . '_nonce' ] ) ) : '';
		if ( '' === $nonce || ! wp_verify_nonce( $nonce, self::NONCE ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$raw = isset( $_POST['docuknow_attachments'] ) ? sanitize_text_field( wp_unslash( $_POST['docuknow_attachments'] ) ) : '';
		$ids = self::clean( $raw );
		if ( $ids ) {
			update_post_meta( $post_id, self::META, $ids );
		} else {
			delete_post_meta( $post_id, self::META );
		}
	}

	/**
	 * Download list for the front end.
	 *
	 * @param int $post_id Doc ID.
	 */
	public static function render( int $post_id ): string {
		$items = '';
		foreach ( self::ids( $post_id ) as $id ) {
			$url = wp_get_attachment_url( $id );
			if ( ! $url ) {
				continue;
			}
			$path  = get_attached_file( $id );
			$size  = $path && is_readable( $path ) ? ' <span class="dk-muted">(' . esc_html( size_format( (int) filesize( $path ) ) ) . ')</span>' : '';
			$items .= '<li><a href="' . esc_url( $url ) . '" download>' . esc_html( get_the_title( $id ) ) . '</a>' . $size . '</li>';
		}
		if ( '' === $items ) {
			return '';
		}
		return '<aside class="dk-downloads"><h3 class="dk-related__title">' . esc_html__( 'Downloads', 'docuknow' ) . '</h3><ul class="dk-list">' . $items . '</ul></aside>';
	}
}
