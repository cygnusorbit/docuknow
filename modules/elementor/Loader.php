<?php
/**
 * Elementor support: one "DocuKnow" widget that places any module. Loads only when Elementor is active.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Modules\Elementor;

defined( 'ABSPATH' ) || exit;

final class Loader {

	/**
	 * Hook registration (called on 'init').
	 */
	public static function init(): void {
		add_action( 'elementor/widgets/register', array( self::class, 'register' ) );
		add_action( 'elementor/elements/categories_registered', array( self::class, 'category' ) );
	}

	/**
	 * Add the DocuKnow section to the Elementor panel, above the general widgets.
	 *
	 * @param object $manager Elementor elements manager.
	 */
	public static function category( $manager ): void {
		if ( is_object( $manager ) && method_exists( $manager, 'add_category' ) ) {
			$manager->add_category(
				'docuknow',
				array(
					'title'  => esc_html__( 'DocuKnow', 'docuknow' ),
					'active' => true,
				)
			);
		}
	}

	/**
	 * Register the widget class (its file extends an Elementor class, so it is only included here).
	 *
	 * @param object $manager Elementor widgets manager.
	 */
	public static function register( $manager ): void {
		if ( ! class_exists( '\Elementor\Widget_Base' ) || ! is_object( $manager ) || ! method_exists( $manager, 'register' ) ) {
			return;
		}
		require_once __DIR__ . '/Widget.php';
		require_once __DIR__ . '/widgets/Base.php';
		$manager->register( new Widget() );
		foreach ( array( 'SearchForm', 'CategoryGrid', 'RecentDocs', 'KnowledgeBases', 'ChangelogList', 'PricingTable', 'FaqGroup' ) as $name ) {
			require_once __DIR__ . '/widgets/' . $name . '.php';
			$class = '\\DocuKnow\\Modules\\Elementor\\Widgets\\' . $name;
			$manager->register( new $class() );
		}
	}
}
