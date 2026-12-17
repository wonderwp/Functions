<?php

declare(strict_types=1);

/**
 * Minimal WordPress runtime stubs for Unit tests: get_plugin_file() calls get_stylesheet_directory(),
 * and the FN-003 guard calls _doing_it_wrong() when it refuses a path. Neither is loaded by the
 * host's Composer autoload alone (both are WordPress core pluggable functions).
 */

if (!function_exists('get_stylesheet_directory')) {
    function get_stylesheet_directory()
    {
        return $GLOBALS['wwp_test_stylesheet_directory'] ?? (sys_get_temp_dir() . '/wonderwp-functions-tests/theme');
    }
}

if (!function_exists('_doing_it_wrong')) {
    function _doing_it_wrong($functionName, $message, $version)
    {
        $GLOBALS['wwp_test_doing_it_wrong_calls'][] = [
            'function' => $functionName,
            'message'  => $message,
            'version'  => $version,
        ];
    }
}
