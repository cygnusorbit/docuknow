<?php
/**
 * Elementor widget: DocuKnow Category Grid.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Modules\Elementor\Widgets;

defined( 'ABSPATH' ) || exit;

final class CategoryGrid extends Base {

	public function get_name() {
		return 'docuknow-category-grid';
	}

	public function get_title() {
		return esc_html__( 'DocuKnow Category Grid', 'docuknow' );
	}

	public function get_icon() {
		return 'eicon-posts-grid';
	}

	protected function component_name(): string {
		return 'docs.categories';
	}

	protected function uses_kb(): bool {
		return true;
	}
}
