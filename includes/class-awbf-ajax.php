<?php
/**
 * Uncached AJAX endpoints for Start/Login, live state, offer summary, catalog, and booking prep.
 *
 * @package Amelia_WC_Booking_Flow
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class AWBF_Ajax {

	/**
	 * Register wp_ajax and wp_ajax_nopriv actions.
	 */
	public static function register(): void {
		$public_actions = array(
			'awbf_state',
			'awbf_start_identify',
			'awbf_start_verify_otp',
			'awbf_start_resend_otp',
			'awbf_start_password_login',
			'awbf_offer_summary',
			'awbf_catalog',
			'awbf_validate_handoff',
		);

		foreach ( $public_actions as $action ) {
			add_action( 'wp_ajax_' . $action, array( __CLASS__, $action ) );
			add_action( 'wp_ajax_nopriv_' . $action, array( __CLASS__, $action ) );
		}
	}

	/**
	 * Return uncached visitor/session state so marketing pages stay 100% cacheable.
	 */
	public static function awbf_state(): void {
		nocache_headers();

		$logged_in = is_user_logged_in();
		$user      = $logged_in ? wp_get_current_user() : null;
		$is_staff  = AWBF_Auth::current_user_is_staff();

		$first_name = '';
		$last_name  = '';
		$email      = '';
		$phone      = '';
		$has_packs  = false;

		if ( $logged_in && $user instanceof \WP_User && ! $is_staff ) {
			$first_name = (string) $user->first_name;
			$last_name  = (string) $user->last_name;
			$email      = (string) $user->user_email;
			$phone      = (string) get_user_meta( $user->ID, 'billing_phone', true );
			$has_packs  = AWBF_Amelia::customer_has_active_package_credits( $user->ID, $email );
		}

		wp_send_json_success(
			array(
				'loggedIn'          => $logged_in && ! $is_staff,
				'isStaff'           => $is_staff,
				'staffName'         => $is_staff && $user ? (string) $user->display_name : '',
				'firstName'         => $first_name,
				'lastName'          => $last_name,
				'email'             => $email,
				'phone'             => $phone,
				'eligibleForIntros' => AWBF_Offers::is_current_user_eligible(),
				'hasActivePacks'    => $has_packs,
				'myAppointmentsUrl' => AWBF_Settings::my_appointments_url(),
				'timePageUrl'       => AWBF_Settings::time_page_url(),
				'sessionsPageUrl'   => AWBF_Settings::sessions_page_url(),
				'startPageUrl'      => AWBF_Settings::start_page_url(),
				'allowGuestBooking' => AWBF_Settings::allow_guest_booking(),
				'nonce'             => wp_create_nonce( 'awbf_public_action' ),
			)
		);
	}

	/**
	 * Step 1a: Identify guest by first name and email.
	 */
	public static function awbf_start_identify(): void {
		nocache_headers();

		$first_name = isset( $_POST['first_name'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['first_name'] ) ) : '';
		$email      = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( (string) $_POST['email'] ) ) : '';
		$service_id = isset( $_POST['service_id'] ) ? absint( $_POST['service_id'] ) : 0;
		$package_id = isset( $_POST['package_id'] ) ? absint( $_POST['package_id'] ) : 0;

		$result = AWBF_Auth::identify( $first_name, $email, $service_id, $package_id );
		if ( ! empty( $result['ok'] ) ) {
			wp_send_json_success( $result );
		}
		wp_send_json_error( $result );
	}

	/**
	 * Step 1b: Verify 6-digit email OTP.
	 */
	public static function awbf_start_verify_otp(): void {
		nocache_headers();

		$email      = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( (string) $_POST['email'] ) ) : '';
		$code       = isset( $_POST['code'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['code'] ) ) : '';
		$first_name = isset( $_POST['first_name'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['first_name'] ) ) : '';
		$service_id = isset( $_POST['service_id'] ) ? absint( $_POST['service_id'] ) : 0;
		$package_id = isset( $_POST['package_id'] ) ? absint( $_POST['package_id'] ) : 0;

		$result = AWBF_Auth::verify_otp( $email, $code, $first_name, $service_id, $package_id );
		if ( ! empty( $result['ok'] ) ) {
			wp_send_json_success( $result );
		}
		wp_send_json_error( $result );
	}

	/**
	 * Step 1b: Resend 6-digit email OTP.
	 */
	public static function awbf_start_resend_otp(): void {
		nocache_headers();

		$email      = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( (string) $_POST['email'] ) ) : '';
		$first_name = isset( $_POST['first_name'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['first_name'] ) ) : '';

		$result = AWBF_Auth::resend_otp( $email, $first_name );
		if ( ! empty( $result['ok'] ) ) {
			wp_send_json_success( $result );
		}
		wp_send_json_error( $result );
	}

	/**
	 * Step 1b: Password login fallback.
	 */
	public static function awbf_start_password_login(): void {
		nocache_headers();

		$email      = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( (string) $_POST['email'] ) ) : '';
		$password   = isset( $_POST['password'] ) ? (string) wp_unslash( $_POST['password'] ) : '';
		$service_id = isset( $_POST['service_id'] ) ? absint( $_POST['service_id'] ) : 0;
		$package_id = isset( $_POST['package_id'] ) ? absint( $_POST['package_id'] ) : 0;

		$result = AWBF_Auth::password_login( $email, $password, $service_id, $package_id );
		if ( ! empty( $result['ok'] ) ) {
			wp_send_json_success( $result );
		}
		wp_send_json_error( $result );
	}

	/**
	 * Return photo, title, duration, offer price, and comparison price for a pre-selected service or package
	 * (powers both per-offer and single shared Divi 5 popups).
	 */
	public static function awbf_offer_summary(): void {
		$service_id = isset( $_REQUEST['service_id'] ) ? absint( $_REQUEST['service_id'] ) : 0;
		$package_id = isset( $_REQUEST['package_id'] ) ? absint( $_REQUEST['package_id'] ) : 0;

		if ( $service_id > 0 ) {
			$svc = AWBF_Amelia::get_service( $service_id, false );
			if ( ! $svc ) {
				wp_send_json_error( array( 'message' => __( 'Session not found.', 'amelia-wc-booking-flow' ) ) );
			}

			$compare_price = null;
			$regular_id    = AWBF_Offers::paired_regular_service_id( $service_id );
			if ( $regular_id > 0 ) {
				$reg = AWBF_Amelia::get_service( $regular_id, true );
				if ( $reg && (float) $reg['price'] > (float) $svc['price'] ) {
					$compare_price = (float) $reg['price'];
				}
			}

			wp_send_json_success(
				array(
					'type'          => 'service',
					'id'            => $service_id,
					'name'          => $svc['name'],
					'subtitle'      => '' !== $svc['shortDesc'] ? $svc['shortDesc'] : $svc['durationLabel'],
					'durationLabel' => $svc['durationLabel'],
					'image'         => $svc['image'],
					'price'         => (float) $svc['price'],
					'comparePrice'  => $compare_price,
					'isIntro'       => AWBF_Offers::is_intro_offer_service( $service_id ),
				)
			);
		}

		if ( $package_id > 0 ) {
			$pkg = AWBF_Amelia::get_package( $package_id, false );
			if ( ! $pkg ) {
				wp_send_json_error( array( 'message' => __( 'Session pack not found.', 'amelia-wc-booking-flow' ) ) );
			}

			wp_send_json_success(
				array(
					'type'          => 'package',
					'id'            => $package_id,
					'name'          => $pkg['name'],
					'subtitle'      => sprintf(
						/* translators: %d: total number of sessions */
						__( '%d-session pack', 'amelia-wc-booking-flow' ),
						(int) $pkg['totalSessions']
					),
					'durationLabel' => '',
					'image'         => $pkg['image'],
					'price'         => (float) $pkg['price'],
					'comparePrice'  => (float) $pkg['regularPrice'] > (float) $pkg['price'] ? (float) $pkg['regularPrice'] : null,
					'isIntro'       => false,
				)
			);
		}

		wp_send_json_error( array( 'message' => __( 'No session specified.', 'amelia-wc-booking-flow' ) ) );
	}

	/**
	 * Return full filtered catalog for Step 2 (Choose Session) and Step 3 (Pick a Time).
	 */
	public static function awbf_catalog(): void {
		nocache_headers();

		$categories      = AWBF_Amelia::get_categories( false );
		$services        = AWBF_Amelia::get_services( false );
		$packages        = AWBF_Settings::packs_enabled() ? AWBF_Amelia::get_packages( false ) : array();
		$intro_cat_id    = AWBF_Settings::intro_category_id();
		$compare_map     = AWBF_Settings::intro_compare_map();
		$eligible_intros = AWBF_Offers::is_current_user_eligible();

		// Excluded category IDs passed from the [awbf_sessions] shortcode or Divi 5 module.
		$excluded_raw = isset( $_REQUEST['exclude_categories'] ) ? sanitize_text_field( wp_unslash( (string) $_REQUEST['exclude_categories'] ) ) : '';
		$excluded_ids = array();
		if ( '' !== $excluded_raw ) {
			foreach ( explode( ',', $excluded_raw ) as $part ) {
				$cid = absint( trim( $part ) );
				if ( $cid > 0 ) {
					$excluded_ids[] = $cid;
				}
			}
			$excluded_ids = array_values( array_unique( $excluded_ids ) );
		}

		// Intro offers list (max 6 visible services from configured category; empty if none selected or ineligible).
		$intro_offers = array();
		if ( $intro_cat_id > 0 && $eligible_intros ) {
			foreach ( $services as $svc ) {
				if ( (int) $svc['categoryId'] !== $intro_cat_id ) {
					continue;
				}
				$compare_price = null;
				$reg_id        = $compare_map[ (int) $svc['id'] ] ?? 0;
				if ( $reg_id > 0 && isset( $services[ $reg_id ] ) && (float) $services[ $reg_id ]['price'] > (float) $svc['price'] ) {
					$compare_price = (float) $services[ $reg_id ]['price'];
				}
				$svc['comparePrice']     = $compare_price;
				$svc['regularServiceId'] = $reg_id;
				$svc['isIntro']          = true;
				$intro_offers[]          = $svc;
				if ( count( $intro_offers ) >= 6 ) {
					break;
				}
			}
		}

		// Regular categories & services (excluding Intro Offers category and admin-excluded categories).
		$public_categories = array();
		foreach ( $categories as $cat ) {
			$cid = (int) $cat['id'];
			if ( $cid === $intro_cat_id || in_array( $cid, $excluded_ids, true ) ) {
				continue;
			}

			$cat_services = array();
			foreach ( $services as $svc ) {
				if ( (int) $svc['categoryId'] === $cid ) {
					$svc['isIntro'] = false;
					$cat_services[] = $svc;
				}
			}
			if ( array() === $cat_services ) {
				continue;
			}

			$cat_packs = array();
			foreach ( $packages as $pkg ) {
				if ( in_array( $cid, (array) $pkg['categoryIds'], true ) ) {
					$cat_packs[] = $pkg;
				}
			}

			$cat['services'] = $cat_services;
			$cat['packs']    = $cat_packs;
			$public_categories[] = $cat;
		}

		wp_send_json_success(
			array(
				'introOffers'      => $intro_offers,
				'categories'       => $public_categories,
				'allServices'      => $services,
				'allPackages'      => $packages,
				'eligibleForIntro' => $eligible_intros,
				'packsEnabled'     => AWBF_Settings::packs_enabled(),
				'currencySymbol'   => function_exists( 'get_woocommerce_currency_symbol' ) ? html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ) : '$',
				'currencyCode'     => function_exists( 'get_woocommerce_currency' ) ? get_woocommerce_currency() : 'USD',
				'timezone'         => wp_timezone_string(),
				'timezoneLabel'    => AWBF_Settings::timezone_label(),
				'ameliaApiUrl'     => admin_url( 'admin-ajax.php?action=wpamelia_api' ),
				'checkoutUrl'      => function_exists( 'wc_get_checkout_url' ) ? wc_get_checkout_url() : '',
			)
		);
	}

	/**
	 * Server-side pre-handoff eligibility check before the browser calls Amelia's POST /payment/wc.
	 */
	public static function awbf_validate_handoff(): void {
		nocache_headers();

		$service_id  = isset( $_POST['service_id'] ) ? absint( $_POST['service_id'] ) : 0;
		$package_id  = isset( $_POST['package_id'] ) ? absint( $_POST['package_id'] ) : 0;
		$replace_key = isset( $_POST['replace_key'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['replace_key'] ) ) : '';

		if ( $service_id > 0 && AWBF_Offers::is_intro_offer_service( $service_id ) ) {
			if ( ! AWBF_Offers::is_current_user_eligible() ) {
				$regular_id   = AWBF_Offers::paired_regular_service_id( $service_id );
				$sessions_url = AWBF_Settings::sessions_page_url();
				$redirect     = '' !== $sessions_url
					? add_query_arg(
						array_filter(
							array(
								'awbf_notice'   => 'intro_ineligible',
								'awbf_selected' => $regular_id > 0 ? $regular_id : null,
							)
						),
						$sessions_url
					)
					: '';

				wp_send_json_error(
					array(
						'message'      => AWBF_Offers::ineligible_message(),
						'redirect_url' => $redirect,
					)
				);
			}
		}

		// When changing time from Checkout, remove the previous Amelia cart item right before Amelia adds the new one.
		$replaced_cart_item = false;
		if ( '' !== $replace_key ) {
			$replaced_cart_item = AWBF_Checkout::remove_amelia_cart_item( $replace_key );
		}

		// Provide customer info for logged-in customer (or blank for guest checkout).
		$customer = array(
			'firstName'       => '',
			'lastName'        => '',
			'email'           => '',
			'phone'           => '',
			'countryPhoneIso' => '',
			'externalId'      => null,
		);

		if ( is_user_logged_in() && ! AWBF_Auth::current_user_is_staff() ) {
			$user            = wp_get_current_user();
			$amelia_customer = AWBF_Amelia::get_customer_by_wp_user_id( $user->ID ) ?: AWBF_Amelia::get_customer_by_email( (string) $user->user_email );

			$customer['firstName']       = (string) ( $amelia_customer['firstName'] ?? $user->first_name ?: $user->display_name );
			$customer['lastName']        = (string) ( $amelia_customer['lastName'] ?? $user->last_name );
			$customer['email']           = (string) $user->user_email;
			$customer['phone']           = (string) ( $amelia_customer['phone'] ?? get_user_meta( $user->ID, 'billing_phone', true ) );
			$customer['countryPhoneIso'] = (string) ( $amelia_customer['countryPhoneIso'] ?? '' );
			$customer['externalId']      = $user->ID;
		}

		wp_send_json_success(
			array(
				'ok'                 => true,
				'customer'           => $customer,
				'service_id'         => $service_id,
				'package_id'         => $package_id,
				'replaced_cart_item' => $replaced_cart_item,
			)
		);
	}
}
