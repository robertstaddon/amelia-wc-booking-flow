<?php
/**
 * Divi 5 Integration: registers 3 native Divi 5 modules wrapping [awbf_start], [awbf_sessions], and [awbf_time].
 * Uses Divi 5's native Module::render() wrapper so all Design & Advanced tab settings apply on the frontend.
 * Loads only when Divi 5 is active.
 *
 * @package Amelia_WC_Booking_Flow
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use ET\Builder\Framework\DependencyManagement\Interfaces\DependencyInterface;
use ET\Builder\FrontEnd\BlockParser\BlockParserStore;
use ET\Builder\FrontEnd\Module\Style;
use ET\Builder\Packages\Module\Layout\Components\ModuleElements\ModuleElements;
use ET\Builder\Packages\Module\Module;
use ET\Builder\Packages\Module\Options\Element\ElementClassnames;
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
		add_action( 'wp_head', array( __CLASS__, 'print_vb_inline_data' ), 1 );
		add_action( 'et_fb_framework_loaded', array( __CLASS__, 'print_vb_inline_data' ), 1 );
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
	 * Provide live Amelia services, packages, categories, and full module.json metadata to Divi 5 Visual Builder.
	 */
	public static function print_vb_inline_data(): void {
		static $printed = false;
		if ( $printed || ! function_exists( 'et_core_is_fb_enabled' ) || ! et_core_is_fb_enabled() ) {
			return;
		}
		$printed = true;

		$services_opts = array(
			'0' => array(
				'label' => __( 'None (General Start / Dynamic Popup)', 'amelia-wc-booking-flow' ),
			),
		);
		foreach ( AWBF_Amelia::get_services( false ) as $svc ) {
			$services_opts[ (string) $svc['id'] ] = array(
				'label' => $svc['name'] . ' (ID: ' . $svc['id'] . ')',
			);
		}

		$packages_opts = array(
			'0' => array(
				'label' => __( 'None', 'amelia-wc-booking-flow' ),
			),
		);
		foreach ( AWBF_Amelia::get_packages( false ) as $pkg ) {
			$packages_opts[ (string) $pkg['id'] ] = array(
				'label' => $pkg['name'] . ' (ID: ' . $pkg['id'] . ')',
			);
		}

		$intro_cat_id  = AWBF_Settings::intro_category_id();
		$category_opts = array();
		foreach ( AWBF_Amelia::get_categories( true ) as $cat ) {
			$cid = (int) $cat['id'];
			if ( $cid === $intro_cat_id ) {
				continue;
			}
			$category_opts[] = array(
				'value' => (string) $cid,
				'label' => $cat['name'] . ' (ID: ' . $cid . ')',
			);
		}

		$metadata = array();
		foreach ( array( 'start', 'sessions', 'time' ) as $slug ) {
			$json_path = AWBF_PLUGIN_DIR . 'integrations/divi/modules/' . $slug . '/module.json';
			if ( is_readable( $json_path ) ) {
				$decoded = json_decode( (string) file_get_contents( $json_path ), true );
				if ( is_array( $decoded ) ) {
					$metadata[ $slug ] = $decoded;
				}
			}
		}

		$data = array(
			'services'       => $services_opts,
			'packages'       => $packages_opts,
			'categories'     => $category_opts,
			'metadata'       => $metadata,
			'categoriesHelp' => __( 'Check any Amelia categories to hide from "Or choose any session" (the configured Intro Offers category is always excluded automatically).', 'amelia-wc-booking-flow' ),
		);
		?>
		<script type="text/javascript">
			window.awbfDivi5Data = <?php echo wp_json_encode( $data ); ?>;
		</script>
		<?php
	}

	/**
	 * Read a desktop innerContent string value safely from Divi 5 module attrs.
	 *
	 * @param array<string,mixed> $attrs       Module attributes.
	 * @param string              $key         Attribute key.
	 * @param string              $default     Fallback when unset (or empty when $allow_empty is false).
	 * @param bool                $allow_empty When true, an explicitly blank saved string returns '' instead of $default.
	 */
	public static function attr_val( array $attrs, string $key, string $default = '', bool $allow_empty = false ): string {
		$has = isset( $attrs[ $key ]['innerContent']['desktop'] )
			&& is_array( $attrs[ $key ]['innerContent']['desktop'] )
			&& array_key_exists( 'value', $attrs[ $key ]['innerContent']['desktop'] );

		if ( ! $has ) {
			return $default;
		}

		$val = $attrs[ $key ]['innerContent']['desktop']['value'];
		if ( null === $val ) {
			return $default;
		}

		if ( is_array( $val ) ) {
			$parts = array_values(
				array_filter(
					array_map(
						static function ( $item ): string {
							return trim( (string) $item );
						},
						$val
					),
					static function ( string $item ): bool {
						return '' !== $item;
					}
				)
			);
			$str = implode( ',', $parts );
			return ( '' === $str && ! $allow_empty ) ? $default : $str;
		}

		$str = (string) $val;
		if ( '' === $str && ! $allow_empty ) {
			return $default;
		}

		return $str;
	}

	/**
	 * Shared Divi 5 module classnames helper.
	 *
	 * @param array<string,mixed> $args Divi classnames args.
	 */
	public static function module_classnames( array $args ): void {
		$classnames_instance = $args['classnamesInstance'] ?? null;
		$attrs               = $args['attrs'] ?? array();
		if ( ! $classnames_instance || ! class_exists( ElementClassnames::class ) ) {
			return;
		}

		$classnames_instance->add(
			ElementClassnames::classnames(
				array(
					'attrs' => $attrs['module']['decoration'] ?? array(),
				)
			)
		);
	}

	/**
	 * Shared Divi 5 module styles helper (emits Design/Advanced tab styles onto frontend).
	 *
	 * @param array<string,mixed> $args Divi style args.
	 */
	public static function module_styles( array $args ): void {
		if ( ! class_exists( Style::class ) || empty( $args['elements'] ) ) {
			return;
		}

		$elements = $args['elements'];
		$settings = $args['settings'] ?? array();

		Style::add(
			array(
				'id'            => $args['id'],
				'name'          => $args['name'],
				'orderIndex'    => $args['orderIndex'],
				'storeInstance' => $args['storeInstance'],
				'styles'        => array(
					$elements->style(
						array(
							'attrName'   => 'module',
							'styleProps' => array(
								'disabledOn' => array(
									'disabledModuleVisibility' => $settings['disabledModuleVisibility'] ?? null,
								),
							),
						)
					),
					$elements->style( array( 'attrName' => 'headingStyle' ) ),
					$elements->style( array( 'attrName' => 'subheadingStyle' ) ),
					$elements->style( array( 'attrName' => 'eyebrowStyle' ) ),
					$elements->style( array( 'attrName' => 'bodyStyle' ) ),
					$elements->style( array( 'attrName' => 'buttonStyle' ) ),
				),
			)
		);
	}

	/**
	 * Shared Divi 5 module script data helper.
	 *
	 * @param array<string,mixed> $args Divi script data args.
	 */
	public static function module_script_data( array $args ): void {
		if ( empty( $args['elements'] ) ) {
			return;
		}
		$args['elements']->script_data(
			array(
				'attrName' => 'module',
			)
		);
	}

	/**
	 * Wrap module HTML inside Divi 5's native Module::render() container so Design & Advanced settings work.
	 *
	 * @param array<string,mixed> $attrs    Module attributes.
	 * @param \WP_Block|null      $block    Block instance.
	 * @param ModuleElements|null $elements ModuleElements instance.
	 * @param string              $html     Rendered shortcode HTML.
	 */
	public static function render_module_wrapper( array $attrs, $block, $elements, string $html ): string {
		if ( ! class_exists( Module::class ) || ! $block instanceof \WP_Block || ! $elements instanceof ModuleElements ) {
			return $html;
		}

		$parent = class_exists( BlockParserStore::class )
			? BlockParserStore::get_parent( $block->parsed_block['id'], $block->parsed_block['storeInstance'] )
			: null;

		return (string) Module::render(
			array(
				'orderIndex'          => $block->parsed_block['orderIndex'],
				'storeInstance'       => $block->parsed_block['storeInstance'],
				'attrs'               => $attrs,
				'elements'            => $elements,
				'id'                  => $block->parsed_block['id'],
				'name'                => $block->block_type->name,
				'classnamesFunction'  => array( __CLASS__, 'module_classnames' ),
				'moduleCategory'      => $block->block_type->category,
				'stylesComponent'     => array( __CLASS__, 'module_styles' ),
				'scriptDataComponent' => array( __CLASS__, 'module_script_data' ),
				'parentAttrs'         => $parent->attrs ?? array(),
				'parentId'            => $parent->id ?? '',
				'parentName'          => $parent->blockName ?? '',
				'children'            => $elements->style_components(
					array(
						'attrName' => 'module',
					)
				) . $html,
			)
		);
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
	 * @param array<string,mixed> $attrs    Module attributes.
	 * @param string              $content  Inner block content.
	 * @param \WP_Block|null      $block    Parsed block.
	 * @param ModuleElements|null $elements Module elements helper.
	 */
	public static function render_callback( array $attrs, string $content = '', $block = null, $elements = null ): string {
		unset( $content );
		$atts = array(
			'service_id'    => AWBF_Divi5::attr_val( $attrs, 'service_id', '0' ),
			'package_id'    => AWBF_Divi5::attr_val( $attrs, 'package_id', '0' ),
			'heading'       => AWBF_Divi5::attr_val( $attrs, 'heading', '' ),
			'subheading'    => AWBF_Divi5::attr_val( $attrs, 'subheading', '' ),
			'button_text'   => AWBF_Divi5::attr_val( $attrs, 'button_text', '' ),
			'show_summary'  => AWBF_Divi5::attr_val( $attrs, 'show_summary', 'on' ),
			'in_popup'      => AWBF_Divi5::attr_val( $attrs, 'in_popup', 'off' ),
			'intro_eyebrow' => AWBF_Divi5::attr_val( $attrs, 'intro_eyebrow', __( 'First Visit?', 'amelia-wc-booking-flow' ), true ),
			'intro_heading' => AWBF_Divi5::attr_val( $attrs, 'intro_heading', __( 'Your intro offers are waiting on the next step.', 'amelia-wc-booking-flow' ) ),
		);
		return AWBF_Divi5::render_module_wrapper( $attrs, $block, $elements, AWBF_Shortcodes::render_start( $atts ) );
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
	 * @param array<string,mixed> $attrs    Module attributes.
	 * @param string              $content  Inner block content.
	 * @param \WP_Block|null      $block    Parsed block.
	 * @param ModuleElements|null $elements Module elements helper.
	 */
	public static function render_callback( array $attrs, string $content = '', $block = null, $elements = null ): string {
		unset( $content );
		$atts = array(
			'heading'            => AWBF_Divi5::attr_val( $attrs, 'heading', __( 'Choose your session', 'amelia-wc-booking-flow' ) ),
			'intro_heading'      => AWBF_Divi5::attr_val( $attrs, 'intro_heading', __( 'Your intro offers', 'amelia-wc-booking-flow' ) ),
			'intro_eyebrow'      => AWBF_Divi5::attr_val( $attrs, 'intro_eyebrow', __( 'BECAUSE IT IS YOUR FIRST VISIT', 'amelia-wc-booking-flow' ) ),
			'catalog_heading'    => AWBF_Divi5::attr_val( $attrs, 'catalog_heading', __( 'Or choose any session', 'amelia-wc-booking-flow' ) ),
			'show_intros'        => AWBF_Divi5::attr_val( $attrs, 'show_intros', 'default' ),
			'exclude_categories' => AWBF_Divi5::attr_val( $attrs, 'exclude_categories', '' ),
			'review_quote'       => AWBF_Divi5::attr_val( $attrs, 'review_quote', '' ),
			'review_author'      => AWBF_Divi5::attr_val( $attrs, 'review_author', '' ),
		);
		return AWBF_Divi5::render_module_wrapper( $attrs, $block, $elements, AWBF_Shortcodes::render_sessions( $atts ) );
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
	 * @param array<string,mixed> $attrs    Module attributes.
	 * @param string              $content  Inner block content.
	 * @param \WP_Block|null      $block    Parsed block.
	 * @param ModuleElements|null $elements Module elements helper.
	 */
	public static function render_callback( array $attrs, string $content = '', $block = null, $elements = null ): string {
		unset( $content );
		$atts = array(
			'heading'       => AWBF_Divi5::attr_val( $attrs, 'heading', __( 'Pick a time.', 'amelia-wc-booking-flow' ) ),
			'review_quote'  => AWBF_Divi5::attr_val( $attrs, 'review_quote', '' ),
			'review_author' => AWBF_Divi5::attr_val( $attrs, 'review_author', '' ),
		);
		return AWBF_Divi5::render_module_wrapper( $attrs, $block, $elements, AWBF_Shortcodes::render_time( $atts ) );
	}
}
