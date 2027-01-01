# Settings, Shortcodes & URL Parameters Reference

This reference documents every global option under **Amelia → Booking Flow**, every shortcode attribute, every URL parameter, and the Staff / OTP workflows.

---

## 1. Global Admin Settings (`Amelia → Booking Flow`)

All global settings are stored in a single WordPress option (`awbf_settings`, autoload disabled). Access requires the `amelia_read_settings` capability by default (filterable via `awbf_menu_capability`). If the Amelia admin menu is absent, the settings screen falls back to **Settings → Booking Flow**.

### Pages & Shortcodes

| Setting Label | Option Key | Default | Description |
|---|---|---|---|
| **Step 1: Start / Login Page** | `start_page_id` | `0` (unset) | WordPress page containing `[awbf_start]` or Divi 5 **"Booking Flow — Start / Login"**. Used when redirecting unauthenticated visitors (when Guest Booking Fallback is off). |
| **Step 2: Choose Session Page** | `sessions_page_id` | `0` (unset) | WordPress page containing `[awbf_sessions]` or Divi 5 **"Booking Flow — Choose Session"**. Destination after Step 1 when no service/package was pre-selected, and fallback destination when an ineligible returning customer clicks an Intro Offer link. |
| **Step 3: Pick a Time Page** | `time_page_id` | `0` (unset) | WordPress page containing `[awbf_time]` or Divi 5 **"Booking Flow — Pick a Time"**. Destination after choosing a session/pack or after Step 1 with a pre-selected service/package. |
| **My Appointments URL (Prepaid Packs)** | `my_appointments_url` | `""` | Optional URL to your Amelia Customer Panel (e.g., `/my-appointments/`). Displayed as a subtle banner at the top of **Choose Session** whenever a returning logged-in customer has unused prepaid package credits. |

### Intro Offers

| Setting Label | Option Key | Default | Description |
|---|---|---|---|
| **Intro Offers Category** | `intro_category_id` | `0` (none) | Selects an Amelia category whose visible services (up to 6) are shown as First Visit Intro Offers on Step 1 (preview card) and Step 2 (top offer row). Leave unset (`— None —`) to disable intro offers entirely. This category is automatically excluded from the regular *"Or choose any session"* list. |
| **Who Sees Intro Offers** | `intro_visibility` | `first_time` | Controls eligibility: **`first_time`** (first-time guests only — recommended; enforced both visually and server-side), **`everyone`** (show to all visitors, useful for testing or open promos), or **`off`** (disable intro offers everywhere). |
| **Regular Price Comparison & Offer Links** | `intro_compare_map` | `{}` | Appears automatically once an **Intro Offers Category** with services is saved. Pairs each Intro Offer service with its regular-price Amelia service so crossed-out regular pricing (e.g., ~~`$75`~~ `$39`) displays on Step 1, Step 2, and Offer Popups. Also displays copy-ready popup anchor triggers (`#awbf-offer-{ID}`) and direct Pick-a-Time links (`?awbf_service={ID}`). If an ineligible returning customer hits an intro offer link, they are routed to Step 2 with their paired regular service highlighted (`?awbf_selected={REGULAR_ID}`). |

### Sessions & Time Defaults

> **Note:** Per-page copy and filters — Step 1 intro card eyebrow/heading, excluded categories on Step 2, and right-panel testimonial quotes on Steps 2 & 3 — are configured directly on each **shortcode** or **Divi 5 module** so different landing pages can display different copy or category subsets.

| Setting Label | Option Key | Default | Description |
|---|---|---|---|
| **Session Packs** | `enable_packs` | `1` (enabled) | When enabled, displays *"Coming often? Save with session packs. See packs"* under categories that have visible Amelia packages, allowing inline pack selection. |
| **Timezone Display Label** | `timezone_label` | `""` | Friendly label shown beneath the Step 3 time picker (e.g., `Central Time`). When left blank, automatically uses the WordPress site timezone (`wp_timezone_string()`, falling back to `UTC`). |

### Start / Login, Email OTP & Mailchimp

| Setting Label | Option Key | Default | Bounds / Notes |
|---|---|---|---|
| **Guest Booking Fallback** | `allow_guest_booking` | `0` (off) | When enabled, logged-out visitors can use Choose Session and Pick a Time without logging in first; name, email, and phone are collected on WooCommerce Checkout and synced onto the Amelia booking via `amelia_before_booking_added_filter`. |
| **Step 1 Mailchimp Transactional Sync** | `mailchimp_step1_transactional` | `1` (on) | When enabled (and Mailchimp for WooCommerce is configured), brand-new guests created on Step 1 are upserted to Mailchimp with `status = transactional` and `FNAME`. Never downgrades existing `subscribed` contacts. |
| **OTP Email Subject** | `otp_email_subject` | `Your {site_name} login code: {code}` | Subject line for 6-digit login code emails. Supports `{code}`, `{first_name}`, `{site_name}`, `{expiry_minutes}`. |
| **OTP Email Body** | `otp_email_body` | *(6-digit template)* | Plain-text body sent via `wp_mail()`. Supports `{code}`, `{first_name}`, `{site_name}`, `{expiry_minutes}`. |
| **Expiry (minutes)** | `otp_expiry_minutes` | `10` | Range `3`–`60`. Minutes before an unused 6-digit OTP expires. Codes are always single-use and invalidated immediately upon verification. |
| **Resend cooldown (sec)** | `otp_cooldown_seconds` | `60` | Range `15`–`300`. Minimum seconds between OTP resends for the same email address. |
| **Max wrong tries** | `otp_max_attempts` | `5` | Range `3`–`15`. Incorrect code guesses allowed before the code is invalidated and the email is temporarily locked out. |
| **Lockout (minutes)** | `otp_lockout_minutes` | `15` | Range `5`–`120`. Cooldown duration after exceeding **Max wrong tries** (users can still sign in with their password). |
| **Max sends / IP / hour** | `otp_max_sends_per_ip_hour` | `40` | Range `10`–`500`. Generous default to accommodate shared studio Wi-Fi while blocking abuse. Uses `CF-Connecting-IP` when present behind Cloudflare. |
| **Max sends / email / hour** | `otp_max_sends_per_email_hour` | `6` | Range `3`–`30`. Maximum OTP emails sent to a single address per hour. |

### Health Check Panel

Displayed at the bottom of **Amelia → Booking Flow**:
- **Amelia / WooCommerce:** Installed versions of both required plugins.
- **Catalog Counts (Visible):** Live counts of visible categories, services, packages, and intro offers read from Amelia's tables.
- **Divi 5 Integration:** Shows `Active (3 Divi 5 modules registered)` when Divi 5 is active, or `Inactive (shortcodes mode)`.
- **User Switching:** Whether the `User Switching` plugin is active for front-desk staff switching.
- **Mailchimp for WooCommerce:** Whether Mailchimp for WooCommerce is configured and ready for Step 1 transactional sync.
- **Detected Visitor IP:** Shows the IP resolved by `AWBF_Auth::get_visitor_ip()` and whether `CF-Connecting-IP` or `REMOTE_ADDR` is active.

---

## 2. Shortcode Reference

All four shortcodes work in any WordPress theme or page builder without Divi 5.

### `[awbf_start]` — Step 1: Start / Login

Renders the First Name + Email form, automatic new-customer account creation (sending WordPress's standard new-user email with optional password setup link), 6-digit email OTP verification for returning customers, subtle *"Use my password instead"* + *"Forgot password?"* fallback, front-desk Staff User Switching workflow, and (when not in a popup and not pre-selected) the right-side **First Visit** intro offers preview card.

| Attribute | Default | Description |
|---|---|---|
| `service_id` | `0` | Optional pre-selected Amelia Service ID. Skips Step 2 and routes straight to Step 3 (`?awbf_service={ID}`). If `0` and `in_popup="off"`, also reads `?awbf_service=` from the page URL. |
| `package_id` | `0` | Optional pre-selected Amelia Package ID. Skips Step 2 and routes straight to Step 3 (`?awbf_package={ID}`). If `0` and `in_popup="off"`, also reads `?awbf_package=` from the page URL. |
| `heading` | Auto (`Let's get you booked.` or `Let's save your spot.` when pre-selected) | Main heading above the form. |
| `subheading` | Auto | Supporting copy beneath the heading. |
| `button_text` | Auto (`Continue` or `Pick my time` when pre-selected) | Submit button label (an automatic `→` arrow is appended). |
| `show_summary` | `on` | `on` / `off` (`1`/`0`, `true`/`false`, `yes`/`no`). Displays the offer photo, title, duration/subtitle, crossed-out regular price, and offer price header when a service or package is pre-selected. |
| `in_popup` | `off` | `on` / `off`. **Set to `on` whenever embedding inside a hidden popup** so logged-in customers are not auto-redirected on page load and so dynamic offer triggers (`awbf:select-offer`) can hydrate the popup cleanly. |
| `intro_eyebrow` | `First Visit?` | Small uppercase eyebrow above the right-side intro offers preview card. Pass `intro_eyebrow=""` to omit. |
| `intro_heading` | `Your intro offers are waiting on the next step.` | Heading inside the right-side intro offers preview card (shown only on non-popup, non-preselected Start pages when eligible intro offers exist). |

**Examples:**
```text
[awbf_start]
[awbf_start intro_eyebrow="New Guest?" intro_heading="Special first-visit pricing awaits."]
[awbf_start service_id="32" button_text="Pick my time" show_summary="on" in_popup="on"]
```

---

### `[awbf_sessions]` — Step 2: Choose Session

Renders eligible First Visit Intro Offers (1–6 cards), expandable Amelia categories with service selection, inline service add-ons (`extras`) and group capacity (`persons`), inline Session Packs (`See packs`), an optional prepaid pack credit banner (when **My Appointments URL** is configured and the customer has active package credits), and a sticky right-hand summary card.

| Attribute | Default | Description |
|---|---|---|
| `heading` | `Choose your session` | Main page heading. |
| `intro_eyebrow` | `BECAUSE IT IS YOUR FIRST VISIT` | Small uppercase label above the Intro Offers row. |
| `intro_heading` | `Your intro offers` | Heading above the Intro Offers cards. |
| `catalog_heading` | `Or choose any session` | Heading above the full expandable category list. |
| `show_intros` | `default` | `default` (follow global **Intro Offers Category** & **Who Sees Intro Offers** settings) or `off` (hide the Intro Offers row on this specific page). |
| `exclude_categories` | `""` | Comma-separated Amelia category IDs to hide from *"Or choose any session"* on this page (e.g., `"10,14"`). The configured Intro Offers category is always excluded automatically. |
| `review_quote` | `""` | Optional customer testimonial quote displayed beneath the sticky summary card on the right panel. |
| `review_author` | `""` | Optional attribution shown below `review_quote` (e.g., `"— Kristine V."`). |

**Example:**
```text
[awbf_sessions exclude_categories="10" review_quote="Best wellness center in Lake County." review_author="— Kristine V."]
```

---

### `[awbf_time]` — Step 3: Pick a Time

Renders the live Amelia availability calendar, Morning / Afternoon / Evening slot filters, multi-slot package scheduling (honoring Amelia's `minimumScheduled`, `maximumScheduled`, and `sharedCapacity` settings), booking summary card, optional testimonial, and the direct handoff to Amelia's `POST /payment/wc` endpoint and WooCommerce Checkout.

| Attribute | Default | Description |
|---|---|---|
| `heading` | `Pick a time.` | Main page heading. |
| `review_quote` | `""` | Optional customer testimonial quote displayed beneath the right-side booking summary card. |
| `review_author` | `""` | Optional attribution shown below `review_quote`. |

**Example:**
```text
[awbf_time heading="Pick your time." review_quote="Spotless suites and effortless booking." review_author="— Kristine V."]
```

---

### `[awbf_offer_summary]` — Standalone Offer Summary Header

Optional helper that renders a compact offer summary header (photo, name, subtitle/duration, crossed-out regular price, and offer price) anywhere on a page or custom popup layout.

| Attribute | Default | Description |
|---|---|---|
| `service_id` | `0` | Amelia Service ID to display. |
| `package_id` | `0` | Amelia Package ID to display. |

**Example:**
```text
[awbf_offer_summary service_id="32"]
```

---

### `[awbf_steps]` — Conditional 4-Step Progress Bar

Renders a clean 4-step progress indicator (`Login` → `Choose a Session` → `Pick a Time` → `Payment`) matching the booking flow styling. Ideal for placing in a native Gutenberg **Shortcode** block right above the **WooCommerce Checkout Block** with `amelia_only="on"` so it only appears when the cart contains at least one Amelia booking (and stays completely hidden for store-only purchases such as peptides/memberships and on the Order Received screen).

| Attribute | Default | Description |
|---|---|---|
| `current` | `4` | Active step number (`1`, `2`, `3`, or `4`). Prior steps render as dark circles with checkmarks; the active step renders in the accent color. |
| `amelia_only` | `off` | `on` / `off`. When `on`, outputs nothing unless the active WooCommerce cart contains at least one Amelia booking (`ameliabooking` item) and the visitor is not on the `order-received` endpoint. |
| `step1` | `Login` | Label for Step 1. |
| `step2` | `Choose a Session` | Label for Step 2. |
| `step3` | `Pick a Time` | Label for Step 3. |
| `step4` | `Payment` | Label for Step 4. |
| `link_sessions` | `on` | `on` / `off`. When `on` and `current > 2`, links Step 2 back to the configured **Choose Session** page. |
| `link_time` | `on` | `on` / `off`. When `on` and `current = 4`, links Step 3 (**Pick a Time**) back to `/pick-a-time/` with `?awbf_replace={cart_key}` whenever the cart contains **exactly 1** Amelia booking, replacing the old slot only when the new slot is confirmed (never removing non-Amelia cart items). |

**Example (on `/checkout/`):**
```text
[awbf_steps current="4" amelia_only="on"]
```

---

## 3. URL Query Parameters & Trigger Attributes

### Query Parameters Accepted by Booking Flow Pages

| Parameter | Used On | Example | Behavior |
|---|---|---|---|
| `awbf_service` | Step 1 (`in_popup="off"`) & Step 3 | `?awbf_service=32` | Pre-selects an Amelia Service ID. On Step 3, loads availability for that service; on Step 1, displays its offer header and routes directly to Step 3 after login. |
| `awbf_package` | Step 1 (`in_popup="off"`) & Step 3 | `?awbf_package=5` | Pre-selects an Amelia Package ID. |
| `awbf_extras` | Step 3 | `?awbf_extras=2:1,4:2` | Comma-separated `extraId:quantity` pairs passed from Step 2 (or custom links) into Step 3 pricing and Amelia checkout. |
| `awbf_persons` | Step 3 | `?awbf_persons=2` | Guest count (`1`–service `maxCapacity`) passed from Step 2 into Step 3 availability and pricing. |
| `awbf_notice` | Step 2 | `?awbf_notice=intro_ineligible` | Displays a polite notice informing a returning customer that Intro Offers are for first-time visits only. |
| `awbf_selected` | Step 2 | `?awbf_selected=12` | Auto-expands and highlights the paired regular Amelia Service ID on Step 2 (automatically set when redirecting an ineligible guest from an Intro Offer). |

### Offer Trigger Markup (Works on Any Button or Link)

The lightweight `awbf-offer-triggers.js` script listens site-wide on frontend pages for any element with:
- `href="#awbf-offer-{SERVICE_ID}"` or `data-awbf-service="{SERVICE_ID}"`
- `href="#awbf-package-{PACKAGE_ID}"` or `data-awbf-package="{PACKAGE_ID}"`

Behavior on click:
1. **Already logged-in customer (non-staff):** Immediately intercepts the click, bypasses any login popup, and navigates directly to Step 3 (`?awbf_service={ID}` or `?awbf_package={ID}`).
2. **Logged-out guest or logged-in staff:** Dispatches a `CustomEvent('awbf:select-offer', { detail: { type, id } })` so any `[awbf_start in_popup="on"]` module on the page dynamically loads that offer's photo, title, duration, crossed-out regular price, and offer price.

---

## 4. Front-Desk Staff & User Switching Workflow

When a logged-in studio staff member or administrator visits Step 1 (`[awbf_start]`):
1. A clear **Booking as Staff** banner appears above the form so staff never accidentally book under their own admin/staff account.
2. Staff enter the guest's **First name** and **Email**.
3. The plugin finds the existing customer or creates a new WordPress `customer` account (and runs Step 1 Mailchimp transactional sync if enabled).
4. If the email belongs to another staff/admin account, the form blocks switching and asks for the guest's email.
5. If the **User Switching** plugin is active and the staff user has permission to switch to that customer (for `wpamelia-manager`, enable customer-only switching in **Amelia → Customer Link**), Step 1 presents a **Switch to guest & continue** button that switches directly into the customer's session and lands on Step 2 (or Step 3 if an offer was pre-selected).
6. When done, staff click **Switch back** in the footer/admin bar to return to their staff account.
