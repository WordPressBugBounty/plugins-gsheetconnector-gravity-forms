<?php

/*
 * Utilities class for gravityforms google sheet connector
 * @since       1.0
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
   exit;
}

/**
 * Utilities class - singleton class
 * @since 1.0
 */
class GravityForms_GsFree_Connector_Utility
{

   private function __construct()
   {
      // Do Nothing
   }

   /**
    * Get the singleton instance of the GravityForms_GsFree_Connector_Utility class
    *
    * @return singleton instance of GravityForms_GsFree_Connector_Utility
    */
   public static function instance()
   {

      static $instance = NULL;
      if (is_null($instance)) {
         $instance = new GravityForms_GsFree_Connector_Utility();
      }
      return $instance;
   }

   /**
    * Prints message (string or array) in the debug.log file
    *
    * @param mixed $message
    */
   public function logger($message)
   {
      if (WP_DEBUG === true) {
         if (is_array($message) || is_object($message)) {
            $message = wp_json_encode($message);
         }
         /*  Use your custom logger instead of error_log */
         if (class_exists('GravityForms_GsFree_Connector_Utility')) {
            GravityForms_GsFree_Connector_Utility::gfgs_debug_log($message);
         }
      }
   }




   /**
    * Display error or success message in the admin section
    *
    * @param array $data containing type and message
    * @return string with html containing the error message
    * 
    * @since 1.0 initial version
    */
   public function admin_notice($data = array())
   {
      // extract message and type from the $data array
      $message = isset($data['message']) ? $data['message'] : '';
      $message_type = isset($data['type']) ? $data['type'] : '';
      switch ($message_type) {
         case 'error':
            $admin_notice = '<div id="message" class="error notice is-dismissible">';
            break;
         case 'update':
            $admin_notice = '<div id="message" class="updated notice is-dismissible">';
            break;
         case 'update-nag':
            $admin_notice = '<div id="message" class="update-nag">';
            break;
         case 'auth-expired-notice':
            $admin_notice = '<div id="message" class="error notice gravityform-auth-expired-adds is-dismissible">';
            break;
         case 'upgrade':
            $admin_notice = '<div id="message" class="error notice gs-upgrade is-dismissible">';
            break;
         default:
            $message = __('There\'s something wrong with your code...', 'gsheetconnector-gravity-forms');
            $admin_notice = "<div id=\"message\" class=\"error\">\n";
            break;
      }
      $admin_notice .= "    <p>" . esc_html($message, 'gsheetconnector-gravity-forms') . "</p>\n";
      $admin_notice .= "</div>\n";
      return $admin_notice;
   }

   /**
    * Utility function to get the current user's role
    *
    * @since 1.0
    */
   public function get_current_user_role()
   {
      global $wp_roles;
      foreach ($wp_roles->role_names as $role => $name):
         if (current_user_can($role)) {
            return $role;
         }
      endforeach;
   }
   /**
    * Fetch and save Auto Integration API credentials
    *
    * @since 4.3.19
    */
   public function save_api_credentials()
   {
      // Create a nonce
      $nonce = wp_create_nonce('Gfgsc_api_creds');
      // Prepare parameters for the API call
      $params = array(
         'action' => 'get_data',
         'nonce' => $nonce,
         'plugin' => 'GRAVITYFORMSGSC',
         'method' => 'get',
      );

      // Add nonce and any other security parameters to the API request
      $api_url = add_query_arg($params, GRAVITY_GOOGLESHEET_API_URL);

      // Make the API call using wp_remote_get
      $response = wp_remote_get($api_url);

      // Check for errors
      if (is_wp_error($response)) {
         // Handle error
         self::gfgs_debug_log(__METHOD__ . ' Error: ' . $response->get_error_message());
      } else {
         // API call was successful, process the data
         $response = wp_remote_retrieve_body($response);

         $decoded_response = json_decode($response);

         if (isset($decoded_response->api_creds) && (!empty($decoded_response->api_creds))) {
            $api_creds = wp_parse_args($decoded_response->api_creds);
            if (is_multisite()) {
               // If it's a multisite, update the site option (network-wide)
               update_site_option('Gfgsc_api_creds', $api_creds);
            } else {
               // If it's not a multisite, update the regular option
               update_option('Gfgsc_api_creds', $api_creds);
            }
         }
      }
   }
   /**
    * Get all editable system roles.
    *
    * @return array Associative array of role slugs and names.
    */
   public function get_system_roles()
   {
      $participating_roles = array();
      $editable_roles = get_editable_roles();
      foreach ($editable_roles as $role => $details) {
         $participating_roles[$role] = $details['name'];
      }
      return $participating_roles;
   }

   /**
    * Write debug log entries to a file in the uploads directory.
    *
    * @param mixed $error Error message, object, or array to log.
    * @return void
    */
   public static function gfgs_debug_log($error)
   {
      /** Insert error login in table */
      if (class_exists('gscgf_error_logs')) {
         gscgf_error_logs::log_from_debug($error);
      }
   }

   /**
    * Resolve the PHP/WordPress debug log file path (single site and multisite).
    *
    * Honours a custom WP_DEBUG_LOG path and the PHP error_log ini setting,
    * falling back to WP_CONTENT_DIR/debug.log.
    *
    * @return string Absolute path to the debug log file.
    */
   public static function get_debug_log_file()
   {
      $candidates = array();

      if (defined('WP_DEBUG_LOG') && is_string(WP_DEBUG_LOG) && '' !== WP_DEBUG_LOG) {
         $candidates[] = WP_DEBUG_LOG;
      }

      $candidates[] = WP_CONTENT_DIR . '/debug.log';

      $ini_log = ini_get('error_log');
      if (!empty($ini_log) && 'syslog' !== $ini_log) {
         $candidates[] = $ini_log;
      }

      foreach ($candidates as $candidate) {
         if (is_file($candidate) && is_readable($candidate)) {
            return $candidate;
         }
      }

      return WP_CONTENT_DIR . '/debug.log';
   }

   /**
    * Read the most recent lines of the debug log, newest first.
    *
    * Only the tail of the file is read so large logs do not exhaust memory.
    *
    * @param int $limit Maximum number of lines to return.
    * @return array
    */
   public static function get_debug_log_lines($limit = 100)
   {
      $file = self::get_debug_log_file();

      if (!is_file($file) || !is_readable($file)) {
         return array();
      }

      // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
      $handle = fopen($file, 'rb');
      if (!$handle) {
         return array();
      }

      $size = filesize($file);
      if (!$size) {
         // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
         fclose($handle);
         return array();
      }

      $max_bytes = 512 * 1024;
      if ($size > $max_bytes) {
         fseek($handle, -$max_bytes, SEEK_END);
      }
      // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fread
      $contents = fread($handle, $max_bytes);
      // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
      fclose($handle);

      if (!is_string($contents) || '' === $contents) {
         return array();
      }

      $lines = preg_split('/\r\n|\r|\n/', $contents, -1, PREG_SPLIT_NO_EMPTY);

      return array_slice(array_reverse($lines), 0, $limit);
   }

   /**
    * Get the current date and time formatted according to site settings.
    *
    * @return string|null Formatted date/time string or null on failure.
    */
   public static function getDefaultDate()
   {
      try {
         $timeZone = get_option('timezone_string');
         $dateFormat = get_option('date_format');
         $timeFormat = get_option('time_format');

         $date = new DateTime("now", new DateTimeZone($timeZone));
         $formattedDate = $date->format($dateFormat . ' ' . $timeFormat);

         return $formattedDate;
      } catch (Exception $e) {
         GravityForms_GsFree_Connector_Utility::gfgs_debug_log('Error in getDefaultDate: ' . $e->getMessage());
      }
   }
   /**
    * Live email option => option keeping the last connected email, which
    * survives disconnects so the user knows which account to sign in with.
    *
    * @since 1.1.3
    */
   const LAST_EMAIL_OPTIONS = array(
      'gfgs_email_account' => 'gscgf_last_connected_email',
   );

   /**
    * Hooks the live email option so its value is kept before it is cleared.
    *
    * @since 1.1.3
    * @return void
    */
   public static function register_last_email_hooks()
   {
      foreach (array_keys(self::LAST_EMAIL_OPTIONS) as $option_name) {
         add_filter('pre_update_option_' . $option_name, array(__CLASS__, 'keep_email_on_update'), 10, 3);
      }

      add_action('delete_option', array(__CLASS__, 'keep_email_on_delete'));
   }


   /**
    * @since 1.1.3
    * @param mixed  $value       New value.
    * @param mixed  $old_value   Current value.
    * @param string $option_name Option name.
    * @return mixed Unchanged new value.
    */
   public static function keep_email_on_update($value, $old_value, $option_name)
   {
      self::remember_connected_email($option_name, is_string($value) && '' !== trim($value) ? $value : $old_value);

      return $value;
   }

   /**
    * @since 1.1.3
    * @param string $option_name Option about to be deleted.
    * @return void
    */
   public static function keep_email_on_delete($option_name)
   {
      if (isset(self::LAST_EMAIL_OPTIONS[$option_name])) {
         self::remember_connected_email($option_name, get_option($option_name));
      }
   }

   /**
    * @since 1.1.3
    * @param string $option_name Live email option name.
    * @param mixed  $email       Email address.
    * @return void
    */
   private static function remember_connected_email($option_name, $email)
   {
      $email = is_string($email) ? sanitize_email($email) : '';

      if ('' === $email || !isset(self::LAST_EMAIL_OPTIONS[$option_name])) {
         return;
      }

      $last_option = self::LAST_EMAIL_OPTIONS[$option_name];

      if (get_option($last_option) !== $email) {
         update_option($last_option, $email, false);
      }
   }

   /**
    * Email of the Google account connected (or last connected).
    *
    * @since 1.1.3
    * @return string Email, or an empty string when none is known.
    */
   public static function gscgff_get_connected_email()
   {
      $email = trim((string) get_option('gfgs_email_account', ''));

      // Fall back to the account last connected, which survives disconnects.
      if ('' === $email) {
         $email = trim((string) get_option(self::LAST_EMAIL_OPTIONS['gfgs_email_account'], ''));
      }

      return $email;
   }

   /**
    * Prints a line naming the connected Google account, if one is known.
    *
    * @since 1.1.3
    *
    * @param string $message Translated message with one %s for the email.
    * @param string $class   Extra CSS classes.
    * @return void
    */
   public static function gscgff_render_connected_email($message, $class = '')
   {
      $email = self::gscgff_get_connected_email();

      if ('' === $email) {
         return;
      }

      printf(
         '<p class="gscfff-connected-email %1$s">%2$s</p>',
         esc_attr($class),
         wp_kses(sprintf($message, '<strong>' . esc_html($email) . '</strong>'), array('strong' => array()))
      );
   }

   /**
    * Decrypts a credential encrypted by the Pro plugin (shared gfgs_token),
    * so Free keeps working after Pro is deactivated. Plaintext is returned unchanged.
    *
    * @since 1.7.0
    * @param mixed $value Stored option value.
    * @return mixed Plain value; '' when it cannot be decrypted.
    */
   public static function decrypt_pro_credential($value)
   {
      $prefix = 'gscgfenc:v1:';

      if (!is_string($value) || 0 !== strpos($value, $prefix)) {
         return $value;
      }

      if (!function_exists('openssl_decrypt')) {
         return '';
      }

      $decoded = base64_decode(substr($value, strlen($prefix)), true); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- Decodes the Pro plugin's encrypted credential.

      if (false === $decoded || strlen($decoded) < 28) {
         return '';
      }

      $key   = hash('sha256', wp_salt('auth'), true);
      $plain = openssl_decrypt(substr($decoded, 28), 'aes-256-gcm', $key, OPENSSL_RAW_DATA, substr($decoded, 0, 12), substr($decoded, 12, 16));

      return false === $plain ? '' : $plain;
   }
}

