<?php
// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

// 🔒 Prevent Subscribers from seeing sensitive info
if (! current_user_can('manage_options')) {
    wp_die(
        esc_html__('You do not have permission to access this page.', 'gsheetconnector-gravity-forms')
    );
}
?>
<div class="wrap w-100 m-0">
    <div class="info-container inner-wrap w-100 bg-white p-40">
        <div class="heading mt-0"><?php esc_html_e('System Information', 'gsheetconnector-gravity-forms'); ?></div>
        <p><?php echo esc_html__('View detailed information about your plugin, server, and WordPress setup for troubleshooting and support.
        ', 'gsheetconnector-gravity-forms'); ?></p>
        <div class="text-right d-flex justify-end">
            <button id="copy-system-info-free" class="btn btn-primary d-flex align-center gap-10"><svg width="18"
                    height="18" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"
                    class="gsc-copy-icon">
                    <rect x="9" y="9" width="13" height="13" rx="2" stroke="currentColor" stroke-width="2"></rect>
                    <rect x="2" y="2" width="13" height="13" rx="2" stroke="currentColor" stroke-width="2"></rect>
                </svg><?php esc_html_e('Copy System Info', 'gsheetconnector-gravity-forms'); ?>
            </button>
        </div>
        <div id="system-info-wrapper">
            <?php
            global $wpdb;

            // Get WordPress version.
            $wp_version = get_bloginfo('version');

            // Get theme info.
            $theme_data = wp_get_theme();
            $theme_name_version = $theme_data->get('Name') . ' ' . $theme_data->get('Version');
            $parent_theme = $theme_data->get('Template');

            if (!empty($parent_theme)) {
                $parent_theme_data = wp_get_theme($parent_theme);
                $parent_theme_name_version = $parent_theme_data->get('Name') . ' ' . $parent_theme_data->get('Version');
            } else {
                $parent_theme_name_version = 'N/A';
            }

            // Check plugin version and subscription plan.
            $plugin_version = defined('GRAVITY_GOOGLESHEET_VERSION') ? GRAVITY_GOOGLESHEET_VERSION : 'N/A';

            $subscription_plan = 'FREE';

            $api_token_auto = get_option('gfgs_token');
            $auth_method = get_option('gravityforms_manual_setting');
            $auth = "";


            if ($auth_method === '0') {
                $google_sheet_auto = new Gfgscf_googlesheet();
                $email_account_auto = $google_sheet_auto->gsheet_print_google_account_email();
                $connected_email = !empty($email_account_auto) ? esc_html($email_account_auto) : 'Not Connected';

                $auth = 'Authenticated Using Existing Method';
            } else {
                // Auto authentication is the  method available.
                $connected_email = 'Not Connected';
                $auth = 'No Method';
            }

            /*  Check Google Permission. */
            $gsc_verify_status = get_option('gfgs_verify');
            $search_permission = ($gsc_verify_status === 'valid') ? 'Granted' : 'Denied';
            /*  Create the system info HTML. */
            ?>


            <div class="mb-20 mt-20">
                <button id="gscgff-show-info-button" class="info-button">
                    <?php echo esc_html__('GSheetConnector Status', 'gsheetconnector-gravity-forms'); ?>
                    <span class="dashicons dashicons-arrow-down"></span>
                </button>
            </div>

            <div id="info-container" class="info-content shadow-box pt-20 pb-20 pl-30 pr-30" style="display:none;">
                <table>
                    <tr>
                        <td><?php echo esc_html__('Plugin Name', 'gsheetconnector-gravity-forms'); ?></td>
                        <td class="fw-600 common-badge-table info-name-blue">
                            <?php echo esc_html('GSheetConnector For Gravity Forms'); ?> </td>
                    </tr>
                    <tr>
                        <td><?php echo esc_html__('Plugin Version', 'gsheetconnector-gravity-forms'); ?></td>
                        <td class="fw-600 common-badge-table info-name-blue">
                            <?php echo esc_html($plugin_version); ?>
                        </td>
                    </tr>

                    <tr>
                        <td><?php echo esc_html__('Plugin Subscription Plan', 'gsheetconnector-gravity-forms'); ?></td>
                        <td class="fw-600 common-badge-table pro-badge">
                            <?php echo esc_html($subscription_plan); ?>
                        </td>
                    </tr>

                    <tr>
                        <td><?php echo esc_html__('Connected Email Account', 'gsheetconnector-gravity-forms'); ?></td>
                        <td class="fw-600">
                            <?php echo esc_html($connected_email); ?>
                        </td>
                    </tr>

                    <tr>
                        <td><?php echo esc_html__('Authentication method for connecting to Google Sheets', 'gsheetconnector-gravity-forms'); ?>
                        </td>
                        <td class="fw-600">
                            <?php echo esc_html($auth); ?>
                        </td>
                    </tr>
                    <?php
                    $permission_class = ($search_permission === 'Granted') ? 'permission-given' : 'permission-not-given';
                    ?>

                    <tr>
                        <td> <?php echo esc_html__('Google Drive Permission', 'gsheetconnector-gravity-forms'); ?></td>
                        <td class="fw-700 permission-badge ' <?php echo esc_attr($permission_class); ?>">
                            <?php echo esc_html($search_permission); ?>
                        </td>
                    </tr>

                    <tr>
                        <td><?php echo esc_html__('Google Sheet Permission', 'gsheetconnector-gravity-forms'); ?></td>
                        <td class="fw-700 permission-badge ' <?php echo esc_attr($permission_class); ?>">
                            <?php echo  esc_html($search_permission); ?>
                        </td>
                    </tr>



                </table>

            </div>



            <div class="mb-20 mt-20">
                <button id="gscgff-show-wordpress-info-button" class="info-button">
                    <?php echo esc_html__('WordPress', 'gsheetconnector-gravity-forms'); ?>
                    <span class="dashicons dashicons-arrow-down"></span>
                </button>
            </div>

            <div id="wordpress-info-container" class="info-content shadow-box pt-20 pb-20 pl-30 pr-30"
                style="display:none;">
                <table>

                    <tr>
                        <td><?php echo esc_html__('Version', 'gsheetconnector-gravity-forms'); ?></td>
                        <td class="fw-600 common-badge-table info-name-blue">
                            <?php echo esc_html(get_bloginfo('version')); ?>
                        </td>
                    </tr>

                    <tr>
                        <td><?php echo esc_html__('Site Language', 'gsheetconnector-gravity-forms'); ?></td>
                        <td class="fw-600">
                            <?php echo esc_html(get_bloginfo('language')); ?>
                        </td>
                    </tr>

                    <tr>
                        <td><?php echo esc_html__('Debug Mode', 'gsheetconnector-gravity-forms'); ?></td>
                        <td class="fw-600 common-badge-table info-name-yellow">
                            <?php echo esc_html(WP_DEBUG ? __('Enabled', 'gsheetconnector-gravity-forms') : __('Disabled', 'gsheetconnector-gravity-forms')); ?>
                        </td>
                    </tr>

                    <tr>
                        <td><?php echo esc_html__('Home URL', 'gsheetconnector-gravity-forms'); ?></td>
                        <td class="fw-600 common-badge-table info-name-blue">
                            <?php echo esc_url(get_home_url()); ?>
                        </td>
                    </tr>

                    <tr>
                        <td><?php echo esc_html__('Site URL', 'gsheetconnector-gravity-forms'); ?></td>
                        <td class="fw-600 common-badge-table info-name-blue">
                            <?php echo esc_url(get_site_url()); ?>
                        </td>
                    </tr>

                    <tr>
                        <td><?php echo esc_html__('Permalink structure', 'gsheetconnector-gravity-forms'); ?></td>
                        <td class="fw-600">
                            <?php echo esc_html(get_option('permalink_structure')); ?>
                        </td>
                    </tr>

                    <tr>
                        <td><?php echo esc_html__('Is this site using HTTPS?', 'gsheetconnector-gravity-forms'); ?></td>
                        <td class="fw-600">
                            <?php echo esc_html(is_ssl() ? __('Yes', 'gsheetconnector-gravity-forms') : __('No', 'gsheetconnector-gravity-forms')); ?>
                        </td>
                    </tr>

                    <tr>
                        <td><?php echo esc_html__('Is this a multisite?', 'gsheetconnector-gravity-forms'); ?></td>
                        <td class="fw-600">
                            <?php echo esc_html(is_multisite() ? __('Yes', 'gsheetconnector-gravity-forms') : __('No', 'gsheetconnector-gravity-forms')); ?>
                        </td>
                    </tr>

                    <tr>
                        <td><?php echo esc_html__('Can anyone register on this site?', 'gsheetconnector-gravity-forms'); ?>
                        </td>
                        <td class="fw-600">
                            <?php echo esc_html(get_option('users_can_register') ? __('Yes', 'gsheetconnector-gravity-forms') : __('No', 'gsheetconnector-gravity-forms')); ?>
                        </td>
                    </tr>

                    <tr>
                        <td><?php echo esc_html__('Is this site discouraging search engines?', 'gsheetconnector-gravity-forms'); ?>
                        </td>
                        <td class="fw-600">
                            <?php echo esc_html(get_option('blog_public') ? __('No', 'gsheetconnector-gravity-forms') : __('Yes', 'gsheetconnector-gravity-forms')); ?>
                        </td>
                    </tr>

                    <tr>
                        <td><?php echo esc_html__('Default comment status', 'gsheetconnector-gravity-forms'); ?></td>
                        <td class="fw-600">
                            <?php echo esc_html(get_option('default_comment_status')); ?>
                        </td>
                    </tr>
                    <?php
                    $server_ip = isset($_SERVER['REMOTE_ADDR']) ? filter_var(wp_unslash($_SERVER['REMOTE_ADDR']), FILTER_VALIDATE_IP) : '';

                    if (filter_var($server_ip, FILTER_VALIDATE_IP) === false) {
                        $environment_type = __('Unknown', 'gsheetconnector-gravity-forms');
                    } else {
                        $known_local_ips = array('127.0.0.1', '::1');
                        $isLocalhost = in_array($server_ip, $known_local_ips, true);
                        $environment_type = $isLocalhost
                            ? __('Localhost', 'gsheetconnector-gravity-forms')
                            : __('Production', 'gsheetconnector-gravity-forms');
                    }
                    ?>

                    <tr>
                        <td><?php echo esc_html__('Environment type', 'gsheetconnector-gravity-forms'); ?></td>
                        <td class="fw-600 common-badge-table info-name-yellow">
                            <?php echo esc_html($environment_type); ?>
                        </td>
                    </tr>

                    <?php
                    $user_count  = count_users();
                    $total_users = isset($user_count['total_users']) ? (int) $user_count['total_users'] : 0;
                    ?>

                    <tr>
                        <td><?php echo esc_html__('User Count', 'gsheetconnector-gravity-forms'); ?></td>
                        <td class="fw-600">
                            <?php echo esc_html($total_users); ?>
                        </td>
                    </tr>

                    <tr>
                        <td><?php echo esc_html__('Communication with WordPress.org', 'gsheetconnector-gravity-forms'); ?>
                        </td>
                        <td class="fw-600">
                            <?php echo esc_html(get_option('blog_publicize') ? __('Yes', 'gsheetconnector-gravity-forms') : __('No', 'gsheetconnector-gravity-forms')); ?>
                        </td>
                    </tr>

                </table>
            </div>




            <!-- Active Theme Information -->
            <?php
            $active_theme = wp_get_theme();
            ?>
            <div class="mb-20 mt-20">
                <button id="gscgff-show-active-theme-button"
                    class="info-button"><?php echo esc_html__('Active Theme', 'gsheetconnector-gravity-forms'); ?>
                    <span class="dashicons dashicons-arrow-down"></span>
                </button>
            </div>

            <div id="active-theme-info-container" class="info-content shadow-box pt-20 pb-20 pl-30 pr-30"
                style="display:none;">
                <table>

                    <tr>
                        <td><?php echo esc_html__('Name', 'gsheetconnector-gravity-forms'); ?></td>
                        <td class="fw-600 common-badge-table info-name-blue">
                            <?php echo esc_html($active_theme->get('Name')); ?>
                        </td>
                    </tr>

                    <tr>
                        <td><?php echo esc_html__('Version', 'gsheetconnector-gravity-forms'); ?></td>
                        <td class="fw-600 common-badge-table info-name-blue">
                            <?php echo esc_html($active_theme->get('Version')); ?>
                        </td>
                    </tr>

                    <tr>
                        <td><?php echo esc_html__('Author', 'gsheetconnector-gravity-forms'); ?></td>
                        <td class="fw-600">
                            <?php echo wp_kses_post($active_theme->get('Author')); ?>
                        </td>
                    </tr>

                    <tr>
                        <td><?php echo esc_html__('Author website', 'gsheetconnector-gravity-forms'); ?></td>
                        <td class="fw-600">
                            <?php echo esc_url($active_theme->get('AuthorURI')); ?>
                        </td>
                    </tr>

                    <tr>
                        <td><?php echo esc_html__('Theme directory location', 'gsheetconnector-gravity-forms'); ?></td>
                        <td class="fw-600">
                            <?php echo esc_html($active_theme->get_template_directory()); ?>
                        </td>
                    </tr>

                </table>
            </div>
            <?php
            // Get a list of other plugins you want to check compatibility with.
            $other_plugins = array(
                'plugin-folder/plugin-file.php', // Replace with the actual plugin slug
                // Add more plugins as needed.
            );
            $active_plugins = get_option('active_plugins', array());
            // Network Active Plugins.
            if (is_multisite()) {
                $network_active_count = 0;
                $network_active_plugins = get_site_option('active_sitewide_plugins', array());
                $network_active_count   = is_array($network_active_plugins) ? count($network_active_plugins) : 0;
                if (!empty($network_active_plugins)) { ?>
                    <div class="mb-20 mt-20"><button id="gscgff-show-netplug-info-button" class="info-button">Network Active
                            plugins (<?php echo $network_active_count;// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> )<span class="dashicons dashicons-arrow-down"></span></button></div>
                    <div id="netplug-info-container" class="info-content shadow-box pt-20 pb-20 pl-30 pr-30" style="display:none;">

                        <table>
                            <?php
                            foreach ($network_active_plugins as $plugin => $plugin_data) {
                                $plugin_data = get_plugin_data(WP_PLUGIN_DIR . '/' . $plugin);
                            ?>
                                <tr>
                                    <td><?php echo esc_html($plugin_data['Name']); ?> </td>
                                    <td><?php echo esc_html($plugin_data['Version']); ?> </td>
                                </tr>
                            <?php }

                            ?>
                        </table>
                    </div>
            <?php
                }
            }

            $total_active_plugins = is_array($active_plugins) ? count($active_plugins) : 0;
            ?>
            <div class="mb-20 mt-20">
                <button id="gscgff-show-acplug-info-button" class="info-button">
                    <?php echo esc_html__('Active Plugins', 'gsheetconnector-gravity-forms'); ?>
                    (<?php echo esc_html($total_active_plugins); ?>)
                    <span class="dashicons dashicons-arrow-down"></span>
                </button>
            </div>

            <div id="acplug-info-container" class="info-content shadow-box pt-20 pb-20 pl-30 pr-30" style="display:none;">
                <table>
                    <?php


                    /* Retrieve all active plugins data */
                    $active_plugins_data = array();
                    $active_plugins = get_option('active_plugins', array());



                    foreach ($active_plugins as $plugin) {
                        $plugin_data = get_plugin_data(WP_PLUGIN_DIR . '/' . $plugin);
                        $active_plugins_data[$plugin] = array(
                            'name' => $plugin_data['Name'],
                            'version' => $plugin_data['Version'],
                            'count' => 0, /* Initialize the count to zero */
                        );
                    }

                    /* Count the number of active installations for each plugin */
                    $all_plugins = get_plugins();
                    foreach ($all_plugins as $plugin_file => $plugin_data) {
                        if (array_key_exists($plugin_file, $active_plugins_data)) {
                            $active_plugins_data[$plugin_file]['count']++;
                        }
                    }

                    /* Sort plugins based on the number of active installations (descending order) */
                    uasort($active_plugins_data, function ($a, $b) {
                        return $b['count'] - $a['count'];
                    });






                    // Display the top 5 most used plugins.
                    $counter = 0;
                    foreach ($active_plugins_data as $plugin_data) { ?>
                        <tr>
                            <td><?php echo esc_html($plugin_data['name']); ?> </td>
                            <td class="fw-600 common-badge-table info-name-blue"> <?php echo esc_html($plugin_data['version']); ?></td>
                        </tr>
                    <?php }
                    ?>

                    <?php if ($total_active_plugins == 0) {
                        echo esc_html__('No one plugins Activated', 'gsheetconnector-gravity-forms');
                    } ?>
                </table>
            </div>

            <!-- ===== Inactive Plugins ===== -->
            <?php
            $gscgff_inactive_plugins = array();
            $gscgff_active_list      = (array) get_option('active_plugins', array());
            $gscgff_network_list     = is_multisite() ? array_keys((array) get_site_option('active_sitewide_plugins', array())) : array();

            foreach (get_plugins() as $gscgff_plugin_file => $gscgff_plugin_info) {
                if (in_array($gscgff_plugin_file, $gscgff_active_list, true) || in_array($gscgff_plugin_file, $gscgff_network_list, true)) {
                    continue;
                }
                $gscgff_inactive_plugins[$gscgff_plugin_file] = array(
                    'name'    => $gscgff_plugin_info['Name'],
                    'version' => $gscgff_plugin_info['Version'],
                );
            }

            uasort(
                $gscgff_inactive_plugins,
                function ($a, $b) {
                    return strcasecmp($a['name'], $b['name']);
                }
            );
            ?>
            <div class="mb-20 mt-20">
                <button id="gscgfp-show-inplug-info-button" class="info-button">
                    <?php esc_html_e('Inactive Plugins', 'gsheetconnector-gravity-forms'); ?>
                    (<?php echo esc_html(count($gscgff_inactive_plugins)); ?>)
                    <span class="dashicons dashicons-arrow-down"></span>
                </button>
            </div>
            <div id="gscgfp-inplug-info-container" class="info-content shadow-box pt-20 pb-20 pl-30 pr-30" style="display:none;">
                <table>
                    <?php foreach ($gscgff_inactive_plugins as $gscgff_plugin_info) : ?>
                        <tr>
                            <td><?php echo esc_html($gscgff_plugin_info['name']); ?></td>
                            <td class="fw-600 common-badge-table info-name-blue"><?php echo esc_html($gscgff_plugin_info['version']); ?></td>
                        </tr>
                    <?php endforeach; ?>

                    <?php if ($gscgff_inactive_plugins == 0) {
                        echo esc_html__('No one plugins Inactivated', 'gsheetconnector-gravity-forms');
                    } ?>
                </table>
            </div>



            <!-- Webserver Configuration
        -->

            <div class="mb-20 mt-20">
                <button id="gscgff-show-server-info-button" class="info-button">
                    <?php echo esc_html__('Server', 'gsheetconnector-gravity-forms'); ?>
                    <span class="dashicons dashicons-arrow-down"></span>
                </button>
            </div>

            <div id="server-info-container" class="info-content shadow-box pt-20 pb-20 pl-30 pr-30" style="display:none;">

                <p class="text-dark">
                    <b>
                        <?php echo esc_html__(
                            'The options shown below relate to your server setup. If changes are required, you may need your web host’s assistance.',
                            'gsheetconnector-gravity-forms'
                        ); ?>
                    </b>
                </p>

                <table>

                    <tr>
                        <td><?php echo esc_html__('Server Architecture', 'gsheetconnector-gravity-forms'); ?></td>
                        <td class="fw-600"><?php echo esc_html(php_uname('s')); ?></td>
                    </tr>

                    <?php
                    $server_software = isset($_SERVER['SERVER_SOFTWARE'])
                        ? sanitize_text_field(wp_unslash($_SERVER['SERVER_SOFTWARE']))
                        : '';
                    ?>

                    <tr>
                        <td><?php echo esc_html__('Web Server', 'gsheetconnector-gravity-forms'); ?></td>
                        <td class="fw-600"><?php echo esc_html($server_software); ?></td>
                    </tr>

                    <tr>
                        <td><?php echo esc_html__('PHP Version', 'gsheetconnector-gravity-forms'); ?></td>
                        <td class="fw-600 common-badge-table info-name-blue"><?php echo esc_html(PHP_VERSION); ?></td>
                    </tr>

                    <tr>
                        <td><?php echo esc_html__('PHP SAPI', 'gsheetconnector-gravity-forms'); ?></td>
                        <td class="fw-600"><?php echo esc_html(php_sapi_name()); ?></td>
                    </tr>

                    <tr>
                        <td><?php echo esc_html__('PHP Max Input Variables', 'gsheetconnector-gravity-forms'); ?></td>
                        <td class="fw-600"><?php echo esc_html(ini_get('max_input_vars')); ?></td>
                    </tr>

                    <tr>
                        <td><?php echo esc_html__('PHP Time Limit', 'gsheetconnector-gravity-forms'); ?></td>
                        <td class="fw-600">
                            <?php echo esc_html(ini_get('max_execution_time')); ?>
                            <?php echo esc_html__('seconds', 'gsheetconnector-gravity-forms'); ?>
                        </td>
                    </tr>

                    <tr>
                        <td><?php echo esc_html__('PHP Memory Limit', 'gsheetconnector-gravity-forms'); ?></td>
                        <td class="fw-600"><?php echo esc_html(ini_get('memory_limit')); ?></td>
                    </tr>

                    <tr>
                        <td><?php echo esc_html__('Max Input Time', 'gsheetconnector-gravity-forms'); ?></td>
                        <td class="fw-600">
                            <?php echo esc_html(ini_get('max_input_time')); ?>
                            <?php echo esc_html__('seconds', 'gsheetconnector-gravity-forms'); ?>
                        </td>
                    </tr>

                    <tr>
                        <td><?php echo esc_html__('Upload Max Filesize', 'gsheetconnector-gravity-forms'); ?></td>
                        <td class="fw-600"><?php echo esc_html(ini_get('upload_max_filesize')); ?></td>
                    </tr>

                    <tr>
                        <td><?php echo esc_html__('PHP Post Max Size', 'gsheetconnector-gravity-forms'); ?></td>
                        <td class="fw-600"><?php echo esc_html(ini_get('post_max_size')); ?></td>
                    </tr>

                    <?php
                    $curl_version = function_exists('curl_version') ? curl_version() : array();
                    $curl_display = isset($curl_version['version']) ? $curl_version['version'] : __('Not Installed', 'gsheetconnector-gravity-forms');
                    ?>

                    <tr>
                        <td><?php echo esc_html__('cURL Version', 'gsheetconnector-gravity-forms'); ?></td>
                        <td class="fw-600"><?php echo esc_html($curl_display); ?></td>
                    </tr>

                    <tr>
                        <td><?php echo esc_html__('Is SUHOSIN Installed?', 'gsheetconnector-gravity-forms'); ?></td>
                        <td class="fw-600">
                            <?php echo esc_html(extension_loaded('suhosin') ? __('Yes', 'gsheetconnector-gravity-forms') : __('No', 'gsheetconnector-gravity-forms')); ?>
                        </td>
                    </tr>

                    <tr>
                        <td><?php echo esc_html__('Is the Imagick Library Available?', 'gsheetconnector-gravity-forms'); ?>
                        </td>
                        <td class="fw-600">
                            <?php echo esc_html(extension_loaded('imagick') ? __('Yes', 'gsheetconnector-gravity-forms') : __('No', 'gsheetconnector-gravity-forms')); ?>
                        </td>
                    </tr>

                    <tr>
                        <td><?php echo esc_html__('Are Pretty Permalinks Supported?', 'gsheetconnector-gravity-forms'); ?>
                        </td>
                        <td class="fw-600">
                            <?php echo esc_html(get_option('permalink_structure') ? __('Yes', 'gsheetconnector-gravity-forms') : __('No', 'gsheetconnector-gravity-forms')); ?>
                        </td>
                    </tr>

                    <?php
                    global $wp_filesystem;

                    if (empty($wp_filesystem)) {
                        require_once ABSPATH . 'wp-admin/includes/file.php';
                        WP_Filesystem();
                    }

                    $htaccess_path = ABSPATH . '.htaccess';
                    $is_writable = (isset($wp_filesystem) && $wp_filesystem->exists($htaccess_path) && $wp_filesystem->is_writable($htaccess_path));
                    ?>

                    <tr>
                        <td><?php echo esc_html__('.htaccess Rules', 'gsheetconnector-gravity-forms'); ?></td>
                        <td class="fw-600">
                            <?php echo esc_html($is_writable ? __('Writable', 'gsheetconnector-gravity-forms') : __('Not Writable', 'gsheetconnector-gravity-forms')); ?>
                        </td>
                    </tr>

                    <tr>
                        <td><?php echo esc_html__('Current Time', 'gsheetconnector-gravity-forms'); ?></td>
                        <td class="fw-600"><?php echo esc_html(current_time('mysql')); ?></td>
                    </tr>

                    <tr>
                        <td><?php echo esc_html__('Current UTC Time', 'gsheetconnector-gravity-forms'); ?></td>
                        <td class="fw-600"><?php echo esc_html(current_time('mysql', true)); ?></td>
                    </tr>

                    <tr>
                        <td><?php echo esc_html__('Current Server Time', 'gsheetconnector-gravity-forms'); ?></td>
                        <td class="fw-600"><?php echo esc_html(gmdate('Y-m-d H:i:s')); ?></td>
                    </tr>

                </table>
            </div>

            <!-- Database Configuration -->

            <div class="mb-20 mt-20">
                <button id="gscgff-show-database-info-button" class="info-button">
                    <?php echo esc_html__('Database', 'gsheetconnector-gravity-forms'); ?>
                    <span class="dashicons dashicons-arrow-down"></span>
                </button>
            </div>

            <div id="database-info-container" class="info-content shadow-box pt-20 pb-20 pl-30 pr-30" style="display:none;">
                <table>
                    <?php
                    $database_extension = 'mysqli';
                    $database_server_version = $wpdb->get_var('SELECT VERSION() as version'); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
                    $database_client_version = $wpdb->db_version();
                    $database_username = DB_USER;
                    $database_host = DB_HOST;
                    $database_name = DB_NAME;
                    $table_prefix = $wpdb->prefix;
                    $database_charset = $wpdb->charset;
                    $database_collation = $wpdb->collate;
                    $max_allowed_packet_size = $wpdb->get_var("SHOW VARIABLES LIKE 'max_allowed_packet'"); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
                    $max_connections_number = $wpdb->get_var("SHOW VARIABLES LIKE 'max_connections'"); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
                    ?>
                    <tr>
                        <td><?php echo esc_html__('Extension', 'gsheetconnector-gravity-forms'); ?></td>
                        <td class="fw-600">
                            <?php echo esc_html($database_extension); ?>
                        </td>
                    </tr>

                    <tr>
                        <td><?php echo esc_html__('Server Version', 'gsheetconnector-gravity-forms'); ?></td>
                        <td class="fw-600 common-badge-table info-name-blue">
                            <?php echo esc_html($database_server_version); ?>
                        </td>
                    </tr>

                    <tr>
                        <td><?php echo esc_html__('Client Version', 'gsheetconnector-gravity-forms'); ?></td>
                        <td class="fw-600 common-badge-table info-name-blue">
                            <?php echo esc_html($database_client_version); ?>
                        </td>
                    </tr>

                    <tr>
                        <td><?php echo esc_html__('Database Username', 'gsheetconnector-gravity-forms'); ?></td>
                        <td class="fw-600">
                            <?php echo esc_html($database_username); ?>
                        </td>
                    </tr>

                    <tr>
                        <td><?php echo esc_html__('Database Host', 'gsheetconnector-gravity-forms'); ?></td>
                        <td class="fw-600 common-badge-table info-name-yellow">
                            <?php echo esc_html($database_host); ?>
                        </td>
                    </tr>

                    <tr>
                        <td><?php echo esc_html__('Database Name', 'gsheetconnector-gravity-forms'); ?></td>
                        <td class="fw-600 common-badge-table info-name-blue">
                            <?php echo esc_html($database_name); ?>
                        </td>
                    </tr>

                    <tr>
                        <td><?php echo esc_html__('Table Prefix', 'gsheetconnector-gravity-forms'); ?></td>
                        <td class="fw-600">
                            <?php echo esc_html($table_prefix); ?>
                        </td>
                    </tr>

                    <tr>
                        <td><?php echo esc_html__('Database Charset', 'gsheetconnector-gravity-forms'); ?></td>
                        <td class="fw-600">
                            <?php echo esc_html($database_charset); ?>
                        </td>
                    </tr>

                    <tr>
                        <td><?php echo esc_html__('Database Collation', 'gsheetconnector-gravity-forms'); ?></td>
                        <td class="fw-600">
                            <?php echo esc_html($database_collation); ?>
                        </td>
                    </tr>

                    <tr>
                        <td><?php echo esc_html__('Max Allowed Packet Size', 'gsheetconnector-gravity-forms'); ?></td>
                        <td class="fw-600">
                            <?php echo esc_html($max_allowed_packet_size); ?>
                        </td>
                    </tr>

                    <tr>
                        <td><?php echo esc_html__('Max Connections Number', 'gsheetconnector-gravity-forms'); ?></td>
                        <td class="fw-600">
                            <?php echo esc_html($max_connections_number); ?>
                        </td>
                    </tr>


                </table>

            </div>

            <!-- WordPress constants -->
            <div class="mb-20 mt-20">
                <button id="gscgff-show-wrcons-info-button" class="info-button">
                    <?php echo esc_html__('WordPress Constants', 'gsheetconnector-gravity-forms'); ?>
                    <span class="dashicons dashicons-arrow-down"></span>
                </button>
            </div>

            <div id="wrcons-info-container" class="info-content shadow-box pt-20 pb-20 pl-30 pr-30" style="display:none;">
                <table>

                    <tr>
                        <td>ABSPATH</td>
                        <td class="fw-600"><?php echo esc_html(ABSPATH); ?></td>
                    </tr>

                    <tr>
                        <td>WP_HOME</td>
                        <td class="fw-600 common-badge-table info-name-blue">
                            <?php echo esc_url(home_url()); ?>
                        </td>
                    </tr>

                    <tr>
                        <td>WP_SITEURL</td>
                        <td class="fw-600"><?php echo esc_url(site_url()); ?></td>
                    </tr>

                    <tr>
                        <td>WP_CONTENT_DIR</td>
                        <td class="fw-600"><?php echo esc_html(WP_CONTENT_DIR); ?></td>
                    </tr>

                    <tr>
                        <td>WP_PLUGIN_DIR</td>
                        <td class="fw-600"><?php echo esc_html(WP_PLUGIN_DIR); ?></td>
                    </tr>

                    <tr>
                        <td>WP_MEMORY_LIMIT</td>
                        <td class="fw-600"><?php echo esc_html(WP_MEMORY_LIMIT); ?></td>
                    </tr>

                    <tr>
                        <td>WP_MAX_MEMORY_LIMIT</td>
                        <td class="fw-600"><?php echo esc_html(WP_MAX_MEMORY_LIMIT); ?></td>
                    </tr>

                    <tr>
                        <td>WP_DEBUG</td>
                        <td class="fw-600">
                            <?php echo esc_html((defined('WP_DEBUG') && WP_DEBUG) ? __('Yes', 'gsheetconnector-gravity-forms') : __('No', 'gsheetconnector-gravity-forms')); ?>
                        </td>
                    </tr>

                    <tr>
                        <td>WP_DEBUG_DISPLAY</td>
                        <td class="fw-600">
                            <?php echo esc_html((defined('WP_DEBUG_DISPLAY') && WP_DEBUG_DISPLAY) ? __('Yes', 'gsheetconnector-gravity-forms') : __('No', 'gsheetconnector-gravity-forms')); ?>
                        </td>
                    </tr>

                    <tr>
                        <td>SCRIPT_DEBUG</td>
                        <td class="fw-600">
                            <?php echo esc_html((defined('SCRIPT_DEBUG') && SCRIPT_DEBUG) ? __('Yes', 'gsheetconnector-gravity-forms') : __('No', 'gsheetconnector-gravity-forms')); ?>
                        </td>
                    </tr>

                    <tr>
                        <td>WP_CACHE</td>
                        <td class="fw-600">
                            <?php echo esc_html((defined('WP_CACHE') && WP_CACHE) ? __('Yes', 'gsheetconnector-gravity-forms') : __('No', 'gsheetconnector-gravity-forms')); ?>
                        </td>
                    </tr>

                    <tr>
                        <td>CONCATENATE_SCRIPTS</td>
                        <td class="fw-600">
                            <?php echo esc_html((defined('CONCATENATE_SCRIPTS') && CONCATENATE_SCRIPTS) ? __('Yes', 'gsheetconnector-gravity-forms') : __('No', 'gsheetconnector-gravity-forms')); ?>
                        </td>
                    </tr>

                    <tr>
                        <td>COMPRESS_SCRIPTS</td>
                        <td class="fw-600">
                            <?php echo esc_html((defined('COMPRESS_SCRIPTS') && COMPRESS_SCRIPTS) ? __('Yes', 'gsheetconnector-gravity-forms') : __('No', 'gsheetconnector-gravity-forms')); ?>
                        </td>
                    </tr>

                    <tr>
                        <td>COMPRESS_CSS</td>
                        <td class="fw-600">
                            <?php echo esc_html((defined('COMPRESS_CSS') && COMPRESS_CSS) ? __('Yes', 'gsheetconnector-gravity-forms') : __('No', 'gsheetconnector-gravity-forms')); ?>
                        </td>
                    </tr>

                    <?php
                    $environment_type = function_exists('wp_get_environment_type')
                        ? wp_get_environment_type()
                        : 'production';
                    ?>

                    <tr>
                        <td>WP_ENVIRONMENT_TYPE</td>
                        <td class="fw-600"><?php echo esc_html($environment_type); ?></td>
                    </tr>

                    <tr>
                        <td>WP_DEVELOPMENT_MODE</td>
                        <td class="fw-600">
                            <?php echo esc_html((defined('WP_DEVELOPMENT_MODE') && WP_DEVELOPMENT_MODE) ? __('Yes', 'gsheetconnector-gravity-forms') : __('No', 'gsheetconnector-gravity-forms')); ?>
                        </td>
                    </tr>

                    <tr>
                        <td>DB_CHARSET</td>
                        <td class="fw-600"><?php echo esc_html(DB_CHARSET); ?></td>
                    </tr>

                    <tr>
                        <td>DB_COLLATE</td>
                        <td class="fw-600"><?php echo esc_html(DB_COLLATE); ?></td>
                    </tr>

                </table>
            </div>

            <!--Filesystem Permission -->


            <div class="mb-20 mt-20">
                <button id="gscgff-show-ftps-info-button" class="info-button">
                    <?php echo esc_html__('Filesystem Permission', 'gsheetconnector-gravity-forms'); ?>
                    <span class="dashicons dashicons-arrow-down"></span>
                </button>
            </div>

            <div id="ftps-info-container" class="info-content shadow-box pt-20 pb-20 pl-30 pr-30" style="display:none;">

                <p class="text-dark"><b><?php echo
                                        esc_html__(
                                            'Shows whether WordPress is able to write to the directories it needs access to.',
                                            'gsheetconnector-gravity-forms'
                                        ); ?>
                    </b></p>

                <table>
                    <?php
                    global $wp_filesystem;

                    if (empty($wp_filesystem)) {
                        require_once ABSPATH . 'wp-admin/includes/file.php';
                        WP_Filesystem();
                    }

                    /* Safer uploads directory */
                    $upload_dir = wp_get_upload_dir();
                    $uploads_path = isset($upload_dir['basedir']) ? $upload_dir['basedir'] : '';

                    $paths = array(
                        __('The main WordPress directory', 'gsheetconnector-gravity-forms') => ABSPATH,
                        __('The wp-content directory', 'gsheetconnector-gravity-forms') => WP_CONTENT_DIR,
                        __('The uploads directory', 'gsheetconnector-gravity-forms') => $uploads_path,
                        __('The plugins directory', 'gsheetconnector-gravity-forms') => WP_PLUGIN_DIR,
                        __('The themes directory', 'gsheetconnector-gravity-forms') => get_theme_root(),
                    );

                    foreach ($paths as $label => $path) {

                        $writable = (
                            isset($wp_filesystem) &&
                            $wp_filesystem->exists($path) &&
                            $wp_filesystem->is_writable($path)
                        );
                    ?>
                        <tr>
                            <td><?php echo esc_html($label); ?></td>
                            <td><?php echo  esc_html($path); ?></td>
                            <td class="fw-600"><?php echo
                                                esc_html(
                                                    $writable
                                                        ? __('Writable', 'gsheetconnector-gravity-forms')
                                                        : __('Not Writable', 'gsheetconnector-gravity-forms')
                                                ); ?>
                            </td>
                        </tr>
                    <?php } ?>


                </table>

            </div>



        </div>
    </div>

    <?php
    if (method_exists('GravityForms_GsFree_Connector_Utility', 'get_debug_log_lines')) {
        $log_lines = GravityForms_GsFree_Connector_Utility::get_debug_log_lines(100);
    } else {
        // Fallback when an older utility class is loaded.
        $log_lines      = array();
        $debug_log_file = (defined('WP_DEBUG_LOG') && is_string(WP_DEBUG_LOG) && '' !== WP_DEBUG_LOG)
            ? WP_DEBUG_LOG
            : WP_CONTENT_DIR . '/debug.log';

        if (is_file($debug_log_file) && is_readable($debug_log_file)) {
            $raw_lines = file($debug_log_file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            if (is_array($raw_lines)) {
                $log_lines = array_slice(array_reverse($raw_lines), 0, 100);
            }
        }
    }

    $has_logs = ! empty($log_lines);
    ?>

    <div class="system-error shadow-box mt-40 p-30">
        <div class="error-container">

            <div class="error-log-head flex-wrap gap-20">
                <div class="heading mt-0 mb-0">
                    <?php esc_html_e('Debug Log', 'gsheetconnector-gravity-forms'); ?>
                </div>

                <?php if ($has_logs) { ?>
                    <div class="errorlog-button-list">
                        <span class="clear-loading-sign"></span>

                        <button type="button" class="button btn-logs gsgff-clear-content-logs">
                            <?php esc_html_e('Clear Logs', 'gsheetconnector-gravity-forms'); ?>
                        </button>

                        <button type="button" class="button button-primary" id="gscgff-csv-info">
                            <?php esc_html_e('Download CSV', 'gsheetconnector-gravity-forms'); ?>
                        </button>

                        <button type="button" class="button btn-logs" id="gscgff-copy-logs-info">
                            <?php esc_html_e('Copy Logs', 'gsheetconnector-gravity-forms'); ?>
                        </button>

                        <div class="gsc-copy-msg d-none"></div>
                    </div>
                <?php } ?>
            </div>

            <div class="gscgff-validation-message"></div>

            <input type="hidden"
                name="gscgff-ajax-nonce"
                id="gscgff-ajax-nonce"
                value="<?php echo esc_attr(wp_create_nonce('gscgff-ajax-nonce')); ?>" />

            <!-- Log Start -->
            <?php

            echo '<div style="max-height:500px; overflow:auto;">';
            echo '<table class="widefat striped mt-30">';

            echo '<thead>
        <tr>
        <th>Date</th>
        <th>Type</th>
        <th>Message</th>
        <th>File</th>
        </tr>
        </thead>';

            echo '<tbody>';

            if ($has_logs) {

                foreach ($log_lines as $line) {


                    if (preg_match('/\[(.*?)\]\s(.*?):\s(.*)/', $line, $matches)) {

                        $date    = str_replace(' UTC', '', $matches[1]);
                        $type    = str_replace('PHP ', '', $matches[2]);
                        $message = $matches[3];

                        $file = '-';

                        if (preg_match('/in (.*?) on line/', $message, $file_match)) {
                            $file = $file_match[1];
                        }

                        echo '<tr>';
                        echo '<td>' . esc_html($date) . '</td>';
                        echo '<td>' . esc_html($type) . '</td>';
                        echo '<td>' . esc_html($message) . '</td>';
                        echo '<td>' . esc_html($file) . '</td>';
                        echo '</tr>';
                    } else {
                        // Lines without a "[date] Type:" prefix (stack traces, custom entries).
                        echo '<tr>';
                        echo '<td>-</td>';
                        echo '<td>-</td>';
                        echo '<td>' . esc_html($line) . '</td>';
                        echo '<td>-</td>';
                        echo '</tr>';
                    }
                }
            } else {

                echo '<tr>';
                echo '<td colspan="4" class="text-center">'
                    . esc_html__('No error logs found.', 'gsheetconnector-gravity-forms')
                    . '</td>';
                echo '</tr>';
            }

            echo '</tbody>';
            echo '</table>';
            echo '</div>';
            ?>
            <!-- Log End -->

        </div>
    </div>
</div>