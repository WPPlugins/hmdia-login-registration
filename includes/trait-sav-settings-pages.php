<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Authentication-page creation and recovery actions.
 *
 * Kept outside the main Settings controller because page recovery is a critical
 * workflow with its own validation/error-handling surface.
 */
trait HMDIA_Registration_Settings_Pages {
    private function create_default_auth_pages( $selected = array(), $post_status = 'draft' ) {
        $definitions = array(
            'login' => array(
                'title'       => __( 'Login', 'hmdia-login-registration' ),
                'content'     => '[hmdia_registration_login]',
                'setting_key' => 'login_page_id',
            ),
            'register' => array(
                'title'       => __( 'Register', 'hmdia-login-registration' ),
                'content'     => '[hmdia_registration_register]',
                'setting_key' => 'registration_page_id',
            ),
            'password_reset' => array(
                'title'       => __( 'Password Reset', 'hmdia-login-registration' ),
                'content'     => '[hmdia_registration_reset_password]',
                'setting_key' => 'password_reset_page_id',
            ),
            'account' => array(
                'title'       => __( 'My Account', 'hmdia-login-registration' ),
                'content'     => '[hmdia_registration_account]',
                'setting_key' => 'account_page_id',
            ),
        );

        $selected    = array_values( array_intersect( array_keys( $definitions ), array_map( 'sanitize_key', (array) $selected ) ) );
        $post_status = 'publish' === sanitize_key( (string) $post_status ) ? 'publish' : 'draft';
        $result      = array(
            'created'  => 0,
            'existing' => 0,
            'failed'   => 0,
            'status'   => $post_status,
            'pages'    => array(),
            'errors'   => array(),
        );
        $settings = wp_parse_args( (array) get_option( 'hmdia_registration_settings', array() ), self::defaults() );
        // Reuse a unique matching form before trying to repair the wrong page.
        $repair = HMDIA_Registration_Auth_Pages::repair_assignment_values( $settings, $selected );
        $settings = $repair['settings'];

        foreach ( $definitions as $key => $page ) {
            if ( ! in_array( $key, $selected, true ) ) {
                continue;
            }

            $page_result = array(
                'key'     => $key,
                'title'   => $page['title'],
                'page_id' => 0,
                'action'  => '',
                'ready'   => false,
                'message' => '',
            );
            $shortcode_tag = trim( $page['content'], '[]' );

            // First repair the page the administrator already assigned. Older
            // implementations searched only for an HMDIA marker/shortcode and
            // could create a duplicate instead of repairing an assigned draft or
            // page with a missing shortcode.
            $assigned_page_id = isset( $settings[ $page['setting_key'] ] ) ? absint( $settings[ $page['setting_key'] ] ) : 0;
            $assigned_page    = $assigned_page_id ? get_post( $assigned_page_id ) : null;
            $found            = ( $assigned_page instanceof WP_Post && 'page' === $assigned_page->post_type && 'trash' !== get_post_status( $assigned_page_id ) )
                ? array( $assigned_page_id )
                : array();

            if ( ! $found ) {
                $found = HMDIA_Registration_Compatibility::get_posts(
                    array(
                        'post_type'      => 'page',
                        'post_status'    => array( 'draft', 'publish', 'private', 'pending', 'future' ),
                        'posts_per_page' => 1,
                        'fields'         => 'ids',
                        'meta_key'       => '_hmdia_registration_default_auth_page', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
                        'meta_value'     => $key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
                        'no_found_rows'  => true,
                    )
                );
            }

            // Reuse an older/manual page that already contains the matching
            // shortcode instead of creating a duplicate page.
            if ( ! $found ) {
                $candidate_pages = HMDIA_Registration_Compatibility::get_posts(
                    array(
                        'post_type'      => 'page',
                        'post_status'    => array( 'draft', 'publish', 'private', 'pending', 'future' ),
                        'posts_per_page' => -1,
                        'orderby'        => 'ID',
                        'order'          => 'ASC',
                        'no_found_rows'  => true,
                    )
                );
                foreach ( $candidate_pages as $candidate_page ) {
                    if ( $candidate_page instanceof WP_Post && HMDIA_Registration_Auth_Pages::has_shortcode( $candidate_page, $shortcode_tag ) ) {
                        $found = array( absint( $candidate_page->ID ) );
                        break;
                    }
                }
            }

            $page_id = $found ? absint( $found[0] ) : 0;
            if ( $page_id ) {
                $found_page = get_post( $page_id );
                if ( ! ( $found_page instanceof WP_Post ) || 'page' !== $found_page->post_type ) {
                    $page_result['message'] = __( 'The existing page could not be loaded.', 'hmdia-login-registration' );
                } elseif ( HMDIA_Registration_Auth_Pages::is_elementor_page( $found_page ) && ! HMDIA_Registration_Auth_Pages::has_shortcode( $found_page, $shortcode_tag ) ) {
                    // Appending post_content does not repair an Elementor widget
                    // layout. Keep its content/status intact for the page owner.
                    $page_result['message'] = sprintf(
                        /* translators: %s: required HMDIA form shortcode. */
                        __( 'Add %s using an Elementor Shortcode widget on the assigned page, or choose a matching page in Page Setup.', 'hmdia-login-registration' ),
                        $page['content']
                    );
                } else {
                    $updates      = array( 'ID' => $page_id );
                    $needs_update = false;
                    if ( 'publish' === $post_status && 'publish' !== get_post_status( $page_id ) ) {
                        $updates['post_status'] = 'publish';
                        $needs_update = true;
                    }
                    if ( ! HMDIA_Registration_Auth_Pages::has_shortcode( $found_page, $shortcode_tag ) ) {
                        $existing_content = trim( (string) $found_page->post_content );
                        $updates['post_content'] = $existing_content ? $existing_content . "\n\n" . $page['content'] : $page['content'];
                        $needs_update = true;
                    }
                    if ( $needs_update ) {
                        $updated_id = wp_update_post( $updates, true );
                        if ( is_wp_error( $updated_id ) ) {
                            $page_result['message'] = $updated_id->get_error_message();
                        } elseif ( ! $updated_id ) {
                            $page_result['message'] = __( 'WordPress could not update the existing page.', 'hmdia-login-registration' );
                        }
                    }
                    if ( '' === $page_result['message'] ) {
                        update_post_meta( $page_id, '_hmdia_registration_default_auth_page', $key );
                        $verified_page = get_post( $page_id );
                        $has_shortcode = $verified_page instanceof WP_Post && HMDIA_Registration_Auth_Pages::has_shortcode( $verified_page, $shortcode_tag );
                        $published_ok  = 'publish' !== $post_status || 'publish' === get_post_status( $page_id );
                        if ( $has_shortcode && $published_ok ) {
                            $page_result['page_id'] = $page_id;
                            $page_result['action']  = 'existing';
                            $page_result['ready']   = true;
                            $result['existing']++;
                        } else {
                            $page_result['message'] = __( 'The page was found but could not be repaired to the required state.', 'hmdia-login-registration' );
                        }
                    }
                }
            } else {
                $post_id = wp_insert_post(
                    array(
                        'post_type'    => 'page',
                        'post_status'  => $post_status,
                        'post_title'   => $page['title'],
                        'post_content' => $page['content'],
                    ),
                    true
                );
                if ( is_wp_error( $post_id ) ) {
                    $page_result['message'] = $post_id->get_error_message();
                } elseif ( ! $post_id ) {
                    $page_result['message'] = __( 'WordPress did not return a page ID.', 'hmdia-login-registration' );
                } else {
                    $page_id = absint( $post_id );
                    HMDIA_Registration_Auth_Pages::record_creation( $page_id, $key );
                    update_post_meta( $page_id, '_hmdia_registration_default_auth_page', $key );
                    $verified_page = get_post( $page_id );
                    $has_shortcode = $verified_page instanceof WP_Post && HMDIA_Registration_Auth_Pages::has_shortcode( $verified_page, $shortcode_tag );
                    $published_ok  = 'publish' !== $post_status || 'publish' === get_post_status( $page_id );
                    if ( $has_shortcode && $published_ok ) {
                        $page_result['page_id'] = $page_id;
                        $page_result['action']  = 'created';
                        $page_result['ready']   = true;
                        $result['created']++;
                    } else {
                        $page_result['message'] = __( 'The page was created but failed the final shortcode/status verification.', 'hmdia-login-registration' );
                    }
                }
            }

            if ( $page_result['ready'] ) {
                $setting_key = sanitize_key( (string) $page['setting_key'] );
                $settings[ $setting_key ] = absint( $page_result['page_id'] );
            } else {
                $result['failed']++;
                if ( '' === $page_result['message'] ) {
                    $page_result['message'] = __( 'Unknown page-creation error.', 'hmdia-login-registration' );
                }
                $result['errors'][] = sprintf( '%1$s: %2$s', $page['title'], $page_result['message'] );
            }
            $result['pages'][ $key ] = $page_result;
        }

        $settings = self::connect_auth_page_urls( $settings, true );
        update_option( 'hmdia_registration_settings', $settings );
        self::clear_cache();

        return $result;
    }


    /** Enable form navigation only after a bulk page action has valid destinations. */
    private function enable_created_auth_page_prompts() {
        $settings = get_option( 'hmdia_registration_settings', array() );
        $settings = is_array( $settings ) ? $settings : array();
        $pages    = self::hmdia_auth_redirect_page_status( $settings );
        if ( empty( $pages['login']['ready'] ) || empty( $pages['registration']['ready'] ) ) {
            return;
        }

        $login_url        = self::connected_page_url( $settings, 'login_page_id' );
        $registration_url = self::connected_page_url( $settings, 'registration_page_id' );
        foreach ( array( $login_url, $registration_url ) as $url ) {
            if ( ! $url || ! in_array( strtolower( (string) wp_parse_url( $url, PHP_URL_SCHEME ) ), array( 'http', 'https' ), true ) ) {
                return;
            }
        }

        $settings['reg_show_login_prompt']      = 1;
        $settings['reg_login_url']              = $login_url;
        $settings['login_show_register_prompt'] = 1;
        $settings['login_register_url']         = $registration_url;
        update_option( 'hmdia_registration_settings', $settings );
        self::clear_cache();
    }


    /**
     * Return every HMDIA auth page that is not currently ready. This is decided
     * on the server from saved settings, so the recovery button does not depend
     * on enhanced selects, hidden pickers, JavaScript state, or browser quirks.
     */
    private function missing_default_auth_page_keys() {
        $definitions = array(
            'login'          => array( 'setting_key' => 'login_page_id', 'shortcode' => 'hmdia_registration_login' ),
            'register'       => array( 'setting_key' => 'registration_page_id', 'shortcode' => 'hmdia_registration_register' ),
            'password_reset' => array( 'setting_key' => 'password_reset_page_id', 'shortcode' => 'hmdia_registration_reset_password' ),
            'account'        => array( 'setting_key' => 'account_page_id', 'shortcode' => 'hmdia_registration_account' ),
        );
        $settings = wp_parse_args( (array) get_option( 'hmdia_registration_settings', array() ), self::defaults() );
        $missing  = array();

        foreach ( $definitions as $key => $definition ) {
            $page_id = isset( $settings[ $definition['setting_key'] ] ) ? absint( $settings[ $definition['setting_key'] ] ) : 0;
            $page    = $page_id ? get_post( $page_id ) : null;
            $ready   = $page instanceof WP_Post
                && 'page' === $page->post_type
                && 'publish' === get_post_status( $page_id )
                && HMDIA_Registration_Auth_Pages::has_shortcode( $page, $definition['shortcode'] );
            if ( ! $ready ) {
                $missing[] = $key;
            }
        }

        return $missing;
    }

    /**
     * Native admin-post recovery endpoint. This intentionally does not rely on
     * AJAX: "Create all missing pages" is a critical recovery action and must
     * still work if another admin script errors, fetch is blocked, or a browser
     * has unusual FormData/submit behavior.
     */
    public function post_create_missing_pages() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'You are not allowed to create these pages.', 'hmdia-login-registration' ) );
        }
        $hmdia_nonce_result = wp_verify_nonce( HMDIA_Registration_Security::nonce_value(), 'sav_create_missing_pages' );
        if ( false === $hmdia_nonce_result ) {
            wp_die( esc_html__( 'Security verification expired. Refresh the page and try again.', 'hmdia-login-registration' ), '', array( 'response' => 403 ) );
        }


        $selected_pages = $this->missing_default_auth_page_keys();
        if ( empty( $selected_pages ) ) {
            $this->enable_created_auth_page_prompts();
            $url = add_query_arg(
                array(
                    'page'           => 'hmdia-registration-settings',
                    'pages_created'  => 0,
                    'pages_existing' => 0,
                    'pages_failed'   => 0,
                    'pages_selected' => 0,
                    'pages_status'   => 'publish',
                ),
                admin_url( 'admin.php' )
            );
            wp_safe_redirect( $url . '#general' );
            exit;
        }

        $result = $this->create_default_auth_pages( $selected_pages, 'publish' );
        $this->enable_created_auth_page_prompts();
        $url = add_query_arg(
            array(
                'page'           => 'hmdia-registration-settings',
                'pages_created'  => absint( $result['created'] ),
                'pages_existing' => absint( $result['existing'] ),
                'pages_failed'   => absint( $result['failed'] ),
                'pages_selected' => absint( count( $selected_pages ) ),
                'pages_status'   => 'publish',
            ),
            admin_url( 'admin.php' )
        );
        wp_safe_redirect( $url . '#general' );
        exit;
    }


}
