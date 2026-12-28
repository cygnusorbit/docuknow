<?php
/**
 * Elementor widget: DocuKnow FAQ. Places one FAQ group as an accordion, a list or columns, with the same
 * markup and FAQ schema as the [docuknow_faq] shortcode and the block.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Modules\Elementor\Widgets;

use DocuKnow\Modules\Docs\Faq;

defined( 'ABSPATH' ) || exit;

final class FaqGroup extends \Elementor\Widget_Base {

	public function get_name() {
		return 'docuknow-faq';
	}

	public function get_title() {
		return esc_html__( 'DocuKnow FAQ', 'docuknow' );
	}

	public function get_icon() {
		return 'eicon-help-o';
	}

	public function get_categories() {
		return array( 'docuknow' );
	}

	public function get_keywords() {
		return array( 'docuknow', 'faq', 'questions', 'accordion' );
	}

	/**
	 * Styles Elementor must load for this widget.
	 *
	 * @return string[]
	 */
	public function get_style_depends() {
		\DocuKnow\Core\Assets::enqueue();
		return array( 'docuknow' );
	}

	/**
	 * Published FAQ groups as id => title.
	 *
	 * @return array<string,string>
	 */
	private function groups(): array {
		$out   = array( '' => esc_html__( 'Choose a FAQ group', 'docuknow' ) );
		$posts = get_posts(
			array(
				'post_type'      => Faq::POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => 100,
				'orderby'        => 'title',
				'order'          => 'ASC',
				'no_found_rows'  => true,
			)
		);
		foreach ( $posts as $post ) {
			$out[ (string) $post->ID ] = '' !== $post->post_title ? $post->post_title : '#' . $post->ID;
		}
		return $out;
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_content', array( 'label' => esc_html__( 'Content', 'docuknow' ) ) );
		$this->add_control(
			'group',
			array(
				'label'   => esc_html__( 'FAQ group', 'docuknow' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => '',
				'options' => $this->groups(),
			)
		);
		$this->add_control(
			'layout',
			array(
				'label'   => esc_html__( 'Layout', 'docuknow' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => 'accordion',
				'options' => array(
					'accordion' => esc_html__( 'Accordion', 'docuknow' ),
					'list'      => esc_html__( 'List', 'docuknow' ),
					'columns'   => esc_html__( 'Columns', 'docuknow' ),
				),
			)
		);
		$this->add_control(
			'open',
			array(
				'label'        => esc_html__( 'Open the first answer', 'docuknow' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'condition'    => array( 'layout' => 'accordion' ),
			)
		);
		$this->add_control(
			'docuknow_note',
			array(
				'type'            => \Elementor\Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'Questions are edited in DocuKnow, FAQs. Colors and fonts come from DocuKnow, Settings, Design.', 'docuknow' ),
				'content_classes' => 'elementor-descriptor',
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Output.
	 */
	protected function render() {
		$s    = $this->get_settings_for_display();
		$id   = isset( $s['group'] ) ? absint( $s['group'] ) : 0;
		$html = $id ? Faq::render( $id, isset( $s['layout'] ) ? (string) $s['layout'] : 'accordion', isset( $s['open'] ) && 'yes' === $s['open'] ) : '';
		$edit = class_exists( '\Elementor\Plugin' ) && isset( \Elementor\Plugin::$instance->editor ) && \Elementor\Plugin::$instance->editor->is_edit_mode();
		if ( '' === $html && $edit ) {
			echo '<div class="elementor-alert elementor-alert-info">' . esc_html__( 'Choose a published FAQ group in the widget settings.', 'docuknow' ) . '</div>';
			return;
		}
		echo wp_kses( $html, Faq::allowed_html() );
	}
}
