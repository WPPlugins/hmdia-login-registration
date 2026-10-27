<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Reusable, presentation-only form design templates.
 *
 * The template library is deliberately isolated from sav_settings and the
 * Contact Form option. It resolves CSS values after a form has been rendered;
 * it never participates in credentials, authentication, registration,
 * sessions, redirects, submissions or email delivery.
 */
final class HMDIA_Registration_Form_Design_Templates {
    const OPTION = 'hmdia_registration_form_design_templates';
    const SCHEMA = 1;
    const MANAGER_VERSION = 2;
    const ORIGINAL_OPTION = 'hmdia_registration_form_design_original';
    const DEFAULT_ID = 'hmdia-default';
    const DEFAULT_ACCOUNT_ID = 'hmdia-default-account';
    // Reserve room for the Account baseline and an isolated copy of a legacy
    // shared design, even when the previous library was already full.
    const MAX_TEMPLATES = 33;

    private static $booted = false;
    private static $cache = null;
    private static $preview_values = null;
    private static $last_save_result = null;

    /** Every independently assignable presentation surface. */
    private static function surfaces() {
        return array( 'registration', 'login', 'popup', 'contact', 'account' );
    }

    private static function surface_labels() {
        return array( 'registration' => __( 'Registration', 'hmdia-login-registration' ), 'login' => __( 'Login', 'hmdia-login-registration' ), 'account' => __( 'Account', 'hmdia-login-registration' ), 'popup' => __( 'Popup', 'hmdia-login-registration' ), 'contact' => __( 'Contact', 'hmdia-login-registration' ) );
    }

    private static function builtin_id( $id ) {
        return in_array( $id, array( self::DEFAULT_ID, self::DEFAULT_ACCOUNT_ID ), true );
    }

    private static function template_type( $template ) {
        return isset( $template['type'] ) && 'account' === $template['type'] ? 'account' : 'forms';
    }

    private static function valid_apply_to( $value, $type = 'forms' ) {
        if ( ! is_array( $value ) || count( $value ) > 5 || count( $value ) !== count( array_unique( $value, SORT_REGULAR ) ) ) { return false; }
        foreach ( $value as $surface ) {
            if ( ! is_string( $surface ) || ! in_array( $surface, array_merge( array( 'global' ), self::surfaces() ), true ) ) { return false; }
        }
        if ( 'account' === $type ) { return array() === $value || array( 'account' ) === $value; }
        return ! in_array( 'account', $value, true ) && ( ! in_array( 'global', $value, true ) || array( 'global' ) === $value );
    }

    /** Assignments remain the schema-1 rendering source; these fields describe their editor ownership. */
    private static function management_state( $state, $global_id = '' ) {
        $global_id = self::sanitize_template_id( $global_id );
        if ( self::builtin_id( $global_id ) || ! isset( $state['templates'][ $global_id ] ) || 'forms' !== self::template_type( $state['templates'][ $global_id ] ) ) { $global_id = ''; }
        foreach ( $state['templates'] as $id => &$template ) { $template['apply_to'] = $id === $global_id ? array( 'global' ) : array(); }
        unset( $template );
        foreach ( array_keys( self::surface_labels() ) as $surface ) {
            $assignment = isset( $state['assignments'][ $surface ] ) ? $state['assignments'][ $surface ] : array();
            $id = isset( $assignment['template_id'] ) ? $assignment['template_id'] : '';
            if ( 'template' === ( isset( $assignment['mode'] ) ? $assignment['mode'] : '' ) && ! self::builtin_id( $id ) && isset( $state['templates'][ $id ] ) && $id !== $global_id ) {
                $state['templates'][ $id ]['apply_to'][] = $surface;
            }
        }
        $state['manager_version'] = self::MANAGER_VERSION;
        $state['global_template_id'] = $global_id;
        return $state;
    }

    private static function source_hash( $raw, $exists ) {
        return hash( 'sha256', maybe_serialize( array( 'exists' => (bool) $exists, 'value' => $exists ? $raw : null ) ) );
    }

    private static function error( $code, $message, $status = 400 ) {
        return new WP_Error( 'hmdia_design_' . $code, $message, array( 'status' => $status ) );
    }

    private static function refresh_cache() {
        self::$cache = null;
        foreach ( array( self::OPTION, self::ORIGINAL_OPTION, 'alloptions', 'notoptions' ) as $key ) { wp_cache_delete( $key, 'options' ); }
    }

    /** Keep the exact pre-manager library recoverable; no credentials, email or content settings are copied. */
    private static function preserve_original( $raw, $exists ) {
        $missing = new stdClass();
        $existing = get_option( self::ORIGINAL_OPTION, $missing );
        if ( $existing !== $missing ) {
            if ( ! is_array( $existing ) || ! isset( $existing['version'], $existing['original_exists'] ) || ! in_array( $existing['version'], array( 1, self::MANAGER_VERSION ), true ) || ! is_bool( $existing['original_exists'] ) || ! array_key_exists( 'original_value', $existing ) ) { return false; }
            if ( ! $existing['original_exists'] ) {
                if ( null !== $existing['original_value'] || ! isset( $existing['legacy_appearance'] ) || ! is_array( $existing['legacy_appearance'] ) ) { return false; }
                foreach ( array( 'registration', 'login', 'account', 'contact' ) as $surface ) {
                    if ( ! isset( $existing['legacy_appearance'][ $surface ] ) || false === self::canonical_values( $existing['legacy_appearance'][ $surface ] ) ) { return false; }
                }
            }
            return true;
        }
        $backup = array( 'version' => self::MANAGER_VERSION, 'original_exists' => (bool) $exists, 'original_value' => $exists ? $raw : null, 'created' => time() );
        if ( ! $exists ) {
            $backup['legacy_appearance'] = array( 'registration' => self::legacy_auth_values( 'reg' ), 'login' => self::legacy_auth_values( 'login' ), 'account' => self::legacy_account_values(), 'contact' => self::legacy_contact_values() );
        }
        add_option( self::ORIGINAL_OPTION, $backup, '', false );
        wp_cache_delete( self::ORIGINAL_OPTION, 'options' );
        wp_cache_delete( 'notoptions', 'options' );
        return get_option( self::ORIGINAL_OPTION, null ) === $backup;
    }

    /**
     * Normalize a persisted template identifier without ever accepting the
     * editor's __ID__ blueprint token as real data.
     */
    private static function sanitize_template_id( $id ) {
        if ( ! is_scalar( $id ) ) {
            return '';
        }
        $id = substr( sanitize_key( (string) $id ), 0, 64 );
        return preg_match( '/^[a-z0-9][a-z0-9_-]*$/', $id ) ? $id : '';
    }

    private static function is_new_template_id( $id ) {
        return is_string( $id ) && 1 === preg_match( '/^tpl-[a-f0-9]{24,32}$/', $id );
    }

    /** PHP 7.4-safe, multibyte-aware truncation for administrator labels. */
    private static function truncate_text( $value, $length ) {
        $value = is_scalar( $value ) ? trim( sanitize_text_field( (string) $value ) ) : '';
        return function_exists( 'mb_substr' ) ? mb_substr( $value, 0, $length ) : substr( $value, 0, $length );
    }

    private static function scalar_or_default( $raw, $key, $default ) {
        return array_key_exists( $key, $raw ) && is_scalar( $raw[ $key ] ) ? $raw[ $key ] : $default;
    }

    /** Distinguish a missing row from an existing option whose corrupt value is false. */
    private static function raw_option( &$exists ) {
        $missing = new stdClass();
        $value = get_option( self::OPTION, $missing );
        $exists = $missing !== $value;
        return $value;
    }

    public static function bootstrap() {
        if ( self::$booted ) {
            return;
        }
        self::$booted = true;
        add_action( 'hmdia_settings_saved', array( __CLASS__, 'save_settings' ), 30, 3 );
        add_action( 'hmdia_settings_section_reset', array( __CLASS__, 'reset_settings' ), 30 );
    }

    /** Canonical, renderer-neutral design values used by every supported form. */
    public static function defaults() {
        return array(
            'width' => 460, 'width_unit' => 'px', 'accent' => '#4f46e5',
            'main_background' => '#ffffff', 'main_text' => '#111827', 'main_muted' => '#6b7280',
            'main_border_width' => 1, 'main_border_style' => 'solid', 'main_border_color' => '#dbe4ff',
            'main_radius_top_left' => 18, 'main_radius_top_right' => 18, 'main_radius_bottom_right' => 18, 'main_radius_bottom_left' => 18,
            'main_padding_top' => 34, 'main_padding_right' => 34, 'main_padding_bottom' => 34, 'main_padding_left' => 34,
            'main_shadow' => 1,

            'title_font_size' => 29, 'title_font_weight' => 750, 'title_color' => '#111827',
            'subtitle_font_size' => 15, 'subtitle_font_weight' => 400, 'subtitle_color' => '#6b7280',
            'heading_align' => 'center',

            'label_font_size' => 13, 'label_font_weight' => 650, 'label_color' => '#111827', 'required_color' => '#fd0000',
            'label_margin_top' => 0, 'label_margin_right' => 0, 'label_margin_bottom' => 0, 'label_margin_left' => 0,

            'field_background' => '#ffffff', 'field_text' => '#111827', 'field_font_size' => 15, 'field_font_weight' => 400,
            'field_border_width_top' => 1, 'field_border_width_right' => 1, 'field_border_width_bottom' => 1, 'field_border_width_left' => 1,
            'field_border_style' => 'solid', 'field_border_color' => '#dbe4ff',
            'field_radius_top_left' => 10, 'field_radius_top_right' => 10, 'field_radius_bottom_right' => 10, 'field_radius_bottom_left' => 10,
            'field_padding_top' => 11, 'field_padding_right' => 13, 'field_padding_bottom' => 11, 'field_padding_left' => 13,
            'field_margin_top' => 0, 'field_margin_right' => 0, 'field_margin_bottom' => 0, 'field_margin_left' => 0,

            'choice_text_font_size' => 14, 'choice_text_color' => '#000000', 'choice_link_color' => '#4f46e5',
            'choice_box_size' => 15, 'choice_box_background' => '#ffffff', 'choice_box_border_width' => 1,
            'choice_box_border_color' => '#b7bfc9', 'choice_box_radius' => 3,
            'choice_checked_background' => '#4f46e5', 'choice_check_color' => '#ffffff',
            'choice_margin_top' => 0, 'choice_margin_right' => 0, 'choice_margin_bottom' => 0, 'choice_margin_left' => 0,

            'button_background' => '#4f46e5', 'button_hover_background' => '#4338ca',
            'button_text' => '#ffffff', 'button_hover_text' => '#ffffff',
            'button_font_size' => 15, 'button_font_weight' => 600,
            'button_padding_top' => 12, 'button_padding_right' => 18, 'button_padding_bottom' => 12, 'button_padding_left' => 18,
            'button_border_width' => 0, 'button_border_style' => 'solid', 'button_border_color' => '#4f46e5',
            // Neutral additions keep older templates' per-form layout and
            // existing hover-border inheritance until explicitly customized.
            'button_hover_border_color' => '', 'button_alignment' => 'legacy',
            'button_radius_top_left' => 10, 'button_radius_top_right' => 10, 'button_radius_bottom_right' => 10, 'button_radius_bottom_left' => 10,
            'button_margin_top' => 0, 'button_margin_right' => 0, 'button_margin_bottom' => 0, 'button_margin_left' => 0,

            'link_text_font_size' => 14, 'link_text_font_weight' => 400, 'link_text_color' => '#000000',
            'link_anchor_font_size' => 14, 'link_anchor_font_weight' => 650, 'link_anchor_color' => '#4f46e5',

            'message_font_size' => 14, 'message_font_weight' => 600, 'message_radius' => 9,
            'success_background' => '#f0fdf4', 'success_text' => '#166534', 'success_border' => '#bbf7d0',
            'error_background' => '#fef2f2', 'error_text' => '#991b1b', 'error_border' => '#fecaca',
        );
    }

    private static function account_style_defaults() {
        return array(
            'account_background' => '#ffffff', 'account_card_background' => '#ffffff',
            'account_text' => '#111827', 'account_muted' => '#64748b', 'account_border' => '#dbe4ff',
            'account_radius' => 16, 'account_padding' => 24, 'account_gap' => 20,
            'account_title_font_size' => 27, 'account_title_color' => '#111827', 'account_heading_font_size' => 21,
            'account_nav_font_size' => 14, 'account_nav_font_weight' => 600,
            'account_nav_background' => '#ffffff', 'account_nav_text' => '#374151',
            'account_nav_active_background' => '#4f46e5', 'account_nav_active_text' => '#ffffff',
        );
    }

    /** Additive style fields may be absent from otherwise complete schema-1 values. */
    private static function optional_value_keys() {
        return array_merge( array( 'button_hover_border_color', 'button_alignment' ), self::account_value_keys() );
    }

    private static function account_value_keys() {
        return array( 'account_background', 'account_card_background', 'account_text', 'account_muted', 'account_border', 'account_radius', 'account_padding', 'account_gap', 'account_title_font_size', 'account_title_color', 'account_heading_font_size', 'account_nav_font_size', 'account_nav_font_weight', 'account_nav_background', 'account_nav_text', 'account_nav_active_background', 'account_nav_active_text' );
    }

    private static function account_appearance_values() {
        $values = array();
        $defaults = self::account_style_defaults();
        foreach ( self::account_value_keys() as $key ) { $values[ $key ] = self::setting( $key, $defaults[ $key ] ); }
        return array_intersect_key( self::sanitize_values( $values ), array_fill_keys( self::account_value_keys(), true ) );
    }

    public static function account_defaults() {
        $values = array_merge( self::defaults(), self::account_style_defaults() );
        $values['label_font_weight'] = 600;
        $values['field_font_size'] = 13;
        $values['field_border_color'] = '#d1d5db';
        $values['button_font_size'] = 13;
        $values['button_font_weight'] = 650;
        $values['button_border_color'] = '#d1d5db';
        foreach ( array( 'top_left', 'top_right', 'bottom_right', 'bottom_left' ) as $corner ) {
            $values[ 'field_radius_' . $corner ] = 9;
            $values[ 'button_radius_' . $corner ] = 8;
        }
        foreach ( array( 'top', 'right', 'bottom', 'left' ) as $side ) {
            $values[ 'field_padding_' . $side ] = in_array( $side, array( 'top', 'bottom' ), true ) ? 9 : 12;
            $values[ 'button_padding_' . $side ] = in_array( $side, array( 'top', 'bottom' ), true ) ? 8 : 15;
        }
        return $values;
    }

    public static function sanitize_values( $raw ) {
        $raw = is_array( $raw ) ? $raw : array();
        $defaults = array_merge( self::defaults(), self::account_style_defaults() );
        $out = $defaults;
        $color_keys = array(
            'accent','main_background','main_text','main_muted','main_border_color','title_color','subtitle_color',
            'label_color','required_color','field_background','field_text','field_border_color','choice_text_color','choice_link_color',
            'choice_box_background','choice_box_border_color','choice_checked_background','choice_check_color',
            'button_background','button_hover_background','button_text','button_hover_text','button_border_color','button_hover_border_color',
            'link_text_color','link_anchor_color','success_background','success_text','success_border','error_background','error_text','error_border',
            'account_background','account_card_background','account_text','account_muted','account_border','account_title_color',
            'account_nav_background','account_nav_text','account_nav_active_background','account_nav_active_text',
        );
        foreach ( $color_keys as $key ) {
            $color = isset( $raw[ $key ] ) && is_scalar( $raw[ $key ] ) ? sanitize_hex_color( (string) $raw[ $key ] ) : '';
            $out[ $key ] = $color ? strtolower( $color ) : $defaults[ $key ];
        }

        $width_unit = self::scalar_or_default( $raw, 'width_unit', $defaults['width_unit'] );
        $out['width_unit'] = '%' === (string) $width_unit ? '%' : 'px';
        $width = absint( self::scalar_or_default( $raw, 'width', $defaults['width'] ) );
        $out['width'] = '%' === $out['width_unit'] ? min( 100, max( 20, $width ) ) : min( 1200, max( 240, $width ) );
        $main_shadow = self::scalar_or_default( $raw, 'main_shadow', $defaults['main_shadow'] );
        $out['main_shadow'] = ! empty( $main_shadow ) && '0' !== (string) $main_shadow ? 1 : 0;
        $heading_align = sanitize_key( (string) self::scalar_or_default( $raw, 'heading_align', $defaults['heading_align'] ) );
        $out['heading_align'] = in_array( $heading_align, array( 'left', 'center', 'right' ), true ) ? $heading_align : $defaults['heading_align'];
        $button_alignment = sanitize_key( (string) self::scalar_or_default( $raw, 'button_alignment', $defaults['button_alignment'] ) );
        $out['button_alignment'] = in_array( $button_alignment, array( 'legacy', 'left', 'center', 'right', 'full' ), true ) ? $button_alignment : $defaults['button_alignment'];
        foreach ( array( 'main_border_style', 'field_border_style', 'button_border_style' ) as $key ) {
            $value = sanitize_key( (string) self::scalar_or_default( $raw, $key, $defaults[ $key ] ) );
            $out[ $key ] = in_array( $value, array( 'solid', 'dashed', 'dotted', 'double', 'none' ), true ) ? $value : $defaults[ $key ];
        }

        $bounds = array(
            'main_border_width' => array( 0, 10 ), 'title_font_size' => array( 12, 64 ), 'title_font_weight' => array( 100, 900 ),
            'subtitle_font_size' => array( 8, 32 ), 'subtitle_font_weight' => array( 100, 900 ),
            'label_font_size' => array( 8, 32 ), 'label_font_weight' => array( 100, 900 ),
            'field_font_size' => array( 8, 32 ), 'field_font_weight' => array( 100, 900 ),
            'choice_text_font_size' => array( 8, 32 ), 'choice_box_size' => array( 14, 32 ),
            'choice_box_border_width' => array( 0, 5 ), 'choice_box_radius' => array( 0, 16 ),
            'button_font_size' => array( 8, 32 ), 'button_font_weight' => array( 100, 900 ), 'button_border_width' => array( 0, 10 ),
            'link_text_font_size' => array( 8, 32 ), 'link_text_font_weight' => array( 100, 900 ),
            'link_anchor_font_size' => array( 8, 32 ), 'link_anchor_font_weight' => array( 100, 900 ),
            'message_font_size' => array( 8, 32 ), 'message_font_weight' => array( 100, 900 ), 'message_radius' => array( 0, 30 ),
            'account_radius' => array( 0, 60 ), 'account_padding' => array( 0, 80 ), 'account_gap' => array( 0, 60 ),
            'account_title_font_size' => array( 12, 64 ), 'account_heading_font_size' => array( 12, 48 ),
            'account_nav_font_size' => array( 10, 28 ), 'account_nav_font_weight' => array( 100, 900 ),
        );
        foreach ( array( 'top_left', 'top_right', 'bottom_right', 'bottom_left' ) as $corner ) {
            foreach ( array( 'main_radius_', 'field_radius_', 'button_radius_' ) as $prefix ) {
                $bounds[ $prefix . $corner ] = array( 0, 50 );
            }
        }
        foreach ( array( 'top', 'right', 'bottom', 'left' ) as $side ) {
            foreach ( array( 'main_padding_', 'label_margin_', 'field_padding_', 'field_margin_', 'button_padding_', 'button_margin_', 'choice_margin_' ) as $prefix ) {
                $bounds[ $prefix . $side ] = array( 0, 'main_padding_' === $prefix ? 100 : 80 );
            }
            $bounds[ 'field_border_width_' . $side ] = array( 0, 10 );
        }
        foreach ( $bounds as $key => $range ) {
            $value = absint( self::scalar_or_default( $raw, $key, $defaults[ $key ] ) );
            $out[ $key ] = min( $range[1], max( $range[0], $value ) );
        }
        // Forms retain their exact value set; absent Account additions must
        // still inherit the older Account settings until explicitly captured.
        foreach ( self::account_value_keys() as $key ) {
            if ( ! array_key_exists( $key, $raw ) ) { unset( $out[ $key ] ); }
        }
        return $out;
    }

    /**
     * Validate a persisted canonical value set before it is allowed to outrank
     * an assignment snapshot. Every store written by this class is complete
     * and already sanitized. Only explicitly additive style fields may be
     * absent in an older schema-1 record; other partial, malformed or
     * out-of-range arrays remain evidence of corruption.
     *
     * Numeric strings are accepted for database/import compatibility, while
     * still requiring their effective value to be inside the canonical bounds.
     * Hex colors are compared case-insensitively because case has no visual
     * meaning. Unknown future keys do not invalidate the known schema.
     *
     * @return array|false Sanitized canonical values, or false when invalid.
     */
    private static function canonical_values( $raw ) {
        if ( ! is_array( $raw ) ) {
            return false;
        }
        $defaults = array_merge( self::defaults(), self::account_style_defaults() );
        $optional = array_fill_keys( self::optional_value_keys(), true );
        foreach ( $defaults as $key => $default ) {
            if ( ! array_key_exists( $key, $raw ) && isset( $optional[ $key ] ) ) {
                continue;
            }
            if ( ! array_key_exists( $key, $raw ) || ! is_scalar( $raw[ $key ] ) ) {
                return false;
            }
        }

        $clean = self::sanitize_values( $raw );
        foreach ( $defaults as $key => $default ) {
            if ( ! array_key_exists( $key, $raw ) && isset( $optional[ $key ] ) ) {
                continue;
            }
            $stored = $raw[ $key ];
            $value = $clean[ $key ];
            if ( is_int( $value ) ) {
                if ( ! is_int( $stored ) && ! ( is_string( $stored ) && preg_match( '/^\d+$/', $stored ) ) ) {
                    return false;
                }
                if ( (int) $stored !== $value ) {
                    return false;
                }
                continue;
            }
            if ( ! is_string( $stored ) ) {
                return false;
            }
            $stored = 0 === strpos( $value, '#' ) ? strtolower( $stored ) : $stored;
            if ( $stored !== $value ) {
                return false;
            }
        }
        return $clean;
    }

    /** Require every original control; additive style fields retain their legacy fallback. */
    private static function complete_value_set( $raw ) {
        if ( ! is_array( $raw ) ) {
            return false;
        }
        $optional = array_fill_keys( self::optional_value_keys(), true );
        foreach ( self::defaults() as $key => $default ) {
            if ( ! array_key_exists( $key, $raw ) && isset( $optional[ $key ] ) ) {
                continue;
            }
            if ( ! array_key_exists( $key, $raw ) || ! is_scalar( $raw[ $key ] ) ) {
                return false;
            }
        }
        return true;
    }

    /**
     * Recover a corrupt template only when every form attached to it carries
     * the same complete canonical snapshot. Conflicting or missing snapshots
     * are intentionally not guessed.
     *
     * @return array|false
     */
    private static function template_snapshot( $raw, $template_id ) {
        $assignments = isset( $raw['assignments'] ) && is_array( $raw['assignments'] ) ? $raw['assignments'] : array();
        $snapshot = false;
        $referenced = false;
        foreach ( $assignments as $assignment ) {
            if ( ! is_array( $assignment )
                || 'template' !== sanitize_key( (string) self::scalar_or_default( $assignment, 'mode', '' ) )
                || $template_id !== self::sanitize_template_id( self::scalar_or_default( $assignment, 'template_id', '' ) ) ) {
                continue;
            }
            $referenced = true;
            $candidate = isset( $assignment['snapshot'] ) ? self::canonical_values( $assignment['snapshot'] ) : false;
            if ( false === $candidate || ( false !== $snapshot && $snapshot !== $candidate ) ) {
                return false;
            }
            $snapshot = $candidate;
        }
        return $referenced ? $snapshot : false;
    }

    private static function has_unrecoverable_template( $raw ) {
        if ( ! is_array( $raw ) ) {
            return false;
        }
        if ( ! isset( $raw['schema'] ) || ! is_scalar( $raw['schema'] ) || self::SCHEMA !== absint( $raw['schema'] ) ) {
            return false;
        }
        if ( empty( $raw['templates'] ) || ! is_array( $raw['templates'] ) ) {
            return true;
        }
        if ( count( $raw['templates'] ) > self::MAX_TEMPLATES ) {
            return true;
        }
        if ( isset( $raw['manager_version'] ) && ( ! is_scalar( $raw['manager_version'] ) || ! in_array( absint( $raw['manager_version'] ), array( 1, self::MANAGER_VERSION ), true ) ) ) { return true; }
        $global_id = isset( $raw['global_template_id'] ) && is_scalar( $raw['global_template_id'] ) ? self::sanitize_template_id( $raw['global_template_id'] ) : '';
        if ( $global_id && ( self::builtin_id( $global_id ) || ! isset( $raw['templates'][ $global_id ] ) || 'forms' !== self::template_type( $raw['templates'][ $global_id ] ) ) ) { return true; }
        foreach ( $raw['templates'] as $id => $template ) {
            $submitted_id = is_scalar( $id ) ? (string) $id : '';
            $id = self::sanitize_template_id( $id );
            if ( '' === $id || $submitted_id !== $id ) {
                return true;
            }
            if ( self::builtin_id( $id ) ) {
                continue;
            }
            if ( ! is_array( $template )
                || ! array_key_exists( 'id', $template )
                || ! is_scalar( $template['id'] )
                || $submitted_id !== (string) $template['id']
                || ! array_key_exists( 'name', $template )
                || ! is_scalar( $template['name'] ) ) {
                return true;
            }
            if ( isset( $template['type'] ) && ! in_array( $template['type'], array( 'forms', 'account' ), true ) ) { return true; }
            $values = is_array( $template ) && isset( $template['values'] ) ? self::canonical_values( $template['values'] ) : false;
            if ( false === $values && false === self::template_snapshot( $raw, $id ) ) {
                return true;
            }
        }
        $assignments = isset( $raw['assignments'] ) && is_array( $raw['assignments'] ) ? $raw['assignments'] : array();
        foreach ( self::surfaces() as $surface ) {
            if ( ! isset( $assignments[ $surface ] ) || ! is_array( $assignments[ $surface ] ) ) {
                return true;
            }
            $assignment = $assignments[ $surface ];
            $mode = sanitize_key( (string) self::scalar_or_default( $assignment, 'mode', '' ) );
            if ( 'popup' === $surface && 'inherit' === $mode ) {
                continue;
            }
            $id = self::sanitize_template_id( self::scalar_or_default( $assignment, 'template_id', '' ) );
            if ( 'template' !== $mode
                || '' === $id
                || ( self::DEFAULT_ID !== $id && ( ! isset( $raw['templates'][ $id ] ) || ! is_array( $raw['templates'][ $id ] ) ) ) ) {
                return true;
            }
            if ( ! isset( $assignment['snapshot'] ) || false === self::canonical_values( $assignment['snapshot'] ) ) {
                return true;
            }
        }
        return false;
    }

    private static function template_record( $id, $name, $values, $builtin = false, $revision = 1, $type = 'forms' ) {
        $id = self::sanitize_template_id( $id );
        $name = self::truncate_text( $name, 80 );
        if ( '' === $name ) {
            $name = __( 'Untitled template', 'hmdia-login-registration' );
        }
        return array(
            'id' => $id,
            'name' => $name,
            'values' => self::sanitize_values( $values ),
            'builtin' => $builtin && self::builtin_id( $id ) ? 1 : 0,
            'type' => 'account' === $type || self::DEFAULT_ACCOUNT_ID === $id ? 'account' : 'forms',
            'revision' => max( 1, absint( is_scalar( $revision ) ? $revision : 1 ) ),
        );
    }

    private static function assignment_record( $template_id, $values, $mode = 'template', $fallback = false ) {
        $template_id = self::sanitize_template_id( $template_id );
        $record = array(
            'mode' => 'inherit' === $mode ? 'inherit' : 'template',
            'template_id' => 'inherit' === $mode ? '' : $template_id,
            'snapshot' => 'inherit' === $mode ? array() : self::sanitize_values( $values ),
        );
        if ( $fallback && 'inherit' !== $mode ) { $record['fallback'] = 1; }
        return $record;
    }

    private static function default_state() {
        $values = self::defaults();
        return array(
            'schema' => self::SCHEMA,
            'revision' => 1,
            'templates' => array(
                self::DEFAULT_ID => self::template_record( self::DEFAULT_ID, __( 'Default Forms template', 'hmdia-login-registration' ), $values, true ),
                self::DEFAULT_ACCOUNT_ID => self::template_record( self::DEFAULT_ACCOUNT_ID, __( 'Default Account template', 'hmdia-login-registration' ), self::account_defaults(), true, 1, 'account' ),
            ),
            'assignments' => array(
                'registration' => self::assignment_record( self::DEFAULT_ID, $values ),
                'login' => self::assignment_record( self::DEFAULT_ID, $values ),
                'popup' => self::assignment_record( '', array(), 'inherit' ),
                'contact' => self::assignment_record( self::DEFAULT_ID, $values ),
                'account' => self::assignment_record( self::DEFAULT_ACCOUNT_ID, self::account_defaults() ),
            ),
        );
    }

    private static function sanitize_state( $raw ) {
        $fallback = self::default_state();
        if ( ! is_array( $raw )
            || ! isset( $raw['schema'] )
            || ! is_scalar( $raw['schema'] )
            || self::SCHEMA !== absint( $raw['schema'] )
            || empty( $raw['templates'] )
            || ! is_array( $raw['templates'] ) ) {
            return self::management_state( $fallback );
        }
        $templates = $fallback['templates'];
        foreach ( array_slice( $raw['templates'], 0, self::MAX_TEMPLATES, true ) as $id => $template ) {
            $id = self::sanitize_template_id( $id );
            if ( '' === $id || self::builtin_id( $id ) || ! is_array( $template ) || count( $templates ) >= self::MAX_TEMPLATES ) {
                continue;
            }
            $name = isset( $template['name'] ) ? $template['name'] : $id;
            $values = isset( $template['values'] ) ? self::canonical_values( $template['values'] ) : false;
            if ( false === $values ) {
                $snapshot = self::template_snapshot( $raw, $id );
                $values = false !== $snapshot ? $snapshot : ( isset( $template['values'] ) ? $template['values'] : array() );
            }
            $templates[ $id ] = self::template_record( $id, $name, $values, false, isset( $template['revision'] ) ? $template['revision'] : 1, self::template_type( $template ) );
        }
        // HMDIA Default is an immutable recovery baseline. Stored/post values
        // never redefine it; administrators duplicate it before customizing.
        $templates[ self::DEFAULT_ID ] = $fallback['templates'][ self::DEFAULT_ID ];
        $assignments = array();
        $raw_assignments = isset( $raw['assignments'] ) && is_array( $raw['assignments'] ) ? $raw['assignments'] : array();
        foreach ( self::surfaces() as $surface ) {
            $assignment = isset( $raw_assignments[ $surface ] ) && is_array( $raw_assignments[ $surface ] ) ? $raw_assignments[ $surface ] : array();
            $mode = sanitize_key( (string) self::scalar_or_default( $assignment, 'mode', 'popup' === $surface ? 'inherit' : 'template' ) );
            if ( 'popup' === $surface && 'inherit' === $mode ) {
                $assignments[ $surface ] = self::assignment_record( '', array(), 'inherit' );
                continue;
            }
            $id = self::sanitize_template_id( self::scalar_or_default( $assignment, 'template_id', self::DEFAULT_ID ) );
            if ( ! isset( $templates[ $id ] ) ) {
                $id = self::DEFAULT_ID;
            }
            $snapshot = isset( $assignment['snapshot'] ) ? self::canonical_values( $assignment['snapshot'] ) : false;
            if ( false === $snapshot ) {
                $snapshot = isset( $templates[ $id ] ) ? $templates[ $id ]['values'] : self::defaults();
            }
            $global_id = isset( $raw['global_template_id'] ) && is_scalar( $raw['global_template_id'] ) ? self::sanitize_template_id( $raw['global_template_id'] ) : '';
            $assignments[ $surface ] = self::assignment_record( $id, $snapshot, 'template', ! empty( $assignment['fallback'] ) && $id === $global_id );
        }
        $state = array(
            'schema' => self::SCHEMA,
            'revision' => max( 1, isset( $raw['revision'] ) && is_scalar( $raw['revision'] ) ? absint( $raw['revision'] ) : 1 ),
            'templates' => $templates,
            'assignments' => $assignments,
        );
        $global_id = isset( $raw['global_template_id'] ) && is_scalar( $raw['global_template_id'] ) ? $raw['global_template_id'] : '';
        return self::management_state( self::separate_account_state( $state, $global_id ), $global_id );
    }

    /** Isolate legacy shared Account styles in memory; reading never writes an option. */
    private static function separate_account_state( $state, $global_id ) {
        $assignment = $state['assignments']['account'];
        $id = $assignment['template_id'];
        $template = $state['templates'][ $id ];
        $values = $template['values'];
        $appearance = self::account_appearance_values();
        foreach ( $appearance as $key => $value ) {
            if ( ! array_key_exists( $key, $values ) ) { $values[ $key ] = $value; }
        }
        if ( 'account' === self::template_type( $template ) ) {
            $state['templates'][ $id ]['values'] = $values;
            $state['assignments']['account'] = self::assignment_record( $id, $values );
            return $state;
        }
        $shared = self::builtin_id( $id ) || $id === $global_id;
        foreach ( $state['assignments'] as $surface => $other ) {
            if ( 'account' !== $surface && 'template' === $other['mode'] && $id === $other['template_id'] ) { $shared = true; }
        }
        if ( $shared ) {
            $base = 'account-split-' . substr( hash( 'sha256', maybe_serialize( array( $id, $values ) ) ), 0, 24 );
            $id = $base;
            for ( $suffix = 2; isset( $state['templates'][ $id ] ) && $suffix <= self::MAX_TEMPLATES; $suffix++ ) { $id = $base . '-' . $suffix; }
            $template = self::template_record( $id, __( 'Current Account template', 'hmdia-login-registration' ), $values, false, 1, 'account' );
        } else {
            $template['values'] = $values;
            $template['type'] = 'account';
        }
        $state['templates'][ $id ] = $template;
        $state['assignments']['account'] = self::assignment_record( $id, $values );
        return $state;
    }

    /** Strip persistence revisions and normalize ordering for no-op checks. */
    private static function semantic_state( $state ) {
        $state = self::sanitize_state( $state );
        $templates = array();
        foreach ( $state['templates'] as $id => $template ) {
            $templates[ $id ] = array(
                'name' => $template['name'],
                'values' => $template['values'],
                'builtin' => ! empty( $template['builtin'] ) ? 1 : 0,
                'type' => self::template_type( $template ),
                'apply_to' => isset( $template['apply_to'] ) ? $template['apply_to'] : array(),
            );
        }
        ksort( $templates, SORT_STRING );
        return array(
            'templates' => $templates,
            'assignments' => $state['assignments'],
            'global_template_id' => $state['global_template_id'],
        );
    }

    private static function same_template_content( $left, $right ) {
        if ( ! is_array( $left ) || ! is_array( $right ) ) {
            return false;
        }
        return array(
            'name' => isset( $left['name'] ) ? $left['name'] : '',
            'values' => isset( $left['values'] ) ? $left['values'] : array(),
            'builtin' => ! empty( $left['builtin'] ) ? 1 : 0,
            'type' => self::template_type( $left ),
            'apply_to' => isset( $left['apply_to'] ) ? $left['apply_to'] : array(),
        ) === array(
            'name' => isset( $right['name'] ) ? $right['name'] : '',
            'values' => isset( $right['values'] ) ? $right['values'] : array(),
            'builtin' => ! empty( $right['builtin'] ) ? 1 : 0,
            'type' => self::template_type( $right ),
            'apply_to' => isset( $right['apply_to'] ) ? $right['apply_to'] : array(),
        );
    }

    /** Read-only state resolution. Missing/corrupt stores are never repaired on frontend requests. */
    public static function state() {
        if ( is_array( self::$cache ) ) {
            return self::$cache;
        }
        $exists = false;
        $raw = self::raw_option( $exists );
        self::$cache = self::sanitize_state( $exists ? $raw : self::legacy_state() );
        self::$cache['base_hash'] = self::source_hash( $raw, $exists );
        return self::$cache;
    }

    public static function install_defaults() {
        $exists = false;
        self::raw_option( $exists );
        if ( $exists ) {
            return;
        }
        add_option( self::OPTION, self::default_state(), '', false );
        self::$cache = null;
    }

    private static function setting( $key, $fallback = '' ) {
        if ( class_exists( 'HMDIA_Registration_Settings' ) ) {
            $value = HMDIA_Registration_Settings::get( $key );
            return null === $value || ! is_scalar( $value ) ? $fallback : $value;
        }
        return $fallback;
    }

    /**
     * Reproduce the legacy CSS brightness(.96) treatment as a stored hover
     * color. New templates can then use the administrator's hover color
     * exactly, without a second browser filter changing it at render time.
     */
    private static function legacy_hover_color( $value ) {
        $value = is_scalar( $value ) ? sanitize_hex_color( (string) $value ) : '';
        if ( ! $value ) {
            return '';
        }
        $hex = ltrim( strtolower( $value ), '#' );
        if ( 3 === strlen( $hex ) ) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }
        $channels = array(
            hexdec( substr( $hex, 0, 2 ) ),
            hexdec( substr( $hex, 2, 2 ) ),
            hexdec( substr( $hex, 4, 2 ) ),
        );
        foreach ( $channels as &$channel ) {
            $channel = min( 255, max( 0, (int) round( $channel * 0.96 ) ) );
        }
        unset( $channel );
        return sprintf( '#%02x%02x%02x', $channels[0], $channels[1], $channels[2] );
    }

    private static function legacy_auth_values( $prefix ) {
        $prefix = 'reg' === $prefix ? 'reg' : 'login';
        $v = self::defaults();
        $unit = '%' === self::setting( $prefix . '_max_width_unit', 'px' ) ? '%' : 'px';
        $v['width_unit'] = $unit;
        $v['width'] = absint( self::setting( $prefix . '_max_width', 460 ) );
        $v['accent'] = self::setting( $prefix . '_primary', '#4f46e5' );
        $v['main_background'] = self::setting( $prefix . '_background', '#ffffff' );
        $v['main_text'] = self::setting( $prefix . '_text', '#111827' );
        $v['main_muted'] = self::setting( $prefix . '_muted', '#6b7280' );
        $v['main_border_color'] = self::setting( $prefix . '_border', '#dbe4ff' );
        $v['main_shadow'] = self::setting( $prefix . '_shadow', 1 ) ? 1 : 0;
        // The legacy headings inherited the form's main Text and Muted
        // colors. Capture that rendered inheritance before those controls
        // become independently editable in a reusable template.
        $v['title_color'] = $v['main_text'];
        $v['subtitle_color'] = $v['main_muted'];
        foreach ( array( 'top_left', 'top_right', 'bottom_right', 'bottom_left' ) as $corner ) {
            $v[ 'main_radius_' . $corner ] = absint( self::setting( $prefix . '_radius_' . $corner, 18 ) );
            $v[ 'field_radius_' . $corner ] = absint( self::setting( $prefix . '_field_radius_' . $corner, 10 ) );
            $v[ 'button_radius_' . $corner ] = absint( self::setting( $prefix . '_button_radius_' . $corner, 10 ) );
        }
        $v['label_font_size'] = absint( self::setting( $prefix . '_label_font_size', 13 ) );
        $v['label_font_weight'] = absint( self::setting( $prefix . '_label_font_weight', 650 ) );
        $v['label_color'] = self::setting( $prefix . '_label_color', $v['main_text'] );
        $v['required_color'] = self::setting( $prefix . '_required_icon_color', '#fd0000' );
        $v['field_background'] = self::setting( $prefix . '_field_background', '#ffffff' );
        $v['field_text'] = self::setting( $prefix . '_field_text', $v['main_text'] );
        $v['field_font_size'] = absint( self::setting( $prefix . '_field_font_size', 15 ) );
        $v['field_border_color'] = self::setting( $prefix . '_field_border_color', $v['main_border_color'] );
        $v['button_background'] = self::setting( $prefix . '_button_background', $v['accent'] );
        $v['button_hover_background'] = self::setting( $prefix . '_button_hover_background', $v['accent'] );
        $v['button_text'] = self::setting( $prefix . '_button_text_color', '#ffffff' );
        $v['button_hover_text'] = self::setting( $prefix . '_button_hover_text_color', '#ffffff' );
        $v['button_border_color'] = $v['button_background'];
        $v['button_font_size'] = absint( self::setting( $prefix . '_button_font_size', 15 ) );
        $v['button_font_weight'] = absint( self::setting( $prefix . '_button_font_weight', 600 ) );
        $v['link_text_font_size'] = absint( self::setting( $prefix . '_link_text_font_size', 14 ) );
        $v['link_text_font_weight'] = absint( self::setting( $prefix . '_link_text_font_weight', 400 ) );
        $v['link_text_color'] = self::setting( $prefix . '_link_text_color', '#000000' );
        $v['link_anchor_font_size'] = absint( self::setting( $prefix . '_link_anchor_font_size', 14 ) );
        $v['link_anchor_font_weight'] = absint( self::setting( $prefix . '_link_anchor_font_weight', 650 ) );
        $v['link_anchor_color'] = self::setting( $prefix . '_link_anchor_color', '#4f46e5' );
        foreach ( array( 'top', 'right', 'bottom', 'left' ) as $side ) {
            $v[ 'label_margin_' . $side ] = absint( self::setting( $prefix . '_label_margin_' . $side, 0 ) );
            $v[ 'field_border_width_' . $side ] = absint( self::setting( $prefix . '_field_border_width_' . $side, 1 ) );
            $v[ 'field_padding_' . $side ] = absint( self::setting( $prefix . '_field_padding_' . $side, in_array( $side, array( 'right', 'left' ), true ) ? 13 : 11 ) );
            $v[ 'field_margin_' . $side ] = absint( self::setting( $prefix . '_field_margin_' . $side, 0 ) );
        }
        $v['button_margin_top'] = absint( self::setting( $prefix . '_button_margin_top', 0 ) );
        $v['button_margin_bottom'] = absint( self::setting( $prefix . '_button_margin_bottom', 0 ) );
        // Legacy auth notices did not declare a weight and rendered at the
        // browser's normal 400. The stock reusable default can remain 600.
        $v['message_font_weight'] = 400;
        if ( 'reg' === $prefix ) {
            $v['choice_text_font_size'] = absint( self::setting( 'reg_terms_text_font_size', 14 ) );
            $v['choice_text_color'] = self::setting( 'reg_terms_text_color', '#000000' );
            $v['choice_link_color'] = self::setting( 'reg_terms_link_color', '#4f46e5' );
            $v['choice_box_size'] = absint( self::setting( 'reg_terms_checkbox_size', 15 ) );
            $v['choice_box_background'] = self::setting( 'reg_terms_checkbox_background', '#ffffff' );
            $v['choice_box_border_color'] = self::setting( 'reg_terms_checkbox_border_color', '#b7bfc9' );
            $v['choice_box_border_width'] = absint( self::setting( 'reg_terms_checkbox_border_width', 1 ) );
            $v['choice_box_radius'] = absint( self::setting( 'reg_terms_checkbox_radius', 3 ) );
            $v['choice_checked_background'] = self::setting( 'reg_terms_checkbox_checked_background', '#4f46e5' );
            $v['choice_check_color'] = self::setting( 'reg_terms_checkbox_check_color', '#ffffff' );
            $v['choice_margin_top'] = absint( self::setting( 'reg_terms_margin_top', 0 ) );
            $v['choice_margin_bottom'] = absint( self::setting( 'reg_terms_margin_bottom', 0 ) );
        } else {
            $v['choice_text_font_size'] = absint( self::setting( 'login_remember_font_size', 14 ) );
            $v['choice_text_color'] = self::setting( 'login_remember_text_color', '#000000' );
            $v['choice_link_color'] = $v['link_anchor_color'];
            $v['choice_box_size'] = absint( self::setting( 'login_remember_checkbox_size', 15 ) );
            $v['choice_box_background'] = self::setting( 'login_remember_checkbox_background', '#ffffff' );
            $v['choice_box_border_color'] = self::setting( 'login_remember_checkbox_border_color', '#cbd5e1' );
            $v['choice_box_border_width'] = absint( self::setting( 'login_remember_checkbox_border_width', 1 ) );
            $v['choice_box_radius'] = absint( self::setting( 'login_remember_checkbox_radius', 3 ) );
            $v['choice_checked_background'] = self::setting( 'login_remember_checkbox_checked_background', '#4f46e5' );
            $v['choice_check_color'] = self::setting( 'login_remember_checkbox_check_color', '#ffffff' );
            $v['choice_margin_top'] = absint( self::setting( 'login_remember_margin_top', 0 ) );
            $v['choice_margin_bottom'] = absint( self::setting( 'login_remember_margin_bottom', 0 ) );
        }
        return self::sanitize_values( $v );
    }

    private static function legacy_contact_values() {
        $defaults = class_exists( 'HMDIA_Registration_Contact_Form' ) ? HMDIA_Registration_Contact_Form::defaults() : array();
        $saved = get_option( 'hmdia_registration_contact_form_settings', array() );
        $saved = is_array( $saved ) ? $saved : array();

        // Contact 2.0.31 rendered these two values by inheritance when their
        // future explicit fields did not exist. Capture the rendered result,
        // not the newer defaults, so an upgrade cannot change custom colors.
        if ( ! array_key_exists( 'label_color', $saved ) && isset( $saved['text'] ) ) {
            $inherited_label = is_scalar( $saved['text'] ) ? sanitize_hex_color( (string) $saved['text'] ) : '';
            if ( $inherited_label ) {
                $defaults['label_color'] = $inherited_label;
            }
        }
        if ( ! array_key_exists( 'button_border', $saved ) && isset( $saved['button_background'] ) ) {
            $inherited_button_border = is_scalar( $saved['button_background'] ) ? sanitize_hex_color( (string) $saved['button_background'] ) : '';
            if ( $inherited_button_border ) {
                $defaults['button_border'] = $inherited_button_border;
            }
        }
        $contact = wp_parse_args( $saved, $defaults );
        $v = self::defaults();
        $map = array(
            'width' => 'max_width', 'width_unit' => 'max_width_unit', 'main_background' => 'background', 'main_text' => 'text', 'main_muted' => 'muted',
            'main_border_width' => 'border_width', 'main_border_color' => 'border',
            'label_font_size' => 'label_font_size', 'label_font_weight' => 'label_font_weight', 'label_color' => 'label_color', 'required_color' => 'required_mark_color',
            'field_background' => 'field_background', 'field_text' => 'field_text', 'field_font_size' => 'field_font_size', 'field_font_weight' => 'field_font_weight',
            'field_border_style' => 'field_border_style', 'field_border_color' => 'field_border',
            'button_background' => 'button_background', 'button_text' => 'button_text', 'button_font_size' => 'button_font_size', 'button_font_weight' => 'button_font_weight',
            'button_border_width' => 'button_border_width', 'button_border_color' => 'button_border',
        );
        foreach ( $map as $target => $source ) {
            if ( array_key_exists( $source, $contact ) ) {
                $v[ $target ] = $contact[ $source ];
            }
        }
        $v['accent'] = isset( $contact['button_background'] ) ? $contact['button_background'] : $v['accent'];
        $v['button_hover_background'] = self::legacy_hover_color( $v['button_background'] );
        $v['button_hover_text'] = self::legacy_hover_color( $v['button_text'] );
        $v['title_font_size'] = 25; $v['title_font_weight'] = 700; $v['title_color'] = $v['main_text'];
        $v['subtitle_font_size'] = 13; $v['subtitle_font_weight'] = 400; $v['subtitle_color'] = $v['main_muted'];
        $v['heading_align'] = 'center';
        $v['main_shadow'] = 1;
        foreach ( array( 'top', 'right', 'bottom', 'left' ) as $side ) {
            foreach ( array( 'padding' => 'main_padding_', 'label_margin' => 'label_margin_', 'field_padding' => 'field_padding_', 'button_padding' => 'button_padding_' ) as $source => $target ) {
                if ( isset( $contact[ $source . '_' . $side ] ) ) {
                    $v[ $target . $side ] = $contact[ $source . '_' . $side ];
                }
            }
            $v[ 'field_border_width_' . $side ] = isset( $contact['field_border_width'] ) ? $contact['field_border_width'] : 1;
        }
        foreach ( array( 'top_left', 'top_right', 'bottom_right', 'bottom_left' ) as $corner ) {
            $v[ 'main_radius_' . $corner ] = isset( $contact['radius'] ) ? $contact['radius'] : 14;
            $v[ 'field_radius_' . $corner ] = isset( $contact['field_radius'] ) ? $contact['field_radius'] : 9;
            $v[ 'button_radius_' . $corner ] = isset( $contact['button_radius'] ) ? $contact['button_radius'] : 10;
        }
        $v['choice_text_font_size'] = $v['field_font_size'];
        $v['choice_text_color'] = $v['field_text'];
        $v['choice_box_size'] = 18;
        $v['choice_box_background'] = '#ffffff';
        $v['choice_box_border_width'] = 1;
        $v['choice_box_border_color'] = $v['field_border_color'];
        $v['choice_box_radius'] = 5;
        $v['choice_checked_background'] = $v['button_background'];
        $v['choice_check_color'] = '#ffffff';
        // These values were fixed in Contact CSS before templates existed.
        $v['button_margin_top'] = 18;
        $v['message_font_size'] = 12;
        $v['message_font_weight'] = 600;
        $v['success_text'] = '#15803d';
        $v['error_text'] = '#b91c1c';
        return self::sanitize_values( $v );
    }

    /**
     * Capture the exact Account Fields & Buttons appearance rendered before
     * Account joined the reusable design library. Account General and
     * Navigation remain independent and therefore are intentionally absent.
     */
    private static function legacy_account_values() {
        $v = self::defaults();

        $v['accent']            = self::setting( 'account_primary', '#4f46e5' );
        $v['label_font_size']   = absint( self::setting( 'account_field_label_font_size', 13 ) );
        $v['label_font_weight'] = absint( self::setting( 'account_field_label_font_weight', 600 ) );
        $v['label_color']       = self::setting( 'account_field_label_color', '#111827' );
        $v['field_font_size']   = absint( self::setting( 'account_field_font_size', 13 ) );
        $v['field_font_weight'] = absint( self::setting( 'account_field_font_weight', 400 ) );
        $v['field_background']  = self::setting( 'account_field_background', '#ffffff' );
        $v['field_text']        = self::setting( 'account_field_text', '#111827' );
        $v['field_border_style']= 'solid';
        $v['field_border_color']= self::setting( 'account_field_border', '#d1d5db' );

        $field_border = absint( self::setting( 'account_field_border_width', 1 ) );
        $field_radius = absint( self::setting( 'account_field_radius', 9 ) );
        foreach ( array( 'top', 'right', 'bottom', 'left' ) as $side ) {
            $v[ 'field_border_width_' . $side ] = $field_border;
            $v[ 'field_margin_' . $side ]       = 0;
            $v[ 'label_margin_' . $side ]       = 0;
        }
        $v['field_padding_top']    = 9;
        $v['field_padding_right']  = 12;
        $v['field_padding_bottom'] = 9;
        $v['field_padding_left']   = 12;
        foreach ( array( 'top_left', 'top_right', 'bottom_right', 'bottom_left' ) as $corner ) {
            $v[ 'field_radius_' . $corner ] = $field_radius;
        }

        $v['button_background']       = self::setting( 'account_primary', '#4f46e5' );
        $v['button_hover_background'] = self::setting( 'account_primary_hover', '#4338ca' );
        $v['button_text']             = self::setting( 'account_primary_text', '#ffffff' );
        // Account previously used the same text color in both states.
        $v['button_hover_text']       = $v['button_text'];
        $v['button_font_size']        = absint( self::setting( 'account_button_font_size', 13 ) );
        $v['button_font_weight']      = absint( self::setting( 'account_button_font_weight', 650 ) );
        $v['button_border_width']     = absint( self::setting( 'account_button_border_width', 0 ) );
        $v['button_border_style']     = 'solid';
        $v['button_border_color']     = self::setting( 'account_button_border_color', '#d1d5db' );
        $button_radius                = absint( self::setting( 'account_button_radius', 8 ) );
        foreach ( array( 'top_left', 'top_right', 'bottom_right', 'bottom_left' ) as $corner ) {
            $v[ 'button_radius_' . $corner ] = $button_radius;
        }
        $v['button_padding_top']    = 8;
        $v['button_padding_right']  = 15;
        $v['button_padding_bottom'] = 8;
        $v['button_padding_left']   = 15;
        foreach ( array( 'top', 'right', 'bottom', 'left' ) as $side ) {
            $v[ 'button_margin_' . $side ] = 0;
        }

        return self::sanitize_values( array_merge( $v, self::account_appearance_values() ) );
    }

    /** Virtual capture also protects an absent library without writing on a read/no-op save. */
    private static function legacy_state() {
        $default = self::defaults();
        $registration = self::legacy_auth_values( 'reg' );
        $login = self::legacy_auth_values( 'login' );
        $contact = self::legacy_contact_values();
        $account = self::legacy_account_values();
        $state = array(
            'schema' => self::SCHEMA, 'revision' => 1,
            'templates' => array(
                self::DEFAULT_ID => self::template_record( self::DEFAULT_ID, __( 'Default Forms template', 'hmdia-login-registration' ), $default, true ),
                'existing-registration' => self::template_record( 'existing-registration', __( 'Existing Registration Design', 'hmdia-login-registration' ), $registration ),
                'existing-login' => self::template_record( 'existing-login', __( 'Existing Login Design', 'hmdia-login-registration' ), $login ),
                'existing-contact' => self::template_record( 'existing-contact', __( 'Existing Contact Design', 'hmdia-login-registration' ), $contact ),
                'current-account-design' => self::template_record( 'current-account-design', __( 'Current Account Design', 'hmdia-login-registration' ), $account ),
            ),
            'assignments' => array(
                'registration' => self::assignment_record( 'existing-registration', $registration ),
                'login' => self::assignment_record( 'existing-login', $login ),
                'popup' => self::assignment_record( '', array(), 'inherit' ),
                'contact' => self::assignment_record( 'existing-contact', $contact ),
                'account' => self::assignment_record( 'current-account-design', $account ),
            ),
        );
        return $state;
    }

    /** One-time upgrade capture; original presentation data is retained before insertion. */
    public static function migrate_existing() {
        $exists = false;
        $raw = self::raw_option( $exists );
        if ( $exists ) { return true; }
        if ( ! self::preserve_original( $raw, false ) ) { return false; }
        $created = add_option( self::OPTION, self::legacy_state(), '', false );
        if ( ! $created && function_exists( 'wp_cache_delete' ) ) {
            // A concurrent request may have won the insert while this request
            // still holds a negative option-cache entry.
            wp_cache_delete( self::OPTION, 'options' );
            wp_cache_delete( 'notoptions', 'options' );
        }
        self::raw_option( $exists );
        if ( $created || $exists ) {
            self::$cache = null;
            return true;
        }
        return false;
    }

    /**
     * Add Account to an existing schema-1 library without rewriting any
     * Registration, Login, Popup or Contact record. The migration is
     * idempotent and verifies persistence before its caller advances Core's
     * schema marker.
     */
    public static function migrate_account_assignment() {
        $result = HMDIA_Registration_Security::with_lock( 'form-design-library:' . get_current_blog_id(), static function () {
            self::refresh_cache();
            return self::migrate_account_assignment_locked();
        } );
        return ! is_wp_error( $result ) && true === $result;
    }

    private static function migrate_account_assignment_locked() {
        $exists = false;
        $raw = self::raw_option( $exists );
        if ( ! $exists ) {
            return self::migrate_existing();
        }
        if ( ! is_array( $raw )
            || ! isset( $raw['schema'] )
            || ! is_scalar( $raw['schema'] )
            || self::SCHEMA !== absint( $raw['schema'] ) ) {
            return false;
        }

        $raw_assignments = isset( $raw['assignments'] ) && is_array( $raw['assignments'] ) ? $raw['assignments'] : array();
        if ( isset( $raw_assignments['account'] ) ) {
            return is_array( $raw_assignments['account'] ) && ! self::has_unrecoverable_template( $raw );
        }

        // Validate the old four-surface state with a temporary, complete
        // Account record. This permits exactly the additive schema-1 upgrade;
        // unrelated corruption remains fail-closed and is never overwritten.
        $probe = $raw;
        if ( ! isset( $probe['assignments'] ) || ! is_array( $probe['assignments'] ) ) {
            return false;
        }
        $probe['templates'][ self::DEFAULT_ACCOUNT_ID ] = self::template_record( self::DEFAULT_ACCOUNT_ID, __( 'Default Account template', 'hmdia-login-registration' ), self::account_defaults(), true, 1, 'account' );
        $probe['assignments']['account'] = self::assignment_record( self::DEFAULT_ACCOUNT_ID, self::account_defaults() );
        if ( self::has_unrecoverable_template( $probe ) ) {
            return false;
        }

        $state  = self::sanitize_state( $probe );
        $values = self::legacy_account_values();
        $template_id = '';
        foreach ( $state['templates'] as $id => $template ) {
            if ( 'account' === self::template_type( $template ) && isset( $template['values'] ) && $values === self::sanitize_values( $template['values'] ) ) {
                $template_id = $id;
                break;
            }
        }

        if ( '' === $template_id ) {
            if ( count( $state['templates'] ) >= self::MAX_TEMPLATES ) {
                return false;
            }
            $base = 'current-account-design';
            $template_id = $base;
            for ( $suffix = 2; isset( $state['templates'][ $template_id ] ) && $suffix <= 99; $suffix++ ) {
                $template_id = $base . '-' . $suffix;
            }
            if ( isset( $state['templates'][ $template_id ] ) ) {
                return false;
            }
            $state['templates'][ $template_id ] = self::template_record(
                $template_id,
                __( 'Current Account Design', 'hmdia-login-registration' ),
                $values,
                false,
                1,
                'account'
            );
        }

        $state['assignments']['account'] = self::assignment_record( $template_id, $values );
        $state['revision'] = max( 1, isset( $raw['revision'] ) && is_scalar( $raw['revision'] ) ? absint( $raw['revision'] ) : 1 ) + 1;
        if ( ! self::preserve_original( $raw, true ) ) { return false; }
        update_option( self::OPTION, $state, false );
        self::$cache = null;

        // update_option() returns false for both no-op and persistence failure.
        // Read back the exact new reference instead of trusting that result.
        $stored = get_option( self::OPTION, false );
        $stored_assignment = is_array( $stored )
            && isset( $stored['assignments']['account'] )
            && is_array( $stored['assignments']['account'] )
            ? $stored['assignments']['account']
            : array();
        return 'template' === ( isset( $stored_assignment['mode'] ) ? $stored_assignment['mode'] : '' )
            && $template_id === self::sanitize_template_id( isset( $stored_assignment['template_id'] ) ? $stored_assignment['template_id'] : '' )
            && ! self::has_unrecoverable_template( $stored );
    }

    public static function set_preview_values( $values ) {
        if ( ! self::complete_value_set( $values ) ) {
            self::$preview_values = null;
            return false;
        }
        self::$preview_values = self::sanitize_values( $values );
        return true;
    }

    public static function clear_preview_values() {
        self::$preview_values = null;
    }

    /** Reconcile Apply to choices without letting a Global fallback replace a specific owner. */
    private static function reconcile_assignments( $current, $templates ) {
        $owners = array();
        $global = '';
        foreach ( $templates as $id => $template ) {
            if ( self::builtin_id( $id ) ) { continue; }
            if ( ! isset( $template['apply_to'] ) || ! self::valid_apply_to( $template['apply_to'], self::template_type( $template ) ) ) {
                return self::error( 'apply_to', __( 'Choose Global or specific forms for each design template.', 'hmdia-login-registration' ) );
            }
            foreach ( $template['apply_to'] as $surface ) {
                if ( 'global' === $surface ) {
                    if ( $global && $global !== $id ) { return self::error( 'apply_conflict', __( 'Choose only one Global design template.', 'hmdia-login-registration' ), 409 ); }
                    $global = $id;
                } else {
                    if ( isset( $owners[ $surface ] ) && $owners[ $surface ] !== $id ) { return self::error( 'apply_conflict', __( 'Each form can have only one specific design template. Review Apply to and try again.', 'hmdia-login-registration' ), 409 ); }
                    $owners[ $surface ] = $id;
                }
            }
        }
        $assignments = array();
        foreach ( self::surfaces() as $surface ) {
            $previous = isset( $current['assignments'][ $surface ] ) ? $current['assignments'][ $surface ] : array();
            $mode = isset( $previous['mode'] ) ? $previous['mode'] : '';
            $previous_id = isset( $previous['template_id'] ) ? $previous['template_id'] : '';
            $fallback = false;
            if ( isset( $owners[ $surface ] ) ) {
                $selected = $owners[ $surface ];
            } elseif ( 'popup' === $surface && ( 'inherit' === $mode || ( self::DEFAULT_ID !== $previous_id && empty( $previous['fallback'] ) ) ) ) {
                // Clearing an explicit Popup assignment restores its existing
                // parent-specific inheritance; an explicit Default stays Default.
                $assignments[ $surface ] = self::assignment_record( '', array(), 'inherit' );
                continue;
            } else {
                $selected = 'account' === $surface ? self::DEFAULT_ACCOUNT_ID : ( $global ? $global : self::DEFAULT_ID );
                $fallback = 'account' !== $surface && '' !== $global;
            }
            $values = $templates[ $selected ]['values'];
            if ( 'template' === $mode && $selected === $previous_id
                && isset( $current['templates'][ $selected ]['values'] )
                && $values === $current['templates'][ $selected ]['values']
                && isset( $previous['snapshot'] ) && false !== self::canonical_values( $previous['snapshot'] ) ) {
                $values = $previous['snapshot'];
            }
            $assignments[ $surface ] = self::assignment_record( $selected, $values, 'template', $fallback );
        }
        return array( 'assignments' => $assignments, 'global_template_id' => $global );
    }

    private static function legacy_for_surface( $surface, $variant = '' ) {
        if ( 'contact' === $surface ) {
            return self::legacy_contact_values();
        }
        if ( 'account' === $surface ) {
            return self::legacy_account_values();
        }
        $prefix = 'registration' === $surface || 'registration' === $variant || 'reg' === $variant ? 'reg' : 'login';
        return self::legacy_auth_values( $prefix );
    }

    private static function surface_values( $surface, $values ) {
        if ( 'account' !== $surface ) { return $values; }
        // The Account shell and navigation formerly lived outside templates.
        // Capture their current values only when an older record omits them.
        return array_merge( self::account_appearance_values(), $values );
    }

    /** Resolve a form's design without ever writing settings. */
    public static function resolve( $surface, $variant = '' ) {
        if ( is_array( self::$preview_values ) ) {
            return self::$preview_values;
        }
        $surface = sanitize_key( (string) $surface );
        $variant = sanitize_key( (string) $variant );
        if ( ! in_array( $surface, self::surfaces(), true ) ) {
            $surface = 'login';
        }
        $raw = get_option( self::OPTION, false );
        if ( ! is_array( $raw )
            || ! isset( $raw['schema'] )
            || self::SCHEMA !== absint( $raw['schema'] )
            || empty( $raw['templates'] )
            || ! is_array( $raw['templates'] )
            || empty( $raw['assignments'] )
            || ! is_array( $raw['assignments'] )
            || empty( $raw['assignments'][ $surface ] )
            || ! is_array( $raw['assignments'][ $surface ] ) ) {
            return self::legacy_for_surface( $surface, $variant );
        }
        $assignment = $raw['assignments'][ $surface ];
        $mode = sanitize_key( (string) self::scalar_or_default( $assignment, 'mode', '' ) );
        if ( 'popup' === $surface ) {
            if ( 'inherit' === $mode ) {
                return self::resolve( in_array( $variant, array( 'registration', 'reg' ), true ) ? 'registration' : 'login' );
            }
        }
        if ( 'template' !== $mode ) {
            return self::legacy_for_surface( $surface, $variant );
        }
        $id = self::sanitize_template_id( self::scalar_or_default( $assignment, 'template_id', '' ) );
        if ( self::DEFAULT_ID === $id ) {
            return self::surface_values( $surface, self::defaults() );
        }
        if ( self::DEFAULT_ACCOUNT_ID === $id && 'account' === $surface ) {
            return self::account_defaults();
        }
        if ( $id && isset( $raw['templates'][ $id ] ) && is_array( $raw['templates'][ $id ] ) && isset( $raw['templates'][ $id ]['values'] ) ) {
            $values = self::canonical_values( $raw['templates'][ $id ]['values'] );
            if ( false !== $values ) {
                return self::surface_values( $surface, $values );
            }
        }
        if ( ! empty( $assignment['snapshot'] ) ) {
            $snapshot = self::canonical_values( $assignment['snapshot'] );
            if ( false !== $snapshot ) {
                return self::surface_values( $surface, $snapshot );
            }
        }
        return self::legacy_for_surface( $surface, $variant );
    }

    /** Build a complete proposed library without changing any option. */
    private static function prepare_posted_state() {
        if ( ! current_user_can( 'manage_options' ) || ! wp_verify_nonce( HMDIA_Registration_Security::nonce_value(), 'sav_save_settings' ) ) {
            return self::error( 'forbidden', __( 'Security verification failed. Refresh the page before changing design templates.', 'hmdia-login-registration' ), 403 );
        }
        $posted = HMDIA_Registration_Security::post_json( 'hmdia_form_design_payload', 524288, 32 );
        if ( null === $posted ) { return null; }
        if ( ! is_array( $posted ) || ! isset( $posted['manager_version'] ) || self::MANAGER_VERSION !== $posted['manager_version'] ) {
            return self::error( 'refresh', __( 'Refresh this page before changing design templates. The editor has been updated.', 'hmdia-login-registration' ), 409 );
        }
        if ( JSON_ERROR_NONE !== json_last_error()
            || ! is_array( $posted )
            || ! isset( $posted['schema'] )
            || ! is_scalar( $posted['schema'] )
            || self::SCHEMA !== absint( $posted['schema'] )
            || ! isset( $posted['templates'] )
            || ! is_array( $posted['templates'] )
            || ! isset( $posted['assignments'] )
            || ! is_array( $posted['assignments'] ) ) {
            return self::error( 'invalid', __( 'The design template request is incomplete or invalid. Refresh the page and try again.', 'hmdia-login-registration' ) );
        }

        // The editor submits one atomic, bounded library. Reject truncated or
        // partially reconstructed states instead of filling missing controls
        // with stock defaults and silently changing a saved design.
        if ( empty( $posted['templates'] )
            || count( $posted['templates'] ) > self::MAX_TEMPLATES
            || ! isset( $posted['templates'][ self::DEFAULT_ID ] )
            || ! is_array( $posted['templates'][ self::DEFAULT_ID ] )
            || ! isset( $posted['templates'][ self::DEFAULT_ACCOUNT_ID ] )
            || ! is_array( $posted['templates'][ self::DEFAULT_ACCOUNT_ID ] ) ) {
            return self::error( 'invalid', __( 'The design template request is incomplete or invalid. Refresh the page and try again.', 'hmdia-login-registration' ) );
        }
        foreach ( $posted['templates'] as $posted_id => $template ) {
            $submitted_id = is_scalar( $posted_id ) ? (string) $posted_id : '';
            $clean_id = self::sanitize_template_id( $posted_id );
            if ( '' === $clean_id
                || $submitted_id !== $clean_id
                || ! is_array( $template )
                || ! array_key_exists( 'id', $template )
                || ! is_scalar( $template['id'] )
                || $submitted_id !== (string) $template['id']
                || ! array_key_exists( 'name', $template )
                || ! is_scalar( $template['name'] )
                || ! isset( $template['type'] )
                || ! in_array( $template['type'], array( 'forms', 'account' ), true )
                || ! isset( $template['values'] )
                || ! self::complete_value_set( $template['values'] )
                || ( ! self::builtin_id( $clean_id ) && ( ! isset( $template['apply_to'] ) || ! self::valid_apply_to( $template['apply_to'], $template['type'] ) ) ) ) {
                return self::error( 'invalid', __( 'The design template request is incomplete or invalid. Refresh the page and try again.', 'hmdia-login-registration' ) );
            }
            if ( 'account' === $template['type'] ) {
                foreach ( self::account_value_keys() as $key ) {
                    if ( ! array_key_exists( $key, $template['values'] ) || ! is_scalar( $template['values'][ $key ] ) ) {
                        return self::error( 'invalid', __( 'The Account design template is incomplete. Refresh the page and try again.', 'hmdia-login-registration' ) );
                    }
                }
            }
        }
        foreach ( self::surfaces() as $surface ) {
            if ( ! array_key_exists( $surface, $posted['assignments'] ) || ! is_array( $posted['assignments'][ $surface ] ) ) {
                return self::error( 'invalid', __( 'The design template request is incomplete or invalid. Refresh the page and try again.', 'hmdia-login-registration' ) );
            }
            $assignment = $posted['assignments'][ $surface ];
            if ( ! array_key_exists( 'mode', $assignment )
                || ! is_scalar( $assignment['mode'] )
                || ! array_key_exists( 'template_id', $assignment )
                || ! is_scalar( $assignment['template_id'] ) ) {
                return self::error( 'invalid', __( 'The design template request is incomplete or invalid. Refresh the page and try again.', 'hmdia-login-registration' ) );
            }
            $mode = sanitize_key( (string) $assignment['mode'] );
            $submitted_id = (string) $assignment['template_id'];
            $template_id = self::sanitize_template_id( $submitted_id );
            if ( 'popup' === $surface && 'inherit' === $mode && '' === $submitted_id ) {
                continue;
            }
            if ( 'template' !== $mode
                || '' === $template_id
                || $submitted_id !== $template_id
                || ! array_key_exists( $template_id, $posted['templates'] )
                || ( 'account' === $surface ? 'account' : 'forms' ) !== self::template_type( $posted['templates'][ $template_id ] ) ) {
                return self::error( 'invalid', __( 'The design template request is incomplete or invalid. Refresh the page and try again.', 'hmdia-login-registration' ) );
            }
        }

        $exists = false;
        $stored = self::raw_option( $exists );
        if ( $exists && ( ! is_array( $stored ) || ! isset( $stored['schema'] ) || ! is_scalar( $stored['schema'] ) || self::SCHEMA !== absint( $stored['schema'] ) || self::has_unrecoverable_template( $stored ) ) ) {
            return self::error( 'recovery', __( 'The saved design library needs review before it can be changed. Existing design data has not been overwritten.', 'hmdia-login-registration' ), 409 );
        }
        $current = self::state();
        if ( ! isset( $posted['base_hash'], $posted['revision'] ) || ! is_string( $posted['base_hash'] ) || ! hash_equals( $current['base_hash'], $posted['base_hash'] )
            || ! is_scalar( $posted['revision'] ) || (string) $current['revision'] !== (string) $posted['revision'] ) {
            return self::error( 'stale', __( 'Design templates changed in another request. Refresh this page before saving again.', 'hmdia-login-registration' ), 409 );
        }
        $raw_templates = isset( $posted['templates'] ) && is_array( $posted['templates'] ) ? $posted['templates'] : array();
        foreach ( $raw_templates as $posted_id => $template ) {
            if ( ! self::builtin_id( $posted_id ) && ! isset( $current['templates'][ $posted_id ] ) && ! self::is_new_template_id( $posted_id ) ) {
                return self::error( 'invalid', __( 'The design template request is incomplete or invalid. Refresh the page and try again.', 'hmdia-login-registration' ) );
            }
            if ( isset( $current['templates'][ $posted_id ] ) && self::template_type( $current['templates'][ $posted_id ] ) !== $template['type'] ) {
                return self::error( 'type', __( 'An Account template cannot be changed into a forms template. Add a template of the required type instead.', 'hmdia-login-registration' ) );
            }
        }
        $templates = array();

        // The browser disables Delete for attached templates. Enforce that
        // contract here too: a crafted or truncated request may not remove a
        // currently attached design. It can be deleted on a later save after
        // the administrator has explicitly reassigned the form.
        $protected_ids = array( self::DEFAULT_ID => true, self::DEFAULT_ACCOUNT_ID => true );
        if ( ! empty( $current['global_template_id'] ) ) { $protected_ids[ $current['global_template_id'] ] = true; }
        foreach ( self::surfaces() as $surface ) {
            $current_assignment = isset( $current['assignments'][ $surface ] ) && is_array( $current['assignments'][ $surface ] ) ? $current['assignments'][ $surface ] : array();
            if ( 'template' !== ( isset( $current_assignment['mode'] ) ? $current_assignment['mode'] : '' ) ) {
                continue;
            }
            $current_id = self::sanitize_template_id( isset( $current_assignment['template_id'] ) ? $current_assignment['template_id'] : '' );
            if ( $current_id && isset( $current['templates'][ $current_id ] ) ) {
                $protected_ids[ $current_id ] = true;
            }
        }
        foreach ( array_keys( $protected_ids ) as $protected_id ) {
            if ( ! isset( $raw_templates[ $protected_id ] ) ) { return self::error( 'attached', __( 'An applied design template cannot be deleted. Remove its Apply to selections and save first.', 'hmdia-login-registration' ), 409 ); }
            if ( isset( $current['templates'][ $protected_id ] ) ) {
                $templates[ $protected_id ] = $current['templates'][ $protected_id ];
            }
        }

        foreach ( $raw_templates as $posted_id => $template ) {
            if ( ! is_array( $template ) ) {
                continue;
            }
            $submitted_id = is_scalar( $posted_id ) ? (string) $posted_id : '';
            $posted_id = self::sanitize_template_id( $posted_id );
            if ( '' === $posted_id || $submitted_id !== $posted_id ) {
                continue;
            }
            if ( self::builtin_id( $posted_id ) ) {
                continue;
            }
            $id = $posted_id && isset( $current['templates'][ $posted_id ] ) ? $posted_id : '';
            if ( '' === $id && self::is_new_template_id( $posted_id ) && ! isset( $templates[ $posted_id ] ) ) {
                // The Settings AJAX response cannot return an ID remap. Keep a
                // narrowly validated client-generated ID stable across saves.
                $id = $posted_id;
            }
            if ( '' === $id ) {
                // AJAX saves cannot return an ID remap. Unknown/reserved IDs
                // are therefore rejected instead of becoming ghost copies.
                continue;
            }
            $name = isset( $template['name'] ) ? self::truncate_text( $template['name'], 80 ) : '';
            if ( '' === $name ) {
                $name = __( 'Untitled template', 'hmdia-login-registration' );
            }
            $values = isset( $template['values'] ) && is_array( $template['values'] ) ? $template['values'] : array();
            // An older editor can omit additive controls, but must not reset
            // a value already customized by a newer editor.
            foreach ( self::optional_value_keys() as $key ) {
                if ( ! array_key_exists( $key, $values ) && isset( $current['templates'][ $id ]['values'][ $key ] ) ) {
                    $values[ $key ] = $current['templates'][ $id ]['values'][ $key ];
                }
            }
            if ( ! isset( $templates[ $id ] ) && count( $templates ) >= self::MAX_TEMPLATES ) {
                continue;
            }
            $candidate = self::template_record( $id, $name, $values, false, 1, $template['type'] );
            $candidate['apply_to'] = in_array( 'global', $template['apply_to'], true ) ? array( 'global' ) : array_values( array_intersect( array_keys( self::surface_labels() ), $template['apply_to'] ) );
            if ( isset( $current['templates'][ $id ] ) ) {
                $old_revision = max( 1, absint( $current['templates'][ $id ]['revision'] ) );
                if ( self::same_template_content( $candidate, $current['templates'][ $id ] ) ) {
                    $candidate['revision'] = $old_revision;
                } else {
                    $candidate['revision'] = $old_revision + 1;
                }
            }
            $templates[ $id ] = $candidate;
        }
        if ( ! isset( $templates[ self::DEFAULT_ID ] ) ) {
            $templates[ self::DEFAULT_ID ] = isset( $current['templates'][ self::DEFAULT_ID ] ) ? $current['templates'][ self::DEFAULT_ID ] : self::default_state()['templates'][ self::DEFAULT_ID ];
        }
        $reconciled = self::reconcile_assignments( $current, $templates );
        if ( is_wp_error( $reconciled ) ) { return $reconciled; }
        $assignments = $reconciled['assignments'];
        // Assignment records are rebuilt only from IDs present in this exact
        // commit, so no dangling reference can be introduced server-side.
        $next = self::management_state( array( 'schema' => self::SCHEMA, 'revision' => absint( $current['revision'] ) + 1, 'templates' => $templates, 'assignments' => $assignments ), $reconciled['global_template_id'] );
        $changed = self::semantic_state( $next ) !== self::semantic_state( $current );
        return array( 'next' => $changed ? $next : $current, 'changed' => $changed, 'expected' => $stored, 'exists' => $exists );
    }

    private static function public_result( $prepared ) {
        if ( null === $prepared || is_wp_error( $prepared ) ) { return $prepared; }
        $state = $prepared['next'];
        if ( $prepared['changed'] ) { $state['base_hash'] = self::source_hash( $state, true ); }
        return array( 'state' => $state, 'revision' => $state['revision'], 'changed' => $prepared['changed'] );
    }

    /** Core calls this before other Settings writes; malformed/stale payloads fail early. */
    public static function validate_posted_state() {
        self::$last_save_result = null;
        self::refresh_cache();
        return self::public_result( self::prepare_posted_state() );
    }

    /** Revalidate under the presentation-only library lock and verify the exact write. */
    public static function commit_posted_state() {
        if ( null === HMDIA_Registration_Security::post_json( 'hmdia_form_design_payload', 524288, 32 ) ) { self::$last_save_result = null; return null; }
        $result = HMDIA_Registration_Security::with_lock( 'form-design-library:' . get_current_blog_id(), static function () {
            self::refresh_cache();
            $prepared = self::prepare_posted_state();
            if ( null === $prepared || is_wp_error( $prepared ) || ! $prepared['changed'] ) { return self::public_result( $prepared ); }
            if ( ! self::preserve_original( $prepared['expected'], $prepared['exists'] ) ) {
                return self::error( 'backup', __( 'The original design library could not be preserved. Refresh the page and try again.', 'hmdia-login-registration' ), 500 );
            }
            $next = $prepared['next'];
            update_option( self::OPTION, $next, false );
            self::refresh_cache();
            $exists = false;
            $stored = self::raw_option( $exists );
            if ( ! $exists || $stored !== $next ) {
                return self::error( 'write', __( 'Design templates could not be saved. Refresh the page and try again.', 'hmdia-login-registration' ), 500 );
            }
            return array( 'state' => self::state(), 'revision' => $next['revision'], 'changed' => true );
        } );
        if ( is_wp_error( $result ) && 0 !== strpos( $result->get_error_code(), 'hmdia_design_' ) ) {
            $result = self::error( 'busy', __( 'Design templates are being updated. Please try saving again.', 'hmdia-login-registration' ), 409 );
        }
        self::$last_save_result = $result;
        return $result;
    }

    public static function last_save_result() { return self::$last_save_result; }

    /** Existing capability/nonce-guarded Settings hook remains presentation-only. */
    public static function save_settings( $core_settings, $core_input, $active_tab ) {
        self::$last_save_result = self::commit_posted_state();
    }

    /** Capture an absent library's legacy appearance before Core clears its presentation keys. */
    public static function preserve_before_reset( $section ) {
        if ( ! in_array( $section, array( 'forms', 'account', 'all' ), true ) ) { return null; }
        if ( ! current_user_can( 'manage_options' ) || ! wp_verify_nonce( HMDIA_Registration_Security::nonce_value(), 'sav_save_settings' ) ) {
            return self::error( 'forbidden', __( 'Security verification failed. Refresh the page before resetting design templates.', 'hmdia-login-registration' ), 403 );
        }
        return HMDIA_Registration_Security::with_lock( 'form-design-library:' . get_current_blog_id(), static function () {
            self::refresh_cache();
            $exists = false;
            $raw = self::raw_option( $exists );
            if ( $exists && ( ! is_array( $raw ) || ! isset( $raw['schema'] ) || ! is_scalar( $raw['schema'] ) || self::SCHEMA !== absint( $raw['schema'] ) || self::has_unrecoverable_template( $raw ) ) ) {
                return self::error( 'recovery', __( 'The saved design library needs review before it can be reset. Existing design data has not been overwritten.', 'hmdia-login-registration' ), 409 );
            }
            return self::preserve_original( $raw, $exists ) ? true : self::error( 'backup', __( 'The original design library could not be preserved. Refresh the page and try again.', 'hmdia-login-registration' ), 500 );
        } );
    }

    public static function reset_settings( $section ) {
        if ( ! in_array( $section, array( 'forms', 'account', 'all' ), true ) ) { return; }
        self::$last_save_result = HMDIA_Registration_Security::with_lock( 'form-design-library:' . get_current_blog_id(), static function () use ( $section ) {
            self::refresh_cache();
            $exists = false;
            $stored = self::raw_option( $exists );
            if ( $exists && ( ! is_array( $stored ) || ! isset( $stored['schema'] ) || ! is_scalar( $stored['schema'] ) || self::SCHEMA !== absint( $stored['schema'] ) || self::has_unrecoverable_template( $stored ) ) ) {
                return self::error( 'recovery', __( 'The saved design library needs review before it can be reset. Existing design data has not been overwritten.', 'hmdia-login-registration' ), 409 );
            }
            $current = self::state();
            $state = $current;
            $values = self::defaults();
            if ( in_array( $section, array( 'forms', 'all' ), true ) ) {
                foreach ( array( 'registration', 'login', 'contact' ) as $surface ) { $state['assignments'][ $surface ] = self::assignment_record( self::DEFAULT_ID, $values ); }
                $state['assignments']['popup'] = self::assignment_record( '', array(), 'inherit' );
            }
            if ( in_array( $section, array( 'account', 'all' ), true ) ) { $state['assignments']['account'] = self::assignment_record( self::DEFAULT_ACCOUNT_ID, self::account_defaults() ); }
            // A reset removes the Global fallback. Unaffected forms retain
            // their materialized styles as explicit custom assignments.
            foreach ( $state['assignments'] as &$assignment ) { unset( $assignment['fallback'] ); }
            unset( $assignment, $state['base_hash'] );
            $state = self::management_state( $state );
            if ( self::semantic_state( $state ) === self::semantic_state( $current ) ) { return array( 'state' => $current, 'revision' => $current['revision'], 'changed' => false ); }
            if ( ! self::preserve_original( $stored, $exists ) ) {
                return self::error( 'backup', __( 'The original design library could not be preserved. Refresh the page and try again.', 'hmdia-login-registration' ), 500 );
            }
            $state['revision'] = absint( $current['revision'] ) + 1;
            update_option( self::OPTION, $state, false );
            self::refresh_cache();
            if ( get_option( self::OPTION, null ) !== $state ) {
                return self::error( 'write', __( 'Design templates could not be reset. Refresh the page and try again.', 'hmdia-login-registration' ), 500 );
            }
            return array( 'state' => self::state(), 'revision' => $state['revision'], 'changed' => true );
        } );
    }

    private static function usage_labels( $state, $template_id ) {
        $labels = array( 'registration' => __( 'Registration', 'hmdia-login-registration' ), 'login' => __( 'Login', 'hmdia-login-registration' ), 'popup' => __( 'Popup', 'hmdia-login-registration' ), 'contact' => __( 'Contact', 'hmdia-login-registration' ), 'account' => __( 'Account', 'hmdia-login-registration' ) );
        $used = array();
        foreach ( $labels as $surface => $label ) {
            $assignment = isset( $state['assignments'][ $surface ] ) ? $state['assignments'][ $surface ] : array();
            if ( 'popup' === $surface && 'inherit' === ( isset( $assignment['mode'] ) ? $assignment['mode'] : '' ) ) {
                $registration = isset( $state['assignments']['registration']['template_id'] ) ? $state['assignments']['registration']['template_id'] : self::DEFAULT_ID;
                $login = isset( $state['assignments']['login']['template_id'] ) ? $state['assignments']['login']['template_id'] : self::DEFAULT_ID;
                if ( $template_id === $registration && $template_id === $login ) {
                    $used[] = $label;
                } elseif ( $template_id === $registration ) {
                    $used[] = __( 'Popup (Registration)', 'hmdia-login-registration' );
                } elseif ( $template_id === $login ) {
                    $used[] = __( 'Popup (Login)', 'hmdia-login-registration' );
                }
                continue;
            }
            if ( 'template' === ( isset( $assignment['mode'] ) ? $assignment['mode'] : '' ) && $template_id === ( isset( $assignment['template_id'] ) ? $assignment['template_id'] : '' ) ) {
                $used[] = $label;
            }
        }
        return $used;
    }

    public static function render_assignment( $surface ) {
        $surface = sanitize_key( (string) $surface );
        $state = self::state();
        $assignment = isset( $state['assignments'][ $surface ] ) ? $state['assignments'][ $surface ] : array();
        $selected = 'popup' === $surface && 'inherit' === ( isset( $assignment['mode'] ) ? $assignment['mode'] : '' ) ? 'inherit' : ( isset( $assignment['template_id'] ) ? $assignment['template_id'] : self::DEFAULT_ID );
        ?>
        <div class="sav-design-assignment-card" data-sav-design-assignment="<?php echo esc_attr( $surface ); ?>">
            <div class="sav-design-assignment-copy">
                <strong class="sav-option-label-line"><span><?php esc_html_e( 'Design template', 'hmdia-login-registration' ); ?></span><?php HMDIA_Registration_Settings::render_info_help( 'design_assignment_' . $surface, __( 'Design template', 'hmdia-login-registration' ), array( 'account' === $surface
                    ? __( 'Choose an Account template for the page, navigation, fields, buttons, links, and messages. Account templates are separate from other forms.', 'hmdia-login-registration' )
                    : __( 'Choose a reusable appearance. Editing a shared template updates every form attached to it.', 'hmdia-login-registration' ) ) ); ?></strong>
            </div>
            <label class="sav-field sav-design-assignment-select"><span><?php esc_html_e( 'Template', 'hmdia-login-registration' ); ?></span>
                <select data-sav-design-assignment-select>
                    <?php if ( 'popup' === $surface ) : ?><option value="inherit" <?php selected( $selected, 'inherit' ); ?>><?php esc_html_e( 'Use Login & Registration templates', 'hmdia-login-registration' ); ?></option><?php endif; ?>
                    <?php foreach ( $state['templates'] as $id => $template ) : if ( ( 'account' === $surface ? 'account' : 'forms' ) !== self::template_type( $template ) ) { continue; } ?><option value="<?php echo esc_attr( $id ); ?>" <?php selected( $selected, $id ); ?>><?php echo esc_html( $template['name'] ); ?></option><?php endforeach; ?>
                </select>
            </label>
            <div class="sav-design-assignment-actions">
                <button type="button" class="button" data-sav-design-edit-assigned><?php esc_html_e( 'Edit template', 'hmdia-login-registration' ); ?></button>
                <button type="button" class="button button-primary" data-sav-design-duplicate-assigned><?php esc_html_e( 'Duplicate and customize', 'hmdia-login-registration' ); ?></button>
            </div>
            <p class="description" data-sav-design-assignment-summary></p>
        </div>
        <?php
    }

    private static function input( $id, $key, $label, $value, $type = 'number', $attributes = array() ) {
        if ( 'color' === $type ) {
            $optional = 'button_hover_border_color' === $key;
            $fallback_color = isset( $attributes['inherit_color'] ) ? sanitize_hex_color( $attributes['inherit_color'] ) : '';
            $color = sanitize_hex_color( $value ) ?: ( $fallback_color ?: '#000000' );
            $input_color = $optional && '' === trim( (string) $value ) ? '' : strtoupper( $color );
            ?><label class="sav-field sav-field-color"<?php if ( 'main_text' === $key ) : ?> data-sav-design-forms-main-text<?php elseif ( 'main_muted' === $key ) : ?> data-sav-design-contact-muted<?php elseif ( 'choice_link_color' === $key ) : ?> data-sav-design-choice-link<?php endif; ?>><span class="sav-option-label-line"><span><?php echo esc_html( $label ); ?></span><?php if ( 'main_text' === $key ) { HMDIA_Registration_Settings::render_info_help( 'design_method_text_' . $id, $label, array( __( 'Sets text on alternate sign-in method buttons in Login and Popup forms. Titles, labels, input text, and links use their own color controls.', 'hmdia-login-registration' ) ) ); } ?></span><span class="sav-hex-color-control" data-sav-hex-color<?php if ( $optional ) : ?> data-sav-color-optional="1" data-sav-color-fallback-key="button_border_color"<?php endif; ?>><button class="sav-hex-color-swatch" type="button" style="--sav-swatch-color:<?php echo esc_attr( $color ); ?>" aria-label="<?php echo esc_attr( $label . ' color. Open color picker.' ); ?>" data-sav-color-swatch></button><input class="sav-hex-color-value" type="text" value="<?php echo esc_attr( $input_color ); ?>"<?php if ( $optional ) : ?> placeholder="<?php esc_attr_e( 'Use border color', 'hmdia-login-registration' ); ?>"<?php endif; ?> maxlength="7" spellcheck="false" autocomplete="off" inputmode="text" aria-label="<?php echo esc_attr( $label . ' HEX value' ); ?>" data-sav-color-value data-sav-design-value="<?php echo esc_attr( $key ); ?>"></span></label><?php
            return;
        }
        ?><label class="sav-field"><span><?php echo esc_html( $label ); ?></span><input type="<?php echo esc_attr( $type ); ?>" value="<?php echo esc_attr( $value ); ?>" <?php foreach ( array( 'min', 'max', 'step' ) as $attribute ) : if ( isset( $attributes[ $attribute ] ) && is_numeric( $attributes[ $attribute ] ) ) : ?><?php echo esc_attr( $attribute ); ?>="<?php echo esc_attr( $attributes[ $attribute ] ); ?>" <?php endif; endforeach; ?> data-sav-design-value="<?php echo esc_attr( $key ); ?>"></label><?php
    }

    private static function select( $id, $key, $label, $value, $options ) {
        ?><label class="sav-field"><span><?php echo esc_html( $label ); ?></span><select data-sav-design-value="<?php echo esc_attr( $key ); ?>"><?php if ( 'button_alignment' === $key && 'legacy' === $value ) : ?><option value="legacy" selected disabled><?php esc_html_e( 'Default (keep current layout)', 'hmdia-login-registration' ); ?></option><?php endif; ?><?php foreach ( $options as $option => $text ) : ?><option value="<?php echo esc_attr( $option ); ?>" <?php selected( $value, $option ); ?>><?php echo esc_html( $text ); ?></option><?php endforeach; ?></select></label><?php
    }

    private static function box( $id, $prefix, $label, $values, $max = 80 ) {
        $vertical_only = in_array( $prefix, array( 'label_margin', 'field_margin', 'choice_margin', 'button_margin' ), true );
        $sides = $vertical_only ? array( 'top' => __( 'Top', 'hmdia-login-registration' ), 'bottom' => __( 'Bottom', 'hmdia-login-registration' ) ) : array( 'top' => 'Top', 'right' => 'Right', 'bottom' => 'Bottom', 'left' => 'Left' );
        ?><div class="sav-box-values-field<?php echo $vertical_only ? ' sav-design-vertical-spacing' : ''; ?>"><span class="sav-box-values-label"><?php echo esc_html( $label ); ?></span><div class="sav-box-values-control"><?php foreach ( $sides as $side => $side_label ) : $key = $prefix . '_' . $side; ?><label><span><?php echo esc_html( $side_label ); ?></span><input type="number" value="<?php echo esc_attr( absint( $values[ $key ] ) ); ?>" min="0" max="<?php echo esc_attr( $max ); ?>" data-sav-design-value="<?php echo esc_attr( $key ); ?>"></label><?php endforeach; ?></div></div><?php
    }

    private static function render_usage_notice( $used ) {
        ?>
        <div class="sav-inline-notice is-info sav-design-template-usage" data-sav-design-usage>
            <span class="dashicons dashicons-info" aria-hidden="true"></span>
            <div><p data-sav-design-usage-copy><?php echo esc_html( $used ? __( 'Applied to:', 'hmdia-login-registration' ) : __( 'Not applied to any forms.', 'hmdia-login-registration' ) ); ?></p><div class="sav-design-usage-badges" data-sav-design-usage-badges<?php echo $used ? '' : ' hidden'; ?>><?php foreach ( $used as $form_name ) : ?><span class="sav-design-usage-badge"><?php echo esc_html( $form_name ); ?></span><?php endforeach; ?></div></div>
        </div>
        <?php
    }

    private static function radii( $id, $prefix, $label, $values ) {
        ?><div class="sav-radius-control"><span class="sav-radius-control-label"><?php echo esc_html( $label ); ?></span><div class="sav-grid four compact sav-control-grid"><?php foreach ( array( 'top_left' => 'Top left', 'top_right' => 'Top right', 'bottom_right' => 'Bottom right', 'bottom_left' => 'Bottom left' ) as $corner => $corner_label ) : self::input( $id, $prefix . '_' . $corner, $corner_label, $values[ $prefix . '_' . $corner ], 'number', array( 'min' => 0, 'max' => 50 ) ); endforeach; ?></div></div><?php
    }

    private static function render_account_groups( $id, $values ) {
        $values = array_merge( self::account_defaults(), $values );
        $groups = array(
            array( __( 'Main section', 'hmdia-login-registration' ), array(
                array( 'account_background', __( 'Account background', 'hmdia-login-registration' ), 'color' ),
                array( 'account_card_background', __( 'Content background', 'hmdia-login-registration' ), 'color' ),
                array( 'account_text', __( 'Section text color', 'hmdia-login-registration' ), 'color' ),
                array( 'account_muted', __( 'Secondary text color', 'hmdia-login-registration' ), 'color' ),
                array( 'account_border', __( 'Border color', 'hmdia-login-registration' ), 'color' ),
                array( 'account_radius', __( 'Border radius (px)', 'hmdia-login-registration' ), 'number', array( 'min' => 0, 'max' => 60 ) ),
                array( 'account_padding', __( 'Outer padding (px)', 'hmdia-login-registration' ), 'number', array( 'min' => 0, 'max' => 80 ) ),
                array( 'account_gap', __( 'Navigation/content gap (px)', 'hmdia-login-registration' ), 'number', array( 'min' => 0, 'max' => 60 ) ),
            ) ),
            array( __( 'Heading', 'hmdia-login-registration' ), array(
                array( 'account_title_font_size', __( 'Title size (px)', 'hmdia-login-registration' ), 'number', array( 'min' => 12, 'max' => 64 ) ),
                array( 'account_title_color', __( 'Title color', 'hmdia-login-registration' ), 'color' ),
                array( 'account_heading_font_size', __( 'Heading font size (px)', 'hmdia-login-registration' ), 'number', array( 'min' => 12, 'max' => 48 ) ),
            ) ),
            array( __( 'Navigation', 'hmdia-login-registration' ), array(
                array( 'account_nav_font_size', __( 'Font size (px)', 'hmdia-login-registration' ), 'number', array( 'min' => 10, 'max' => 28 ) ),
                array( 'account_nav_font_weight', __( 'Font weight', 'hmdia-login-registration' ), 'number', array( 'min' => 100, 'max' => 900, 'step' => 50 ) ),
                array( 'account_nav_background', __( 'Background', 'hmdia-login-registration' ), 'color' ),
                array( 'account_nav_text', __( 'Text color', 'hmdia-login-registration' ), 'color' ),
                array( 'account_nav_active_background', __( 'Active background', 'hmdia-login-registration' ), 'color' ),
                array( 'account_nav_active_text', __( 'Active text', 'hmdia-login-registration' ), 'color' ),
            ) ),
        );
        foreach ( $groups as $group ) {
            ?>
            <details class="sav-contact-appearance-group sav-design-template-accordion" name="sav-design-<?php echo esc_attr( $id ); ?>">
                <summary><h3><?php echo esc_html( $group[0] ); ?></h3></summary>
                <div class="sav-design-template-accordion-body"><div class="sav-grid two compact sav-control-grid">
                    <?php foreach ( $group[1] as $field ) { self::input( $id, $field[0], $field[1], $values[ $field[0] ], $field[2], isset( $field[3] ) ? $field[3] : array() ); } ?>
                </div></div>
            </details>
            <?php
        }
    }

    private static function render_template_editor( $id, $template, $state, $blueprint = false ) {
        $values = self::sanitize_values( $template['values'] );
        $used = $blueprint ? array() : self::usage_labels( $state, $id );
        $builtin = self::builtin_id( $id ) || ! empty( $template['builtin'] );
        $type = self::template_type( $template );
        $apply_to = isset( $template['apply_to'] ) && is_array( $template['apply_to'] ) ? $template['apply_to'] : array();
        $delete_disabled = $builtin || ! empty( $used ) || ! empty( $apply_to );
        if ( $builtin ) {
            ?>
            <article class="sav-design-template-editor-panel is-readonly" data-sav-design-template-panel="<?php echo esc_attr( $id ); ?>" data-sav-design-template-builtin="1" data-sav-design-template-type="<?php echo esc_attr( $type ); ?>" hidden>
                <?php self::render_usage_notice( $used ); ?>
            </article>
            <?php
            return;
        }
        ?>
        <article class="sav-design-template-editor-panel<?php echo $blueprint ? ' is-blueprint' : ''; ?>" data-sav-design-template-panel="<?php echo esc_attr( $id ); ?>" data-sav-design-template-builtin="<?php echo $builtin ? '1' : '0'; ?>" data-sav-design-template-type="<?php echo esc_attr( $type ); ?>" hidden>
            <header class="sav-design-template-editor-header">
                <label class="sav-field"><span><?php esc_html_e( 'Template name', 'hmdia-login-registration' ); ?></span><input type="text" value="<?php echo esc_attr( $template['name'] ); ?>" maxlength="80" data-sav-design-template-name <?php echo $builtin ? 'readonly' : ''; ?>></label>
                <div class="sav-design-template-actions"><button type="button" class="button" data-sav-design-duplicate><?php esc_html_e( 'Duplicate', 'hmdia-login-registration' ); ?></button><button type="button" class="button sav-danger-action" data-sav-design-delete aria-disabled="<?php echo $delete_disabled ? 'true' : 'false'; ?>" <?php disabled( $builtin ); ?>><?php esc_html_e( 'Delete', 'hmdia-login-registration' ); ?></button></div>
            </header>
            <label class="sav-field sav-design-apply-field"><span class="sav-option-label-line"><span><?php esc_html_e( 'Apply to', 'hmdia-login-registration' ); ?></span><?php HMDIA_Registration_Settings::render_info_help( 'design_apply_to_' . $id, __( 'Apply to', 'hmdia-login-registration' ), array( 'account' === $type ? __( 'Select Account to apply this design. Clear Account to restore the Default Account template. Account templates cannot be applied to registration, login, popup, or contact forms. Save settings to apply changes.', 'hmdia-login-registration' ) : __( 'Choose Global or select individual forms. Global is the fallback for forms and does not include Account or replace a specific custom design. Selecting a form moves its specific assignment to this template. Save settings to apply changes.', 'hmdia-login-registration' ) ) ); ?></span><select multiple data-sav-design-apply-to aria-label="<?php echo esc_attr( 'account' === $type ? __( 'Apply template to Account', 'hmdia-login-registration' ) : __( 'Apply template to forms', 'hmdia-login-registration' ) ); ?>"><?php $targets = 'account' === $type ? array( 'account' => __( 'Account', 'hmdia-login-registration' ) ) : array( 'global' => __( 'Global', 'hmdia-login-registration' ), 'registration' => __( 'Registration', 'hmdia-login-registration' ), 'login' => __( 'Login', 'hmdia-login-registration' ), 'popup' => __( 'Popup', 'hmdia-login-registration' ), 'contact' => __( 'Contact', 'hmdia-login-registration' ) ); foreach ( $targets as $surface => $label ) : ?><option value="<?php echo esc_attr( $surface ); ?>" <?php selected( in_array( $surface, $apply_to, true ) ); ?>><?php echo esc_html( $label ); ?></option><?php endforeach; ?></select></label>
            <?php self::render_usage_notice( $used ); ?>
            <div class="sav-contact-appearance-groups sav-design-template-groups">
                <?php if ( 'account' === $type ) : self::render_account_groups( $id, $values ); else : ?>
                <details class="sav-contact-appearance-group sav-design-template-accordion" name="sav-design-<?php echo esc_attr( $id ); ?>"><summary><h3><?php esc_html_e( 'Main section', 'hmdia-login-registration' ); ?></h3></summary><div class="sav-design-template-accordion-body"><div class="sav-grid two compact sav-control-grid"><?php self::input( $id, 'width', 'Width', $values['width'], 'number', array( 'min' => 20, 'max' => 1200 ) ); self::select( $id, 'width_unit', 'Width unit', $values['width_unit'], array( 'px' => 'Pixels (px)', '%' => 'Percentage (%)' ) ); self::input( $id, 'main_background', 'Background color', $values['main_background'], 'color' ); self::input( $id, 'main_text', __( 'Sign-in method text color', 'hmdia-login-registration' ), $values['main_text'], 'color' ); self::input( $id, 'main_muted', __( 'Secondary text & icons', 'hmdia-login-registration' ), $values['main_muted'], 'color' ); self::input( $id, 'main_border_width', 'Border size', $values['main_border_width'], 'number', array( 'min' => 0, 'max' => 10 ) ); self::select( $id, 'main_border_style', 'Border style', $values['main_border_style'], array( 'solid'=>'Solid','dashed'=>'Dashed','dotted'=>'Dotted','double'=>'Double','none'=>'None' ) ); self::input( $id, 'main_border_color', 'Border color', $values['main_border_color'], 'color' ); ?></div><?php self::radii( $id, 'main_radius', 'Border radius', $values ); self::box( $id, 'main_padding', 'Padding', $values, 100 ); ?><label class="sav-toggle-row"><span><strong><?php esc_html_e( 'Shadow', 'hmdia-login-registration' ); ?></strong></span><span class="sav-switch"><input type="checkbox" value="1" <?php checked( $values['main_shadow'] ); ?> data-sav-design-value="main_shadow"><i aria-hidden="true"></i></span></label></div></details>
                <details class="sav-contact-appearance-group sav-design-template-accordion" name="sav-design-<?php echo esc_attr( $id ); ?>"><summary><h3><?php esc_html_e( 'Heading', 'hmdia-login-registration' ); ?></h3></summary><div class="sav-design-template-accordion-body"><div class="sav-grid two compact sav-control-grid"><?php self::input( $id, 'title_font_size', 'Title font size', $values['title_font_size'], 'number', array( 'min' => 12, 'max' => 64 ) ); self::input( $id, 'title_font_weight', 'Title font weight', $values['title_font_weight'], 'number', array( 'min' => 100, 'max' => 900, 'step' => 50 ) ); self::input( $id, 'title_color', 'Title color', $values['title_color'], 'color' ); self::input( $id, 'subtitle_font_size', 'Subtitle font size', $values['subtitle_font_size'], 'number', array( 'min' => 8, 'max' => 32 ) ); self::input( $id, 'subtitle_font_weight', 'Subtitle font weight', $values['subtitle_font_weight'], 'number', array( 'min' => 100, 'max' => 900, 'step' => 50 ) ); self::input( $id, 'subtitle_color', 'Subtitle color', $values['subtitle_color'], 'color' ); self::select( $id, 'heading_align', 'Alignment', $values['heading_align'], array( 'left'=>'Left','center'=>'Center','right'=>'Right' ) ); ?></div></div></details>
                <?php endif; ?>
                <details class="sav-contact-appearance-group sav-design-template-accordion" name="sav-design-<?php echo esc_attr( $id ); ?>"><summary><h3><?php esc_html_e( 'Labels', 'hmdia-login-registration' ); ?></h3></summary><div class="sav-design-template-accordion-body"><div class="sav-grid two compact sav-control-grid"><?php self::input( $id, 'label_font_size', 'Font size', $values['label_font_size'], 'number', array( 'min' => 8, 'max' => 32 ) ); self::input( $id, 'label_font_weight', 'Font weight', $values['label_font_weight'], 'number', array( 'min' => 100, 'max' => 900, 'step' => 50 ) ); self::input( $id, 'label_color', 'Color', $values['label_color'], 'color' ); if ( 'account' !== $type ) { self::input( $id, 'required_color', 'Required mark color', $values['required_color'], 'color' ); } ?></div><?php self::box( $id, 'label_margin', 'Margin', $values ); ?></div></details>
                <details class="sav-contact-appearance-group sav-design-template-accordion" name="sav-design-<?php echo esc_attr( $id ); ?>"><summary><h3><?php esc_html_e( 'Input fields', 'hmdia-login-registration' ); ?></h3></summary><div class="sav-design-template-accordion-body"><div class="sav-grid two compact sav-control-grid"><?php self::input( $id, 'field_font_size', 'Font size', $values['field_font_size'], 'number', array( 'min' => 8, 'max' => 32 ) ); self::input( $id, 'field_font_weight', 'Font weight', $values['field_font_weight'], 'number', array( 'min' => 100, 'max' => 900, 'step' => 50 ) ); self::input( $id, 'field_text', 'Text color', $values['field_text'], 'color' ); self::input( $id, 'field_background', 'Background color', $values['field_background'], 'color' ); self::input( $id, 'field_border_color', 'Border color', $values['field_border_color'], 'color' ); self::select( $id, 'field_border_style', 'Border style', $values['field_border_style'], array( 'solid'=>'Solid','dashed'=>'Dashed','dotted'=>'Dotted','double'=>'Double','none'=>'None' ) ); ?></div><?php self::box( $id, 'field_border_width', 'Border size', $values, 10 ); self::radii( $id, 'field_radius', 'Border radius', $values ); self::box( $id, 'field_padding', 'Padding', $values ); self::box( $id, 'field_margin', 'Margin', $values ); ?></div></details>
                <?php if ( 'account' !== $type ) : ?>
                <details class="sav-contact-appearance-group sav-design-template-accordion" name="sav-design-<?php echo esc_attr( $id ); ?>"><summary><h3><?php esc_html_e( 'Checkboxes & choices', 'hmdia-login-registration' ); ?></h3></summary><div class="sav-design-template-accordion-body"><div class="sav-grid two compact sav-control-grid"><?php self::input( $id, 'choice_text_font_size', 'Font size', $values['choice_text_font_size'], 'number', array( 'min' => 8, 'max' => 32 ) ); self::input( $id, 'choice_text_color', 'Text color', $values['choice_text_color'], 'color' ); self::input( $id, 'choice_link_color', 'Link color', $values['choice_link_color'], 'color' ); self::input( $id, 'choice_box_size', 'Box size', $values['choice_box_size'], 'number', array( 'min' => 14, 'max' => 32 ) ); self::input( $id, 'choice_box_background', 'Background', $values['choice_box_background'], 'color' ); self::input( $id, 'choice_box_border_width', 'Border size', $values['choice_box_border_width'], 'number', array( 'min' => 0, 'max' => 5 ) ); self::input( $id, 'choice_box_border_color', 'Border color', $values['choice_box_border_color'], 'color' ); self::input( $id, 'choice_box_radius', __( 'Checkbox corner radius', 'hmdia-login-registration' ), $values['choice_box_radius'], 'number', array( 'min' => 0, 'max' => 16 ) ); self::input( $id, 'choice_checked_background', 'Checked background', $values['choice_checked_background'], 'color' ); self::input( $id, 'choice_check_color', __( 'Checkmark / indicator color', 'hmdia-login-registration' ), $values['choice_check_color'], 'color' ); ?></div><?php self::box( $id, 'choice_margin', 'Margin', $values ); ?></div></details>
                <?php endif; ?>
                <details class="sav-contact-appearance-group sav-design-template-accordion" name="sav-design-<?php echo esc_attr( $id ); ?>"><summary><h3><?php esc_html_e( 'Submit button', 'hmdia-login-registration' ); ?></h3></summary><div class="sav-design-template-accordion-body"><div class="sav-grid two compact sav-control-grid"><?php self::input( $id, 'button_font_size', 'Font size', $values['button_font_size'], 'number', array( 'min' => 8, 'max' => 32 ) ); self::input( $id, 'button_font_weight', 'Font weight', $values['button_font_weight'], 'number', array( 'min' => 100, 'max' => 900, 'step' => 50 ) ); self::input( $id, 'button_text', 'Text color', $values['button_text'], 'color' ); self::input( $id, 'button_hover_text', 'Hover text color', $values['button_hover_text'], 'color' ); self::input( $id, 'button_background', 'Background color', $values['button_background'], 'color' ); self::input( $id, 'button_hover_background', 'Hover background', $values['button_hover_background'], 'color' ); self::input( $id, 'button_border_width', 'Border size', $values['button_border_width'], 'number', array( 'min' => 0, 'max' => 10 ) ); self::select( $id, 'button_border_style', 'Border style', $values['button_border_style'], array( 'solid'=>'Solid','dashed'=>'Dashed','dotted'=>'Dotted','double'=>'Double','none'=>'None' ) ); self::input( $id, 'button_border_color', 'Border color', $values['button_border_color'], 'color' ); self::input( $id, 'button_hover_border_color', __( 'Hover border color', 'hmdia-login-registration' ), isset( $values['button_hover_border_color'] ) ? $values['button_hover_border_color'] : '', 'color', array( 'inherit_color' => $values['button_border_color'] ) ); self::select( $id, 'button_alignment', __( 'Alignment', 'hmdia-login-registration' ), isset( $values['button_alignment'] ) ? $values['button_alignment'] : 'legacy', array( 'left' => __( 'Left', 'hmdia-login-registration' ), 'center' => __( 'Center', 'hmdia-login-registration' ), 'right' => __( 'Right', 'hmdia-login-registration' ), 'full' => __( 'Full width', 'hmdia-login-registration' ) ) ); ?></div><?php self::radii( $id, 'button_radius', 'Border radius', $values ); self::box( $id, 'button_padding', 'Padding', $values ); self::box( $id, 'button_margin', 'Margin', $values ); ?></div></details>
                <?php if ( 'account' !== $type ) : ?>
                <details class="sav-contact-appearance-group sav-design-template-accordion" name="sav-design-<?php echo esc_attr( $id ); ?>" data-sav-design-links-group>
                    <summary><h3><?php esc_html_e( 'Links', 'hmdia-login-registration' ); ?></h3></summary>
                    <div class="sav-design-template-accordion-body"><div class="sav-grid two compact sav-control-grid">
                        <?php self::input( $id, 'link_text_font_size', 'Text font size', $values['link_text_font_size'], 'number', array( 'min' => 8, 'max' => 32 ) ); self::input( $id, 'link_text_font_weight', 'Text font weight', $values['link_text_font_weight'], 'number', array( 'min' => 100, 'max' => 900, 'step' => 50 ) ); self::input( $id, 'link_text_color', 'Text color', $values['link_text_color'], 'color' ); self::input( $id, 'link_anchor_font_size', 'Link font size', $values['link_anchor_font_size'], 'number', array( 'min' => 8, 'max' => 32 ) ); self::input( $id, 'link_anchor_font_weight', 'Link font weight', $values['link_anchor_font_weight'], 'number', array( 'min' => 100, 'max' => 900, 'step' => 50 ) ); self::input( $id, 'link_anchor_color', 'Link color', $values['link_anchor_color'], 'color' ); ?>
                    </div></div>
                </details>
                <?php endif; ?>
                <details class="sav-contact-appearance-group sav-design-template-accordion" name="sav-design-<?php echo esc_attr( $id ); ?>"><summary><h3><?php esc_html_e( 'Messages', 'hmdia-login-registration' ); ?></h3></summary><div class="sav-design-template-accordion-body"><div class="sav-grid two compact sav-control-grid"><?php self::input( $id, 'message_font_size', 'Font size', $values['message_font_size'], 'number', array( 'min' => 8, 'max' => 32 ) ); self::input( $id, 'message_font_weight', 'Font weight', $values['message_font_weight'], 'number', array( 'min' => 100, 'max' => 900, 'step' => 50 ) ); self::input( $id, 'message_radius', 'Border radius', $values['message_radius'], 'number', array( 'min' => 0, 'max' => 30 ) ); self::input( $id, 'success_background', 'Success background', $values['success_background'], 'color' ); self::input( $id, 'success_text', 'Success text', $values['success_text'], 'color' ); self::input( $id, 'success_border', 'Success border', $values['success_border'], 'color' ); self::input( $id, 'error_background', 'Error background', $values['error_background'], 'color' ); self::input( $id, 'error_text', 'Error text', $values['error_text'], 'color' ); self::input( $id, 'error_border', 'Error border', $values['error_border'], 'color' ); ?></div></div></details>
            </div>
        </article>
        <?php
    }

    private static function preview() {
        $empty_document = '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head><body></body></html>';
        ?>
        <section class="sav-card sav-contact-live-preview sav-design-template-preview">
            <header class="sav-form-preview-toolbar">
                <span class="sav-form-preview-toolbar-title"><?php esc_html_e( 'Preview', 'hmdia-login-registration' ); ?></span>
                <div class="sav-form-preview-meta">
                    <div class="sav-popup-preview-type-toggle" role="group" aria-label="<?php esc_attr_e( 'Preview form', 'hmdia-login-registration' ); ?>">
                        <button type="button" class="active" data-sav-design-preview-type="registration" aria-pressed="true"><span class="dashicons dashicons-admin-users" aria-hidden="true"></span><span><?php esc_html_e( 'Registration', 'hmdia-login-registration' ); ?></span></button>
                        <button type="button" data-sav-design-preview-type="login" aria-pressed="false"><span class="dashicons dashicons-unlock" aria-hidden="true"></span><span><?php esc_html_e( 'Login', 'hmdia-login-registration' ); ?></span></button>
                        <button type="button" data-sav-design-preview-type="account" aria-pressed="false"><span class="dashicons dashicons-id-alt" aria-hidden="true"></span><span><?php esc_html_e( 'Account', 'hmdia-login-registration' ); ?></span></button>
                        <button type="button" data-sav-design-preview-type="popup" aria-pressed="false"><span class="dashicons dashicons-external" aria-hidden="true"></span><span><?php esc_html_e( 'Popup', 'hmdia-login-registration' ); ?></span></button>
                        <button type="button" data-sav-design-preview-type="contact" aria-pressed="false"><span class="dashicons dashicons-email-alt" aria-hidden="true"></span><span><?php esc_html_e( 'Contact', 'hmdia-login-registration' ); ?></span></button>
                    </div>
                    <div class="sav-popup-preview-type-toggle" data-sav-design-popup-variants role="group" aria-label="<?php esc_attr_e( 'Popup form', 'hmdia-login-registration' ); ?>" hidden>
                        <button type="button" class="active" data-sav-design-popup-variant="login" aria-pressed="true"><?php esc_html_e( 'Login', 'hmdia-login-registration' ); ?></button>
                        <button type="button" data-sav-design-popup-variant="registration" aria-pressed="false"><?php esc_html_e( 'Registration', 'hmdia-login-registration' ); ?></button>
                    </div>
                    <div class="sav-design-preview-controls">
                        <div class="sav-design-preview-scale" role="group" aria-label="<?php esc_attr_e( 'Preview scale', 'hmdia-login-registration' ); ?>">
                            <button type="button" data-sav-design-preview-scale="50" aria-pressed="false">50%</button>
                            <button type="button" data-sav-design-preview-scale="75" aria-pressed="false">75%</button>
                            <button type="button" class="active" data-sav-design-preview-scale="100" aria-pressed="true">100%</button>
                        </div>
                        <div class="sav-preview-device-toggle" role="group" aria-label="<?php esc_attr_e( 'Preview device', 'hmdia-login-registration' ); ?>">
                            <button type="button" class="active" data-sav-design-preview-device="desktop" aria-pressed="true" aria-label="<?php esc_attr_e( 'Desktop preview', 'hmdia-login-registration' ); ?>" title="<?php esc_attr_e( 'Desktop preview', 'hmdia-login-registration' ); ?>"><span class="dashicons dashicons-desktop" aria-hidden="true"></span></button>
                            <button type="button" data-sav-design-preview-device="mobile" aria-pressed="false" aria-label="<?php esc_attr_e( 'Mobile preview', 'hmdia-login-registration' ); ?>" title="<?php esc_attr_e( 'Mobile preview', 'hmdia-login-registration' ); ?>"><span class="dashicons dashicons-smartphone" aria-hidden="true"></span></button>
                        </div>
                    </div>
                </div>
            </header>
            <div class="sav-design-preview-stage" data-sav-design-preview-stage>
                <div class="sav-design-live-preview-shell" data-sav-design-live-preview-shell data-preview-prefix="reg" aria-busy="true">
                    <div class="sav-design-live-preview-loading" data-sav-design-live-preview-loading role="status" aria-live="polite"><?php esc_html_e( 'Loading preview…', 'hmdia-login-registration' ); ?></div>
                    <iframe class="sav-design-live-preview-frame" data-sav-design-live-preview-frame data-preview-prefix="reg" title="<?php esc_attr_e( 'Registration form preview', 'hmdia-login-registration' ); ?>" sandbox="allow-scripts" srcdoc="<?php echo esc_attr( $empty_document ); ?>"></iframe>
                </div>
            </div>
        </section>
        <?php
    }

    public static function render_admin_panel() {
        $state = self::state();
        $payload = wp_json_encode( $state );
        if ( ! is_string( $payload ) ) {
            $payload = '{}';
        }
        $i18n = array(
            'global' => __( 'Global', 'hmdia-login-registration' ),
            'selectForms' => __( 'Select forms', 'hmdia-login-registration' ),
            'defaultName' => __( 'Default Forms template', 'hmdia-login-registration' ),
            'accountDefaultName' => __( 'Default Account template', 'hmdia-login-registration' ),
            'accountDefaultEmptyTitle' => __( 'Default Account template is not in use', 'hmdia-login-registration' ),
            'newAccountTemplate' => __( 'New Account template', 'hmdia-login-registration' ),
            'customBadge' => __( 'CUSTOM', 'hmdia-login-registration' ),
            'accountDefaultEmpty' => __( 'A custom Account template is in use. Clear Account in its Apply to field and save settings to restore the default appearance.', 'hmdia-login-registration' ),
            'accountNoPreviewTitle' => __( 'Select Account in Apply to', 'hmdia-login-registration' ),
            'accountNoPreview' => __( 'Select Account in Apply to to preview this design, then save settings to keep the assignment.', 'hmdia-login-registration' ),
            'capacityLimit' => __( 'The design template limit has been reached. Delete an unused custom template before adding another.', 'hmdia-login-registration' ),
            'defaultEmptyTitle' => __( 'Default Forms template is not in use', 'hmdia-login-registration' ),
            'defaultEmpty' => __( 'Every form has a custom design. Select a template to review or change its assignments.', 'hmdia-login-registration' ),
            'noPreviewTitle' => __( 'Choose where to apply this template', 'hmdia-login-registration' ),
            'noPreview' => __( 'Select one or more forms in Apply to to preview this design.', 'hmdia-login-registration' ),
            'untitled' => __( 'Untitled template', 'hmdia-login-registration' ),
            'notAssigned' => __( 'Not assigned', 'hmdia-login-registration' ),
            /* translators: %s: form names. */
            'appliedTo' => __( 'This template is applied to: %s.', 'hmdia-login-registration' ),
            /* translators: %s: template name. */
            'copyOf' => __( 'Copy of %s', 'hmdia-login-registration' ),
            'newTemplate' => __( 'New template', 'hmdia-login-registration' ),
            'appliedToLabel' => __( 'Applied to:', 'hmdia-login-registration' ),
            'notApplied' => __( 'Not applied to any forms.', 'hmdia-login-registration' ),
            'saveBeforeDelete' => __( 'Save assignment changes before deleting this template.', 'hmdia-login-registration' ),
            'removeAssignments' => __( 'Remove the form assignments before deleting this template.', 'hmdia-login-registration' ),
            'deleteTemplate' => __( 'Delete this template', 'hmdia-login-registration' ),
            'deleteInUseTitle' => __( 'This template is still in use', 'hmdia-login-registration' ),
            'deleteInUseCopy' => __( 'You cannot delete this template while it is assigned to forms.', 'hmdia-login-registration' ),
            'deleteAccountInUseCopy' => __( 'You cannot delete this template while it is applied to Account.', 'hmdia-login-registration' ),
            'deleteInUseIntro' => __( 'To delete it:', 'hmdia-login-registration' ),
            'deleteInUseStep1' => __( 'Open Apply to and clear all selected options.', 'hmdia-login-registration' ),
            'deleteAccountStep1' => __( 'Open Apply to and clear Account.', 'hmdia-login-registration' ),
            'deleteInUseStep2' => __( 'Click Save Changes to remove the assignments.', 'hmdia-login-registration' ),
            'deleteInUseStep3' => __( 'After saving, click Delete again.', 'hmdia-login-registration' ),
            'close' => __( 'Close', 'hmdia-login-registration' ),
            'ok' => __( 'OK', 'hmdia-login-registration' ),
            'popupLogin' => __( 'Popup (Login)', 'hmdia-login-registration' ),
            'popupRegistration' => __( 'Popup (Registration)', 'hmdia-login-registration' ),
        );
        ?>
        <section class="sav-form-designer-panel sav-design-templates-panel" data-form-designer-panel="design-templates" hidden>
            <textarea name="hmdia_form_design_payload" data-sav-design-payload hidden><?php echo esc_textarea( $payload ); ?></textarea>
            <div class="sav-design-template-grid" data-sav-design-templates data-sav-design-max-templates="<?php echo esc_attr( self::MAX_TEMPLATES ); ?>" data-sav-design-i18n="<?php echo esc_attr( wp_json_encode( $i18n ) ); ?>">
                <aside class="sav-settings-sidebar sav-design-template-sidebar">
                    <div class="sav-design-template-sidebar-head"><div><strong><?php esc_html_e( 'Design templates', 'hmdia-login-registration' ); ?></strong></div></div>
                    <nav class="sav-form-settings-nav sav-design-template-list" aria-label="<?php esc_attr_e( 'Design templates', 'hmdia-login-registration' ); ?>" data-sav-design-template-list>
                        <?php $first = true; foreach ( $state['templates'] as $id => $template ) : $used = self::usage_labels( $state, $id ); $is_default = self::builtin_id( $id ); ?>
                            <button type="button" class="<?php echo $first ? 'active' : ''; ?>" data-sav-design-template-tab="<?php echo esc_attr( $id ); ?>">
                                <span class="sav-design-template-list-copy"><strong data-sav-design-list-name><?php echo esc_html( $template['name'] ); ?></strong><small><?php echo esc_html( $used ? implode( ', ', $used ) : __( 'Not assigned', 'hmdia-login-registration' ) ); ?></small></span>
                                <em><?php echo esc_html( count( $used ) ); ?></em>
                                <b class="sav-design-template-badge <?php echo $is_default ? 'is-default' : 'is-custom'; ?>"><?php echo esc_html( $is_default ? __( 'DEFAULT', 'hmdia-login-registration' ) : __( 'CUSTOM', 'hmdia-login-registration' ) ); ?></b>
                            </button>
                        <?php $first = false; endforeach; ?>
                    </nav>
                    <div class="sav-design-template-sidebar-actions">
                        <button type="button" class="button button-primary" data-sav-design-add><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span><span><?php esc_html_e( 'Add form template', 'hmdia-login-registration' ); ?></span></button>
                        <button type="button" class="button button-primary" data-sav-design-add-account><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span><span><?php esc_html_e( 'Add Account template', 'hmdia-login-registration' ); ?></span></button>
                    </div>
                </aside>
                <div class="sav-contact-settings-content sav-design-template-editor" data-sav-design-template-editors><?php foreach ( $state['templates'] as $id => $template ) { self::render_template_editor( $id, $template, $state ); } ?><template data-sav-design-template-blueprint><?php self::render_template_editor( '__ID__', self::template_record( 'template-blueprint', __( 'New template', 'hmdia-login-registration' ), self::defaults() ), $state, true ); ?></template><template data-sav-design-account-template-blueprint><?php self::render_template_editor( '__ID__', self::template_record( 'account-template-blueprint', __( 'New Account template', 'hmdia-login-registration' ), self::account_defaults(), false, 1, 'account' ), $state, true ); ?></template></div>
                <?php self::preview(); ?>
            </div>
        </section>
        <?php
    }
}
