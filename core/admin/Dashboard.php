<?php
/**
 * Admin Dashboard: counts, recent docs, what's new, help links. Reads the same Settings and tokens as the Theme page.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Core\Admin;

use DocuKnow\Core\License;
use DocuKnow\Core\Settings;

defined( 'ABSPATH' ) || exit;

final class Dashboard {

	/**
	 * Count posts of a type by status.
	 *
	 * @return int[] Keys: all, publish.
	 */
	public static function counts( string $type ): array {
		if ( ! post_type_exists( $type ) ) {
			return array( 'all' => 0, 'publish' => 0 );
		}
		$c   = wp_count_posts( $type );
		$pub = (int) ( $c->publish ?? 0 );
		$all = $pub + (int) ( $c->draft ?? 0 ) + (int) ( $c->pending ?? 0 ) + (int) ( $c->private ?? 0 ) + (int) ( $c->future ?? 0 );
		return array( 'all' => $all, 'publish' => $pub );
	}

	/**
	 * Render the page.
	 */
	public static function render(): void {
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_die( esc_html__( 'You do not have permission to open this page.', 'docuknow' ) );
		}
		$docs     = self::counts( 'dk_doc' );
		$releases = self::counts( 'dk_release' );
		$plans    = self::counts( 'dk_plan' );
		$recent   = get_posts( array( 'post_type' => 'dk_doc', 'post_status' => array( 'publish', 'draft', 'pending', 'private' ), 'posts_per_page' => 5, 'orderby' => 'modified', 'order' => 'DESC' ) );
		$news     = get_posts( array( 'post_type' => 'dk_release', 'post_status' => 'publish', 'posts_per_page' => 4 ) );
		$theme    = admin_url( 'admin.php?page=' . Menu::THEME );

		Ui::open(
			__( 'Dashboard', 'docuknow' ),
			array(
				array( __( 'Add New Release', 'docuknow' ), admin_url( 'post-new.php?post_type=dk_release' ), false, 'plus' ),
				array( __( 'Add New Doc', 'docuknow' ), admin_url( 'post-new.php?post_type=dk_doc' ), true, 'plus' ),
			)
		);
		echo '<div class="dkx-grid">';
		echo Ui::stat( __( 'Created Documentations', 'docuknow' ), $docs['all'], 'file' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo Ui::stat( __( 'Published Documentations', 'docuknow' ), $docs['publish'], 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo Ui::stat( __( 'Releases', 'docuknow' ), $releases['all'], 'tag' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo Ui::stat( __( 'Price Table Plans', 'docuknow' ), $plans['all'], 'bolt' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '</div><div class="dkx-cols"><div class="dkx-col">';

		echo '<div class="dkx-card"><h2>' . esc_html__( 'Welcome to DocuKnow', 'docuknow' ) . '</h2><p>' . esc_html__( 'Write documentation, build a knowledge base, publish a changelog and show pricing, all with one design. Pick a look in Settings, then add your first doc.', 'docuknow' ) . '</p>';
		echo Ui::button( __( 'Open Settings', 'docuknow' ), $theme, true, 'cog' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '</div>';

		echo '<div class="dkx-card"><div class="dkx-card__top"><h2>' . esc_html__( 'Recent Documentations', 'docuknow' ) . '</h2><a class="dkx-link" href="' . esc_url( admin_url( 'edit.php?post_type=dk_doc' ) ) . '">' . esc_html__( 'View All', 'docuknow' ) . '</a></div>';
		if ( $recent ) {
			echo '<ul class="dkx-list">';
			foreach ( $recent as $doc ) {
				echo '<li><a href="' . esc_url( (string) get_edit_post_link( $doc, 'raw' ) ) . '">' . esc_html( get_the_title( $doc ) ?: __( '(no title)', 'docuknow' ) ) . '</a>' . Ui::tag( $doc->post_status ) . '</li>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
			echo '</ul>';
		} else {
			echo '<p>' . esc_html__( 'No documentations yet.', 'docuknow' ) . '</p>';
		}
		echo '</div></div><div class="dkx-col">';

		if ( ! License::is_pro() ) {
			echo '<div class="dkx-card"><h2>' . esc_html__( 'Want more features?', 'docuknow' ) . '</h2><ul class="dkx-links">';
			foreach ( array( __( 'Extra template packs', 'docuknow' ), __( 'Per-module colours and layouts', 'docuknow' ), __( 'Font Awesome Kit icons', 'docuknow' ), __( 'Priority support', 'docuknow' ) ) as $feature ) {
				echo '<li>' . \DocuKnow\Core\Icons::get( 'check' ) . esc_html( $feature ) . '</li>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
			echo '</ul><a class="dkx-cta" href="' . esc_url( (string) apply_filters( 'docuknow_upgrade_url', 'https://wordpress.org/plugins/docuknow/' ) ) . '">' . esc_html__( 'Upgrade to Pro', 'docuknow' ) . '</a></div>';
		}

		echo '<div class="dkx-card"><h2>' . esc_html__( "What's New", 'docuknow' ) . '</h2>';
		if ( $news ) {
			echo '<ul class="dkx-links">';
			foreach ( $news as $rel ) {
				echo '<li>' . \DocuKnow\Core\Icons::get( 'tag' ) . '<a class="dkx-link" href="' . esc_url( (string) get_edit_post_link( $rel, 'raw' ) ) . '">' . esc_html( get_the_title( $rel ) ) . '</a></li>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
			echo '</ul>';
		} else {
			echo '<p>' . esc_html__( 'Releases you publish appear here.', 'docuknow' ) . '</p>';
		}
		echo '</div>';

		echo '<div class="dkx-card"><h2>' . esc_html__( 'Quick links', 'docuknow' ) . '</h2><ul class="dkx-links">';
		$links = array(
			array( __( 'Documentations categories', 'docuknow' ), admin_url( 'admin.php?page=docuknow-categories' ) ),
			array( __( 'Knowledge bases', 'docuknow' ), admin_url( 'admin.php?page=docuknow-kbs' ) ),
			array( __( 'Settings', 'docuknow' ), $theme ),
			array( __( 'Tools: import and export', 'docuknow' ), admin_url( 'admin.php?page=' . ToolsPage::SLUG ) ),
		);
		foreach ( $links as $link ) {
			echo '<li>' . \DocuKnow\Core\Icons::get( 'arrow-right' ) . '<a class="dkx-link" href="' . esc_url( $link[1] ) . '">' . esc_html( $link[0] ) . '</a></li>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		echo '</ul></div></div></div>';
		Ui::close();
	}
}
