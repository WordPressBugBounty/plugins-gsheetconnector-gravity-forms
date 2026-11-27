<?php
/*
 * Gravity Forms Google sheet connector Dashboard Widget
 * @since 1.0
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="dashboard-content">
    <?php
    $gs_connector_service = new GFGS_Connector_Service();// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

    $feeds_list = $gs_connector_service->gscgff_get_feed_sheet_list();// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
    ?>
    <div class="main-content">
        <div>
            <h3><?php echo esc_html("Gravity Forms connected with Google Sheets.", "gsheetconnector-gravity-forms"); ?>
        </h3>

        <style>
            .widget-table {
                border: 1px solid #eee;
                width: 100%;
            }

            .widget-table th {
                text-align: left;
                background: #eee;
                padding: 2px 3px;
                border-bottom: 1px solid #eee;
            }

            .widget-table td {
                text-align: left;
                background: #fff;
                padding: 2px 3px;
                word-wrap: break-word;
            }

            .widget-table td:nth-child(1) {
                width: 30%;
            }

            /* Odd / even row colors */
            #gravity_dashboard .widget-table tbody tr:nth-child(odd) td {
                background: #fff !important;
            }

            #gravity_dashboard .widget-table tbody tr:nth-child(even) td {
                background: #f9fafb !important;
            }

            #gravity_dashboard .widget-table tbody tr:hover td {
                background: #e8effa !important;
            }
        </style>


        <table class="widget-table">
            <thead>
                <tr>
                    <th><?php echo esc_html__('Form Name', 'gsheetconnector-gravity-forms'); ?></th>
                    <th><?php echo esc_html__('Feed Name', 'gsheetconnector-gravity-forms'); ?></th>
                    <th><?php echo esc_html__('Sheet Name', 'gsheetconnector-gravity-forms'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php
                if (!empty($feeds_list)) {
                    foreach ($feeds_list as $feed) { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
                        ?>
                        <tr>
                            <td><?php echo esc_html($feed['form_title']); ?></td>
                            <td>
                                <a href="<?php echo esc_url(admin_url('admin.php?page=gf_edit_forms&view=settings&subview=gsheetconnector-gravity-forms&id=' . intval($feed['form_id']))); ?>"
                                    target="_blank">
                                    <?php echo esc_html($feed['feed_name']); ?>
                                </a>
                            </td>
                            <td>
                                <?php if (!empty($feed['sheet_id'])) { ?>
                                    <a href="<?php echo esc_url('https://docs.google.com/spreadsheets/d/' . rawurlencode($feed['sheet_id']) . '/edit#gid=' . rawurlencode($feed['tab_id'])); ?>"
                                        target="_blank">
                                        <?php echo esc_html($feed['sheet_name']); ?><?php echo !empty($feed['tab_name']) ? ' — ' . esc_html($feed['tab_name']) : ''; ?>
                                    </a>
                                <?php } else { ?>
                                    <?php echo esc_html__('Not connected', 'gsheetconnector-gravity-forms'); ?>
                                <?php } ?>
                            </td>
                        </tr>
                        <?php
                    }
                } else {
                    ?>
                    <tr>
                        <td colspan="3">
                            <?php echo esc_html("No Gravity Forms are connected with Google Sheets.", "gsheetconnector-gravity-forms"); ?>
                        </td>
                    </tr>
                    <?php
                }
                ?>
            </tbody>
        </table>



    </div>
</div> <!-- main-content end -->
</div> <!-- dashboard-content end -->
<style type="text/css">
    .postbox-header .hndle {
        justify-content: flex-start !important;
    }
</style>