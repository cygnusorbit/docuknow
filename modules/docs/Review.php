<?php
/**
 * Doc owner and review date, plus an admin list of stale docs.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Modules\Docs;

defined( 'ABSPATH' ) || exit;

final class Review {

	public const OWNER = 'dk_owner';
	public const DATE  = 'dk_review_date';
	private const NONCE = 'docuknow_review';

	/**
	 * Hook registration.
	 */
	public static function init(): void {
		register_post_meta(
			Components::POST_TYPE,
			self::OWNER,
			array(
				'type'              => 'integer',
				'single'            => true,
				'default'           => 0,
				'show_in_rest'      => true,
				'sanitize_callback' => 'absint',
				'auth_callback'     => static function (): bool {
					return current_user_can( 'edit_posts' );
				},
			)
		);
		register_post_meta(
			Components::POST_TYPE,
			self::DATE,
			array(
				'type'              => 'string',
				'single'            => true,
				'default'           => '',
				'show_in_rest'      => true,
				'sanitize_callback' => array( self::class, 'clean_date' ),
				'auth_callback'     => static function (): bool {
					return current_user_can( 'edit_posts' );
				},
			)
		);
		if ( is_admin() ) {
			add_action( 'add_meta_boxes_' . Components::POST_TYPE, array( self::class, 'add_box' ) );
			add_action( 'save_post_' . Components::POST_TYPE, array( self::class, 'save' ), 10, 2 );
			add_action( 'admin_menu', array( self::class, 'menu' ), 20 );
		}
	}

	/**
	 * Y-m-d check.
	 *
	 * @param string $value Date.
	 */
	public static function valid_date( string $value ): bool {
		if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m ) ) {
			return false;
		}
		return checkdate( (int) $m[2], (int) $m[3], (int) $m[1] );
	}

	/**
	 * Valid date or empty.
	 *
	 * @param mixed $value Raw value.
	 */
	public static function clean_date( $value ): string {
		$value = is_string( $value ) ? trim( $value ) : '';
		return self::valid_date( $value ) ? $value : '';
	}

	/**
	 * Whether a review date is in the past.
	 *
	 * @param string $date Y-m-d.
	 * @param string $today Y-m-d.
	 */
	public static function is_stale( string $date, string $today ): bool {
		return self::valid_date( $date ) && $date < $today;
	}

	/**
	 * Meta box.
	 */
	public static function add_box(): void {
		add_meta_box( 'docuknow_review', __( 'Owner and review', 'docuknow' ), array( self::class, 'render_box' ), Components::POST_TYPE, 'side', 'default' );
	}

	/**
	 * Meta box output.
	 *
	 * @param \WP_Post $post Doc.
	 */
	public static function render_box( \WP_Post $post ): void {
		wp_nonce_field( self::NONCE, self::NONCE . '_nonce' );
		$owner = (int) get_post_meta( $post->ID, self::OWNER, true );
		$date  = (string) get_post_meta( $post->ID, self::DATE, true );
		echo '<p><label for="dk_owner">' . esc_html__( 'Owner', 'docuknow' ) . '</label><br />';
		wp_dropdown_users(
			array(
				'name'             => 'dk_owner',
				'id'               => 'dk_owner',
				'selected'         => $owner,
				'show_option_none' => __( 'None', 'docuknow' ),
				'capability'       => 'edit_posts',
			)
		);
		echo '</p><p><label for="dk_review_date">' . esc_html__( 'Review by', 'docuknow' ) . '</label><br />';
		echo '<input type="date" id="dk_review_date" name="dk_review_date" value="' . esc_attr( $date ) . '" /></p>';
		$counts = Feedback::counts( $post->ID );
		echo '<p class="description">' . esc_html(
			sprintf(
				/* translators: 1: yes votes, 2: no votes. */
				__( 'Helpful: %1$d yes, %2$d no', 'docuknow' ),
				$counts['yes'],
				$counts['no']
			)
		) . '</p>';
	}

	/**
	 * Save the meta box.
	 *
	 * @param int      $post_id Post ID.
	 * @param \WP_Post $post    Post.
	 */
	public static function save( int $post_id, \WP_Post $post ): void {
		unset( $post );
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
			return;
		}
		$nonce = isset( $_POST[ self::NONCE . '_nonce' ] ) ? sanitize_text_field( wp_unslash( $_POST[ self::NONCE . '_nonce' ] ) ) : '';
		if ( '' === $nonce || ! wp_verify_nonce( $nonce, self::NONCE ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$owner = isset( $_POST['dk_owner'] ) ? absint( wp_unslash( $_POST['dk_owner'] ) ) : 0;
		$date  = isset( $_POST['dk_review_date'] ) ? self::clean_date( sanitize_text_field( wp_unslash( $_POST['dk_review_date'] ) ) ) : '';
		update_post_meta( $post_id, self::OWNER, $owner );
		update_post_meta( $post_id, self::DATE, $date );
	}

	/**
	 * Stale docs page under DocuKnow.
	 */
	public static function menu(): void {
		add_submenu_page(
			'docuknow',
			__( 'Stale documentations', 'docuknow' ),
			__( 'Stale documentations', 'docuknow' ),
			'edit_posts',
			'docuknow-stale',
			array( self::class, 'render_stale' )
		);
	}

	/**
	 * Stale docs list: review date passed.
	 */
	public static function render_stale(): void {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return;
		}
		$today = wp_date( 'Y-m-d' );
		$docs  = get_posts(
			array(
				'post_type'      => Components::POST_TYPE,
				'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
				'posts_per_page' => 200,
				'no_found_rows'  => true,
				'meta_key'       => self::DATE, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- admin only, 200 rows.
				'orderby'        => 'meta_value',
				'order'          => 'ASC',
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- admin only.
					array(
						'key'     => self::DATE,
						'value'   => $today,
						'compare' => '<',
						'type'    => 'DATE',
					),
					array(
						'key'     => self::DATE,
						'value'   => '',
						'compare' => '!=',
					),
				),
			)
		);
		\DocuKnow\Core\Admin\Ui::open( __( 'Settings', 'docuknow' ) );
		echo '<div class="dkx-settings">' . \DocuKnow\Core\Admin\Ui::nav( 'stale' ) . '<div class="dkx-main dk-admin"><div class="dkx-card dkt">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in Ui::nav().
		if ( ! $docs ) {
			echo '<p style="padding:20px;margin:0">' . esc_html__( 'Nothing is overdue for review.', 'docuknow' ) . '</p></div></div></div>';
			\DocuKnow\Core\Admin\Ui::close();
			return;
		}
		echo '<div class="dkt-wrap"><table class="dkt-table dkc-table"><thead><tr><th>' . esc_html__( 'Doc', 'docuknow' ) . '</th><th>' . esc_html__( 'Owner', 'docuknow' ) . '</th><th>' . esc_html__( 'Review by', 'docuknow' ) . '</th><th>' . esc_html__( 'Overdue', 'docuknow' ) . '</th><th class="dkt-act">' . esc_html__( 'Actions', 'docuknow' ) . '</th></tr></thead><tbody>';
		foreach ( $docs as $doc ) {
			$user = get_userdata( (int) get_post_meta( $doc->ID, self::OWNER, true ) );
			$edit = get_edit_post_link( $doc->ID );
			$due  = (string) get_post_meta( $doc->ID, self::DATE, true );
			if ( '' === $due ) {
				continue;
			}
			$days = max( 1, (int) floor( ( strtotime( $today ) - strtotime( $due ) ) / DAY_IN_SECONDS ) );
			echo '<tr><td><strong class="dkt-title">' . esc_html( get_the_title( $doc ) ) . '</strong></td>';
			echo '<td>' . esc_html( $user ? $user->display_name : '-' ) . '</td><td>' . esc_html( $due ) . '</td>';
			/* translators: %s: number of days. */
			echo '<td><span class="dkx-tag dkx-tag--muted">' . esc_html( sprintf( _n( '%s day', '%s days', $days, 'docuknow' ), number_format_i18n( $days ) ) ) . '</span></td>';
			echo '<td class="dkt-act">';
			if ( $edit ) {
				echo '<span class="dkc-actions"><a class="dkc-icon" href="' . esc_url( $edit ) . '" title="' . esc_attr__( 'Edit', 'docuknow' ) . '" aria-label="' . esc_attr__( 'Edit', 'docuknow' ) . '">' . \DocuKnow\Core\Icons::get( 'edit' ) . '</a></span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icons builds its own markup.
			}
			echo '</td></tr>';
		}
		echo '</tbody></table></div></div></div></div>';
		\DocuKnow\Core\Admin\Ui::close();
	}
}
