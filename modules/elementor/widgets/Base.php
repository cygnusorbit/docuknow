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
			'product',
			array(
				'label'       => esc_html__( 'Product', 'docuknow' ),
				'type'        => \Elementor\Controls_Manager::SELECT,
				'default'     => '',
				'options'     => $this->product_options(),
				'description' => esc_html__( 'Show only this product. Automatic uses all products, or the product of the doc being read.', 'docuknow' ),
			)
		);
		$this->add_control(
			'docuknow_note',
			array(
				'type'            => \Elementor\Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'Colors, fonts and layout come from DocuKnow, Settings, Design, so every page stays uniform.', 'docuknow' ),
				'content_classes' => 'elementor-descriptor',
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Product choices: automatic, or one by slug.
	 *
	 * @return array<string,string>
	 */
	private function product_options(): array {
		$options = array( '' => esc_html__( 'Automatic', 'docuknow' ) );
		$terms   = get_terms(
			array(
				'taxonomy'   => 'docuknow_product',
				'hide_empty' => false,
				'orderby'    => 'name',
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
	 * Knowledge base choices: all, or one by slug.
	 *
	 * @return array<string,string>
	 */
	private function kb_options(): array {
		$options = array( '' => esc_html__( 'All knowledge bases', 'docuknow' ) );
		$terms   = get_terms(
			array(
				'taxonomy'   => 'docuknow_kb',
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
		$product = ! empty( $settings['product'] ) ? sanitize_title( (string) $settings['product'] ) : '';
		if ( '' !== $product ) {
			$args['product'] = $product;
		}
		$name = $this->component_name();
		$html = \DocuKnow\Modules\Docs\Product::scope(
			$product,
			static function () use ( $name, $args, $editing ): string {
				return Renderer::component( $name, $args, $editing );
			}
		);
		echo wp_kses( $html, Renderer::allowed_html() );
	}
}
