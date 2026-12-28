<?php
/**
 * Intro Offer eligibility and server-side cart/checkout enforcement.
 *
 * @package Amelia_WC_Booking_Flow
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class AWBF_Offers {

	/**
	 * Wire cart and checkout enforcement hooks.
	 */
	public static function register(): void {
		// Priority 5 runs strictly ahead of Amelia's priority 10 Block Checkout validation.
		add_action( 'woocommerce_checkout_validate_order_before_payment', array( __CLASS__, 'validate_block_checkout_order' ), 5, 2 );
		add_action( 'woocommerce_after_checkout_validation', array( __CLASS__, 'validate_classic_checkout' ), 10, 2 );
		add_filter( 'amelia_before_wc_cart_filter', array( __CLASS__, 'guard_add_to_cart' ), 10, 1 );
		add_action( 'woocommerce_check_cart_items', array( __CLASS__, 'validate_cart_items' ), 10 );
	}

	/**
	 * Whether a service belongs to the configured Intro Offers category.
	 */
	public static function is_intro_offer_service( int $service_id ): bool {
		$intro_cat = AWBF_Settings::intro_category_id();
		if ( $intro_cat <= 0 || $service_id <= 0 ) {
			return false;
		}

		$service = AWBF_Amelia::get_service( $service_id, true );
		return null !== $service && (int) $service['categoryId'] === $intro_cat;
	}

	/**
	 * Return the paired regular service ID for an Intro Offer, if configured.
	 */
	public static function paired_regular_service_id( int $intro_service_id ): int {
		$map = AWBF_Settings::intro_compare_map();
		return $map[ $intro_service_id ] ?? 0;
	}

	/**
	 * Determine whether a guest (by email and/or phone) is eligible for Intro Offers.
	 *
	 * Ignores cancelled/rejected bookings AND the guest's own unpaid/failed pending retry orders
	 * so a declined card or Back button never locks out a genuine first-time guest.
	 *
	 * @param string $email            Customer email.
	 * @param string $phone            Customer phone (optional).
	 * @param int    $exclude_order_id Current draft/checkout WC order ID to ignore.
	 */
	public static function is_eligible( string $email, string $phone = '', int $exclude_order_id = 0 ): bool {
		$visibility = AWBF_Settings::intro_visibility();
		if ( 'off' === $visibility ) {
			return false;
		}
		if ( 'everyone' === $visibility ) {
			return true;
		}

		// No intro category configured means no intro offers exist.
		if ( AWBF_Settings::intro_category_id() <= 0 ) {
			return false;
		}

		$email      = strtolower( trim( $email ) );
		$phone_norm = self::normalize_phone( $phone );

		// Logged-out visitor with no email/phone yet: allow viewing offers; re-checked on login/checkout.
		if ( '' === $email && '' === $phone_norm ) {
			return true;
		}

		$customer_ids = self::find_matching_amelia_customer_ids( $email, $phone_norm );
		if ( array() === $customer_ids ) {
			return true;
		}

		return ! self::customers_have_prior_visit( $customer_ids, $exclude_order_id );
	}

	/**
	 * Convenience eligibility check for the currently logged-in WordPress user.
	 */
	public static function is_current_user_eligible(): bool {
		if ( ! is_user_logged_in() ) {
			return 'off' !== AWBF_Settings::intro_visibility() && AWBF_Settings::intro_category_id() > 0;
		}

		$user  = wp_get_current_user();
		$email = (string) $user->user_email;
		$phone = (string) get_user_meta( $user->ID, 'billing_phone', true );

		return self::is_eligible( $email, $phone );
	}

	/**
	 * Enforce eligibility when Amelia adds an intro offer booking to the WooCommerce cart.
	 *
	 * @param mixed $data Amelia cart payload.
	 * @return mixed
	 * @throws \Exception When an ineligible guest attempts to cart an intro offer.
	 */
	public static function guard_add_to_cart( $data ) {
		if ( ! is_array( $data ) ) {
			return $data;
		}

		$service_id = isset( $data['serviceId'] ) ? (int) $data['serviceId'] : 0;
		if ( ! self::is_intro_offer_service( $service_id ) ) {
			return $data;
		}

		$customer = $data['bookings'][0]['customer'] ?? array();
		$email    = is_array( $customer ) ? (string) ( $customer['email'] ?? '' ) : '';
		$phone    = is_array( $customer ) ? (string) ( $customer['phone'] ?? '' ) : '';

		if ( '' === $email && is_user_logged_in() ) {
			$user  = wp_get_current_user();
			$email = (string) $user->user_email;
			if ( '' === $phone ) {
				$phone = (string) get_user_meta( $user->ID, 'billing_phone', true );
			}
		}

		if ( ! self::is_eligible( $email, $phone ) ) {
			throw new \Exception( esc_html( self::ineligible_message() ) );
		}

		return $data;
	}

	/**
	 * Enforce eligibility on WooCommerce cart view / Store API cart validation.
	 */
	public static function validate_cart_items(): void {
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return;
		}

		$intro_ids = self::cart_intro_service_ids();
		if ( array() === $intro_ids ) {
			return;
		}

		// Block multiple intro offers in the same cart.
		if ( count( $intro_ids ) > 1 ) {
			wc_add_notice(
				__( 'Only one first-visit intro offer may be booked per order.', 'amelia-wc-booking-flow' ),
				'error'
			);
			return;
		}

		$email = '';
		$phone = '';
		if ( WC()->customer ) {
			$email = (string) WC()->customer->get_billing_email();
			$phone = (string) WC()->customer->get_billing_phone();
		}
		if ( '' === $email && is_user_logged_in() ) {
			$email = (string) wp_get_current_user()->user_email;
		}

		if ( '' !== $email && ! self::is_eligible( $email, $phone ) ) {
			wc_add_notice( self::ineligible_message(), 'error' );
		}
	}

	/**
	 * Priority-5 Store API Block Checkout validation (runs before Amelia holds a slot).
	 *
	 * @param \WC_Order $order  Draft order being validated.
	 * @param \WP_Error $errors Store API error bag.
	 */
	public static function validate_block_checkout_order( $order, $errors ): void {
		if ( ! $order instanceof \WC_Order || ! $errors instanceof \WP_Error ) {
			return;
		}

		$intro_ids = self::cart_intro_service_ids();
		if ( array() === $intro_ids ) {
			return;
		}

		if ( count( $intro_ids ) > 1 ) {
			$errors->add(
				'awbf_intro_multiple',
				__( 'Only one first-visit intro offer may be booked per order.', 'amelia-wc-booking-flow' )
			);
			return;
		}

		$email = (string) $order->get_billing_email();
		$phone = (string) $order->get_billing_phone();

		if ( '' === $email && is_user_logged_in() ) {
			$email = (string) wp_get_current_user()->user_email;
		}

		if ( ! self::is_eligible( $email, $phone, $order->get_id() ) ) {
			$errors->add( 'awbf_intro_ineligible', self::ineligible_message() );
		}
	}

	/**
	 * Classic shortcode checkout fallback validation.
	 *
	 * @param array<string,mixed> $data   Posted checkout data.
	 * @param \WP_Error           $errors Validation errors.
	 */
	public static function validate_classic_checkout( array $data, $errors ): void {
		if ( ! $errors instanceof \WP_Error ) {
			return;
		}

		$intro_ids = self::cart_intro_service_ids();
		if ( array() === $intro_ids ) {
			return;
		}

		if ( count( $intro_ids ) > 1 ) {
			$errors->add(
				'awbf_intro_multiple',
				__( 'Only one first-visit intro offer may be booked per order.', 'amelia-wc-booking-flow' )
			);
			return;
		}

		$email = sanitize_email( (string) ( $data['billing_email'] ?? '' ) );
		$phone = sanitize_text_field( (string) ( $data['billing_phone'] ?? '' ) );

		if ( ! self::is_eligible( $email, $phone ) ) {
			$errors->add( 'awbf_intro_ineligible', self::ineligible_message() );
		}
	}

	/**
	 * Clear user-facing explanation when an intro offer cannot be claimed.
	 */
	public static function ineligible_message(): string {
		$sessions_url = AWBF_Settings::sessions_page_url();
		if ( '' !== $sessions_url ) {
			return sprintf(
				/* translators: %s: Choose Session URL */
				__( 'This intro offer is for first-time visits only. Please choose a regular session at %s.', 'amelia-wc-booking-flow' ),
				$sessions_url
			);
		}
		return __( 'This intro offer is for first-time visits only. Please choose a regular session instead.', 'amelia-wc-booking-flow' );
	}

	/**
	 * Collect all intro offer service IDs currently in the WooCommerce cart.
	 *
	 * @return int[]
	 */
	private static function cart_intro_service_ids(): array {
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return array();
		}

		$found = array();
		foreach ( WC()->cart->get_cart() as $item ) {
			if ( empty( $item['ameliabooking'] ) || ! is_array( $item['ameliabooking'] ) ) {
				continue;
			}
			$service_id = isset( $item['ameliabooking']['serviceId'] ) ? (int) $item['ameliabooking']['serviceId'] : 0;
			if ( $service_id > 0 && self::is_intro_offer_service( $service_id ) ) {
				$found[] = $service_id;
			}
		}

		return $found;
	}

	/**
	 * Find all Amelia customer IDs matching email or normalized last-10-digit phone.
	 *
	 * @return int[]
	 */
	private static function find_matching_amelia_customer_ids( string $email, string $phone_norm ): array {
		global $wpdb;
		if ( ! AWBF_Amelia::table_exists( 'users' ) ) {
			return array();
		}

		$users_table = AWBF_Amelia::table( 'users' );
		$ids         = array();

		if ( '' !== $email ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$by_email = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT id FROM {$users_table} WHERE type = 'customer' AND LOWER(email) = %s",
					$email
				)
			);
			foreach ( (array) $by_email as $id ) {
				$ids[] = (int) $id;
			}
		}

		if ( strlen( $phone_norm ) >= 10 ) {
			$last10 = substr( $phone_norm, -10 );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$by_phone = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT id FROM {$users_table}
					 WHERE type = 'customer'
					   AND phone IS NOT NULL
					   AND phone != ''
					   AND RIGHT(REGEXP_REPLACE(phone, '[^0-9]', ''), 10) = %s",
					$last10
				)
			);
			foreach ( (array) $by_phone as $id ) {
				$ids[] = (int) $id;
			}
		}

		return array_values( array_unique( array_filter( $ids ) ) );
	}

	/**
	 * Check whether any matched Amelia customer IDs have a qualifying prior appointment or package.
	 *
	 * @param int[] $customer_ids     Matched Amelia customer IDs.
	 * @param int   $exclude_order_id Current WC order ID being validated.
	 */
	private static function customers_have_prior_visit( array $customer_ids, int $exclude_order_id ): bool {
		global $wpdb;
		if ( array() === $customer_ids ) {
			return false;
		}

		$placeholders = implode( ',', array_fill( 0, count( $customer_ids ), '%d' ) );

		// 1. Check appointments / bookings.
		if ( AWBF_Amelia::table_exists( 'customer_bookings' ) && AWBF_Amelia::table_exists( 'payments' ) ) {
			$cb  = AWBF_Amelia::table( 'customer_bookings' );
			$pay = AWBF_Amelia::table( 'payments' );

			$sql = "SELECT cb.id, cb.status, p.status AS paymentStatus, p.wcOrderId
					FROM {$cb} cb
					LEFT JOIN {$pay} p ON p.customerBookingId = cb.id
					WHERE cb.customerId IN ({$placeholders})
					  AND cb.status IN ('approved', 'pending', 'no-show')";

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
			$bookings = $wpdb->get_results( $wpdb->prepare( $sql, ...$customer_ids ), ARRAY_A );

			foreach ( (array) $bookings as $b ) {
				$status      = (string) ( $b['status'] ?? '' );
				$wc_order_id = (int) ( $b['wcOrderId'] ?? 0 );

				if ( $exclude_order_id > 0 && $wc_order_id === $exclude_order_id ) {
					continue;
				}

				if ( in_array( $status, array( 'approved', 'no-show' ), true ) ) {
					return true;
				}

				// Pending booking: ignore if tied to an unpaid/failed/abandoned WC retry order.
				if ( 'pending' === $status ) {
					if ( $wc_order_id > 0 && self::is_unpaid_retry_order( $wc_order_id ) ) {
						continue;
					}
					return true;
				}
			}
		}

		// 2. Check purchased packages.
		if ( AWBF_Amelia::table_exists( 'packages_to_customers' ) ) {
			$ptc = AWBF_Amelia::table( 'packages_to_customers' );
			$sql = "SELECT COUNT(*) FROM {$ptc} WHERE customerId IN ({$placeholders}) AND status = 'approved'";
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
			$pkg_count = (int) $wpdb->get_var( $wpdb->prepare( $sql, ...$customer_ids ) );
			if ( $pkg_count > 0 ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Whether a WooCommerce order is an unpaid/abandoned/failed attempt that should NOT lock out retries.
	 */
	private static function is_unpaid_retry_order( int $order_id ): bool {
		if ( ! function_exists( 'wc_get_order' ) ) {
			return false;
		}
		$order = wc_get_order( $order_id );
		if ( ! $order instanceof \WC_Order ) {
			return true;
		}

		$status = $order->get_status();
		if ( in_array( $status, array( 'cancelled', 'failed', 'checkout-draft', 'trash' ), true ) ) {
			return true;
		}

		if ( 'pending' === $status ) {
			$paid     = $order->is_paid();
			$tx_id    = trim( (string) $order->get_transaction_id() );
			$pi_id    = trim( (string) $order->get_meta( '_payment_intent_id' ) );
			$date_pd  = $order->get_date_paid();
			if ( ! $paid && '' === $tx_id && '' === $pi_id && null === $date_pd ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Strip non-digits from a phone number.
	 */
	private static function normalize_phone( string $phone ): string {
		return preg_replace( '/\D+/', '', $phone ) ?? '';
	}
}
