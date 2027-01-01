<?php
/**
 * Native WooCommerce Block Checkout integration:
 * - Guest order-to-booking billing sync
 * - Fallback empty-field prefill when Customer Link is inactive
 * - Mailchimp for WooCommerce line_total price sync fix
 *
 * Note: Optional WooCommerce Block Checkout birthday collection lives in
 * Amelia WooCommerce Customer Link (v1.7.0+) so widget and checkout birthday
 * options share one unified settings screen and Mailchimp merge-tag pipeline.
 *
 * @package Amelia_WC_Booking_Flow
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class AWBF_Checkout {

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
	 * Whether the active WooCommerce cart contains at least one Amelia booking (appointment, event, or package).
	 */
	public static function cart_has_amelia_booking(): bool {
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return false;
		}

		foreach ( WC()->cart->get_cart() as $item ) {
			if ( ! empty( $item['ameliabooking'] ) && is_array( $item['ameliabooking'] ) ) {
				return true;
			}
		}

		return false;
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
