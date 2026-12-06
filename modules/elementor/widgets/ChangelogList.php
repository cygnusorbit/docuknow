<?php
/**
 * Elementor widget: DocuKnow Changelog.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Modules\Elementor\Widgets;

defined( 'ABSPATH' ) || exit;

final class ChangelogList extends Base {

	public function get_name() {
		return 'docuknow-changelog';
	}

	public function get_title() {
		return esc_html__( 'DocuKnow Changelog', 'docuknow' );
	}

	public function get_icon() {
		return 'eicon-time-line';
	}

	protected function component_name(): string {
		return 'changelog.list';
	}
}
