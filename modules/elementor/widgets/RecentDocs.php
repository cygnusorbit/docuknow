<?php
/**
 * Elementor widget: DocuKnow Recent Documentations.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Modules\Elementor\Widgets;

defined( 'ABSPATH' ) || exit;

final class RecentDocs extends Base {

	public function get_name() {
		return 'docuknow-recent-docs';
	}

	public function get_title() {
		return esc_html__( 'DocuKnow Recent Documentations', 'docuknow' );
	}

	public function get_icon() {
		return 'eicon-post-list';
	}

	protected function component_name(): string {
		return 'docs.list';
	}

	protected function uses_kb(): bool {
		return true;
	}
}
