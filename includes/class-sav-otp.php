<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class HMDIA_Registration_OTP {
    public static function create_flow( $user_id, $purpose, $remember = false, $extra = array(), $ttl_seconds = 0 ) {
        $token = wp_generate_password( 48, false, false );
        $key   = self::flow_key( $token );
        $ttl   = $ttl_seconds > 0 ? min( DAY_IN_SECONDS, max( MINUTE_IN_SECONDS, absint( $ttl_seconds ) ) ) : self::verification_flow_ttl();
        $data  = array(
            'user_id'  => absint( $user_id ),
            'purpose'  => sanitize_key( $purpose ),
            'remember' => (bool) $remember,
            'created'  => time(),
        );
        if ( is_array( $extra ) && ! empty( $extra['return_url'] ) ) {
            $data['return_url'] = esc_url_raw( $extra['return_url'] );
        }
        if ( is_array( $extra ) && ! empty( $extra['login_page_url'] ) ) {
            // Magic Link sign-in can continue into HMDIA 2FA. Preserve the page
            // that rendered the login form so the 2FA challenge returns to that
            // page instead of falling back to the site homepage.
            $data['login_page_url'] = esc_url_raw( $extra['login_page_url'] );
        }
        if ( is_array( $extra ) && ! empty( $extra['pending_registration'] ) && is_array( $extra['pending_registration'] ) ) {
            // Internal-only data. Passwords are stored as WordPress password hashes,
            // never as plaintext, while the email address is awaiting verification.
            $data['pending_registration'] = $extra['pending_registration'];
        }
        if ( is_array( $extra ) && ! empty( $extra['sav_context'] ) ) {
            $data['sav_context'] = sanitize_key( $extra['sav_context'] );
        }
        foreach ( array( 'public_channel', 'public_destination', 'popup_origin' ) as $extra_key ) {
            if ( isset( $extra[ $extra_key ] ) && is_scalar( $extra[ $extra_key ] ) ) { $data[ $extra_key ] = (string) $extra[ $extra_key ]; }
        }
        HMDIA_Registration_Compatibility::set_transient( $key, $data, $ttl );
        return $token;
    }

    public static function get_flow( $token ) {
        if ( ! is_string( $token ) || strlen( $token ) < 20 || strlen( $token ) > 128 ) {
            return false;
        }
        return HMDIA_Registration_Compatibility::get_transient( self::flow_key( $token ) );
    }

    public static function consume_link_flow( $token, $purposes ) {
        if ( ! is_string( $token ) || ! preg_match( '/^[A-Za-z0-9]{20,128}$/D', $token ) ) {
            return new WP_Error( 'hmdia_registration_invalid_link', __( 'This verification link is invalid or has expired.', 'hmdia-login-registration' ) );
        }
        return HMDIA_Registration_Compatibility::consume_transient(
            self::flow_key( $token ),
            static function ( $flow ) use ( $purposes ) {
                return is_array( $flow ) && isset( $flow['purpose'] ) && in_array( $flow['purpose'], $purposes, true );
            }
        );
    }

    public static function delete_flow( $token ) {
        HMDIA_Registration_Compatibility::delete_transient( self::flow_key( $token ) );
    }

    /**
     * Keep a short-lived record of a successful verification response. This lets
     * the frontend recover when the account/login operation succeeds but an
     * intermediary truncates the AJAX response before valid JSON reaches the browser.
     */
    public static function mark_completion( $token, $response ) {
        if ( ! is_string( $token ) || strlen( $token ) < 20 || ! is_array( $response ) ) {
            return;
        }
        HMDIA_Registration_Compatibility::set_transient( self::completion_key( $token ), $response, 10 * MINUTE_IN_SECONDS );
    }

    public static function get_completion( $token ) {
        if ( ! is_string( $token ) || strlen( $token ) < 20 || strlen( $token ) > 128 ) {
            return false;
        }
        $response = HMDIA_Registration_Compatibility::get_transient( self::completion_key( $token ) );
        return is_array( $response ) ? $response : false;
    }

    public static function send_code( $token, $force = false ) {
        if ( ! is_string( $token ) || strlen( $token ) < 20 || strlen( $token ) > 128 ) {
            return new WP_Error( 'invalid_flow', __( 'This verification session has expired. Please start again.', 'hmdia-login-registration' ) );
        }
        return HMDIA_Registration_Security::with_lock( 'otp_verify|' . self::otp_key( $token ), static function () use ( $token, $force ) {
            $flow = self::get_flow( $token );
            if ( ! is_array( $flow ) ) {
                return new WP_Error( 'invalid_flow', __( 'This verification session has expired. Please start again.', 'hmdia-login-registration' ) );
            }
            $otp_key = self::otp_key( $token );
            $current = HMDIA_Registration_Compatibility::get_transient( $otp_key );
            $cooldown = max( 1, absint( HMDIA_Registration_Settings::get( 'otp_resend_seconds' ) ) );
            if ( ! $force && is_array( $current ) && ! empty( $current['sent'] ) && time() - absint( $current['sent'] ) < $cooldown ) {
                return new WP_Error( 'cooldown', sprintf( /* translators: 1: max 1, cooldown - time - absint current sent. */ __( 'Please wait %d seconds before requesting another verification code.', 'hmdia-login-registration' ), max( 1, $cooldown - ( time() - absint( $current['sent'] ) ) ) ) );
            }
            $pending = ! empty( $flow['pending_registration'] ) && is_array( $flow['pending_registration'] ) ? $flow['pending_registration'] : array();
            $decoy = 'decoy_login' === $flow['purpose'];
            $user = empty( $pending ) ? get_user_by( 'id', $flow['user_id'] ) : false;
            $recipient = $pending ? sanitize_email( isset( $pending['email'] ) ? $pending['email'] : '' ) : ( $user ? $user->user_email : '' );
            $registration = in_array( $flow['purpose'], array( 'registration', 'registration_pending' ), true );
            $delivery = array( 'channel' => 'email', 'destination' => $recipient, 'type' => $registration ? 'registration_otp' : 'otp' );
            // Add-ons supply their own transports; Core implements email delivery.
            $delivery = apply_filters( 'hmdia_otp_delivery', $delivery, $flow, $user, $pending );
            if ( $decoy ) { $delivery = array( 'channel' => $flow['public_channel'], 'destination' => $flow['public_destination'], 'type' => 'otp' ); }
            if ( ! $decoy && ! $user && empty( $pending ) ) { return new WP_Error( 'invalid_flow', __( 'This verification session has expired. Please start again.', 'hmdia-login-registration' ) ); }
            if ( ! is_array( $delivery ) || empty( $delivery['destination'] ) || empty( $delivery['channel'] ) ) {
                return new WP_Error( 'invalid_destination', __( 'This verification request is no longer valid. Please start again.', 'hmdia-login-registration' ) );
            }
            $allowed = HMDIA_Registration_Delivery_Limiter::allow( $delivery['channel'], $delivery['destination'] );
            if ( is_wp_error( $allowed ) ) {
                return $allowed; // Keep an already delivered code valid when a resend is denied.
            }
            $length = min( 8, max( 4, absint( HMDIA_Registration_Settings::get( 'otp_length' ) ) ) );
            $code = (string) random_int( (int) pow( 10, $length - 1 ), (int) pow( 10, $length ) - 1 );
            $expiry = min( 30, max( 2, absint( HMDIA_Registration_Settings::get( 'otp_expiry' ) ) ) );
            if ( $decoy ) {
                $sent = true;
            } elseif ( 'email' === $delivery['channel'] ) {
                $vars = $pending
                    ? HMDIA_Registration_Mailer::pending_vars( $pending, array( 'code' => $code, 'expires_minutes' => $expiry ) )
                    : ( $user ? HMDIA_Registration_Mailer::user_vars( $user, array( 'code' => $code, 'expires_minutes' => $expiry ) ) : array() );
                $sent = $vars && is_email( $delivery['destination'] ) ? HMDIA_Registration_Mailer::send( $delivery['destination'], $delivery['type'], $vars ) : false;
            } else {
                $sent = apply_filters( 'hmdia_send_verification_message', false, $delivery, $code, $expiry );
            }
            if ( is_wp_error( $sent ) ) {
                return $sent;
            }
            if ( ! $sent ) {
                return new WP_Error( 'delivery_failed', __( 'The verification code could not be sent. Please try again later.', 'hmdia-login-registration' ) );
            }
            HMDIA_Registration_Compatibility::set_transient( self::flow_key( $token ), $flow, self::verification_flow_ttl() );
            HMDIA_Registration_Compatibility::set_transient( $otp_key, array(
                'hash' => hash_hmac( 'sha256', $code, wp_salt( 'auth' ) ),
                'attempts' => 0,
                'sent' => time(),
            ), $expiry * MINUTE_IN_SECONDS );
            return true;
        } );
    }

    public static function public_decoy( $token ) {
        $flow = self::get_flow( $token );
        if ( ! is_array( $flow ) ) { return; }
        $flow['user_id'] = 0;
        $flow['purpose'] = 'decoy_login';
        unset( $flow['pending_registration'] );
        HMDIA_Registration_Compatibility::set_transient( self::flow_key( $token ), $flow, self::verification_flow_ttl() );
        HMDIA_Registration_Compatibility::set_transient( self::otp_key( $token ), array( 'hash' => hash( 'sha256', wp_generate_password( 64, true, true ) ), 'attempts' => 0, 'sent' => time() ), min( 30, max( 2, absint( HMDIA_Registration_Settings::get( 'otp_expiry' ) ) ) ) * MINUTE_IN_SECONDS );
    }

    public static function verify( $token, $code ) {
        $flow = self::get_flow( $token );
        if ( ! $flow ) {
            return new WP_Error( 'invalid_flow', __( 'This Email OTP session has expired. Please start again.', 'hmdia-login-registration' ) );
        }

        if ( ! class_exists( 'HMDIA_Registration_Security' ) ) {
            return new WP_Error( 'sav_security_unavailable', __( 'Security verification is temporarily unavailable. Please try again.', 'hmdia-login-registration' ) );
        }

        $result = HMDIA_Registration_Security::with_lock(
            'otp_verify|' . self::otp_key( $token ),
            function () use ( $token, $code, $flow ) {
                $otp_key = self::otp_key( $token );
                $data    = HMDIA_Registration_Compatibility::get_transient( $otp_key );
                $is_sms_flow = isset( $flow['purpose'] ) && in_array( $flow['purpose'], array( 'registration_pending_sms', 'login_sms' ), true );
                if ( ! is_array( $data ) || empty( $data['hash'] ) ) {
                    return new WP_Error( 'expired_code', $is_sms_flow ? __( 'The SMS OTP has expired. Request a new one.', 'hmdia-login-registration' ) : __( 'The Email OTP has expired. Request a new one.', 'hmdia-login-registration' ) );
                }

                $max_attempts = min( 10, max( 3, absint( HMDIA_Registration_Settings::get( 'otp_attempts' ) ) ) );
                $attempts     = isset( $data['attempts'] ) ? absint( $data['attempts'] ) : 0;
                if ( $attempts >= $max_attempts ) {
                    HMDIA_Registration_Compatibility::delete_transient( $otp_key );
                    return new WP_Error( 'too_many_attempts', $is_sms_flow ? __( 'Too many incorrect attempts. Request a new SMS OTP.', 'hmdia-login-registration' ) : __( 'Too many incorrect attempts. Request a new Email OTP.', 'hmdia-login-registration' ) );
                }

                $candidate = preg_replace( '/\D+/', '', (string) $code );
                $hash      = hash_hmac( 'sha256', $candidate, wp_salt( 'auth' ) );
                if ( 'decoy_login' === $flow['purpose'] || ! hash_equals( $data['hash'], $hash ) ) {
                    $data['attempts'] = $attempts + 1;
                    if ( $data['attempts'] >= $max_attempts ) {
                        HMDIA_Registration_Compatibility::delete_transient( $otp_key );
                        return new WP_Error( 'too_many_attempts', $is_sms_flow ? __( 'Too many incorrect attempts. Request a new SMS OTP.', 'hmdia-login-registration' ) : __( 'Too many incorrect attempts. Request a new Email OTP.', 'hmdia-login-registration' ) );
                    }
                    $full_ttl = min( 30, max( 2, absint( HMDIA_Registration_Settings::get( 'otp_expiry' ) ) ) ) * MINUTE_IN_SECONDS;
                    $elapsed  = isset( $data['sent'] ) ? max( 0, time() - absint( $data['sent'] ) ) : 0;
                    $ttl      = max( 1, $full_ttl - $elapsed );
                    HMDIA_Registration_Compatibility::set_transient( $otp_key, $data, $ttl );
                    return new WP_Error( 'invalid_code', $is_sms_flow ? __( 'That SMS OTP is not correct.', 'hmdia-login-registration' ) : __( 'That Email OTP is not correct.', 'hmdia-login-registration' ) );
                }

                HMDIA_Registration_Compatibility::delete_transient( $otp_key );
                return $flow;
            }
        );

        return $result;
    }

    public static function mask_email( $email ) {
        if ( ! is_email( $email ) ) {
            return '';
        }
        list( $local, $domain ) = explode( '@', $email, 2 );
        $visible = substr( $local, 0, min( 2, strlen( $local ) ) );
        return $visible . str_repeat( '•', max( 2, strlen( $local ) - strlen( $visible ) ) ) . '@' . $domain;
    }


    private static function verification_flow_ttl() {
        // Keep OTP verification sessions alive long enough for users to request
        // replacement codes without weakening the shorter lifetime of each OTP.
        // Successful resends refresh this session window.
        return 2 * HOUR_IN_SECONDS;
    }

    private static function flow_key( $token ) {
        return 'hmdia_registration_flow_' . substr( hash( 'sha256', $token ), 0, 40 );
    }

    private static function otp_key( $token ) {
        return 'hmdia_registration_otp_' . substr( hash( 'sha256', $token ), 0, 40 );
    }

    private static function completion_key( $token ) {
        return 'hmdia_registration_otp_done_' . substr( hash( 'sha256', $token ), 0, 40 );
    }
}
