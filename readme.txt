=== HMDIA Login & Registration ===
Contributors: hmdiateam
Tags: login, registration, magic link, email otp, captcha
Requires at least: 6.4
Requires PHP: 7.4
Tested up to: 7.1
Stable tag: 2.0.89
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Custom login, registration and account pages with email verification, spam protection, and configurable forms and emails.

== Description ==

HMDIA Login & Registration provides a configurable authentication experience while keeping WordPress users and authentication APIs underneath.

Free/Core highlights:

* Login, Registration, Password Reset and Account pages
* Email & Password login and registration
* Registration verification with None, Email Code or Magic Link
* Built-in honeypot spam protection
* Google reCAPTCHA v3 and Cloudflare Turnstile integration
* Password policy and code-delivery controls
* Redirect and page setup controls
* Server-side Account and selected-page access control
* Email design/customization engine
* Setup Wizard
* WooCommerce authentication-surface support
* Diagnostics, privacy integration and WP-CLI recovery/status tools
* Extension/module APIs for add-ons
* Contact Form with configurable fields, submissions and emails

HMDIA Login & Registration Pro is a separate optional add-on that supplies advanced authentication/security modules such as 2FA/passkeys, Temporary Login Access, advanced sessions, role redirects and other premium services. HMDIA Traffic & IP Security owns Sign-in Activity UI, storage, retention and reporting. The Free/Core plugin works without these add-ons and does not contain the Pro license/update client.

== External services ==

The local honeypot needs no external account. CAPTCHA services are optional: the administrator chooses a provider, supplies its keys, and selects the forms where it runs. The selected vendor's browser script is loaded only for that configured service. Test-connection actions also contact the selected provider. When enabled in Traffic & IP Security, suspicious sign-in checks also use that provider, including on sign-in forms whose normal CAPTCHA toggle is off.

= Google reCAPTCHA v3 =

Purpose: assess spam/automation on enabled authentication and contact forms. The browser contacts Google when the configured widget runs, exposing its IP address and browser/request information to Google. On submission, WordPress sends the service secret key, challenge-response token, and visitor IP to Google's Siteverify API. Account passwords and registration-document contents are not included in this API request.
Service: https://www.google.com/recaptcha/about/
Verification documentation: https://developers.google.com/recaptcha/docs/verify
Terms: https://policies.google.com/terms
Privacy: https://policies.google.com/privacy

= Cloudflare Turnstile =

Purpose: validate human interactions on enabled forms. The browser contacts challenges.cloudflare.com for the configured widget; Cloudflare receives the browser's IP address and browser/request information. On submission, WordPress sends the widget secret key, challenge token, and visitor IP to the Turnstile Siteverify API. Account passwords and registration-document contents are not included.
Service and verification documentation: https://developers.cloudflare.com/turnstile/
Terms: https://www.cloudflare.com/website-terms/
Privacy: https://www.cloudflare.com/privacypolicy/
Turnstile privacy addendum: https://www.cloudflare.com/turnstile-privacy-policy/

= Twilio SMS through the optional Pro add-on =

The free plugin contains the shared phone helpers and transport interface. The separately installed Pro add-on supplies Twilio delivery. After an administrator configures Twilio and enables an SMS method, the add-on sends the recipient number, configured sender, security-code message, and account credentials to api.twilio.com over HTTPS. The connection test sends account credentials to check the account without sending an SMS. SMS delivery may incur Twilio charges.
Service/API: https://www.twilio.com/docs/messaging/api/message-resource
Terms: https://www.twilio.com/en-us/legal/tos
Privacy: https://www.twilio.com/en-us/legal/privacy

= Administrator-supplied media =

If an administrator configures an externally hosted logo or background image, the viewer's browser or email client requests that chosen URL. Use locally hosted images when external image requests are not wanted. Core does not send licensing or telemetry requests to HMDIA.

== Security and upgrade notes ==

From 2.0.63, Forms CSS and Account CSS editors are removed and their saved CSS is no longer applied. Before updating a site that uses either field, copy the rules to WordPress's Additional CSS and check the form and account appearance. Historical values remain in the saved plugin option for recovery. Built-in design controls continue to work.


Core 2.0.73 supports Registration Pro 2.0.23 during the upgrade to Pro 2.0.24. For installations already using Core 2.0.67+ and the previous compatible add-ons (Pro 2.0.23, Traffic & IP Security 1.0.36, Post Submission 0.3.15, Support 1.0.7), update Core first, then Pro, then the other add-ons. The new add-on releases require Core 2.0.73+. Older integrations must first reach those compatible baseline versions. Saved settings, shortcodes, request actions, nonce purposes, cookies and CSS selectors remain supported. Core does not define deprecated code aliases; it can read the previous Pro provider interfaces during sequential updates.

For a new installation without older HMDIA plugins, install Core first, then add the current optional integrations.

Trusted proxies are configured in Tools > Diagnostics and shared with Traffic & IP Security. Direct connections ignore forwarded IP headers. Select Cloudflare only for a direct Cloudflare peer; list all trusted intermediaries for custom X-Forwarded-For chains. Existing Traffic & IP Security proxy choices are preserved. Check the detected visitor IP on the actual hosting configuration before reopening registration.

Registration documents are encrypted with AES-256-GCM and available only to their owner and administrators through an authenticated download endpoint. Post Submission listing media remains public. Encryption requires working OpenSSL. Keep the WordPress authentication salts with backups: changing them prevents decryption of existing documents and secrets.

Existing public registration documents are not silently moved during activation. Use Tools > Diagnostics > Private registration documents to review and migrate them. The migration verifies encrypted original/thumbnail copies, retains attachment IDs and account associations, then removes the corresponding public local files. Failed cleanup remains visible for retry. Purge the previous public URLs from any external CDN, cache, or offload storage separately; copies already downloaded cannot be revoked.

== Installation ==

1. Upload the `hmdia-login-registration` folder to `/wp-content/plugins/`, or install the plugin through WordPress.
2. Activate **HMDIA Login & Registration**.
3. On a fresh installation, activating this plugin individually opens the optional Setup Wizard. You can skip it or use General > Setup > Run Setup Wizard later. Existing installations, bulk/network activation, and background activation keep their normal navigation.
4. If you have HMDIA Pro, install and activate the separate Pro add-on after Core. Keep both active.

== Frequently Asked Questions ==

= Does HMDIA replace WordPress users? =

No. HMDIA uses WordPress user accounts and authentication underneath its custom experience.

= Is Pro required? =

No. Core provides the Free functionality. Pro is an optional separate add-on for premium modules.

= Do I need CAPTCHA keys? =

No. The built-in honeypot requires no external keys. Google reCAPTCHA v3 and Cloudflare Turnstile are optional additional providers.

= Does uninstall delete my data automatically? =

No. Destructive cleanup is opt-in through the HMDIA uninstall-cleanup setting. Regular WordPress users are preserved. A separate, default-off option can also move verified HMDIA-created pages to WordPress Trash. Both options must be enabled; deactivation does not run cleanup.

Page ownership is recorded for new pages created by HMDIA from version 2.0.46 onward. Manually selected pages and older pages without reliable ownership records are preserved, even if they have an HMDIA page label. Repurposed pages and the site's Home, Posts and Privacy Policy pages are also preserved. If Trash is disabled, HMDIA keeps the pages rather than permanently deleting them. Trashed pages can be restored before WordPress automatically empties Trash according to the site's retention policy.

= Why do some pages have an HMDIA icon? =

WordPress Pages lists show a small HMDIA icon and a page-type label for the currently assigned Login, Registration, Password Reset and Account pages. This includes manually selected pages. These admin-only labels do not change page titles, content or URLs, and do not make a page eligible for uninstall cleanup.

== Compatibility ==

Core 2.0.73 supports Registration Pro 2.0.23 during the upgrade to Pro 2.0.24. For installations already using Core 2.0.67+ and the previous compatible add-ons (Pro 2.0.23, Traffic & IP Security 1.0.36, Post Submission 0.3.15, Support 1.0.7), update Core first, then Pro, then the other add-ons. The new add-on releases require Core 2.0.73+. Older integrations must first reach those compatible baseline versions. Saved settings, shortcodes, request actions, nonce purposes, cookies and CSS selectors remain supported. Core does not define deprecated code aliases; it can read the previous Pro provider interfaces during sequential updates.

== Source code ==

The editable JavaScript and CSS source files are included in `assets/js/` and `assets/css/`. The plugin loads these files directly; no compilation, bundling, or minification step is required. PHP source is included in the plugin folder and `includes/`.

The bundled Lucide SVG subset is pinned to version 0.468.0, revision f12b0de177fbc2a6795e99be065887e72b237123: https://github.com/lucide-icons/lucide/tree/0.468.0/icons. The 32 original SVG sources, source notes, and ISC license (including Feather attribution) are in `assets/vendor/lucide/`. The static PHP allowlist is in `includes/class-sav-account-icons.php`. No Lucide JavaScript package or build step is used.

== Changelog ==

= 2.0.83 =
* Centralize read-only request normalization so nonce, token, and settings validation no longer generates misleading raw-superglobal warnings.
* Remove unnecessary manual dispatch of WordPress referer-check hooks while retaining direct sanitized nonce verification at each protected controller.
* Preserve WordPress native `register_post` and `registration_errors` compatibility with documented core-hook exceptions.
* Keep honeypot, registration, account, settings, and preview behavior unchanged while reducing Plugin Check review noise.


= 2.0.82 =
* Verify native, sanitized nonces at request entry points before processing settings and account data.
* Limit extension email previews to their registered, sanitized fields and preserve password bytes during credential validation.
* Escape built-in forms and icons with an explicit form-capable HTML allowlist.
* Apply email formatting inline and enqueue standalone preview JavaScript from readable source files.
* Validate bounded JSON and serialized previews without silently truncating large forms.
* Recheck account availability and approval before authentication cookies, and strengthen registration-role and approval-target checks.

= 2.0.81 =
* Match password-field minimum lengths and reset guidance to the selected password requirements in registration, password reset and account forms.

= 2.0.80 =
* Add an explanation popup for Email code settings and where the shared limits apply.

= 2.0.79 =
* Show the standard Pro crown beside the locked Online status tracking interval control.

= 2.0.78 =
* Corrected User Details saving and separated Account Builder runtime into its provider.

= 2.0.77 =
* Fix valid nonce requests rejected when WooCommerce adds null fallback placeholders; preserve native verification, malformed-input rejection and request restoration.
* Move user analytics calculations and charts to Traffic & IP Security 1.0.51 through a capability-checked, read-only extension API.
* Keep basic account dates, directory filters and session details available without a Pro display restriction. Existing session controls remain provided by Pro.
* Pin all 32 bundled Lucide icons to upstream 0.468.0 and include their original SVG sources and license.
* Show the plugin version at the end of the primary header and improve keyboard navigation between settings tabs.

= 2.0.76 =
* Consume sign-in, registration, email-change, and pending-notification links once across simultaneous requests.
* Honor WordPress registration rejection filters before custom registration verification or account creation.
* Preserve native WooCommerce validation and avoid duplicate approval notification scheduling.
* Reject malformed native honeypot input and escape form labels and required attributes at output.
* Clarify the bundled icon source and licensing.

= 2.0.75 =
* Reject malformed verification and reset tokens, registration-review identifiers, and request methods before processing.
* Escape email text placeholders while preserving supported formatted fields and verification links.
* Escape structured admin field attributes and registration preview labels at output.

= 2.0.74 =
* Detect changes to Post Submission and Support email fields and rich-text editors in the shared Save Settings bar.

= 2.0.73 =
* Complete the diagnostics and contact-form public-name cleanup.
* Resolve current and previous Pro providers during sequential upgrades without defining legacy aliases.
* Use the current Pro passkey interface while retaining compatibility with the previous provider.


= 2.0.72 =
* Correct frontend script dependencies so login and registration scripts load with their registered names.

= 2.0.71 =
* Open the optional Setup Wizard after a fresh single-plugin activation without redirecting ordinary dashboard navigation.

= 2.0.70 =
* Save both uninstall-cleanup options through Save Changes and allow pending changes to be canceled.

= 2.0.69 =
* Clarify the update order for existing integrations and remove superseded upgrade instructions.

= 2.0.68 =
* Remove deprecated Core PHP class, constant and function aliases, JavaScript aliases and legacy asset handles.
* Keep saved-data and existing-page compatibility while using the updated Pro and add-on releases.


= 2.0.67 =
* Rename Security & Sessions to Sessions.
* Open Diagnostics & Recovery directly from the Traffic & IP Security proxy management link.

= 2.0.66 =
* Use distinct HMDIA admin page names while preserving older dashboard links and add-on menus.

= 2.0.65 =
* Use distinct HMDIA names for Core classes, public functions, assets, actions and stored state.
* Preserve existing shortcodes, settings, pending verification links and Pro/add-on integrations through compatibility aliases.



= 2.0.64 =

* Make native WordPress request verification explicit while preserving nonce cleanup and fallback behavior.
* Clean application-password failure labels and clarify CAPTCHA input guards.
* Keep setup optional during ordinary dashboard navigation.
* Use explicit WordPress preview registries and CAPTCHA integration hooks.

= 2.0.63 =
* Remove custom CSS editors and rendering while retaining historical settings for recovery.
* Prefix login and account script configuration and validate nonce and proxy-header inputs.
* Load admin preview assets through WordPress APIs and move account visibility rules into its stylesheet.
* Limit notices to plugin screens and include readable JavaScript source with contributor information.


= 2.0.62 =
* Support the CAPTCHA provider selected in Registration for Security-requested sign-in checks: Google reCAPTCHA v3 or Cloudflare Turnstile.
* Reuse single-use CAPTCHA validation within the same login request, including native WooCommerce checks.
* Retain the legacy Turnstile integration contract for older Security versions.

= 2.0.61 =
* Retire Registration's legacy security alert controls and sending; manage protection alerts in Traffic & IP Security.
* Include Contact Form settings in unsaved-change detection so they wait for Save Changes.

= 2.0.60 =

* Restore saved main tabs and sidebar sections before displaying settings after a refresh.

= 2.0.59 =

* Use a compact floating save bar across Core and Pro settings, visible only when settings change.
* Refresh after successful saves and restore saved settings with Cancel.
* Keep unsaved values available after failed saves and prevent repeated submissions.

= 2.0.58 =

* Add the optional sign-in security policy bridge and conditional Turnstile integration.


= 2.0.57 =
* Restore Add navigation, Add button and 2 Columns as visible, disabled Pro previews when the premium builders are unavailable.
* Keep existing Pro builders and authentication behavior unchanged.

= 2.0.56 =
* Repair crossed HMDIA page assignments once during an administrator visit when exactly one published page contains the matching form.
* Reuse matching pages during recovery and reject newly selected pages containing a different HMDIA form.
* Preserve page content, valid and ambiguous assignments, custom destinations and authentication handlers.

= 2.0.55 =
* Recognize HMDIA shortcodes in Elementor widgets and published Template widgets during Page Setup and the setup wizard.
* Reuse matching Elementor pages without adding duplicate shortcodes. Keep mismatched Elementor layouts intact and show an actionable repair message.
* Preserve saved page assignments and page labels. Login, registration, authentication and access-control handlers are unchanged.

= 2.0.54 =
* Review Plugin Check findings with line-specific explanations for verified exceptions.
* Prefix internal bootstrap/uninstall variables and quote uninstall table identifiers.
* Preserve authentication, licensing, settings and interface behavior.

= 2.0.53 =
* Present the missing-Pro state as two compact cards with one purchase action and a WordPress ZIP-upload link.
* Consolidate installation guidance into information icons and use View details for unavailable add-ons.
* Standardize License & Add-ons card spacing while preserving license verification, activation, and authentication behavior.

= 2.0.52 =
* Consolidate field and section explanations into information icons throughout the administration settings and setup wizard.
* Keep information accessible by keyboard and in read-only fields; improve Escape handling inside menus.
* Preserve saved options and login, registration, redirect, and security behavior.

= 2.0.51 =
* Hide Contact Form settings, Form fields and Design template navigation while the form is disabled, preserving saved values.
* Keep Contact Form and Popup disabled by default for new installations; existing choices are retained.
* Administration interface update only. Login, registration, authentication, redirects and contact submission behavior are unchanged.

= 2.0.50 =
* Move Popup Display & redirect settings into General and show them only when the popup is enabled.
* Hide Popup design navigation when disabled, preserve its settings, and display removable selected-page tags.
* Keep the searchable popup page list inside the settings panel so its options remain accessible.
* Settings interface update only; login, registration, authentication, popup runtime and redirect behavior are unchanged.

= 2.0.49 =
* Require a submission-specific nonce before viewing a new contact message marks it as read.
* Export formula-like CSV values with a text prefix, preserving stored messages.
* Reject malformed request field types before casting or decoding, preserving password characters.
* Add developer review notes for shared security checks and retained compatibility interfaces.

= 2.0.48 =
* Standardize icons to scale in place to 1.08 over 0.2 seconds, without flipping or lifting.
* Preserve functional indicators, loading spinners and reduced-motion preferences. No functional changes.

= 2.0.47 =
- Replace Core action/navigation icon flips with a subtle 2px lift and 1.08 scale over 0.2 seconds.
- Use a shade transition for status and Pages-list icons. Preserve disclosure indicators, loading spins, disabled states, and reduced-motion support.
- Core-only styling update; authentication, JavaScript, settings and add-on packages are unchanged.

= 2.0.46 =
- Add a separate, default-off option to move verified HMDIA-created authentication pages to Trash on uninstall.
- Preserve manual and legacy pages without proven creation ownership, copied ownership records, repurposed pages, and site Home, Posts and Privacy Policy pages. Never permanently delete pages when Trash is disabled.
- Add purple HMDIA icons and page-type labels to assigned pages in the WordPress Pages list, including hover/focus flips and reduced-motion support.
- Save both uninstall preferences immediately and keep them out of portable settings exports/imports.

= 2.0.45 =
- Align Diagnostics spacing, controls and environment checks with the shared admin layout.
- Show custom proxy addresses only in Custom trusted proxies mode and make Diagnostics settings saveable.
- Show private registration document guidance only for configured uploads or existing documents; show migration actions only when needed.
- Clarify the registration role info icon without changing role assignment or WordPress defaults.


= 2.0.44 =
* Made verification-message and contact-form request limits atomic across concurrent workers.
* Added password-confirmation cooldowns and consistent public passwordless responses, including resends.
* Unified explicit trusted-proxy configuration with Traffic & IP Security.
* Stopped silent plaintext secret writes while preserving existing credentials.
* Added encrypted registration-document storage, permission-checked downloads, and an admin-reviewed legacy migration.
* Moved premium registration fields/layout, Twilio transport, and account-item creation into the Pro add-on while retaining shared interfaces and saved data.
* Extended the original 180-degree horizontal icon flip across all HMDIA add-on surfaces.
* Completed external-service documentation and corrected translation/escaping issues found by Plugin Check.


= 2.0.42 =
* Corrected the icon effect to the original Emails horizontal 180-degree flip, with 0.3-second ease timing, across Core and Pro interface surfaces.
* Preserved loading spinners, disabled controls, reduced-motion preferences and functional disclosure indicators.
* No changes to PHP runtime logic, JavaScript, settings, authentication or email delivery.

= 2.0.41 =
* Unified interface icon motion across the dashboard and frontend with a 90-degree, 0.18-second rotation.
* Preserved loading indicators, reduced-motion preferences, icon styling and all functional behavior.

= 2.0.40 =

* Repaired the identified Contact Form numeric field-key corruption that could append duplicate Email and Message fields on the frontend.
* Preserved the configured Name, Email, Subject and Message rows, their order, required states and layout while removing only generated stock fallbacks.
* Prevented numeric-only field keys from recurring and restored immutable builder keys immediately before save serialization.
* Purged only affected Super Page Cache and configured Cloudflare URLs after Contact settings are changed, without directly flushing Redis Object Cache.
* Left login, registration, authentication, submissions, redirects and Pro unchanged.

= 2.0.39 =

* Made required Terms, Login and Registration URL errors visible directly beneath the blocking field and automatically opened the correct Forms section.
* Populated blank Login and Registration link URLs from their assigned WordPress pages before save validation while keeping the Terms URL strictly required.
* Opened the matching Design Template and accordion when a hidden invalid design value blocks browser submission.
* Left authentication, registration, redirects and frontend behavior unchanged.

= 2.0.38 =

* Fixed the Contact Form desktop Design Template preview so it follows the selected preview device and displays configured padding accurately without changing frontend mobile padding.
* Kept the shared 34px form defaults unchanged and consistently supported Main section padding values up to 100px.
* Closed all Design Template accordions by default.
* Applied #fcad03 to Admin email group and item icons and #009e03 to User email group and item icons across Core and registered add-ons.
* Left authentication, registration, redirects, email delivery and saved default styles unchanged.

= 2.0.37 =

* Matched the WordPress login destination control width to the redirect destination fields.
* Added clear explanations for Email code and Magic link sign-in methods.
* Required valid Terms, Login and Registration page URLs whenever their matching form links are enabled, with browser and server-side save protection.
* Reorganized Design Template groups into accessible accordions while preserving every saved value and live preview.
* Fixed Contact Form main padding so desktop template values are applied exactly while retaining responsive mobile limits.
* Left authentication, registration, submissions, sessions and redirect execution unchanged.

= 2.0.36 =

* Simplified Contact Form Design template settings to the reusable template assignment only.
* Kept legacy appearance values safely hidden for mixed-version fallback and rollback compatibility.
* Left Contact fields, submissions, emails, frontend rendering, and authentication behavior unchanged.

= 2.0.35 =
* Added reusable Design Template assignment for Account fields and primary buttons with upgrade-safe appearance preservation.
* Removed the extra white Design Templates preview wrapper and the Account reset control.
* Applied the HMDIA Cloud Sync icon flip interaction to Forms and Emails navigation tabs.
* Added consistent icons to Core and add-on email-template navigation rows.

= 2.0.34 =
* Renders the exact saved Registration, Login and Contact forms inside the Design Templates preview, including saved custom fields and Contact layouts.
* Applies unsaved template appearance changes to the isolated preview without changing saved form content or settings.
* Standardizes Forms navigation icons and adds an accessible active-state animation.
* Keeps Add template text white and removes Forms reset rail controls while preserving the separate Account reset control.
* Preserves authentication, registration, submissions, emails, sessions and redirects.

= 2.0.33 =
* Adds reusable Form Design Templates for Registration, Login, Popup and Contact.
* Adds a professional template manager with grouped controls, duplication, assignments, usage safeguards and live responsive previews.
* Migrates each existing form appearance into a matching template so upgrades remain visually unchanged.
* Keeps Popup inheriting the matching Login/Registration template by default and leaves Account design independent.
* Preserves all authentication, registration, submission, email, session and redirect behavior.

= 2.0.32 =
* Separates Contact Form Appearance into titled Main section, Labels, Input fields and Button groups using the HMDIA template.
* Adds px/% Width, main border size and four-side padding.
* Adds label typography/color/required-mark/margins, input padding, and complete button typography/padding/border controls.
* Keeps preview and frontend appearance synchronized across text fields, selects, checkboxes, percentage widths and responsive layouts.
* Preserves existing Contact settings and leaves submissions, emails and authentication behavior unchanged.

= 2.0.31 =
* Makes Contact Form a Free/Core feature while keeping it disabled by default until an administrator enables it.
* Lets administrators turn Required on or off for every Contact Form field.
* Makes Contact fields full width by default and adds the shared Add field menu with Custom field and 2 Columns options.
* Shows Admin emails first and User emails second as titled groups instead of recipient tabs for Core and registered add-ons.
* Preserves saved fields, email content, activation rules, adjacent previews, authentication, registration, sessions, and redirects.

= 2.0.30 =
* Fixed Account Max width so switching between pixels and percent updates the browser validation range immediately, including a working 100% value.
* Removed Password reset from the Forms designer while leaving the password-reset page, shortcode, emails, and frontend behavior unchanged.
* Replaced the Registration/Login navigation accordions with flat settings tabs using the established Account active and hover colors.
* Replaced Design/User/Admin email navigation accordions with flat, keyboard-accessible tabs for Core and every registered add-on while preserving editors, previews, and saved content.

= 2.0.29 =
* Reorders the Forms designer as Registration, Login, Password reset, Account, Popup and Contact Form, and isolates the Registration/Login settings rails.
* Moves Account into Forms and rebuilds Popup with the standard HMDIA settings, navigation and adjacent-preview template.
* Makes Contact Form a Pro module, adds complete field typography and border controls, and uses the shared HMDIA color-picker component.
* Repairs the Contact preview's settings-form nesting and restores Logo and Footer email controls with safe enabled defaults.
* Places the active Contact Form email source immediately after Login & Registration while preserving saved settings when Pro is unavailable.
* Leaves login, registration, passwordless, OTP, 2FA, passkey, session and redirect processing unchanged.

= 2.0.28 =
* Redesigns Forms with Registration, Login, Popup, and Contact Form source tabs using the same HMDIA template.
* Adds a configurable Contact Form, adjacent live preview, active-only email source, `[hmdia_contact_form]`, and a 50-per-page Form Submissions inbox.
* Shows Popup and Contact Form under CAPTCHA Protected Forms only while each form is active.
* Adds submission retention, CSV export, and WordPress privacy export/erase support without changing authentication behavior.

= 2.0.27 =
* Adds separate Emails source sections for Core and active HMDIA add-ons while retaining the adjacent editor and live preview.
* Gives add-on emails the exact Core design and hides an add-on's entire source automatically when the add-on is inactive.
* Isolates add-on field names and synchronizes shared email fields before saving.
* Preserves movable official add-on Account navigation and supports safe add-on section deep links.

= 2.0.26 =
* Adds a backward-compatible popup-only post-login redirect setting while preserving the existing global resolver by default.

= 2.0.25 =
* Reordered related User email templates, made the user Account deleted email default Off, and set the All Users search/filter layout to 75%/25%.
* Simplified the Diagnostics UI by removing the three recovery-control blocks while retaining diagnostics and backend safety mechanisms.
* Added Pro-only Registration redirects by role with the same fields as Sign-in redirects by role.
* Removed Previous page from all redirect destination fields and migrated old selections to No redirection.

= 2.0.24 =
* Standardizes admin pagination on the numbered HMDIA design and changes All Users to 50 records per page.
* Refreshes the All Users metrics to match Analytics cards, fixes the search-field alignment, and adds All/New/Active/Online/Pending filters.
* Hides email templates whose activation is controlled elsewhere while they are inactive; their saved subjects and bodies remain rendered and preserved.
* Renames Addons to License & Addons and moves the existing license presentation into that tab.
* Changes only admin presentation and list filtering; authentication, registration, session, email-delivery, and license-runtime behavior remain unchanged.

= 2.0.23 =
* Moves Built-in honeypot to the right of the Provider field with a 50px desktop gap, while keeping the controls stacked on smaller screens.
* Changes only the admin settings layout; registration and spam-protection behavior remain unchanged.

= 2.0.22 =
* Renames the Users views to All Users and Temporary Login Access while retaining their existing internal view identifiers and integrations.
* Removes the Authentication Activity view and retention card from Core so activity queries and policy controls are owned by HMDIA Traffic & IP Security.
* Preserves legacy activity settings across unrelated saves, resets, imports and Free-tier gating, keeps Security's activity table and schema marker during Core uninstall, and stops treating the legacy cleanup hook as Core-owned.
* Keeps authentication processing, compatibility logging calls, privacy integration and diagnostics behavior unchanged.

= 2.0.11 =
* Prevents the Account Log out action from being clipped on mobile and applies the requested soft-red normal and hover backgrounds.

= 2.0.10 =
* Adds shared Pro entitlement and conditional Email Designer extension points for official add-ons.
* Leaves customer-facing authentication runtime unchanged.

= 2.0.9 =
* Fixes a PHP syntax error in the new Access Control settings panel that caused WordPress to show a critical-error screen in version 2.0.8.
* Adds full-file PHP parsing to the release verification workflow.

= 2.0.8 =
* Adds General → Access Control and moves the Admin-bar/wp-admin role policy into that section.
* Automatically protects every assigned or shortcode-based HMDIA Account page before theme content renders.
* Adds searchable additional-page selection, logged-in/role access rules, redirect/message handling, and safe return after sign-in.
* Keeps Login, Registration, Password Reset, and the chosen WordPress-login destination public to prevent configuration loops.

= 2.0.7 =
* Blocks ordinary wp-admin screens for roles selected in the Admin-bar role policy and redirects them to the published Account page or Home.
* Preserves secure background endpoints required by front-end forms and integrations.
* Protects Administrator/super-admin access and mandatory Pro 2FA enrollment recovery.

= 2.0.6 =
* Prevents themes/builders from adding a misplaced required asterisk beside the custom Terms checkbox while preserving client/server validation.
* Shows Phone number for SMS sign-in and Email address for email-code/Magic-Link sign-in.
* Prevents inactive method-specific identity fields from being submitted.

= 2.0.5 =
* Isolates the Registration Terms checkbox and HMDIA authentication controls from theme/page-builder styles.
* Makes 2FA method/passkey buttons follow the configured Login button and hover colors with readable text.
* Adds default-on delivery toggles for account-deletion and account-security email templates.
* Disabling the new-email confirmation template safely disables new email-address changes instead of bypassing verification.

= 2.0.4 =
* Restores Email OTP/passwordless verification when a host blocks or rewrites public admin-post requests.
* Recovers completed verification safely before using one alternate transport, preventing a valid one-time code from being consumed twice.
* Keeps inactive two-factor controls hidden and removes a duplicate login-completed event.

= 2.0.3 =
* Fixes login forms that post to wp-login.php while the default-login redirect is enabled.
* Preserves Pro's native 2FA continuation screen and stops globally rewriting real login endpoints.
* Applies the configured After sign-in destination to administrators, with safe Dashboard/Home fallbacks.

= 2.0.2 =
* Adds a nonce-protected Check page status button beside Create all missing pages.
* Makes the default WordPress-login redirect depend only on a separately selected Home or published-page destination; HMDIA page assignments are optional, and native registration/password-reset actions remain available.

= 2.0.1 =
* Keeps the License & Addons tab permanently visible and distinguishes Free, Pro installed/activation required, and Pro active states.
* Improves the permanent License navigation state used by the Pro license onboarding experience.

= 2.0.0 =

* Introduced the Free/Core + Pro add-on architecture.
* Added security hardening for sensitive security changes, authentication throttling, delivery abuse and account-enumeration resistance.
* Added encrypted secret storage, privacy integration, built-in honeypot and module/extension APIs.
* Moved premium runtime implementations and commercial update/licensing code into the separate Pro add-on.

== Compatibility ==

Existing page content that still contains [sav_login], [sav_register], [sav_reset_password] or [sav_account] is translated to the corresponding current HMDIA shortcode before page rendering. New integrations should use [hmdia_registration_login], [hmdia_registration_register], [hmdia_registration_reset_password] and [hmdia_registration_account].

The compatibility module retains historical API aliases, admin routes, selectors and pending-request formats for installed integrations. New Core registrations use HMDIA names. Existing inbox tables remain in place to preserve submissions; new installations use the HMDIA table name. HMDIA Pro 2.0.21 also recognizes the current account shortcode names during security setup.
