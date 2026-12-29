# Mailchimp & Abandoned Carts Guide

## How Contacts & Carts Flow Into Mailchimp

### 1. Step 1 — Start / Login (No Marketing Checkbox)
- When **Step 1 Mailchimp Transactional Sync** is enabled in **Amelia → Booking Flow** (and **Mailchimp for WooCommerce** is configured), brand-new guests created on Step 1 are immediately upserted into your Mailchimp audience with:
  - `status = transactional` (non-subscribed — GDPR/CAN-SPAM safe without a Step 1 marketing checkbox)
  - `FNAME` populated from the guest's First Name
- Existing `subscribed` contacts are checked first via `mailchimp_get_subscriber_status()` and are **never** downgraded.
- Note: Mailchimp only triggers abandoned-cart emails once a WooCommerce cart exists (Step 3 → Checkout). Mailchimp does not allow marketing Customer Journeys to email non-subscribed (`transactional`) contacts who leave before adding an item to cart.

### 2. Step 3 → Step 4 — WooCommerce Cart & Checkout
- Because the guest is already logged in as a WordPress customer before picking a time, **Mailchimp for WooCommerce** captures their cart under their email the moment Amelia adds the booking — even if they abandon before typing anything on Checkout.
- **Accurate Cart Pricing (`line_total` seeding):** By default, Amelia adds cart items with a `$0` base product price until WooCommerce recalculates totals, which can cause Mailchimp abandoned-cart payloads to report `$0`. This plugin hooks `woocommerce_add_cart_item` (before Mailchimp's priority-10 `woocommerce_add_to_cart` listener) and seeds `line_total` and `line_subtotal` with the exact calculated Amelia service, extras, guest count, or package price.
- **Per-Category WooCommerce Products:** Assign one hidden WooCommerce product per Amelia category (~6 products) so Mailchimp abandoned-cart emails display the matching modality name and thumbnail photo.

### 3. Step 4 — Marketing Opt-In & Optional Date of Birth
- Full marketing opt-in remains on WooCommerce Checkout via **Mailchimp for WooCommerce**'s native newsletter checkbox.
- Optional WooCommerce Block Checkout **Date of birth** collection is managed in the companion **Amelia WooCommerce Customer Link** plugin (`v1.7.1+`) under **Amelia → Customer Link → Birthday collection**:
  - Adds a single optional native `date` input (`Date of birth (optional)`) on WooCommerce 11.2+ Block Checkout (with graceful text fallback on older WooCommerce) and customizable promo text above the field.
  - Saves `YYYY-MM-DD` to Order meta, WP user meta, and Amelia's native customer `birthday` column when empty (visible under **Amelia → Customers**).
  - Automatically discovers your Mailchimp audience's `birthday`-type merge tag (e.g., `MMERGE10`) and syncs `MM/DD` for subscribed contacts (including a 90-second single cron retry for first-time checkout opt-ins).

---

## Important Conflict Checks
- **Mailchimp for WooCommerce → Audience → Submit subscribed only:** Confirm this is **OFF** if you want non-subscribed (`transactional`) guests to receive Mailchimp's single transactional abandoned-cart email.
- **Amelia WooCommerce Customer Link → Mailchimp:** If you do not want non-opted Step 1 registrations auto-subscribed to full marketing, keep *"Subscribe on customer add"* turned **OFF** in **Amelia → Customer Link**.
- **Duplicate Abandoned-Cart Plugins:** Deactivate any other abandoned-cart plugin (such as WooCommerce Cart Abandonment Recovery) before enabling Mailchimp's abandoned-cart email so guests never receive duplicate reminders.
- **Testing Caveat:** Mailchimp for WooCommerce ignores WordPress `administrator` accounts by default — always test abandoned-cart and birthday syncs using a `customer` (or `wpamelia-customer`) account in an incognito window.
