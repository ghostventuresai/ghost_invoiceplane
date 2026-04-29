<?php

/**
 * PHPUnit Bootstrap File
 * 
 * This file sets up the testing environment for InvoicePlane.
 */

// Define constants required by CodeIgniter
if ( ! defined('BASEPATH')) {
    define('BASEPATH', __DIR__ . '/../');
}
if ( ! defined('APPPATH')) {
    define('APPPATH', __DIR__ . '/../application/');
}
if ( ! defined('ENVIRONMENT')) {
    define('ENVIRONMENT', 'testing');
}

// Load Composer autoloader
require_once __DIR__ . '/../vendor/autoload.php';

// Load ipconfig if it exists
if (file_exists(__DIR__ . '/../ipconfig.php')) {
    require_once __DIR__ . '/../ipconfig.php';
}

// Define required constants that would normally be in ipconfig
if ( ! defined('CUSTOM_TEMPLATES_FOLDER')) {
    define('CUSTOM_TEMPLATES_FOLDER', '');
}

// Mock CodeIgniter functions that are needed for testing
if ( ! function_exists('get_instance')) {
    function &get_instance()
    {
        static $CI;
        if ( ! isset($CI)) {
            $CI = new stdClass();
            $CI->load = new class {
                public function helper($helper) {}
                public function model($model) {}
                public function view($view, $data = [], $return = false) {
                    return $return ? '' : null;
                }
            };
            $CI->config = new class {
                public function item($item) {
                    return null;
                }
            };
        }
        return $CI;
    }
}

if ( ! function_exists('log_message')) {
    function log_message($level, $message)
    {
        // Mock logging function for tests
        return true;
    }
}

if ( ! function_exists('show_404')) {
    function show_404()
    {
        throw new RuntimeException('404 Not Found');
    }
}

if ( ! function_exists('trans')) {
    function trans($key)
    {
        // Mock translation function
        return $key;
    }
}

if ( ! function_exists('get_setting')) {
    function get_setting($key)
    {
        // Mock settings function - return default template name
        if ($key === 'pdf_invoice_template' || $key === 'pdf_quote_template') {
            return 'InvoicePlane';
        }
        return null;
    }
}

// Load the models that define template constants
require_once APPPATH . 'modules/invoices/models/Mdl_templates.php';

// Load helper files needed for tests
require_once APPPATH . 'helpers/security_helper.php';
require_once APPPATH . 'helpers/file_security_helper.php';
require_once APPPATH . 'helpers/template_helper.php';
require_once APPPATH . 'helpers/e-invoice_helper.php';
