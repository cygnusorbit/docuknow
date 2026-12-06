<?php
/**
 * Shared base for the DocuKnow Elementor widgets: one widget per component, all in the DocuKnow panel section.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Modules\Elementor\Widgets;

use DocuKnow\Core\Layout\Renderer;

defined( 'ABSPATH' ) || exit;

abstract class Base extends \Elementor\Widget_Base {

	/**
	 * Component name from the layout registry, such as "docs.search".
	 */
	abstract protected function component_name(): string;

	/**
	 * Whether the widget can be limited to one knowledge base.
	 */
	protected function uses_kb(): bool {
		return false;
	}

	public function get_categories() {
		return array( 'docuknow' );
	}

	/**
	 * Styles Elementor must load for this widget, in the editor preview and on the page.
	 * Enqueue() also attaches the design tokens (colors, fonts, density) from Settings, Design.
	 *
	 * @return string[]
	 */
	public function get_style_depends() {
		\DocuKnow\Core\Assets::enqueue();
		return array( 'docuknow' );
	}

	public function get_keywords() {
		return array( 'docuknow', 'documentation', 'knowledge base', 'docs' );
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_content', array( 'label' => esc_html__( 'Content', 'docuknow' ) ) );
		if ( $this->uses_kb() ) {
			$this->add_control(
				'kb',
				array(
					'label'   => esc_html__( 'Knowledge base', 'docuknow' ),
					'type'    => \Elementor\Controls_Manager::SELECT,
					'default' => '',
					'options' => $this->kb_options(),
				)
			);
		}
		$this->add_control(
			'dk_note',
			array(
				'type'            => \Elementor\Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'Colors, fonts and layout come from DocuKnow, Settings, Design, so every page stays uniform.', 'docuknow' ),
				'content_classes' => 'elementor-descriptor',
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Knowledge base choices: all, or one by slug.
	 *
	 * @return array<string,string>
	 */
	private function kb_options(): array {
		$options = array( '' => esc_html__( 'All knowledge bases', 'docuknow' ) );
		$terms   = get_terms(
			array(
				'taxonomy'   => 'dk_kb',
				'hide_empty' => false,
			)
		);
		if ( is_array( $terms ) ) {
			foreach ( $terms as $term ) {
				$options[ $term->slug ] = $term->name;
			}
		}
		return $options;
	}

	/**
	 * Front-end output. The editor shows labelled sample content when the site is still empty.
	 */
	protected function render() {
		$settings = $this->get_settings_for_display();
		$args     = array();
		if ( $this->uses_kb() && ! empty( $settings['kb'] ) ) {
			$args['kb'] = sanitize_title( (string) $settings['kb'] );
		}
		$editing = class_exists( '\Elementor\Plugin' ) && isset( \Elementor\Plugin::$instance->editor ) && \Elementor\Plugin::$instance->editor->is_edit_mode();
		echo wp_kses( Renderer::component( $this->component_name(), $args, $editing ), Renderer::allowed_html() );
	}
}
