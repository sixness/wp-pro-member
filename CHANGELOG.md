# Changelog

All notable changes to WP Pro Member.

## 1.2.4 — 2026-12-21
- Fix: on themes with `iframe { max-width: 100% }` the right edge of the Google button was cut off.

## 1.2.3 — 2026-12-21
- Sign in with Google works with one click: it no longer waits for the form's acceptance checkbox ("I agree…"). The consent text under the Google button is the guest's agreement; the checkbox stays for guests who fill in the form.

## 1.2.2 — 2026-12-21
- Fix: in Elementor popups the Google button stayed locked after the consent checkbox was ticked (the popup rebuilt its content and dropped the checkbox listener). The lock now reads the checkbox live.
- The locked Google button is only faded, no grey filter, so its edge is no longer cut off.

## 1.2.1 — 2026-12-21
- Fix: on sites with a global button style (Elementor Site Settings → Buttons or the theme), a colored box covered the Google button while the consent checkbox was unticked. The cover is now a plain transparent layer that site styles can't paint.

## 1.2.0 — 2026-12-21
- **Sign in with Google**: a Google button in WP Pro Member forms subscribes the guest with their verified Google email and name — same thank-you panel, member code, email and session as the form.
- Security: the Google ID token is checked on the server (RS256 signature against Google's certs, issuer, audience, expiry, `email_verified`) with a signed one-time nonce, so a token can't be replayed. Page caching keeps working.
- If the form has a required acceptance checkbox, the Google button only works after it is ticked. Consent text under the button.
- Elementor: per-form on/off and position (above fields / below the button); new Style section for alignment, spacing, divider and consent text.
- Subscribers list and CSV export get a **Via** column (Form / Google).
- Developers: `wppm_subscribed` gets a 5th argument `$via`; new `wppm_google_signin` action and `wppm_google_verify_claims` filter.

## 1.1.0 — 2026-12-18
- Updates from GitHub Releases ("Update now" on the Plugins page, "Check for updates" link).
- PHP classes and constants now use the `WPMB_` prefix, so WP Pro Member and WP Pro Migration can be active on the same site.

## 1.0.6 — 2026-12-18
- Members: the code fills the Travelanium "Promo Code" field (`input[name="accesscode"]`, configurable) and is added to links / buttons with the CSS class `wp-pro-member`.
- New **Member Welcome** Elementor widget and `[wp_pro_member_welcome]` shortcode: "Welcome, {guest_name}" for members, "Valued Guest" when the form has no Name field. Icon, colors and fonts are editable.
- Name field support: `{guest_name}` (or `{name}`) in the email — "Dear {guest_name}," becomes "Dear Guest," without a name. The name is saved in Subscribers and the CSV export.

## 1.0.5 — 2026-12-18
- Import / Export tab: download all settings as JSON and import them on another site, optionally keeping that site's own code and booking link.

## 1.0.4 — 2026-12-18
- "Note under the button" text below Book Now (e.g. "We've also sent this promo code to your email…"), with its own style controls.

## 1.0.3 — 2026-12-18
- "Preview in editor" on the form: show the thank-you panel (with or without code) inside the Elementor editor to style it.

## 1.0.2 — 2026-12-18
- Style tab "WP Pro Member Panel": color and typography (Global Colors / Global Fonts) for every text part, icon size, spacing, alignment, code box and button paddings.

## 1.0.1 — 2026-12-18
- Booking link accepts `[promocode]` as well as `{code}`.

## 1.0.0 — 2026-12-18
- First version: Elementor Pro form action, thank-you panel with or without a member code, member email, "View Member Code" button, member session (browser session / tab / 1–168 hours), subscribers list with CSV export, WPML / Polylang strings.
