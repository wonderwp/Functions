<?php

declare(strict_types=1);

namespace WonderWp\Functions\Tests\Unit;

use PHPUnit\Framework\TestCase;

class TraceTest extends TestCase
{
    public function testTraceReportsTheCallersFileAndLine(): void
    {
        ob_start();
        $line = __LINE__ + 1;
        \WonderWp\Functions\trace('hello');
        $output = ob_get_clean();

        $this->assertStringContainsString(__FILE__, $output);
        $this->assertStringContainsString((string) $line, $output);
    }

    public function testTraceEscapesHighlightedOutput(): void
    {
        ob_start();
        \WonderWp\Functions\trace('<script>alert(1)</script>');
        $output = ob_get_clean();

        $this->assertStringNotContainsString('<script>alert(1)</script>', $output);
    }

    public function testTraceWithNullArgumentPrintsNullMarkup(): void
    {
        ob_start();
        \WonderWp\Functions\trace(null);
        $output = ob_get_clean();

        $this->assertStringContainsString('<code>null</code>', $output);
    }
}
