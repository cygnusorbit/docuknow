<?php
/**
 * Site Editor templates for DocuKnow content (block themes, WordPress 6.7 or newer).
 * Each template can be edited or reset in the Site Editor; on older WordPress or classic themes nothing is registered.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Core;

defined( 'ABSPATH' ) || exit;

final class Templates {

	/**
	 * Hook registration.
	 */
	public static function init(): void {
		add_action( 'init', array( self::class, 'register' ), 20 );
	}

	/**
	 * Register the templates.
	 */
	public static function register(): void {
		if ( ! function_exists( 'register_block_template' ) ) {
			return;
		}
		foreach ( self::definitions() as $slug => $template ) {
			if ( ! post_type_exists( $template['post_type'] ) ) {
				continue;
			}
			register_block_template(
				'docuknow//' . $slug,
				array(
					'title'       => $template['title'],
					'description' => $template['description'],
					'post_types'  => array( $template['post_type'] ),
					'content'     => self::wrap( $template['body'], 'docuknow_doc' === $template['post_type'] ),
				)
			);
		}
	}

	/**
	 * Template list: slug (a WordPress template hierarchy name) => details.
	 *
	 * @return array<string,array{title:string,description:string,post_type:string,body:string}>
	 */
	public static function definitions(): array {
		return array(
			'single-docuknow_doc'       => array(
				'title'       => __( 'Doc', 'docuknow' ),
				'description' => __( 'A single documentation page.', 'docuknow' ),
				'post_type'   => 'docuknow_doc',
				'body'        => '<!-- wp:post-title {"level":1} /--><!-- wp:post-content {"layout":{"type":"constrained"}} /-->',
			),
			'archive-docuknow_doc'      => array(
				'title'       => __( 'Documentations archive', 'docuknow' ),
				'description' => __( 'The documentation home with search and categories.', 'docuknow' ),
				'post_type'   => 'docuknow_doc',
				'body'        => '<!-- wp:heading {"level":1} --><h1 class="wp-block-heading">' . esc_html__( 'Documentation', 'docuknow' ) . '</h1><!-- /wp:heading --><!-- wp:docuknow/docs /-->',
			),
			'taxonomy-docuknow_doc_cat' => array(
				'title'       => __( 'Doc category', 'docuknow' ),
				'description' => __( 'One documentation category with its documentations.', 'docuknow' ),
				'post_type'   => 'docuknow_doc',
				'body'        => '<!-- wp:shortcode -->[docuknow_category]<!-- /wp:shortcode -->',
			),
			'taxonomy-docuknow_kb'      => array(
				'title'       => __( 'Knowledge base', 'docuknow' ),
				'description' => __( 'One knowledge base with its documentations.', 'docuknow' ),
				'post_type'   => 'docuknow_doc',
				'body'        => '<!-- wp:query-title {"type":"archive","level":1} /--><!-- wp:term-description /--><!-- wp:docuknow/docs /-->',
			),
			'single-docuknow_release'   => array(
				'title'       => __( 'Release', 'docuknow' ),
				'description' => __( 'A single release in the changelog.', 'docuknow' ),
				'post_type'   => 'docuknow_release',
				'body'        => '<!-- wp:post-title {"level":1} /--><!-- wp:post-content {"layout":{"type":"constrained"}} /-->',
			),
			'archive-docuknow_release'  => array(
				'title'       => __( 'Changelog archive', 'docuknow' ),
				'description' => __( 'All releases as a timeline.', 'docuknow' ),
				'post_type'   => 'docuknow_release',
				'body'        => '<!-- wp:heading {"level":1} --><h1 class="wp-block-heading">' . esc_html__( 'Changelog', 'docuknow' ) . '</h1><!-- /wp:heading --><!-- wp:docuknow/changelog /-->',
			),
		);
	}

	/**
	 * Wrap a body in the site header and footer.
	 *
	 * @param string $body Block markup for the main area.
	 * @param bool   $wide Give docs pages a wider content column (sidebar and category grid need the room).
	 */
	public static function wrap( string $body, bool $wide = false ): string {
		$layout = $wide ? '{"type":"constrained","contentSize":"1120px","wideSize":"1340px"}' : '{"type":"constrained"}';
		return '<!-- wp:template-part {"slug":"header","tagName":"header"} /-->'
			. '<!-- wp:group {"tagName":"main","layout":' . $layout . '} --><main class="wp-block-group">' . $body . '</main><!-- /wp:group -->'
			. '<!-- wp:template-part {"slug":"footer","tagName":"footer"} /-->';
	}
}
