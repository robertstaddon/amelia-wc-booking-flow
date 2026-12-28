<?php
/**
 * Native WooCommerce Block Checkout integration:
 * - Guest order-to-booking billing sync
 * - Fallback empty-field prefill when Customer Link is inactive
 * - Mailchimp for WooCommerce line_total price sync fix
 * - Optional Month + Day Birthday fields via official Additional Checkout Fields API
 *
 * @package Amelia_WC_Booking_Flow
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class AWBF_Checkout {

	public const BIRTHDAY_MONTH_FIELD = 'awbf/birthday-month';
	public const BIRTHDAY_DAY_FIELD   = 'awbf/birthday-day';
	public const SENTINEL_YEAR        = '1904'; // Leap year so Feb 29 is valid in MySQL DATE.

	/**
	 * Wire checkout and cart hooks.
	 */
	public static function register(): void {
		// Copy checkout billing info onto Amelia booking when guest checkout was used.
		add_filter( 'amelia_before_booking_added_filter', array( __CLASS__, 'sync_guest_billing_to_booking' ), 10, 1 );

		// Ensure Mailchimp for WooCommerce receives exact Amelia price instead of $0 on add_to_cart.
		add_filter( 'woocommerce_add_cart_item', array( __CLASS__, 'seed_amelia_cart_line_total' ), 10, 2 );

		// Prefill empty WC customer fields from Amelia cart data if Customer Link is not installed.
		add_action( 'woocommerce_add_to_cart', array( __CLASS__, 'maybe_prefill_customer' ), 25, 0 );

		// Optional Month + Day native Block Checkout Birthday fields.
		add_action( 'woocommerce_init', array( __CLASS__, 'maybe_register_birthday_fields' ), 20 );
		add_action( 'woocommerce_validate_additional_field', array( __CLASS__, 'validate_birthday_pair' ), 10, 3 );
		add_action( 'woocommerce_store_api_checkout_order_processed', array( __CLASS__, 'save_birthday_from_order' ), 20, 1 );
		add_action( 'woocommerce_checkout_order_created', array( __CLASS__, 'save_birthday_from_order' ), 20, 1 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'maybe_enqueue_birthday_promo_script' ), 25 );
	}

	/**
	 * Populate missing customer name/email/phone on an Amelia booking from the WooCommerce order.
	 *
	 * @param mixed $data Amelia booking data array.
	 * @return mixed
	 */
	public static function sync_guest_billing_to_booking( $data ) {
		if ( ! is_array( $data ) || empty( $data['bookings'][0] ) || ! is_array( $data['bookings'][0] ) ) {
			return $data;
		}

		$order_id = isset( $data['wcOrderId'] ) ? (int) $data['wcOrderId'] : 0;
		if ( $order_id <= 0 && isset( $data['payment']['wcOrderId'] ) ) {
			$order_id = (int) $data['payment']['wcOrderId'];
		}
		if ( $order_id <= 0 || ! function_exists( 'wc_get_order' ) ) {
			return $data;
		}

		$order = wc_get_order( $order_id );
		if ( ! $order instanceof \WC_Order ) {
			return $data;
		}

		$customer = isset( $data['bookings'][0]['customer'] ) && is_array( $data['bookings'][0]['customer'] )
			? $data['bookings'][0]['customer']
			: array();

		if ( '' === trim( (string) ( $customer['firstName'] ?? '' ) ) ) {
			$customer['firstName'] = sanitize_text_field( (string) $order->get_billing_first_name() );
		}
		if ( '' === trim( (string) ( $customer['lastName'] ?? '' ) ) ) {
			$customer['lastName'] = sanitize_text_field( (string) $order->get_billing_last_name() );
		}
		if ( '' === trim( (string) ( $customer['email'] ?? '' ) ) ) {
			$customer['email'] = sanitize_email( (string) $order->get_billing_email() );
		}
		if ( '' === trim( (string) ( $customer['phone'] ?? '' ) ) ) {
			$customer['phone'] = sanitize_text_field( (string) $order->get_billing_phone() );
		}

		$data['bookings'][0]['customer'] = $customer;
		return $data;
	}

	/**
	 * Seed `line_total` on an Amelia cart item before `woocommerce_add_to_cart` fires,
	 * so Mailchimp for WooCommerce's priority-10 handler captures the real booking price instead of $0.
	 *
	 * @param array<string,mixed> $cart_item_data Cart item data.
	 * @param string              $cart_item_key  Cart item key.
	 * @return array<string,mixed>
	 */
	public static function seed_amelia_cart_line_total( array $cart_item_data, string $cart_item_key ): array {
		unset( $cart_item_key );

		if ( empty( $cart_item_data['ameliabooking'] ) || ! is_array( $cart_item_data['ameliabooking'] ) ) {
			return $cart_item_data;
		}

		if ( ! empty( $cart_item_data['line_total'] ) && (float) $cart_item_data['line_total'] > 0 ) {
			return $cart_item_data;
		}

		$price = self::extract_amelia_cart_price( $cart_item_data['ameliabooking'] );
		if ( $price > 0 ) {
			$qty                            = max( 1, (int) ( $cart_item_data['quantity'] ?? 1 ) );
			$cart_item_data['line_total']   = round( $price * $qty, 2 );
			$cart_item_data['line_subtotal'] = $cart_item_data['line_total'];
		}

		return $cart_item_data;
	}

	/**
	 * Copy Amelia cart customer onto empty WC()->customer billing fields (fallback when AWCL isn't active).
	 */
	public static function maybe_prefill_customer(): void {
		if ( class_exists( 'AWCL_Checkout_Prefill', false ) ) {
			return;
		}
		if ( ! function_exists( 'WC' ) || ! WC()->cart || ! WC()->customer ) {
			return;
		}

		$wc_customer = WC()->customer;
		foreach ( WC()->cart->get_cart() as $item ) {
			if ( empty( $item['ameliabooking']['bookings'][0]['customer'] ) || ! is_array( $item['ameliabooking']['bookings'][0]['customer'] ) ) {
				continue;
			}
			$c       = $item['ameliabooking']['bookings'][0]['customer'];
			$changed = false;

			if ( '' === trim( (string) $wc_customer->get_billing_first_name() ) && ! empty( $c['firstName'] ) ) {
				$wc_customer->set_billing_first_name( sanitize_text_field( (string) $c['firstName'] ) );
				$changed = true;
			}
			if ( '' === trim( (string) $wc_customer->get_billing_last_name() ) && ! empty( $c['lastName'] ) ) {
				$wc_customer->set_billing_last_name( sanitize_text_field( (string) $c['lastName'] ) );
				$changed = true;
			}
			if ( '' === trim( (string) $wc_customer->get_billing_email() ) && ! empty( $c['email'] ) && is_email( (string) $c['email'] ) ) {
				$wc_customer->set_billing_email( sanitize_email( (string) $c['email'] ) );
				$changed = true;
			}
			if ( '' === trim( (string) $wc_customer->get_billing_phone() ) && ! empty( $c['phone'] ) ) {
				$wc_customer->set_billing_phone( sanitize_text_field( (string) $c['phone'] ) );
				$changed = true;
			}

			if ( $changed ) {
				$wc_customer->save();
			}
			break;
		}
	}

	/**
	 * Register optional Month + Day birthday dropdowns natively on WooCommerce Block Checkout.
	 */
	public static function maybe_register_birthday_fields(): void {
		if ( ! AWBF_Settings::checkout_birthday_enabled() ) {
			return;
		}
		if ( ! function_exists( 'woocommerce_register_additional_checkout_field' ) ) {
			return;
		}
		if ( self::should_hide_birthday_for_current_user() ) {
			return;
		}

		$months = array(
			array( 'value' => '01', 'label' => __( 'January', 'amelia-wc-booking-flow' ) ),
			array( 'value' => '02', 'label' => __( 'February', 'amelia-wc-booking-flow' ) ),
			array( 'value' => '03', 'label' => __( 'March', 'amelia-wc-booking-flow' ) ),
			array( 'value' => '04', 'label' => __( 'April', 'amelia-wc-booking-flow' ) ),
			array( 'value' => '05', 'label' => __( 'May', 'amelia-wc-booking-flow' ) ),
			array( 'value' => '06', 'label' => __( 'June', 'amelia-wc-booking-flow' ) ),
			array( 'value' => '07', 'label' => __( 'July', 'amelia-wc-booking-flow' ) ),
			array( 'value' => '08', 'label' => __( 'August', 'amelia-wc-booking-flow' ) ),
			array( 'value' => '09', 'label' => __( 'September', 'amelia-wc-booking-flow' ) ),
			array( 'value' => '10', 'label' => __( 'October', 'amelia-wc-booking-flow' ) ),
			array( 'value' => '11', 'label' => __( 'November', 'amelia-wc-booking-flow' ) ),
			array( 'value' => '12', 'label' => __( 'December', 'amelia-wc-booking-flow' ) ),
		);

		$days = array();
		for ( $d = 1; $d <= 31; $d++ ) {
			$val    = str_pad( (string) $d, 2, '0', STR_PAD_LEFT );
			$days[] = array(
				'value' => $val,
				'label' => (string) $d,
			);
		}

		woocommerce_register_additional_checkout_field(
			array(
				'id'                         => self::BIRTHDAY_MONTH_FIELD,
				'label'                      => __( 'Birthday month', 'amelia-wc-booking-flow' ),
				'optionalLabel'              => __( 'Birthday month (optional)', 'amelia-wc-booking-flow' ),
				'location'                   => 'order',
				'type'                       => 'select',
				'required'                   => false,
				'options'                    => $months,
				'show_in_order_confirmation' => false,
			)
		);

		woocommerce_register_additional_checkout_field(
			array(
				'id'                         => self::BIRTHDAY_DAY_FIELD,
				'label'                      => __( 'Birthday day', 'amelia-wc-booking-flow' ),
				'optionalLabel'              => __( 'Birthday day (optional)', 'amelia-wc-booking-flow' ),
				'location'                   => 'order',
				'type'                       => 'select',
				'required'                   => false,
				'options'                    => $days,
				'show_in_order_confirmation' => false,
			)
		);
	}

	/**
	 * Validate Month + Day pair on Block Checkout (rejects invalid calendar dates like Feb 30).
	 *
	 * @param \WP_Error $errors      Error bag.
	 * @param string    $field_key   Field ID.
	 * @param mixed     $field_value Submitted value.
	 */
	public static function validate_birthday_pair( $errors, string $field_key, $field_value ): void {
		if ( ! $errors instanceof \WP_Error ) {
			return;
		}
		if ( self::BIRTHDAY_DAY_FIELD !== $field_key ) {
			return;
		}

		$day = trim( (string) $field_value );
		if ( '' === $day ) {
			return;
		}
		$day_int = (int) $day;
		if ( $day_int < 1 || $day_int > 31 ) {
			$errors->add( 'awbf_invalid_bday_day', __( 'Please select a valid birthday day.', 'amelia-wc-booking-flow' ) );
		}
	}

	/**
	 * Enqueue tiny script on Checkout to inject customizable promo text above the birthday dropdowns.
	 */
	public static function maybe_enqueue_birthday_promo_script(): void {
		if ( is_admin() || ! function_exists( 'is_checkout' ) || ! is_checkout() ) {
			return;
		}
		if ( ! AWBF_Settings::checkout_birthday_enabled() || self::should_hide_birthday_for_current_user() ) {
			return;
		}

		wp_enqueue_script(
			'awbf-checkout-birthday',
			AWBF_PLUGIN_URL . 'assets/js/checkout-birthday.js',
			array(),
			AWBF_VERSION,
			true
		);

		wp_localize_script(
			'awbf-checkout-birthday',
			'awbfCheckoutBirthday',
			array(
				'promoText' => AWBF_Settings::checkout_birthday_promo_text(),
				'monthId'   => self::BIRTHDAY_MONTH_FIELD,
				'dayId'     => self::BIRTHDAY_DAY_FIELD,
			)
		);
	}

	/**
	 * Persist Month + Day birthday to Order meta, WP user meta, Amelia (1904-MM-DD), and Mailchimp (MM/DD).
	 *
	 * @param \WC_Order $order Processed order.
	 */
	public static function save_birthday_from_order( $order ): void {
		if ( ! $order instanceof \WC_Order || ! AWBF_Settings::checkout_birthday_enabled() ) {
			return;
		}

		$month = trim( (string) $order->get_meta( '_wc_other/' . self::BIRTHDAY_MONTH_FIELD ) );
		$day   = trim( (string) $order->get_meta( '_wc_other/' . self::BIRTHDAY_DAY_FIELD ) );

		if ( '' === $month || '' === $day ) {
			return;
		}

		$m_int = (int) $month;
		$d_int = (int) $day;
		if ( ! checkdate( $m_int, $d_int, (int) self::SENTINEL_YEAR ) ) {
			return;
		}

		$mm = str_pad( (string) $m_int, 2, '0', STR_PAD_LEFT );
		$dd = str_pad( (string) $d_int, 2, '0', STR_PAD_LEFT );
		$md = "{$mm}/{$dd}";
		$ymd = self::SENTINEL_YEAR . "-{$mm}-{$dd}";

		$order->update_meta_data( '_awbf_birthday_md', $md );
		$order->save_meta_data();

		$user_id = (int) $order->get_customer_id();
		$email   = strtolower( sanitize_email( (string) $order->get_billing_email() ) );

		if ( $user_id > 0 ) {
			update_user_meta( $user_id, '_awbf_birthday_md', $md );
		}

		// Write sentinel-year DATE (1904-MM-DD) into Amelia customer table if currently empty.
		AWBF_Amelia::update_customer_birthday( $email, $user_id, $ymd );

		// Sync MM/DD to Mailchimp BIRTHDAY merge field if subscribed/opted in.
		self::maybe_sync_birthday_to_mailchimp( $email, $md );
	}

	/**
	 * Whether the currently logged-in customer already has a birthday saved.
	 */
	public static function should_hide_birthday_for_current_user(): bool {
		if ( ! AWBF_Settings::checkout_birthday_hide_saved() || ! is_user_logged_in() ) {
			return false;
		}

		$user_id = get_current_user_id();
		if ( $user_id <= 0 ) {
			return false;
		}

		$meta = trim( (string) get_user_meta( $user_id, '_awbf_birthday_md', true ) );
		if ( '' !== $meta ) {
			return true;
		}

		$amelia_customer = AWBF_Amelia::get_customer_by_wp_user_id( $user_id );
		if ( ! $amelia_customer ) {
			$user = wp_get_current_user();
			if ( $user instanceof \WP_User && '' !== $user->user_email ) {
				$amelia_customer = AWBF_Amelia::get_customer_by_email( (string) $user->user_email );
			}
		}

		$bday = $amelia_customer ? trim( (string) ( $amelia_customer['birthday'] ?? '' ) ) : '';
		return '' !== $bday && '0000-00-00' !== $bday;
	}

	/**
	 * Sync MM/DD birthday to Mailchimp merge field for subscribed contacts via Mailchimp for WooCommerce API.
	 */
	private static function maybe_sync_birthday_to_mailchimp( string $email, string $md ): void {
		if ( '' === $email || ! is_email( $email ) ) {
			return;
		}
		if ( ! function_exists( 'mailchimp_is_configured' ) || ! mailchimp_is_configured() ) {
			return;
		}
		if ( ! function_exists( 'mailchimp_get_api' ) || ! function_exists( 'mailchimp_get_list_id' ) ) {
			return;
		}

		try {
			$api     = mailchimp_get_api();
			$list_id = mailchimp_get_list_id();
			if ( ! $api || ! $list_id ) {
				return;
			}

			$status = function_exists( 'mailchimp_get_subscriber_status' ) ? mailchimp_get_subscriber_status( $email ) : '';
			if ( is_array( $status ) && isset( $status['value'] ) ) {
				$status = $status['value'];
			}
			if ( 'subscribed' !== $status ) {
				return;
			}

			$api->update( $list_id, $email, 'subscribed', array( 'BIRTHDAY' => $md ), null, null );
		} catch ( \Throwable $e ) {
			if ( function_exists( 'wc_get_logger' ) ) {
				wc_get_logger()->warning(
					'AWBF Mailchimp birthday sync failed: ' . $e->getMessage(),
					array( 'source' => 'amelia-wc-booking-flow' )
				);
			}
		}
	}

	/**
	 * Extract the effective booking price from an Amelia cart item array.
	 *
	 * @param array<string,mixed> $amelia Amelia cart payload.
	 */
	private static function extract_amelia_cart_price( array $amelia ): float {
		if ( isset( $amelia['payment']['amount'] ) && is_numeric( $amelia['payment']['amount'] ) && (float) $amelia['payment']['amount'] > 0 ) {
			return (float) $amelia['payment']['amount'];
		}

		$type = (string) ( $amelia['type'] ?? 'appointment' );
		if ( 'package' === $type && ! empty( $amelia['packageId'] ) ) {
			$pkg = AWBF_Amelia::get_package( (int) $amelia['packageId'], true );
			return $pkg ? (float) $pkg['price'] : 0.0;
		}

		if ( ! empty( $amelia['serviceId'] ) ) {
			$svc = AWBF_Amelia::get_service( (int) $amelia['serviceId'], true );
			if ( ! $svc ) {
				return 0.0;
			}

			$persons = max( 1, (int) ( $amelia['bookings'][0]['persons'] ?? 1 ) );
			$total   = (float) $svc['price'] * ( $svc['aggregatedPrice'] ? $persons : 1 );

			if ( ! empty( $amelia['bookings'][0]['extras'] ) && is_array( $amelia['bookings'][0]['extras'] ) ) {
				$extra_prices = array();
				foreach ( $svc['extras'] as $ex ) {
					$extra_prices[ (int) $ex['id'] ] = $ex;
				}
				foreach ( $amelia['bookings'][0]['extras'] as $chosen ) {
					$eid = (int) ( $chosen['extraId'] ?? 0 );
					$qty = max( 1, (int) ( $chosen['quantity'] ?? 1 ) );
					if ( isset( $extra_prices[ $eid ] ) ) {
						$agg    = null !== $extra_prices[ $eid ]['aggregatedPrice'] ? (bool) $extra_prices[ $eid ]['aggregatedPrice'] : $svc['aggregatedPrice'];
						$total += (float) $extra_prices[ $eid ]['price'] * $qty * ( $agg ? $persons : 1 );
					}
				}
			}

			return round( $total, 2 );
		}

		return 0.0;
	}
}
