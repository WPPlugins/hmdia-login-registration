<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/** Stored, non-authentication form messages submitted through HMDIA Core. */
final class HMDIA_Registration_Form_Submissions {
    /** Request-local proof for rolling back only a just-created Contact row. */
    private static $created_contact_submissions = array();
    const DB_VERSION = 1;
    const DB_OPTION  = 'hmdia_registration_form_submissions_db_version';

    public function __construct() {
        add_action( 'admin_menu', array( $this, 'menu' ), 20 );
        add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
        add_action( 'admin_post_hmdia_registration_form_submission_action', array( $this, 'submission_action' ) );
        add_action( 'admin_post_hmdia_registration_export_form_submissions', array( $this, 'export_csv' ) );
    }

    private static function contact_available() {
        return class_exists( 'HMDIA_Registration_Contact_Form' ) && HMDIA_Registration_Contact_Form::available();
    }

    public static function table_name() {
        return HMDIA_Registration_Compatibility::form_submissions_table();
    }

    public static function table_ready() {
        return absint( get_option( self::DB_OPTION, 0 ) ) >= self::DB_VERSION;
    }

    public static function ensure_table() {
        if ( self::table_ready() ) {
            return true;
        }
        global $wpdb;
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        $table = self::table_name();
        $charset = $wpdb->get_charset_collate();
        $sql = "CREATE TABLE {$table} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            form_key varchar(64) NOT NULL DEFAULT 'contact',
            form_label varchar(120) NOT NULL DEFAULT '',
            user_id bigint(20) unsigned NOT NULL DEFAULT 0,
            sender_name varchar(190) NOT NULL DEFAULT '',
            sender_email varchar(190) NOT NULL DEFAULT '',
            subject varchar(255) NOT NULL DEFAULT '',
            payload longtext NOT NULL,
            status varchar(20) NOT NULL DEFAULT 'new',
            admin_email_sent tinyint(1) unsigned NOT NULL DEFAULT 0,
            user_email_sent tinyint(1) unsigned NOT NULL DEFAULT 0,
            created_at datetime NOT NULL,
            PRIMARY KEY  (id),
            KEY status_created (status, created_at),
            KEY sender_email (sender_email),
            KEY form_created (form_key, created_at)
        ) {$charset};";
        dbDelta( $sql );
        update_option( self::DB_OPTION, self::DB_VERSION, false );
        return true;
    }

    private static function maybe_cleanup() {
        if ( HMDIA_Registration_Compatibility::get_transient( 'hmdia_registration_form_submissions_cleanup_lock' ) ) {
            return;
        }
        HMDIA_Registration_Compatibility::set_transient( 'hmdia_registration_form_submissions_cleanup_lock', 1, DAY_IN_SECONDS );
        $settings = class_exists( 'HMDIA_Registration_Contact_Form' ) ? HMDIA_Registration_Contact_Form::settings() : array();
        $days = isset( $settings['retention_days'] ) ? absint( $settings['retention_days'] ) : 180;
        if ( ! $days || ! self::table_ready() ) {
            return;
        }
        global $wpdb;
        $table = self::table_name();
        $cutoff = gmdate( 'Y-m-d H:i:s', time() - ( $days * DAY_IN_SECONDS ) );
        $wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE created_at < %s", $cutoff ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared -- Plugin-owned inbox table has no WordPress CRUD API or row cache; bounded admin/privacy reads and writes require current submission state.
    }

    public static function insert( $data ) {
        self::ensure_table();
        self::maybe_cleanup();
        global $wpdb;
        $data = is_array( $data ) ? $data : array();
        $payload = isset( $data['payload'] ) && is_array( $data['payload'] ) ? $data['payload'] : array();
        $payload = array_map( static function ( $value ) {
            return is_scalar( $value ) ? substr( sanitize_textarea_field( (string) $value ), 0, 10000 ) : '';
        }, $payload );
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Plugin-owned inbox table has no WordPress CRUD API or row cache; bounded admin/privacy reads and writes require current submission state.
        $inserted = $wpdb->insert(
            self::table_name(),
            array(
                'form_key'         => sanitize_key( isset( $data['form_key'] ) ? $data['form_key'] : 'contact' ),
                'form_label'       => substr( sanitize_text_field( isset( $data['form_label'] ) ? $data['form_label'] : '' ), 0, 120 ),
                'user_id'          => absint( isset( $data['user_id'] ) ? $data['user_id'] : 0 ),
                'sender_name'      => substr( sanitize_text_field( isset( $data['sender_name'] ) ? $data['sender_name'] : '' ), 0, 190 ),
                'sender_email'     => substr( sanitize_email( isset( $data['sender_email'] ) ? $data['sender_email'] : '' ), 0, 190 ),
                'subject'          => substr( sanitize_text_field( isset( $data['subject'] ) ? $data['subject'] : '' ), 0, 255 ),
                'payload'          => wp_json_encode( $payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ),
                'status'           => 'new',
                'admin_email_sent' => 0,
                'user_email_sent'  => 0,
                'created_at'       => current_time( 'mysql', true ),
            ),
            array( '%s', '%s', '%d', '%s', '%s', '%s', '%s', '%s', '%d', '%d', '%s' )
        );
        if ( ! $inserted ) {
            return 0;
        }
        $inserted_id = absint( $wpdb->insert_id );
        if ( 'contact' === sanitize_key( isset( $data['form_key'] ) ? $data['form_key'] : 'contact' ) ) {
            self::$created_contact_submissions[ $inserted_id ] = true;
        }

        // Keep this general-form inbox bounded even when retention is disabled.
        $count = absint( $wpdb->get_var( "SELECT COUNT(*) FROM " . self::table_name() ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared -- Plugin-owned inbox table has no WordPress CRUD API or row cache; bounded admin/privacy reads and writes require current submission state.
        if ( $count > 10000 ) {
            $remove = $count - 10000;
            $wpdb->query( $wpdb->prepare( "DELETE FROM " . self::table_name() . " ORDER BY id ASC LIMIT %d", $remove ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared -- Plugin-owned inbox table has no WordPress CRUD API or row cache; bounded admin/privacy reads and writes require current submission state.
        }
        return $inserted_id;
    }

    /** Remove a failed, undelivered Contact save from this request only. */
    public static function discard_failed_contact_submission( $id ) {
        $id = absint( $id );
        if ( ! $id || empty( self::$created_contact_submissions[ $id ] ) || ! self::table_ready() ) {
            return false;
        }
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Exact request-owned row rollback; this is not a public deletion endpoint.
        $removed = 0 < (int) $wpdb->delete( self::table_name(), array( 'id' => $id, 'form_key' => 'contact', 'status' => 'new', 'admin_email_sent' => 0, 'user_email_sent' => 0 ), array( '%d', '%s', '%s', '%d', '%d' ) );
        if ( $removed ) {
            unset( self::$created_contact_submissions[ $id ] );
            do_action( 'hmdia_registration_contact_submission_deleted', $id );
        }
        return $removed;
    }

    public static function update_delivery( $id, $admin_sent, $user_sent ) {
        if ( ! self::table_ready() ) {
            return;
        }
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Plugin-owned inbox table has no WordPress CRUD API or row cache; bounded admin/privacy reads and writes require current submission state.
        $wpdb->update(
            self::table_name(),
            array( 'admin_email_sent' => $admin_sent ? 1 : 0, 'user_email_sent' => $user_sent ? 1 : 0 ),
            array( 'id' => absint( $id ) ),
            array( '%d', '%d' ),
            array( '%d' )
        );
    }

    private static function has_rows() {
        if ( ! self::table_ready() ) {
            return false;
        }
        global $wpdb;
        return (bool) $wpdb->get_var( "SELECT id FROM " . self::table_name() . " LIMIT 1" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared -- Plugin-owned inbox table has no WordPress CRUD API or row cache; bounded admin/privacy reads and writes require current submission state.
    }

    public function menu() {
        if ( ! current_user_can( 'manage_options' ) || ! self::contact_available() || ( ! HMDIA_Registration_Contact_Form::active() && ! self::has_rows() ) ) {
            return;
        }
        add_submenu_page(
            'hmdia-registration-settings',
            __( 'Form Submissions', 'hmdia-login-registration' ),
            __( 'Form Submissions', 'hmdia-login-registration' ),
            'manage_options',
            'hmdia-registration-form-submissions',
            array( $this, 'page' )
        );
    }

    public function assets( $hook ) {
        if ( 'hmdia-login_page_hmdia-registration-form-submissions' !== $hook ) {
            return;
        }
        wp_enqueue_style( 'hmdia-registration-admin', HMDIA_REGISTRATION_URL . 'assets/css/admin.css', array(), HMDIA_REGISTRATION_VERSION );
        wp_enqueue_style( 'hmdia-registration-form-submissions', HMDIA_REGISTRATION_URL . 'assets/css/form-submissions.css', array( 'hmdia-registration-admin' ), HMDIA_REGISTRATION_VERSION );
    }

    private static function request_filters() {
        $status = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : 'all'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if ( ! in_array( $status, array( 'all', 'new', 'read', 'spam', 'trash' ), true ) ) {
            $status = 'all';
        }
        $period = isset( $_GET['period'] ) ? sanitize_key( wp_unslash( $_GET['period'] ) ) : 'all'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if ( ! in_array( $period, array( 'all', '7', '30', '90' ), true ) ) {
            $period = 'all';
        }
        return array(
            'status' => $status,
            'period' => $period,
            'search' => isset( $_GET['s'] ) ? substr( sanitize_text_field( wp_unslash( $_GET['s'] ) ), 0, 120 ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        );
    }

    private static function where_sql( $filters, &$params ) {
        global $wpdb;
        $where = array( '1=1' );
        if ( 'all' !== $filters['status'] ) {
            $where[] = 'status = %s';
            $params[] = $filters['status'];
        } else {
            $where[] = "status <> 'trash'";
        }
        if ( 'all' !== $filters['period'] ) {
            $where[] = 'created_at >= %s';
            $params[] = gmdate( 'Y-m-d H:i:s', time() - ( absint( $filters['period'] ) * DAY_IN_SECONDS ) );
        }
        if ( '' !== $filters['search'] ) {
            $like = '%' . $wpdb->esc_like( $filters['search'] ) . '%';
            $where[] = '(sender_name LIKE %s OR sender_email LIKE %s OR subject LIKE %s OR form_label LIKE %s)';
            array_push( $params, $like, $like, $like, $like );
        }
        return implode( ' AND ', $where );
    }

    /**
     * Internal SQL only: table_name() uses the WordPress prefix and a fixed
     * suffix; where_sql() binds every variable filter through placeholders.
     * Reads intentionally bypass caches so the admin sees current status.
     */
    private static function prepare_query( $sql, $params ) {
        global $wpdb;
        return $params ? $wpdb->prepare( $sql, $params ) : $sql; // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Fixed SQL from internal callers; where_sql uses bound placeholders only.
    }

    private static function counts() {
        global $wpdb;
        $counts = array( 'new' => 0, 'read' => 0, 'spam' => 0, 'total' => 0 );
        if ( ! self::table_ready() ) {
            return $counts;
        }
        $rows = $wpdb->get_results( "SELECT status, COUNT(*) AS total FROM " . self::table_name() . " WHERE status <> 'trash' GROUP BY status", ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared -- Plugin-owned inbox table has no WordPress CRUD API or row cache; bounded admin/privacy reads and writes require current submission state.
        foreach ( (array) $rows as $row ) {
            $status = sanitize_key( $row['status'] );
            if ( isset( $counts[ $status ] ) ) {
                $counts[ $status ] = absint( $row['total'] );
            }
            $counts['total'] += absint( $row['total'] );
        }
        return $counts;
    }

    private static function row( $id ) {
        if ( ! self::table_ready() ) {
            return null;
        }
        global $wpdb;
        return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM " . self::table_name() . " WHERE id = %d", absint( $id ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared -- Plugin-owned inbox table has no WordPress CRUD API or row cache; bounded admin/privacy reads and writes require current submission state.
    }

    private static function status_label( $status ) {
        $labels = array( 'new' => __( 'New', 'hmdia-login-registration' ), 'read' => __( 'Read', 'hmdia-login-registration' ), 'spam' => __( 'Spam', 'hmdia-login-registration' ), 'trash' => __( 'Trash', 'hmdia-login-registration' ) );
        return isset( $labels[ $status ] ) ? $labels[ $status ] : ucfirst( $status );
    }

    private static function filter_url( $overrides = array() ) {
        $filters = array_merge( self::request_filters(), $overrides );
        $args = array( 'page' => 'hmdia-registration-form-submissions' );
        foreach ( array( 'status', 'period', 'search' ) as $key ) {
            if ( isset( $filters[ $key ] ) && '' !== $filters[ $key ] && 'all' !== $filters[ $key ] ) {
                $args[ 'search' === $key ? 's' : $key ] = $filters[ $key ];
            }
        }
        return add_query_arg( $args, admin_url( 'admin.php' ) );
    }

    private static function action_form( $id, $command, $label, $class = '' ) {
        ?>
        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="sav-submission-inline-action">
            <input type="hidden" name="action" value="hmdia_registration_form_submission_action"><input type="hidden" name="submission_id" value="<?php echo esc_attr( $id ); ?>"><input type="hidden" name="command" value="<?php echo esc_attr( $command ); ?>"><input type="hidden" name="return_url" value="<?php echo esc_url( self::filter_url() ); ?>"><?php wp_nonce_field( 'sav_form_submission_action_' . absint( $id ) ); ?><button type="submit" class="button <?php echo esc_attr( $class ); ?>"><?php echo esc_html( $label ); ?></button>
        </form>
        <?php
    }

    /** Viewing is permission checked; changing unread state also needs a nonce. */
    private static function view_url( $id ) {
        $id = absint( $id );
        return wp_nonce_url( add_query_arg( 'submission', $id, self::filter_url() ), 'sav_read_submission_' . $id, '_sav_read_nonce' );
    }

    private static function pagination( $total, $page, $per_page ) {
        $pages = max( 1, (int) ceil( $total / $per_page ) );
        if ( $pages <= 1 ) {
            return;
        }
        $links = paginate_links(
            array(
                'base'      => add_query_arg( 'paged', '%#%', self::filter_url() ),
                'format'    => '',
                'current'   => $page,
                'total'     => $pages,
                'type'      => 'array',
                'prev_text' => __( 'Previous', 'hmdia-login-registration' ),
                'next_text' => __( 'Next', 'hmdia-login-registration' ),
            )
        );
        if ( ! $links ) {
            return;
        }
        ?><nav class="sav-table-pagination hmdia-pagination" aria-label="<?php esc_attr_e( 'Form submissions pagination', 'hmdia-login-registration' ); ?>"><ul class="page-numbers"><?php foreach ( $links as $link ) : ?><li><?php echo wp_kses_post( $link ); ?></li><?php endforeach; ?></ul></nav><?php
    }

    private static function drawer( $row ) {
        if ( ! $row ) {
            return;
        }
        $payload = json_decode( (string) $row->payload, true );
        $payload = is_array( $payload ) ? $payload : array();
        ?>
        <div class="sav-submission-drawer" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Submission details', 'hmdia-login-registration' ); ?>">
            <a class="sav-submission-drawer-backdrop" href="<?php echo esc_url( self::filter_url() ); ?>" aria-label="<?php esc_attr_e( 'Close submission details', 'hmdia-login-registration' ); ?>"></a>
            <section class="sav-submission-drawer-panel">
                <header><div><span><?php echo esc_html( $row->form_label ); ?></span><h2><?php echo esc_html( $row->subject ? $row->subject : __( '(No subject)', 'hmdia-login-registration' ) ); ?></h2></div><a class="sav-submission-drawer-close" href="<?php echo esc_url( self::filter_url() ); ?>"><span class="dashicons dashicons-no-alt" aria-hidden="true"></span></a></header>
                <div class="sav-submission-drawer-meta"><span class="sav-submission-status is-<?php echo esc_attr( $row->status ); ?>"><?php echo esc_html( self::status_label( $row->status ) ); ?></span><span><?php echo esc_html( get_date_from_gmt( $row->created_at, get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) ) ); ?></span></div>
                <div class="sav-submission-sender"><div class="sav-submission-avatar" aria-hidden="true"><?php echo esc_html( strtoupper( substr( $row->sender_name ? $row->sender_name : $row->sender_email, 0, 1 ) ) ); ?></div><div><strong><?php echo esc_html( $row->sender_name ? $row->sender_name : __( 'Anonymous visitor', 'hmdia-login-registration' ) ); ?></strong><?php if ( is_email( $row->sender_email ) ) : ?><a href="mailto:<?php echo esc_attr( $row->sender_email ); ?>"><?php echo esc_html( $row->sender_email ); ?></a><?php endif; ?></div></div>
                <dl class="sav-submission-values"><?php foreach ( $payload as $key => $value ) : ?><div><dt><?php echo esc_html( ucwords( str_replace( '_', ' ', $key ) ) ); ?></dt><dd><?php echo nl2br( esc_html( (string) $value ) ); ?></dd></div><?php endforeach; ?></dl>
                <?php do_action( 'hmdia_registration_form_submission_attachments', $row ); ?>
                <div class="sav-submission-delivery"><span class="<?php echo $row->admin_email_sent ? 'is-sent' : 'is-failed'; ?>"><i aria-hidden="true"></i><?php echo esc_html( $row->admin_email_sent ? __( 'Admin email sent', 'hmdia-login-registration' ) : __( 'Admin email not sent', 'hmdia-login-registration' ) ); ?></span><span class="<?php echo $row->user_email_sent ? 'is-sent' : 'is-failed'; ?>"><i aria-hidden="true"></i><?php echo esc_html( $row->user_email_sent ? __( 'Confirmation sent', 'hmdia-login-registration' ) : __( 'Confirmation not sent', 'hmdia-login-registration' ) ); ?></span></div>
                <footer><?php if ( 'spam' !== $row->status ) { self::action_form( $row->id, 'spam', __( 'Mark as spam', 'hmdia-login-registration' ) ); } else { self::action_form( $row->id, 'read', __( 'Not spam', 'hmdia-login-registration' ) ); } ?><?php self::action_form( $row->id, 'trash', __( 'Move to trash', 'hmdia-login-registration' ), 'sav-danger-action' ); ?></footer>
            </section>
        </div>
        <?php
    }

    public function page() {
        if ( ! self::contact_available() ) {
            wp_die( esc_html__( 'The HMDIA Contact Form is unavailable.', 'hmdia-login-registration' ), esc_html__( 'Contact Form unavailable', 'hmdia-login-registration' ), array( 'response' => 403 ) );
        }
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only admin filter type validation after manage_options; marking a row read separately verifies a row-bound nonce.
        HMDIA_Registration_Security::require_get_shape( array( 'status', 'period', 's', 'paged', 'submission', '_sav_read_nonce' ) );
        self::ensure_table();
        self::maybe_cleanup();
        global $wpdb;
        $filters = self::request_filters();
        $params = array();
        $where = self::where_sql( $filters, $params );
        $per_page = 50;
        $page = max( 1, isset( $_GET['paged'] ) ? absint( $_GET['paged'] ) : 1 ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $offset = ( $page - 1 ) * $per_page;
        $table = self::table_name();
        $total = absint( $wpdb->get_var( self::prepare_query( "SELECT COUNT(*) FROM {$table} WHERE {$where}", $params ) ) ); // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared -- Plugin-owned inbox table has no WordPress CRUD API or row cache; bounded admin/privacy reads and writes require current submission state. prepare_query() calls wpdb::prepare; where_sql() supplies only fixed fragments with bound filter placeholders and trusted table names.
        $rows_params = array_merge( $params, array( $per_page, $offset ) );
        $rows = $wpdb->get_results( self::prepare_query( "SELECT * FROM {$table} WHERE {$where} ORDER BY created_at DESC, id DESC LIMIT %d OFFSET %d", $rows_params ) ); // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared -- Plugin-owned inbox table has no WordPress CRUD API or row cache; bounded admin/privacy reads and writes require current submission state. prepare_query() calls wpdb::prepare; where_sql() supplies only fixed fragments with bound filter placeholders and trusted table names.
        $counts = self::counts();
        $open_id = isset( $_GET['submission'] ) ? absint( $_GET['submission'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $open_row = $open_id ? self::row( $open_id ) : null;
        $read_nonce = isset( $_GET['_sav_read_nonce'] ) && is_scalar( $_GET['_sav_read_nonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_sav_read_nonce'] ) ) : '';
        if ( $open_row && 'new' === $open_row->status && wp_verify_nonce( $read_nonce, 'sav_read_submission_' . $open_id ) ) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Plugin-owned inbox table has no WordPress CRUD API or row cache; bounded admin/privacy reads and writes require current submission state.
            $updated = $wpdb->update( $table, array( 'status' => 'read' ), array( 'id' => $open_row->id, 'status' => 'new' ), array( '%s' ), array( '%d', '%s' ) );
            if ( 1 === $updated ) {
                $open_row->status = 'read';
                $counts['new'] = max( 0, $counts['new'] - 1 );
                $counts['read']++;
            }
        }
        ?>
        <div class="wrap sav-admin-wrap sav-form-submissions-page">
            <div class="sav-submissions-heading"><div><span class="sav-submissions-kicker"><?php esc_html_e( 'HMDIA Login & Registration', 'hmdia-login-registration' ); ?></span><h1><?php esc_html_e( 'Form Submissions', 'hmdia-login-registration' ); ?></h1><p><?php esc_html_e( 'Review messages submitted through active HMDIA general forms.', 'hmdia-login-registration' ); ?></p></div><form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><input type="hidden" name="action" value="hmdia_registration_export_form_submissions"><input type="hidden" name="status" value="<?php echo esc_attr( $filters['status'] ); ?>"><input type="hidden" name="period" value="<?php echo esc_attr( $filters['period'] ); ?>"><input type="hidden" name="s" value="<?php echo esc_attr( $filters['search'] ); ?>"><?php wp_nonce_field( 'sav_export_form_submissions' ); ?><button type="submit" class="button"><span class="dashicons dashicons-download" aria-hidden="true"></span><span><?php esc_html_e( 'Export CSV', 'hmdia-login-registration' ); ?></span></button></form></div>
            <div class="sav-submission-metrics">
                <?php foreach ( array( 'new' => array( __( 'New', 'hmdia-login-registration' ), 'dashicons-email-alt' ), 'read' => array( __( 'Read', 'hmdia-login-registration' ), 'dashicons-yes-alt' ), 'spam' => array( __( 'Spam', 'hmdia-login-registration' ), 'dashicons-shield' ), 'total' => array( __( 'Total', 'hmdia-login-registration' ), 'dashicons-forms' ) ) as $key => $metric ) : ?><article class="sav-submission-metric is-<?php echo esc_attr( $key ); ?>"><span class="dashicons <?php echo esc_attr( $metric[1] ); ?>" aria-hidden="true"></span><div><strong><?php echo esc_html( number_format_i18n( $counts[ $key ] ) ); ?></strong><span><?php echo esc_html( $metric[0] ); ?></span></div></article><?php endforeach; ?>
            </div>
            <article class="sav-card sav-submissions-card">
                <form method="get" class="sav-submission-filters"><input type="hidden" name="page" value="hmdia-registration-form-submissions"><label class="sav-submission-search"><span class="dashicons dashicons-search" aria-hidden="true"></span><input type="search" name="s" value="<?php echo esc_attr( $filters['search'] ); ?>" placeholder="<?php esc_attr_e( 'Search sender, email or subject', 'hmdia-login-registration' ); ?>"></label><select name="status" aria-label="<?php esc_attr_e( 'Status', 'hmdia-login-registration' ); ?>"><option value="all"><?php esc_html_e( 'All statuses', 'hmdia-login-registration' ); ?></option><?php foreach ( array( 'new', 'read', 'spam', 'trash' ) as $status ) : ?><option value="<?php echo esc_attr( $status ); ?>" <?php selected( $filters['status'], $status ); ?>><?php echo esc_html( self::status_label( $status ) ); ?></option><?php endforeach; ?></select><select name="period" aria-label="<?php esc_attr_e( 'Period', 'hmdia-login-registration' ); ?>"><option value="all"><?php esc_html_e( 'All time', 'hmdia-login-registration' ); ?></option><option value="7" <?php selected( $filters['period'], '7' ); ?>><?php esc_html_e( 'Last 7 days', 'hmdia-login-registration' ); ?></option><option value="30" <?php selected( $filters['period'], '30' ); ?>><?php esc_html_e( 'Last 30 days', 'hmdia-login-registration' ); ?></option><option value="90" <?php selected( $filters['period'], '90' ); ?>><?php esc_html_e( 'Last 90 days', 'hmdia-login-registration' ); ?></option></select><button type="submit" class="button button-primary"><?php esc_html_e( 'Filter', 'hmdia-login-registration' ); ?></button></form>
                <div class="sav-submission-table-wrap"><table class="sav-submission-table"><thead><tr><th><?php esc_html_e( 'Submission', 'hmdia-login-registration' ); ?></th><th><?php esc_html_e( 'Form', 'hmdia-login-registration' ); ?></th><th><?php esc_html_e( 'Sender', 'hmdia-login-registration' ); ?></th><th><?php esc_html_e( 'Status', 'hmdia-login-registration' ); ?></th><th><?php esc_html_e( 'Date', 'hmdia-login-registration' ); ?></th><th></th></tr></thead><tbody>
                    <?php foreach ( $rows as $row ) : ?><tr class="<?php echo 'new' === $row->status ? 'is-new' : ''; ?>"><td><a class="sav-submission-title" href="<?php echo esc_url( self::view_url( $row->id ) ); ?>"><strong><?php echo esc_html( $row->subject ? $row->subject : __( '(No subject)', 'hmdia-login-registration' ) ); ?></strong><span>#<?php echo esc_html( $row->id ); ?></span></a></td><td><span class="sav-submission-form-chip"><?php echo esc_html( $row->form_label ); ?></span></td><td><div class="sav-submission-table-sender"><strong><?php echo esc_html( $row->sender_name ? $row->sender_name : __( 'Anonymous visitor', 'hmdia-login-registration' ) ); ?></strong><span><?php echo esc_html( $row->sender_email ); ?></span></div></td><td><span class="sav-submission-status is-<?php echo esc_attr( $row->status ); ?>"><?php echo esc_html( self::status_label( $row->status ) ); ?></span></td><td><time datetime="<?php echo esc_attr( mysql2date( 'c', $row->created_at, false ) ); ?>"><?php echo esc_html( get_date_from_gmt( $row->created_at, get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) ) ); ?></time></td><td><a class="button sav-submission-view" href="<?php echo esc_url( self::view_url( $row->id ) ); ?>"><?php esc_html_e( 'View', 'hmdia-login-registration' ); ?></a></td></tr><?php endforeach; ?>
                    <?php if ( ! $rows ) : ?><tr><td colspan="6" class="sav-submission-empty"><span class="dashicons dashicons-email-alt" aria-hidden="true"></span><strong><?php esc_html_e( 'No submissions found', 'hmdia-login-registration' ); ?></strong><span><?php esc_html_e( 'New valid Contact Form messages will appear here.', 'hmdia-login-registration' ); ?></span></td></tr><?php endif; ?>
                </tbody></table></div>
                <?php self::pagination( $total, $page, $per_page ); ?>
            </article>
            <?php self::drawer( $open_row ); ?>
        </div>
        <?php
    }

    public function submission_action() {
        if ( ! self::contact_available() ) {
            wp_die( esc_html__( 'The HMDIA Contact Form is unavailable.', 'hmdia-login-registration' ), esc_html__( 'Contact Form unavailable', 'hmdia-login-registration' ), array( 'response' => 403 ) );
        }
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'You are not allowed to do this.', 'hmdia-login-registration' ) );
        }
        $id = HMDIA_Registration_Security::post_id( 'submission_id' );
        $hmdia_nonce_result = wp_verify_nonce( HMDIA_Registration_Security::nonce_value(), 'sav_form_submission_action_' . $id );
        if ( false === $hmdia_nonce_result ) {
            wp_die( esc_html__( 'Security verification expired. Refresh the page and try again.', 'hmdia-login-registration' ), '', array( 'response' => 403 ) );
        }
        HMDIA_Registration_Security::require_post_shape( array( 'submission_id', 'command', 'return_url', '_wpnonce' ) );
        $command = isset( $_POST['command'] ) ? sanitize_key( wp_unslash( $_POST['command'] ) ) : '';
        $status_map = array( 'read' => 'read', 'new' => 'new', 'spam' => 'spam', 'trash' => 'trash', 'restore' => 'read' );
        if ( $id && isset( $status_map[ $command ] ) && self::table_ready() ) {
            global $wpdb;
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Plugin-owned inbox table has no WordPress CRUD API or row cache; bounded admin/privacy reads and writes require current submission state.
            $wpdb->update( self::table_name(), array( 'status' => $status_map[ $command ] ), array( 'id' => $id ), array( '%s' ), array( '%d' ) );
        }
        $return = isset( $_POST['return_url'] ) ? wp_validate_redirect( esc_url_raw( wp_unslash( $_POST['return_url'] ) ), self::filter_url() ) : self::filter_url();
        wp_safe_redirect( $return );
        exit;
    }

    /**
     * Export formula-like input as text without changing the stored submission.
     * CSV has no cell types; consumers must retain this text prefix on re-save.
     */
    private static function csv_text_cell( $value ) {
        $value = (string) $value;
        // The byte-level check also works when an imported value contains invalid UTF-8.
        if ( preg_match( '/\A[\s\x00-\x1f]*[=+@\-]/', $value ) || preg_match( '/\A[\s\x00-\x1f\p{Z}\x{FEFF}]*[=+@\-\x{FF1D}\x{FF0B}\x{FF0D}\x{FF20}]/u', $value ) || preg_match( '/\A[\t\r\n]/', $value ) ) {
            return "'" . $value;
        }
        return $value;
    }

    public function export_csv() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'You are not allowed to export submissions.', 'hmdia-login-registration' ) );
        }
        $hmdia_nonce_result = wp_verify_nonce( HMDIA_Registration_Security::nonce_value(), 'sav_export_form_submissions' );
        if ( false === $hmdia_nonce_result ) {
            wp_die( esc_html__( 'Security verification expired. Refresh the page and try again.', 'hmdia-login-registration' ), '', array( 'response' => 403 ) );
        }

        HMDIA_Registration_Security::require_post_shape( array( 'status', 'period', 's', '_wpnonce' ) );
        if ( ! self::contact_available() ) {
            wp_die( esc_html__( 'The HMDIA Contact Form is unavailable.', 'hmdia-login-registration' ), esc_html__( 'Contact Form unavailable', 'hmdia-login-registration' ), array( 'response' => 403 ) );
        }
        if ( ! self::table_ready() ) {
            wp_die( esc_html__( 'No submissions are available.', 'hmdia-login-registration' ) );
        }
        $filters = array(
            'status' => isset( $_POST['status'] ) ? sanitize_key( wp_unslash( $_POST['status'] ) ) : 'all',
            'period' => isset( $_POST['period'] ) ? sanitize_key( wp_unslash( $_POST['period'] ) ) : 'all',
            'search' => isset( $_POST['s'] ) ? sanitize_text_field( wp_unslash( $_POST['s'] ) ) : '',
        );
        if ( ! in_array( $filters['status'], array( 'all', 'new', 'read', 'spam', 'trash' ), true ) ) { $filters['status'] = 'all'; }
        if ( ! in_array( $filters['period'], array( 'all', '7', '30', '90' ), true ) ) { $filters['period'] = 'all'; }
        $params = array();
        $where = self::where_sql( $filters, $params );
        global $wpdb;
        $rows = $wpdb->get_results( self::prepare_query( "SELECT * FROM " . self::table_name() . " WHERE {$where} ORDER BY created_at DESC LIMIT 10000", $params ) ); // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQL.NotPrepared -- Plugin-owned inbox table has no WordPress CRUD API or row cache; bounded admin/privacy reads and writes require current submission state. prepare_query() calls wpdb::prepare; where_sql() supplies only fixed fragments with bound filter placeholders and trusted table names.
        nocache_headers();
        header( 'Content-Type: text/csv; charset=UTF-8' );
        header( 'Content-Disposition: attachment; filename="hmdia-form-submissions-' . gmdate( 'Y-m-d' ) . '.csv"' );
        $output = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
        fwrite( $output, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite
        fputcsv( $output, array( 'ID', 'Form', 'Name', 'Email', 'Subject', 'Status', 'Submitted', 'Fields' ) );
        foreach ( $rows as $row ) {
            $cells = array_map( array( __CLASS__, 'csv_text_cell' ), array( $row->id, $row->form_label, $row->sender_name, $row->sender_email, $row->subject, $row->status, $row->created_at, $row->payload ) );
            fputcsv( $output, $cells, ',', '"', '' );
        }
        fclose( $output ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
        exit;
    }

    public static function privacy_export_rows( $email ) {
        $email = sanitize_email( $email );
        if ( ! is_email( $email ) || ! self::table_ready() ) {
            return array();
        }
        global $wpdb;
        $rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM " . self::table_name() . " WHERE sender_email = %s ORDER BY created_at DESC LIMIT 500", $email ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared -- Plugin-owned inbox table has no WordPress CRUD API or row cache; bounded admin/privacy reads and writes require current submission state.
        $data = array();
        foreach ( $rows as $row ) {
            $payload = json_decode( (string) $row->payload, true );
            $items = array(
                array( 'name' => __( 'Form', 'hmdia-login-registration' ), 'value' => $row->form_label ),
                array( 'name' => __( 'Subject', 'hmdia-login-registration' ), 'value' => $row->subject ),
                array( 'name' => __( 'Submitted', 'hmdia-login-registration' ), 'value' => $row->created_at ),
            );
            foreach ( is_array( $payload ) ? $payload : array() as $key => $value ) {
                $items[] = array( 'name' => ucwords( str_replace( '_', ' ', $key ) ), 'value' => (string) $value );
            }
            $data[] = array( 'group_id' => 'hmdia-form-submissions', 'group_label' => __( 'HMDIA form submissions', 'hmdia-login-registration' ), 'item_id' => 'hmdia-form-submission-' . $row->id, 'data' => $items );
        }
        return $data;
    }

    public static function privacy_erase_rows( $email ) {
        $email = sanitize_email( $email );
        if ( ! is_email( $email ) || ! self::table_ready() ) {
            return false;
        }
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Plugin-owned inbox table has no WordPress CRUD API or row cache; bounded admin/privacy reads and writes require current submission state.
        $removed = 0 < (int) $wpdb->delete( self::table_name(), array( 'sender_email' => $email ), array( '%s' ) );
        if ( $removed ) {
            do_action( 'hmdia_registration_contact_submissions_erased', $email );
        }
        return $removed;
    }
}
