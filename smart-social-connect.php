<?php
/*
Plugin Name: Smart Social Connect
Plugin URI: https://github.com/Shekhar0109/smart-social-connect
Description: Floating WhatsApp Chat with Smart Business Hours, Page Targeting, Analytics, Color Customizer, Auto Messages and modern UI.
Version: 1.8.0
Author: Shashank Shekhar
Author URI: https://github.com/Shekhar0109
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Text Domain: smart-social-connect
Requires at least: 5.0
Tested up to: 6.9
Requires PHP: 7.2
*/

if (!defined('ABSPATH')) exit;

/* =====================================
   ENQUEUE CSS & JS
===================================== */
function swb_enqueue_assets() {

    wp_enqueue_style(
        'swb-style',
        plugin_dir_url(__FILE__) . 'assets/style.css',
        array(),
        '1.8'
    );

    wp_enqueue_script(
        'swb-script',
        plugin_dir_url(__FILE__) . 'assets/script.js',
        array(),
        '1.8',
        true
    );
}
add_action('wp_enqueue_scripts', 'swb_enqueue_assets');


/* =====================================
   RENDER WIDGET
===================================== */
function swb_render_widget() {

    /* DISPLAY TARGETING */
    $display_mode = get_option('swb_display_mode', 'entire');
    if ($display_mode === 'homepage' && !is_front_page()) return;
    if ($display_mode === 'posts' && !is_single()) return;
    if ($display_mode === 'pages' && !is_page()) return;

    /* DEVICE VISIBILITY */
    $device_visibility = get_option('swb_device_visibility','all');

    if ($device_visibility === 'hide') return;

    if ($device_visibility === 'mobile' && !wp_is_mobile()) return;

    if ($device_visibility === 'desktop' && wp_is_mobile()) return;

    /* BASIC SETTINGS */
    $business_name   = get_option('swb_business_name', 'Business Support');
    $status_text     = get_option('swb_status_text', 'Online');
    $welcome_message = get_option('swb_welcome_message', 'Hi there! 👋 How can we help you today?');
    $profile_photo = get_option('swb_profile_photo');
    $label_text    = get_option('swb_label_text');
    /* APPEARANCE SETTINGS */
    $font_family   = get_option('swb_font_family','inherit');
    $font_size     = get_option('swb_font_size','14px');
    $layout        = get_option('swb_button_layout','bubble');
    $cta_text      = get_option('swb_cta_text','');
    $position      = get_option('swb_button_position','bottom-right');
    $animation     = get_option('swb_button_animation','none');
    $delay         = get_option('swb_animation_delay','0');
    $enable_notif  = get_option('swb_enable_notification');
    $notif_text    = get_option('swb_notification_text','1');
    $custom_icon   = get_option('swb_custom_icon');

    /* =====================================
    BUSINESS HOURS (Advanced Version)
    ===================================== */

    $enable_hours   = get_option('swb_enable_hours');
    $open_time      = get_option('swb_open_time', '09:00');
    $close_time     = get_option('swb_close_time', '18:00');
    $offline_msg    = get_option('swb_offline_message', 'We are currently offline.');
    $timezone       = get_option('swb_timezone', get_option('timezone_string'));
    $available_days = (array) get_option('swb_available_days', array());

    $is_online = true;

    if ($enable_hours) {

        // Set timezone safely
        if (!empty($timezone)) {
            try {
                $current_datetime = new DateTime('now', new DateTimeZone($timezone));
            } catch (Exception $e) {
                $current_datetime = new DateTime('now');
            }
        } else {
            $current_datetime = new DateTime('now');
        }

        $current_day  = strtolower($current_datetime->format('l')); // monday, tuesday...
        $current_time = $current_datetime->format('H:i');

        /* ===============================
        CHECK AVAILABLE DAY
        =============================== */

        if (!empty($available_days)) {
            if (!in_array($current_day, $available_days)) {
                $is_online = false;
            }
        }

        /* ===============================
        CHECK TIME RANGE
        =============================== */

        if ($is_online) {

            list($ch, $cm) = explode(':', $current_time);
            list($oh, $om) = explode(':', $open_time);
            list($clh, $clm) = explode(':', $close_time);

            $current_minutes = ($ch * 60) + $cm;
            $open_minutes    = ($oh * 60) + $om;
            $close_minutes   = ($clh * 60) + $clm;

            if ($open_minutes < $close_minutes) {
                // Normal schedule (09:00 → 18:00)
                if ($current_minutes < $open_minutes || $current_minutes > $close_minutes) {
                    $is_online = false;
                }
            } else {
                // Overnight schedule (22:00 → 06:00)
                if ($current_minutes > $close_minutes && $current_minutes < $open_minutes) {
                    $is_online = false;
                }
            }
        }
    }

    /* ===============================
    FINAL STATUS
    =============================== */

    $display_status  = $is_online ? $status_text : 'Offline';
    $display_message = $is_online ? $welcome_message : $offline_msg;

    /* COLORS */
    $button_color    = get_option('swb_button_color', '#25D366');
    $header_color    = get_option('swb_header_color', '#075E54');
    $faq_hover_color = get_option('swb_faq_hover_color', '#25D366');

    /* FAQ */
    $faqs = [
        get_option('swb_faq_1', ''),
        get_option('swb_faq_2', ''),
        get_option('swb_faq_3', ''),
        get_option('swb_faq_4', ''),
    ];

    /* AUTO MESSAGE */
    $enable_auto = get_option('swb_enable_auto_message');
    $template = get_option('swb_auto_message_template', '');

    if ($enable_auto && !empty($template)) {

    $page_title = is_singular() ? get_the_title() : get_bloginfo('name');
    $site_name  = get_bloginfo('name');
    $current_url = home_url(add_query_arg([], $_SERVER['REQUEST_URI']));

    $replacements = array(
        '{page_title}'  => $page_title,
        '{site_name}'   => $site_name,
        '{current_url}' => $current_url
    );

    $template = strtr($template, $replacements);
  }
?>

<div class="whatsapp-widget <?php echo esc_attr($position); ?>">

    <button 
        class="whatsapp-button <?php echo esc_attr($animation); ?> layout-<?php echo esc_attr($layout); ?>"
        style="animation-delay:<?php echo esc_attr($delay); ?>s;"
        id="whatsappButton"
    >

        <?php
        /* ==========================
           BUTTON ICON LOGIC
        ========================== */

        if (get_option('swb_enable_custom_icon') && !empty($custom_icon)) :
        ?>
            <img src="<?php echo esc_url($custom_icon); ?>" 
                 alt="WhatsApp"
                 style="width:26px;height:26px;">
        <?php
        else :
        ?>
            <svg viewBox="0 0 32 32" width="26" height="26" fill="#fff">
                <path d="M16 .4C7.4.4.4 7.4.4 16c0 2.8.7 5.5 2.1 7.9L.3 31.7l8-2.1c2.3 1.3 4.9 2 7.7 2 8.6 0 15.6-7 15.6-15.6S24.6.4 16 .4zm0 28.7c-2.5 0-4.9-.7-7-2l-.5-.3-4.7 1.2 1.2-4.6-.3-.5c-1.3-2.1-2-4.5-2-7C2.7 8.1 8.1 2.7 16 2.7S29.3 8.1 29.3 16 23.9 29.1 16 29.1zm7.6-10.8c-.4-.2-2.3-1.1-2.7-1.3-.4-.2-.7-.2-1 .2s-1.1 1.3-1.3 1.5c-.2.2-.4.3-.8.1-2.4-1.2-4-2.1-5.6-4.7-.4-.7.4-.6 1.1-2 .1-.2 0-.5-.1-.7-.1-.2-1-2.4-1.4-3.2-.4-.9-.8-.8-1-.8h-.9c-.3 0-.7.1-1 .5s-1.4 1.3-1.4 3.2 1.4 3.7 1.6 4c.2.3 2.8 4.3 6.8 6 .9.4 1.6.6 2.1.8.9.3 1.7.3 2.3.2.7-.1 2.3-.9 2.6-1.8.3-.9.3-1.6.2-1.8-.1-.2-.3-.3-.7-.5z"/>
            </svg>
        <?php endif; ?>


        <?php
        /* ==========================
        CTA INSIDE BUTTON
        ========================== */
        if (!empty($cta_text) && get_option('swb_cta_position','inside') === 'inside') :
        ?>
            <?php echo esc_html(get_option( 'swb_cta_text')); ?>
                
            </span>
        <?php endif; ?>


        <?php
        /* ==========================
           NOTIFICATION BUBBLE
        ========================== */
        if ($enable_notif) :
        ?>
            <span class="swb-notification">
                <?php echo esc_html($notif_text); ?>
            </span>
        <?php endif; ?>

    </button>

    <?php if (!empty($cta_text) && get_option('swb_cta_position') === 'outside') : ?>
    <div class="swb-cta-outside">
        <?php echo esc_html($cta_text); ?>
    </div>
    <?php endif; ?>

    <div class="chat-box" id="chatBox">
        <div class="chat-header">
            <div class="avatar">
            <?php if (!empty($profile_photo)) : ?>
                <img src="<?php echo esc_url($profile_photo); ?>" style="width:40px;height:40px;border-radius:50%;">
            <?php else : ?>
                <?php echo esc_html(substr($business_name, 0, 1)); ?>
            <?php endif; ?>
            </div>            
            <div class="header-info">
                <h3><?php echo esc_html($business_name); ?></h3>
                <?php if (!empty($label_text)) : ?>
                    <div class="label-text"><?php echo esc_html($label_text); ?></div>
                <?php endif; ?>
                <div class="status">
                    <div class="status-dot <?php echo $is_online ? 'online' : 'offline'; ?>"></div>
                    <?php echo esc_html($display_status); ?>
                </div>
            </div>
            <button class="close-btn" id="closeBtn">×</button>
        </div>

        <div class="chat-body">
            <div class="welcome-message"><?php echo esc_html($display_message); ?></div>

            <div class="faq-buttons">
                <?php foreach ($faqs as $faq) : ?>
                    <?php if (!empty($faq)) : ?>
                        <button class="faq-btn" data-message="<?php echo esc_attr($faq); ?>">
                            <?php echo esc_html($faq); ?>
                        </button>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>

            <div class="message-input-container">
                <input type="text" class="message-input" id="messageInput" placeholder="Type your message...">
                <button class="send-btn" id="sendBtn" disabled>➤</button>
            </div>
        </div>
    </div>
</div>

<style>

/* Dynamic Colors */
.whatsapp-button {
    background: <?php echo esc_attr($button_color); ?> !important;
}

.chat-header { 
    background: <?php echo esc_attr($header_color); ?>; 
}

.faq-btn:hover {
    background: <?php echo esc_attr($faq_hover_color); ?>;
    border-color: <?php echo esc_attr($faq_hover_color); ?>;
    color: #fff;
}

/* Dynamic Font Settings */
.whatsapp-widget,
.whatsapp-widget * {
    font-family: <?php echo esc_attr($font_family); ?> !important;
    font-size: <?php echo esc_attr($font_size); ?> !important;
}

/* ===============================
   POSITION CONTROLS (FINAL STABLE)
=============================== */

.whatsapp-widget {
    position: fixed;
    z-index: 9999;
    display: flex;
    flex-direction: column;
    align-items: flex-end;
}

/* Bottom Right */
.whatsapp-widget.bottom-right {
    right: 20px;
    bottom: 20px;
}

/* Bottom Left */
.whatsapp-widget.bottom-left {
    left: 20px;
    bottom: 20px;
    align-items: flex-start;
}

/* Middle Right */
.whatsapp-widget.middle-right {
    right: 20px;
    top: 50%;
    transform: translateY(-50%);
}

/* Middle Left */
.whatsapp-widget.middle-left {
    left: 20px;
    top: 50%;
    transform: translateY(-50%);
    align-items: flex-start;
}

/* Ensure chat box positions correctly */
.whatsapp-widget.middle-right .chat-box,
.whatsapp-widget.middle-left .chat-box {
    bottom: auto;
    top: 70px;
}


/* ===============================
   NOTIFICATION BUBBLE (PERFECT CIRCLE)
=============================== */

.whatsapp-button {
    position: relative;
}

.swb-notification {
    position:absolute;
    top:-6px;
    right:-6px;
    width:18px;
    height:18px;
    background:#ff2d2d;
    color:#fff;
    font-size:10px;
    border-radius:50%;
    display:flex;
    align-items:center;
    justify-content:center;
    font-weight:600;
    animation: swb-pulse 1.5s infinite;
}

/* Notification Pulse Animation */
@keyframes swb-notification-pulse {
  0% {
    box-shadow: 0 0 0 0 rgba(255, 0, 0, 0.7); /* Change color to fit theme */
    transform: scale(0.95);
  }
  70% {
    box-shadow: 0 0 0 10px rgba(0, 150, 255, 0); /* Expands ring to fade */
    transform: scale(1);
  }
  100% {
    box-shadow: 0 0 0 0 rgba(0, 150, 255, 0);
    transform: scale(0.95);
  }
}

.swb-notification {
    /* Add this to ensure it's a circle */
    border-radius: 50%;
    /* Keep existing animation */
    animation: swb-notification-pulse 2s ease-in-out infinite;
    /* Optional: add background color to see it better */
    background-color: rgb(255, 0, 0);
}

</style>

<script>
var swbData = {
    phone: "<?php echo esc_js(get_option('swb_phone_number','')); ?>",
    ajaxurl: "<?php echo esc_url(admin_url('admin-ajax.php')); ?>",
    isOnline: "<?php echo $is_online ? '1' : '0'; ?>",
    autoMessage: "<?php echo esc_js($template); ?>",
    autoEnabled: "<?php echo $enable_auto ? '1' : '0'; ?>"
};
</script>

<?php
}
add_action('wp_footer', 'swb_render_widget');


/* =====================================
   ANALYTICS TRACKING
===================================== */
function swb_track_event() {

    if (!isset($_POST['type'])) {
    wp_die('Invalid request');
    }

    $type = sanitize_text_field($_POST['type']);

    if ($type === 'open')
        update_option('swb_total_opens', intval(get_option('swb_total_opens')) + 1);

    if ($type === 'click')
        update_option('swb_total_clicks', intval(get_option('swb_total_clicks')) + 1);

    if ($type === 'faq')
        update_option('swb_total_faq_clicks', intval(get_option('swb_total_faq_clicks')) + 1);

    wp_die();
}
add_action('wp_ajax_swb_track_event', 'swb_track_event');
add_action('wp_ajax_nopriv_swb_track_event', 'swb_track_event');


/* =====================================
   RESET ANALYTICS
===================================== */
function swb_reset_analytics() {

    if (!current_user_can('manage_options')) return;

    if (!isset($_POST['swb_reset_nonce']) || 
        !wp_verify_nonce($_POST['swb_reset_nonce'], 'swb_reset_analytics')) {
        return;
    }

    update_option('swb_total_opens', 0);
    update_option('swb_total_clicks', 0);
    update_option('swb_total_faq_clicks', 0);

    add_settings_error('swb_messages','swb_reset','Analytics reset successfully.','updated');
}
add_action('admin_init', 'swb_reset_analytics');


/* =====================================
   REGISTER SETTINGS
===================================== */
function swb_register_settings() {

    // GENERAL TAB
    register_setting('swb_general_group', 'swb_phone_number');
    register_setting('swb_general_group', 'swb_display_mode');
    register_setting('swb_general_group', 'swb_business_name');
    register_setting('swb_general_group', 'swb_status_text');
    register_setting('swb_general_group', 'swb_welcome_message');
    register_setting('swb_general_group', 'swb_profile_photo');
    register_setting('swb_general_group', 'swb_label_text');
    register_setting('swb_general_group', 'swb_device_visibility');

    // AUTO MESSAGE TAB
    register_setting('swb_auto_group', 'swb_enable_auto_message');
    register_setting('swb_auto_group', 'swb_auto_message_template');

    // BUSINESS HOURS TAB
    register_setting('swb_business_group', 'swb_enable_hours');
    register_setting('swb_business_group', 'swb_open_time');
    register_setting('swb_business_group', 'swb_close_time');
    register_setting('swb_business_group', 'swb_offline_message');
    register_setting('swb_business_group', 'swb_timezone');
    register_setting('swb_business_group', 'swb_available_days');
    
    // FAQ TAB
    register_setting('swb_faq_group', 'swb_faq_1');
    register_setting('swb_faq_group', 'swb_faq_2');
    register_setting('swb_faq_group', 'swb_faq_3');
    register_setting('swb_faq_group', 'swb_faq_4');

    // APPEARANCE TAB
    register_setting('swb_appearance_group', 'swb_button_color');
    register_setting('swb_appearance_group', 'swb_header_color');
    register_setting('swb_appearance_group', 'swb_faq_hover_color');

    register_setting('swb_appearance_group', 'swb_font_family');
    register_setting('swb_appearance_group', 'swb_font_size');
    register_setting('swb_appearance_group', 'swb_button_layout');
    register_setting('swb_appearance_group', 'swb_enable_custom_icon');
    register_setting('swb_appearance_group', 'swb_custom_icon');
    register_setting('swb_appearance_group', 'swb_cta_text');
    register_setting('swb_appearance_group', 'swb_cta_position');
    register_setting('swb_appearance_group', 'swb_button_position');
    register_setting('swb_appearance_group', 'swb_button_animation');
    register_setting('swb_appearance_group', 'swb_animation_delay');
    register_setting('swb_appearance_group', 'swb_enable_notification');
    register_setting('swb_appearance_group', 'swb_notification_text');

}
add_action('admin_init', 'swb_register_settings');


/* =====================================
   ADMIN PAGE (TAB STRUCTURE)
===================================== */
function swb_settings_page() {

$current_tab = isset($_GET['tab']) ? sanitize_text_field($_GET['tab']) : 'dashboard';

?>
<div class="wrap">
<h1>Smart Social Connect</h1>

<h2 class="nav-tab-wrapper">
    <a href="?page=swb-settings&tab=dashboard" class="nav-tab <?php echo $current_tab == 'dashboard' ? 'nav-tab-active' : ''; ?>">Dashboard</a>
    <a href="?page=swb-settings&tab=general" class="nav-tab <?php echo $current_tab == 'general' ? 'nav-tab-active' : ''; ?>">General</a>
    <a href="?page=swb-settings&tab=auto" class="nav-tab <?php echo $current_tab == 'auto' ? 'nav-tab-active' : ''; ?>">Auto Message</a>
    <a href="?page=swb-settings&tab=business" class="nav-tab <?php echo $current_tab == 'business' ? 'nav-tab-active' : ''; ?>">Business Hours</a>
    <a href="?page=swb-settings&tab=faq" class="nav-tab <?php echo $current_tab == 'faq' ? 'nav-tab-active' : ''; ?>">FAQ</a>
    <a href="?page=swb-settings&tab=appearance" class="nav-tab <?php echo $current_tab == 'appearance' ? 'nav-tab-active' : ''; ?>">Appearance</a>
    <a href="?page=swb-settings&tab=analytics" class="nav-tab <?php echo $current_tab == 'analytics' ? 'nav-tab-active' : ''; ?>">Analytics</a>
</h2>

<?php
switch ($current_tab) {

    case 'general':
        swb_tab_general();
        break;

    case 'auto':
        swb_tab_auto();
        break;

    case 'business':
        swb_tab_business();
        break;

    case 'faq':
        swb_tab_faq();
        break;

    case 'appearance':
        swb_tab_appearance();
        break;

    case 'analytics':
        swb_tab_analytics();
        break;

    default:
        swb_tab_dashboard();
        break;
}
?>

</div>
<?php
}



function swb_tab_dashboard() {

$image_url = plugin_dir_url(__FILE__) . 'assets/welcome-preview.png';

?>

<div style="max-width:1000px;">

<h1>Welcome to Smart Social Connect 🚀</h1>

<p style="font-size:15px; color:#555;">
Thank you for using <strong>Smart Social Connect</strong>.  
This plugin helps you connect instantly with your visitors using WhatsApp chat.
</p>

<hr>

<h2>✨ Free Features</h2>

<ul style="list-style:disc; padding-left:20px; line-height:1.8;">
<li>Floating WhatsApp Button</li>
<li>Custom Colors & Appearance</li>
<li>Business Hours Control</li>
<li>Auto Messages with Tokens</li>
<li>Button Position Options</li>
<li>CTA Text Customization</li>
<li>Basic Animation Effects</li>
<li>Notification Bubble</li>
</ul>

<hr>

<h2>🔥 Premium Features (Coming Soon)</h2>

<ul style="list-style:disc; padding-left:20px; line-height:1.8;">
<li><strong>White Label Mode</strong> – Remove powered by branding</li>
<li><strong>Multi-Agent Support</strong> – Add multiple team members</li>
<li><strong>WooCommerce Integration</strong> – Product page chat buttons</li>
<li><strong>Trigger Options</strong> – Delay, Scroll & Exit intent triggers</li>
<li><strong>Google Analytics Integration</strong> – Track chat clicks</li>
<li><strong>Advanced Page Targeting</strong> – Show on specific pages</li>
<li><strong>Multi-Channel Support</strong> – WhatsApp, Messenger & more</li>
<li><strong>Webhook / CRM Integration</strong> – Connect to external tools</li>
</ul>

<p style="color:#777;">
We are actively working on these features. Stay tuned for upcoming updates!
</p>

<hr>

<h2>📸 Preview</h2>

<img src="<?php echo esc_url($image_url); ?>" 
     style="width:500px; max-width:100%; border-radius:12px; 
     box-shadow:0 10px 25px rgba(0,0,0,0.08); display:block; margin-top:15px;">

<hr style="margin-top:40px;">

<div style="margin-top:20px;">

<a href="https://buymeacoffee.com/shekhar0109" target="_blank" 
   class="button button-primary" 
   style="margin-right:10px;">
   ☕ Support This Plugin
</a>

<button id="swb-feedback-btn" class="button">
   💬 Send Feedback
</button>

</div>

<div id="swb-feedback-form" style="display:none; margin-top:20px; background:#fff; padding:20px; border-radius:10px; box-shadow:0 5px 15px rgba(0,0,0,0.05);">

<form method="post" action="<?php echo admin_url('admin-post.php'); ?>">
<input type="hidden" name="action" value="swb_send_feedback">

<textarea name="swb_feedback_message" 
          rows="4" 
          style="width:100%; margin-bottom:10px;" 
          placeholder="Write your feedback or report an issue..." required></textarea>

<input type="email" name="swb_feedback_email" 
       placeholder="Your email (optional)" 
       style="width:100%; margin-bottom:10px;">

<button type="submit" class="button button-primary">Submit Feedback</button>

</form>

</div>

</div>

<script>
document.getElementById('swb-feedback-btn').addEventListener('click', function(){
    var form = document.getElementById('swb-feedback-form');
    form.style.display = form.style.display === 'none' ? 'block' : 'none';
});
</script>

<?php
}



function swb_tab_general() {

$profile_photo = get_option('swb_profile_photo');
$label_text    = get_option('swb_label_text', 'Support');

?>
<form method="post" action="options.php">
<?php settings_fields('swb_general_group'); ?>

<table class="form-table">

<tr>
    <th>WhatsApp Number</th>
    <td>
        <input type="text" name="swb_phone_number"
        value="<?php echo esc_attr(get_option('swb_phone_number')); ?>"
        class="regular-text">
    </td>
</tr>

<tr>
    <th>Display On</th>
    <td>
        <?php $mode = get_option('swb_display_mode','entire'); ?>
        <select name="swb_display_mode">
            <option value="entire" <?php selected($mode,'entire'); ?>>Entire Website</option>
            <option value="homepage" <?php selected($mode,'homepage'); ?>>Homepage Only</option>
            <option value="posts" <?php selected($mode,'posts'); ?>>Posts Only</option>
            <option value="pages" <?php selected($mode,'pages'); ?>>Pages Only</option>
        </select>
    </td>
</tr>

<tr>
    <th>Business Name</th>
    <td>
        <input type="text" name="swb_business_name"
        value="<?php echo esc_attr(get_option('swb_business_name')); ?>"
        class="regular-text">
    </td>
</tr>

<tr>
    <th>Label</th>
    <td>
        <input type="text" name="swb_label_text"
        value="<?php echo esc_attr($label_text); ?>"
        class="regular-text">
        <p><small>Example: Support, Customer Care, Sales Team</small></p>
    </td>
</tr>

<tr>
    <th>Status Text</th>
    <td>
        <input type="text" name="swb_status_text"
        value="<?php echo esc_attr(get_option('swb_status_text')); ?>"
        class="regular-text">
    </td>
</tr>

<tr>
    <th>Profile Photo</th>
    <td>
        <input type="hidden" id="swb_profile_photo" name="swb_profile_photo"
        value="<?php echo esc_attr($profile_photo); ?>">

        <img id="swb_profile_preview"
             src="<?php echo esc_url($profile_photo); ?>"
             style="max-width:80px; display:block; margin-bottom:10px; <?php echo empty($profile_photo) ? 'display:none;' : ''; ?>">

        <button type="button" class="button" id="swb_upload_btn">Upload Image</button>
        <button type="button" class="button" id="swb_remove_btn">Remove</button>

        <p><small>Upload profile avatar for chat header.</small></p>
    </td>
</tr>

<tr>
    <th>Device Visibility</th>
    <td>
        <?php $device = get_option('swb_device_visibility','all'); ?>
        <select name="swb_device_visibility">
            <option value="hide" <?php selected($device,'hide'); ?>>Hide in All Devices</option>
            <option value="all" <?php selected($device,'all'); ?>>Show in All Devices</option>
            <option value="mobile" <?php selected($device,'mobile'); ?>>Show in Mobile Only</option>
            <option value="desktop" <?php selected($device,'desktop'); ?>>Show in Desktop Only</option>
        </select>
    </td>
</tr>

<tr>
    <th>Welcome Message</th>
    <td>
        <textarea name="swb_welcome_message"
        class="large-text"><?php echo esc_textarea(get_option('swb_welcome_message')); ?></textarea>
    </td>
</tr>

</table>

<?php submit_button(); ?>
</form>

<script>
jQuery(document).ready(function($){

    /* ==========================
       PROFILE PHOTO UPLOADER
    ========================== */

    var mediaUploader;

    $('#swb_upload_btn').click(function(e) {
        e.preventDefault();

        if (mediaUploader) {
            mediaUploader.open();
            return;
        }

        mediaUploader = wp.media({
            title: 'Select Profile Image',
            button: { text: 'Use this image' },
            multiple: false
        });

        mediaUploader.on('select', function() {
            var attachment = mediaUploader.state().get('selection').first().toJSON();
            $('#swb_profile_photo').val(attachment.url);
            $('#swb_profile_preview').attr('src', attachment.url).show();
        });

        mediaUploader.open();
    });

    $('#swb_remove_btn').click(function(){
        $('#swb_profile_photo').val('');
        $('#swb_profile_preview').hide();
    });


    /* ==========================
       CUSTOM ICON UPLOADER
    ========================== */

    var iconUploader;

    $('#swb_upload_icon_btn').click(function(e){
        e.preventDefault();

        if(iconUploader){
            iconUploader.open();
            return;
        }

        iconUploader = wp.media({
            title: 'Select Icon',
            button: { text: 'Use Icon' },
            multiple: false
        });

        iconUploader.on('select', function(){
            var attachment = iconUploader.state().get('selection').first().toJSON();
            $('#swb_custom_icon').val(attachment.url);
            $('#swb_icon_preview').attr('src', attachment.url).show();
        });

        iconUploader.open();
    });

    $('#swb_remove_icon_btn').click(function(){
        $('#swb_custom_icon').val('');
        $('#swb_icon_preview').hide();
    });

});
</script>

<?php
}


function swb_tab_auto() {
?>
<form method="post" action="options.php">
<?php settings_fields('swb_auto_group'); ?>

<table class="form-table">

<tr>
    <th>Enable Auto Message</th>
    <td>
        <input type="hidden" name="swb_enable_auto_message" value="0">
        <input type="checkbox" name="swb_enable_auto_message" value="1"
        <?php checked(1, get_option('swb_enable_auto_message')); ?>>
        Enable pre-filled WhatsApp message
    </td>
</tr>

<tr>
    <th>Auto Message Template</th>
    <td>
        <textarea name="swb_auto_message_template"
        class="large-text"
        rows="4"><?php echo esc_textarea(get_option('swb_auto_message_template','Hi, I am contacting from {page_title}')); ?></textarea>

        <p style="margin-top:8px;">
            <strong>Available placeholders:</strong><br>
            <code>{page_title}</code><br>
            <code>{site_name}</code><br>
            <code>{current_url}</code>
        </p>
    </td>
</tr>

</table>

<?php submit_button(); ?>
</form>
<?php
}


function swb_tab_business() {

$selected_days = (array) get_option('swb_available_days', array());
$timezone = get_option('swb_timezone', get_option('timezone_string'));

$days = array(
    'monday'    => 'Monday',
    'tuesday'   => 'Tuesday',
    'wednesday' => 'Wednesday',
    'thursday'  => 'Thursday',
    'friday'    => 'Friday',
    'saturday'  => 'Saturday',
    'sunday'    => 'Sunday'
);
?>
<form method="post" action="options.php">
<?php settings_fields('swb_business_group'); ?>

<table class="form-table">

<tr>
    <th>Enable Business Hours</th>
    <td>
        <input type="hidden" name="swb_enable_hours" value="0">
        <input type="checkbox" name="swb_enable_hours" value="1"
        <?php checked(1, get_option('swb_enable_hours')); ?>>
        Enable smart hours
    </td>
</tr>

<tr>
    <th>Time Zone</th>
    <td>
        <select name="swb_timezone">
            <?php
            foreach (timezone_identifiers_list() as $tz) {
                echo '<option value="' . esc_attr($tz) . '" ' .
                     selected($timezone, $tz, false) . '>' .
                     esc_html($tz) .
                     '</option>';
            }
            ?>
        </select>
        <p><small>Select your business time zone.</small></p>
    </td>
</tr>

<tr>
    <th>Available Days</th>
    <td>
        <?php foreach ($days as $key => $label) : ?>
            <label style="display:block; margin-bottom:5px;">
                <input type="checkbox"
                       name="swb_available_days[]"
                       value="<?php echo esc_attr($key); ?>"
                       <?php checked(in_array($key, $selected_days)); ?>>
                <?php echo esc_html($label); ?>
            </label>
        <?php endforeach; ?>
        <p><small>Select working days.</small></p>
    </td>
</tr>

<tr>
    <th>Opening Time</th>
    <td>
        <input type="time" name="swb_open_time"
        value="<?php echo esc_attr(get_option('swb_open_time')); ?>">
    </td>
</tr>

<tr>
    <th>Closing Time</th>
    <td>
        <input type="time" name="swb_close_time"
        value="<?php echo esc_attr(get_option('swb_close_time')); ?>">
    </td>
</tr>

<tr>
    <th>Offline Message</th>
    <td>
        <textarea name="swb_offline_message"
        class="large-text"><?php echo esc_textarea(get_option('swb_offline_message')); ?></textarea>
    </td>
</tr>

</table>

<?php submit_button(); ?>
</form>
<?php
}



function swb_tab_faq() {
?>
<form method="post" action="options.php">
<?php settings_fields('swb_faq_group'); ?>

<table class="form-table">

<tr><th>FAQ 1</th><td><input type="text" name="swb_faq_1"
value="<?php echo esc_attr(get_option('swb_faq_1')); ?>"
class="regular-text"></td></tr>

<tr><th>FAQ 2</th><td><input type="text" name="swb_faq_2"
value="<?php echo esc_attr(get_option('swb_faq_2')); ?>"
class="regular-text"></td></tr>

<tr><th>FAQ 3</th><td><input type="text" name="swb_faq_3"
value="<?php echo esc_attr(get_option('swb_faq_3')); ?>"
class="regular-text"></td></tr>

<tr><th>FAQ 4</th><td><input type="text" name="swb_faq_4"
value="<?php echo esc_attr(get_option('swb_faq_4')); ?>"
class="regular-text"></td></tr>

</table>

<?php submit_button(); ?>
</form>
<?php
}



function swb_tab_appearance() {
?>
<form method="post" action="options.php">
<?php settings_fields('swb_appearance_group'); ?>

<table class="form-table">

<tr>
    <th>Button Color</th>
    <td>
        <input type="text"
        name="swb_button_color"
        value="<?php echo esc_attr(get_option('swb_button_color','#25D366')); ?>"
        class="swb-color-field">
    </td>
</tr>

<tr>
    <th>Header Color</th>
    <td>
        <input type="text"
        name="swb_header_color"
        value="<?php echo esc_attr(get_option('swb_header_color','#075E54')); ?>"
        class="swb-color-field">
    </td>
</tr>

<tr>
    <th>FAQ Hover Color</th>
    <td>
        <input type="text"
        name="swb_faq_hover_color"
        value="<?php echo esc_attr(get_option('swb_faq_hover_color','#25D366')); ?>"
        class="swb-color-field">
    </td>
</tr>

<tr><th>Font Family</th>
<td>
<select name="swb_font_family">
<?php $font = get_option('swb_font_family','inherit'); ?>
<option value="inherit" <?php selected($font,'inherit'); ?>>Default</option>
<option value="Arial" <?php selected($font,'Arial'); ?>>Arial</option>
<option value="Helvetica" <?php selected($font,'Helvetica'); ?>>Helvetica</option>
<option value="Poppins" <?php selected($font,'Poppins'); ?>>Poppins</option>
<option value="Roboto" <?php selected($font,'Roboto'); ?>>Roboto</option>
<option value="Montserrat" <?php selected($font,'Montserrat'); ?>>Montserrat</option>
</select>
</td></tr>

<tr><th>Font Size</th>
<td>
<select name="swb_font_size">
<?php $size = get_option('swb_font_size','14px'); ?>
<option value="12px" <?php selected($size,'12px'); ?>>Small</option>
<option value="14px" <?php selected($size,'14px'); ?>>Normal</option>
<option value="16px" <?php selected($size,'16px'); ?>>Medium</option>
<option value="18px" <?php selected($size,'18px'); ?>>Large</option>
<option value="20px" <?php selected($size,'20px'); ?>>Extra Large</option>
</select>
</td></tr>

<tr><th>Button Layout</th>
<td>
<?php $layout = get_option('swb_button_layout','bubble'); ?>
<select name="swb_button_layout">
<option value="bubble" <?php selected($layout,'bubble'); ?>>Bubble (Default)</option>
<option value="rectangle" <?php selected($layout,'rectangle'); ?>>Rectangle Box</option>
<option value="rounded" <?php selected($layout,'rounded'); ?>>Rounded Rectangle</option>
</select>
</td></tr>

<tr>
<th>Enable Custom Icon</th>
<td>
<input type="hidden" name="swb_enable_custom_icon" value="0">
<input type="checkbox" name="swb_enable_custom_icon" value="1"
<?php checked(1,get_option('swb_enable_custom_icon')); ?>>
Use uploaded custom icon instead of default icon
</td>
</tr>

<tr id="swb_icon_row" 
    style="<?php echo get_option('swb_enable_custom_icon') ? '' : 'display:none;'; ?>">
    <th>Custom Icon</th>
    <td>
        <input type="hidden" id="swb_custom_icon" name="swb_custom_icon"
        value="<?php echo esc_attr(get_option('swb_custom_icon')); ?>">

        <img id="swb_icon_preview"
             src="<?php echo esc_url(get_option('swb_custom_icon')); ?>"
             style="max-width:60px; margin-bottom:10px; <?php echo empty(get_option('swb_custom_icon')) ? 'display:none;' : ''; ?>">

        <button type="button" class="button" id="swb_upload_icon_btn">Upload Icon</button>
        <button type="button" class="button" id="swb_remove_icon_btn">Remove</button>
    </td>
</tr>


<tr>
    <th>Call To Action Text</th>
    <td>
        <input type="text" name="swb_cta_text"
        value="<?php echo esc_attr(get_option('swb_cta_text')); ?>"
        class="regular-text"
        style="font-weight: bold; color: #000;" 
        placeholder="Chat With Us">
    </td>
</tr>

<tr><th>CTA Position</th>
<td>
<?php $cta_pos = get_option('swb_cta_position','inside'); ?>
<select name="swb_cta_position">
<option value="inside" <?php selected($cta_pos,'inside'); ?>>Inside Button</option>
<option value="outside" <?php selected($cta_pos,'outside'); ?>>Outside Button</option>
</select>
<p><small>Choose whether CTA text appears inside or outside the button.</small></p>
</td></tr>

<tr><th>Button Position</th>
<td>
<?php $pos = get_option('swb_button_position','bottom-right'); ?>
<select name="swb_button_position">
<option value="bottom-right" <?php selected($pos,'bottom-right'); ?>>Bottom Right</option>
<option value="bottom-left" <?php selected($pos,'bottom-left'); ?>>Bottom Left</option>
<option value="middle-right" <?php selected($pos,'middle-right'); ?>>Middle Right</option>
<option value="middle-left" <?php selected($pos,'middle-left'); ?>>Middle Left</option>
</select>
</td></tr>

<tr><th>Button Animation</th>
<td>
<?php $anim = get_option('swb_button_animation','none'); ?>
<select name="swb_button_animation">
<option value="none" <?php selected($anim,'none'); ?>>None</option>
<option value="bounce" <?php selected($anim,'bounce'); ?>>Bounce</option>
<option value="pulse" <?php selected($anim,'pulse'); ?>>Pulse</option>
<option value="shake" <?php selected($anim,'shake'); ?>>Shake</option>
<option value="zoom" <?php selected($anim,'zoom'); ?>>Zoom</option>
</select>
</td></tr>

<tr><th>Animation Delay (seconds)</th>
<td>
<input type="number" name="swb_animation_delay"
value="<?php echo esc_attr(get_option('swb_animation_delay','0')); ?>"
min="0" max="30">
</td></tr>

<tr><th>Enable Notification Bubble</th>
<td>
<input type="hidden" name="swb_enable_notification" value="0">
<input type="checkbox" name="swb_enable_notification" value="1"
<?php checked(1,get_option('swb_enable_notification')); ?>>
Show notification bubble
</td></tr>

<tr><th>Notification Text</th>
<td>
<input type="text" name="swb_notification_text"
value="<?php echo esc_attr(get_option('swb_notification_text')); ?>"
placeholder="1">
</td></tr>

</table>

<?php submit_button(); ?>
</form>

<script>
jQuery(document).ready(function($){

    /* ==========================
       SHOW / HIDE ICON FIELD
    ========================== */
    function toggleIconRow(){
        if($('input[name="swb_enable_custom_icon"]').is(':checked')){
            $('#swb_icon_row').fadeIn();
        } else {
            $('#swb_icon_row').fadeOut();
        }
    }

    toggleIconRow();

    $('input[name="swb_enable_custom_icon"]').on('change', function(){
        toggleIconRow();
    });


    /* ==========================
       CUSTOM ICON UPLOADER
    ========================== */

    var iconUploader;

    $('#swb_upload_icon_btn').on('click', function(e){
        e.preventDefault();

        if(iconUploader){
            iconUploader.open();
            return;
        }

        iconUploader = wp.media({
            title: 'Select Icon',
            button: { text: 'Use this icon' },
            multiple: false
        });

        iconUploader.on('select', function(){
            var attachment = iconUploader.state().get('selection').first().toJSON();

            $('#swb_custom_icon').val(attachment.url);
            $('#swb_icon_preview')
                .attr('src', attachment.url)
                .fadeIn();
        });

        iconUploader.open();
    });

    $('#swb_remove_icon_btn').on('click', function(e){
        e.preventDefault();

        $('#swb_custom_icon').val('');
        $('#swb_icon_preview')
            .attr('src','')
            .fadeOut();
    });

});
</script>

<?php
}



function swb_tab_analytics() {

settings_errors('swb_messages');

echo '<h2>📊 Analytics Overview</h2>';

echo '<table class="widefat striped" style="max-width:600px;">';
echo '<thead><tr><th>Metric</th><th>Count</th></tr></thead>';
echo '<tbody>';

echo '<tr><td>Total Opens</td><td>' . intval(get_option('swb_total_opens')) . '</td></tr>';
echo '<tr><td>Total Clicks</td><td>' . intval(get_option('swb_total_clicks')) . '</td></tr>';
echo '<tr><td>Total FAQ Clicks</td><td>' . intval(get_option('swb_total_faq_clicks')) . '</td></tr>';

echo '</tbody>';
echo '</table>';

echo '<br>';

echo '<form method="post">';
wp_nonce_field('swb_reset_analytics','swb_reset_nonce');
echo '<input type="submit" class="button button-secondary" value="Reset Analytics">';
echo '</form>';
}


/* =====================================
   ADD ADMIN MENU
===================================== */

function swb_add_admin_menu() {

    add_menu_page(
        'Smart Social Connect',
        'Smart Social Connect',
        'manage_options',
        'swb-settings',
        'swb_settings_page',
        'dashicons-format-chat',
        65
    );

}
add_action('admin_menu','swb_add_admin_menu');


/* =====================================
   LOAD MEDIA UPLOADER (For Profile Photo)
===================================== */

function swb_admin_scripts($hook) {

    if ($hook !== 'toplevel_page_swb-settings') return;

    // Load Media Uploader
    wp_enqueue_media();

    // 🔥 Load WordPress Color Picker CSS & JS (CRITICAL)
    wp_enqueue_style('wp-color-picker');
    wp_enqueue_script('wp-color-picker');

    // Load your admin CSS
    wp_enqueue_style(
        'swb-admin-css',
        plugin_dir_url(__FILE__) . 'admin.css',
        array(),
        '1.0'
    );

    // Load your admin JS
    wp_enqueue_script(
        'swb-admin-js',
        plugin_dir_url(__FILE__) . 'admin.js',
        array('jquery', 'wp-color-picker'),
        '1.0',
        true
    );
}
add_action('admin_enqueue_scripts', 'swb_admin_scripts');

/* =====================================
   LOAD PREMIUM ADMIN UI (CSS + JS)
===================================== */

function ssc_admin_assets($hook) {

    if ($hook !== 'toplevel_page_swb-settings') return;

    // Media uploader
    wp_enqueue_media();

    // Premium UI
    wp_enqueue_style(
        'ssc-admin-style',
        plugin_dir_url(__FILE__) . 'assets/admin.css',
        array(),
        '1.0'
    );

    wp_enqueue_script(
        'ssc-admin-script',
        plugin_dir_url(__FILE__) . 'assets/admin.js',
        array('jquery'),
        '1.0',
        true
    );
}
add_action('admin_enqueue_scripts', 'ssc_admin_assets');


add_action('admin_post_swb_send_feedback', 'swb_handle_feedback');

function swb_handle_feedback() {

if (!current_user_can('manage_options')) {
    wp_die('Not allowed');
}

$message = sanitize_textarea_field($_POST['swb_feedback_message']);
$email   = sanitize_email($_POST['swb_feedback_email']);

$admin_email = get_option('admin_email');

$subject = 'Smart Social Connect Feedback';
$body    = "Feedback:\n\n" . $message . "\n\nFrom: " . $email;

wp_mail($admin_email, $subject, $body);

wp_redirect(admin_url('admin.php?page=swb-settings&feedback=sent'));
exit;
}