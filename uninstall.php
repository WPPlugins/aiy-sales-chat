<?php

/**
 * Fired when the plugin is uninstalled.
 */

// If uninstall not called from WordPress, then exit.
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// 1. Delete Options
delete_option('wpaic_gemini_api_key');
delete_option('wpaic_brand_color');
delete_option('wpaic_welcome_message');
delete_option('wpaic_chat_title');
delete_option('wpaic_contact_info');
delete_option('wpaic_display_location');

// 2. Drop Custom Table
global $wpdb;
$wpaic_table_name = $wpdb->prefix . 'wpaic_conversations';
// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery, WordPress.DB.DirectDatabaseQuery.SchemaChange, PluginCheck.Security.DirectDB.UnescapedDBParameter
$wpdb->query("DROP TABLE IF EXISTS $wpaic_table_name");
