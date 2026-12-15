<?php
/**
 * Loads the Webhook feed add-on and its AJAX handlers.
 *
 * Called from load_gsheetconnector_gforms_free_version() on "gform_loaded", so it only
 * runs when Gravity Forms is active and the Pro plugin is not.
 *
 * @since 1.7.1
 */

defined( 'ABSPATH' ) || exit;

function gscgff_webhook_load() {// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound
	// Needs the Gravity Forms feed add-on framework (not available in very old versions).
	if ( ! method_exists( 'GFForms', 'include_feed_addon_framework' ) ) {
		return;
	}

	if ( ! class_exists( 'GSCGFF_Webhook_AddOn' ) ) {
		GFForms::include_feed_addon_framework();
		require_once __DIR__ . '/class-gscgff-webhook-addon.php';
		GFAddOn::register( 'GSCGFF_Webhook_AddOn' );
		GSCGFF_Webhook_AddOn::get_instance();
	}

	if ( ! class_exists( 'GSCGFF_Webhook_Ajax' ) ) {
		require_once __DIR__ . '/class-gscgff-webhook-ajax.php';
		new GSCGFF_Webhook_Ajax();
	}
}
