<?php
/**
 * The four help cards under the DocuKnow list screens: defaults, the saved overrides and the output.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Core\Admin;

use DocuKnow\Core\Icons;
use DocuKnow\Core\Settings;

defined( 'ABSPATH' ) || exit;

final class HelpCards {

	/**
	 * Built-in cards: id => array( icon, title, text, button label, url ).
	 *
	 * @return array<string,array<string,string>>
	 */
	public static function defaults(): array {
		return array(
			'docs'      => array(
				'icon'  => 'file',
				'title' => __( 'Documentation', 'docuknow' ),
				'text'  => __( 'Get started by spending some time with the documentation to get familiar with DocuKnow and build a knowledge base for your customers.', 'docuknow' ),
				'label' => __( 'Documentation', 'docuknow' ),
				'url'   => 'https://wordpress.org/plugins/docuknow/',
			),
			'community' => array(
				'icon'  => 'users',
				'title' => __( 'Join Our Community', 'docuknow' ),
				'text'  => __( 'Discuss ideas with fellow users on the support forum. A good place to share feedback on your projects.', 'docuknow' ),
				'label' => __( 'Join Now', 'docuknow' ),
				'url'   => 'https://wordpress.org/support/plugin/docuknow/',
			),
			'help'      => array(
				'icon'  => 'life',
				'title' => __( 'Need Help?', 'docuknow' ),
				'text'  => __( 'Stuck with something? Open a support topic and we will help you out.', 'docuknow' ),
				'label' => __( 'Get Support', 'docuknow' ),
				'url'   => 'https://wordpress.org/support/plugin/docuknow/',
			),
			'love'      => array(
				'icon'  => 'heart',
				'title' => __( 'Show Your Love', 'docuknow' ),
				'text'  => __( 'Enjoying DocuKnow? Take two minutes to review it and help others discover it.', 'docuknow' ),
				'label' => __( 'Leave a Review', 'docuknow' ),
				'url'   => 'https://wordpress.org/support/plugin/docuknow/reviews/',
			),
		);
	}

	/**
	 * Saved state: whether the block is shown and each card's overrides.
	 *
	 * @return array{show:int,cards:array<string,array<string,mixed>>}
	 */
	public static function saved(): array {
		$saved = Settings::get( 'help_cards' );
		$saved = is_array( $saved ) ? $saved : array();
		return array(
			'show'  => array_key_exists( 'show', $saved ) ? (int) $saved['show'] : 1,
			'cards' => isset( $saved['cards'] ) && is_array( $saved['cards'] ) ? $saved['cards'] : array(),
		);
	}

	/**
	 * Cards to show: defaults with saved overrides applied, switched-off cards dropped.
	 *
	 * @return array<string,array<string,string>>
	 */
	public static function cards(): array {
		$state = self::saved();
		$out   = array();
		foreach ( self::defaults() as $id => $card ) {
			$over = isset( $state['cards'][ $id ] ) && is_array( $state['cards'][ $id ] ) ? $state['cards'][ $id ] : array();
			if ( isset( $over['on'] ) && ! $over['on'] ) {
				continue;
			}
			foreach ( array( 'title', 'text', 'label', 'url' ) as $field ) {
				if ( isset( $over[ $field ] ) && '' !== $over[ $field ] ) {
					$card[ $field ] = (string) $over[ $field ];
				}
			}
			$out[ $id ] = $card;
		}
		/**
		 * Filter the help cards shown under the DocuKnow screens.
		 *
		 * @param array $out Cards: id => array( icon, title, text, label, url ).
		 */
		$out = apply_filters( 'docuknow_help_cards', $out );
		return is_array( $out ) ? $out : array();
	}

	/**
	 * Print the cards, unless the site owner switched them off.
	 */
	public static function render(): void {
		$state = self::saved();
		$cards = $state['show'] ? self::cards() : array();
		if ( ! $cards ) {
			return;
		}
		echo '<div class="dkc-cards">';
		foreach ( $cards as $card ) {
			$url = esc_url( (string) ( $card['url'] ?? '' ) );
			echo '<div class="dkx-card dkc-card"><span class="dkc-card__icon">' . Icons::get( (string) ( $card['icon'] ?? 'file' ) ) . '</span><h3>' . esc_html( (string) ( $card['title'] ?? '' ) ) . '</h3><p>' . esc_html( (string) ( $card['text'] ?? '' ) ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icons builds its own markup.
			if ( '' !== $url ) {
				echo '<a href="' . $url . '" target="_blank" rel="noopener noreferrer">' . esc_html( (string) ( $card['label'] ?? '' ) ) . ' ' . Icons::get( 'arrow-right' ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- url escaped above, Icons builds its own markup.
			}
			echo '</div>';
		}
		echo '</div>';
	}

	/**
	 * Clean the submitted values. Text equal to the default is not stored.
	 *
	 * @param mixed $raw Submitted help_cards value.
	 * @return array{show:int,cards:array<string,array<string,mixed>>}
	 */
	public static function sanitize( $raw ): array {
		$raw  = is_array( $raw ) ? $raw : array();
		$out  = array(
			'show'  => empty( $raw['show'] ) ? 0 : 1,
			'cards' => array(),
		);
		$list = isset( $raw['cards'] ) && is_array( $raw['cards'] ) ? $raw['cards'] : array();
		foreach ( self::defaults() as $id => $card ) {
			$in  = isset( $list[ $id ] ) && is_array( $list[ $id ] ) ? $list[ $id ] : array();
			$row = array( 'on' => empty( $in['on'] ) ? 0 : 1 );
			$title = sanitize_text_field( (string) ( $in['title'] ?? '' ) );
			$text  = sanitize_textarea_field( (string) ( $in['text'] ?? '' ) );
			$label = sanitize_text_field( (string) ( $in['label'] ?? '' ) );
			$url   = esc_url_raw( trim( (string) ( $in['url'] ?? '' ) ), array( 'http', 'https' ) );
			foreach ( array( 'title' => $title, 'text' => $text, 'label' => $label, 'url' => $url ) as $field => $value ) {
				if ( '' !== $value && $value !== $card[ $field ] ) {
					$row[ $field ] = $value;
				}
			}
			$out['cards'][ $id ] = $row;
		}
		return $out;
	}

	/**
	 * Settings fields: a main switch and one block per card.
	 *
	 * @param string $name Option name used as the field prefix.
	 */
	public static function fields( string $name ): void {
		$state = self::saved();
		$base  = $name . '[help_cards]';
		?>
		<p class="description"><?php echo esc_html__( 'The four cards shown at the bottom of the DocuKnow list screens. Leave a field empty to use the built-in text.', 'docuknow' ); ?></p>
		<input type="hidden" name="<?php echo esc_attr( $base ); ?>[_]" value="1" />
		<label class="dk dk-switch-row" data-dk-scheme="<?php echo esc_attr( \DocuKnow\Core\Admin\Ui::scheme() ); ?>">
			<input type="checkbox" class="dk-switch" role="switch" name="<?php echo esc_attr( $base ); ?>[show]" value="1" <?php checked( ! empty( $state['show'] ) ); ?> />
			<span class="dk-switch-row__label"><?php echo esc_html__( 'Show the help cards', 'docuknow' ); ?></span>
		</label>
		<div class="dkx-helpgrid">
		<?php
		foreach ( self::defaults() as $id => $card ) :
			$over = isset( $state['cards'][ $id ] ) && is_array( $state['cards'][ $id ] ) ? $state['cards'][ $id ] : array();
			$on   = ! isset( $over['on'] ) || ! empty( $over['on'] );
			$key  = $base . '[cards][' . $id . ']';
			?>
			<fieldset class="dkx-helpcard">
				<label class="dk dk-switch-row" data-dk-scheme="<?php echo esc_attr( \DocuKnow\Core\Admin\Ui::scheme() ); ?>">
					<input type="checkbox" class="dk-switch" role="switch" name="<?php echo esc_attr( $key ); ?>[on]" value="1" <?php checked( $on ); ?> />
					<span class="dk-switch-row__label"><strong><?php echo esc_html( $card['title'] ); ?></strong></span>
				</label>
				<label><?php echo esc_html__( 'Title', 'docuknow' ); ?><input type="text" class="regular-text" name="<?php echo esc_attr( $key ); ?>[title]" value="<?php echo esc_attr( (string) ( $over['title'] ?? '' ) ); ?>" placeholder="<?php echo esc_attr( $card['title'] ); ?>" /></label>
				<label><?php echo esc_html__( 'Text', 'docuknow' ); ?><textarea rows="3" class="large-text" name="<?php echo esc_attr( $key ); ?>[text]" placeholder="<?php echo esc_attr( $card['text'] ); ?>"><?php echo esc_textarea( (string) ( $over['text'] ?? '' ) ); ?></textarea></label>
				<label><?php echo esc_html__( 'Button label', 'docuknow' ); ?><input type="text" class="regular-text" name="<?php echo esc_attr( $key ); ?>[label]" value="<?php echo esc_attr( (string) ( $over['label'] ?? '' ) ); ?>" placeholder="<?php echo esc_attr( $card['label'] ); ?>" /></label>
				<label><?php echo esc_html__( 'Button link', 'docuknow' ); ?><input type="url" class="regular-text" name="<?php echo esc_attr( $key ); ?>[url]" value="<?php echo esc_attr( (string) ( $over['url'] ?? '' ) ); ?>" placeholder="<?php echo esc_attr( $card['url'] ); ?>" /></label>
			</fieldset>
		<?php endforeach; ?>
		</div>
		<?php
	}
}
