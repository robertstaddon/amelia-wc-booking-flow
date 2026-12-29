<?php
/**
 * Step 1 Start / Login: account creation, 6-digit hashed email OTP, password login,
 * staff capability guard, User Switching helper, and Mailchimp Step-1 transactional sync.
 *
 * @package Amelia_WC_Booking_Flow
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class AWBF_Auth {

	private const OTP_PREFIX       = 'awbf_otp_';
	private const COOLDOWN_PREFIX  = 'awbf_otp_cd_';
	private const LOCK_PREFIX      = 'awbf_otp_lock_';
	private const IP_SEND_PREFIX   = 'awbf_otp_ip_';
	private const MAIL_SEND_PREFIX = 'awbf_otp_em_';
	private const PWD_LOCK_PREFIX  = 'awbf_pwd_lock_';

	/**
	 * Detect the real visitor IP (Cloudflare-aware).
	 */
	public static function get_visitor_ip(): string {
		$candidates = array();
		if ( ! empty( $_SERVER['HTTP_CF_CONNECTING_IP'] ) ) {
			$candidates[] = trim( (string) wp_unslash( $_SERVER['HTTP_CF_CONNECTING_IP'] ) );
		}
		if ( ! empty( $_SERVER['REMOTE_ADDR'] ) ) {
			$candidates[] = trim( (string) wp_unslash( $_SERVER['REMOTE_ADDR'] ) );
		}

		foreach ( $candidates as $ip ) {
			if ( filter_var( $ip, FILTER_VALIDATE_IP ) ) {
				return $ip;
			}
		}

		return '0.0.0.0';
	}

	/**
	 * Whether a WordPress user is staff/privileged and must NEVER log in with a passwordless OTP.
	 *
	 * Protects accounts like `staff@libertyvillelongevity.com` that hold both
	 * `wpamelia-manager` and `customer` roles.
	 */
	public static function is_privileged_user( \WP_User $user ): bool {
		$elevated_caps = array(
			'amelia_read_others_appointments',
			'amelia_read_others_customers',
			'amelia_read_customers',
			'amelia_write_appointments',
			'amelia_read_settings',
			'edit_posts',
			'manage_woocommerce',
			'edit_shop_orders',
			'manage_options',
			'edit_users',
		);

		foreach ( $elevated_caps as $cap ) {
			if ( user_can( $user, $cap ) ) {
				return true;
			}
		}

		$allowed_roles = (array) apply_filters( 'awbf_otp_allowed_roles', array( 'customer', 'subscriber', 'wpamelia-customer' ) );
		foreach ( (array) $user->roles as $role ) {
			if ( ! in_array( $role, $allowed_roles, true ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Whether the currently logged-in user is studio staff.
	 */
	public static function current_user_is_staff(): bool {
		if ( ! is_user_logged_in() ) {
			return false;
		}
		$user = wp_get_current_user();
		return $user instanceof \WP_User && $user->ID > 0 && self::is_privileged_user( $user );
	}

	/**
	 * Step 1a: Identify guest by First Name + Email.
	 *
	 * @param string $first_name Guest first name.
	 * @param string $email      Guest email address.
	 * @param int    $service_id Optional pre-selected Amelia service ID.
	 * @param int    $package_id Optional pre-selected Amelia package ID.
	 * @return array<string,mixed>
	 */
	public static function identify( string $first_name, string $email, int $service_id = 0, int $package_id = 0 ): array {
		$first_name = sanitize_text_field( trim( $first_name ) );
		$email      = strtolower( sanitize_email( trim( $email ) ) );

		if ( '' === $first_name ) {
			return array(
				'ok'      => false,
				'message' => __( 'Please enter your first name.', 'amelia-wc-booking-flow' ),
			);
		}

		if ( '' === $email || ! is_email( $email ) ) {
			return array(
				'ok'      => false,
				'message' => __( 'Please enter a valid email address.', 'amelia-wc-booking-flow' ),
			);
		}

		$redirect_url = self::resolve_next_url( $service_id, $package_id, $email );

		// Logged-in Staff workflow: find or create customer, then offer User Switching link.
		if ( self::current_user_is_staff() ) {
			return self::handle_staff_identify( $first_name, $email, $redirect_url );
		}

		$wp_user         = get_user_by( 'email', $email );
		$amelia_customer = AWBF_Amelia::get_customer_by_email( $email );

		// Brand-new guest: create WP customer, send standard WP welcome email, log in, sync Mailchimp transactional.
		if ( ! $wp_user && ! $amelia_customer ) {
			$created = self::create_customer_account( $first_name, $email );
			if ( is_wp_error( $created ) ) {
				return array(
					'ok'      => false,
					'message' => $created->get_error_message(),
				);
			}

			self::log_in_user( $created );
			self::maybe_sync_mailchimp_transactional( $email, $first_name );

			do_action( 'awbf_guest_started', $created, true, $service_id, $package_id );

			return array(
				'ok'           => true,
				'status'       => 'logged_in',
				'first_name'   => $first_name,
				'redirect_url' => $redirect_url,
			);
		}

		// Privileged WP account (staff/admin): require password, never send OTP.
		if ( $wp_user instanceof \WP_User && self::is_privileged_user( $wp_user ) ) {
			return array(
				'ok'                => true,
				'status'            => 'password_only',
				'email'             => $email,
				'has_password'      => true,
				'lost_password_url' => wp_lostpassword_url( $redirect_url ),
				'message'           => __( 'Staff accounts must sign in with a password.', 'amelia-wc-booking-flow' ),
			);
		}

		// Returning customer (existing WP user or unlinked Amelia customer): auto-send 6-digit OTP.
		$display_name = $wp_user instanceof \WP_User && '' !== $wp_user->first_name
			? (string) $wp_user->first_name
			: $first_name;

		$send_result = self::send_otp( $email, $display_name );
		if ( ! $send_result['ok'] ) {
			return array(
				'ok'                => false,
				'status'            => 'otp_send_failed',
				'email'             => $email,
				'has_password'      => $wp_user instanceof \WP_User,
				'lost_password_url' => wp_lostpassword_url( $redirect_url ),
				'message'           => $send_result['message'],
			);
		}

		return array(
			'ok'                => true,
			'status'            => 'otp_sent',
			'email'             => $email,
			'first_name'        => $display_name,
			'has_password'      => $wp_user instanceof \WP_User,
			'cooldown'          => (int) $send_result['cooldown'],
			'lost_password_url' => wp_lostpassword_url( $redirect_url ),
			'message'           => $send_result['message'],
		);
	}

	/**
	 * Verify a 6-digit OTP and log the returning customer in.
	 *
	 * @return array<string,mixed>
	 */
	public static function verify_otp( string $email, string $code, string $first_name = '', int $service_id = 0, int $package_id = 0 ): array {
		$email      = strtolower( sanitize_email( trim( $email ) ) );
		$code       = preg_replace( '/\D+/', '', $code ) ?? '';
		$first_name = sanitize_text_field( trim( $first_name ) );

		if ( '' === $email || ! is_email( $email ) ) {
			return array(
				'ok'      => false,
				'message' => __( 'Please enter a valid email address.', 'amelia-wc-booking-flow' ),
			);
		}

		if ( 6 !== strlen( $code ) ) {
			return array(
				'ok'      => false,
				'message' => __( 'Please enter the 6-digit code from your email.', 'amelia-wc-booking-flow' ),
			);
		}

		$lock_key = self::LOCK_PREFIX . self::hash_key( $email );
		if ( get_transient( $lock_key ) ) {
			return array(
				'ok'      => false,
				'message' => __( 'Too many incorrect codes. Please wait 15 minutes or use your password instead.', 'amelia-wc-booking-flow' ),
			);
		}

		$wp_user = get_user_by( 'email', $email );
		if ( $wp_user instanceof \WP_User && self::is_privileged_user( $wp_user ) ) {
			return array(
				'ok'      => false,
				'message' => __( 'Staff accounts must sign in with a password.', 'amelia-wc-booking-flow' ),
			);
		}

		$otp_key = self::OTP_PREFIX . self::hash_key( $email );
		$record  = get_transient( $otp_key );
		if ( ! is_array( $record ) || empty( $record['hash'] ) || (int) ( $record['expires'] ?? 0 ) < time() ) {
			return array(
				'ok'      => false,
				'message' => __( 'That code has expired. Please request a new code.', 'amelia-wc-booking-flow' ),
			);
		}

		if ( ! wp_check_password( $code, (string) $record['hash'] ) ) {
			$attempts     = (int) ( $record['attempts'] ?? 0 ) + 1;
			$max_attempts = max( 3, (int) AWBF_Settings::get( 'otp_max_attempts', 5 ) );

			if ( $attempts >= $max_attempts ) {
				delete_transient( $otp_key );
				$lock_minutes = max( 5, (int) AWBF_Settings::get( 'otp_lockout_minutes', 15 ) );
				set_transient( $lock_key, 1, $lock_minutes * MINUTE_IN_SECONDS );

				return array(
					'ok'      => false,
					'message' => __( 'Too many incorrect codes. Please wait 15 minutes or use your password instead.', 'amelia-wc-booking-flow' ),
				);
			}

			$record['attempts'] = $attempts;
			$ttl                = max( 60, (int) $record['expires'] - time() );
			set_transient( $otp_key, $record, $ttl );

			return array(
				'ok'      => false,
				'message' => __( 'That code did not match. Please double-check and try again.', 'amelia-wc-booking-flow' ),
			);
		}

		// Valid code — invalidate immediately (single-use).
		delete_transient( $otp_key );

		$is_new_wp = false;
		if ( ! $wp_user instanceof \WP_User ) {
			// Amelia-only fallback: now that email ownership is verified, create & link WP customer.
			$amelia_customer = AWBF_Amelia::get_customer_by_email( $email );
			$fallback_name   = '' !== $first_name
				? $first_name
				: ( $amelia_customer ? (string) ( $amelia_customer['firstName'] ?? '' ) : '' );
			$created         = self::create_customer_account( '' !== $fallback_name ? $fallback_name : 'Guest', $email );
			if ( is_wp_error( $created ) ) {
				return array(
					'ok'      => false,
					'message' => $created->get_error_message(),
				);
			}
			$wp_user   = $created;
			$is_new_wp = true;
		}

		self::log_in_user( $wp_user );
		do_action( 'awbf_guest_started', $wp_user, $is_new_wp, $service_id, $package_id );

		$redirect_url = self::resolve_next_url( $service_id, $package_id, $email );

		return array(
			'ok'           => true,
			'status'       => 'logged_in',
			'first_name'   => (string) $wp_user->first_name,
			'redirect_url' => $redirect_url,
		);
	}

	/**
	 * Resend a 6-digit OTP to an existing customer email.
	 *
	 * @return array<string,mixed>
	 */
	public static function resend_otp( string $email, string $first_name = '' ): array {
		$email = strtolower( sanitize_email( trim( $email ) ) );
		if ( '' === $email || ! is_email( $email ) ) {
			return array(
				'ok'      => false,
				'message' => __( 'Please enter a valid email address.', 'amelia-wc-booking-flow' ),
			);
		}

		$wp_user         = get_user_by( 'email', $email );
		$amelia_customer = AWBF_Amelia::get_customer_by_email( $email );

		if ( ! $wp_user && ! $amelia_customer ) {
			return array(
				'ok'      => false,
				'message' => __( 'Please start again with your name and email.', 'amelia-wc-booking-flow' ),
			);
		}

		if ( $wp_user instanceof \WP_User && self::is_privileged_user( $wp_user ) ) {
			return array(
				'ok'      => false,
				'message' => __( 'Staff accounts must sign in with a password.', 'amelia-wc-booking-flow' ),
			);
		}

		$display_name = $wp_user instanceof \WP_User && '' !== $wp_user->first_name
			? (string) $wp_user->first_name
			: sanitize_text_field( trim( $first_name ) );

		return self::send_otp( $email, $display_name );
	}

	/**
	 * Authenticate an existing WordPress user via password fallback.
	 *
	 * @return array<string,mixed>
	 */
	public static function password_login( string $email, string $password, int $service_id = 0, int $package_id = 0 ): array {
		$email = strtolower( sanitize_email( trim( $email ) ) );
		if ( '' === $email || ! is_email( $email ) || '' === $password ) {
			return array(
				'ok'      => false,
				'message' => __( 'Please enter your email and password.', 'amelia-wc-booking-flow' ),
			);
		}

		$lock_key = self::PWD_LOCK_PREFIX . self::hash_key( $email . '|' . self::get_visitor_ip() );
		$tries    = (int) get_transient( $lock_key );
		if ( $tries >= 5 ) {
			return array(
				'ok'      => false,
				'message' => __( 'Too many password attempts. Please wait 15 minutes or use a 6-digit email code.', 'amelia-wc-booking-flow' ),
			);
		}

		$wp_user = get_user_by( 'email', $email );
		if ( ! $wp_user instanceof \WP_User ) {
			set_transient( $lock_key, $tries + 1, 15 * MINUTE_IN_SECONDS );
			return array(
				'ok'      => false,
				'message' => __( 'Incorrect email or password.', 'amelia-wc-booking-flow' ),
			);
		}

		$authenticated = wp_authenticate( $wp_user->user_login, $password );
		if ( is_wp_error( $authenticated ) || ! $authenticated instanceof \WP_User ) {
			set_transient( $lock_key, $tries + 1, 15 * MINUTE_IN_SECONDS );
			return array(
				'ok'      => false,
				'message' => __( 'Incorrect email or password.', 'amelia-wc-booking-flow' ),
			);
		}

		delete_transient( $lock_key );
		self::log_in_user( $authenticated );
		do_action( 'awbf_guest_started', $authenticated, false, $service_id, $package_id );

		$redirect_url = self::resolve_next_url( $service_id, $package_id, $email );

		return array(
			'ok'           => true,
			'status'       => 'logged_in',
			'first_name'   => (string) $authenticated->first_name,
			'redirect_url' => $redirect_url,
		);
	}

	/**
	 * Build the destination URL after Step 1 completes.
	 */
	public static function resolve_next_url( int $service_id, int $package_id, string $email = '' ): string {
		$sessions_url = AWBF_Settings::sessions_page_url();
		$time_url     = AWBF_Settings::time_page_url();

		if ( $service_id > 0 && '' !== $time_url ) {
			// If an ineligible returning customer pre-selected an intro offer, route to Choose Session cleanly.
			if ( AWBF_Offers::is_intro_offer_service( $service_id ) && '' !== $email && ! AWBF_Offers::is_eligible( $email ) ) {
				if ( '' !== $sessions_url ) {
					$regular_id = AWBF_Offers::paired_regular_service_id( $service_id );
					$args       = array( 'awbf_notice' => 'intro_ineligible' );
					if ( $regular_id > 0 ) {
						$args['awbf_selected'] = $regular_id;
					}
					return add_query_arg( $args, $sessions_url );
				}
			}

			return add_query_arg( array( 'awbf_service' => $service_id ), $time_url );
		}

		if ( $package_id > 0 && '' !== $time_url ) {
			return add_query_arg( array( 'awbf_package' => $package_id ), $time_url );
		}

		if ( '' !== $sessions_url ) {
			return $sessions_url;
		}

		return home_url( '/' );
	}

	/**
	 * Handle Step 1 when a studio staff member is logged in at the front desk.
	 *
	 * @return array<string,mixed>
	 */
	private static function handle_staff_identify( string $first_name, string $email, string $redirect_url ): array {
		$wp_user = get_user_by( 'email', $email );
		$created = false;

		if ( ! $wp_user instanceof \WP_User ) {
			$result = self::create_customer_account( $first_name, $email );
			if ( is_wp_error( $result ) ) {
				return array(
					'ok'      => false,
					'message' => $result->get_error_message(),
				);
			}
			$wp_user = $result;
			$created = true;
			self::maybe_sync_mailchimp_transactional( $email, $first_name );
		}

		if ( self::is_privileged_user( $wp_user ) ) {
			return array(
				'ok'      => false,
				'message' => __( 'That email belongs to a staff or admin account. Please enter the guest\'s email address.', 'amelia-wc-booking-flow' ),
			);
		}

		$guest_name = trim( $wp_user->first_name . ' ' . $wp_user->last_name );
		if ( '' === $guest_name ) {
			$guest_name = $first_name;
		}

		$switch_url = '';
		if ( class_exists( 'user_switching' ) && method_exists( 'user_switching', 'maybe_switch_url' ) ) {
			$raw_url = \user_switching::maybe_switch_url( $wp_user );
			if ( is_string( $raw_url ) && '' !== $raw_url ) {
				// wp_nonce_url() HTML-encodes '&' as '&amp;'; decode for JSON/JS navigation.
				$decoded_url = html_entity_decode( $raw_url, ENT_QUOTES, 'UTF-8' );
				$switch_url  = add_query_arg( 'redirect_to', $redirect_url, $decoded_url );
			}
		}

		if ( '' === $switch_url ) {
			return array(
				'ok'           => true,
				'status'       => 'staff_no_switch',
				'guest_name'   => $guest_name,
				'created'      => $created,
				'redirect_url' => $redirect_url,
				'message'      => $created
					? sprintf(
						/* translators: %s: guest name */
						__( 'Customer account created for %s. Enable customer switching in Amelia -> Customer Link (with User Switching active) to book directly as this guest.', 'amelia-wc-booking-flow' ),
						$guest_name
					)
					: sprintf(
						/* translators: %s: guest name */
						__( 'Found customer %s. Enable customer switching in Amelia -> Customer Link (with User Switching active) to switch into their account.', 'amelia-wc-booking-flow' ),
						$guest_name
					),
			);
		}

		return array(
			'ok'         => true,
			'status'     => 'staff_switch',
			'guest_name' => $guest_name,
			'email'      => $email,
			'created'    => $created,
			'switch_url' => $switch_url,
			'message'    => $created
				? sprintf(
					/* translators: %s: guest name */
					__( 'Account created for %s. Click below to switch into their account and continue booking.', 'amelia-wc-booking-flow' ),
					$guest_name
				)
				: sprintf(
					/* translators: %s: guest name */
					__( 'Found existing customer %s. Click below to switch into their account and continue booking.', 'amelia-wc-booking-flow' ),
					$guest_name
				),
		);
	}

	/**
	 * Create a WordPress customer account with a random password and send the standard WP new-user email.
	 *
	 * @return \WP_User|\WP_Error
	 */
	private static function create_customer_account( string $first_name, string $email ) {
		$username = sanitize_user( $email, true );
		if ( '' === $username || username_exists( $username ) ) {
			$base = sanitize_user( strtok( $email, '@' ) ?: 'guest', true );
			$base = '' !== $base ? $base : 'guest';
			$n    = 1;
			do {
				$username = $base . $n;
				$n++;
			} while ( username_exists( $username ) );
		}

		$password = wp_generate_password( 24, true, false );
		$user_id  = wp_insert_user(
			array(
				'user_login'   => $username,
				'user_email'   => $email,
				'user_pass'    => $password,
				'first_name'   => $first_name,
				'display_name' => $first_name,
				'role'         => 'customer',
			)
		);

		if ( is_wp_error( $user_id ) ) {
			return $user_id;
		}

		update_user_meta( (int) $user_id, 'billing_first_name', $first_name );
		update_user_meta( (int) $user_id, 'billing_email', $email );

		// Send WordPress's standard new-user email (includes optional set-password link).
		if ( function_exists( 'wp_new_user_notification' ) ) {
			wp_new_user_notification( (int) $user_id, null, 'user' );
		}

		$user = get_user_by( 'id', (int) $user_id );
		if ( ! $user instanceof \WP_User ) {
			return new \WP_Error( 'awbf_user_missing', __( 'Unable to load newly created account.', 'amelia-wc-booking-flow' ) );
		}

		return $user;
	}

	/**
	 * Authenticate the WordPress session cleanly and migrate WooCommerce session if active.
	 */
	private static function log_in_user( \WP_User $user ): void {
		wp_set_current_user( $user->ID, $user->user_login );
		wp_set_auth_cookie( $user->ID, true, is_ssl() );
		do_action( 'wp_login', $user->user_login, $user );
	}

	/**
	 * Generate, store (hashed), rate-limit, and email a 6-digit OTP.
	 *
	 * @return array<string,mixed>
	 */
	private static function send_otp( string $email, string $first_name ): array {
		$lock_key = self::LOCK_PREFIX . self::hash_key( $email );
		if ( get_transient( $lock_key ) ) {
			return array(
				'ok'      => false,
				'message' => __( 'Too many verification attempts. Please wait 15 minutes or use your password instead.', 'amelia-wc-booking-flow' ),
			);
		}

		$cd_key = self::COOLDOWN_PREFIX . self::hash_key( $email );
		$cd_end = (int) get_transient( $cd_key );
		if ( $cd_end > time() ) {
			$wait = $cd_end - time();
			return array(
				'ok'       => false,
				'cooldown' => $wait,
				'message'  => sprintf(
					/* translators: %d: seconds remaining */
					__( 'Please wait %d seconds before requesting another code.', 'amelia-wc-booking-flow' ),
					$wait
				),
			);
		}

		// Per-IP hourly send limit (generous for studio Wi-Fi, protects against abuse).
		$ip_key   = self::IP_SEND_PREFIX . self::hash_key( self::get_visitor_ip() );
		$ip_count = (int) get_transient( $ip_key );
		$ip_limit = max( 10, (int) AWBF_Settings::get( 'otp_max_sends_per_ip_hour', 40 ) );
		if ( $ip_count >= $ip_limit ) {
			return array(
				'ok'      => false,
				'message' => __( 'Too many verification code requests from this network. Please try again later or use your password.', 'amelia-wc-booking-flow' ),
			);
		}

		// Per-email hourly send limit.
		$em_key   = self::MAIL_SEND_PREFIX . self::hash_key( $email );
		$em_count = (int) get_transient( $em_key );
		$em_limit = max( 3, (int) AWBF_Settings::get( 'otp_max_sends_per_email_hour', 6 ) );
		if ( $em_count >= $em_limit ) {
			return array(
				'ok'      => false,
				'message' => __( 'Too many codes sent to this email address. Please check your inbox or use your password.', 'amelia-wc-booking-flow' ),
			);
		}

		try {
			$code = str_pad( (string) random_int( 0, 999999 ), 6, '0', STR_PAD_LEFT );
		} catch ( \Throwable $e ) {
			$code = str_pad( (string) wp_rand( 0, 999999 ), 6, '0', STR_PAD_LEFT );
		}

		$expiry_min = max( 3, min( 60, (int) AWBF_Settings::get( 'otp_expiry_minutes', 10 ) ) );
		$cooldown   = max( 15, min( 300, (int) AWBF_Settings::get( 'otp_cooldown_seconds', 60 ) ) );
		$site_name  = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );

		$replacements = array(
			'{code}'           => $code,
			'{first_name}'     => '' !== $first_name ? $first_name : __( 'there', 'amelia-wc-booking-flow' ),
			'{site_name}'      => $site_name,
			'{expiry_minutes}' => (string) $expiry_min,
		);

		$subject = strtr( (string) AWBF_Settings::get( 'otp_email_subject' ), $replacements );
		$body    = strtr( (string) AWBF_Settings::get( 'otp_email_body' ), $replacements );

		$sent = wp_mail( $email, $subject, $body );
		if ( ! $sent ) {
			return array(
				'ok'      => false,
				'message' => __( 'We could not send your verification code right now. Please try again or use your password.', 'amelia-wc-booking-flow' ),
			);
		}

		$otp_key = self::OTP_PREFIX . self::hash_key( $email );
		set_transient(
			$otp_key,
			array(
				'hash'     => wp_hash_password( $code ),
				'expires'  => time() + ( $expiry_min * MINUTE_IN_SECONDS ),
				'attempts' => 0,
			),
			$expiry_min * MINUTE_IN_SECONDS
		);

		set_transient( $cd_key, time() + $cooldown, $cooldown );
		set_transient( $ip_key, $ip_count + 1, HOUR_IN_SECONDS );
		set_transient( $em_key, $em_count + 1, HOUR_IN_SECONDS );

		return array(
			'ok'       => true,
			'cooldown' => $cooldown,
			'message'  => sprintf(
				/* translators: %s: guest email */
				__( 'We sent a 6-digit code to %s.', 'amelia-wc-booking-flow' ),
				$email
			),
		);
	}

	/**
	 * Optionally sync a new guest to Mailchimp as a transactional (non-subscribed) contact.
	 * Never downgrades an already-subscribed contact.
	 */
	public static function maybe_sync_mailchimp_transactional( string $email, string $first_name ): void {
		if ( ! AWBF_Settings::mailchimp_step1_transactional_enabled() ) {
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

			// Do not downgrade someone who is already subscribed.
			if ( function_exists( 'mailchimp_get_subscriber_status' ) ) {
				$status = mailchimp_get_subscriber_status( $email );
				if ( is_array( $status ) && isset( $status['value'] ) ) {
					$status = $status['value'];
				}
				if ( 'subscribed' === $status ) {
					return;
				}
			}

			$merge_fields = '' !== $first_name ? array( 'FNAME' => $first_name ) : array();
			$api->update( $list_id, $email, 'transactional', $merge_fields, null, null );
		} catch ( \Throwable $e ) {
			if ( function_exists( 'wc_get_logger' ) ) {
				wc_get_logger()->warning(
					'AWBF Mailchimp Step-1 transactional sync failed: ' . $e->getMessage(),
					array( 'source' => 'amelia-wc-booking-flow' )
				);
			}
		}
	}

	/**
	 * Hash a transient key safely without exposing PII in option names.
	 */
	private static function hash_key( string $value ): string {
		return substr( hash_hmac( 'sha256', strtolower( $value ), wp_salt( 'auth' ) ), 0, 24 );
	}
}
