<?php
/**
 * Plugin Name:       Product check | اصالت کالا
 * Plugin URI:        https://saeedgholami.ir/product/wordpress/plugin/Product-check
 * Description:       استعلام اصالت کالا با وارد کردن شماره موبایل و سریال
 * Version:           1.1.1
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            SaeedGholami.ir
 * Author URI:        https://saeedgholami.ir
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       esalat-kala
 * Domain Path:       /languages
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// The renamed package shares its schema and shortcode with the legacy plugin.
function product_check_legacy_is_active(): bool {
	$file = 'esalat-kala/esalat-kala.php';
	return in_array( $file, (array) get_option( 'active_plugins', [] ), true )
		|| ( is_multisite() && array_key_exists( $file, (array) get_site_option( 'active_sitewide_plugins', [] ) ) );
}

register_activation_hook( __FILE__, static function () {
	if ( product_check_legacy_is_active() ) {
		wp_die( esc_html__( 'ابتدا نسخهٔ قدیمی اصالت کالا را غیرفعال کنید؛ آن را حذف نکنید.', 'esalat-kala' ), '', [ 'back_link' => true ] );
	}
} );

if ( product_check_legacy_is_active() || defined( 'AK_PLUGIN_FILE' ) ) {
	return;
}

// Define plugin constants
define( 'AK_PLUGIN_FILE', __FILE__ );
define( 'AK_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'AK_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'AK_INCLUDES_DIR', AK_PLUGIN_DIR . 'includes/' );
define( 'AK_ASSETS_URL', AK_PLUGIN_URL . 'assets/' );
define( 'AK_VERSION', '1.1.1' );
define( 'AK_PRODUCT_URL', 'https://saeedgholami.ir/product/wordpress/plugin/Product-check' );

// Load all required classes
require_once AK_INCLUDES_DIR . 'class-security.php';
require_once AK_INCLUDES_DIR . 'class-installer.php';
require_once AK_INCLUDES_DIR . 'class-db.php';
require_once AK_INCLUDES_DIR . 'class-importer.php';
require_once AK_INCLUDES_DIR . 'class-frontend.php';
require_once AK_INCLUDES_DIR . 'class-admin.php';



/**
 * Initialize plugin
 */
class Product_Check_Plugin {
	private static $instance = null;

	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	public function __construct() {
		// Activation and deactivation hooks
		register_activation_hook( AK_PLUGIN_FILE, [ $this, 'activate' ] );
		register_deactivation_hook( AK_PLUGIN_FILE, [ $this, 'deactivate' ] );

		// Load translation
		add_action( 'plugins_loaded', [ $this, 'load_textdomain' ] );

		// Initialize components
		add_action( 'plugins_loaded', [ $this, 'init_components' ] );

		$plugin_basename = plugin_basename( AK_PLUGIN_FILE );
		add_filter( 'plugin_action_links_' . $plugin_basename, [ $this, 'plugin_action_links' ] );
		add_filter( 'network_admin_plugin_action_links_' . $plugin_basename, [ $this, 'plugin_action_links' ] );
		add_filter( 'plugin_row_meta', [ $this, 'plugin_row_meta' ], 10, 2 );

		// Elementor integration
		add_action( 'elementor/widgets/register', [ $this, 'register_elementor_widget' ] );
	}

	public function plugin_action_links( $links ) {
		if ( current_user_can( 'manage_options' ) ) {
			$links = [ 'ak-settings' => '<a href="' . esc_url( admin_url( 'admin.php?page=esalat-kala&tab=settings' ) ) . '">' . esc_html__( 'تنظیمات', 'esalat-kala' ) . '</a>' ] + $links;
		}
		return $links;
	}

	public function plugin_row_meta( $links, $file ) {
		if ( plugin_basename( AK_PLUGIN_FILE ) !== $file ) { return $links; }
		$links = array_filter( $links, static function ( $link ) {
			return false === strpos( $link, AK_PRODUCT_URL );
		} );
		if ( current_user_can( 'manage_options' ) ) {
			$links[] = '<a href="' . esc_url( admin_url( 'admin.php?page=esalat-kala&tab=details' ) ) . '">' . esc_html__( 'مشاهدهٔ جزئیات', 'esalat-kala' ) . '</a>';
		}
		$links[] = '<a href="' . esc_url( AK_PRODUCT_URL ) . '">' . esc_html__( 'دیدن خانهٔ افزونه', 'esalat-kala' ) . '</a>';
		return $links;
	}

	public function activate() {
		// Create uploads directory
		$this->create_uploads_directory();

		// Initialize database
		AK_Installer::install();
	}

	public function deactivate() {
		// Do not flush the site's shared object cache.
	}

	public function load_textdomain() {
		load_plugin_textdomain( 'esalat-kala', false, dirname( plugin_basename( AK_PLUGIN_FILE ) ) . '/languages' );
	}

	public function init_components() {
		// Initialize frontend
		AK_Frontend::get_instance();

		// Initialize admin
		if ( is_admin() ) {
			AK_Admin::get_instance();
		}

	}

	public function register_elementor_widget( $widgets_manager ) {
		if ( ! class_exists( '\Elementor\Widget_Base' ) ) { return; }
		require_once AK_INCLUDES_DIR . 'class-elementor-widget.php';
		$widgets_manager->register( new Elementor_AK_Widget() );
	}

	private function create_uploads_directory() {
		$upload_dir = wp_upload_dir();
		$ak_dir = $upload_dir['basedir'] . '/esalat-kala';

		if ( ! file_exists( $ak_dir ) ) {
			wp_mkdir_p( $ak_dir );
		}
	}
}

// Initialize the plugin
Product_Check_Plugin::get_instance();
