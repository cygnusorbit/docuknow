<?php
/**
 * Theme page: pick a pack, density, scheme and font; adjust colors; see contrast results and a live preview.
 * Edits the same tokens that packs and the Designer use. Switches are toggle-slide buttons.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Core\Admin;

use DocuKnow\Core\Assets;
use DocuKnow\Core\Contrast;
use DocuKnow\Core\Layout\Choices;
use DocuKnow\Core\License;
use DocuKnow\Core\Packs;
use DocuKnow\Core\Settings;
use DocuKnow\Core\Theme;
use DocuKnow\Core\Tokens;

defined( 'ABSPATH' ) || exit;

final class ThemePage {

	/** Module overrides are limited to these colors on the page. */
	private const MODULE_KEYS = array( 'color-primary', 'color-link', 'color-accent', 'color-background', 'color-card' );

	/**
	 * Readable name of a component.
	 *
	 * @param string $component Component name.
	 */
	private static function component_label( string $component ): string {
		$labels = array(
			'docs.search'     => __( 'Search box', 'docuknow' ),
			'docs.categories' => __( 'Categories with documentations', 'docuknow' ),
			'docs.list'       => __( 'Recent documentations', 'docuknow' ),
			'kb.grid'         => __( 'Knowledge base cards', 'docuknow' ),
			'changelog.list'  => __( 'Release timeline', 'docuknow' ),
			'pricing.plans'   => __( 'Plans', 'docuknow' ),
		);
		return $labels[ $component ] ?? $component;
	}

	/**
	 * Color groups: label => keys.
	 */
	private static function groups(): array {
		return array(
			__( 'Brand', 'docuknow' )               => array( 'color-primary', 'color-primary-foreground', 'color-primary-hover', 'color-accent', 'color-link' ),
			__( 'Surfaces', 'docuknow' )            => array( 'color-background', 'color-card', 'color-muted', 'color-secondary' ),
			__( 'Text', 'docuknow' )                => array( 'color-foreground', 'color-muted-foreground' ),
			__( 'Borders and focus', 'docuknow' )   => array( 'color-border', 'color-input', 'color-ring' ),
			__( 'Changelog badges', 'docuknow' )    => array( 'color-badge-new', 'color-badge-fixed', 'color-badge-improved', 'color-badge-removed' ),
			__( 'Tags and labels', 'docuknow' )     => array( 'color-tag-bg', 'color-tag-border', 'color-tag-fg' ),
			__( 'Price Table', 'docuknow' )             => array( 'color-pricing-highlight' ),
		);
	}

	/**
	 * Readable label for a color token.
	 *
	 * @param string $key Token name.
	 */
	private static function label( string $key ): string {
		$name = str_replace( array( 'color-', '-' ), array( '', ' ' ), $key );
		return ucfirst( $name );
	}

	/**
	 * Label for a Backend Design color.
	 *
	 * @param string $key Token name.
	 */
	private static function admin_color_label( string $key ): string {
		$labels = array(
			'color-border'  => __( 'Border (cards)', 'docuknow' ),
			'color-divider' => __( 'Divider lines', 'docuknow' ),
			'color-input'   => __( 'Field border', 'docuknow' ),
		);
		return $labels[ $key ] ?? self::label( $key );
	}

	/**
	 * Admin assets for this screen only.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public static function enqueue( $hook ): void {
		if ( 'docuknow_page_' . Menu::THEME !== $hook ) {
			return;
		}
		Assets::enqueue();
		wp_enqueue_style( 'docuknow-admin', DOCUKNOW_URL . 'assets/css/admin.css', array( 'docuknow' ), Assets::ver( 'assets/css/admin.css' ) );
		wp_enqueue_script( 'docuknow-layout-editor', DOCUKNOW_URL . 'assets/js/layout-editor.js', array(), Assets::ver( 'assets/js/layout-editor.js' ), true );
		wp_enqueue_script( 'docuknow-admin-tabs', DOCUKNOW_URL . 'assets/js/admin-tabs.js', array(), Assets::ver( 'assets/js/admin-tabs.js' ), true );
		wp_enqueue_script( 'docuknow-font-fields', DOCUKNOW_URL . 'assets/js/font-fields.js', array(), Assets::ver( 'assets/js/font-fields.js' ), true );
		wp_enqueue_script( 'docuknow-save-position', DOCUKNOW_URL . 'assets/js/save-position.js', array(), Assets::ver( 'assets/js/save-position.js' ), true ); // P153 return to same tab and scroll after save
		wp_enqueue_script( 'docuknow-theme-page', DOCUKNOW_URL . 'assets/js/theme-page.js', array(), Assets::ver( 'assets/js/theme-page.js' ), true );
	}

	/**
	 * Render the page.
	 */
	public static function render(): void {
		if ( ! current_user_can( \DocuKnow\Core\Caps::get( 'settings' ) ) ) {
			wp_die( esc_html__( 'You do not have permission to open this page.', 'docuknow' ) );
		}
		$settings = Settings::get();
		$packs    = Packs::all( true );
		$defaults = Tokens::resolve( Theme::layers( false ), 'light' );
		$defaults_dark = Tokens::resolve( Theme::layers( false ), 'dark' );
		$name     = Settings::OPTION;
		$by_pack  = array();
		foreach ( $packs as $pack ) {
			$stack = array( Tokens::defaults(), $pack['tokens'], Tokens::density_set( (string) $settings['density'] ) );
			$by_pack[ $pack['id'] ] = array(
				'light' => Tokens::resolve( $stack, 'light' ),
				'dark'  => Tokens::resolve( $stack, 'dark' ),
			);
		}
		?>
		<?php Ui::open( __( 'Settings', 'docuknow' ) ); ?>
		<div class="dkx-settings">
			<?php echo Ui::nav( 'general' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in Ui::nav(). ?>
			<div class="dkx-main dk-admin" data-dk-packs="<?php echo esc_attr( (string) wp_json_encode( $by_pack ) ); ?>">
			<?php settings_errors( Settings::OPTION ); ?>
			<div class="dkx-body">
			<div class="dkx-body__main">
			<form method="post" action="options.php">
				<?php settings_fields( Settings::GROUP ); ?>

				<section class="dkx-card dkx-panel" data-dkx-panel="general">
				<h2><?php echo esc_html__( 'General', 'docuknow' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="dk-pack"><?php echo esc_html__( 'Default series', 'docuknow' ); ?></label></th>
						<td>
							<select id="dk-pack" name="<?php echo esc_attr( $name ); ?>[pack]">
								<?php foreach ( $packs as $pack ) : ?>
									<option value="<?php echo esc_attr( $pack['id'] ); ?>" <?php selected( $settings['pack'], $pack['id'] ); ?>><?php echo esc_html( $pack['name'] ); ?></option>
								<?php endforeach; ?>
							</select>
							<p class="description"><?php echo esc_html__( 'Used by every module that has no series of its own. Pick a series per module, its options and its colour on the Templates screen.', 'docuknow' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="dk-density"><?php echo esc_html__( 'Density', 'docuknow' ); ?></label></th>
						<td>
							<select id="dk-density" name="<?php echo esc_attr( $name ); ?>[density]">
								<option value="compact" <?php selected( $settings['density'], 'compact' ); ?>><?php echo esc_html__( 'Compact', 'docuknow' ); ?></option>
								<option value="comfortable" <?php selected( $settings['density'], 'comfortable' ); ?>><?php echo esc_html__( 'Comfortable', 'docuknow' ); ?></option>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php echo esc_html__( 'Theme typography', 'docuknow' ); ?></th>
						<td>
							<input type="hidden" name="<?php echo esc_attr( $name ); ?>[theme_type]" value="0" />
							<label class="dk dk-switch-row" data-dk-scheme="<?php echo esc_attr( \DocuKnow\Core\Admin\Ui::scheme() ); ?>">
								<input type="checkbox" class="dk-switch" role="switch" name="<?php echo esc_attr( $name ); ?>[theme_type]" value="1" <?php checked( ! empty( $settings['theme_type'] ) ); ?> />
								<span class="dk-switch-row__label"><?php echo esc_html__( 'Use the theme\'s fonts, heading styles and text colour', 'docuknow' ); ?></span>
							</label>
							<p class="description"><?php echo esc_html__( 'Turn off to style headings from Frontend Design.', 'docuknow' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php echo esc_html__( 'Link underline', 'docuknow' ); ?></th>
						<td>
							<input type="hidden" name="<?php echo esc_attr( $name ); ?>[link_underline]" value="0" />
							<label class="dk dk-switch-row" data-dk-scheme="<?php echo esc_attr( \DocuKnow\Core\Admin\Ui::scheme() ); ?>">
								<input type="checkbox" class="dk-switch" role="switch" name="<?php echo esc_attr( $name ); ?>[link_underline]" value="1" <?php checked( ! empty( $settings['link_underline'] ) ); ?> />
								<span class="dk-switch-row__label"><?php echo esc_html__( 'Underline text links on hover', 'docuknow' ); ?></span>
							</label>
							<p class="description"><?php echo esc_html__( 'Cards and buttons are never underlined.', 'docuknow' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php echo esc_html__( 'Sub-categories', 'docuknow' ); ?></th>
						<td>
							<input type="hidden" name="<?php echo esc_attr( $name ); ?>[open_subcats]" value="0" />
							<label class="dk dk-switch-row" data-dk-scheme="<?php echo esc_attr( \DocuKnow\Core\Admin\Ui::scheme() ); ?>">
								<input type="checkbox" class="dk-switch" role="switch" name="<?php echo esc_attr( $name ); ?>[open_subcats]" value="1" <?php checked( ! empty( $settings['open_subcats'] ) ); ?> />
								<span class="dk-switch-row__label"><?php echo esc_html__( 'Open sub-categories by default', 'docuknow' ); ?></span>
							</label>
							<p class="description"><?php echo esc_html__( 'Off: visitors open a sub-category by clicking its title. Top categories always start open.', 'docuknow' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php echo esc_html__( 'Masonry grid', 'docuknow' ); ?></th>
						<td>
							<input type="hidden" name="<?php echo esc_attr( $name ); ?>[docs_masonry]" value="0" />
							<label class="dk dk-switch-row" data-dk-scheme="<?php echo esc_attr( \DocuKnow\Core\Admin\Ui::scheme() ); ?>">
								<input type="checkbox" class="dk-switch" role="switch" name="<?php echo esc_attr( $name ); ?>[docs_masonry]" value="1" <?php checked( ! empty( $settings['docs_masonry'] ) ); ?> />
								<span class="dk-switch-row__label"><?php echo esc_html__( 'Use a masonry layout for the documentation category boxes', 'docuknow' ); ?></span>
							</label>
							<p class="description"><?php echo esc_html__( 'Each box moves up to fill the space under a shorter one. The number of columns stays the same.', 'docuknow' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php echo esc_html__( 'Recently updated', 'docuknow' ); ?></th>
						<td>
							<input type="number" class="small-text" min="0" max="50" name="<?php echo esc_attr( $name ); ?>[recent_per_page]" value="<?php echo esc_attr( (string) ( $settings['recent_per_page'] ?? 5 ) ); ?>" aria-describedby="dk-recent-help" />
							<p class="description" id="dk-recent-help"><?php echo esc_html__( 'Documentations per page in the list. 0 turns pagination off.', 'docuknow' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php echo esc_html__( 'Dark admin screens', 'docuknow' ); ?></th>
						<td>
							<input type="hidden" name="<?php echo esc_attr( $name ); ?>[admin_dark]" value="0" />
							<label class="dk dk-switch-row" data-dk-scheme="<?php echo esc_attr( \DocuKnow\Core\Admin\Ui::scheme() ); ?>">
								<input type="checkbox" class="dk-switch" role="switch" name="<?php echo esc_attr( $name ); ?>[admin_dark]" value="1" <?php checked( ! empty( $settings['admin_dark'] ) ); ?> />
								<span class="dk-switch-row__label"><?php echo esc_html__( 'Use a dark look on the DocuKnow screens in the WordPress admin', 'docuknow' ); ?></span>
							</label>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="dk-icons"><?php echo esc_html__( 'Icons', 'docuknow' ); ?></label></th>
						<td>
							<?php $kit_ok = License::can( 'fa_kit' ); ?>
							<select id="dk-icons" name="<?php echo esc_attr( $name ); ?>[icon_source]">
								<option value="builtin" <?php selected( $settings['icon_source'], 'builtin' ); ?>><?php echo esc_html__( 'DocuKnow icons (built in)', 'docuknow' ); ?></option>
								<option value="fa-free" <?php selected( $settings['icon_source'], 'fa-free' ); ?>><?php echo esc_html__( 'Font Awesome Free (your site loads it)', 'docuknow' ); ?></option>
								<option value="kit" <?php selected( $settings['icon_source'], 'kit' ); ?> <?php disabled( ! $kit_ok ); ?>><?php echo esc_html( $kit_ok ? __( 'Font Awesome Kit', 'docuknow' ) : __( 'Font Awesome Kit (Pro)', 'docuknow' ) ); ?></option>
							</select>
							<p class="description"><?php echo esc_html__( 'The built-in icons need nothing else. The Font Awesome choices only use its classes; DocuKnow does not load Font Awesome for you.', 'docuknow' ); ?></p>
						</td>
					</tr>
				</table>

				</section>

				<section class="dkx-card dkx-panel" data-dkx-panel="backend">
				<h2><?php echo esc_html__( 'Backend Design', 'docuknow' ); ?></h2>
				<p class="description"><?php echo esc_html__( 'Styles the DocuKnow screens in wp-admin only (this page, lists, Quick Setup). Leave a field empty to follow Frontend Design. Colors apply in light mode.', 'docuknow' ); ?></p>
				<?php $admin_design = is_array( $settings['admin_design'] ?? null ) ? $settings['admin_design'] : array(); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="dk-admin-font"><?php echo esc_html__( 'Font', 'docuknow' ); ?></label></th>
						<td>
							<select id="dk-admin-font" name="<?php echo esc_attr( $name ); ?>[admin_design][font]">
								<?php
								$admin_fonts = array(
									''       => __( 'DocuKnow default (IBM Plex Sans)', 'docuknow' ),
									'wp'     => __( 'WordPress admin font', 'docuknow' ),
									'system' => __( 'System font', 'docuknow' ),
									'inter'  => __( 'Inter (if installed on the device)', 'docuknow' ),
								);
								foreach ( $admin_fonts as $font_key => $font_label ) :
									?>
									<option value="<?php echo esc_attr( $font_key ); ?>" <?php selected( $admin_design['font'] ?? '', $font_key ); ?>><?php echo esc_html( $font_label ); ?></option>
								<?php endforeach; ?>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="dk-admin-size"><?php echo esc_html__( 'Text size (px)', 'docuknow' ); ?></label></th>
						<td>
							<input type="number" id="dk-admin-size" class="small-text" min="12" max="16" step="1" placeholder="13" name="<?php echo esc_attr( $name ); ?>[admin_design][size]" value="<?php echo esc_attr( (string) ( $admin_design['size'] ?? '' ) ); ?>" />
							<p class="description"><?php echo esc_html__( '12 to 16. Empty uses 13.', 'docuknow' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="dk-admin-radius"><?php echo esc_html__( 'Corner radius (px)', 'docuknow' ); ?></label></th>
						<td>
							<input type="number" id="dk-admin-radius" class="small-text" min="0" max="16" step="1" placeholder="8" name="<?php echo esc_attr( $name ); ?>[admin_design][radius]" value="<?php echo esc_attr( (string) ( $admin_design['radius'] ?? '' ) ); ?>" />
							<p class="description"><?php echo esc_html__( '0 to 16. Empty follows Frontend Design.', 'docuknow' ); ?></p>
						</td>
					</tr>
				</table>
				<h3 class="dkx-subhead"><?php echo esc_html__( 'Colors (light mode)', 'docuknow' ); ?></h3>
				<table class="form-table dkx-colorrows" role="presentation">
					<?php foreach ( Settings::ADMIN_COLORS as $key ) : ?>
						<tr>
							<th scope="row"><?php echo esc_html( self::admin_color_label( $key ) ); ?></th>
							<td><?php self::color_field( $name . '[admin_design][colors][' . $key . ']', 'admin', $key, $admin_design['colors'][ $key ] ?? '', $defaults[ $key ] ?? ( 'color-divider' === $key ? '#d0d5dd' : '' ) ); ?></td>
						</tr>
					<?php endforeach; ?>
				</table>

				</section>

				<section class="dkx-card dkx-panel" data-dkx-panel="help">
				<h2><?php echo esc_html__( 'Help cards', 'docuknow' ); ?></h2>
				<?php HelpCards::fields( $name ); ?>

				</section>

				<section class="dkx-card dkx-panel dkx-fontscard" data-dkx-panel="design"> <?php /* P136 fonts live in Frontend Design */ ?>
				<h2><?php echo esc_html__( 'Fonts', 'docuknow' ); ?></h2>
				<table class="form-table dkx-fonts" role="presentation">
					<?php
					$shared_set = $settings['tokens']['shared'] ?? array();
					$split_font = static function ( string $v ): array {
						return 0 === strpos( $v, 'custom:' ) ? array( 'custom', substr( $v, 7 ) ) : array( $v, '' );
					};
					list( $body_font, $body_custom ) = $split_font( 'theme' === ( $shared_set['font'] ?? '' ) ? '' : (string) ( $shared_set['font'] ?? '' ) );
					list( $head_font, $head_custom ) = $split_font( (string) ( $shared_set['font-heading'] ?? '' ) );
					$font_choices = array(
						'system' => __( 'System font', 'docuknow' ),
						'inter'  => __( 'Inter (if installed on the device)', 'docuknow' ),
						'serif'  => __( 'Serif (Georgia)', 'docuknow' ),
						'mono'   => __( 'Monospace', 'docuknow' ),
						'custom' => __( 'Custom font name', 'docuknow' ),
					);
					$cur_size = (string) ( $shared_set['fs-text'] ?? '' );
					$cur_fw   = (string) ( $shared_set['fw-heading'] ?? '' );
					$cur_lh   = (string) ( $shared_set['lh-body'] ?? '' );
					?>
					<tr>
						<th scope="row"><label for="dk-font"><?php echo esc_html__( 'Body font', 'docuknow' ); ?></label></th>
						<td>
							<div class="dkx-fieldrow" data-dkx-fontrow>
							<select id="dk-font" name="<?php echo esc_attr( $name ); ?>[tokens][shared][font]">
								<option value="" <?php selected( $body_font, '' ); ?>><?php echo esc_html__( 'Default (Theme Settings)', 'docuknow' ); ?></option>
								<?php foreach ( $font_choices as $fk => $fl ) : ?>
									<option value="<?php echo esc_attr( $fk ); ?>" <?php selected( $body_font, $fk ); ?>><?php echo esc_html( $fl ); ?></option>
								<?php endforeach; ?>
							</select>
							<input type="text" class="regular-text dkx-font-custom" name="<?php echo esc_attr( $name ); ?>[tokens][shared][font_custom]" value="<?php echo esc_attr( $body_custom ); ?>" placeholder="Poppins, Open Sans" aria-label="<?php echo esc_attr__( 'Custom body font name', 'docuknow' ); ?>" maxlength="100" />
							</div>
							<p class="description dkx-font-custom-note"><?php echo esc_html__( 'Type the font name your theme or site already loads. DocuKnow never downloads fonts from other websites. If the font is missing, a system font is used.', 'docuknow' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="dk-font-heading"><?php echo esc_html__( 'Heading font', 'docuknow' ); ?></label></th>
						<td>
							<div class="dkx-fieldrow" data-dkx-fontrow>
							<select id="dk-font-heading" name="<?php echo esc_attr( $name ); ?>[tokens][shared][font-heading]">
								<option value="" <?php selected( $head_font, '' ); ?>><?php echo esc_html__( 'Default (Theme Settings)', 'docuknow' ); ?></option>
								<?php foreach ( $font_choices as $fk => $fl ) : ?>
									<?php if ( 'theme' === $fk ) { continue; } ?>
									<option value="<?php echo esc_attr( $fk ); ?>" <?php selected( $head_font, $fk ); ?>><?php echo esc_html( $fl ); ?></option>
								<?php endforeach; ?>
							</select>
							<input type="text" class="regular-text dkx-font-custom" name="<?php echo esc_attr( $name ); ?>[tokens][shared][font_heading_custom]" value="<?php echo esc_attr( $head_custom ); ?>" placeholder="Playfair Display" aria-label="<?php echo esc_attr__( 'Custom heading font name', 'docuknow' ); ?>" maxlength="100" />
							</div>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="dk-font-size"><?php echo esc_html__( 'Text size', 'docuknow' ); ?></label></th>
						<td>
							<select id="dk-font-size" name="<?php echo esc_attr( $name ); ?>[tokens][shared][fs-text]">
								<option value="" <?php selected( $cur_size, '' ); ?>><?php echo esc_html__( 'Default (Theme Settings)', 'docuknow' ); ?></option>
								<?php foreach ( array( 13, 14, 15, 16, 17, 18, 20 ) as $px ) : ?>
									<option value="<?php echo esc_attr( $px . 'px' ); ?>" <?php selected( $cur_size, $px . 'px' ); ?>><?php echo esc_html( $px . 'px' ); ?></option>
								<?php endforeach; ?>
							</select>
							<p class="description"><?php echo esc_html__( 'Frontend only. Menus, table of contents and buttons scale with this size. WordPress admin screens are not affected.', 'docuknow' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="dk-font-lh"><?php echo esc_html__( 'Line height', 'docuknow' ); ?></label></th>
						<td>
							<select id="dk-font-lh" name="<?php echo esc_attr( $name ); ?>[tokens][shared][lh-body]">
								<option value="" <?php selected( $cur_lh, '' ); ?>><?php echo esc_html__( 'Default (Theme Settings)', 'docuknow' ); ?></option>
								<?php foreach ( array( '1.3', '1.4', '1.6', '1.7', '1.8', '2' ) as $lh ) : ?>
									<option value="<?php echo esc_attr( $lh ); ?>" <?php selected( $cur_lh, $lh ); ?>><?php echo esc_html( $lh ); ?></option>
								<?php endforeach; ?>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="dk-font-fw"><?php echo esc_html__( 'Heading weight', 'docuknow' ); ?></label></th>
						<td>
							<select id="dk-font-fw" name="<?php echo esc_attr( $name ); ?>[tokens][shared][fw-heading]">
								<option value="" <?php selected( $cur_fw, '' ); ?>><?php echo esc_html__( 'Default (Theme Settings)', 'docuknow' ); ?></option>
								<?php foreach ( array( '400' => __( 'Normal', 'docuknow' ), '500' => __( 'Medium', 'docuknow' ), '600' => __( 'Semibold', 'docuknow' ), '700' => __( 'Bold', 'docuknow' ) ) as $fwv => $fwl ) : ?>
									<option value="<?php echo esc_attr( $fwv ); ?>" <?php selected( $cur_fw, $fwv ); ?>><?php echo esc_html( $fwl ); ?></option>
								<?php endforeach; ?>
							</select>
						</td>
					</tr>
				</table>
				</section>

				<section class="dkx-card dkx-panel" data-dkx-panel="design"> <?php /* P152 category box columns */ ?>
				<h2><?php echo esc_html__( 'Category boxes', 'docuknow' ); ?></h2>
				<table class="form-table dkx-fonts" role="presentation">
					<tr>
						<th scope="row"><label for="dk-cat-cols"><?php echo esc_html__( 'Columns', 'docuknow' ); ?></label></th>
						<td>
							<?php $cur_cols = (string) ( $settings['tokens']['shared']['cat-cols'] ?? '' ); ?>
							<select id="dk-cat-cols" name="<?php echo esc_attr( $name ); ?>[tokens][shared][cat-cols]">
								<option value="" <?php selected( $cur_cols, '' ); ?>><?php echo esc_html__( 'Default (Template)', 'docuknow' ); ?></option>
								<?php foreach ( array( '1', '2', '3', '4' ) as $nc ) : ?>
									<option value="<?php echo esc_attr( $nc ); ?>" <?php selected( $cur_cols, $nc ); ?>><?php echo esc_html( sprintf( /* translators: %s: number of columns. */ _n( '%s column', '%s columns', (int) $nc, 'docuknow' ), $nc ) ); ?></option>
								<?php endforeach; ?>
							</select>
							<p class="description"><?php echo esc_html__( 'How many category boxes sit side by side on wide screens. Tablets show at most 2 and phones show 1.', 'docuknow' ); ?></p>
						</td>
					</tr>
				</table>
				</section>

				<section class="dkx-card dkx-panel" data-dkx-panel="design">
				<h2><?php echo esc_html__( 'Colors', 'docuknow' ); ?></h2>
				<p class="description"><?php echo esc_html__( 'Leave a field empty to use the pack color. Hex, rgb() and hsl() values are accepted.', 'docuknow' ); ?></p>
				<table class="widefat dk-colors">
					<thead>
						<tr>
							<th><?php echo esc_html__( 'Color', 'docuknow' ); ?></th>
							<th><?php echo esc_html__( 'Light', 'docuknow' ); ?></th>
							<th><?php echo esc_html__( 'Dark', 'docuknow' ); ?></th>
						</tr>
					</thead>
					<?php foreach ( self::groups() as $group => $keys ) : ?>
						<tbody>
							<tr class="dk-colors__group"><th colspan="3"><?php echo esc_html( $group ); ?></th></tr>
							<?php foreach ( $keys as $key ) : ?>
								<tr>
									<td><?php echo esc_html( self::label( $key ) ); ?></td>
									<td><?php self::color_field( $name . '[tokens][light][' . $key . ']', 'light', $key, $settings['tokens']['light'][ $key ] ?? '', $defaults[ $key ] ?? '' ); ?></td>
									<td><?php self::color_field( $name . '[tokens][dark][' . $key . ']', 'dark', $key, $settings['tokens']['dark'][ $key ] ?? '', $defaults_dark[ $key ] ?? '' ); ?></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					<?php endforeach; ?>
				</table>

				</section>

				<section class="dkx-card dkx-panel" data-dkx-panel="design">
				<h2><?php echo esc_html__( 'Per-module colors', 'docuknow' ); ?></h2>
				<p class="description"><?php echo esc_html__( 'Optional. Give one module its own brand colors. Empty means it follows the site-wide colors above.', 'docuknow' ); ?></p>
				<?php foreach ( Tokens::MODULES as $module ) : ?>
					<details class="dk-module">
						<summary><?php echo esc_html( self::module_label( $module ) ); ?></summary>
						<table class="widefat dk-colors">
							<?php foreach ( self::MODULE_KEYS as $key ) : ?>
								<tr>
									<td><?php echo esc_html( self::label( $key ) ); ?></td>
									<td><?php self::color_field( $name . '[tokens][modules][' . $module . '][light][' . $key . ']', 'module-light', $key, $settings['tokens']['modules'][ $module ]['light'][ $key ] ?? '', $defaults[ $key ] ?? '' ); ?></td>
									<td><?php self::color_field( $name . '[tokens][modules][' . $module . '][dark][' . $key . ']', 'module-dark', $key, $settings['tokens']['modules'][ $module ]['dark'][ $key ] ?? '', $defaults_dark[ $key ] ?? '' ); ?></td>
								</tr>
							<?php endforeach; ?>
						</table>
					</details>
				<?php endforeach; ?>

				</section>

				<section class="dkx-card dkx-panel" data-dkx-panel="design">
				<h2><?php echo esc_html__( 'Layout', 'docuknow' ); ?></h2>
				<p class="description"><?php echo esc_html__( 'Optional. Turn on a module to choose which parts it shows and in what order. Off means the template pack decides.', 'docuknow' ); ?></p>
				<?php foreach ( Choices::all() as $module => $components ) : ?>
					<?php
					$chosen = isset( $settings['layout_order'][ $module ] ) ? (array) $settings['layout_order'][ $module ] : array();
					$custom = (bool) $chosen;
					$rest   = array_values( array_diff( $components, $chosen ) );
					?>
					<details class="dk-module" data-dk-layout>
						<summary><?php echo esc_html( self::module_label( $module ) ); ?></summary>
						<label class="dk dk-switch-row" data-dk-scheme="<?php echo esc_attr( \DocuKnow\Core\Admin\Ui::scheme() ); ?>">
							<input type="checkbox" class="dk-switch" role="switch" data-dk-layout-on <?php checked( $custom ); ?> />
							<span class="dk-switch-row__label"><?php echo esc_html__( 'Customize this layout', 'docuknow' ); ?></span>
						</label>
						<ul class="dk-layout-list">
							<?php foreach ( array_merge( $chosen, $rest ) as $component ) : ?>
								<li data-dk-comp>
									<label class="dk dk-switch-row" data-dk-scheme="<?php echo esc_attr( \DocuKnow\Core\Admin\Ui::scheme() ); ?>">
										<input type="checkbox" class="dk-switch" role="switch" data-dk-comp-on <?php checked( in_array( $component, $chosen, true ) || ! $custom ); ?> />
										<span class="dk-switch-row__label"><?php echo esc_html( self::component_label( $component ) ); ?></span>
									</label>
									<input type="hidden" data-dk-comp-value name="<?php echo esc_attr( $name . '[layout_order][' . $module . '][]' ); ?>" value="<?php echo esc_attr( $component ); ?>" disabled />
									<button type="button" class="button" data-dk-up aria-label="<?php echo esc_attr__( 'Move up', 'docuknow' ); ?>">&uarr;</button>
									<button type="button" class="button" data-dk-down aria-label="<?php echo esc_attr__( 'Move down', 'docuknow' ); ?>">&darr;</button>
								</li>
							<?php endforeach; ?>
						</ul>
					</details>
				<?php endforeach; ?>

				</section>

				<section class="dkx-card dkx-panel" data-dkx-panel="design">
				<h2><?php echo esc_html__( 'Contrast check', 'docuknow' ); ?></h2>
				<?php self::render_contrast(); ?>

				</section>

				<section class="dkx-card dkx-panel" data-dkx-panel="general">
				<h2><?php echo esc_html__( 'Data', 'docuknow' ); ?></h2>
				<label class="dk dk-switch-row" data-dk-scheme="<?php echo esc_attr( \DocuKnow\Core\Admin\Ui::scheme() ); ?>">
					<input type="checkbox" class="dk-switch" role="switch" name="<?php echo esc_attr( $name ); ?>[delete_data]" value="1" <?php checked( ! empty( $settings['delete_data'] ) ); ?> />
					<span class="dk-switch-row__label"><?php echo esc_html__( 'Delete all DocuKnow content (documentations, categories, releases, plans, glossary) when the plugin is deleted', 'docuknow' ); ?></span>
				</label>

				</section>
				<div class="dkx-save"><?php submit_button(); ?></div>
			</form>

			</div>
			</div>
		</div>
		</div>
		<?php Ui::close(); ?>
		<?php
	}

	/**
	 * Module name for headings.
	 *
	 * @param string $module Module id.
	 */
	private static function module_label( string $module ): string {
		$labels = array(
			'docs'      => __( 'Documentations', 'docuknow' ),
			'kb'        => __( 'Knowledge base', 'docuknow' ),
			'changelog' => __( 'Changelog', 'docuknow' ),
			'pricing'   => __( 'Price Table', 'docuknow' ),
		);
		return $labels[ $module ] ?? $module;
	}

	/**
	 * One color field: picker, text field and reset. Only the text field is submitted.
	 *
	 * @param string $field   Input name.
	 * @param string $scope   Scope marker for the script.
	 * @param string $key     Token name.
	 * @param string $value   Saved value.
	 * @param string $default Default value shown as placeholder.
	 */
	private static function color_field( string $field, string $scope, string $key, string $value, string $default ): void {
		$shown = '' !== $value ? $value : $default;
		$hex   = preg_match( '/^#[0-9a-f]{6}$/i', $shown ) ? $shown : '#000000';
		?>
		<span class="dk-color" data-dk-color data-key="<?php echo esc_attr( $key ); ?>" data-scope="<?php echo esc_attr( $scope ); ?>">
			<input type="color" class="dk-color__picker" value="<?php echo esc_attr( $hex ); ?>" aria-label="<?php echo esc_attr( self::label( $key ) ); ?>" />
			<input type="text" class="dk-color__text" name="<?php echo esc_attr( $field ); ?>" value="<?php echo esc_attr( $value ); ?>" placeholder="<?php echo esc_attr( $default ); ?>" maxlength="64" autocomplete="off" spellcheck="false" />
			<button type="button" class="button-link dk-color__reset"><?php echo esc_html__( 'Reset', 'docuknow' ); ?></button>
		</span>
		<?php
	}

	/**
	 * Contrast results for the saved colors, with a one-click suggestion text.
	 */
	private static function render_contrast(): void {
		$layers = Theme::layers();
		$rows   = array_merge(
			Contrast::audit( Tokens::resolve( $layers, 'light' ), 'light' ),
			Contrast::audit( Tokens::resolve( $layers, 'dark' ), 'dark' )
		);
		$fails  = array_filter(
			$rows,
			static function ( array $row ): bool {
				return ! $row['pass'];
			}
		);
		if ( ! $fails ) {
			echo '<p>' . esc_html__( 'All checked text and background pairs reach a contrast ratio of 4.5:1.', 'docuknow' ) . '</p>';
			return;
		}
		echo '<p>' . esc_html__( 'These pairs are below 4.5:1, which can be hard to read. Your colors are kept as chosen; the suggestion is the closest color that passes.', 'docuknow' ) . '</p>';
		echo '<table class="widefat striped dk-contrast"><thead><tr><th>' . esc_html__( 'Pair', 'docuknow' ) . '</th><th>' . esc_html__( 'Mode', 'docuknow' ) . '</th><th>' . esc_html__( 'Ratio', 'docuknow' ) . '</th><th>' . esc_html__( 'Suggestion', 'docuknow' ) . '</th></tr></thead><tbody>';
		foreach ( $fails as $row ) {
			printf(
				'<tr><td>%1$s</td><td>%2$s</td><td>%3$s:1</td><td>%4$s: <code>%5$s</code></td></tr>',
				esc_html( $row['label'] ),
				esc_html( 'light' === $row['scheme'] ? __( 'Light', 'docuknow' ) : __( 'Dark', 'docuknow' ) ),
				esc_html( number_format_i18n( $row['ratio'], 2 ) ),
				esc_html( self::label( $row['adjust'] ) ),
				esc_html( $row['suggestion'] )
			);
		}
		echo '</tbody></table>';
	}
}
