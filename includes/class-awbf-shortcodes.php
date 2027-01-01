<?php
/**
 * Shortcodes: [awbf_start], [awbf_sessions], [awbf_time], and lightweight [awbf_offer_summary].
 *
 * @package Amelia_WC_Booking_Flow
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class AWBF_Shortcodes {

	/**
	 * Register shortcodes and frontend assets.
	 */
	public static function register(): void {
		add_shortcode( 'awbf_start', array( __CLASS__, 'render_start' ) );
		add_shortcode( 'awbf_sessions', array( __CLASS__, 'render_sessions' ) );
		add_shortcode( 'awbf_time', array( __CLASS__, 'render_time' ) );
		add_shortcode( 'awbf_offer_summary', array( __CLASS__, 'render_offer_summary' ) );
		add_shortcode( 'awbf_steps', array( __CLASS__, 'render_steps' ) );

		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ), 10 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_global_offer_triggers' ), 20 );
	}

	/**
	 * Register stylesheets and scripts (enqueued only where needed).
	 */
	public static function register_assets(): void {
		wp_register_style(
			'awbf-booking-flow',
			AWBF_PLUGIN_URL . 'assets/css/booking-flow.css',
			array(),
			AWBF_VERSION
		);

		wp_register_script(
			'awbf-offer-triggers',
			AWBF_PLUGIN_URL . 'assets/js/offer-triggers.js',
			array(),
			AWBF_VERSION,
			true
		);

		wp_register_script(
			'awbf-start',
			AWBF_PLUGIN_URL . 'assets/js/start.js',
			array(),
			AWBF_VERSION,
			true
		);

		wp_register_script(
			'awbf-sessions',
			AWBF_PLUGIN_URL . 'assets/js/sessions.js',
			array(),
			AWBF_VERSION,
			true
		);

		wp_register_script(
			'awbf-time',
			AWBF_PLUGIN_URL . 'assets/js/time.js',
			array(),
			AWBF_VERSION,
			true
		);

		$shared_config = array(
			'ajaxUrl'         => admin_url( 'admin-ajax.php' ),
			'ameliaApiUrl'    => admin_url( 'admin-ajax.php?action=wpamelia_api' ),
			'startPageUrl'    => AWBF_Settings::start_page_url(),
			'sessionsPageUrl' => AWBF_Settings::sessions_page_url(),
			'timePageUrl'     => AWBF_Settings::time_page_url(),
			'checkoutUrl'     => function_exists( 'wc_get_checkout_url' ) ? wc_get_checkout_url() : '',
			'allowGuest'      => AWBF_Settings::allow_guest_booking(),
			'currencySymbol'  => function_exists( 'get_woocommerce_currency_symbol' ) ? html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ) : '$',
		);

		wp_localize_script( 'awbf-offer-triggers', 'awbfConfig', $shared_config );
		wp_localize_script( 'awbf-start', 'awbfConfig', $shared_config );
		wp_localize_script( 'awbf-sessions', 'awbfConfig', $shared_config );
		wp_localize_script( 'awbf-time', 'awbfConfig', $shared_config );
	}

	/**
	 * Enqueue the tiny trigger listener on frontend pages so `#awbf-offer-{id}` / `data-awbf-service`
	 * buttons work cleanly with native Divi 5 popups and logged-in customer bypass.
	 */
	public static function enqueue_global_offer_triggers(): void {
		if ( is_admin() ) {
			return;
		}
		if ( '' === AWBF_Settings::time_page_url() && '' === AWBF_Settings::start_page_url() ) {
			return;
		}
		wp_enqueue_script( 'awbf-offer-triggers' );
	}

	/**
	 * Render [awbf_start] — Step 1 Start / Login form (standalone page OR inside Divi 5 popup).
	 *
	 * Attributes:
	 * - service_id: optional pre-selected Amelia service ID
	 * - package_id: optional pre-selected Amelia package ID
	 * - heading: optional heading text
	 * - subheading: optional intro copy
	 * - button_text: e.g. "Continue" or "Pick my time"
	 * - show_summary: "on" / "off" (shows photo/title/price header when service/package is set)
	 * - in_popup: "on" / "off" (prevents auto-redirect on initial page load when embedded inside a hidden popup)
	 *
	 * @param array<string,mixed>|string $atts Shortcode attributes.
	 */
	public static function render_start( $atts = array() ): string {
		$atts = shortcode_atts(
			array(
				'service_id'    => 0,
				'package_id'    => 0,
				'heading'       => '',
				'subheading'    => '',
				'button_text'   => '',
				'show_summary'  => 'on',
				'in_popup'      => 'off',
				'intro_eyebrow' => __( 'First Visit?', 'amelia-wc-booking-flow' ),
				'intro_heading' => __( 'Your intro offers are waiting on the next step.', 'amelia-wc-booking-flow' ),
			),
			is_array( $atts ) ? $atts : array(),
			'awbf_start'
		);

		$service_id = absint( $atts['service_id'] );
		$package_id = absint( $atts['package_id'] );

		// Allow URL query parameters to pre-select when shortcode doesn't specify one.
		if ( 0 === $service_id && 0 === $package_id && 'on' !== $atts['in_popup'] ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$service_id = isset( $_GET['awbf_service'] ) ? absint( $_GET['awbf_service'] ) : 0;
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$package_id = isset( $_GET['awbf_package'] ) ? absint( $_GET['awbf_package'] ) : 0;
		}

		$is_preselected = ( $service_id > 0 || $package_id > 0 );
		$heading        = '' !== trim( (string) $atts['heading'] )
			? (string) $atts['heading']
			: ( $is_preselected ? __( "Let's save your spot.", 'amelia-wc-booking-flow' ) : __( "Let's get you booked.", 'amelia-wc-booking-flow' ) );
		$subheading     = '' !== trim( (string) $atts['subheading'] )
			? (string) $atts['subheading']
			: ( $is_preselected
				? __( 'Tell us who you are and we will take you straight to the calendar.', 'amelia-wc-booking-flow' )
				: __( 'Start with your name and email. We use them to hold your spot and send your confirmation.', 'amelia-wc-booking-flow' ) );
		$button_text    = '' !== trim( (string) $atts['button_text'] )
			? (string) $atts['button_text']
			: ( $is_preselected ? __( 'Pick my time', 'amelia-wc-booking-flow' ) : __( 'Continue', 'amelia-wc-booking-flow' ) );

		wp_enqueue_style( 'awbf-booking-flow' );
		wp_enqueue_script( 'awbf-start' );

		$show_summary = in_array( strtolower( (string) $atts['show_summary'] ), array( 'on', '1', 'true', 'yes' ), true );
		$in_popup     = in_array( strtolower( (string) $atts['in_popup'] ), array( 'on', '1', 'true', 'yes' ), true );

		$start_intros      = array();
		$intro_visibility  = AWBF_Settings::intro_visibility();
		$intro_category_id = AWBF_Settings::intro_category_id();
		if ( ! $in_popup && ! $is_preselected && $intro_category_id > 0 && 'off' !== $intro_visibility ) {
			$show_intro_card = true;
			if ( 'first_time' === $intro_visibility && is_user_logged_in() ) {
				$current_user = wp_get_current_user();
				if ( $current_user instanceof \WP_User && ! AWBF_Auth::is_privileged_user( $current_user ) ) {
					$show_intro_card = AWBF_Offers::is_current_user_eligible();
				}
			}

			if ( $show_intro_card ) {
				foreach ( AWBF_Amelia::get_services( false ) as $svc ) {
					if ( (int) $svc['categoryId'] === $intro_category_id ) {
						$start_intros[] = $svc;
						if ( count( $start_intros ) >= 6 ) {
							break;
						}
					}
				}
			}
		}

		$has_start_intros = array() !== $start_intros;
		$currency_symbol  = function_exists( 'get_woocommerce_currency_symbol' )
			? html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' )
			: '$';

		$uid = wp_unique_id( 'awbf-' );

		ob_start();
		?>
		<div class="awbf-app awbf-start<?php echo $has_start_intros ? ' awbf-start--with-intros' : ''; ?>"
			data-awbf-start="1"
			data-service-id="<?php echo esc_attr( (string) $service_id ); ?>"
			data-package-id="<?php echo esc_attr( (string) $package_id ); ?>"
			data-show-summary="<?php echo $show_summary ? '1' : '0'; ?>"
			data-in-popup="<?php echo $in_popup ? '1' : '0'; ?>"
			data-default-heading="<?php echo esc_attr( $heading ); ?>"
			data-default-subheading="<?php echo esc_attr( $subheading ); ?>"
			data-default-button="<?php echo esc_attr( $button_text ); ?>">

			<div class="awbf-start__main">
			<div class="awbf-start__summary" data-awbf-offer-summary <?php echo ( $show_summary && $is_preselected ) ? '' : 'hidden'; ?>></div>

			<div class="awbf-notice awbf-notice--staff" data-awbf-staff-banner hidden></div>

			<div class="awbf-start__screen" data-awbf-screen="identify">
				<h2 class="awbf-heading" data-awbf-start-heading><?php echo esc_html( $heading ); ?></h2>
				<p class="awbf-subheading" data-awbf-start-subheading><?php echo esc_html( $subheading ); ?></p>

				<form class="awbf-form" data-awbf-identify-form novalidate>
					<div class="awbf-field">
						<label class="awbf-label" for="<?php echo esc_attr( $uid . '-first-name' ); ?>"><?php esc_html_e( 'First name', 'amelia-wc-booking-flow' ); ?></label>
						<input id="<?php echo esc_attr( $uid . '-first-name' ); ?>" class="awbf-input" type="text" name="first_name" autocomplete="given-name" placeholder="<?php esc_attr_e( 'First name', 'amelia-wc-booking-flow' ); ?>" required />
					</div>
					<div class="awbf-field">
						<label class="awbf-label" for="<?php echo esc_attr( $uid . '-email' ); ?>"><?php esc_html_e( 'Email', 'amelia-wc-booking-flow' ); ?></label>
						<input id="<?php echo esc_attr( $uid . '-email' ); ?>" class="awbf-input" type="email" name="email" autocomplete="email" placeholder="<?php esc_attr_e( 'you@email.com', 'amelia-wc-booking-flow' ); ?>" required />
					</div>

					<div class="awbf-error" data-awbf-error hidden role="alert"></div>

					<button type="submit" class="awbf-btn awbf-btn--primary awbf-btn--full" data-awbf-submit-btn>
						<span data-awbf-submit-label><?php echo esc_html( $button_text ); ?></span>
						<span class="awbf-btn__arrow" aria-hidden="true">&rarr;</span>
					</button>

					<p class="awbf-footnote">
						<?php esc_html_e( 'Been here before? Use the email you booked with and we will send a 6-digit code to pull up your details.', 'amelia-wc-booking-flow' ); ?>
					</p>
				</form>
			</div>

			<div class="awbf-start__screen" data-awbf-screen="otp" hidden>
				<h2 class="awbf-heading"><?php esc_html_e( 'Welcome back.', 'amelia-wc-booking-flow' ); ?></h2>
				<p class="awbf-subheading" data-awbf-otp-subtitle></p>

				<form class="awbf-form" data-awbf-otp-form novalidate>
					<div class="awbf-otp-boxes" role="group" data-awbf-otp-boxes aria-label="<?php esc_attr_e( '6-digit verification code', 'amelia-wc-booking-flow' ); ?>">
						<?php for ( $i = 0; $i < 6; $i++ ) : ?>
							<input type="text" inputmode="numeric" pattern="[0-9]*" maxlength="1" class="awbf-otp-box" data-awbf-otp-digit="<?php echo esc_attr( (string) $i ); ?>" autocomplete="<?php echo 0 === $i ? 'one-time-code' : 'off'; ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Digit %d', 'amelia-wc-booking-flow' ), $i + 1 ) ); ?>" />
						<?php endfor; ?>
					</div>

					<div class="awbf-error" data-awbf-otp-error hidden role="alert"></div>

					<button type="submit" class="awbf-btn awbf-btn--primary awbf-btn--full" data-awbf-otp-submit>
						<?php esc_html_e( 'Verify and continue', 'amelia-wc-booking-flow' ); ?> <span class="awbf-btn__arrow" aria-hidden="true">&rarr;</span>
					</button>

					<div class="awbf-link-row">
						<button type="button" class="awbf-text-link" data-awbf-resend-btn><?php esc_html_e( 'Resend code', 'amelia-wc-booking-flow' ); ?></button>
						<button type="button" class="awbf-text-link" data-awbf-change-email><?php esc_html_e( 'Use a different email', 'amelia-wc-booking-flow' ); ?></button>
					</div>

					<div class="awbf-alt-auth" data-awbf-password-toggle-wrap hidden>
						<button type="button" class="awbf-text-link awbf-text-link--subtle" data-awbf-show-password><?php esc_html_e( 'Use my password instead', 'amelia-wc-booking-flow' ); ?></button>
					</div>
				</form>
			</div>

			<div class="awbf-start__screen" data-awbf-screen="password" hidden>
				<h2 class="awbf-heading"><?php esc_html_e( 'Welcome back.', 'amelia-wc-booking-flow' ); ?></h2>
				<p class="awbf-subheading" data-awbf-pwd-subtitle></p>

				<form class="awbf-form" data-awbf-password-form novalidate>
					<div class="awbf-field">
						<label class="awbf-label" for="<?php echo esc_attr( $uid . '-password' ); ?>"><?php esc_html_e( 'Password', 'amelia-wc-booking-flow' ); ?></label>
						<input id="<?php echo esc_attr( $uid . '-password' ); ?>" class="awbf-input" type="password" name="password" autocomplete="current-password" required />
					</div>

					<div class="awbf-error" data-awbf-pwd-error hidden role="alert"></div>

					<button type="submit" class="awbf-btn awbf-btn--primary awbf-btn--full" data-awbf-pwd-submit>
						<?php esc_html_e( 'Sign in and continue', 'amelia-wc-booking-flow' ); ?> <span class="awbf-btn__arrow" aria-hidden="true">&rarr;</span>
					</button>

					<div class="awbf-link-row">
						<a class="awbf-text-link" href="<?php echo esc_url( wp_lostpassword_url() ); ?>" data-awbf-forgot-link><?php esc_html_e( 'Forgot password?', 'amelia-wc-booking-flow' ); ?></a>
						<button type="button" class="awbf-text-link" data-awbf-back-to-otp hidden><?php esc_html_e( 'Email me a 6-digit code instead', 'amelia-wc-booking-flow' ); ?></button>
						<button type="button" class="awbf-text-link" data-awbf-change-email><?php esc_html_e( 'Use a different email', 'amelia-wc-booking-flow' ); ?></button>
					</div>
				</form>
			</div>

			<div class="awbf-start__screen" data-awbf-screen="staff-switch" hidden>
				<h2 class="awbf-heading"><?php esc_html_e( 'Ready to book for guest', 'amelia-wc-booking-flow' ); ?></h2>
				<p class="awbf-subheading" data-awbf-staff-switch-msg></p>
				<a href="#" class="awbf-btn awbf-btn--primary awbf-btn--full" data-awbf-staff-switch-btn>
					<span data-awbf-staff-switch-label><?php esc_html_e( 'Switch to guest & continue', 'amelia-wc-booking-flow' ); ?></span>
					<span class="awbf-btn__arrow" aria-hidden="true">&rarr;</span>
				</a>
				<div class="awbf-link-row">
					<button type="button" class="awbf-text-link" data-awbf-change-email><?php esc_html_e( 'Enter a different guest', 'amelia-wc-booking-flow' ); ?></button>
				</div>
			</div>
			</div>

			<?php if ( $has_start_intros ) : ?>
				<?php
				$eyebrow = trim( (string) $atts['intro_eyebrow'] );
				$card_h  = trim( (string) $atts['intro_heading'] );
				if ( '' === $card_h ) {
					$card_h = __( 'Your intro offers are waiting on the next step.', 'amelia-wc-booking-flow' );
				}
				?>
				<aside class="awbf-start__aside" data-awbf-start-intros data-hide-on-returning="<?php echo 'first_time' === $intro_visibility ? '1' : '0'; ?>">
					<div class="awbf-start-intros">
						<?php if ( '' !== $eyebrow ) : ?>
							<p class="awbf-eyebrow"><?php echo esc_html( $eyebrow ); ?></p>
						<?php endif; ?>
						<h3 class="awbf-start-intros__title"><?php echo esc_html( $card_h ); ?></h3>
						<ul class="awbf-start-intros__list">
							<?php
							$all_services_map = AWBF_Amelia::get_services( true );
							foreach ( $start_intros as $isvc ) :
								$price_num = (float) $isvc['price'];
								$price_str = ( floor( $price_num ) === $price_num )
									? number_format( $price_num, 0 )
									: number_format( $price_num, 2 );

								$compare_str = '';
								$reg_id      = AWBF_Offers::paired_regular_service_id( (int) $isvc['id'] );
								if ( $reg_id > 0 && isset( $all_services_map[ $reg_id ] ) ) {
									$reg_num = (float) $all_services_map[ $reg_id ]['price'];
									if ( $reg_num > $price_num ) {
										$compare_str = $currency_symbol . ( ( floor( $reg_num ) === $reg_num )
											? number_format( $reg_num, 0 )
											: number_format( $reg_num, 2 ) );
									}
								}
								?>
								<li class="awbf-start-intros__item">
									<span class="awbf-start-intros__name"><?php echo esc_html( (string) $isvc['name'] ); ?></span>
									<span class="awbf-start-intros__price">
										<?php if ( '' !== $compare_str ) : ?>
											<span class="awbf-price-compare"><?php echo esc_html( $compare_str ); ?></span>
										<?php endif; ?>
										<?php echo esc_html( $currency_symbol . $price_str ); ?>
									</span>
								</li>
							<?php endforeach; ?>
						</ul>
					</div>
				</aside>
			<?php endif; ?>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Render [awbf_sessions] — Step 2 Choose Your Session.
	 *
	 * @param array<string,mixed>|string $atts Shortcode attributes.
	 */
	public static function render_sessions( $atts = array() ): string {
		$atts = shortcode_atts(
			array(
				'heading'            => __( 'Choose your session', 'amelia-wc-booking-flow' ),
				'intro_heading'      => __( 'Your intro offers', 'amelia-wc-booking-flow' ),
				'intro_eyebrow'      => __( 'BECAUSE IT IS YOUR FIRST VISIT', 'amelia-wc-booking-flow' ),
				'catalog_heading'    => __( 'Or choose any session', 'amelia-wc-booking-flow' ),
				'show_intros'        => 'default', // default | on | off
				'exclude_categories' => '',
				'review_quote'       => '',
				'review_author'      => '',
			),
			is_array( $atts ) ? $atts : array(),
			'awbf_sessions'
		);

		wp_enqueue_style( 'awbf-booking-flow' );
		wp_enqueue_script( 'awbf-sessions' );

		ob_start();
		?>
		<div class="awbf-app awbf-sessions"
			data-awbf-sessions="1"
			data-heading="<?php echo esc_attr( (string) $atts['heading'] ); ?>"
			data-intro-heading="<?php echo esc_attr( (string) $atts['intro_heading'] ); ?>"
			data-intro-eyebrow="<?php echo esc_attr( (string) $atts['intro_eyebrow'] ); ?>"
			data-catalog-heading="<?php echo esc_attr( (string) $atts['catalog_heading'] ); ?>"
			data-show-intros="<?php echo esc_attr( (string) $atts['show_intros'] ); ?>"
			data-exclude-categories="<?php echo esc_attr( (string) $atts['exclude_categories'] ); ?>"
			data-review-quote="<?php echo esc_attr( (string) $atts['review_quote'] ); ?>"
			data-review-author="<?php echo esc_attr( (string) $atts['review_author'] ); ?>">
			<div class="awbf-loading"><?php esc_html_e( 'Loading available sessions…', 'amelia-wc-booking-flow' ); ?></div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Render [awbf_time] — Step 3 Pick a Time.
	 *
	 * @param array<string,mixed>|string $atts Shortcode attributes.
	 */
	public static function render_time( $atts = array() ): string {
		$atts = shortcode_atts(
			array(
				'heading'       => __( 'Pick a time.', 'amelia-wc-booking-flow' ),
				'review_quote'  => '',
				'review_author' => '',
			),
			is_array( $atts ) ? $atts : array(),
			'awbf_time'
		);

		wp_enqueue_style( 'awbf-booking-flow' );
		wp_enqueue_script( 'awbf-time' );

		ob_start();
		?>
		<div class="awbf-app awbf-time"
			data-awbf-time="1"
			data-heading="<?php echo esc_attr( (string) $atts['heading'] ); ?>"
			data-review-quote="<?php echo esc_attr( (string) $atts['review_quote'] ); ?>"
			data-review-author="<?php echo esc_attr( (string) $atts['review_author'] ); ?>">
			<div class="awbf-loading"><?php esc_html_e( 'Loading available times…', 'amelia-wc-booking-flow' ); ?></div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Optional standalone [awbf_offer_summary] helper for custom Divi 5 popups.
	 *
	 * @param array<string,mixed>|string $atts Shortcode attributes.
	 */
	public static function render_offer_summary( $atts = array() ): string {
		$atts = shortcode_atts(
			array(
				'service_id' => 0,
				'package_id' => 0,
			),
			is_array( $atts ) ? $atts : array(),
			'awbf_offer_summary'
		);

		wp_enqueue_style( 'awbf-booking-flow' );
		wp_enqueue_script( 'awbf-offer-triggers' );

		return sprintf(
			'<div class="awbf-start__summary awbf-standalone-summary" data-awbf-offer-summary data-service-id="%d" data-package-id="%d"></div>',
			absint( $atts['service_id'] ),
			absint( $atts['package_id'] )
		);
	}

	/**
	 * Render [awbf_steps] — 4-step booking progress bar (optionally shown only when an Amelia booking is in cart).
	 *
	 * Attributes:
	 * - current: 1 | 2 | 3 | 4 (default 4)
	 * - amelia_only: "on" / "off" (when "on", renders only when the WC cart contains an Amelia booking and not on order-received)
	 * - step1..step4: customizable step labels
	 * - link_sessions: "on" / "off" (link completed Step 2 back to Choose Session page)
	 *
	 * @param array<string,mixed>|string $atts Shortcode attributes.
	 */
	public static function render_steps( $atts = array() ): string {
		$atts = shortcode_atts(
			array(
				'current'       => '4',
				'amelia_only'   => 'off',
				'step1'         => __( 'Login', 'amelia-wc-booking-flow' ),
				'step2'         => __( 'Choose a Session', 'amelia-wc-booking-flow' ),
				'step3'         => __( 'Pick a Time', 'amelia-wc-booking-flow' ),
				'step4'         => __( 'Payment', 'amelia-wc-booking-flow' ),
				'link_sessions' => 'on',
				'link_time'     => 'on',
			),
			is_array( $atts ) ? $atts : array(),
			'awbf_steps'
		);

		$amelia_only = in_array( strtolower( (string) $atts['amelia_only'] ), array( 'on', '1', 'true', 'yes' ), true );
		if ( $amelia_only ) {
			if ( function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'order-received' ) ) {
				return '';
			}
			if ( ! AWBF_Checkout::cart_has_amelia_booking() ) {
				return '';
			}
		}

		$current       = max( 1, min( 4, (int) $atts['current'] ) );
		$link_sessions = in_array( strtolower( (string) $atts['link_sessions'] ), array( 'on', '1', 'true', 'yes' ), true );
		$link_time     = in_array( strtolower( (string) $atts['link_time'] ), array( 'on', '1', 'true', 'yes' ), true );
		$sessions_url  = $link_sessions ? AWBF_Settings::sessions_page_url() : '';
		$time_url      = ( $link_time && $current > 3 ) ? AWBF_Checkout::build_replace_time_url() : '';

		$steps = array(
			1 => trim( (string) $atts['step1'] ),
			2 => trim( (string) $atts['step2'] ),
			3 => trim( (string) $atts['step3'] ),
			4 => trim( (string) $atts['step4'] ),
		);

		wp_enqueue_style( 'awbf-booking-flow' );

		ob_start();
		?>
		<nav class="awbf-steps" aria-label="<?php esc_attr_e( 'Booking progress', 'amelia-wc-booking-flow' ); ?>">
			<?php foreach ( $steps as $num => $label ) : ?>
				<?php
				$state    = $num < $current ? 'done' : ( $num === $current ? 'current' : 'upcoming' );
				$step_url = '';
				if ( 'done' === $state ) {
					if ( 2 === $num && '' !== $sessions_url ) {
						$step_url = $sessions_url;
					} elseif ( 3 === $num && '' !== $time_url ) {
						$step_url = $time_url;
					}
				}
				?>
				<span class="awbf-steps__item awbf-steps__item--<?php echo esc_attr( $state ); ?>"<?php echo 'current' === $state ? ' aria-current="step"' : ''; ?>>
					<?php if ( '' !== $step_url ) : ?>
						<a class="awbf-steps__link" href="<?php echo esc_url( $step_url ); ?>">
							<span class="awbf-steps__badge" aria-hidden="true">&#10003;</span>
							<span class="awbf-steps__label"><?php echo esc_html( $label ); ?></span>
						</a>
					<?php else : ?>
						<span class="awbf-steps__badge" aria-hidden="true"><?php echo 'done' === $state ? '&#10003;' : esc_html( (string) $num ); ?></span>
						<span class="awbf-steps__label"><?php echo esc_html( $label ); ?></span>
					<?php endif; ?>
				</span>
				<?php if ( $num < 4 ) : ?>
					<span class="awbf-steps__line" aria-hidden="true"></span>
				<?php endif; ?>
			<?php endforeach; ?>
		</nav>
		<?php
		return (string) ob_get_clean();
	}
}
