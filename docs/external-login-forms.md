# Using External Login Forms (Optional)

Step 2 (`[awbf_sessions]`) and Step 3 (`[awbf_time]`) do **not** require `[awbf_start]`. They only inspect:
1. The currently logged-in WordPress user (or allow guest booking if enabled in settings).
2. Optional URL query parameters passed to your Pick a Time page:
   - `?awbf_service={AMELIA_SERVICE_ID}`
   - `?awbf_package={AMELIA_PACKAGE_ID}`
   - Optional extras & guest count: `&awbf_extras={EXTRA_ID}:{QTY}&awbf_persons={COUNT}`

Any external login/onboarding plugin (such as Gravity Forms, WooCommerce My Account, or a custom SSO flow) can sit in front of Step 2/Step 3 simply by authenticating the WordPress user and redirecting them to your Choose Session or Pick a Time page URL.
