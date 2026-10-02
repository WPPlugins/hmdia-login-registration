<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Redacted diagnostics and non-destructive emergency access recovery.
 */
final class HMDIA_Registration_Diagnostics {
    public function __construct() {
        add_action( 'admin_post_hmdia_registration_export_diagnostics', array( $this, 'export' ) );
        add_action( 'admin_post_hmdia_registration_emergency_reset', array( $this, 'handle_emergency_reset' ) );
        add_action( 'init', array( $this, 'register_cli' ), 99 );
    }

    /**
     * Summarize the saved Spam Protection provider without making a remote
     * request while the Diagnostics screen is loading.
     */
    public static function spam_protection_check() {
        $provider = class_exists( 'HMDIA_Registration_Settings' ) ? sanitize_key( (string) HMDIA_Registration_Settings::get_saved( 'captcha_provider' ) ) : 'none';
        $provider = in_array( $provider, array( 'recaptcha_v3', 'turnstile' ), true ) ? $provider : 'none';
        $honeypot = class_exists( 'HMDIA_Registration_Settings' ) && (bool) HMDIA_Registration_Settings::get_saved( 'honeypot_enabled' );
        $help     = __( 'Checks the selected provider and its required saved keys. This status does not contact Google or Cloudflare; use Test connection in General → Spam Protection for a live check.', 'hmdia-login-registration' );

        if ( 'none' === $provider ) {
            return array(
                'key'     => 'spam_protection',
                'label'   => __( 'Spam Protection connection', 'hmdia-login-registration' ),
                'status'  => $honeypot ? 'good' : 'warning',
                'message' => $honeypot
                    ? __( 'The built-in honeypot is enabled. No external CAPTCHA provider is selected.', 'hmdia-login-registration' )
                    : __( 'No provider is selected and the built-in honeypot is disabled.', 'hmdia-login-registration' ),
                'help'    => $help,
            );
        }

        $is_recaptcha = 'recaptcha_v3' === $provider;
        $name         = $is_recaptcha ? 'Google reCAPTCHA v3' : 'Cloudflare Turnstile';
        $site_key     = class_exists( 'HMDIA_Registration_Settings' ) ? trim( (string) HMDIA_Registration_Settings::get_saved( $is_recaptcha ? 'recaptcha_site_key' : 'turnstile_site_key' ) ) : '';
        $secret_key   = class_exists( 'HMDIA_Registration_Settings' ) ? trim( (string) HMDIA_Registration_Settings::get_saved( $is_recaptcha ? 'recaptcha_secret_key' : 'turnstile_secret_key' ) ) : '';
        $configured   = '' !== $site_key && '' !== $secret_key;

        return array(
            'key'     => 'spam_protection',
            'label'   => __( 'Spam Protection connection', 'hmdia-login-registration' ),
            'status'  => $configured ? 'good' : 'bad',
            'message' => $configured
                ? sprintf( /* translators: 1: name. */ __( '%s credentials are complete. Use Test connection for a live check.', 'hmdia-login-registration' ), $name )
                : sprintf( /* translators: 1: name. */ __( '%s is selected, but its site key or secret key is missing.', 'hmdia-login-registration' ), $name ),
            'help'    => $help,
        );
    }

    public static function checks() {
        $checks = array();
        $checks[] = array(
            'key'     => 'recovery_mode',
            'label'   => __( 'Emergency recovery mode', 'hmdia-login-registration' ),
            'status'  => function_exists( 'hmdia_registration_emergency_recovery_mode' ) && hmdia_registration_emergency_recovery_mode() ? 'warning' : 'good',
            'message' => function_exists( 'hmdia_registration_emergency_recovery_mode' ) && hmdia_registration_emergency_recovery_mode()
                ? __( 'Active. HMDIA redirects, registration restrictions, two-factor enforcement, and API restrictions are bypassed.', 'hmdia-login-registration' )
                : __( 'Inactive. Normal authentication policies are enforced.', 'hmdia-login-registration' ),
            'help'    => __( 'Shows whether the temporary wp-config.php recovery switch is active. When active, HMDIA access restrictions are bypassed until the switch is removed.', 'hmdia-login-registration' ),
        );
        $checks[] = array(
            'key'     => 'https',
            'label'   => __( 'HTTPS', 'hmdia-login-registration' ),
            'status'  => is_ssl() || 'https' === strtolower( (string) wp_parse_url( home_url( '/' ), PHP_URL_SCHEME ) ) ? 'good' : 'warning',
            'message' => is_ssl() || 'https' === strtolower( (string) wp_parse_url( home_url( '/' ), PHP_URL_SCHEME ) )
                ? __( 'The site URL uses HTTPS.', 'hmdia-login-registration' )
                : __( 'HTTPS is recommended for credentials, passkeys, and Application Passwords.', 'hmdia-login-registration' ),
            'help'    => __( 'Checks whether the website uses an encrypted HTTPS connection. HTTPS protects sign-in data and is required for passkeys on production websites.', 'hmdia-login-registration' ),
        );
        $checks[] = array(
            'key'     => 'php',
            'label'   => __( 'PHP runtime', 'hmdia-login-registration' ),
            'status'  => version_compare( PHP_VERSION, '7.4', '>=' ) ? 'good' : 'bad',
            'message' => sprintf( /* translators: 1: PHP VERSION. */ __( 'PHP %s is running. HMDIA requires PHP 7.4 or newer.', 'hmdia-login-registration' ), PHP_VERSION ),
            'help'    => __( 'Checks whether the server is running a PHP version supported by HMDIA Login & Registration.', 'hmdia-login-registration' ),
        );
        $redirects_on = class_exists( 'HMDIA_Registration_Settings' ) && HMDIA_Registration_Settings::get_saved( 'redirect_wordpress_auth_to_hmdia' );
        $destination  = class_exists( 'HMDIA_Registration_Settings' ) ? HMDIA_Registration_Settings::wordpress_login_redirect_destination_status() : array();
        $destination_ready = ! empty( $destination['ready'] );
        $login_form_detected = ! empty( $destination['has_login_shortcode'] );
        $checks[] = array(
            'key'     => 'auth_pages',
            'label'   => __( 'WordPress login destination', 'hmdia-login-registration' ),
            'status'  => ! $redirects_on ? 'good' : ( ! $destination_ready ? 'bad' : ( $login_form_detected ? 'good' : 'warning' ) ),
            'message' => ! $redirects_on
                ? __( 'Default WordPress login redirection is disabled.', 'hmdia-login-registration' )
                : ( ! $destination_ready ? __( 'Choose Home or a published WordPress page for the default login redirect.', 'hmdia-login-registration' ) : ( $login_form_detected ? __( 'The selected destination is available and contains the HMDIA login shortcode.', 'hmdia-login-registration' ) : __( 'The selected destination is available, but no HMDIA login shortcode was detected. Confirm that it provides a sign-in form or link.', 'hmdia-login-registration' ) ) ),
            'help'    => __( 'Checks only the independently selected destination for ordinary wp-login.php requests. Login, Registration, Password Reset, and Account page assignments are optional.', 'hmdia-login-registration' ),
        );
        $checks[] = self::spam_protection_check();
        $sms_needed = class_exists( 'HMDIA_Registration_Settings' ) && ( 'sms_otp' === HMDIA_Registration_Settings::get_saved( 'registration_verification_method' ) || HMDIA_Registration_Settings::get_saved( 'two_factor_sms_enabled' ) );
        $sms_ready  = class_exists( 'HMDIA_Registration_SMS' ) && HMDIA_Registration_SMS::configured();
        $checks[] = array(
            'key'     => 'sms',
            'label'   => __( 'SMS connection', 'hmdia-login-registration' ),
            'status'  => ! $sms_needed || $sms_ready ? 'good' : 'bad',
            'message' => $sms_ready ? __( 'Twilio credentials are complete.', 'hmdia-login-registration' ) : ( $sms_needed ? __( 'An enabled SMS authentication method does not have a complete Twilio configuration.', 'hmdia-login-registration' ) : __( 'SMS is not configured and no active authentication policy requires it.', 'hmdia-login-registration' ) ),
            'help'    => __( 'Checks whether the Twilio Account SID, Auth Token, and sender are available when an SMS authentication method needs them. It does not send a test message.', 'hmdia-login-registration' ),
        );
        $activity_retention = class_exists( 'HMDIA_Registration_Settings' ) ? absint( HMDIA_Registration_Settings::get_saved( 'activity_retention_days' ) ) : 0;
        $activity_ready     = class_exists( HMDIA_Registration_Features::pro_class( 'activity' ) ) && HMDIA_Registration_Features::pro_class( 'activity' )::table_exists();
        $checks[] = array(
            'key'     => 'activity',
            'label'   => __( 'Activity storage', 'hmdia-login-registration' ),
            'status'  => 'good',
            'message' => $activity_retention < 1
                ? __( 'Authentication Activity recording is disabled, so no activity table is required.', 'hmdia-login-registration' )
                : ( $activity_ready ? __( 'The bounded authentication activity table is available.', 'hmdia-login-registration' ) : __( 'Activity storage is ready and will be created automatically when the first event is recorded.', 'hmdia-login-registration' ) ),
            'help'    => __( 'Authentication Activity storage is created lazily only when recording is enabled and an event is actually written. This avoids database work on normal requests when the feature is unused.', 'hmdia-login-registration' ),
        );
        $checks[] = array(
            'key'     => 'cron',
            'label'   => __( 'Scheduled cleanup', 'hmdia-login-registration' ),
            'status'  => defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON ? 'warning' : 'good',
            'message' => defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON
                ? __( 'WP-Cron is disabled. Make sure a server cron runs wp-cron.php so scheduled activity and temporary-access cleanup can run.', 'hmdia-login-registration' )
                : __( 'WP-Cron is available for scheduled activity and temporary-access cleanup.', 'hmdia-login-registration' ),
            'help'    => __( 'Checks whether WordPress can run the daily task that removes authentication activity after the selected retention period.', 'hmdia-login-registration' ),
        );
        return $checks;
    }

    public static function product_status() {
        $modules = array();
        if ( class_exists( 'HMDIA_Registration_Features' ) ) {
            foreach ( HMDIA_Registration_Features::catalog() as $id => $feature ) {
                $modules[ sanitize_key( (string) $id ) ] = array(
                    'label'     => isset( $feature['label'] ) ? sanitize_text_field( (string) $feature['label'] ) : (string) $id,
                    'available' => HMDIA_Registration_Features::available( $id ),
                );
            }
        }
        return array(
            'core_version' => defined( 'HMDIA_REGISTRATION_VERSION' ) ? HMDIA_REGISTRATION_VERSION : '',
            'pro_installed'=> class_exists( 'HMDIA_Registration_Features' ) ? HMDIA_Registration_Features::pro_installed() : false,
            'pro_enabled'  => class_exists( 'HMDIA_Registration_Features' ) ? HMDIA_Registration_Features::pro_enabled() : false,
            'pro_version'  => '' !== HMDIA_Registration_Features::pro_constant( 'VERSION' ) ? HMDIA_Registration_Features::pro_constant( 'VERSION' ) : '',
            'modules'      => $modules,
        );
    }

    public static function redacted_report() {
        $settings = class_exists( 'HMDIA_Registration_Settings' ) ? HMDIA_Registration_Settings::get_saved() : array();
        return array(
            'generated_at_utc' => gmdate( 'c' ),
            'plugin_version'    => defined( 'HMDIA_REGISTRATION_VERSION' ) ? HMDIA_REGISTRATION_VERSION : '',
            'wordpress_version' => get_bloginfo( 'version' ),
            'php_version'       => PHP_VERSION,
            'product'           => self::product_status(),
            'multisite'         => is_multisite(),
            'site_scheme'       => (string) wp_parse_url( home_url( '/' ), PHP_URL_SCHEME ),
            'checks'            => self::checks(),
            'configuration'     => array(
                'primary_authentication'       => isset( $settings['primary_authentication'] ) ? sanitize_key( $settings['primary_authentication'] ) : '',
                'registration_method'          => isset( $settings['registration_method'] ) ? sanitize_key( $settings['registration_method'] ) : 'password',
                'registration_verification'    => isset( $settings['registration_verification_method'] ) ? sanitize_key( $settings['registration_verification_method'] ) : '',
                'two_factor_enabled'           => ! empty( $settings['two_factor_enabled'] ),
                'wordpress_redirect_enabled'   => ! empty( $settings['redirect_wordpress_auth_to_hmdia'] ),
                'wordpress_redirect_effective' => class_exists( 'HMDIA_Registration_Settings' ) && HMDIA_Registration_Settings::wordpress_auth_redirects_enabled(),
                'wordpress_redirect_target'    => ! empty( $settings['wordpress_login_redirect_target'] ) && 'home' === $settings['wordpress_login_redirect_target'] ? 'home' : ( ! empty( $settings['wordpress_login_redirect_target'] ) ? 'page' : 'none' ),
                'protected_page_count'         => isset( $settings['protected_page_ids'] ) && is_array( $settings['protected_page_ids'] ) ? count( $settings['protected_page_ids'] ) : 0,
                'protected_page_access_mode'   => isset( $settings['protected_page_access_mode'] ) ? sanitize_key( $settings['protected_page_access_mode'] ) : 'logged_in',
                'wp_admin_restricted_role_count'=> isset( $settings['hide_admin_bar_roles'] ) && is_array( $settings['hide_admin_bar_roles'] ) ? count( $settings['hide_admin_bar_roles'] ) : 0,
                'registration_access_mode'     => isset( $settings['registration_access_mode'] ) ? sanitize_key( $settings['registration_access_mode'] ) : 'open',
                'activity_logging_enabled'     => ! empty( $settings['activity_retention_days'] ),
                'activity_retention_days'      => isset( $settings['activity_retention_days'] ) ? absint( $settings['activity_retention_days'] ) : 30,
                'activity_rows'                => class_exists( HMDIA_Registration_Features::pro_class( 'activity' ) ) ? HMDIA_Registration_Features::pro_class( 'activity' )::count() : 0,
            ),
        );
    }

    public function export() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'You are not allowed to export diagnostics.', 'hmdia-login-registration' ), '', array( 'response' => 403 ) );
        }
        $hmdia_nonce_result = wp_verify_nonce( HMDIA_Registration_Security::nonce_value(), 'hmdia_registration_export_diagnostics' );
        if ( false === $hmdia_nonce_result ) {
            wp_die( esc_html__( 'Security verification expired. Refresh the page and try again.', 'hmdia-login-registration' ), '', array( 'response' => 403 ) );
        }

        nocache_headers();
        header( 'Content-Type: application/json; charset=utf-8' );
        header( 'Content-Disposition: attachment; filename="hmdia-diagnostics-' . gmdate( 'Y-m-d' ) . '.json"' );
        wp_send_json( self::redacted_report(), 200, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
        exit;
    }

    public static function emergency_reset() {
        $settings = wp_parse_args( (array) get_option( 'hmdia_registration_settings', array() ), HMDIA_Registration_Settings::defaults() );
        $reset = array(
            'redirect_wordpress_auth_to_hmdia'       => 0,
            'primary_authentication'                 => 'password',
            'signin_password_enabled'                => 1,
            'signin_email_code_enabled'              => 0,
            'signin_magic_link_enabled'              => 0,
            'signin_sms_enabled'                     => 0,
            'default_signin_method'                  => 'password',
            'registration_method'                     => 'password',
            'passwordless_enabled'                   => 0,
            'passwordless_method'                    => '',
            'login_verification'                     => 0,
            'login_verification_link'                => 0,
            'registration_verification_method'       => 'none',
            'registration_verification'              => 0,
            'registration_verification_link'         => 0,
            'registration_verification_sms'          => 0,
            'reg_show_email'                         => 1,
            'reg_show_password'                      => 1,
            'reg_show_username'                      => 0,
            'reg_show_first_name'                    => 0,
            'reg_show_last_name'                     => 0,
            'reg_show_phone'                         => 0,
            'reg_required_icon_phone'                => 0,
            'reg_show_password_confirm'              => 0,
            'login_identity'                         => 'email',
            'login_show_username'                    => 0,
            'login_show_password'                    => 1,
            'passkey_passwordless_enabled'           => 0,
            'two_factor_enabled'                     => 0,
            'two_factor_totp_enabled'                => 0,
            'two_factor_passkey_enabled'             => 0,
            'two_factor_sms_enabled'                 => 0,
            'two_factor_email_enabled'               => 0,
            'two_factor_required_roles'              => array(),
            'two_factor_grace_enabled'               => 0,
            'registration_access_mode'               => 'open',
            'hide_admin_bar_roles'                   => array(),
            'protected_page_ids'                     => array(),
            'protected_page_access_mode'             => 'logged_in',
            'protected_page_roles'                   => array(),
            'protected_page_unauthorized_action'     => 'redirect',
        );
        update_option( 'hmdia_registration_settings', array_replace( $settings, $reset ) );
        update_option( 'hmdia_registration_emergency_reset_at', time(), false );
        HMDIA_Registration_Settings::clear_cache();
        if ( class_exists( HMDIA_Registration_Features::pro_class( 'activity' ) ) ) {
            HMDIA_Registration_Features::pro_class( 'activity' )::log( 'emergency_reset', 'success', array( 'user_id' => get_current_user_id(), 'user_login' => wp_get_current_user()->user_login ) );
        }
    }

    public function handle_emergency_reset() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'You are not allowed to reset authentication restrictions.', 'hmdia-login-registration' ), '', array( 'response' => 403 ) );
        }
        $hmdia_nonce_result = wp_verify_nonce( HMDIA_Registration_Security::nonce_value(), 'sav_emergency_reset' );
        if ( false === $hmdia_nonce_result ) {
            wp_die( esc_html__( 'Security verification expired. Refresh the page and try again.', 'hmdia-login-registration' ), '', array( 'response' => 403 ) );
        }

        self::emergency_reset();
        $url = add_query_arg( array( 'page' => 'hmdia-registration-settings', 'emergency_reset' => '1' ), admin_url( 'admin.php' ) );
        wp_safe_redirect( $url . '#tools' );
        exit;
    }

    public function register_cli() {
        if ( defined( 'WP_CLI' ) && WP_CLI && class_exists( 'WP_CLI' ) ) {
            WP_CLI::add_command( 'hmdia-login', 'HMDIA_Registration_Diagnostics_CLI' );
        }
    }
}

if ( ! class_exists( 'HMDIA_Registration_Diagnostics_CLI' ) ) {
    class HMDIA_Registration_Diagnostics_CLI {
        /** Display the redacted HMDIA authentication diagnostic report. */
        public function diagnostics() {
            WP_CLI::line( wp_json_encode( HMDIA_Registration_Diagnostics::redacted_report(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) );
        }

        /** Display Core/Pro/module availability without exposing license secrets. */
        public function status() {
            WP_CLI::line( wp_json_encode( HMDIA_Registration_Diagnostics::product_status(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) );
        }

        /** Disable authentication restrictions without deleting users or design settings. */
        public function emergency_reset( $args, $assoc_args ) {
            if ( empty( $assoc_args['yes'] ) ) {
                WP_CLI::error( 'Re-run with --yes to disable HMDIA authentication restrictions.' );
            }
            HMDIA_Registration_Diagnostics::emergency_reset();
            WP_CLI::success( 'HMDIA authentication restrictions were disabled. User accounts and design settings were preserved.' );
        }
    }
}
