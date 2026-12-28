# Divi 5 Setup, Native Popups & LiteSpeed Caching

## 1. Native Divi 5 Modules
When Divi 5 is active, three modules appear automatically in the Visual Builder:
- **Booking Flow — Start / Login** (`awbf/start`)
- **Booking Flow — Choose Session** (`awbf/sessions`)
- **Booking Flow — Pick a Time** (`awbf/time`)

Each module inherits your Divi 5 global typography and color tokens (`--gcid-primary-color`, `--gcid-heading-font`, `--gcid-body-font`) and accepts standard Divi spacing, border, background, and sizing controls.

## 2. Building the 4-Step Progress Bar in Divi
Place a 4-column or horizontal flex row at the top of each of your four flow pages (Start, Choose Session, Pick a Time, Checkout) highlighting the active step (`1 You`, `2 Session`, `3 Time`, `4 Payment`). Save it as a Divi preset or global layout section so styling stays consistent with zero extra plugin code.

## 3. Native Divi 5 Popups (Two Supported Patterns)

### Pattern A: Individual Divi 5 Popups per Offer (Zero Triggers Needed)
1. Build a popup section/module on your Offers page using **Divi 5 Interactions** (`Click -> Add Visibility` on your offer button; `Click -> Remove Visibility` on your close icon).
2. Drop **Booking Flow — Start / Login** inside the popup, pick the **Pre-selected Amelia Service** (or Package), set **Button Text** to `Pick my time`, and enable **Inside Divi Popup**.
3. Optionally add `data-awbf-service="12"` (or link `#awbf-offer-12`) to the offer trigger button so **already-logged-in customers** bypass the popup and go straight to Pick a Time!

### Pattern B: One Shared Divi 5 Popup for All Offers
1. Build one Divi 5 Interaction popup containing **Booking Flow — Start / Login** with **Show Offer Summary Header** = On, **Inside Divi Popup** = On, and Pre-selected Service = `None`.
2. Wire every offer button to open that same popup via Divi 5 Interactions AND set the button's URL to `#awbf-offer-{ID}` (or add HTML attribute `data-awbf-service="{ID}"` / `data-awbf-package="{ID}"`).
3. Clicking any offer button dynamically populates the photo, name, duration, crossed-out price, and offer price — or jumps straight to Pick a Time if the visitor is already logged in.

## 4. LiteSpeed Cache, ESI & Cloudflare
- `[awbf_start]` does **not** embed expiring per-user nonces into static HTML; all state checks (`awbf_state`), OTP requests, and logins run over uncached `admin-ajax.php` calls, keeping marketing/offer pages fully LiteSpeed-cacheable.
- Confirm your server restores real visitor IPs behind Cloudflare (`CF-Connecting-IP` is checked automatically on **Amelia -> Booking Flow -> Health Check**).
- If using `abundant-updates` + LiteSpeed ESI, test cached Offer pages as a logged-out guest and as a logged-in customer before adding any manual URL cache exclusions.
