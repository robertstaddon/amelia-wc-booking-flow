<?php
/**
 * Divi 5 Integration: registers 3 native Divi 5 modules wrapping [awbf_start], [awbf_sessions], and [awbf_time].
 * Loads only when Divi 5 is active.
 *
 * @package Amelia_WC_Booking_Flow
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use ET\Builder\Framework\DependencyManagement\Interfaces\DependencyInterface;
use ET\Builder\Packages\ModuleLibrary\ModuleRegistration;
use ET\Builder\VisualBuilder\Assets\PackageBuildManager;

/**
 * Bootstrapper for AWBF Divi 5 modules.
 */
final class AWBF_Divi5 {

	/**
	 * Wire Divi 5 registration and Visual Builder assets.
	 */
	public static function register(): void {
		$dep_interface = get_template_directory() . '/includes/builder-5/server/Framework/DependencyManagement/Interfaces/DependencyInterface.php';
		if ( ! file_exists( $dep_interface ) ) {
			return;
		}
		require_once $dep_interface;

		add_action( 'divi_module_library_modules_dependency_tree', array( __CLASS__, 'register_dependencies' ) );
		add_action( 'divi_visual_builder_assets_before_enqueue_scripts', array( __CLASS__, 'enqueue_vb_assets' ) );
		add_action( 'et_fb_framework_loaded', array( __CLASS__, 'print_vb_inline_data' ) );
	}

	/**
	 * Add the 3 AWBF modules to Divi 5's dependency tree.
	 *
	 * @param object $dependency_tree Divi dependency tree.
	 */
	public static function register_dependencies( $dependency_tree ): void {
		$dependency_tree->add_dependency( new AWBF_Divi5_Start_Module() );
		$dependency_tree->add_dependency( new AWBF_Divi5_Sessions_Module() );
		$dependency_tree->add_dependency( new AWBF_Divi5_Time_Module() );
	}

	/**
	 * Enqueue the zero-build Visual Builder script inside the Divi 5 app window.
	 */
	public static function enqueue_vb_assets(): void {
		if ( ! function_exists( 'et_core_is_fb_enabled' ) || ! et_core_is_fb_enabled() ) {
			return;
		}
		if ( ! class_exists( PackageBuildManager::class ) ) {
			return;
		}

		PackageBuildManager::register_package_build(
			array(
				'name'    => 'awbf-divi5-visual-builder',
				'version' => AWBF_VERSION,
				'script'  => array(
					'src'                => AWBF_PLUGIN_URL . 'integrations/divi/visual-builder/awbf-divi5-vb.js',
					'deps'               => array(
						'react',
						'divi-module-library',
						'wp-hooks',
					),
					'enqueue_top_window' => false,
					'enqueue_app_window' => true,
				),
			)
		);
	}

	/**
	 * Provide live Amelia services & packages dropdown options to Divi 5 Visual Builder.
	 */
	public static function print_vb_inline_data(): void {
		if ( ! function_exists( 'et_core_is_fb_enabled' ) || ! et_core_is_fb_enabled() ) {
			return;
		}

		$services_opts = array(
			array(
				'value' => '0',
				'label' => __( 'None (General Start / Dynamic Popup)', 'amelia-wc-booking-flow' ),
			),
		);
		foreach ( AWBF_Amelia::get_services( false ) as $svc ) {
			$services_opts[] = array(
				'value' => (string) $svc['id'],
				'label' => $svc['name'] . ' (ID: ' . $svc['id'] . ')',
			);
		}

		$packages_opts = array(
			array(
				'value' => '0',
				'label' => __( 'None', 'amelia-wc-booking-flow' ),
			),
		);
		foreach ( AWBF_Amelia::get_packages( false ) as $pkg ) {
			$packages_opts[] = array(
				'value' => (string) $pkg['id'],
				'label' => $pkg['name'] . ' (ID: ' . $pkg['id'] . ')',
			);
		}

		$data = array(
			'services' => $services_opts,
			'packages' => $packages_opts,
		);
		?>
		<script type="text/javascript">
			window.awbfDivi5Data = <?php echo wp_json_encode( $data ); ?>;
		</script>
		<?php
	}

	/**
	 * Helper to read a desktop innerContent string value safely from Divi 5 module attrs.
	 *
	 * @param array<string,mixed> $attrs Module attributes.
	 * @param string              $key   Attribute key.
	 */
	public static function attr_val( array $attrs, string $key, string $default = '' ): string {
		$val = $attrs[ $key ]['innerContent']['desktop']['value'] ?? null;
		if ( null === $val || '' === $val ) {
			return $default;
		}
		return (string) $val;
	}
}

/**
 * Divi 5 Module 1: Booking Flow — Start / Login.
 */
final class AWBF_Divi5_Start_Module implements DependencyInterface {

	public function load(): void {
		add_action( 'init', array( __CLASS__, 'register_module' ) );
	}

	public static function register_module(): void {
		ModuleRegistration::register_module(
			AWBF_PLUGIN_DIR . 'integrations/divi/modules/start',
			array(
				'render_callback' => array( __CLASS__, 'render_callback' ),
			)
		);
	}

	/**
	 * @param array<string,mixed> $attrs Module attributes.
	 */
	public static function render_callback( $attrs ): string {
		$atts = array(
			'service_id'   => AWBF_Divi5::attr_val( (array) $attrs, 'service_id', '0' ),
			'package_id'   => AWBF_Divi5::attr_val( (array) $attrs, 'package_id', '0' ),
			'heading'      => AWBF_Divi5::attr_val( (array) $attrs, 'heading', '' ),
			'subheading'   => AWBF_Divi5::attr_val( (array) $attrs, 'subheading', '' ),
			'button_text'  => AWBF_Divi5::attr_val( (array) $attrs, 'button_text', '' ),
			'show_summary' => AWBF_Divi5::attr_val( (array) $attrs, 'show_summary', 'on' ),
			'in_popup'     => AWBF_Divi5::attr_val( (array) $attrs, 'in_popup', 'off' ),
		);
		return AWBF_Shortcodes::render_start( $atts );
	}
}

/**
 * Divi 5 Module 2: Booking Flow — Choose Session.
 */
final class AWBF_Divi5_Sessions_Module implements DependencyInterface {

	public function load(): void {
		add_action( 'init', array( __CLASS__, 'register_module' ) );
	}

	public static function register_module(): void {
		ModuleRegistration::register_module(
			AWBF_PLUGIN_DIR . 'integrations/divi/modules/sessions',
			array(
				'render_callback' => array( __CLASS__, 'render_callback' ),
			)
		);
	}

	/**
	 * @param array<string,mixed> $attrs Module attributes.
	 */
	public static function render_callback( $attrs ): string {
		$atts = array(
			'heading'         => AWBF_Divi5::attr_val( (array) $attrs, 'heading', __( 'Choose your session', 'amelia-wc-booking-flow' ) ),
			'intro_heading'   => AWBF_Divi5::attr_val( (array) $attrs, 'intro_heading', __( 'Your intro offers', 'amelia-wc-booking-flow' ) ),
			'intro_eyebrow'   => AWBF_Divi5::attr_val( (array) $attrs, 'intro_eyebrow', __( 'BECAUSE IT IS YOUR FIRST VISIT', 'amelia-wc-booking-flow' ) ),
			'catalog_heading' => AWBF_Divi5::attr_val( (array) $attrs, 'catalog_heading', __( 'Or choose any session', 'amelia-wc-booking-flow' ) ),
			'show_intros'     => AWBF_Divi5::attr_val( (array) $attrs, 'show_intros', 'default' ),
			'review_quote'    => AWBF_Divi5::attr_val( (array) $attrs, 'review_quote', '' ),
			'review_author'   => AWBF_Divi5::attr_val( (array) $attrs, 'review_author', '' ),
		);
		return AWBF_Shortcodes::render_sessions( $atts );
	}
}

/**
 * Divi 5 Module 3: Booking Flow — Pick a Time.
 */
final class AWBF_Divi5_Time_Module implements DependencyInterface {

	public function load(): void {
		add_action( 'init', array( __CLASS__, 'register_module' ) );
	}

	public static function register_module(): void {
		ModuleRegistration::register_module(
			AWBF_PLUGIN_DIR . 'integrations/divi/modules/time',
			array(
				'render_callback' => array( __CLASS__, 'render_callback' ),
			)
		);
	}

	/**
	 * @param array<string,mixed> $attrs Module attributes.
	 */
	public static function render_callback( $attrs ): string {
		$atts = array(
			'heading'       => AWBF_Divi5::attr_val( (array) $attrs, 'heading', __( 'Pick a time.', 'amelia-wc-booking-flow' ) ),
			'review_quote'  => AWBF_Divi5::attr_val( (array) $attrs, 'review_quote', '' ),
			'review_author' => AWBF_Divi5::attr_val( (array) $attrs, 'review_author', '' ),
		);
		return AWBF_Shortcodes::render_time( $atts );
	}
}
