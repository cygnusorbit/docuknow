<?php
/**
 * "What's new" widget: the newest release or releases, for any widget area (classic widgets or the Legacy Widget block).
 *
 * @package DocuKnow
 */

namespace DocuKnow\Modules\Changelog;

use DocuKnow\Core\Layout\Renderer;

defined( 'ABSPATH' ) || exit;

final class Widget extends \WP_Widget {

	/**
	 * Set up the widget.
	 */
	public function __construct() {
		parent::__construct(
			'docuknow_whats_new',
			__( 'DocuKnow: What\'s new', 'docuknow' ),
			array(
				'classname'                   => 'docuknow-whats-new',
				'description'                 => __( 'Shows your newest releases from the DocuKnow changelog.', 'docuknow' ),
				'customize_selective_refresh' => true,
			)
		);
	}

	/**
	 * Front-end output.
	 *
	 * @param array $args     Widget area arguments.
	 * @param array $instance Saved settings.
	 */
	public function widget( $args, $instance ) {
		$instance = is_array( $instance ) ? $instance : array();
		$title    = isset( $instance['title'] ) ? (string) $instance['title'] : '';
		$count    = self::clean_count( $instance['count'] ?? 1 );

		// The area's own wrapper strings come from the theme, as for every widget.
		echo wp_kses_post( $args['before_widget'] ?? '' );
		if ( '' !== $title ) {
			/** This filter is documented in wp-includes/widgets/class-wp-widget-pages.php */
			$title = (string) apply_filters( 'widget_title', $title, $instance, $this->id_base );
			echo wp_kses_post( ( $args['before_title'] ?? '' ) . esc_html( $title ) . ( $args['after_title'] ?? '' ) );
		}
		echo wp_kses( Renderer::module( 'changelog', array( 'limit' => $count, 'widget' => true ) ), Renderer::allowed_html() );
		echo wp_kses_post( $args['after_widget'] ?? '' );
	}

	/**
	 * Settings form.
	 *
	 * @param array $instance Saved settings.
	 */
	public function form( $instance ) {
		$instance = is_array( $instance ) ? $instance : array();
		$title    = isset( $instance['title'] ) ? (string) $instance['title'] : __( 'What\'s new', 'docuknow' );
		$count    = self::clean_count( $instance['count'] ?? 1 );
		?>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>"><?php echo esc_html__( 'Title:', 'docuknow' ); ?></label>
			<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>" type="text" value="<?php echo esc_attr( $title ); ?>" />
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'count' ) ); ?>"><?php echo esc_html__( 'Releases to show (1 to 5):', 'docuknow' ); ?></label>
			<input class="tiny-text" id="<?php echo esc_attr( $this->get_field_id( 'count' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'count' ) ); ?>" type="number" min="1" max="5" step="1" value="<?php echo esc_attr( (string) $count ); ?>" />
		</p>
		<?php
	}

	/**
	 * Save settings.
	 *
	 * @param array $new_instance New values.
	 * @param array $old_instance Previous values.
	 */
	public function update( $new_instance, $old_instance ) {
		unset( $old_instance );
		$new_instance = is_array( $new_instance ) ? $new_instance : array();
		return array(
			'title' => isset( $new_instance['title'] ) ? sanitize_text_field( (string) $new_instance['title'] ) : '',
			'count' => self::clean_count( $new_instance['count'] ?? 1 ),
		);
	}

	/**
	 * Keep the count between 1 and 5.
	 *
	 * @param mixed $value Raw value.
	 */
	public static function clean_count( $value ): int {
		return max( 1, min( 5, (int) $value ) );
	}
}
