<?php
/**
 * AJAX handlers of the Webhooks tab: create, edit, test, enable / disable and delete.
 *
 * Webhooks are stored as Gravity Forms feeds of the "gsc-gf-webhook" add-on.
 *
 * @since 1.7.1
 */

defined('ABSPATH') || exit;

// phpcs:disable WordPress.Security.NonceVerification.Missing -- Nonces are verified in the request guard methods below.

class GSCGFF_Webhook_Ajax
{
   /* The free version allows this many webhook feeds; more need the Pro version. */
   const FREE_FEED_LIMIT = 1;

   public function __construct()
   {
      /* Create new webhook */
      add_action('wp_ajax_gscgff_save_webhook', array($this, 'gscgff_save_webhook_callback'));

      /* Update webhook details */
      add_action('wp_ajax_gscgff_update_webhook', array($this, 'gscgff_update_webhook_callback'));

      /* Send test data to the webhook URL */
      add_action('wp_ajax_gscgff_test_webhook', array($this, 'gscgff_test_webhook_callback'));

      /* Enable or disable a webhook from the list */
      add_action('wp_ajax_gscgff_toggle_webhook', array($this, 'gscgff_toggle_webhook_callback'));

      /* Delete a webhook */
      add_action('wp_ajax_gscgff_delete_webhook', array($this, 'gscgff_delete_webhook_callback'));
   }

   public function gscgff_save_webhook_callback()
   {
      check_ajax_referer('gscgff_webhook_create', 'security');

      if (!class_exists('GFAPI') || !GFCommon::current_user_can_any('gravityforms_edit_forms')) {
         wp_send_json_error(__('You do not have permission to manage webhooks.', 'gsheetconnector-gravity-forms'));
      }

      $webhook_name = isset($_POST['webhook_name'])
         ? sanitize_text_field(wp_unslash($_POST['webhook_name']))
         : '';

      $gravityformsid = isset($_POST['gravityformsid'])
         ? absint(wp_unslash($_POST['gravityformsid']))
         : 0;



      if (empty($webhook_name) || empty($gravityformsid)) {
         wp_send_json_error(__('Please enter a Webhook name and select a gravity form.', 'gsheetconnector-gravity-forms'));
      }

      if (! GFAPI::get_form($gravityformsid)) {
         wp_send_json_error(__('The selected form does not exist.', 'gsheetconnector-gravity-forms'));
      }

      /* Enforced here too, so the limit cannot be bypassed by calling the AJAX action directly. */
      $existing_feeds = GFAPI::get_feeds(null, null, 'gsc-gf-webhook', null);
      if (!is_wp_error($existing_feeds) && count($existing_feeds) >= self::FREE_FEED_LIMIT) {
         wp_send_json_error(__('The free version supports only one webhook feed. Upgrade to the Pro version to create multiple webhook feeds.', 'gsheetconnector-gravity-forms'));
      }

      // Saved in the `meta` column as JSON.
      $feed_meta = array(
         'feedName'       => $webhook_name,
         'gravityformsid' => $gravityformsid,
      );

      // $gravityformsid is saved in the `form_id` column.
      $webhook_id = GFAPI::add_feed($gravityformsid, $feed_meta, 'gsc-gf-webhook');

      if (is_wp_error($webhook_id)) {
         wp_send_json_error($webhook_id->get_error_message());
      }

      wp_send_json_success(array(
         'webhook_id' => $webhook_id,
         'message' => __('Webhook feed saved successfully.', 'gsheetconnector-gravity-forms'),
      ));
   }

   /**
    * Verify a webhook editor request and validate the submitted settings.
    * Sends a JSON error and stops if anything is not allowed or invalid.
    * @since 1.7.1
    */
   private function gscgff_get_webhook_editor_data()
   {
      $webhook_id = isset($_POST['webhook_id']) && is_scalar($_POST['webhook_id'])
         ? absint(wp_unslash($_POST['webhook_id']))
         : 0;

      if (!$webhook_id) {
         wp_send_json_error(array('message' => __('Invalid webhook ID.', 'gsheetconnector-gravity-forms')));
      }

      check_ajax_referer('gscgff_edit_webhook_' . $webhook_id, 'security');

      if (!class_exists('GFAPI')) {
         wp_send_json_error(array('message' => __('Gravity Forms is not available.', 'gsheetconnector-gravity-forms')));
      }

      if (!GFCommon::current_user_can_any('gravityforms_edit_forms')) {
         wp_send_json_error(array('message' => __('You do not have permission to manage webhooks.', 'gsheetconnector-gravity-forms')));
      }

      $feed = GFAPI::get_feed($webhook_id);

      if (is_wp_error($feed) || 'gsc-gf-webhook' !== $feed['addon_slug']) {
         wp_send_json_error(array('message' => __('Webhook feed not found.', 'gsheetconnector-gravity-forms')));
      }

      $saved_form_id = absint($feed['form_id']);
      $form_id = isset($_POST['form_id']) && is_scalar($_POST['form_id'])
         ? absint(wp_unslash($_POST['form_id']))
         : $saved_form_id;
      $form = $form_id ? GFAPI::get_form($form_id) : false;

      if (is_wp_error($form) || empty($form) || empty($form['fields']) || !empty($form['is_trash'])) {
         wp_send_json_error(array('message' => __('The selected form could not be loaded.', 'gsheetconnector-gravity-forms')));
      }

      if (!class_exists('GSCGFF_Webhook_AddOn')) {
         wp_send_json_error(array('message' => __('Gravity Forms is not available.', 'gsheetconnector-gravity-forms')));
      }

      /* Mappable ids => labels: the Entry ID, then every form field input ("Name (First)"...). */
      $available_fields = array('entry_id' => __('Entry ID', 'gsheetconnector-gravity-forms'));
      foreach (GSCGFF_Webhook_AddOn::get_form_field_choices($form) as $choice) {
         $available_fields[(string) $choice['id']] = $choice['label'];
      }

      $feed_name = isset($_POST['feed_name']) && is_scalar($_POST['feed_name'])
         ? sanitize_text_field(wp_unslash($_POST['feed_name']))
         : '';
      $webhook_url = isset($_POST['webhook_url']) && is_scalar($_POST['webhook_url'])
         ? esc_url_raw(wp_unslash($_POST['webhook_url']))
         : '';
      $format = isset($_POST['format']) && is_scalar($_POST['format'])
         ? sanitize_key(wp_unslash($_POST['format']))
         : '';
      $enabled = isset($_POST['enabled']) && is_scalar($_POST['enabled']) && '1' === wp_unslash($_POST['enabled']);// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
      $raw_mapping = isset($_POST['field_mapping']) && is_array($_POST['field_mapping'])
         ? wp_unslash($_POST['field_mapping'])// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
         : array();

      if ('' === $feed_name || '' === $webhook_url) {
         wp_send_json_error(array('message' => __('Webhook Feed name and URL are required.', 'gsheetconnector-gravity-forms')));
      }

      if ('https' !== wp_parse_url($webhook_url, PHP_URL_SCHEME) || !wp_http_validate_url($webhook_url)) {
         wp_send_json_error(array('message' => __('Enter a valid public HTTPS URL.', 'gsheetconnector-gravity-forms')));
      }

      if (!in_array($format, array('json', 'wordwrap'), true)) {
         wp_send_json_error(array('message' => __('Choose a supported webhook format.', 'gsheetconnector-gravity-forms')));
      }

      $mapping = array();
      $mapped_keys = array();
      $mapped_fields = array();

      foreach ($raw_mapping as $row) {
         if (!is_array($row)) {
            wp_send_json_error(array('message' => __('Invalid field mapping data.', 'gsheetconnector-gravity-forms')));
         }

         $field_id = isset($row['field_id']) && is_scalar($row['field_id'])
            ? sanitize_text_field((string) $row['field_id'])
            : '';
         $key = isset($row['key']) && is_scalar($row['key'])
            ? sanitize_text_field((string) $row['key'])
            : '';

         if ('' === $field_id && '' === $key) {
            continue;
         }

         if (!isset($available_fields[$field_id]) || '' === $key) {
            wp_send_json_error(array('message' => __('Choose a form field and enter a webhook key for each mapping.', 'gsheetconnector-gravity-forms')));
         }

         $normalized_key = strtolower($key);
         if (isset($mapped_keys[$normalized_key])) {
            wp_send_json_error(array('message' => __('Each webhook key must be unique.', 'gsheetconnector-gravity-forms')));
         }

         if (isset($mapped_fields[$field_id])) {
            wp_send_json_error(array('message' => __('Each form field can only be mapped once.', 'gsheetconnector-gravity-forms')));
         }

         $mapped_keys[$normalized_key] = true;
         $mapped_fields[$field_id] = true;
         $mapping[] = array(
            'field_id' => $field_id,
            'key'      => $key,
         );
      }

      if (empty($mapping)) {
         wp_send_json_error(array('message' => __('Add at least one form field mapping.', 'gsheetconnector-gravity-forms')));
      }

      $meta = isset($feed['meta']) && is_array($feed['meta']) ? $feed['meta'] : array();
      $meta['feedName'] = $feed_name;
      $meta['webhookURL'] = $webhook_url;
      $meta['format'] = $format;
      $meta['enabled'] = $enabled ? 1 : 0;
      $meta['field_mapping'] = $mapping;

      if ($form_id !== $saved_form_id) {
         /* Conditional logic refers to the old form's fields. */
         unset($meta['feed_condition_conditional_logic'], $meta['feed_condition_conditional_logic_object']);

         if (isset($meta['gravityformsid'])) {
            $meta['gravityformsid'] = $form_id;
         }
      }

      return array(
         'webhook_id' => $webhook_id,
         'form_id'    => $form_id,
         'fields'     => $available_fields,
         'meta'       => $meta,
      );
   }

   /**
    * Save the webhook from the editor.
    * @since 1.7.1
    */
   public function gscgff_update_webhook_callback()
   {
      $data = $this->gscgff_get_webhook_editor_data();
      $webhook_id = $data['webhook_id'];
      $meta = $data['meta'];

      /* GFAPI::update_feed() only finds active feeds; meta "enabled" controls sending. */
      GFAPI::update_feed_property($webhook_id, 'is_active', 1);
      $result = GFAPI::update_feed($webhook_id, $meta);
      if (is_wp_error($result) || false === $result) {
         $message = is_wp_error($result)
            ? $result->get_error_message()
            : __('Could not save the webhook. Please try again.', 'gsheetconnector-gravity-forms');
         wp_send_json_error(array('message' => $message));
      }

      /* GFAPI::update_feed() cannot move a feed to another form. */
      $result = GFAPI::update_feed_property($webhook_id, 'form_id', $data['form_id']);
      if (is_wp_error($result)) {
         wp_send_json_error(array('message' => $result->get_error_message()));
      }

      wp_send_json_success(array('message' => __('Webhook Feed updated successfully.', 'gsheetconnector-gravity-forms')));
   }

   /**
    * Send sample values to the webhook URL using the unsaved editor settings.
    * @since 1.7.1
    */
   public function gscgff_test_webhook_callback()
   {
      $data = $this->gscgff_get_webhook_editor_data();
      $meta = $data['meta'];

      /* Test data is only sent while "Enable Webhook" is on. */
      if (empty($meta['enabled'])) {
         wp_send_json_error(array('message' => __('Turn on Enable Webhook Feed to send test data.', 'gsheetconnector-gravity-forms')));
      }

      if (!class_exists('GSCGFF_Webhook_AddOn')) {
         wp_send_json_error(array('message' => __('Gravity Forms is not available.', 'gsheetconnector-gravity-forms')));
      }

      $payload = array();
      $form    = GFAPI::get_form($data['form_id']);

      foreach ($meta['field_mapping'] as $row) {
         /* A key that is already used gets the field ID added, as in a real submission. */
         $key = array_key_exists($row['key'], $payload) ? $row['key'] . '_' . $row['field_id'] : $row['key'];

         /* translators: %s: form field label. */
         $payload[$key] = sprintf(__('Sample value for %s', 'gsheetconnector-gravity-forms'), $data['fields'][$row['field_id']]);
      }

      /* Same sending code as a real submission. */
      $result = GSCGFF_Webhook_AddOn::get_instance()->send_webhook(
         $meta['webhookURL'],
         $meta['format'],
         $payload,
         $form
      );

      if (is_wp_error($result)) {
         wp_send_json_error(array('message' => $result->get_error_message()));
      }

      wp_send_json_success(array('message' => __('Test data sent successfully.', 'gsheetconnector-gravity-forms')));
   }

   /**
    * Verify a webhook listing request and return the webhook feed it targets.
    * Sends a JSON error and stops if the request is not allowed or the feed is invalid.
    * @since 1.7.1
    */
   private function gscgff_get_listed_webhook()
   {
      check_ajax_referer('gscgff_webhook_list', 'security');

      if (!class_exists('GFAPI')) {
         wp_send_json_error(array('message' => __('Gravity Forms is not available.', 'gsheetconnector-gravity-forms')));
      }

      if (!GFCommon::current_user_can_any('gravityforms_edit_forms')) {
         wp_send_json_error(array('message' => __('You do not have permission to manage webhooks.', 'gsheetconnector-gravity-forms')));
      }

      $webhook_id = isset($_POST['webhook_id']) && is_scalar($_POST['webhook_id'])
         ? absint(wp_unslash($_POST['webhook_id']))
         : 0;
      $feed = $webhook_id ? GFAPI::get_feed($webhook_id) : false;

      if (!$feed || is_wp_error($feed) || 'gsc-gf-webhook' !== $feed['addon_slug']) {
         wp_send_json_error(array('message' => __('Webhook feed not found.', 'gsheetconnector-gravity-forms')));
      }

      return $feed;
   }

   /**
    * Enable or disable a webhook from the listing.
    * @since 1.7.1
    */
   public function gscgff_toggle_webhook_callback()
   {
      $feed = $this->gscgff_get_listed_webhook();

      $meta = isset($feed['meta']) && is_array($feed['meta']) ? $feed['meta'] : array();
      // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce is verified in gscgff_get_listed_webhook().
      $meta['enabled'] = isset($_POST['enabled']) && '1' === sanitize_text_field(wp_unslash($_POST['enabled'])) ? 1 : 0;

      if ($meta['enabled'] && (empty($meta['webhookURL']) || '' === trim($meta['webhookURL']))) {
         wp_send_json_error(array('message' => __('Set the webhook URL before enabling this webhook.', 'gsheetconnector-gravity-forms')));
      }

      /* GFAPI::update_feed() only finds active feeds; meta "enabled" controls sending. */
      GFAPI::update_feed_property($feed['id'], 'is_active', 1);
      $result = GFAPI::update_feed($feed['id'], $meta);

      if (is_wp_error($result) || false === $result) {
         wp_send_json_error(array('message' => __('Could not update the webhook status. Please try again.', 'gsheetconnector-gravity-forms')));
      }

      wp_send_json_success();
   }

   /**
    * Delete a webhook from the listing.
    * @since 1.7.1
    */
   public function gscgff_delete_webhook_callback()
   {
      $feed = $this->gscgff_get_listed_webhook();

      $result = GFAPI::delete_feed($feed['id']);

      if (is_wp_error($result)) {
         wp_send_json_error(array('message' => $result->get_error_message()));
      }

      wp_send_json_success();
   }
}
