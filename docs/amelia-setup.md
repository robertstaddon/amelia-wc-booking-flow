# Amelia Setup Guide

## 1. Payment Gateway & WooCommerce Integration
- In **Amelia → Settings → Payments → WooCommerce**, enable WooCommerce integration and ensure **Redirect to WooCommerce Checkout** is active.
- Keep WooCommerce's native **Checkout Block** (or Classic Checkout) enabled; this plugin never overrides Checkout templates or restricts configured payment gateways.
- If you run the companion **Amelia WooCommerce Customer Link** plugin, every Amelia customer stays linked to a WordPress customer account and Checkout billing fields prefill automatically. When Customer Link is not installed, this plugin provides a built-in empty-field prefill fallback on `woocommerce_add_to_cart`.

---

## 2. Intro Offers Category (Optional)
1. Create a dedicated category in **Amelia → Services → Categories** (e.g., `Intro Offers (Hidden)`).
2. Add **1–6 visible services** inside that category with their intro pricing, duration, description, photo, and assigned rooms/providers.
3. In **Amelia → Booking Flow**, select that category under **Intro Offers Category** and choose **Who Sees Intro Offers** (`First-time guests only` is recommended).
4. Save settings to reveal the **Regular Price Comparison & Offer Links** table:
   - Pair each intro service with its corresponding regular-price service so the crossed-out regular price (e.g., ~~`$75`~~ `$39`) appears on Step 1, Step 2, and Offer Popups.
   - Copy the generated `#awbf-offer-{ID}` anchor or direct `?awbf_service={ID}` link for homepage cards, emails, or ads.
5. If **Intro Offers Category** is left unset (`— None —`), no intro offers section is rendered on Step 1 or Step 2.
6. To hide additional internal or marketing categories (e.g., `Marketing (Hidden)`) from *"Or choose any session"*, enter their comma-separated Amelia category IDs in the **Exclude Categories (IDs)** setting on the **Booking Flow — Choose Session** Divi 5 module (or `exclude_categories="10"` on `[awbf_sessions]`).

### How First-Time Eligibility & Enforcement Works
When **Who Sees Intro Offers** is set to **First-time guests only**:
- Eligibility checks all Amelia customer records matching either the guest's **email address** or the **normalized last 10 digits of their phone number**.
- Any prior `approved` or `no-show` appointment, `approved` purchased package, or paid `pending` booking marks the guest as returning (ineligible).
- **Declined cards & abandoned retries never lock out a new guest:** `cancelled` and `rejected` bookings are ignored, and `pending` bookings tied to an unpaid/failed/draft WooCommerce order (with no transaction ID, payment intent ID, or paid date) are also ignored.
- **One intro offer per order:** Multiple intro offers in the same cart are blocked automatically.
- **Server-side enforcement at every layer:** Even if a returning customer visits a direct `?awbf_service=` link or attempts to check out with a second email using their existing phone number, eligibility is enforced on Step 1 routing, Step 3 pre-handoff, `amelia_before_wc_cart_filter`, `woocommerce_check_cart_items`, Classic Checkout, and Block Checkout (`woocommerce_checkout_validate_order_before_payment` at priority `5`, running ahead of Amelia's priority `10` slot hold).

---

## 3. Session Packs & Multi-Slot Scheduling Rules
- Visible Amelia packages automatically appear inline beneath matching categories when **Session Packs** is enabled under **Amelia → Booking Flow**.
- Step 3 (`[awbf_time]`) honors every package's native Amelia scheduling rules:
  - **`maximumScheduled = 0`:** Skips the calendar on Step 3 and hands straight off to WooCommerce Checkout.
  - **`minimumScheduled = 0`:** Offers a **Skip scheduling & book later** button on Step 3 so guests can buy the pack immediately and schedule sessions later.
  - **`maximumScheduled > 1`:** Lets guests schedule multiple slots up to `maximumScheduled`, preventing self-double-booking and listing all chosen slots in the summary panel.
  - **`sharedCapacity` packages (multi-service packs):** Lets guests choose which included service each slot is for.
- When **My Appointments URL** is configured in **Amelia → Booking Flow**, returning customers who already own unused package credits see a helpful banner on Step 2 linking straight to their prepaid bookings.

---

## 4. Per-Category WooCommerce Products (Recommended for Mailchimp)
- Mailchimp's Abandoned Cart API pulls the product name and thumbnail image from the synced WooCommerce product catalog, while this plugin seeds the **exact calculated booking price** on `woocommerce_add_cart_item`.
- Instead of using one generic `"Appointment"` WooCommerce product for every service (or maintaining dozens of 1-to-1 products), create **one hidden WooCommerce product per category** (e.g., Full Contrast, Red Light, Hyperbaric Oxygen, Sauna, Cold Plunge, Ammortal) with a clean photo and assign it in each Amelia service's **Settings → Payments → WooCommerce Product** dropdown.
