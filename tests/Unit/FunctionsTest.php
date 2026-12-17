<?php

declare(strict_types=1);

namespace WonderWp\Functions\Tests\Unit;

use PHPUnit\Framework\TestCase;

class FunctionsTest extends TestCase
{
    public function testParamsToHtmlWithKeyValShouldReturnCorrectString(): void
    {
        $params = [
            'key1' => 'val1',
        ];
        $markup = \WonderWp\Functions\paramsToHtml($params);
        $this->assertEquals(' key1="val1"', $markup);
    }

    public function testParamsToHtmlWithArrayShouldReturnCorrectString(): void
    {
        $params = [
            'key1' => [
                'val1',
                'val2',
            ],
        ];
        $markup = \WonderWp\Functions\paramsToHtml($params);
        $this->assertEquals(' key1="val1 val2"', $markup);
    }

    public function testParamsToHtmlWithObjectShouldReturnCorrectString(): void
    {
        $val1 = new \stdClass();
        $val1->value = 'test';
        $params = [
            'key1' => $val1,
        ];
        $markup = \WonderWp\Functions\paramsToHtml($params);
        $this->assertEquals(' key1=""', $markup);
    }

    public function testParamsToHtmlWithUnescapedValShouldReturnCorrectString(): void
    {
        $params = [
            'key1' => '<strong>val1</strong>',
        ];
        $markup = \WonderWp\Functions\paramsToHtml($params);
        $this->assertEquals(' key1="val1"', $markup);
    }

    public function testParamsToHtmlEscapesDoubleQuotesInValue(): void
    {
        $params = [
            'placeholder' => 'x" autofocus onfocus="alert(1)',
        ];
        $markup = \WonderWp\Functions\paramsToHtml($params);
        $this->assertEquals(' placeholder="x&quot; autofocus onfocus=&quot;alert(1)"', $markup);
    }

    public function testParamsToHtmlEscapesSingleQuoteInValue(): void
    {
        $params = [
            'title' => "x' y",
        ];
        $markup = \WonderWp\Functions\paramsToHtml($params);
        $this->assertEquals(' title="x&#039; y"', $markup);
    }

    public function testParamsToHtmlDoesNotDoubleEncodeExistingEntities(): void
    {
        $params = [
            'title' => 'a &amp; b',
        ];
        $markup = \WonderWp\Functions\paramsToHtml($params);
        $this->assertEquals(' title="a &amp; b"', $markup);
    }

    public function testParamsToHtmlEscapesJsonValue(): void
    {
        $params = [
            'data-json' => '{"a":"b"}',
        ];
        $markup = \WonderWp\Functions\paramsToHtml($params);
        $this->assertEquals(' data-json="{&quot;a&quot;:&quot;b&quot;}"', $markup);
    }

    public function testParamsToHtmlDropsInvalidAttributeNames(): void
    {
        $params = [
            'x onmouseover=alert(1) y' => 'v',
            'x><script>' => '',
            '@click' => 'open = true',
        ];
        $markup = \WonderWp\Functions\paramsToHtml($params);
        $this->assertEquals(' @click="open = true"', $markup);
    }

    public function testParamsToHtmlWithNestedArrayShouldReturnCorrectStringWithoutWarning(): void
    {
        $params = [
            'class' => ['a', ['b']],
        ];
        $markup = \WonderWp\Functions\paramsToHtml($params);
        $this->assertEquals(' class="a"', $markup);
    }
}
