# Amelia WooCommerce Booking Flow

A modular, theme-agnostic custom booking flow plugin for **Amelia Booking** and **WooCommerce** featuring built-in passwordless 6-digit email OTP login, password fallback, front-desk Staff User Switching, first-visit Intro Offers with server-side enforcement, inline Session Packs with full multi-slot Amelia package scheduling, native WooCommerce Block Checkout compatibility, and optional **Divi 5** Visual Builder modules.

## Booking Flow Overview

```text
Standard Flow:
  Step 1: Start / Login ([awbf_start])
    ├─ Brand-new guest  → Creates WP customer, sends WP welcome email, logs in, optional Mailchimp transactional sync
    ├─ Returning guest  → Sends 6-digit hashed email OTP (with subtle "Use my password instead" fallback)
    └─ Logged-in staff  → Finds/creates guest and offers a 1-click "Switch to guest & continue" button
        ↓
  Step 2: Choose Session ([awbf_sessions])
    └─ First-visit Intro Offers (1–6) + expandable categories, inline add-ons, group size, & inline Session Packs
        ↓
  Step 3: Pick a Time ([awbf_time])
    └─ Live Amelia calendar, Morning / Afternoon / Evening filters, multi-slot package scheduler → POST /payment/wc
        ↓
  Step 4: WooCommerce Checkout (Native Block or Classic Checkout — untouched)

Direct Offer Popup / Link Fast-Track:
  Offer button (#awbf-offer-{ID} or data-awbf-service="{ID}")
    ├─ Logged-out guest → Opens popup with [awbf_start in_popup="on"] → skips Step 2 → Step 3 Pick a Time
    └─ Logged-in guest  → Bypasses popup entirely → jumps straight to Step 3 Pick a Time
```

## Requirements

- **WordPress** 6.0+ / **PHP** 7.4+
- **WooCommerce** (native Block Checkout and Classic Checkout supported)
- **Amelia Booking** (configured with WooCommerce as the payment gateway)

No Gravity Forms, third-party OTP plugins, or page builders are required.

### Optional Companion Integrations
- **Divi 5:** Three native Divi 5 Visual Builder modules (`awbf/start`, `awbf/sessions`, `awbf/time`) with Content, Design, and Advanced tab controls load automatically only when Divi 5 is active.
- **Amelia WooCommerce Customer Link (`amelia-wc-customer-link`):** Recommended companion plugin providing automatic Amelia ↔ WordPress customer linking, optional WooCommerce Block Checkout native Date of birth collection, and customer-only Staff User Switching permissions for `wpamelia-manager`.
- **User Switching:** Enables 1-click front-desk switching from Step 1 when a logged-in staff member books on a guest's behalf.
- **Mailchimp for WooCommerce:** Enables optional Step 1 transactional contact sync (`status = transactional`) and accurate abandoned-cart pricing on Step 3 → Checkout.

## Quick Start

1. Install and activate **Amelia WooCommerce Booking Flow**.
2. Create three WordPress pages (any slugs you prefer — no page slugs are hardcoded):
   - **Step 1 (Start / Login):** place `[awbf_start]` or Divi 5 **"Booking Flow — Start / Login"**
   - **Step 2 (Choose Session):** place `[awbf_sessions]` or Divi 5 **"Booking Flow — Choose Session"**
   - **Step 3 (Pick a Time):** place `[awbf_time]` or Divi 5 **"Booking Flow — Pick a Time"**
3. Open **Amelia → Booking Flow** and assign those three pages under **Pages & Shortcodes**.
4. *(Optional)* Configure **Intro Offers** under **Amelia → Booking Flow** (pick an Amelia category with 1–6 visible services, choose eligibility visibility, and pair each intro service with its regular service for crossed-out pricing). Leave **Intro Offers Category** unset to hide intro offers.
5. *(Optional)* Configure per-page display options directly on each shortcode or Divi 5 module:
   - On **Start / Login:** `intro_eyebrow`, `intro_heading`, pre-selected `service_id`/`package_id`, and `in_popup`.
   - On **Choose Session:** `exclude_categories` (comma-separated Amelia category IDs to hide), `show_intros`, `review_quote`, and `review_author`.
   - On **Pick a Time:** `heading`, `review_quote`, and `review_author`.
6. Review the **Health Check** table at the bottom of **Amelia → Booking Flow** to verify catalog counts, Divi 5 status, Mailchimp status, User Switching, and visitor IP detection.

## Shortcodes at a Glance

| Shortcode | Purpose | Key Attributes |
|---|---|---|
| `[awbf_start]` | Step 1 Name + Email capture, account creation, 6-digit email OTP, password fallback, Staff User Switching, First Visit intro preview card | `service_id`, `package_id`, `heading`, `subheading`, `button_text`, `show_summary`, `in_popup`, `intro_eyebrow`, `intro_heading` |
| `[awbf_sessions]` | Step 2 Intro offers (1–6), expandable categories, inline add-ons & guest count, inline session packs, sticky summary card & optional testimonial | `heading`, `intro_eyebrow`, `intro_heading`, `catalog_heading`, `show_intros`, `exclude_categories`, `review_quote`, `review_author` |
| `[awbf_time]` | Step 3 Live Amelia availability calendar, Morning/Afternoon/Evening tabs, multi-slot package scheduler, `/payment/wc` handoff & optional testimonial | `heading`, `review_quote`, `review_author` |
| `[awbf_offer_summary]` | Standalone photo/title/price header for custom popups or landing sections | `service_id`, `package_id` |
| `[awbf_steps]` | Optional 4-step progress bar; set `amelia_only="on"` on WooCommerce Checkout to show only when an Amelia booking is in the cart | `current`, `amelia_only`, `step1`, `step2`, `step3`, `step4`, `link_sessions` |

See the [Settings, Shortcodes & URL Parameters Reference](docs/settings-and-shortcodes.md) for every setting, default, placeholder, attribute, and example.

## Documentation

- [Settings, Shortcodes & URL Parameters Reference](docs/settings-and-shortcodes.md) — Every option under **Amelia → Booking Flow**, all shortcode attributes, URL parameters, OTP placeholders, and Staff Switching behavior.
- [Amelia Setup (Intro Offers, Categories, Packs & Per-Category WC Products)](docs/amelia-setup.md) — Configuring Amelia WooCommerce checkout, intro offer eligibility & enforcement rules, package scheduling, and per-category WC products.
- [Divi 5 Layouts, Design Controls, Native Popups & LiteSpeed Caching](docs/divi-and-caching.md) — Native Divi 5 module settings & Design tab groups, 4-step progress bar, Off-Canvas + Divi 5 Interactions popups, Checkout styling, and LiteSpeed/Cloudflare caching.
- [Mailchimp Transactional Sync & Abandoned Carts](docs/mailchimp.md) — Step 1 transactional upsert, Step 3 cart price seeding, Checkout marketing opt-in, companion Checkout Date of birth sync, and conflict checks.
- [Using External Login Forms (e.g., Gravity Forms)](docs/external-login-forms.md) — Bypassing `[awbf_start]` with your own login/registration plugin or guest booking mode.
- [Developer, Theming & Architecture Reference](docs/developers.md) — CSS custom properties, WordPress hooks & filters, JS events, AJAX endpoints, and OTP security invariants.
- [Troubleshooting & Post-Update Checklist](docs/troubleshooting.md) — Health Check guide, common issues, and regression testing checklist after Amelia/WooCommerce updates.
- [Changelog](CHANGELOG.md) — Release history.
