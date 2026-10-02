<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/** Outbound verification-message budgets, independent of authentication attempts. */
final class HMDIA_Registration_Delivery_Limiter {
    public static function allow( $channel, $destination ) {
        $channel = sanitize_key( (string) $channel );
        $destination = strtolower( trim( (string) $destination ) );
        if ( ! in_array( $channel, array( 'email', 'sms' ), true ) || '' === $destination ) {
            return new WP_Error( 'sav_delivery_invalid', __( 'The verification destination is invalid.', 'hmdia-login-registration' ) );
        }
        $ip = HMDIA_Registration_Security::client_ip();
        $ip = filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : 'unknown';
        // Reserve the IP budget first to bound the number of destination records.
        $checks = 'sms' === $channel
            ? array(
                array( 'sms_ip_hour', $ip, 10, HOUR_IN_SECONDS ),
                array( 'sms_ip_day', $ip, 30, DAY_IN_SECONDS ),
                array( 'sms_destination_short', $destination, 3, 10 * MINUTE_IN_SECONDS ),
                array( 'sms_destination_day', $destination, 10, DAY_IN_SECONDS ),
            )
            : array(
                array( 'email_ip_hour', $ip, 30, HOUR_IN_SECONDS ),
                array( 'email_destination_short', $destination, 5, 15 * MINUTE_IN_SECONDS ),
                array( 'email_destination_hour', $destination, 12, HOUR_IN_SECONDS ),
            );
        foreach ( $checks as $check ) {
            $result = HMDIA_Registration_Request_Limiter::allow( 'delivery_' . $check[0], $check[1], $check[2], $check[3] );
            if ( is_wp_error( $result ) ) {
                return new WP_Error( 'sav_delivery_limited', __( 'Too many verification messages were requested. Please wait before trying again.', 'hmdia-login-registration' ), $result->get_error_data() );
            }
        }
        return true;
    }
}
