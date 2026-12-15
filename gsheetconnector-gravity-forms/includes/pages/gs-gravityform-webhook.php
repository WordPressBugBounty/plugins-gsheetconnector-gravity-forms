<?php
/*  Exit if accessed directly */
if (!defined('ABSPATH')) {
    exit();
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$feeds = class_exists('GFAPI') ? GFAPI::get_feeds(null, null, 'gsc-gf-webhook', null) : array();

// WP_Error is also returned when no feeds are found.
if (is_wp_error($feeds)) {
    $feeds = array();
}

/* Webhook URLs contain secret tokens, so only the host and generic path words are shown. */
$mask_webhook_url = static function ($url) {
    $parts = wp_parse_url($url);
    if (empty($parts['scheme']) || empty($parts['host'])) {
        return '••••••';
    }

    $segments = array_values(array_filter(explode('/', isset($parts['path']) ? $parts['path'] : ''), 'strlen'));
    $visible  = $parts['scheme'] . '://' . $parts['host'] . '/';

    // The last segment and anything that looks like a token stay hidden.
    for ($i = 0; $i < count($segments) - 1; $i++) {
        if (!preg_match('/^[a-z\-]{1,12}$/', $segments[$i])) {
            break;
        }
        $visible .= $segments[$i] . '/';
    }

    return $visible . '••••••';
};

$webhooks = array();

foreach ($feeds as $feed) {
    $form = GFAPI::get_form($feed['form_id']);
    $meta = isset($feed['meta']) && is_array($feed['meta']) ? $feed['meta'] : array();
    $url  = isset($meta['webhookURL']) ? trim((string) $meta['webhookURL']) : '';

    $webhooks[] = array(
        'webhook_id'   => absint($feed['id']),
        'webhook_name' => isset($meta['feedName']) ? $meta['feedName'] : '',
        'webhook_url'  => $url,
        'form_id'      => absint($feed['form_id']),
        'form_title'   => $form ? $form['title'] : '',
        'format'       => isset($meta['format']) && 'wordwrap' === $meta['format'] ? 'WordWrap' : 'JSON',
        // A webhook without a URL can never be enabled.
        'is_enabled'   => '' !== $url && !empty($feed['is_active']) && (!isset($meta['enabled']) || !empty($meta['enabled'])),
    );
}

$webhook_count = count($webhooks);

/* The free version allows one webhook feed; more need the Pro version. */
$webhook_limit_reached = class_exists('GSCGFF_Webhook_Ajax') && $webhook_count >= GSCGFF_Webhook_Ajax::FREE_FEED_LIMIT;

?>
<div class="gscgff-webhooks">
    <div class="gsc-webhook-list" data-nonce="<?php echo esc_attr(wp_create_nonce('gscgff_webhook_list')); ?>"
        data-deleted="<?php esc_attr_e('Webhook Feed deleted successfully.', 'gsheetconnector-gravity-forms'); ?>"
        data-error="<?php esc_attr_e('Something went wrong. Please try again.', 'gsheetconnector-gravity-forms'); ?>">

        <div class="gsc-webhook-list__header">
            <div>
                <div class="heading mt-0"><?php echo esc_html__('Webhooks Integrations', 'gsheetconnector-gravity-forms'); ?></div>
                <p><?php echo esc_html__('Configure webhook feeds to send your Gravity Forms submissions', 'gsheetconnector-gravity-forms'); ?></p>
            </div>
            <div>
                <button type="button" class="btn btn-primary gsc-webhook-list__add" id="add-new-webhook"
                    data-limit-reached="<?php echo $webhook_limit_reached ? '1' : '0'; ?>">
                    <?php echo esc_html__('+ Add Webhook Feed', 'gsheetconnector-gravity-forms'); ?>
                </button>
                <button type="button" class="btn btn-primary gsc-webhook-list__add" id="close-feed" style="display:none">
                    <?php echo esc_html__('- Close', 'gsheetconnector-gravity-forms'); ?>
                </button>
            </div>
        </div>

        <div class="gscgff-webhook-create shadow-box mb-30 p-30" style="display:none">
            <p><?php echo esc_html__('Create a webhook by entering a webhook name and selecting the Gravity Form you want to connect.', 'gsheetconnector-gravity-forms'); ?></p>
            <div class="add-feed-form">
                <div class="row">
                    <div class="col-4">
                        <div class="mr-10">
                            <label for="gravity_web_hook"><?php echo esc_html__('Webhook Name', 'gsheetconnector-gravity-forms'); ?></label><br />
                            <input type="text" id="gravity_web_hook" class="webhookname form-control mt-5" name="web_hook" placeholder="Enter Webhook Name"/>
                            <div class="input-msg d-none"><?php echo esc_html__('Please fill out this field', 'gsheetconnector-gravity-forms'); ?></div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="mr-10">
                            <label for="gsc_webhook_form_ids"><?php echo esc_html__('Select Form', 'gsheetconnector-gravity-forms'); ?></label><br />
                            <div class="auto-select mt-5 w-100">
                                <select id="gsc_webhook_form_ids" name="gsc_webhook_form_ids" class="gsc_webhook_form_ids">
                                    <option value=""><?php echo esc_html__('Select Gravity Form', 'gsheetconnector-gravity-forms'); ?></option>
                                    <?php
                                    $get_gf_forms = class_exists('GFAPI') ? GFAPI::get_forms(true, false, 'title', 'ASC') : array();
                                    foreach ((array) $get_gf_forms as $gf_pro_form) : ?>
                                        <option value="<?php echo esc_attr($gf_pro_form['id']); ?>">
                                            <?php echo esc_html($gf_pro_form['title']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="input-msg d-none"><?php echo esc_html__('Please select this field', 'gsheetconnector-gravity-forms'); ?></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-4 mt-25">
                        <div class="mr-10">
                            <input type="button" name="execute-submit-webhook-gravity" class="gsc-gravity-webhook-btn btn btn-primary"
                                value="<?php echo esc_attr__('Submit', 'gsheetconnector-gravity-forms'); ?>">
                            <input type="hidden" name="gscgff-webhook-nonce" id="gscgff-webhook-nonce"
                                value="<?php echo esc_attr(wp_create_nonce('gscgff_webhook_create')); ?>" />
                            <span class="gravity-fetch-load">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span>
                        </div>
                    </div>
                </div>
                <div class="webhook-success-message gsc-msg gsc-success fw-400 text-dark text-center pt-10 pb-10 manual-margin" style="display:none"></div>
                <div class="webhook-error-message gsc-msg gsc-error fw-400 text-dark text-center pt-10 pb-10 manual-margin" style="display:none"></div>
            </div>
        </div>

        <div class="gsc-webhook-list__message" role="status" aria-live="polite"></div>

        <div class="gsc-webhook-list__table-wrap">
            <table class="gsc-webhook-list__table">
                <thead>
                    <tr>
                        <th class="gsc-webhook-list__col-name"><?php esc_html_e('Webhook Name', 'gsheetconnector-gravity-forms'); ?></th>
                        <th class="gsc-webhook-list__col-url"><?php esc_html_e('Webhook URL', 'gsheetconnector-gravity-forms'); ?></th>
                        <th class="gsc-webhook-list__col-form"><?php esc_html_e('Gravity Form', 'gsheetconnector-gravity-forms'); ?></th>
                        <th class="gsc-webhook-list__col-format"><?php esc_html_e('Format', 'gsheetconnector-gravity-forms'); ?></th>
                        <th class="gsc-webhook-list__col-status"><?php esc_html_e('Status', 'gsheetconnector-gravity-forms'); ?></th>
                        <th><?php esc_html_e('Actions', 'gsheetconnector-gravity-forms'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($webhooks)) : ?>
                        <tr>
                            <td colspan="6" class="gsc-webhook-list__empty"><?php esc_html_e('No webhooks found.', 'gsheetconnector-gravity-forms'); ?></td>
                        </tr>
                    <?php endif; ?>

                    <?php foreach ($webhooks as $webhook) :
                        $edit_url = add_query_arg(
                            array(
                                'page'       => 'gf_googlesheet',
                                'tab'        => 'gsc_gravityform_settings',
                                'sub_tab'    => 'webhook',
                                'webhook_id' => $webhook['webhook_id'],
                                'form_id'    => $webhook['form_id'],
                            ),
                            admin_url('admin.php')
                        );
                    ?>
                        <tr>
                            <td class="gsc-webhook-list__name">
                                <?php if ('' !== $webhook['webhook_name']) : ?>
                                    <?php echo esc_html($webhook['webhook_name']); ?>
                                <?php else : ?>
                                    <span class="gsc-webhook-list__muted">&mdash;</span>
                                <?php endif; ?>
                            </td>
                            <td class="gsc-webhook-list__url"<?php echo '' !== $webhook['webhook_url'] ? ' data-full-url="' . esc_attr($webhook['webhook_url']) . '"' : ''; ?>>
                                <?php if ('' !== $webhook['webhook_url']) : ?>
                                    <?php echo esc_html($mask_webhook_url($webhook['webhook_url'])); ?>
                                <?php else : ?>
                                    <span class="gsc-webhook-list__muted"><?php esc_html_e('URL not set', 'gsheetconnector-gravity-forms'); ?></span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo esc_html($webhook['form_title']); ?></td>
                            <td><span class="gsc-webhook-list__badge"><?php echo esc_html($webhook['format']); ?></span></td>
                            <td>
                                <div class="gsc-webhook-list__status-wrap">
                                    <label class="gsc-webhook-list__switch<?php echo '' === $webhook['webhook_url'] ? ' is-locked' : ''; ?>"
                                        <?php if ('' === $webhook['webhook_url']) : ?>
                                            hover-tooltip="<?php esc_attr_e('Set the webhook URL to enable this webhook.', 'gsheetconnector-gravity-forms'); ?>"
                                        <?php endif; ?>>
                                        <input type="checkbox" class="gsc-webhook-list__toggle"
                                            data-webhook-id="<?php echo esc_attr($webhook['webhook_id']); ?>"
                                            aria-label="<?php esc_attr_e('Enable or disable this webhook', 'gsheetconnector-gravity-forms'); ?>"
                                            <?php checked($webhook['is_enabled']); ?>
                                            <?php disabled('' === $webhook['webhook_url']); ?>>
                                        <span class="gsc-webhook-list__slider" aria-hidden="true"></span>
                                    </label>
                                </div>
                            </td>
                            <td>
                                <div class="gsc-webhook-list__actions">
                                    <a class="gsc-webhook-list__button gsc-webhook-list__button--edit" href="<?php echo esc_url($edit_url); ?>"
                                        title="<?php esc_attr_e('Edit', 'gsheetconnector-gravity-forms'); ?>"
                                        aria-label="<?php esc_attr_e('Edit', 'gsheetconnector-gravity-forms'); ?>">
                                        <i class="fa-regular fa-pen-to-square" aria-hidden="true"></i>
                                    </a>
                                    <button type="button" class="gsc-webhook-list__button gsc-webhook-list__button--delete"
                                        data-webhook-id="<?php echo esc_attr($webhook['webhook_id']); ?>"
                                        title="<?php esc_attr_e('Delete', 'gsheetconnector-gravity-forms'); ?>"
                                        aria-label="<?php esc_attr_e('Delete', 'gsheetconnector-gravity-forms'); ?>">
                                        <i class="fa-regular fa-trash-can" aria-hidden="true"></i>
                                    </button>
                                   <span class="gscgff-loading-webhook"></span>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="gsc-webhook-list__count">
            <?php
            /* translators: %d: number of webhooks. */
            echo esc_html(sprintf(_n('%d webhook', '%d webhooks', $webhook_count, 'gsheetconnector-gravity-forms'), $webhook_count));
            ?>
        </div>

        <!-- Free version limit popup: shown when "Add Webhook Feed" is clicked and a webhook already exists -->
        <div class="gsc-webhook-list__limit-popup gscgff-popup-overlay d-none">
            <div class="gscgff-popup text-center" role="dialog" aria-modal="true" aria-labelledby="gsc-webhook-limit-title">

                <div class="gsc-modal-icon">
                    <svg width="30px" height="30px" viewBox="0 0 24 24" fill="none" stroke="#d97706" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="5" y="11" width="14" height="9" rx="2"></rect>
                        <path d="M8 11V8a4 4 0 0 1 8 0v3"></path>
                    </svg>
                </div>

                <div class="gsc-modal-title" id="gsc-webhook-limit-title">
                    <?php echo esc_html__('Unlock multiple webhook feeds', 'gsheetconnector-gravity-forms'); ?>
                </div>

                <p class="gsc-modal-text">
                    <?php echo esc_html__('The free version includes one webhook feed. Upgrade to Pro to connect more forms and send entries to multiple integrations services. ', 'gsheetconnector-gravity-forms'); ?>
                </p>

                <div class="popup-actions d-flex justify-center gap-10">
                    <button type="button" class="btn deactivate-btn gsc-webhook-list__limit-close">
                        <?php echo esc_html__('Cancel', 'gsheetconnector-gravity-forms'); ?>
                    </button>
                    <a href="https://www.gsheetconnector.com/gravity-forms-google-sheet-connector" target="_blank" rel="noopener"
                        class="btn btn-primary text-decoration-none link-hover-white">
                        <?php echo esc_html__('Upgrade to Pro', 'gsheetconnector-gravity-forms'); ?>
                    </a>
                </div>

            </div>
        </div>

        <!-- Delete confirmation popup -->
        <div class="gsc-webhook-list__popup gscgff-popup-overlay d-none">
            <div class="gscgff-popup text-center" role="dialog" aria-modal="true" aria-labelledby="gsc-webhook-popup-title">

                <div class="gsc-modal-icon">
                    <svg width="30px" height="30px" viewBox="-0.5 0 25 25" fill="none" aria-hidden="true"
                        xmlns="http://www.w3.org/2000/svg">
                        <path
                            d="M18.2202 21.25H5.78015C5.14217 21.2775 4.50834 21.1347 3.94373 20.8364C3.37911 20.5381 2.90402 20.095 2.56714 19.5526C2.23026 19.0101 2.04372 18.3877 2.02667 17.7494C2.00963 17.111 2.1627 16.4797 2.47015 15.92L8.69013 5.10999C9.03495 4.54078 9.52077 4.07013 10.1006 3.74347C10.6804 3.41681 11.3346 3.24518 12.0001 3.24518C12.6656 3.24518 13.3199 3.41681 13.8997 3.74347C14.4795 4.07013 14.9654 4.54078 15.3102 5.10999L21.5302 15.92C21.8376 16.4797 21.9907 17.111 21.9736 17.7494C21.9566 18.3877 21.7701 19.0101 21.4332 19.5526C21.0963 20.095 20.6211 20.5381 20.0565 20.8364C19.4919 21.1347 18.8581 21.2775 18.2202 21.25V21.25Z"
                            stroke="#d97706" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                        </path>
                        <path
                            d="M10.8809 17.15C10.8809 17.0021 10.9102 16.8556 10.9671 16.7191C11.024 16.5825 11.1074 16.4586 11.2125 16.3545C11.3175 16.2504 11.4422 16.1681 11.5792 16.1124C11.7163 16.0567 11.8629 16.0287 12.0109 16.03C12.2291 16.034 12.4413 16.1021 12.621 16.226C12.8006 16.3499 12.9398 16.5241 13.0211 16.7266C13.1023 16.9292 13.122 17.1512 13.0778 17.3649C13.0335 17.5786 12.9272 17.7745 12.7722 17.9282C12.6172 18.0818 12.4203 18.1863 12.2062 18.2287C11.9921 18.2711 11.7703 18.2494 11.5685 18.1663C11.3666 18.0833 11.1938 17.9426 11.0715 17.7618C10.9492 17.5811 10.8829 17.3683 10.8809 17.15ZM11.2409 14.42L11.1009 9.20001C11.0876 9.07453 11.1008 8.94766 11.1398 8.82764C11.1787 8.70761 11.2424 8.5971 11.3268 8.5033C11.4112 8.40949 11.5144 8.33449 11.6296 8.28314C11.7449 8.2318 11.8697 8.20526 11.9959 8.20526C12.1221 8.20526 12.2469 8.2318 12.3621 8.28314C12.4774 8.33449 12.5805 8.40949 12.6649 8.5033C12.7493 8.5971 12.8131 8.70761 12.852 8.82764C12.8909 8.94766 12.9042 9.07453 12.8909 9.20001L12.7609 14.42C12.7609 14.6215 12.6808 14.8149 12.5383 14.9574C12.3957 15.0999 12.2024 15.18 12.0009 15.18C11.7993 15.18 11.606 15.0999 11.4635 14.9574C11.321 14.8149 11.2409 14.6215 11.2409 14.42Z"
                            fill="#d97706"></path>
                    </svg>
                </div>

                <div class="gsc-modal-title" id="gsc-webhook-popup-title">
                    <?php echo esc_html__('Delete Webhook Feed', 'gsheetconnector-gravity-forms'); ?>
                </div>

                <p class="gsc-modal-text">
                    <?php echo esc_html__('Are you sure you want to delete this webhook Feed?', 'gsheetconnector-gravity-forms'); ?>
                </p>

                <div class="popup-actions d-flex justify-center gap-10">
                    <button type="button" class="btn deactivate-btn gsc-webhook-list__popup-cancel">
                        <?php echo esc_html__('Cancel', 'gsheetconnector-gravity-forms'); ?>
                    </button>
                    <button type="button" class="btn btn-primary gsc-webhook-list__popup-confirm">
                        <?php echo esc_html__('Delete', 'gsheetconnector-gravity-forms'); ?>
                    </button>
                </div>

            </div>
        </div>
    </div>
</div>
