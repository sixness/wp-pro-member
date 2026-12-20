=== WP Pro Member ===
Contributors: wpprodesign
Tags: elementor, form, subscribe, member, discount code
Requires at least: 6.0
Requires PHP: 7.4
Stable tag: 1.2.4
License: GPLv2 or later

Elementor Pro Form add-on: thank-you panel with member discount code, welcome email and a "View Member Code" button.

== Description ==

1. A visitor clicks Subscribe, the Elementor popup opens with the email form.
2. After a valid email is submitted, the subscriber is saved (WP Pro Member → Subscribers) and the form is replaced by:
   * No code set: the thank-you message only.
   * Code + booking link set: thank-you message, the discount code (click to copy) and a "BOOK NOW with promo code" button. The code and booking link are emailed to the subscriber.
3. With a code set, every button that opens that popup changes to "View Member Code". The member session is kept for one browser session, until the tab is closed, or 1–168 hours.

Guests can also join with one click using **Sign in with Google**: the same panel, code, email and member session, with their Google name for {guest_name}.

All texts are editable and translatable with WPML String Translation or Polylang.

== Setup ==

1. Install and activate (needs Elementor Pro).
2. Edit the popup → Form → Actions After Submit → add "WP Pro Member".
3. WP Pro Member → Member Offer: discount code, booking link (use {code} for the promo parameter), session length.
4. Optional: style the panel in Form → Style → "WP Pro Member Panel".
5. Optional: WP Pro Member → Sign in with Google: switch on and paste a Google Web Client ID (the tab explains how to get one). Each form can hide the button or move it below the Subscribe button.

Buttons that open the popup are detected automatically. Add the CSS class `wppm-trigger` to any other element that should switch to the member label.

== Developers ==

Action `wppm_subscribed( $email, $lang, $has_code, $record, $via )` runs after each subscription (`$record` is null and `$via` is `google` for Sign in with Google).
Action `wppm_google_signin( $email, $claims )` runs after a Google sign-up.
Filter `wppm_google_verify_claims( true, $claims )`: return a WP_Error to refuse an account (e.g. allow only one Google Workspace domain via `$claims['hd']`).

== Changelog ==

= 1.2.4 =
* Fix: the right edge of the Google button was cut off on themes that limit iframe width.

= 1.2.3 =
* Sign in with Google no longer waits for the form's acceptance checkbox: the consent text under the button is the guest's agreement. The checkbox is only for guests who type the form.

= 1.2.2 =
* Fix: the Google button stayed locked after ticking the consent checkbox in Elementor popups.

= 1.2.1 =
* Fix: the site's global button style (Elementor Site Settings → Buttons) no longer covers the Google button.

= 1.2.0 =
* Sign in with Google: one-click subscribe with a Google account (ID token verified on the server, one-time nonce, works with page caching).
* Per-form switch and position for the Google button, plus style controls for the divider and consent text.
* Subscribers list and CSV show whether a guest joined by form or Google.

= 1.1.0 =
* Updates from GitHub (Update now on the Plugins page).
* PHP prefix changed to WPMB_ so WP Pro Member and WP Pro Migration can run on the same site.

= 1.0.6 =
* Members: the code fills the Travelanium "Promo Code" field and is added to links/buttons with class wp-pro-member.
* New "Member Welcome" Elementor widget and [wp_pro_member_welcome] shortcode ("Welcome, {guest_name}" / "Valued Guest").
* Name field support: {guest_name} in the email ("Dear {guest_name}," → "Dear Guest," without a Name), saved in Subscribers and CSV.

= 1.0.5 =
* Import / Export tab: download settings as JSON and import them on another site (option to keep the site's own code and booking link).

= 1.0.4 =
* New "Note under the button" text (Thank-you & Button tab) with its own style controls.

= 1.0.3 =
* Form → WP Pro Member → "Preview in editor": show the thank-you panel (with or without code) inside the Elementor editor for styling.

= 1.0.2 =
* Style tab: color + typography (Global Colors / Global Fonts) for heading, message, code label, code, both book-button lines; icon size, spacing, alignment, paddings.

= 1.0.1 =
* Booking link accepts [promocode] as well as {code}.

= 1.0.0 =
* First release.
