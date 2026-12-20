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
        if (!is_admin() || !current_user_can('manage_options')) {
            return;
        }

        global $wpdb;
        $table_name = $wpdb->prefix . 'wpaic_conversations';

        if (isset($_POST['wpaic_delete_all']) && check_admin_referer('wpaic_delete_all_nonce')) {
            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery, PluginCheck.Security.DirectDB.UnescapedDBParameter
            $wpdb->query("TRUNCATE TABLE $table_name");
            add_settings_error('wpaic_messages', 'wpaic_message', __('All conversations deleted.', 'aiy-sales-chat'), 'updated');
        }

        if (isset($_POST['wpaic_delete_id']) && check_admin_referer('wpaic_delete_nonce')) {
            $id = absint(wp_unslash($_POST['wpaic_delete_id']));
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery
            $wpdb->delete($table_name, array('id' => $id), array('%d'));
            add_settings_error('wpaic_messages', 'wpaic_message', __('Conversation deleted.', 'aiy-sales-chat'), 'updated');
        }
    }

    private function current_tab()
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $tab = isset($_GET['tab']) ? sanitize_key(wp_unslash($_GET['tab'])) : 'dashboard';
        return in_array($tab, array('dashboard', 'logs'), true) ? $tab : 'dashboard';
    }

    public function render_logs_page()
    {
        $active_tab = $this->current_tab();
        $base = admin_url('admin.php?page=wpaic-logs');
        ?>
        <div class="wpaic-admin-wrap">
            <div class="wpaic-admin-header">
                <h1><?php esc_html_e('AI Sales Chat', 'aiy-sales-chat'); ?></h1>
                <p><?php esc_html_e('Your intelligent sales assistant.', 'aiy-sales-chat'); ?></p>
            </div>

            <?php settings_errors('wpaic_messages'); ?>

            <nav class="wpaic-tabs">
                <a href="<?php echo esc_url(add_query_arg('tab', 'dashboard', $base)); ?>"
                    class="wpaic-tab <?php echo 'dashboard' === $active_tab ? 'is-active' : ''; ?>"><?php esc_html_e('Dashboard', 'aiy-sales-chat'); ?></a>
                <a href="<?php echo esc_url(add_query_arg('tab', 'logs', $base)); ?>"
                    class="wpaic-tab <?php echo 'logs' === $active_tab ? 'is-active' : ''; ?>"><?php esc_html_e('Conversation Logs', 'aiy-sales-chat'); ?></a>
            </nav>

            <?php
            if ('dashboard' === $active_tab) {
                $this->render_dashboard_tab();
            } else {
                $this->render_logs_tab();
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
        $total_convos = (int) $wpdb->get_var("SELECT COUNT(*) FROM $table_name");
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery, PluginCheck.Security.DirectDB.UnescapedDBParameter
        $today_convos = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $table_name WHERE created_at >= %s", current_time('Y-m-d') . ' 00:00:00'));

        // Last 7 days (real data)
        $days = array();
        for ($i = 6; $i >= 0; $i--) {
            $days[wp_date('Y-m-d', time() - ($i * DAY_IN_SECONDS))] = 0;
        }
        $since = array_key_first($days) . ' 00:00:00';
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery, PluginCheck.Security.DirectDB.UnescapedDBParameter
        $rows = $wpdb->get_results($wpdb->prepare("SELECT DATE(created_at) AS d, COUNT(*) AS c FROM $table_name WHERE created_at >= %s GROUP BY DATE(created_at)", $since));
        foreach ((array) $rows as $row) {
            if (isset($days[$row->d])) {
                $days[$row->d] = (int) $row->c;
            }
        }
        $max = max(1, max($days));

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery
        $db_ok = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($table_name))) === $table_name;
        $triggers_on = (get_option('wpaic_exit_intent_enabled') === '1' || get_option('wpaic_time_trigger_enabled') === '1' || get_option('wpaic_copy_trigger_enabled', '1') === '1');
        $has_key = (bool) get_option('wpaic_gemini_api_key');
        ?>
        <div class="wpaic-stats">
            <div class="wpaic-stat">
                <span class="wpaic-stat-label"><?php esc_html_e('Total Conversations', 'aiy-sales-chat'); ?></span>
                <span class="wpaic-stat-value"><?php echo esc_html(number_format_i18n($total_convos)); ?></span>
            </div>
            <div class="wpaic-stat">
                <span class="wpaic-stat-label"><?php esc_html_e('Conversations Today', 'aiy-sales-chat'); ?></span>
                <span class="wpaic-stat-value is-green"><?php echo esc_html(number_format_i18n($today_convos)); ?></span>
            </div>
            <div class="wpaic-stat">
                <span class="wpaic-stat-label"><?php esc_html_e('Proactive Triggers', 'aiy-sales-chat'); ?></span>
                <span class="wpaic-stat-value is-orange"><?php echo $triggers_on ? esc_html__('On', 'aiy-sales-chat') : esc_html__('Off', 'aiy-sales-chat'); ?></span>
            </div>
            <div class="wpaic-stat">
                <span class="wpaic-stat-label"><?php esc_html_e('Status', 'aiy-sales-chat'); ?></span>
                <span class="wpaic-stat-value <?php echo ($db_ok && $has_key) ? 'is-green' : 'is-red'; ?>">
                    <?php
                    if (!$has_key) {
                        esc_html_e('API key missing', 'aiy-sales-chat');
                    } elseif (!$db_ok) {
                        esc_html_e('Database missing', 'aiy-sales-chat');
                    } else {
                        esc_html_e('OK', 'aiy-sales-chat');
                    }
                    ?>
                </span>
            </div>
        </div>

        <div class="wpaic-card">
            <h3><?php esc_html_e('Last 7 days', 'aiy-sales-chat'); ?></h3>
            <div class="wpaic-chart" role="img" aria-label="<?php esc_attr_e('Conversations per day, last 7 days', 'aiy-sales-chat'); ?>">
                <?php foreach ($days as $date => $count): ?>
                    <div class="wpaic-bar-col">
                        <span class="wpaic-bar-count"><?php echo esc_html($count); ?></span>
                        <div class="wpaic-bar" style="height:<?php echo esc_attr(max(3, round($count / $max * 100))); ?>%;"></div>
                        <span class="wpaic-bar-day"><?php echo esc_html(wp_date('D', strtotime($date))); ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php
    }

    public function render_logs_tab()
    {
        global $wpdb;
        $table_name = $wpdb->prefix . 'wpaic_conversations';

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $paged = isset($_GET['paged']) ? max(1, absint($_GET['paged'])) : 1;
        $per_page = 25;
        $offset = ($paged - 1) * $per_page;

        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery, PluginCheck.Security.DirectDB.UnescapedDBParameter
        $total = (int) $wpdb->get_var("SELECT COUNT(*) FROM $table_name");
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery, PluginCheck.Security.DirectDB.UnescapedDBParameter
        $logs = $wpdb->get_results($wpdb->prepare("SELECT * FROM $table_name ORDER BY created_at DESC, id DESC LIMIT %d OFFSET %d", $per_page, $offset));
        $total_pages = (int) ceil($total / $per_page);
        ?>
        <div class="wpaic-card">
            <div class="wpaic-logs-toolbar">
                <span><?php
                /* translators: %s: number of conversations */
                echo esc_html(sprintf(_n('%s message', '%s messages', $total, 'aiy-sales-chat'), number_format_i18n($total)));
                ?></span>
                <form method="post"
                    onsubmit="return confirm('<?php echo esc_js(__('Are you sure you want to delete ALL logs?', 'aiy-sales-chat')); ?>');">
                    <?php wp_nonce_field('wpaic_delete_all_nonce'); ?>
                    <input type="hidden" name="wpaic_delete_all" value="1">
                    <button type="submit" class="button wpaic-danger"><?php esc_html_e('Delete All Logs', 'aiy-sales-chat'); ?></button>
                </form>
            </div>

            <div class="wpaic-table-scroll">
                <table class="wp-list-table widefat striped wpaic-logs-table">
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
                                    <td data-label="<?php esc_attr_e('Date', 'aiy-sales-chat'); ?>"><?php echo esc_html($log->created_at); ?></td>
                                    <td data-label="<?php esc_attr_e('User Message', 'aiy-sales-chat'); ?>"><?php echo esc_html($log->message); ?></td>
                                    <td data-label="<?php esc_attr_e('AI Reply', 'aiy-sales-chat'); ?>"><?php echo nl2br(esc_html($log->reply)); ?></td>
                                    <td data-label="<?php esc_attr_e('Context & Actions', 'aiy-sales-chat'); ?>">
                                        <form method="post">
                                            <?php wp_nonce_field('wpaic_delete_nonce'); ?>
                                            <input type="hidden" name="wpaic_delete_id" value="<?php echo esc_attr($log->id); ?>">
                                            <button type="submit" class="button button-small"><?php esc_html_e('Delete', 'aiy-sales-chat'); ?></button>
                                        </form>
                                        <details>
                                            <summary><?php esc_html_e('View Context', 'aiy-sales-chat'); ?></summary>
                                            <pre><?php
                                            $ctx = json_decode($log->context, true);
                                            echo $ctx ? esc_html(wp_json_encode($ctx, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) : esc_html__('No context', 'aiy-sales-chat');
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

            <?php if ($total_pages > 1): ?>
                <div class="wpaic-pagination">
                    <?php
                    echo wp_kses_post(paginate_links(array(
                        'base' => add_query_arg('paged', '%#%', admin_url('admin.php?page=wpaic-logs&tab=logs')),
                        'format' => '',
                        'current' => $paged,
                        'total' => $total_pages,
                        'prev_text' => '&laquo;',
                        'next_text' => '&raquo;',
                    )));
                    ?>
                </div>
            <?php endif; ?>
        </div>
        <?php
    }
}
