<?php
if (!defined('ABSPATH')) {
    exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$gravityfree_is_authenticated = false;
$gravityfree_authenticated         = get_option('gravityforms_manual_setting'); // Auto

$gravityfree_per                   = get_option('gfgs_verify');
$gravityfree_per_msg               = __('invalid', 'gsheetconnector-gravity-forms');
$gravityfree_show_setting          = 0;
$gravityfree_selected_method       = '';
$gravityfree_email_account         = '';

if ($gravityfree_authenticated === '0' &&  $gravityfree_per ==  'valid') {


    $gravityfree_google_sheet = new Gfgscf_googlesheet();
    $gravityfree_email_account = $gravityfree_google_sheet->gsheet_print_google_account_email();
    if (!empty($gravityfree_email_account)) {
        $gravityfree_selected_method = esc_html__('Use Existing Client/Secret Key (Auto Google API Configuration)', 'gsheetconnector-gravity-forms');
        $gravityfree_is_authenticated = true;
    } else {
        $gravityfree_selected_method = esc_html__('Auth Required', 'gsheetconnector-gravity-forms');
    }
} else {
    $gravityfree_selected_method = esc_html__('Auth Required', 'gsheetconnector-gravity-forms');
}
?>

<div class="wrap w-100 m-0">
    <div class="inner-wrap  w-100 bg-white p-40">
        <div class="gsc-dashboard">

            <div class="row">
                <div class="col-6">
                    <div class="dashboard-left-wrapper mr-15">
                        <!---Start Welcome-Header Section--->
                        <div class="welcome-wrapper mb-30">
                            <div class="welcome-content">
                                <div class="welcome-heading mb-20">
                                    <span><?php echo esc_html__('Welcome To GSheetConnector', 'gsheetconnector-gravity-forms'); ?></span>
                                </div>
                                <p>
                                    <?php echo esc_html__('GSheetConnector is a powerful automation plugin that syncs WordPress data with Google Sheets in real time. It supports WooCommerce, Easy Digital Downloads, and popular form plugins such as Gravity Forms, Contact Form 7, Elementor Forms, along with 10+ additional WordPress integrations for efficient data management.', 'gsheetconnector-gravity-forms'); ?>
                                </p>
                            </div>

                            <?php

                            if (!empty($gravityfree_email_account) && $gravityfree_per !== $gravityfree_per_msg) {
                                /** Connected Email box start   */ ?>
                                <div class="gscgff-integration-box">
                                    <div class="gsc-google-auth-card d-flex flex-wrap gap-20 justify-between align-center mt-30 mb-30">

                                        <div class="gsc-google-auth-left d-flex flex-wrap align-center gap-15">
                                            <div class="gsc-google-icon">G</div>
                                            <div class="connected-account">
                                                <div class="gsc-connected-left d-flex">
                                                    <span
                                                        class="gsc-connected-label"><?php echo esc_html__('Connected Google Account', 'gsheetconnector-gravity-forms'); ?></span>
                                                    <span class="connected-account-manual gsc-connected-email">
                                                        <?php printf(wp_kses('<u>%s </u>', 'gsheetconnector-gravity-forms'), esc_attr($gravityfree_email_account)); ?></span>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="gsc-google-auth-right">
                                            <div class="gsc-connected-pill">
                                                <span class="dot"></span>
                                                <?php esc_html_e('Connected', 'gsheetconnector-gravity-forms'); ?>
                                            </div>
                                        </div>

                                    </div>
                                </div>

                                <div class="gscgff-feed-table-wrap">
                                    <table class="widget-table" id="gscgff-feed-table" data-page="1">
                                        <thead>
                                            <tr>
                                                <th><?php echo esc_html__('Form Name', 'gsheetconnector-gravity-forms'); ?></th>
                                                <th><?php echo esc_html__('Feed Name', 'gsheetconnector-gravity-forms'); ?></th>
                                                <th><?php echo esc_html__('Sheet Name', 'gsheetconnector-gravity-forms'); ?></th>
                                            </tr>
                                        </thead>
                                        <tbody id="gscgff-feed-table-body">
                                            <?php
                                                global $wpdb;

                                                $gscgff_feed_sheet_list = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
                                                    "SELECT f.id, f.meta, f.form_id, gf.title AS form_title
                                                    FROM {$wpdb->prefix}gf_addon_feed f
                                                    LEFT JOIN {$wpdb->prefix}gf_form gf ON gf.id = f.form_id
                                                    WHERE f.addon_slug = 'gsheetconnector-gravity-forms'
                                                    ORDER BY f.id DESC"
                                                );

                                               


                                                $gscgff_all_feeds = array();

                                                foreach ($gscgff_feed_sheet_list as $row) {

                                                    $post_content            = maybe_unserialize($row->meta);
                                                    $get_post_content_array  = is_array($post_content) ? $post_content : json_decode($post_content, true);



                                                    if (empty($get_post_content_array)) {
                                                        continue; // skip forms with no feeds set up
                                                    }

                                                   
                                                    $sheet_id =  isset($get_post_content_array['gf-gs-sheet-id']) ? $get_post_content_array['gf-gs-sheet-id'] : '';
                                                    $sheet_name =  isset($get_post_content_array['gf-gs-sheet-name']) ? $get_post_content_array['gf-gs-sheet-name'] : '';
                                                    $tab_id =  isset($get_post_content_array['gf-gs-tab-id']) ? $get_post_content_array['gf-gs-tab-id'] : '';
                                                    $tab_name = isset($get_post_content_array['gf-gs-sheet-tab-name']) ? $get_post_content_array['gf-gs-sheet-tab-name'] : '';
                                                    


                                                    $gscgff_all_feeds[] = array(
                                                        'form_id'    => (int) $row->form_id,
                                                        'form_title' => ! empty($row->form_title) ? $row->form_title : '',
                                                        'feed_name'  => isset($get_post_content_array['feedName']) ? $get_post_content_array['feedName'] : '',
                                                        'sheet_id'   => $sheet_id,
                                                        'sheet_name' => $sheet_name,
                                                        'tab_id'     => $tab_id,
                                                        'tab_name'   => $tab_name,
                                                    );

                                                }
                                               
                                                if (! empty($gscgff_all_feeds)) {
                                                    foreach ($gscgff_all_feeds as $feed) {

                                                ?>
                                                        <tr>
                                                            <td><?php echo esc_html($feed['form_title']); ?></td>
                                                            <td>
                                                                <a href="<?php echo esc_url(admin_url('admin.php?page=gf_edit_forms&view=settings&subview=gsheetconnector-gravity-forms&id=' . intval($feed['form_id']))); ?>" target="_blank">
                                                                    <?php echo esc_html($feed['feed_name']); ?>
                                                                </a>
                                                            </td>
                                                            <td>
                                                                <?php if (! empty($feed['sheet_id'])) { ?>
                                                                    <a href="<?php echo esc_url('https://docs.google.com/spreadsheets/d/' . rawurlencode($feed['sheet_id']) . '/edit#gid=' . rawurlencode($feed['tab_id'])); ?>" target="_blank">
                                                                        <?php echo esc_html($feed['sheet_name']); ?><?php echo ! empty($feed['tab_name']) ? ' — ' . esc_html($feed['tab_name']) : ''; ?>
                                                                    </a>
                                                                <?php } else { ?>
                                                                    <span class="gscgff-not-connected"><?php echo esc_html__('Not connected', 'gsheetconnector-gravity-forms'); ?></span>
                                                                <?php } ?>
                                                            </td>
                                                        </tr>
                                                    <?php
                                                    }
                                                } else {
                                                    ?>
                                                    <tr>
                                                        <td colspan="3" class="gscgff-feed-empty-cell">
                                                            <div class="gscgff-feed-empty text-center">
                                                                <div class="heading">
                                                                    <?php echo esc_html__('No Form Feeds Created Yet', 'gsheetconnector-gravity-forms'); ?>
                                                                </div>
                                                                <p><?php echo esc_html__('Connect your form to Google Sheets to automatically sync submissions in real time. Create a feed to start sending data to your spreadsheet.', 'gsheetconnector-gravity-forms'); ?></p>
                                                                <a class="btn btn-primary link-hover-white"
                                                                    href="<?php echo esc_url(admin_url('admin.php?page=gf_edit_forms')); ?>" target="_blank">
                                                                    <?php echo esc_html__('Create Feed', 'gsheetconnector-gravity-forms'); ?>
                                                                </a>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                <?php
                                                }
                                               
                                                ?>
                                        </tbody>
                                    </table>

                                  
                                    
                                </div>

                            <?php } else { ?>
                                <div class="unlock-pro-button-sections mt-20">
                                    <a class="btn btn-primary link-hover-white text-decoration-none" href="<?php echo esc_url(admin_url('admin.php?page=gf_googlesheet&tab=integration')); ?>">
                                        <?php echo esc_html__("Let's Connect", 'gsheetconnector-gravity-forms'); ?>
                                    </a>
                                </div>
                            <?php } ?>
                        </div>
                        <!---End Welcome-Header Section--->

                        <!-- HERO -->
                        <div class="set-up-guid-wrapper welcome-wrapper">
                            <div class="welcome-content">
                                <div class="welcome-heading mb-20">
                                    <span><?php echo esc_html__('Setup Guide & Troubleshooting', 'gsheetconnector-gravity-forms'); ?></span>
                                </div>
                                <p>
                                    <?php echo esc_html__('Sync Gravity Forms data with Google Sheets in real-time effortlessly and accurately.', 'gsheetconnector-gravity-forms'); ?>
                                </p>
                            </div>

                            <div class="setup-content-data mt-20">
                                <div class="setup-row d-flex justify-between gap-20">
                                    <div class="google-api-setting-guide">
                                        <div class="dashboard-pro-small-head"><?php echo esc_html__('Getting Started', 'gsheetconnector-gravity-forms'); ?></div>
                                        <ul>
                                            <li><a href="https://www.gsheetconnector.com/docs/gravity-forms-gsheetconnector/installation-process-free-version" target="_blank"><?php echo esc_html__('Installation Process', 'gsheetconnector-gravity-forms'); ?></a></li>
                                            <li><a href="https://www.gsheetconnector.com/docs/gravity-forms-gsheetconnector/integration-with-google-existing-method" target="_blank"><?php echo esc_html__('Integration with Google (Existing Method)', 'gsheetconnector-gravity-forms'); ?></a></li>
                                            <li><a href="https://www.gsheetconnector.com/docs/gravity-forms-gsheetconnector/plugin-settings-free-version#toc-heading-0" target="_blank"><?php echo esc_html__('Integration of Gravity Forms with Google Sheet', 'gsheetconnector-gravity-forms'); ?></a></li>
                                        </ul>
                                    </div>
                                    <div class="google-api-setting-guide">
                                        <div class="dashboard-pro-small-head"><?php echo esc_html__('Docs & Troubleshooting', 'gsheetconnector-gravity-forms'); ?></div>
                                        <ul>
                                            <li><a href=" https://www.gsheetconnector.com/docs/general/how-to-enable-debugging-in-wordpress" target="_blank"><?php echo esc_html__('How to Enable Debugging in WordPress', 'gsheetconnector-gravity-forms'); ?></a></li>
                                            <li><a href="https://www.gsheetconnector.com/docs/general/common-errors-issues#toc-heading-1" target="_blank"><?php echo esc_html__('Invalid OAuth2 token', 'gsheetconnector-gravity-forms'); ?></a></li>
                                            <li><a href="https://www.gsheetconnector.com/docs/general/how-to-change-date-time-format-and-time-zone-in-google-sheets" target="_blank"><?php echo esc_html__('Change Date/Time Format and Time Zone in Google Sheets', 'gsheetconnector-gravity-forms'); ?></a></li>
                                        </ul>
                                    </div>
                                </div>

                                <div class="setup-row">
                                    <div class="google-api-setting-guide">
                                        <div class="dashboard-pro-small-head"><?php echo esc_html__('Additional Resources', 'gsheetconnector-gravity-forms'); ?></div>
                                        <ul>
                                            <li><a href="https://www.gsheetconnector.com/docs/gravity-forms-gsheetconnector/integration-with-google-manual-method" target="_blank"><?php echo esc_html__('Integration with Google (Manual Method)', 'gsheetconnector-gravity-forms'); ?></a></li>
                                            <li><a href="https://www.gsheetconnector.com/docs/gravity-forms-gsheetconnector/service-account-setting-pro-version" target="_blank"><?php echo esc_html__('Integration with Google (Service Method)', 'gsheetconnector-gravity-forms'); ?></a></li>
                                            <li><a href="https://www.gsheetconnector.com/docs/gravity-forms-gsheetconnector/plugin-settings-pro-version#toc-heading-6" target="_blank"><?php echo esc_html__('Automatic Select Spreadsheet', 'gsheetconnector-gravity-forms'); ?></a></li>
                                            <li><a href="https://www.gsheetconnector.com/docs/gravity-forms-gsheetconnector/role-settings-pro-version" target="_blank"><?php echo esc_html__('Role Settings', 'gsheetconnector-gravity-forms'); ?></a></li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-6">
                    <div class="plugin-category-wrapper welcome-wrapper ml-15">
                        <div class="welcome-heading mb-20">
                            <span><?php echo esc_html__('Plugins by Category', 'gsheetconnector-gravity-forms'); ?></span>
                        </div>
                        <p>
                            <?php echo esc_html__('Find the perfect connector for your WordPress workflow.', 'gsheetconnector-gravity-forms'); ?>
                        </p>
                        <div class="plugin-category-section">
                            <a href="https://www.gsheetconnector.com/plugins" target="_blank" class="plugin-category-box text-decoration-none">
                                <div class="plugin-category-icon">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-file-text w-6 h-6 text-emerald-600" aria-hidden="true">
                                        <path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"></path>
                                        <path d="M14 2v4a2 2 0 0 0 2 2h4"></path>
                                        <path d="M10 9H8"></path>
                                        <path d="M16 13H8"></path>
                                        <path d="M16 17H8"></path>
                                    </svg>
                                </div>
                                <div class="plugin-category-content">
                                    <div class="plugin-category-name fw-600">
                                        <?php echo esc_html__('Contact Form Connectors', 'gsheetconnector-gravity-forms'); ?>
                                    </div>
                                    <div class="plugin-category-badge">
                                        <?php echo esc_html__('6 plugins available', 'gsheetconnector-gravity-forms'); ?>
                                    </div>
                                </div>
                                <div class="plugin-category-arrow">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-right w-5 h-5 text-slate-400 group-hover:text-emerald-600 group-hover:translate-x-0.5 transition-all" aria-hidden="true">
                                        <path d="M5 12h14"></path>
                                        <path d="m12 5 7 7-7 7"></path>
                                    </svg>
                                </div>
                            </a>

                            <a href="https://www.gsheetconnector.com/plugins" target="_blank" class="plugin-category-box text-decoration-none">
                                <div class="plugin-category-icon">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-shopping-cart w-6 h-6 text-emerald-600" aria-hidden="true">
                                        <circle cx="8" cy="21" r="1"></circle>
                                        <circle cx="19" cy="21" r="1"></circle>
                                        <path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"></path>
                                    </svg>
                                </div>
                                <div class="plugin-category-content">
                                    <div class="plugin-category-name fw-600">
                                        <?php echo esc_html__('eCommerce Connectors', 'gsheetconnector-gravity-forms'); ?>
                                    </div>
                                    <div class="plugin-category-badge">
                                        <?php echo esc_html__('2 plugins available', 'gsheetconnector-gravity-forms'); ?>
                                    </div>
                                </div>
                                <div class="plugin-category-arrow">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-right w-5 h-5 text-slate-400 group-hover:text-emerald-600 group-hover:translate-x-0.5 transition-all" aria-hidden="true">
                                        <path d="M5 12h14"></path>
                                        <path d="m12 5 7 7-7 7"></path>
                                    </svg>
                                </div>
                            </a>

                            <a href="https://www.gsheetconnector.com/plugins" target="_blank" class="plugin-category-box text-decoration-none">
                                <div class="plugin-category-icon">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-panels-top-left w-6 h-6 text-emerald-600" aria-hidden="true">
                                        <rect width="18" height="18" x="3" y="3" rx="2"></rect>
                                        <path d="M3 9h18"></path>
                                        <path d="M9 21V9"></path>
                                    </svg>
                                </div>
                                <div class="plugin-category-content">
                                    <div class="plugin-category-name fw-600">
                                        <?php echo esc_html__('Page Builder Forms', 'gsheetconnector-gravity-forms'); ?>
                                    </div>
                                    <div class="plugin-category-badge">
                                        <?php echo esc_html__('3 plugins available', 'gsheetconnector-gravity-forms'); ?>
                                    </div>
                                </div>
                                <div class="plugin-category-arrow">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-right w-5 h-5 text-slate-400 group-hover:text-emerald-600 group-hover:translate-x-0.5 transition-all" aria-hidden="true">
                                        <path d="M5 12h14"></path>
                                        <path d="m12 5 7 7-7 7"></path>
                                    </svg>
                                </div>
                            </a>



                            <a href="https://www.gsheetconnector.com/gsheetconnector-for-wp-core" class="plugin-category-box text-decoration-none" target="_blank">
                                <div class="plugin-category-icon">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-database w-6 h-6 text-emerald-600" aria-hidden="true">
                                        <ellipse cx="12" cy="5" rx="9" ry="3"></ellipse>
                                        <path d="M3 5V19A9 3 0 0 0 21 19V5"></path>
                                        <path d="M3 12A9 3 0 0 0 21 12"></path>
                                    </svg>
                                </div>
                                <div class="plugin-category-content">
                                    <div class="plugin-category-name fw-600">
                                        <?php echo esc_html__('WP Core Connector', 'gsheetconnector-gravity-forms'); ?>
                                    </div>
                                    <div class="plugin-category-badge">
                                        <?php echo esc_html__('1 plugin available', 'gsheetconnector-gravity-forms'); ?>
                                    </div>
                                </div>
                                <div class="plugin-category-arrow">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-right w-5 h-5 text-slate-400 group-hover:text-emerald-600 group-hover:translate-x-0.5 transition-all" aria-hidden="true">
                                        <path d="M5 12h14"></path>
                                        <path d="m12 5 7 7-7 7"></path>
                                    </svg>
                                </div>
                            </a>

                            <a href="https://profiles.wordpress.org/westerndeal/" class="plugin-category-box text-decoration-none" target="_blank">
                                <div class="plugin-category-icon">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-gift w-6 h-6 text-emerald-600" aria-hidden="true">
                                        <rect x="3" y="8" width="18" height="4" rx="1"></rect>
                                        <path d="M12 8v13"></path>
                                        <path d="M19 12v7a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2v-7"></path>
                                        <path d="M7.5 8a2.5 2.5 0 0 1 0-5A4.8 8 0 0 1 12 8a4.8 8 0 0 1 4.5-5 2.5 2.5 0 0 1 0 5"></path>
                                    </svg>
                                </div>
                                <div class="plugin-category-content">
                                    <div class="plugin-category-name fw-600">
                                        <?php echo esc_html__('Free Plugins', 'gsheetconnector-gravity-forms'); ?>
                                    </div>
                                    <div class="plugin-category-badge">
                                        <?php echo esc_html__('12 plugin available', 'gsheetconnector-gravity-forms'); ?>
                                    </div>
                                </div>
                                <div class="plugin-category-arrow">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-arrow-right w-5 h-5 text-slate-400 group-hover:text-emerald-600 group-hover:translate-x-0.5 transition-all" aria-hidden="true">
                                        <path d="M5 12h14"></path>
                                        <path d="m12 5 7 7-7 7"></path>
                                    </svg>
                                </div>
                            </a>
                        </div>
                    </div>
                    <!---Start Support  ticket--->

                    <div class="gsc-support-card mt-30 welcome-wrapper ml-15">

                        <!-- LEFT SIDE -->
                        <div class="gsc-support-left">

                            <div class="gsc-support-icon d-flex justify-center align-center">
                                <svg width="28" height="28" viewBox="0 0 28 28" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M19.8335 14V3.50004C19.8335 3.19062 19.7106 2.89388 19.4918 2.67508C19.273 2.45629 18.9762 2.33337 18.6668 2.33337H3.50016C3.19074 2.33337 2.894 2.45629 2.6752 2.67508C2.45641 2.89388 2.3335 3.19062 2.3335 3.50004V19.8334L7.00016 15.1667H18.6668C18.9762 15.1667 19.273 15.0438 19.4918 14.825C19.7106 14.6062 19.8335 14.3095 19.8335 14ZM24.5002 7.00004H22.1668V17.5H7.00016V19.8334C7.00016 20.1428 7.12308 20.4395 7.34187 20.6583C7.56066 20.8771 7.85741 21 8.16683 21H21.0002L25.6668 25.6667V8.16671C25.6668 7.85729 25.5439 7.56054 25.3251 7.34175C25.1063 7.12296 24.8096 7.00004 24.5002 7.00004Z" fill="#141B38"></path>
                                </svg>
                            </div>

                            <div class="gsc-content">
                                <div class="support-headings"><?php echo esc_html__('Need more support? We\'re here to help.', 'gsheetconnector-gravity-forms'); ?></div>

                                <a href="https://wordpress.org/support/plugin/gsheetconnector-gravity-forms/" target="_blank" class="btn btn-primary mt-10 link-hover-white text-decoration-none">
                                    <?php echo esc_html__('Submit a Support Ticket', 'gsheetconnector-gravity-forms'); ?>
                                    <svg width="10" height="10" viewBox="0 0 6 8" fill="#fff" xmlns="http://www.w3.org/2000/svg">
                                        <path d="M1.66681 0L0.726807 0.94L3.78014 4L0.726807 7.06L1.66681 8L5.66681 4L1.66681 0Z"></path>
                                    </svg>
                                </a>
                            </div>

                        </div>

                        <!-- RIGHT SIDE -->
                        <div class="gsc-support-right">

                            <div class="gsc-avatars justify-center">
                                <img src="<?php echo esc_url(GRAVITY_GOOGLESHEET_URL); ?>/assets/image/avatar-2.jfif" alt="">
                                <img src="<?php echo esc_url(GRAVITY_GOOGLESHEET_URL); ?>/assets/image/avatar-3.png" alt="">
                                <img src="<?php echo esc_url(GRAVITY_GOOGLESHEET_URL); ?>/assets/image/avatar-5.jfif" alt="">
                                <img src=" <?php echo esc_url(GRAVITY_GOOGLESHEET_URL); ?>/assets/image/avatar-4.png" alt="">
                                <img src="<?php echo esc_url(GRAVITY_GOOGLESHEET_URL); ?>/assets/image/avatar.jpeg" alt="">
                            </div>

                            <p class="text-center"><?php echo esc_html__('Our fast and friendly support team is always happy to help!', 'gsheetconnector-gravity-forms'); ?></p>

                        </div>

                    </div>

                    <!---End Support  ticket--->
                </div>
            </div>

             <?php
            /*
             * Entries Dashboard -- at-a-glance stats and a trend/status chart
             * for Gravity Forms entries. queries
             * live in GFGS_Analytics (includes/class-gravityforms-analytics.php),
             * markup/JSON shared with gfgs-analytics-charts.js.
             */
            if (!class_exists('GFGS_Analytics')) {
                include GRAVITY_GOOGLESHEET_PATH . 'includes/class-gravityforms-analytics.php';
            }

            $gfgs_analytics = new GFGS_Analytics();

            $gfgs_status_counts = $gfgs_analytics->gfgs_get_status_counts(0);
            $gfgs_new_today     = $gfgs_analytics->gfgs_get_new_today_count(0);
            $gfgs_filter_forms  = $gfgs_analytics->gfgs_get_forms_for_filter();
            ?>
             <div class="welcome-wrapper w-100 p-40 mb-30 mt-30">
                    <div class="gfgs-entries-dashboard">

                        <div class="welcome-heading mb-20">
                            <span><?php echo esc_html__('Entries Dashboard', 'gsheetconnector-gravity-forms'); ?></span>
                        </div>
                        <p class="mb-30"><?php echo esc_html__('Track how your Gravity Forms submissions are coming in and which ones still need attention.', 'gsheetconnector-gravity-forms'); ?></p>

                        <div class="gfgs-filter-form mb-20">
                            <label for="gfgs-entries-filter-form"><?php echo esc_html__('Form', 'gsheetconnector-gravity-forms'); ?></label>

                            <div class="select-all-display">
                                <select id="gfgs-entries-filter-form" class="gsc-select select-forms-all">
                                    <option value="0">
                                        <?php
                                        echo esc_html(
                                            sprintf(
                                                /* translators: %s: total entry count across every form. */
                                                __('All Forms (%s)', 'gsheetconnector-gravity-forms'),
                                                number_format_i18n($gfgs_status_counts['all'])
                                            )
                                        );
                                        ?>
                                    </option>

                                    <?php foreach ($gfgs_filter_forms as $gfgs_form) : ?>
                                        <option value="<?php echo esc_attr($gfgs_form['id']); ?>">
                                            <?php
                                            echo esc_html(
                                                sprintf(
                                                    /* translators: 1: form title, 2: this form's entry count. */
                                                    __('%1$s (%2$s)', 'gsheetconnector-gravity-forms'),
                                                    $gfgs_form['title'],
                                                    number_format_i18n($gfgs_form['count'])
                                                )
                                            );
                                            ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <span id="gfgs-entries-loader" class="loading d-none" aria-hidden="true"></span>
                        </div>

                        <input type="hidden" id="gfgs-dashboard-stats-nonce" value="<?php echo esc_attr(wp_create_nonce('gscgff-dashboard-stats')); ?>">

                        <?php

                        $gfgs_fallback_form_id = !empty($gfgs_filter_forms) ? (int) $gfgs_filter_forms[0]['id'] : 0;
                        $gfgs_entries_base_url = admin_url('admin.php?page=gf_entries&view=entries&id=');
                        ?>

                        <div class="gfgs-stat-grid mb-30">
                            <a target="_blank" href="<?php echo esc_url($gfgs_entries_base_url . $gfgs_fallback_form_id); ?>"
                                class="gfgs-stat-card"
                                id="gfgs-stat-total-link"
                                data-base-url="<?php echo esc_url($gfgs_entries_base_url); ?>"
                                data-fallback-form-id="<?php echo esc_attr($gfgs_fallback_form_id); ?>">
                                <div class="gfgs-stat-icon gfgs-stat-icon-total">
                                    <span class="dashicons dashicons-list-view"></span>
                                </div>
                                <div class="gfgs-stat-body">
                                    <div class="gfgs-stat-label"><?php echo esc_html__('Total Entries', 'gsheetconnector-gravity-forms'); ?></div>
                                    <div class="gfgs-stat-number" id="gfgs-stat-total"><?php echo esc_html(number_format_i18n($gfgs_status_counts['all'])); ?></div>
                                </div>
                            </a>

                            <a target="_blank" href="<?php echo esc_url($gfgs_entries_base_url . $gfgs_fallback_form_id . '&filter=unread'); ?>"
                                class="gfgs-stat-card"
                                id="gfgs-stat-unread-link"
                                data-base-url="<?php echo esc_url($gfgs_entries_base_url); ?>"
                                data-fallback-form-id="<?php echo esc_attr($gfgs_fallback_form_id); ?>">
                                <div class="gfgs-stat-icon gfgs-stat-icon-unread">
                                    <span class="dashicons dashicons-email-alt"></span>
                                </div>
                                <div class="gfgs-stat-body">
                                    <div class="gfgs-stat-label"><?php echo esc_html__('Unread', 'gsheetconnector-gravity-forms'); ?></div>
                                    <div class="gfgs-stat-number" id="gfgs-stat-unread"><?php echo esc_html(number_format_i18n($gfgs_status_counts['unread'])); ?></div>
                                </div>
                            </a>

                            <div class="gfgs-stat-card">
                                <div class="gfgs-stat-icon gfgs-stat-icon-read">
                                    <span class="dashicons dashicons-yes"></span>
                                </div>
                                <div class="gfgs-stat-body">
                                    <div class="gfgs-stat-label"><?php echo esc_html__('Read', 'gsheetconnector-gravity-forms'); ?></div>
                                    <div class="gfgs-stat-number" id="gfgs-stat-read"><?php echo esc_html(number_format_i18n($gfgs_status_counts['read'])); ?></div>
                                </div>
                            </div>

                            <div class="gfgs-stat-card">
                                <div class="gfgs-stat-icon gfgs-stat-icon-new">
                                    <span class="dashicons dashicons-plus-alt2"></span>
                                </div>
                                <div class="gfgs-stat-body">
                                    <div class="gfgs-stat-label"><?php echo esc_html__('New Today', 'gsheetconnector-gravity-forms'); ?></div>
                                    <div class="gfgs-stat-number" id="gfgs-stat-new-today"><?php echo esc_html(number_format_i18n($gfgs_new_today)); ?></div>
                                </div>
                            </div>
                        </div>

                        <?php $gfgs_analytics->gfgs_render_entries_analytics(0); ?>

                        <div class="text-right">
                            <a href="<?php echo esc_url(admin_url('admin.php?page=gf_entries')); ?>" target="_blank" class="button gfgs-view-all-entries">
                                <?php echo esc_html__('View All Entries', 'gsheetconnector-gravity-forms'); ?>
                            </a>
                        </div>

                    </div>
                </div>

            <!---Start PRO FEATURE--->
            <div class="pro-container mt-30 welcome-wrapper">
                <span class="pro-badge"><?php echo esc_html(__('Amazing Key Features', 'gsheetconnector-gravity-forms')); ?></span>
                <div class="welcome-heading mb-15 mt-20"><?php echo esc_html(__('Everything You Need to Sync Data', 'gsheetconnector-gravity-forms')); ?></div>
                <p>
                    <?php echo esc_html(__('Common features shared across every GSheetConnector Pro add-on built for reliability, flexibility, and scale.', 'gsheetconnector-gravity-forms')); ?>
                </p>

                <!-- LEFT -->
                <div class="d-flex gap-30 mt-30 d-flex-responsiveness">
                    <div class="pro-left w-50">
                        <div class="list dashboard-pro-features">
                            <ul>
                                <li><?php echo esc_html__('Google Sheets API v4', 'gsheetconnector-gravity-forms'); ?></li>
                                <li><?php echo esc_html__('One-Click Authentication', 'gsheetconnector-gravity-forms'); ?></li>
                                <li><?php echo esc_html__('Authenticated Email Display', 'gsheetconnector-gravity-forms'); ?></li>
                                <li><?php echo esc_html__('Click & Fetch Automation', 'gsheetconnector-gravity-forms'); ?></li>
                                <li><?php echo esc_html__('Create New Spreadsheet', 'gsheetconnector-gravity-forms'); ?></li>
                                <li><?php echo esc_html__('Manual Sheet / Tab Name', 'gsheetconnector-gravity-forms'); ?></li>
                            </ul>
                            <ul>
                                <li><?php echo esc_html__('Automated Sheet & Tab', 'gsheetconnector-gravity-forms'); ?></li>
                                <li><?php echo esc_html__('Custom / Merge Tags', 'gsheetconnector-gravity-forms'); ?></li>
                                <li><?php echo esc_html__('Drag-and-Drop Column Order', 'gsheetconnector-gravity-forms'); ?></li>
                                <li><?php echo esc_html__('Headers On / Off + Rename', 'gsheetconnector-gravity-forms'); ?></li>
                                <li><?php echo esc_html__('Image / PDF Attachment Link', 'gsheetconnector-gravity-forms'); ?></li>
                                <li><?php echo esc_html__('Freeze & Color Headers', 'gsheetconnector-gravity-forms'); ?></li>
                                <li><?php echo esc_html__('Conditional Options', 'gsheetconnector-gravity-forms'); ?></li>

                            </ul>
                            <ul>
                                <li><?php echo esc_html__('Sync Past Entries', 'gsheetconnector-gravity-forms'); ?></li>
                                <li><?php echo esc_html__('Role Management', 'gsheetconnector-gravity-forms'); ?></li>
                                <li><?php echo esc_html__('Quick Configuration', 'gsheetconnector-gravity-forms'); ?></li>
                                <li><?php echo esc_html__('Multi-Language Support', 'gsheetconnector-gravity-forms'); ?></li>
                                <li><?php echo esc_html__('Multi-Site Support', 'gsheetconnector-gravity-forms'); ?></li>
                                <li><?php echo esc_html__('Latest WP & PHP Support', 'gsheetconnector-gravity-forms'); ?></li>
                            </ul>
                        </div>


                        <div class="pro-actions mt-30 gap-20">
                            <a href="https://www.gsheetconnector.com/gravity-forms-google-sheet-connector" target="_blank"><button class="pro-btn"> <?php echo esc_html(__('Upgrade to Pro', 'gsheetconnector-gravity-forms')); ?></button></a>
                            <a href="https://www.gsheetconnector.com/gravity-forms-google-sheet-connector#features" target="_blank"><?php echo esc_html(__('View Full Features', 'gsheetconnector-gravity-forms')); ?></a>
                        </div>

                    </div>

                    <!-- RIGHT -->
                    <div class="pro-right w-50">
                        <div class="right-card">
                            <!-- FLOW -->
                            <div class="flow-ui">
                                <div class="flow-step"><?php echo esc_html(__('Form', 'gsheetconnector-gravity-forms')); ?></div>
                                <div class="line"></div>
                                <div class="flow-step mid"><?php echo esc_html(__('Processing', 'gsheetconnector-gravity-forms')); ?></div>
                                <div class="line"></div>
                                <div class="flow-step success"><?php echo esc_html(__('Sheet', 'gsheetconnector-gravity-forms')); ?></div>
                            </div>

                            <!-- STATS -->
                            <div class="sync-stats">
                                <div>
                                    <strong><?php echo esc_html(__('Instant', 'gsheetconnector-gravity-forms')); ?></strong>
                                    <p><?php echo esc_html(__('Real-time updates', 'gsheetconnector-gravity-forms')); ?></p>
                                </div>
                                <div>
                                    <strong><?php echo esc_html(__('100%', 'gsheetconnector-gravity-forms')); ?></strong>
                                    <p><?php echo esc_html(__('Accuracy', 'gsheetconnector-gravity-forms')); ?></p>
                                </div>
                                <div>
                                    <strong><?php echo esc_html(__('Flexible', 'gsheetconnector-gravity-forms')); ?></strong>
                                    <p><?php echo esc_html(__('Custom mapping', 'gsheetconnector-gravity-forms')); ?></p>
                                </div>
                            </div>
                        </div>

                    </div>


                </div>
            </div>
            <!---End PRO FEATURE--->

            <!---Start Video Tutorial Section--->
            <div class="video-section-wrapper mt-30 welcome-wrapper">
                <div class="welcome-heading mb-30">
                    <span><?php echo esc_html__('Video Tutorials', 'gsheetconnector-gravity-forms'); ?></span>
                </div>
                <div class="video-grid">
                    <div class="video-item">
                        <iframe class="w-100" height="200" src="https://www.youtube.com/embed/0I6weqeb7RM" title="Integration of Google Sheets with WordPress Gravity Forms | Step by Step Guide | FREE Version" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe>
                    </div>
                </div>
            </div>
            <!---End Video Tutorial Section--->
        </div>
    </div>
</div>