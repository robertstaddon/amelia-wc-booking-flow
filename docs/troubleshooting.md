# Troubleshooting & Post-Update Checklist

## Settings Health Check
Visit **Amelia -> Booking Flow** and check the **Health Check** table at the bottom:
- **Catalog Counts:** Confirms Amelia tables are readable and shows how many visible categories, services, packages, and intro offers are active.
- **Divi 5 Integration:** Confirms whether the 3 native Divi 5 modules are registered.
- **User Switching:** Confirms whether front-desk staff switching links can be generated (grant customer-only switching to `wpamelia-manager` in **Amelia -> Customer Link**).
- **Detected Visitor IP:** Confirms whether `CF-Connecting-IP` is active behind Cloudflare so OTP IP rate limits don't share one proxy IP.

## Common Issues
- **Intro Offers not showing:** Check that an Intro Offers category is selected in **Amelia -> Booking Flow**, that it has visible services in Amelia, and that you are testing with a **brand-new customer account** (not an existing customer or admin with prior bookings).
- **Staff email prompted for password instead of OTP:** Intentional security invariant — accounts with elevated capabilities (`amelia_read_appointments`, `manage_woocommerce`, `manage_options`, etc.) cannot log in via passwordless email OTP.
- **Mailchimp abandoned cart not firing during testing:** Mailchimp for WooCommerce ignores `administrator` accounts by default — always test with a `customer`-role user or incognito guest.
- **Pick a Time redirects back to Choose Session:** Expected when visiting the Pick a Time page without `?awbf_service=` or `?awbf_package=`, or when a returning customer clicks an Intro Offer link.

## Retest Checklist After Updating Amelia or WooCommerce
1. Load Choose Session and verify categories, add-ons, intro offers, and inline session packs render.
2. Load Pick a Time and verify `/slots` returns available times under Morning / Afternoon / Evening.
3. Complete a test booking through WooCommerce Block Checkout (single service + multi-slot package).
4. Verify Intro Offer rejection for a returning customer on Block Checkout priority-5 pre-validation.
