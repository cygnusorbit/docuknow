<?php
/**
 * Elementor widget: DocuKnow Search Form.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Modules\Elementor\Widgets;

defined( 'ABSPATH' ) || exit;

final class SearchForm extends Base {

	public function get_name() {
		return 'docuknow-search';
	}

	public function get_title() {
		return esc_html__( 'DocuKnow Search Form', 'docuknow' );
	}

	public function get_icon() {
		return 'eicon-search';
	}

	protected function component_name(): string {
		return 'docs.search';
	}

	protected function uses_kb(): bool {
		return true;
	}
}
