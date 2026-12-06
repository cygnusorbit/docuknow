<?php
/**
 * Elementor widget: DocuKnow Pricing Table.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Modules\Elementor\Widgets;

defined( 'ABSPATH' ) || exit;

final class PricingTable extends Base {

	public function get_name() {
		return 'docuknow-pricing';
	}

	public function get_title() {
		return esc_html__( 'DocuKnow Pricing Table', 'docuknow' );
	}

	public function get_icon() {
		return 'eicon-price-table';
	}

	protected function component_name(): string {
		return 'pricing.plans';
	}
}
