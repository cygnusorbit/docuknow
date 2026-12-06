<?php
/**
 * Elementor widget: DocuKnow Knowledge Bases.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Modules\Elementor\Widgets;

defined( 'ABSPATH' ) || exit;

final class KnowledgeBases extends Base {

	public function get_name() {
		return 'docuknow-knowledge-bases';
	}

	public function get_title() {
		return esc_html__( 'DocuKnow Knowledge Bases', 'docuknow' );
	}

	public function get_icon() {
		return 'eicon-folder';
	}

	protected function component_name(): string {
		return 'kb.grid';
	}
}
