# Using External Login Forms (Optional)

Step 2 (`[awbf_sessions]`) and Step 3 (`[awbf_time]`) are completely decoupled from `[awbf_start]`. You can replace Step 1 with **Gravity Forms** (e.g., User Registration + CosmicGiant OTP), **WooCommerce My Account**, or any custom SSO/membership login flow without changing plugin code.

## How Steps 2 & 3 Detect the Visitor

Steps 2 and 3 only check:
1. The currently authenticated WordPress user (`is_user_logged_in()`), **or**
2. **Guest Booking Fallback** (`allow_guest_booking = 1` in **Amelia → Booking Flow**), which lets logged-out visitors pick a session and time and provide their name/email/phone on WooCommerce Checkout.

## Passing Pre-Selected Services, Packages, Extras & Guest Count

After your external form authenticates the WordPress user, redirect them to either your **Choose Session** page or directly to your **Pick a Time** page using standard query parameters:

| Parameter | Target Page | Example | Notes |
|---|---|---|---|
| `awbf_service` | Pick a Time (or Start) | `/pick-a-time/?awbf_service=32` | Pre-selects Amelia Service ID `32` and skips Step 2. |
| `awbf_package` | Pick a Time (or Start) | `/pick-a-time/?awbf_package=5` | Pre-selects Amelia Package ID `5` and skips Step 2. |
| `awbf_extras` | Pick a Time | `&awbf_extras=2:1,4:2` | Comma-separated `extraId:quantity` pairs. |
| `awbf_persons` | Pick a Time | `&awbf_persons=2` | Number of guests (within the service's Amelia capacity). |
| `awbf_selected` | Choose Session | `/choose-session/?awbf_selected=12` | Opens and highlights Service ID `12` inside its category. |

## Example: Gravity Forms Confirmation Redirect

1. Configure your Gravity Form + **Gravity Forms User Registration** feed (with **Automatically log in user** enabled) or login plugin.
2. Set the form's **Confirmation Type** to **Redirect**:
   - General booking form → `https://example.com/choose-session/`
   - Specific offer form → `https://example.com/pick-a-time/?awbf_service=32` (or dynamic merge tag `?awbf_service={Service ID:3}`).
3. Leave **Step 1: Start / Login Page** in **Amelia → Booking Flow** pointing to the page hosting your Gravity Form so unauthenticated visitors who land directly on Step 2 or Step 3 are redirected back to your form cleanly.

> **Intro Offer Enforcement Still Applies:** Even when using an external login form, all server-side Intro Offer eligibility checks (email + phone check, single intro per order, and Block Checkout priority-5 validation) continue to protect your Intro Offers category automatically.
