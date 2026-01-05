<?php

if (!defined('ABSPATH')) {
    exit;
}

class WPAIC_Admin_UI
{

    public function __construct()
    {
        add_action('admin_menu', array($this, 'add_menu_page'));
        add_action('admin_init', array($this, 'handle_actions'));
    }

    public function add_menu_page()
    {
        add_submenu_page(
            'aiy-sales-chat',
            __('Conversations', 'aiy-sales-chat'),
            __('Conversations', 'aiy-sales-chat'),
            'manage_options',
            'wpaic-logs',
            array($this, 'render_logs_page')
        );
    }

    public function handle_actions()
    {
        if (isset($_POST['wpaic_delete_all']) && check_admin_referer('wpaic_delete_all_nonce')) {
            global $wpdb;
            global $wpdb;
            $table_name = $wpdb->prefix . 'wpaic_conversations';
            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery, PluginCheck.Security.DirectDB.UnescapedDBParameter
            $wpdb->query("TRUNCATE TABLE $table_name");
            add_settings_error('wpaic_messages', 'wpaic_message', __('All conversations deleted.', 'aiy-sales-chat'), 'updated');
        }

        if (isset($_POST['wpaic_delete_id']) && check_admin_referer('wpaic_delete_nonce')) {
            global $wpdb;
            $table_name = $wpdb->prefix . 'wpaic_conversations';
            $id = intval($_POST['wpaic_delete_id']);
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery
            $wpdb->delete($table_name, array('id' => $id));
            add_settings_error('wpaic_messages', 'wpaic_message', __('Conversation deleted.', 'aiy-sales-chat'), 'updated');
        }
    }

    public function render_logs_page()
    {
        global $wpdb;
        $table_name = $wpdb->prefix . 'wpaic_conversations';

        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery, PluginCheck.Security.DirectDB.UnescapedDBParameter
        $logs = $wpdb->get_results("SELECT * FROM $table_name ORDER BY created_at DESC LIMIT 100");

        ?>
        <div class="wpaic-admin-wrap">
            <div class="wpaic-admin-header">
                <h1><?php esc_html_e('AI Sales Chat Pro', 'aiy-sales-chat'); ?></h1>
                <p><?php esc_html_e('Your intelligent sales agent is active.', 'aiy-sales-chat'); ?></p>
            </div>

            <?php settings_errors('wpaic_messages'); ?>

            <h2 class="nav-tab-wrapper">
                <a href="?page=wpaic-logs&tab=dashboard"
                    class="nav-tab <?php echo (!isset($_GET['tab']) || sanitize_text_field(wp_unslash($_GET['tab'])) === 'dashboard') ? 'nav-tab-active' : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>"><?php esc_html_e('Dashboard', 'aiy-sales-chat'); ?></a>
                <a href="?page=wpaic-logs&tab=logs"
                    class="nav-tab <?php echo (isset($_GET['tab']) && sanitize_text_field(wp_unslash($_GET['tab'])) === 'logs') ? 'nav-tab-active' : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>"><?php esc_html_e('Conversation Logs', 'aiy-sales-chat'); ?></a>
            </h2>

            <?php
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            $active_tab = isset($_GET['tab']) ? sanitize_text_field(wp_unslash($_GET['tab'])) : 'dashboard';
            if ($active_tab === 'dashboard') {
                $this->render_dashboard_tab();
            } else {
                $this->render_logs_tab($logs);
            }
            ?>
        </div>
        <?php
    }

    public function render_dashboard_tab()
    {
        global $wpdb;
        $table_name = $wpdb->prefix . 'wpaic_conversations';
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery, PluginCheck.Security.DirectDB.UnescapedDBParameter
        $total_convos = $wpdb->get_var("SELECT COUNT(*) FROM $table_name");
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery, PluginCheck.Security.DirectDB.UnescapedDBParameter
        $today_convos = $wpdb->get_var("SELECT COUNT(*) FROM $table_name WHERE DATE(created_at) = CURDATE()");
        // Assuming we log triggers in context sometime
        // $triggers = $wpdb->get_var("SELECT COUNT(*) FROM $table_name WHERE context LIKE '%trigger%'"); 

        ?>
        <div class="wpaic-dashboard-grid"
            style="display:grid; grid-template-columns: repeat(3, 1fr); gap:20px; margin-top:20px;">
            <div class="wpaic-card" style="background:#fff; padding:20px; border-radius:8px; border:1px solid #ccd0d4;">
                <h3 style="margin:0; font-size:14px; color:#646970;">Total Conversations</h3>
                <div style="font-size:32px; font-weight:bold; color:#2271b1;"><?php echo intval($total_convos); ?></div>
            </div>
            <div class="wpaic-card" style="background:#fff; padding:20px; border-radius:8px; border:1px solid #ccd0d4;">
                <h3 style="margin:0; font-size:14px; color:#646970;">Conversations Today</h3>
                <div style="font-size:32px; font-weight:bold; color:#27ae60;"><?php echo intval($today_convos); ?></div>
            </div>
            <div class="wpaic-card" style="background:#fff; padding:20px; border-radius:8px; border:1px solid #ccd0d4;">
                <h3 style="margin:0; font-size:14px; color:#646970;">Pro Triggers Active</h3>
                <div style="font-size:32px; font-weight:bold; color:#e67e22;">
                    <?php echo (get_option('wpaic_exit_intent_enabled') === '1' || get_option('wpaic_time_trigger_enabled') === '1') ? 'YES' : 'NO'; ?>
                </div>
            </div>
        </div>
        </div>

        <?php
        // DB Health Check
        // DB Health Check
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery
        $db_status = $wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $wpdb->esc_like($table_name))) === $table_name ? 'OK' : 'MISSING';
        $db_color = $db_status === 'OK' ? '#27ae60' : '#d63638';
        ?>
        <div class="wpaic-card" style="background:#fff; padding:20px; border-radius:8px; border:1px solid #ccd0d4;">
            <h3 style="margin:0; font-size:14px; color:#646970;">Database Status</h3>
            <div style="font-size:32px; font-weight:bold; color:<?php echo esc_attr($db_color); ?>;">
                <?php echo esc_html($db_status); ?>
            </div>
        </div>
        </div>

        <div class="wpaic-card" style="margin-top:20px; padding:20px; background:#fff; border:1px solid #ccd0d4;">
            <h3><?php esc_html_e('Activity Overview', 'aiy-sales-chat'); ?></h3>
            <p>Example chart placeholder - In a real App we would use Chart.js here.</p>
            <div
                style="width:100%; height:200px; background:#f0f0f1; display:flex; align-items:flex-end; gap:5px; padding:10px;">
                <?php for ($i = 0; $i < 7; $i++):
                    $h = wp_rand(10, 80); ?>
                    <div
                        style="flex:1; background:#007bff; height:<?php echo esc_attr($h); ?>%; opacity:0.6; border-radius:4px 4px 0 0;">
                    </div>
                <?php endfor; ?>
            </div>
        </div>
        <?php
    }

    public function render_logs_tab($logs)
    {
        ?>
        <div class="wpaic-card">
            <?php settings_errors('wpaic_messages'); ?>

            <div style="margin-bottom: 20px; text-align:right;">
                <form method="post"
                    onsubmit="return confirm('<?php esc_attr_e('Are you sure you want to delete ALL logs?', 'aiy-sales-chat'); ?>');">
                    <?php wp_nonce_field('wpaic_delete_all_nonce'); ?>
                    <input type="hidden" name="wpaic_delete_all" value="1">
                    <button type="submit" class="button button-link-delete"
                        style="color: #d63638; text-decoration: none; border: 1px solid #d63638; padding: 5px 10px; border-radius: 4px;"><?php esc_html_e('Delete All Logs', 'aiy-sales-chat'); ?></button>
                </form>
            </div>

            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th><?php esc_html_e('Date', 'aiy-sales-chat'); ?></th>
                        <th><?php esc_html_e('User Message', 'aiy-sales-chat'); ?></th>
                        <th><?php esc_html_e('AI Reply', 'aiy-sales-chat'); ?></th>
                        <th><?php esc_html_e('Context & Actions', 'aiy-sales-chat'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($logs)): ?>
                        <?php foreach ($logs as $log): ?>
                            <tr>
                                <td><?php echo esc_html($log->created_at); ?></td>
                                <td><?php echo esc_html($log->message); ?></td>
                                <td><?php echo wp_kses_post($log->reply); ?></td>
                                <td>
                                    <!-- Delete Button -->
                                    <form method="post" style="display:inline-block; margin-top:5px;">
                                        <?php wp_nonce_field('wpaic_delete_nonce'); ?>
                                        <input type="hidden" name="wpaic_delete_id" value="<?php echo esc_attr($log->id); ?>">
                                        <button type="submit"
                                            class="button button-small button-secondary"><?php esc_html_e('Delete', 'aiy-sales-chat'); ?></button>
                                    </form>

                                    <!-- Context Preview (Optional) -->
                                    <details style="margin-top:10px;">
                                        <summary><?php esc_html_e('View Context', 'aiy-sales-chat'); ?></summary>
                                        <pre><?php
                                        $ctx = json_decode($log->context, true);
                                        // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r
                                        echo $ctx ? esc_html(print_r($ctx, true)) : esc_html__('No context', 'aiy-sales-chat');
                                        ?></pre>
                                    </details>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4"><?php esc_html_e('No conversations found.', 'aiy-sales-chat'); ?></td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php
    }
}
