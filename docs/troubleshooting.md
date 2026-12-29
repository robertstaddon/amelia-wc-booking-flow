# Troubleshooting & Post-Update Checklist

## 1. Settings Health Check

Visit **Amelia → Booking Flow** and inspect the **Health Check** table at the bottom:

| Check | What to Verify |
|---|---|
| **Amelia / WooCommerce** | Both plugins are active and detected with current versions. |
| **Catalog Counts (Visible)** | Amelia tables are readable and show expected visible counts for categories, services, packages, and intro offers. |
| **Divi 5 Integration** | Shows `Active (3 Divi 5 modules registered)` on Divi 5 sites, or `Inactive (shortcodes mode)` on non-Divi themes. |
| **User Switching** | Shows `Active` when the User Switching plugin is installed. To let `wpamelia-manager` staff switch into customers, also enable customer-only switching in **Amelia → Customer Link**. |
| **Mailchimp for WooCommerce** | Shows `Configured` when Mailchimp for WooCommerce is connected to an audience. |
| **Detected Visitor IP** | Shows `(CF-Connecting-IP active)` behind Cloudflare so OTP hourly IP rate limits track real guests instead of a shared proxy IP. |

---

## 2. Common Issues & Fixes

### Intro Offers Not Appearing on Step 1 or Step 2
- Confirm an **Intro Offers Category** is selected under **Amelia → Booking Flow** and **Who Sees Intro Offers** is not set to `Nobody (off)`.
- Confirm the services inside that Amelia category are **Visible** (not hidden/disabled) and have at least one assigned room/employee.
- Confirm you are testing with a **brand-new customer** (or an incognito guest). Returning customers with any prior `approved` / `no-show` appointment or `approved` package do not see first-time intro offers.
- On Step 2, check that **Intro Offers Row** (`show_intros`) on the shortcode or Divi 5 module is not set to `Hide on This Page` (`off`).

### Customer Email Prompted for Password Instead of 6-Digit OTP (or Blocked During Staff Booking)
- By design, accounts with **staff/admin capabilities** (`amelia_read_others_appointments`, `amelia_read_others_customers`, `amelia_read_customers`, `amelia_write_appointments`, `amelia_read_settings`, `edit_posts`, `manage_woocommerce`, `edit_shop_orders`, `manage_options`, `edit_users`) or roles outside `['customer', 'subscriber', 'wpamelia-customer']` cannot use passwordless email OTP and cannot be switched into from Step 1.
- Standard `customer`, `subscriber`, and `wpamelia-customer` accounts **are** allowed for both OTP login and Staff User Switching. If your site uses a custom customer role, add it via the `awbf_otp_allowed_roles` filter.

### Staff User Switching Link Missing or "Could Not Switch Users"
- Ensure the **User Switching** plugin is active.
- For `wpamelia-manager` staff accounts (non-administrators), enable customer-only switching in **Amelia → Customer Link**.
- Confirm the target email belongs to a customer account, not another staff/admin account.

### Divi 5 Offer Popup Button Does Nothing When Clicked
- If you are testing while **logged in as a customer**, that is intentional — `awbf-offer-triggers.js` bypasses the popup and navigates straight to Step 3 (`?awbf_service=`). Test popups in an **incognito window** or while logged in as **staff/admin**.
- If it fails while logged out, open the button's **Advanced → Interactions** in Divi 5 Visual Builder and verify **Effect Action** is `Show Element` (`addVisibility`) and **Target Module** is selected (not blank).

### Divi 5 Visual Builder Changes Not Reflecting on Frontend
- Clear LiteSpeed Cache and regenerate Divi's static CSS (**Divi → Theme Options → Builder → Advanced → Static CSS File Generation → Clear**), then hard-refresh (`Ctrl+Shift+R`).

### Mailchimp Abandoned Cart Not Firing During Testing
- Mailchimp for WooCommerce ignores `administrator` accounts by default — always test with a `customer`-role user or incognito guest.
- Verify **Mailchimp for WooCommerce → Audience → Submit subscribed only** is **OFF** if testing a non-subscribed guest.

### Pick a Time Redirects Back to Choose Session
- Expected when visiting the Pick a Time page directly without `?awbf_service=` or `?awbf_package=`, or when a returning customer clicks an Intro Offer link (in which case they land on Choose Session with a polite notice and their paired regular service pre-selected).

---

## 3. Post-Update Retest Checklist (After Updating Amelia or WooCommerce)

1. **Step 1 (Incognito):** Test a brand-new email (account created, WP welcome email sent, logged in, routed to Step 2) and an existing customer email (6-digit OTP sent and verified, plus password fallback link).
2. **Step 1 (Offer Popup):** Click an offer CTA (`#awbf-offer-{ID}`) while logged out (popup opens with offer photo & crossed-out price) and while logged in as a customer (bypasses popup straight to Step 3).
3. **Step 2:** Verify Intro Offers (for a new guest), excluded categories hidden, expandable categories, inline add-ons, group count, and inline Session Packs (`See packs`).
4. **Step 3:** Verify Amelia `/slots` returns available times under **Morning / Afternoon / Evening**, and test both a single service and a multi-slot package (`minimumScheduled` / `maximumScheduled`).
5. **Step 4 (WooCommerce Checkout):** Complete a test booking through native Block Checkout, confirm exact booking price in cart/order, and confirm returning-customer Intro Offer rejection fires cleanly at priority `5` before payment.
