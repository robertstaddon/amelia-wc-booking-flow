<?php
/**
 * Plugin settings storage and typed accessors.
 *
 * @package Amelia_WC_Booking_Flow
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class AWBF_Settings {

	public const OPTION_KEY = 'awbf_settings';

	/** @var array<string,mixed>|null */
	private static ?array $cache = null;

	/**
	 * Default option values.
	 *
	 * @return array<string,mixed>
	 */
	public static function defaults(): array {
		return array(
			// Pages (0 = unset; never hardcode slugs).
			'start_page_id'                 => 0,
			'sessions_page_id'              => 0,
			'time_page_id'                  => 0,
			'my_appointments_url'           => '',

			// Intro offers.
			'intro_category_id'             => 0,
			'intro_visibility'              => 'first_time', // first_time | everyone | off
			'intro_compare_map'             => array(),      // [ intro_service_id => regular_service_id ]

			// Sessions & packs.
			'excluded_category_ids'         => array(),
			'enable_packs'                  => 1,
			'review_quote'                  => '',
			'review_author'                 => '',

			// Time screen.
			'timezone_label'                => '',

			// Auth / OTP / Guest mode.
			'allow_guest_booking'           => 0,
			'otp_expiry_minutes'            => 10,
			'otp_cooldown_seconds'          => 60,
			'otp_max_attempts'              => 5,
			'otp_lockout_minutes'           => 15,
			'otp_max_sends_per_ip_hour'     => 40,
			'otp_max_sends_per_email_hour'  => 6,
			'otp_email_subject'             => __( 'Your {site_name} login code: {code}', 'amelia-wc-booking-flow' ),
			'otp_email_body'                => __( "Hi {first_name},\n\nYour 6-digit verification code is:\n\n{code}\n\nThis code expires in {expiry_minutes} minutes. If you didn't request it, you can safely ignore this email.\n\n— {site_name}", 'amelia-wc-booking-flow' ),
			'mailchimp_step1_transactional' => 1,

			// Optional Checkout Birthday (Month + Day).
			'checkout_birthday_enabled'     => 0,
			'checkout_birthday_promo_text'  => __( 'Receive a special discount on your birthday', 'amelia-wc-booking-flow' ),
			'checkout_birthday_hide_saved'  => 1,
		);
	}

	/**
	 * Fetch all merged settings.
	 *
	 * @return array<string,mixed>
	 */
	public static function all(): array {
		if ( null === self::$cache ) {
			$saved       = get_option( self::OPTION_KEY, array() );
			$saved       = is_array( $saved ) ? $saved : array();
			self::$cache = wp_parse_args( $saved, self::defaults() );
		}

		return self::$cache;
	}

	/**
	 * Get a single setting value.
	 *
	 * @param string $key     Setting key.
	 * @param mixed  $default Optional fallback.
	 * @return mixed
	 */
	public static function get( string $key, $default = null ) {
		$all = self::all();
		if ( array_key_exists( $key, $all ) ) {
			return $all[ $key ];
		}
		return $default;
	}

	/**
	 * Persist sanitized settings.
	 *
	 * @param array<string,mixed> $values Sanitized values.
	 */
	public static function save( array $values ): void {
		$merged = wp_parse_args( $values, self::defaults() );
		update_option( self::OPTION_KEY, $merged, false );
		self::$cache = $merged;
	}

	/**
	 * Clear in-memory cache.
	 */
	public static function flush_cache(): void {
		self::$cache = null;
	}

	/**
	 * Resolved URL for the Start / Login page (empty if not configured).
	 */
	public static function start_page_url(): string {
		return self::page_url( (int) self::get( 'start_page_id', 0 ) );
	}

	/**
	 * Resolved URL for the Choose Session page (empty if not configured).
	 */
	public static function sessions_page_url(): string {
		return self::page_url( (int) self::get( 'sessions_page_id', 0 ) );
	}

	/**
	 * Resolved URL for the Pick a Time page (empty if not configured).
	 */
	public static function time_page_url(): string {
		return self::page_url( (int) self::get( 'time_page_id', 0 ) );
	}

	/**
	 * Resolved URL for My Appointments / customer panel.
	 */
	public static function my_appointments_url(): string {
		$url = trim( (string) self::get( 'my_appointments_url', '' ) );
		return '' !== $url ? esc_url_raw( $url ) : '';
	}

	/**
	 * Configured Intro Offers Amelia category ID (0 = none configured).
	 */
	public static function intro_category_id(): int {
		return max( 0, (int) self::get( 'intro_category_id', 0 ) );
	}

	/**
	 * Intro visibility mode: first_time | everyone | off.
	 */
	public static function intro_visibility(): string {
		$val = (string) self::get( 'intro_visibility', 'first_time' );
		return in_array( $val, array( 'first_time', 'everyone', 'off' ), true ) ? $val : 'first_time';
	}

	/**
	 * Map of intro service ID => regular comparison service ID.
	 *
	 * @return array<int,int>
	 */
	public static function intro_compare_map(): array {
		$raw = self::get( 'intro_compare_map', array() );
		if ( ! is_array( $raw ) ) {
			return array();
		}

		$map = array();
		foreach ( $raw as $intro_id => $regular_id ) {
			$i = (int) $intro_id;
			$r = (int) $regular_id;
			if ( $i > 0 && $r > 0 ) {
				$map[ $i ] = $r;
			}
		}
		return $map;
	}

	/**
	 * Category IDs excluded from "Or choose any session".
	 *
	 * @return int[]
	 */
	public static function excluded_category_ids(): array {
		$raw = self::get( 'excluded_category_ids', array() );
		if ( ! is_array( $raw ) ) {
			return array();
		}

		$ids = array_values( array_unique( array_filter( array_map( 'intval', $raw ), static fn( int $id ): bool => $id > 0 ) ) );
		return $ids;
	}

	/**
	 * Whether session packs are enabled on Choose Session.
	 */
	public static function packs_enabled(): bool {
		return 1 === (int) self::get( 'enable_packs', 1 );
	}

	/**
	 * Whether logged-out visitors can book without logging in first.
	 */
	public static function allow_guest_booking(): bool {
		return 1 === (int) self::get( 'allow_guest_booking', 0 );
	}

	/**
	 * Whether Step 1 syncs new guests to Mailchimp as transactional contacts.
	 */
	public static function mailchimp_step1_transactional_enabled(): bool {
		return 1 === (int) self::get( 'mailchimp_step1_transactional', 1 );
	}

	/**
	 * Whether Month + Day birthday fields are enabled on Block Checkout.
	 */
	public static function checkout_birthday_enabled(): bool {
		return 1 === (int) self::get( 'checkout_birthday_enabled', 0 );
	}

	/**
	 * Whether to hide the checkout birthday fields if customer already has a birthday saved.
	 */
	public static function checkout_birthday_hide_saved(): bool {
		return 1 === (int) self::get( 'checkout_birthday_hide_saved', 1 );
	}

	/**
	 * Custom promo text shown above the checkout birthday dropdowns.
	 */
	public static function checkout_birthday_promo_text(): string {
		$text = trim( (string) self::get( 'checkout_birthday_promo_text', '' ) );
		return '' !== $text ? $text : __( 'Receive a special discount on your birthday', 'amelia-wc-booking-flow' );
	}

	/**
	 * Display label for the booking timezone (defaults to WordPress timezone name).
	 */
	public static function timezone_label(): string {
		$custom = trim( (string) self::get( 'timezone_label', '' ) );
		if ( '' !== $custom ) {
			return $custom;
		}
		$tz = wp_timezone_string();
		return '' !== $tz ? $tz : 'UTC';
	}

	/**
	 * Resolve a WP page permalink safely.
	 */
	private static function page_url( int $page_id ): string {
		if ( $page_id <= 0 ) {
			return '';
		}
		$url = get_permalink( $page_id );
		return is_string( $url ) ? $url : '';
	}
}
