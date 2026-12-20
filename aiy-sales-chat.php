<?php
/**
 * Plugin Name: Aiy Sales Chat for WooCommerce
 * Plugin URI: https://bekero.ro/
 * Description: An AI-powered sales assistant for your store. Automatically answers customer questions using context from the product page.
 * Version: 1.0.2
 * Author: Bekero
 * Author URI: https://bekero.ro/
 * License: GPLv2 or later
 * Text Domain: aiy-sales-chat
 */

if (!defined('ABSPATH')) {
    exit;
}

// Define Constants
if (!defined('WPAIC_VERSION')) {
    define('WPAIC_VERSION', '1.0.2');
}
if (!defined('WPAIC_PLUGIN_DIR')) {
    define('WPAIC_PLUGIN_DIR', plugin_dir_path(__FILE__));
}
if (!defined('WPAIC_PLUGIN_URL')) {
    define('WPAIC_PLUGIN_URL', plugin_dir_url(__FILE__));
}

// Include Classes
require_once WPAIC_PLUGIN_DIR . 'includes/class-settings.php';
require_once WPAIC_PLUGIN_DIR . 'includes/class-ajax.php';
require_once WPAIC_PLUGIN_DIR . 'includes/class-admin-ui.php';

// Initialize Plugin
if (!function_exists('wpaic_init')) {
    function wpaic_init()
    {
        // Text domain is loaded automatically by WordPress.org


        if (class_exists('WPAIC_Settings')) {
            $settings = new WPAIC_Settings();
        }
        if (class_exists('WPAIC_Ajax')) {
            $ajax = new WPAIC_Ajax();
        }
        if (class_exists('WPAIC_Admin_UI')) {
            $admin_ui = new WPAIC_Admin_UI();
        }
    }
}
add_action('plugins_loaded', 'wpaic_init');

// One-time migration when the plugin is updated
if (!function_exists('wpaic_maybe_upgrade')) {
    function wpaic_maybe_upgrade()
    {
        if (get_option('wpaic_installed_version') === WPAIC_VERSION) {
            return;
        }

        // <= 1.0.1 saved "Powered by Beke" as the default footer text. Remove it (an opt-in credit now exists).
        $footer = (string) get_option('wpaic_footer_text', '');
        if (false !== stripos($footer, 'aiy.ro') && false !== stripos($footer, 'Powered by')) {
            update_option('wpaic_footer_text', '');
        }

        update_option('wpaic_installed_version', WPAIC_VERSION);
    }
}
add_action('plugins_loaded', 'wpaic_maybe_upgrade', 20);

// Activation Hook (Create DB Table)
register_activation_hook(__FILE__, 'wpaic_activate');
if (!function_exists('wpaic_activate')) {
    function wpaic_activate()
    {
        require_once WPAIC_PLUGIN_DIR . 'includes/class-activator.php';
        if (class_exists('WPAIC_Activator')) {
            WPAIC_Activator::activate();
        }
    }
}

// Enqueue Admin Scripts
if (!function_exists('wpaic_enqueue_admin_scripts')) {
    function wpaic_enqueue_admin_scripts($hook = '')
    {
        // Load only on this plugin's admin pages
        if (false === strpos((string) $hook, 'aiy-sales-chat') && false === strpos((string) $hook, 'wpaic-logs')) {
            return;
        }
        wp_enqueue_style('wpaic-admin-style', WPAIC_PLUGIN_URL . 'assets/css/admin.css', array(), WPAIC_VERSION);
    }
}
add_action('admin_enqueue_scripts', 'wpaic_enqueue_admin_scripts');

// Enqueue Scripts & Styles (Frontend)
if (!function_exists('wpaic_enqueue_scripts')) {
    function wpaic_enqueue_scripts()
    {
        // 1. Display Location Logic
        $location = get_option('wpaic_display_location', 'all');
        $should_load = false;


        if ($location === 'all') {
            $should_load = true;
        } elseif ($location === 'shop_products' && function_exists('is_product') && (is_shop() || is_product() || is_product_category() || is_product_tag())) {
            $should_load = true;
        } elseif ($location === 'products' && function_exists('is_product') && is_product()) {
            $should_load = true;
        } elseif ($location === 'cart_checkout' && function_exists('is_cart') && (is_cart() || is_checkout())) {
            $should_load = true;
        }

        if (!$should_load) {
            return;
        }

        // Only load if AI Key is set
        $api_key = get_option('wpaic_gemini_api_key');
        if (empty($api_key)) {
            return;
        }

        wp_enqueue_style('wpaic-style', WPAIC_PLUGIN_URL . 'assets/css/style.css', array(), WPAIC_VERSION);
        wp_enqueue_script('wpaic-widget', WPAIC_PLUGIN_URL . 'assets/js/widget.js', array(), WPAIC_VERSION, true);

        // Get Product ID if available
        $current_product_id = 0;
        if (function_exists('is_product') && is_product()) {
            $current_product_id = get_the_ID();
        }

        // WooCommerce endpoints (correct for subfolders / multilingual setups)
        $wc_add_to_cart_url = class_exists('WC_AJAX') ? WC_AJAX::get_endpoint('add_to_cart') : '';
        $cart_url = function_exists('wc_get_cart_url') ? wc_get_cart_url() : '';

        $brand_color = sanitize_hex_color(get_option('wpaic_brand_color', '#007bff'));
        if (!$brand_color) {
            $brand_color = '#007bff';
        }

        // Footer: custom text + optional (opt-in, off by default) developer credit
        $footer_html = wp_kses_post(get_option('wpaic_footer_text', ''));
        // Legacy (<= 1.0.1) saved "Powered by Beke" as the default footer: drop it, it is replaced by the opt-in credit below.
        if (false !== stripos($footer_html, 'aiy.ro') && false !== stripos($footer_html, 'Powered by')) {
            $footer_html = '';
        }
        if ('1' === get_option('wpaic_show_credit', '0')) {
            $credit = sprintf(
                /* translators: %s: link to the developer's website */
                esc_html__('Powered by %s', 'aiy-sales-chat'),
                '<a href="https://bekero.ro" target="_blank" rel="noopener">Bekero</a>'
            );
            $footer_html = trim($footer_html . ' ' . $credit);
        }

        // Pass PHP data to JS
        wp_localize_script('wpaic-widget', 'wpaic_vars', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('wpaic_nonce'),
            'brand_color' => $brand_color,
            'welcome_message' => get_option('wpaic_welcome_message', 'Hi! How can I help you today?'),
            'chat_title' => get_option('wpaic_chat_title', 'Sales Assistant'),
            'bot_avatar_url' => esc_url(get_option('wpaic_bot_avatar_url', '')),
            'copy_trigger_enabled' => get_option('wpaic_copy_trigger_enabled', '1'),
            'exit_intent_enabled' => get_option('wpaic_exit_intent_enabled', '0'),
            'time_trigger_enabled' => get_option('wpaic_time_trigger_enabled', '0'),
            'add_to_cart_enabled' => get_option('wpaic_add_to_cart_enabled', '0'),
            'copy_trigger_text' => wp_kses(
                get_option('wpaic_copy_trigger_text', "I noticed you copied the text. Are you comparing <b>{product_name}</b>? Let's chat about the best deal right here!"),
                array('b' => array(), 'strong' => array(), 'em' => array(), 'br' => array())
            ),
            'footer_text' => $footer_html,
            'product_id' => $current_product_id,
            'wc_add_to_cart_url' => $wc_add_to_cart_url,
            'cart_url' => $cart_url,
            'i18n' => array(
                'placeholder' => __('Type a message...', 'aiy-sales-chat'),
                'send' => __('Send', 'aiy-sales-chat'),
                'online' => __('Online', 'aiy-sales-chat'),
                'close' => __('Close', 'aiy-sales-chat'),
                'copy' => __('Copy', 'aiy-sales-chat'),
                'copied' => __('Copied!', 'aiy-sales-chat'),
                'copy_failed' => __('Copy failed. Please select the text manually.', 'aiy-sales-chat'),
                'add_to_cart' => __('Add to Cart', 'aiy-sales-chat'),
                'adding' => __('Adding...', 'aiy-sales-chat'),
                'added' => __('Added!', 'aiy-sales-chat'),
                'error' => __('Error', 'aiy-sales-chat'),
                'unknown_error' => __('Something went wrong. Please try again.', 'aiy-sales-chat'),
                'this_product' => __('this product', 'aiy-sales-chat'),
                /* translators: %s: product name */
                'proactive' => __('Hey! Do you have questions about %s? I\'m here to help!', 'aiy-sales-chat'),
            ),
        ));
    }
}
add_action('wp_enqueue_scripts', 'wpaic_enqueue_scripts');
