<?php

/**
 * File: /extension/e2pdf-ninja.php
 *
 * @package  E2Pdf
 * @license  GPLv3
 * @link     https://e2pdf.com
 */
if (!defined('ABSPATH')) {
    die('Access denied.');
}

class Extension_E2pdf_Ninja extends Model_E2pdf_Model {

    private $options;
    private $info = array(
        'key' => 'ninja',
        'title' => 'Ninja Forms',
    );

    // info
    public function info($key = false) {
        if ($key && isset($this->info[$key])) {
            return $this->info[$key];
        } else {
            return array(
                $this->info['key'] => $this->info['title'],
            );
        }
    }

    // active
    public function active() {
        if (defined('E2PDF_NINJA_EXTENSION') || $this->helper->load('extension')->is_plugin_active('ninja-forms/ninja-forms.php')) {
            return true;
        }
        return false;
    }

    // set
    public function set($key, $value) {
        if (!isset($this->options)) {
            $this->options = new stdClass();
        }
        $this->options->$key = $value;

        switch ($key) {
            case 'item':
                $this->set('cached_form', false);
                if ($this->get('item') && function_exists('Ninja_Forms')) {
                    $form = Ninja_Forms()->form($this->get('item'))->get();
                    if ($form->get_setting('objectType')) {
                        $this->set('cached_form', $form);
                    }
                }
                break;
            case 'dataset':
                $this->set('cached_entry', false);
                if ($this->get('cached_form') && $this->get('dataset')) {
                    $entry = Ninja_Forms()->form()->get_sub($this->get('dataset'));
                    if ($entry->get_form_id() == $this->get('cached_form')->get_id()) {
                        $this->set('cached_entry', $entry);

                        $fields_merge_tag_object = Ninja_Forms()->merge_tags['fields'];
                        $fields_merge_tag_object->set_form_id($this->get('item'));
                        $fields = Ninja_Forms()->form($this->get('item'))->get_fields();

                        if (class_exists('NF_Adapters_SubmissionsSubmission')) {
                            $fields = new NF_Adapters_SubmissionsSubmission($fields, $this->get('item'), $this->get('cached_entry'));
                            foreach ($fields as $field) {
                                // Fix PHP warnings
                                if (isset($field['type']) && isset($field['value'])) {
                                    switch ($field['type']) {
                                        case 'checkbox':
                                            if (!isset($field['settings'])) {
                                                $field['settings'] = array();
                                            }
                                            if (!isset($field['settings']['unchecked_value'])) {
                                                $field['settings']['unchecked_value'] = '';
                                            }
                                            if (!isset($field['unchecked_calc_value'])) {
                                                $field['unchecked_calc_value'] = '';
                                            }
                                            break;
                                        case 'file_upload':
                                            $_GET['sub_id'] = '';
                                            break;
                                        default:
                                            break;
                                    }
                                }
                                $fields_merge_tag_object->add_field($field);
                                if (isset($field['type']) && isset($field['value'])) {
                                    switch ($field['type']) {
                                        case 'repeater':
                                            $form_field = Ninja_Forms()->form($this->get('item'))->get_field($field['id']);
                                            $list_fields_types = array('listcheckbox', 'listmultiselect', 'listradio', 'listselect');
                                            $field['value_label'] = $field['value'];
                                            foreach ($form_field->get_setting('fields') as $sub_field) {
                                                if (in_array($sub_field['type'], $list_fields_types, false)) {
                                                    foreach ($field['value_label'] as $sub_value_key => $sub_value) {
                                                        if (0 === strpos($sub_value['id'], $sub_field['id'] . '_')) {
                                                            $sub_field['value'] = $sub_value['value'];
                                                            $field['value_label'][$sub_value_key]['value'] = $fields_merge_tag_object->get_list_labels($sub_field);
                                                        }
                                                    }
                                                }
                                            }

                                            $repeater_data_labels = Ninja_Forms()->fieldsetRepeater->extractSubmissions($field['id'], $field['value_label'], $form_field->get_settings());
                                            $rows = array();
                                            foreach ($repeater_data_labels as $repeater_key => $repeater) {
                                                $row = array();
                                                foreach ($repeater as $sub_repeater_key => $sub_repeater) {
                                                    $sub_value = is_array($sub_repeater['value']) ? implode(', ', $sub_repeater['value']) : $sub_repeater['value'];
                                                    $fields_merge_tag_object->add('field_' . $field['key'] . '_' . $repeater_key . '_' . $sub_repeater_key . '_label', $field['key'], '{field:' . $field['key'] . ':' . $repeater_key . '_' . $sub_repeater_key . ':label}', $sub_value);
                                                    $row[] = $sub_repeater['label'] . ': ' . $sub_value;
                                                }
                                                if (!empty($row)) {
                                                    $rows[] = implode(', ', $row);
                                                }
                                            }
                                            $fields_merge_tag_object->add('field_' . $field['key'] . '_raw_label', $field['key'], '{field:' . $field['key'] . ':raw:label}', str_replace(array('{', '}'), array('&#123;', '&#125;'), serialize($repeater_data_labels))); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize
                                            $fields_merge_tag_object->add('field_' . $field['key'] . '_label', $field['key'], '{field:' . $field['key'] . ':label}', implode("\r\n", $rows));

                                            $repeater_data = Ninja_Forms()->fieldsetRepeater->extractSubmissions($field['id'], $field['value'], $form_field->get_settings());
                                            $rows = array();
                                            foreach ($repeater_data as $repeater_key => $repeater) {
                                                $row = array();
                                                foreach ($repeater as $sub_repeater_key => $sub_repeater) {
                                                    $sub_value = is_array($sub_repeater['value']) ? implode(', ', $sub_repeater['value']) : $sub_repeater['value'];
                                                    $fields_merge_tag_object->add('field_' . $field['key'] . '_' . $repeater_key . '_' . $sub_repeater_key, $field['key'], '{field:' . $field['key'] . ':' . $repeater_key . '_' . $sub_repeater_key . '}', $sub_value);
                                                    $row[] = $sub_repeater['label'] . ': ' . $sub_value;
                                                }
                                                if (!empty($row)) {
                                                    $rows[] = implode(', ', $row);
                                                }
                                            }
                                            $fields_merge_tag_object->add('field_' . $field['key'] . '_raw', $field['key'], '{field:' . $field['key'] . ':raw}', str_replace(array('{', '}'), array('&#123;', '&#125;'), serialize($repeater_data))); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize
                                            $fields_merge_tag_object->add('field_' . $field['key'], $field['key'], '{field:' . $field['key'] . '}', implode("\r\n", $rows));
                                            break;
                                        case 'listcountry':
                                        case 'liststate':
                                            $form_field = Ninja_Forms()->form($this->get('item'))->get_field($field['id']);
                                            $options = apply_filters('ninja_forms_render_options', $form_field->get_setting('options'), $form_field->get_settings());
                                            $options = apply_filters('ninja_forms_render_options_' . $form_field->get_setting('type'), $options, $form_field->get_settings());
                                            if (isset($field['value']) && $field['value']) {
                                                $key = array_search(
                                                        $field['value'], array_map(
                                                                function ($v) {
                                                                    return $v['value'];
                                                                }, $options
                                                        ),
                                                        false
                                                );

                                                $label = isset($options[$key]['label']) ? $options[$key]['label'] : '';
                                                $fields_merge_tag_object->add('field_' . $field['key'] . '_label', $field['key'], '{field:' . $field['key'] . ':label}', $label);
                                            }
                                            break;
                                        case 'checkbox':
                                            $form_field = Ninja_Forms()->form($this->get('item'))->get_field($field['id']);
                                            $checked = '';
                                            if (null == $form_field->get_setting('checked_value') && (1 == $field['value'] || 'on' == $field['value'])) {
                                                $checked = esc_html__('Checked', 'ninja-forms');
                                            } elseif (null == $form_field->get_setting('unchecked_value') && 0 == $field['value']) {
                                                $checked = esc_html__('Unchecked', 'ninja-forms');
                                            }
                                            if ($checked == '') {
                                                if (1 == $field['value'] || 'on' == $field['value']) {
                                                    $checked = $form_field->get_setting('checked_value');
                                                } elseif ($form_field->get_setting('checked_value') != $field['value']) {
                                                    $checked = $form_field->get_setting('unchecked_value');
                                                }
                                            }
                                            $fields_merge_tag_object->add('field_' . $field['key'] . '_label', $field['key'], '{field:' . $field['key'] . ':label}', $checked);
                                            break;
                                        case 'file_upload':
                                            if (is_array($field['value'])) {
                                                $fields_merge_tag_object->add('field_' . $field['key'], $field['key'], '{field:' . $field['key'] . '}', implode(', ', $field['value']));
                                            }
                                            break;
                                        default:
                                            break;
                                    }
                                }
                            }
                            $fields_merge_tag_object->include_all_fields_merge_tags();
                            add_filter('ninja_forms_merge_tag_value_signature', [$this, 'filter_ninja_forms_merge_tag_value_signature'], 999);
                            foreach ($fields as $field) {
                                if (isset($field['type']) && ($field['type'] === 'repeater' || $field['type'] === 'file_upload')) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedIf
                                } else {
                                    // Fix PHP warnings
                                    if (isset($field['type']) && isset($field['value'])) {
                                        switch ($field['type']) {
                                            case 'checkbox':
                                                if (!isset($field['settings'])) {
                                                    $field['settings'] = array();
                                                }
                                                if (!isset($field['settings']['unchecked_value'])) {
                                                    $field['settings']['unchecked_value'] = '';
                                                }
                                                if (!isset($field['unchecked_calc_value'])) {
                                                    $field['unchecked_calc_value'] = '';
                                                }
                                                break;
                                            default:
                                                break;
                                        }
                                    }
                                    $fields_merge_tag_object->add_field($field); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
                                }
                            }
                            remove_filter('ninja_forms_merge_tag_value_signature', [$this, 'filter_ninja_forms_merge_tag_value_signature'], 999);
                        }
                    }
                }
                break;
            case 'args':
                if ($this->get('cached_entry') && is_array($value)) {
                    foreach ($value as $arg_key => $arg_value) {
                        $value[$arg_key] = preg_replace_callback('/\{field:[^{}\s]+\}/', function ($m) {
                            return $this->render_shortcodes($m[0]);
                        }, $arg_value);
                    }
                    $this->options->args = $value;
                }
                break;
            default:
                break;
        }
        return true;
    }

    // get
    public function get($key) {
        if (isset($this->options->$key)) {
            $value = $this->options->$key;
        } else {
            switch ($key) {
                case 'args':
                    $value = array();
                    break;
                default:
                    $value = false;
                    break;
            }
        }
        return $value;
    }

    // items
    public function items() {
        $items = array();
        if (function_exists('Ninja_Forms')) {
            $forms = Ninja_Forms()->form()->get_forms();
            if (!empty($forms)) {
                foreach ($forms as $form) {
                    $items[] = $this->item($form->get_id());
                }
            }
        }
        return $items;
    }

    // item
    public function item($item_id = false) {
        $item_id = (int) $item_id;
        if (!$item_id && $this->get('item')) {
            $item_id = $this->get('item');
        }
        $form = false;
        if (function_exists('Ninja_Forms')) {
            $form = Ninja_Forms()->form($item_id)->get();
        }
        $item = new stdClass();
        if ($form) {
            $item->id = (string) $item_id;
            $item->url = $this->helper->get_url(
                    array(
                        'page' => 'ninja-forms',
                        'form_id' => $item_id,
                    )
            );
            $item->name = $form->get_setting('title');
        } else {
            $item->id = '';
            $item->url = '';
            $item->name = '';
        }
        return $item;
    }

    // datasets
    public function datasets($item_id = false, $name = false, $offset = 0, $limit = 0) {
        $item_id = (int) $item_id;
        $datasets = array();
        if (function_exists('Ninja_Forms')) {
            $entries = Ninja_Forms()->form($item_id)->get_subs();
            if ($entries && $limit) {
                $entries = array_slice($entries, $offset, $limit);
            }
            if ($entries) {
                $this->set('item', $item_id);
                foreach ($entries as $key => $entry) {
                    $this->set('dataset', $entry->get_id());
                    $entry_title = $this->render($name);
                    if (!$entry_title) {
                        $entry_title = $entry->get_id();
                    }
                    $datasets[] = array(
                        'key' => $entry->get_id(),
                        'value' => $entry_title,
                    );
                }
            }
        }
        return $datasets;
    }

    // get dataset actions
    public function get_dataset_actions($dataset_id = false) {
        $dataset_id = (int) $dataset_id;
        if (!$dataset_id) {
            return false;
        }
        $actions = new stdClass();
        $actions->view = $this->helper->get_url(
                array(
                    'post' => $dataset_id,
                    'action' => 'edit',
                ),
                'post.php?'
        );
        $actions->delete = false;
        return $actions;
    }

    // get template actions
    public function get_template_actions($template = false) {
        $template = (int) $template;
        if (!$template) {
            return;
        }
        $actions = new stdClass();
        $actions->delete = false;
        return $actions;
    }

    // render
    public function render($value, $field = array(), $convert_shortcodes = true, $raw = false) {
        $value = $this->render_shortcodes($value, $field);
        if (!$raw) {
            $value = $this->strip_shortcodes($value);
            $value = $this->convert_shortcodes($value, $convert_shortcodes, isset($field['type']) && $field['type'] == 'e2pdf-html' ? true : false);
            $value = $this->helper->load('field')->render_checkbox($value, $this, $field);
        }
        return $value;
    }

    // load actions
    public function load_actions() {
    }

    // extension mcp instructions
    public function filter_e2pdf_extension_mcp_instructions($instructions) {
        $instructions[$this->info['key']] = array(
            'values' => array(
                'Field values (Ninja Forms merge tags): {field:field_key}; option labels: {field:field_key:label}. Multiple files / images: [e2pdf-format-output explode=", " output="{0}"]{field:file_upload_key}[/e2pdf-format-output] (1st), output="{1}" (2nd).',
                'Repeatable fieldset: single value {field:repeater_key:0_1} (row_field, 0 = first row); loop: [e2pdf-for][e2pdf-for-data]{field:repeater_key:raw}[/e2pdf-for-data][e2pdf-for-do]{field:repeater_key:[e2pdf-for-key]_1}[/e2pdf-for-do][/e2pdf-for].',
            ),
            'places' => array(
                array(
                    'place' => 'Confirmation / success message shown after submit',
                    'location' => 'Emails & Actions: Success Message (download / view need the "Record Submission" action on)',
                    'shortcodes' => array('[e2pdf-download]', '[e2pdf-view]'),
                ),
                array(
                    'place' => 'Email notification message (body)',
                    'location' => 'Emails & Actions: Email action > message',
                    'shortcodes' => array('[e2pdf-attachment]', '[e2pdf-download]'),
                ),
            ),
        );
        return $instructions;
    }

    // load filters
    public function load_filters() {
        add_filter('e2pdf_extension_mcp_instructions', array($this, 'filter_e2pdf_extension_mcp_instructions'));
        add_filter('ninja_forms_run_action_settings', [$this, 'filter_ninja_forms_run_action_settings'], 10, 4);
        add_filter('ninja_forms_post_run_action_type_save', [$this, 'filter_ninja_forms_post_run_action_type_save']);
        add_filter('ninja_forms_post_run_action_type_successmessage', [$this, 'filter_ninja_forms_post_run_action_type_successmessage']);
        add_filter('ninja_forms_post_run_action_type_email', [$this, 'filter_ninja_forms_post_run_action_type_email']);
        add_filter('ninja_forms_action_email_attachments', [$this, 'filter_ninja_forms_action_email_attachments'], 10, 3);
        add_filter('ninja_forms_action_email_message', [$this, 'filter_ninja_forms_action_email_message'], 10, 3);
        // 1.25.14 trigger email action fix
        add_filter('rest_dispatch_request', [$this, 'filter_rest_dispatch_request'], 10, 3);
    }

    // run action settings filter
    public function filter_ninja_forms_run_action_settings($settings, $form_id, $action_id, $form_data) {
        $type = isset($settings['type']) ? $settings['type'] : false;
        if ($type == 'successmessage' && isset($settings['success_msg'])) {
            if (!empty($settings['active']) && is_string($settings['success_msg']) && false !== strpos($settings['success_msg'], '[e2pdf-')) {
                // ninja forms filters the success message with wp_kses_post()
                add_filter('wp_kses_allowed_html', [$this->helper->load('shortcode'), 'filter_wp_kses_allowed_html'], 10, 2);
                add_filter('safe_style_css', [$this->helper->load('shortcode'), 'filter_safe_style_css']);
            }
            $settings['success_msg'] = $this->filter_content($settings['success_msg'], $this->get('dataset'), 'message', $form_id);
        } elseif ($type == 'email') {
            foreach (['email_message', 'email_message_plain'] as $key) {
                if (isset($settings[$key])) {
                    $settings[$key] = $this->helper->load('shortcode')->pre_escape_attribute_values($settings[$key], '/\{[^{}]+\}/');
                }
            }
        }
        return $settings;
    }

    // post run action type success message filter
    public function filter_ninja_forms_post_run_action_type_successmessage($data) {
        remove_filter('wp_kses_allowed_html', [$this->helper->load('shortcode'), 'filter_wp_kses_allowed_html'], 10);
        remove_filter('safe_style_css', [$this->helper->load('shortcode'), 'filter_safe_style_css']);
        return $data;
    }

    // post run action type save filter
    public function filter_ninja_forms_post_run_action_type_save($data) {
        $dataset_id = isset($data['actions']['save']['sub_id']) ? $data['actions']['save']['sub_id'] : false;
        if ($dataset_id) {
            $this->set('dataset', $dataset_id);
        }
        return $data;
    }

    // post run action type email filter
    public function filter_ninja_forms_post_run_action_type_email($data) {
        $files = $this->helper->get('ninja_attachments');
        if (is_array($files) && !empty($files)) {
            foreach ($files as $key => $file) {
                if (is_file($file)) {
                    $dir = dirname($file) . '/';
                    unlink($file);
                    if (is_file($dir . 'index.php')) {
                        unlink($dir . 'index.php');
                    }
                    // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
                    @rmdir($dir);
                }
            }
            $this->helper->deset('ninja_attachments');
        }
        return $data;
    }

    // email attachments filter
    public function filter_ninja_forms_action_email_attachments($attachments, $data, $action_settings) {
        $message = isset($action_settings['email_message']) ? $this->helper->load('shortcode')->escape_attribute_values($action_settings['email_message']) : '';
        if (false !== strpos($message, '[')) {
            $shortcode_tags = array(
                'e2pdf-attachment',
                'e2pdf-save',
            );
            preg_match_all('@\[([^<>&/\[\]\x00-\x20=]++)@', $message, $matches);
            $tagnames = array_intersect($shortcode_tags, $matches[1]);
            if (!empty($tagnames)) {
                preg_match_all('/' . $this->helper->load('shortcode')->get_shortcode_regex($tagnames) . '/', $message, $shortcodes);
                foreach ($shortcodes[0] as $key => $shortcode_value) {
                    $shortcode = $this->helper->load('shortcode')->get_shortcode($shortcodes, $key);
                    $atts = shortcode_parse_atts($shortcode[3]);
                    $hash_data = [];
                    $file = false;
                    if (isset($atts['id'])) {
                        $template = new Model_E2pdf_Template();
                        $template->load($atts['id']);
                        if ($template->get('extension') === 'ninja' && isset($data['form_id']) && $template->get('item') == $data['form_id']) {
                            $dataset_id = isset($data['actions']['save']['sub_id']) ? $data['actions']['save']['sub_id'] : false;
                            if (!$dataset_id) {
                                $dataset_id = isset($action_settings['sub_id']) ? $action_settings['sub_id'] : false;
                            }
                            if ($dataset_id && (!isset($atts['dataset']) || (string) $atts['dataset'] === (string) $dataset_id)) {
                                $this->helper->load('shortcode')->add($shortcode, $atts, ['dataset' => $dataset_id]);
                                $hash_data[] = 'dataset';
                            }
                        }
                    }
                    $this->helper->load('shortcode')->add($shortcode, $atts, ['apply' => 'true']);
                    if ($this->helper->load('shortcode')->is_attachment($shortcode, $atts)) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedIf
                        $this->helper->load('shortcode')->add($shortcode, $atts, ['is_tmp' => 'true']);
                        $this->helper->load('shortcode')->add($shortcode, $atts, ['hash' => $this->helper->load('shortcode')->hash($hash_data, 'ninja_mail', $atts)]);
                        $file = do_shortcode_tag($shortcode);
                        if ($file) {
                            $tmp = substr($file, 0, 4) === 'tmp:';
                            $file = $tmp ? substr($file, 4) : $file;
                            if (is_file($file)) {
                                if ($tmp) {
                                    $this->helper->add('ninja_attachments', $file);
                                }
                                $attachments[] = $file;
                            }
                        }
                    }
                }
            }
        }
        return $attachments;
    }

    // email message filter
    public function filter_ninja_forms_action_email_message($message, $data = [], $action_settings = []) {
        $dataset_id = isset($data['actions']['save']['sub_id']) ? $data['actions']['save']['sub_id'] : false;
        if (!$dataset_id) {
            $dataset_id = isset($action_settings['sub_id']) ? $action_settings['sub_id'] : false;
        }
        $message = $this->filter_content($this->helper->load('shortcode')->escape_attribute_values($message), $dataset_id, '', isset($data['form_id']) ? $data['form_id'] : 0);
        return $message;
    }

    // rest dispatch request filter
    public function filter_rest_dispatch_request($result, $request, $route) {
        if ($route && false !== strpos($route, '/ninja-forms-submissions/email-action')) {
            $data = json_decode($request->get_body());
            if (!empty($data->submission) && !empty($data->action_settings)) {
                $data->action_settings->sub_id = $data->submission;
                $request->set_body(json_encode($data)); // phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode
            }
        }
        return $result;
    }

    // filter ninja forms signature merge tag
    public function filter_ninja_forms_merge_tag_value_signature($value) {
        if (empty($value)) {
            return '';
        }
        if (!is_string($value)) {
            return $value;
        }
        return strip_tags($value, '<img>');
    }

    // filter content
    public function filter_content($message, $dataset_id, $type = '', $form_id = 0) {
        if (false !== strpos($message, '[')) {
            $shortcode_tags = array(
                'e2pdf-download',
                'e2pdf-save',
                'e2pdf-attachment',
                'e2pdf-view',
                'e2pdf-adobesign',
                'e2pdf-zapier',
            );
            preg_match_all('@\[([^<>&/\[\]\x00-\x20=]++)@', $message, $matches);
            $tagnames = array_intersect($shortcode_tags, $matches[1]);
            if (!empty($tagnames)) {
                preg_match_all('/' . $this->helper->load('shortcode')->get_shortcode_regex($tagnames) . '/', $message, $shortcodes);
                foreach ($shortcodes[0] as $key => $shortcode_value) {
                    $shortcode = $this->helper->load('shortcode')->get_shortcode($shortcodes, $key);
                    $atts = shortcode_parse_atts($shortcode[3]);
                    $hash_data = [];
                    if (isset($atts['id']) && $dataset_id && (!isset($atts['dataset']) || (string) $atts['dataset'] === (string) $dataset_id)) {
                        $template = new Model_E2pdf_Template();
                        $template->load($atts['id']);
                        if ($template->get('extension') === 'ninja' && $template->get('item') == $form_id) {
                            $this->helper->load('shortcode')->set($shortcode, $atts, ['dataset' => $dataset_id]);
                            $hash_data[] = 'dataset';
                        }
                    }
                    $this->helper->load('shortcode')->add($shortcode, $atts, ['apply' => 'true']);
                    if (!isset($atts['iframe_download']) && $type == 'message') {
                        $shortcode[3] .= ' iframe_download="true"';
                    }
                    if ($this->helper->load('shortcode')->is_attachment($shortcode, $atts)) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedIf
                        $message = str_replace($shortcode_value, '', $message);
                    } else {
                        $this->helper->load('shortcode')->add($shortcode, $atts, ['hash' => $this->helper->load('shortcode')->hash($hash_data, ($type === 'message' ? 'ninja_success_message' : 'ninja_mail'), $atts)]);
                        $message = str_replace($shortcode_value, do_shortcode_tag($shortcode), $message);
                    }
                }
            }
        }
        return $message;
    }

    // render shortcodes
    public function render_shortcodes($value, $field = array()) {
        $element_id = isset($field['element_id']) ? $field['element_id'] : false;
        if ($this->verify()) {
            if (false !== strpos($value, '[')) {
                $value = $this->helper->load('field')->pre_shortcodes($value, $this, $field);
                $value = $this->helper->load('field')->inner_shortcodes($value, $this, $field);
                $value = $this->helper->load('field')->wrapper_shortcodes($value, $this, $field);
            }
            $value = $this->helper->load('field')->do_shortcodes($value, $this, $field);
            $value = apply_filters('ninja_forms_merge_tags', $value);
            $value = $this->helper->load('field')->render(
                    apply_filters('e2pdf_extension_render_shortcodes_pre_value', $value, $element_id, $this->get('template_id'), $this->get('item'), $this->get('dataset'), false, false),
                    $this,
                    $field
            );
        }
        return apply_filters(
                'e2pdf_extension_render_shortcodes_value', $value, $element_id, $this->get('template_id'), $this->get('item'), $this->get('dataset'), false, false
        );
    }

    // strip shortcodes
    public function strip_shortcodes($value) {
        $value = preg_replace('~(?:\[/?)[^/\]]+/?\]~s', '', $value);
        $value = preg_replace('~a\:\d+\:{[^}]*}(*SKIP)(*FAIL)|{[^}]*}~', '', $value);
        return $value;
    }

    // strip math
    public function strip_math($value, &$replacements) {
        if ($value) {
            preg_match_all('/\{[^}]+\}/', $value, $matches);
            foreach ($matches[0] as $match) {
                $index = count($replacements) + 1;
                $replacements[] = $match;
                $value = str_replace($match, '%' . $index . '$s', $value);
            }
        }
        return $value;
    }

    // convert shortcodes
    public function convert_shortcodes($value, $to = false, $html = false) {
        if ($value) {
            if ($to) {
                $search = array('&#91;', '&#93;', '&#091;', '&#093;', '&#123;', '&#125;');
                $replace = array('[', ']', '[', ']', '{', '}');
                $value = str_replace($search, $replace, $value);
                if (!$html) {
                    $value = wp_specialchars_decode($value, ENT_QUOTES);
                }
            } else {
                $search = array('[', ']', '&#091;', '&#093;');
                $replace = array('&#91;', '&#93;', '&#91;', '&#93;');
                $value = str_replace($search, $replace, $value);
            }
        }
        return $value;
    }

    // auto
    public function auto() {
        $elements = array();
        if ($this->get('cached_form')) {
            $form_fields = Ninja_Forms()->form($this->get('item'))->get_fields();
            $width = '100';
            foreach ($form_fields as $form_field) {
                $field = $form_field->get_settings();
                switch ($field['type']) {
                    case 'repeater':
                        $elements[] = $this->auto_field(
                                $field,
                                array(
                                    'type' => 'e2pdf-html',
                                    'block' => true,
                                    'float' => true,
                                    'properties' => array(
                                        'top' => '20',
                                        'left' => '20',
                                        'right' => '20',
                                        'width' => $width . '%',
                                        'height' => 'auto',
                                        'value' => $field['label'],
                                    ),
                                )
                        );

                        $elements[] = $this->auto_field(
                                $field,
                                array(
                                    'type' => 'e2pdf-html',
                                    'block' => true,
                                    'float' => true,
                                    'properties' => array(
                                        'top' => '20',
                                        'left' => '20',
                                        'right' => '20',
                                        'width' => $width . '%',
                                        'height' => 'auto',
                                        'value' => '<hr>',
                                    ),
                                )
                        );
                        foreach ($field['fields'] as $sub_field) {
                            list($field_id, $sub_field_id) = explode('.', $sub_field['id']);
                            $sub_field['key'] = $field['key'] . ':0_' . $sub_field_id;
                            $elements = $this->auto_fields($elements, $sub_field);
                        }
                        $elements[] = $this->auto_field(
                                $field,
                                array(
                                    'type' => 'e2pdf-html',
                                    'block' => true,
                                    'float' => true,
                                    'properties' => array(
                                        'top' => '20',
                                        'left' => '20',
                                        'right' => '20',
                                        'width' => $width . '%',
                                        'height' => 'auto',
                                        'value' => '<hr>',
                                    ),
                                )
                        );
                        break;
                    default:
                        $elements = $this->auto_fields($elements, $field);
                        break;
                }
            }
        }

        $response = array();
        $response['page'] = array(
            'bottom' => '20',
            'top' => '20',
            'left' => '20',
            'right' => '20',
        );

        $response['elements'] = $elements;
        return $response;
    }

    // auto fields
    public function auto_fields($elements, $field) {
        $width = '100';
        switch ($field['type']) {
            case 'textbox':
            case 'number':
            case 'date':
            case 'city':
            case 'email':
            case 'firstname':
            case 'lastname':
            case 'phone':
            case 'zip':
            case 'hidden':
            case 'starrating':
                $elements[] = $this->auto_field(
                        $field,
                        array(
                            'type' => 'e2pdf-html',
                            'block' => true,
                            'float' => true,
                            'properties' => array(
                                'top' => '20',
                                'left' => '20',
                                'right' => '20',
                                'width' => $width . '%',
                                'height' => 'auto',
                                'value' => $field['label'],
                            ),
                        )
                );

                $elements[] = $this->auto_field(
                        $field,
                        array(
                            'type' => 'e2pdf-input',
                            'properties' => array(
                                'top' => '5',
                                'width' => '100%',
                                'height' => 'auto',
                                'value' => '{field:' . $field['key'] . '}',
                            ),
                        )
                );
                break;
            case 'listselect':
            case 'listmultiselect':
            case 'listcountry':
            case 'liststate':
                if ($field['type'] == 'listcountry' || $field['type'] == 'liststate') {
                    $options = apply_filters('ninja_forms_render_options', $field['options'], $field);
                    $options = apply_filters('ninja_forms_render_options_' . $field['type'], $options, $field);
                } else {
                    $options = $field['options'];
                }

                $elements[] = $this->auto_field(
                        $field,
                        array(
                            'type' => 'e2pdf-html',
                            'block' => true,
                            'float' => true,
                            'properties' => array(
                                'top' => '20',
                                'left' => '20',
                                'right' => '20',
                                'width' => $width . '%',
                                'height' => 'auto',
                                'value' => $field['label'],
                            ),
                        )
                );
                $options_tmp = array();
                foreach ($options as $option) {
                    $options_tmp[] = $option['label'];
                }

                if ($field['type'] == 'listmultiselect') {
                    $elements[] = $this->auto_field(
                            $field,
                            array(
                                'type' => 'e2pdf-select',
                                'properties' => array(
                                    'top' => '5',
                                    'width' => '100%',
                                    'height' => '44',
                                    'multiline' => '1',
                                    'options' => implode("\n", $options_tmp),
                                    'value' => '{field:' . $field['key'] . ':label}',
                                ),
                            )
                    );
                } else {
                    $elements[] = $this->auto_field(
                            $field,
                            array(
                                'type' => 'e2pdf-select',
                                'properties' => array(
                                    'top' => '5',
                                    'width' => '100%',
                                    'height' => 'auto',
                                    'options' => implode("\n", $options_tmp),
                                    'value' => '{field:' . $field['key'] . ':label}',
                                ),
                            )
                    );
                }
                break;
            case 'textarea':
            case 'address':
            case 'listimage':
            case 'file_upload':
                $elements[] = $this->auto_field(
                        $field,
                        array(
                            'type' => 'e2pdf-html',
                            'block' => true,
                            'float' => true,
                            'properties' => array(
                                'top' => '20',
                                'left' => '20',
                                'right' => '20',
                                'width' => $width . '%',
                                'height' => 'auto',
                                'value' => $field['label'],
                            ),
                        )
                );

                $elements[] = $this->auto_field(
                        $field,
                        array(
                            'type' => 'e2pdf-textarea',
                            'properties' => array(
                                'top' => '5',
                                'width' => '100%',
                                'height' => 'auto',
                                'value' => '{field:' . $field['key'] . '}',
                            ),
                        )
                );
                break;
            case 'html':
                $elements[] = $this->auto_field(
                        $field,
                        array(
                            'type' => 'e2pdf-html',
                            'block' => true,
                            'float' => true,
                            'properties' => array(
                                'top' => '20',
                                'left' => '20',
                                'right' => '20',
                                'width' => $width . '%',
                                'height' => 'auto',
                                'value' => $field['label'],
                            ),
                        )
                );

                $elements[] = $this->auto_field(
                        $field,
                        array(
                            'type' => 'e2pdf-html',
                            'properties' => array(
                                'top' => '5',
                                'width' => '100%',
                                'height' => 'auto',
                                'value' => $field['default'],
                            ),
                        )
                );
                break;
            case 'listradio':
                $elements[] = $this->auto_field(
                        $field,
                        array(
                            'type' => 'e2pdf-html',
                            'block' => true,
                            'float' => true,
                            'properties' => array(
                                'top' => '20',
                                'left' => '20',
                                'right' => '20',
                                'width' => $width . '%',
                                'height' => 'auto',
                                'value' => $field['label'],
                            ),
                        )
                );

                foreach ($field['options'] as $opt_key => $option) {
                    $elements[] = $this->auto_field(
                            $field,
                            array(
                                'type' => 'e2pdf-radio',
                                'properties' => array(
                                    'top' => '5',
                                    'width' => 'auto',
                                    'height' => 'auto',
                                    'value' => '{field:' . $field['key'] . ':label}',
                                    'option' => $option['label'],
                                    'group' => '{field:' . $field['key'] . '}',
                                ),
                            )
                    );
                    $elements[] = $this->auto_field(
                            $field,
                            array(
                                'type' => 'e2pdf-html',
                                'float' => true,
                                'properties' => array(
                                    'left' => '5',
                                    'width' => '100%',
                                    'height' => 'auto',
                                    'value' => $option['label'],
                                ),
                            )
                    );
                }
                break;
            case 'listcheckbox':
            case 'checkbox':
                $elements[] = $this->auto_field(
                        $field,
                        array(
                            'type' => 'e2pdf-html',
                            'block' => true,
                            'float' => true,
                            'properties' => array(
                                'top' => '20',
                                'left' => '20',
                                'right' => '20',
                                'width' => $width . '%',
                                'height' => 'auto',
                                'value' => $field['label'],
                            ),
                        )
                );

                if ($field['type'] == 'checkbox') {
                    $elements[] = $this->auto_field(
                            $field,
                            array(
                                'type' => 'e2pdf-checkbox',
                                'properties' => array(
                                    'top' => '5',
                                    'width' => 'auto',
                                    'height' => 'auto',
                                    'value' => '{field:' . $field['key'] . ':label}',
                                    'option' => !isset($field['checked_value']) ? esc_html__('Checked', 'ninja-forms') : $field['checked_value'],
                                ),
                            )
                    );
                    $elements[] = $this->auto_field(
                            $field,
                            array(
                                'type' => 'e2pdf-html',
                                'float' => true,
                                'properties' => array(
                                    'left' => '5',
                                    'width' => '100%',
                                    'height' => 'auto',
                                    'value' => $field['label'],
                                ),
                            )
                    );
                } else {
                    foreach ($field['options'] as $opt_key => $option) {
                        $elements[] = $this->auto_field(
                                $field,
                                array(
                                    'type' => 'e2pdf-checkbox',
                                    'properties' => array(
                                        'top' => '5',
                                        'width' => 'auto',
                                        'height' => 'auto',
                                        'value' => '{field:' . $field['key'] . ':label}',
                                        'option' => $option['label'],
                                    ),
                                )
                        );
                        $elements[] = $this->auto_field(
                                $field,
                                array(
                                    'type' => 'e2pdf-html',
                                    'float' => true,
                                    'properties' => array(
                                        'left' => '5',
                                        'width' => '100%',
                                        'height' => 'auto',
                                        'value' => $option['label'],
                                    ),
                                )
                        );
                    }
                }
                break;
            case 'signature':
                $elements[] = $this->auto_field(
                        $field,
                        array(
                            'type' => 'e2pdf-html',
                            'block' => true,
                            'float' => true,
                            'properties' => array(
                                'top' => '20',
                                'left' => '20',
                                'right' => '20',
                                'width' => $width . '%',
                                'height' => 'auto',
                                'value' => $field['label'],
                            ),
                        )
                );
                $elements[] = $this->auto_field(
                        $field,
                        array(
                            'type' => 'e2pdf-signature',
                            'properties' => array(
                                'top' => '5',
                                'width' => '100%',
                                'height' => '150',
                                'dimension' => '1',
                                'block_dimension' => '1',
                                'value' => '{field:' . $field['key'] . '}',
                            ),
                        )
                );
                break;
            default:
                break;
        }

        return $elements;
    }

    // auto field
    public function auto_field($field = false, $element = array()) {
        if (!$field) {
            return false;
        }
        return $element;
    }

    // verify
    public function verify() {
        if ($this->get('cached_form') && $this->get('cached_entry')) {
            return true;
        }
        return false;
    }

    // record attributes the user has no access to: the loaded entry is allowed for its owner or entries capability
    public function access($atts = [], $user_id = 0) {
        if (isset($atts['dataset'])) {
            $entry = $this->get('cached_entry');
            $author = $entry ? get_post_field('post_author', $entry->get_id()) : '';
            if (user_can($user_id, apply_filters('ninja_forms_admin_submissions_capabilities', 'manage_options')) || ($entry && (int) $entry->get_id() === (int) $atts['dataset'] && (!empty($author) && (int) $author === $user_id))) {
                unset($atts['dataset']);
            }
        }
        return $atts;
    }

    // visual mapper
    public function visual_mapper() {
        $html = '';
        if ($this->get('item')) {
            $form = $this->auto();
            $html = '<div class="ninja-form">';
            $float = false;
            foreach ($form['elements'] as $element) {
                switch ($element['type']) {
                    case 'e2pdf-html':
                        $html .= '<div>' . $element['properties']['value'] . '</div>';
                        if ($float) {
                            $html .= '<div class="clearfix"></div>';
                            $float = false;
                        }
                        break;
                    case 'e2pdf-input':
                        $html .= '<div><input type="text" name="' . $element['properties']['value'] . '"></div>';
                        break;
                    case 'e2pdf-image':
                    case 'e2pdf-signature':
                    case 'e2pdf-textarea':
                        $html .= '<div><textarea name="' . $element['properties']['value'] . '"></textarea></div>';
                        break;
                    case 'e2pdf-select':
                        $html .= '<div>';
                        $html .= '<select name="' . $element['properties']['value'] . '">';
                        $options = explode("\n", $element['properties']['options']);
                        foreach ($options as $option) {
                            $html .= '<option>' . $option . '</option>';
                        }
                        $html .= '</select>';
                        $html .= '</div>';
                        break;
                    case 'e2pdf-checkbox':
                        $html .= '<div class="ninja-checkbox"><input type="checkbox" name="' . $element['properties']['value'] . '" value="' . $element['properties']['option'] . '"></div>';
                        $float = true;
                        break;
                    case 'e2pdf-radio':
                        $html .= '<div class="ninja-radio"><input type="radio" name="' . $element['properties']['value'] . '" value="' . $element['properties']['option'] . '"></div>';
                        $float = true;
                        break;
                    default:
                        break;
                }
            }
            $html .= '</div>';
            return $html;
        }
        return false;
    }

    // load shortcodes
    public function load_shortcodes() { // phpcs:ignore Squiz.WhiteSpace.SuperfluousWhitespace.EndLine
    }

    // styles
    public function styles($item_id = false) {
        $styles = array();
        $styles[] = plugins_url('css/extension/ninja.css?v=' . time(), $this->helper->get('plugin_file_path'));
        return $styles;
    }
}
