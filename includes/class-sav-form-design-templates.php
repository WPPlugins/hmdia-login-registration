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
    const DEFAULT_ID = 'hmdia-default';
    // Keep one migration-safe slot beyond the original 30-template editor
    // limit. An existing site may already use all 30 records when Account is
    // adopted by the reusable library; its current appearance must never be
    // discarded merely to make room for the captured Account design.
    const MAX_TEMPLATES = 31;

    private static $booted = false;
    private static $cache = null;
    private static $preview_values = null;

    /** Every independently assignable presentation surface. */
    private static function surfaces() {
        return array( 'registration', 'login', 'popup', 'contact', 'account' );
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
            'button_radius_top_left' => 10, 'button_radius_top_right' => 10, 'button_radius_bottom_right' => 10, 'button_radius_bottom_left' => 10,
            'button_margin_top' => 0, 'button_margin_right' => 0, 'button_margin_bottom' => 0, 'button_margin_left' => 0,

            'link_text_font_size' => 14, 'link_text_font_weight' => 400, 'link_text_color' => '#000000',
            'link_anchor_font_size' => 14, 'link_anchor_font_weight' => 650, 'link_anchor_color' => '#4f46e5',

            'message_font_size' => 14, 'message_font_weight' => 600, 'message_radius' => 9,
            'success_background' => '#f0fdf4', 'success_text' => '#166534', 'success_border' => '#bbf7d0',
            'error_background' => '#fef2f2', 'error_text' => '#991b1b', 'error_border' => '#fecaca',
        );
    }

    public static function sanitize_values( $raw ) {
        $raw = is_array( $raw ) ? $raw : array();
        $defaults = self::defaults();
        $out = $defaults;
        $color_keys = array(
            'accent','main_background','main_text','main_muted','main_border_color','title_color','subtitle_color',
            'label_color','required_color','field_background','field_text','field_border_color','choice_text_color','choice_link_color',
            'choice_box_background','choice_box_border_color','choice_checked_background','choice_check_color',
            'button_background','button_hover_background','button_text','button_hover_text','button_border_color',
            'link_text_color','link_anchor_color','success_background','success_text','success_border','error_background','error_text','error_border',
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
        return $out;
    }

    /**
     * Validate a persisted canonical value set before it is allowed to outrank
     * an assignment snapshot. Every store written by this class is complete
     * and already sanitized; a partial, malformed or out-of-range array is
     * therefore evidence of corruption rather than a legitimate old format.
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
        $defaults = self::defaults();
        foreach ( $defaults as $key => $default ) {
            if ( ! array_key_exists( $key, $raw ) || ! is_scalar( $raw[ $key ] ) ) {
                return false;
            }
        }

        $clean = self::sanitize_values( $raw );
        foreach ( $defaults as $key => $default ) {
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

    /** A browser commit is one complete state; never default missing controls. */
    private static function complete_value_set( $raw ) {
        if ( ! is_array( $raw ) ) {
            return false;
        }
        foreach ( self::defaults() as $key => $default ) {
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
        foreach ( $raw['templates'] as $id => $template ) {
            $submitted_id = is_scalar( $id ) ? (string) $id : '';
            $id = self::sanitize_template_id( $id );
            if ( '' === $id || $submitted_id !== $id ) {
                return true;
            }
            if ( self::DEFAULT_ID === $id ) {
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

    private static function template_record( $id, $name, $values, $builtin = false, $revision = 1 ) {
        $id = self::sanitize_template_id( $id );
        $name = self::truncate_text( $name, 80 );
        if ( '' === $name ) {
            $name = __( 'Untitled template', 'hmdia-login-registration' );
        }
        return array(
            'id' => $id,
            'name' => $name,
            'values' => self::sanitize_values( $values ),
            'builtin' => $builtin && self::DEFAULT_ID === $id ? 1 : 0,
            'revision' => max( 1, absint( is_scalar( $revision ) ? $revision : 1 ) ),
        );
    }

    private static function assignment_record( $template_id, $values, $mode = 'template' ) {
        $template_id = self::sanitize_template_id( $template_id );
        return array(
            'mode' => 'inherit' === $mode ? 'inherit' : 'template',
            'template_id' => 'inherit' === $mode ? '' : $template_id,
            'snapshot' => 'inherit' === $mode ? array() : self::sanitize_values( $values ),
        );
    }

    private static function default_state() {
        $values = self::defaults();
        return array(
            'schema' => self::SCHEMA,
            'revision' => 1,
            'templates' => array( self::DEFAULT_ID => self::template_record( self::DEFAULT_ID, __( 'HMDIA Default', 'hmdia-login-registration' ), $values, true ) ),
            'assignments' => array(
                'registration' => self::assignment_record( self::DEFAULT_ID, $values ),
                'login' => self::assignment_record( self::DEFAULT_ID, $values ),
                'popup' => self::assignment_record( '', array(), 'inherit' ),
                'contact' => self::assignment_record( self::DEFAULT_ID, $values ),
                'account' => self::assignment_record( self::DEFAULT_ID, $values ),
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
            return $fallback;
        }
        $templates = array( self::DEFAULT_ID => $fallback['templates'][ self::DEFAULT_ID ] );
        foreach ( array_slice( $raw['templates'], 0, self::MAX_TEMPLATES, true ) as $id => $template ) {
            $id = self::sanitize_template_id( $id );
            if ( '' === $id || self::DEFAULT_ID === $id || ! is_array( $template ) || count( $templates ) >= self::MAX_TEMPLATES ) {
                continue;
            }
            $name = isset( $template['name'] ) ? $template['name'] : $id;
            $values = isset( $template['values'] ) ? self::canonical_values( $template['values'] ) : false;
            if ( false === $values ) {
                $snapshot = self::template_snapshot( $raw, $id );
                $values = false !== $snapshot ? $snapshot : ( isset( $template['values'] ) ? $template['values'] : array() );
            }
            $templates[ $id ] = self::template_record( $id, $name, $values, self::DEFAULT_ID === $id, isset( $template['revision'] ) ? $template['revision'] : 1 );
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
            $assignments[ $surface ] = self::assignment_record( $id, $snapshot );
        }
        return array(
            'schema' => self::SCHEMA,
            'revision' => max( 1, isset( $raw['revision'] ) && is_scalar( $raw['revision'] ) ? absint( $raw['revision'] ) : 1 ),
            'templates' => $templates,
            'assignments' => $assignments,
        );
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
            );
        }
        ksort( $templates, SORT_STRING );
        return array(
            'templates' => $templates,
            'assignments' => $state['assignments'],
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
        ) === array(
            'name' => isset( $right['name'] ) ? $right['name'] : '',
            'values' => isset( $right['values'] ) ? $right['values'] : array(),
            'builtin' => ! empty( $right['builtin'] ) ? 1 : 0,
        );
    }

    /** Read-only state resolution. Missing/corrupt stores are never repaired on frontend requests. */
    public static function state() {
        if ( is_array( self::$cache ) ) {
            return self::$cache;
        }
        $raw = get_option( self::OPTION, false );
        self::$cache = self::sanitize_state( $raw );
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

        return self::sanitize_values( $v );
    }

    /** One-time upgrade capture; returns false only when persistence failed. */
    public static function migrate_existing() {
        $exists = false;
        self::raw_option( $exists );
        if ( $exists ) {
            return true;
        }
        $default = self::defaults();
        $registration = self::legacy_auth_values( 'reg' );
        $login = self::legacy_auth_values( 'login' );
        $contact = self::legacy_contact_values();
        $account = self::legacy_account_values();
        $state = array(
            'schema' => self::SCHEMA, 'revision' => 1,
            'templates' => array(
                self::DEFAULT_ID => self::template_record( self::DEFAULT_ID, __( 'HMDIA Default', 'hmdia-login-registration' ), $default, true ),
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
        $created = add_option( self::OPTION, $state, '', false );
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
        $probe['assignments']['account'] = self::assignment_record( self::DEFAULT_ID, self::defaults() );
        if ( self::has_unrecoverable_template( $probe ) ) {
            return false;
        }

        $state  = self::sanitize_state( $probe );
        $values = self::legacy_account_values();
        $template_id = '';
        foreach ( $state['templates'] as $id => $template ) {
            if ( isset( $template['values'] ) && $values === self::sanitize_values( $template['values'] ) ) {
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
                $values
            );
        }

        $state['assignments']['account'] = self::assignment_record( $template_id, $values );
        $state['revision'] = max( 1, isset( $raw['revision'] ) && is_scalar( $raw['revision'] ) ? absint( $raw['revision'] ) : 1 ) + 1;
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
            return self::defaults();
        }
        if ( $id && isset( $raw['templates'][ $id ] ) && is_array( $raw['templates'][ $id ] ) && isset( $raw['templates'][ $id ]['values'] ) ) {
            $values = self::canonical_values( $raw['templates'][ $id ]['values'] );
            if ( false !== $values ) {
                return $values;
            }
        }
        if ( ! empty( $assignment['snapshot'] ) ) {
            $snapshot = self::canonical_values( $assignment['snapshot'] );
            if ( false !== $snapshot ) {
                return $snapshot;
            }
        }
        return self::legacy_for_surface( $surface, $variant );
    }

    /** Save the complete editor state only from Core's capability/nonce checked form. */
    public static function save_settings( $core_settings, $core_input, $active_tab ) {
        if ( ! current_user_can( 'manage_options' ) || ! wp_verify_nonce( HMDIA_Registration_Security::nonce_value(), 'sav_save_settings' ) ) {
            return;
        }
        $posted = HMDIA_Registration_Security::post_json( 'hmdia_form_design_payload', 524288, 32 );
        if ( null === $posted ) {
            return;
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
            return;
        }

        // The editor submits one atomic, bounded library. Reject truncated or
        // partially reconstructed states instead of filling missing controls
        // with stock defaults and silently changing a saved design.
        if ( empty( $posted['templates'] )
            || count( $posted['templates'] ) > self::MAX_TEMPLATES
            || ! isset( $posted['templates'][ self::DEFAULT_ID ] )
            || ! is_array( $posted['templates'][ self::DEFAULT_ID ] ) ) {
            return;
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
                || ! isset( $template['values'] )
                || ! self::complete_value_set( $template['values'] ) ) {
                return;
            }
        }
        foreach ( self::surfaces() as $surface ) {
            if ( ! array_key_exists( $surface, $posted['assignments'] ) || ! is_array( $posted['assignments'][ $surface ] ) ) {
                return;
            }
            $assignment = $posted['assignments'][ $surface ];
            if ( ! array_key_exists( 'mode', $assignment )
                || ! is_scalar( $assignment['mode'] )
                || ! array_key_exists( 'template_id', $assignment )
                || ! is_scalar( $assignment['template_id'] ) ) {
                return;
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
                || ! array_key_exists( $template_id, $posted['templates'] ) ) {
                return;
            }
        }

        // Never let an older plugin build rewrite a newer store format.
        $stored = get_option( self::OPTION, false );
        if ( is_array( $stored ) && isset( $stored['schema'] ) && is_scalar( $stored['schema'] ) && absint( $stored['schema'] ) > self::SCHEMA ) {
            return;
        }
        if ( self::has_unrecoverable_template( $stored ) ) {
            return;
        }
        $current = self::state();
        $raw_templates = isset( $posted['templates'] ) && is_array( $posted['templates'] ) ? $posted['templates'] : array();
        foreach ( $raw_templates as $posted_id => $template ) {
            if ( self::DEFAULT_ID !== $posted_id && ! isset( $current['templates'][ $posted_id ] ) && ! self::is_new_template_id( $posted_id ) ) {
                return;
            }
        }
        $templates = array();
        $id_map = array();
        $changed_template_ids = array();

        // The browser disables Delete for attached templates. Enforce that
        // contract here too: a crafted or truncated request may not remove a
        // currently attached design. It can be deleted on a later save after
        // the administrator has explicitly reassigned the form.
        $protected_ids = array( self::DEFAULT_ID => true );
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
            if ( self::DEFAULT_ID === $posted_id ) {
                $id_map[ $posted_id ] = self::DEFAULT_ID;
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
            $id_map[ $posted_id ] = $id;
            $name = isset( $template['name'] ) ? self::truncate_text( $template['name'], 80 ) : '';
            if ( '' === $name ) {
                $name = __( 'Untitled template', 'hmdia-login-registration' );
            }
            $values = isset( $template['values'] ) && is_array( $template['values'] ) ? $template['values'] : array();
            if ( ! isset( $templates[ $id ] ) && count( $templates ) >= self::MAX_TEMPLATES ) {
                continue;
            }
            $candidate = self::template_record( $id, $name, $values, false, 1 );
            if ( isset( $current['templates'][ $id ] ) ) {
                $old_revision = max( 1, absint( $current['templates'][ $id ]['revision'] ) );
                if ( self::same_template_content( $candidate, $current['templates'][ $id ] ) ) {
                    $candidate['revision'] = $old_revision;
                } else {
                    $candidate['revision'] = $old_revision + 1;
                    $changed_template_ids[ $id ] = true;
                }
            } else {
                $changed_template_ids[ $id ] = true;
            }
            $templates[ $id ] = $candidate;
        }
        if ( ! isset( $templates[ self::DEFAULT_ID ] ) ) {
            $templates[ self::DEFAULT_ID ] = isset( $current['templates'][ self::DEFAULT_ID ] ) ? $current['templates'][ self::DEFAULT_ID ] : self::default_state()['templates'][ self::DEFAULT_ID ];
        }
        $raw_assignments = isset( $posted['assignments'] ) && is_array( $posted['assignments'] ) ? $posted['assignments'] : array();
        $assignments = array();
        foreach ( self::surfaces() as $surface ) {
            $submitted_assignment = isset( $raw_assignments[ $surface ] ) ? $raw_assignments[ $surface ] : null;
            $has_submitted_assignment = is_scalar( $submitted_assignment ) || is_array( $submitted_assignment );
            if ( is_array( $submitted_assignment ) ) {
                $submitted_mode = sanitize_key( (string) self::scalar_or_default( $submitted_assignment, 'mode', 'template' ) );
                $selected = self::sanitize_template_id( self::scalar_or_default( $submitted_assignment, 'template_id', '' ) );
            } else {
                $selected = is_scalar( $submitted_assignment ) ? sanitize_key( (string) $submitted_assignment ) : '';
                $submitted_mode = 'popup' === $surface && 'inherit' === $selected ? 'inherit' : 'template';
            }
            if ( 'popup' === $surface && 'inherit' === $submitted_mode ) {
                $assignments[ $surface ] = self::assignment_record( '', array(), 'inherit' );
                continue;
            }
            if ( isset( $id_map[ $selected ] ) ) {
                $selected = $id_map[ $selected ];
            }
            if ( ! isset( $templates[ $selected ] ) ) {
                $current_assignment = isset( $current['assignments'][ $surface ] ) && is_array( $current['assignments'][ $surface ] ) ? $current['assignments'][ $surface ] : array();
                if ( 'popup' === $surface && ! $has_submitted_assignment && 'inherit' === ( isset( $current_assignment['mode'] ) ? $current_assignment['mode'] : '' ) ) {
                    $assignments[ $surface ] = self::assignment_record( '', array(), 'inherit' );
                    continue;
                }
                $current_id = self::sanitize_template_id( isset( $current_assignment['template_id'] ) ? $current_assignment['template_id'] : '' );
                $selected = $current_id && isset( $templates[ $current_id ] ) ? $current_id : self::DEFAULT_ID;
            }
            $current_assignment = isset( $current['assignments'][ $surface ] ) && is_array( $current['assignments'][ $surface ] ) ? $current['assignments'][ $surface ] : array();
            $current_mode = isset( $current_assignment['mode'] ) ? $current_assignment['mode'] : '';
            $current_id = self::sanitize_template_id( isset( $current_assignment['template_id'] ) ? $current_assignment['template_id'] : '' );
            if ( 'template' === $current_mode && $selected === $current_id && empty( $changed_template_ids[ $selected ] ) ) {
                $snapshot = isset( $current_assignment['snapshot'] ) && is_array( $current_assignment['snapshot'] ) ? $current_assignment['snapshot'] : $templates[ $selected ]['values'];
            } else {
                $snapshot = $templates[ $selected ]['values'];
            }
            $assignments[ $surface ] = self::assignment_record( $selected, $snapshot );
        }

        // Assignment records are rebuilt only from IDs present in this exact
        // commit, so no dangling reference can be introduced server-side.
        $next = array( 'schema' => self::SCHEMA, 'revision' => absint( $current['revision'] ) + 1, 'templates' => $templates, 'assignments' => $assignments );
        if ( self::semantic_state( $next ) === self::semantic_state( $current ) ) {
            // In particular, do not materialize a missing/corrupt option just
            // because another Settings section submitted the hidden payload.
            return;
        }
        update_option( self::OPTION, $next, false );
        self::$cache = null;
    }

    public static function reset_settings( $section ) {
        if ( ! in_array( $section, array( 'forms', 'account', 'all' ), true ) ) {
            return;
        }
        $stored = get_option( self::OPTION, false );
        if ( is_array( $stored ) && isset( $stored['schema'] ) && is_scalar( $stored['schema'] ) && absint( $stored['schema'] ) > self::SCHEMA ) {
            return;
        }
        if ( self::has_unrecoverable_template( $stored ) ) {
            return;
        }
        $state = self::state();
        if ( ! isset( $state['templates'][ self::DEFAULT_ID ] ) ) {
            return;
        }
        $values = $state['templates'][ self::DEFAULT_ID ]['values'];
        if ( in_array( $section, array( 'forms', 'all' ), true ) ) {
            foreach ( array( 'registration', 'login', 'contact' ) as $surface ) {
                $state['assignments'][ $surface ] = self::assignment_record( self::DEFAULT_ID, $values );
            }
            $state['assignments']['popup'] = self::assignment_record( '', array(), 'inherit' );
        }
        if ( in_array( $section, array( 'account', 'all' ), true ) ) {
            $state['assignments']['account'] = self::assignment_record( self::DEFAULT_ID, $values );
        }
        $state['revision'] = absint( $state['revision'] ) + 1;
        update_option( self::OPTION, $state, false );
        self::$cache = null;
    }

    private static function usage_labels( $state, $template_id ) {
        $labels = array( 'registration' => __( 'Registration', 'hmdia-login-registration' ), 'login' => __( 'Login', 'hmdia-login-registration' ), 'popup' => __( 'Popup', 'hmdia-login-registration' ), 'contact' => __( 'Contact', 'hmdia-login-registration' ), 'account' => __( 'Account', 'hmdia-login-registration' ) );
        $used = array();
        foreach ( $labels as $surface => $label ) {
            $assignment = isset( $state['assignments'][ $surface ] ) ? $state['assignments'][ $surface ] : array();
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
                    ? __( 'Choose a reusable style for Account labels, fields, and primary buttons. General and Navigation remain independent.', 'hmdia-login-registration' )
                    : __( 'Choose a reusable appearance. Editing a shared template updates every form attached to it.', 'hmdia-login-registration' ) ) ); ?></strong>
            </div>
            <label class="sav-field sav-design-assignment-select"><span><?php esc_html_e( 'Template', 'hmdia-login-registration' ); ?></span>
                <select data-sav-design-assignment-select>
                    <?php if ( 'popup' === $surface ) : ?><option value="inherit" <?php selected( $selected, 'inherit' ); ?>><?php esc_html_e( 'Use Login & Registration templates', 'hmdia-login-registration' ); ?></option><?php endif; ?>
                    <?php foreach ( $state['templates'] as $id => $template ) : ?><option value="<?php echo esc_attr( $id ); ?>" <?php selected( $selected, $id ); ?>><?php echo esc_html( $template['name'] ); ?></option><?php endforeach; ?>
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
            $color = sanitize_hex_color( $value ) ?: '#000000';
            ?><label class="sav-field sav-field-color"><span class="sav-option-label-line"><span><?php echo esc_html( $label ); ?></span></span><span class="sav-hex-color-control" data-sav-hex-color><button class="sav-hex-color-swatch" type="button" style="--sav-swatch-color:<?php echo esc_attr( $color ); ?>" aria-label="<?php echo esc_attr( $label . ' color. Open color picker.' ); ?>" data-sav-color-swatch></button><input class="sav-hex-color-value" type="text" value="<?php echo esc_attr( strtoupper( $color ) ); ?>" maxlength="7" spellcheck="false" autocomplete="off" inputmode="text" aria-label="<?php echo esc_attr( $label . ' HEX value' ); ?>" data-sav-color-value data-sav-design-value="<?php echo esc_attr( $key ); ?>"></span></label><?php
            return;
        }
        ?><label class="sav-field"><span><?php echo esc_html( $label ); ?></span><input type="<?php echo esc_attr( $type ); ?>" value="<?php echo esc_attr( $value ); ?>" <?php foreach ( array( 'min', 'max', 'step' ) as $attribute ) : if ( isset( $attributes[ $attribute ] ) && is_numeric( $attributes[ $attribute ] ) ) : ?><?php echo esc_attr( $attribute ); ?>="<?php echo esc_attr( $attributes[ $attribute ] ); ?>" <?php endif; endforeach; ?> data-sav-design-value="<?php echo esc_attr( $key ); ?>"></label><?php
    }

    private static function select( $id, $key, $label, $value, $options ) {
        ?><label class="sav-field"><span><?php echo esc_html( $label ); ?></span><select data-sav-design-value="<?php echo esc_attr( $key ); ?>"><?php foreach ( $options as $option => $text ) : ?><option value="<?php echo esc_attr( $option ); ?>" <?php selected( $value, $option ); ?>><?php echo esc_html( $text ); ?></option><?php endforeach; ?></select></label><?php
    }

    private static function box( $id, $prefix, $label, $values, $max = 80 ) {
        ?><div class="sav-box-values-field"><span class="sav-box-values-label"><?php echo esc_html( $label ); ?></span><div class="sav-box-values-control"><?php foreach ( array( 'top' => 'Top', 'right' => 'Right', 'bottom' => 'Bottom', 'left' => 'Left' ) as $side => $side_label ) : $key = $prefix . '_' . $side; ?><label><span><?php echo esc_html( $side_label ); ?></span><input type="number" value="<?php echo esc_attr( absint( $values[ $key ] ) ); ?>" min="0" max="<?php echo esc_attr( $max ); ?>" data-sav-design-value="<?php echo esc_attr( $key ); ?>"></label><?php endforeach; ?></div></div><?php
    }

    private static function radii( $id, $prefix, $label, $values ) {
        ?><div class="sav-radius-control"><span class="sav-radius-control-label"><?php echo esc_html( $label ); ?></span><div class="sav-grid four compact sav-control-grid"><?php foreach ( array( 'top_left' => 'Top left', 'top_right' => 'Top right', 'bottom_right' => 'Bottom right', 'bottom_left' => 'Bottom left' ) as $corner => $corner_label ) : self::input( $id, $prefix . '_' . $corner, $corner_label, $values[ $prefix . '_' . $corner ], 'number', array( 'min' => 0, 'max' => 50 ) ); endforeach; ?></div></div><?php
    }

    private static function render_template_editor( $id, $template, $state, $blueprint = false ) {
        $values = self::sanitize_values( $template['values'] );
        $used = $blueprint ? array() : self::usage_labels( $state, $id );
        $builtin = self::DEFAULT_ID === $id || ! empty( $template['builtin'] );
        $delete_disabled = $builtin || ! empty( $used );
        ?>
        <article class="sav-design-template-editor-panel<?php echo $blueprint ? ' is-blueprint' : ''; ?>" data-sav-design-template-panel="<?php echo esc_attr( $id ); ?>" data-sav-design-template-builtin="<?php echo $builtin ? '1' : '0'; ?>" hidden>
            <header class="sav-design-template-editor-header">
                <label class="sav-field"><span><?php esc_html_e( 'Template name', 'hmdia-login-registration' ); ?></span><input type="text" value="<?php echo esc_attr( $template['name'] ); ?>" maxlength="80" data-sav-design-template-name <?php echo $builtin ? 'readonly' : ''; ?>></label>
                <div class="sav-design-template-actions"><button type="button" class="button" data-sav-design-duplicate><?php esc_html_e( 'Duplicate', 'hmdia-login-registration' ); ?></button><button type="button" class="button sav-danger-action" data-sav-design-delete <?php disabled( $delete_disabled ); ?>><?php esc_html_e( 'Delete', 'hmdia-login-registration' ); ?></button></div>
            </header>
            <div class="sav-inline-notice sav-design-template-usage <?php echo count( $used ) > 1 ? 'is-warning' : 'is-info'; ?>" data-sav-design-usage><span class="dashicons <?php echo count( $used ) > 1 ? 'dashicons-warning' : 'dashicons-info-outline'; ?>" aria-hidden="true"></span><div><strong><?php echo esc_html( count( $used ) > 1 ? __( 'Shared template', 'hmdia-login-registration' ) : __( 'Template usage', 'hmdia-login-registration' ) ); ?></strong><p><?php echo esc_html( $used ? sprintf( /* translators: 1: implode , , used. */ __( 'Used by: %s. Changes update every attached form.', 'hmdia-login-registration' ), implode( ', ', $used ) ) : __( 'This template is not currently attached to a form.', 'hmdia-login-registration' ) ); ?></p></div></div>
            <div class="sav-contact-appearance-groups sav-design-template-groups">
                <details class="sav-contact-appearance-group sav-design-template-accordion" name="sav-design-<?php echo esc_attr( $id ); ?>"><summary><h3><?php esc_html_e( 'Main section', 'hmdia-login-registration' ); ?></h3></summary><div class="sav-design-template-accordion-body"><div class="sav-grid two compact sav-control-grid"><?php self::input( $id, 'width', 'Width', $values['width'], 'number', array( 'min' => 20, 'max' => 1200 ) ); self::select( $id, 'width_unit', 'Width unit', $values['width_unit'], array( 'px' => 'Pixels (px)', '%' => 'Percentage (%)' ) ); self::input( $id, 'accent', 'Accent color', $values['accent'], 'color' ); self::input( $id, 'main_background', 'Background color', $values['main_background'], 'color' ); self::input( $id, 'main_text', 'Text color', $values['main_text'], 'color' ); self::input( $id, 'main_muted', 'Muted text color', $values['main_muted'], 'color' ); self::input( $id, 'main_border_width', 'Border size', $values['main_border_width'], 'number', array( 'min' => 0, 'max' => 10 ) ); self::select( $id, 'main_border_style', 'Border style', $values['main_border_style'], array( 'solid'=>'Solid','dashed'=>'Dashed','dotted'=>'Dotted','double'=>'Double','none'=>'None' ) ); self::input( $id, 'main_border_color', 'Border color', $values['main_border_color'], 'color' ); ?></div><?php self::radii( $id, 'main_radius', 'Border radius', $values ); self::box( $id, 'main_padding', 'Padding', $values, 100 ); ?><label class="sav-toggle-row"><span><strong><?php esc_html_e( 'Shadow', 'hmdia-login-registration' ); ?></strong></span><span class="sav-switch"><input type="checkbox" value="1" <?php checked( $values['main_shadow'] ); ?> data-sav-design-value="main_shadow"><i aria-hidden="true"></i></span></label></div></details>
                <details class="sav-contact-appearance-group sav-design-template-accordion" name="sav-design-<?php echo esc_attr( $id ); ?>"><summary><h3><?php esc_html_e( 'Headings & text', 'hmdia-login-registration' ); ?></h3></summary><div class="sav-design-template-accordion-body"><div class="sav-grid two compact sav-control-grid"><?php self::input( $id, 'title_font_size', 'Title font size', $values['title_font_size'], 'number', array( 'min' => 12, 'max' => 64 ) ); self::input( $id, 'title_font_weight', 'Title font weight', $values['title_font_weight'], 'number', array( 'min' => 100, 'max' => 900, 'step' => 50 ) ); self::input( $id, 'title_color', 'Title color', $values['title_color'], 'color' ); self::input( $id, 'subtitle_font_size', 'Subtitle font size', $values['subtitle_font_size'], 'number', array( 'min' => 8, 'max' => 32 ) ); self::input( $id, 'subtitle_font_weight', 'Subtitle font weight', $values['subtitle_font_weight'], 'number', array( 'min' => 100, 'max' => 900, 'step' => 50 ) ); self::input( $id, 'subtitle_color', 'Subtitle color', $values['subtitle_color'], 'color' ); self::select( $id, 'heading_align', 'Alignment', $values['heading_align'], array( 'left'=>'Left','center'=>'Center','right'=>'Right' ) ); ?></div></div></details>
                <details class="sav-contact-appearance-group sav-design-template-accordion" name="sav-design-<?php echo esc_attr( $id ); ?>"><summary><h3><?php esc_html_e( 'Labels', 'hmdia-login-registration' ); ?></h3></summary><div class="sav-design-template-accordion-body"><div class="sav-grid two compact sav-control-grid"><?php self::input( $id, 'label_font_size', 'Font size', $values['label_font_size'], 'number', array( 'min' => 8, 'max' => 32 ) ); self::input( $id, 'label_font_weight', 'Font weight', $values['label_font_weight'], 'number', array( 'min' => 100, 'max' => 900, 'step' => 50 ) ); self::input( $id, 'label_color', 'Color', $values['label_color'], 'color' ); self::input( $id, 'required_color', 'Required mark color', $values['required_color'], 'color' ); ?></div><?php self::box( $id, 'label_margin', 'Margin', $values ); ?></div></details>
                <details class="sav-contact-appearance-group sav-design-template-accordion" name="sav-design-<?php echo esc_attr( $id ); ?>"><summary><h3><?php esc_html_e( 'Input fields', 'hmdia-login-registration' ); ?></h3></summary><div class="sav-design-template-accordion-body"><div class="sav-grid two compact sav-control-grid"><?php self::input( $id, 'field_font_size', 'Font size', $values['field_font_size'], 'number', array( 'min' => 8, 'max' => 32 ) ); self::input( $id, 'field_font_weight', 'Font weight', $values['field_font_weight'], 'number', array( 'min' => 100, 'max' => 900, 'step' => 50 ) ); self::input( $id, 'field_text', 'Text color', $values['field_text'], 'color' ); self::input( $id, 'field_background', 'Background color', $values['field_background'], 'color' ); self::input( $id, 'field_border_color', 'Border color', $values['field_border_color'], 'color' ); self::select( $id, 'field_border_style', 'Border style', $values['field_border_style'], array( 'solid'=>'Solid','dashed'=>'Dashed','dotted'=>'Dotted','double'=>'Double','none'=>'None' ) ); ?></div><?php self::box( $id, 'field_border_width', 'Border size', $values, 10 ); self::radii( $id, 'field_radius', 'Border radius', $values ); self::box( $id, 'field_padding', 'Padding', $values ); self::box( $id, 'field_margin', 'Margin', $values ); ?></div></details>
                <details class="sav-contact-appearance-group sav-design-template-accordion" name="sav-design-<?php echo esc_attr( $id ); ?>"><summary><h3><?php esc_html_e( 'Checkboxes & choices', 'hmdia-login-registration' ); ?></h3></summary><div class="sav-design-template-accordion-body"><div class="sav-grid two compact sav-control-grid"><?php self::input( $id, 'choice_text_font_size', 'Font size', $values['choice_text_font_size'], 'number', array( 'min' => 8, 'max' => 32 ) ); self::input( $id, 'choice_text_color', 'Text color', $values['choice_text_color'], 'color' ); self::input( $id, 'choice_link_color', 'Link color', $values['choice_link_color'], 'color' ); self::input( $id, 'choice_box_size', 'Box size', $values['choice_box_size'], 'number', array( 'min' => 14, 'max' => 32 ) ); self::input( $id, 'choice_box_background', 'Background', $values['choice_box_background'], 'color' ); self::input( $id, 'choice_box_border_width', 'Border size', $values['choice_box_border_width'], 'number', array( 'min' => 0, 'max' => 5 ) ); self::input( $id, 'choice_box_border_color', 'Border color', $values['choice_box_border_color'], 'color' ); self::input( $id, 'choice_box_radius', 'Border radius', $values['choice_box_radius'], 'number', array( 'min' => 0, 'max' => 16 ) ); self::input( $id, 'choice_checked_background', 'Checked background', $values['choice_checked_background'], 'color' ); self::input( $id, 'choice_check_color', 'Checkmark', $values['choice_check_color'], 'color' ); ?></div><?php self::box( $id, 'choice_margin', 'Margin', $values ); ?></div></details>
                <details class="sav-contact-appearance-group sav-design-template-accordion" name="sav-design-<?php echo esc_attr( $id ); ?>"><summary><h3><?php esc_html_e( 'Submit button', 'hmdia-login-registration' ); ?></h3></summary><div class="sav-design-template-accordion-body"><div class="sav-grid two compact sav-control-grid"><?php self::input( $id, 'button_font_size', 'Font size', $values['button_font_size'], 'number', array( 'min' => 8, 'max' => 32 ) ); self::input( $id, 'button_font_weight', 'Font weight', $values['button_font_weight'], 'number', array( 'min' => 100, 'max' => 900, 'step' => 50 ) ); self::input( $id, 'button_text', 'Text color', $values['button_text'], 'color' ); self::input( $id, 'button_hover_text', 'Hover text color', $values['button_hover_text'], 'color' ); self::input( $id, 'button_background', 'Background color', $values['button_background'], 'color' ); self::input( $id, 'button_hover_background', 'Hover background', $values['button_hover_background'], 'color' ); self::input( $id, 'button_border_width', 'Border size', $values['button_border_width'], 'number', array( 'min' => 0, 'max' => 10 ) ); self::select( $id, 'button_border_style', 'Border style', $values['button_border_style'], array( 'solid'=>'Solid','dashed'=>'Dashed','dotted'=>'Dotted','double'=>'Double','none'=>'None' ) ); self::input( $id, 'button_border_color', 'Border color', $values['button_border_color'], 'color' ); ?></div><?php self::radii( $id, 'button_radius', 'Border radius', $values ); self::box( $id, 'button_padding', 'Padding', $values ); self::box( $id, 'button_margin', 'Margin', $values ); ?></div></details>
                <details class="sav-contact-appearance-group sav-design-template-accordion" name="sav-design-<?php echo esc_attr( $id ); ?>"><summary><h3><?php esc_html_e( 'Links', 'hmdia-login-registration' ); ?></h3></summary><div class="sav-design-template-accordion-body"><div class="sav-grid two compact sav-control-grid"><?php self::input( $id, 'link_text_font_size', 'Text font size', $values['link_text_font_size'], 'number', array( 'min' => 8, 'max' => 32 ) ); self::input( $id, 'link_text_font_weight', 'Text font weight', $values['link_text_font_weight'], 'number', array( 'min' => 100, 'max' => 900, 'step' => 50 ) ); self::input( $id, 'link_text_color', 'Text color', $values['link_text_color'], 'color' ); self::input( $id, 'link_anchor_font_size', 'Link font size', $values['link_anchor_font_size'], 'number', array( 'min' => 8, 'max' => 32 ) ); self::input( $id, 'link_anchor_font_weight', 'Link font weight', $values['link_anchor_font_weight'], 'number', array( 'min' => 100, 'max' => 900, 'step' => 50 ) ); self::input( $id, 'link_anchor_color', 'Link color', $values['link_anchor_color'], 'color' ); ?></div></div></details>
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
                        <button type="button" data-sav-design-preview-type="contact" aria-pressed="false"><span class="dashicons dashicons-email-alt" aria-hidden="true"></span><span><?php esc_html_e( 'Contact', 'hmdia-login-registration' ); ?></span></button>
                    </div>
                    <div class="sav-preview-device-toggle" role="group" aria-label="<?php esc_attr_e( 'Preview device', 'hmdia-login-registration' ); ?>">
                        <button type="button" class="active" data-sav-design-preview-device="desktop" aria-pressed="true" aria-label="<?php esc_attr_e( 'Desktop preview', 'hmdia-login-registration' ); ?>" title="<?php esc_attr_e( 'Desktop preview', 'hmdia-login-registration' ); ?>"><span class="dashicons dashicons-desktop" aria-hidden="true"></span></button>
                        <button type="button" data-sav-design-preview-device="mobile" aria-pressed="false" aria-label="<?php esc_attr_e( 'Mobile preview', 'hmdia-login-registration' ); ?>" title="<?php esc_attr_e( 'Mobile preview', 'hmdia-login-registration' ); ?>"><span class="dashicons dashicons-smartphone" aria-hidden="true"></span></button>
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
        ?>
        <section class="sav-form-designer-panel sav-design-templates-panel" data-form-designer-panel="design-templates" hidden>
            <textarea name="hmdia_form_design_payload" data-sav-design-payload hidden><?php echo esc_textarea( $payload ); ?></textarea>
            <div class="sav-design-template-grid" data-sav-design-templates>
                <aside class="sav-settings-sidebar sav-design-template-sidebar"><div class="sav-design-template-sidebar-head"><div><strong><?php esc_html_e( 'Design templates', 'hmdia-login-registration' ); ?></strong><span><?php esc_html_e( 'Reusable form styles', 'hmdia-login-registration' ); ?></span></div><button type="button" class="button button-primary" data-sav-design-add><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span><span><?php esc_html_e( 'Add template', 'hmdia-login-registration' ); ?></span></button></div><nav class="sav-form-settings-nav sav-design-template-list" aria-label="<?php esc_attr_e( 'Design templates', 'hmdia-login-registration' ); ?>" data-sav-design-template-list><?php $first = true; foreach ( $state['templates'] as $id => $template ) : $used = self::usage_labels( $state, $id ); ?><button type="button" class="<?php echo $first ? 'active' : ''; ?>" data-sav-design-template-tab="<?php echo esc_attr( $id ); ?>"><span class="dashicons dashicons-art"></span><span class="sav-design-template-list-copy"><strong data-sav-design-list-name><?php echo esc_html( $template['name'] ); ?></strong><small><?php echo esc_html( $used ? implode( ', ', $used ) : __( 'Not assigned', 'hmdia-login-registration' ) ); ?></small></span><em><?php echo esc_html( count( $used ) ); ?></em><?php if ( self::DEFAULT_ID === $id ) : ?><b><?php esc_html_e( 'DEFAULT', 'hmdia-login-registration' ); ?></b><?php endif; ?></button><?php $first = false; endforeach; ?></nav></aside>
                <div class="sav-contact-settings-content sav-design-template-editor" data-sav-design-template-editors><?php foreach ( $state['templates'] as $id => $template ) { self::render_template_editor( $id, $template, $state ); } ?><template data-sav-design-template-blueprint><?php self::render_template_editor( '__ID__', self::template_record( 'template-blueprint', __( 'New template', 'hmdia-login-registration' ), self::defaults() ), $state, true ); ?></template></div>
                <?php self::preview(); ?>
            </div>
        </section>
        <?php
    }
}
