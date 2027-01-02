<?php
/**
 * Stale docs rule, "Mark as reviewed" and review reminders.
 *
 * A doc is stale when its review date has passed, or (when the age rule is on) when it was neither
 * edited nor marked as reviewed in the last N days. Marking a doc as reviewed records the date and
 * moves a passed review date forward. Weekly reminder emails go to each doc's owner (docs without an
 * owner go to the address in the settings). Reminders are off by default; nothing leaves the site
 * except those emails.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Modules\Docs;

defined( 'ABSPATH' ) || exit;

final class StaleRule {

	public const OPTION   = 'docuknow_stale';
	public const REVIEWED = 'docuknow_reviewed_at';
	public const HOOK     = 'docuknow_stale_remind';
	private const NONCE   = 'docuknow_stale';
	private const LIMIT   = 200;

	/**
	 * Hooks.
	 */
	public static function init(): void {
		add_action( self::HOOK, array( self::class, 'remind' ) );
		register_post_meta(
			Components::POST_TYPE,
			self::REVIEWED,
			array(
				'type'          => 'integer',
				'single'        => true,
				'default'       => 0,
				'show_in_rest'  => true,
				'auth_callback' => static function (): bool {
					return current_user_can( 'edit_posts' );
				},
			)
		);
		if ( is_admin() ) {
			add_action( 'admin_post_docuknow_stale', array( self::class, 'handle' ) );
			add_action( 'docuknow_review_box', array( self::class, 'box_row' ) );
			add_action( 'save_post_' . Components::POST_TYPE, array( self::class, 'save_box' ), 20 );
		}
	}

	/**
	 * Settings with defaults.
	 *
	 * @return array{age_on:bool,age_days:int,remind_on:bool,remind_to:string}
	 */
	public static function get(): array {
		$s = get_option( self::OPTION, array() );
		$s = is_array( $s ) ? $s : array();
		return array(
			'age_on'    => ! empty( $s['age_on'] ),
			'age_days'  => max( 7, min( 1095, (int) ( $s['age_days'] ?? 180 ) ) ),
			'remind_on' => ! empty( $s['remind_on'] ),
			'remind_to' => (string) ( $s['remind_to'] ?? '' ),
		);
	}

	/**
	 * Why a doc is stale, or '' when it is not. Pure: all inputs passed in.
	 *
	 * @param string $review   Review date Y-m-d ('' = none).
	 * @param int    $modified Last edit, Unix time.
	 * @param int    $reviewed Last "marked as reviewed", Unix time (0 = never).
	 * @param string $today    Y-m-d.
	 * @param int    $now      Unix time.
	 * @param bool   $age_on   Age rule on.
	 * @param int    $days     Age limit in days.
	 * @return string 'date', 'age' or ''.
	 */
	public static function reason( string $review, int $modified, int $reviewed, string $today, int $now, bool $age_on, int $days ): string {
		if ( Review::is_stale( $review, $today ) ) {
			return 'date';
		}
		if ( $age_on && max( $modified, $reviewed ) < $now - $days * 86400 ) {
			return 'age';
		}
		return '';
	}

	/**
	 * Stale docs, oldest first.
	 *
	 * @return array<int,array{post:\WP_Post,reason:string,since:int}>
	 */
	public static function docs(): array {
		$s     = self::get();
		$today = wp_date( 'Y-m-d' );
		$now   = time();
		$ids   = get_posts(
			array(
				'post_type'      => Components::POST_TYPE,
				'post_status'    => array( 'publish', 'private' ),
				'posts_per_page' => self::LIMIT,
				'no_found_rows'  => true,
				'fields'         => 'ids',
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- admin list and weekly email, max 200 rows.
					array(
						'key'     => Review::DATE,
						'value'   => $today,
						'compare' => '<',
						'type'    => 'DATE',
					),
					array(
						'key'     => Review::DATE,
						'value'   => '',
						'compare' => '!=',
					),
				),
			)
		);
		if ( $s['age_on'] ) {
			$old = get_posts(
				array(
					'post_type'      => Components::POST_TYPE,
					'post_status'    => array( 'publish', 'private' ),
					'posts_per_page' => self::LIMIT,
					'no_found_rows'  => true,
					'fields'         => 'ids',
					'orderby'        => 'modified',
					'order'          => 'ASC',
					'date_query'     => array(
						array(
							'column' => 'post_modified_gmt',
							'before' => gmdate( 'Y-m-d H:i:s', $now - $s['age_days'] * DAY_IN_SECONDS ),
						),
					),
				)
			);
			$ids = array_values( array_unique( array_merge( (array) $ids, (array) $old ) ) );
		}
		$out = array();
		foreach ( $ids as $id ) {
			$post = get_post( (int) $id );
			if ( ! $post ) {
				continue;
			}
			$review   = (string) get_post_meta( $post->ID, Review::DATE, true );
			$modified = (int) get_post_modified_time( 'U', true, $post );
			$reviewed = (int) get_post_meta( $post->ID, self::REVIEWED, true );
			$why      = self::reason( $review, $modified, $reviewed, $today, $now, $s['age_on'], $s['age_days'] );
			if ( '' === $why ) {
				continue;
			}
			$since = 'date' === $why ? (int) strtotime( $review ) : max( $modified, $reviewed );
			$out[] = array(
				'post'   => $post,
				'reason' => $why,
				'since'  => $since,
			);
		}
		usort(
			$out,
			static function ( array $a, array $b ): int {
				return $a['since'] <=> $b['since'];
			}
		);
		return $out;
	}

	/**
	 * Record a review. A review date that has passed moves forward by the age limit.
	 *
	 * @param int $post_id Doc.
	 */
	public static function mark( int $post_id ): void {
		update_post_meta( $post_id, self::REVIEWED, time() );
		update_post_meta( $post_id, 'docuknow_reviewed_by', get_current_user_id() );
		$review = (string) get_post_meta( $post_id, Review::DATE, true );
		if ( Review::valid_date( $review ) && $review <= wp_date( 'Y-m-d' ) ) {
			update_post_meta( $post_id, Review::DATE, wp_date( 'Y-m-d', time() + self::get()['age_days'] * DAY_IN_SECONDS ) );
		}
	}

	/**
	 * Form actions: save the rule, mark reviewed (one or several).
	 */
	public static function handle(): void {
		check_admin_referer( self::NONCE );
		$do = isset( $_POST['do'] ) ? sanitize_key( wp_unslash( $_POST['do'] ) ) : '';
		if ( 'rule' === $do ) {
			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( esc_html__( 'You do not have permission to do this.', 'docuknow' ), '', array( 'response' => 403 ) );
			}
			$to = isset( $_POST['remind_to'] ) ? sanitize_email( wp_unslash( $_POST['remind_to'] ) ) : '';
			$s  = array(
				'age_on'    => ! empty( $_POST['age_on'] ),
				'age_days'  => isset( $_POST['age_days'] ) ? max( 7, min( 1095, absint( $_POST['age_days'] ) ) ) : 180,
				'remind_on' => ! empty( $_POST['remind_on'] ),
				'remind_to' => is_email( $to ) ? $to : '',
			);
			update_option( self::OPTION, $s, false );
			self::schedule( $s['remind_on'] );
			wp_safe_redirect( add_query_arg( 'docuknow_msg', 'rule', admin_url( 'admin.php?page=docuknow-stale' ) ) );
			exit;
		}
		$one  = isset( $_POST['one'] ) ? absint( $_POST['one'] ) : 0;
		$ids  = $one ? array( $one ) : ( isset( $_POST['ids'] ) ? array_filter( array_map( 'absint', (array) wp_unslash( $_POST['ids'] ) ) ) : array() );
		$done = 0;
		foreach ( array_slice( $ids, 0, self::LIMIT ) as $id ) {
			if ( Components::POST_TYPE === get_post_type( $id ) && current_user_can( 'edit_post', $id ) ) {
				self::mark( $id );
				++$done;
			}
		}
		wp_safe_redirect( add_query_arg( array( 'docuknow_msg' => 'reviewed', 'docuknow_n' => $done ), admin_url( 'admin.php?page=docuknow-stale' ) ) );
		exit;
	}

	/**
	 * Keep the weekly reminder in line with the setting.
	 *
	 * @param bool $on Reminders on.
	 */
	public static function schedule( bool $on ): void {
		wp_clear_scheduled_hook( self::HOOK );
		if ( $on ) {
			wp_schedule_event( strtotime( 'next monday 09:00', time() ) ?: time() + WEEK_IN_SECONDS, 'weekly', self::HOOK );
		}
	}

	/**
	 * Weekly reminder: one email per owner with their stale docs.
	 */
	public static function remind(): void {
		$s = self::get();
		if ( ! $s['remind_on'] ) {
			return;
		}
		$groups = array();
		foreach ( self::docs() as $row ) {
			$owner = get_userdata( (int) get_post_meta( $row['post']->ID, Review::OWNER, true ) );
			$to    = $owner && is_email( $owner->user_email ) ? $owner->user_email : ( '' !== $s['remind_to'] ? $s['remind_to'] : (string) get_option( 'admin_email' ) );
			$groups[ $to ][] = $row;
		}
		$site = wp_specialchars_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES );
		foreach ( $groups as $to => $rows ) {
			$lines = array();
			foreach ( array_slice( $rows, 0, 50 ) as $row ) {
				$lines[] = '- ' . wp_strip_all_tags( get_the_title( $row['post'] ) ) . ' (' . self::reason_text( $row['reason'] ) . ')' . "\n  " . admin_url( 'post.php?post=' . $row['post']->ID . '&action=edit' );
			}
			/* translators: 1: number of docs, 2: site name. */
			$subject = sprintf( _n( '%1$d doc needs a review on %2$s', '%1$d docs need a review on %2$s', count( $rows ), 'docuknow' ), count( $rows ), $site );
			$body    = __( 'These docs are due for a review. Open each one, check it is still right, and press "Mark as reviewed" (or edit it).', 'docuknow' ) . "\n\n" . implode( "\n", $lines ) . "\n\n"
				/* translators: %s: address of the stale docs screen. */
				. sprintf( __( 'All stale docs: %s', 'docuknow' ), admin_url( 'admin.php?page=docuknow-stale' ) );
			wp_mail( $to, $subject, $body );
		}
	}

	/**
	 * Reason label.
	 *
	 * @param string $reason date or age.
	 */
	public static function reason_text( string $reason ): string {
		return 'date' === $reason ? __( 'review date passed', 'docuknow' ) : __( 'not updated or reviewed for a long time', 'docuknow' );
	}

	/**
	 * Extra row in the "Owner and review" box: last review and a switch to mark it reviewed on save.
	 *
	 * @param \WP_Post $post Doc.
	 */
	public static function box_row( $post ): void {
		$at = (int) get_post_meta( $post->ID, self::REVIEWED, true );
		$by = get_userdata( (int) get_post_meta( $post->ID, 'docuknow_reviewed_by', true ) );
		if ( $at ) {
			/* translators: 1: date, 2: user name. */
			echo '<p class="description">' . esc_html( sprintf( __( 'Last reviewed %1$s by %2$s', 'docuknow' ), wp_date( get_option( 'date_format' ), $at ), $by ? $by->display_name : '—' ) ) . '</p>';
		}
		echo '<p><label class="dk dk-switch-row" data-dk-scheme="light"><input type="checkbox" class="dk-switch" role="switch" name="docuknow_mark_reviewed" value="1" /> <span class="dk-switch-row__label">' . esc_html__( 'Mark as reviewed when I save', 'docuknow' ) . '</span></label></p>';
	}

	/**
	 * Save the switch from the box (the box's own nonce is checked first).
	 *
	 * @param int $post_id Doc.
	 */
	public static function save_box( int $post_id ): void {
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || empty( $_POST['docuknow_mark_reviewed'] ) ) {
			return;
		}
		$nonce = isset( $_POST['docuknow_review_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['docuknow_review_nonce'] ) ) : '';
		if ( '' === $nonce || ! wp_verify_nonce( $nonce, 'docuknow_review' ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		self::mark( $post_id );
	}

	/**
	 * The Stale documentations screen: rule card and the list with "Mark as reviewed".
	 */
	public static function render_page(): void {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return;
		}
		// P264: the field rows of the settings tabs.
		wp_enqueue_style( 'docuknow-features', DOCUKNOW_URL . 'assets/css/features.css', array( 'docuknow-admin-ui' ), \DocuKnow\Core\Assets::ver( 'assets/css/features.css' ) );
		$s    = self::get();
		$docs = array_filter( self::docs(), static fn( array $row ): bool => current_user_can( 'read_post', $row['post']->ID ) );
		$msg  = isset( $_GET['docuknow_msg'] ) ? sanitize_key( wp_unslash( $_GET['docuknow_msg'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only message.
		\DocuKnow\Core\Admin\Ui::open( __( 'Settings', 'docuknow' ) );
		echo '<div class="dkx-settings">' . \DocuKnow\Core\Admin\Ui::nav( 'stale' ) . '<div class="dkx-main dk-admin">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in Ui::nav().
		if ( 'rule' === $msg ) {
			echo '<div class="notice notice-success"><p>' . esc_html__( 'Stale rule saved.', 'docuknow' ) . '</p></div>';
		} elseif ( 'reviewed' === $msg ) {
			$n = isset( $_GET['docuknow_n'] ) ? absint( $_GET['docuknow_n'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			/* translators: %d: number of docs. */
			echo '<div class="notice notice-success"><p>' . esc_html( sprintf( _n( '%d doc marked as reviewed.', '%d docs marked as reviewed.', $n, 'docuknow' ), $n ) ) . '</p></div>';
		}
		if ( current_user_can( 'manage_options' ) ) {
			echo '<section class="dkx-card dkx-panel"><h2>' . esc_html__( 'Stale rule and reminders', 'docuknow' ) . '</h2><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="docuknow_stale" /><input type="hidden" name="do" value="rule" />';
			wp_nonce_field( self::NONCE );
			echo '<p class="dkc-desc">' . esc_html__( 'A doc is always stale when its review date has passed. You can also treat docs as stale when nobody has edited them or marked them as reviewed for a while.', 'docuknow' ) . '</p>';
			echo \DocuKnow\Core\Admin\Ui::switch_row( 'age_on', $s['age_on'], __( 'Also stale when not updated or reviewed for', 'docuknow' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in Ui::switch_row().
			echo '<label class="dkf-field"><span class="dkf-field__text"><span class="dkx-row__label">' . esc_html__( 'Days', 'docuknow' ) . '</span><span class="dkx-row__help">' . esc_html__( 'Also how far "Mark as reviewed" moves a passed review date.', 'docuknow' ) . '</span></span><input class="dkf-input" type="number" name="age_days" min="7" max="1095" value="' . esc_attr( (string) $s['age_days'] ) . '" /></label>';
			echo \DocuKnow\Core\Admin\Ui::switch_row( 'remind_on', $s['remind_on'], __( 'Email a weekly reminder to each doc owner', 'docuknow' ), __( 'Docs without an owner go to the address below, or to the site admin email.', 'docuknow' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside Ui::switch_row().
			echo '<label class="dkf-field"><span class="dkf-field__text"><span class="dkx-row__label">' . esc_html__( 'Send docs without an owner to', 'docuknow' ) . '</span></span><input class="dkf-input" type="email" name="remind_to" value="' . esc_attr( $s['remind_to'] ) . '" placeholder="' . esc_attr( (string) get_option( 'admin_email' ) ) . '" /></label>';
			echo '<p><button type="submit" class="button button-primary">' . esc_html__( 'Save rule', 'docuknow' ) . '</button></p></form></section>';
		}
		echo '<div class="dkx-card dkt">';
		if ( ! $docs ) {
			echo '<p style="padding:20px;margin:0">' . esc_html__( 'Nothing is overdue for review.', 'docuknow' ) . '</p></div></div></div>';
			\DocuKnow\Core\Admin\Ui::close();
			return;
		}
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="docuknow_stale" /><input type="hidden" name="do" value="mark" />';
		wp_nonce_field( self::NONCE );
		echo '<div class="dkt-wrap"><table class="dkt-table dkc-table"><thead><tr><th class="dkt-check"><input type="checkbox" onclick="var c=this.checked;this.closest(\'table\').querySelectorAll(\'tbody input[type=checkbox]\').forEach(function(b){b.checked=c;});" aria-label="' . esc_attr__( 'Select all', 'docuknow' ) . '" /></th><th>' . esc_html__( 'Doc', 'docuknow' ) . '</th><th>' . esc_html__( 'Owner', 'docuknow' ) . '</th><th>' . esc_html__( 'Why', 'docuknow' ) . '</th><th>' . esc_html__( 'Overdue', 'docuknow' ) . '</th><th class="dkt-act">' . esc_html__( 'Actions', 'docuknow' ) . '</th></tr></thead><tbody>';
		$now = time();
		foreach ( $docs as $row ) {
			$doc  = $row['post'];
			$user = get_userdata( (int) get_post_meta( $doc->ID, Review::OWNER, true ) );
			$edit = get_edit_post_link( $doc->ID );
			$from = 'date' === $row['reason'] ? $row['since'] : $row['since'] + $s['age_days'] * DAY_IN_SECONDS;
			$days = max( 1, (int) floor( ( $now - $from ) / DAY_IN_SECONDS ) );
			echo '<tr><td class="dkt-check"><input type="checkbox" name="ids[]" value="' . esc_attr( (string) $doc->ID ) . '" aria-label="' . esc_attr( $doc->post_title ) . '" /></td><td><strong class="dkt-title">' . esc_html( get_the_title( $doc ) ) . '</strong></td>';
			echo '<td>' . esc_html( $user ? $user->display_name : '-' ) . '</td><td>' . esc_html( self::reason_text( $row['reason'] ) ) . '</td>';
			/* translators: %s: number of days. */
			echo '<td><span class="dkx-tag dkx-tag--muted">' . esc_html( sprintf( _n( '%s day', '%s days', $days, 'docuknow' ), number_format_i18n( $days ) ) ) . '</span></td><td class="dkt-act"><span class="dkc-actions">';
			if ( current_user_can( 'edit_post', $doc->ID ) ) {
				echo '<button type="submit" class="button button-small" name="one" value="' . esc_attr( (string) $doc->ID ) . '">' . esc_html__( 'Mark as reviewed', 'docuknow' ) . '</button>';
			}
			if ( $edit ) {
				echo '<a class="dkc-icon" href="' . esc_url( $edit ) . '" title="' . esc_attr__( 'Edit', 'docuknow' ) . '" aria-label="' . esc_attr__( 'Edit', 'docuknow' ) . '">' . \DocuKnow\Core\Icons::get( 'edit' ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icons builds its own markup.
			}
			echo '</span></td></tr>';
		}
		echo '</tbody></table></div><p style="padding:0 16px 16px"><button type="submit" class="button">' . esc_html__( 'Mark selected as reviewed', 'docuknow' ) . '</button></p></form></div></div></div>';
		\DocuKnow\Core\Admin\Ui::close();
	}
}
