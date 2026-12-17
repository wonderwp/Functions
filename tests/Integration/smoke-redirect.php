<?php
/**
 * Integration smoke for redirect()'s "headers already sent" fallback, against real WordPress
 * (wp_sanitize_redirect(), esc_url_raw(), the "wp_redirect" filter). A Unit test with stubs for
 * those functions would hide exactly the behaviour this finding (FN-002) is about.
 *
 *   wp eval-file vendor/wonderwp/functions/tests/Integration/smoke-redirect.php
 *   ddev wp eval-file vendor/wonderwp/functions/tests/Integration/smoke-redirect.php
 */

if (!defined('ABSPATH')) {
    fwrite(STDERR, "WordPress is not loaded. Run via WP-CLI from a project that requires wonderwp/functions.\n");
    exit(1);
}

$autoloadCandidates = [
    dirname(__DIR__, 4) . '/autoload.php',
    dirname(__DIR__, 2) . '/vendor/autoload.php',
];
foreach ($autoloadCandidates as $autoload) {
    if (is_file($autoload)) {
        require_once $autoload;
        break;
    }
}

if (!function_exists('WonderWp\\Functions\\redirect')) {
    fwrite(STDERR, "wonderwp/functions is not autoloadable from this WordPress project.\n");
    exit(1);
}

$failed = 0;
$passed = 0;

$assert = static function (bool $ok, string $label, mixed $detail = null) use (&$failed, &$passed): void {
    if ($ok) {
        $passed++;
        fwrite(STDOUT, "  PASS  $label\n");
        return;
    }
    $failed++;
    $extra = $detail !== null ? ' | ' . (is_string($detail) ? $detail : wp_json_encode($detail)) : '';
    fwrite(STDERR, "  FAIL  $label$extra\n");
};

fwrite(STDOUT, "=== redirect() Integration smoke (headers-already-sent fallback) ===\n");

// The "headers already sent" branch is the one this smoke test exercises. In the CLI SAPI,
// output_buffering is off, so one byte of real output flips headers_sent() to true, with no
// real HTTP header involved (an empty echo('') does not count: it must be non-empty).
echo "\n";
$assert(headers_sent() === true, 'headers_sent() is true after one byte of CLI output');

if ($failed > 0) {
    fwrite(STDOUT, "\n=== result: $passed passed, $failed failed (cannot continue without headers_sent) ===\n");
    exit(1);
}

ob_start();
$returnValue = \WonderWp\Functions\redirect('https://example.test/familles/?zone=x"</script><script>alert(document.domain)</script>');
$output = ob_get_clean();
$assert(!str_contains($output, '</script><script>'), 'script-breakout payload does not close/reopen <script>', $output);
$assert(!str_contains($output, 'x"'), 'raw quote from the payload is not left in the script body', $output);
$assert($returnValue === true, 'redirect() returns true when something was written');

ob_start();
$returnValue = \WonderWp\Functions\redirect('javascript:alert(document.cookie)');
$output = ob_get_clean();
$assert($returnValue === false, 'javascript: URL is refused, redirect() returns false');
$assert($output === '', 'javascript: URL writes nothing', $output);

ob_start();
$returnValue = \WonderWp\Functions\redirect('/404";alert(1);//');
$output = ob_get_clean();
$assert(!str_contains($output, '";alert(1)'), 'quote+semicolon breakout is neutralised', $output);
$assert($returnValue === true, 'redirect() returns true for the cleaned /404 URL');

fwrite(STDOUT, "\n=== result: $passed passed, $failed failed ===\n");

if ($failed > 0) {
    exit(1);
}

fwrite(STDOUT, "OK wonderwp/functions Integration smoke-redirect\n");
