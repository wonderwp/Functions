<?php

declare(strict_types=1);

namespace WonderWp\Functions\Tests\Unit;

use PHPUnit\Framework\TestCase;

class AjaxTest extends TestCase
{
    private ?string $originalRequestedWith;
    private mixed $originalForceAjax;

    protected function setUp(): void
    {
        $this->originalRequestedWith = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? null;
        $this->originalForceAjax = $_GET['forceajax'] ?? null;
        unset($_SERVER['HTTP_X_REQUESTED_WITH'], $_GET['forceajax']);
    }

    protected function tearDown(): void
    {
        if ($this->originalRequestedWith === null) {
            unset($_SERVER['HTTP_X_REQUESTED_WITH']);
        } else {
            $_SERVER['HTTP_X_REQUESTED_WITH'] = $this->originalRequestedWith;
        }
        if ($this->originalForceAjax === null) {
            unset($_GET['forceajax']);
        } else {
            $_GET['forceajax'] = $this->originalForceAjax;
        }
    }

    public function testIsAjaxWithNoSignalReturnsFalse(): void
    {
        $this->assertFalse(\WonderWp\Functions\isAjax());
    }

    public function testIsAjaxWithForceAjaxQueryParamReturnsTrue(): void
    {
        $_GET['forceajax'] = '1';
        $this->assertTrue(\WonderWp\Functions\isAjax());
    }

    public function testIsAjaxWithRequestedWithHeaderReturnsTrue(): void
    {
        $_SERVER['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
        $this->assertTrue(\WonderWp\Functions\isAjax());
    }

    public function testSendAjaxVaryHeaderReturnsTrueBeforeAnyOutput(): void
    {
        $this->assertFalse(headers_sent());
        $this->assertTrue(\WonderWp\Functions\sendAjaxVaryHeader());
    }

    // The "headers already sent, return false without calling header()" branch is not covered
    // here: PHPUnit wraps every test in its own output buffer to capture it, so an echo() inside
    // a test never actually flips the real headers_sent() state (verified: it stays false even
    // right after echo). That guard is a single `if (headers_sent())`, exercised for real by
    // redirect()'s own "headers already sent" branch in tests/Integration/smoke-redirect.php.
}
