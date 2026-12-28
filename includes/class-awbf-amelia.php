<?php
/**
 * Amelia data boundary: the sole class that reads Amelia tables, settings, and API formats.
 *
 * @package Amelia_WC_Booking_Flow
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class AWBF_Amelia {

	/**
	 * Return prefixed Amelia table name.
	 */
	public static function table( string $suffix ): string {
		global $wpdb;
		return $wpdb->prefix . 'amelia_' . $suffix;
	}

	/**
	 * Whether an Amelia table exists.
	 */
	public static function table_exists( string $suffix ): bool {
		global $wpdb;
		$table = self::table( $suffix );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$found = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) );
		return $found === $table;
	}

	/**
	 * Detect Amelia's admin top-level menu slug (white-label safe).
	 */
	public static function admin_parent_menu_slug(): string {
		global $menu;
		if ( is_array( $menu ) ) {
			foreach ( $menu as $item ) {
				if ( isset( $item[2] ) && 'amelia' === $item[2] ) {
					return 'amelia';
				}
			}
			foreach ( $menu as $item ) {
				if ( isset( $item[2] ) && is_string( $item[2] ) && 0 === strpos( $item[2], 'wpamelia' ) ) {
					return $item[2];
				}
			}
		}
		return 'amelia';
	}

	/**
	 * Read decoded Amelia plugin settings option.
	 *
	 * @return array<string,mixed>
	 */
	public static function settings(): array {
		$raw = get_option( 'amelia_settings', '' );
		if ( ! is_string( $raw ) || '' === $raw ) {
			return array();
		}
		$decoded = json_decode( $raw, true );
		return is_array( $decoded ) ? $decoded : array();
	}

	/**
	 * Fetch all categories ordered by Amelia position.
	 *
	 * @param bool $include_hidden Whether to include hidden categories (for admin selectors).
	 * @return array<int,array<string,mixed>>
	 */
	public static function get_categories( bool $include_hidden = false ): array {
		global $wpdb;
		if ( ! self::table_exists( 'categories' ) ) {
			return array();
		}

		$table = self::table( 'categories' );
		$sql   = "SELECT id, name, status, position, pictureThumbPath, pictureFullPath FROM {$table}";
		if ( ! $include_hidden ) {
			$sql .= " WHERE status = 'visible'";
		}
		$sql .= ' ORDER BY position ASC, id ASC';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
		$rows = $wpdb->get_results( $sql, ARRAY_A );
		if ( ! is_array( $rows ) ) {
			return array();
		}

		return array_map(
			static function ( array $row ): array {
				return array(
					'id'       => (int) $row['id'],
					'name'     => (string) $row['name'],
					'status'   => (string) $row['status'],
					'position' => (int) $row['position'],
					'image'    => self::pick_image( $row ),
				);
			},
			$rows
		);
	}

	/**
	 * Fetch all services with their extras, providers, and locations.
	 *
	 * @param bool $include_hidden Whether to include hidden services (for admin selectors).
	 * @return array<int,array<string,mixed>> Keyed by service ID.
	 */
	public static function get_services( bool $include_hidden = false ): array {
		global $wpdb;
		if ( ! self::table_exists( 'services' ) ) {
			return array();
		}

		$services_table = self::table( 'services' );
		$sql            = "SELECT `id`, `name`, `description`, `color`, `price`, `status`, `categoryId`, `minCapacity`, `maxCapacity`, `duration`, `timeBefore`, `timeAfter`, `bringingAnyone`, `show`, `aggregatedPrice`, `position`, `pictureFullPath`, `pictureThumbPath`, `settings` FROM {$services_table}";
		if ( ! $include_hidden ) {
			$sql .= " WHERE status = 'visible'";
		}
		$sql .= ' ORDER BY position ASC, id ASC';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
		$rows = $wpdb->get_results( $sql, ARRAY_A );
		if ( ! is_array( $rows ) ) {
			return array();
		}

		$extras_by_service    = self::get_extras_by_service();
		$providers_by_service = self::get_providers_by_service();

		$services = array();
		foreach ( $rows as $row ) {
			$id = (int) $row['id'];
			$services[ $id ] = array(
				'id'              => $id,
				'name'            => (string) $row['name'],
				'description'     => wp_kses_post( (string) ( $row['description'] ?? '' ) ),
				'shortDesc'       => self::short_description( (string) ( $row['description'] ?? '' ) ),
				'price'           => (float) $row['price'],
				'status'          => (string) $row['status'],
				'show'            => (int) ( $row['show'] ?? 1 ),
				'categoryId'      => (int) $row['categoryId'],
				'minCapacity'     => max( 1, (int) ( $row['minCapacity'] ?? 1 ) ),
				'maxCapacity'     => max( 1, (int) ( $row['maxCapacity'] ?? 1 ) ),
				'duration'        => (int) $row['duration'],
				'durationLabel'   => self::format_duration( (int) $row['duration'] ),
				'bringingAnyone'  => (bool) ( $row['bringingAnyone'] ?? false ),
				'aggregatedPrice' => (bool) ( $row['aggregatedPrice'] ?? true ),
				'position'        => (int) $row['position'],
				'image'           => self::pick_image( $row ),
				'extras'          => $extras_by_service[ $id ] ?? array(),
				'providerIds'     => $providers_by_service[ $id ] ?? array(),
			);
		}

		return $services;
	}

	/**
	 * Fetch a single visible service by ID.
	 *
	 * @return array<string,mixed>|null
	 */
	public static function get_service( int $service_id, bool $include_hidden = false ): ?array {
		if ( $service_id <= 0 ) {
			return null;
		}
		$services = self::get_services( $include_hidden );
		return $services[ $service_id ] ?? null;
	}

	/**
	 * Fetch all visible packages with their bookable service rules.
	 *
	 * @param bool $include_hidden Whether to include hidden packages.
	 * @return array<int,array<string,mixed>> Keyed by package ID.
	 */
	public static function get_packages( bool $include_hidden = false ): array {
		global $wpdb;
		if ( ! self::table_exists( 'packages' ) || ! self::table_exists( 'packages_to_services' ) ) {
			return array();
		}

		$pkg_table = self::table( 'packages' );
		$sql       = "SELECT id, name, description, color, price, status, pictureFullPath, pictureThumbPath, calculatedPrice, discount, position, durationCount, durationType, endDate, sharedCapacity, quantity FROM {$pkg_table}";
		if ( ! $include_hidden ) {
			$sql .= " WHERE status = 'visible'";
		}
		$sql .= ' ORDER BY position ASC, id ASC';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
		$rows = $wpdb->get_results( $sql, ARRAY_A );
		if ( ! is_array( $rows ) || array() === $rows ) {
			return array();
		}

		$services = self::get_services( true );
		$pts      = self::table( 'packages_to_services' );
		$ptp      = self::table( 'packages_services_to_providers' );
		$ptl      = self::table( 'packages_services_to_locations' );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
		$pts_rows = $wpdb->get_results( "SELECT id, packageId, serviceId, quantity, minimumScheduled, maximumScheduled, allowProviderSelection, position FROM {$pts} ORDER BY position ASC, id ASC", ARRAY_A );

		$prov_map = array();
		if ( self::table_exists( 'packages_services_to_providers' ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
			foreach ( (array) $wpdb->get_results( "SELECT packageServiceId, userId FROM {$ptp}", ARRAY_A ) as $pr ) {
				$prov_map[ (int) $pr['packageServiceId'] ][] = (int) $pr['userId'];
			}
		}

		$loc_map = array();
		if ( self::table_exists( 'packages_services_to_locations' ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
			foreach ( (array) $wpdb->get_results( "SELECT packageServiceId, locationId FROM {$ptl}", ARRAY_A ) as $lr ) {
				$loc_map[ (int) $lr['packageServiceId'] ][] = (int) $lr['locationId'];
			}
		}

		$bookables_by_pkg = array();
		foreach ( (array) $pts_rows as $pts_row ) {
			$pkg_id     = (int) $pts_row['packageId'];
			$service_id = (int) $pts_row['serviceId'];
			$ps_id      = (int) $pts_row['id'];
			$svc        = $services[ $service_id ] ?? null;

			$bookables_by_pkg[ $pkg_id ][] = array(
				'id'               => $ps_id,
				'serviceId'        => $service_id,
				'serviceName'      => $svc ? $svc['name'] : '',
				'categoryId'       => $svc ? $svc['categoryId'] : 0,
				'servicePrice'     => $svc ? $svc['price'] : 0.0,
				'duration'         => $svc ? $svc['duration'] : 0,
				'durationLabel'    => $svc ? $svc['durationLabel'] : '',
				'quantity'         => max( 1, (int) ( $pts_row['quantity'] ?? 1 ) ),
				'minimumScheduled' => max( 0, (int) ( $pts_row['minimumScheduled'] ?? 0 ) ),
				'maximumScheduled' => max( 0, (int) ( $pts_row['maximumScheduled'] ?? 0 ) ),
				'providerIds'      => $prov_map[ $ps_id ] ?? ( $svc ? $svc['providerIds'] : array() ),
				'locationIds'      => $loc_map[ $ps_id ] ?? array(),
			);
		}

		$packages = array();
		foreach ( $rows as $row ) {
			$id              = (int) $row['id'];
			$bookable        = $bookables_by_pkg[ $id ] ?? array();
			$shared_capacity = (bool) ( $row['sharedCapacity'] ?? false );
			$pkg_quantity    = max( 1, (int) ( $row['quantity'] ?? 1 ) );

			// Compute total sessions, regular total, effective price, per-session price, and % savings.
			$total_sessions = 0;
			$regular_total  = 0.0;
			if ( $shared_capacity ) {
				$total_sessions = $pkg_quantity;
				$first_price    = isset( $bookable[0] ) ? (float) $bookable[0]['servicePrice'] : 0.0;
				$regular_total  = $first_price * $total_sessions;
			} else {
				foreach ( $bookable as $b ) {
					$total_sessions += (int) $b['quantity'];
					$regular_total  += (float) $b['servicePrice'] * (int) $b['quantity'];
				}
			}

			$calculated_price = (bool) ( $row['calculatedPrice'] ?? true );
			$discount_pct     = (float) ( $row['discount'] ?? 0 );
			if ( $calculated_price && $regular_total > 0 ) {
				$final_price = round( $regular_total * ( 1 - ( $discount_pct / 100 ) ), 2 );
			} else {
				$final_price = round( (float) $row['price'], 2 );
			}

			$per_session = $total_sessions > 0 ? round( $final_price / $total_sessions, 2 ) : $final_price;
			$savings_pct = ( $regular_total > 0 && $final_price < $regular_total )
				? (int) round( ( ( $regular_total - $final_price ) / $regular_total ) * 100 )
				: (int) round( $discount_pct );

			$category_ids = array_values( array_unique( array_filter( array_column( $bookable, 'categoryId' ) ) ) );
			$service_ids  = array_values( array_unique( array_filter( array_column( $bookable, 'serviceId' ) ) ) );

			// Compute package-level scheduling bounds.
			$min_sched_total = 0;
			$max_sched_total = 0;
			if ( $shared_capacity ) {
				$min_sched_total = isset( $bookable[0] ) ? (int) $bookable[0]['minimumScheduled'] : 0;
				$max_sched_total = isset( $bookable[0] ) ? (int) $bookable[0]['maximumScheduled'] : 0;
				if ( $max_sched_total > $total_sessions ) {
					$max_sched_total = $total_sessions;
				}
			} else {
				foreach ( $bookable as $b ) {
					$min_sched_total += (int) $b['minimumScheduled'];
					$max_sched_total += min( (int) $b['maximumScheduled'], (int) $b['quantity'] );
				}
			}

			$image = self::pick_image( $row );
			if ( '' === $image && ! empty( $service_ids[0] ) && isset( $services[ $service_ids[0] ] ) ) {
				$image = $services[ $service_ids[0] ]['image'];
			}

			$packages[ $id ] = array(
				'id'               => $id,
				'name'             => (string) $row['name'],
				'description'      => wp_kses_post( (string) ( $row['description'] ?? '' ) ),
				'shortDesc'        => self::short_description( (string) ( $row['description'] ?? '' ) ),
				'price'            => $final_price,
				'regularPrice'     => round( $regular_total, 2 ),
				'perSessionPrice'  => $per_session,
				'savingsPercent'   => max( 0, $savings_pct ),
				'totalSessions'    => max( 1, $total_sessions ),
				'sharedCapacity'   => $shared_capacity,
				'quantity'         => $pkg_quantity,
				'minimumScheduled' => $min_sched_total,
				'maximumScheduled' => $max_sched_total,
				'status'           => (string) $row['status'],
				'position'         => (int) $row['position'],
				'image'            => $image,
				'categoryIds'      => $category_ids,
				'serviceIds'       => $service_ids,
				'bookable'         => $bookable,
				'durationCount'    => isset( $row['durationCount'] ) ? (int) $row['durationCount'] : null,
				'durationType'     => isset( $row['durationType'] ) ? (string) $row['durationType'] : null,
				'endDate'          => isset( $row['endDate'] ) ? (string) $row['endDate'] : null,
			);
		}

		return $packages;
	}

	/**
	 * Fetch a single package by ID.
	 *
	 * @return array<string,mixed>|null
	 */
	public static function get_package( int $package_id, bool $include_hidden = false ): ?array {
		if ( $package_id <= 0 ) {
			return null;
		}
		$packages = self::get_packages( $include_hidden );
		return $packages[ $package_id ] ?? null;
	}

	/**
	 * Look up an Amelia customer row by email (case-insensitive).
	 *
	 * @return array<string,mixed>|null
	 */
	public static function get_customer_by_email( string $email ): ?array {
		global $wpdb;
		$email = strtolower( trim( $email ) );
		if ( '' === $email || ! self::table_exists( 'users' ) ) {
			return null;
		}

		$table = self::table( 'users' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT id, externalId, firstName, lastName, email, phone, countryPhoneIso, birthday FROM {$table} WHERE type = 'customer' AND LOWER(email) = %s ORDER BY id ASC LIMIT 1",
				$email
			),
			ARRAY_A
		);

		return is_array( $row ) ? $row : null;
	}

	/**
	 * Look up an Amelia customer row by WordPress user ID.
	 *
	 * @return array<string,mixed>|null
	 */
	public static function get_customer_by_wp_user_id( int $wp_user_id ): ?array {
		global $wpdb;
		if ( $wp_user_id <= 0 || ! self::table_exists( 'users' ) ) {
			return null;
		}

		$table = self::table( 'users' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT id, externalId, firstName, lastName, email, phone, countryPhoneIso, birthday FROM {$table} WHERE type = 'customer' AND externalId = %d ORDER BY id ASC LIMIT 1",
				$wp_user_id
			),
			ARRAY_A
		);

		return is_array( $row ) ? $row : null;
	}

	/**
	 * Whether a customer has unused sessions in an active, non-expired Amelia package.
	 */
	public static function customer_has_active_package_credits( int $wp_user_id, string $email = '' ): bool {
		global $wpdb;
		if (
			! self::table_exists( 'users' )
			|| ! self::table_exists( 'packages_to_customers' )
			|| ! self::table_exists( 'packages_to_customers_to_services' )
		) {
			return false;
		}

		$customer = $wp_user_id > 0 ? self::get_customer_by_wp_user_id( $wp_user_id ) : null;
		if ( ! $customer && '' !== $email ) {
			$customer = self::get_customer_by_email( $email );
		}
		if ( ! $customer ) {
			return false;
		}

		$customer_id = (int) $customer['id'];
		$ptc         = self::table( 'packages_to_customers' );
		$ptcs        = self::table( 'packages_to_customers_to_services' );
		$cb          = self::table( 'customer_bookings' );
		$now_mysql   = current_time( 'mysql' );

		// Count active purchased package services where remaining slots > 0.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT ptcs.id, ptcs.bookingsCount,
					(SELECT COUNT(*) FROM {$cb} cb WHERE cb.packageCustomerServiceId = ptcs.id AND cb.status IN ('approved', 'pending', 'no-show')) AS usedCount
				 FROM {$ptc} ptc
				 INNER JOIN {$ptcs} ptcs ON ptcs.packageCustomerId = ptc.id
				 WHERE ptc.customerId = %d
				   AND ptc.status = 'approved'
				   AND (ptc.`end` IS NULL OR ptc.`end` = '' OR ptc.`end` >= %s)",
				$customer_id,
				$now_mysql
			),
			ARRAY_A
		);

		foreach ( (array) $rows as $r ) {
			if ( (int) $r['bookingsCount'] > (int) $r['usedCount'] ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Update Amelia customer's native birthday column (YYYY-MM-DD) when empty or requested.
	 */
	public static function update_customer_birthday( string $email, int $wp_user_id, string $ymd ): bool {
		global $wpdb;
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $ymd ) || ! self::table_exists( 'users' ) ) {
			return false;
		}

		$customer = $wp_user_id > 0 ? self::get_customer_by_wp_user_id( $wp_user_id ) : null;
		if ( ! $customer && '' !== $email ) {
			$customer = self::get_customer_by_email( $email );
		}
		if ( ! $customer ) {
			return false;
		}

		// Do not overwrite an existing full birthday (with real birth year) if already populated.
		$existing = trim( (string) ( $customer['birthday'] ?? '' ) );
		if ( '' !== $existing && '0000-00-00' !== $existing ) {
			return false;
		}

		$table = self::table( 'users' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$updated = $wpdb->update(
			$table,
			array( 'birthday' => $ymd ),
			array( 'id' => (int) $customer['id'] ),
			array( '%s' ),
			array( '%d' )
		);

		return false !== $updated;
	}

	/**
	 * Health check summary for the admin settings page.
	 *
	 * @return array<string,mixed>
	 */
	public static function health_check(): array {
		$categories = self::get_categories( false );
		$services   = self::get_services( false );
		$packages   = self::get_packages( false );
		$intro_cat  = AWBF_Settings::intro_category_id();
		$intro_cnt  = 0;

		if ( $intro_cat > 0 ) {
			foreach ( $services as $svc ) {
				if ( (int) $svc['categoryId'] === $intro_cat ) {
					$intro_cnt++;
				}
			}
		}

		return array(
			'amelia_version'   => defined( 'AMELIA_VERSION' ) ? (string) AMELIA_VERSION : 'unknown',
			'wc_version'       => defined( 'WC_VERSION' ) ? (string) WC_VERSION : 'unknown',
			'categories_count' => count( $categories ),
			'services_count'   => count( $services ),
			'packages_count'   => count( $packages ),
			'intro_count'      => $intro_cnt,
			'divi5_active'     => function_exists( 'et_builder_d5_enabled' ) && et_builder_d5_enabled(),
			'user_switching'   => class_exists( 'user_switching' ),
			'mailchimp_wc'     => function_exists( 'mailchimp_is_configured' ) && mailchimp_is_configured(),
			'visitor_ip'       => AWBF_Auth::get_visitor_ip(),
			'cf_header'        => ! empty( $_SERVER['HTTP_CF_CONNECTING_IP'] ),
		);
	}

	/**
	 * Fetch all service extras grouped by service ID.
	 *
	 * @return array<int,array<int,array<string,mixed>>>
	 */
	private static function get_extras_by_service(): array {
		global $wpdb;
		if ( ! self::table_exists( 'extras' ) ) {
			return array();
		}

		$table = self::table( 'extras' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
		$rows = $wpdb->get_results(
			"SELECT id, serviceId, name, description, price, maxQuantity, duration, position, aggregatedPrice FROM {$table} ORDER BY position ASC, id ASC",
			ARRAY_A
		);

		$grouped = array();
		foreach ( (array) $rows as $row ) {
			$service_id = (int) $row['serviceId'];
			$grouped[ $service_id ][] = array(
				'id'              => (int) $row['id'],
				'name'            => (string) $row['name'],
				'description'     => wp_strip_all_tags( (string) ( $row['description'] ?? '' ) ),
				'price'           => (float) $row['price'],
				'maxQuantity'     => max( 1, (int) ( $row['maxQuantity'] ?? 1 ) ),
				'duration'        => (int) ( $row['duration'] ?? 0 ),
				'durationLabel'   => (int) ( $row['duration'] ?? 0 ) > 0 ? self::format_duration( (int) $row['duration'] ) : '',
				'aggregatedPrice' => isset( $row['aggregatedPrice'] ) ? (bool) $row['aggregatedPrice'] : null,
			);
		}

		return $grouped;
	}

	/**
	 * Fetch visible provider/room IDs assigned to each service in Amelia order.
	 *
	 * @return array<int,int[]>
	 */
	private static function get_providers_by_service(): array {
		global $wpdb;
		if ( ! self::table_exists( 'providers_to_services' ) || ! self::table_exists( 'users' ) ) {
			return array();
		}

		$pts   = self::table( 'providers_to_services' );
		$users = self::table( 'users' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
		$rows = $wpdb->get_results(
			"SELECT pts.serviceId, pts.userId
			 FROM {$pts} pts
			 INNER JOIN {$users} u ON u.id = pts.userId
			 WHERE u.status = 'visible'
			 ORDER BY pts.userId ASC",
			ARRAY_A
		);

		$grouped = array();
		foreach ( (array) $rows as $row ) {
			$grouped[ (int) $row['serviceId'] ][] = (int) $row['userId'];
		}
		return $grouped;
	}

	/**
	 * Pick best image URL from an Amelia entity row.
	 *
	 * @param array<string,mixed> $row Entity DB row.
	 */
	private static function pick_image( array $row ): string {
		$full  = trim( (string) ( $row['pictureFullPath'] ?? '' ) );
		$thumb = trim( (string) ( $row['pictureThumbPath'] ?? '' ) );
		$url   = '' !== $full ? $full : $thumb;
		return '' !== $url ? esc_url_raw( $url ) : '';
	}

	/**
	 * Build a clean one-line excerpt from an Amelia HTML description.
	 */
	private static function short_description( string $html ): string {
		$plain = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( $html ) ) ?? '' );
		if ( strlen( $plain ) <= 160 ) {
			return $plain;
		}
		return rtrim( substr( $plain, 0, 157 ) ) . '…';
	}

	/**
	 * Format seconds into a human-friendly duration label (e.g., "45 min", "1 hr 30 min").
	 */
	public static function format_duration( int $seconds ): string {
		if ( $seconds <= 0 ) {
			return '';
		}
		$minutes = (int) round( $seconds / 60 );
		if ( $minutes < 60 ) {
			/* translators: %d: duration in minutes */
			return sprintf( __( '%d min', 'amelia-wc-booking-flow' ), $minutes );
		}
		$hours = (int) floor( $minutes / 60 );
		$rem   = $minutes % 60;
		if ( 0 === $rem ) {
			/* translators: %d: duration in hours */
			return sprintf( _n( '%d hr', '%d hrs', $hours, 'amelia-wc-booking-flow' ), $hours );
		}
		/* translators: 1: hours, 2: minutes */
		return sprintf( __( '%1$d hr %2$d min', 'amelia-wc-booking-flow' ), $hours, $rem );
	}
}
