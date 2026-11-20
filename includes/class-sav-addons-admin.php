<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Read-only add-on catalog for the HMDIA settings dashboard.
 *
 * This class contains presentation/link logic only. It does not alter login,
 * registration, passwordless, authentication, or security runtime behavior.
 */
final class HMDIA_Registration_Addons_Admin {
    const PURCHASE_URL = 'https://hmdia.com/wp-login-registration/?utm_source=hmdia_login_registration&utm_medium=plugin&utm_campaign=login_registration&utm_content=product_page';
    const PRICING_URL = 'https://hmdia.com/wp-login-registration/pricing/?utm_source=hmdia_login_registration&utm_medium=plugin&utm_campaign=login_registration&utm_content=pricing_page';

    public static function purchase_url() {
        return self::PURCHASE_URL;
    }

    public static function render() {
        $addons = array(
            array(
                'name'        => __( 'Traffic & IP Security', 'hmdia-login-registration' ),
                'description' => __( 'Visitor analytics, Sign-in Activity, Site Activity, IP rules, security events, and useful audit tools for your WordPress website.', 'hmdia-login-registration' ),
                'icon'        => 'dashicons-shield',
                'file'        => 'hmdia-security-visitor-logs-pro/hmdia-security-visitor-logs-pro.php',
                'active'      => function_exists( 'hmdia_vsl_entitled' ) && hmdia_vsl_entitled(),
                'loaded'      => defined( 'HMDIA_VSL_VERSION' ),
                'settings'    => admin_url( 'admin.php?page=hmdia-security' ),
            ),
            array(
                'name'        => __( 'Post Submission', 'hmdia-login-registration' ),
                'description' => __( 'Let signed-in users submit and edit posts or custom post types from the frontend and manage their submissions from the HMDIA Account page.', 'hmdia-login-registration' ),
                'icon'        => 'dashicons-feedback',
                // Keep the historical directory/file for update compatibility.
                'file'        => 'hmdia-frontend-content/hmdia-frontend-content.php',
                'active'      => function_exists( 'hmdia_frontend_content_entitled' ) && hmdia_frontend_content_entitled(),
                'loaded'      => ( defined( 'HMDIA_POST_SUBMISSION_VERSION' ) || defined( 'HFC_VERSION' ) ),
                'settings'    => admin_url( 'admin.php?page=hmdia-frontend-content' ),
            ),
            array(
                'name'               => __( 'WooCommerce Checkout Fields & Verification', 'hmdia-login-registration' ),
                'description'        => __( 'Customize checkout fields and require customers to verify their email address, phone number, or both using one-time codes before placing an order.', 'hmdia-login-registration' ),
                'icon'               => 'dashicons-cart',
                'file'               => 'hmdia-woocommerce-verification/hmdia-woocommerce-verification.php',
                'active'             => is_callable( array( 'HMDIA\\WooCommerceVerification\\Plugin', 'active' ) ) && \HMDIA\WooCommerceVerification\Plugin::active(),
                'loaded'             => defined( 'HMDIA_WCV_VERSION' ),
                'dependencies_ready' => is_callable( array( 'HMDIA\\WooCommerceVerification\\Plugin', 'dependencies_ready' ) ) && \HMDIA\WooCommerceVerification\Plugin::dependencies_ready(),
                'settings'           => admin_url( 'admin.php?page=hmdia-registration-settings&general_section=woocommerce#general' ),
            ),
        );

        $pro_installed = class_exists( 'HMDIA_Registration_Features' ) && HMDIA_Registration_Features::pro_installed();
        $purchase_url  = self::purchase_url();
        ?>
        <div class="sav-addons-workspace">
            <div class="sav-addons-heading">
                <div>
                    <h2 class="sav-option-label-line"><span><?php esc_html_e( 'HMDIA Add-ons', 'hmdia-login-registration' ); ?></span><?php HMDIA_Registration_Settings::render_info_help( 'addons_overview', __( 'HMDIA Add-ons', 'hmdia-login-registration' ), array( __( 'Extend HMDIA Login & Registration with optional modules that use the same HMDIA Pro license.', 'hmdia-login-registration' ) ) ); ?></h2>
                </div>
            </div>

            <div class="sav-addons-grid">
                <?php foreach ( $addons as $addon ) : ?>
                    <?php
                    $installed = ! empty( $addon['loaded'] ) || ( defined( 'WP_PLUGIN_DIR' ) && file_exists( trailingslashit( WP_PLUGIN_DIR ) . $addon['file'] ) );
                    $active    = ! empty( $addon['active'] );

                    if ( $active ) {
                        $status_class = 'is-active';
                        $status_text  = __( 'Active', 'hmdia-login-registration' );
                        $button_text  = __( 'Open settings', 'hmdia-login-registration' );
                        $button_url   = $addon['settings'];
                        $button_class = 'button button-primary sav-addon-action';
                        $external     = false;
                    } elseif ( ! empty( $addon['loaded'] ) && isset( $addon['dependencies_ready'] ) && ! $addon['dependencies_ready'] ) {
                        $status_class = 'is-installed';
                        $status_text  = __( 'Requirements not met', 'hmdia-login-registration' );
                        $button_text  = __( 'Open Plugins', 'hmdia-login-registration' );
                        $button_url   = admin_url( 'plugins.php' );
                        $button_class = 'button sav-addon-action';
                        $external     = false;
                    } elseif ( ! empty( $addon['loaded'] ) && $pro_installed ) {
                        $status_class = 'is-license';
                        $status_text  = __( 'License required', 'hmdia-login-registration' );
                        $button_text  = __( 'Activate license', 'hmdia-login-registration' );
                        $button_url   = admin_url( 'admin.php?page=hmdia-registration-settings#addons' );
                        $button_class = 'button sav-addon-action';
                        $external     = false;
                    } elseif ( $installed ) {
                        $status_class = 'is-installed';
                        $status_text  = __( 'Installed', 'hmdia-login-registration' );
                        $button_text  = __( 'Open Plugins', 'hmdia-login-registration' );
                        $button_url   = admin_url( 'plugins.php' );
                        $button_class = 'button sav-addon-action';
                        $external     = false;
                    } else {
                        $status_class = 'is-pro';
                        $status_text  = __( 'Included with Pro', 'hmdia-login-registration' );
                        $button_text  = __( 'View details', 'hmdia-login-registration' );
                        $button_url   = $purchase_url;
                        $button_class = 'button sav-addon-action';
                        $external     = true;
                    }
                    ?>
                    <article class="sav-card sav-addon-card">
                        <div class="sav-addon-card-main">
                            <div class="sav-addon-icon" aria-hidden="true"><span class="dashicons <?php echo esc_attr( $addon['icon'] ); ?>"></span></div>
                            <div class="sav-addon-copy">
                                <div class="sav-addon-title-row">
                                    <h3><?php echo esc_html( $addon['name'] ); ?></h3>
                                    <span class="sav-addon-pro-badge">PRO</span>
                                </div>
                                <p><?php echo esc_html( $addon['description'] ); ?></p>
                            </div>
                        </div>
                        <div class="sav-addon-card-footer">
                            <span class="sav-addon-status <?php echo esc_attr( $status_class ); ?>"><i aria-hidden="true"></i><?php echo esc_html( $status_text ); ?></span>
                            <a class="<?php echo esc_attr( $button_class ); ?>" href="<?php echo esc_url( $button_url ); ?>"<?php if ( $external ) : ?> target="_blank" rel="noopener noreferrer"<?php endif; ?>><?php echo esc_html( $button_text ); ?></a>
                        </div>
                    </article>
                <?php endforeach; ?>
                <?php if ( ! class_exists( 'HMDIA_Registration_Features' ) || ! HMDIA_Registration_Features::pro_enabled() ) : ?>
                    <article class="sav-addon-promo" aria-labelledby="sav-addon-promo-heading">
                        <div class="sav-addon-promo-copy">
                            <h3 id="sav-addon-promo-heading"><?php esc_html_e( 'Get 25% Off HMDIA Pro', 'hmdia-login-registration' ); ?></h3>
                            <p><?php esc_html_e( 'Black Friday Deal: unlock advanced features and powerful add-ons. Save 25% on any annual or lifetime Pro plan at checkout.', 'hmdia-login-registration' ); ?></p>
                        </div>
                        <div class="sav-addon-promo-footer">
                            <p class="sav-addon-promo-coupon"><?php
                                /* translators: %s: the promotional coupon code, SAVE25. */
                                echo wp_kses( sprintf( __( 'Use code %s at checkout.', 'hmdia-login-registration' ), '<strong>SAVE25</strong>' ), array( 'strong' => array() ) );
                            ?></p>
                            <a class="button sav-addon-promo-action" href="<?php echo esc_url( self::PRICING_URL ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Get 25% Off', 'hmdia-login-registration' ); ?></a>
                        </div>
                    </article>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }
}
