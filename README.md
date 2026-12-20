# WP Pro Member

![WP Pro Member](.github/cover.png)

WordPress plugin by **WP Pro Design** — an add-on for the **Elementor Pro Form** widget that turns a newsletter "Subscribe" popup into a member sign-up with a discount code.

- After a valid subscription the form is replaced by a **thank-you panel**.
- With a **discount code + booking link** set in the backend, the panel also shows the code (click to copy), a **BOOK NOW with promo code** button and a note — and the code is **emailed** to the subscriber ("Dear {guest_name}," from the form's Name field).
- Every button that opens the subscribe popup becomes **View Member Code**; the popup then opens straight to the code. The member session lasts one browser session, until the tab is closed, or 1–168 hours.
- **Sign in with Google** — guests can join with one click instead of typing the form (Google Identity Services; the ID token is verified on your server).
- For members the code is filled into the **Travelanium "Promo Code"** field and added to any Book Now link with the CSS class `wp-pro-member`.
- **Member Welcome** Elementor widget / `[wp_pro_member_welcome]` shortcode: "Welcome, {guest_name}" (or "Valued Guest") with an icon, shown to members only.
- Subscribers list with CSV export, settings Import / Export (JSON), email preview and test, WPML / Polylang string translation.
- Works with page caching: member features are filled in by the browser.
- **Updates from GitHub Releases** — "Update now" appears on the Plugins page.

Requires WordPress 6.0+, PHP 7.4+, Elementor Pro 3.5+ (Form widget).

## Install

1. Download `wp-pro-member.zip` from the [latest release](https://github.com/sixness/wp-pro-member/releases/latest).
2. WordPress admin → **Plugins → Add New → Upload Plugin** → choose the zip → **Install Now** → **Activate**.
3. Open **WP Pro Member** in the admin menu.

## Setup

1. Edit the popup with your Elementor Form → **Actions After Submit** → add **WP Pro Member**.
2. **WP Pro Member → Member Offer**: discount code, booking link (put `{code}` or `[promocode]` where the booking engine expects the code, e.g. `&accesscode={code}`), member session length.
3. **Thank-you & Button** and **Email** tabs: texts, email template (`{code_box}`, `{book_button}`, `{guest_name}`, `{site_name}` …).
4. Style the panel in the form's **Style → WP Pro Member Panel**; use **Content → WP Pro Member → Preview in editor** to see it while styling.

5. Optional — **Sign in with Google** tab: switch on, paste a Google **Web Client ID** (Google Cloud Console → Google Auth Platform → Clients → Web application, with your site as an Authorized JavaScript origin). Per form, the button can be hidden or moved below the Subscribe button; style it in **Style → WP Pro Member – Google button**.

Leave the discount code empty to show only the thank-you message (no email, no member session).

## Releasing a new version

1. Bump `Version:` and `WPMB_VERSION` in `wp-pro-member.php` (same number) and add a `## X.Y.Z — date` section to `CHANGELOG.md`.
2. Commit to `main`. The workflow builds `wp-pro-member.zip`, creates Release `vX.Y.Z` and attaches the zip; sites see **Update now**.

## License

GPL-2.0-or-later
