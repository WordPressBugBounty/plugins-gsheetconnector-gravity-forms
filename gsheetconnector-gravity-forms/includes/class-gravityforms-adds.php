<?php

/*
 * Class for displaying Gsheet Connector PRO adds
 * @since 2.8
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
   exit;
}

/**
 * GS_Connector_Adds Class
 * @since 2.8
 */
class gravityforms_gs_Connector_Adds
{
   public function __construct()
   {


      // notifiation when auth expired
      add_action('admin_init', array($this, 'gravityforms_gs_display_auth_expired_adds_block'));
      add_action('wp_ajax_gravityforms_gs_set_auth_expired_adds_interval', array($this, 'gravityforms_gs_set_auth_expired_adds_interval'));
      add_action('wp_ajax_gravityforms_gs_close_auth_expired_adds_interval', array($this, 'gravityforms_gs_close_auth_expired_adds_interval'));


   }

   
 /**
 * Display admin notice for expired or missing Google authentication.
 *
 * Checks whether the auth expired notice should be shown based on:
 * - Dismiss status
 * - Display interval timing
 * - Auth expiration flag
 *
 * Hooks the notice display into admin_notices if conditions are met.
 *
 * @return void
 */
 public function gravityforms_gs_display_auth_expired_adds_block()
 {
   $get_display_interval = get_option('gravityforms_gs_auth_expired_display_add_interval');
   $close_add_interval = get_option('gravityforms_gs_auth_expired_close_add_interval');

   if ($close_add_interval === "off") {
      return;
   }

   if (!empty($get_display_interval)) {
      $adds_interval_timestamp = (int) strtotime($get_display_interval);
   }


   $auth_expired = get_option("gravityforms_gs_auth_expired_free");

   if ($auth_expired == "true") {
      if (empty($get_display_interval) || current_time('timestamp') > $adds_interval_timestamp) {
         /*add_action('admin_notices', array($this, 'show_gravityforms_gs_auth_expired_adds'));*/
      }
   }

}

/**
 * Set "remind later" interval for auth expired notice via AJAX.
 *
 * Stores current timestamp so the notice can be shown again after a delay.
 * Uses nonce verification for security.
 *
 * @return void Sends JSON success response.
 */
public function gravityforms_gs_set_auth_expired_adds_interval()
{
      // check nonce
   check_ajax_referer('gravityforms_gs_auth_expired_adds_ajax_nonce', 'security');
   if (!gscgff_current_user_can_manage()) {
      wp_send_json_error(null, 403);
   }
   $time_interval = gmdate('Y-m-d H:i:s');
   update_option('gravityforms_gs_auth_expired_display_add_interval', $time_interval);
   wp_send_json_success();
}

/**
 * Permanently dismiss auth expired notice via AJAX.
 *
 * Updates option to prevent notice from showing again.
 * Uses nonce verification for security.
 *
 * @return void Sends JSON success response.
 */
public function gravityforms_gs_close_auth_expired_adds_interval()
{
      // check nonce
   check_ajax_referer('gravityforms_gs_auth_expired_adds_ajax_nonce', 'security');
   if (!gscgff_current_user_can_manage()) {
      wp_send_json_error(null, 403);
   }
   update_option('gravityforms_gs_auth_expired_close_add_interval', 'off');
   wp_send_json_success();
}

/**
 * Render admin notice for expired Google authentication.
 *
 * Displays a warning message with actions:
 * - Connect account
 * - Remind later
 * - Dismiss permanently
 *
 * Includes nonce field for AJAX actions.
 *
 * @return void
 */
/*
public function show_gravityforms_gs_auth_expired_adds()
{
      

   $ajax_nonce = wp_create_nonce('gravityforms_gs_auth_expired_adds_ajax');

   echo '<div class="notice notice-warning is-dismissible gravityforms-gs-auth-expired-adds-notice">';
   echo '<p>';
   echo esc_html__('Gravity Forms Google Sheet Connector FREE is installed but it is not connected to your Google account, so you are missing out the submission entries.', 'gsheetconnector-gravity-forms');
   echo ' <a href="' . esc_url(admin_url('admin.php?page=gf_googlesheet&tab=integration')) . '" target="_blank">';
   echo esc_html__('Connect now', 'gsheetconnector-gravity-forms') . '</a>. ';
   echo esc_html__('It only takes 30 seconds!', 'gsheetconnector-gravity-forms');
   echo '</p>';

   echo '<ul class="review-rating-list">';
   echo '<li><a href="javascript:void(0);" class="gravityforms-gs-set-auth-expired-adds-interval" title="Nope, maybe later">' . esc_html__('Nope, maybe later.', 'gsheetconnector-gravity-forms') . '</a></li>';
   echo '<li><a href="javascript:void(0);" class="gravityforms-gs-close-auth-expired-adds-interval" title="Dismiss">' . esc_html__('Dismiss', 'gsheetconnector-gravity-forms') . '</a></li>';
   echo '</ul>';

   echo '<input type="hidden" name="gravityforms_gs_auth_expired_adds_ajax_nonce" id="gravityforms_gs_auth_expired_adds_ajax_nonce" value="' . esc_attr($ajax_nonce) . '" />';
   echo '</div>';
}
*/



}
// construct an instance so that the actions get loaded
$gravityforms_gs_connector_adds = new gravityforms_gs_Connector_Adds();