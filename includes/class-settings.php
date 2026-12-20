<?php

if (!defined('ABSPATH')) {
    exit;
}

class WPAIC_Settings
{

    public function __construct()
    {
        add_action('admin_menu', array($this, 'add_plugin_page'));
        add_action('admin_init', array($this, 'page_init'));
    }

    public function add_plugin_page()
    {
        add_menu_page(
            __('AI Sales Chat Settings', 'aiy-sales-chat'),
            __('AI Chat', 'aiy-sales-chat'),
            'manage_options',
            'aiy-sales-chat',
            array($this, 'create_admin_page'),
            'dashicons-format-chat',
            60
        );
    }

    public function create_admin_page()
    {
        ?>
        <div class="wpaic-admin-wrap">
            <div class="wpaic-admin-header">
                <h1><?php esc_html_e('AI Sales Chat', 'aiy-sales-chat'); ?></h1>
                <p><?php esc_html_e('Configure your smart sales assistant.', 'aiy-sales-chat'); ?></p>
            </div>

            <div class="wpaic-card wpaic-settings-form">
                <form method="post" action="options.php">
                    <?php
                    settings_fields('wpaic_option_group');
                    do_settings_sections('aiy-sales-chat');
                    ?>
                    <div class="wpaic-submit-btn">
                        <?php submit_button(); ?>
                    </div>
                </form>
            </div>

        </div>

        <?php
    }

    public function page_init()
    {
        register_setting('wpaic_option_group', 'wpaic_gemini_api_key', array('sanitize_callback' => 'sanitize_text_field'));
        register_setting('wpaic_option_group', 'wpaic_display_location', array('sanitize_callback' => array($this, 'sanitize_location')));
        register_setting('wpaic_option_group', 'wpaic_brand_color', array('sanitize_callback' => array($this, 'sanitize_color')));
        register_setting('wpaic_option_group', 'wpaic_welcome_message', array('sanitize_callback' => 'sanitize_textarea_field'));
        register_setting('wpaic_option_group', 'wpaic_chat_title', array('sanitize_callback' => 'sanitize_text_field'));

        // Behavior settings
        register_setting('wpaic_option_group', 'wpaic_bot_avatar_url', array('sanitize_callback' => 'esc_url_raw'));
        register_setting('wpaic_option_group', 'wpaic_copy_trigger_enabled', array('sanitize_callback' => array($this, 'sanitize_checkbox')));
        register_setting('wpaic_option_group', 'wpaic_exit_intent_enabled', array('sanitize_callback' => array($this, 'sanitize_checkbox')));
        register_setting('wpaic_option_group', 'wpaic_time_trigger_enabled', array('sanitize_callback' => array($this, 'sanitize_checkbox')));
        register_setting('wpaic_option_group', 'wpaic_add_to_cart_enabled', array('sanitize_callback' => array($this, 'sanitize_checkbox')));
        register_setting('wpaic_option_group', 'wpaic_copy_trigger_text', array('sanitize_callback' => array($this, 'sanitize_trigger_text'))); // Allow bold only
        register_setting('wpaic_option_group', 'wpaic_contact_info', array('sanitize_callback' => 'sanitize_textarea_field'));
        register_setting('wpaic_option_group', 'wpaic_footer_text', array('sanitize_callback' => 'wp_kses_post'));
        register_setting('wpaic_option_group', 'wpaic_show_credit', array('sanitize_callback' => array($this, 'sanitize_checkbox')));

        add_settings_section(
            'wpaic_setting_section',
            __('General Settings', 'aiy-sales-chat'),
            array($this, 'section_info'),
            'aiy-sales-chat'
        );

        add_settings_field(
            'wpaic_gemini_api_key',
            __('Google Gemini API Key', 'aiy-sales-chat'),
            array($this, 'gemini_api_key_callback'),
            'aiy-sales-chat',
            'wpaic_setting_section'
        );

        add_settings_field(
            'wpaic_display_location',
            __('Display Chat Widget On', 'aiy-sales-chat'),
            array($this, 'display_location_callback'),
            'aiy-sales-chat',
            'wpaic_setting_section'
        );

        add_settings_field(
            'wpaic_brand_color',
            __('Brand Color', 'aiy-sales-chat'),
            array($this, 'brand_color_callback'),
            'aiy-sales-chat',
            'wpaic_setting_section'
        );

        add_settings_field(
            'wpaic_welcome_message',
            __('Welcome Message', 'aiy-sales-chat'),
            array($this, 'welcome_message_callback'),
            'aiy-sales-chat',
            'wpaic_setting_section'
        );

        add_settings_field(
            'wpaic_chat_title',
            __('Chat Widget Title', 'aiy-sales-chat'),
            array($this, 'chat_title_callback'),
            'aiy-sales-chat',
            'wpaic_setting_section'
        );

        add_settings_field(
            'wpaic_contact_info',
            __('Contact Info & Instructions', 'aiy-sales-chat'),
            array($this, 'contact_info_callback'),
            'aiy-sales-chat',
            'wpaic_setting_section'
        );

        add_settings_field(
            'wpaic_footer_text',
            __('Footer Branding (HTML Allowed)', 'aiy-sales-chat'),
            array($this, 'footer_text_callback'),
            'aiy-sales-chat',
            'wpaic_setting_section'
        );

        add_settings_field(
            'wpaic_show_credit',
            __('Support the Developer', 'aiy-sales-chat'),
            array($this, 'render_show_credit_field'),
            'aiy-sales-chat',
            'wpaic_setting_section'
        );

        add_settings_section(
            'wpaic_behavior_section',
            __('Behavior Settings', 'aiy-sales-chat'),
            array($this, 'behavior_section_info'),
            'aiy-sales-chat'
        );

        add_settings_field(
            'wpaic_bot_avatar_url',
            __('Custom Assistant Avatar URL', 'aiy-sales-chat'),
            array($this, 'render_bot_avatar_url_field'),
            'aiy-sales-chat',
            'wpaic_behavior_section'
        );

        add_settings_field(
            'wpaic_exit_intent_enabled',
            __('Enable Exit Intent (Desktop)', 'aiy-sales-chat'),
            array($this, 'render_exit_intent_enabled_field'),
            'aiy-sales-chat',
            'wpaic_behavior_section'
        );

        add_settings_field(
            'wpaic_time_trigger_enabled',
            __('Enable Time-on-Page Trigger (30s)', 'aiy-sales-chat'),
            array($this, 'render_time_trigger_enabled_field'),
            'aiy-sales-chat',
            'wpaic_behavior_section'
        );

        add_settings_field(
            'wpaic_add_to_cart_enabled',
            __('Enable "Add to Cart" Suggestions', 'aiy-sales-chat'),
            array($this, 'render_add_to_cart_enabled_field'),
            'aiy-sales-chat',
            'wpaic_behavior_section'
        );

        add_settings_field(
            'wpaic_copy_trigger_enabled',
            __('Enable "Copy Text" Trigger', 'aiy-sales-chat'),
            array($this, 'render_copy_trigger_enabled_field'),
            'aiy-sales-chat',
            'wpaic_behavior_section'
        );

        add_settings_field(
            'wpaic_copy_trigger_text',
            __('Custom Trigger Message', 'aiy-sales-chat'),
            array($this, 'render_copy_trigger_text_field'),
            'aiy-sales-chat',
            'wpaic_behavior_section'
        );
    }

    public function sanitize_location($value)
    {
        $allowed = array('all', 'shop_products', 'products', 'cart_checkout');
        return in_array($value, $allowed, true) ? $value : 'all';
    }

    public function sanitize_color($value)
    {
        $color = sanitize_hex_color($value);
        return $color ? $color : '#007bff';
    }

    public function sanitize_checkbox($value)
    {
        return ('1' === (string) $value) ? '1' : '0';
    }

    public function sanitize_trigger_text($value)
    {
        return wp_kses($value, array('b' => array(), 'strong' => array(), 'em' => array(), 'br' => array()));
    }

    public function section_info()
    {
        print esc_html__('Enter your API settings below:', 'aiy-sales-chat');
    }

    public function behavior_section_info()
    {
        print esc_html__('Configure how the chat assistant proactively engages with visitors.', 'aiy-sales-chat');
    }

    public function gemini_api_key_callback()
    {
        printf(
            '<input type="password" id="wpaic_gemini_api_key" name="wpaic_gemini_api_key" value="%s" class="regular-text" />',
            esc_attr(get_option('wpaic_gemini_api_key'))
        );
        print '<p class="description">' . sprintf(
            /* translators: %s: Google AI Studio Link */
            esc_html__('Get your free key from %s.', 'aiy-sales-chat'),
            '<a href="https://aistudio.google.com/app/apikey" target="_blank" rel="noopener noreferrer">Google AI Studio</a>'
        ) . '</p>';
    }

    public function display_location_callback()
    {
        $option = get_option('wpaic_display_location', 'all');
        ?>
        <select name="wpaic_display_location" id="wpaic_display_location">
            <option value="all" <?php selected($option, 'all'); ?>><?php esc_html_e('All Pages', 'aiy-sales-chat'); ?>
            </option>
            <option value="shop_products" <?php selected($option, 'shop_products'); ?>>
                <?php esc_html_e('Products & Shop Only', 'aiy-sales-chat'); ?>
            </option>
            <option value="products" <?php selected($option, 'products'); ?>>
                <?php esc_html_e('Single Product Pages Only', 'aiy-sales-chat'); ?>
            </option>
            <option value="cart_checkout" <?php selected($option, 'cart_checkout'); ?>>
                <?php esc_html_e('Cart & Checkout Only', 'aiy-sales-chat'); ?>
            </option>
        </select>
        <p class="description"><?php esc_html_e('Where should the chat bubble appear?', 'aiy-sales-chat'); ?></p>
        <?php
    }

    public function chat_title_callback()
    {
        printf(
            '<input type="text" id="wpaic_chat_title" name="wpaic_chat_title" value="%s" class="regular-text" placeholder="%s" />',
            esc_attr(get_option('wpaic_chat_title', 'Sales Assistant')),
            esc_attr__('Sales Assistant', 'aiy-sales-chat')
        );
    }

    public function contact_info_callback()
    {
        printf(
            '<textarea id="wpaic_contact_info" name="wpaic_contact_info" class="large-text" rows="5">%s</textarea>',
            esc_textarea(get_option('wpaic_contact_info'))
        );
        print '<p class="description">' . esc_html__('Add contact details or extra instructions for the AI here. Use bullet points or new lines.', 'aiy-sales-chat') . '</p>';
    }

    public function brand_color_callback()
    {
        printf(
            '<input type="color" id="wpaic_brand_color" name="wpaic_brand_color" value="%s" />',
            esc_attr(get_option('wpaic_brand_color', '#007bff'))
        );
    }

    public function welcome_message_callback()
    {
        printf(
            '<input type="text" id="wpaic_welcome_message" name="wpaic_welcome_message" value="%s" class="large-text" />',
            esc_attr(get_option('wpaic_welcome_message', 'Hi! How can I help you today?'))
        );
    }

    public function render_welcome_message_field()
    {
        $value = get_option('wpaic_welcome_message', 'Hi! How can I help you today?');
        echo '<textarea name="wpaic_welcome_message" rows="3" class="large-text code">' . esc_textarea($value) . '</textarea>';
    }

    public function render_bot_avatar_url_field()
    {
        $value = get_option('wpaic_bot_avatar_url', '');
        echo '<input type="text" name="wpaic_bot_avatar_url" value="' . esc_attr($value) . '" class="large-text code" placeholder="https://example.com/my-avatar.png">';
        echo '<p class="description">' . esc_html__('Enter the full URL of your assistant\'s avatar image.', 'aiy-sales-chat') . '</p>';
    }

    public function render_copy_trigger_enabled_field()
    {
        $value = get_option('wpaic_copy_trigger_enabled', '1');
        echo '<input type="hidden" name="wpaic_copy_trigger_enabled" value="0" />';
        echo '<input type="checkbox" name="wpaic_copy_trigger_enabled" value="1" ' . esc_attr(checked(1, $value, false)) . ' /> ' . esc_html__('Activate sales trigger when user copies text', 'aiy-sales-chat');
    }

    public function render_exit_intent_enabled_field()
    {
        $value = get_option('wpaic_exit_intent_enabled', '0');
        echo '<input type="hidden" name="wpaic_exit_intent_enabled" value="0" />';
        echo '<input type="checkbox" name="wpaic_exit_intent_enabled" value="1" ' . esc_attr(checked(1, $value, false)) . ' /> ' . esc_html__('Activate trigger when mouse leaves window (Desktop)', 'aiy-sales-chat');
    }

    public function render_time_trigger_enabled_field()
    {
        $value = get_option('wpaic_time_trigger_enabled', '0');
        echo '<input type="hidden" name="wpaic_time_trigger_enabled" value="0" />';
        echo '<input type="checkbox" name="wpaic_time_trigger_enabled" value="1" ' . esc_attr(checked(1, $value, false)) . ' /> ' . esc_html__('Activate trigger after 30 seconds of inactivity', 'aiy-sales-chat');
    }

    public function render_add_to_cart_enabled_field()
    {
        $value = get_option('wpaic_add_to_cart_enabled', '0');
        echo '<input type="hidden" name="wpaic_add_to_cart_enabled" value="0" />';
        echo '<input type="checkbox" name="wpaic_add_to_cart_enabled" value="1" ' . esc_attr(checked(1, $value, false)) . ' /> ' . esc_html__('Allow AI to suggest "Add to Cart" buttons', 'aiy-sales-chat');
    }

    public function render_copy_trigger_text_field()
    {
        $default = "I noticed you copied the text. Are you comparing <b>{product_name}</b>? Let's chat about the best deal right here!";
        $value = get_option('wpaic_copy_trigger_text', $default);
        echo '<textarea name="wpaic_copy_trigger_text" rows="3" class="large-text code">' . esc_textarea($value) . '</textarea>';
        echo '<p class="description">' . sprintf(
            /* translators: %s: placeholder code */
            esc_html__('Use %s as a placeholder for the product title.', 'aiy-sales-chat'),
            '<code>{product_name}</code>'
        ) . '</p>';
    }

    public function render_show_credit_field()
    {
        $value = get_option('wpaic_show_credit', '0');
        echo '<input type="hidden" name="wpaic_show_credit" value="0" />';
        echo '<label><input type="checkbox" name="wpaic_show_credit" value="1" ' . esc_attr(checked('1', $value, false)) . ' /> ' . esc_html__('Show a small "Powered by Bekero" link under the chat (off by default)', 'aiy-sales-chat') . '</label>';
    }

    public function footer_text_callback()
    {
        $value = get_option('wpaic_footer_text', '');
        echo '<textarea name="wpaic_footer_text" rows="2" class="large-text code">' . esc_textarea($value) . '</textarea>';
        echo '<p class="description">' . esc_html__('Text to display at the bottom of the chat widget.', 'aiy-sales-chat') . '</p>';
    }
}
