<?php

/**
 * Global admin notice (Google authentication) for GSheetConnector Gravity Forms.
 *
 * Shows on every admin screen except the plugin's own page, until the Google
 * account is authenticated. Closing it hides it for 3 days.
 *
 * @since 1.1.3
 */

if (! defined('ABSPATH')) {
    exit;
}

add_action('admin_notices', 'gscgff_free_global_notices');
add_action('admin_enqueue_scripts', 'gscgff_free_global_enqueue_assets');
add_action('wp_ajax_gscgff_free_global_notice_action', 'gscgff_free_global_notice_ajax');

/**
 * Clear the cached auth state whenever an auth-related option changes.
 */
function gscgff_free_global_clear_auth_cache()
{
    delete_transient('gscgff_free_global_auth_state');
}

$gscgff_free_global_auth_options = array(
    'gravityforms_manual_setting',
    'gfgs_token',
    'gfgs_verify',
);

foreach ($gscgff_free_global_auth_options as $gscgff_free_global_opt) {
    add_action('add_option_' . $gscgff_free_global_opt, 'gscgff_free_global_clear_auth_cache');
    add_action('update_option_' . $gscgff_free_global_opt, 'gscgff_free_global_clear_auth_cache');
    add_action('delete_option_' . $gscgff_free_global_opt, 'gscgff_free_global_clear_auth_cache');
}

/**
 * Same logic as the plugin's own settings page, cached so Google
 * is not called on every admin page load.
 */
function gscgff_free_global_is_authenticated()
{
    $cached = get_transient('gscgff_free_global_auth_state');
    if ($cached !== false) {
        return $cached === 'yes';
    }

    $method           = (string) get_option('gravityforms_manual_setting');
    $verify           = get_option('gfgs_verify');
    $is_authenticated = false;

    if (('' === $method || '0' === $method) && 'valid' === $verify && class_exists('Gfgscf_googlesheet')) {
        $google_sheet     = new Gfgscf_googlesheet();
        $email            = $google_sheet->gsheet_print_google_account_email();
        $is_authenticated = ! empty($email);
    }

    set_transient('gscgff_free_global_auth_state', $is_authenticated ? 'yes' : 'no', 10 * MINUTE_IN_SECONDS);

    return $is_authenticated;
}

function gscgff_free_global_is_snoozed($key, $days = 3)
{
    $time = get_option('gscgff_free_notice_' . $key . '_time');
    return $time && (time() - (int) $time < absint($days) * DAY_IN_SECONDS);
}

/**
 * Whether the GSheetConnector for Gravity Forms PRO plugin is active
 * (site-wide or network-wide). The Pro plugin has its own notices.
 */
function gscgff_free_global_is_pro_active()
{
    if (! function_exists('is_plugin_active')) {
        require_once ABSPATH . 'wp-admin/includes/plugin.php';
    }

    $pro_plugin = 'gsheetconnector-gravityforms-pro/gsheetconnector-gravityforms-pro.php';

    return is_plugin_active($pro_plugin) || (is_multisite() && is_plugin_active_for_network($pro_plugin));
}

/**
 * Whether the auth notice must show on this request.
 */
function gscgff_free_global_should_show()
{
    // Pro plugin active: never show the free plugin's global notice.
    if (gscgff_free_global_is_pro_active()) {
        return false;
    }

    if (! current_user_can('manage_options')) {
        return false;
    }

    // The plugin shows its own notices on its settings page.
    $page = isset($_GET['page']) ? sanitize_text_field(wp_unslash($_GET['page'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    if ('gf_googlesheet' === $page) {
        return false;
    }

    if (gscgff_free_global_is_authenticated()) {
        delete_option('gscgff_free_notice_auth_time');
        return false;
    }

    return ! gscgff_free_global_is_snoozed('auth');
}

/**
 * Load CSS and JS only when the notice is going to be printed.
 */
function gscgff_free_global_enqueue_assets()
{
    if (! gscgff_free_global_should_show()) {
        return;
    }

    $css_path = GRAVITY_GOOGLESHEET_PATH . 'assets/css/gscgff-free-notices.css';
    $js_path  = GRAVITY_GOOGLESHEET_PATH . 'assets/js/gscgff-free-notices.js';

    wp_enqueue_style(
        'gscgff-free-global-notices',
        GRAVITY_GOOGLESHEET_URL . 'assets/css/gscgff-free-notices.css',
        array(),
        GRAVITY_GOOGLESHEET_VERSION . (file_exists($css_path) ? '.' . filemtime($css_path) : '')
    );

    wp_enqueue_script(
        'gscgff-free-global-notices',
        GRAVITY_GOOGLESHEET_URL . 'assets/js/gscgff-free-notices.js',
        array(),
        GRAVITY_GOOGLESHEET_VERSION . (file_exists($js_path) ? '.' . filemtime($js_path) : ''),
        true
    );

    wp_localize_script(
        'gscgff-free-global-notices',
        'gscgffFreeGlobal',
        array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce'    => wp_create_nonce('gscgff_free_global_notice'),
        )
    );
}

/**
 * Print the auth notice.
 */
function gscgff_free_global_notices()
{
    if (! gscgff_free_global_should_show()) {
        return;
    }
?>
    <div class="gscgff-activate-banner">
        <div class="gscgff-activate-logo">
            <img
                src="<?php echo esc_url(GRAVITY_GOOGLESHEET_URL); ?>assets/image/pro-gravity-gsc.webp"
                alt="<?php esc_attr_e('GSheetConnector', 'gsheetconnector-gravity-forms'); ?>" />
        </div>
        <div class="gscgff-activate-content">
            <div class="gscgff-activate-content-header">
                <?php esc_html_e('Authenticate with Your Google Account', 'gsheetconnector-gravity-forms'); ?>
            </div>
            <p><?php esc_html_e('Your connection has expired or hasn’t been set up yet.', 'gsheetconnector-gravity-forms'); ?></p>
            <p>
                <?php
                echo wp_kses_post(
                    __('Your Google connection for <strong>GSheetConnector for Gravity Forms</strong> is missing or expired. Please authenticate to continue syncing data without interruptions.', 'gsheetconnector-gravity-forms')
                );
                ?>
            </p>
            <div class="gscgff-activate-actions">
                <a href="<?php echo esc_url(admin_url('admin.php?page=gf_googlesheet&tab=integration')); ?>" class="gscgff-btn-activate">
                    <?php esc_html_e('Authenticate Now', 'gsheetconnector-gravity-forms'); ?>
                </a>
                <a href="<?php echo esc_url('https://www.gsheetconnector.com/docs/gravity-forms-gsheetconnector/installation-process-free-version'); ?>" target="_blank" rel="noopener noreferrer" class="gscgff-btn-secondary">
                    <?php esc_html_e('Learn How', 'gsheetconnector-gravity-forms'); ?>
                </a>
            </div>
        </div>
        <button type="button" class="gscgff-upgrade-close" data-do="snooze" data-notice="auth">✕</button>
    </div>
<?php
}

/**
 * AJAX: snooze the auth notice for 3 days.
 */
function gscgff_free_global_notice_ajax()
{
    check_ajax_referer('gscgff_free_global_notice', 'nonce');

    if (! current_user_can('manage_options')) {
        wp_send_json_error();
    }

    $notice = isset($_POST['notice']) ? sanitize_key(wp_unslash($_POST['notice'])) : '';

    if ('auth' !== $notice) {
        wp_send_json_error();
    }

    update_option('gscgff_free_notice_' . $notice . '_time', time());

    wp_send_json_success();
}
