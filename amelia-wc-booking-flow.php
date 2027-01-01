<?php
/**
 * Plugin Name:       Amelia WooCommerce Booking Flow
 * Plugin URI:        https://github.com/robertstaddon/amelia-wc-booking-flow
 * Description:       Modular custom booking flow for Amelia Booking and WooCommerce Checkout with passwordless email OTP login, intro offers, session packs, multi-slot package scheduling, native Block Checkout enhancements, and optional Divi 5 modules.
 * Version:           1.0.19
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Abundant Designs
 * Author URI:        https://www.abundantdesigns.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       amelia-wc-booking-flow
 * Update URI:        https://manage.abundantdesigns.com/wp-json/update-server/amelia-wc-booking-flow/
 * GitHub Plugin URI: https://github.com/robertstaddon/amelia-wc-booking-flow
 * Primary Branch:    main
 *
 * @package Amelia_WC_Booking_Flow
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'AWBF_VERSION', '1.0.19' );
define( 'AWBF_PLUGIN_FILE', __FILE__ );
define( 'AWBF_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'AWBF_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

require_once AWBF_PLUGIN_DIR . 'includes/class-awbf-settings.php';
require_once AWBF_PLUGIN_DIR . 'includes/class-awbf-amelia.php';
require_once AWBF_PLUGIN_DIR . 'includes/class-awbf-offers.php';
require_once AWBF_PLUGIN_DIR . 'includes/class-awbf-auth.php';
require_once AWBF_PLUGIN_DIR . 'includes/class-awbf-checkout.php';
require_once AWBF_PLUGIN_DIR . 'includes/class-awbf-ajax.php';
require_once AWBF_PLUGIN_DIR . 'includes/class-awbf-shortcodes.php';
require_once AWBF_PLUGIN_DIR . 'includes/class-awbf-admin.php';

/**
 * Main plugin bootstrap.
 */
final class AWBF_Plugin {

	/** @var self|null */
	private static ?self $instance = null;

	/** @var bool */
	private bool $booted = false;

	private function __construct() {}

	/**
	 * Singleton accessor.
	 */
	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Boot the plugin once.
	 */
	public function boot(): void {
		if ( $this->booted ) {
			return;
		}
		$this->booted = true;

		add_action( 'plugins_loaded', array( $this, 'on_plugins_loaded' ), 20 );
		add_action( 'after_setup_theme', array( $this, 'maybe_load_divi5' ), 25 );
		add_action( 'admin_notices', array( $this, 'maybe_dependency_notice' ) );
	}

	/**
	 * Register core modules once WooCommerce and Amelia are present.
	 */
	public function on_plugins_loaded(): void {
		if ( ! self::dependencies_met() ) {
			return;
		}

		AWBF_Offers::register();
		AWBF_Checkout::register();
		AWBF_Ajax::register();
		AWBF_Shortcodes::register();

		if ( is_admin() ) {
			AWBF_Admin::register();
		}
	}

	/**
	 * Conditionally load Divi 5 modules only when Divi 5 is active.
	 */
	public function maybe_load_divi5(): void {
		if ( ! self::dependencies_met() ) {
			return;
		}

		if ( ! function_exists( 'et_builder_d5_enabled' ) || ! et_builder_d5_enabled() ) {
			return;
		}

		$divi_file = AWBF_PLUGIN_DIR . 'integrations/divi/class-awbf-divi5.php';
		if ( is_readable( $divi_file ) ) {
			require_once $divi_file;
			AWBF_Divi5::register();
		}
	}

	/**
	 * Whether both WooCommerce and Amelia Booking are active.
	 */
	public static function dependencies_met(): bool {
		return self::woocommerce_active() && self::amelia_active();
	}

	/**
	 * Whether WooCommerce is active.
	 */
	public static function woocommerce_active(): bool {
		return class_exists( 'WooCommerce', false )
			|| self::is_plugin_active( 'woocommerce/woocommerce.php' );
	}

	/**
	 * Whether Amelia Booking is active.
	 */
	public static function amelia_active(): bool {
		return defined( 'AMELIA_VERSION' )
			|| class_exists( 'AmeliaBooking\\Plugin', false )
			|| self::is_plugin_active( 'ameliabooking/ameliabooking.php' );
	}

	/**
	 * Check plugin active status safely.
	 *
	 * @param string $plugin Plugin basename.
	 */
	private static function is_plugin_active( string $plugin ): bool {
		if ( ! function_exists( 'is_plugin_active' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		return is_plugin_active( $plugin );
	}

	/**
	 * Show an admin notice if WooCommerce or Amelia is missing.
	 */
	public function maybe_dependency_notice(): void {
		if ( ! current_user_can( 'activate_plugins' ) || self::dependencies_met() ) {
			return;
		}

		printf(
			'<div class="notice notice-error"><p>%s</p></div>',
			esc_html__(
				'Amelia WooCommerce Booking Flow requires both WooCommerce and Amelia Booking to be active.',
				'amelia-wc-booking-flow'
			)
		);
	}
}

/**
 * Helper accessor.
 */
function awbf(): AWBF_Plugin {
	return AWBF_Plugin::instance();
}

awbf()->boot();
