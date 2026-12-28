# Planning conversation

Planning for the Libertyville Longevity booking flow, Dec 26 to Dec 28, 2026.

Robert's messages are quoted. The assistant's replies are shown in the order they were written; short progress notes between tool calls are included, and the tool calls themselves are left out.

The early replies describe earlier versions of the plan, so some of them no longer match `../PLAN.md`. The plan file is the current version.

Not included: two automated notices on Dec 27 saying background tasks had finished, and an automated summary message.

Screenshots are in `screenshots/`.

---

## 1. Robert  
Saturday, Dec 26, 2026, 11:23 AM (UTC-6)

> I need to make some changes to the woocommerce checkout flow with Amelia and WooCommerce. I have the option of using Cartflows pro, Gravity Forms, or any other premium WordPress or WooCommerce plugin. I'm using Divi 5 on this site. I want the final checkout page to stay with Woocommerce. And I want to continue keeping Amelia as the booking engine, although we may need to move away from their "Step-by-step" guided booking experience and customize our own. I've disabled the "first-visit" and "single-visit" custom plugins on this site and I've created a new GitHub repository called "amelia-wc-booking-flow" for this. I'd like to keep as much with Amelia as possible instead of needlessly rewriting code so that updates to Amelia will continue to benefit from functionality. But I want the booking flow to work this way. I don't mind integrating with CartFlows or something else like that if it is close to what I need to do. You can see from the screenshots how I'd like it to work:
>
> 1) They enter their first name and email and click Continue. The idea is that this is the lead capture that will pipe them into MailChimp right away for abandoned cart emails and such.
>
> 2) If they are a returning guest they will get a code emailed to them to log in or be able to enter their password. If they are a new guest it would skip that.
>
> 3) They would choose their session. Special offers would be featured at the top. Or they could choose any session below.
>
> 4) They would go to a "Pick a time" screen to choose a date and time. Amelia has this built in
>
> 5) Confirm and Pay would be the standard WooCommerce Checkout
>
> The design doesn't have to look exactly like this but this is the general concept of how I'd like to create a custom plugin to achieve this flow with Amelia and WooCommerce using as much of the current code and framework in those plugins as possible and only adding code for what extra is needed to make this happen. Divi 5 is our page layout engine on the site.

![Screenshot from Robert](screenshots/image-7ca8f7a0-24ac-4272-ac71-462723d9a10a.png)

![Screenshot from Robert](screenshots/image-b9db4b7d-8ae4-4fae-98fb-4e948e7c2949.png)

![Screenshot from Robert](screenshots/image-2936a3bd-0548-49bc-be52-ee1de7953921.png)

### Assistant

I'll look at the existing repos and at how Amelia hands bookings to WooCommerce before proposing anything.

I'm starting with research in plan mode, so I'll do a quick pre-read before asking any questions. Next I'm going to look through the repos.

I'm sending out explore subagents to look at the Amelia front end, the WooCommerce backend, and the plugins at the same time. While they run, I'll read the current site state through novamira in read-only mode.


The new repo is empty, so I'm sending four parallel research passes to cover the disabled offer logic in libertyville-longevity-plugins and the related systems.

Both a live site and a dev site for Libertyville are connected. I'll check the real configuration with read-only calls: services, checkout type and active plugins.

Both dev and live are in play here. Reading through the novamira skill first makes sense, since a read there needs execute access, and plan mode only permits read-only actions, so I'll keep to read-only discovery on dev: the plugin list, the checkout page type, and the amelia services.

I'm checking whether the appointment form's customFields can be empty, which would keep the payload minimal. The First Visit embed-and-hide approach looks brittle, so building my own time UI on /slots seems cleaner, but the user wants Amelia's built-in features used as much as possible, which is the key decision I still need to weigh with the embed option.

I'd weigh recommending a thin calendar built on Amelia's /slots and /payment/wc endpoints, since Amelia would still handle availability, pricing, and booking creation. The embed route would still put a contact info step after the time pick, which would need an autopilot click to get past. Before settling on that, I want to check the live site.

I'm checking the last name handling: the customer's last name and phone aren't sent to Amelia at step 1, only collected at WooCommerce checkout, so I need to see whether Amelia pulls them from the WC billing data in createBookings or processRequest. I'm also wondering whether a blank last name trips a required-field check there.

I'm checking whether the handler enforces a minimum phone length in the settings, and I also need to look at the Novamira site abilities failure. I'll try the CLI directly with the doctor command and fetch the public pages.


HQ can't reach either site, so I'm trying the Novamira CLI directly and checking the public pages, and I'll also look at how Amelia handles the last name and phone collected only at checkout.

The hook amelia_before_booking_added_filter is where the last name and phone get pulled from the order billing into the booking, so I'm checking that. Next I'll read the output.


The amelia_before_booking_added_filter hook runs while the WooCommerce order is available, so I can copy the checkout's last name and phone onto the booking there. Next I'll read the catalog output and query the dev site read-only.

I'm noting that Amelia is 9.12 on dev and 9.11 locally, plus the custom Rooms and Transpired Webhook plugins and Cart Abandonment Recovery being active. The extras (sauna, cold plunge, red light, HBOT) each have 2-3 options that I need to handle, so I'll check whether they're mandatory, and the packages need the same look. I also realize execute-php isn't a read-only tool, which matters for plan mode.

I'm limiting myself to read-only tools here, since execute-php isn't read-only and can't run in plan mode. That leaves the Amelia settings and extras lists, the checkout page content, the WooCommerce setup check, and the Divi page. On the public side I'll fetch the checkout HTML to detect blocks and test the slots endpoint.


The dev site is reachable and runs Amelia 9.12 (your local copy is 9.11), with Amelia Rooms and Cart Abandonment Recovery active. I'm checking the remaining facts through read-only abilities and public GET endpoints next.

Block checkout is confirmed, and most services have paid add-ons that lengthen the appointment, which the mockups don't show. Last checks: Amelia settings, `amelia-rooms`, and what's on Book Now.

I'm noting that checkout works as block checkout, and that 15 of the 23 services have add-ons whose duration affects slots. Packages are sold as packs, with "See packs" links. The slot format differs from the documented one, using structured 'e' and 'l' fields. Next I'll read the amelia-rooms and settings, the Book Now content, and whether cart abandonment capture is possible.

One possible snag: Amelia's `Name` value object rejects empty names, and your step 1 doesn't ask for a last name. I'll check that before we settle on the flow.

I've found a likely problem: the Amelia Name value object throws when the name is empty, so I need to check whether an empty last name gets through the factory and the reservation service before I trust the first-name-only path.

I still need to confirm that `inspectCustomerInfo` behaves the same with both false and true, and I'm going to check whether the payload's lastName is actually required, since that would settle whether an empty last name can reach the value object.

Empty last name is acceptable, but the lastName key still has to be sent, and phone too. I'd misread that earlier, so I'm correcting it. An existing customer's empty lastName won't get updated, but a new customer is created at order time, so filling lastName in amelia_before_booking_added_filter gets it stored. If the name-mismatch check in inspectCustomerInfo is enabled, it can fail, though for returning guests who are verified and logged in, the stored names are what gets sent, so that's fine.

I'm checking whether the parameter for admin-only booking at any time is structured, since that would limit it to admins. Next I'm turning to abandoned cart emails: whether Cart Abandonment Recovery and Mailchimp's abandoned cart feature could both run here, and how Mailchimp's consent rules apply to contacts who haven't opted in. I still need to settle whether an abandoned cart email can go to a non-subscribed contact.

Next I'm weighing how to define the first-visit offers: either dedicated hidden Amelia services in an "Intro offers" category, or a price override on the regular services. I'm leaning toward the hidden-service approach since it keeps pricing and room setup inside Amelia, with server-side checks to block ineligible bookings. I also need to think about whether showing that an email has booked before could reveal that someone is a client of the center.

I'm weighing whether to ask the user about a custom time picker versus embedding Amelia's own, since a custom one would mean moving away from Amelia's built-in step flow, and I'm leaning toward a thin custom UI over Amelia's endpoints. I also need to decide where the add-ons for the 17 services that have them should appear, since the mockup doesn't show them.

I'm weighing how to handle the add-ons on the 17 services that have them, since the mockup doesn't show where they'd go; my default is inline checkboxes under the selected session on step 2, because add-on durations change available slots. I also need to flag that package holders redeeming prepaid sessions falls outside this flow, so I'd point them to My Appointments rather than build it in. Finally, the Mailchimp consent question is a real decision for the user, so I'll ask whether to subscribe contacts right away with a notice or keep them non-subscribed behind a checkbox.

I'm counting the services that have add-ons: eight in the first group and ten in the second, which makes 18 before removing the hidden one, leaving 17 public services.

Checking the time-slot and service counts against the mockup: 17 of the 23 public services carry add-ons, and the live site's calendar script runs through Amelia's own buttons, which makes it fragile. Dev is on 9.12 while live is on 9.11, so I'll sync them before building.

Next I'm checking the slot endpoint: the anonymous call works on dev, but the payment route hasn't been tested yet. Once that's confirmed, I'll write a short message and ask the user my questions.


The plugin approach works, with Amelia still handling availability, pricing, and the WooCommerce handoff, but I need your decisions on two points before I write the plan: the time screen, since Amelia's calendar brings its own name and email step, and whether intro offers should be hidden Amelia services.

Question asked:

**Two decisions before the plan**

How should the **Pick a time** screen work?

- Our own calendar screen, using Amelia's live availability and its WooCommerce handoff. Matches your mockup, no repeated details step. (Recommended)
- Embed Amelia's own booking form preset to the chosen session. Less custom screen code, but its details step has to be prefilled and scripted past.

When someone enters their name and email in step 1, how should they be added to **Mailchimp**?

- Add everyone as non-subscribed with a "booking started" tag, and subscribe only those who tick an opt-in box (Recommended)
- Subscribe everyone right away, with a short notice under the button saying they will get emails
- Add everyone as pending, so Mailchimp sends a confirmation email first

Robert's answers were not saved in the conversation record. The plan that followed used our own calendar screen, and the Mailchimp checkbox option. The later plan adds every guest to Mailchimp as non-subscribed with a "Booking started" tag and subscribes only those who tick the box.


Both choices keep this simple. One last read-only check: whether Amelia has required custom fields, since our handoff would have to include them.

I'm checking whether the Cart Abandonment Recovery plugin overlaps with this, since it's active on dev, and I'll note that. The Amelia 9.12 source on dev is hard to fetch, so that's a to-do. I also need to work out whether Mailchimp automations can reach non-subscribed contacts, since journey marketing emails only go to subscribed ones and abandoned-booking emails may depend on type, so I should be upfront that this choice affects what gets sent.

I'm looking at whether Mailchimp automations can reach contacts who haven't opted in, since the journey emails only go to subscribers, and I want to flag that for the plan. The Cart Abandonment Recovery plugin can already send abandoned-cart emails from checkout without a Mailchimp subscription, though it only captures at that stage. Now I'm sketching the returning-customer check, the 6-digit email code with its expiry and attempt limit, and which roles are allowed to be logged in through it.

Now I'm working out how the logged-in session gets set up, since WooCommerce guest sessions need a cookie and REST doesn't load them by default, so I'll use the wc-ajax endpoints instead. Because LiteSpeed caching can leave nonces stale, I'll fetch the state uncached and return a fresh nonce after login. I still need to confirm that the guest session migrates to the user ID on the next request after login.

The filter needs to reject any offer whose customer email doesn't match the session's lead email, and it should apply only to offer services so regular bookings are untouched. Exceptions thrown there get caught and turned into a generic error message. I also want to recheck eligibility at order time using both the billing email and phone, in case the email changed. Because eligibility counts any non-cancelled booking, a second offer in the same cart or a second unpaid order would be blocked once the first booking exists.

I'm defining a prior visit as any Amelia booking in approved, pending, or no-show status, past or future, matched by email or phone, or a package purchase, with canceled or rejected bookings excluded. For slots, I'm weighing whether to rely on the structured response format I observed or the documented default, and planning one adapter to parse either, while still deciding how to assign a provider and avoid the couples room.

Next I'm checking whether custom fields are required in the booking form, since the birthday field may be mandatory, and I'll confirm that in the spike by looking at the payload. The reCAPTCHA setting is off, so I don't need to handle it here. I'm also planning a person stepper for the group service, since its capacity runs from 1 to 5.

Now I'm working out how the Divi side fits in: the booking shortcode can go in a Divi Code module, and existing "Book now" buttons already link to the booking page with a service parameter. I'm also considering a small popup that opens from those links and skips the session step when an offer is already chosen, falling back to the plain page if JavaScript is off.

Next I'm checking the custom fields, since I want to see which ones are required, and whether the offer services carry any extras.

No surprises: the only custom field is an optional date of birth, Amelia already redirects to checkout, and its strict name matching is off. Here's the plan.

Checkout redirect is confirmed to work without any required custom fields, and Mailchimp handles non-subscribed WooCommerce customers fine. The plan needs about nine class files, and I'm leaving out a time estimate since it isn't required.

---

## 2. Robert  
Saturday, Dec 26, 2026, 3:09 PM (UTC-6)

> is this better than trying to use cartflows? is there a plugin that we could use for the email sending verification code part of the process?

### Assistant

Yes to the first, and I can answer that from the code I read. For the code emails, I'll check what current plugins actually support.

I need to give an honest answer, so I'll quickly search for OTP login plugins. I also want to check whether CartFlows Pro changes anything, since I know it's inactive on the dev site. Amelia has a customer panel magic link option too, so I'll look at WooCommerce's side as well.

**Yes, I think the custom plugin is better than CartFlows here.** CartFlows is built to sell preset products through a series of pages, and your flow depends on a live Amelia booking:

- **It empties the cart.** Its opt-in and normal funnel checkout steps clear the cart and add their own products, which would remove the Amelia booking. Only its Store Checkout mode keeps the cart.
- **Its opt-in isn't simple lead capture.** It creates a $0 WooCommerce order for every person who enters an email.
- **It would replace your block checkout** with the classic one. Your checkout currently uses block-only add-ons.
- **It doesn't remove the custom work.** I found no returning-guest codes, Amelia session list or time picker, so we'd still build those.

I read the free CartFlows code, not Pro. Pro would make sense if you later want order bumps, one-click upsells or A/B tests.

**For the verification code, there is a plugin that fits: [OneCode Login](https://wordpress.org/plugins/onecode-login/).** It's free, and its documentation says other plugins can ask it to email a 6-digit code and check the answer. We'd keep our own screens, and it works for emails without a WordPress account. It also covers expiry, rate limits and lockouts.

My hesitation is that it's under a year old, with about 200 installs and 2 reviews, and it would be part of your login security. Most of the better-known options I found, such as [miniOrange](https://wordpress.org/plugins/miniorange-otp-verification/), are broader login or SMS products. miniOrange's free version also lists only 10 free SMS/email transactions.

**I'd still build the code step into our plugin.** OneCode would only replace creating, emailing and checking the code. We'd still have to write the screens, the login itself and the rule that keeps staff accounts on passwords. FluentSMTP is already active on dev, so our codes can go out through your existing email setup.

If you'd rather not maintain that code, OneCode is a reasonable choice, but I'd review its source first. The plan already assumes the built-in version, so nothing changes unless you prefer OneCode. Do you want to go ahead with the plan as it is?

I'm weighing OneCode Login: it fits the API and our screens well, but it has only 200 installs, 2 reviews, is new from January 2026, and its homepage is a placeholder. The real tradeoff is that it's a tiny, security-critical dependency from a single author whose code I haven't reviewed, and building our own would be small anyway, since the custom parts (login, role limits, screens) remain either way.

I'm settling on the built-in approach for login, since OneCode would only replace the small generate, store, check, and rate-limit part while FluentSMTP already covers delivery. I'll keep OneCode as a viable option once its code has been reviewed, and I'll offer to switch if the user wants it. The plan stays as it is.

---

## 3. Robert  
Sunday, Dec 27, 2026, 8:03 PM (UTC-6)

> I added Woo Cart Abandonement Recovery Pro, Cartflows Pro, and Gravity Forms (I have access to every possible pro gravity form extension available) as three different options to consider for the first login step of the login process. I'd like to use existing codebases like this where practical and beneficail to save the amount of custom code we have to write and allow us to keep that part of the code updated as they continue to release new versions. Remember that the purpose of the first step is to make it easy to log in for both existing users (OTP emailed or password) and new users (create the account) and to capture their email into the marketing service (in our case Mailchimp) for automatic cart Abandonment Recovery emails

### Assistant

I'll read all three for this specific job: capture the lead, send abandonment emails, and create or log in to the account. Creating an account for new guests is also new to the plan, so I'll check that too.

I need to look into these three codebases, and there's a new requirement about creating the account for new users. I'll investigate the code directly to see how that fits.

CartFlows Pro has a `smart-login` module, which I hadn't seen when I answered you last time. I'll read that first, then the cart recovery code and Mailchimp for WooCommerce.

I'm noticing that cartflows-pro has a "smart-login" module, which is the key thing to check, so I'll look into it.

Mailchimp for WooCommerce is already active and syncs carts once the user is logged in, so if the new account gets created and logged in, adding the Amelia item should trigger its native abandoned cart handling without extra code. Next I'm checking the cart update and user registration handlers, plus the email lookup and user-setting functions. I'm also looking at how the cart recovery popup captures data.

Next I'm checking the cart recovery popup's email capture and how block checkout is tracked, then looking at the CF login flow, which only handles a password at checkout. I also want to find a Gravity Forms add-on for email verification or OTP that can create accounts and log users in.


Mailchimp for WooCommerce already links carts to a logged-in user's email, so I'm checking that path and the Gravity Forms add-ons for email codes next.

I'm weighing whether the CosmicGiant One-Time Password add-on works as a second factor alongside the password or as a replacement for it. The docs say it's in addition to the standard username and password fields, so it's a second factor on the login form rather than passwordless. The OTP field could still verify an email, and a small hook could then log the user in after submission. The harder part is showing the OTP field only to returning guests, since Gravity Forms conditional logic can't check whether an email already exists.

Now I'm sketching two routes: one uses a Gravity Forms step for name and email with a User Registration feed, plus the OTP add-on and some glue code to detect known emails and log users in after verification. The other would build our own first step and create the customer directly. The next step is comparing how each handles the login and the returning-guest check.

I'm settling on Gravity Forms with User Registration, the Mailchimp add-on, and CosmicGiant OTP for the first two steps, since GF already covers rendering, validation, spam filtering, entries, account creation, and OTP. What I'd still have to write is the known-email check, the login after verification, the role limit, and the handoff, and that is far less than building the lead form and auth from scratch. The open risks are the AJAX embed in our flow and whether the OTP add-on's hooks behave as documented, since I can't read its source locally.

I'm checking whether Gravity Forms can skip a hidden second page when a returning guest's email is already known: if page 2 is hidden by conditional logic, the Next button should submit the form. I'll confirm that in form_display.php. I'm also considering a password option on page 2, but GF doesn't store password fields, so validation would need to go through a custom filter that calls the WordPress auth functions.

I need to check that the OTP add-on doesn't persist its verified state in a way I'd have to read out, since I can't see its source, so I'll treat that as an open question. Rate limits on the OTP are unknown too. The main security point is that the "known" flag has to be decided on the server for every submission, and that User Registration's duplicate-email check should catch repeat signups. Login should happen only in my hook, after the server confirms the OTP is valid.

A bigger risk is that creating and logging in an account for an unverified email could hand someone else's Amelia appointments to whoever types that address. So the known-email check has to cover Amelia customers without a WordPress user and prior WooCommerce guest orders, and those people must verify their code before any account is created.

I'm checking how the account gets created and what happens to abandonment tracking. Mailchimp for WooCommerce keys off logged-in users, so a visitor who drops off before picking an appointment time never produces a cart that either plugin can track.

I'm noting that CosmicGiant's OTP field in the Mailchimp flow only reaches checkbox-opted visitors, so anyone who quits at steps 2 or 3 without opting in can't be reached by Mailchimp marketing automation. That gap is worth reporting. Looking at CAR Pro next, its popup captures only an email and sends through WordPress rather than Mailchimp, so it can't log anyone in, though it might bridge the email via the WooCommerce session. I still need to check whether restoring an Amelia cart overwrites the cart contents, around line 567.

I'm going to check whether the cart restore keeps the Amelia booking item, looking at the cart contents handling around line 633 and whether the Mailchimp cart restore behaves the same way. I also want to confirm that trackCart saves the cart with the Amelia metadata attached. Then I'll decide which sender to use: Mailchimp for WooCommerce looks like the better fit, so I'd deactivate the free CAR plugin on dev to avoid duplicate emails, and CAR Pro only makes sense if we want SMS or a longer sequence for people who never subscribed.

I'm going to check the Mailchimp help article on abandoned carts, since the claim about non-subscribers is worth confirming. Then I'll look at the CosmicGiant OTP developer docs and the Gravity Forms User Registration docs, and scan the local Gravity Forms files for how hidden pages get skipped.


This changes my recommendation, so I'm checking four things first: Gravity Forms' handling of new guests, One-Time Password's developer hooks, Amelia's abandoned-booking restore, and Mailchimp's rules for non-subscribed contacts.

The cart plugin reads products from the live cart and restores the full cart data, Amelia booking data included. M4WC saves the whole cart minus the product objects and restores the raw session, so the serialized Amelia data, being plain arrays and scalars, should survive the unserialize with allowed classes disabled.

I'm checking whether Amelia's booking data survives the email-link restore, and whether M4WC's cart-update hook fires correctly in Amelia's payment request. I still need to verify whether `is_admin` would be true inside admin-ajax, how product prices are pulled during the cart transform, and I'll read the plan file before updating it.


Gravity Forms submits directly when the later page is hidden, so new guests can skip the code page. I'm checking Mailchimp's cart sync next, since Amelia adds bookings through AJAX.

The findings are clear, so I'm updating the plan file to use Gravity Forms for the first two steps and the Mailchimp plugin you already run for abandonment.

I've confirmed the AWCL on_user_register hook auto-links accounts, so my security rule applies: verify before creating anything. On the cart side, line_total is missing at add_to_cart, which would price the hidden Amelia product at $0. WooCommerce's own calculate_totals runs at priority 20 on woocommerce_add_to_cart, and M4WC runs at priority 10, so the total stays empty and the line would show the generic "Appointment" name for product 33.

I'm weighing a fix for the $0 line item. One option is to re-run the cart update after add-to-cart, though I'd need to check the submitted-cart flag first. A cleaner route may be to assign each Amelia service its own WooCommerce product, so the names, images and prices carry through to Mailchimp without extra code. My fallback would be the product's own price. That needs testing, and with 23 products I might instead group them one per category.

I'm checking how the OTP step is verified on the server side, since a required field that passes validation may not be enough on its own. I also need to recompute the hidden known-user flag at submission in case someone tampers with it, and re-derive the OTP source if the email changes between pages. On cost, I'm noting that the OTP page may need a "Send code" click, possibly wired up with a little JS.

Now I'm weighing the user-registration route: non-opted-in guests would be added by Mailchimp for WooCommerce at cart creation, avoiding extra code, though that departs from the earlier plan to tag everyone, so I'll flag it. Alternatively a small filter could keep that decision intact, since the cost of the second feed looks low.

I'm weighing whether the Mailchimp for WooCommerce plus Gravity Forms setup can handle the two-feed arrangement, with one small filter to set the transactional status. I haven't verified that the Gravity Forms Mailchimp add-on supports that hook, so it goes on the list to check in the first test. I'm keeping the user's earlier choice to add non-opted-in guests as non-subscribed with a tag.

On the booking side, the abandoned-cart flow should stop on its own once the order is placed, since the cart is deleted then, so I don't need a "booking completed" tag. For the "booking started" flow, a purchase-activity condition in Mailchimp can handle the exit instead, and I'll drop the tag.

Before going live I still need to check the dev Mailchimp settings for cart tracking and non-subscribed sync, and turn off the free abandoned-cart recovery to avoid duplicate emails.

I'm checking whether the User Registration and one-time-password plugins are available locally, since my earlier filter might have missed them under different names. Dev doesn't have them either, so I'll note that in the plan and check once more alongside the file write.

**I recommend Gravity Forms for the login step.** Pair it with Mailchimp for WooCommerce, which is already active on dev, for the abandoned cart emails. I've updated the plan to match, but haven't built anything or changed the site.

| | Returning guest login | New account | Mailchimp |
|---|---|---|---|
| **Gravity Forms + add-ons** | Emailed code through an add-on; password needs a little custom code | Yes, with User Registration | Yes, with its Mailchimp add-on |
| **CartFlows Pro** | Password only, and only on its own checkout page | Not in its login feature | No |
| **Cart Abandonment Recovery Pro** | No | No | No, it sends its own emails |

**What existing plugins would handle**
- **Gravity Forms:** the form, account creation, emailed codes, marketing opt-in and a "Booking started" tag in Mailchimp.
- **Mailchimp for WooCommerce:** tracks the cart automatically once the guest is logged in.

**What we'd still write for this step:** a check for whether the email is already known, the password option, the login itself and the move to the next step. The session and time screens stay custom, as before.

**Limits on the abandoned cart emails**
- **Guests who leave before picking a time have no cart yet**, so none of these plugins would send them an abandoned cart email. Only those who ticked the opt-in box can get a "Booking started" follow-up.
- **Guests who don't opt in** get only the first abandoned cart email. Mailchimp sends the rest of the series to subscribers only.
- **The free Cart Abandonment Recovery plugin** is active on dev. Turn it off when the Mailchimp emails go live, or guests could get two sets.

**Still to test on dev:** whether Mailchimp shows the right service name and price for an Amelia booking, and whether its email link restores that booking.

**What I need from you:** please add these two add-ons to the workspace:
1. **Gravity Forms User Registration**
2. **One-Time Password by CosmicGiant**. This is a third-party add-on, so check that your access includes it.

I've only read One-Time Password's documentation, so I want to check its code before we commit. If it doesn't fit, only the emailed code part would need another solution. Once I've checked both, I'll confirm the plan or adjust it before you approve the build.

I'm going to deliver the final answer concisely, keeping the note about the past WooCommerce order. I'll skip time estimates, and rather than asking a question I'll name the two plugins directly in the text. I also need to correct my earlier plan: I'd said non-subscribed users were handled, but that's fine as it stands, and Smart Login does exist for CartFlows. For the new guest account's password, I'm considering a brief mention that User Registration can generate a password or send a set-password link.

Mention of a password for the new guest account is still open, along with whether it's worth a brief line.

---

## 4. Robert  
Sunday, Dec 27, 2026, 9:11 PM (UTC-6)

> can i replace one-time password by cosmicgiant with something designed for gravity forms?

### Assistant

One-Time Password is built for Gravity Forms, but by a third party. I'll check whether there's an official or better-suited alternative.

I'm checking whether there's a Gravity Forms add-on made by the plugin's own developers or by Gravity Wiz that could stand in for One-Time Password by CosmicGiant. It is built for Gravity Forms but comes from a third party, so I'm looking for an official or alternative option.

**You can, but I'd stay with CosmicGiant's One-Time Password.** It is designed for Gravity Forms: it adds a field in the form editor and is [listed by Gravity Forms](https://www.gravityforms.com/add-ons/one-time-password/) as a certified developer's add-on. CosmicGiant supports it, not Gravity Forms.

I didn't find an emailed-code add-on made by Gravity Forms itself. The similar-sounding ones, Gravity Forms' QuickEmailVerification and Gravity Wiz's Email Validator, only check that an address is valid. They don't prove the guest owns it, so they aren't safe for logging someone in.

These are the closest alternatives, based on their product pages rather than their code:

| Add-on | How it would fit |
|---|---|
| **[GravityExtra Verification & Account Tools](https://gravityextra.com/gravity-forms-verification-account-tools-premium-add-on/)** | The closest replacement. It emails a code, limits tries and requests, checks the code again when the form is submitted, and works on multi-page forms. |
| **[GravityExtra Magic Link Login](https://gravityextra.com/gravity-forms-magic-link-login-premium-add-on/)** | Creates the account and logs the guest in, so it needs less custom code. But it emails a link instead of a code, which takes guests out of the booking and may open on another device or browser. |
| **[miniOrange OTP Verification](https://www.gravityforms.com/add-ons/miniorange-otp-addon/)** | Sends codes by email or text, but needs a miniOrange account. Its Gravity Forms listing was last updated in December 2023. |

**Why I'd stay with CosmicGiant:** it's certified, and its latest release was on December 15, 2026. The [$49/year Personal plan](https://cosmicgiant.com/plugins/one-time-password/) should be enough, because we only need emailed codes inside the form. The $79 plan adds text messages and codes on the Gravity Forms login form, which we wouldn't use.

If you'd rather avoid CosmicGiant, GravityExtra Verification is my second choice. Switching would only change the emailed code step. With either one, we'd still write the code that logs the guest in.

Is something about CosmicGiant putting you off, such as cost or it not being in your extension access? If not, add it to the workspace with **Gravity Forms User Registration**, and I'll check the code of both. If you prefer GravityExtra, add that instead and I'll update the plan.

I'm weighing the GravityExtra Verification add-on as an option, though its vendor reputation is unclear and there's no install or trust information. Magic Link Login looks appealing since it's passwordless and handles account creation and login, which would replace more custom code. The drawback is that it sends the user out to a link rather than a code, and it loses the popup or other-device context. I'm also checking which roles the account gets by default, which looks like Subscriber.

I'm settling on keeping CosmicGiant, since the $49 personal plan covers what I need without the Login form feature. GravityExtra stays as a fallback in case that changes, and I'll keep the answer short.

---

## 5. Robert  
Sunday, Dec 27, 2026, 9:13 PM (UTC-6)

> there is nothing by gravity wiz for this?

### Assistant

I'll check Gravity Wiz's full catalog and snippet library properly, and look through the User Registration add-on you just added.

I'm checking whether Gravity Wiz has anything relevant, since I'd earlier said Email Validator only checks validity. I'll look at their perks and snippet library, and review the newly added User Registration add-on at the same time.

I'm checking how the feed handles email_exists and whether passwords are required. The key is that a known guest makes the feed condition false, so validation gets skipped. I'll read the relevant code sections, and also confirm whether GP Auto Login is included and whether "generatepass" sends a password email.

**No, Gravity Wiz has nothing that emails a login code and checks it.** I went through its list of 46 perks and searched its site, including the snippet library. These came closest:

| Gravity Wiz option | Why it doesn't replace the code step |
|---|---|
| **[Auto Login](https://gravitywiz.com/documentation/gravity-forms-auto-login/)** | Logs in *new* guests right after their account is created. It doesn't help returning guests. |
| **[Better User Activation](https://gravitywiz.com/documentation/gravity-forms-better-user-activation/)** | Customizes the page where new users activate their account from an emailed link. It isn't for returning guests either. |
| **[Unique ID with a free snippet](https://gravitywiz.com/solution/invite-code/)** | Can email a code and check it on a second form, but Gravity Wiz says this doesn't prove who the person is. It isn't safe for login. |

**Auto Login is the only one that could help us**, but I'd skip it. We already need a small piece of code to log in returning guests, and that can cover new guests too.

**User Registration looks like a good fit.** I checked the main parts of the copy you added (5.5.3):
- **New guests:** it can create the account without asking for a password, by setting a random one. They can use an emailed code next time.
- **Returning guests:** it normally stops with "This email address is already registered". We can avoid that by running account creation only for new emails, using its built-in conditions.
- **Emailed codes:** it doesn't have them. Its login form uses a username and password.

**My recommendation is still CosmicGiant One-Time Password** for the emailed code, so the plan stays the same. That's the last add-on I need to check. Once it's in the workspace, I'll confirm that our plugin can securely tell when a code has been verified.

I've settled that the email gets validated whenever the feed's condition is met, and that an "email exists" error can be handled by a conditional on the hidden "known" field. The password is generated randomly by create_user, and the notification depends on the feed, which is fine. The username just needs mapping to the email, and the "Submit to Access" detail doesn't matter here, so I'll keep the answer brief.

I'm deciding whether to add an optional Auto Login feature, but it wouldn't save much since the login is already being written, so I'll leave it out and keep the plan as it is.

---

## 6. Robert  
Sunday, Dec 27, 2026, 9:14 PM (UTC-6)

> what is the advantages of cosmicgiant's otp over GravityExtra Verification & Account Tools?

### Assistant

I'll pull GravityExtra's product details so this is a fair comparison.

I need to look up the GravityExtra page for more details, documentation, changelog, and pricing, so I'll fetch that information now.

**CosmicGiant's main advantage is its track record, not its features.** On paper, GravityExtra's code security is actually documented in more detail. This comparison is from their websites, as I haven't seen either plugin's code.

**Where CosmicGiant is better**
- **More proven:** its add-on has been out since February 2024 and is now on version 4.5.0. [GravityExtra's](https://gravityextra.com/gravity-forms-verification-account-tools-premium-add-on/) came out on October 14, 2026, is still on 1.0.0 and shows no reviews.
- **Actively maintained:** it had [five updates in 2026](https://cosmicgiant.com/documentation/cosmicgiant/one-time-password-changelog/), including security improvements and many bug fixes.
- **Certified:** CosmicGiant is one of six [Gravity Forms Certified Partners](https://www.gravityforms.com/certified-developers-and-add-ons/). GravityExtra isn't on that list.
- **More focused vendor:** GravityExtra advertises over 950 Gravity Forms add-ons, so I'd be less sure of long-term care for each one. Its only [Trustpilot review](https://ie.trustpilot.com/review/gravityextra.com) is one star, about a different plugin and a refused refund, though one review doesn't prove much.
- **"Verified" rules:** forms can show fields or run actions, such as creating an account, only after the code is verified.

**Where GravityExtra is better**
- **Limits on wrong codes:** it allows 5 tries by default. CosmicGiant documents a limit on *requesting* codes, but I found no mention of one on wrong guesses.
- **Stricter documented checks:** each code works once and only for that exact email address. It also has hourly limits per address, per visitor and for the whole site.
- **Price:** its add-ons [start at $39 a year](https://gravityextra.com/pricing-page/), compared with $49 for CosmicGiant.

**I'd still choose CosmicGiant**, because this step controls who can log in, and I wouldn't want to rely on a two-month-old first release. When you add it, I'll check how it handles wrong guesses, code reuse and a changed email address. If the limit on wrong guesses is missing, we can add one in our plugin. If it fails on something we can't fix cleanly, GravityExtra is the fallback, and I'd check its code just as closely.

I'm weighing GravityExtra against Cosmic for honesty: GravityExtra documents more security features on paper, while Cosmic's attempt limit isn't documented, though its conditional logic is verified and it has a track record. I also need to correct two things I said earlier, the "miniOrange" reference and my placing GravityExtra as second choice without noting its v1.0.0 version and lack of certification. Next I'm working out what this means for the plan.

I'm settling on Cosmic as the decision, with the caveat that its conditional logic still needs checking. Cosmic requires WordPress 6.6 and PHP 8.1, which the dev environment (7.2 and 8.3) can meet, and it costs $49 against GravityExtra's from $39.

---

## 7. Robert  
Sunday, Dec 27, 2026, 9:17 PM (UTC-6)

> would one of my many subscriptions and memberships give me a discount to Cosmic Gian't's otp?

### Assistant

I'll look for CosmicGiant partner discounts, and check which related memberships show up in your Gmail receipts.

I'm not sure what subscriptions the user has, so I'm considering a read-only search of their Gmail for licenses, plus a web search for partner discounts. The Gmail connection is available, and searching it seems reasonable given they mentioned their subscriptions and memberships. I'll run both searches.

Next I'll check the Gmail tool's schema before running the search.

I'm seeing a $34 price, which might be a cached sale price, so I'll check Gmail to narrow it down.

I'm noting a few things to check: the Gravity Forms December 16 email about saving before year's end, the membership results, and the Gravity Forms receipt for the tier, plus the $34 sale price. There's also a critical GP Populate Anything vulnerability with a "please update now" notice from December 1. It's unrelated to the rest, so I'll mention it only briefly. Next I'll read those emails.

I've checked the memberships (Gravity Wiz Pro, Gravity Connect, and Gravity Forms), and none of them include CosmicGiant. The Barfly deals page excerpt doesn't show it either, though that search snippet may be incomplete. I also don't have evidence he's a Barfly beyond the newsletter.

The 34 sale price looks like the old Black Friday rate, since 30% off 49 comes to about 34. The page now shows 49, and the old coupon codes have expired, so renewal would be at full price, though there's a 30-day refund window. Asking CosmicGiant support for a loyalty discount seems like an honest suggestion. I also want to check whether the user already owns CosmicGiant, since the first 25 of about 201 results show no receipts from that domain. One search on from:(cosmicgiant.com OR forgravity.com) should settle it.

**I couldn't find one.** I searched your Gmail (robert@abundantdesigns.com) for related memberships and checked for member deals online. Discounts that only show after you log in to an account wouldn't have turned up.

| What I found in your email | CosmicGiant discount? |
|---|---|
| **Gravity Forms license** (paid $99 on Nov 26) | None found. The December email only offers 25% off Gravity Flow. |
| **Gravity Wiz**: Gravity Perks Pro and Gravity Connect | None found. It's a separate company. |
| **GravityKit and JetSloth** (marketing emails only) | None found, apart from the shared summer sale, which has ended. |
| **The Admin Bar** (newsletter only; I found no paid membership) | No. CosmicGiant isn't on its [member deals page](https://barfly.theadminbar.com/deals/). |

I also found no emails from CosmicGiant or its old name, ForGravity, so you probably don't already have a license under this address.

**You just missed a sale.** CosmicGiant's Black Friday offer took [30% off Personal licenses](https://gauravtiwari.org/gravity-forms-black-friday/) and ended December 1. That would have made this about $34 instead of $49. It also had a [summer sale in August](https://cosmicgiant.com/summer-sale/), so the next one may be months away.

**I'd buy the $49 Personal plan now**, since waiting would hold up the project to save about $15. You could first ask CosmicGiant support whether they'd still honor the Black Friday price. The plan has a [30-day money-back guarantee](https://cosmicgiant.com/plugins/one-time-password/), so you can get a refund if my code check finds a problem.

**Two other things I noticed in your email:**
- **Security update:** on December 1, Gravity Wiz warned you about a critical vulnerability in **GP Populate Anything**. If any of your sites use it, make sure they're on version 2.1.84 or later.
- **Upcoming renewal:** Gravity Perks Pro renews automatically on January 19, 2027 for $199.

I'm going to give the answer now, and I also want to flag the Populate Anything security issue. I'm wondering whether to mention the sale codes, since "SUMMER26" has already expired. I'll suggest the user email support.

---

## 8. Robert  
Sunday, Dec 27, 2026, 9:22 PM (UTC-6)

> I added both cosmic giant one-time password and gravity forms user registration to this project

### Assistant

Good, I'll check the One-Time Password code now for the points I flagged: wrong guesses, code reuse, a changed email, and reading the result on the server.

Only a handful of files are the plugin's own code. I'll read those in full.

I've got the key findings: wrong guesses lock out after 5 attempts per email and IP pair for 15 minutes, but an attacker using many IPs could get 5 tries from each. Codes are 6 digits and regenerate on resend, so I'm checking whether multiple outstanding codes stay valid until they expire.

I'm checking the send limits next: 10 requests per IP per hour, with a 30-second cooldown per email. I'm also wondering whether the site sits behind Cloudflare, since that could make many guests share one IP and hit the cap, and I need to confirm how GF reads the client IP.

I'm checking how the entry stores the OTP verification value, since the server reads it after submission to confirm the code was checked. I'm also verifying whether hidden or conditionally hidden OTP fields still get saved, and whether the signature stays tied to the email across pages.

Now I'm checking the password fallback: the OTP field is hidden through conditional logic when the user picks a password instead, so it won't be validated. I'll need to confirm whether GF stores the password field value or removes it after saving, and how the password and its confirmation are configured.

I'm checking whether the validation step reads a hidden "known" field that has to be set server-side before validation runs, and whether the current lead is cached at that point. I also want to confirm whether the email-exists error only appears when the feed condition is met.

I'm checking whether the send endpoint is protected at all: it doesn't look like it has a nonce, so anyone could trigger codes to any email within the per-IP limit. I'm also looking at whether the login step can expose staff addresses, and I'll need a role check in the glue code to handle that. The license check only applies to SMS, so the email path should work without one.

I'm checking whether the login step after submission runs before any headers go out, since GF processes forms on the `wp` hook. I also want to confirm how lead creation is ordered, how the password field gets saved, and whether the site sits behind Cloudflare by looking at the server headers. On the WooCommerce side, I'm noting that the session customer ID changes on login and I need to see how WC 11 migrates the guest session.

I'm now checking whether the user-registration feed runs before the one-time code is marked used, since the feed's conditions read the verified value saved on the entry. I'll also confirm the live validation path for a new lead, where no entry ID exists yet.

I'm going to use a feed with two conditions rather than one compound rule: one feed for new emails, another for known Amelia customers whose code was verified, since a single "any" rule would try to create accounts for returning WordPress users and hit the email-exists error. A server-side guard in the glue code could also check the user-registration call before it runs. I'll check how the feed processing hook orders these steps.


The plugin covers most of my concerns; next I'm checking how it interacts with Gravity Forms and User Registration, including field saving, event order, password storage, and the visitor IP the limits rely on.

One last check: that the "verified" marker can't be faked and that passwords aren't left in saved entries.

The site sits behind Cloudflare, and Gravity Forms reads the visitor IP from REMOTE_ADDR, so it may be recording Cloudflare's address instead of the real one. I need to check whether the server restores the client IP, and if not, add a one-line filter on `gform_ip_address`. The in-store Wi-Fi shares one IP, which trips the 10-per-hour limit, so I'll raise that too. I'm also wondering whether deleting passwords runs after the submission is stored, which seems safe enough, though I'd like to confirm it.

I'm going to confirm that the password field is excluded from confirmation and find where `delete_passwords` runs, since my claim that passwords are never stored depends on that. I'll also check how the empty value for that input gets saved.

Both add-ons check out. I'm updating the plan with what the code confirmed and the settings it needs.

I'm checking whether passwords from the form actually get saved with the entry, since delete_passwords doesn't seem to be called in core. The stash before saving suggests they might be kept out of the saved record, so I'm planning to clear them from memory after the check and confirm in testing that no passwords end up in the saved entries. I also want to look at whether the submission flow has a duplicate-handling gotcha.

I'm looking at the staff login by code as a major gap, and I also want to check the final server-side validation on the page. The "known" hidden field could be tampered with to post a different value for an existing WordPress user, which an email-exists error would block, while for Amelia-only users I'd need to stop the overwrite in gform_pre_process. For the guess limit, five guesses per email per IP can be sidestepped with many IPs, so I'm considering a per-email cap of around 20 per hour across all IPs, hooked at priority 1 on the AJAX verify and again during validation, though that could enable lockout abuse.

I'm going to edit the plan file next, since the remaining points are small and don't change the approach. The Cloudflare IP issue is the thing to note, with the `gform_ip_address` hook for the feed. The email-code login doesn't need the pro license, so that part stays as planned.

**Both add-ons will work for the login step, so I recommend going ahead with them.** I've read the code for One-Time Password 4.5.0 and User Registration 5.5.3, but haven't run either one yet.

**One-Time Password answers the questions I had:**

| Question | What the code does |
|---|---|
| **Wrong guesses** | Locks for 15 minutes after 5 wrong codes, counted per email and IP address. |
| **Code reuse** | Each code stops working once the form is submitted. |
| **Changed email** | A code only works for the exact email it was sent to. |
| **Can our plugin trust the result?** | Yes. It saves a "verified" value only after checking the code on the server, so it can't be faked in the browser. |

The limit on wrong guesses was my main worry, and it's already built in. The $49 Personal plan is enough, because emailed codes don't depend on the higher license.

**What our plugin still needs to do**
- Work out whether the email is known, check passwords, and log the guest in.
- Require a verified code before creating an account for someone who has only booked through Amelia. Otherwise a stranger could enter that person's email and see their appointments.
- Send the code automatically, so guests don't have to click "Send Verification Code".

**One thing to fix before launch:** One-Time Password allows 10 code requests an hour per IP address. Your live site is behind Cloudflare, which can make different visitors look like they share one address. Guests on the spa's Wi-Fi really do share one. I've added steps to the plan to check visitor addresses and raise that limit.

**Next step:** with your go-ahead, I'll start on the dev site only:
1. Install both add-ons and build a test form to prove the login step.
2. Test sending an Amelia booking to the WooCommerce checkout.
3. Check that an unfinished booking reaches Mailchimp correctly.

These are the three riskiest parts, so I'd prove them before building the rest. **Shall I start?**

I'm checking the plan's health check against what I'd already said, since it covers the services and slots. That's fine, so I'll move on to writing the final answer.

The background file listing finished. It was only a search for One-Time Password's own code files, which I'd already read, so my findings and the plan haven't changed.

I haven't installed anything or changed the dev site. If you're happy with the plan, tell me to start and I'll begin with the login test on dev.

The other background task, a file count of the One-Time Password plugin, has finished too. It doesn't change anything, and nothing is still running.

The plan is ready, and I'm waiting for your go-ahead to start the login test on dev.

---

## 9. Robert  
Monday, Dec 28, 2026, 9:02 AM (UTC-6)

> Several of the steps on our implementation plan is just going to be setting up and configuring these other plugins. I'd like our plugin to simply fill in the gaps to make this work. To keep it as modular as possible, I'd like our custom "amelia-wc-booking-flow" plugin to be set up so that it only requires WooCommerce and Amelia. It could then include thorough documentation on how Gravity Forms and Gravity Forms User Registration and Cosmic Giant One TIme Password could be set up and configured out of the box to provide the early steps of let's get booked with the login and the welcome back otp password and such before passing it to our plugin, interfacing with Amelia, and passing to the WooCommerce Checkout. Does this sound like a solid plan?

### Assistant

Yes, that's a solid direction. I'll check two things before I update the plan: whether our plugin can run with no login step at all, and which login gaps configuration alone can't fill.

I'm weighing whether the plan holds up. It mostly does, but plain out-of-the-box setup can't handle known-email detection, passwords, returning-guest login, or gating on Amelia-only accounts. I'm considering a small optional bridge and three places it could live: an integration file inside our plugin that loads only when Gravity Forms is active, a separate add-on plugin, or docs with snippets only. I lean toward the first, so the plugin itself only requires WooCommerce and Amelia, with the integration optional.

I'm checking whether a Gravity Forms module can load only when Gravity Forms is active, and whether the rest could be done purely out of the box. User Registration can't log in returning users without a password, so passwordless returning-guest login needs custom code, while new-guest auto-login is covered by the Gravity Perks Auto Login perk.

I'm sketching out the hand-off: if someone isn't logged in, the core could show a configurable start step, or skip it entirely and let WooCommerce checkout collect name and email, since intro-offer eligibility gets enforced there anyway. I'm also checking whether Amelia's booking payment endpoint actually needs a customer email, given the open question about whether an empty one is accepted.

I'm checking whether Amelia's payment endpoint accepts an empty customer email, and whether the email can be filled in from the WooCommerce order at checkout. If I can't confirm that, I'll flag it. I also need to note the optional Mailchimp feed as a docs item, and I'll look at the plan file before changing anything.

I've got what I need. Your plugin's core can stand alone, but one login gap can't be closed by configuration. I'm restructuring the plan around that.

I'm checking how Amelia's WooCommerce session fills in billing fields, and whether the billing email from the cart gets used through the checkout filter, including in block checkout. The open question is whether an empty guest email gets through the booking path, since the email value object may accept null but the booking service could require one. I'll test that, and I'm also confirming that the order-time filter is what fills the guest email in.

I'm settling on where the bridge should live: an optional module inside the plugin under `integrations/gravity-forms/`, loading only when WooCommerce and Amelia are both present. That keeps everything in one repo. I also confirmed that neither add-on can sign a guest in without a password, so signing in after the code step really isn't possible through configuration. I'll update the plan's relevant sections and ship an importable form JSON in the docs.

I'm working out the hand-off: the Gravity Forms confirmation redirects to the booking page with the service ID in the query string, so the bridge doesn't need custom code for that part. Logged-out guests would go to a login page set in the plugin, and I'm documenting the form import with feeds described step by step.

I'm deciding how the plan's documents and todo list should change: I'll replace the whole plan file so it reads cleanly, with the hand-off proof going first, then scaffolding, session offers, time, checkout sync, the Gravity Forms bridge, and docs. I'll also note that the lead lookup already covers Amelia customers, so the core only has to supply the name and email from the WordPress user.

I'm rewriting the plan file in full, with the hand-off proof first, then the scaffolding, session offers, time, checkout sync, the Gravity Forms bridge, and docs. I'll also reorder the todos so the abandonment check runs early and set up the dev environment.

Yes, it's a solid plan, and better than the one we had. The catch is that **settings alone can't cover the whole login step**, so it still needs a small piece of custom code.

**What settings can't do**
- **Log someone in with just the emailed code.** User Registration only logs people in with a username and password. One-Time Password can add a code to that login or verify an email on a form, but it never logs anyone in by itself.
- **Recognize a returning guest and show the right screen.** This includes people who are in Amelia but have no WordPress account. They need to verify a code before getting an account, or a stranger could use their email to see their appointments.
- **Offer "use my password instead"** in the same form.

**How I'd split it**
1. **Core plugin:** requires only WooCommerce and Amelia. It handles choosing a session, picking a time, intro offers and the handoff to checkout.
2. **Login step:** set up in Gravity Forms and the two add-ons by following our documentation, with a start form you can import.
3. **Small optional module:** fills the login gaps above. It ships inside the plugin but only loads when Gravity Forms and both add-ons are active.

The core only looks at who is logged in and, for offer links, which session is in the web address. You could replace the Gravity Forms login later without touching the booking screens.

Without the login plugins, you choose whether logged-out visitors go to a login page or book as guests and enter their details at checkout. I still need to test whether Amelia accepts a booking with no email at that point. If it doesn't, the time screen will ask for name and email.

I've updated the plan with this split, the list of guides, and a test of the core with all the Gravity Forms plugins turned off. I'll also follow the guides from scratch on dev to make sure they work as written.

If this looks right, tell me to start. That would also be your approval to install User Registration and One-Time Password on dev and create a test form there. I'd begin with the Amelia-to-checkout handoff, since everything else depends on it.

I'm settling on a concise answer and skipping time estimates. I've checked that only the user-registration code calls wp_signon, so neither path can log someone in from just an emailed code, and new users aren't logged in automatically. I'm considering ending with a question about whether guest booking should be allowed or login required, since that's a configuration choice.

I'm weighing whether to end with a direct request for approval, since the system guidance says questions should go through AskQuestion, but that tool needs a visible message first. I'll close the reply with a plain statement asking the user to say go-ahead, which also covers approval to install on dev.

---

## 10. Robert  
Monday, Dec 28, 2026, 9:05 AM (UTC-6)

> Can you check test whether Amelia accepts a booking with no email ?

### Assistant

I'll trace it in Amelia's code first. That will also show whether a live test on dev would save anything beyond a temporary cart.

I'm checking whether the user explicitly wants a test run here, and it does look explicit: a POST to /payment/wc just adds to a cart session and creates no appointment. It still writes a session row on dev, so before running anything I want to read the code for other side effects.

I still want to read the code before running the test, since the cart POST writes a session row on dev. The open question is whether saving as false creates any customer records, and I'll keep in mind that placing an order would create an appointment, which would go beyond the test.

I'm checking how getByEmail behaves when passed null, since a LOWER(NULL) comparison shouldn't match but an empty string might match customers with blank emails. I also want to check getByPhone with null or empty input, then read the truncated middle of processBooking and the start of setAmeliaItemData to see how customer info and phone are set.


The code accepts a blank email when building the customer. I still need to check the customer lookup, so a blank email can't match another person's record, and then what happens when the order is placed.

I'm checking how an empty phone from the front end is handled: it becomes a `getByPhone('')` lookup, and since the value object always comes back even when empty, that query could match another customer who also has a blank phone. Empty email turns into null in the value object, and a null phone won't match anything, so I still need to confirm what the UserFactory actually passes in for phone.

I'm going to test a guest POST to the payment endpoint with an empty email and check the cart afterward, noting the side effect of a session row and that Mailchimp tracking needs an email. I won't place an order, since that would create an appointment and maybe send emails. Before running it, I'll check how the UserFactory fills phone and take a look at the payload fields, especially how the handler deals with a null componentProps customFields.


So far a blank email passes in the code, and I'll test it on dev with a logged-out session and an empty cart, since this request creates no order.

Amelia turns blank emails and phones into "none", so they can't match another customer. The times request only failed because of how I encoded the address, so I'll fix that and run the cart test.

The raw route may not decode the "/" that --data-urlencode turns into %2F, so I'll switch to the raw form. I also want to check whether a name can be blank: I'll test the request once with a name and once without, and see whether the Name value object rejects an empty value. A null phone should simply produce no match.

It works. I'll record the result in the plan.

I'm deciding whether editing the plan file is fine: the user only asked for a test, but the plan says it has to be tested and the file allows adjustments, so recording the result seems reasonable. I'm also noting that the order needs an email filled in, since without one the customer gets created with no email, which means no confirmation and no match, leading to duplicates. The filter runs before processRequest on both paths, and I'm checking how a blank customerId gets filled from getWooCommerceData.

I'm checking what happens when customerId is null and getNewOrExistingCustomer runs with the filled-in email. I also need to remember the inspectCustomerInfo setting could reject the order if names don't match, and that the intro offer check at cart can't run without an email, so it only happens at payment. The Appointment name and $15 price look right for Store API, so I'll go ahead and edit the plan now.

**Yes, Amelia accepts a booking with no email, at least as far as the cart.** I haven't placed an order yet, and that's when Amelia creates the actual appointment.

I tested on dev while logged out, using a Cold Plunge on January 5 at 2:00 PM:

| Details sent | Result |
|---|---|
| No name, email or phone | Added to cart at the correct $15 |
| First name only | Added to cart at $15, with the first name carried into the billing details |

Both times Amelia returned the checkout link. I emptied both test carts, and no orders, appointments or customers were created.

**What this means for the plugin**
- **Guest booking works without extra fields:** guests can choose a session and time, then enter their details once at checkout.
- **We need to copy those details to the booking:** from the code, Amelia doesn't take the email from the WooCommerce order. Without our plugin filling it in, it would save a customer with no email, who couldn't get email confirmations. Amelia has a hook for this that runs just before it saves the booking.
- **Intro offers are checked later for these guests:** we can't tell if someone is a first-time guest until they enter an email, so a returning guest might only be turned down at checkout. Guests who log in first are checked earlier.

The item appears in the cart as just "Appointment", with blank booking details. That generic name could also end up in Mailchimp's abandoned cart emails, so I'd fix it by giving each service its own WooCommerce product, or by setting the name in our plugin.

I've added the results to the plan. The next check is a real test order on dev, to confirm the appointment gets the right name and email. It would create an order and an appointment, and might send notification emails, so I'll wait for your go-ahead.

---

## 11. Robert  
Monday, Dec 28, 2026, 9:15 AM (UTC-6)

> Focusing on the Choose your session step, it appears that there is a list of three intro offers at the top. I think that these she be powered by a Catalog category that could be hidden if desired (similar to Marketing (Hodden) currently). It would be nice if the display could be flexible to display between 1 and 3 offers in a row or expand to 4 to 6 in two rows. Clicking on an intro offer would automatically change out the "Your Session" displayed on the right. I'm debating whether this screen should be powered by Divi using a Loop for the Intro offers and a custom module for choosing any session or whether we should make it theme agnostic. I do like the idea of tying into our Divi 5 styles but I wonder if it would be too copmlicated to do this layout through the Divi 5 interface with shortcodes or custom Divi 5 modules and know to go on to the Step 3 Time selection next.
>
> Ynder the heading "Or choose any session" it expands and shows the Amelia services in that category. 
> Note that as for upselling the packs (and i know it's hard to read) but there is text underneath all those services listed out for that category that says "Coming often? Save with session packs! See packs" and links to some kind of interface that allow selecting packages, perhaps as a popup or something that expands?

![Screenshot from Robert](screenshots/image-9822e1e3-0be4-4199-a846-3b637002fbce.png)

### Assistant

I'll check how the categories, offers and packs are set up on dev right now, and what Divi 5's Loop and custom modules can do here.

I'm working out a recommendation on Divi versus a theme-agnostic approach and planning the updates that follow from it. The next step is some read-only research into current dev categories and packages, Divi 5's loop and module API, and whether the entities endpoint returns the hidden category.

Next I'm going to check the package data and how the existing pack pages are built, plus whether the Divi 5 loop can pull from anything beyond posts, terms and users. I also need to see whether Divi's global CSS variables are reachable from the customer shortcode.

I'm checking the mockup copy for the pack pricing, then sorting out a Windows-versus-/tmp path problem that I could solve by piping through stdin or using cygpath. After that I'm looking at whether the Divi Loop's custom query filter can supply non-WP_Post results, and whether repeater or ACF fields could work in it.

I'm also checking whether categories have a hidden status and whether the /entities endpoint returns hidden items, then reading the LoopUtils docs for that filter.

The data answers most of this, so I'm updating the plan's session step now.

I'm noting that the Marketing (Hidden) category is only hidden by its name, not by any actual status setting, so the plugin will need its own settings for an intro-offers category and a list of hidden categories. The existing one also holds a non-intro service and a $0 first-time offer, so a separate "Intro Offers" category looks better, chosen by ID. I still need to check whether Amelia's UI actually honors the hidden flag, since my earlier grep came up empty.

I'm now going through the packs: 48 of them, each tied to a service, with the HBOT advanced packs shared across a couple of services and no packs for the solo sauna, group, or supercharged options. My plan is to exclude hidden packs, pull per-session prices and savings from the Amelia data, and show a "save with session packs" line that expands into packs grouped by service.

I'm working out how a pack purchase would flow: picking a pack could book the first session right away and leave the rest for later from My Appointments, which fits the existing minimum-of-one-scheduled setting on most packs. Shared HBOT packs would ask the customer to choose which of the two services to start with.

I'm weighing whether the pack purchase should book the first session immediately, since most packs require one scheduled session at checkout. I'm also leaning toward recommending a theme-agnostic shortcode inside Divi rather than a Divi-specific build, and I'll note that the user can push back on it.

I'm weighing a theme-agnostic booking app against a Divi 5 Loop build, and the Loop only queries WordPress core content and WooCommerce, not Amelia's tables, so it would need mirrored data or a filter workaround. Per-visitor eligibility and selection state across Divi modules make that harder, so I'm leaning toward one shortcode app for the booking flow with Divi handling the header, background, width, and reviews. A thin Divi module wrapping the same renderer could come later for Visual Builder controls.

I'm working out the grid layout for the intro offers, with one card spanning the row, four in a 2x2, and five or six split into rows of three, ordered by the service position in Amelia. I'm also thinking about hiding the section through a setting, or automatically when the category has no visible services, and removing individual offers whose service status is hidden.

I'm checking what the service data actually provides for the panel: the Hyperbaric and Amortal services have no photos, and most descriptions are empty, so the panel will need fallback content. I also see that the mockup's sticky panel has no continue button, so selecting an offer wouldn't advance the flow. I'll add a "Pick a time" button to the panel and a matching bar on mobile.

I'm settling on the add-ons: they'll sit in the "Your Session" panel, with the total updating there, and the same goes for the intro offers row. I'll also keep the review quote as a plain text field in settings, and note that Amelia's full category names can be shortened if the display needs it.

I'm going to plan the edits now: the session screen section, the first intro-offers bullet, the packs bullet, the todo list and project structure, the docs, and the note that prepaid packs stay outside this flow. I'll also add a core-packs todo, include the pack handoff in the test list so it gets checked in prove-handoff, and add what I need from the user.

**I'd make this screen theme agnostic but styled by Divi.** The session and time steps would be one small app, placed on a Divi page with a single shortcode.

- **You still get your Divi styles:** Divi already puts your global fonts and colors on the page (Unna, Lato and your dark red on dev), and the app would use them. Divi also controls the header, background, width and everything around it.
- **A Divi Loop is a poor fit:** it lists posts, terms, users and menus, not Amelia services. You'd have to copy each offer into a post and keep the two in sync.
- **Going to Step 3 is simple:** one app remembers the choice and switches to the time screen without reloading. Separate Divi modules would need custom code to share it.

A custom Divi 5 module could wrap the same app later if you want Visual Builder controls.

**Intro offers**
- They'd come from an Amelia category you pick in settings, shown to first-time guests, everyone or nobody.
- One to three offers share a row, four makes two rows of two, and five or six make two rows of up to three.
- Clicking one updates "Your Session" instantly. That panel also needs a "Pick a time" button, which the mockup is missing.
- I'd create a separate "Intro Offers (Hidden)" category. "Marketing (Hidden)" also holds the sauna with free Cold Plunge and the $0 first-time visit.
- "Marketing (Hidden)" is only hidden by its name, and Amelia still reports it as visible. I've added a setting to leave categories out of "Or choose any session".

**Session packs**
- I'd have "See packs" expand in place, so guests can compare packs with the single-session prices above.
- Your packs are already in Amelia and linked to their services, so names and prices would come from there. For example: "5 sessions, $318.75, $63.75 each, save 15%".
- Choosing a pack would put it in "Your Session". The guest books their first session in Step 3 and the rest later in My Appointments. Most of your packs are already set to require one booking at purchase.
- I still need to test buying a pack through this route.

**Content needed before launch:** the Hyperbaric and Ammortal services have no photos in Amelia, and many services have no description, so the panel would look sparse for those.

All of this is in the plan. Does booking the first session when buying a pack suit you, or should guests also be able to buy a pack and schedule everything later?

I'm tallying the services that come with extras: 4, 2, 2 and 9 visible, which comes to 17, and that checks out. Next I'll write a concise response.

---

## 12. Robert  
Monday, Dec 28, 2026, 9:22 AM (UTC-6)

> Let's include a Divi 5 module wrapping the shortcode in the plan. To make this moduler, I suppose we would need to have a settings screen for this custom plugin under the Amelia menu that would allow us to select which category would be the one for intro offers.
>
> I also need the ability to pass an offer from an initial login screen, such as the offer popup pictured. This would just provide the login form with "Pick my time" and completely bypass the "Choose your session" screen and go straight to pick a time

![Screenshot from Robert](screenshots/image-5abb651d-408b-418e-9a6a-e24dacbd89e0.png)

### Assistant

I'll check how to add a page under Amelia's menu, what a Divi 5 module needs, and how an offer can pass through the Gravity Forms popup.

I'm checking how the Amelia menu slug works and what the customer-link submenu pattern looks like. I also need to know whether Divi 5 module registration requires a build step, or whether plain JS can work given that the React dependency comes through window.vendor. For the Gravity Forms side, I'm looking at a popup with a header showing photo, name and price, with the form inside and a hidden field populated dynamically.

I'm also wondering whether the popup can stay generic, so the core plugin doesn't depend on Gravity Forms and the content could be any shortcode.

Amelia ships its own Divi 5 modules that wrap shortcodes, which makes a good pattern to follow. I'll read how those work.

I'm looking at Amelia's own Divi 5 extension as a reference, specifically its shared shortcode module and the React visual builder. I want to check quickly whether the module needs a build step, whether the Divi Interactions popup can be reused, and what parent slug the white-label setup would use for the menu.

I'm checking whether the scripts can be plain JavaScript that registers the module through the global Divi library and the WordPress element vendor.

I have what I need, so I'm adding all three pieces to the plan.

I'm settling on how the handoff should work: an offer link or button that opens the booking popup. I'm weighing whether to expose the offer as a shortcode or as a Divi module that wraps it, and I'm leaning toward keeping the core free of any Gravity Forms dependency.

I'm working out whether the popup's login form should pick up the chosen offer through a hidden field that JavaScript updates on click, or whether the offer should be kept somewhere else, like session storage or a URL parameter. A hidden field seems workable since GF doesn't validate plain hidden fields, but storing the choice outside the form would keep things more decoupled.

I'm weighing a simple hidden field that the popup's JavaScript fills on click, since the form can carry it without validation trouble. If the offer is invalid or the guest isn't eligible, the flow would drop back to the standard session screen with an explanation, and already-logged-in guests would skip the popup straight to the time step.

I'm now checking whether the offers page being cached could serve a stale nonce to the popup's login form, so I'll either exclude that page from caching or test it. I also want to decide whether logged-out visitors arriving at the booking page directly, such as from emails or ads, get the login form inline.

I'm settling on a login-page route for logged-out guests: the offer link keeps the service in the query string, and the login form's hidden field fills from it natively, so no JavaScript is needed there. For the Divi side, I'm deciding against a separate offer-button module, since a normal Divi button pointing at `#awbf-offer-12` already triggers the popup.

I'm weighing whether the popup's Divi module needs its own build step, since Amelia's modules use JSX with webpack and I'm wondering if a simpler approach would work for this one. I'm also deciding whether to output the popup markup in the footer only on pages listed in settings, so Gravity Forms scripts don't load everywhere.

I'm sorting out the Divi module's settings and whether it needs a build step, and I'm settling on plugin-level defaults for its styling. The Divi module will only load when Divi 5 is active, and the plugin runtime itself won't need a build. I'm also laying out a "Booking Flow" submenu under Amelia, gated by the same permission as the customer link, with a white-label caveat about the parent slug.

I'm checking whether the white-label setting changes the Amelia parent menu slug, and whether the plugin already has a helper for it. I also want to decide if the current code hardcodes that slug in a way that would break under white-label, though that's tangential, so I'll likely just note it. Since the user hasn't answered the pack question, I'll keep the defaults and flag it for them in one line. Then I'll update the plan's structure, docs, todos, tests, and the build-step note.

I've added all three to the plan: the Divi 5 module, a settings screen under the Amelia menu, and offers that go straight to picking a time.

**Divi 5 module**
- "Booking Flow" wraps the shortcode, so both always show the same thing. You'd set the headings, colors, fonts and spacing in Divi.
- Amelia already ships Divi 5 modules built this way, so there's a proven pattern to follow.
- The Visual Builder would show a static preview, not the live calendar.

**Settings under Amelia > Booking Flow**
- You'd pick the intro offers category, who sees the offers, and which categories to leave out of "Or choose any session".
- You'd also set the booking and login pages, and which form appears in the popup.
- Every offer is listed with links ready to copy.

**Skipping "Choose your session"**

Each offer gets two links (12 stands for its Amelia service ID):
- **Popup:** `#awbf-offer-12` works on any button, including a normal Divi one.
- **Direct link for emails and ads:** `/book-now/?awbf_service=12`

1. The popup shows the offer's photo, name and price from Amelia, with your Gravity Form and its "Pick my time" button underneath.
2. New guests go straight to the calendar. Returning guests enter their code or password in the same popup first, and anyone already logged in skips the popup.
3. The time screen shows the offer in "Your Session", with a "Change session" link.

If someone has visited before, they'd go to the session screen with a short explanation and the regular version of that session already selected. The link only says which service was picked, so changing it can't get anyone a lower price or an offer they don't qualify for.

**One thing to test on dev:** LiteSpeed may cache the Offers page, and the form's security tokens expire. If that causes errors, we'd exclude that page from the cache.

For packs, the plan still has guests book their first session at purchase. Tell me if you'd rather let them schedule everything later. Otherwise, say the word and I'll start with a test order on dev. That creates a real order and appointment there, and may send notification emails.

I'm checking that the wording is consistent: the "three layers" bullet, the login step description, and the single-shortcode phrasing all line up. Nothing needs changing, so I'm moving on to write the answer.

---

## 13. Robert  
Monday, Dec 28, 2026, 9:26 AM (UTC-6)

> can you save the plan and this conversation to the "amelia-wc-booking-flow" folder?

This copy ends with that request. When it was saved, building had not started, and nothing had been installed or changed on the dev or live site.
