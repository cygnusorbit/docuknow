<?php
/**
 * Quick Setup, step 2: one page per module. An existing page is shown, never duplicated.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Core\Admin;

use DocuKnow\Modules\Chatbot\Settings as ChatSettings;


defined( 'ABSPATH' ) || exit;

final class WizardPages {

	private const ACTION = 'docuknow_wizard_pages';

	/**
	 * Hook registration.
	 */
	public static function init(): void {
		add_action( 'admin_post_' . self::ACTION, array( self::class, 'save' ) );
	}

	/**
	 * Modules that live on a page of their own.
	 *
	 * @return array<string,array{label:string,title:string,tag:string,help:string}>
	 */
	public static function modules(): array {
		return array(
			'docs'      => array(
				'label' => __( 'Documentation', 'docuknow' ),
				'title' => __( 'Documentation', 'docuknow' ),
				'tag'   => 'docuknow_docs',
				'help'  => __( 'Search and category boxes for your docs.', 'docuknow' ),
			),
			'kb'        => array(
				'label' => __( 'Knowledge Base', 'docuknow' ),
				'title' => __( 'Knowledge Base', 'docuknow' ),
				'tag'   => 'docuknow_kb',
				'help'  => __( 'Your knowledge bases in one place.', 'docuknow' ),
			),
			'changelog' => array(
				'label' => __( 'Changelog', 'docuknow' ),
				'title' => __( 'Changelog', 'docuknow' ),
				'tag'   => 'docuknow_changelog',
				'help'  => __( 'A timeline of your releases.', 'docuknow' ),
			),
			'pricing'   => array(
				'label' => __( 'Price Table', 'docuknow' ),
				'title' => __( 'Pricing', 'docuknow' ),
				'tag'   => 'docuknow_pricing',
				'help'  => __( 'Your plans side by side.', 'docuknow' ),
			),
		);
	}

	/**
	 * Whether page content holds a shortcode (short and long form), not a longer tag with the same start.
	 *
	 * @param string $content Page content.
	 * @param string $tag     Shortcode tag.
	 */
	public static function has_tag( string $content, string $tag ): bool {
		preg_match_all( '/\[' . preg_quote( $tag, '/' ) . '(?![\w-])[^\]]*/', $content, $found );
		foreach ( $found[0] as $shortcode ) {
			// P350: a shortcode that forces a series is a design demo, not the site's page for the module.
			if ( ! preg_match( '/\sseries\s*=/', $shortcode ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * The oldest page that already shows a module (0 when there is none).
	 *
	 * @param string $tag Shortcode tag.
	 */
	public static function find( string $tag ): int {
		$pages = get_posts(
			array(
				'post_type'      => 'page',
				'post_status'    => array( 'publish', 'draft', 'private', 'pending' ),
				's'              => '[' . $tag,
				'posts_per_page' => 100,
				'orderby'        => 'ID',
				'order'          => 'ASC',
			)
		);
		foreach ( is_array( $pages ) ? $pages : array() as $page ) {
			if ( self::has_tag( (string) $page->post_content, $tag ) ) {
				return (int) $page->ID;
			}
		}
		return 0;
	}

	/**
	 * Create the chosen pages and switch on the chat button.
	 */
	public static function save(): void {
		check_admin_referer( self::ACTION );
		if ( ! current_user_can( 'manage_options' ) || ! current_user_can( 'publish_pages' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'docuknow' ) );
		}
		$done   = 0;
		$failed = false;
		foreach ( self::modules() as $key => $module ) {
			if ( empty( $_POST[ 'page_' . $key ] ) || self::find( $module['tag'] ) ) {
				continue;
			}
			$id = wp_insert_post(
				array(
					'post_type'    => 'page',
					'post_status'  => 'publish',
					'post_title'   => $module['title'],
					'post_content' => '<!-- wp:shortcode -->[' . $module['tag'] . ']<!-- /wp:shortcode -->',
				)
			);
			if ( $id && ! is_wp_error( $id ) ) {
				++$done;
			} else {
				$failed = true;
			}
		}
		if ( ! empty( $_POST['chat_button'] ) ) {
			$option          = get_option( ChatSettings::OPTION, array() );
			$option          = is_array( $option ) ? $option : array();
			$option['on']    = 1;
			$option['float'] = array_merge( isset( $option['float'] ) && is_array( $option['float'] ) ? $option['float'] : array(), array( 'on' => 1 ) );
			update_option( ChatSettings::OPTION, $option, false );
			++$done;
		}
		if ( $failed ) {
			Wizard::back( 2, 'pages_fail' );
		}
		Wizard::back( $done ? 3 : 2, $done ? 'pages_ok' : 'pages_none' );
	}

	/**
	 * Step markup.
	 */
	public static function render(): void {
		echo '<h2>' . esc_html__( 'Choose your pages', 'docuknow' ) . '</h2><p>' . esc_html__( 'Switch on what you want. DocuKnow creates a page for each one.', 'docuknow' ) . '</p>';
		Wizard::form_open( self::ACTION );
		$open = false;
		foreach ( self::modules() as $key => $module ) {
			$id = self::find( $module['tag'] );
			if ( $id ) {
				echo '<div class="dkx-row dkx-row--done"><span class="dkx-row__text"><span class="dkx-row__label">' . esc_html( $module['label'] ) . '</span><span class="dkx-row__help">' . esc_html__( 'A page already exists.', 'docuknow' ) . '</span></span><span class="dkx-actions"><a href="' . esc_url( (string) get_permalink( $id ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'View', 'docuknow' ) . '</a><a href="' . esc_url( (string) get_edit_post_link( $id ) ) . '">' . esc_html__( 'Edit', 'docuknow' ) . '</a></span></div>';
				continue;
			}
			$open = true;
			echo Ui::switch_row( 'page_' . $key, 'docs' === $key, $module['label'], $module['help'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in switch_row().
		}
		$chat  = get_option( ChatSettings::OPTION, array() );
		$float = is_array( $chat ) && ! empty( $chat['float']['on'] ) && ( ! isset( $chat['on'] ) || ! empty( $chat['on'] ) );
		if ( $float ) {
			echo '<div class="dkx-row dkx-row--done"><span class="dkx-row__text"><span class="dkx-row__label">' . esc_html__( 'Chatbot', 'docuknow' ) . '</span><span class="dkx-row__help">' . esc_html__( 'The chat button is already on.', 'docuknow' ) . '</span></span></div>';
		} else {
			$open = true;
			echo Ui::switch_row( 'chat_button', false, __( 'Chatbot', 'docuknow' ), __( 'A chat button on every page of your site. No page needed.', 'docuknow' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in switch_row().
		}
		if ( $open ) {
			echo '<p><button type="submit" class="dk-btn dk-btn--primary">' . esc_html__( 'Create pages', 'docuknow' ) . '</button></p>';
		}
		echo '</form>';
	}

	/**
	 * Links to the published module pages, for the last step.
	 */
	public static function links(): void {
		$links = '';
		foreach ( self::modules() as $module ) {
			$id = self::find( $module['tag'] );
			if ( $id && 'publish' === get_post_status( $id ) ) {
				/* translators: %s: module name. */
				$links .= '<li><a href="' . esc_url( (string) get_permalink( $id ) ) . '" target="_blank" rel="noopener">' . esc_html( sprintf( __( 'View your %s page', 'docuknow' ), $module['label'] ) ) . '</a></li>';
			}
		}
		if ( '' !== $links ) {
			echo '<ul class="dkx-wizard__links">' . $links . '</ul>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
		}
	}
}
