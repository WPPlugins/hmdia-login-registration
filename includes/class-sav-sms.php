<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Stable phone utilities and extension-supplied SMS transport. */
class HMDIA_Registration_SMS {
    public static function normalize_phone( $phone ) {
        $phone = trim( (string) $phone );
        $digits = preg_replace( '/\D+/', '', $phone );
        if ( ! $digits || strlen( $digits ) < 8 || strlen( $digits ) > 15 ) {
            return '';
        }
        return '+' . $digits;
    }

    public static function mask_phone( $phone ) {
        $phone = self::normalize_phone( $phone );
        if ( ! $phone ) {
            return '';
        }
        return substr( $phone, 0, min( 3, strlen( $phone ) - 4 ) ) . str_repeat( '•', max( 2, strlen( $phone ) - 7 ) ) . substr( $phone, -4 );
    }

    public static function user_id_by_phone( $phone, $exclude_user_id = 0 ) {
        global $wpdb;

        $phone = self::normalize_phone( $phone );
        if ( ! $phone || ! isset( $wpdb ) || ! is_object( $wpdb ) ) {
            return 0;
        }

        $exclude_user_id = absint( $exclude_user_id );
        if ( $exclude_user_id ) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Prepared exact-phone lookup must see current account ownership; stale cache results could identify the wrong account.
            $user_id = $wpdb->get_var(
                $wpdb->prepare(
                    "SELECT user_id FROM {$wpdb->usermeta} WHERE meta_key = %s AND meta_value = %s AND user_id <> %d LIMIT 1",
                    'hmdia_registration_phone',
                    $phone,
                    $exclude_user_id
                )
            ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
        } else {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Prepared exact-phone lookup must see current account ownership; stale cache results could identify the wrong account.
            $user_id = $wpdb->get_var(
                $wpdb->prepare(
                    "SELECT user_id FROM {$wpdb->usermeta} WHERE meta_key = %s AND meta_value = %s LIMIT 1",
                    'hmdia_registration_phone',
                    $phone
                )
            ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
        }

        return absint( $user_id );
    }

    public static function format_code_message( $template, $code, $expires_minutes, $site_name = '' ) {
        $provider = apply_filters( 'hmdia_sms_provider', '' );
        if ( is_string( $provider ) && class_exists( $provider ) && $provider !== __CLASS__ && is_callable( array( $provider, 'format_code_message' ) ) ) {
            return call_user_func_array( array( $provider, 'format_code_message' ), func_get_args() );
        }
        return '';
    }

    public static function valid_account_sid( $sid ) {
        $provider = apply_filters( 'hmdia_sms_provider', '' );
        if ( is_string( $provider ) && class_exists( $provider ) && $provider !== __CLASS__ && is_callable( array( $provider, 'valid_account_sid' ) ) ) {
            return call_user_func_array( array( $provider, 'valid_account_sid' ), func_get_args() );
        }
        return false;
    }

    public static function normalize_sender( $sender ) {
        $provider = apply_filters( 'hmdia_sms_provider', '' );
        if ( is_string( $provider ) && class_exists( $provider ) && $provider !== __CLASS__ && is_callable( array( $provider, 'normalize_sender' ) ) ) {
            return call_user_func_array( array( $provider, 'normalize_sender' ), func_get_args() );
        }
        return '';
    }

    public static function encrypt_auth_token( $token ) {
        $provider = apply_filters( 'hmdia_sms_provider', '' );
        if ( is_string( $provider ) && class_exists( $provider ) && $provider !== __CLASS__ && is_callable( array( $provider, 'encrypt_auth_token' ) ) ) {
            return call_user_func_array( array( $provider, 'encrypt_auth_token' ), func_get_args() );
        }
        return '';
    }

    public static function decrypt_auth_token( $stored ) {
        $provider = apply_filters( 'hmdia_sms_provider', '' );
        if ( is_string( $provider ) && class_exists( $provider ) && $provider !== __CLASS__ && is_callable( array( $provider, 'decrypt_auth_token' ) ) ) {
            return call_user_func_array( array( $provider, 'decrypt_auth_token' ), func_get_args() );
        }
        return '';
    }

    public static function configured(  ) {
        $provider = apply_filters( 'hmdia_sms_provider', '' );
        if ( is_string( $provider ) && class_exists( $provider ) && $provider !== __CLASS__ && is_callable( array( $provider, 'configured' ) ) ) {
            return call_user_func_array( array( $provider, 'configured' ), func_get_args() );
        }
        return false;
    }

    public static function test_connection( $sid, $token, $from ) {
        $provider = apply_filters( 'hmdia_sms_provider', '' );
        if ( is_string( $provider ) && class_exists( $provider ) && $provider !== __CLASS__ && is_callable( array( $provider, 'test_connection' ) ) ) {
            return call_user_func_array( array( $provider, 'test_connection' ), func_get_args() );
        }
        return new WP_Error( 'sms_provider_missing', __( 'The SMS provider is unavailable. Install and activate the SMS add-on.', 'hmdia-login-registration' ) );
    }

    public static function send_code( $phone, $code, $expires_minutes = 10 ) {
        $provider = apply_filters( 'hmdia_sms_provider', '' );
        if ( is_string( $provider ) && class_exists( $provider ) && $provider !== __CLASS__ && is_callable( array( $provider, 'send_code' ) ) ) {
            return call_user_func_array( array( $provider, 'send_code' ), func_get_args() );
        }
        return new WP_Error( 'sms_provider_missing', __( 'The SMS provider is unavailable. Install and activate the SMS add-on.', 'hmdia-login-registration' ) );
    }
}
