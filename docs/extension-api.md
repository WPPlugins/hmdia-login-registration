# HMDIA Login & Registration Extension API — 2.0

HMDIA 2.0 makes Core the platform and lets Pro/future add-ons register capabilities without copying Core. New add-ons should use the collision-resistant public namespace rather than depending directly on legacy `SAV_*` internals.

## Module registration

```php
use HMDIA\LoginRegistration\Extensions;

add_action( 'plugins_loaded', function () {
    if ( ! class_exists( Extensions::class ) ) {
        return;
    }

    Extensions::register_module(
        'example-addon',
        new My_HMDIA_Addon(),
        array( 'example-feature' )
    );
}, 15 );
```

Available public methods:

- `Extensions::register_module( $id, $module = null, $features = array() )`
- `Extensions::unregister_module( $id )`
- `Extensions::module( $id )`
- `Extensions::module_active( $id )`
- `Extensions::feature_available( $id )`
- `Extensions::feature_catalog()`
- `Extensions::core_version()`

## Primary extension hooks

HMDIA Core exposes provider/lifecycle hooks including:

- `hmdia_feature_catalog`
- `hmdia_feature_available`
- `hmdia_module_registered`
- `hmdia_module_unregistered`
- `hmdia_authentication_methods`
- `hmdia_registration_field_types`
- `hmdia_email_types`
- `hmdia_account_sections`
- `hmdia_account_structure`
- `hmdia_before_login_complete`
- `hmdia_login_completed`
- `hmdia_before_registration_complete`
- `hmdia_registration_completed`
- `hmdia_auth_redirect`
- `hmdia_role_redirect_destination`
- `hmdia_registration_role_redirect_destination`
- `hmdia_external_redirect_hosts`
- `hmdia_email_subject`
- `hmdia_email_body`
- `hmdia_email_html`
- `hmdia_email_headers`
- `hmdia_email_sent`
- `hmdia_security_attempt`
- `hmdia_import_settings_payload`

## Compatibility rule

Core 2.0.68 removes deprecated Core PHP class, constant and helper aliases. Use `HMDIA\LoginRegistration\Extensions`, current `HMDIA_Registration_*` classes and documented hooks. Historical option/meta records, saved shortcodes and existing request links retain their migration support. Install Pro 2.0.23+, Traffic & IP Security 1.0.36+, Post Submission 0.3.15+ and Support 1.0.7+ before updating Core when those integrations are in use.

## Shared email designer registry

Mailer placeholders are plain text by default and are escaped when inserted into HTML. Names ending in `_url` or `_link` are escaped as URLs. The `registration_fields` and `all_fields` placeholders support WordPress's allowed post HTML; scripts and unsafe attributes are removed. Build other formatting in the template around text placeholders. Placeholder values are substituted once, so user text containing another placeholder stays literal. The `hmdia_email_body` filter is restricted to allowed post HTML before wrapping; the final `hmdia_email_html` filter remains a trusted extension interface for a complete email document.

Core exposes `HMDIA_REGISTRATION_EMAIL_SOURCE_REGISTRY_VERSION` with value `1` (introduced in 2.0.28). An active add-on can register its email templates through `hmdia_email_types`; when the add-on is inactive, its source is absent automatically. Core owns the source tabs, template navigation, controls, editor, adjacent live preview, typography, colors and responsive behavior. The add-on continues to own its settings, sanitization, event triggers, recipients and delivery.

The filter value is keyed by a globally unique, already-canonical template ID. Each definition uses this shape:

```php
$types['example_ticket_received'] = array(
    'source' => array(
        'id'       => 'example_support',
        'label'    => 'Example Support',
        'icon'     => 'dashicons-sos',
        'priority' => 30,
        'badge'    => 'ADD-ON',
    ),
    'recipient' => 'user', // user or admin.
    'label'     => 'Ticket received',
    'help'      => 'Sent after a ticket is created.',
    'active'    => true,
    'subject'   => 'We received {ticket_key}',
    'body'      => '<p>Hello {user_name}.</p>',
    'variables' => array( '{user_name}', '{ticket_key}' ),
    'input_names' => array(
        'active'  => 'example_email[templates][example_ticket_received][active]',
        'subject' => 'example_email[templates][example_ticket_received][subject]',
        'body'    => 'example_email[templates][example_ticket_received][body]',
    ),
    'fields' => array(), // Optional text, email or URL fields.
);
```

Input names must use a namespaced root plus balanced bracket keys. Core rejects routing/security roots such as `sav`, `action`, `_wpnonce`, `nonce`, `sav_active_tab`, `sav_reset_section`, and `email_type`. If the same optional field name is shown beside several templates, Core keeps every rendered copy synchronized before saving. Add-ons should register only while active and should suppress any legacy raw navigation/panel renderer when the registry constant is available.

Registry v1 supplies the shared UI only. For unsaved live previews, register the template ID through `hmdia_email_preview_types`, return its posted subject/body through `hmdia_email_preview_template`, and add sample variables through `hmdia_email_preview_variables`. Save add-on fields on `hmdia_settings_saved`, restore defaults on `hmdia_settings_section_reset`, and keep delivery in the add-on.

The older `hmdia_email_user_nav_items`, `hmdia_email_admin_nav_items` and `hmdia_email_template_panels` actions remain available for mixed-version compatibility.

## Dependency direction

Add-ons may depend on Core. Core must never directly require a commercial add-on implementation. Premium/third-party providers register into Core and Core asks the registry whether a feature is available.


## Optional sign-in policy bridge (Core 2.0.58)

`HMDIA_Registration_Login_Security::API_VERSION` is 1. Core provides transport, authentication events and existing Turnstile validation. Traffic & IP Security owns all decisions, counters, settings and alerts. No listener means normal Core behavior.

- `hmdia_before_login_attempt( $context )`: notification before the policy decision. Never receives passwords, OTP codes or tokens.
- `hmdia_login_security_check( $decision, $context )`: filter. Return an array containing `action` (`allow`, `challenge`, `throttle`, `block`), `reason` and `retry_after` in seconds. Never replace a previous provider's denial with allow.
- `hmdia_login_failed( $context, $error )`: credential failure notification; `direct` identifies a Core path without a WordPress failure event. One attempt is reported once.
- `hmdia_login_success( $user, $context )`: emitted from the completed WordPress `wp_login` event. Password verification and a pending second factor do not emit success.
- `hmdia_login_security_denied( $context, $decision )`: final enforced denial, after application-password handling has had the chance to complete.
- `hmdia_login_security_form_challenge( $required, $context )`: read-only check for native form rendering.
- `hmdia_login_security_verify_turnstile( $result, $context )`: Core's existing validator supplies true only for a valid, correct-host, correct-action token. This is an internal server filter.

Context fields: `identity`, `method`, `scope`, `interactive`, server-generated `attempt_id`, and `turnstile_verified`. Context must be constructed on the server. Never merge POST/GET data into it or accept a browser claim of verification. Native and AJAX adapters share this contract. Existing request-volume limits and all verification/enrollment flows remain in place.

A conditional Turnstile challenge returns a JSON `challenge` object with only its public site key and form action. Core inserts the widget into the affected form, including a form served from a page cache. A request-local validation cache avoids redeeming the same token twice between the policy bridge and normal CAPTCHA validation. No token is stored in risk state or logs.

Application passwords retain their native WordPress verification. Once WordPress has validated the application secret, account/browser challenges do not apply, while IP restrictions remain enforced. Non-browser ordinary-password attempts cannot bypass an account challenge.


## Sign-in CAPTCHA integration (Core 2.0.62)

`HMDIA_Registration_Login_Security::API_VERSION` is 2. `captcha_configuration()` returns the selected provider (`recaptcha_v3`, `turnstile`, or `none`), public site key, and a `ready` flag indicating that both keys are present. It never exposes the secret or tests connectivity.

Provider-aware policy add-ons return the selected provider through `hmdia_login_security_captcha_provider`. Without this filter, conditional challenges retain the legacy Turnstile contract. The existing `hmdia_login_security_verify_turnstile` filter remains supported; Google conditional checks use `hmdia_login_security_verify_captcha` and Registration's existing action, hostname and score validation.

After successful verification, the server-created attempt context includes `captcha_verified` and `captcha_provider`. The legacy `turnstile_verified` flag is set only for Turnstile. Never populate these flags from request fields. CAPTCHA verification alone is not a completed sign-in and does not reset attack counters.

Challenge responses include `type`, `site_key`, and the form-specific `action`. Core prepares the corresponding provider on the form before the next submission. Native WordPress and WooCommerce forms reuse their normal widget where present. Single-use token results are shared only within the request and remain bound to provider and form scope.

## Account analytics integration (Core 2.0.77)

`Extensions::user_reporting_context( $user_id )` is a read-only, administrator-only adapter for current-site user reporting. It returns last activity/sign-in timestamps, presence and tracking flags, approval status, and nullable two-factor/passkey enrollment booleans. It never exposes session tokens, credentials, or recovery material. A missing authentication provider returns `null` for enrollment metrics, rather than an invented zero.

`hmdia_registration_user_analytics_url` filters an empty URL on the Core Users screen. An active analytics add-on can supply its authorized admin report URL. Core escapes that URL at output and does not include the add-on's report implementation.

## Account provider contract (Core 2.0.78)

`HMDIA_Registration_Account::EXTENSION_API_VERSION` is `1`. Core owns built-in account sections, the shared designer, authorization, and the settings save controller. Providers own additional navigation, actions, configuration editors, sanitization, and rendering.

- `hmdia_account_structure( $structure, $settings, $mandatory_enrollment )` retains the existing `items`, `sections`, and `custom_sections` contract. Providers must return the existing contributions as well as their own. Core re-applies mandatory enrollment restrictions after all providers run.
- A `custom_sections` definition may include a callable `render_callback` receiving that definition. The callback owns context-appropriate escaping and must enforce its provider's availability and access restrictions. Older add-ons' shortcode definitions remain supported through an ungated compatibility renderer; Core does not build paid custom sections from stored configuration.
- `hmdia_account_navigation_builder_rows( $rows )` supplies additional ordered editor rows. `hmdia_registration_account_builder_row( $row, $icon_picker )` renders provider-owned row kinds. `hmdia_registration_account_builder_additions( $icon_picker )` renders additional controls and templates. Providers inherit Core's shell and Save bar.
- `hmdia_registration_account_settings( $out, $input, $current, $importing )` runs after administrator capability and nonce checks. Return the complete settings array, validate each contributed field by schema, and preserve data if the provider/editor is unavailable. Presence markers distinguish an explicitly empty editor from an omitted editor. The provider must support imports as well as ordinary saves.
- `hmdia_account_navigation_order_tokens( $tokens, $settings, $current )` registers the provider's valid tokens. Existing legacy extension tokens and stored data remain recoverable while their provider is unavailable.

Registration Pro 2.0.26 owns its Account Builder implementation. It detects this API and retains the previous editor hook on older Core versions, preventing duplicate runtime implementations. Install Pro 2.0.26 before Core 2.0.78 to keep existing custom Account items available throughout the update.


## Request and rendering boundaries (Core 2.0.82)

The third argument of `hmdia_email_preview_template` is no longer the complete HTTP POST array. It contains `email_type` and only the selected template's declared `input_names` and optional `fields` from the shared email registry. Core sanitizes subject/text fields, allowed email HTML, email addresses and URLs by their declared type. It excludes unrelated settings, nonce fields and credentials. Missing fields stay absent so the provider can use its saved fallback. To retain the established provider convention, the sanitized payload is WordPress-slashed; call `wp_unslash()` once before consuming it. Providers must still sanitize and validate their own stored settings and output.

Legacy providers that register only a preview type and no field schema receive the template identifier, not arbitrary unsaved HTTP fields. Their callback should fall back to saved values until it registers the shared field schema above. This does not affect delivery settings already stored by that provider.

Account provider `profile_ui()` and custom-section/shortcode renderers are trusted installed PHP integrations, not interfaces for accepting request HTML. They own late escaping of generated markup and must enqueue browser scripts and styles through WordPress. Core filters its own forms using an explicit allowlist that preserves controls, hidden nonces, accessibility attributes and inline SVG icons. It does not filter an installed third-party shortcode's complete output using the post-content allowlist because that can remove the third party's controls or scripts.

Public token-link endpoints use their purpose-bound, expiring credentials; a page nonce is not a replacement for verification of those credentials. Native `register_post`, `registration_errors`, `wp_login`, `check_ajax_referer` and `check_admin_referer` hooks retain their WordPress names. The standard hooks must not be renamed merely to silence a prefix checker.
