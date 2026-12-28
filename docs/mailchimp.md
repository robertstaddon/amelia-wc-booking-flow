# Mailchimp & Abandoned Carts Guide

## How Contacts Flow Into Mailchimp

1. **Step 1 (Start / Login — No Marketing Checkbox):**
   - When **Step 1 Mailchimp Transactional Sync** is enabled in **Amelia -> Booking Flow**, newly created guests are upserted into your Mailchimp audience via **Mailchimp for WooCommerce** with `status = transactional` (non-subscribed) and `FNAME` populated.
   - Existing `subscribed` contacts are **never** downgraded.
   - Note: Mailchimp only sends abandoned-cart emails once a cart exists (Step 3 / Checkout); Mailchimp does not allow marketing Customer Journeys to email non-subscribed contacts who leave on Step 2.
2. **Step 3 -> Step 4 (WooCommerce Cart & Checkout):**
   - Because the customer is already logged in when they pick a time, **Mailchimp for WooCommerce** immediately captures their cart under their email as soon as Amelia adds the booking — even if they never type anything on Checkout.
   - This plugin seeds `line_total` on `woocommerce_add_cart_item` before Mailchimp's priority-10 hook fires, ensuring the **exact calculated booking price** (never `$0`) is synced.
   - Assign one WooCommerce product per Amelia category (~6 products) so abandoned-cart emails display the matching modality name and photo.
3. **Marketing Opt-In & Birthday (Step 4 Checkout):**
   - Full marketing opt-in stays on WooCommerce Checkout via Mailchimp for WooCommerce's native newsletter checkbox.
   - Optional Checkout Birthday collection (Month + Day) is managed in **Amelia → Customer Link → Birthday collection** (`amelia-wc-customer-link` v1.7.0+), which writes `1904-MM-DD` (sentinel leap year) to Amelia when empty and syncs `MM/DD` dynamically to your Mailchimp audience's birthday merge field (e.g., `MMERGE10`) for subscribed contacts.

## Important Conflict Checks
- Confirm **Mailchimp for WooCommerce -> Audience -> Submit subscribed only** is **OFF** if you want non-subscribed guests to receive Mailchimp's single transactional abandoned-cart email.
- Check **Amelia -> Customer Link** (`AWCL_Mailchimp`): turn off *"Subscribe on customer add"* if you do not want non-opted Step 1 registrations auto-subscribed.
- Deactivate any duplicate abandoned-cart recovery plugin (such as Cart Abandonment Recovery) before enabling Mailchimp's abandoned-cart email so guests never get two sequences.
