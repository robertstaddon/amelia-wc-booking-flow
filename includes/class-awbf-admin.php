<?php
/**
 * Admin settings page under Amelia -> Booking Flow.
 *
 * @package Amelia_WC_Booking_Flow
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class AWBF_Admin {

	public const MENU_SLUG = 'awbf-booking-flow';

	/**
	 * Register admin hooks.
	 */
	public static function register(): void {
		add_action( 'admin_menu', array( __CLASS__, 'add_submenu' ), 101 );
		add_action( 'admin_post_awbf_save_settings', array( __CLASS__, 'handle_save' ) );
	}

	/**
	 * Capability required to view/save Booking Flow settings.
	 */
	public static function capability(): string {
		return (string) apply_filters( 'awbf_menu_capability', 'amelia_read_settings' );
	}

	/**
	 * Register submenu under Amelia (white-label safe; falls back to Settings if Amelia menu missing).
	 */
	public static function add_submenu(): void {
		$parent = AWBF_Amelia::admin_parent_menu_slug();

		global $menu;
		$found_parent = false;
		if ( is_array( $menu ) ) {
			foreach ( $menu as $item ) {
				if ( isset( $item[2] ) && $item[2] === $parent ) {
					$found_parent = true;
					break;
				}
			}
		}

		add_submenu_page(
			$found_parent ? $parent : 'options-general.php',
			esc_html__( 'Booking Flow', 'amelia-wc-booking-flow' ),
			esc_html__( 'Booking Flow', 'amelia-wc-booking-flow' ),
			self::capability(),
			self::MENU_SLUG,
			array( __CLASS__, 'render_page' )
		);
	}

	/**
	 * Handle settings form submission.
	 */
	public static function handle_save(): void {
		if ( ! current_user_can( self::capability() ) ) {
			wp_die( esc_html__( 'You do not have permission to manage Booking Flow settings.', 'amelia-wc-booking-flow' ) );
		}

		check_admin_referer( 'awbf_save_settings' );

		$post = wp_unslash( $_POST );

		$compare_raw = isset( $post['intro_compare_map'] ) && is_array( $post['intro_compare_map'] ) ? $post['intro_compare_map'] : array();
		$compare_map = array();
		foreach ( $compare_raw as $intro_id => $reg_id ) {
			$i = absint( $intro_id );
			$r = absint( $reg_id );
			if ( $i > 0 && $r > 0 ) {
				$compare_map[ $i ] = $r;
			}
		}

		$excluded_raw = isset( $post['excluded_category_ids'] ) && is_array( $post['excluded_category_ids'] ) ? $post['excluded_category_ids'] : array();
		$excluded_ids = array_values( array_unique( array_filter( array_map( 'absint', $excluded_raw ) ) ) );

		$visibility = sanitize_key( (string) ( $post['intro_visibility'] ?? 'first_time' ) );
		if ( ! in_array( $visibility, array( 'first_time', 'everyone', 'off' ), true ) ) {
			$visibility = 'first_time';
		}

		$values = array(
			'start_page_id'                 => absint( $post['start_page_id'] ?? 0 ),
			'sessions_page_id'              => absint( $post['sessions_page_id'] ?? 0 ),
			'time_page_id'                  => absint( $post['time_page_id'] ?? 0 ),
			'my_appointments_url'           => esc_url_raw( trim( (string) ( $post['my_appointments_url'] ?? '' ) ) ),

			'intro_category_id'             => absint( $post['intro_category_id'] ?? 0 ),
			'intro_visibility'              => $visibility,
			'intro_compare_map'             => $compare_map,

			'excluded_category_ids'         => $excluded_ids,
			'enable_packs'                  => ! empty( $post['enable_packs'] ) ? 1 : 0,
			'review_quote'                  => sanitize_textarea_field( (string) ( $post['review_quote'] ?? '' ) ),
			'review_author'                 => sanitize_text_field( (string) ( $post['review_author'] ?? '' ) ),

			'timezone_label'                => sanitize_text_field( (string) ( $post['timezone_label'] ?? '' ) ),

			'allow_guest_booking'           => ! empty( $post['allow_guest_booking'] ) ? 1 : 0,
			'otp_expiry_minutes'            => max( 3, min( 60, absint( $post['otp_expiry_minutes'] ?? 10 ) ) ),
			'otp_cooldown_seconds'          => max( 15, min( 300, absint( $post['otp_cooldown_seconds'] ?? 60 ) ) ),
			'otp_max_attempts'              => max( 3, min( 15, absint( $post['otp_max_attempts'] ?? 5 ) ) ),
			'otp_lockout_minutes'           => max( 5, min( 120, absint( $post['otp_lockout_minutes'] ?? 15 ) ) ),
			'otp_max_sends_per_ip_hour'     => max( 10, min( 500, absint( $post['otp_max_sends_per_ip_hour'] ?? 40 ) ) ),
			'otp_max_sends_per_email_hour'  => max( 3, min( 30, absint( $post['otp_max_sends_per_email_hour'] ?? 6 ) ) ),
			'otp_email_subject'             => sanitize_text_field( (string) ( $post['otp_email_subject'] ?? '' ) ),
			'otp_email_body'                => sanitize_textarea_field( (string) ( $post['otp_email_body'] ?? '' ) ),
			'mailchimp_step1_transactional' => ! empty( $post['mailchimp_step1_transactional'] ) ? 1 : 0,

			'checkout_birthday_enabled'     => ! empty( $post['checkout_birthday_enabled'] ) ? 1 : 0,
			'checkout_birthday_promo_text'  => sanitize_text_field( (string) ( $post['checkout_birthday_promo_text'] ?? '' ) ),
			'checkout_birthday_hide_saved'  => ! empty( $post['checkout_birthday_hide_saved'] ) ? 1 : 0,
		);

		AWBF_Settings::save( $values );

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'             => self::MENU_SLUG,
					'settings-updated' => '1',
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Render the Booking Flow admin settings page.
	 */
	public static function render_page(): void {
		if ( ! current_user_can( self::capability() ) ) {
			wp_die( esc_html__( 'You do not have permission to view this page.', 'amelia-wc-booking-flow' ) );
		}

		$s           = AWBF_Settings::all();
		$categories  = AWBF_Amelia::get_categories( true );
		$services    = AWBF_Amelia::get_services( true );
		$intro_cat   = (int) $s['intro_category_id'];
		$compare_map = AWBF_Settings::intro_compare_map();
		$excluded    = AWBF_Settings::excluded_category_ids();
		$health      = AWBF_Amelia::health_check();
		$time_url    = AWBF_Settings::time_page_url();

		$intro_services = array();
		if ( $intro_cat > 0 ) {
			foreach ( $services as $svc ) {
				if ( (int) $svc['categoryId'] === $intro_cat ) {
					$intro_services[] = $svc;
				}
			}
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$updated = ! empty( $_GET['settings-updated'] );
		?>
		<div class="wrap awbf-admin-wrap">
			<h1><?php esc_html_e( 'Amelia WooCommerce Booking Flow', 'amelia-wc-booking-flow' ); ?></h1>

			<?php if ( $updated ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Booking Flow settings saved.', 'amelia-wc-booking-flow' ); ?></p></div>
			<?php endif; ?>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="awbf_save_settings" />
				<?php wp_nonce_field( 'awbf_save_settings' ); ?>

				<h2 class="title"><?php esc_html_e( 'Pages & Shortcodes', 'amelia-wc-booking-flow' ); ?></h2>
				<p class="description">
					<?php esc_html_e( 'Assign the WordPress pages where you placed [awbf_start], [awbf_sessions], and [awbf_time] (or the equivalent Divi 5 modules). No page slugs are hardcoded.', 'amelia-wc-booking-flow' ); ?>
				</p>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="awbf_start_page_id"><?php esc_html_e( 'Step 1: Start / Login Page', 'amelia-wc-booking-flow' ); ?></label></th>
						<td>
							<?php
							wp_dropdown_pages(
								array(
									'name'              => 'start_page_id',
									'id'                => 'awbf_start_page_id',
									'selected'          => (int) $s['start_page_id'],
									'show_option_none'  => __( '— Select page —', 'amelia-wc-booking-flow' ),
									'option_none_value' => '0',
								)
							);
							?>
							<p class="description"><?php esc_html_e( 'Place [awbf_start] or the Divi 5 "Booking Flow — Start" module on this page.', 'amelia-wc-booking-flow' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="awbf_sessions_page_id"><?php esc_html_e( 'Step 2: Choose Session Page', 'amelia-wc-booking-flow' ); ?></label></th>
						<td>
							<?php
							wp_dropdown_pages(
								array(
									'name'              => 'sessions_page_id',
									'id'                => 'awbf_sessions_page_id',
									'selected'          => (int) $s['sessions_page_id'],
									'show_option_none'  => __( '— Select page —', 'amelia-wc-booking-flow' ),
									'option_none_value' => '0',
								)
							);
							?>
							<p class="description"><?php esc_html_e( 'Place [awbf_sessions] or the Divi 5 "Booking Flow — Choose Session" module on this page.', 'amelia-wc-booking-flow' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="awbf_time_page_id"><?php esc_html_e( 'Step 3: Pick a Time Page', 'amelia-wc-booking-flow' ); ?></label></th>
						<td>
							<?php
							wp_dropdown_pages(
								array(
									'name'              => 'time_page_id',
									'id'                => 'awbf_time_page_id',
									'selected'          => (int) $s['time_page_id'],
									'show_option_none'  => __( '— Select page —', 'amelia-wc-booking-flow' ),
									'option_none_value' => '0',
								)
							);
							?>
							<p class="description"><?php esc_html_e( 'Place [awbf_time] or the Divi 5 "Booking Flow — Pick a Time" module on this page.', 'amelia-wc-booking-flow' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="awbf_my_appointments_url"><?php esc_html_e( 'My Appointments URL (Prepaid Packs)', 'amelia-wc-booking-flow' ); ?></label></th>
						<td>
							<input type="url" class="regular-text" id="awbf_my_appointments_url" name="my_appointments_url" value="<?php echo esc_attr( (string) $s['my_appointments_url'] ); ?>" placeholder="<?php echo esc_attr( home_url( '/my-appointments/' ) ); ?>" />
							<p class="description"><?php esc_html_e( 'Shown as a subtle banner on Choose Session when a returning customer has unused session pack credits.', 'amelia-wc-booking-flow' ); ?></p>
						</td>
					</tr>
				</table>

				<h2 class="title"><?php esc_html_e( 'Intro Offers', 'amelia-wc-booking-flow' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="awbf_intro_category_id"><?php esc_html_e( 'Intro Offers Category', 'amelia-wc-booking-flow' ); ?></label></th>
						<td>
							<select id="awbf_intro_category_id" name="intro_category_id">
								<option value="0"><?php esc_html_e( '— None (do not display intro offers) —', 'amelia-wc-booking-flow' ); ?></option>
								<?php foreach ( $categories as $cat ) : ?>
									<option value="<?php echo esc_attr( (string) $cat['id'] ); ?>" <?php selected( $intro_cat, (int) $cat['id'] ); ?>>
										<?php echo esc_html( $cat['name'] . ' (ID: ' . $cat['id'] . ')' ); ?>
									</option>
								<?php endforeach; ?>
							</select>
							<p class="description"><?php esc_html_e( 'Displays up to 6 visible services from this Amelia category at the top of Choose Session. Leave blank to hide intro offers.', 'amelia-wc-booking-flow' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="awbf_intro_visibility"><?php esc_html_e( 'Who Sees Intro Offers', 'amelia-wc-booking-flow' ); ?></label></th>
						<td>
							<select id="awbf_intro_visibility" name="intro_visibility">
								<option value="first_time" <?php selected( $s['intro_visibility'], 'first_time' ); ?>><?php esc_html_e( 'First-time guests only (recommended)', 'amelia-wc-booking-flow' ); ?></option>
								<option value="everyone" <?php selected( $s['intro_visibility'], 'everyone' ); ?>><?php esc_html_e( 'Everyone', 'amelia-wc-booking-flow' ); ?></option>
								<option value="off" <?php selected( $s['intro_visibility'], 'off' ); ?>><?php esc_html_e( 'Nobody (off)', 'amelia-wc-booking-flow' ); ?></option>
							</select>
						</td>
					</tr>
					<?php if ( array() !== $intro_services ) : ?>
						<tr>
							<th scope="row"><?php esc_html_e( 'Regular Price Comparison & Offer Links', 'amelia-wc-booking-flow' ); ?></th>
							<td>
								<table class="widefat striped" style="max-width:960px;">
									<thead>
										<tr>
											<th><?php esc_html_e( 'Intro Offer Service', 'amelia-wc-booking-flow' ); ?></th>
											<th><?php esc_html_e( 'Compare Against Regular Service (Crossed-Out Price)', 'amelia-wc-booking-flow' ); ?></th>
											<th><?php esc_html_e( 'Popup Trigger & Direct Link', 'amelia-wc-booking-flow' ); ?></th>
										</tr>
									</thead>
									<tbody>
										<?php foreach ( $intro_services as $isvc ) : ?>
											<?php
											$iid         = (int) $isvc['id'];
											$paired_id   = $compare_map[ $iid ] ?? 0;
											$direct_link = '' !== $time_url ? add_query_arg( 'awbf_service', $iid, $time_url ) : '?awbf_service=' . $iid;
											?>
											<tr>
												<td><strong><?php echo esc_html( $isvc['name'] ); ?></strong><br><small><?php echo esc_html( '$' . number_format( (float) $isvc['price'], 2 ) . ' · ID ' . $iid ); ?></small></td>
												<td>
													<select name="intro_compare_map[<?php echo esc_attr( (string) $iid ); ?>]">
														<option value="0"><?php esc_html_e( '— None —', 'amelia-wc-booking-flow' ); ?></option>
														<?php foreach ( $services as $rsvc ) : ?>
															<?php if ( (int) $rsvc['categoryId'] === $intro_cat ) { continue; } ?>
															<option value="<?php echo esc_attr( (string) $rsvc['id'] ); ?>" <?php selected( $paired_id, (int) $rsvc['id'] ); ?>>
																<?php echo esc_html( $rsvc['name'] . ' ($' . number_format( (float) $rsvc['price'], 2 ) . ')' ); ?>
															</option>
														<?php endforeach; ?>
													</select>
												</td>
												<td>
													<code>#awbf-offer-<?php echo esc_html( (string) $iid ); ?></code><br>
													<small><code><?php echo esc_html( $direct_link ); ?></code></small>
												</td>
											</tr>
										<?php endforeach; ?>
									</tbody>
								</table>
							</td>
						</tr>
					<?php endif; ?>
				</table>

				<h2 class="title"><?php esc_html_e( 'Sessions, Packs & Display', 'amelia-wc-booking-flow' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Exclude Categories from "Or choose any session"', 'amelia-wc-booking-flow' ); ?></th>
						<td>
							<?php foreach ( $categories as $cat ) : ?>
								<?php $cid = (int) $cat['id']; ?>
								<label style="display:block;margin-bottom:4px;">
									<input type="checkbox" name="excluded_category_ids[]" value="<?php echo esc_attr( (string) $cid ); ?>" <?php checked( in_array( $cid, $excluded, true ) ); ?> <?php disabled( $cid === $intro_cat ); ?> />
									<?php echo esc_html( $cat['name'] . ( $cid === $intro_cat ? ' (Intro Offers — always excluded)' : '' ) ); ?>
								</label>
							<?php endforeach; ?>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Session Packs', 'amelia-wc-booking-flow' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="enable_packs" value="1" <?php checked( 1, (int) $s['enable_packs'] ); ?> />
								<?php esc_html_e( 'Show "Coming often? Save with session packs. See packs" under categories that have visible Amelia packages', 'amelia-wc-booking-flow' ); ?>
							</label>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="awbf_review_quote"><?php esc_html_e( 'Review Quote (Right Panel)', 'amelia-wc-booking-flow' ); ?></label></th>
						<td>
							<textarea id="awbf_review_quote" name="review_quote" rows="2" class="large-text"><?php echo esc_textarea( (string) $s['review_quote'] ); ?></textarea>
							<br>
							<input type="text" name="review_author" class="regular-text" value="<?php echo esc_attr( (string) $s['review_author'] ); ?>" placeholder="<?php esc_attr_e( 'Kristine V. · Google review', 'amelia-wc-booking-flow' ); ?>" />
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="awbf_timezone_label"><?php esc_html_e( 'Timezone Display Label', 'amelia-wc-booking-flow' ); ?></label></th>
						<td>
							<input type="text" id="awbf_timezone_label" name="timezone_label" class="regular-text" value="<?php echo esc_attr( (string) $s['timezone_label'] ); ?>" placeholder="<?php echo esc_attr( wp_timezone_string() ?: 'Central Time' ); ?>" />
							<p class="description"><?php esc_html_e( 'Shown under the time picker, e.g. "Central Time". Leave blank to use the WordPress site timezone.', 'amelia-wc-booking-flow' ); ?></p>
						</td>
					</tr>
				</table>

				<h2 class="title"><?php esc_html_e( 'Start / Login, Email OTP & Mailchimp', 'amelia-wc-booking-flow' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Guest Booking Fallback', 'amelia-wc-booking-flow' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="allow_guest_booking" value="1" <?php checked( 1, (int) $s['allow_guest_booking'] ); ?> />
								<?php esc_html_e( 'Allow logged-out visitors to use Choose Session and Pick a Time without logging in first (name & email collected at WooCommerce Checkout)', 'amelia-wc-booking-flow' ); ?>
							</label>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Step 1 Mailchimp Transactional Sync', 'amelia-wc-booking-flow' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="mailchimp_step1_transactional" value="1" <?php checked( 1, (int) $s['mailchimp_step1_transactional'] ); ?> />
								<?php esc_html_e( 'Sync newly created Step 1 guests to Mailchimp as transactional (non-subscribed) via Mailchimp for WooCommerce (never downgrades existing subscribers)', 'amelia-wc-booking-flow' ); ?>
							</label>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="awbf_otp_email_subject"><?php esc_html_e( 'OTP Email Subject', 'amelia-wc-booking-flow' ); ?></label></th>
						<td>
							<input type="text" id="awbf_otp_email_subject" name="otp_email_subject" class="large-text" value="<?php echo esc_attr( (string) $s['otp_email_subject'] ); ?>" />
							<p class="description"><?php esc_html_e( 'Placeholders: {code}, {first_name}, {site_name}, {expiry_minutes}', 'amelia-wc-booking-flow' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="awbf_otp_email_body"><?php esc_html_e( 'OTP Email Body', 'amelia-wc-booking-flow' ); ?></label></th>
						<td>
							<textarea id="awbf_otp_email_body" name="otp_email_body" rows="6" class="large-text"><?php echo esc_textarea( (string) $s['otp_email_body'] ); ?></textarea>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'OTP Security & Rate Limits', 'amelia-wc-booking-flow' ); ?></th>
						<td>
							<label><?php esc_html_e( 'Expiry (minutes):', 'amelia-wc-booking-flow' ); ?> <input type="number" name="otp_expiry_minutes" min="3" max="60" value="<?php echo esc_attr( (string) $s['otp_expiry_minutes'] ); ?>" class="small-text" /></label>
							&nbsp;&nbsp;
							<label><?php esc_html_e( 'Resend cooldown (sec):', 'amelia-wc-booking-flow' ); ?> <input type="number" name="otp_cooldown_seconds" min="15" max="300" value="<?php echo esc_attr( (string) $s['otp_cooldown_seconds'] ); ?>" class="small-text" /></label>
							&nbsp;&nbsp;
							<label><?php esc_html_e( 'Max wrong tries:', 'amelia-wc-booking-flow' ); ?> <input type="number" name="otp_max_attempts" min="3" max="15" value="<?php echo esc_attr( (string) $s['otp_max_attempts'] ); ?>" class="small-text" /></label>
							<br><br>
							<label><?php esc_html_e( 'Lockout (minutes):', 'amelia-wc-booking-flow' ); ?> <input type="number" name="otp_lockout_minutes" min="5" max="120" value="<?php echo esc_attr( (string) $s['otp_lockout_minutes'] ); ?>" class="small-text" /></label>
							&nbsp;&nbsp;
							<label><?php esc_html_e( 'Max sends / IP / hour:', 'amelia-wc-booking-flow' ); ?> <input type="number" name="otp_max_sends_per_ip_hour" min="10" max="500" value="<?php echo esc_attr( (string) $s['otp_max_sends_per_ip_hour'] ); ?>" class="small-text" /></label>
							&nbsp;&nbsp;
							<label><?php esc_html_e( 'Max sends / email / hour:', 'amelia-wc-booking-flow' ); ?> <input type="number" name="otp_max_sends_per_email_hour" min="3" max="30" value="<?php echo esc_attr( (string) $s['otp_max_sends_per_email_hour'] ); ?>" class="small-text" /></label>
						</td>
					</tr>
				</table>

				<h2 class="title"><?php esc_html_e( 'WooCommerce Checkout Birthday Field (Optional)', 'amelia-wc-booking-flow' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Month + Day Birthday Dropdowns', 'amelia-wc-booking-flow' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="checkout_birthday_enabled" value="1" <?php checked( 1, (int) $s['checkout_birthday_enabled'] ); ?> />
								<?php esc_html_e( 'Add native Birthday Month and Birthday Day dropdowns (no year) to WooCommerce Block Checkout', 'amelia-wc-booking-flow' ); ?>
							</label>
							<p class="description"><?php esc_html_e( 'Saves MM/DD to Order & User meta, writes 1904-MM-DD (sentinel leap year) to Amelia customer birthday when empty, and syncs MM/DD to Mailchimp BIRTHDAY merge field when subscribed.', 'amelia-wc-booking-flow' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="awbf_checkout_birthday_promo_text"><?php esc_html_e( 'Text Above Birthday Fields', 'amelia-wc-booking-flow' ); ?></label></th>
						<td>
							<input type="text" id="awbf_checkout_birthday_promo_text" name="checkout_birthday_promo_text" class="large-text" value="<?php echo esc_attr( (string) $s['checkout_birthday_promo_text'] ); ?>" />
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Hide When Already Saved', 'amelia-wc-booking-flow' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="checkout_birthday_hide_saved" value="1" <?php checked( 1, (int) $s['checkout_birthday_hide_saved'] ); ?> />
								<?php esc_html_e( 'Hide the birthday dropdowns for logged-in customers who already have a birthday on file', 'amelia-wc-booking-flow' ); ?>
							</label>
						</td>
					</tr>
				</table>

				<?php submit_button( __( 'Save Booking Flow Settings', 'amelia-wc-booking-flow' ) ); ?>
			</form>

			<hr />
			<h2 class="title"><?php esc_html_e( 'Health Check', 'amelia-wc-booking-flow' ); ?></h2>
			<table class="widefat striped" style="max-width:720px;">
				<tbody>
					<tr><th><?php esc_html_e( 'Amelia / WooCommerce', 'amelia-wc-booking-flow' ); ?></th><td><?php echo esc_html( 'Amelia ' . $health['amelia_version'] . ' · WooCommerce ' . $health['wc_version'] ); ?></td></tr>
					<tr><th><?php esc_html_e( 'Catalog Counts (Visible)', 'amelia-wc-booking-flow' ); ?></th><td><?php echo esc_html( sprintf( '%d categories · %d services · %d packages · %d intro offers', $health['categories_count'], $health['services_count'], $health['packages_count'], $health['intro_count'] ) ); ?></td></tr>
					<tr><th><?php esc_html_e( 'Divi 5 Integration', 'amelia-wc-booking-flow' ); ?></th><td><?php echo $health['divi5_active'] ? esc_html__( 'Active (3 Divi 5 modules registered)', 'amelia-wc-booking-flow' ) : esc_html__( 'Inactive (shortcodes mode)', 'amelia-wc-booking-flow' ); ?></td></tr>
					<tr><th><?php esc_html_e( 'User Switching', 'amelia-wc-booking-flow' ); ?></th><td><?php echo $health['user_switching'] ? esc_html__( 'Active', 'amelia-wc-booking-flow' ) : esc_html__( 'Not active', 'amelia-wc-booking-flow' ); ?></td></tr>
					<tr><th><?php esc_html_e( 'Mailchimp for WooCommerce', 'amelia-wc-booking-flow' ); ?></th><td><?php echo $health['mailchimp_wc'] ? esc_html__( 'Configured', 'amelia-wc-booking-flow' ) : esc_html__( 'Not configured', 'amelia-wc-booking-flow' ); ?></td></tr>
					<tr><th><?php esc_html_e( 'Detected Visitor IP', 'amelia-wc-booking-flow' ); ?></th><td><code><?php echo esc_html( (string) $health['visitor_ip'] ); ?></code> <?php echo $health['cf_header'] ? esc_html__( '(CF-Connecting-IP active)', 'amelia-wc-booking-flow' ) : esc_html__( '(REMOTE_ADDR)', 'amelia-wc-booking-flow' ); ?></td></tr>
				</tbody>
			</table>
		</div>
		<?php
	}
}
