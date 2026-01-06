<?php
/**
 * Plugin Name: Figma to Theme.json
 * Plugin URI: https://github.com/yourusername/figma-to-theme-json
 * Description: Fetch Figma design variables and convert them to WordPress theme.json format
 * Version: 1.0.0
 * Author: Your Name
 * Author URI: https://yourwebsite.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: figma-to-theme-json
 */

if (!defined('ABSPATH')) {
    exit;
}

define('FIGMA_TO_THEME_JSON_VERSION', '1.0.0');
define('FIGMA_TO_THEME_JSON_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('FIGMA_TO_THEME_JSON_PLUGIN_URL', plugin_dir_url(__FILE__));

class Figma_To_Theme_Json {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_assets'));
        add_action('wp_ajax_figma_fetch_variables', array($this, 'ajax_fetch_variables'));
        add_action('wp_ajax_figma_save_settings', array($this, 'ajax_save_settings'));
    }
    
    public function add_admin_menu() {
        add_menu_page(
            __('Figma to Theme.json', 'figma-to-theme-json'),
            __('Figma Variables', 'figma-to-theme-json'),
            'manage_options',
            'figma-to-theme-json',
            array($this, 'render_admin_page'),
            'dashicons-admin-customizer',
            30
        );
    }
    
    public function enqueue_admin_assets($hook) {
        if ('toplevel_page_figma-to-theme-json' !== $hook) {
            return;
        }
        
        wp_enqueue_style(
            'figma-to-theme-json-admin',
            FIGMA_TO_THEME_JSON_PLUGIN_URL . 'assets/css/admin.css',
            array(),
            FIGMA_TO_THEME_JSON_VERSION
        );
        
        wp_enqueue_script(
            'figma-to-theme-json-admin',
            FIGMA_TO_THEME_JSON_PLUGIN_URL . 'assets/js/admin.js',
            array('jquery'),
            FIGMA_TO_THEME_JSON_VERSION,
            true
        );
        
        wp_localize_script('figma-to-theme-json-admin', 'figmaToThemeJson', array(
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('figma_to_theme_json_nonce'),
        ));
    }
    
    public function render_admin_page() {
        $figma_token = get_option('figma_to_theme_json_token', '');
        $figma_file_key = get_option('figma_to_theme_json_file_key', '');
        
        include FIGMA_TO_THEME_JSON_PLUGIN_DIR . 'templates/admin-page.php';
    }
    
    public function ajax_save_settings() {
        check_ajax_referer('figma_to_theme_json_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => 'Unauthorized'));
            return;
        }
        
        $token = sanitize_text_field($_POST['token'] ?? '');
        $file_key = sanitize_text_field($_POST['file_key'] ?? '');
        
        update_option('figma_to_theme_json_token', $token);
        update_option('figma_to_theme_json_file_key', $file_key);
        
        wp_send_json_success(array('message' => 'Settings saved successfully'));
    }
    
    public function ajax_fetch_variables() {
        check_ajax_referer('figma_to_theme_json_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => 'Unauthorized'));
            return;
        }
        
        $token = get_option('figma_to_theme_json_token', '');
        $file_key = get_option('figma_to_theme_json_file_key', '');
        
        if (empty($token) || empty($file_key)) {
            wp_send_json_error(array('message' => 'Please configure Figma API token and file key first'));
            return;
        }
        
        require_once FIGMA_TO_THEME_JSON_PLUGIN_DIR . 'includes/class-figma-api.php';
        require_once FIGMA_TO_THEME_JSON_PLUGIN_DIR . 'includes/class-theme-json-transformer.php';
        
        $api = new Figma_API($token);
        $variables = $api->fetch_variables($file_key);
        
        if (is_wp_error($variables)) {
            wp_send_json_error(array('message' => $variables->get_error_message()));
            return;
        }
        
        $transformer = new Theme_Json_Transformer();
        $theme_json_format = $transformer->transform($variables);
        
        wp_send_json_success(array(
            'raw' => $variables,
            'transformed' => $theme_json_format
        ));
    }
}

Figma_To_Theme_Json::get_instance();
