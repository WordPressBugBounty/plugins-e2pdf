<?php

/**
 * File: /model/e2pdf-loader.php
 *
 * @package  E2Pdf
 * @license  GPLv3
 * @link     https://e2pdf.com
 */
if (!defined('ABSPATH')) {
    die('Access denied.');
}

class Model_E2pdf_Loader extends Model_E2pdf_Model {

    private $e2pdf_admin_pages = [
        'toplevel_page_e2pdf',
        'e2pdf_page_e2pdf-templates',
        'e2pdf_page_e2pdf-integrations',
        'e2pdf_page_e2pdf-settings',
        'e2pdf_page_e2pdf-license',
        'e2pdf_page_e2pdf-debug',
    ];

    // load
    public function load() {
        $this->load_translation();
        $this->load_actions();
        $this->load_filters();
        $this->load_extensions();
        $this->load_hooks();
        $this->load_ajax();
        $this->load_shortcodes();
    }

    // load translation
    public function load_translation() {
        load_plugin_textdomain('e2pdf', false, '/e2pdf/languages/');
    }

    // load ajax
    public function load_ajax() {
        if (is_admin()) {
            add_action('wp_ajax_e2pdf_save_form', [new Controller_E2pdf_Templates(), 'ajax_save_form']);
            add_action('wp_ajax_e2pdf_auto', [new Controller_E2pdf_Templates(), 'ajax_auto']);
            add_action('wp_ajax_e2pdf_upload', [new Controller_E2pdf_Templates(), 'ajax_upload']);
            add_action('wp_ajax_e2pdf_reupload', [new Controller_E2pdf_Templates(), 'ajax_reupload']);
            add_action('wp_ajax_e2pdf_extension', [new Controller_E2pdf_Templates(), 'ajax_extension']);
            add_action('wp_ajax_e2pdf_activate_template', [new Controller_E2pdf_Templates(), 'ajax_activate_template']);
            add_action('wp_ajax_e2pdf_deactivate_template', [new Controller_E2pdf_Templates(), 'ajax_deactivate_template']);
            add_action('wp_ajax_e2pdf_visual_mapper', [new Controller_E2pdf_Templates(), 'ajax_visual_mapper']);
            add_action('wp_ajax_e2pdf_get_styles', [new Controller_E2pdf_Templates(), 'ajax_get_styles']);
            add_action('wp_ajax_e2pdf_email', [new Controller_E2pdf_Templates(), 'ajax_email']);
            add_action('wp_ajax_e2pdf_license_key', [new Controller_E2pdf_License(), 'ajax_change_license_key']);
            add_action('wp_ajax_e2pdf_deactivate_all_templates', [new Controller_E2pdf_License(), 'ajax_deactivate_all_templates']);
            add_action('wp_ajax_e2pdf_templates', [new Controller_E2pdf(), 'ajax_templates']);
            add_action('wp_ajax_e2pdf_dataset', [new Controller_E2pdf(), 'ajax_dataset']);
            add_action('wp_ajax_e2pdf_datasets_refresh', [new Controller_E2pdf(), 'ajax_datasets_refresh']);
            add_action('wp_ajax_e2pdf_delete_item', [new Controller_E2pdf(), 'ajax_delete_item']);
            add_action('wp_ajax_e2pdf_delete_items', [new Controller_E2pdf(), 'ajax_delete_items']);
            add_action('wp_ajax_e2pdf_delete_font', [new Controller_E2pdf_Settings(), 'ajax_delete_font']);
            add_action('wp_ajax_e2pdf_bulk_create', [new Controller_E2pdf(), 'ajax_bulk_create']);
            add_action('wp_ajax_e2pdf_bulk_action', [new Controller_E2pdf(), 'ajax_bulk_action']);
            add_action('wp_ajax_e2pdf_bulk_progress', [new Controller_E2pdf(), 'ajax_bulk_progress']);
        }
    }

    // load actions
    public function load_actions() {
        if (is_admin()) {
            add_action('wpmu_new_blog', [&$this, 'action_wpmu_new_blog']);
            add_action('admin_menu', [&$this, 'action_admin_menu']);
            add_action('admin_init', [&$this, 'action_admin_init'], 9);
            add_action('admin_enqueue_scripts', [&$this, 'action_admin_enqueue_scripts']);
            add_action('current_screen', [&$this, 'action_current_screen']);
            add_action('plugins_loaded', [&$this, 'action_plugins_loaded']);
        }
        add_action('wp_enqueue_scripts', [&$this, 'action_wp_enqueue_scripts']);
        add_action('wp', [Helper_E2pdf_View::instance(), 'render_frontend_page'], 5);
        add_action('wp_loaded', [&$this, 'action_wp_loaded']);
        add_action('init', [&$this, 'action_init'], 0);
        add_action('e2pdf_bulk_export_cron', [new Controller_E2pdf(), 'cron_bulk_export']);
        add_action('e2pdf_cache_pdfs_cron', [&$this, 'cron_cache_pdfs']);
        add_action('e2pdf_cache_tmp_cron', [&$this, 'cron_cache_tmp']);

        /**
         * WPBakery Page Builder Actions
         * https://wpbakery.com/
         */
        add_action('vc_before_init', [&$this, 'action_vc_before_init']);
    }

    // init action
    public function action_init() {
        if ($this->helper->get('page') == 'e2pdf-download') {
            /**
             * Compatibility fix with Minify HTML
             * https://wordpress.org/plugins/minify-html-markup/
             */
            remove_action('init', 'teckel_init_minify_html', 1);

            /**
             * Compatibility fix with Minimal Coming Soon – Coming Soon Page
             * https://wordpress.org/plugins/minimal-coming-soon-maintenance-mode/
             */
            remove_action('init', 'csmm_plugin_init');

            /**
             * Weglot Translate – Translate your WordPress website and go multilingual
             * https://wordpress.org/plugins/weglot/
             */
            add_filter('weglot_active_translation_before_treat_page', '__return_false');

            /**
             * Compatibility fix with UltimateMember Homepage Redirect
             * https://wordpress.org/plugins/ultimate-member/
             */
            if (class_exists('UM') && method_exists(UM(), 'access')) {
                remove_filter('the_posts', [UM()->access(), 'filter_protected_posts'], 99);
            }

            /**
             * Compatibility fix with Foxtool All-in-One: Contact chat button, Custom login, Media optimize images
             * https://wordpress.org/plugins/foxtool/
             */
            remove_action('init', 'foxtool_init_minify_html', 1);

            /**
             * Compatibility fix with Image Optimizer, Resizer and CDN – Sirv
             * https://wordpress.org/plugins/sirv/
             */
            remove_action('init', 'sirv_init', 20);
        }

        if (get_option('e2pdf_mod_rewrite', '0')) {
            global $wp_rewrite;

            $rewrite_url = rtrim(str_replace('%uid%', '([A-Za-z0-9]+)', get_option('e2pdf_mod_rewrite_url', 'e2pdf/%uid%/')), '/');

            // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
            if (!empty($_SERVER['REQUEST_URI']) && preg_match('#' . $rewrite_url . '#', wp_unslash($_SERVER['REQUEST_URI']))) {
                /**
                 * Compatibility fix with Minify HTML
                 * https://wordpress.org/plugins/minify-html-markup/
                 */
                remove_action('init', 'teckel_init_minify_html', 1);

                /**
                 * Compatibility fix with Minimal Coming Soon – Coming Soon Page
                 * https://wordpress.org/plugins/minimal-coming-soon-maintenance-mode/
                 */
                remove_action('init', 'csmm_plugin_init');

                /**
                 * Weglot Translate – Translate your WordPress website and go multilingual
                 * https://wordpress.org/plugins/weglot/
                 */
                add_filter('weglot_active_translation_before_treat_page', '__return_false');

                /**
                 * Compatibility fix with Foxtool All-in-One: Contact chat button, Custom login, Media optimize images
                 * https://wordpress.org/plugins/foxtool/
                 */
                remove_action('init', 'foxtool_init_minify_html', 1);

                /**
                 * Compatibility fix with Image Optimizer, Resizer and CDN – Sirv
                 * https://wordpress.org/plugins/sirv/
                 */
                remove_action('init', 'sirv_init', 20);
            }

            $rules = [
                '^' . $rewrite_url,
                '^' . $wp_rewrite->index . '/' . $rewrite_url,
            ];
            $rewrite_to = 'index.php?e2pdf=1&uid=$matches[1]';
            add_rewrite_rule($rules[0], $rewrite_to, 'top');
            add_rewrite_rule($rules[1], $rewrite_to, 'top');

            /**
             * Polylang
             * https://wordpress.org/plugins/polylang/
             */
            if (function_exists('pll_the_languages')) {
                $languages = pll_the_languages(['raw' => 1]);
                if (!empty($languages)) {
                    $settings = get_option('polylang');
                    $languages = array_keys($languages);
                    if (isset($settings['hide_default']) && isset($settings['default_lang']) && $settings['hide_default']) {
                        $languages = array_diff($languages, [$settings['default_lang']]);
                    }
                    if (!empty($languages)) {
                        $prefix = ((isset($settings['rewrite']) && $settings['rewrite']) ? '' : 'language/') . '(' . implode('|', $languages) . ')/';
                        $rules[] = '^' . $prefix . $rewrite_url;
                        $rules[] = '^' . $prefix . $wp_rewrite->index . '/' . $rewrite_url;
                        $rewrite_to = 'index.php?e2pdf=1&uid=$matches[2]';
                        add_rewrite_rule($rules[2], $rewrite_to, 'top');
                        add_rewrite_rule($rules[3], $rewrite_to, 'top');
                    }
                }
            }

            $rewrite_rules = get_option('rewrite_rules');
            foreach ($rules as $rule) {
                if (!isset($rewrite_rules[$rule])) {
                    flush_rewrite_rules(false);
                    break;
                }
            }
        }
    }

    // bulk export cron
    public function cronjob() { // phpcs:ignore Squiz.WhiteSpace.SuperfluousWhitespace.EndLine
    }

    // clear pdfs cache
    public function cron_cache_pdfs() {
        $this->helper->load('cache')->purge_pdfs_cache_ttl();
    }

    // clear tmp cache
    public function cron_cache_tmp() {
        $this->helper->load('cache')->purge_tmp_cache();
    }

    // load filters
    public function load_filters() {

        if (get_option('e2pdf_dev_update', '0')) {
            add_filter('pre_set_site_transient_update_plugins', [&$this, 'filter_pre_set_site_transient_update_plugins']);
        }

        /**
         * SiteGround Optimizer HTML Minify compatibility fix filter
         * https://wordpress.org/plugins/sg-cachepress/
         */
        add_filter('sgo_html_minify_exclude_urls', [&$this, 'filter_sgo_html_minify_exclude_urls']);

        if (get_option('e2pdf_mod_rewrite', '0')) {
            add_filter('query_vars', [&$this, 'filter_query_vars']);
        }

        // phpcs:ignore WordPress.WP.CronInterval.CronSchedulesInterval
        add_filter('cron_schedules', [&$this, 'filter_cron_schedules']);

        /**
         * WPBakery Page Builder Filters
         * https://wpbakery.com/
         */
        add_filter('vc_grid_item_shortcodes', [&$this, 'filter_vc_grid_item_shortcodes']);
        add_filter('vc_gitem_template_attribute_e2pdf_download', [&$this, 'filter_vc_gitem_template_attribute_e2pdf_download'], 10, 2);
        add_filter('vc_gitem_template_attribute_e2pdf_view', [&$this, 'filter_vc_gitem_template_attribute_e2pdf_view'], 10, 2);
    }

    // plugins loaded action
    public function action_plugins_loaded() {
        global $wpdb;
        if (get_option('e2pdf_version') !== $this->helper->get('version')) {
            $lock = $wpdb->query($wpdb->prepare("INSERT IGNORE INTO `" . $wpdb->options . "` (`option_name`, `option_value`, `autoload`) VALUES ('e2pdf_db_lock', %d, 'no')", time()));
            if (!$lock) {
                $lock = $wpdb->query($wpdb->prepare("UPDATE `" . $wpdb->options . "` SET `option_value` = %d WHERE `option_name` = 'e2pdf_db_lock' AND `option_value` < %d", time(), time() - 10 * MINUTE_IN_SECONDS));
            }
            if ($lock) {
                try {
                    $this->activate();
                } finally {
                    delete_option('e2pdf_db_lock');
                }
            }
        }
    }

    // load extensions
    public function load_extensions() {
        $model_e2pdf_extension = new Model_E2pdf_Extension();
        $extensions = $model_e2pdf_extension->extensions();
        if (!empty($extensions)) {
            foreach ($extensions as $extension => $extension_name) {
                $model_e2pdf_extension->load($extension);
                $model_e2pdf_extension->load_actions();
                $model_e2pdf_extension->load_filters();
                $model_e2pdf_extension->load_shortcodes();
            }
        }
    }

    // load shortcodes
    public function load_shortcodes() {
        $shortcode_handler = new Model_E2pdf_Shortcode();
        foreach ($this->helper->shortcodes() as $shortcode) {
            $method = str_replace('-', '_', $shortcode);
            if (method_exists($shortcode_handler, $method)) {
                add_shortcode($shortcode, [$shortcode_handler, $method]);
            }
        }
    }

    // load hooks
    public function load_hooks() {
        register_activation_hook($this->helper->get('plugin_file_path'), [&$this, 'activate']);
        register_deactivation_hook($this->helper->get('plugin_file_path'), [&$this, 'deactivate']);
        register_uninstall_hook($this->helper->get('plugin_file_path'), ['Model_E2pdf_Loader', 'uninstall']);
        if (false !== strpos($this->helper->load('server')->get('REQUEST_URI'), '/e2pdf-rpc/')) {
            add_action('wp_loaded', [Helper_E2pdf_View::instance(), 'rpc'], 5);
        }
    }

    // admin body loading class
    public function filter_admin_body_loading_class($classes) {
        $classes .= ' e2pdf-loading';
        return $classes;
    }

    // url rewrite
    public function filter_query_vars($tags) {
        global $wp;

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if (!empty($_GET['e2pdf']) || strpos($wp->matched_query, 'e2pdf=1') === 0) {
            $tags[] = 'e2pdf';
            $tags[] = 'uid';
        }
        return $tags;
    }

    // custom cronjob time
    public function filter_cron_schedules($schedules) {
        $schedules['e2pdf_bulk_export_interval'] = [
            'interval' => 3,
            'display' => __('E2Pdf Bulk Export Interval', 'e2pdf'),
        ];
        return $schedules;
    }

    // filter sgo html minify
    public function filter_sgo_html_minify_exclude_urls($exclude_urls) {
        if (is_array($exclude_urls)) {
            $exclude_urls[] = '/?page=e2pdf-download&uid=*';
            if (get_option('e2pdf_download_inline_chrome_ios_fix', '0') == '1') {
                $exclude_urls[] = '/*?page=e2pdf-download&uid=*';
            }
            if (get_option('e2pdf_mod_rewrite', '0')) {
                $exclude_urls[] = '/' . rtrim(str_replace('%uid%', '*', get_option('e2pdf_mod_rewrite_url', 'e2pdf/%uid%/')), '/') . '*';
            }
        }
        return $exclude_urls;
    }

    // release candidate updates
    public function filter_pre_set_site_transient_update_plugins($transient) {

        if (!is_object($transient) || !class_exists('Model_E2pdf_Api')) {
            return $transient;
        }

        $model_e2pdf_api = new Model_E2pdf_Api();
        $model_e2pdf_api->set(
            [
                'action' => 'update/info',
            ]
        );
        $request = $model_e2pdf_api->request();

        if (isset($request['package'])) {
            if (isset($transient->response[$this->helper->get('plugin')])) {
                $update_info = $transient->response[$this->helper->get('plugin')];
            } elseif (isset($transient->no_update[$this->helper->get('plugin')])) {
                $update_info = $transient->no_update[$this->helper->get('plugin')];
            } else {
                $update_info = new stdClass();
                $update_info->id = $this->helper->get('plugin');
                $update_info->url = 'https://e2pdf.com';
                $update_info->slug = $this->helper->get('slug');
                $update_info->plugin = $this->helper->get('plugin');
                $update_info->package = $request['package'];
                $update_info->new_version = $request['version'];
                $update_info->tested = $request['tested'];
                $update_info->icons = $request['icons'];
                $update_info->banners = $request['banners'];
            }
            if (version_compare($this->helper->get('version'), $request['version'], '<')) {
                $update_info->package = $request['package'];
                $update_info->new_version = $request['version'];
                $update_info->tested = $request['tested'];
                $transient->response[$this->helper->get('plugin')] = $update_info;
                if (isset($transient->no_update[$this->helper->get('plugin')])) {
                    unset($transient->no_update[$this->helper->get('plugin')]);
                }
            }
        }

        return $transient;
    }

    // vc_gitem_template_attribute_e2pdf_download filter
    public function filter_vc_gitem_template_attribute_e2pdf_download($value, $data) {

        $post = isset($data['post']) ? $data['post'] : null;
        $data = isset($data['data']) ? $data['data'] : '';

        $atts = [];
        parse_str($data, $atts);
        if (!empty($post->ID)) {
            $atts['dataset'] = $post->ID;
            $template = new Model_E2pdf_Template();
            if (isset($atts['id'])) {
                $template->load($atts['id']);
            }
            if ($template->get('extension') === 'wordpress' && $template->get('item') == get_post_type($atts['dataset'])) { // phpcs:ignore WordPress.WP.CapitalPDangit.Misspelled
                $atts['hash'] = $this->helper->load('shortcode')->hash(['dataset'], '', $atts);
            }
        }
        $atts = array_filter((array) $atts, 'strlen');
        return (new Model_E2pdf_Shortcode())->e2pdf_download($atts);
    }

    // vc_gitem_template_attribute_e2pdf_view filter
    public function filter_vc_gitem_template_attribute_e2pdf_view($value, $data) {

        $post = isset($data['post']) ? $data['post'] : null;
        $data = isset($data['data']) ? $data['data'] : '';

        $atts = [];
        parse_str($data, $atts);
        if (!empty($post->ID)) {
            $atts['dataset'] = $post->ID;
            $template = new Model_E2pdf_Template();
            if (isset($atts['id'])) {
                $template->load($atts['id']);
            }
            if ($template->get('extension') === 'wordpress' && $template->get('item') == get_post_type($atts['dataset'])) { // phpcs:ignore WordPress.WP.CapitalPDangit.Misspelled
                $atts['hash'] = $this->helper->load('shortcode')->hash(['dataset'], '', $atts);
            }
        }
        $atts = array_filter((array) $atts, 'strlen');
        return (new Model_E2pdf_Shortcode())->e2pdf_view($atts);
    }

    // vc_grid_item_shortcodes filter
    public function filter_vc_grid_item_shortcodes($shortcodes) {
        if (class_exists('Vc_Grid_Item_Editor') && method_exists('Vc_Grid_Item_Editor', 'postType')) {
            $shortcodes['e2pdf_vc_download_item'] = [
                'name' => '[e2pdf-download]',
                'base' => 'e2pdf-vc-download-item',
                'icon' => 'vc_general vc_element-icon e2pdf_vc_element-icon',
                'category' => esc_html__('Content', 'js_composer'),
                'description' => esc_html__('Display E2Pdf PDF Download', 'e2pdf'),
                'post_type' => Vc_Grid_Item_Editor::postType(),
                'params' => $this->helper->load('vc')->params('e2pdf-download'),
            ];
        }
        return $shortcodes;
    }

    // vc_before_init action
    public function action_vc_before_init() {
        if (function_exists('vc_map')) {
            vc_map(
                [
                    'name' => '[e2pdf-download]',
                    'description' => esc_html__('Display E2Pdf PDF Download', 'e2pdf'),
                    'base' => 'e2pdf-vc-download',
                    'class' => '',
                    'icon' => 'vc_general vc_element-icon e2pdf_vc_element-icon',
                    'category' => esc_html__('Content', 'js_composer'),
                    'params' => $this->helper->load('vc')->params('e2pdf-download'),
                ]
            );
            vc_map(
                [
                    'name' => '[e2pdf-view]',
                    'description' => esc_html__('Display E2Pdf PDF View', 'e2pdf'),
                    'base' => 'e2pdf-vc-view',
                    'class' => '',
                    'icon' => 'vc_general vc_element-icon e2pdf_vc_element-icon',
                    'category' => esc_html__('Content', 'js_composer'),
                    'params' => $this->helper->load('vc')->params('e2pdf-view'),
                ]
            );
        }
    }

    // admin_menu action
    public function action_admin_menu() {
        ob_start();
        $caps = $this->helper->get_caps();
        if (current_user_can('manage_options')) {
            foreach ($caps as $cap_key => $cap) {
                $caps[$cap_key]['cap'] = 'manage_options';
            }
        }
        add_menu_page('e2pdf', 'E2Pdf', $caps['e2pdf']['cap'], 'e2pdf', [Helper_E2pdf_View::instance(), 'render_page'], $this->get_icon(), '26');
        add_submenu_page('e2pdf', __('Create PDF', 'e2pdf'), __('Create PDF', 'e2pdf'), $caps['e2pdf']['cap'], 'e2pdf', [Helper_E2pdf_View::instance(), 'render_page']);
        add_submenu_page('e2pdf', __('Templates', 'e2pdf'), __('Templates', 'e2pdf'), $caps['e2pdf_templates']['cap'], 'e2pdf-templates', [Helper_E2pdf_View::instance(), 'render_page']);
        add_submenu_page('e2pdf', __('Integrations', 'e2pdf'), __('Integrations', 'e2pdf'), $caps['e2pdf_settings']['cap'], 'e2pdf-integrations', [Helper_E2pdf_View::instance(), 'render_page']);
        add_submenu_page('e2pdf', __('Settings', 'e2pdf'), __('Settings', 'e2pdf'), $caps['e2pdf_settings']['cap'], 'e2pdf-settings', [Helper_E2pdf_View::instance(), 'render_page']);
        add_submenu_page('e2pdf', __('License', 'e2pdf'), __('License', 'e2pdf'), $caps['e2pdf_license']['cap'], 'e2pdf-license', [Helper_E2pdf_View::instance(), 'render_page']);
        if (get_option('e2pdf_debug', '0') === '1') {
            add_submenu_page('e2pdf', __('Debug', 'e2pdf'), __('Debug', 'e2pdf'), $caps['e2pdf_debug']['cap'], 'e2pdf-debug', [Helper_E2pdf_View::instance(), 'render_page']);
        }
    }

    // icon
    public function get_icon() {
        $icon = 'data:image/svg+xml;base64,PD94bWwgdmVyc2lvbj0iMS4wIiBlbmNvZGluZz0iVVRGLTgiPz4KPHN2ZyBpZD0idXVpZC00NjQyOGQyMi0wMzg2LTQ1ZmItODEyZC03YzViMTg0NDhlZDciIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyIgdmlld0JveD0iMCAwIDU4MCA1MDIuNTMiPgogIDxkZWZzPgogICAgPHN0eWxlPgogICAgICAuY2xzLTEgewogICAgICAgIGZpbGw6ICNhN2FhYWQ7CiAgICAgIH0KICAgIDwvc3R5bGU+CiAgPC9kZWZzPgogIDxwYXRoIGNsYXNzPSJjbHMtMSIgZD0iTTY4LjI5LDBjLTEyLjM1LDAtMjMuOTMsMy4zMS0zMy45LDkuMDctMTAuMjksNS45NS0xOC44NywxNC41NC0yNC44MiwyNC44M0MzLjgsNDMuODcuNDksNTUuNDUuNDksNjcuOHYyMzcuMzRjMCwxMi4zNSwzLjMsMjMuOTMsOS4wNywzMy45MSw1Ljk1LDEwLjI5LDE0LjU0LDE4Ljg3LDI0LjgzLDI0LjgyLDkuOTcsNS43OCwyMS41NSw5LjA3LDMzLjksOS4wN2gyNDQuMTNjLS45MS00LjMzLTEuMzgtOC44MS0xLjM4LTEzLjQsMC03LjYxLDEuMy0xNC45MywzLjcxLTIxLjczLDQuNjYtMTMuMTksMTMuNDQtMjQuNDMsMjQuNzktMzIuMTh2LTYxLjY0Yy0zLjY3LTMuODktNS45MS05LjEzLTUuOTEtMTQuODlzMi4yNC0xMSw1LjkxLTE0Ljg5VjBINjguMjlaTTkwLjMzLDc3Ljc4aDE1OS4zNmMxMC45LDAsMTkuNzUsOS43NCwxOS43NSwyMS43M3MtOC44NSwyMS43NC0xOS43NSwyMS43NEg5MC4zM2MtMTAuOTEsMC0xOS43NC05LjczLTE5Ljc0LTIxLjc0czguODMtMjEuNzMsMTkuNzQtMjEuNzNaTTI0OS42OSwyOTUuMTdIOTAuMzNjLTEwLjkxLDAtMTkuNzQtOS43My0xOS43NC0yMS43NHM4LjgzLTIxLjc0LDE5Ljc0LTIxLjc0aDE1OS4zNmMxMC45LDAsMTkuNzUsOS43NCwxOS43NSwyMS43NHMtOC44NSwyMS43NC0xOS43NSwyMS43NFpNMjQ5LjY5LDIwOC4yMUg5MC4zM2MtMTAuOTEsMC0xOS43NC05LjczLTE5Ljc0LTIxLjc0czguODMtMjEuNzQsMTkuNzQtMjEuNzRoMTU5LjM2YzEwLjksMCwxOS43NSw5Ljc0LDE5Ljc1LDIxLjc0cy04Ljg1LDIxLjc0LTE5Ljc1LDIxLjc0WiIvPgogIDxwYXRoIGNsYXNzPSJjbHMtMSIgZD0iTTU3MC45MSwxNjMuNDljLTUuOTUtMTAuMjktMTQuNTMtMTguODctMjQuODMtMjQuODMtOS45Ni01Ljc2LTIxLjU0LTkuMDctMzMuODktOS4wN0gyNDAuOTR2MzUuMTRoOC43NWMxMC45LDAsMTkuNzUsOS43NCwxOS43NSwyMS43NHMtOC44NSwyMS43NC0xOS43NSwyMS43NGgtOC43NXY0My40OGg4Ljc1YzEwLjksMCwxOS43NSw5Ljc0LDE5Ljc1LDIxLjc0cy04Ljg1LDIxLjc0LTE5Ljc1LDIxLjc0aC04Ljc1djIwNy4zNmgyNzEuMjVjMTIuMzUsMCwyMy45My0zLjI5LDMzLjg5LTkuMDcsMTAuMy01Ljk1LDE4Ljg5LTE0LjUyLDI0Ljg0LTI0LjgyLDUuNzctOS45OCw5LjA3LTIxLjU2LDkuMDctMzMuOTF2LTIzNy4zNGMwLTEyLjM1LTMuMzEtMjMuOTMtOS4wOC0zMy45Wk00ODguMTYsNDI0Ljc2aC0xMTIuNzRjLTI4LjAzLS4zNS01MS44MS0xOC4zOS02MC42Ny00My40OC0uOTYtMi43LTEuNzQtNS40OS0yLjMzLTguMzQtLjkxLTQuMzMtMS4zOC04LjgxLTEuMzgtMTMuNCwwLTcuNjEsMS4zLTE0LjkzLDMuNzEtMjEuNzMsNC42Ni0xMy4xOSwxMy40NC0yNC40MywyNC43OS0zMi4xOCwxMC40Ni03LjEzLDIzLjEtMTEuMzEsMzYuNzMtMTEuMzFoNjUuMjJjMTIsMCwyMS43NC05LjczLDIxLjc0LTIxLjc0cy05Ljc0LTIxLjc0LTIxLjc0LTIxLjc0aC04Ni4xMmMtNi4yNSwwLTExLjg4LTIuNjMtMTUuODMtNi44NS0zLjY3LTMuODktNS45MS05LjEzLTUuOTEtMTQuODlzMi4yNC0xMSw1LjkxLTE0Ljg5YzMuOTYtNC4yMSw5LjU4LTYuODQsMTUuODMtNi44NGg4Ni45NmMyNi4zNy4zMiw0OC45NiwxNi4zMSw1OC45MywzOS4wOCwzLjUsOC4wMSw1LjQ1LDE2Ljg0LDUuNDUsMjYuMTMsMCwzNi4wMi0yOS4yLDY1LjIzLTY1LjIyLDY1LjIzaC02NS4yMmMtMTIuMDIsMC0yMS43NCw5LjcyLTIxLjc0LDIxLjczczkuNzIsMjEuNzQsMjEuNzQsMjEuNzRoMTExLjg5YzExLjk5LDAsMjEuNzMsOS43NCwyMS43MywyMS43NHMtOS43NCwyMS43NC0yMS43MywyMS43NFoiLz4KPC9zdmc+';
        return $icon;
    }

    // settings page
    public function action_admin_init() {
        register_setting('e2pdf-settings', 'e2pdf_debug');

        /**
         * Compatibility fix with Gallery : FooGallery
         * https://wordpress.org/plugins/foogallery/
         */
        if (class_exists('FooGallery_Admin_Extensions')) {
            if (!wp_doing_ajax()) {
                return;
            }
            $action = isset($_REQUEST['action']) && is_string($_REQUEST['action']) ? $_REQUEST['action'] : '';
            if ('e2pdf_upload' !== $action) {
                return;
            }
            global $wp_filter;
            if (isset($wp_filter['admin_init']) && $wp_filter['admin_init'] instanceof WP_Hook) {
                foreach ($wp_filter['admin_init']->callbacks as $priority => $callbacks) {
                    if (!is_array($callbacks)) {
                        continue;
                    }
                    foreach ($callbacks as $callback) {
                        if (
                            isset($callback['function']) &&
                            is_array($callback['function']) &&
                            isset($callback['function'][0], $callback['function'][1]) &&
                            $callback['function'][0] instanceof FooGallery_Admin_Extensions &&
                            'handle_extension_action' === $callback['function'][1]
                        ) {
                            remove_action('admin_init', $callback['function'], $priority);
                        }
                    }
                }
            }
        }
    }

    // admin_enqueue_scripts action
    public function action_admin_enqueue_scripts($page) {
        $version = get_option('e2pdf_debug', '0') === '1' ? strtotime('now') : $this->helper->get('version');
        wp_register_style('e2pdf.backend.global', plugins_url('css/e2pdf.backend.global.css', $this->helper->get('plugin_file_path')), [], $version);
        wp_enqueue_style('e2pdf.backend.global');
        if (!in_array($page, $this->e2pdf_admin_pages, false)) {
            return;
        }

        if ($page == 'e2pdf_page_e2pdf-templates') {
            wp_enqueue_code_editor([
                'type' => 'text/html',
            ]);
            wp_enqueue_script(
                'js/e2pdf.purify', plugins_url('js/dompurify/purify.min.js', $this->helper->get('plugin_file_path')), ['jquery'], $version, false
            );
            wp_enqueue_script(
                'js/e2pdf.backend', plugins_url('js/e2pdf.backend.js', $this->helper->get('plugin_file_path')), ['jquery', 'js/e2pdf.purify'], $version, false
            );
        } else {
            wp_enqueue_script(
                'js/e2pdf.backend', plugins_url('js/e2pdf.backend.js', $this->helper->get('plugin_file_path')), ['jquery'], $version, false
            );
        }
        wp_localize_script('js/e2pdf.backend', 'e2pdf_lang', $this->get_js('lang'));
        wp_localize_script('js/e2pdf.backend', 'e2pdf_params', $this->get_js('params'));
        wp_register_style('e2pdf.backend', plugins_url('css/e2pdf.backend.css', $this->helper->get('plugin_file_path')), [], $version);
        wp_enqueue_style('e2pdf.backend');
    }

    // wp_enqueue_scripts action
    public function action_wp_enqueue_scripts() {
        $version = get_option('e2pdf_debug', '0') === '1' ? strtotime('now') : $this->helper->get('version');
        wp_enqueue_style('css/e2pdf.frontend.global', plugins_url('css/e2pdf.frontend.global.css', $this->helper->get('plugin_file_path')), [], $version, 'all');
        wp_register_script(
            'js/e2pdf.frontend', plugins_url('js/e2pdf.frontend.js', $this->helper->get('plugin_file_path')), ['jquery'], $version, false
        );
        wp_enqueue_script(
            'js/e2pdf.frontend'
        );
    }

    // get fontend javascript
    public function get_js($type) {
        $data = [];
        switch ($type) {
            case 'lang':
                $data = [
                    'Page will be removed! Continue?' => __('Page will be removed! Continue?', 'e2pdf'),
                    'Font will be removed! Continue?' => __('Font will be removed! Continue?', 'e2pdf'),
                    'Changes will not be saved! Continue?' => __('Changes will not be saved! Continue?', 'e2pdf'),
                    'Saved Template will be overwritten! Continue?' => __('Saved Template will be overwritten! Continue?', 'e2pdf'),
                    'All pages will be removed! Continue?' => __('All pages will be removed! Continue?', 'e2pdf'),
                    'Adding new pages not available in "Uploaded PDF"' => __('Adding new pages not available in "Uploaded PDF"', 'e2pdf'),
                    'Dataset will be removed! Continue?' => __('Dataset will be removed! Continue?', 'e2pdf'),
                    'All datasets will be removed! Continue?' => __('All datasets will be removed! Continue?', 'e2pdf'),
                    'WARNING: Template has changes after last save! Changes will be lost! Continue?' => __('WARNING: Template has changes after last save! Changes will be lost! Continue?', 'e2pdf'),
                    'Element will be removed! Continue?' => __('Element will be removed! Continue?', 'e2pdf'),
                    'Elements will be removed! Continue?' => __('Elements will be removed! Continue?', 'e2pdf'),
                    'Action will be removed! Continue?' => __('Action will be removed! Continue?', 'e2pdf'),
                    'Condition will be removed! Continue?' => __('Condition will be removed! Continue?', 'e2pdf'),
                    'All Field Values will be overwritten! Continue?' => __('All Field Values will be overwritten! Continue?', 'e2pdf'),
                    'Website will be forced to use "FREE" License Key! Continue?' => __('Website will be forced to use "FREE" License Key! Continue?', 'e2pdf'),
                    'Not Available in Revision Edit Mode' => __('Not Available in Revision Edit Mode', 'e2pdf'),
                    'The WYSIWYG editor is disabled for this HTML object' => __('The WYSIWYG editor is disabled for this HTML object', 'e2pdf'),
                    'WYSIWYG can only be applied within HTML elements' => __('WYSIWYG can only be applied within HTML elements', 'e2pdf'),
                    'Only single-page PDFs are allowed with the "FREE" license type' => __('Only single-page PDFs are allowed with the "FREE" license type', 'e2pdf'),
                    'Last condition can\'t be removed' => __('Last condition can\'t be removed', 'e2pdf'),
                    'In Progress...' => __('In Progress...', 'e2pdf'),
                    'Delete' => __('Delete', 'e2pdf'),
                    'Properties' => __('Properties', 'e2pdf'),
                    'License Key' => __('License Key', 'e2pdf'),
                    'Empty PDF' => __('Empty PDF', 'e2pdf'),
                    'Upload PDF' => __('Upload PDF', 'e2pdf'),
                    'Auto PDF' => __('Auto PDF', 'e2pdf'),
                    'Create PDF' => __('Create PDF', 'e2pdf'),
                    'Extension' => __('Extension', 'e2pdf'),
                    'Size' => __('Size', 'e2pdf'),
                    'Enter link here' => __('Enter link here', 'e2pdf'),
                    'Border' => __('Border', 'e2pdf'),
                    'Background' => __('Background', 'e2pdf'),
                    'Left' => __('Left', 'e2pdf'),
                    'Right' => __('Right', 'e2pdf'),
                    'Top' => __('Top', 'e2pdf'),
                    'Center' => __('Center', 'e2pdf'),
                    'Bottom' => __('Bottom', 'e2pdf'),
                    'Justify' => __('Justify', 'e2pdf'),
                    'Border Color' => __('Border Color', 'e2pdf'),
                    'Border Radius' => __('Border Radius', 'e2pdf'),
                    'Line Height' => __('Line Height', 'e2pdf'),
                    'Width' => __('Width', 'e2pdf'),
                    'Height' => __('Height', 'e2pdf'),
                    'Value' => __('Value', 'e2pdf'),
                    'Font' => __('Font', 'e2pdf'),
                    'Option' => __('Option', 'e2pdf'),
                    'Group' => __('Group', 'e2pdf'),
                    'Type' => __('Type', 'e2pdf'),
                    'Scale' => __('Scale', 'e2pdf'),
                    'Width&Height' => __('Width&Height', 'e2pdf'),
                    'Choose Image' => __('Choose Image', 'e2pdf'),
                    'Options' => __('Options', 'e2pdf'),
                    'PDF Upload' => __('PDF Upload', 'e2pdf'),
                    'Global Actions' => __('Global Actions', 'e2pdf'),
                    'Global Properties' => __('Global Properties', 'e2pdf'),
                    'Connection' => __('Connection', 'e2pdf'),
                    'Map Field' => __('Map Field', 'e2pdf'),
                    'Insert Mapped' => __('Insert Mapped', 'e2pdf'),
                    'Resize' => __('Resize', 'e2pdf'),
                    'Copy' => __('Copy', 'e2pdf'),
                    'Cut' => __('Cut', 'e2pdf'),
                    'Paste' => __('Paste', 'e2pdf'),
                    'Paste in Place' => __('Paste in Place', 'e2pdf'),
                    'Reset' => __('Reset', 'e2pdf'),
                    'Apply To Elements' => __('Apply To Elements', 'e2pdf'),
                    'Style will be applied to all elements of this type! Continue?' => __('Style will be applied to all elements of this type! Continue?', 'e2pdf'),
                    'Properties will be reset! Continue?' => __('Properties will be reset! Continue?', 'e2pdf'),
                    'Apply' => __('Apply', 'e2pdf'),
                    'Dynamic Height' => __('Dynamic Height', 'e2pdf'),
                    'Multipage' => __('Multipage', 'e2pdf'),
                    'Text Align' => __('Text Align', 'e2pdf'),
                    'Read-Only' => __('Read-Only', 'e2pdf'),
                    'Multiline' => __('Multiline', 'e2pdf'),
                    'Required' => __('Required', 'e2pdf'),
                    'Page Options' => __('Page Options', 'e2pdf'),
                    'Direction' => __('Direction', 'e2pdf'),
                    'Hide' => __('Hide', 'e2pdf'),
                    'Unhide' => __('Unhide', 'e2pdf'),
                    'Password' => __('Password', 'e2pdf'),
                    'Visual Mapper' => __('Visual Mapper', 'e2pdf'),
                    'Parent' => __('Parent', 'e2pdf'),
                    '--- Select ---' => __('--- Select ---', 'e2pdf'),
                    'Something went wrong!' => __('Something went wrong!', 'e2pdf'),
                    'Activated' => __('Activated', 'e2pdf'),
                    'Not Activated' => __('Not Activated', 'e2pdf'),
                    'Page ID' => __('Page ID', 'e2pdf'),
                    'Page ID inside Upload PDF' => __('Page ID inside Upload PDF', 'e2pdf'),
                    'Render Fields from Upload PDF' => __('Render Fields from Upload PDF', 'e2pdf'),
                    'Delete created E2Pdf Fields' => __('Delete created E2Pdf Fields', 'e2pdf'),
                    'Keep Image Ratio' => __('Keep Image Ratio', 'e2pdf'),
                    'Keep Lower Size' => __('Keep Lower Size', 'e2pdf'),
                    'Lock Aspect Ratio' => __('Lock Aspect Ratio', 'e2pdf'),
                    'Fill Image' => __('Fill Image', 'e2pdf'),
                    'Page' => __('Page', 'e2pdf'),
                    'Resolution' => __('Resolution', 'e2pdf'),
                    'Disable Text to Image' => __('Disable Text to Image', 'e2pdf'),
                    'Confirmation Code' => __('Confirmation Code', 'e2pdf'),
                    'Code' => __('Code', 'e2pdf'),
                    'Auto' => __('Auto', 'e2pdf'),
                    'Actions' => __('Actions', 'e2pdf'),
                    'Save' => __('Save', 'e2pdf'),
                    'Horizontal Align' => __('Horizontal Align', 'e2pdf'),
                    'Vertical Align' => __('Vertical Align', 'e2pdf'),
                    'Middle' => __('Middle', 'e2pdf'),
                    'Apply If' => __('Apply If', 'e2pdf'),
                    'Action' => __('Action', 'e2pdf'),
                    'Property' => __('Property', 'e2pdf'),
                    'If' => __('If', 'e2pdf'),
                    'Condition' => __('Condition', 'e2pdf'),
                    'Any' => __('Any', 'e2pdf'),
                    'All' => __('All', 'e2pdf'),
                    'Sort' => __('Sort', 'e2pdf'),
                    'E-Signature' => __('E-Signature', 'e2pdf'),
                    'Contact' => __('Contact', 'e2pdf'),
                    'Location' => __('Location', 'e2pdf'),
                    'Reason' => __('Reason', 'e2pdf'),
                    'Placeholder' => __('Placeholder', 'e2pdf'),
                    'Length' => __('Length', 'e2pdf'),
                    'Comb' => __('Comb', 'e2pdf'),
                    'None' => __('None', 'e2pdf'),
                    'Highlight' => __('Highlight', 'e2pdf'),
                    'Invert' => __('Invert', 'e2pdf'),
                    'Outline' => __('Outline', 'e2pdf'),
                    'Push' => __('Push', 'e2pdf'),
                    'Title' => __('Title', 'e2pdf'),
                    'Status' => __('Status', 'e2pdf'),
                    'Add Action' => __('Add Action', 'e2pdf'),
                    'Shortcodes' => __('Shortcodes', 'e2pdf'),
                    'Labels' => __('Labels', 'e2pdf'),
                    'Field Values' => __('Field Values', 'e2pdf'),
                    'Field Names' => __('Field Names', 'e2pdf'),
                    'Field Name' => __('Field Name', 'e2pdf'),
                    'As Field Name' => __('As Field Name', 'e2pdf'),
                    'Confirm' => __('Confirm', 'e2pdf'),
                    'Cancel' => __('Cancel', 'e2pdf'),
                    'Hide (If Empty)' => __('Hide (If Empty)', 'e2pdf'),
                    'Hide Page (If Empty)' => __('Hide Page (If Empty)', 'e2pdf'),
                    'Replace Value' => __('Replace Value', 'e2pdf'),
                    'Auto-Close' => __('Auto-Close', 'e2pdf'),
                    'New Lines to BR' => __('New Lines to BR', 'e2pdf'),
                    'Disable WYSIWYG Editor' => __('Disable WYSIWYG Editor', 'e2pdf'),
                    'CSS Priority' => __('CSS Priority', 'e2pdf'),
                    'CSS Style' => __('CSS Style', 'e2pdf'),
                    'Enabling WYSIWYG can affect "HTML" Source' => __('Enabling WYSIWYG can affect "HTML" Source', 'e2pdf'),
                    'Hidden Fields' => __('Hidden Fields', 'e2pdf'),
                    'Error Message' => __('Error Message', 'e2pdf'),
                    'Redirect URL' => __('Redirect URL', 'e2pdf'),
                    'Element' => __('Element', 'e2pdf'),
                    'Elements' => __('Elements', 'e2pdf'),
                    'Position Top' => __('Position Top', 'e2pdf'),
                    'Position Left' => __('Position Left', 'e2pdf'),
                    'Padding Top' => __('Padding Top', 'e2pdf'),
                    'Padding Bottom' => __('Padding Bottom', 'e2pdf'),
                    'Padding Left' => __('Padding Left', 'e2pdf'),
                    'Padding Right' => __('Padding Right', 'e2pdf'),
                    'Margin Top' => __('Margin Top', 'e2pdf'),
                    'Margin Bottom' => __('Margin Bottom', 'e2pdf'),
                    'Margin Left' => __('Margin Left', 'e2pdf'),
                    'Margin Right' => __('Margin Right', 'e2pdf'),
                    'Border Top' => __('Border Top', 'e2pdf'),
                    'Border Bottom' => __('Border Bottom', 'e2pdf'),
                    'Border Left' => __('Border Left', 'e2pdf'),
                    'Border Right' => __('Border Right', 'e2pdf'),
                    'Field' => __('Field', 'e2pdf'),
                    'Style' => __('Style', 'e2pdf'),
                    'Lock / Hide' => __('Lock / Hide', 'e2pdf'),
                    'Font Color' => __('Font Color', 'e2pdf'),
                    'Font Size' => __('Font Size', 'e2pdf'),
                    'Rotation' => __('Rotation', 'e2pdf'),
                    'Preg Replace Pattern' => __('Preg Replace Pattern', 'e2pdf'),
                    'Preg Replace Replacement' => __('Preg Replace Replacement', 'e2pdf'),
                    'Preg Match All Pattern' => __('Preg Match All Pattern', 'e2pdf'),
                    'Preg Match All Output' => __('Preg Match All Output', 'e2pdf'),
                    'Preg Filters' => __('Preg Filters', 'e2pdf'),
                    'Char Spacing' => __('Char Spacing', 'e2pdf'),
                    'Color' => __('Color', 'e2pdf'),
                    'QR Code' => __('QR Code', 'e2pdf'),
                    'Barcode' => __('Barcode', 'e2pdf'),
                    'Format' => __('Format', 'e2pdf'),
                    'Precision' => __('Precision', 'e2pdf'),
                    'L - Smallest' => __('L - Smallest', 'e2pdf'),
                    'M - Medium' => __('M - Medium', 'e2pdf'),
                    'Q - High' => __('Q - High', 'e2pdf'),
                    'H - Best' => __('H - Best', 'e2pdf'),
                    'All Templates for this Website will be deactivated! Continue?' => __('All Templates for this Website will be deactivated! Continue?', 'e2pdf'),
                    'Pre-uploaded PDF will be removed from E2Pdf Template! Continue?' => __('Pre-uploaded PDF will be removed from E2Pdf Template! Continue?', 'e2pdf'),
                    'Quiet Zone Size' => __('Quiet Zone Size', 'e2pdf'),
                    'Hide Label' => __('Hide Label', 'e2pdf'),
                    'Lock' => __('Lock', 'e2pdf'),
                    'Unlock' => __('Unlock', 'e2pdf'),
                    'Opacity' => __('Opacity', 'e2pdf'),
                    'Auto Font Size' => __('Auto Font Size', 'e2pdf'),
                    'Max Upload File Size' => __('Max Upload File Size', 'e2pdf'),
                    'The bulk export task will be removed! Continue?' => __('The bulk export task will be removed! Continue?', 'e2pdf'),
                    'The bulk export task will be stopped! Continue?' => __('The bulk export task will be stopped! Continue?', 'e2pdf'),
                    'The bulk export task will be started! Continue?' => __('The bulk export task will be started! Continue?', 'e2pdf'),
                    'Search...' => __('Search...', 'e2pdf'),
                    'Show Element' => __('Show Element', 'e2pdf'),
                    'Hide Element' => __('Hide Element', 'e2pdf'),
                    'Show Page' => __('Show Page', 'e2pdf'),
                    'Hide Page' => __('Hide Page', 'e2pdf'),
                    'Change to' => __('Change to', 'e2pdf'),
                    'Merge' => __('Merge', 'e2pdf'),
                    'Change Property' => __('Change Property', 'e2pdf'),
                    'Insert Before' => __('Insert Before', 'e2pdf'),
                    'Insert After' => __('Insert After', 'e2pdf'),
                    'Full Replacement' => __('Full Replacement', 'e2pdf'),
                    'Search / Replace' => __('Search / Replace', 'e2pdf'),
                    'Contains' => __('Contains', 'e2pdf'),
                    'Not Contains' => __('Not Contains', 'e2pdf'),
                    'In Array' => __('In Array', 'e2pdf'),
                    'Array Key Exists' => __('Array Key Exists', 'e2pdf'),
                    'Else' => __('Else', 'e2pdf'),
                    'Append' => __('Append', 'e2pdf'),
                    'Vertical' => __('Vertical', 'e2pdf'),
                    'Horizontal' => __('Horizontal', 'e2pdf'),
                    'Palette' => __('Palette', 'e2pdf'),
                    'Line / Stroke Color' => __('Line / Stroke Color', 'e2pdf'),
                    'Graph' => __('Graph', 'e2pdf'),
                    'Markers' => __('Markers', 'e2pdf'),
                    'Grid' => __('Grid', 'e2pdf'),
                    'Axis' => __('Axis', 'e2pdf'),
                    'Legend' => __('Legend', 'e2pdf'),
                    'Structure' => __('Structure', 'e2pdf'),
                    'Space' => __('Space', 'e2pdf'),
                    'Position' => __('Position', 'e2pdf'),
                    'Vertical Label' => __('Vertical Label', 'e2pdf'),
                    'Horizontal Label' => __('Horizontal Label', 'e2pdf'),
                    'Label' => __('Label', 'e2pdf'),
                    'Axis Overlap' => __('Axis Overlap', 'e2pdf'),
                    'Grid Spacing' => __('Grid Spacing', 'e2pdf'),
                    'Grid Spacing (V)' => __('Grid Spacing (V)', 'e2pdf'),
                    'Grid Spacing (H)' => __('Grid Spacing (H)', 'e2pdf'),
                    'Grid Division (V)' => __('Grid Division (V)', 'e2pdf'),
                    'Grid Division (H)' => __('Grid Division (H)', 'e2pdf'),
                    'Axis Color' => __('Axis Color', 'e2pdf'),
                    'Grid Color' => __('Grid Color', 'e2pdf'),
                    'Bar Label Color' => __('Bar Label Color', 'e2pdf'),
                    'Position (V)' => __('Position (V)', 'e2pdf'),
                    'Position (H)' => __('Position (H)', 'e2pdf'),
                    'Bar Labels' => __('Bar Labels', 'e2pdf'),
                    'Marker' => __('Marker', 'e2pdf'),
                    'Grid Subdivision Color' => __('Grid Subdivision Color', 'e2pdf'),
                    'Sub Divisions' => __('Sub Divisions', 'e2pdf'),
                    'Axis (V)' => __('Axis (V)', 'e2pdf'),
                    'Axis (H)' => __('Axis (H)', 'e2pdf'),
                    'Text' => __('Text', 'e2pdf'),
                    'Enable' => __('Enable', 'e2pdf'),
                    'Min' => __('Min', 'e2pdf'),
                    'Max' => __('Max', 'e2pdf'),
                    'Fill Under' => __('Fill Under', 'e2pdf'),
                    'Reverse' => __('Reverse', 'e2pdf'),
                    'Percentage' => __('Percentage', 'e2pdf'),
                    'Legend Text Side' => __('Legend Text Side', 'e2pdf'),
                    'Columns' => __('Columns', 'e2pdf'),
                    'Padding (X)' => __('Padding (X)', 'e2pdf'),
                    'Padding (Y)' => __('Padding (Y)', 'e2pdf'),
                    'Stroke Color' => __('Stroke Color', 'e2pdf'),
                    'Stroke Width' => __('Stroke Width', 'e2pdf'),
                    'Bubble Scale' => __('Bubble Scale', 'e2pdf'),
                    'Units' => __('Units', 'e2pdf'),
                    'Increment' => __('Increment', 'e2pdf'),
                    'Stack Group' => __('Stack Group', 'e2pdf'),
                    'Line Dataset' => __('Line Dataset', 'e2pdf'),
                    'Project Angle' => __('Project Angle', 'e2pdf'),
                    'Legends' => __('Legends', 'e2pdf'),
                    'Colors' => __('Colors', 'e2pdf'),
                    'Line Curve' => __('Line Curve', 'e2pdf'),
                    'Margin (H)' => __('Margin (H)', 'e2pdf'),
                    'Margin (V)' => __('Margin (V)', 'e2pdf'),
                    'Units Label' => __('Units Label', 'e2pdf'),
                    'Dynamic Line / Stroke Color' => __('Dynamic Line / Stroke Color', 'e2pdf'),
                    'Dynamic Marker Color' => __('Dynamic Marker Color', 'e2pdf'),
                    'Inner' => __('Inner', 'e2pdf'),
                    'Outer' => __('Outer', 'e2pdf'),
                    'Align' => __('Align', 'e2pdf'),
                    'Offset (X)' => __('Offset (X)', 'e2pdf'),
                    'Offset (Y)' => __('Offset (Y)', 'e2pdf'),
                    'Link URL' => __('Link URL', 'e2pdf'),
                    'Link Type' => __('Link Type', 'e2pdf'),
                    'Link Label' => __('Link Label', 'e2pdf'),
                    'Url' => __('Url', 'e2pdf'),
                    'Attachment' => __('Attachment', 'e2pdf'),
                    'Image' => __('Image', 'e2pdf'),
                    'Media Library' => __('Media Library', 'e2pdf'),
                    'Underline' => __('Underline', 'e2pdf'),
                    'Page Number' => __('Page Number', 'e2pdf'),
                    'Adjust Page Number' => __('Adjust Page Number', 'e2pdf'),
                    'Adjust Page Total' => __('Adjust Page Total', 'e2pdf'),
                    'Preload Images' => __('Preload Images', 'e2pdf'),
                    'Hooks' => __('Hooks', 'e2pdf'),
                    'Display PDF download at' => __('Display PDF download at', 'e2pdf'),
                    'Optimization' => __('Optimization', 'e2pdf'),
                    'Inherit' => __('Inherit', 'e2pdf'),
                    'Not Optimized' => __('Not Optimized', 'e2pdf'),
                    'Low Quality' => __('Low Quality', 'e2pdf'),
                    'Basic Quality' => __('Basic Quality', 'e2pdf'),
                    'Good Quality' => __('Good Quality', 'e2pdf'),
                    'Best Quality' => __('Best Quality', 'e2pdf'),
                    'Ultra Quality' => __('Ultra Quality', 'e2pdf'),
                    'Error: Empty "if" and "value" detected in action condition' => __('Error: Empty "if" and "value" detected in action condition', 'e2pdf'),
                    'No Read-Only' => __('No Read-Only', 'e2pdf'),
                    'No Border' => __('No Border', 'e2pdf'),
                    'Quick Props' => __('Quick Props', 'e2pdf'),
                    'The Template ID used in the backup will be overwritten. Continue?' => __('The Template ID used in the backup will be overwritten. Continue?', 'e2pdf'),
                    /* translators: %d: Template ID */
                    'This will overwrite the Template ID "%d". Continue?' => __('This will overwrite the Template ID "%d". Continue?', 'e2pdf'),
                    'Filter' => __('Filter...', 'e2pdf'),
                    'Not linked' => __('Not linked', 'e2pdf'),
                    'Inner Radius' => __('Inner Radius', 'e2pdf'),
                    'Start Angle' => __('Start Angle', 'e2pdf'),
                    'Key Labels' => __('Key Labels', 'e2pdf'),
                    'Amount Labels' => __('Amount Labels', 'e2pdf'),
                    'Percent Labels' => __('Percent Labels', 'e2pdf'),
                ];
                break;
            case 'params':
                $nonces = [];
                $caps = $this->helper->get_caps();
                foreach ($caps as $cap) {
                    $nonces[$cap['cap']] = current_user_can('manage_options') || current_user_can($cap['cap']) ? wp_create_nonce($cap['cap']) : '';
                }
                $controller_e2pdf_templates = new Controller_E2pdf_Templates();
                $model_e2pdf_extension = new Model_E2pdf_Extension();
                $data = [
                    'nonce' => $nonces,
                    'plugins_url' => plugins_url('', $this->helper->get('plugin_file_path')),
                    'upload_url' => $this->helper->get_upload_url(),
                    'license_type' => $this->helper->get('license')->get('type'),
                    'upload_max_filesize' => $this->helper->load('files')->get_upload_max_filesize(),
                    'extensions' => $model_e2pdf_extension->extensions(),
                    'template_sizes' => $controller_e2pdf_templates->get_sizes_list(),
                    'css_styles' => array_keys($this->helper->load('properties')->css_styles()),
                    'undo_limit' => get_option('e2pdf_undo_limit', '20'),
                    'extension_hooks' => apply_filters('e2pdf_extension_hooks', []),
                ];
                break;
            default:
                break;
        }
        return $data;
    }

    // requirenments
    public function requirenments() {
        if (version_compare(PHP_VERSION, '5.4', '<')) {
            throw new Exception(
                /* translators: %s: PHP Version */
                sprintf(__('E2Pdf requires PHP version 5.4 or later. Your PHP version is %s', 'e2pdf'), PHP_VERSION)
            );
        }

        if (!function_exists('curl_version')) {
            throw new Exception(
                /* translators: %s: PHP Extension */
                sprintf(__('The PHP %s extension is required', 'e2pdf'), 'CURL')
            );
        }
    }

    // current_screen action
    public function action_current_screen() {
        $current_screen = get_current_screen();
        if (!$current_screen || !in_array($current_screen->id, $this->e2pdf_admin_pages, false)) {
            return;
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if ($current_screen->id == 'toplevel_page_e2pdf' || ($current_screen->id == 'e2pdf_page_e2pdf-templates' && isset($_GET['action']) && $_GET['action'] == 'edit')) {
            add_filter('admin_body_class', [&$this, 'filter_admin_body_loading_class']);
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if ($current_screen->id == 'e2pdf_page_e2pdf-templates' && !isset($_GET['action'])) {
            $screen_option = [
                'label' => __('Templates per page', 'e2pdf') . ':',
                'default' => (int) get_option('e2pdf_templates_screen_per_page', '20'),
                'option' => 'e2pdf_templates_screen_per_page',
            ];
            add_screen_option('per_page', $screen_option);
        }
        $this->helper->load('license')->load();
    }

    // wp_loaded action
    public function action_wp_loaded() {
        if (get_option('e2pdf_adobesign_refresh_token') && !get_transient('e2pdf_adobesign_refresh_token')) {
            new Model_E2pdf_AdobeSign();
        }
    }

    // activate website wrapper
    public function activate($network = false) {
        global $wpdb;

        try {
            $this->requirenments();
            if (is_multisite() && $network) {
                foreach ($wpdb->get_col('SELECT blog_id FROM `' . $wpdb->blogs . '`') as $blog_id) {
                    $this->activate_site($blog_id);
                }
            } else {
                $this->activate_site();
            }
        } catch (Exception $ex) {
            delete_option('e2pdf_db_lock');
            echo '<div style="line-height: 70px;">';
            echo $ex->getMessage();
            echo '</div>';
            exit();
        }
    }

    // deactivate website wrapper
    public function deactivate($network = false) {
        global $wpdb;
        if (is_multisite() && $network) {
            foreach ($wpdb->get_col('SELECT blog_id FROM `' . $wpdb->blogs . '`') as $blog_id) {
                $this->deactivate_site($blog_id);
            }
        } else {
            $this->deactivate_site();
        }
    }

    // wpmu_new_blog action
    public function action_wpmu_new_blog($blog_id) {
        if (is_plugin_active_for_network('e2pdf/e2pdf.php')) {
            $this->activate_site($blog_id);
        }
    }

    // activate site
    public function activate_site($blog_id = false) {
        global $wpdb;

        $db_prefix = $wpdb->prefix;

        if ($blog_id) {
            switch_to_blog($blog_id);
            $db_prefix = $wpdb->get_blog_prefix($blog_id);
            if (!is_main_site($blog_id)) {
                $this->helper->set('upload_dir', $this->helper->get_wp_upload_dir('basedir') . '/e2pdf/');
                $this->helper->set('tmp_dir', $this->helper->get('upload_dir') . 'tmp/');
                $this->helper->set('cache_dir', $this->helper->get('upload_dir') . 'tmp/cache/');
                $this->helper->set('pdf_dir', $this->helper->get('upload_dir') . 'pdf/');
                $this->helper->set('fonts_dir', $this->helper->get('upload_dir') . 'fonts/');
                $this->helper->set('tpl_dir', $this->helper->get('upload_dir') . 'tpl/');
                $this->helper->set('viewer_dir', $this->helper->get('upload_dir') . 'viewer/');
                $this->helper->set('bulk_dir', $this->helper->get('upload_dir') . 'bulks/');
                $this->helper->set('wpcf7_dir', $this->helper->get('upload_dir') . 'wpcf7/');
            }
        }

        $dirs = [
            $this->helper->get('upload_dir'),
            $this->helper->get('tmp_dir'),
            $this->helper->get('cache_dir'),
            $this->helper->get('pdf_dir'),
            $this->helper->get('fonts_dir'),
            $this->helper->get('tpl_dir'),
            $this->helper->get('viewer_dir'),
            $this->helper->get('bulk_dir'),
            $this->helper->get('wpcf7_dir'),
        ];

        if (!is_main_site($blog_id)) {
            array_unshift($dirs, $this->helper->get_wp_upload_dir('basedir'));
        }

        foreach ($dirs as $dir) {
            if ($this->helper->create_dir($dir)) {
                if ($dir == $this->helper->get('fonts_dir')) {
                    if (!file_exists($this->helper->get('fonts_dir') . 'NotoSans-Regular.ttf') || version_compare(get_option('e2pdf_version'), '1.10.05', '<')) {
                        copy($this->helper->get('plugin_dir') . 'data/fonts/NotoSans-Regular.ttf', $this->helper->get('fonts_dir') . 'NotoSans-Regular.ttf');
                    }
                } elseif ($dir == $this->helper->get('viewer_dir')) {
                    if (!file_exists($this->helper->get('viewer_dir') . 'style.css')) {
                        $this->helper->create_file($this->helper->get('viewer_dir') . 'style.css');
                    }
                } elseif ($dir == $this->helper->get('bulk_dir') || $dir == $this->helper->get('cache_dir') || $dir == $this->helper->get('tmp_dir')) {
                    $htaccess = $dir . '.htaccess';
                    if (!file_exists($htaccess)) {
                        $this->helper->create_file($htaccess, 'DENY FROM ALL');
                    }
                }
            } else {
                throw new Exception(
                    /* translators: %s: directory */
                    sprintf(__("Can't create folder %s", 'e2pdf'), $dir)
                );
            }
        }

        $this->helper->load('db')->db_init($db_prefix);

        if (get_option('e2pdf_version') === false) {
            update_option('e2pdf_download_loader', '1');
            update_option('e2pdf_api_protocol', (function_exists('sodium_crypto_box_seal') || file_exists(ABSPATH . WPINC . '/sodium_compat/autoload.php')) ? '2' : '1');
        }

        if (class_exists('TRP_Translate_Press')) {
            if (get_option('e2pdf_pdf_translation') === false && get_option('e2pdf_translatepress_translation') !== false) {
                update_option('e2pdf_pdf_translation', get_option('e2pdf_translatepress_translation'));
            }
        }

        if (get_option('e2pdf_pdf_translation_check') === false) {
            if (get_option('e2pdf_pdf_translation') === false && get_option('e2pdf_version') !== false && function_exists('icl_register_string')) {
                update_option('e2pdf_pdf_translation', '0');
            }
            update_option('e2pdf_pdf_translation_check', '1');
        }

        if (get_option('e2pdf_access_check') === false) {
            if (get_option('e2pdf_version') !== false) {
                update_option('e2pdf_access_check', '0');
            } else {
                update_option('e2pdf_access_check', '1');
            }
        }

        if (get_option('e2pdf_ssl_verify') === false) {
            if (get_option('e2pdf_version') !== false) {
                update_option('e2pdf_ssl_verify', '0');
            } else {
                update_option('e2pdf_ssl_verify', '1');
            }
        }

        if (get_option('e2pdf_processor') == '2') {
            update_option('e2pdf_processor', '0');
        }

        if (get_option('e2pdf_version') !== $this->helper->get('version')) {
            update_option('e2pdf_version', $this->helper->get('version'));
        }

        if (get_option('e2pdf_nonce_key') === false) {
            if (function_exists('wp_generate_password')) {
                update_option('e2pdf_nonce_key', wp_generate_password('64'));
            }
        }

        if (get_option('e2pdf_wc_invoice_template_id') !== false) {
            update_option('e2pdf_wc_my_orders_actions_template_id', get_option('e2pdf_wc_invoice_template_id'));
        }
        if (get_option('e2pdf_wc_invoice_statuses') !== false) {
            update_option('e2pdf_wc_my_orders_actions_template_id_status', get_option('e2pdf_wc_invoice_statuses'));
        }
        if (get_option('e2pdf_wc_checkout_template_id_order') !== false) {
            update_option('e2pdf_wc_checkout_template_id_priority', get_option('e2pdf_wc_checkout_template_id_order'));
        }
        if (get_option('e2pdf_wc_cart_template_id_order') !== false) {
            update_option('e2pdf_wc_cart_template_id_priority', get_option('e2pdf_wc_cart_template_id_order'));
        }
        if (get_option('e2pdf_version') && version_compare(get_option('e2pdf_version'), '1.16.14', '<') && get_option('e2pdf_wc_cart_template_id') && get_option('e2pdf_wc_cart_template_id_priority') === false) {
            update_option('e2pdf_wc_cart_template_id_priority', '99');
        }

        if (get_option('e2pdf_zapier_api_key') === false) {
            if (function_exists('wp_generate_password')) {
                update_option('e2pdf_zapier_api_key', strtoupper(wordwrap(wp_generate_password('24', false), 4, '-', true)));
            }
        }

        if (get_option('e2pdf_adobe_api_key') === false) {
            if (function_exists('wp_generate_password')) {
                update_option('e2pdf_adobe_api_key', strtoupper(wordwrap(wp_generate_password('24', false), 4, '-', true)));
            }
        }

        if (get_option('e2pdf_gdrive_api_key') === false) {
            if (function_exists('wp_generate_password')) {
                update_option('e2pdf_gdrive_api_key', strtoupper(wordwrap(wp_generate_password('24', false), 4, '-', true)));
            }
        }

        if (get_option('e2pdf_mcp_api_url') === false) {
            if (function_exists('wp_generate_password')) {
                update_option('e2pdf_mcp_api_url', strtoupper(wordwrap(wp_generate_password('24', false), 4, '-', true)));
            }
        }

        if (get_option('e2pdf_mcp_api_key') === false) {
            if (function_exists('wp_generate_password')) {
                update_option('e2pdf_mcp_api_key', wp_generate_password('64', false));
            }
        }

        if (get_option('e2pdf_adobe_api_version') === false) {
            if (get_option('e2pdf_adobesign_client_id', '') && get_option('e2pdf_adobesign_client_secret', '')) {
                update_option('e2pdf_adobe_api_version', '0');
            } else {
                update_option('e2pdf_adobe_api_version', '1');
            }
        }

        if ((int) get_option('e2pdf_templates_screen_per_page', '20') <= 0) {
            update_option('e2pdf_templates_screen_per_page', '20');
        }

        delete_option('e2pdf_developer');
        delete_option('e2pdf_developer_ips');
        delete_option('e2pdf_translatepress_translation');
        delete_option('e2pdf_wc_invoice_template_id');
        delete_option('e2pdf_wc_invoice_statuses');
        delete_option('e2pdf_wc_checkout_template_id_order');
        delete_option('e2pdf_wc_cart_template_id_order');
        delete_option('e2pdf_hash_timeout');
        delete_option('e2pdf_new_edit_layout');

        $license = $this->helper->load('license');
        if ($license && method_exists($license, 'activate')) {
            $license->activate();
        }

        wp_clear_scheduled_hook('e2pdf_cronjob');
        if (!wp_next_scheduled('e2pdf_cache_tmp_cron')) {
            wp_schedule_event(time(), 'daily', 'e2pdf_cache_tmp_cron');
        }

        if ($blog_id) {
            restore_current_blog();
            $this->helper->set('upload_dir', $this->helper->get_wp_upload_dir('basedir') . '/e2pdf/');
            $this->helper->set('tmp_dir', $this->helper->get('upload_dir') . 'tmp/');
            $this->helper->set('cache_dir', $this->helper->get('upload_dir') . 'tmp/cache/');
            $this->helper->set('pdf_dir', $this->helper->get('upload_dir') . 'pdf/');
            $this->helper->set('fonts_dir', $this->helper->get('upload_dir') . 'fonts/');
            $this->helper->set('tpl_dir', $this->helper->get('upload_dir') . 'tpl/');
            $this->helper->set('viewer_dir', $this->helper->get('upload_dir') . 'viewer/');
            $this->helper->set('bulk_dir', $this->helper->get('upload_dir') . 'bulks/');
            $this->helper->set('wpcf7_dir', $this->helper->get('upload_dir') . 'wpcf7/');
        }
    }

    // deactivate site
    public function deactivate_site($blog_id = false) {
        if ($blog_id) {
            switch_to_blog($blog_id);
        }
        wp_clear_scheduled_hook('e2pdf_bulk_export_cron');
        wp_clear_scheduled_hook('e2pdf_cache_pdfs_cron');
        wp_clear_scheduled_hook('e2pdf_cache_tmp_cron');
        if ($blog_id) {
            restore_current_blog();
        }
    }

    // uninstall
    public static function uninstall() {
        global $wpdb;

        if (is_multisite()) {
            foreach ($wpdb->get_col('SELECT blog_id FROM `' . $wpdb->blogs . '`') as $blog_id) {
                self::uninstall_site($blog_id);
            }
        } else {
            self::uninstall_site();
        }
    }

    // uninstall site
    public static function uninstall_site($blog_id = false) {
        global $wpdb;

        $db_prefix = $wpdb->prefix;
        $helper = Helper_E2pdf_Helper::instance();

        if ($blog_id) {
            switch_to_blog($blog_id);
            $db_prefix = $wpdb->get_blog_prefix($blog_id);
            $helper->set('upload_dir', $helper->get_wp_upload_dir('basedir') . '/e2pdf/');
            $helper->set('tmp_dir', $helper->get('upload_dir') . 'tmp/');
            $helper->set('cache_dir', $helper->get('upload_dir') . 'tmp/cache/');
            $helper->set('pdf_dir', $helper->get('upload_dir') . 'pdf/');
            $helper->set('fonts_dir', $helper->get('upload_dir') . 'fonts/');
            $helper->set('tpl_dir', $helper->get('upload_dir') . 'tpl/');
            $helper->set('viewer_dir', $helper->get('upload_dir') . 'viewer/');
            $helper->set('bulk_dir', $helper->get('upload_dir') . 'bulks/');
            $helper->set('wpcf7_dir', $helper->get('upload_dir') . 'wpcf7/');
        }

        wp_clear_scheduled_hook('e2pdf_bulk_export_cron');
        wp_clear_scheduled_hook('e2pdf_cache_pdfs_cron');
        wp_clear_scheduled_hook('e2pdf_cache_tmp_cron');

        if (get_option('e2pdf_uninstall_data', '0')) {
            $model_e2pdf_api = new Model_E2pdf_Api();
            $model_e2pdf_api->set(
                [
                    'action' => 'common/uninstall',
                ]
            );
            $model_e2pdf_api->request();

            $options = Model_E2pdf_Options::get_options();
            foreach ($options as $option_key => $option_value) {
                delete_option($option_key);
            }
            delete_option('e2pdf_adobe_api_key');
            delete_option('e2pdf_gdrive_api_key');
            delete_option('e2pdf_adobe_api_version');
            delete_option('e2pdf_cache_tmp_ttl');
            delete_option('e2pdf_pdf_translation_check');
            delete_option('e2pdf_db_lock');
            delete_option('e2pdf_db_version');

            // phpcs:disable WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.NotPrepared
            $wpdb->query('DROP TABLE IF EXISTS `' . $db_prefix . 'e2pdf_templates`');
            $wpdb->query('DROP TABLE IF EXISTS `' . $db_prefix . 'e2pdf_entries`');
            $wpdb->query('DROP TABLE IF EXISTS `' . $db_prefix . 'e2pdf_datasets`');
            $wpdb->query('DROP TABLE IF EXISTS `' . $db_prefix . 'e2pdf_pages`');
            $wpdb->query('DROP TABLE IF EXISTS `' . $db_prefix . 'e2pdf_elements`');
            $wpdb->query('DROP TABLE IF EXISTS `' . $db_prefix . 'e2pdf_revisions`');
            $wpdb->query('DROP TABLE IF EXISTS `' . $db_prefix . 'e2pdf_bulks`');
            // phpcs:enable
            // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
            $wpdb->query($wpdb->prepare('DELETE FROM `' . $db_prefix . 'options` WHERE option_name LIKE %s OR option_name LIKE %s', '_transient_e2pdf_%', '_transient_timeout_e2pdf_%'));

            $helper->delete_upload_dir();

            $caps = $helper->get_caps();
            $roles = wp_roles()->get_names();
            foreach ($roles as $role_key => $sub_role) {
                $role = get_role($role_key);
                foreach ($caps as $cap_key => $cap) {
                    $role->remove_cap($cap_key);
                }
            }
        }

        if ($blog_id) {
            restore_current_blog();
            $helper->set('upload_dir', $helper->get_wp_upload_dir('basedir') . '/e2pdf/');
        }
    }
}
