<?php

namespace WonderWp\Functions;

/**
 * Trace an object
 * Easier to read than a normal print_r
 *
 * Example:
 * <code>
 * $mydata = array('field1'=>'val1','field2'=>'val2');
 * trace($mydata);
 * </code>
 *
 */
function trace()
{
    $backtrace = debug_backtrace(); // Get the backtrace of this function : who called it (w/ ancestors)
    $index     = (!empty($backtrace[1]) && $backtrace[1]['function'] == 'trace_modal') ? 1 : 0; // If the first ancestor is trace_modal(), ignore and use the second ancestor
    echo '<div style="font-style: italic;">' . $backtrace[$index]['file'] . ':<span style="color: red;">' . $backtrace[$index]['line'] . '</span></div>'; // Prints the ancestor's filepath and line number before the trace

    $args = func_get_args();
    foreach ($args as $obj) {
        if (is_null($obj)) {
            echo '<code>null</code>';
        } else {
            highlight_string(print_r($obj, true));
        }
    }
}

/**
 *
 * @param array $array1
 * @param array $array2
 *
 * @return array
 */
function array_merge_recursive_distinct(array &$array1, array &$array2)
{
    $merged = $array1;

    foreach ($array2 as $key => &$value) {
        if (is_array($value) && isset ($merged [$key]) && is_array($merged [$key])) {
            $merged[$key] = array_merge_recursive_distinct($merged [$key], $value);
        } else {
            $merged[$key] = $value;
        }
    }

    return $merged;
}

/**
 * array_diff but recursive
 *
 * @param array $aArray1
 * @param array $aArray2
 *
 * @return array
 */
function array_diff_recursive(array $aArray1, array $aArray2)
{
    $aReturn = [];

    foreach ($aArray1 as $mKey => $mValue) {
        if (array_key_exists($mKey, $aArray2)) {
            if (is_array($mValue)) {
                $aRecursiveDiff = array_diff_recursive($mValue, $aArray2[$mKey]);
                if (count($aRecursiveDiff)) {
                    $aReturn[$mKey] = $aRecursiveDiff;
                }
            } else {
                if ($mValue != $aArray2[$mKey]) {
                    $aReturn[$mKey] = $mValue;
                }
            }
        } else {
            $aReturn[$mKey] = $mValue;
        }
    }

    return $aReturn;
}

/**
 * array_filter, but recursive
 *
 * @param array $input
 *
 * @return array
 */
function array_filter_recursive(array $input)
{
    foreach ($input as &$value) {
        if (is_array($value)) {
            $value = array_filter_recursive($value);
        }
    }

    return array_filter($input);
}

/**
 * implode, but recursive
 *
 * @param string $glue
 * @param array  $array
 *
 * @return bool|string
 */
function implode_recursive($glue, array $array)
{
    $ret = '';

    foreach ($array as $item) {
        if (is_array($item)) {
            $ret .= implode_recursive($glue, $item) . $glue;
        } else {
            $ret .= $item . $glue;
        }
    }

    $ret = substr($ret, 0, 0 - strlen($glue));

    return $ret;
}

/**
 * Redirects to $url: with wp_redirect() if headers have not been sent, otherwise with an inline script.
 *
 * - Any host is accepted, like wp_redirect(): this function does NOT use wp_safe_redirect(), because
 *   at least one caller in the Wonderful projects (the "game redirections" plugin) lets an admin
 *   configure a destination URL on a different domain on purpose, and wp_safe_redirect() would
 *   silently fall back to the home URL for that case unless the host is added to
 *   allowed_redirect_hosts. Never pass a URL taken from the request as is: validate it yourself,
 *   or use wp_safe_redirect() / wp_validate_redirect() in the caller when the destination must stay
 *   on this site.
 * - Execution is NOT stopped: call exit right after when the rest of the request must not run.
 * - The script fallback applies the same cleaning as wp_redirect() (wp_sanitize_redirect()),
 *   drops schemes WordPress does not allow (javascript:, data:...) and JSON-encodes the URL.
 *
 * @param string $url
 * @param int    $status HTTP status of the header redirect.
 *
 * @return bool False when nothing was sent.
 */
function redirect($url, $status = 302)
{
    if (!headers_sent()) {
        return wp_redirect($url, $status);
    }

    $location = esc_url_raw(wp_sanitize_redirect((string) apply_filters('wp_redirect', $url, $status)));
    if ($location === '') {
        return false;
    }
    echo '<script>window.location.href = '
        . wp_json_encode($location, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES)
        . ';</script>';

    return true;
}

/**
 * Takes an array of params and builds html attributes with them.
 *
 * Values are escaped for a double-quoted attribute (quotes, &, <, >), after strip_tags() for
 * backward compatibility. Existing entities are not double-encoded, so a value already passed
 * through esc_attr() renders unchanged. Names that are not valid HTML attribute names are dropped.
 * A null value renders a bare attribute (e.g. "required").
 * URLs are NOT validated: pass href/src/action values through esc_url() first.
 *
 * @param array $params
 *
 * @return string
 */
function paramsToHtml(array $params)
{
    $html = '';

    foreach ($params as $key => $val) {
        $key = (string) $key;
        // HTML attribute name: no whitespace, quote, ">", "/", "=" or control character.
        if ($key === '' || !preg_match('/^[^\s"\'>\/=\x00-\x1F\x7F]+$/', $key)) {
            continue;
        }

        if (is_array($val)) {
            $val = implode(' ', array_filter(array_map(static fn ($v) => is_scalar($v) ? (string) $v : '', $val), 'strlen'));
        }
        if (is_object($val)) {
            if (method_exists($val, '__toString')) {
                $val = $val->__toString();
            } else {
                $val = '';
            }
        }

        if (is_null($val)) {
            $html .= " {$key}";
            continue;
        }

        $html .= " {$key}=\"" . htmlspecialchars(strip_tags((string) $val), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false) . "\"";
    }

    return $html;
}

/**
 * Locates and returns plugin file path,
 * either in the theme if the override version exists, or in the plugin directory otherwise
 *
 * $filePath is relative to the plugin root (e.g. "/public/views/list.php") and must come from code.
 * A path with a ".." segment or a null byte is refused (empty string returned), so the result
 * always stays under the plugin root or under the theme override folder "<stylesheet>/plugins/<plugin>/".
 * Never build $filePath from request data, shortcode attributes or post content without a whitelist.
 *
 * @param string $pluginRoot
 * @param string $filePath
 *
 * @return string Empty string when $filePath is refused.
 */
function get_plugin_file($pluginRoot, $filePath)
{
    $filePath = (string) $filePath;
    if (str_contains($filePath, "\0") || preg_match('#(^|[\\\\/])\.\.([\\\\/]|$)#', $filePath)) {
        if (function_exists('_doing_it_wrong')) {
            _doing_it_wrong(__FUNCTION__, 'The file path must stay inside the plugin directory.', '1.0.0');
        }

        return '';
    }

    $frags            = explode(DIRECTORY_SEPARATOR, trim($pluginRoot, DIRECTORY_SEPARATOR));
    $pluginFolderName = end($frags);
    $fileDest         = get_stylesheet_directory() . DIRECTORY_SEPARATOR . 'plugins' . DIRECTORY_SEPARATOR . $pluginFolderName . $filePath;
    if (!file_exists($fileDest)) {
        $fileDest = $pluginRoot . $filePath;
    }

    return $fileDest;
}

/**
 * Includes the file located by get_plugin_file(). Same contract on $filePath.
 *
 * @param string $pluginRoot
 * @param string $filePath
 *
 * @return bool False when the path is refused or the file does not exist.
 */
function include_plugin_file($pluginRoot, $filePath)
{
    $pluginFile = get_plugin_file($pluginRoot, $filePath);
    if ($pluginFile === '' || !is_file($pluginFile)) {
        return false;
    }

    include($pluginFile);

    return true;
}

/**
 * Tells whether the request asks for a partial (ajax) response: "X-Requested-With: XMLHttpRequest"
 * header, or a non-empty "forceajax" query parameter.
 *
 * Both signals are set by the client: never use this for an access, nonce or CSRF decision
 * (a cross-site link or form can add ?forceajax=1). When the markup depends on it, send
 * "Vary: X-Requested-With" (see sendAjaxVaryHeader()) or keep the page out of shared caches.
 * Unrelated to wp_doing_ajax() (admin-ajax.php requests).
 *
 * @return boolean
 */
function isAjax()
{
    return ((isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') || !empty($_GET['forceajax']));
}

/**
 * Sends "Vary: X-Requested-With" so a shared cache (CDN, reverse proxy) keys its entry on that
 * header instead of serving one variant to everyone. Opt-in: isAjax() itself never calls this,
 * since not every page that checks isAjax() is behind a shared cache. Call it from a template
 * whose markup changes based on isAjax(), before any output.
 *
 * @return bool False when headers were already sent (nothing was sent).
 */
function sendAjaxVaryHeader()
{
    if (headers_sent()) {
        return false;
    }

    header('Vary: X-Requested-With', false);

    return true;
}
