<?php

/**
 * Service class for Google Sheet Connector
 * @since 1.0
 */
if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

/**
 * Gs_Connector_Service Class
 *
 * @since 1.0
 */
class GFGS_Connector_Service
{

    protected $_short_title = 'Googlesheet';
     /* Tracks which notices ('privacy' / 'gdpr') have already been rendered during the current page load. */
    private static $gscgff_rendered_notices = array();

    /**
     *  Set things up.
     *  @since 1.0
     */
    public function __construct()
    {
        add_action('wp_ajax_verify_code_integation', array($this, 'verify_code_integation'));
        add_action('wp_ajax_deactivate_gs_code_integation', array($this, 'deactivate_gs_code_integation'));
        add_action('wp_ajax_gfgs_clear_log', array($this, 'gfgs_clear_logs'));
        // clear debug logs method using ajax for system status tab
        add_action('wp_ajax_gf_clear_debug_log', array($this, 'gf_clear_debug_logs'));
        add_action('wp_ajax_gs_gravity_install_plugin', array($this, 'gs_gravity_install_plugin'));

        add_action('wp_ajax_gs_gravity_activate_plugin', array($this, 'gs_gravity_activate_plugin'));
        add_action("wp_ajax_gs_gravity_deactivate_plugin", array($this, "gs_gravity_deactivate_plugin"));
        // add_action('admin_init', array($this, 'execute_post_data'));

        add_action('wp_ajax_gscgff_save_uninstall_settings_ajax_free', array($this, 'gscgff_save_uninstall_settings_ajax_free'));

        /* Install Gravity Forms plugin */
        add_action('wp_ajax_gscgff_install_plugin', array($this, 'gscgff_install_plugin'));

        /* Activate Gravity Forms plugin */
        add_action('wp_ajax_gscgff_activate_plugin', array($this, 'gscgff_activate_plugin'));

        /* Deactivate Gravity Forms plugin */
        add_action('wp_ajax_gscgff_deactivate_plugin', array($this, 'gscgff_deactivate_plugin'));

        /** Clear Debug Log file */
        add_action('wp_ajax_gscgff_clear_log', array($this, 'gscgff_clear_log'));

        add_action('wp_ajax_dismiss_pro_notice', array($this, 'gsheet_dismiss_pro_notice'));

        /* dismiss  notification */
        add_action('wp_ajax_gscgff_dismiss_notice', array($this, 'gscgff_dismiss_notice_callback'));

        /* snooze notitiacation  */
        add_action('wp_ajax_gscgff_snooze_notice', array($this, 'gscgff_snooze_notice_callback'));

        /** clear error log table  */
        add_action('wp_ajax_gscgff_clear_error_logs', array($this, 'gscgff_clear_error_logs'));

        /* live form preview on the GDPR & Privacy Policy tab */
        add_action('wp_ajax_gscgff_preview_form', array($this, 'gscgff_preview_form_callback'));

        add_action('wp_ajax_gscgff_save_privacy_setting',array($this,'gscgff_save_privacy_setting_callback'));

         /* append the GDPR / Privacy notice and branding credit below Gravity Forms */
        add_filter('gform_get_form_filter', array($this, 'gscgff_append_frontend_privacy_notice'), 10, 2);

        /* fallback: append the Privacy Policy notice to the Privacy Policy page content */
         add_filter('the_content', array($this, 'gscgff_append_page_notice_fallback'), 20);

        add_action('wp_enqueue_scripts', array($this, 'gscgff_register_frontend_css'));
    }

    /**
     * Deactivate a plugin via AJAX request.
     *
     * Handles:
     * - Verifies AJAX nonce for security (CSRF protection)
     * - Checks user capability to deactivate plugins
     * - Retrieves and sanitizes plugin slug from request
     * - Validates plugin slug using WordPress core function
     * - Attempts plugin deactivation
     * - Confirms whether deactivation was successful
     * - Logs errors for debugging purposes
     * - Returns JSON success or error response
     *
     * @since 1.0.0
     * @return void
     */
    function gs_gravity_deactivate_plugin()
    {
        // Nonce verification
        check_ajax_referer('gs_gravity_ajax_nonce', 'security');

        // Check if user has permission to deactivate plugins
        if (!current_user_can('activate_plugins')) {
            GravityForms_GsFree_Connector_Utility::gfgs_debug_log('Error: User lacks permission to deactivate plugins.');
            wp_send_json_error(esc_html__('You do not have permission to deactivate plugins.', 'gsheetconnector-gravity-forms'));
        }
        // Safely fetch plugin slug.
        $plugin_slug = filter_input(INPUT_POST, 'plugin_slug', FILTER_SANITIZE_STRING);

        if (empty($plugin_slug)) {
            GravityForms_GsFree_Connector_Utility::gfgs_debug_log('Error: Plugin slug missing or invalid.');
            wp_send_json_error(esc_html__('Invalid plugin slug.', 'gsheetconnector-gravity-forms'));
        }

        // Validate plugin slug using core function.
        $validate = validate_plugin($plugin_slug);
        if (is_wp_error($validate)) {
            GravityForms_GsFree_Connector_Utility::gfgs_debug_log('Error: ' . $validate->get_error_message());
            wp_send_json_error(esc_html($validate->get_error_message()));
        }

        // Attempt to deactivate the plugin.
        deactivate_plugins($plugin_slug);

        // Confirm deactivation.
        if (is_plugin_active($plugin_slug)) {
            GravityForms_GsFree_Connector_Utility::gfgs_debug_log("Error: Plugin deactivation failed - {$plugin_slug}");
            wp_send_json_error(esc_html__('Failed to deactivate plugin.', 'gsheetconnector-gravity-forms'));
        }

        // Success.
        wp_send_json_success(esc_html__('Plugin deactivated successfully.', 'gsheetconnector-gravity-forms'));
    }


    /**
     * Install or upgrade a plugin via AJAX request.
     *
     * Handles:
     * - Verifies nonce for security (CSRF protection)
     * - Checks user capabilities (install/update plugins)
     * - Validates plugin slug and download URL
     * - Restricts downloads to WordPress.org sources only
     * - Verifies remote package via HEAD request
     * - Installs or upgrades plugin using WP Upgrader API
     * - Returns JSON success or error response
     *
     * @since 1.0.0
     * @return void
     */
    function gs_gravity_install_plugin()
    {
        // 1) CSRF check
        check_ajax_referer('gs_gravity_ajax_nonce', 'security');

        // 2) AuthZ: only admins (or specific capability).
        if (! current_user_can('install_plugins') && ! current_user_can('update_plugins')) {
            wp_send_json_error(
                array('message' => esc_html__('You do not have permission to install or update plugins.', 'gsheetconnector-gravity-forms'))
            );
        }

        // 3) Fetch and sanitize input.
        $plugin_slug  = filter_input(INPUT_POST, 'plugin_slug', FILTER_SANITIZE_STRING);
        $download_url = filter_input(INPUT_POST, 'download_url', FILTER_SANITIZE_URL);

        if (empty($plugin_slug) || empty($download_url)) {
            wp_send_json_error(
                array('message' => esc_html__('Missing or invalid parameters.', 'gsheetconnector-gravity-forms'))
            );
        }
        // 4) Validate URL format.
        if (! wp_http_validate_url($download_url)) {
            wp_send_json_error(
                array('message' => esc_html__('Invalid download URL.', 'gsheetconnector-gravity-forms'))
            );
        }

        // 5) Restrict to WordPress.org downloads.
        $allowed_hosts = array('downloads.wordpress.org');
        $host          = wp_parse_url($download_url, PHP_URL_HOST);

        if (! in_array($host, $allowed_hosts, true)) {
            wp_send_json_error(
                array('message' => esc_html__('Unsupported download source.', 'gsheetconnector-gravity-forms'))
            );
        }

        // 6) Ensure correct path prefix.
        if (
            stripos($download_url, 'https://downloads.wordpress.org/plugin/') !== 0 &&
            stripos($download_url, 'https://downloads.wordpress.org/releases/') !== 0
        ) {
            wp_send_json_error(
                array('message' => esc_html__('Unsupported download path.', 'gsheetconnector-gravity-forms'))
            );
        }

        // 7) Include upgrader APIs.
        require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
        require_once ABSPATH . 'wp-admin/includes/plugin-install.php';
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/update.php';

        // 8) Validate package via HEAD request.
        $head = wp_remote_head(
            $download_url,
            array(
                'timeout'     => 15,
                'redirection' => 5,
            )
        );

        if (is_wp_error($head)) {
            // Fallback to GET if HEAD is blocked.
            $head = wp_remote_get(
                $download_url,
                array(
                    'method'      => 'HEAD',
                    'timeout'     => 15,
                    'redirection' => 5,
                )
            );
        }

        if (is_wp_error($head)) {
            wp_send_json_error(
                array('message' => esc_html__('Could not verify plugin package.', 'gsheetconnector-gravity-forms'))
            );
        }

        $ct = wp_remote_retrieve_header($head, 'content-type');
        if ($ct && stripos($ct, 'zip') === false && stripos($ct, 'octet-stream') === false) {
            wp_send_json_error(
                array('message' => esc_html__('Package is not a valid ZIP file.', 'gsheetconnector-gravity-forms'))
            );
        }

        $len = (int) wp_remote_retrieve_header($head, 'content-length');
        if ($len && $len > 50 * 1024 * 1024) { // 50MB limit.
            wp_send_json_error(
                array('message' => esc_html__('Plugin package is too large.', 'gsheetconnector-gravity-forms'))
            );
        }

        // 9) Perform the install/upgrade.
        $upgrader = new Plugin_Upgrader(new WP_Ajax_Upgrader_Skin());
        $result   = $upgrader->install($download_url);

        if (is_wp_error($result)) {
            wp_send_json_error(
                array('message' => esc_html__('Installation failed: ', 'gsheetconnector-gravity-forms') . esc_html($result->get_error_message()))
            );
        }

        wp_send_json_success(
            array('message' => esc_html__('Plugin installed successfully.', 'gsheetconnector-gravity-forms'))
        );
    }

    /**
     * Activate a plugin via AJAX request.
     *
     * Handles:
     * - Nonce verification for security
     * - User capability check (activate_plugins)
     * - Validates plugin slug existence
     * - Activates plugin using WordPress API
     * - Logs errors if activation fails
     * - Returns JSON response
     *
     * @since 1.0.0
     * @return void
     */
    function gs_gravity_activate_plugin()
    {
        // 1) Nonce verification.
        check_ajax_referer('gs_gravity_ajax_nonce', 'security');

        // 2) Permission check.
        if (! current_user_can('activate_plugins')) {
            GravityForms_GsFree_Connector_Utility::gfgs_debug_log('Permission denied for plugin activation.');
            wp_send_json_error(
                array('message' => esc_html__('You do not have permission to activate plugins.', 'gsheetconnector-gravity-forms'))
            );
        }

        // 3) Fetch and sanitize plugin slug.
        $plugin_slug = filter_input(INPUT_POST, 'plugin_slug', FILTER_SANITIZE_STRING);


        if (empty($plugin_slug)) {
            GravityForms_GsFree_Connector_Utility::gfgs_debug_log('Missing plugin slug for activation.');
            wp_send_json_error(
                array('message' => esc_html__('Missing plugin slug.', 'gsheetconnector-gravity-forms'))
            );
        }


        // 4) Validate plugin.
        if (! function_exists('get_plugins')) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }
        $all_plugins = get_plugins();

        if (! isset($all_plugins[$plugin_slug])) {
            GravityForms_GsFree_Connector_Utility::gfgs_debug_log('Invalid plugin slug: ' . esc_html($plugin_slug));
            wp_send_json_error(
                array('message' => esc_html__('Invalid plugin slug.', 'gsheetconnector-gravity-forms'))
            );
        }

        // 5) Load plugin functions.
        if (! function_exists('activate_plugin')) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }

        // 6) Attempt activation.
        $activated = activate_plugin($plugin_slug);

        if (is_wp_error($activated)) {
            GravityForms_GsFree_Connector_Utility::gfgs_debug_log(
                'Activation failed: ' . esc_html($activated->get_error_message())
            );
            wp_send_json_error(
                array('message' => esc_html__('Plugin activation failed.', 'gsheetconnector-gravity-forms'))
            );
        }


        // 7) Success response.
        wp_send_json_success(
            array('message' => esc_html__('Plugin activated successfully.', 'gsheetconnector-gravity-forms'))
        );
    }

    /**
     * Verify Google Sheet integration code via AJAX.
     *
     * Handles:
     * - Nonce verification
     * - Sanitizes and stores access code
     * - Initiates Google Sheets authentication
     * - Updates verification status
     * - Returns JSON success or error
     *
     * @since 1.0.0
     * @return void
     */
    public function verify_code_integation()
    {

        try {
            // nonce check
            check_ajax_referer('gf-ajax-nonce', 'security');
            if (!gscgff_current_user_can_manage()) {
                wp_send_json_error(null, 403);
            }


            /* sanitize incoming data */
            $Code = isset($_POST['code']) ? sanitize_text_field(wp_unslash($_POST['code'])) : '';

            update_option('gfgs_access_code', $Code);

            if (get_option('gfgs_access_code') != '') {
                include_once(GRAVITY_GOOGLESHEET_ROOT . '/lib/google-sheets.php');
                Gfgscf_googlesheet::preauth(get_option('gfgs_access_code'));
                //update_option('gfgs_verify', 'valid');
                // After validation fetch sheetname and tabs from the user account 
                wp_send_json_success();
            } else {
                update_option('gfgs_verify', 'invalid');
                wp_send_json_error();
            }
        } catch (Exception $e) {
            /*GravityForms_GsFree_Connector_Utility::gfgs_debug_log('Error during verification: ' . $e->getMessage());*/
            wp_send_json_error();
        }
    }

    /**
     * Deactivate Google Sheets integration.
     *
     * Handles:
     * - Nonce verification
     * - Revokes stored access token
     * - Deletes all related plugin options
     * - Returns JSON success or error
     *
     * @since 1.0.0
     * @return void
     */
    public function deactivate_gs_code_integation()
    {
        try {
            // nonce check
            check_ajax_referer('gf-ajax-nonce', 'security');
            if (!gscgff_current_user_can_manage()) {
                wp_send_json_error(null, 403);
            }


            if (get_option('gfgs_token') !== '') {

                $accesstoken = get_option('gfgs_token');
                $client = new Gfgscf_googlesheet();
                $client->revokeToken_auto($accesstoken);

                delete_option('gfgs_feeds');
                delete_option('gfgs_sheetId');
                delete_option('gfgs_token');
                delete_option('gfgs_access_code');
                delete_option('gfgs_verify');
                wp_send_json_success();
            } else {
                wp_send_json_error();
            }
        } catch (Exception $e) {
            GravityForms_GsFree_Connector_Utility::gfgs_debug_log('Error during deactivation: ' . $e->getMessage());
            // Handle any exceptions thrown during deactivation


            wp_send_json_error();
        }
    }

    /**
     * Clear custom plugin log file via AJAX.
     *
     * Handles:
     * - Nonce verification
     * - Checks if debug log file exists
     * - Uses WP Filesystem API to clear file contents
     * - Returns success or failure message
     *
     * @since 1.0.0
     * @return void
     */
    public function gfgs_clear_logs()
    {
        try {
            // nonce check
            check_ajax_referer('gf-ajax-nonce', 'security');
            if (!gscgff_current_user_can_manage()) {
                wp_send_json_error(null, 403);
            }


            $wpexistDebugFile = get_option('gf_gs_debug_log_file');
            $clear_file_msg = '';

            if (!empty($wpexistDebugFile) && file_exists($wpexistDebugFile)) {
                // Initialize WP Filesystem
                if (!function_exists('request_filesystem_credentials')) {
                    require_once ABSPATH . 'wp-admin/includes/file.php';
                }
                if (WP_Filesystem()) {
                    global $wp_filesystem;
                    // Clear the file content
                    $wp_filesystem->put_contents($wpexistDebugFile, '', FS_CHMOD_FILE);
                    $clear_file_msg = 'Logs are cleared.';
                } else {
                    $clear_file_msg = 'Could not initialize WP Filesystem API.';
                }
            } else {
                $clear_file_msg = 'No log file exists to clear logs.';
            }

            wp_send_json_success($clear_file_msg);
        } catch (Exception $e) {
            GravityForms_GsFree_Connector_Utility::gfgs_debug_log($e->getMessage());
            wp_send_json_error();
        }
    }

    /**
     * Clear WordPress debug.log file via AJAX (System Status tab).
     *
     * Handles:
     * - Nonce verification
     * - Initializes WP Filesystem API
     * - Empties debug.log file if exists
     * - Returns JSON response
     *
     * @since 1.0.0
     * @return void
     */
    public function gf_clear_debug_logs()
    {
        // nonce check
        check_ajax_referer('gf-ajax-nonce', 'security');
        if (!gscgff_current_user_can_manage()) {
            wp_send_json_error(null, 403);
        }


        if (!function_exists('request_filesystem_credentials')) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
        }

        if (WP_Filesystem()) {
            global $wp_filesystem;

            $file_path = method_exists('GravityForms_GsFree_Connector_Utility', 'get_debug_log_file')
                ? GravityForms_GsFree_Connector_Utility::get_debug_log_file()
                : WP_CONTENT_DIR . '/debug.log';

            if ($wp_filesystem->exists($file_path)) {
                $wp_filesystem->put_contents($file_path, '', FS_CHMOD_FILE); // Empty the file
            }

            wp_send_json_success();
        } else {
            wp_send_json_error('Filesystem could not be initialized.');
        }
    }

    /**
     * Get list of Gravity Forms connected to Google Sheets.
     *
     * Handles:
     * - Checks if Gravity Forms table exists
     * - Fetches form ID and title
     * - Returns array of forms
     *
     * @since 1.0.0
     * @return array
     */
    public function get_forms_connected_to_sheet()
    {
        global $wpdb;
        $table_name = $wpdb->base_prefix . 'gf_form';

        // Check if the Gravity Forms table exists
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $result = $wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $table_name));
        $query = [];

        if ($result === $table_name) {
            // Fetch all forms ordered by ID
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            $query = $wpdb->get_results(
                "SELECT id, title FROM {$wpdb->prefix}gf_form ORDER BY id"
            );
            // Alternatively: Join with postmeta table if needed
            // $query = $wpdb->get_results("SELECT * FROM {$wpdb->base_prefix}gf_form AS gf JOIN {$wpdb->base_prefix}postmeta AS pm ON gf.id = pm.post_id WHERE pm.meta_key = 'gfgs_settings'");
        }

        return $query;
    }

    /**
     * Get all Google Sheets feeds with form, feed and sheet names.
     *
     * Same data as the feed table on the plugin dashboard page.
     *
     * @since 1.7.0
     * @return array[] Each item: form_id, form_title, feed_name, sheet_id, sheet_name, tab_id, tab_name.
     */
    public function gscgff_get_feed_sheet_list()
    {
        global $wpdb;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $rows = $wpdb->get_results(
            "SELECT f.id, f.meta, f.form_id, gf.title AS form_title
            FROM {$wpdb->prefix}gf_addon_feed f
            LEFT JOIN {$wpdb->prefix}gf_form gf ON gf.id = f.form_id
            WHERE f.addon_slug = 'gsheetconnector-gravity-forms'
            ORDER BY f.id DESC"
        );

        $feeds = array();
        if (empty($rows)) {
            return $feeds;
        }

        foreach ($rows as $row) {
            $meta     = maybe_unserialize($row->meta);
            $settings = is_array($meta) ? $meta : json_decode($meta, true);

            if (empty($settings)) {
                continue;
            }

            $sheet_id   = isset($settings['gf-gs-sheet-id']) ? $settings['gf-gs-sheet-id'] : '';
            $sheet_name = isset($settings['gf-gs-sheet-name']) ? $settings['gf-gs-sheet-name'] : '';
            $tab_id     = isset($settings['gf-gs-tab-id']) ? $settings['gf-gs-tab-id'] : '';
            $tab_name   = isset($settings['gf-gs-sheet-tab-name']) ? $settings['gf-gs-sheet-tab-name'] : '';

            $feeds[] = array(
                'form_id'    => (int) $row->form_id,
                'form_title' => ! empty($row->form_title) ? $row->form_title : '',
                'feed_name'  => isset($settings['feedName']) ? $settings['feedName'] : '',
                'sheet_id'   => $sheet_id,
                'sheet_name' => $sheet_name,
                'tab_id'     => $tab_id,
                'tab_name'   => $tab_name,
            );
        }

        return $feeds;
    }

    /**
     * Save uninstall settings via AJAX.
     *
     * Handles:
     * - Nonce verification
     * - Sanitizes uninstall setting value
     * - Updates option in database
     * - Returns JSON success
     *
     * @since 1.0.0
     * @return void
     */
    public function gscgff_save_uninstall_settings_ajax_free()
    {
        check_ajax_referer('gscgff-gravity-setting-ajax-nonce', 'security');
        if (!gscgff_current_user_can_manage()) {
            wp_send_json_error(null, 403);
        }


        $value = isset($_POST['uninstall_setting']) ? intval($_POST['uninstall_setting']) : 0;

        update_option('gscgff_uninstall_setting', $value);

        wp_send_json_success();
    }

    /**
     * Deactivate a plugin via AJAX.
     *
     * Handles:
     * - Nonce verification
     * - Permission check (activate_plugins)
     * - Validates plugin slug
     * - Ensures plugin exists before deactivation
     * - Deactivates plugin safely
     * - Returns JSON response
     *
     * @since 1.0.0
     * @return void
     */
    function gscgff_deactivate_plugin()
    {
        // nonce check
        check_ajax_referer('gscgff-ajax-nonce', 'security');

        if (!current_user_can('activate_plugins')) {
            wp_send_json_error('You do not have permission to deactivate plugins.');
        }

        if (!isset($_POST['plugin_slug'])) {
            wp_send_json_error('Plugin slug is missing.');
        }

        $plugin_slug = sanitize_text_field(wp_unslash($_POST['plugin_slug']));

        if (empty($plugin_slug)) {
            wp_send_json_error('Invalid plugin.');
        }

        // Ensure plugin exists before attempting to deactivate
        if (!file_exists(WP_PLUGIN_DIR . '/' . $plugin_slug)) {
            wp_send_json_error('Plugin not found.');
        }

        deactivate_plugins($plugin_slug);

        if (is_plugin_active($plugin_slug)) {
            wp_send_json_error('Failed to deactivate plugin.');
        }

        wp_send_json_success('Plugin deactivated successfully.');
    }

    /**
     * Install or upgrade plugin via AJAX (Free version handler).
     *
     * Handles:
     * - Nonce and permission validation
     * - Sanitizes plugin slug and download URL
     * - Checks if plugin already installed
     * - Performs upgrade if update available
     * - Installs plugin if not present
     * - Returns JSON response
     *
     * @since 1.0.0
     * @return void
     */
    public function gscgff_install_plugin()
    {

        // 🔐 Nonce verify
        if (! check_ajax_referer('gscgff-ajax-nonce', 'security', false)) {
            wp_send_json_error([
                'message' => __('Invalid security token', 'gsheetconnector-gravity-forms')
            ]);
        }

        // 🔐 Permission check
        if (! current_user_can('install_plugins')) {
            wp_send_json_error([
                'message' => __('You do not have permission to install plugin', 'gsheetconnector-gravity-forms')
            ]);
        }

        if (empty($_POST['plugin_slug']) || empty($_POST['download_url'])) {
            wp_send_json_error([
                'message' => __('Missing required parameters', 'gsheetconnector-gravity-forms')
            ]);
        }

        $plugin_slug  = sanitize_text_field(wp_unslash($_POST['plugin_slug']));
        $download_url = esc_url_raw(wp_unslash($_POST['download_url']));

        if (empty($plugin_slug) || empty($download_url)) {
            wp_send_json_error([
                'message' => __('Invalid plugin data', 'gsheetconnector-gravity-forms')
            ]);
        }

        // Required files
        require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
        require_once ABSPATH . 'wp-admin/includes/plugin-install.php';
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/update.php';
        require_once ABSPATH . 'wp-admin/includes/plugin.php';

        $upgrader = new Plugin_Upgrader(new WP_Ajax_Upgrader_Skin());

        $installed_plugins = get_plugins();
        $plugin_path = '';

        // 🔎 Find installed plugin
        foreach ($installed_plugins as $path => $details) {
            if (strpos($path, $plugin_slug . '/') === 0) {
                $plugin_path = $path;
                break;
            }
        }

        // ==============================
        // 🔄 If Installed → Upgrade
        // ==============================
        if ($plugin_path) {

            $update_plugins = get_site_transient('update_plugins');

            if (isset($update_plugins->response[$plugin_path])) {

                $result = $upgrader->upgrade($plugin_path);

                if (is_wp_error($result)) {
                    wp_send_json_error([
                        'message' => __('Upgrade failed: ', 'gsheetconnector-gravity-forms') . $result->get_error_message()
                    ]);
                }

                wp_send_json_success([
                    'message' => __('Plugin upgraded successfully', 'gsheetconnector-gravity-forms')
                ]);
            } else {

                wp_send_json_success([
                    'message' => __('Plugin already installed and up to date', 'gsheetconnector-gravity-forms')
                ]);
            }
        }

        // ==============================
        // 📦 Not Installed → Install
        // ==============================
        $result = $upgrader->install($download_url);

        if (is_wp_error($result)) {
            wp_send_json_error([
                'message' => __('Installation failed: ', 'gsheetconnector-gravity-forms') . $result->get_error_message()
            ]);
        }

        wp_send_json_success([
            'message' => __('Plugin installed successfully', 'gsheetconnector-gravity-forms')
        ]);
    }

    /**
     * Activate plugin via AJAX (Free version handler).
     *
     * Handles:
     * - Nonce verification
     * - Permission check
     * - Validates plugin slug
     * - Checks if already active
     * - Activates plugin
     * - Returns JSON response
     *
     * @since 1.0.0
     * @return void
     */
    public function gscgff_activate_plugin()
    {

        // 🔐 Verify nonce
        if (! check_ajax_referer('gscgff-ajax-nonce', 'security', false)) {
            wp_send_json_error(array(
                'message' => __('Invalid security token', 'gsheetconnector-gravity-forms')
            ));
        }

        // 🔐 Permission check
        if (! current_user_can('activate_plugins')) {
            wp_send_json_error(array(
                'message' => __('You do not have permission to activate plugin', 'gsheetconnector-gravity-forms')
            ));
        }

        // 🔎 Check plugin slug
        if (empty($_POST['plugin_slug'])) {
            wp_send_json_error(array(
                'message' => __('Plugin slug is missing', 'gsheetconnector-gravity-forms')
            ));
        }

        $plugin_slug = sanitize_text_field(wp_unslash($_POST['plugin_slug']));

        // Load required file
        if (! function_exists('activate_plugin')) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }

        // ✅ Check if already active
        if (is_plugin_active($plugin_slug)) {
            wp_send_json_success(array(
                'message' => __('Plugin is already activated', 'gsheetconnector-gravity-forms')
            ));
        }

        // 🚀 Activate plugin
        $result = activate_plugin($plugin_slug);

        if (is_wp_error($result)) {
            wp_send_json_error(array(
                'message' => $result->get_error_message()
            ));
        }

        wp_send_json_success(array(
            'message' => __('Plugin activated successfully', 'gsheetconnector-gravity-forms')
        ));
    }

    /**
     * Clear WordPress debug log file directly.
     *
     * Handles:
     * - Nonce verification
     * - Opens debug.log file in write mode
     * - Clears all contents
     * - Returns JSON success
     *
     * @since 1.0.0
     * @return void
     */
    public function gscgff_clear_log()
    {
        check_ajax_referer('gscgff-ajax-nonce', 'security');
        if (!gscgff_current_user_can_manage()) {
            wp_send_json_error(null, 403);
        }

        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
        $log_file = method_exists('GravityForms_GsFree_Connector_Utility', 'get_debug_log_file')
            ? GravityForms_GsFree_Connector_Utility::get_debug_log_file()
            : WP_CONTENT_DIR . '/debug.log';
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
        $handle = fopen($log_file, 'w');
        if ($handle) {
            // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
            fclose($handle);
        }
        wp_send_json_success();
    }

    /**
     * Handle AJAX request to dismiss the PRO notice.
     *
     * This function:
     * - Verifies the AJAX nonce for security.
     * - Sets a browser cookie to remember that the notice is dismissed.
     * - Cookie is valid for 7 days.
     * - Returns a JSON success or error response.
     *
     * @return void
     */
    public function gsheet_dismiss_pro_notice()
    {

        /*$nonce = isset($_POST['nonce']) ? sanitize_text_field($_POST['nonce']) : '';*/
        $nonce = isset($_POST['nonce']) ? sanitize_text_field(wp_unslash($_POST['nonce'])) : '';

        if (! wp_verify_nonce($nonce, 'gf-ajax-nonce')) {
            wp_send_json_error('Invalid nonce');
        }
        if (!gscgff_current_user_can_manage()) {
            wp_send_json_error(null, 403);
        }

        setcookie(
            'gsheet_pro_notice_dismissed',
            '1',
            time() + (7 * 24 * 60 * 60),
            COOKIEPATH,
            COOKIE_DOMAIN
        );

        wp_send_json_success();
    }


    public function gscgff_dismiss_notice_callback()
    {

        if (!isset($_POST['security']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['security'])), 'gf-ajax-nonce')) {
            wp_send_json_error('Invalid nonce');
        }
        if (!gscgff_current_user_can_manage()) {
            wp_send_json_error(null, 403);
        }

        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash
        if (!isset($_POST['key'])) {
            wp_send_json_error('Missing key');
        }

        $key = isset($_POST['key']) ? sanitize_text_field(wp_unslash($_POST['key'])) : '';

        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash
        $key = sanitize_text_field($_POST['key']);
        update_option('gscgff_notice_' . $key, 'dismissed');
        wp_send_json_success();
    }

    public function gscgff_snooze_notice_callback()
    {
        /*if (!isset($_POST['security']) || !wp_verify_nonce($_POST['security'], 'gf-ajax-nonce')) {*/
        if (!isset($_POST['security']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['security'])), 'gf-ajax-nonce')) {
            wp_send_json_error('Invalid nonce');
        }
        if (!gscgff_current_user_can_manage()) {
            wp_send_json_error(null, 403);
        }
        if (!isset($_POST['key'])) {
            wp_send_json_error('Missing key');
        }

        $key = sanitize_text_field(wp_unslash($_POST['key']));
        update_option('gscgff_notice_' . $key . '_time', time());
        wp_send_json_success();
    }


    public function gscgff_clear_error_logs()
    {
        if (
            !isset($_POST['nonce']) ||
            !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'gf-ajax-nonce')
        ) {
            wp_send_json_error(array(
                'message' => 'Security check failed.'
            ));
        }
        if (!gscgff_current_user_can_manage()) {
            wp_send_json_error(null, 403);
        }

        global $wpdb;
        $table = esc_sql($wpdb->prefix . 'gscgf_error_logs');
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Checking for custom table existence; no core caching API exists for this. Request is already nonce-verified above.
        $table_exists = $wpdb->get_var(
            $wpdb->prepare('SHOW TABLES LIKE %s', $table)
        );

        if ($table_exists !== $table) {
            wp_send_json_error(esc_html__('Error log table not found.', 'gsheetconnector-gravity-forms'), 404);
        }
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $wpdb->query("TRUNCATE TABLE {$table}");
        wp_send_json_success(array('message' => esc_html__('Logs are cleared.', 'gsheetconnector-gravity-forms')));
    }

    public function gscgff_default_privacy_text()
    {
        $google_link = '<a href="' . esc_url('https://policies.google.com/privacy') . '" target="_blank" rel="noopener noreferrer">'
            . esc_html__('Privacy Policy', 'gsheetconnector-gravity-forms') . '</a>';

        $gsc_link = '<a href="' . esc_url('https://www.gsheetconnector.com/privacy-policy') . '" target="_blank" rel="noopener noreferrer">'
            . esc_html__('GSheetConnector Privacy Policy', 'gsheetconnector-gravity-forms') . '</a>';

        $html  = '<p><strong>' . esc_html__('Contact Form Submissions and Google Sheets Integration', 'gsheetconnector-gravity-forms') . '</strong></p>';
        $html .= '<p>' . esc_html__('When you submit an inquiry through our website\'s contact forms, we collect the personal information you provide, such as your name, email address, phone number, and message details, for the purpose of processing your submission, responding to your inquiry, and providing relevant support.', 'gsheetconnector-gravity-forms') . '</p>';

        $html .= '<p><strong>' . esc_html__('Use of Third-Party Services', 'gsheetconnector-gravity-forms') . '</strong></p>';
        $html .= '<p>' . esc_html__('To manage and process form submissions, we may use the following third-party services:', 'gsheetconnector-gravity-forms') . '</p>';
        $html .= '<ul>';
        $html .= '<li><strong>' . esc_html__('Google Sheets (Google LLC):', 'gsheetconnector-gravity-forms') . '</strong> '
            . esc_html__('When a form is connected to Google Sheets, the submitted information may be transmitted to and stored in the connected Google spreadsheet. This allows us to organize submissions, manage inquiries, and follow up on requests. Google\'s handling of personal information is described in its', 'gsheetconnector-gravity-forms')
            . ' ' . $google_link . '.</li>';
        $html .= '<li><strong>' . esc_html__('GSheetConnector:', 'gsheetconnector-gravity-forms') . '</strong> '
            . esc_html__('We use GSheetConnector to integrate supported website forms with Google Sheets. The integration facilitates the transfer of form submission data between the website and the connected Google services. For more information about GSheetConnector\'s data handling practices, please review the', 'gsheetconnector-gravity-forms')
            . ' ' . $gsc_link . '.</li>';
        $html .= '</ul>';

        $html .= '<p><strong>' . esc_html__('Data Sharing and Retention', 'gsheetconnector-gravity-forms') . '</strong></p>';
        $html .= '<p>' . esc_html__('We do not sell personal information collected through our contact forms. Access to submitted information is limited to authorized personnel and service providers as necessary for the purposes described in this policy.', 'gsheetconnector-gravity-forms') . '</p>';
        $html .= '<p>' . esc_html__('We retain personal information only for as long as reasonably necessary to fulfill the purpose for which it was collected, provide support, maintain relevant records, or comply with applicable legal obligations. When the information is no longer required, we take appropriate steps to delete it, subject to applicable retention requirements.', 'gsheetconnector-gravity-forms') . '</p>';

        $html .= '<p><strong>' . esc_html__('Your Privacy Rights', 'gsheetconnector-gravity-forms') . '</strong></p>';
        $html .= '<p>' . esc_html__('Depending on your location and applicable data protection laws, you may have the right to request access to, correction of, or deletion of your personal information, or to object to or restrict certain processing activities. To exercise applicable rights or ask questions about how your information is handled, please contact us using the contact details provided on this website.', 'gsheetconnector-gravity-forms') . '</p>';

        return $html;
    }
    /**
     * Return the default GDPR notice text.
     *
     * @return string
     */
    public function gscgff_default_gdpr_text()
    {
        return '<span>' . esc_html__('Your form submission will be securely sent to and stored in Google Sheets to help us process your request and respond to your inquiry.', 'gsheetconnector-gravity-forms') . '</span>';
    }

    public function gscgff_preview_form_callback()
    {

        check_ajax_referer('gscgff-privacy-setting-ajax-nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Permission denied.', 'gsheetconnector-gravity-forms')));
        }

        $form_id = isset($_POST['form_id']) ? absint($_POST['form_id']) : 0;

        if (!$form_id) {
            wp_send_json_error(array('message' => __('Invalid form ID.', 'gsheetconnector-gravity-forms')));
        }

        if (!class_exists('GFAPI') || !GFAPI::get_form($form_id)) {
            wp_send_json_error(array('message' => __('Gravity Form not found.', 'gsheetconnector-gravity-forms')));
        }

        $html = do_shortcode('[gravityform id="' . $form_id . '" title="false" description="false" ajax="false"]');

        wp_send_json_success(array('html' => $html));
    }

    /**
 * AJAX handler: save the Privacy Policy, GDPR notice and branding settings in one request.
 *
 * @return void
 */
public function gscgff_save_privacy_setting_callback()
{
   check_ajax_referer('gscgff-privacy-setting-ajax-nonce', 'nonce');

   if (!current_user_can('manage_options')) {
      wp_send_json_error(array('message' => __('Permission denied.', 'gsheetconnector-gravity-forms')));
   }

   $branding_display = isset($_POST['gscgff_branding_display'])
      ? sanitize_key(wp_unslash($_POST['gscgff_branding_display']))
      : 'visible';

   $settings = array(
      'privacy' => array(
         'enabled' => isset($_POST['gscgff_privacy_enable']) && (int) $_POST['gscgff_privacy_enable'] === 1 ? 1 : 0,
         'text'    => isset($_POST['gscgff_privacy_text']) ? wp_kses_post(wp_unslash($_POST['gscgff_privacy_text'])) : '',
         'page_id' => 0,
      ),
      'gdpr' => array(
         'enabled' => isset($_POST['gscgff_gdpr_enable']) && (int) $_POST['gscgff_gdpr_enable'] === 1 ? 1 : 0,
         'text'    => isset($_POST['gscgff_gdpr_text']) ? wp_kses_post(wp_unslash($_POST['gscgff_gdpr_text'])) : '',
         'page_id' => 0,
      ),
      'branding' => array(
         'enabled'  => isset($_POST['gscgff_branding_enable']) && (int) $_POST['gscgff_branding_enable'] === 1 ? 1 : 0,
         'display'  => ('hidden' === $branding_display) ? 'hidden' : 'visible',
         'nofollow' => isset($_POST['gscgff_branding_nofollow']) && (int) $_POST['gscgff_branding_nofollow'] === 1 ? 1 : 0,
      ),
   );

   update_option('gscgff_privacy_settings', $settings);
   wp_send_json_success(array('message' => __('Privacy, GDPR & Branding settings saved successfully.', 'gsheetconnector-gravity-forms')));
}
/**
 * Append the saved GDPR / Privacy Policy notices and the branding credit below a Gravity Form.
 *
 * Hooked to gform_get_form_filter.
 *
 * @param string $form_string Rendered form markup.
 * @param array  $form        The Gravity Forms form array.
 * @return string
 */
public function gscgff_append_frontend_privacy_notice($form_string, $form = array())
{
   wp_enqueue_style('gscgff-frontend');

   $notice_settings = $this->gscgff_get_notice_settings();

   $gdpr_notice = $this->gscgff_build_notice_markup(
      $notice_settings['gdpr'],
      $this->gscgff_default_gdpr_text(),
      'gscgfp-frontend-gdpr-notice',
      'gdpr'
   );

   $privacy_notice = $this->gscgff_build_notice_markup(
      $notice_settings['privacy'],
      $this->gscgff_default_privacy_text(),
      'gscgfp-frontend-privacy-notice',
      'privacy'
   );

   $branding_notice = $this->gscgff_get_branding_html();

   // Order: privacy notice, GDPR notice, branding credit.
   // These builders escape their own output.
   return $form_string . $privacy_notice . $gdpr_notice . $branding_notice;
}

/**
 * Register the front-end stylesheet for the notices and branding credit.
 * It is enqueued on demand when a Gravity Form is rendered.
 *
 * @return void
 */
public function gscgff_register_frontend_css()
{
   wp_register_style('gscgff-frontend', GRAVITY_GOOGLESHEET_URL . 'assets/css/gscgff-frontend.css', array(), GRAVITY_GOOGLESHEET_VERSION, 'all');
}

/**
 * Append the Privacy Policy notice to the end of the Privacy Policy page's own
 * content. Fallback for when that page has no Gravity Form of its own.
 *
 * @param string $content
 * @return string
 */
public function gscgff_append_page_notice_fallback($content)
{
   if (!is_page() || !in_the_loop() || !is_main_query()) {
      return $content;
   }
   // Already emitted below a form on this page -- don't repeat it.
   if (!empty(self::$gscgff_rendered_notices['privacy'])) {
      return $content;
   }

   $notice_settings = $this->gscgff_get_notice_settings();
   $privacy_notice  = $this->gscgff_build_notice_markup(
      $notice_settings['privacy'],
      $this->gscgff_default_privacy_text(),
      'gscgfp-frontend-privacy-notice',
      'privacy'
   );

   if (!$privacy_notice) {
      return $content;
   }
   wp_enqueue_style('gscgff-frontend');
   return $content . $privacy_notice;
}

/**
 * Read the privacy/gdpr settings option and fill in defaults for both blocks.
 *
 * @return array array('privacy' => array(...), 'gdpr' => array(...))
 */
private function gscgff_get_notice_settings()
{
   $settings = get_option('gscgff_privacy_settings', array());

   $defaults = array(
      'enabled' => 1,
      'text'    => '',
      'page_id' => 0,
   );

   return array(
      'privacy' => wp_parse_args($settings['privacy'] ?? array(), $defaults),
      'gdpr'    => wp_parse_args($settings['gdpr'] ?? array(), $defaults),
   );
}


/**
 * Return the "Powered by GSheetConnector" credit markup, or '' when disabled.
 *
 * @return string
 */
public function gscgff_get_branding_html()
{
   $all      = get_option('gscgff_privacy_settings', array());
   $branding = wp_parse_args(
      isset($all['branding']) && is_array($all['branding']) ? $all['branding'] : array(),
      array('enabled' => 1, 'display' => 'visible', 'nofollow' => 1)
   );

   if (empty($branding['enabled']) || 'visible' !== $branding['display']) {
      return '';
   }

   $rel = !empty($branding['nofollow']) ? 'nofollow' : '';

   return '<p class="gscgfp-branding">'
      . esc_html__('Powered by', 'gsheetconnector-gravity-forms') . ' '
      . '<a href="' . esc_url('https://www.gsheetconnector.com/') . '" target="_blank" rel="' . esc_attr($rel) . '">GSheetConnector</a>'
      . '</p>';
}

/**
 * Build the markup for a single notice block (privacy or gdpr).
 *
 * @param array  $settings     Saved settings for this notice ('enabled','text','page_id').
 * @param string $default_text Fallback text if none has been saved.
 * @param string $css_class    CSS class used for this notice on the front end.
 * @param string $type         'privacy' or 'gdpr' -- used to mark this notice as already rendered.
 * @return string Empty string if the notice is disabled or not applicable to the current page.
 */
private function gscgff_build_notice_markup($settings, $default_text, $css_class, $type)
{
   if (empty($settings['enabled']) || (int) $settings['enabled'] !== 1) {
      return '';
   }

   // The Privacy Policy notice belongs only on the site's designated
   // Privacy Policy page (Settings > Privacy). Never show it elsewhere,
   // and never in the admin form preview.
   if ('privacy' === $type) {
      if (is_admin() || !function_exists('is_privacy_policy') || !is_privacy_policy()) {
         return '';
      }
   }

   // Until the text is customised, the default notice text is shown.
   $text = (string) ($settings['text'] ?? '');
   if (trim(wp_strip_all_tags($text)) === '') {
      $text = (string) $default_text;
   }
   if (trim(wp_strip_all_tags($text)) === '') {
      return '';
   }

   self::$gscgff_rendered_notices[$type] = true;

   return sprintf(
      '<div class="%s">%s</div>',
      esc_attr($css_class),
      wp_kses_post($text)
   );
}
}
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
$GFGS_Connector_Service = new GFGS_Connector_Service();
