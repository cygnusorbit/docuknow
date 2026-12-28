<?php
/**
 * Settings > Module Settings: AI-ready docs, single doc options, permalinks, search and analytics options.
 * Every switch is a toggle-slide switch. Saves through the Settings API (option docuknow_features).
 *
 * @package DocuKnow
 */

namespace DocuKnow\Core\Admin;

use DocuKnow\Core\Features;

defined( 'ABSPATH' ) || exit;

final class FeaturesPage {

	public const SLUG = 'docuknow-features';

	/** The AI-ready docs part, listed under AI Settings. */
	public const AI_SLUG = 'docuknow-ready-docs';

	/** The doc page part, its own tab under General. */
	public const DOC_SLUG = 'docuknow-doc-page';

	/**
	 * Hook registration (admin only).
	 */
	public static function init(): void {
		if ( ! is_admin() ) {
			return;
		}
		add_action( 'admin_menu', array( self::class, 'menu' ), 31 );
		add_action( 'admin_enqueue_scripts', array( self::class, 'enqueue' ) );
	}

	/**
	 * Menu entry (hidden from the sidebar like the other Settings tabs).
	 */
	public static function menu(): void {
		add_submenu_page( Menu::SLUG, __( 'Module Settings', 'docuknow' ), __( 'Module Settings', 'docuknow' ), \DocuKnow\Core\Caps::get( 'settings' ), self::SLUG, array( self::class, 'render' ) );
		add_submenu_page( Menu::SLUG, __( 'AI-ready docs', 'docuknow' ), __( 'AI-ready docs', 'docuknow' ), \DocuKnow\Core\Caps::get( 'settings' ), self::AI_SLUG, array( self::class, 'render' ) );
		add_submenu_page( Menu::SLUG, __( 'Doc Page', 'docuknow' ), __( 'Doc Page', 'docuknow' ), \DocuKnow\Core\Caps::get( 'settings' ), self::DOC_SLUG, array( self::class, 'render' ) );
	}

	/**
	 * Stylesheet for this screen.
	 *
	 * @param string $hook Admin page hook.
	 */
	public static function enqueue( $hook ): void {
		if ( false === strpos( (string) $hook, self::SLUG ) && false === strpos( (string) $hook, self::AI_SLUG ) && false === strpos( (string) $hook, self::DOC_SLUG ) ) {
			return;
		}
		wp_enqueue_style( 'docuknow-features', DOCUKNOW_URL . 'assets/css/features.css', array( 'docuknow-admin-ui' ), \DocuKnow\Core\Assets::ver( 'assets/css/features.css' ) );
	}

	/**
	 * One labelled text or number field.
	 *
	 * @param string $key   Setting key.
	 * @param string $label Label.
	 * @param string $help  Help text.
	 * @param string $type  Input type.
	 * @param string $ph    Placeholder.
	 */
	private static function field( string $key, string $label, string $help = '', string $type = 'text', string $ph = '' ): string {
		$value = (string) Features::get( $key );
		return '<label class="dkf-field"><span class="dkf-field__text"><span class="dkx-row__label">' . esc_html( $label ) . '</span>' . ( $help ? '<span class="dkx-row__help">' . esc_html( $help ) . '</span>' : '' ) . '</span><input class="dkf-input" type="' . esc_attr( $type ) . '" name="' . esc_attr( Features::OPTION . '[' . $key . ']' ) . '" value="' . esc_attr( $value ) . '"' . ( '' !== $ph ? ' placeholder="' . esc_attr( $ph ) . '"' : '' ) . ( 'number' === $type ? ' min="1" max="50"' : '' ) . ' /></label>';
	}

	/**
	 * Toggle row bound to this option.
	 *
	 * @param string $key   Setting key.
	 * @param string $label Label.
	 * @param string $help  Help text.
	 */
	private static function sw( string $key, string $label, string $help = '' ): string {
		return Ui::switch_row( Features::OPTION . '[' . $key . ']', Features::on( $key ), $label, $help );
	}

	/**
	 * Render the screen.
	 */
	public static function render(): void {
		if ( ! current_user_can( \DocuKnow\Core\Caps::get( 'settings' ) ) ) {
			wp_die( esc_html__( 'You do not have permission to open this page.', 'docuknow' ) );
		}
		$levels = Features::toc_levels();
		$page   = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read only.
		$part   = self::AI_SLUG === $page ? 'ai' : ( self::DOC_SLUG === $page ? 'doc' : 'main' );
		Ui::open( __( 'Settings', 'docuknow' ) );
		echo '<div class="dkx-settings">' . Ui::nav( 'ai' === $part ? 'aidocs' : ( 'doc' === $part ? 'docpage' : 'features' ) ) . '<div class="dkx-main dk-admin">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in Ui::nav().
		settings_errors( Features::OPTION );
		echo '<form method="post" action="options.php">';
		settings_fields( Features::GROUP );
		// Each screen saves only its own settings.
		echo '<input type="hidden" name="' . esc_attr( Features::OPTION ) . '[_part]" value="' . esc_attr( $part ) . '" />';

		if ( 'ai' === $part ) {
			echo '<section class="dkx-card dkx-panel"><h2>' . esc_html__( 'AI-ready docs', 'docuknow' ) . '</h2><p class="dkc-desc">' . esc_html__( 'Let readers and AI tools get a clean copy of any public doc. Internal, private and password-protected docs are never included.', 'docuknow' ) . '</p>';
			echo self::sw( 'md_on', __( 'Serve docs as Markdown', 'docuknow' ), __( 'Every public doc is also available at its address plus .md, for example /docs/getting-started.md.', 'docuknow' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in sw().
			echo self::sw( 'llms_on', __( 'Publish /llms.txt', 'docuknow' ), __( 'A short index of your docs for AI tools, in the common llms.txt format.', 'docuknow' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside Ui::switch_row().
			echo self::sw( 'act_on', __( 'Show AI actions on doc pages', 'docuknow' ), __( 'A button row under the breadcrumb. The links open the reader\'s own AI app; DocuKnow sends nothing.', 'docuknow' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside Ui::switch_row().
			echo self::sw( 'act_copy', __( 'Copy page button', 'docuknow' ), __( 'Copies the doc as Markdown. Needs Markdown on.', 'docuknow' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside Ui::switch_row().
			echo self::sw( 'act_md', __( 'View as Markdown link', 'docuknow' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside Ui::switch_row().
			echo self::sw( 'act_chatgpt', __( 'Open in ChatGPT', 'docuknow' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside Ui::switch_row().
			echo self::sw( 'act_claude', __( 'Open in Claude', 'docuknow' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside Ui::switch_row().
			echo self::sw( 'act_aistudio', __( 'Open in Google AI Studio', 'docuknow' ), __( 'Gemini cannot take a prompt from a link, so this opens Google AI Studio. A Google account is needed.', 'docuknow' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside Ui::switch_row().
			echo self::sw( 'act_perplexity', __( 'Open in Perplexity', 'docuknow' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside Ui::switch_row().
			echo self::sw( 'act_grok', __( 'Open in Grok', 'docuknow' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside Ui::switch_row().
			echo self::field( 'act_prompt', __( 'Prompt sent to the AI app', 'docuknow' ), __( 'Use {URL} for the address of the doc.', 'docuknow' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside FeaturesPage::field().
			echo self::sw( 'listen_on', __( 'Listen button', 'docuknow' ), __( 'Reads the doc aloud with the visitor\'s browser voice. No audio files and no outside service.', 'docuknow' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside Ui::switch_row().
			echo self::sw( 'listen_speed', __( 'Listen speed button', 'docuknow' ), __( 'Lets readers cycle the speed between 0.75× and 2×.', 'docuknow' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside Ui::switch_row().
			echo '</section>';
		} elseif ( 'doc' === $part ) {
			echo '<section class="dkx-card dkx-panel"><h2>' . esc_html__( 'Doc page', 'docuknow' ) . '</h2>';
			echo self::sw( 'toc', __( 'Table of contents', 'docuknow' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside Ui::switch_row().
			echo '<label class="dkf-field"><span class="dkf-field__text"><span class="dkx-row__label">' . esc_html__( 'Headings in the table of contents', 'docuknow' ) . '</span></span><select class="dkf-input" name="' . esc_attr( Features::OPTION ) . '[toc_levels]"><option value="23"' . selected( $levels, '23', false ) . '>' . esc_html__( 'H2 and H3', 'docuknow' ) . '</option><option value="234"' . selected( $levels, '234', false ) . '>' . esc_html__( 'H2, H3 and H4', 'docuknow' ) . '</option></select></label>';
			echo self::field( 'toc_min', __( 'Show it from this many headings', 'docuknow' ), '', 'number' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside FeaturesPage::field().
			echo self::sw( 'toc_sticky', __( 'Sticky table of contents', 'docuknow' ), __( 'Stays in view while the reader scrolls.', 'docuknow' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside Ui::switch_row().
			echo self::sw( 'toc_numbers', __( 'Number the headings', 'docuknow' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside Ui::switch_row().
			echo self::sw( 'toc_collapse', __( 'Collapsible on small screens', 'docuknow' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside Ui::switch_row().
			$align = (string) Features::get( 'img_align' );
			echo '<label class="dkf-field"><span class="dkf-field__text"><span class="dkx-row__label">' . esc_html__( 'Images without an alignment', 'docuknow' ) . '</span><span class="dkx-row__help">' . esc_html__( 'Images you align left, center or right in the editor keep that choice.', 'docuknow' ) . '</span></span><select class="dkf-input" name="' . esc_attr( Features::OPTION ) . '[img_align]"><option value="editor"' . selected( $align, 'editor', false ) . '>' . esc_html__( 'Left, as in the editor', 'docuknow' ) . '</option><option value="center"' . selected( $align, 'center', false ) . '>' . esc_html__( 'Center', 'docuknow' ) . '</option></select></label>';
			echo self::sw( 'crumbs', __( 'Breadcrumb', 'docuknow' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside Ui::switch_row().
			echo self::field( 'crumb_home', __( 'First breadcrumb text', 'docuknow' ), __( 'Empty uses "Documentations".', 'docuknow' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside FeaturesPage::field().
			echo self::sw( 'crumb_cat', __( 'Category in the breadcrumb', 'docuknow' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside Ui::switch_row().
			echo self::sw( 'crumb_title', __( 'Doc title in the breadcrumb', 'docuknow' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside Ui::switch_row().
			echo self::sw( 'read_time', __( 'Estimated reading time', 'docuknow' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside Ui::switch_row().
			echo self::sw( 'updated', __( 'Last updated line', 'docuknow' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside Ui::switch_row().
			echo self::sw( 'print', __( 'Print button', 'docuknow' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside Ui::switch_row().
			echo self::sw( 'share', __( 'Share links', 'docuknow' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside Ui::switch_row().
			echo self::sw( 'related', __( 'Related docs', 'docuknow' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside Ui::switch_row().
			echo self::sw( 'archive_styled', __( 'DocuKnow layout on archive pages', 'docuknow' ), __( 'The docs archive, doc categories and knowledge bases use the DocuKnow layout inside your theme header and footer. Turn off to keep your theme list.', 'docuknow' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside Ui::switch_row().
			echo self::sw( 'single_styled', __( 'DocuKnow layout on doc pages', 'docuknow' ), __( 'A single doc is printed by DocuKnow, with its title, sidebar and table of contents, inside your theme header and footer. Turn off to keep your theme single template.', 'docuknow' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside Ui::switch_row().
			echo self::sw( 'archive_products', __( 'Start with a product choice', 'docuknow' ), __( 'With two or more products, the documentation, knowledge base, changelog, price table, FAQ and glossary first show a card for each product.', 'docuknow' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside Ui::switch_row().
			echo '</section>';
		} else {
			echo '<section class="dkx-card dkx-panel"><h2>' . esc_html__( 'Search', 'docuknow' ) . '</h2>';
			echo self::field( 'search_min', __( 'Minimum characters before searching', 'docuknow' ), '', 'number' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside FeaturesPage::field().
			echo self::field( 'search_max', __( 'Results shown in live search', 'docuknow' ), '', 'number' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside FeaturesPage::field().
			echo '</section>';

			echo '<section class="dkx-card dkx-panel"><h2>' . esc_html__( 'Permalinks', 'docuknow' ) . '</h2><p class="dkc-desc">' . esc_html__( 'Leave a field empty to keep the default. Changing a slug changes the doc addresses; the site refreshes its address rules when you save.', 'docuknow' ) . '</p>';
			echo self::field( 'slug_docs', __( 'Docs root slug', 'docuknow' ), '', 'text', 'docs' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside FeaturesPage::field().
			echo self::field( 'slug_cat', __( 'Category slug', 'docuknow' ), '', 'text', 'doc-category' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside FeaturesPage::field().
			echo self::field( 'slug_kb', __( 'Knowledge base slug', 'docuknow' ), '', 'text', 'knowledge-base' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside FeaturesPage::field().
			echo '</section>';

			echo '<section class="dkx-card dkx-panel"><h2>' . esc_html__( 'Search engines and analytics', 'docuknow' ) . '</h2>';
			echo self::sw( 'faq_schema', __( 'FAQ schema', 'docuknow' ), __( 'Adds FAQ structured data to pages that show an FAQ group.', 'docuknow' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside Ui::switch_row().
			echo self::sw( 'stats_on', __( 'Count views, searches and reactions', 'docuknow' ), __( 'Daily totals only. No IP address, no cookie, no user id is stored.', 'docuknow' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside Ui::switch_row().
			echo self::sw( 'stats_unique', __( 'Count unique visitors', 'docuknow' ), __( 'Uses a one-way hash that is deleted within a day. It cannot be turned back into an address.', 'docuknow' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside Ui::switch_row().
			echo self::sw( 'stats_bots', __( 'Leave out known bots', 'docuknow' ), __( 'Search engine and AI crawlers are not counted as readers.', 'docuknow' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside Ui::switch_row().
			echo '</section>';
		}

		echo '<div class="dkx-save">';
		submit_button();
		echo '</div></form></div></div>';
		Ui::close();
	}
}
