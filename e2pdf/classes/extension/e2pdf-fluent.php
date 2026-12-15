<?php

/**
 * File: /extension/e2pdf-fluent.php
 *
 * @package  E2Pdf
 * @license  GPLv3
 * @link     https://e2pdf.com
 */
if (!defined('ABSPATH')) {
    die('Access denied.');
}

class Extension_E2pdf_Fluent extends Model_E2pdf_Model {

    private $options;
    private $info = array(
        'key' => 'fluent',
        'title' => 'Fluent Forms',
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
        if (defined('E2PDF_FLUENT_EXTENSION') || $this->helper->load('extension')->is_plugin_active('fluentform/fluentform.php')) {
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
                if ($this->get('item') && function_exists('fluentFormApi')) {
                    $this->set('cached_form', fluentFormApi('forms')->find($this->get('item')));
                }
                break;
            case 'dataset':
                $this->set('cached_entry', false);
                if ($this->get('dataset') && $this->get('cached_form') && function_exists('fluentFormApi')) {
                    $entry = fluentFormApi('submissions')->find($this->get('dataset'));
                    $data = false;
                    if ($entry && isset($entry->response)) {
                        $data = @json_decode(json_encode($entry->response), true); // phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode,WordPress.PHP.NoSilencedErrors.Discouraged
                    }
                    if (is_array($data)) {
                        // Fix for Address Country
                        foreach ($data as $data_key => $data_value) {
                            if (is_array($data_value) && isset($data_value['country'])) {
                                $data[$data_key . '.country'] = $data_value['country'];
                            }
                        }
                        $entry->data = $data;
                    } else {
                        $entry->data = array();
                    }
                    $this->set('cached_entry', $entry);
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
        if (class_exists('FluentForm\App\Helpers\Helper')) {
            $forms = FluentForm\App\Helpers\Helper::getForms();
            if (isset($forms[0])) {
                unset($forms[0]);
            }
            if (!empty($forms)) {
                foreach ($forms as $key => $form) {
                    $items[] = $this->item($key);
                }
            }
        }
        return $items;
    }

    // datasets
    public function datasets($item_id = false, $name = false, $offset = 0, $limit = 0) {

        $item_id = (int) $item_id;
        $datasets = array();

        if ($item_id && function_exists('fluentFormApi')) {
            $args = array(
                'per_page' => $limit ? $limit : 99999,
                'page' => $limit ? (int) ($offset / $limit) + 1 : 1,
                'search' => '',
                'form_ids' => array($item_id),
                'sort_type' => 'DESC',
                'entry_type' => 'all',
                'user_id' => false,
            );
            $entries = fluentFormApi('submissions')->get($args);
            if ($entries['data']) {
                $this->set('item', $item_id);
                foreach ($entries['data'] as $key => $entry) {
                    $this->set('dataset', $entry->id);
                    $entry_title = $this->render($name);
                    if (!$entry_title) {
                        $entry_title = $entry->id;
                    }
                    $datasets[] = array(
                        'key' => $entry['id'],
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

        $form_id = false;
        if (function_exists('fluentFormApi')) {
            $entry = fluentFormApi('submissions')->find($dataset_id);
            if ($entry) {
                $form_id = $entry->form_id;
            }
        }
        $actions = new stdClass();
        if ($form_id) {
            $actions->view = $this->helper->get_url(
                            array(
                                'page' => 'fluent_forms',
                                'route' => 'entries',
                                'form_id' => $form_id,
                            )
                    ) . '#/entries/' . $dataset_id;
        } else {
            $actions->view = false;
        }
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

    // item
    public function item($item_id = false) {
        $item_id = (int) $item_id;
        if (!$item_id && $this->get('item')) {
            $item_id = $this->get('item');
        }
        $form = false;
        if (function_exists('fluentFormApi')) {
            $form = fluentFormApi('forms')->find($item_id);
        }
        $item = new stdClass();
        if ($form) {
            $item->id = (string) $item_id;
            $item->url = $this->helper->get_url(
                    array(
                        'page' => 'fluent_forms',
                        'route' => 'editor',
                        'form_id' => $item_id,
                    )
            );
            $item->name = $form->title;
        } else {
            $item->id = '';
            $item->url = '';
            $item->name = '';
        }
        return $item;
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
        add_action('fluentform/integration_notify_notifications', array($this, 'action_integration_notify_notifications'), 99, 0);
        add_action('fluentform/notify_on_form_submit', array($this, 'action_fluentform_before_form_actions_processing'), 99, 3);
    }

    // before form actions processing action
    public function action_fluentform_before_form_actions_processing($insertId, $formData, $form) {
        if ($insertId) {
            $entry = wpFluent()->table('fluentform_submissions')
                    ->where('id', $insertId)
                    ->first();
            if ($entry && $form && !empty($form->form_fields)) {
                $shortcode_tags = array(
                    'e2pdf-download',
                    'e2pdf-save',
                    'e2pdf-attachment',
                    'e2pdf-view',
                    'e2pdf-adobesign',
                    'e2pdf-zapier',
                );
                preg_match_all('@\[([^<>&/\[\]\x00-\x20=]++)@', $form->form_fields, $matches);
                $tagnames = array_intersect($shortcode_tags, $matches[1]);
                if (!empty($tagnames)) {
                    $data = json_decode($form->form_fields, true);
                    $form_fields = isset($data['fields']) ? $data['fields'] : array();
                    $response = array();
                    foreach ($form_fields as $field) {
                        $field_type = !empty($field['attributes']['type']) ? $field['attributes']['type'] : '';
                        $field_value = !empty($field['attributes']['value']) ? $field['attributes']['value'] : '';
                        if ($field_type == 'hidden' && false !== strpos($field_value, '[')) {
                            $value = $this->filter_submission_message_parse($field_value, $insertId, array(), $form);
                            if ($value != $field_value) {
                                $field_name = !empty($field['attributes']['name']) ? $field['attributes']['name'] : '';
                                if ($field_name) {
                                    $response[$field_name] = $value;
                                }
                            }
                        }
                    }
                    if (!empty($response)) {
                        $origianlResponse = json_decode($entry->response, true);
                        foreach ($response as $resKey => $resvalue) {
                            if (!isset($origianlResponse[$resKey]) || $origianlResponse[$resKey] != $resvalue) {
                                $origianlResponse[$resKey] = $resvalue;
                            }
                        }
                        wpFluent()->table('fluentform_submissions')
                                ->where('id', $insertId)
                                ->update(
                                        [
                                            'response' => json_encode($origianlResponse, JSON_UNESCAPED_UNICODE), // phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode
                                        ]
                                );
                    }
                }
            }
        }
    }

    // integration notify notifications action
    public function action_integration_notify_notifications() {
        $files = $this->helper->get('tmp_fluent_attachments');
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
        }
        $this->helper->deset('tmp_fluent_attachments');
        $this->helper->deset('fluent_attachments');
    }

    // extension mcp instructions
    public function filter_e2pdf_extension_mcp_instructions($instructions) {
        $instructions[$this->info['key']] = array(
            'values' => array(
                'Field values (Fluent Forms smart codes): {inputs.field_name}, sub fields {inputs.names.first_name}, {inputs.address_1.city}; option labels: {inputs.field_name.label}. Multiple files / images: [e2pdf-format-output explode=", " output="{0}"]{inputs.file-upload}[/e2pdf-format-output] (1st), output="{1}" (2nd).',
                'Repeater: single value {inputs.repeater_field.0.0} (row.column, 0 = first); loop: [e2pdf-for][e2pdf-for-data]{inputs.repeater_field}[/e2pdf-for-data][e2pdf-for-do]{inputs.repeater_field.[e2pdf-for-key].0}[/e2pdf-for-do][/e2pdf-for]. Payment: {payment.payment_total}, {payment.payment_status}, {payment.payment_method}, {payment.order_items}, {payment.summary}, {payment.receipt}.',
            ),
            'places' => array(
                array(
                    'place' => 'Confirmation / success message shown after submit',
                    'location' => 'Settings: Confirmation Settings > message',
                    'shortcodes' => array('[e2pdf-download]', '[e2pdf-view]'),
                ),
                array(
                    'place' => 'Email notification message (body)',
                    'location' => 'Settings: Email Notifications > email body',
                    'shortcodes' => array('[e2pdf-attachment]', '[e2pdf-download]'),
                ),
                array(
                    'place' => 'Redirect URL after submit',
                    'location' => 'Settings: Confirmation Settings > Custom URL',
                    'shortcodes' => array('[e2pdf-download output="url"]'),
                ),
            ),
        );
        return $instructions;
    }

    // load filters
    public function load_filters() {
        add_filter('e2pdf_extension_mcp_instructions', array($this, 'filter_e2pdf_extension_mcp_instructions'));
        add_filter('fluentform/submission_message_parse', array($this, 'filter_submission_message_parse'), 9, 4);
        add_filter('fluentform/filter_email_attachments', array($this, 'filter_email_attachments'), 10, 4);
        add_filter('fluentform/integration_data_trello', array($this, 'filter_integration_data_trello'), 10, 3);
        add_filter('fluentform/insert_response_data', array($this, 'filter_fluentform_insert_response_data'), 99, 3);
        add_filter('fluentform/redirect_url_value', array($this, 'filter_fluentform_redirect_url_value'), 10, 3);
        add_filter('fluentform/form_submission_confirmation', array($this, 'filter_fluentform_form_submission_confirmation'));
        add_filter('fluentform/submission_confirmation', array($this, 'filter_fluentform_submission_confirmation'));
    }

    // form submission confirmation filter
    public function filter_fluentform_form_submission_confirmation($confirmation) {
        $this->set('iframe_download', true);
        return $confirmation;
    }

    // submission confirmation filter
    public function filter_fluentform_submission_confirmation($returnData) {
        $this->set('iframe_download', false);
        return $returnData;
    }

    // redirect url value filter
    public function filter_fluentform_redirect_url_value($redirectUrl, $dataset, $form) {
        $confirmation = !empty($form->settings['confirmation']) ? $form->settings['confirmation'] : array();
        if (
                !empty($confirmation['customUrl']) &&
                (false !== strpos($confirmation['customUrl'], '[e2pdf-download') || false !== strpos($confirmation['customUrl'], '[e2pdf-view')) &&
                !empty($confirmation['redirectTo']) &&
                $confirmation['redirectTo'] == 'customUrl'
        ) {
            $shortcode_tags = array(
                'e2pdf-download',
                'e2pdf-view',
            );
            preg_match_all('@\[([^<>&/\[\]\x00-\x20=]++)@', $confirmation['customUrl'], $matches);
            $tagnames = array_intersect($shortcode_tags, $matches[1]);
            if (!empty($tagnames)) {
                preg_match_all('/' . $this->helper->load('shortcode')->get_shortcode_regex($tagnames) . '/', $confirmation['customUrl'], $shortcodes);
                foreach ($shortcodes[0] as $key => $shortcode_value) {
                    $shortcode = $this->helper->load('shortcode')->get_shortcode($shortcodes, $key);
                    $atts = shortcode_parse_atts($shortcode[3]);
                    $hash_data = [];
                    if (isset($atts['id']) && (!isset($atts['dataset']) || ($dataset && (string) $atts['dataset'] === (string) $dataset))) {
                        $template = new Model_E2pdf_Template();
                        $template->load($atts['id']);
                        if ($template->get('extension') === 'fluent' && $template->get('item') == $form->id) {
                            $this->helper->load('shortcode')->set($shortcode, $atts, ['dataset' => $dataset]);
                            $hash_data[] = 'dataset';
                        }
                    }
                    $this->helper->load('shortcode')->add($shortcode, $atts, ['apply' => 'true']);
                    $this->helper->load('shortcode')->add($shortcode, $atts, ['hash' => $this->helper->load('shortcode')->hash($hash_data, 'fluent_redirect', $atts)]);
                    $redirectUrl = do_shortcode_tag($shortcode);
                }
            }
        }
        return $redirectUrl;
    }

    // insert response data filter: submitted values can't add e2pdf shortcodes to emails and confirmation messages
    public function filter_fluentform_insert_response_data($formData, $formId, $inputConfigs) {
        return $this->helper->load('shortcode')->escape_shortcodes($formData);
    }

    // submission message parse filter
    public function filter_submission_message_parse($message, $dataset, $form_data = array(), $form = null) {
        if (false !== strpos($message, '[e2pdf-') && isset($form->id) && class_exists('FluentForm\App\Services\FormBuilder\ShortCodeParser')) {
            $feeds = wpFluent()->table('fluentform_form_meta')
                    ->where('form_id', $form->id)
                    ->where('meta_key', 'notifications')
                    ->get();
            foreach ($feeds as $feed) {
                $settings = json_decode($feed->value, true);
                if (!empty($settings['message']) && false !== strpos($settings['message'], '[e2pdf-')) {
                    $parsed = FluentForm\App\Services\FormBuilder\ShortCodeParser::parse(['message' => $settings['message']], $dataset, $form_data, $form, false, 'notifications');
                    if ($parsed['message'] === $message) {
                        $parsed = FluentForm\App\Services\FormBuilder\ShortCodeParser::parse(['message' => $this->helper->load('shortcode')->pre_escape_attribute_values($settings['message'], '/\{[^{}]+\}/')], $dataset, $form_data, $form, false, 'notifications');
                        $message = $this->helper->load('shortcode')->escape_attribute_values($parsed['message']);
                        break;
                    }
                }
            }
        }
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
                    if ($this->get('iframe_download') && is_array($atts) && class_exists('FluentForm\App\Services\FormBuilder\ShortCodeParser')) {
                        foreach ($atts as $att_key => $att_value) {
                            if (substr($att_key, 0, 3) === 'arg' && false !== strpos($att_value, '{')) {
                                $att_value = FluentForm\App\Services\FormBuilder\ShortCodeParser::parse($att_value, $dataset, $form_data, $form, false, false);
                                $this->helper->load('shortcode')->set($shortcode, $atts, [$att_key => str_replace(['[', ']'], ['&#91;', '&#93;'], esc_attr($att_value))]);
                            }
                        }
                    }
                    if (isset($atts['id']) && (!isset($atts['dataset']) || ($dataset && (string) $atts['dataset'] === (string) $dataset))) {
                        $template = new Model_E2pdf_Template();
                        $template->load($atts['id']);
                        if ($template->get('extension') === 'fluent' && isset($form->id) && $template->get('item') == $form->id) {
                            $this->helper->load('shortcode')->set($shortcode, $atts, ['dataset' => $dataset]);
                            $hash_data[] = 'dataset';
                        }
                    }
                    $this->helper->load('shortcode')->add($shortcode, $atts, ['apply' => 'true']);

                    if ($this->helper->load('shortcode')->is_attachment($shortcode, $atts)) {
                        $this->helper->load('shortcode')->add($shortcode, $atts, ['is_tmp' => 'true']);
                        $this->helper->load('shortcode')->add($shortcode, $atts, ['hash' => $this->helper->load('shortcode')->hash($hash_data, 'fluent_success_message', $atts)]);
                        $file = do_shortcode_tag($shortcode);
                        if ($file) {
                            $tmp = substr($file, 0, 4) === 'tmp:';
                            $file = $tmp ? substr($file, 4) : $file;
                            if (is_file($file)) {
                                if ($tmp) {
                                    $this->helper->add('tmp_fluent_attachments', $file);
                                }
                                $this->helper->add('fluent_attachments', $file);
                            }
                        }
                        $message = str_replace($shortcode_value, '', $message);
                    } else {
                        if (!isset($atts['iframe_download']) && $this->get('iframe_download')) {
                            $shortcode[3] .= ' iframe_download="true"';
                            $atts['iframe_download'] = 'true';
                        }
                        if (!isset($atts['iframe_loader']) && $this->get('iframe_download')) {
                            $shortcode[3] .= ' iframe_loader="true"';
                            $atts['iframe_loader'] = 'true';
                        }
                        // iframe onload attribute bug
                        if ($shortcode[2] === 'e2pdf-view' || ($shortcode[2] === 'e2pdf-download' && (isset($atts['iframe_download']) && $atts['iframe_download'] == 'true'))) {
                            $this->helper->load('shortcode')->add($shortcode, $atts, ['hash' => $this->helper->load('shortcode')->hash($hash_data, 'fluent_success_message', $atts)]);
                            $message = str_replace($shortcode_value, '[' . $shortcode[2] . $shortcode[3] . ']', $message);
                        } else {
                            $this->helper->load('shortcode')->add($shortcode, $atts, ['hash' => $this->helper->load('shortcode')->hash($hash_data, 'fluent_success_message', $atts)]);
                            $message = str_replace($shortcode_value, do_shortcode_tag($shortcode), $message);
                        }
                    }
                }
            }
        }

        return $message;
    }

    // trello integration filter
    public function filter_integration_data_trello($data, $feed, $entry) {
        if (!empty($data['desc']) && false !== strpos($data['desc'], '[')) {

            $dataset = isset($entry->id) ? $entry->id : 0;
            $message = $data['desc'];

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
                    if (isset($atts['id']) && (!isset($atts['dataset']) || ($dataset && (string) $atts['dataset'] === (string) $dataset))) {
                        $template = new Model_E2pdf_Template();
                        $template->load($atts['id']);
                        if ($template->get('extension') === 'fluent' && isset($entry->form_id) && $template->get('item') == $entry->form_id) {
                            $this->helper->load('shortcode')->set($shortcode, $atts, ['dataset' => $dataset]);
                            $hash_data[] = 'dataset';
                        }
                    }
                    $this->helper->load('shortcode')->add($shortcode, $atts, ['apply' => 'true']);

                    if ($this->helper->load('shortcode')->is_attachment($shortcode, $atts)) {
                        $message = str_replace($shortcode_value, '', $message);
                    } else {
                        $this->helper->load('shortcode')->add($shortcode, $atts, ['hash' => $this->helper->load('shortcode')->hash($hash_data, 'fluent_trello', $atts)]);
                        $message = str_replace($shortcode_value, do_shortcode_tag($shortcode), $message);
                    }
                }
                $data['desc'] = $message;
            }
        }
        return $data;
    }

    // email attachments filter
    public function filter_email_attachments($emailAttachments, $notification, $form, $submittedDat) {
        $files = $this->helper->get('fluent_attachments');
        if (is_array($files) && !empty($files)) {
            foreach ($files as $file) {
                $emailAttachments[] = $file;
            }
        }
        return $emailAttachments;
    }

    // filter fields
    public function filter_fields() {
        $fields = array(
            'select',
            'select_country',
            'input_checkbox',
            'chained_select',
            'repeater_field',
        );
        foreach ($fields as $field) {
            add_filter('fluentform/response_render_' . $field, array($this, 'filter_response_pre_render'), 0, 4);
            add_filter('fluentform/response_render_' . $field, array($this, 'filter_response_after_render'), 99, 4);
        }
    }

    // unfilter fields
    public function unfilter_fields() {
        $fields = array(
            'select',
            'select_country',
            'input_checkbox',
            'chained_select',
            'repeater_field',
        );
        foreach ($fields as $field) {
            remove_filter('fluentform/response_render_' . $field, array($this, 'filter_response_pre_render'), 0);
            remove_filter('fluentform/response_render_' . $field, array($this, 'filter_response_after_render'), 99);
        }
    }

    // pre prender response filter
    public function filter_response_pre_render($values, $field, $form_id, $is_html) {
        $cached = $this->get('cached');
        if (!$cached) {
            $cached = array();
        }
        $field_key = isset($field['attributes']['name']) ? $field['attributes']['name'] : '';
        if ($field_key) {
            switch ($field['element']) {
                case 'select_country':
                    if (!$is_html) {
                        if (function_exists('getFluentFormCountryList')) {
                            $cached[$field_key] = $values;
                        } else {
                            $cached[$field_key] = '';
                        }
                    }
                    break;
                case 'select':
                case 'input_checkbox':
                case 'chained_select':
                    if ($is_html) {
                        if ($field['element'] == 'select' && (!isset($field['attributes']['multiple']) || (isset($field['attributes']['multiple']) && !$field['attributes']['multiple']))) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedIf
                        } else {
                            if (is_array($values)) {
                                if (!isset($field['options'])) {
                                    $field['options'] = [];
                                    foreach (\FluentForm\Framework\Helpers\ArrayHelper::get($field, 'raw.settings.advanced_options', []) as $option) {
                                        $field['options'][$option['value']] = $option['label'];
                                    }
                                }
                                $labels = array();
                                foreach ($values as $value) {
                                    $label = \FluentForm\Framework\Helpers\ArrayHelper::get($field, 'options.' . $value);
                                    if ($label) {
                                        $labels[] = $label;
                                    } else {
                                        $labels[] = $value;
                                    }
                                }
                                $cached[$field_key] = implode(', ', $labels);
                            }
                        }
                    }
                    break;
                case 'repeater_field':
                    if (apply_filters('e2pdf_for_do_shortcode_data_process', false)) {
                        if (is_array($values)) {
                            $cached[$field_key] = serialize($values); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize
                        } else {
                            $cached[$field_key] = '';
                        }
                    }
                    break;
                default:
                    break;
            }
        }
        $this->set('cached', $cached);
        return $values;
    }

    // after render response filter
    public function filter_response_after_render($values, $field, $form_id, $is_html) {
        $cached = $this->get('cached');
        if (!$cached) {
            $cached = array();
        }
        $field_key = isset($field['attributes']['name']) ? $field['attributes']['name'] : '';
        if ($field_key) {
            switch ($field['element']) {
                case 'select_country':
                    if (!$is_html) {
                        return isset($cached[$field_key]) ? $cached[$field_key] : '';
                    }
                    break;
                case 'select':
                case 'input_checkbox':
                case 'chained_select':
                    if ($is_html) {
                        if ($field['element'] == 'select' && (!isset($field['attributes']['multiple']) || (isset($field['attributes']['multiple']) && !$field['attributes']['multiple']))) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedIf
                        } else {
                            return isset($cached[$field_key]) ? $cached[$field_key] : '';
                        }
                    }
                    break;
                case 'repeater_field':
                    if (apply_filters('e2pdf_for_do_shortcode_data_process', false)) {
                        return isset($cached[$field_key]) ? $cached[$field_key] : '';
                    }
                    break;
                default:
                    break;
            }
        }
        return $values;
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

            if (class_exists('FluentForm\App\Services\FormBuilder\ShortCodeParser')) {
                $this->filter_fields();
                if ($value === '0') { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedIf
                } else {
                    // Hide PHP warnings due to the unfilled checkbox/radio and multiple selects produce PHP warnings
                    $value = @FluentForm\App\Services\FormBuilder\ShortCodeParser::parse(// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
                                    $value,
                                    $this->get('cached_entry')->id,
                                    $this->get('cached_entry')->data,
                                    $this->get('cached_form'),
                                    false,
                                    false
                            );
                }
                $this->unfilter_fields();
            }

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
                $search = array('&#91;', '&#93;', '&#091;', '&#093;', '&#x5B;', '&#x5D;', '&#123;', '&#125;');
                $replace = array('[', ']', '[', ']', '[', ']', '{', '}');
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
        $form = fluentFormApi('forms')->find($this->get('item'));
        $data = json_decode($form->form_fields, true);
        $form_fields = isset($data['fields']) ? $data['fields'] : array();
        foreach ($form_fields as $field) {
            $width = '100';
            $type = isset($field['element']) ? $field['element'] : '';
            switch ($type) {
                case 'container':
                    foreach ($field['columns'] as $column) {
                        $width = isset($column['width']) ? $column['width'] : '100';
                        foreach ($column['fields'] as $sub_field) {
                            $elements = $this->auto_fields($elements, $sub_field, $width);
                        }
                    }
                    break;
                case 'repeater_field':
                    $width = $width / count($field['fields']);
                    $index = 0;
                    foreach ($field['fields'] as $sub_field) {
                        $sub_field['attributes']['name'] = $field['attributes']['name'] . '.0.' . $index;
                        $sub_field['attributes']['parent'] = 'repeater_field';
                        $index++;
                        $elements = $this->auto_fields($elements, $sub_field, $width);
                    }
                    break;
                case 'tabular_grid':
                    $width = $width / (count($field['settings']['grid_columns']) + 1);
                    $sub_field = array(
                        'element' => 'hidden_html',
                    );
                    $elements = $this->auto_fields($elements, $sub_field, $width);
                    foreach ($field['settings']['grid_columns'] as $grid_column) {
                        $sub_field = array(
                            'element' => 'custom_html',
                            'settings' => array(
                                'html_codes' => $grid_column,
                            ),
                        );
                        $elements = $this->auto_fields($elements, $sub_field, $width);
                    }
                    foreach ($field['settings']['grid_rows'] as $grid_row_key => $grid_row) {
                        $sub_field = array(
                            'element' => 'custom_html',
                            'settings' => array(
                                'html_codes' => $grid_row,
                            ),
                        );
                        $elements = $this->auto_fields($elements, $sub_field, $width);
                        foreach ($field['settings']['grid_columns'] as $grid_column_key => $grid_column) {
                            $sub_field = array(
                                'element' => $field['settings']['tabular_field_type'] == 'radio' ? 'grid_radio' : 'grid_checkbox',
                                'name' => $field['attributes']['name'] . '.' . $grid_row_key,
                                'label' => $grid_column_key,
                            );
                            $elements = $this->auto_fields($elements, $sub_field, $width);
                        }
                    }
                    break;
                default:
                    $elements = $this->auto_fields($elements, $field, $width);
                    break;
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
    public function auto_fields($elements = array(), $field = array(), $width = '100') {
        $type = isset($field['element']) ? $field['element'] : '';
        switch ($type) {
            case 'input_name':
                $count = 0;
                foreach ($field['fields'] as $sub_field) {
                    if (isset($sub_field['settings']['visible']) && $sub_field['settings']['visible']) {
                        $count++;
                    }
                }
                foreach ($field['fields'] as $sub_field) {
                    if (isset($sub_field['settings']['visible']) && $sub_field['settings']['visible']) {
                        $elements[] = $this->auto_field(
                                $sub_field,
                                array(
                                    'type' => 'e2pdf-html',
                                    'block' => true,
                                    'float' => true,
                                    'properties' => array(
                                        'top' => '20',
                                        'left' => '20',
                                        'right' => '20',
                                        'width' => $width / $count . '%',
                                        'height' => 'auto',
                                        'value' => $sub_field['settings']['label'],
                                    ),
                                )
                        );
                        $elements[] = $this->auto_field(
                                $sub_field,
                                array(
                                    'type' => 'e2pdf-input',
                                    'properties' => array(
                                        'top' => '5',
                                        'width' => '100%',
                                        'height' => 'auto',
                                        'value' => '{inputs.' . $field['attributes']['name'] . '.' . $sub_field['attributes']['name'] . '}',
                                    ),
                                )
                        );
                    }
                }
                break;
            case 'custom_html':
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
                                'value' => $field['settings']['html_codes'],
                            ),
                        )
                );
                break;
            case 'input_text':
            case 'input_email':
            case 'input_password':
            case 'input_number':
            case 'input_url':
            case 'input_date':
            case 'color_picker':
            case 'rangeslider':
            case 'cpt_selection':
            case 'phone':
            case 'payment_input':
            case 'custom_payment_component':
            case 'item_quantity_component':
            case 'subscription_payment_component':
            case 'multi_payment_component':
            case 'payment-coupon':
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
                                'value' => isset($field['settings']['label']) ? $field['settings']['label'] : '',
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
                                'pass' => $type == 'input_password' ? '1' : '0',
                                'value' => '{inputs.' . $field['attributes']['name'] . '}',
                            ),
                        )
                );
                break;
            case 'textarea':
            case 'input_file':
            case 'input_image':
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
                                'value' => isset($field['settings']['label']) ? $field['settings']['label'] : '',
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
                                'value' => '{inputs.' . $field['attributes']['name'] . '}',
                            ),
                        )
                );
                break;
            case 'rich_text_input':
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
                                'value' => isset($field['settings']['label']) ? $field['settings']['label'] : '',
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
                                'height' => '150',
                                'value' => '{inputs.' . $field['attributes']['name'] . '}',
                            ),
                        )
                );
                break;
            case 'select_country':
            case 'select':
                $parent = isset($field['attributes']['parent']) ? $field['attributes']['parent'] : '';
                $options_tmp = array();
                if ($type == 'select_country') {
                    if (function_exists('getFluentFormCountryList')) {
                        foreach (getFluentFormCountryList() as $opt_key => $option) {
                            $options_tmp[] = $option;
                        }
                    }
                } elseif ($type == 'select') {
                    if ($parent == 'repeater_field') {
                        foreach ($field['settings']['advanced_options'] as $opt_key => $option) {
                            $options_tmp[] = $option['value'];
                        }
                    } else {
                        foreach ($field['settings']['advanced_options'] as $opt_key => $option) {
                            $options_tmp[] = $option['label'];
                        }
                    }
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
                                'value' => isset($field['settings']['label']) ? $field['settings']['label'] : '',
                            ),
                        )
                );
                if (isset($field['attributes']['multiple']) && $field['attributes']['multiple']) {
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
                                    'value' => $parent == 'repeater_field' ? '{inputs.' . $field['attributes']['name'] . '}' : '{inputs.' . $field['attributes']['name'] . '.label}',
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
                                    'value' => $parent == 'repeater_field' ? '{inputs.' . $field['attributes']['name'] . '}' : '{inputs.' . $field['attributes']['name'] . '.label}',
                                ),
                            )
                    );
                }
                break;
            case 'input_radio':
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
                                'value' => isset($field['settings']['label']) ? $field['settings']['label'] : '',
                            ),
                        )
                );

                foreach ($field['settings']['advanced_options'] as $opt_key => $option) {
                    $elements[] = $this->auto_field(
                            $field,
                            array(
                                'type' => 'e2pdf-radio',
                                'properties' => array(
                                    'top' => '5',
                                    'width' => 'auto',
                                    'height' => 'auto',
                                    'value' => '{inputs.' . $field['attributes']['name'] . '.label}',
                                    'option' => $option['label'],
                                    'group' => '{inputs.' . $field['attributes']['name'] . '.label}',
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
            case 'net_promoter_score':
            case 'ratings':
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
                                'value' => isset($field['settings']['label']) ? $field['settings']['label'] : '',
                            ),
                        )
                );

                $start = true;
                foreach ($field['options'] as $opt_key => $option) {
                    $elements[] = $this->auto_field(
                            $field,
                            array(
                                'type' => 'e2pdf-html',
                                'block' => true,
                                'float' => $start ? false : true,
                                'properties' => array(
                                    'text_align' => 'center',
                                    'top' => '20',
                                    'left' => '20',
                                    'right' => '20',
                                    'width' => $width / count($field['options']) . '%',
                                    'height' => 'auto',
                                    'value' => $option,
                                ),
                            )
                    );
                    $elements[] = $this->auto_field(
                            $field,
                            array(
                                'type' => 'e2pdf-radio',
                                'properties' => array(
                                    'top' => '5',
                                    'width' => 'auto',
                                    'height' => 'auto',
                                    'value' => '{inputs.' . $field['attributes']['name'] . '}',
                                    'option' => (string) $opt_key,
                                    'group' => '{inputs.' . $field['attributes']['name'] . '}',
                                ),
                            )
                    );
                    $start = false;
                }
                break;
            case 'hidden_html':
                $elements[] = $this->auto_field(
                        $field,
                        array(
                            'type' => 'e2pdf-html',
                            'block' => true,
                            'float' => true,
                            'hidden' => true,
                            'properties' => array(
                                'top' => '20',
                                'left' => '20',
                                'right' => '20',
                                'width' => $width . '%',
                                'height' => '0',
                                'value' => '',
                            ),
                        )
                );
                break;
            case 'grid_checkbox':
                $elements[] = $this->auto_field(
                        $field,
                        array(
                            'type' => 'e2pdf-html',
                            'block' => true,
                            'float' => true,
                            'hidden' => true,
                            'properties' => array(
                                'top' => '20',
                                'left' => '20',
                                'right' => '20',
                                'width' => $width . '%',
                                'height' => '-5',
                                'value' => '',
                            ),
                        )
                );
                $elements[] = $this->auto_field(
                        $field,
                        array(
                            'type' => 'e2pdf-checkbox',
                            'properties' => array(
                                'top' => '5',
                                'width' => 'auto',
                                'height' => 'auto',
                                'value' => '{inputs.' . $field['name'] . '}',
                                'option' => $field['label'],
                            ),
                        )
                );
                break;
            case 'grid_radio':
                $elements[] = $this->auto_field(
                        $field,
                        array(
                            'type' => 'e2pdf-html',
                            'block' => true,
                            'float' => true,
                            'hidden' => true,
                            'properties' => array(
                                'top' => '20',
                                'left' => '20',
                                'right' => '20',
                                'width' => $width . '%',
                                'height' => '-5',
                                'value' => '',
                            ),
                        )
                );
                $elements[] = $this->auto_field(
                        $field,
                        array(
                            'type' => 'e2pdf-radio',
                            'properties' => array(
                                'top' => '5',
                                'width' => 'auto',
                                'height' => 'auto',
                                'value' => '{inputs.' . $field['name'] . '}',
                                'option' => $field['label'],
                                'group' => '{inputs.' . $field['name'] . '}',
                            ),
                        )
                );
                break;
            case 'input_checkbox':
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
                                'value' => isset($field['settings']['label']) ? $field['settings']['label'] : '',
                            ),
                        )
                );
                foreach ($field['settings']['advanced_options'] as $opt_key => $option) {
                    $elements[] = $this->auto_field(
                            $field,
                            array(
                                'type' => 'e2pdf-checkbox',
                                'properties' => array(
                                    'top' => '5',
                                    'width' => 'auto',
                                    'height' => 'auto',
                                    'value' => '{inputs.' . $field['attributes']['name'] . '.label}',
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
                break;
            case 'gdpr_agreement':
            case 'terms_and_condition':
                $label = isset($field['settings']['label']) && $field['settings']['label'] ? true : false;
                $elements[] = $this->auto_field(
                        $field,
                        array(
                            'type' => 'e2pdf-html',
                            'block' => true,
                            'float' => true,
                            'hidden' => $label ? false : true,
                            'properties' => array(
                                'top' => '20',
                                'left' => '20',
                                'right' => '20',
                                'width' => $width . '%',
                                'height' => $label ? 'auto' : '-5',
                                'value' => $label ? $field['settings']['label'] : '',
                            ),
                        )
                );
                $elements[] = $this->auto_field(
                        $field,
                        array(
                            'type' => 'e2pdf-checkbox',
                            'properties' => array(
                                'top' => '5',
                                'width' => 'auto',
                                'height' => 'auto',
                                'value' => '{inputs.' . $field['attributes']['name'] . '}',
                                'option' => 'Accepted',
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
                                'value' => $field['settings']['tnc_html'],
                            ),
                        )
                );
                break;
            case 'address':
                foreach ($field['fields'] as $sub_field) {
                    if (isset($sub_field['settings']['visible']) && $sub_field['settings']['visible']) {
                        $elements[] = $this->auto_field(
                                $sub_field,
                                array(
                                    'type' => 'e2pdf-html',
                                    'block' => true,
                                    'float' => true,
                                    'properties' => array(
                                        'top' => '20',
                                        'left' => '20',
                                        'right' => '20',
                                        'width' => $width / 2 . '%',
                                        'height' => 'auto',
                                        'value' => $sub_field['settings']['label'],
                                    ),
                                )
                        );

                        if ($sub_field['element'] == 'select_country') {
                            $options_tmp = array();
                            if (function_exists('getFluentFormCountryList')) {
                                foreach (getFluentFormCountryList() as $opt_key => $option) {
                                    $options_tmp[] = $option;
                                }
                            }
                            $elements[] = $this->auto_field(
                                    $field,
                                    array(
                                        'type' => 'e2pdf-select',
                                        'properties' => array(
                                            'top' => '5',
                                            'width' => '100%',
                                            'height' => 'auto',
                                            'options' => implode("\n", $options_tmp),
                                            'value' => '{inputs.' . $field['attributes']['name'] . '.' . $sub_field['attributes']['name'] . '.label}',
                                        ),
                                    )
                            );
                        } else {
                            $elements[] = $this->auto_field(
                                    $sub_field,
                                    array(
                                        'type' => 'e2pdf-input',
                                        'properties' => array(
                                            'top' => '5',
                                            'width' => '100%',
                                            'height' => 'auto',
                                            'value' => '{inputs.' . $field['attributes']['name'] . '.' . $sub_field['attributes']['name'] . '}',
                                        ),
                                    )
                            );
                        }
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
                                'value' => isset($field['settings']['label']) ? $field['settings']['label'] : '',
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
                                'value' => '{inputs.' . $field['attributes']['name'] . '}',
                            ),
                        )
                );
                break;
            case 'chained_select':
                foreach ($field['settings']['data_source']['headers'] as $sub_field_key => $sub_field_value) {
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
                                    'width' => $width / count($field['settings']['data_source']['headers']) . '%',
                                    'height' => 'auto',
                                    'value' => $sub_field_value,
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
                                    'value' => '{inputs.' . $field['attributes']['name'] . '.' . $sub_field_value . '}',
                                ),
                            )
                    );
                }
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
        if ($this->get('cached_form') && $this->get('cached_entry') && $this->get('cached_form')->id == $this->get('cached_entry')->form_id) {
            return true;
        }
        return false;
    }

    // record attributes the user has no access to: the loaded entry is allowed for its owner or entries permission of the form
    public function access($atts = [], $user_id = 0) {
        if (isset($atts['dataset'])) {
            $entry = $this->get('cached_entry');
            if (!empty($entry->user_id) && (int) $entry->user_id === $user_id) {
                unset($atts['dataset']);
            } elseif ($user_id && $user_id === get_current_user_id() && isset($entry->form_id) && method_exists('\FluentForm\App\Modules\Acl\Acl', 'hasPermission') && \FluentForm\App\Modules\Acl\Acl::hasPermission('fluentform_entries_viewer', $entry->form_id)) {
                unset($atts['dataset']);
            }
        }
        return $atts;
    }

    // visual mapper
    public function visual_mapper() {
        $html = '';
        $source = '';
        if ($this->get('item')) {
            ob_start();
            echo do_shortcode('[fluentform id="' . $this->get('item') . '"]');
            $source = ob_get_clean();
            if ($source) {
                $dom = new DOMDocument();
                $html = $this->helper->load('convert')->load_html($source, $dom, true);
            }

            if (ob_get_length() > 0) {
                while (@ob_end_clean()); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
            }
            if (!$source) {
                return '<div class="e2pdf-vm-error">' . __("The form source is empty or doesn't exist", 'e2pdf') . '</div>';
            } elseif (!$html) {
                return '<div class="e2pdf-vm-error">' . __('The form could not be parsed due the incorrect HTML', 'e2pdf') . '</div>';
            } else {
                $xml = new Helper_E2pdf_Xml();
                $xpath = new DomXPath($dom);

                // remove by name
                $remove_by_name = array(
                    '__fluent_form_embded_post_id',
                    '_fluentform_3_fluentformnonce',
                    '_wp_http_referer',
                );
                foreach ($remove_by_name as $key => $name) {
                    $elements = $xpath->query('//*[@name="' . $name . '"]');
                    foreach ($elements as $element) {
                        $element->parentNode->removeChild($element);
                    }
                }

                $elements = $xpath->query("//*[contains(@class, 'fluentform-step')]");
                foreach ($elements as $element) {
                    $xml->set_node_value($element, 'style', '');
                }

                $elements = $xpath->query("//*[contains(@class, 'ff_tc_checkbox')]");
                foreach ($elements as $element) {
                    $sub_elements = $xpath->query('.//input', $element);
                    foreach ($sub_elements as $sub_element) {
                        $xml->set_node_value($sub_element, 'class', 'ff_gdpr_field');
                    }
                }

                $elements = $xpath->query("//*[contains(@class, 'ff-checkable-grids') or contains(@class, 'ff-el-ratings')]");
                foreach ($elements as $element) {
                    $sub_elements = $xpath->query('.//input', $element);
                    foreach ($sub_elements as $sub_element) {
                        $xml->set_node_value($sub_element, 'class', 'ff_grid_field');
                    }
                }

                $elements = $xpath->query("//*[contains(@data-type, 'repeater_item')]");
                foreach ($elements as $element) {
                    preg_match('/(.*?)_(\d+)_(\d+)/', $xml->get_node_value($element, 'data-name'), $matches);
                    if (isset($matches['2'])) {
                        $xml->set_node_value($element, 'name', str_replace('[]', '[' . $matches['2'] . ']', $xml->get_node_value($element, 'name')));
                    }
                    if ($element->tagName == 'select') {
                        $options = $xpath->query('.//option', $element);
                        if ($options) {
                            foreach ($options as $option) {
                                $xml->set_node_value($option, 'class', 'el-repeater-item');
                            }
                        }
                    }
                }

                $elements = $xpath->query("//*[contains(@class, 'fluentform-signature-pad-wrapper')]/parent::*");
                foreach ($elements as $element) {
                    $sub_elements = $xpath->query('.//input', $element);
                    foreach ($sub_elements as $sub_element) {
                        $xml->set_node_value($sub_element, 'style', 'width: 200px; height: 100px; text-align: center;');
                    }
                }

                $elements = $xpath->query('//select');
                foreach ($elements as $element) {
                    $sub_elements = $xpath->query(".//option[not(contains(@class, 'el-repeater-item'))]", $element);
                    if ($sub_elements) {
                        foreach ($sub_elements as $sub_element) {
                            $xml->set_node_value($sub_element, 'value', $sub_element->nodeValue);
                        }
                    }
                    if ($xml->get_node_value($element, 'multiple')) {
                        $xml->set_node_value($element, 'name', str_replace('[]', '', $xml->get_node_value($element, 'name')));
                    }
                    if ($xml->get_node_value($element, 'class') && false !== strpos($xml->get_node_value($element, 'class'), 'el-chained-select')) {
                        $xml->set_node_value($element, 'name', '{inputs.' . str_replace(array('[', ']'), array('.', ''), $xml->get_node_value($element, 'name')) . '}');
                    } elseif ($xml->get_node_value($element, 'data-name') && false !== strpos($xml->get_node_value($element, 'data-name'), 'cpt_selection')) {
                        $xml->set_node_value($element, 'name', '{inputs.' . str_replace(array('[', ']'), array('.', ''), $xml->get_node_value($element, 'name')) . '}');
                    } elseif ($xml->get_node_value($element, 'data-type') && false !== strpos($xml->get_node_value($element, 'data-type'), 'repeater_item')) {
                        $xml->set_node_value($element, 'name', '{inputs.' . str_replace(array('[', ']'), array('.', ''), $xml->get_node_value($element, 'name')) . '}');
                    } else {
                        $xml->set_node_value($element, 'name', '{inputs.' . str_replace(array('[', ']'), array('.', ''), $xml->get_node_value($element, 'name')) . '.label}');
                    }
                }

                $elements = $xpath->query('//input|//textarea');
                foreach ($elements as $element) {
                    if ($xml->get_node_value($element, 'type') == 'checkbox' || $xml->get_node_value($element, 'type') == 'radio') {
                        if ($xml->get_node_value($element, 'type') == 'checkbox') {
                            $xml->set_node_value($element, 'name', str_replace('[]', '', $xml->get_node_value($element, 'name')));
                        }
                        if ($xml->get_node_value($element, 'class') && false !== strpos($xml->get_node_value($element, 'class'), 'ff_gdpr_field')) {
                            $xml->set_node_value($element, 'value', 'Accepted');
                            $xml->set_node_value($element, 'name', '{inputs.' . str_replace(array('[', ']'), array('.', ''), $xml->get_node_value($element, 'name')) . '}');
                        } elseif ($xml->get_node_value($element, 'class') && false !== strpos($xml->get_node_value($element, 'class'), 'ff_grid_field')) {
                            $xml->set_node_value($element, 'name', '{inputs.' . str_replace(array('[', ']'), array('.', ''), $xml->get_node_value($element, 'name')) . '}');
                        } else {
                            $xml->set_node_value($element, 'value', $xml->get_node_value($element, 'aria-label'));
                            $xml->set_node_value($element, 'name', '{inputs.' . str_replace(array('[', ']'), array('.', ''), $xml->get_node_value($element, 'name')) . '.label}');
                        }
                    } else {
                        $xml->set_node_value($element, 'name', '{inputs.' . str_replace(array('[', ']'), array('.', ''), $xml->get_node_value($element, 'name')) . '}');
                    }
                }
                $submit_buttons = $xpath->query("//input[@type='submit']|//button[@type='submit']");
                foreach ($submit_buttons as $element) {
                    $element->parentNode->removeChild($element);
                }

                // remove by class
                $remove_by_class = array(
                    'fluentform-signature-pad-wrapper',
                    'step-nav',
                );
                foreach ($remove_by_class as $key => $class) {
                    $elements = $xpath->query("//*[contains(@class, '{$class}')]");
                    foreach ($elements as $element) {
                        $element->parentNode->removeChild($element);
                    }
                }

                // remove classes
                $remove_classes = array(
                    'fluentform-step',
                    'has-conditions',
                );
                foreach ($remove_classes as $key => $class) {
                    $elements = $xpath->query("//*[contains(@class, '{$class}')]");
                    foreach ($elements as $element) {
                        $xml->set_node_value($element, 'class', str_replace($class, '', $xml->get_node_value($element, 'class')));
                    }
                }

                if (defined('LIBXML_HTML_NOIMPLIED') && defined('LIBXML_HTML_NODEFDTD')) {
                    return str_replace(array('<html>', '</html>'), '', $dom->saveHTML());
                } else {
                    return $dom->saveHTML();
                }
            }
        }

        return false;
    }

    // load shortcodes
    public function load_shortcodes() { // phpcs:ignore Squiz.WhiteSpace.SuperfluousWhitespace.EndLine
    }

    // styles
    public function styles($item_id = false) {
        $styles = array();
        if (function_exists('fluentFormMix')) {
            $styles[] = fluentFormMix('css/fluent-forms-public.css');
        }
        $styles[] = plugins_url('css/extension/fluent.css?v=' . time(), $this->helper->get('plugin_file_path'));
        return $styles;
    }
}
