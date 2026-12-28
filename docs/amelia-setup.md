# Amelia Setup Guide

## 1. Payment Gateway
- In **Amelia -> Settings -> Payments -> WooCommerce**, enable WooCommerce integration and ensure **Redirect to WooCommerce Checkout** is active.
- Keep WooCommerce's native **Checkout Block** enabled; this plugin never overrides Checkout Block templates or restricts payment gateways.

## 2. Intro Offers Category (Optional)
- Create a dedicated category in **Amelia -> Services -> Categories** (e.g., `Intro Offers (Hidden)`).
- Add 1–6 visible services inside that category with their intro pricing, duration, description, photo, and assigned rooms/providers.
- In **Amelia -> Booking Flow**, select that category under **Intro Offers Category** and pair each intro service with its regular service so the crossed-out regular price displays automatically.
- If **Intro Offers Category** is left unset (`— None —`), no intro offers section is rendered.
- Exclude any internal/marketing categories (such as `Marketing (Hidden)`) under **Exclude Categories from "Or choose any session"**.

## 3. Session Packs & Scheduling Rules
- Visible Amelia packages automatically appear under matching categories when **Session Packs** is enabled.
- Step 3 (`[awbf_time]`) honors every package's Amelia rules:
  - `maximumScheduled = 0`: skips Step 3 and hands straight off to WooCommerce Checkout.
  - `minimumScheduled = 0`: offers a **Skip scheduling & book later** button on Step 3.
  - `maximumScheduled > 1`: lets guests schedule multiple slots up to `maximumScheduled`, preventing self-double-booking and showing scheduled slots in the summary panel.
  - `sharedCapacity` packages (covering multiple services): lets guests pick which included service each slot is for.

## 4. Per-Category WooCommerce Products (Recommended for Mailchimp)
- Mailchimp's Abandoned Cart API pulls the product name and image from the synced WooCommerce product catalog while this plugin ensures the **exact calculated booking price** is passed on `woocommerce_add_cart_item`.
- Assign one hidden WooCommerce product per category (e.g., Full Contrast, Sauna, Cold Plunge, Red Light, Hyperbaric Oxygen, Ammortal) in each Amelia service's **Settings -> Payments -> WooCommerce Product** dropdown.
