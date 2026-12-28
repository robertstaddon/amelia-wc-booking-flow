# Implementation Plan — Amelia + WooCommerce Custom Booking Flow

*Updated Dec 28, 2026 — Finalized Option 2 architecture (self-contained Start/Login, Choose Session, and Pick a Time shortcodes + Divi 5 modules; native WooCommerce Block Checkout; companion User Switching capability in `amelia-wc-customer-link`).*

The planning conversation that led to this blueprint is archived in `planning/conversation.md` (with mockups in `planning/screenshots/`).

---

## Architecture Overview

The booking flow is split into **three independent, decoupled steps** inside the `amelia-wc-booking-flow` plugin, plus native WooCommerce Block Checkout as Step 4:

1. **Core plugin (`amelia-wc-booking-flow`).** Requires **WooCommerce and Amelia only** — zero dependency on Gravity Forms, User Registration, CosmicGiant OTP, or any third-party modal/form plugin.
2. **Three independent shortcodes + three optional Divi 5 modules** (the Divi 5 layer loads only when Divi 5 is active):
   - **Step 1 — Start / Login:** `[awbf_start]` / Divi 5 **"Booking Flow — Start"** *(optional — any external login form that authenticates a WordPress user and redirects to Step 2 or Step 3 works the same way)*
   - **Step 2 — Choose Session:** `[awbf_sessions]` / Divi 5 **"Booking Flow — Choose Session"**
   - **Step 3 — Pick a Time:** `[awbf_time]` / Divi 5 **"Booking Flow — Pick a Time"**
3. **Step 4 — Confirm and Pay:** Native **WooCommerce Block Checkout** (untouched layout; plugin only adds optional native Additional Checkout Fields for Birthday, enforces intro-offer eligibility ahead of Amelia, copies billing details for guest bookings, and fixes Mailchimp cart-item price sync).
4. **Companion enhancement in `amelia-wc-customer-link`:** Optional setting granting `wpamelia-manager` (front-desk staff) permission to use **User Switching** strictly for `customer`-role accounts (never admins/managers).

```mermaid
flowchart LR
  subgraph step1 [Step 1: Start / Login — Page or Divi 5 Popup]
    start["First Name + Email"] --> known{"Email known?"}
    known -->|No| create["Create WP customer + standard WP email + transactional Mailchimp sync"]
    known -->|Yes| verify["6-digit email OTP (or password + Forgot password?)"]
    create --> loggedIn["Logged-in WP customer"]
    verify --> loggedIn
  end

  loggedIn --> preset{"Service or Pack pre-selected?"}
  preset -->|No| step2["Step 2: Choose Session (Intro Offers + Categories + Add-ons + Packs)"]
  preset -->|Yes| step3["Step 3: Pick a Time (Calendar + Morning/Afternoon/Evening + Multi-slot Packs)"]
  step2 --> step3
  step3 --> handoff["Amelia POST /payment/wc -> WC Cart + Mailchimp exact price sync"]
  handoff --> step4["Step 4: Native WooCommerce Block Checkout"]
```

### How the Pages Connect (No Hardcoded Slugs)

Page URLs are configured on **Amelia -> Booking Flow** settings and are **never hardcoded** in the plugin. The three steps communicate solely through:
- **Who the guest is:** the logged-in WordPress user (or guest checkout if enabled in settings).
- **What they picked:** clean URL query parameters passed to the configured Pick a Time page:
  - Single service: `...?awbf_service=12` (plus optional `&awbf_extras=3:1,5:2&awbf_persons=2`)
  - Package: `...?awbf_package=5`

If a visitor lands on the Pick a Time page with no valid `awbf_service` or `awbf_package`, it redirects cleanly to the configured Choose Session page.

**Progress bar:** Built natively in Divi across the 4 pages (Start, Session, Time, Checkout) and documented in `docs/divi-and-caching.md` — no plugin code required.

---

## Settings Screen: Amelia -> Booking Flow

Registered under Amelia's admin menu using the same permission and white-label-safe parent slug lookup as `amelia-wc-customer-link`.

- **Pages:** Start / Login page, Choose Session page, Pick a Time page (all selected via WP page dropdowns; none hardcoded).
- **Intro Offers:**
  - Amelia category selector (**if none is selected, no Intro Offers section renders**)
  - Visibility rule: first-time guests only (default), everyone, or off
  - Regular-service pairing table for crossed-out comparison prices (e.g., Full Contrast Intro -> Full Contrast Solo)
- **Sessions & Packs:**
  - Amelia categories to exclude from "Or choose any session" (the Intro Offers category is always excluded automatically; excludes categories like `"Marketing (Hidden)"` that Amelia still returns as visible)
  - Session packs on/off
  - Link URL for existing package holders ("My Appointments" customer panel page)
  - Review quote text & author for the "Your Session" summary panel
- **Time Picker:**
  - Timezone display label (defaults to site timezone, e.g., `"Central Time"`)
- **Start / Login & OTP:**
  - Logged-out visitor behavior on Step 2/3: redirect to Start/Login page (preserving `?awbf_service=` / `?awbf_package=`), or allow guest booking (details collected at WC Checkout)
  - OTP email subject & body template (sent via `wp_mail()` / FluentSMTP)
  - OTP expiry (default 10 min), resend cooldown (default 60 sec), max failed attempts (default 5 / 15-min lockout), and per-IP hourly send cap (Cloudflare-aware real IP)
  - Mailchimp Step-1 transactional sync toggle (syncs new guests as `transactional` with `FNAME` via Mailchimp for WooCommerce API if active, without ever downgrading existing `subscribed` contacts)
- **Checkout Birthday (Optional):**
  - Enable Month + Day birthday dropdowns on WooCommerce Block Checkout (off by default)
  - Customizable promo text displayed above the birthday dropdowns (e.g., `"Receive a special discount on your birthday"`)
  - Hide automatically when the logged-in customer already has a birthday on file
- **Offer Links & Health Check:**
  - Copyable direct links (`?awbf_service=ID`, `?awbf_package=ID`) and popup trigger values (`#awbf-offer-ID`, `data-awbf-service="ID"`) for every visible intro offer
  - Health check verifying Amelia `/entities`, `/slots`, room plugin compatibility, Mailchimp cart sync, and real visitor IP detection

---

## Step 1: Start / Login (`[awbf_start]` + Divi 5 Module)

Designed to be **100% LiteSpeed-cache-friendly** (no stale per-user nonces baked into cached page HTML; stateful checks and auth actions run over uncached AJAX/REST endpoints).

### Guest Flow
1. **Screen 1a (Name & Email):**
   - Fields: First Name, Email. No marketing opt-in checkbox (marketing opt-in stays on WooCommerce Checkout).
   - Button label configurable per instance/Divi module (e.g., `"Continue ->"` on the general Start page, `"Pick my time ->"` inside Offer popups).
2. **Branching on Submit (server-side):**
   - **New guest** (email not in `wp_users`, not in `wp_amelia_users`, and no prior orders):
     - Creates WordPress `customer` account (`wp_create_user()` with random 24-char password and `first_name` set).
     - Sends WordPress's standard new-user email (`wp_new_user_notification( $user_id, null, 'user' )`) so they optionally have a set-password link without interrupting booking.
     - Logs the guest in (`wp_set_auth_cookie()`).
     - Optionally pushes the guest to Mailchimp as `transactional` (non-subscribed, with `FNAME`) via Mailchimp for WooCommerce's API if active and not already `subscribed`.
     - Redirects immediately to Choose Session (or Pick a Time if a service/package was pre-selected).
   - **Returning guest** (existing `wp_users` email, or fallback match in `wp_amelia_users`):
     - Automatically emails a **6-digit OTP** (`random_int()`, stored hashed with `wp_hash_password()` in a transient, 10-min expiry, single-use, bound to that exact email) and transitions smoothly in-place (no page reload) to **Screen 1b**:
     - Sleek **6-box code input** + single `"Verify and continue ->"` button + `"Resend code"` (with 60s countdown) + `"Use a different email"` link.
     - Subtle `"Use my password instead"` text link underneath (shown when a WP account exists): reveals a single password input + `"Forgot password?"` link (`wp_lostpassword_url()`), verified via `wp_authenticate()` with lockout protection.
     - **Staff/admin security rule:** OTP **never** logs in any account with elevated capabilities (`amelia_read_appointments`, `edit_posts`, `manage_woocommerce`, `manage_options`, etc.). Accounts like `staff@libertyvillelongevity.com` (which holds both `wpamelia-manager` and `customer` roles) must authenticate with a password.
     - For the rare edge case of an unlinked Amelia-only email (no WP user yet): verifies OTP first, then creates & links the WP `customer` account and logs them in.

### Logged-In Customer & Front-Desk Staff Behavior
- **Already logged-in customer:**
  - Visiting the standalone Start page redirects straight to Choose Session (or Pick a Time if `?awbf_service=` / `?awbf_package=` is in the URL).
  - Clicking an Offer Popup trigger on a marketing page bypasses the popup and navigates straight to Pick a Time with that service/package.
- **Logged-in Staff (`current_user_can('amelia_read_appointments')`):**
  - Shows a clear **"Booking as Staff"** notice banner instead of booking under the Staff account.
  - When Staff enters a guest's First Name + Email:
    - **Existing customer:** If User Switching is active and `current_user_can('switch_to_user', $user->ID)`, shows a **"Switch to [Guest Name] & continue ->"** button (`user_switching::maybe_switch_url()` with `redirect_to` pointing to Step 2 or Step 3), keeping the *"Switch back to Staff"* bar active.
    - **New customer:** Creates the `customer` account (+ standard WP email + transactional Mailchimp sync) and shows that same **"Switch to [Guest Name] & continue ->"** button rather than logging Staff out.

### Native Divi 5 Popups Support (Both Patterns Supported & Documented)
Both native Divi 5 Interaction popup workflows work out of the box:
1. **Per-offer Divi 5 popups:** Design each popup natively in Divi 5, drop in the **"Booking Flow — Start"** Divi 5 module, and choose the pre-selected Amelia Service/Package, `"Pick my time ->"` button text, and optional Offer Summary header right in the Visual Builder.
2. **One shared Divi 5 popup:** Drop one **"Booking Flow — Start"** module (with Offer Summary enabled) into a single Divi 5 popup; any Divi button/link with `#awbf-offer-{id}`, `#awbf-package-{id}`, `data-awbf-service="{id}"`, or `data-awbf-package="{id}"` dynamically populates the offer photo, title, duration, crossed-out price, offer price, and hidden target when clicked.

---

## Step 2: Choose Your Session (`[awbf_sessions]` + Divi 5 Module)

Theme-agnostic markup styled automatically via Divi 5 global CSS variables when present (Unna, Lato, `--gcid-primary-color` `#680c0c` on dev) with clean fallbacks in any other WordPress theme.

- **Prepaid package holder notice:** If a logged-in returning guest already owns unused sessions in an active Amelia package, shows a subtle banner at the top linking to **My Appointments** (*"Have an active session pack? Book using your credits here"*).
- **Intro offers row:**
  - Pulls visible services from the Amelia category selected in settings, in Amelia's sort order. Hidden completely if no category is selected, no visible services exist, or the guest is ineligible.
  - Responsive layout for 1–6 offers: `1` = single wide card; `2–3` = one row; `4` = 2×2; `5` = 3+2; `6` = 2×3; stacked on mobile.
  - Clicking an offer immediately updates the "Your Session" panel (photo, name, description, price + crossed-out regular price).
- **Or choose any session:**
  - One expandable accordion row per visible Amelia category (excluding configured hidden categories + Intro Offers category), one open at a time, showing option count.
  - **Add-ons (Extras) & Group count:** Rendered inline under the selected service (17 of 23 public services have add-ons that alter duration and available times; Group Sauna shows a 1–5 guest stepper).
  - **Session packs:** Under each category's services, `"Coming often? Save with session packs. See packs"` (omitted if the category has no visible packs). Expands in-place showing Amelia packs matched to that category's services with total price, per-session price, and `%` savings (e.g., `"5 sessions · $318.75 · $63.75 each · save 15%"`). Selecting a pack updates "Your Session".
- **Sticky "Your Session" panel:**
  - Photo (gracefully omitted if missing), title, description, price / crossed-out price, selected add-ons/guests, configurable review quote, and **"Pick a time ->"** CTA button (sticky bottom bar on mobile).
  - Navigates to Step 3 with `?awbf_service=...` or `?awbf_package=...` (or hands straight to `/payment/wc` -> Checkout if a chosen package has `maximumScheduled === 0`).

---

## Step 3: Pick a Time (`[awbf_time]` + Divi 5 Module)

- **Server-side guard & redirect:** Validates `?awbf_service=` or `?awbf_package=` on load. Unknown/hidden items redirect to Choose Session. Ineligible repeat visitors hitting an Intro Offer link redirect to Choose Session with `"This offer is for first visits"` and the paired regular service pre-selected.
- **Collapsible add-ons / guest-count bar above calendar:** Shown when Step 2 was skipped (from an offer popup or direct link) and the selected service has extras or group capacity, refreshing slots live when toggled.
- **Calendar & Time Tabs:**
  - Month calendar + **Morning / Afternoon / Evening** filter tabs in site timezone (with configurable timezone label).
  - Uses Amelia's live endpoints (`GET /entities`, `GET /slots`, `POST /payment/wc`) and respects `amelia-rooms` room-selection/conflict rules (verified on dev before coding).
  - If a slot disappears before handoff, shows a clear message and refreshes slots automatically.
- **Full Amelia Package Scheduling Logic:**
  - Honors each package's `minimumScheduled`, `maximumScheduled`, `quantity`, and `sharedCapacity` (`Package` / `PackageService` rules):
    - **Single service:** Pick 1 date & time -> `"Continue to payment ->"`.
    - **Package (`maximumScheduled > 1`):** Guest picks slot 1, sees their scheduled slots listed in the right-hand panel (e.g., `"1 of 5 scheduled · min 1, max 5"`), can click **"Add another session"** up to `maximumScheduled` (preventing self-double-booking), and **"Continue to payment ->"** activates as soon as `scheduled >= minimumScheduled`.
    - **Package (`minimumScheduled === 0`):** Displays a **"Skip scheduling & book later"** option alongside picking a time.
    - **Shared-capacity multi-service packages (e.g., HBOT Advanced):** Lets the guest pick which included service each scheduled session is for.
- **Sticky "Your Session" panel:** Shows the chosen offer/service/pack, scheduled time(s), `"Change session"` link back to Choose Session, and review quote.

---

## Step 4: Native WooCommerce Block Checkout, Eligibility & Mailchimp

WooCommerce Block Checkout remains **100% native** (no template overrides, no gateway restrictions — relies on WooCommerce's configured gateways).

- **Intro offer eligibility enforcement:**
  - Checked on `amelia_before_wc_cart_filter` and on `woocommerce_checkout_validate_order_before_payment` at **priority `5`** (strictly ahead of Amelia's priority `10`).
  - Matches prior non-cancelled Amelia appointments (`approved`, `no-show`, or paid bookings) or purchased packages by email or phone.
  - **Pending-retry protection (from `first-visit` postmortem):** Ignores a customer's own unpaid/failed `pending` checkout retry so a declined card or Back-button retry never locks a genuine first-time guest out of an Intro Offer.
  - HPOS + LiteSpeed Object Cache + `deferred_transactional_emails` safe (always reads fresh order state via `wc_get_order()`, never relies on in-memory flags for email logic).
- **Guest checkout billing sync:** When guest booking is enabled (no login step), copies checkout billing first name, last name, email, and phone into the Amelia booking via `amelia_before_booking_added_filter`.
- **Optional Month + Day Birthday fields:**
  - Registered natively via `woocommerce_register_additional_checkout_field()` (`select` dropdowns for **Birthday Month** and **Birthday Day**, no year) with the customizable settings text rendered directly above them.
  - Automatically hidden for logged-in customers who already have a birthday stored.
  - Saves `MM/DD` to WC Order meta + WP User meta, writes sentinel year `1904-MM-DD` (leap year so Feb 29 is valid) to Amelia's `wp_amelia_users.birthday` `DATE` column, and syncs `MM/DD` to Mailchimp's `BIRTHDAY` merge field when subscribed/opting in.
- **Mailchimp Abandoned Cart & Price Sync:**
  - Site uses **per-category WooCommerce products (~6 products)** assigned in Amelia (Option B) so Mailchimp abandoned-cart emails display the right modality name and photo without 1-to-1 product maintenance.
  - Plugin fixes `line_total` timing for `Mailchimp for WooCommerce` so abandoned carts always carry the **exact calculated booking price** (never `\$0`).
  - Verify `AWCL_Mailchimp` *"Subscribe on customer add"* does not force-subscribe non-opted guests when accounts are created at Step 1.
  - Deactivate the free Cart Abandonment Recovery plugin when Mailchimp abandoned-cart emails go live to prevent duplicate emails.

---

## Companion Change in `amelia-wc-customer-link`

- Add a clean optional setting in `amelia-wc-customer-link` that grants `wpamelia-manager` (or users with `amelia_read_appointments`) the `switch_to_user` capability **strictly when the target user's only role is `customer`** (blocking switches to administrators, shop managers, or other staff).
- Keeps all WordPress-user <-> Amelia-customer / role-capability logic cleanly inside `amelia-wc-customer-link`.

---

## Plugin Structure (`d:\Robert\Documents\GitHub\amelia-wc-booking-flow`)

Follows the coding conventions of `amelia-wc-customer-link`:

- `amelia-wc-booking-flow.php` — bootstrap; checks WooCommerce + Amelia only
- `includes/class-awbf-amelia.php` — sole boundary touching Amelia entities, slots, packages, and `/payment/wc` payloads
- `includes/class-awbf-auth.php` — Step 1 start/login, customer creation, 6-digit hashed OTP generation/verification/rate-limiting, password fallback, staff capability guard, User Switching link helper, Mailchimp Step-1 transactional sync
- `includes/class-awbf-offers.php` — intro offer eligibility (including unpaid pending-retry protection) and cart/checkout enforcement
- `includes/class-awbf-checkout.php` — order-to-booking sync, Mailchimp `line_total` price fix, optional Month+Day Block Checkout birthday fields + sentinel-year Amelia/Mailchimp sync
- `includes/class-awbf-ajax.php` — uncached AJAX/REST endpoints for Start/OTP, live state, offer summary, and slots/handoff helpers
- `includes/class-awbf-shortcodes.php` — `[awbf_start]`, `[awbf_sessions]`, `[awbf_time]`
- `includes/class-awbf-admin.php` — `Amelia -> Booking Flow` settings page, copyable offer links, and health check
- `integrations/divi/` — 3 Divi 5 modules (`Start`, `Choose Session`, `Pick a Time`), loaded only when Divi 5 is active (includes compiled Visual Builder bundle so installation requires no build tools)
- `assets/js/start.js`, `assets/js/sessions.js`, `assets/js/time.js`, `assets/css/booking-flow.css` — plain JS + CSS custom properties inheriting Divi 5 global fonts/colors
- `docs/` — modular documentation:
  - `README.md` — overview, requirements (WC + Amelia only), quick start
  - `docs/amelia-setup.md` — per-category WC products, hidden Intro Offers category, packages & extras
  - `docs/divi-and-caching.md` — Divi 5 modules, building the 4-step Divi progress bar, Divi 5 native popups (both per-offer and single shared popup patterns), LiteSpeed Cache / ESI / Cloudflare real IP
  - `docs/mailchimp.md` — Step-1 transactional sync, Checkout marketing opt-in, abandoned-cart product mapping, turning off duplicate recovery plugins
  - `docs/external-login-forms.md` — how any third-party login form (e.g., Gravity Forms) can replace `[awbf_start]` cleanly using URL query parameters
  - `docs/troubleshooting.md` — health check, common issues, post-update retest checklist

---

## Site Implementation Plan on `dev.libertyvillelongevity.com`

*(Performed on dev only; live `/book-now/` stays untouched until cutover.)*

### Phase 0: Pre-Build Verification Spikes on Dev
1. Inspect `amelia-rooms` on dev to verify any hooks/rules on `/slots` or `/payment/wc`.
2. Verify `AWCL_Mailchimp` settings and real visitor IP headers behind Cloudflare.
3. Run a real test order on dev via `/payment/wc` for (a) a single service and (b) a package with multiple scheduled sessions, confirming billing sync and appointment creation.
4. Test Mailchimp for WooCommerce abandoned-cart capture + recovery link on dev as a non-admin customer.

### Phase 1: Build Plugins
1. Build `amelia-wc-booking-flow` (core classes, 3 shortcodes, 3 Divi 5 modules, settings page, birthday fields, Mailchimp price fix, docs).
2. Add the optional customer-only User Switching capability setting to `amelia-wc-customer-link`.

### Phase 2: Configure Dev Site
1. Create `"Intro Offers (Hidden)"` category in Amelia on dev with placeholder services (`$35` Red Light Intro, `$39` Full Contrast Intro, `$59` Hyperbaric Intro) — editable anytime in Amelia.
2. Create ~6 per-category WooCommerce products (Full Contrast, Sauna, Cold Plunge, Red Light, Hyperbaric Oxygen, Ammortal) and assign them to their corresponding Amelia services.
3. Create Divi pages on dev (keeping existing `/book-now/` intact until cutover):
   - `/book-start/` — 4-step Divi progress bar (Step 1) + **Booking Flow — Start** module
   - `/choose-session/` — 4-step Divi progress bar (Step 2) + **Booking Flow — Choose Session** module
   - `/pick-a-time/` — 4-step Divi progress bar (Step 3) + **Booking Flow — Pick a Time** module
   - Configure native Divi 5 Offer Popup(s) on dev's Offers page using Divi 5 Interactions.
4. Configure **Amelia -> Booking Flow** settings on dev (pointing to the pages above, Intro Offers category, excluded `"Marketing (Hidden)"` category, Birthday option, review quote).

---

## Risks & Mitigations

- **Amelia updates:** Its AJAX/REST endpoints are internal. The settings-page health check verifies entities and slots after each Amelia update, and all Amelia payload logic is isolated in `class-awbf-amelia.php`.
- **Cloudflare & studio Wi-Fi shared IPs:** Rate limits must read the real visitor IP (`CF-Connecting-IP` when behind Cloudflare) and allow generous per-IP headroom for guests on studio Wi-Fi while capping attempts per email.
- **LiteSpeed Cache & ESI:** `[awbf_start]` avoids baking per-user nonces into page HTML; verify popup & booking pages on dev with LiteSpeed Cache + ESI + `abundant-updates` enabled before adding any cache exclusions.
- **Slots are not held during checkout:** Amelia rechecks availability at order placement (same as today); recovered abandoned carts whose time passed will show a clear message and prompt to pick a new time.
- **Email enumeration:** Asking known emails for an OTP inherently reveals that an email has booked before; accepted as part of the passwordless UX design.

---

## Testing Checklist (on Dev, Testing as Guest & Customer — Not Admin)

- **Step 1 (`[awbf_start]`):**
  - New guest -> WP customer created, standard WP welcome/set-password email sent, logged in, Mailchimp `transactional` contact synced (not `subscribed`), redirected to Choose Session (or Pick a Time for pre-selected offers).
  - Returning customer -> 6-digit OTP auto-emailed, verified, logged in; wrong code (5-try lockout), expired code, reused code, resend cooldown, and `"Use a different email"`.
  - Returning customer via `"Use my password instead"` + `"Forgot password?"` link.
  - Staff email (`staff@libertyvillelongevity.com`) -> blocked from OTP login, must use password.
  - Logged-in Staff -> Staff notice shown; entering existing or new guest shows User Switching **"Switch to [Guest] & continue"** link and preserves *"Switch back to Staff"*.
- **Divi 5 Popups & Direct Links:**
  - Per-offer Divi 5 popup AND single shared Divi 5 popup (`#awbf-offer-{id}` / `data-awbf-service`), including opening two different offers sequentially.
  - Already logged-in customer clicking an offer trigger skips the popup straight to `/pick-a-time/?awbf_service={id}`.
  - Direct links for services & packages (`?awbf_service=`, `?awbf_package=`), unknown IDs, and LiteSpeed-cached page tests.
- **Step 2 (`[awbf_sessions]`):**
  - No Intro Offers category selected (section hidden); 1, 2, 3, 4, 5, and 6 intro offers; intro offers off.
  - Prepaid package holder banner linking to My Appointments.
  - Category accordions, `"Marketing (Hidden)"` excluded, inline add-ons (Extras), Group Sauna 1–5 guests, inline `"See packs"` expansion with per-session pricing & savings.
- **Step 3 (`[awbf_time]`):**
  - Morning / Afternoon / Evening tabs in Central Time; slot taken mid-flow refreshes cleanly; `"Change session"` returns to Step 2.
  - Single service, package with `minimumScheduled = 0` (skip option), package with `maximumScheduled = 0` (skips Step 3), package with `maximumScheduled > 1` (multi-slot scheduling + self-conflict prevention), and HBOT Advanced shared-capacity multi-service package.
- **Step 4 (Checkout, Eligibility, Birthday, Mailchimp):**
  - Repeat guest blocked from Intro Offer (including changing billing email/phone at checkout); first-time guest whose first checkout fails/declines can still retry and buy the Intro Offer.
  - Optional Month + Day birthday dropdowns appear with custom promo text when enabled, hide automatically when customer already has a birthday saved, write `1904-MM-DD` to Amelia + `MM/DD` to Mailchimp when opted in, and vanish when setting is off.
  - Mailchimp abandoned cart captures exact service price + modality product photo/name + working recovery link; non-opted guests remain `transactional` until checking Checkout's marketing box.
  - Core plugin working standalone in a non-Divi theme; mobile layout, Apple Pay, Google Pay, Stripe Link (`py_` charges).
