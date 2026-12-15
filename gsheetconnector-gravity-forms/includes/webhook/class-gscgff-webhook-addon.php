<?php

defined( 'ABSPATH' ) || exit;

class GSCGFF_Webhook_AddOn extends GFFeedAddOn {

	protected $_version                  = GRAVITY_GOOGLESHEET_VERSION;
	// Same feed slug as the Pro plugin on purpose: webhook feeds created here keep working after an upgrade to Pro.
	protected $_slug                     = 'gsc-gf-webhook';
	protected $_path                     = GRAVITY_GOOGLESHEET_BASE_NAME;
	protected $_full_path                = __FILE__;
	protected $_title                    = 'GSheetConnector Webhook';
	protected $_short_title              = 'Webhook Feed';

	// Only users who can edit forms can manage webhook feeds.
	protected $_capabilities_form_settings = 'gravityforms_edit_forms';
	protected $_capabilities_uninstall     = 'gravityforms_uninstall';

	private static $_instance = null;

	public static function get_instance() {
		if ( null === self::$_instance ) {
			self::$_instance = new self();
		}

		return self::$_instance;
	}

	/**
	 * Keeps "Webhook Feed" out of the Form > Settings menu. Webhooks are managed
	 * from the plugin's own WebHook screen; the add-on stays registered so that
	 * saved feeds are still sent on form submission.
	 */
	public function add_form_settings_menu( $tabs, $form_id ) {
		return $tabs;
	}

	public function validate_webhook_url( $field, $value ) {
		$value = trim( (string) $value );

		if ( 'https' !== wp_parse_url( $value, PHP_URL_SCHEME ) || ! wp_http_validate_url( $value ) ) {
			$field->set_error( esc_html__( 'Enter a valid public https:// URL.', 'gsheetconnector-gravity-forms' ) );
		}
	}

	public function feed_list_columns() {
		return array(
			'feedName' => esc_html__( 'Name', 'gsheetconnector-gravity-forms' ),
			'format'   => esc_html__( 'Format', 'gsheetconnector-gravity-forms' ),
		);
	}

	/**
	 * Saving from Gravity Forms' own feed screen replaces the whole meta, so keep
	 * the settings that only exist in the plugin's Settings > WebHook screen.
	 */
	public function save_feed_settings( $feed_id, $form_id, $settings ) {
		$feed = $feed_id ? $this->get_feed( $feed_id ) : false;

		if ( $feed ) {
			foreach ( array( 'enabled', 'field_mapping', 'gravityformsid' ) as $key ) {
				if ( isset( $feed['meta'][ $key ] ) && ! isset( $settings[ $key ] ) ) {
					$settings[ $key ] = $feed['meta'][ $key ];
				}
			}
		}

		return parent::save_feed_settings( $feed_id, $form_id, $settings );
	}

	/** Keeps the "enabled" setting in step with the Active toggle on Gravity Forms' feed list. */
	public function update_feed_active( $id, $is_active ) {
		$result = parent::update_feed_active( $id, $is_active );
		$feed   = $this->get_feed( $id );

		if ( $feed ) {
			$meta            = is_array( $feed['meta'] ) ? $feed['meta'] : array();
			$meta['enabled'] = $is_active ? 1 : 0;
			$this->update_feed_meta( $id, $meta );
		}

		return $result;
	}

	/**
	 * Runs after a form is submitted, once for each active feed.
	 *
	 * @return array|WP_Error|null The entry when sent, an error when it failed, null when skipped.
	 */
	public function process_feed( $feed, $entry, $form ) {
		// The Pro plugin registers an add-on with the same feed slug. If it is loaded, it sends the
		// webhook, so this one stays idle and a submission is never sent twice.
		if ( class_exists( 'GSC_GF_Webhook_AddOn', false ) ) {
			return null;
		}

		$meta = isset( $feed['meta'] ) && is_array( $feed['meta'] ) ? $feed['meta'] : array();
		$url  = trim( (string) rgar( $meta, 'webhookURL' ) );

		// Disabled webhooks and webhooks without a URL send nothing.
		if ( '' === $url || ( isset( $meta['enabled'] ) && ! $meta['enabled'] ) ) {
			return null;
		}

		$body   = $this->build_json_body( $entry, $form, rgar( $meta, 'field_mapping' ) );
		$result = $this->send_webhook( $url, rgar( $meta, 'format' ), $body, $form );

		if ( is_wp_error( $result ) ) {
			$this->add_feed_error( 'Webhook failed: ' . $result->get_error_message(), $feed, $entry, $form );

			return $result;
		}

		$this->log_debug( __METHOD__ . '(): Webhook sent for entry ' . rgar( $entry, 'id' ) );

		return $entry;
	}

	/**
	 * Sends the data to a webhook. Used for submissions and for "Send Test Data".
	 *
	 * @return true|WP_Error
	 */
	public function send_webhook( $url, $format, $body, $form ) {
		// Slack incoming webhooks only accept a "text" message, whichever format is selected.
		if ( 0 === strpos( $url, 'https://hooks.slack.com/services/' ) ) {
			$body   = $this->build_slack_message( $body, $form );
			$format = 'json';
		} elseif ( 'wordwrap' !== $format && is_array( $body ) && self::sends_repeater_as_text( $url ) ) {
			// JSON to Zapier: repeater rows as readable text; every other value is sent unchanged.
			foreach ( $body as $key => $value ) {
				if ( self::is_repeater_rows( $value ) ) {
					$body[ $key ] = self::format_repeater_text( $value );
				}
			}
		}

		$is_wordwrap = 'wordwrap' === $format;

		$response = wp_safe_remote_post(
			$url,
			array(
				'headers' => array( 'Content-Type' => $is_wordwrap ? 'text/plain; charset=utf-8' : 'application/json; charset=utf-8' ),
				'body'    => $is_wordwrap ? $this->build_wordwrap_body( $body ) : wp_json_encode( $body ),
				'timeout' => 15,
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );

		if ( $code < 200 || $code >= 300 ) {
			/* translators: %d: HTTP status code. */
			return new WP_Error( 'webhook_http_error', sprintf( __( 'The webhook URL returned HTTP status %d.', 'gsheetconnector-gravity-forms' ), $code ) );
		}

		return true;
	}

	/** Turns the field data into a readable Slack message. */
	public function build_slack_message( $body, $form ) {
		$text = 'New submission: ' . rgar( $form, 'title' ) . "\n" . $this->build_wordwrap_body( $body );

		// Escape Slack control characters so visitors cannot inject mentions such as <!channel>.
		return array( 'text' => str_replace( array( '&', '<', '>' ), array( '&amp;', '&lt;', '&gt;' ), $text ) );
	}

	/**
	 * Entry data that can be mapped besides the form fields, grouped like Gravity Forms' own
	 * feed field map: Entry Properties, Entry Meta (incl. meta added by other add-ons) and
	 * Payment (no heading). Each item is id => label; entry meta ids are prefixed "meta:".
	 *
	 * @return array[] Each group has "label" (empty for no heading) and "fields".
	 */
	public static function get_entry_field_groups( $form_id ) {
		$groups = array(
			array(
				'label'  => __( 'Entry Properties', 'gsheetconnector-gravity-forms' ),
				'fields' => array(
					'form_id'      => __( 'Form ID', 'gsheetconnector-gravity-forms' ),
					'entry_id'     => __( 'Entry ID', 'gsheetconnector-gravity-forms' ),
					'date_created' => __( 'Entry Date', 'gsheetconnector-gravity-forms' ),
					'ip'           => __( 'User IP', 'gsheetconnector-gravity-forms' ),
					'source_url'   => __( 'Source Url', 'gsheetconnector-gravity-forms' ),
					'form_title'   => __( 'Form Title', 'gsheetconnector-gravity-forms' ),
				),
			),
		);

		$meta_fields = array();
		if ( class_exists( 'GFFormsModel' ) ) {
			foreach ( (array) GFFormsModel::get_entry_meta( $form_id ) as $meta_key => $meta ) {
				$meta_fields[ 'meta:' . $meta_key ] = isset( $meta['label'] ) ? $meta['label'] : $meta_key;
			}
		}
		if ( $meta_fields ) {
			$groups[] = array(
				'label'  => __( 'Entry Meta', 'gsheetconnector-gravity-forms' ),
				'fields' => $meta_fields,
			);
		}

		return $groups;
	}

	/**
	 * True for the fields whose choices are separate inputs (Checkbox, Multiple Choice, Image Choice).
	 * They are offered as a whole field, never one choice at a time.
	 */
	public static function is_choice_field( $field ) {
		return in_array( $field->type, array( 'checkbox', 'multi_choice', 'image_choice' ), true )
			|| in_array( $field->get_input_type(), array( 'checkbox', 'multi_choice', 'image_choice' ), true );
	}

	/**
	 * The form's mappable fields, one entry per input like Gravity Forms' feed field map:
	 * "Name (Full Name)", "Name (First)", "Games (Selected)", "Address (Full)"...
	 *
	 * @param array $form Form object.
	 * @return array[] Each item has "id" and "label", in form order.
	 */
	public static function get_form_field_choices( $form ) {
		$choices  = array();
		$excluded = array( 'password', 'creditcard', 'captcha' );

		foreach ( (array) rgar( $form, 'fields' ) as $field ) {
			if ( $field->displayOnly || in_array( $field->type, $excluded, true ) ) {
				continue;
			}

			$field_id = (string) $field->id;
			$label    = trim( strip_tags( GFCommon::get_label( $field ) ) );// phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags

			// A Repeater is mapped as a whole; its child fields are not listed.
			if ( 'repeater' === $field->type ) {
				$choices[] = array( 'id' => $field_id, 'label' => $label );
				continue;
			}

			$inputs     = $field->get_entry_inputs();
			$input_type = $field->get_input_type();

			if ( is_array( $inputs ) ) {
				// The field as a whole first, then each of its inputs.
				$suffixes = array(
					'name'         => __( 'Full Name', 'gsheetconnector-gravity-forms' ),
					'address'      => __( 'Full', 'gsheetconnector-gravity-forms' ),
					'checkbox'     => __( 'Selected', 'gsheetconnector-gravity-forms' ),
					'multi_choice' => __( 'Selected', 'gsheetconnector-gravity-forms' ),
					'image_choice' => __( 'Selected', 'gsheetconnector-gravity-forms' ),
				);
				$choices[]  = array( 'id' => $field_id, 'label' => isset( $suffixes[ $input_type ] ) ? $label . ' (' . $suffixes[ $input_type ] . ')' : $label );

				// Checkbox, Multiple Choice and Image Choice fields are mapped as a whole; their choices are not listed one by one.
				if ( ! self::is_choice_field( $field ) ) {
					foreach ( $inputs as $input ) {
						$choices[] = array( 'id' => (string) $input['id'], 'label' => trim( strip_tags( GFCommon::get_label( $field, $input['id'] ) ) ) );// phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags
					}
				}
			} elseif ( 'list' === $input_type && $field->enableColumns && is_array( $field->choices ) ) {
				$choices[] = array( 'id' => $field_id, 'label' => $label . ' (' . __( 'Full', 'gsheetconnector-gravity-forms' ) . ')' );

				foreach ( $field->choices as $column_index => $column ) {
					$choices[] = array( 'id' => $field_id . '.' . $column_index, 'label' => $label . ' (' . trim( strip_tags( (string) rgar( $column, 'text' ) ) ) . ')' );// phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags
				}
			} else {
				$choices[] = array( 'id' => $field_id, 'label' => $label );
			}
		}

		return $choices;
	}

	/**
	 * Value of a single input or list column (the ids that get_form_field_choices() adds besides
	 * whole fields).
	 *
	 * @return string|array|null Null when the id is not such an input.
	 */
	public static function get_sub_field_value( $id, $entry, $form ) {
		$id       = (string) $id;
		$field_id = (int) $id;

		foreach ( (array) rgar( $form, 'fields' ) as $field ) {
			if ( (int) $field->id !== $field_id ) {
				continue;
			}

			// A list column: the value of that column in every list row.
			if ( 'list' === $field->get_input_type() && $field->enableColumns && false !== strpos( $id, '.' ) ) {
				$rows   = maybe_unserialize( rgar( $entry, (string) $field->id ) );
				$column = rgar( rgar( (array) $field->choices, (int) substr( strrchr( $id, '.' ), 1 ) ), 'text' );
				$values = array();
				foreach ( is_array( $rows ) ? $rows : array() as $row ) {
					$values[] = is_array( $row ) ? (string) rgar( $row, $column ) : (string) $row;
				}

				return $values;
			}

			// One input of a multi-input field ("1.3").
			if ( false !== strpos( $id, '.' ) && is_array( $field->get_entry_inputs() ) ) {
				return rgar( $entry, $id );
			}

			return null;
		}

		return null;
	}

	/** Every entry data id from get_entry_field_groups() as id => label. */
	public static function get_entry_fields( $form_id ) {
		$fields = array();
		foreach ( self::get_entry_field_groups( $form_id ) as $group ) {
			$fields += $group['fields'];
		}

		return $fields;
	}

	/** True when the mapping id is entry data (not a form field or a custom value). */
	public static function is_entry_field_id( $id ) {
		$id = (string) $id;

		return in_array( $id, array( 'form_id', 'entry_id', 'date_created', 'ip', 'source_url', 'form_title', 'payment_status', 'payment_date', 'payment_amount', 'transaction_id' ), true )
			|| 0 === strpos( $id, 'meta:' );
	}

	/** The key of the entry array that holds the value of an entry data id; null when it comes from the form. */
	public static function get_entry_key( $id ) {
		$id = (string) $id;

		if ( 'entry_id' === $id ) {
			return 'id';
		}
		if ( 0 === strpos( $id, 'meta:' ) ) {
			return substr( $id, 5 );
		}

		return in_array( $id, array( 'form_id', 'form_title' ), true ) ? null : $id;
	}

	public static function get_entry_value( $id, $entry, $form ) {
		switch ( (string) $id ) {
			case 'form_id':
				return rgar( $form, 'id' );
			case 'form_title':
				return rgar( $form, 'title' );
		}

		$value = rgar( $entry, (string) self::get_entry_key( $id ) );

		if ( false !== stripos( (string) $id, 'speed' ) ) {
			return self::format_submission_speed( $value );
		}

		if ( in_array( (string) $id, array( 'date_created', 'payment_date' ), true ) ) {
			return self::format_site_datetime( $value );
		}

		return $value;
	}

	/**
	 * Entry dates are stored in UTC ("Y-m-d H:i:s"). Returns the date in the site timezone using
	 * the Date Format and Time Format of Settings > General; anything unparsable is returned unchanged.
	 */
	public static function format_site_datetime( $value ) {
		if ( ! is_string( $value ) || ! preg_match( '/^\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}:\d{2}$/', trim( $value ) ) ) {
			return $value;
		}

		return get_date_from_gmt( trim( $value ), get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) );
	}

	/**
	 * Turns a stored submission speed such as {"1":[11526]} (milliseconds) into "11.5 seconds".
	 * Several timings are joined with a comma; anything that is not a speed is returned unchanged.
	 */
	public static function format_submission_speed( $value ) {
		$ms = is_string( $value ) ? json_decode( $value, true ) : $value;

		if ( is_numeric( $ms ) ) {
			$ms = array( $ms );
		}
		if ( ! is_array( $ms ) ) {
			return $value;
		}

		$flat = array();
		array_walk_recursive(
			$ms,
			function ( $item ) use ( &$flat ) {
				if ( is_numeric( $item ) ) {
					$flat[] = $item;
				}
			}
		);
		if ( ! $flat ) {
			return $value;
		}

		$parts = array();
		foreach ( $flat as $item ) {
			$parts[] = round( $item / 1000, 1 ) . ' seconds';
		}

		return implode( ', ', $parts );
	}

	public function build_json_body( $entry, $form, $mapping = array() ) {
		$body          = array();
		$mapped_fields = array();
		$custom_rows   = array();
		$sent_ids      = array();
		if ( is_array( $mapping ) ) {
			foreach ( $mapping as $row ) {
				if ( isset( $row['field_id'], $row['key'] ) && '' !== (string) $row['key'] ) {
					// "Add Custom Value" rows hold text / merge tags instead of a form field.
					if ( 'gsc_custom' === (string) $row['field_id'] ) {
						$custom_rows[] = array(
							'key'   => sanitize_text_field( $row['key'] ),
							'value' => (string) rgar( $row, 'custom_value' ),
						);
						continue;
					}
					$mapped_fields[(string) $row['field_id']] = sanitize_text_field( $row['key'] );
				}
			}
		}
		$has_mapping = ! empty( $mapped_fields ) || ! empty( $custom_rows );

		// Entry data (Form ID, Entry ID, Entry Date, User IP, entry meta, payment...). Without a saved
		// mapping only "Form ID" and "Entry ID" are sent; with one, only the rows that are in it.
		$entry_ids = $has_mapping
			? array_filter( array_map( 'strval', array_keys( $mapped_fields ) ), array( __CLASS__, 'is_entry_field_id' ) )
			: array( 'form_id', 'entry_id' );

		foreach ( $entry_ids as $id_name ) {
			$key = ! $has_mapping ? $id_name : (string) rgar( $mapped_fields, $id_name );

			if ( '' === $key ) {
				continue;
			}
			if ( array_key_exists( $key, $body ) ) {
				$key .= '_' . preg_replace( '/[^a-z0-9_]+/i', '_', $id_name );
			}
			$body[ $key ] = self::get_entry_value( $id_name, $entry, $form );
		}

		foreach ( $form['fields'] as $field ) {
			// Skip layout fields (HTML, section, page) and sensitive fields.
			if ( $field->displayOnly || in_array( $field->type, array( 'password', 'creditcard', 'captcha' ), true ) ) {
				continue;
			}

			if ( $has_mapping ) {
				if ( ! isset( $mapped_fields[(string) $field->id] ) ) {
					continue;
				}
				$key = $mapped_fields[(string) $field->id];
			} else {
				$key = $field->adminLabel ? $field->adminLabel : $field->label;
			}

			if ( '' === (string) $key || array_key_exists( $key, $body ) ) {
				$key = trim( $key . '_' . $field->id, '_' );
			}

			$body[ $key ] = 'repeater' === $field->type
				? self::get_repeater_rows( $field, rgar( $entry, (string) $field->id ) )
				: self::get_webhook_field_value( $field, $entry );
			$sent_ids[ (string) $field->id ] = true;
		}

		// Single inputs ("Name (First)", a checkbox choice), list columns and repeater children.
		if ( $has_mapping ) {
			foreach ( $mapped_fields as $mapped_id => $mapped_key ) {
				$mapped_id = (string) $mapped_id;

				if ( isset( $sent_ids[ $mapped_id ] ) || self::is_entry_field_id( $mapped_id ) ) {
					continue;
				}

				$value = self::get_sub_field_value( $mapped_id, $entry, $form );
				if ( null === $value ) {
					continue;
				}

				$key = $mapped_key;
				if ( '' === $key || array_key_exists( $key, $body ) ) {
					$key = trim( $key . '_' . str_replace( '.', '_', $mapped_id ), '_' );
				}
				$body[ $key ] = $value;
			}
		}

		// Custom values: plain text, with Gravity Forms merge tags such as {Name:1} or {entry_id} resolved.
		foreach ( $custom_rows as $custom_row ) {
			$key = $custom_row['key'];
			if ( array_key_exists( $key, $body ) ) {
				$key .= '_custom';
			}
			$body[ $key ] = GFCommon::replace_variables( $custom_row['value'], $form, $entry, false, false, false, 'text' );
		}

		return $body;
	}

	/**
	 * The value sent for a form field. Date and Time fields are sent in the format chosen in the
	 * field settings (Date Format / Time Format) instead of the way Gravity Forms stores them
	 * (Y-m-d and "hh:mm am"); every other field uses the Gravity Forms export value.
	 *
	 * @param GF_Field $field Field object.
	 * @param array    $entry Entry object.
	 * @return string|array
	 */
	public static function get_webhook_field_value( $field, $entry ) {
		$value = $field->get_value_export( $entry, (string) $field->id, true );

		if ( ! is_string( $value ) || '' === trim( $value ) ) {
			return $value;
		}

		switch ( $field->type ) {
			case 'date':
				return self::format_date_value( $value, $field );
			case 'time':
				return self::format_time_value( $value, $field );
			case 'phone':
				return self::format_phone_value( $value );
		}

		return $value;
	}

	/**
	 * International phone values are stored as JSON, e.g.
	 * {"country":"IN","national":"9876543210","formatted":"98765 43210","e164":"+919876543210"}.
	 * Returns the E.164 number (+919876543210), the same value Gravity Forms exports, falling back to
	 * the formatted / national number. Plain phone values are returned unchanged.
	 */
	public static function format_phone_value( $value ) {
		if ( ! is_string( $value ) || '{' !== substr( ltrim( $value ), 0, 1 ) ) {
			return $value;
		}

		$decoded = json_decode( $value, true );
		if ( ! is_array( $decoded ) || ! isset( $decoded['e164'], $decoded['formatted'], $decoded['national'] ) ) {
			return $value;
		}

		foreach ( array( 'e164', 'formatted', 'national' ) as $part ) {
			if ( is_scalar( $decoded[ $part ] ) && '' !== trim( (string) $decoded[ $part ] ) ) {
				return (string) $decoded[ $part ];
			}
		}

		return '';
	}

	/** Date value in the field's Date Format: mm/dd/yyyy, dd/mm/yyyy, dd-mm-yyyy, dd.mm.yyyy, yyyy/mm/dd, yyyy-mm-dd or yyyy.mm.dd. */
	public static function format_date_value( $value, $field ) {
		$format = empty( $field->dateFormat ) ? 'mdy' : (string) $field->dateFormat;

		return GFCommon::date_display( $value, $format );
	}

	/**
	 * Time value in the field's Time Format: "hh:mm AM/PM" for 12 hour, "HH:mm" for 24 hour.
	 * Converts when the stored value uses the other format; unparsable values are returned unchanged.
	 */
	public static function format_time_value( $value, $field ) {
		if ( ! preg_match( '/^\s*(\d{1,2}):(\d{2})\s*([ap]\.?m\.?)?\s*$/i', $value, $matches ) ) {
			return $value;
		}

		$hour   = (int) $matches[1];
		$minute = (int) $matches[2];
		$ampm   = isset( $matches[3] ) ? strtolower( $matches[3][0] ) : '';

		// To 24 hour first.
		if ( 'p' === $ampm && $hour < 12 ) {
			$hour += 12;
		} elseif ( 'a' === $ampm && 12 === $hour ) {
			$hour = 0;
		}

		if ( '24' === (string) $field->timeFormat ) {
			return sprintf( '%02d:%02d', $hour, $minute );
		}

		return sprintf( '%02d:%02d %s', 0 === $hour % 12 ? 12 : $hour % 12, $minute, $hour >= 12 ? 'PM' : 'AM' );
	}

	/**
	 * A repeater's stored value ([ {5: "a"}, {5: "b"} ]) as a list of rows keyed by the child field
	 * labels, e.g. [ {"Name": "a"}, {"Name": "b"} ]. Nested repeaters are handled the same way.
	 */
	public static function get_repeater_rows( $field, $value ) {
		$rows = maybe_unserialize( $value );
		if ( is_string( $rows ) ) {
			$decoded = json_decode( $rows, true );
			$rows    = is_array( $decoded ) ? $decoded : array();
		}
		if ( ! is_array( $rows ) ) {
			return array();
		}

		$children = array();
		foreach ( (array) $field->fields as $child ) {
			$child = is_array( $child ) ? (object) $child : $child;
			if ( isset( $child->id ) ) {
				$children[ (string) $child->id ] = $child;
			}
		}

		$result = array();
		foreach ( $rows as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}

			$out = array();
			foreach ( $row as $child_id => $child_value ) {
				$child = isset( $children[ (string) $child_id ] ) ? $children[ (string) $child_id ] : null;
				$label = $child ? ( ! empty( $child->adminLabel ) ? $child->adminLabel : ( isset( $child->label ) ? $child->label : '' ) ) : '';
				$key   = '' !== (string) $label ? (string) $label : (string) $child_id;
				if ( array_key_exists( $key, $out ) ) {
					$key .= '_' . $child_id;
				}

				if ( $child && isset( $child->type ) && 'repeater' === $child->type ) {
					$out[ $key ] = self::get_repeater_rows( $child, $child_value );
				} elseif ( is_array( $child_value ) ) {
					// Multi-input children (Name, Address, Checkbox) become one readable string.
					$glue        = $child && isset( $child->type ) && in_array( $child->type, array( 'name', 'address' ), true ) ? ' ' : ', ';
					$out[ $key ] = implode( $glue, array_filter( array_map( 'strval', $child_value ), 'strlen' ) );
				} elseif ( $child && isset( $child->type ) && 'phone' === $child->type ) {
					$out[ $key ] = self::format_phone_value( $child_value );
				} else {
					$out[ $key ] = $child_value;
				}
			}
			$result[] = $out;
		}

		return $result;
	}

	public function build_wordwrap_body( $body ) {
		$lines = array();

		foreach ( $body as $key => $value ) {
			// Repeater rows: one readable line per row, below the key.
			if ( self::is_repeater_rows( $value ) ) {
				$lines[] = $key . ":\n" . self::format_repeater_text( $value );
				continue;
			}
			if ( is_array( $value ) || is_object( $value ) ) {
				$value = wp_json_encode( $value );
			}
			$lines[] = $key . ': ' . (string) $value;
		}
		return implode( "\n", $lines );
	}

	/**
	 * True for the value get_repeater_rows() returns: a non-empty list whose items are all rows (arrays).
	 * List columns (a list of strings) and every other value return false.
	 */
	public static function is_repeater_rows( $value ) {
		if ( ! is_array( $value ) || empty( $value ) || array_keys( $value ) !== range( 0, count( $value ) - 1 ) ) {
			return false;
		}
		foreach ( $value as $row ) {
			if ( ! is_array( $row ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Repeater rows as readable text, one row per line:
	 *   1) Hobbies: Reading
	 *   2) Name: John | Hobbies: Chess
	 * Nested repeaters are listed below their row, indented.
	 */
	public static function format_repeater_text( $rows, $depth = 0 ) {
		$indent = str_repeat( '   ', $depth );
		$lines  = array();
		$number = 0;

		foreach ( (array) $rows as $row ) {
			++$number;
			$parts  = array();
			$nested = array();

			foreach ( (array) $row as $label => $child_value ) {
				if ( self::is_repeater_rows( $child_value ) ) {
					$nested[] = $indent . '   ' . $label . ":\n" . self::format_repeater_text( $child_value, $depth + 2 );
				} elseif ( is_array( $child_value ) || is_object( $child_value ) ) {
					$parts[] = $label . ': ' . wp_json_encode( $child_value );
				} else {
					$parts[] = $label . ': ' . (string) $child_value;
				}
			}

			$lines[] = $indent . $number . ') ' . implode( ' | ', $parts );
			foreach ( $nested as $nested_text ) {
				$lines[] = $nested_text;
			}
		}

		return implode( "\n", $lines );
	}

	/**
	 * Services that show nested JSON arrays as raw text (Zapier prints them as {'Hobbies': '...'},
	 * Make.com and Pabbly Connect as {"Hobbies":"..."}). For these, repeater rows are sent as readable text even when
	 * the JSON format is selected. A listed domain also matches its subdomains, so "make.com" covers
	 * Make's regional webhook hosts (hook.eu1.make.com, hook.us1.make.com, ...).
	 */
	public static function sends_repeater_as_text( $url ) {
		$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
		if ( '' === $host ) {
			return false;
		}

		$hosts = (array) apply_filters( 'gsc_gf_webhook_repeater_text_hosts', array( 'hooks.zapier.com', 'make.com', 'integromat.com', 'pabbly.com' ) );// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Third-party or existing hook name, kept for compatibility.

		foreach ( $hosts as $allowed ) {
			$allowed = strtolower( trim( (string) $allowed ) );
			if ( '' !== $allowed && ( $host === $allowed || substr( $host, -strlen( '.' . $allowed ) ) === '.' . $allowed ) ) {
				return true;
			}
		}

		return false;
	}
}
