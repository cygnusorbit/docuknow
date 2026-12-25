<?php
/**
 * The DocuKnow Elementor widget.
 *
 * @package DocuKnow
 */

namespace DocuKnow\Modules\Elementor;

use DocuKnow\Core\Layout\Renderer;

defined( 'ABSPATH' ) || exit;

class Widget extends \Elementor\Widget_Base {

	/**
	 * Widget slug.
	 */
	public function get_name() {
		return 'docuknow';
	}

	/**
	 * Widget title.
	 */
	public function get_title() {
		return esc_html__( 'DocuKnow', 'docuknow' );
	}

	/**
	 * Widget icon.
	 */
	public function get_icon() {
		return 'eicon-document-file';
	}

	/**
	 * Widget categories.
	 */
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

	/**
	 * Kept so pages built with it still render; new pages use the separate DocuKnow widgets.
	 */
	public function show_in_panel() {
		return false;
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'section_content', array( 'label' => esc_html__( 'DocuKnow', 'docuknow' ) ) );
		$this->add_control(
			'module',
			array(
				'label'   => esc_html__( 'Show', 'docuknow' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => 'docs',
				'options' => array(
					'docs'      => esc_html__( 'Documentations', 'docuknow' ),
					'kb'        => esc_html__( 'Knowledge bases', 'docuknow' ),
					'changelog' => esc_html__( 'Changelog', 'docuknow' ),
					'pricing'   => esc_html__( 'Price Table', 'docuknow' ),
				),
			)
		);
		$this->add_control(
			'kb',
			array(
				'label'     => esc_html__( 'Knowledge base slug', 'docuknow' ),
				'type'      => \Elementor\Controls_Manager::TEXT,
				'condition' => array( 'module' => 'docs' ),
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Front-end output.
	 */
	protected function render() {
		$settings = $this->get_settings_for_display();
		$module   = isset( $settings['module'] ) ? sanitize_key( (string) $settings['module'] ) : 'docs';
		$module   = in_array( $module, array( 'docs', 'kb', 'changelog', 'pricing' ), true ) ? $module : 'docs';
		$args     = array();
		if ( 'docs' === $module && ! empty( $settings['kb'] ) ) {
			$args['kb'] = sanitize_title( (string) $settings['kb'] );
		}
		echo wp_kses( Renderer::module( $module, $args ), Renderer::allowed_html() );
	}
}
