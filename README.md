# Amelia WooCommerce Booking Flow

A modular, theme-agnostic custom booking flow plugin for **Amelia Booking** and **WooCommerce** with built-in passwordless email OTP login, intro offers, session packs, full multi-slot Amelia package scheduling, native WooCommerce Block Checkout enhancements, and optional **Divi 5** modules.

## Requirements

- WordPress 6.0+ / PHP 7.4+
- **WooCommerce** (Block Checkout supported natively)
- **Amelia Booking** (configured to use WooCommerce as payment gateway)

No Gravity Forms, OTP plugins, or page builders are required. Divi 5 modules load automatically only when Divi 5 is active.

## Quick Start

1. Install and activate **Amelia WooCommerce Booking Flow**.
2. Create three pages (any slugs you like — nothing is hardcoded):
   - **Step 1 (Start / Login):** place `[awbf_start]` or Divi 5 **"Booking Flow — Start / Login"**
   - **Step 2 (Choose Session):** place `[awbf_sessions]` or Divi 5 **"Booking Flow — Choose Session"**
   - **Step 3 (Pick a Time):** place `[awbf_time]` or Divi 5 **"Booking Flow — Pick a Time"**
3. Open **Amelia -> Booking Flow** and assign those three pages.
4. *(Optional)* Select an Amelia category for **Intro Offers** (up to 6 visible services; leave unset to hide intro offers), pair comparison regular services for crossed-out pricing, and exclude hidden categories. (Optional WooCommerce Block Checkout birthday collection and Staff User Switching live in the companion **Amelia WooCommerce Customer Link** plugin under **Amelia → Customer Link**.)

## Shortcodes

| Shortcode | Purpose | Key Attributes |
|---|---|---|
| `[awbf_start]` | Step 1 Name + Email capture, customer creation, 6-digit email OTP, password fallback, Staff User Switching, First Visit intro preview card | `service_id`, `package_id`, `heading`, `subheading`, `button_text`, `show_summary="on"`, `in_popup="off"`, `intro_eyebrow="First Visit?"`, `intro_heading` |
| `[awbf_sessions]` | Step 2 Intro offers (1–6), expandable categories, inline add-ons/group capacity, inline session packs, sticky summary card | `heading`, `intro_eyebrow`, `intro_heading`, `catalog_heading`, `show_intros="default\|off"`, `exclude_categories="10"`, `review_quote`, `review_author` |
| `[awbf_time]` | Step 3 Live Amelia availability calendar, Morning/Afternoon/Evening tabs, multi-slot package scheduler, `/payment/wc` handoff | `heading`, `review_quote`, `review_author` |
| `[awbf_offer_summary]` | Optional standalone photo/title/price header for custom popups | `service_id`, `package_id` |

## Documentation

- [Amelia Setup (Intro Offers, Categories, Packs & Per-Category WC Products)](docs/amelia-setup.md)
- [Divi 5 Layouts, 4-Step Progress Bar, Native Popups & LiteSpeed Caching](docs/divi-and-caching.md)
- [Mailchimp Transactional Sync & Abandoned Carts](docs/mailchimp.md)
- [Using External Login Forms (e.g., Gravity Forms)](docs/external-login-forms.md)
- [Troubleshooting & Post-Update Checklist](docs/troubleshooting.md)
