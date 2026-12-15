<?php

/**
 * File: /helper/e2pdf-for.php
 *
 * @package  E2Pdf
 * @license  GPLv3
 * @link     https://e2pdf.com
 */
if (!defined('ABSPATH')) {
    die('Access denied.');
}

class Helper_E2pdf_For {

    private $helper;

    public function __construct() {
        $this->helper = Helper_E2pdf_Helper::instance();
    }

    public function do_shortcode($atts = array(), $value = '', $for = 0, $extension = null) {
        $result = array();
        $implode = isset($atts['implode']) ? $atts['implode'] : '';
        $for_index = $for ? '-' . $for : '';
        $tags = array(
            'e2pdf-for-data' => 'e2pdf-for-data' . $for_index,
            'e2pdf-for-do' => 'e2pdf-for-do' . $for_index,
            'e2pdf-for-else' => 'e2pdf-for-else' . $for_index,
        );
        /* Backward compatibility */
        if (false === strpos($value, '[e2pdf-for-data')) {
            $tags = array(
                'e2pdf-for-data' => 'e2pdf-data' . $for_index,
                'e2pdf-for-do' => 'e2pdf-do' . $for_index,
                'e2pdf-for-else' => 'e2pdf-else' . $for_index,
            );
        }
        add_filter('e2pdf_for_do_shortcode_data_process', array($this, 'filter_do_shortcode_data_process'));
        if ($extension && method_exists($extension, 'render')) {
            $data = $this->helper->load('convert')->is_unserialized_array($extension->render($this->helper->load('shortcode')->get_shortcode_content($tags['e2pdf-for-data'], $value), array(), false, true));
        } else {
            $data = $this->helper->load('convert')->is_unserialized_array($this->helper->load('shortcode')->get_shortcode_content($tags['e2pdf-for-data'], $value));
        }
        remove_filter('e2pdf_for_do_shortcode_data_process', array($this, 'filter_do_shortcode_data_process'));
        if (!empty($data)) {
            $index = 0;
            $total = count($data);
            foreach ($data as $data_key => $data_value) {
                $do = $this->helper->load('shortcode')->get_shortcode_content($tags['e2pdf-for-do'], $value);
                $result[] = $this->apply($do, $data_key, $data_value, $index, $for, $total);
                $index++;
            }
            $response = implode($implode, $result);
        } else {
            $response = $this->helper->load('shortcode')->get_shortcode_content($tags['e2pdf-for-else'], $value);
        }
        return $response;
    }

    public function apply($value, $data_key, $data_value, $index, $for = 0, $total = 0) {
        if ($value) {
            $data_key = $this->helper->load('shortcode')->escape_shortcodes($data_key);
            $data_value = $this->helper->load('shortcode')->escape_shortcodes($data_value);
            $for_index = $for ? '-' . $for : '';
            $evenodd = $index % 2 == 0 ? '0' : '1';
            $replace = array(
                '[e2pdf-for-index' . $for_index . ']' => $index,
                '[e2pdf-for-counter' . $for_index . ']' => $index + 1,
                '[e2pdf-for-key' . $for_index . ']' => $data_key,
                '[e2pdf-for-evenodd' . $for_index . ']' => $evenodd,
                '[e2pdf-for-count' . $for_index . ']' => $total,
            );
            $value = str_replace(array_keys($replace), $replace, $value);
            $shortcode_tags = array(
                'e2pdf-for-value' . $for_index . '',
            );
            preg_match_all('@\[([^<>&/\[\]\x00-\x20=]++)@', $value, $matches);
            $tagnames = array_intersect($shortcode_tags, $matches[1]);
            if (!empty($tagnames)) {
                preg_match_all('/' . $this->helper->load('shortcode')->get_shortcode_regex($tagnames) . '/', $value, $shortcodes);
                foreach ($shortcodes[0] as $key => $shortcode_value) {
                    $shortcode = $this->helper->load('shortcode')->get_shortcode($shortcodes, $key);
                    $atts = shortcode_parse_atts($shortcode[3]);
                    $response = '';
                    $path = isset($atts['path']) ? $atts['path'] : false;
                    $implode = isset($atts['implode']) ? $atts['implode'] : false;

                    $post_meta = $data_value;
                    if ((is_array($post_meta) || is_object($post_meta)) && $path !== false) {
                        $path_parts = explode('.', $path);
                        $path_value = &$post_meta;
                        $found = true;
                        foreach ($path_parts as $path_part) {
                            if (is_array($path_value) && isset($path_value[$path_part])) {
                                $path_value = &$path_value[$path_part];
                            } elseif (is_object($path_value) && isset($path_value->$path_part)) {
                                $path_value = &$path_value->$path_part;
                            } else {
                                $found = false;
                                break;
                            }
                        }
                        if ($found) {
                            $post_meta = $path_value;
                        } else {
                            $post_meta = '';
                        }
                    }

                    if (is_array($post_meta)) {
                        if ($implode !== false) {
                            if (!$this->helper->is_multidimensional($post_meta)) {
                                foreach ($post_meta as $post_meta_key => $post_meta_value) {
                                    $post_meta[$post_meta_key] = $this->helper->load('translator')->translate($post_meta_value);
                                }
                                $response = implode($implode, $post_meta);
                            } else {
                                $response = serialize($post_meta); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize
                            }
                        } else {
                            $response = serialize($post_meta); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize
                        }
                    } elseif (is_object($post_meta)) {
                        $response = serialize($post_meta); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize
                    } else {
                        $response = $post_meta;
                    }
                    $value = str_replace($shortcode_value, $this->helper->load('shortcode')->escape_shortcodes($response), $value);
                }
            }
        }
        return $value;
    }

    public function filter_do_shortcode_data_process($status) {
        return true;
    }
}
