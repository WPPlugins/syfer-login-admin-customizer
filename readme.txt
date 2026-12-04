=== Syfer Login & Admin Customizer ===
Contributors: syferstudio
Tags: login customizer, custom login page, admin dashboard, admin color scheme, white label
Requires at least: 5.8
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.3.8
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Customize the WordPress login page and admin dashboard colors with live preview, color presets and custom logo. By Syfer Studio.

== Description ==

**Syfer Login & Admin Customizer** gives you full control over the look and feel of your WordPress login screen and WordPress admin dashboard without writing a single line of code.

Whether you want to white-label WordPress for your clients, match your company's brand identity, or create a comfortable dark workspace, Syfer Login & Admin Customizer makes it effortless and fast.

### 🎨 Key Features

#### 1. Login Page Customizer
* **Custom Logo:** Upload your brand logo, adjust width and height with automatic proportions.
* **Background Customization:** Set background color, upload high-resolution background images, apply dynamic blur effects (0–30px), and add semi-transparent color overlays with custom opacity.
* **Form Box Styling:** Customize form background color, rounded borders (radius), and toggle subtle drop shadows.
* **Input Fields & Labels:** Control label typography, text colors, field background, borders, and active focus ring colors.
* **Buttons & Links:** Customize the main login button (background, hover color, border radius) and links below the form.
* **Interactive Controls:** Brand the "Remember Me" checkbox, password visibility eye icon, and contextual help tooltips.
* **Messages & Error Notices:** Restyle information notices and error alerts to match your color palette.
* **Interactive Live Preview:** See every change rendered live in real-time as you tweak colors and sliders.

#### 2. Admin UI Color Palette
* **Replaces Default WordPress Blue Everywhere:** Automatically replaces the WordPress default blue (`#2271b1`) across primary buttons, secondary button borders, links, focus outlines, checkboxes, radio buttons, badges, and active view filters.
* **8 Curated One-Click Presets:**
  - Default WP (Classic Charcoal & Blue)
  - Midnight Navy (Deep Slate & Sky Blue)
  - Modern Violet (Dark Charcoal & Purple)
  - Emerald Forest (Deep Spruce & Emerald)
  - Coffee & Amber (Warm Espresso & Amber Gold)
  - Ruby Crimson (Zinc Dark & Crimson Rose)
  - Teal Breeze (Deep Marine & Vibrant Teal)
  - Clean Light (Minimalist Bright & Modern Blue)
* **Custom Color Selection:** Fine-tune the primary brand color, page canvas background, admin bar, sidebar menus, and submenu flyouts.
* **High Contrast & Dark Mode:** Automatically computes optimal text contrast and applies balanced dark card styling when choosing dark canvas backgrounds.
* **Live Admin Mockup:** Instant desktop preview simulating the actual WordPress admin bar, sidebar, and dashboard layout.

#### 3. Accessible, Lightweight & Secure
* **Contrast aware:** Hover and button text colors are picked automatically for readability, and low-contrast color pairs (WCAG AA, 4.5:1) trigger a warning while you edit and after saving.
* **Keyboard friendly:** Visible focus rings are kept on buttons and the login password toggle.
* **Enable / disable and reset:** Switch the admin palette off to get the stock look back without losing settings, or reset colors to the defaults.
* **Cached output:** The admin palette is compiled once when you save and served as a static, browser-cacheable CSS file (inline fallback if the uploads folder is read-only).
* **Media Library images:** Login logo and background are stored as attachment IDs, so they survive domain or HTTPS migrations, and external hot-linked images are refused.
* **Optional extras:** Style the admin bar on the public site, and exclude specific admin screens from the palette.
* **Zero External Dependencies:** loads no external CDNs, Google Fonts, or telemetry scripts.
* **Clean Uninstaller:** Removes the stored options and the generated CSS file (on every site of a multisite network).

== External Services ==

This plugin contains an optional feedback form that appears when you click "Deactivate" on the Plugins screen.

* Nothing is sent unless you press **Submit & Deactivate**. "Skip & Deactivate" and "Cancel" send nothing.
* When you submit, your site sends one email, using your site's own mail system, to **contactsyferstudio@gmail.com** (Syfer Studio). The email contains the reason you picked, your optional comment, and the plugin, WordPress and PHP versions. It does not include your site URL, user name or email address in its content, but, as with any email, the message headers contain your site's sending address.
* The form can be disabled completely with `add_filter( 'wcui_deactivation_feedback_enabled', '__return_false' );`.
* The plugin makes no other external requests and does no tracking.

== Installation ==

1. Upload the `syfer-login-admin-customizer` folder to your `/wp-content/plugins/` directory, or install directly through the WordPress Plugins dashboard.
2. Activate the plugin through the **Plugins** screen in WordPress.
3. Navigate to **Syfer Login & Admin Customizer** in the left sidebar menu to begin customizing your login page and admin color palette.

== Frequently Asked Questions ==

= Does this plugin affect frontend site performance? =
Barely. The login options are not autoloaded. The admin palette options (about 300 bytes) are autoloaded because they are needed on every wp-admin request. Nothing is output on the public site unless you enable "Front-end admin bar".

= Can I reset back to default WordPress styling? =
Yes. On the Admin UI page, untick "Apply the custom palette in wp-admin" to return to the stock WordPress look (your colors are kept), or use "Reset colors". On the Login UI page use "Reset to defaults".

= Does this plugin work with custom login URLs (e.g. WPS Hide Login)? =
Yes. Syfer Login & Admin Customizer hooks into standard WordPress core hooks (`login_enqueue_scripts`, `login_headerurl`, `login_headertext`), making it fully compatible with plugins that customize the login URL.

= Will my custom admin colors be visible to all administrators? =
Yes. The color palette is applied globally across the WordPress admin dashboard for all logged-in users.

== Screenshots ==

1. Login UI Customizer with live desktop preview, logo uploader, and blur controls.
2. Admin UI Color Palette editor with 8 one-click presets and interactive admin mockup.

== Changelog ==

= 1.3.8 =
* WordPress.org review: the login page CSS is always added through the enqueue system (wp_add_inline_style), never echoed directly.

= 1.3.7 =
* Plugin Check clean-up: no heredoc syntax, translators comment added, style versions set, removed manual load_plugin_textdomain() (WordPress loads translations automatically), readme Tested up to uses major.minor only.

= 1.3.6 =
* Hardening: colour values are re-validated when read, before they are placed in generated CSS.

= 1.3.5 =
* New: the block editor (add / edit posts, pages and the site editor) now uses the Primary / Brand Color instead of WordPress blue.

= 1.3.4 =
* Fix: dropdown and search-box borders always use the Primary / Brand Color; dropdown option text no longer clips.

= 1.3.3 =
* Fix: the stored stylesheet is rebuilt automatically after an update, so new colour rules apply without re-saving.

= 1.3.2 =
* New: dropdown lists (e.g. Bulk actions) use your Primary / Brand Color for the hovered and selected option in Chromium-based browsers (Chrome, Edge, Brave, Opera). Other browsers keep their native list.

= 1.3.1 =
* Feedback email: the one-per-minute limit is now applied only after a successful send, and failed sends are written to the debug log (when WP_DEBUG_LOG is on).

= 1.3.0 =
* New: optional deactivation feedback form (opt-in; nothing is sent unless you press Submit & Deactivate). See External Services.

= 1.2.0 =
* Renamed to Syfer Login & Admin Customizer (new folder, slug and text domain). Settings option names are unchanged.
* New short description and search tags.

= 1.1.5 =
* Author name now links to https://syferstudio.com/.

= 1.1.4 =
* Removed the "Below-form Text Color" setting (it was overridden by Link Color and had no visible effect). Saved values are ignored.

= 1.1.3 =
* Security hardening: the one-time upgrade routine now only runs for administrators.
* Fixed: generated CSS file URL follows the current request scheme (no mixed-content block).
* Corrected the help text for "Excluded screens".

= 1.1.2 =
* Plugin name is now "Syfer Login & Admin Customizer".

= 1.1.1 =
* Removed the icon in front of the page titles.
* Fixed settings fields (image inputs, buttons, slider descriptions) overflowing their cards on narrow widths.
* Plugin branding updated: Syfer Login & Admin Customizer, Admin Dashboard & Login Page Customizer, developed by Syfer Studio.

= 1.1.0 =
* Fixed: Clean Light preset had unreadable menu hover text; hover text is now chosen by contrast.
* Fixed: dark-canvas table styling was overridden by the light table rule.
* Fixed: delete/trash links keep their red color; admin link color rule is no longer ID-scoped.
* Fixed: checked checkbox glyph and the live admin preview buttons (they ignored unsaved changes).
* Fixed: login layout stacks (flex column) so the language switcher and injected elements stay below the form.
* Fixed: removed the deprecated login_headertitle filter (raised notices under WP_DEBUG); header text is escaped.
* Fixed: possible fatal errors when stored or posted option values are malformed.
* Accessibility: visible focus indicators kept; contrast warnings; brand colors of five presets adjusted to pass WCAG AA.
* Security: CSS-safe URL output, DOM-based previews, Media Library-only images (attachment IDs), validated output.
* Performance: compiled static CSS file, media modal loaded only where needed, removed thickbox/media-upload dependencies, autoload fix, debounced previews, reusable media frame, narrower transition override.
* New: enable/disable switch, reset buttons, front-end admin bar option, excluded screens, saved/validation notices, HSL hover shades, translatable preview text, index.php guards, multisite-aware uninstall.
* Legacy cached color values are migrated automatically.

= 1.0.2 =
* Added CSP compliance and removed inline JavaScript event handlers.
* Added input range boundary clamping for blur and opacity controls.
* Added pre-computed color caching to optimize dashboard page loads.
* Added lightweight CSS minification for injected styles.
* Added robust 3-character and 6-character hex color parsing.
* Added full internationalization support and uninstall cleanup.

= 1.0.1 =
* Unified Admin Palette editor into a single streamlined card.
* Added responsive 2-column pre-built palette grid.
* Enhanced brand primary color replacement across all core buttons and table filters.

= 1.0.0 =
* Initial public release.
