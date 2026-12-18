# Changelog

All notable changes to WP Pro Member.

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
