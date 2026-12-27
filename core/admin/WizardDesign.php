<?php
/**
 * Quick Setup, step 4: pick a series from live previews, with an optional brand colour.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Core\Admin;

use DocuKnow\Core\Layout\Renderer;
use DocuKnow\Core\Series;
use DocuKnow\Core\Settings;
use DocuKnow\Core\Tokens;


defined( 'ABSPATH' ) || exit;

final class WizardDesign {

	private const ACTION = 'docuknow_wizard_design';

	/**
	 * Hook registration.
	 */
	public static function init(): void {
		add_action( 'admin_post_' . self::ACTION, array( self::class, 'save' ) );
	}

	/**
	 * Use the chosen series everywhere and store the brand colour (empty means the series' own).
	 */
	public static function save(): void {
		check_admin_referer( self::ACTION );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'docuknow' ) );
		}
		$series = isset( $_POST['series'] ) ? sanitize_key( wp_unslash( $_POST['series'] ) ) : '';
		// Keeping the preselected look leaves the choices made per module under Theme as they are.
		if ( '' !== $series && Series::for_module( 'docs' ) !== $series ) {
			Series::choose_all( $series );
		}
		$color = '';
		if ( ! empty( $_POST['own_color'] ) && isset( $_POST['primary'] ) ) {
			$color = Tokens::sanitize_color( sanitize_text_field( wp_unslash( $_POST['primary'] ) ) );
		}
		$settings = Settings::get();
		$settings['tokens']['light']['color-primary'] = $color;
		$settings['tokens']['dark']['color-primary']  = $color;
		update_option( Settings::OPTION, Settings::sanitize( $settings ) );
		Wizard::back( 5, 'design_ok' );
	}

	/**
	 * A preview sits inside the step's form, so it must not carry a form or named fields of its own:
	 * a nested form would close ours early and leave the Save button outside it.
	 *
	 * @param string $html Preview markup.
	 */
	public static function inert_preview( string $html ): string {
		$html = (string) preg_replace( array( '#<form\b#i', '#</form\s*>#i' ), array( '<div', '</div>' ), $html );
		return (string) preg_replace( '#\s(?:name|required)(?:="[^"]*")?(?=[\s/>])#i', '', $html );
	}

	/**
	 * Step markup.
	 */
	public static function render(): void {
		$settings = Settings::get();
		$current  = Series::for_module( 'docs' );
		$own      = (string) ( $settings['tokens']['light']['color-primary'] ?? '' );
		echo '<h2>' . esc_html__( 'Choose a look', 'docuknow' ) . '</h2><p>' . esc_html__( 'Your choice applies to every module. You can change it later under Theme.', 'docuknow' ) . '</p>';
		Wizard::form_open( self::ACTION );
		echo '<div class="dkt-grid dkx-looks">';
		foreach ( Series::all() as $id => $series ) {
			$id  = (string) $id;
			$box = 'dkw-p-' . $id;
			// P351: "for" names the radio. Without it a click goes to the preview's search box, the first field inside.
			echo '<label class="dkt-card dkx-look" for="' . esc_attr( 'dkw-r-' . $id ) . '"><style>' . Series::preview_css( $id, '#' . $box ) . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from sanitized tokens only.
			echo '<span class="dkt-prev" id="' . esc_attr( $box ) . '" aria-hidden="true" inert><span class="dkt-prev__in">';
			$html = Series::with_preview(
				'docs',
				$id,
				static function (): string {
					return Renderer::module( 'docs', array(), true );
				}
			);
			echo self::inert_preview( (string) $html ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the renderer escapes and filters its own output.
			echo '</span></span><span class="dkx-look__meta"><input type="radio" id="' . esc_attr( 'dkw-r-' . $id ) . '" name="series" value="' . esc_attr( $id ) . '" data-color="' . esc_attr( Series::color( $id ) ) . '"' . checked( $current, $id, false ) . ' /><strong>' . esc_html( (string) $series['name'] ) . '</strong></span></label>';
		}
		echo '</div>';
		echo Ui::switch_row( 'own_color', '' !== $own, __( 'Use my own brand color', 'docuknow' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in switch_row().
		echo '<p><label for="dkx-primary"><strong>' . esc_html__( 'Brand color', 'docuknow' ) . '</strong></label><input type="color" id="dkx-primary" name="primary" value="' . esc_attr( preg_match( '/^#[0-9a-f]{6}$/i', $own ) ? $own : Series::color( $current ) ) . '" /></p>';
		echo '<p><button type="submit" class="dk-btn dk-btn--primary">' . esc_html__( 'Save design', 'docuknow' ) . '</button></p></form>';
	}
}
