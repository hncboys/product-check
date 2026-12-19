<?php
/**
 * Elementor Widget for Esalat Kala
 * @author SG
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AK_Elementor_Widget {
	/**
	 * Register widget
	 */
	public static function register_widget() {
		if ( ! did_action( 'elementor/loaded' ) ) {
			return;
		}

		add_action( 'elementor/widgets/register', [ __CLASS__, 'register' ] );
	}

	/**
	 * Register the widget
	 */
	public static function register( $widgets_manager ) {
		// Widget class is defined in this file (Elementor_AK_Widget).
		// Register only if the widget class exists to avoid errors when files are missing.
		if ( class_exists( 'Elementor_AK_Widget' ) ) {
			$widgets_manager->register( new Elementor_AK_Widget() );
		}
	}
}

/**
 * Elementor Widget Class
 */
if ( class_exists( '\Elementor\Widget_Base' ) ) {
	class Elementor_AK_Widget extends \Elementor\Widget_Base {
		public function get_name() {
			return 'esalat_kala_widget';
		}

		public function get_title() {
			return __( 'استعلام اصالت کالا', 'esalat-kala' );
		}

		public function get_icon() {
			return 'eicon-form-horizontal';
		}

		public function get_categories() {
			return [ 'general' ];
		}

		protected function register_controls() {
			$this->start_controls_section(
				'content_section',
				[
					'label' => __( 'محتوا', 'esalat-kala' ),
					'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
				]
			);

			$this->add_control(
				'title',
				[
					'label'       => __( 'عنوان', 'esalat-kala' ),
					'type'        => \Elementor\Controls_Manager::TEXT,
					'placeholder' => __( 'عنوان فرم را وارد کنید', 'esalat-kala' ),
					'default'     => __( 'استعلام اصالت کالا', 'esalat-kala' ),
				]
			);

			$this->end_controls_section();

			// Style section
			$this->start_controls_section(
				'style_section',
				[
					'label' => __( 'استایل', 'esalat-kala' ),
					'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
				]
			);

			$this->add_control(
				'title_color',
				[
					'label'     => __( 'رنگ عنوان', 'esalat-kala' ),
					'type'      => \Elementor\Controls_Manager::COLOR,
					'selectors' => [
						'{{WRAPPER}} .elementor-ak-title' => 'color: {{VALUE}};',
					],
				]
			);

			$this->add_control(
				'button_color',
				[
					'label'     => __( 'رنگ دکمه', 'esalat-kala' ),
					'type'      => \Elementor\Controls_Manager::COLOR,
					'selectors' => [
						'{{WRAPPER}} .ak-submit-btn' => 'background-color: {{VALUE}};',
					],
				]
			);

			$this->end_controls_section();
		}

		protected function render() {
			$settings = $this->get_settings_for_display();

			echo '<div class="elementor-ak-wrapper">';

			if ( ! empty( $settings['title'] ) ) {
				echo '<h3 class="elementor-ak-title">' . esc_html( $settings['title'] ) . '</h3>';
			}

			echo do_shortcode( '[esalat_kala]' );

			echo '</div>';
		}

		protected function content_template() {
			?>
			<div class="elementor-ak-wrapper">
				<# if ( settings.title ) { #>
					<h3 class="elementor-ak-title">{{ settings.title }}</h3>
				<# } #>
				<!-- Shortcode content will be rendered on frontend -->
				[esalat_kala]
			</div>
			<?php
		}
	}
}

