<?php

/**
 * File: /model/e2pdf-extension.php
 *
 * @package  E2Pdf
 * @license  GPLv3
 * @link     https://e2pdf.com
 */
if (!defined('ABSPATH')) {
    die('Access denied.');
}

class Model_E2pdf_Extension extends Model_E2pdf_Model {

    private $extension;

    public function load($name) {
        if (!is_string($name) || in_array($name, get_option('e2pdf_disabled_extensions', []), true)) {
            return false;
        }
        $class = 'Extension_E2pdf_' . ucfirst($name);
        if (class_exists($class)) {
            $extension = new $class();
            if ($extension->active()) {
                $this->extension = $extension;
                return true;
            }
        }
        return false;
    }

    public function loaded($extension) {
        if ($this->extension() && method_exists($this->extension(), 'info')) {
            $info = $this->extension()->info();
            if (isset($info[$extension])) {
                return true;
            }
        }
        return false;
    }

    public function info($attr = false) {
        if ($this->extension() && method_exists($this->extension(), 'info')) {
            return $this->extension()->info($attr);
        }
        return false;
    }

    public function extension() {
        return $this->extension;
    }

    public function set($attr, $value) {
        if ($this->extension() && method_exists($this->extension(), 'set')) {
            return $this->extension()->set($attr, $value);
        }
        return false;
    }

    public function patch($key = false, $value = false, $entry = null) {
        if ($this->extension()) {
            switch ($key) {
                case 'args':
                    if (!empty($value)) {
                        $this->extension()->set($key, $value);
                        if ($entry) {
                            $entry->set_data($key, $this->extension()->get($key));
                        }
                    }
                    break;
                default:
                    if ($value !== false) {
                        $this->extension()->set($key, $value);
                        if ($entry) {
                            $entry->set_data($key, $this->extension()->get($key));
                        }
                    }
                    break;
            }
        }
    }

    public function get($attr) {
        if ($this->extension() && method_exists($this->extension(), 'get')) {
            return $this->extension()->get($attr);
        }
        return false;
    }

    public function verify() {
        if ($this->extension() && method_exists($this->extension(), 'verify')) {
            return $this->extension()->verify();
        }
        return false;
    }

    public function access($atts = [], $user_id = 0) {
        if ($this->extension() && method_exists($this->extension(), 'access')) {
            $atts = $this->extension()->access($atts, $user_id);
            $atts = apply_filters('e2pdf_shortcode_extension_' . $this->extension()->info('key') . '_access', $atts, $user_id, $this->extension());
        }
        return (array) apply_filters('e2pdf_shortcode_extension_access', $atts, $user_id, $this->extension());
    }

    public function import($xml, $options = []) {
        if ($this->extension() && method_exists($this->extension(), 'import')) {
            return $this->extension()->import($xml, $options);
        }
        return false;
    }

    public function after_import($old_template_id, $new_template_id) {
        if ($this->extension() && method_exists($this->extension(), 'after_import')) {
            return $this->extension()->after_import($old_template_id, $new_template_id);
        }
        return false;
    }

    public function backup($xml = false) {
        if ($this->extension() && method_exists($this->extension(), 'backup')) {
            return $this->extension()->backup($xml);
        }
        return false;
    }

    public function item($item_id = false) {
        if ($this->extension() && method_exists($this->extension(), 'item')) {
            return $this->extension()->item($item_id);
        }
        return false;
    }

    public function items() {
        if ($this->extension() && method_exists($this->extension(), 'items')) {
            return $this->extension()->items();
        }
        return false;
    }

    // styles
    public function styles($item = false) {
        if ($this->extension() && method_exists($this->extension(), 'styles')) {
            return $this->extension()->styles($item);
        }
        return false;
    }

    // render
    public function render($value, $field = [], $convert_shortcodes = true, $raw = false) {
        if ($this->extension() && method_exists($this->extension(), 'render')) {
            $filter = has_filter('e2pdf_pdf_render_filter');
            if (!$filter) {
                $this->pre_render();
            }
            $content = $this->extension()->render($value, $field, $convert_shortcodes, $raw);
            if (!$filter) {
                $this->after_render();
            }
            $type = isset($field['type']) ? $field['type'] : false;
            if ($type == 'e2pdf-image' || $type == 'e2pdf-signature' || $type == 'e2pdf-qrcode' || $type == 'e2pdf-barcode' || $type == 'e2pdf-graph') {
                return $content;
            } else {
                return $this->helper->load('translator')->translate($content, 'full');
            }
        }
        return '';
    }

    // datasets
    public function datasets($item = false, $name = false, $offset = 0, $limit = 0) {
        if ($this->extension() && method_exists($this->extension(), 'datasets')) {
            $filter = has_filter('e2pdf_pdf_render_filter');
            if (!$filter) {
                $this->pre_render();
            }
            $content = $this->extension()->datasets($item, $name, $offset, $limit);
            if (!$filter) {
                $this->after_render();
            }
            return $content;
        }
        return false;
    }

    public function pre_render() {
        add_filter('e2pdf_pdf_render_filter', [$this->helper, '__return_true'], 999);
        add_filter('e2pdf_pdf_render', [$this->helper, '__return_true'], 999);
        add_filter('pre_do_shortcode_tag', [$this->helper->load('shortcode'), 'filter_pre_do_shortcode_tag'], 999, 4);
        if (class_exists('ACF')) {
            if (apply_filters('e2pdf_acf_enable_shortcodes', true)) {
                add_filter('acf/settings/enable_shortcode', [$this->helper, '__return_true'], 999);
            }
            if (apply_filters('e2pdf_acf_allow_in_block_themes_outside_content', true)) {
                add_filter('acf/shortcode/allow_in_block_themes_outside_content', [$this->helper, '__return_true'], 999);
            }
            if (apply_filters('e2pdf_acf_allow_in_bindings', false)) {
                add_filter('acf/load_field', [$this, 'filter_acf_allow_in_bindings'], 999);
            }
            if (!apply_filters('e2pdf_prevent_access_to_fields_on_non_public_posts', true)) {
                add_filter('acf/shortcode/prevent_access_to_fields_on_non_public_posts', [$this->helper, '__return_false'], 999);
            }
            add_filter('acf/load_value', [$this, 'filter_acf_load_value'], 999);
            add_filter('do_shortcode_tag', [$this, 'filter_do_shortcode_tag_acf'], 999, 2);
        }
        add_filter('jet-engine/listings/data/default-object', [$this, 'filter_jet_listings_data_default_object'], 999);
    }

    public function after_render() {
        remove_filter('jet-engine/listings/data/default-object', [$this, 'filter_jet_listings_data_default_object'], 999);
        if (class_exists('ACF')) {
            if (apply_filters('e2pdf_acf_enable_shortcodes', true)) {
                remove_filter('acf/settings/enable_shortcode', [$this->helper, '__return_true'], 999);
            }
            if (apply_filters('e2pdf_acf_allow_in_block_themes_outside_content', true)) {
                remove_filter('acf/shortcode/allow_in_block_themes_outside_content', [$this->helper, '__return_true'], 999);
            }
            if (apply_filters('e2pdf_acf_allow_in_bindings', false)) {
                remove_filter('acf/load_field', [$this, 'filter_acf_allow_in_bindings'], 999);
            }
            if (!apply_filters('e2pdf_prevent_access_to_fields_on_non_public_posts', true)) {
                remove_filter('acf/shortcode/prevent_access_to_fields_on_non_public_posts', [$this->helper, '__return_false'], 999);
            }
            remove_filter('acf/load_value', [$this, 'filter_acf_load_value'], 999);
            remove_filter('do_shortcode_tag', [$this, 'filter_do_shortcode_tag_acf'], 999);
        }
        remove_filter('pre_do_shortcode_tag', [$this->helper->load('shortcode'), 'filter_pre_do_shortcode_tag'], 999);
        remove_filter('e2pdf_pdf_render', [$this->helper, '__return_true'], 999);
        remove_filter('e2pdf_pdf_render_filter', [$this->helper, '__return_true'], 999);
    }

    // convert shortcodes
    public function convert_shortcodes($value, $to = false, $html = false) {
        if ($this->extension() && method_exists($this->extension(), 'convert_shortcodes')) {
            return $this->extension()->convert_shortcodes($value, $to, $html);
        }
        return false;
    }

    // dataset actions
    public function get_dataset_actions($dataset_id = false) {
        if ($this->extension() && method_exists($this->extension(), 'get_dataset_actions')) {
            return $this->extension()->get_dataset_actions($dataset_id);
        }
        return false;
    }

    // template actions
    public function get_template_actions($template_id = false) {
        if ($this->extension() && method_exists($this->extension(), 'get_template_actions')) {
            return $this->extension()->get_template_actions($template_id);
        }
        return false;
    }

    // storing engine
    public function get_storing_engine() {
        if ($this->extension() && method_exists($this->extension(), 'get_storing_engine')) {
            return $this->extension()->get_storing_engine();
        }
        return false;
    }

    // extensions
    public function extensions($load = true) {
        $list = [];
        $extentions_path = $this->helper->get('plugin_dir') . 'classes/extension/*';
        foreach (array_filter(glob($extentions_path), 'is_file') as $file) {
            $info = pathinfo($file);
            $file_name = basename($file, '.' . $info['extension']);
            $file_name = substr($file_name, 6);

            if ($load) {
                if ($this->load($file_name)) {
                    $list = array_merge($list, $this->extension->info());
                }
            } else {
                $list[] = $file_name;
            }
        }
        return $list;
    }

    // delete item
    public function delete_item($template_id = false, $dataset_id = false) {
        if ($this->extension() && method_exists($this->extension(), 'delete_item')) {
            return $this->extension()->delete_item($template_id, $dataset_id);
        }
        return false;
    }

    // delete items
    public function delete_items($template_id = false) {
        if ($this->extension() && method_exists($this->extension(), 'delete_items')) {
            return $this->extension()->delete_items($template_id);
        }
        return false;
    }

    // visual mapper
    public function visual_mapper() {

        if ($this->extension() && method_exists($this->extension(), 'visual_mapper')) {
            if (!extension_loaded('libxml')) {
                /* translators: %s: PHP Extension */
                return sprintf(__('The PHP %s extension is required', 'e2pdf'), 'libxml');
            }
            if (!extension_loaded('Dom')) {
                /* translators: %s: PHP Extension */
                return sprintf(__('The PHP %s extension is required', 'e2pdf'), 'DOM');
            }
            if ($this->extension()->get('item') == '-2') {
                $visual_mapper = '';
                if ($this->extension()->get('item1')) {
                    $this->extension()->set('item', $this->extension()->get('item1'));

                    $output = $this->extension()->visual_mapper();
                    if ($output !== false) {
                        $visual_mapper .= $output;
                    }
                }
                if ($this->extension()->get('item2')) {
                    $this->extension()->set('item', $this->extension()->get('item2'));
                    $output = $this->extension()->visual_mapper();
                    if ($output !== false) {
                        $visual_mapper .= $output;
                    }
                }
                return $visual_mapper;
            } else {
                return $this->extension()->visual_mapper();
            }
        }
        return false;
    }

    public function auto_form($template, $data = []) {
        if ($this->extension() && method_exists($this->extension(), 'auto_form')) {
            return $this->extension()->auto_form($template, $data);
        }
        return $template;
    }

    // auto map
    public function auto_map($name = false) {
        if ($this->extension() && method_exists($this->extension(), 'auto_map') && $name) {
            return $this->extension()->auto_map($name);
        }
        return false;
    }

    // auto
    public function auto() {
        if ($this->extension() && method_exists($this->extension(), 'auto')) {
            if ($this->extension()->get('item') == '-2') {
                if (!$this->extension()->get('item1') && !$this->extension()->get('item2')) {
                    return false;
                }
                $data = [];
                if ($this->extension()->get('item1')) {
                    $this->extension()->set('item', $this->extension()->get('item1'));
                    $data = $this->extension()->auto();
                }
                if ($this->extension()->get('item2')) {
                    $this->extension()->set('item', $this->extension()->get('item2'));

                    if (!empty($data)) {

                        $data2 = $this->extension()->auto();
                        $data['elements'] = array_merge($data['elements'], $data2['elements']);
                    } else {
                        $data = $this->extension()->auto();
                    }
                }
                return $data;
            } else {
                return $this->extension()->auto();
            }
        }
        return false;
    }

    // method
    public function method($attr = false) {
        if ($attr && $this->extension() && method_exists($this->extension(), $attr)) {
            return true;
        }
        return false;
    }

    // load actions
    public function load_actions() {
        if ($this->extension() && method_exists($this->extension(), 'load_actions')) {
            return $this->extension()->load_actions();
        }
        return false;
    }

    // load filters
    public function load_filters() {
        if ($this->extension() && method_exists($this->extension(), 'load_filters')) {
            return $this->extension()->load_filters();
        }
        return false;
    }

    // load shortcodes
    public function load_shortcodes() {
        if ($this->extension() && method_exists($this->extension(), 'load_shortcodes')) {
            return $this->extension()->load_shortcodes();
        }
        return false;
    }

    // filter acf allow in bidnings
    public function filter_acf_allow_in_bindings($field) {
        if (isset($field['allow_in_bindings']) && !$field['allow_in_bindings']) {
            $field['allow_in_bindings'] = 1;
        }
        return $field;
    }

    // filter acf load value
    public function filter_acf_load_value($output) {
        if (is_array($output)) {
            foreach ($output as $key => $value) {
                if (is_string($value)) {
                    $output[$key] = $this->helper->load('translator')->translate($value, 'partial');
                }
            }
        }
        return $output;
    }

    // filter do shortcode tag acf
    public function filter_do_shortcode_tag_acf($output, $tag) {
        if ($tag === 'acf') {
            return $this->helper->load('translator')->translate($output, 'partial');
        }
        return $output;
    }

    // filter jet engine default object
    public function filter_jet_listings_data_default_object($default_object) {
        if ($this->extension instanceof Extension_E2pdf_Wordpress || $this->extension instanceof Extension_E2pdf_Woocommerce) {
            if ($this->get('item') != '-3' && $this->get('dataset')) {
                $default_object = get_post($this->get('dataset'));
            }
        }
        return $default_object;
    }
}
