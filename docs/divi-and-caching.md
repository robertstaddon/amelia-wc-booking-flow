# Divi 5 Setup, Design Controls, Native Popups & LiteSpeed Caching

## 1. Native Divi 5 Modules

When Divi 5 is active (`et_builder_d5_enabled()`), three native Visual Builder modules register automatically using Divi 5's `Module::render()` and `Style::add()` pipeline:

| Module Name in Visual Builder | Block Slug | Wraps Shortcode |
|---|---|---|
| **Booking Flow — Start / Login** | `awbf/start` | `[awbf_start]` |
| **Booking Flow — Choose Session** | `awbf/sessions` | `[awbf_sessions]` |
| **Booking Flow — Pick a Time** | `awbf/time` | `[awbf_time]` |

### Content Tab Fields per Module

- **Booking Flow — Start / Login (`awbf/start`):**
  - **Pre-selected Amelia Service** *(live dropdown of visible Amelia services)*
  - **Pre-selected Amelia Package** *(live dropdown of visible Amelia packages)*
  - **Heading**, **Subheading**, **Button Text** *(leave blank for automatic context-aware defaults)*
  - **Show Offer Summary Header** *(toggle; default On)*
  - **Inside Divi Popup** *(toggle; default Off — turn On when placed inside a popup)*
  - **Intro Card Eyebrow** *(default `First Visit?`; leave blank to omit)*
  - **Intro Card Heading** *(default `Your intro offers are waiting on the next step.`)*
- **Booking Flow — Choose Session (`awbf/sessions`):**
  - **Heading** *(default `Choose your session`)*
  - **Intro Offers Eyebrow** *(default `BECAUSE IT IS YOUR FIRST VISIT`)*
  - **Intro Offers Heading** *(default `Your intro offers`)*
  - **Catalog Heading** *(default `Or choose any session`)*
  - **Intro Offers Row** *(`Use Plugin Settings` or `Hide on This Page`)*
  - **Exclude Categories (IDs)** *(comma-separated Amelia category IDs; the VB field description lists all available categories & IDs live)*
  - **Review Quote (Right Panel)** & **Review Author (Right Panel)**
- **Booking Flow — Pick a Time (`awbf/time`):**
  - **Heading** *(default `Pick a time.`)*
  - **Review Quote (Right Panel)** & **Review Author (Right Panel)**

### Design & Advanced Tab Controls (All 3 Modules)

Every module automatically inherits your Divi 5 global design tokens (`--gcid-primary-color`, `--gcid-heading-font`, `--gcid-body-font`) and exposes both custom and standard Divi controls:

- **Custom Design Tab Groups:**
  1. **Heading Text** — font family, weight, size, color, line-height, spacing for `.awbf-heading`
  2. **Sub-Headings Text** — typography for section titles, intro card title, category headers, and offer card titles
  3. **Eyebrow Text** — typography for `.awbf-eyebrow`
  4. **Body Text** — typography for general module copy and subheadings (`.awbf-app`, `.awbf-subheading`)
  5. **Primary Button** — background, text typography, and border for `.awbf-btn--primary`
- **Standard Divi Module Groups:** Background, Sizing, Spacing, Border, Box Shadow, Visibility (`Disabled On`), Position, and Z-Index.

---

## 2. Building the 4-Step Progress Bar in Divi

Build a clean 4-step indicator (`1 You` — `2 Session` — `3 Time` — `4 Payment`) at the top of your Start, Choose Session, Pick a Time, and Checkout pages using Divi 5 layout modules (no extra plugin code needed):
- **Completed steps:** solid dark circle with a checkmark (`✓`) — optionally linked back (e.g., link `✓ Session` on Step 3 back to your Choose Session page).
- **Current step:** solid accent-colored circle (`--gcid-primary-color`) with white step number and bold label.
- **Upcoming steps:** subtle bordered circle with muted step number and label.

Save the row as a Divi 5 Library item or global layout pattern so spacing and colors stay identical across all four steps.

---

## 3. Native Divi 5 Popups (Off-Canvas + Interactions)

You can trigger an offer popup directly from homepage cards, banners, or buttons using Divi 5's native **Off-Canvas Canvas (`et_pb_canvas`)** and **Interactions** without any third-party popup plugin.

### Pattern A: One Shared Divi 5 Off-Canvas Popup for All Offers (Recommended)
1. In the Visual Builder on your Offers/Home page, open **Canvases** and add a local Off-Canvas popup (append below main content).
2. Inside the popup container, add a close (`×`) trigger and place **Booking Flow — Start / Login** (`awbf/start`) with:
   - **Pre-selected Amelia Service:** `None` (or a sensible default fallback)
   - **Show Offer Summary Header:** `On`
   - **Inside Divi Popup:** `On`
3. Add a Divi 5 Interaction on the popup container to hide it on page load (or start hidden via CSS) and a `Click → Hide Element` (`removeVisibility`) interaction on the close button / backdrop.
4. On each offer CTA button:
   - Set the button link URL to `#awbf-offer-{SERVICE_ID}` (or `#awbf-package-{PACKAGE_ID}`), or add HTML attribute `data-awbf-service="{SERVICE_ID}"`.
   - Add a Divi 5 Interaction: **Trigger Event:** `Click` → **Effect Action:** `Show Element` (`addVisibility`) → **Target Module:** your popup wrapper.
5. **How it behaves at runtime:**
   - **Logged-out guest or staff:** Clicking any offer button dispatches `awbf:select-offer`, hydrates the shared popup with that specific offer's photo, title, duration, crossed-out regular price, and offer price, and opens the Divi 5 popup.
   - **Already logged-in customer:** `awbf-offer-triggers.js` intercepts the click before the popup opens and jumps straight to **Pick a Time** (`?awbf_service={ID}`).

### Pattern B: Individual Divi 5 Popups per Offer
1. Build a separate Divi 5 Interaction popup per offer and drop **Booking Flow — Start / Login** inside each one with **Pre-selected Amelia Service** set to that specific service, **Button Text** set to `Pick my time`, and **Inside Divi Popup** = `On`.
2. Still set the trigger button's link to `#awbf-offer-{ID}` (or `data-awbf-service="{ID}"`) so already-logged-in customers bypass the popup and jump straight to Step 3.

> **Tip for Divi 5 Interactions:** Always pick the **Target Module** inside the Divi 5 Visual Builder UI (or ensure `et-interaction-trigger-{id}` + `data-interaction-trigger="{id}"` matches `et-interaction-target-{id}` + `data-interaction-target="{id}"` when editing programmatically).

---

## 4. Matching WooCommerce Checkout & Cart Styling (Optional)

Because this plugin leaves WooCommerce Block Checkout and Cart templates completely native, you can match their page background and card surfaces to your Divi booking flow pages with a few lines in **Appearance → Customize → Additional CSS**:
- Target `body.woocommerce-checkout` and `body.woocommerce-cart` (plus Divi's `#et-main-area`, `#main-content`, `.et-l--body`) for a unified soft page background (e.g., `#f6f4ef`).
- Target `.wp-block-woocommerce-checkout-order-summary-block`, `.wp-block-woocommerce-cart-totals-block`, `table.wc-block-cart-items` (use `!important` to override WooCommerce's `background: none !important`), `.wc-block-components-address-card`, and `.wc-block-components-radio-control` for crisp `#ffffff` cards and subtle `#e5e0d8` borders.

---

## 5. LiteSpeed Cache, ESI & Cloudflare

- **Marketing & Offer Pages Stay 100% Cacheable:** `[awbf_start]` and `awbf-offer-triggers.js` never embed per-user expiring nonces into cached page HTML. All state detection (`awbf_state`), OTP requests, logins, and catalog fetches run through uncached `admin-ajax.php` calls with `nocache_headers()`.
- **Cloudflare Visitor IP:** Confirm `CF-Connecting-IP` is active under **Amelia → Booking Flow → Health Check → Detected Visitor IP** so OTP IP rate limits (`otp_max_sends_per_ip_hour`) apply per real visitor rather than one shared Cloudflare proxy IP.
- **LiteSpeed ESI / JS Optimization:** If LiteSpeed ESI or JS Defer/Combine is enabled, test cached Offer pages as both a logged-out guest (incognito) and a logged-in `customer` account before adding manual URL cache exclusions.
- **Divi Static CSS Cache:** After editing Divi 5 module Design settings, clear both LiteSpeed Cache and Divi's static CSS file generation (**Divi → Theme Options → Builder → Advanced → Clear**) if old styles persist.
