# Developer, Theming & Architecture Reference

## 1. CSS Custom Properties (Theming)

`assets/css/booking-flow.css` is theme-agnostic and automatically inherits Divi 5 global design tokens (`--gcid-primary-color`, `--gcid-heading-font`, `--gcid-body-font`) when present, with clean fallbacks for any other theme.

Override any token in your child theme or **Appearance → Customize → Additional CSS**:

```css
:root {
  --awbf-accent: #680c0c;          /* Primary buttons, active states, focus rings (inherits --gcid-primary-color) */
  --awbf-accent-hover: #520909;    /* Primary button hover */
  --awbf-surface: #ffffff;         /* Cards, inputs, modals */
  --awbf-bg-soft: #f6f4ef;         /* Soft accent/card background */
  --awbf-border: #e5e0d8;          /* Default card & input borders */
  --awbf-border-strong: #c9c1b4;   /* Hover/notice borders */
  --awbf-text: #1f1b18;            /* Primary text */
  --awbf-text-muted: #665e57;      /* Secondary labels & captions */
  --awbf-font-heading: 'Unna', Georgia, serif;       /* Inherits --gcid-heading-font */
  --awbf-font-body: 'Lato', -apple-system, sans-serif; /* Inherits --gcid-body-font */
  --awbf-radius: 6px;              /* Corner radius */
  --awbf-shadow: 0 2px 12px rgba(25, 20, 16, 0.06);
}
```

When using the native Divi 5 modules (`awbf/start`, `awbf/sessions`, `awbf/time`), you can also style typography and primary buttons visually via the module's **Design** tab without writing CSS.

---

## 2. WordPress Hooks & Filters

### Filters

| Filter | Parameters | Default | Description |
|---|---|---|---|
| `awbf_menu_capability` | `string $cap` | `'amelia_read_settings'` | Capability required to access and save **Amelia → Booking Flow** settings. |
| `awbf_otp_allowed_roles` | `string[] $roles` | `['customer', 'subscriber', 'wpamelia-customer']` | Roles eligible for passwordless email OTP login and front-desk Staff User Switching. Any user holding a role outside this list — or any elevated staff/admin capability — is required to sign in with a password and cannot be switched into via Step 1. |

### Actions

| Action | Parameters | Description |
|---|---|---|
| `awbf_guest_started` | `\WP_User $user, bool $is_new_user, int $service_id, int $package_id` | Fires immediately after Step 1 authenticates a guest (brand-new registration, verified 6-digit OTP login, or password login). Useful for analytics, CRM webhooks, or custom onboarding logic. |

**Example:**
```php
add_action( 'awbf_guest_started', function ( WP_User $user, bool $is_new, int $service_id, int $package_id ) {
    // Track new vs returning Step 1 completions.
}, 10, 4 );
```

### Frontend JavaScript Events & Helpers

- **`awbf:select-offer` (`CustomEvent` on `document`):**
  ```js
  document.dispatchEvent(new CustomEvent('awbf:select-offer', {
    detail: { type: 'service', id: 32 } // or { type: 'package', id: 5 }
  }));
  ```
  Hydrates any `[awbf_start in_popup="on"]` instance on the page with that service or package's summary header, hidden selection ID, and `Pick my time` CTA.
- **`window.awbfHelpers`:** Exposed by `assets/js/offer-triggers.js` with `getState()`, `fetchSummary(type, id)`, `renderSummaryHtml(data)`, `formatPrice(val)`, and `escapeHtml(str)`.

---

## 3. Uncached AJAX Endpoints

All dynamic state, authentication, catalog reads, and eligibility checks run over `admin-ajax.php` with `nocache_headers()` so frontend pages (especially marketing pages containing offer popups) remain 100% page-cacheable.

| Action (`wp_ajax_` & `wp_ajax_nopriv_`) | Method | Purpose |
|---|---|---|
| `awbf_state` | GET | Returns current visitor state (`loggedIn`, `isStaff`, `eligibleForIntros`, `hasActivePacks`, page URLs, public nonce). |
| `awbf_start_identify` | POST | Step 1a: identifies guest by `first_name` + `email`; creates new customer, sends OTP, prompts password for staff, or prepares Staff User Switching link. |
| `awbf_start_verify_otp` | POST | Step 1b: verifies 6-digit hashed OTP, enforces attempt/lockout limits, logs customer in, returns next URL. |
| `awbf_start_resend_otp` | POST | Resends 6-digit OTP subject to resend cooldown and per-IP/per-email hourly limits. |
| `awbf_start_password_login` | POST | Password login fallback (rate-limited: 5 failures / 15 min per email + IP). |
| `awbf_offer_summary` | GET | Returns photo, name, subtitle/duration, price, and compare price for a single `service_id` or `package_id`. |
| `awbf_catalog` | GET | Returns filtered intro offers, visible categories, services, extras, packages, timezone, and currency for Steps 2 & 3. Accepts `exclude_categories`. |
| `awbf_validate_handoff` | POST | Pre-checkout intro-offer eligibility check and logged-in customer profile lookup immediately before Step 3 calls Amelia's `POST /payment/wc`. |

If your WAF, security plugin, or LiteSpeed/Cloudflare rules restrict `admin-ajax.php`, allowlist the actions above alongside Amelia's `wpamelia_api`.

---

## 4. Security & Integrity Invariants

- **Hashed, single-use OTPs:** 6-digit codes are generated with `random_int()`, hashed via `wp_hash_password()` before transient storage, keyed with HMAC-SHA256 (`wp_salt('auth')`) so no raw email addresses appear in `wp_options` transient keys, and deleted immediately upon successful verification.
- **Staff / Admin OTP Exclusion:** Accounts holding any role outside `['customer', 'subscriber', 'wpamelia-customer']` or any elevated capability (`amelia_read_others_appointments`, `amelia_read_others_customers`, `amelia_read_customers`, `amelia_write_appointments`, `amelia_read_settings`, `edit_posts`, `manage_woocommerce`, `edit_shop_orders`, `manage_options`, `edit_users`) can **never** log in with a passwordless OTP — they are automatically routed to password login.
- **Layered Intro Offer Enforcement:** Intro offers are verified on Step 1 routing, Step 2 display, Step 3 pre-handoff (`awbf_validate_handoff`), Amelia add-to-cart (`amelia_before_wc_cart_filter`), cart view (`woocommerce_check_cart_items`), Classic Checkout (`woocommerce_after_checkout_validation`), and Store API Block Checkout (`woocommerce_checkout_validate_order_before_payment` at priority `5`, strictly ahead of Amelia's priority `10` slot hold).
- **Zero Checkout Override:** The plugin never replaces WooCommerce Checkout Block templates, payment gateways, or order creation flows.
