<?php
/**
 * Settings > MCP: switch the server on, create and revoke connections, test.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Core\Admin;

use DocuKnow\Core\Mcp;

defined( 'ABSPATH' ) || exit;

final class McpPage {

	public const SLUG   = 'docuknow-mcp';
	private const ACT   = 'docuknow_mcp_do';
	private const NONCE = 'docuknow_mcp';

	/**
	 * Hook registration.
	 */
	public static function init(): void {
		if ( ! is_admin() ) {
			return;
		}
		add_action( 'admin_menu', array( self::class, 'menu' ), 32 );
		add_action( 'admin_post_' . self::ACT, array( self::class, 'handle' ) );
		add_action( 'admin_enqueue_scripts', array( self::class, 'enqueue' ) );
	}

	/**
	 * Hidden Settings tab.
	 */
	public static function menu(): void {
		add_submenu_page( Menu::SLUG, __( 'MCP', 'docuknow' ), __( 'MCP', 'docuknow' ), 'manage_options', self::SLUG, array( self::class, 'render' ) );
	}

	/**
	 * Styles.
	 *
	 * @param string $hook Hook.
	 */
	public static function enqueue( $hook ): void {
		if ( false === strpos( (string) $hook, self::SLUG ) ) {
			return;
		}
		wp_enqueue_style( 'docuknow-features', DOCUKNOW_URL . 'assets/css/features.css', array( 'docuknow-admin-ui' ), \DocuKnow\Core\Assets::ver( 'assets/css/features.css' ) );
	}

	/**
	 * Address of this screen with extra args.
	 *
	 * @param array $args Query args.
	 */
	private static function url( array $args = array() ): string {
		return add_query_arg( array_merge( array( 'page' => self::SLUG ), $args ), admin_url( 'admin.php' ) );
	}

	/**
	 * One small POST form button.
	 *
	 * @param string $do      Action.
	 * @param string $label   Button text.
	 * @param string $id      Client id.
	 * @param string $class   Extra class.
	 * @param string $confirm Confirm text.
	 */
	private static function btn( string $do, string $label, string $id = '', string $class = '', string $confirm = '' ): string {
		return '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="dkm-inline"' . ( $confirm ? ' onsubmit="return confirm(' . esc_attr( wp_json_encode( $confirm ) ) . ');"' : '' ) . '>'
			. '<input type="hidden" name="action" value="' . esc_attr( self::ACT ) . '" /><input type="hidden" name="do" value="' . esc_attr( $do ) . '" /><input type="hidden" name="client" value="' . esc_attr( $id ) . '" />'
			. wp_nonce_field( self::NONCE, '_wpnonce', true, false )
			. '<button type="submit" class="button ' . esc_attr( $class ) . '">' . esc_html( $label ) . '</button></form>';
	}

	/**
	 * Form post handler.
	 */
	public static function handle(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'docuknow' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( self::NONCE );
		$do   = isset( $_POST['do'] ) ? sanitize_key( wp_unslash( $_POST['do'] ) ) : '';
		$cid  = isset( $_POST['client'] ) ? sanitize_key( wp_unslash( $_POST['client'] ) ) : '';
		$args = array();
		$st   = Mcp::state();
		if ( 'save' === $do ) {
			$st['on']    = empty( $_POST['on'] ) ? 0 : 1;
			$st['write'] = empty( $_POST['write'] ) ? 0 : 1;
			Mcp::save( $st );
			$args['m'] = 'saved';
		} elseif ( 'create' === $do ) {
			$name = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
			$new  = Mcp::create_client( $name );
			set_transient( 'dk_mcp_new_' . get_current_user_id(), $new, 120 );
			$args['m'] = 'token';
		} elseif ( 'rotate' === $do ) {
			$token = Mcp::rotate_client( $cid );
			if ( '' !== $token ) {
				set_transient( 'dk_mcp_new_' . get_current_user_id(), array( 'id' => $cid, 'token' => $token ), 120 );
				$args['m'] = 'token';
			}
		} elseif ( 'revoke' === $do ) {
			Mcp::revoke_client( $cid );
			$args['m'] = 'revoked';
		} elseif ( 'test' === $do ) {
			$args['m'] = 'test';
			$args['t'] = self::self_test();
		}
		wp_safe_redirect( self::url( $args ) );
		exit;
	}

	/**
	 * Check the route answers and the tools list works. Returns a short code.
	 */
	private static function self_test(): string {
		if ( ! Mcp::state()['on'] ) {
			return 'off';
		}
		$tools = count( Mcp::tools( false ) );
		$res   = wp_remote_post( Mcp::endpoint(), array( 'timeout' => 10, 'sslverify' => false, 'body' => '{}', 'headers' => array( 'Content-Type' => 'application/json' ) ) );
		if ( is_wp_error( $res ) ) {
			return 'err-' . $tools;
		}
		$code = (int) wp_remote_retrieve_response_code( $res );
		return ( 401 === $code ? 'ok-' : 'bad' . $code . '-' ) . $tools;
	}

	/**
	 * Render the screen.
	 */
	public static function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to open this page.', 'docuknow' ) );
		}
		$st  = Mcp::state();
		$m   = isset( $_GET['m'] ) ? sanitize_key( wp_unslash( $_GET['m'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- notice only.
		$new = 'token' === $m ? get_transient( 'dk_mcp_new_' . get_current_user_id() ) : false;
		if ( $new ) {
			delete_transient( 'dk_mcp_new_' . get_current_user_id() );
		}
		Ui::open( __( 'Settings', 'docuknow' ) );
		echo '<div class="dkx-settings">' . Ui::nav( 'mcp' ) . '<div class="dkx-main dk-admin">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in Ui::nav().

		if ( 'saved' === $m ) {
			echo '<div class="notice notice-success inline"><p>' . esc_html__( 'Saved.', 'docuknow' ) . '</p></div>';
		} elseif ( 'revoked' === $m ) {
			echo '<div class="notice notice-success inline"><p>' . esc_html__( 'Connection removed. Its token no longer works.', 'docuknow' ) . '</p></div>';
		} elseif ( 'test' === $m && isset( $_GET['t'] ) && 'off' === $_GET['t'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- notice only.
			echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'The MCP server is switched off. Turn on "Enable MCP server", save, then run the test again.', 'docuknow' ) . '</p></div>';
		} elseif ( 'test' === $m ) {
			$t    = isset( $_GET['t'] ) ? sanitize_text_field( wp_unslash( $_GET['t'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- notice only.
			$good = 0 === strpos( $t, 'ok-' );
			/* translators: %d: number of tools. */
			$txt = $good ? sprintf( __( 'The server answers and asks for a token, as it should. %d tools are available.', 'docuknow' ), (int) substr( $t, 3 ) ) : __( 'The server did not answer as expected. Check that the REST API is reachable from this site.', 'docuknow' );
			echo '<div class="notice notice-' . ( $good ? 'success' : 'error' ) . ' inline"><p>' . esc_html( $txt ) . '</p></div>';
		}
		if ( is_array( $new ) ) {
			echo '<div class="notice notice-warning inline dkm-token"><p><strong>' . esc_html__( 'Copy this token now. It is shown once and cannot be shown again.', 'docuknow' ) . '</strong></p><p><input type="text" class="dkf-input dkm-code" readonly value="' . esc_attr( (string) $new['token'] ) . '" onclick="this.select()" /></p></div>';
		}
		if ( ! is_ssl() ) {
			echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'This site is not on HTTPS. Tokens would travel in clear text. Use MCP only on an HTTPS address (a local test site is fine).', 'docuknow' ) . '</p></div>';
		}

		echo '<section class="dkx-card dkx-panel dkx-card--sec"><h2>' . esc_html__( 'MCP server', 'docuknow' ) . '</h2><p class="dkc-desc">' . esc_html__( 'Lets AI apps such as Claude and ChatGPT read your public docs through a private connection. Internal, private and password-protected docs are never shared.', 'docuknow' ) . '</p>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="' . esc_attr( self::ACT ) . '" /><input type="hidden" name="do" value="save" />';
		wp_nonce_field( self::NONCE );
		echo Ui::switch_row( 'on', (bool) $st['on'], __( 'Enable MCP server', 'docuknow' ), __( 'Off by default. Nothing is reachable until you switch this on and make a connection.', 'docuknow' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo Ui::switch_row( 'write', (bool) $st['write'], __( 'Allow write access', 'docuknow' ), __( 'Lets connected apps create draft docs and edit existing ones. Leave off for read-only.', 'docuknow' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<p class="dkx-card__actions dkm-save"><button type="submit" class="button button-primary">' . esc_html__( 'Save', 'docuknow' ) . '</button></p></form>';
		echo '<div class="dkf-field"><span class="dkf-field__text"><span class="dkx-row__label">' . esc_html__( 'Server address', 'docuknow' ) . '</span></span><input type="text" class="dkf-input dkm-code" readonly value="' . esc_attr( Mcp::endpoint() ) . '" onclick="this.select()" /></div>';
		echo '<div class="dkf-field"><span class="dkf-field__text"><span class="dkx-row__label">' . esc_html__( 'Connection test', 'docuknow' ) . '</span><span class="dkx-row__help">' . esc_html__( 'Checks the address answers and lists the tools.', 'docuknow' ) . '</span></span>' . self::btn( 'test', __( 'Run test', 'docuknow' ) ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '</section>';

		echo '<section class="dkx-card dkx-panel dkx-card--sec"><h2>' . esc_html__( 'Connected apps', 'docuknow' ) . '</h2>';
		if ( ! $st['clients'] ) {
			echo '<p class="dkc-desc">' . esc_html__( 'No connections yet.', 'docuknow' ) . '</p>';
		}
		foreach ( $st['clients'] as $id => $c ) {
			$last = ! empty( $c['last'] ) ? sprintf( /* translators: %s: time ago. */ __( 'Last used %s ago', 'docuknow' ), human_time_diff( (int) $c['last'] ) ) : __( 'Never used', 'docuknow' );
			echo '<div class="dkf-field"><span class="dkf-field__text"><span class="dkx-row__label">' . esc_html( (string) $c['name'] ) . '</span><span class="dkx-row__help">' . esc_html( $last ) . '</span></span><span class="dkm-actions">'
				. self::btn( 'rotate', __( 'Rotate token', 'docuknow' ), (string) $id, '', __( 'The old token stops working. Continue?', 'docuknow' ) ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				. self::btn( 'revoke', __( 'Revoke', 'docuknow' ), (string) $id, 'button-link-delete', __( 'Remove this connection?', 'docuknow' ) ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				. '</span></div>';
		}
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="dkf-field"><input type="hidden" name="action" value="' . esc_attr( self::ACT ) . '" /><input type="hidden" name="do" value="create" />';
		wp_nonce_field( self::NONCE );
		echo '<span class="dkf-field__text"><span class="dkx-row__label">' . esc_html__( 'New connection', 'docuknow' ) . '</span><span class="dkx-row__help">' . esc_html__( 'Give it a name, for example "Claude".', 'docuknow' ) . '</span></span><span class="dkm-actions"><input class="dkf-input" type="text" name="name" maxlength="60" placeholder="' . esc_attr__( 'Claude', 'docuknow' ) . '" /><button type="submit" class="button button-primary">' . esc_html__( 'Create', 'docuknow' ) . '</button></span></form>';
		echo '</section>';

		$ep = Mcp::endpoint();
		echo '<section class="dkx-card dkx-panel dkx-card--sec"><h2>' . esc_html__( 'How to connect', 'docuknow' ) . '</h2>';
		echo '<h3>' . esc_html__( 'Claude', 'docuknow' ) . '</h3><p class="dkc-desc">' . esc_html__( 'In Claude Code, run this in a terminal (replace TOKEN):', 'docuknow' ) . '</p><pre class="dkm-pre">' . esc_html( 'claude mcp add --transport http docuknow ' . $ep . ' --header "Authorization: Bearer TOKEN"' ) . '</pre>';
		echo '<p class="dkc-desc">' . esc_html__( 'For Claude on the web or desktop, add a custom connector with the server address above. Apps that cannot send a custom header need a connector that accepts a bearer token.', 'docuknow' ) . '</p>';
		echo '<h3>' . esc_html__( 'ChatGPT', 'docuknow' ) . '</h3><p class="dkc-desc">' . esc_html__( 'Turn on developer mode, add a new connector, and enter the server address. Send the token as a bearer token if the app asks for authentication.', 'docuknow' ) . '</p>';
		echo '</section></div></div>';
		Ui::close();
	}
}
