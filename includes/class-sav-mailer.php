<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class HMDIA_Registration_Mailer {
    private static function template_is_active( $type ) {
        if ( in_array( $type, array( 'approval_pending_user', 'approval_user', 'approval_rejected_user', 'approval_admin' ), true ) ) {
            return 'admin_approval' === sanitize_key( (string) HMDIA_Registration_Settings::get_saved( 'registration_access_mode' ) );
        }

        if ( in_array( $type, array( 'login', 'admin_login', 'security_alert', 'temporary_access' ), true ) && ( ! class_exists( 'HMDIA_Registration_Features' ) || ! HMDIA_Registration_Features::available( 'advanced-email' ) ) ) {
            return false;
        }

        $map = array(
            'registration_otp'   => 'email_registration_otp_active',
            'registration_link'  => 'email_registration_link_active',
            'registration'       => 'email_registration_active',
            'otp'                => 'email_otp_active',
            'login_link'         => 'email_login_link_active',
            'login'              => 'email_login_active',
            'reset'              => 'email_reset_active',
            'email_change_confirm'   => 'email_change_confirm_active',
            'email_change_requested' => 'email_change_requested_active',
            'email_change_completed' => 'email_change_completed_active',
            'password_changed'       => 'email_password_changed_active',
            'account_deleted_user'   => 'email_account_deleted_user_active',
            'admin_registration' => 'email_admin_registration_active',
            'account_deleted_admin'  => 'email_account_deleted_admin_active',
            'admin_login'        => 'email_admin_login_active',
            'security_alert'     => 'security_alert_enabled',
        );

        if ( ! isset( $map[ $type ] ) ) {
            return true;
        }

        return (bool) HMDIA_Registration_Settings::get( $map[ $type ] );
    }

    public static function send( $to, $type, $vars = array() ) {
        if ( ! self::template_is_active( $type ) ) {
            return false;
        }

        $subject_key = $type . '_subject';
        $body_key    = $type . '_body';
        $subject     = HMDIA_Registration_Settings::get( $subject_key );
        $body        = HMDIA_Registration_Settings::get( $body_key );

        if ( ! $subject || ! $body || ! is_email( $to ) ) {
            return false;
        }

        $vars = wp_parse_args(
            $vars,
            array(
                'site_name'         => wp_specialchars_decode( get_option( 'blogname' ), ENT_QUOTES ),
                'site_url'          => home_url( '/' ),
                'user_name'         => '',
                'email'             => $to,
                'old_email'         => '',
                'new_email'         => '',
                'first_name'        => '',
                'last_name'         => '',
                'phone'             => '',
                'registration_fields' => '',
                'user_id'           => '',
                'roles'             => '',
                'deleted_by'        => '',
                'code'              => '',
                'verification_link' => '',
                'expires_minutes'   => HMDIA_Registration_Settings::get( 'otp_expiry' ),
                'login_url'         => HMDIA_Registration_Settings::auth_page_url( 'login' ) ? HMDIA_Registration_Settings::auth_page_url( 'login' ) : wp_login_url(),
                'review_url'        => add_query_arg( array( 'page' => 'hmdia-registration-settings' ), admin_url( 'admin.php' ) ) . '#users',
                'reset_url'         => '',
                'access_link'       => '',
                'expires_at'        => '',
                'usage_limit'       => '',
                'ip'                => self::client_ip(),
                'time'              => wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) ),
                'year'              => wp_date( 'Y' ),
                'attempts'          => 0,
                'login_attempts'    => 0,
                'registration_attempts' => 0,
                'period_minutes'    => 0,
                'window_started'    => '',
            )
        );

        $subject = self::replace_vars( $subject, $vars );
        $body    = self::replace_vars( $body, $vars, true );
        $subject = sanitize_text_field( (string) apply_filters( 'hmdia_email_subject', $subject, $type, $to, $vars ) );
        $body    = (string) apply_filters( 'hmdia_email_body', $body, $type, $to, $vars );
        $html    = self::wrap( $subject, $body, $vars );
        $html    = (string) apply_filters( 'hmdia_email_html', $html, $type, $to, $vars );

        $headers = array( 'Content-Type: text/html; charset=UTF-8' );
        $from_name  = HMDIA_Registration_Settings::get( 'email_from_name' );
        $from_email = HMDIA_Registration_Settings::get( 'email_from_email' );
        if ( $from_name && is_email( $from_email ) ) {
            $headers[] = 'From: ' . sanitize_text_field( $from_name ) . ' <' . sanitize_email( $from_email ) . '>';
        }

        $headers = (array) apply_filters( 'hmdia_email_headers', $headers, $type, $to, $vars );
        $sent = wp_mail( sanitize_email( $to ), $subject, $html, $headers );
        do_action( 'hmdia_email_sent', $sent, $type, sanitize_email( $to ), $vars );
        return $sent;
    }

    public static function send_custom( $to, $subject, $body, $vars = array(), $overrides = array() ) {
        $to = sanitize_email( $to );
        if ( ! is_email( $to ) || '' === trim( (string) $subject ) || '' === trim( wp_strip_all_tags( (string) $body ) ) ) {
            return false;
        }

        $vars = wp_parse_args(
            $vars,
            array(
                'site_name'         => wp_specialchars_decode( get_option( 'blogname' ), ENT_QUOTES ),
                'site_url'          => home_url( '/' ),
                'user_name'         => 'Test User',
                'email'             => $to,
                'old_email'         => '',
                'new_email'         => '',
                'first_name'        => '',
                'last_name'         => '',
                'phone'             => '',
                'registration_fields' => '',
                'user_id'           => '',
                'roles'             => '',
                'deleted_by'        => '',
                'code'              => '',
                'verification_link' => '',
                'expires_minutes'   => HMDIA_Registration_Settings::get( 'otp_expiry' ),
                'login_url'         => HMDIA_Registration_Settings::auth_page_url( 'login' ) ? HMDIA_Registration_Settings::auth_page_url( 'login' ) : wp_login_url(),
                'review_url'        => add_query_arg( array( 'page' => 'hmdia-registration-settings' ), admin_url( 'admin.php' ) ) . '#users',
                'reset_url'         => '',
                'access_link'       => '',
                'expires_at'        => '',
                'usage_limit'       => '',
                'ip'                => self::client_ip(),
                'time'              => wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) ),
                'year'              => wp_date( 'Y' ),
            )
        );

        $subject = self::replace_vars( sanitize_text_field( $subject ), $vars );
        $body    = self::replace_vars( wp_kses_post( $body ), $vars, true );
        $html    = self::wrap( $subject, $body, $vars, $overrides );

        $headers = array( 'Content-Type: text/html; charset=UTF-8' );
        $from_name = array_key_exists( 'email_from_name', $overrides ) ? sanitize_text_field( $overrides['email_from_name'] ) : HMDIA_Registration_Settings::get( 'email_from_name' );
        $from_email = array_key_exists( 'email_from_email', $overrides ) ? sanitize_email( $overrides['email_from_email'] ) : HMDIA_Registration_Settings::get( 'email_from_email' );
        if ( $from_name && is_email( $from_email ) ) {
            $headers[] = 'From: ' . $from_name . ' <' . $from_email . '>';
        }

        return wp_mail( $to, $subject, $html, $headers );
    }

    public static function render_preview( $subject, $body, $vars = array(), $overrides = array() ) {
        $vars = wp_parse_args(
            $vars,
            array(
                'site_name'         => wp_specialchars_decode( get_option( 'blogname' ), ENT_QUOTES ),
                'site_url'          => home_url( '/' ),
                'user_name'         => 'Alex Morgan',
                'email'             => 'alex@example.com',
                'old_email'         => 'alex@example.com',
                'new_email'         => 'alex.new@example.com',
                'first_name'        => 'Alex',
                'last_name'         => 'Morgan',
                'phone'             => '+1 555 010 2026',
                'registration_fields' => '<table role="presentation" style="width:100%;border-collapse:collapse"><tr><td style="padding:7px 12px 7px 0;font-weight:600">Country</td><td style="padding:7px 0">Canada</td></tr></table>',
                'user_id'           => '42',
                'roles'             => 'Subscriber',
                'deleted_by'        => 'Site Administrator',
                'code'              => '482913',
                'verification_link' => home_url( '/login/?hmdia_registration_login_verify=1&hmdia_registration_token=sample-secure-token' ),
                'expires_minutes'   => HMDIA_Registration_Settings::get( 'otp_expiry' ),
                'login_url'         => HMDIA_Registration_Settings::auth_page_url( 'login' ) ? HMDIA_Registration_Settings::auth_page_url( 'login' ) : wp_login_url(),
                'review_url'        => add_query_arg( array( 'page' => 'hmdia-registration-settings' ), admin_url( 'admin.php' ) ) . '#users',
                'reset_url'         => home_url( '/' ),
                'access_link'       => home_url( '/?sav_temp_access=sample-secure-temporary-token' ),
                'expires_at'        => wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), time() + HOUR_IN_SECONDS ),
                'usage_limit'       => __( 'The link can be used once.', 'hmdia-login-registration' ),
                'ip'                => '203.0.113.42',
                'time'              => wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) ),
                'year'              => wp_date( 'Y' ),
                'attempts'          => 18,
                'login_attempts'    => 12,
                'registration_attempts' => 6,
                'period_minutes'    => 10,
                'window_started'    => wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), time() - ( 10 * MINUTE_IN_SECONDS ) ),
            )
        );

        $subject = self::replace_vars( $subject, $vars );
        $body    = self::replace_vars( $body, $vars, true );

        return array(
            'subject' => $subject,
            'html'    => self::wrap( $subject, $body, $vars, $overrides ),
        );
    }

    public static function send_user_registration( WP_User $user ) {
        if ( is_email( $user->user_email ) ) {
            self::send( $user->user_email, 'registration', self::user_vars( $user ) );
        }
    }

    public static function notify_admin_registration( WP_User $user ) {
        $to = HMDIA_Registration_Settings::get( 'admin_notify_email' );
        if ( is_email( $to ) ) {
            $vars = self::user_vars( $user );
            $vars['registration_fields'] = class_exists( 'HMDIA_Registration_Registration_Fields' )
                ? HMDIA_Registration_Registration_Fields::registration_fields_email_html( $user->ID )
                : '';
            self::send( $to, 'admin_registration', $vars );
        }
    }

    /**
     * Send the administrator-designed security alert when authentication traffic
     * from one remote IP exceeds the configured threshold.
     */

    public static function user_vars( WP_User $user, $extra = array() ) {
        $name       = $user->display_name ? $user->display_name : $user->user_login;
        $first_name = (string) get_user_meta( $user->ID, 'first_name', true );
        $last_name  = (string) get_user_meta( $user->ID, 'last_name', true );
        $phone      = (string) get_user_meta( $user->ID, 'hmdia_registration_phone', true );
        $roles = array();
        if ( ! empty( $user->roles ) ) {
            $wp_roles = wp_roles();
            foreach ( (array) $user->roles as $role_key ) {
                $role_key = sanitize_key( $role_key );
                $roles[] = isset( $wp_roles->roles[ $role_key ]['name'] ) ? translate_user_role( $wp_roles->roles[ $role_key ]['name'] ) : ucwords( str_replace( '_', ' ', $role_key ) );
            }
        }
        return wp_parse_args(
            $extra,
            array(
                'user_name'  => $name,
                'email'      => $user->user_email,
                'first_name' => $first_name,
                'last_name'  => $last_name,
                'phone'      => $phone,
                'user_id'    => $user->ID,
                'roles'      => implode( ', ', $roles ),
                'deleted_by' => '',
                'login_url'  => HMDIA_Registration_Settings::auth_page_url( 'login' ) ? HMDIA_Registration_Settings::auth_page_url( 'login' ) : wp_login_url(),
                'ip'         => self::client_ip(),
                'time'       => wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) ),
            )
        );
    }

    /**
     * Build email-template variables for a registration that has not created a
     * WordPress user yet. Keeping pending registrations outside wp_users avoids
     * reserving an email address before the owner proves control of it.
     */
    public static function pending_vars( $pending, $extra = array() ) {
        $pending = is_array( $pending ) ? $pending : array();
        $email = isset( $pending['email'] ) ? sanitize_email( $pending['email'] ) : '';
        $first_name = isset( $pending['first_name'] ) ? sanitize_text_field( $pending['first_name'] ) : '';
        $last_name  = isset( $pending['last_name'] ) ? sanitize_text_field( $pending['last_name'] ) : '';
        $phone      = isset( $pending['phone'] ) ? sanitize_text_field( $pending['phone'] ) : '';
        $username   = isset( $pending['username'] ) ? sanitize_user( $pending['username'], true ) : '';
        $name       = trim( $first_name . ' ' . $last_name );
        if ( '' === $name ) {
            $name = $username;
        }
        if ( '' === $name && is_email( $email ) ) {
            $parts = explode( '@', $email, 2 );
            $name = $parts[0];
        }

        return wp_parse_args(
            $extra,
            array(
                'user_name'  => $name,
                'email'      => $email,
                'first_name' => $first_name,
                'last_name'  => $last_name,
                'phone'      => $phone,
                'login_url'  => HMDIA_Registration_Settings::auth_page_url( 'login' ) ? HMDIA_Registration_Settings::auth_page_url( 'login' ) : wp_login_url(),
                'ip'         => self::client_ip(),
                'time'       => wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) ),
            )
        );
    }

    private static function replace_vars( $text, $vars, $html = false ) {
        $replacements = array();
        $html_keys = array( 'registration_fields', 'all_fields' );
        foreach ( $vars as $key => $value ) {
            if ( ! is_scalar( $value ) ) {
                continue;
            }
            $value = (string) $value;
            if ( $html ) {
                if ( in_array( $key, $html_keys, true ) ) {
                    $value = wp_kses_post( $value );
                } elseif ( preg_match( '/(?:_url|_link)$/', (string) $key ) ) {
                    $value = esc_url( $value );
                } else {
                    $value = esc_html( $value );
                }
            }
            $replacements[ '{' . $key . '}' ] = $value;
        }
        // Replace simultaneously so placeholder-looking user text stays literal.
        $text = strtr( (string) $text, $replacements );
        return $html ? wp_kses_post( $text ) : sanitize_text_field( $text );
    }

    private static function wrap( $subject, $body, $vars, $overrides = array() ) {
        $get = static function ( $key ) use ( $overrides ) {
            return array_key_exists( $key, $overrides ) ? $overrides[ $key ] : HMDIA_Registration_Settings::get( $key );
        };

        $page_bg       = sanitize_hex_color( $get( 'email_background' ) ) ?: '#f4f6fb';
        $button_bg      = sanitize_hex_color( $get( 'email_button_background' ) ) ?: '#4f46e5';
        $button_text    = sanitize_hex_color( $get( 'email_button_text' ) ) ?: '#ffffff';
        $code_bg        = sanitize_hex_color( $get( 'email_code_background' ) ) ?: '#f4f6fb';
        $code_text      = sanitize_hex_color( $get( 'email_code_text' ) ) ?: '#4f46e5';
        $logo_enabled  = ! empty( $get( 'email_logo_enabled' ) );
        $footer_enabled = ! empty( $get( 'email_footer_enabled' ) );
        $card_width = min( 900, max( 320, absint( $get( 'email_card_width' ) ) ) );
        $gap        = min( 80, absint( $get( 'email_card_gap' ) ) );
        $button_padding = array(
            min( 80, absint( $get( 'email_button_padding_top' ) ) ),
            min( 80, absint( $get( 'email_button_padding_right' ) ) ),
            min( 80, absint( $get( 'email_button_padding_bottom' ) ) ),
            min( 80, absint( $get( 'email_button_padding_left' ) ) ),
        );
        $button_radius = array(
            min( 30, absint( $get( 'email_button_radius_top_left' ) ) ),
            min( 30, absint( $get( 'email_button_radius_top_right' ) ) ),
            min( 30, absint( $get( 'email_button_radius_bottom_right' ) ) ),
            min( 30, absint( $get( 'email_button_radius_bottom_left' ) ) ),
        );
        $code_padding = array(
            min( 80, absint( $get( 'email_code_padding_top' ) ) ),
            min( 80, absint( $get( 'email_code_padding_right' ) ) ),
            min( 80, absint( $get( 'email_code_padding_bottom' ) ) ),
            min( 80, absint( $get( 'email_code_padding_left' ) ) ),
        );
        $code_radius = array(
            min( 30, absint( $get( 'email_code_radius_top_left' ) ) ),
            min( 30, absint( $get( 'email_code_radius_top_right' ) ) ),
            min( 30, absint( $get( 'email_code_radius_bottom_right' ) ) ),
            min( 30, absint( $get( 'email_code_radius_bottom_left' ) ) ),
        );
        $logo       = esc_url( $get( 'email_logo' ) );
        $logo_width = min( 400, max( 20, absint( $get( 'email_logo_width' ) ) ) );
        $logo_align = self::alignment( $get( 'email_logo_align' ) );
        $footer     = self::replace_vars( (string) $get( 'email_footer' ), $vars, true );

        $logo_card    = self::card_settings( 'email_logo_card', $get );
        $content_card = self::card_settings( 'email_content_card', $get );
        $footer_card  = self::card_settings( 'email_footer_card', $get );
        $logo_card['width'] = $card_width;
        $content_card['width'] = $card_width;
        $footer_card['width'] = $card_width;

        $logo_content = $logo
            ? '<img src="' . esc_url( $logo ) . '" alt="" style="display:inline-block;width:' . esc_attr( $logo_width ) . 'px;max-width:100%;height:auto;border:0">'
            : '<strong style="font-size:20px;line-height:1.3">' . esc_html( $vars['site_name'] ) . '</strong>';

        $logo_style    = self::card_style( $logo_card, $logo_enabled ? $gap : 0, $logo_align );
        $content_style = self::card_style( $content_card, $footer_enabled ? $gap : 0, $content_card['align'] );
        $footer_style  = self::card_style( $footer_card, 0, $footer_card['align'] );

        $logo_html = $logo_enabled
            ? '<div class="sav-email-card sav-logo-card" style="' . esc_attr( $logo_style ) . '">' . $logo_content . '</div>'
            : '';
        $button_style = 'display:inline-block;background:' . $button_bg . ';color:' . $button_text . '!important;text-decoration:none;padding:' . implode( 'px ', $button_padding ) . 'px;border-radius:' . implode( 'px ', $button_radius ) . 'px;font-weight:700;max-width:100%;box-sizing:border-box';
        $code_style = 'font-size:34px;letter-spacing:8px;font-weight:800;background:' . $code_bg . ';padding:' . implode( 'px ', $code_padding ) . 'px;border-radius:' . implode( 'px ', $code_radius ) . 'px;text-align:center;color:' . $code_text . ';margin:20px 0;overflow-wrap:anywhere;box-sizing:border-box;max-width:100%';
        $body_html = self::inline_message_styles( wp_kses_post( wpautop( $body ) ), $button_style, $code_style, false, $button_bg );
        $footer_html = $footer_enabled
            ? '<div class="sav-email-card sav-footer-card" style="' . esc_attr( $footer_style ) . '">' . self::inline_message_styles( wp_kses_post( wpautop( $footer ) ), $button_style, $code_style, true ) . '</div>'
            : '';
        $page_style = 'margin:0;padding:0;width:100%;background:' . $page_bg . ';font-family:Arial,Helvetica,sans-serif';
        $container_style = 'box-sizing:border-box;width:100%;padding:20px 10px;background:' . $page_bg;

        return '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head><body style="' . esc_attr( $page_style ) . '">' .
            '<div class="sav-email" style="' . esc_attr( $container_style ) . '">' .
                $logo_html .
                '<div class="sav-email-card sav-content-card" style="' . esc_attr( $content_style ) . '">' . $body_html . '</div>' .
                $footer_html .
            '</div></body></html>';
    }

    /** Apply the fixed email design to sanitized markup without a stylesheet tag. */
    private static function inline_message_styles( $html, $button_style, $code_style, $footer = false, $contact_label_color = '' ) {
        $processor = new WP_HTML_Tag_Processor( $html );
        while ( $processor->next_tag() ) {
            $tag = $processor->get_tag();
            $style = '';
            if ( in_array( $tag, array( 'H1', 'H2', 'H3' ), true ) ) {
                $style = 'color:inherit;margin-top:0;';
            } elseif ( 'P' === $tag ) {
                $style = $footer ? 'margin:0;line-height:1.55;font-size:inherit;font-weight:inherit;' : 'font-size:inherit;font-weight:inherit;line-height:1.65;';
            } elseif ( 'A' === $tag ) {
                $style = 'word-break:break-word;';
            }
            $class = $processor->get_attribute( 'class' );
            $classes = is_string( $class ) ? preg_split( '/\s+/', trim( $class ) ) : array();
            if ( 'DIV' === $tag && in_array( 'hmdia-contact-email-label', $classes, true ) && sanitize_hex_color( $contact_label_color ) ) {
                $processor->set_attribute( 'style', 'display:block;margin:0 0 4px;font-weight:700;color:' . $contact_label_color );
            }
            if ( in_array( 'sav-button', $classes, true ) ) {
                $style .= $button_style . ';';
            }
            if ( in_array( 'sav-code', $classes, true ) ) {
                $style .= $code_style . ';';
            }
            if ( '' !== $style ) {
                $existing = $processor->get_attribute( 'style' );
                // Keep the administrator's allowed inline formatting after the defaults.
                $processor->set_attribute( 'style', safecss_filter_attr( $style . ( is_string( $existing ) ? $existing : '' ) ) );
            }
            // Restore only fixed contact-layout rules omitted by WordPress' CSS allowlist.
            $contact_style = '';
            if ( ( 'DIV' === $tag && in_array( 'hmdia-contact-email-body', $classes, true ) ) || ( 'TD' === $tag && in_array( 'hmdia-contact-email-field', $classes, true ) ) ) {
                $contact_style = 'overflow-wrap:anywhere;word-wrap:break-word;word-break:break-word;';
            } elseif ( 'TABLE' === $tag && in_array( 'hmdia-contact-email-fields', $classes, true ) ) {
                $contact_style = 'table-layout:fixed;';
            }
            if ( '' !== $contact_style ) {
                $existing = $processor->get_attribute( 'style' );
                $processor->set_attribute( 'style', ( is_string( $existing ) ? rtrim( $existing, ';' ) . ';' : '' ) . $contact_style );
            }
        }
        return $processor->get_updated_html();
    }

    private static function card_settings( $prefix, $get ) {
        return array(
            'padding_top'         => min( 80, absint( $get( $prefix . '_padding_top' ) ) ),
            'padding_right'       => min( 80, absint( $get( $prefix . '_padding_right' ) ) ),
            'padding_bottom'      => min( 80, absint( $get( $prefix . '_padding_bottom' ) ) ),
            'padding_left'        => min( 80, absint( $get( $prefix . '_padding_left' ) ) ),
            'background'          => sanitize_hex_color( $get( $prefix . '_background' ) ) ?: '#ffffff',
            'text'                => sanitize_hex_color( $get( $prefix . '_text' ) ) ?: '#1f2937',
            'shadow'              => ! empty( $get( $prefix . '_shadow' ) ),
            'border_width'        => min( 10, absint( $get( $prefix . '_border_width' ) ) ),
            'border_color'        => sanitize_hex_color( $get( $prefix . '_border_color' ) ) ?: '#dbe4ff',
            'radius_top_left'     => min( 60, absint( $get( $prefix . '_radius_top_left' ) ) ),
            'radius_top_right'    => min( 60, absint( $get( $prefix . '_radius_top_right' ) ) ),
            'radius_bottom_right' => min( 60, absint( $get( $prefix . '_radius_bottom_right' ) ) ),
            'radius_bottom_left'  => min( 60, absint( $get( $prefix . '_radius_bottom_left' ) ) ),
            'align'               => self::alignment( $get( $prefix . '_align' ) ),
            'font_size'           => in_array( $prefix, array( 'email_content_card', 'email_footer_card' ), true ) ? min( 48, max( 8, absint( $get( $prefix . '_font_size' ) ) ) ) : 0,
            'font_weight'         => in_array( $prefix, array( 'email_content_card', 'email_footer_card' ), true ) ? min( 900, max( 100, absint( $get( $prefix . '_font_weight' ) ) ) ) : 0,
        );
    }

    private static function card_style( $card, $bottom_gap, $align ) {
        $shadow = $card['shadow'] ? '0 10px 35px rgba(0,0,0,.07)' : 'none';
        $padding = absint( $card['padding_top'] ) . 'px ' . absint( $card['padding_right'] ) . 'px ' . absint( $card['padding_bottom'] ) . 'px ' . absint( $card['padding_left'] ) . 'px';
        $radius  = absint( $card['radius_top_left'] ) . 'px ' . absint( $card['radius_top_right'] ) . 'px ' . absint( $card['radius_bottom_right'] ) . 'px ' . absint( $card['radius_bottom_left'] ) . 'px';
        $typography = '';
        if ( ! empty( $card['font_size'] ) ) {
            $typography .= 'font-size:' . absint( $card['font_size'] ) . 'px;';
        }
        if ( ! empty( $card['font_weight'] ) ) {
            $typography .= 'font-weight:' . absint( $card['font_weight'] ) . ';';
        }
        return 'box-sizing:border-box;width:100%;max-width:' . absint( $card['width'] ) . 'px;margin:0 auto ' . absint( $bottom_gap ) . 'px;background:' . $card['background'] . ';color:' . $card['text'] . ';padding:' . $padding . ';border:' . absint( $card['border_width'] ) . 'px solid ' . $card['border_color'] . ';border-radius:' . $radius . ';box-shadow:' . $shadow . ';text-align:' . self::alignment( $align ) . ';' . $typography;
    }

    private static function alignment( $value ) {
        return in_array( $value, array( 'left', 'center', 'right' ), true ) ? $value : 'left';
    }

    public static function client_ip() {
        return class_exists( 'HMDIA_Registration_Security' ) ? HMDIA_Registration_Security::client_ip() : 'Unknown';
    }
}
