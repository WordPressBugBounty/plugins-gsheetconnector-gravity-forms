<?php

/**
 * Entries analytics for the Gravity Forms GSheetConnector dashboard tab.
 * only the data source changes: Gravity Forms stores entries in its own
 * `{prefix}gf_entry` table (columns id, form_id, date_created (UTC), is_read,
 * status) instead of a serialized  table.
 *
 * @since 4.5.2
 */

/* Exit if accessed directly. */
if (!defined('ABSPATH')) {
   exit;
}

if (!class_exists('GFGS_Analytics')) :

   /**
    * GFGS_Analytics Class
    *
    * @since 4.5.2
    */
   class GFGS_Analytics
   {
      /**
       * Register the dashboard's AJAX endpoint. Called once from the main
       * plugin file so it is available on admin-ajax.php requests, where the
       * dashboard page template (which lazily includes this class) never runs.
       *
       * @return void
       */
      public static function gfgs_register_ajax()
      {
         add_action('wp_ajax_gfgs_dashboard_stats_query', array(new self(), 'gfgs_ajax_dashboard_stats_query'));
      }

      /**
       * AJAX: stat-card counts + "Entries Over Time" (last 30 days) and
       * "Entries by Status" data for the selected form. Called when the
       * dashboard's Form dropdown changes.
       *
       * @return void
       */
      public function gfgs_ajax_dashboard_stats_query()
      {
         check_ajax_referer('gscgff-dashboard-stats', 'security');

         if (!current_user_can('manage_options') && !current_user_can('gravityforms_view_entries')) {
            wp_send_json_error(array('message' => esc_html__('Permission denied.', 'gsheetconnector-gravity-forms')), 403);
         }

         $form_id = isset($_POST['form_id']) ? absint(wp_unslash($_POST['form_id'])) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified by check_ajax_referer() above.

         $status_counts = $this->gfgs_get_status_counts($form_id);
         $period_counts = $this->gfgs_get_period_submission_counts($form_id, 'last_30_days');

         wp_send_json_success(
            array(
               'total'     => $status_counts['all'],
               'unread'    => $status_counts['unread'],
               'read'      => $status_counts['read'],
               'new_today' => $this->gfgs_get_new_today_count($form_id),
               'labels'    => $period_counts['labels'],
               'values'    => $period_counts['values'],
            )
         );
      }

      /**
       * Fully-prefixed Gravity Forms entry table name, or '' when GF is not
       * loaded / the table does not exist.
       *
       * @return string
       */
      private function entry_table()
      {
         global $wpdb;

         if (class_exists('GFFormsModel') && method_exists('GFFormsModel', 'get_entry_table_name')) {
            return GFFormsModel::get_entry_table_name();
         }

         return $wpdb->prefix . 'gf_entry';
      }

      /**
       * Site timezone offset as an "+HH:MM" / "-HH:MM" string, for use as the
       * target zone in CONVERT_TZ(). Numeric offsets work without the MySQL
       * timezone tables being populated (named zones do not).
       *
       * @return string
       */
      private function tz_offset()
      {
         $seconds = wp_timezone()->getOffset(new DateTime('now'));
         $sign    = $seconds < 0 ? '-' : '+';
         $seconds = abs($seconds);

         return sprintf('%s%02d:%02d', $sign, intdiv($seconds, 3600), intdiv($seconds % 3600, 60));
      }

      /**
       * Whether there is at least one Gravity Forms entry to chart.
       *
       * @return bool
       */
      public function gfgs_has_any_entries()
      {
         global $wpdb;

         $table = $this->entry_table();

         // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- One-off existence check; $table is $wpdb->prefix + a Gravity Forms core literal, never user input.
         if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table)) !== $table) {
            return false;
         }

         // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Aggregate count gating the analytics section; table name only, no user input.
         return (int) $wpdb->get_var("SELECT COUNT(*) FROM `" . esc_sql($table) . "` WHERE status = 'active'") > 0;
      }

      /**
       * Count total / read / unread active entries.
       *
       * @param int $form_id Gravity Forms form id. 0 = every form.
       * @return array{all:int,unread:int,read:int}
       */
      public function gfgs_get_status_counts($form_id = 0)
      {
         global $wpdb;

         $table   = $this->entry_table();
         $form_id = (int) $form_id;

         if ($form_id > 0) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Aggregate dashboard counts; $table is a Gravity Forms core table name.
            $row = $wpdb->get_row(
               $wpdb->prepare(
                  "SELECT COUNT(*) AS total, SUM(CASE WHEN is_read = 1 THEN 1 ELSE 0 END) AS num_read
                   FROM `" . esc_sql($table) . "`
                   WHERE status = 'active' AND form_id = %d",
                  $form_id
               )
            );
         } else {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared -- Aggregate dashboard counts; table name only, no user input.
            $row = $wpdb->get_row(
               "SELECT COUNT(*) AS total, SUM(CASE WHEN is_read = 1 THEN 1 ELSE 0 END) AS num_read
                FROM `" . esc_sql($table) . "`
                WHERE status = 'active'"
            );
         }

         $total = $row ? (int) $row->total : 0;
         $read  = $row ? (int) $row->num_read : 0;
         $unread = max(0, $total - $read);

         return array(
            'all'    => $total,
            'unread' => $unread,
            'read'   => $read,
         );
      }

      /**
       * Count entries created today (site timezone).
       *
       * @param int $form_id Gravity Forms form id. 0 = every form.
       * @return int
       */
      public function gfgs_get_new_today_count($form_id = 0)
      {
         global $wpdb;

         $table   = $this->entry_table();
         $form_id = (int) $form_id;
         $today   = current_time('Y-m-d');
         $offset  = $this->tz_offset();

         if ($form_id > 0) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Aggregate dashboard count; $table is a Gravity Forms core table name.
            return (int) $wpdb->get_var(
               $wpdb->prepare(
                  "SELECT COUNT(*) FROM `" . esc_sql($table) . "`
                   WHERE status = 'active' AND form_id = %d
                   AND DATE(CONVERT_TZ(date_created, '+00:00', %s)) = %s",
                  $form_id,
                  $offset,
                  $today
               )
            );
         }

         // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Aggregate dashboard count; $table is a Gravity Forms core table name.
         return (int) $wpdb->get_var(
            $wpdb->prepare(
               "SELECT COUNT(*) FROM `" . esc_sql($table) . "`
                WHERE status = 'active'
                AND DATE(CONVERT_TZ(date_created, '+00:00', %s)) = %s",
               $offset,
               $today
            )
         );
      }

      /**
       * Build submission counts for the "Entries Over Time" chart
       * @param int    $form_id   Form id. 0 = every form.
       * @param string $period    daily | weekly | monthly | last_month | yearly | custom.
       * @param string $date_from Y-m-d, only for 'custom'.
       * @param string $date_to   Y-m-d, only for 'custom'.
       * @return array{labels:array,values:array,label:string}
       */
      public function gfgs_get_period_submission_counts($form_id = 0, $period = 'monthly', $date_from = '', $date_to = '')
      {
         global $wpdb;

         $table   = $this->entry_table();
         $form_id = (int) $form_id;
         $offset  = $this->tz_offset();

         if (!in_array($period, array('daily', 'weekly', 'monthly', 'last_month', 'yearly', 'custom', 'last_30_days'), true)) {
            $period = 'last_30_days';
         }

         if ('last_30_days' === $period) {
            // Rolling 30-day window ending today; reuse the day-by-day 'custom' query below.
            $period    = 'custom';
            $date_from = gmdate('Y-m-d', strtotime('-29 days', current_time('timestamp'))); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested
            $date_to   = current_time('Y-m-d');
         }

         if ('daily' === $period) {
            return $this->gfgs_get_daily_submission_counts($form_id);
         }

         if ('yearly' === $period) {
            return $this->gfgs_get_yearly_submission_counts($form_id);
         }

         if ('monthly' === $period) {
            return $this->gfgs_get_last_12_months_submission_counts($form_id);
         }

         if ('weekly' === $period) {
            return $this->gfgs_get_weekly_submission_counts($form_id);
         }

         if ('last_month' === $period) {
            $start = gmdate('Y-m-01', strtotime('first day of last month', current_time('timestamp'))); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested
            $end   = gmdate('Y-m-t', strtotime('last day of last month', current_time('timestamp'))); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested
         } elseif ('custom' === $period) {
            $start = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $date_from) ? $date_from : gmdate('Y-m-d', strtotime('-29 days', current_time('timestamp'))); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested
            $end   = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $date_to) ? $date_to : current_time('Y-m-d');

            if (strtotime($start) > strtotime($end)) {
               list($start, $end) = array($end, $start);
            }

            // Cap the range so an abusive custom range can't build thousands of buckets.
            if ((strtotime($end) - strtotime($start)) > (366 * DAY_IN_SECONDS)) {
               $start = gmdate('Y-m-d', strtotime('-366 days', strtotime($end)));
            }
         } else { // 'last_month' and 'custom' are the only periods reaching here; this is an unreachable safety net.
            $start = gmdate('Y-m-01', strtotime('first day of last month', current_time('timestamp'))); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested
            $end   = gmdate('Y-m-t', strtotime('last day of last month', current_time('timestamp'))); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested
         }

         if ($form_id > 0) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Aggregate dashboard chart data; $table is a Gravity Forms core table name.
            $rows = $wpdb->get_results(
               $wpdb->prepare(
                  "SELECT DATE(CONVERT_TZ(date_created, '+00:00', %s)) AS d, COUNT(*) AS c
                   FROM `" . esc_sql($table) . "`
                   WHERE status = 'active' AND form_id = %d
                   AND DATE(CONVERT_TZ(date_created, '+00:00', %s)) BETWEEN %s AND %s
                   GROUP BY d ORDER BY d ASC",
                  $offset,
                  $form_id,
                  $offset,
                  $start,
                  $end
               ),
               OBJECT
            );
         } else {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Aggregate dashboard chart data; $table is a Gravity Forms core table name.
            $rows = $wpdb->get_results(
               $wpdb->prepare(
                  "SELECT DATE(CONVERT_TZ(date_created, '+00:00', %s)) AS d, COUNT(*) AS c
                   FROM `" . esc_sql($table) . "`
                   WHERE status = 'active'
                   AND DATE(CONVERT_TZ(date_created, '+00:00', %s)) BETWEEN %s AND %s
                   GROUP BY d ORDER BY d ASC",
                  $offset,
                  $offset,
                  $start,
                  $end
               ),
               OBJECT
            );
         }

         $counts_by_date = array();

         foreach ((array) $rows as $row) {
            $counts_by_date[$row->d] = (int) $row->c;
         }

         $labels    = array();
         $values    = array();
         $day_count = (int) round((strtotime($end) - strtotime($start)) / DAY_IN_SECONDS) + 1;

         for ($i = 0; $i < $day_count; $i++) {
            $date = gmdate('Y-m-d', strtotime("+{$i} days", strtotime($start)));

            $labels[] = date_i18n('M j', strtotime($date));
            $values[] = isset($counts_by_date[$date]) ? $counts_by_date[$date] : 0;
         }

         return array(
            'labels' => $labels,
            'values' => $values,
            'label'  => esc_html__('Entries', 'gsheetconnector-gravity-forms'),
         );
      }

      /**
       * Submission counts grouped into 7-day buckets for the last 8 weeks,
       * labelled as a date range (e.g. "Sep 1–7").
       *
       * @param int $form_id Form id. 0 = every form.
       * @return array{labels:array,values:array,label:string}
       */
      private function gfgs_get_weekly_submission_counts($form_id = 0)
      {
         global $wpdb;

         $table       = $this->entry_table();
         $form_id     = (int) $form_id;
         $offset      = $this->tz_offset();
         $weeks_count = 8;
         $end         = current_time('Y-m-d');
         $start       = gmdate('Y-m-d', strtotime('-' . ($weeks_count * 7 - 1) . ' days', strtotime($end)));

         if ($form_id > 0) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Aggregate dashboard chart data; $table is a Gravity Forms core table name.
            $rows = $wpdb->get_results(
               $wpdb->prepare(
                  "SELECT DATE(CONVERT_TZ(date_created, '+00:00', %s)) AS d, COUNT(*) AS c
                   FROM `" . esc_sql($table) . "`
                   WHERE status = 'active' AND form_id = %d
                   AND DATE(CONVERT_TZ(date_created, '+00:00', %s)) BETWEEN %s AND %s
                   GROUP BY d ORDER BY d ASC",
                  $offset,
                  $form_id,
                  $offset,
                  $start,
                  $end
               ),
               OBJECT
            );
         } else {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Aggregate dashboard chart data; $table is a Gravity Forms core table name.
            $rows = $wpdb->get_results(
               $wpdb->prepare(
                  "SELECT DATE(CONVERT_TZ(date_created, '+00:00', %s)) AS d, COUNT(*) AS c
                   FROM `" . esc_sql($table) . "`
                   WHERE status = 'active'
                   AND DATE(CONVERT_TZ(date_created, '+00:00', %s)) BETWEEN %s AND %s
                   GROUP BY d ORDER BY d ASC",
                  $offset,
                  $offset,
                  $start,
                  $end
               ),
               OBJECT
            );
         }

         $counts_by_date = array();

         foreach ((array) $rows as $row) {
            $counts_by_date[$row->d] = (int) $row->c;
         }

         $labels = array();
         $values = array();

         for ($w = $weeks_count - 1; $w >= 0; $w--) {
            $week_end_date   = gmdate('Y-m-d', strtotime('-' . ($w * 7) . ' days', strtotime($end)));
            $week_start_date = gmdate('Y-m-d', strtotime('-6 days', strtotime($week_end_date)));

            $sum = 0;
            for ($d = 0; $d < 7; $d++) {
               $day = gmdate('Y-m-d', strtotime("+{$d} days", strtotime($week_start_date)));
               if (isset($counts_by_date[$day])) {
                  $sum += $counts_by_date[$day];
               }
            }

            if (date_i18n('M', strtotime($week_start_date)) === date_i18n('M', strtotime($week_end_date))) {
               $labels[] = date_i18n('M j', strtotime($week_start_date)) . '–' . date_i18n('j', strtotime($week_end_date));
            } else {
               $labels[] = date_i18n('M j', strtotime($week_start_date)) . ' – ' . date_i18n('M j', strtotime($week_end_date));
            }

            $values[] = $sum;
         }

         return array(
            'labels' => $labels,
            'values' => $values,
            'label'  => esc_html__('Entries', 'gsheetconnector-gravity-forms'),
         );
      }

      /**
       * Total submission count for today (site timezone), as a single
       * one-point series.
       *
       * @param int $form_id Form id. 0 = every form.
       * @return array{labels:array,values:array,label:string}
       */
      private function gfgs_get_daily_submission_counts($form_id = 0)
      {
         global $wpdb;

         $table   = $this->entry_table();
         $form_id = (int) $form_id;
         $offset  = $this->tz_offset();
         $today   = current_time('Y-m-d');

         if ($form_id > 0) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Aggregate dashboard chart data; $table is a Gravity Forms core table name.
            $count = (int) $wpdb->get_var(
               $wpdb->prepare(
                  "SELECT COUNT(*) FROM `" . esc_sql($table) . "`
                   WHERE status = 'active' AND form_id = %d
                   AND DATE(CONVERT_TZ(date_created, '+00:00', %s)) = %s",
                  $form_id,
                  $offset,
                  $today
               )
            );
         } else {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Aggregate dashboard chart data; $table is a Gravity Forms core table name.
            $count = (int) $wpdb->get_var(
               $wpdb->prepare(
                  "SELECT COUNT(*) FROM `" . esc_sql($table) . "`
                   WHERE status = 'active'
                   AND DATE(CONVERT_TZ(date_created, '+00:00', %s)) = %s",
                  $offset,
                  $today
               )
            );
         }

         $labels = array( $today );
         $values = array( $count );

         return array(
            'labels' => $labels,
            'values' => $values,
            'label'  => esc_html__('Entries', 'gsheetconnector-gravity-forms'),
         );
      }

      /**
       * Submission counts per calendar year for the last 10 years.
       *
       * @param int $form_id Form id. 0 = every form.
       * @return array{labels:array,values:array,label:string}
       */
      private function gfgs_get_yearly_submission_counts($form_id = 0)
      {
         global $wpdb;

         $table   = $this->entry_table();
         $form_id = (int) $form_id;
         $offset  = $this->tz_offset();

         if ($form_id > 0) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Aggregate dashboard chart data; $table is a Gravity Forms core table name.
            $rows = $wpdb->get_results(
               $wpdb->prepare(
                  "SELECT YEAR(CONVERT_TZ(date_created, '+00:00', %s)) AS y, COUNT(*) AS c
                   FROM `" . esc_sql($table) . "`
                   WHERE status = 'active' AND form_id = %d
                   AND date_created >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 10 YEAR)
                   GROUP BY y ORDER BY y ASC",
                  $offset,
                  $form_id
               ),
               OBJECT
            );
         } else {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Aggregate dashboard chart data; $table is a Gravity Forms core table name.
            $rows = $wpdb->get_results(
               $wpdb->prepare(
                  "SELECT YEAR(CONVERT_TZ(date_created, '+00:00', %s)) AS y, COUNT(*) AS c
                   FROM `" . esc_sql($table) . "`
                   WHERE status = 'active'
                   AND date_created >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 10 YEAR)
                   GROUP BY y ORDER BY y ASC",
                  $offset
               ),
               OBJECT
            );
         }

         $counts_by_year = array();

         foreach ((array) $rows as $row) {
            $counts_by_year[(int) $row->y] = (int) $row->c;
         }

         $labels = array();
         $values = array();
         $current_year = (int) current_time('Y'); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested

         for ($i = 9; $i >= 0; $i--) {
            $year = $current_year - $i;

            $labels[] = (string) $year;
            $values[] = isset($counts_by_year[$year]) ? $counts_by_year[$year] : 0;
         }

         return array(
            'labels' => $labels,
            'values' => $values,
            'label'  => esc_html__('Entries', 'gsheetconnector-gravity-forms'),
         );
      }

      /**
       * Submission counts per calendar month for the last 12 months.
       *
       * @param int $form_id Form id. 0 = every form.
       * @return array{labels:array,values:array,label:string}
       */
      private function gfgs_get_last_12_months_submission_counts($form_id = 0)
      {
         global $wpdb;

         $table   = $this->entry_table();
         $form_id = (int) $form_id;
         $offset  = $this->tz_offset();

         if ($form_id > 0) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Aggregate dashboard chart data; $table is a Gravity Forms core table name.
            $rows = $wpdb->get_results(
               $wpdb->prepare(
                  "SELECT DATE_FORMAT(CONVERT_TZ(date_created, '+00:00', %s), '%%Y-%%m') AS d, COUNT(*) AS c
                   FROM `" . esc_sql($table) . "`
                   WHERE status = 'active' AND form_id = %d
                   AND date_created >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 13 MONTH)
                   GROUP BY d ORDER BY d ASC",
                  $offset,
                  $form_id
               ),
               OBJECT
            );
         } else {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Aggregate dashboard chart data; $table is a Gravity Forms core table name.
            $rows = $wpdb->get_results(
               $wpdb->prepare(
                  "SELECT DATE_FORMAT(CONVERT_TZ(date_created, '+00:00', %s), '%%Y-%%m') AS d, COUNT(*) AS c
                   FROM `" . esc_sql($table) . "`
                   WHERE status = 'active'
                   AND date_created >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 13 MONTH)
                   GROUP BY d ORDER BY d ASC",
                  $offset
               ),
               OBJECT
            );
         }

         $counts_by_month = array();

         foreach ((array) $rows as $row) {
            $counts_by_month[$row->d] = (int) $row->c;
         }

         $labels = array();
         $values = array();

         for ($i = 11; $i >= 0; $i--) {
            $month = gmdate('Y-m', strtotime("-{$i} months", current_time('timestamp'))); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested

            $labels[] = date_i18n('M Y', strtotime($month . '-01'));
            $values[] = isset($counts_by_month[$month]) ? $counts_by_month[$month] : 0;
         }

         return array(
            'labels' => $labels,
            'values' => $values,
            'label'  => esc_html__('Entries', 'gsheetconnector-gravity-forms'),
         );
      }

      /**
       * Active (non-trashed) Gravity Forms forms, with each form's active
       * entry count, for the "Form" filter dropdown (rendered as
       * "Title (count)").
       *
       * @return array<int, array{id:int,title:string,count:int}>
       */
      public function gfgs_get_forms_for_filter()
      {
         if (!class_exists('GFAPI')) {
            return array();
         }

         global $wpdb;

         $table = $this->entry_table();

         // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared -- Aggregate dashboard counts; $table is a Gravity Forms core table name, no user input.
         $rows = $wpdb->get_results(
            "SELECT form_id, COUNT(*) AS total FROM `" . esc_sql($table) . "` WHERE status = 'active' GROUP BY form_id",
            OBJECT
         );

         $entry_counts = array();
         foreach ((array) $rows as $row) {
            $entry_counts[(int) $row->form_id] = (int) $row->total;
         }

         $forms  = GFAPI::get_forms(true, false);
         $result = array();

         foreach ((array) $forms as $form) {
            $form_id = (int) $form['id'];

            $result[] = array(
               'id'    => $form_id,
               'title' => isset($form['title']) ? (string) $form['title'] : '',
               'count' => isset($entry_counts[$form_id]) ? $entry_counts[$form_id] : 0,
            );
         }

         usort($result, function ($a, $b) {
            return strcasecmp($a['title'], $b['title']);
         });

         return $result;
      }

      /**
       * Render the analytics section (line + doughnut chart) and the JSON
       * payload the shared gfgs-analytics-charts.js reads.
       *
       * @param int $form_id Form id. 0 = every form.
       * @return void
       */
      public function gfgs_render_entries_analytics($form_id = 0)
      {
         $status_counts = $this->gfgs_get_status_counts($form_id);
         $period_counts = $this->gfgs_get_period_submission_counts($form_id, 'last_30_days');
?>
         <div class="gfgs-chart-grid mb-30">
            <div class="gfgs-chart-card inner-wrap gfgs-chart-card-line p-20">
               <div class="gfgs-chart-card-head d-flex justify-between align-center flex-wrap gap-10 mb-20">
                  <div class="para-heading fw-600" id="gfgs-chart-line-title"><?php echo esc_html__('Entries Over Time (Last 30 Days)', 'gsheetconnector-gravity-forms'); ?></div>
               </div>
               <div class="gfgs-chart-canvas-wrap">
                  <canvas id="gfgs-entries-line-chart" height="110"></canvas>
                  <div class="gfgs-chart-loading" id="gfgs-line-chart-loading" aria-hidden="true"><span class="gfgs-chart-spinner"></span></div>
               </div>
            </div>

            <div class="gfgs-chart-card inner-wrap gfgs-chart-card-pie p-20">
               <div class="d-flex justify-between align-center flex-wrap gap-10 mb-20">
                  <div class="para-heading fw-600"><?php echo esc_html__('Entries by Status', 'gsheetconnector-gravity-forms'); ?></div>
               </div>
               <div class="gfgs-chart-canvas-wrap">
                  <canvas id="gfgs-entries-pie-chart" height="180"></canvas>
                  <div class="gfgs-chart-loading" id="gfgs-pie-chart-loading" aria-hidden="true"><span class="gfgs-chart-spinner"></span></div>
               </div>
            </div>
         </div>

         <script type="application/json" id="gfgs-dashboard-chart-data">
            <?php
            echo wp_json_encode(
               array(
                  'labels' => $period_counts['labels'],
                  'values' => $period_counts['values'],
                  'read'   => $status_counts['read'],
                  'unread' => $status_counts['unread'],
                  'i18n'   => array(
                     'entries' => esc_html__('Entries', 'gsheetconnector-gravity-forms'),
                     'read'    => esc_html__('Read', 'gsheetconnector-gravity-forms'),
                     'unread'  => esc_html__('Unread', 'gsheetconnector-gravity-forms'),
                     'total'   => esc_html__('Total', 'gsheetconnector-gravity-forms'),
                  ),
               )
            );
            ?>
         </script>
    <?php
      }
   }
endif;
