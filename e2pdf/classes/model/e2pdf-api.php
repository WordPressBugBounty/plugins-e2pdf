<?php

/**
 * File: /model/e2pdf-api.php
 *
 * @package  E2Pdf
 * @license  GPLv3
 * @link     https://e2pdf.com
 */
if (!defined('ABSPATH')) {
    die('Access denied.');
}

class Model_E2pdf_Api extends Model_E2pdf_Model {

    const API_PUBLIC_KEY = 'k2:/JamDP4QANAbuxa0zITn1IrYGO0xPr3JUaHGYWGVHTA=';
    const API_VERSION = '2.01.00';

    protected $api;

    public function __construct() {
        parent::__construct();
        $this->api = new stdClass();
    }

    // request
    public function request($key = false, $api_server = false) {

        $api_action = $this->get('action');
        if ($api_action) {

            // fix for upgrade via dashboard -> updates
            if (method_exists($this->helper, 'set_time_limit')) {
                $this->helper->set_time_limit((int) get_option('e2pdf_request_timeout', '420'));
            }

            // fix for upgrade via dashboard -> updates
            if ($api_action == 'update/info' && !method_exists($this->helper, 'get_site_url')) {
                return [];
            }

            $api_version = apply_filters('e2pdf_api_version', self::API_VERSION);
            $api_protocol = get_option('e2pdf_api_protocol', '0');
            if ($api_protocol == '2' && version_compare((string) $api_version, '2.01.00', '<')) {
                $api_protocol = '1';
            }
            $api_processor = get_option('e2pdf_debug', '0') && get_option('e2pdf_processor', '0') == '1' ? '1' : '0';

            $data = [
                'api_url' => $this->helper->get_site_url(),
                'api_license_key' => $this->get_license(),
                'api_processor' => apply_filters('e2pdf_api_processor', $api_processor),
                'api_version' => $api_version,
                'api_protocol' => $api_protocol,
            ];
            if (!$api_server) {
                $api_server = $this->get_api_server();
            }
            $request_url = 'https://' . $api_server . '/' . $api_action;

            // phpcs:disable WordPress.WP.AlternativeFunctions
            $ch = apply_filters('e2pdf_api_connection', curl_init($request_url));
            curl_setopt($ch, CURLOPT_USERAGENT, $this->helper->get_site_url());
            if (get_option('e2pdf_ssl_verify', '0')) {
                curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
                if (file_exists(ABSPATH . WPINC . '/certificates/ca-bundle.crt')) {
                    curl_setopt($ch, CURLOPT_CAINFO, ABSPATH . WPINC . '/certificates/ca-bundle.crt');
                }
            } else {
                curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            }
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            if (!ini_get('safe_mode') && !ini_get('open_basedir')) {
                curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            }
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, (int) get_option('e2pdf_connection_timeout', '300'));

            if (defined('E2PDF_API_PROXY')) {
                curl_setopt($ch, CURLOPT_PROXY, E2PDF_API_PROXY);
            }
            if (defined('E2PDF_API_PROXYPORT')) {
                curl_setopt($ch, CURLOPT_PROXYPORT, E2PDF_API_PROXYPORT);
            }
            if (defined('E2PDF_API_PROXYUSERPWD')) {
                curl_setopt($ch, CURLOPT_PROXYUSERPWD, E2PDF_API_PROXYUSERPWD);
            }
            if (defined('E2PDF_API_PROXYTYPE')) {
                curl_setopt($ch, CURLOPT_PROXYTYPE, E2PDF_API_PROXYTYPE);
            }
            if (defined('E2PDF_API_PROXYAUTH')) {
                curl_setopt($ch, CURLOPT_PROXYAUTH, E2PDF_API_PROXYAUTH);
            }
            if (class_exists('CURLFile')) {
                if (defined('CURLOPT_SAFE_UPLOAD')) {
                    curl_setopt($ch, CURLOPT_SAFE_UPLOAD, true);
                }
            } else {
                if (defined('CURLOPT_SAFE_UPLOAD')) {
                    curl_setopt($ch, CURLOPT_SAFE_UPLOAD, false);
                }
            }

            if (!empty($this->get('data'))) {
                $data = array_merge($data, $this->get('data'));
            }
            $encryption = false;
            $body = false;
            if ($api_protocol == '2') {
                $encryption = $this->encrypt(http_build_query($data));
                if (!$encryption || $encryption['body'] === false) {
                    $response = array(
                        'error' => __('Encryption error. Please check the API Protocol in E2Pdf Settings.', 'e2pdf'),
                    );
                    return $key ? (isset($response[$key]) ? $response[$key] : false) : $response;
                }
                $body = $encryption['body'];
                unset($encryption['body']);
            }

            if ($body !== false) {
                curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/octet-stream'));
                curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
                unset($body);
            } elseif ($api_action === 'template/upload2') {
                curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
            } else {
                curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
            }

            $json = curl_exec($ch);
            $curl_errno = curl_errno($ch);
            $curl_error = curl_error($ch);

            $curl_type = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
            $curl_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);

            if (PHP_VERSION_ID < 80000) {
                curl_close($ch);
            }
            // phpcs:enable

            if ($curl_errno > 0) {
                if ($this->get_api_server() === $this->get_api_server($api_server)) {
                    $response['error'] = '[' . $curl_errno . '] ' . $curl_error;
                } else {
                    return $this->request($key, $this->get_api_server($api_server));
                }
            } elseif ($curl_code < 200 || $curl_code >= 300) {
                if ($this->get_api_server() === $this->get_api_server($api_server)) {
                    $response['error'] = '[' . $curl_code . ']';
                } else {
                    return $this->request($key, $this->get_api_server($api_server));
                }
            } else {
                if ($api_protocol == '2') {
                    $response = null;
                    $plain = $this->decrypt($json, $encryption);
                    if ($plain !== false && ord($json[6]) === 2) {
                        $response = array(
                            'file' => $plain,
                        );
                    } elseif ($plain !== false) {
                        $result = json_decode($plain, true);
                        $response = isset($result['response']) ? $result['response'] : null;
                        if (!empty($response['file'])) {
                            // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
                            $response['file'] = base64_decode($response['file']);
                        }
                    } elseif (is_string($json) && strpos((string) $curl_type, 'application/json') !== false) {
                        $result = json_decode($json, true);
                        if (isset($result['response']['error']) && is_string($result['response']['error'])) {
                            $response = array(
                                'error' => $result['response']['error'],
                            );
                        }
                    }
                    $json = null;
                    $plain = null;
                } elseif ($api_protocol == '1' && strpos((string) $curl_type, 'application/octet-stream') !== false) {
                    $response['file'] = $json;
                } else {
                    $result = json_decode($json, true);
                    $response = isset($result['response']) ? $result['response'] : null;
                    if (!empty($response['file'])) {
                        // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
                        $response['file'] = base64_decode($response['file']);
                    }
                }
                if (empty($response)) {
                    if ($this->get_api_server() === $this->get_api_server($api_server)) {
                        $response['error'] = __('Something went wrong!', 'e2pdf');
                    } else {
                        return $this->request($key, $this->get_api_server($api_server));
                    }
                }
            }

            if ($key) {
                if (isset($response[$key])) {
                    return $response[$key];
                } else {
                    return false;
                }
            } else {
                if ($api_action == 'template/build' || ($api_action == 'license/info' && $this->get('reload') === false)) {
                    if (isset($response['error']) && $response['error'] == 'Site Url Not Found. Please try to "Reactivate" plugin.') {
                        $license = $this->helper->load('license');
                        if ($license && method_exists($license, 'reactivate') && $license->reactivate()) {
                            return $this->request($key, $api_server);
                        }
                    }
                    if (isset($response['error']) && $response['error'] == 'License Key does not match this site. Please correct License Key to continue usage.') {
                        $license = $this->helper->load('license');
                        if ($license && method_exists($license, 'restore') && $license->restore()) {
                            return $this->request($key, $api_server);
                        }
                    }
                }
                return $response;
            }
        }
        return false;
    }

    // Encrypted body: magic | version | alg | kid length | kid | sealed key | nonce | ciphertext + tag
    private function encrypt($plain) {
        if (!function_exists('sodium_crypto_box_seal') && file_exists(ABSPATH . WPINC . '/sodium_compat/autoload.php')) {
            require_once ABSPATH . WPINC . '/sodium_compat/autoload.php';
        }
        $encryption = false;
        $public_key = defined('E2PDF_API_PUBLIC_KEY') ? E2PDF_API_PUBLIC_KEY : self::API_PUBLIC_KEY;
        if (is_string($public_key) && strpos($public_key, ':') && function_exists('sodium_crypto_box_seal') && function_exists('random_bytes')) {
            list($kid, $pk) = explode(':', $public_key, 2);
            // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
            $pk = base64_decode($pk, true);
            if (strlen($kid) <= 255 && $pk !== false && strlen($pk) === 32) {
                if (function_exists('openssl_encrypt') && function_exists('openssl_decrypt') && function_exists('openssl_get_cipher_methods') && in_array('aes-256-gcm', array_map('strtolower', openssl_get_cipher_methods()), true)) {
                    $encryption = array('alg' => 1, 'key' => '', 'body' => false);
                } elseif (function_exists('sodium_crypto_aead_xchacha20poly1305_ietf_encrypt') && function_exists('sodium_crypto_aead_xchacha20poly1305_ietf_decrypt')) {
                    $encryption = array('alg' => 2, 'key' => '', 'body' => false);
                }
            }
        }
        if ($encryption) {
            try {
                $encryption['key'] = random_bytes(32);
                $header = 'E2PE' . chr(1) . chr($encryption['alg']) . chr(strlen($kid)) . $kid . sodium_crypto_box_seal($encryption['key'], $pk);
                if ($encryption['alg'] === 1) {
                    $nonce = random_bytes(12);
                    $tag = '';
                    $ciphertext = openssl_encrypt($plain, 'aes-256-gcm', $encryption['key'], OPENSSL_RAW_DATA, $nonce, $tag, $header, 16);
                    if ($ciphertext !== false) {
                        $encryption['body'] = $header . $nonce . $ciphertext . $tag;
                    }
                } else {
                    $nonce = random_bytes(24);
                    $encryption['body'] = $header . $nonce . sodium_crypto_aead_xchacha20poly1305_ietf_encrypt($plain, $header, $nonce, $encryption['key']);
                }
            } catch (Throwable $e) {
                $encryption['body'] = false;
            }
        }
        return $encryption;
    }

    // Encrypted response: magic | version | alg | type | nonce | ciphertext + tag
    private function decrypt($json, $encryption) {
        $plain = false;
        if (is_string($json) && strlen($json) > 7 && substr($json, 0, 4) === 'E2PE' && ord($json[4]) === 1 && ord($json[5]) === $encryption['alg']) {
            try {
                if ($encryption['alg'] === 1) {
                    if (strlen($json) >= 7 + 12 + 16) {
                        $plain = openssl_decrypt(substr($json, 19, -16), 'aes-256-gcm', $encryption['key'], OPENSSL_RAW_DATA, substr($json, 7, 12), substr($json, -16), substr($json, 0, 7));
                    }
                } elseif (strlen($json) >= 7 + 24 + 16) {
                    $plain = sodium_crypto_aead_xchacha20poly1305_ietf_decrypt(substr($json, 31), substr($json, 0, 7), substr($json, 7, 24), $encryption['key']);
                }
            } catch (Throwable $e) {
                $plain = false;
            }
        }
        return $plain;
    }

    public function get_api_server($api_server = false) {
        if (!$api_server) {
            if (defined('E2PDF_API_SERVER')) {
                $api_server = E2PDF_API_SERVER;
            } else {
                $api_server = apply_filters('e2pdf_api', get_option('e2pdf_api', 'api.e2pdf.com'));
            }
            return $api_server;
        }
        switch ($api_server) {
            case 'api.e2pdf.com':
                $api_server = 'api2.e2pdf.com';
                break;
            case 'api2.e2pdf.com':
                $api_server = 'api3.e2pdf.com';
                break;
            case 'api3.e2pdf.com':
                $api_server = 'api4.e2pdf.com';
                break;
            case 'api4.e2pdf.com':
                $api_server = 'api.e2pdf.com';
                break;
            default:
                break;
        }
        return $api_server;
    }

    // set
    public function set($key, $value = false) {
        if (is_array($key)) {
            foreach ($key as $attr => $value) {
                $this->api->$attr = $value;
            }
        } else {
            $this->api->$key = $value;
        }
        return $this;
    }

    public function get($key) {
        return property_exists($this->api, $key) ? $this->api->$key : null;
    }

    // get license
    public function get_license() {
        return get_option('e2pdf_license', false);
    }
}
