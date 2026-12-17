<?php

declare(strict_types=1);

namespace WonderWp\Functions\Tests\Unit;

use PHPUnit\Framework\TestCase;

class ArrayHelpersTest extends TestCase
{
    public function testArrayMergeRecursiveDistinctAcceptsLiteralArrays(): void
    {
        // array_merge_recursive_distinct() used to take both arguments by reference even though
        // it never needed to mutate either one (D3): a literal array argument fatally errored
        // with "Only variables should be passed by reference".
        $merged = \WonderWp\Functions\array_merge_recursive_distinct(['a' => 1], ['b' => 2]);
        $this->assertSame(['a' => 1, 'b' => 2], $merged);
    }

    public function testArrayMergeRecursiveDistinctStillMergesVariables(): void
    {
        $array1 = ['exclude' => [5], 'kept' => 'x'];
        $array2 = ['exclude' => [7]];
        $merged = \WonderWp\Functions\array_merge_recursive_distinct($array1, $array2);
        $this->assertSame(['exclude' => [7], 'kept' => 'x'], $merged);
    }

    public function testArrayMergeRecursiveDistinctDoesNotMutateCallerArrays(): void
    {
        $array1 = ['a' => 1];
        $array2 = ['b' => 2];
        \WonderWp\Functions\array_merge_recursive_distinct($array1, $array2);
        $this->assertSame(['a' => 1], $array1);
        $this->assertSame(['b' => 2], $array2);
    }
}
