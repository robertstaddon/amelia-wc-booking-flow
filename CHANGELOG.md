# Changelog

All notable changes to **Amelia WooCommerce Booking Flow** are documented in this file.

## 1.0.23 — 2027-01-01

### Fixed
- Removed `overflow: hidden` from `.awbf-service-row` (and applied matching corner radii to `.awbf-service-row__btn` and `.awbf-service-options`) so keyboard `:focus-visible` rings around service rows on `/choose-session/` are no longer clipped.

## 1.0.22 — 2027-01-01

### Improved
- **Keyboard & Screen-Reader Accessibility (WCAG 2.1 AA):**
  - Preserved keyboard focus across all dynamic re-renders on `/choose-session/` and `/pick-a-time/` (categories, intro offers, services, packs, add-ons, guest steppers, calendar navigation/days, period tabs, time slots, and package slot removal) with logical fallback focus when controls become disabled or hidden.
  - Added high-contrast `:focus-visible` rings across all interactive booking flow controls and step links (including double-ring focus indicators on dark-filled primary/selected buttons) plus `prefers-reduced-motion` support.
  - Added clear `✓ Selected` indicators, warm tint, and `aria-pressed="true|false"` on intro cards, service rows, pack cards, calendar days, and time slots.
  - Fixed `<label for="...">` / `id` pairings on Step 1 First Name, Email, and Password fields and Step 3 multi-service package selector; added `role="group"` + Left/Right/Home/End keyboard navigation on 6-digit OTP inputs and auto-focus on Offer Popup open and validation errors.
  - Added WAI-ARIA Tabs (`ArrowLeft`/`ArrowRight`/`Home`/`End`, `aria-controls`, `role="tabpanel"`) on Morning/Afternoon/Evening period tabs, full date `aria-label`s on calendar days, descriptive `aria-label`s on guest steppers and package Remove buttons, `aria-expanded` on pack/add-on toggles, proper `<h2>` heading hierarchy on Pick a Time, WCAG AA contrast on `.awbf-steps` inactive labels, and persistent `aria-live="polite"` status announcements.

## 1.0.21 — 2026-12-31

### Fixed
- Reset theme list indentation and bottom padding on `.awbf-pack-slots-list` inside the Pick a Time summary sidebar (e.g., Divi's `.entry-content ul { padding: 0 0 23px 1em; }`) so scheduled package session rows align flush with **Your Session** and the session title.

## 1.0.20 — 2026-12-31

### Fixed
- Fixed hover state on selected Pick a Time calendar days (`.awbf-calendar__day.is-selected:hover`) and selected time slots so hovering keeps dark accent background with crisp white text instead of washing out to the light hover background.

## 1.0.19 — 2026-12-31

### Added
- Made Step 3 (**Pick a Time**) on Checkout's `[awbf_steps current="4"]` progress bar a safe "change time" link (`link_time="on"`) whenever the WooCommerce cart contains **exactly 1** Amelia booking (preserving service/package ID, extras, and guest count via `?awbf_replace={cart_key}`). The previous cart item stays intact if the guest hits Back and is removed server-side only at the moment they confirm a new slot (never touching non-Amelia items like memberships or peptides).

## 1.0.18 — 2026-12-31

### Improved
- Automatically advances Step 3 (`/pick-a-time/`) to the next month with availability (up to 3 months ahead) when the current month has no remaining open slots (e.g., on the last evening of a month), while preserving manual `<` / `>` month browsing.

## 1.0.17 — 2026-12-31

### Improved
- Added immediate loading feedback (`Loading times…` + disabled state) to all **Pick a time →** buttons on Step 2 (`/choose-session/`) upon click, with automatic `pageshow` bfcache restoration when navigating back.

## 1.0.16 — 2026-12-31

### Added
- Added `[awbf_steps]` shortcode (`current="1|2|3|4"`, `amelia_only="on|off"`, `step1`–`step4`, `link_sessions="on|off"`) and `AWBF_Checkout::cart_has_amelia_booking()` so WooCommerce Block Checkout can display the matching 4-step progress bar only when an Amelia booking is in the cart (and never for store-only products like peptides/memberships or on the Order Received screen).

## 1.0.15 — 2026-12-31

### Improved
- Added the primary next-step CTA button to **both** the right-hand "Your Session" sidebar and the bottom of the main column on Step 2 (`/choose-session/` — "Pick a time →") and Step 3 (`/pick-a-time/` — "Continue to payment →" + optional "Skip scheduling & book later").

## 1.0.14 — 2026-12-30

### Improved
- Hidden the "Or choose any session" catalog subheading on Step 2 (`/choose-session/`) whenever no Intro Offers are shown above it (such as for returning customers or when intro offers are disabled).

## 1.0.13 — 2026-12-29

### Improved
- Displayed grayed-out default placeholder text inside all text fields across all three Divi 5 Visual Builder modules (`Start / Login`, `Choose Session`, and `Pick a Time`) using Divi 5's `defaultValue` + `showPlaceholderOnEmpty` props so editors can see the active default copy before overriding it.

## 1.0.12 — 2026-12-29

### Improved
- Replaced the **Exclude Categories (IDs)** text box in the Divi 5 **Booking Flow — Choose Session** (`awbf/sessions`) module with a native Divi 5 checkbox list of all non-intro Amelia service categories (backwards-compatible with previously saved comma-separated ID strings).

## 1.0.11 — 2026-12-29

### Improved
- Refined the "Your Session" sidebar card typography and spacing on Step 2 (`/choose-session/`) and Step 3 (`/pick-a-time/`): enlarged the session title (`1.75rem`, `line-height: 1.18`), tightened spacing between the `YOUR SESSION` eyebrow, title, and description, and reset Divi's default `<p>`/`<h3>` bottom padding inside the summary card.

## 1.0.10 — 2026-12-28

### Fixed
- Allowed the `wpamelia-customer` role in `AWBF_Auth::is_privileged_user()` (alongside `customer` and `subscriber`) so Amelia customers are never misclassified as staff/admin accounts during OTP login or front-desk Staff User Switching.
- Replaced `amelia_read_appointments` (which Amelia grants to `wpamelia-customer`) with staff-only Amelia capabilities (`amelia_read_others_appointments`, `amelia_read_others_customers`, `amelia_read_customers`, `amelia_write_appointments`, `amelia_read_settings`).

## 1.0.9 — 2026-12-28

### Improved
- Added struck-through regular comparison prices next to intro prices in the Step 1 First Visit intro preview card (matching Step 2).
- Aligned the Step 1 two-column layout (`awbf-start--with-intros`) flush to full container width so the right-side intro card aligns cleanly with the page grid.

## 1.0.8 — 2026-12-28

### Fixed
- Moved the 5 custom Divi 5 Design tab groups (`Heading Text`, `Sub-Headings Text`, `Eyebrow Text`, `Body Text`, `Primary Button`) under `settings.groups` in all three `module.json` schemas so Divi 5 renders them in the Design tab.

## 1.0.7 — 2026-12-28

### Fixed
- Wired Divi 5 `ModuleGroups` renderer to `settings.design` and `settings.advanced` in the Visual Builder registration script across all three modules.

## 1.0.6 — 2026-12-28

### Added
- Added five native Divi 5 Design tab groups (`Heading Text`, `Sub-Headings Text`, `Eyebrow Text`, `Body Text`, `Primary Button`) to all three Divi 5 modules (`awbf/start`, `awbf/sessions`, `awbf/time`).

## 1.0.5 — 2026-12-28

### Fixed
- Fixed Divi 5 Visual Builder render crash (`Object.keys` on `undefined`) by embedding full `module.json` metadata, `defaultAttrs`, `defaultPrintedStyleAttrs`, `renderers.styles`, and object-map `Select` options in `awbf-divi5-vb.js`.

## 1.0.4 — 2026-12-28

### Fixed
- Fixed fatal error (`Call to undefined method AWBF_Offers::is_eligible_for_intro_offers()`) when logged-in customers visited the Step 1 Start page; now calls `AWBF_Offers::is_current_user_eligible()`.

## 1.0.3 — 2026-12-28

### Changed
- Wrapped all three Divi 5 modules in Divi 5's native `Module::render()` + `Style::add()` wrapper so standard Divi Design and Advanced settings apply cleanly on the frontend.
- Moved per-page display and filtering options (`intro_eyebrow`, `intro_heading`, `exclude_categories`, `review_quote`, `review_author`) off the global **Amelia → Booking Flow** settings screen onto individual shortcodes and Divi 5 modules.

## 1.0.2 — 2026-12-28

### Added
- Added customizable First Visit intro offers preview card to the right side of `[awbf_start]` for eligible new visitors.

### Fixed
- Boosted CSS specificity on `.awbf-input`, `.awbf-otp-box`, and `ul.awbf-start-intros__list` so Divi 5's global input/list styles cannot override padding or bullets.

## 1.0.1 — 2026-12-28

### Changed
- Added `Update URI`, `GitHub Plugin URI`, and `Primary Branch` headers for managed updates.
- Consolidated WooCommerce Block Checkout birthday collection into the companion **Amelia WooCommerce Customer Link** plugin (`v1.7.0+`) so widget and checkout birthday collection share one settings screen and Mailchimp merge-tag pipeline.

## 1.0.0 — 2026-12-28

### Added
- Initial release: Step 1 passwordless 6-digit email OTP + password fallback + Staff User Switching (`[awbf_start]`), Step 2 intro offers + expandable categories + inline add-ons & packs (`[awbf_sessions]`), Step 3 live Amelia calendar + Morning/Afternoon/Evening filters + multi-slot package scheduling (`[awbf_time]`), standalone `[awbf_offer_summary]`, server-side Intro Offer enforcement, Mailchimp transactional Step 1 sync & cart `line_total` seeding, and 3 native Divi 5 modules.
