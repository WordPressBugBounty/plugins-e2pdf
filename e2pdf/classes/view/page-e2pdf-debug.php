<?php
if (!defined('ABSPATH')) {
    die('Access denied.');
}
?>
<div class="wrap <?php echo esc_attr($this->page); ?>">
    <h1><?php esc_html_e('Debug', 'e2pdf') ?></h1>
    <hr class="wp-header-end">
    <?php $this->render('blocks', 'notifications'); ?>
    <h3 class="nav-tab-wrapper wp-clearfix">
        <a href="<?php echo esc_url($this->helper->get_url(array('page' => 'e2pdf-debug'))); ?>" class="nav-tab <?php if (!$this->get->get('action')) { ?>nav-tab-active<?php } ?>"><?php esc_html_e('Debug', 'e2pdf'); ?></a>
        <a href="<?php echo esc_url($this->helper->get_url(array('page' => 'e2pdf-debug', 'action' => 'connections'))); ?>" class="nav-tab <?php if ($this->get->get('action') == 'connections') { ?>nav-tab-active<?php } ?>"><?php esc_html_e('Connections', 'e2pdf'); ?></a>
        <a href="<?php echo esc_url($this->helper->get_url(array('page' => 'e2pdf-debug', 'action' => 'db'))); ?>" class="nav-tab <?php if ($this->get->get('action') == 'db') { ?>nav-tab-active<?php } ?>"><?php esc_html_e('DB', 'e2pdf'); ?></a>
    </h3>
    <div class="wrap">
        <?php if (!$this->get->get('action')) { ?>
            <div class="e2pdf-view-area">
                <ul class="e2pdf-options-list">
                    <li><h2><?php esc_html_e('Maintenance', 'e2pdf') ?></h2></li>
                    <li>
                        <div class="e2pdf-name">
                            <?php esc_html_e('Reinitialize Activation Hooks', 'e2pdf'); ?>:
                        </div><div class="e2pdf-value">
                            <form onsubmit="return confirm('<?php echo esc_js(__('Are you sure want to continue?', 'e2pdf')); ?>');" method="post" action="<?php echo esc_url($this->helper->get_url(array('page' => 'e2pdf-debug'))); ?>">
                                <input type="hidden" name="_wpnonce" value="<?php echo esc_attr(wp_create_nonce('e2pdf_debug')); ?>">
                                <input type="hidden" name="e2pdf_updated" value="1">
                                <input type="submit" name="submit" id="submit" class="button button-primary" value="»">
                            </form>
                        </div>
                    </li>
                    <li>
                        <div class="e2pdf-name">
                            <?php esc_html_e('Download', 'e2pdf'); ?> debug.log:
                        </div><div class="e2pdf-value">
                            <input type="button" class="button button-primary e2pdf-debug-download" value="»">
                        </div>
                    </li>
                </ul>
                <hr>
                <small><?php esc_html_e("* It is strongly RECOMMENDED that you backup your WEBSITE before any of these actions are applied to avoid data loss", 'e2pdf') ?></small>
            </div>
            <ul class="e2pdf-view-area e2pdf-debug-info">
                <li><h2><?php esc_html_e('Common', 'e2pdf') ?></h2></li>
                <li><span class="e2pdf-bold"><?php esc_html_e('Site URL', 'e2pdf') ?>:</span> <?php echo esc_html($this->helper->get_site_url()); ?></li>
                <li><span class="e2pdf-bold"><?php esc_html_e('License Key', 'e2pdf') ?>:</span> <?php $license_key = (string) get_option('e2pdf_license', ''); echo esc_html(strlen($license_key) > 6 ? str_repeat('*', strlen($license_key) - 6) . substr($license_key, -6) : str_repeat('*', strlen($license_key))); ?></li>
                <li><span class="e2pdf-bold"><?php esc_html_e('Plugin Version', 'e2pdf') ?>:</span> <?php echo esc_html($this->helper->get('version')); ?></li>
                <li><span class="e2pdf-bold"><?php esc_html_e('DB Version', 'e2pdf') ?>:</span> <?php echo esc_html(get_option('e2pdf_version')); ?></li>
                <li><span class="e2pdf-bold"><?php esc_html_e('DB Status', 'e2pdf') ?>:</span> <?php if ($this->view->db_status) { ?><span class="e2pdf-color-green">[OK]</span><?php } else { ?><span class="e2pdf-color-red"><?php esc_html_e('[ERROR]', 'e2pdf'); ?></span><?php } ?></li>
                <li><span class="e2pdf-bold"><?php esc_html_e('WP Version', 'e2pdf') ?>:</span> <?php echo esc_html(get_bloginfo('version')); ?></li>
                <li><span class="e2pdf-bold"><?php esc_html_e('Multisite', 'e2pdf') ?>:</span> <?php is_multisite() ? esc_html_e('Yes', 'e2pdf') : esc_html_e('No', 'e2pdf'); ?></span></li>
                <li><span class="e2pdf-bold"><?php esc_html_e('Is Main Site', 'e2pdf') ?>:</span> <?php is_main_site() ? esc_html_e('Yes', 'e2pdf') : esc_html_e('No', 'e2pdf'); ?></span></li>
                <li><h2><?php esc_html_e('Settings', 'e2pdf') ?></h2></li>
                <li><span class="e2pdf-bold"><?php esc_html_e('API Server', 'e2pdf') ?>:</span> <?php echo esc_html($this->view->api->get_api_server()); ?></li>
                <li><span class="e2pdf-bold"><?php esc_html_e('API Version', 'e2pdf') ?>:</span> <?php echo esc_html(apply_filters('e2pdf_api_version', Model_E2pdf_Api::API_VERSION)); ?></li>
                <li><span class="e2pdf-bold"><?php esc_html_e('Verify SSL Certificate', 'e2pdf') ?>:</span> <?php get_option('e2pdf_ssl_verify', '0') ? esc_html_e('Yes', 'e2pdf') : esc_html_e('No', 'e2pdf'); ?></li>
                <li><span class="e2pdf-bold"><?php esc_html_e('API Transfer', 'e2pdf') ?>:</span> <?php echo esc_html(get_option('e2pdf_api_protocol', '0') == '2' ? (version_compare((string) apply_filters('e2pdf_api_version', Model_E2pdf_Api::API_VERSION), '2.01.00', '<') ? 'Raw Encoding' : 'Encrypted Raw Encoding') : (get_option('e2pdf_api_protocol', '0') == '1' ? 'Raw Encoding' : 'Base64 Encoding')); ?></li>
                <li><span class="e2pdf-bold"><?php esc_html_e('API Connection Timeout', 'e2pdf') ?>:</span> <?php echo esc_html(get_option('e2pdf_connection_timeout', '300')); ?></li>
                <li><span class="e2pdf-bold"><?php esc_html_e('PDF Processor', 'e2pdf') ?>:</span> <?php echo esc_html(get_option('e2pdf_processor', '0') ? 'Release Candidate (Debug Mode)' : 'Default (Stable Version)'); ?></li>
                <li><span class="e2pdf-bold"><?php esc_html_e('Font Processor', 'e2pdf') ?>:</span> <?php echo esc_html(get_option('e2pdf_font_processor', '0') ? 'Complex Fonts' : 'Plain Fonts'); ?></li>
                <li><span class="e2pdf-bold"><?php esc_html_e('URL Format', 'e2pdf') ?>:</span> <?php echo esc_html(get_option('e2pdf_url_format', 'auto') == 'siteurl' ? 'WordPress Address (URL)' : (get_option('e2pdf_url_format', 'auto') == 'home' ? 'Site Address (URL)' : 'Auto')); ?></li>
                <li><h2>PHP</h2></li>
                <li><span class="e2pdf-bold">PHP:</span> <?php echo esc_html(phpversion()); ?></li>
                <li><span class="e2pdf-bold">post_max_size:</span> <?php echo esc_html(ini_get('post_max_size')); ?></span></li>
                <li><span class="e2pdf-bold">upload_max_filesize:</span> <?php echo esc_html(ini_get('upload_max_filesize')); ?></span></li>
                <li><span class="e2pdf-bold">memory_limit:</span> <?php echo esc_html(ini_get('memory_limit')); ?></span></li>
                <li><span class="e2pdf-bold">max_execution_time:</span> <?php echo esc_html(ini_get('max_execution_time')); ?></span></li>
                <li><span class="e2pdf-bold">max_input_vars:</span> <?php echo esc_html(ini_get('max_input_vars')); ?></li>
                <li><h2><?php esc_html_e('Folders', 'e2pdf') ?></h2></li>
                <li><span class="e2pdf-bold"><?php esc_html_e('WP Folder', 'e2pdf') ?>:</span></li>
                <li><?php echo esc_html(ABSPATH) ?></li>
                <li><span class="e2pdf-bold"><?php esc_html_e('Upload Folder', 'e2pdf') ?>:</span></li>
                <li><?php echo esc_html($this->helper->get('upload_dir')); ?></li>
                <li><span class="e2pdf-bold"><?php esc_html_e('Plugin Folder', 'e2pdf') ?>:</span></li>
                <li><?php echo esc_html($this->helper->get('plugin_dir')); ?></li>
                <li><span class="e2pdf-bold"><?php esc_html_e('Folders permission', 'e2pdf') ?>:</span></li>
                <li><?php if (is_writable($this->helper->get('tmp_dir'))) { ?>
                        <span class="e2pdf-color-green">[OK]</span>
                    <?php } else { ?>
                        <span class="e2pdf-color-red"><?php esc_html_e('[ERROR]', 'e2pdf'); ?></span>
                    <?php } ?> <?php echo esc_html($this->helper->get('tmp_dir')); ?>
                </li>
                <li><?php if (is_writable($this->helper->get('cache_dir'))) { ?>
                        <span class="e2pdf-color-green">[OK]</span>
                    <?php } else { ?>
                        <span class="e2pdf-color-red"><?php esc_html_e('[ERROR]', 'e2pdf'); ?></span>
                    <?php } ?> <?php echo esc_html($this->helper->get('cache_dir')); ?>
                </li>
                <li><?php if (is_writable($this->helper->get('pdf_dir'))) { ?>
                        <span class="e2pdf-color-green">[OK]</span>
                    <?php } else { ?>
                        <span class="e2pdf-color-red"><?php esc_html_e('[ERROR]', 'e2pdf'); ?></span>
                    <?php } ?> <?php echo esc_html($this->helper->get('pdf_dir')); ?>
                </li>
                <li><?php if (is_writable($this->helper->get('fonts_dir'))) { ?>
                        <span class="e2pdf-color-green">[OK]</span>
                    <?php } else { ?>
                        <span class="e2pdf-color-red"><?php esc_html_e('[ERROR]', 'e2pdf'); ?></span>
                    <?php } ?> <?php echo esc_html($this->helper->get('fonts_dir')); ?>
                </li>
                <li><?php if (is_writable($this->helper->get('tpl_dir'))) { ?>
                        <span class="e2pdf-color-green">[OK]</span>
                    <?php } else { ?>
                        <span class="e2pdf-color-red"><?php esc_html_e('[ERROR]', 'e2pdf'); ?></span>
                    <?php } ?> <?php echo esc_html($this->helper->get('tpl_dir')); ?>
                </li>
                <li><?php if (is_writable($this->helper->get('viewer_dir'))) { ?>
                        <span class="e2pdf-color-green">[OK]</span>
                    <?php } else { ?>
                        <span class="e2pdf-color-red"><?php esc_html_e('[ERROR]', 'e2pdf'); ?></span>
                    <?php } ?> <?php echo esc_html($this->helper->get('viewer_dir')); ?>
                </li>
                <li><?php if (is_writable($this->helper->get('bulk_dir'))) { ?>
                        <span class="e2pdf-color-green">[OK]</span>
                    <?php } else { ?>
                        <span class="e2pdf-color-red"><?php esc_html_e('[ERROR]', 'e2pdf'); ?></span>
                    <?php } ?> <?php echo esc_html($this->helper->get('bulk_dir')); ?>
                </li>
                <li><?php if (is_writable($this->helper->get('wpcf7_dir'))) { ?>
                        <span class="e2pdf-color-green">[OK]</span>
                    <?php } else { ?>
                        <span class="e2pdf-color-red"><?php esc_html_e('[ERROR]', 'e2pdf'); ?></span>
                    <?php } ?> <?php echo esc_html($this->helper->get('wpcf7_dir')); ?>
                </li>
                <li><?php if (is_writable(get_temp_dir())) { ?>
                        <span class="e2pdf-color-green">[OK]</span>
                    <?php } else { ?>
                        <span class="e2pdf-color-red"><?php esc_html_e('[ERROR]', 'e2pdf'); ?></span>
                    <?php } ?> <?php echo esc_html(get_temp_dir()); ?>
                </li>
                <li><h2><?php esc_html_e('PHP Extensions', 'e2pdf') ?></h2></li>
                <li>
                    <?php if (!is_callable('curl_version')) { ?>
                        <span class="e2pdf-color-red"><?php esc_html_e('[ERROR]', 'e2pdf'); ?></span> CURL<br><small>curl_version</small>
                    <?php } elseif (in_array('curl_exec', $this->view->disabled_functions)) { ?>
                        <span class="e2pdf-color-red"><?php esc_html_e('[ERROR]', 'e2pdf'); ?></span> CURL<br><small>curl_exec</small>
                    <?php } else { ?>
                        <span class="e2pdf-color-green">[OK]</span> CURL
                    <?php } ?> 
                </li>
                <li>
                    <?php if (class_exists('XMLReader')) { ?>
                        <span class="e2pdf-color-green">[OK]</span>
                    <?php } else { ?>
                        <span class="e2pdf-color-red"><?php esc_html_e('[ERROR]', 'e2pdf'); ?></span>
                    <?php } ?> XMLReader
                </li>
                <li>
                    <?php if (extension_loaded('simplexml')) { ?>
                        <span class="e2pdf-color-green">[OK]</span>
                    <?php } else { ?>
                        <span class="e2pdf-color-red"><?php esc_html_e('[ERROR]', 'e2pdf'); ?></span>
                    <?php } ?> SimpleXML
                </li>
                <li>
                    <?php if (extension_loaded('libxml')) { ?>
                        <span class="e2pdf-color-green">[OK]</span>
                    <?php } else { ?>
                        <span class="e2pdf-color-red"><?php esc_html_e('[ERROR]', 'e2pdf'); ?></span>
                    <?php } ?> LibXML
                </li>
                <li>
                    <?php if (extension_loaded('Dom')) { ?>
                        <span class="e2pdf-color-green">[OK]</span>
                    <?php } else { ?>
                        <span class="e2pdf-color-red"><?php esc_html_e('[ERROR]', 'e2pdf'); ?></span>
                    <?php } ?> DOM
                </li>
                <li>
                    <?php if (extension_loaded('intl')) { ?>
                        <span class="e2pdf-color-green">[OK]</span>
                    <?php } else { ?>
                        <span class="e2pdf-color-red"><?php esc_html_e('[ERROR]', 'e2pdf'); ?></span>
                    <?php } ?> INTL
                </li>
                <li>
                    <?php if (extension_loaded('zip')) { ?>
                        <span class="e2pdf-color-green">[OK]</span>
                    <?php } else { ?>
                        <span class="e2pdf-color-red"><?php esc_html_e('[ERROR]', 'e2pdf'); ?></span>
                    <?php } ?> ZIP
                </li>
                <li>
                    <?php if (function_exists('openssl_encrypt')) { ?>
                        <span class="e2pdf-color-green">[OK]</span>
                    <?php } else { ?>
                        <span class="e2pdf-color-red"><?php esc_html_e('[ERROR]', 'e2pdf'); ?></span>
                    <?php } ?> OpenSSL
                </li>
                <li>
                    <?php if (function_exists('sodium_crypto_box_seal') || file_exists(ABSPATH . WPINC . '/sodium_compat/autoload.php')) { ?>
                        <span class="e2pdf-color-green">[OK]</span>
                    <?php } else { ?>
                        <span class="e2pdf-color-red"><?php esc_html_e('[ERROR]', 'e2pdf'); ?></span>
                    <?php } ?> Sodium
                </li>
                <li>
                    <?php if (extension_loaded('mbstring')) { ?>
                        <span class="e2pdf-color-green">[OK]</span>
                    <?php } else { ?>
                        <span class="e2pdf-color-red"><?php esc_html_e('[ERROR]', 'e2pdf'); ?></span>
                    <?php } ?> MBString
                </li>
                <li>
                    <?php if (function_exists('iconv')) { ?>
                        <span class="e2pdf-color-green">[OK]</span>
                    <?php } else { ?>
                        <span class="e2pdf-color-red"><?php esc_html_e('[ERROR]', 'e2pdf'); ?></span>
                    <?php } ?> Iconv
                </li>
                <li>
                    <?php if (extension_loaded('gd')) { ?>
                        <span class="e2pdf-color-green">[OK]</span>
                    <?php } else { ?>
                        <span class="e2pdf-color-red"><?php esc_html_e('[ERROR]', 'e2pdf'); ?></span>
                    <?php } ?> GD
                </li>
                <li>
                    <?php if (extension_loaded('fileinfo')) { ?>
                        <span class="e2pdf-color-green">[OK]</span>
                    <?php } else { ?>
                        <span class="e2pdf-color-red"><?php esc_html_e('[ERROR]', 'e2pdf'); ?></span>
                    <?php } ?> Fileinfo
                </li>
                <?php
                if (function_exists('get_locale') && function_exists('get_available_languages')) {
                    $locales = get_available_languages();
                    if (!in_array(get_locale(), $locales)) {
                        array_unshift($locales, get_locale());
                    }
                    ?>
                    <li><h2><?php esc_html_e('Locales', 'e2pdf') ?>:</h2></li>
                    <li><?php echo esc_html(implode(', ', $locales)); ?></span></li>
                    <?php
                }
                ?>
                <?php
                if (function_exists('get_post_types') && function_exists('get_post_type_labels')) {
                    $post_type_objects = get_post_types(array(), 'objects');
                    $post_types = array();
                    foreach ($post_type_objects as $post_type_obj) {
                        $labels = get_post_type_labels($post_type_obj);
                        $post_types[] = $labels->name . ' (' . $post_type_obj->name . ')';
                    }
                    ?>
                    <li><h2><?php esc_html_e('Post Types', 'e2pdf') ?>:</h2></li>
                    <li><?php echo esc_html(implode(', ', $post_types)); ?></span></li>
                    <?php
                }
                ?>
                <?php
                if (function_exists('get_intermediate_image_sizes')) {
                    $image_sizes = get_intermediate_image_sizes();
                    ?>
                    <li><h2><?php esc_html_e('Image Sizes', 'e2pdf') ?>:</h2></li>
                    <li><?php echo esc_html(implode(', ', $image_sizes)); ?></span></li>
                    <?php
                }
                ?>
                <li><h2><?php esc_html_e('Plugins', 'e2pdf') ?>:</h2></li>
                <li>
                    <?php echo esc_html(implode(", ", get_option('active_plugins'))); ?>
                </li>
            </ul>
        <?php } elseif ($this->get->get('action') == 'db') { ?>
            <div class="e2pdf-view-area">
                <ul class="e2pdf-options-list">
                    <li><h2><?php esc_html_e('Maintenance', 'e2pdf') ?></h2></li>
                    <li>
                        <div class="e2pdf-name">
                            <?php esc_html_e('Repair DB', 'e2pdf'); ?>:
                        </div><div class="e2pdf-value">
                            <form onsubmit="return confirm('<?php echo esc_js(__('Are you sure want to continue?', 'e2pdf')); ?>');" method="post" action="<?php echo esc_url($this->helper->get_url(array('page' => 'e2pdf-debug', 'action' => 'db'))); ?>">
                                <input type="hidden" name="_wpnonce" value="<?php echo esc_attr(wp_create_nonce('e2pdf_debug')); ?>">
                                <input type="hidden" name="e2pdf_db_repair" value="1">
                                <input type="submit" name="submit" id="submit" class="button button-primary" value="»">
                            </form>
                        </div>
                    </li>
                    <?php if (!$this->view->db_check_collate) { ?>
                        <li>
                            <div class="e2pdf-name">
                                <?php esc_html_e('Repair DB Collate', 'e2pdf'); ?>:
                            </div><div class="e2pdf-value">
                                <form onsubmit="return confirm('<?php echo esc_js(__('Are you sure want to continue?', 'e2pdf')); ?>');" method="post" action="<?php echo esc_url($this->helper->get_url(array('page' => 'e2pdf-debug', 'action' => 'db'))); ?>">
                                    <input type="hidden" name="_wpnonce" value="<?php echo esc_attr(wp_create_nonce('e2pdf_debug')); ?>">
                                    <input type="hidden" name="e2pdf_db_repair_collate" value="1">
                                    <input type="submit" name="submit" id="submit" class="button button-primary" value="»">
                                </form>
                            </div>
                        </li>
                    <?php } ?>
                    <li>
                        <div class="e2pdf-name">
                            <?php esc_html_e('Reinitialize DB Hooks', 'e2pdf'); ?>:
                        </div><div class="e2pdf-value">
                            <form onsubmit="return confirm('<?php echo esc_js(__('Are you sure want to continue?', 'e2pdf')); ?>');" method="post" action="<?php echo esc_url($this->helper->get_url(array('page' => 'e2pdf-debug', 'action' => 'db'))); ?>">
                                <input type="hidden" name="_wpnonce" value="<?php echo esc_attr(wp_create_nonce('e2pdf_debug')); ?>">
                                <input type="hidden" name="e2pdf_db" value="1">
                                <input type="submit" name="submit" id="submit" class="button button-primary" value="»">
                            </form>
                        </div>
                    </li>
                </ul>
                <hr>
                <small><?php esc_html_e("* It is strongly RECOMMENDED that you backup your DB before any of these actions are applied to avoid data loss", 'e2pdf') ?></small>
            </div>
            <br>
            <div class="e2pdf-view-area">
                <ul>
                    <li><h2><?php esc_html_e('Structure', 'e2pdf') ?></h2></li>
                    <?php foreach ($this->view->db_structure as $table_key => $table) { ?>
                        <li><span class="e2pdf-bold <?php echo esc_attr($table['check'] ? 'e2pdf-color-green' : 'e2pdf-color-red'); ?>"><?php echo esc_html($table_key); ?></span></li>
                        <li style="font-size: 8px;"><span>Table Format: <?php echo esc_html(strtoupper($table['format'])); ?></span></li>
                        <li style="font-size: 8px;"><span>Table Collate: <?php echo esc_html(strtoupper($table['collation'])); ?></span></li>
                        <li>
                            <?php foreach ($table['columns'] as $column_key => $column) { ?>
                                <span class="<?php echo esc_attr(isset($column['check']) && $column['check'] ? 'e2pdf-color-green' : 'e2pdf-color-red'); ?>"><?php echo esc_html($column_key); ?></span>
                            <?php } ?>
                            <br><br>
                        </li>
                    <?php } ?>
                </ul>
            </div>
        <?php } elseif ($this->get->get('action') == 'connections') { ?>
            <div class="e2pdf-view-area">
                <ul>
                    <li><h2><?php esc_html_e('Connections', 'e2pdf') ?></h2></li>
                    <?php if (isset($this->view->connections['self_connection'])) { ?>
                        <li>
                            <?php if (!isset($this->view->connections['self_connection']['error'])) { ?>
                                <span class="e2pdf-color-green">[OK]</span>
                            <?php } else { ?>
                                <span class="e2pdf-color-red"><?php esc_html_e('[ERROR]', 'e2pdf'); ?></span>
                            <?php } ?> <?php esc_html_e('Back-connection', 'e2pdf') ?>
                        </li>
                    <?php } ?>
                    <?php if (isset($this->view->connections['api_connection_upload'])) { ?>
                        <li>
                            <?php if (!isset($this->view->connections['api_connection_upload']['error'])) { ?>
                                <span class="e2pdf-color-green">[OK]</span>
                            <?php } else { ?>
                                <span class="e2pdf-color-red"><?php esc_html_e('[ERROR]', 'e2pdf'); ?></span>
                            <?php } ?> <?php esc_html_e('Upload Speed', 'e2pdf') ?>: <?php echo esc_html($this->view->connections['api_connection_upload']['result']); ?>
                        </li>
                    <?php } ?>
                    <?php if (isset($this->view->connections['api_connection_download'])) { ?>
                        <li>
                            <?php if (!isset($this->view->connections['api_connection_download']['error'])) { ?>
                                <span class="e2pdf-color-green">[OK]</span>
                            <?php } else { ?>
                                <span class="e2pdf-color-red"><?php esc_html_e('[ERROR]', 'e2pdf'); ?></span>
                            <?php } ?> <?php esc_html_e('Download Speed', 'e2pdf') ?>: <?php echo esc_html($this->view->connections['api_connection_download']['result']); ?>
                        </li>
                    <?php } ?>
                </ul>
            </div>
        <?php } ?>
    </div>
</div>
<?php $this->render('blocks', 'debug-panel'); ?>