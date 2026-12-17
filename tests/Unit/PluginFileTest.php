<?php

declare(strict_types=1);

namespace WonderWp\Functions\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PluginFileTest extends TestCase
{
    private string $pluginRoot;
    private string $themeDirectory;

    protected function setUp(): void
    {
        $base = sys_get_temp_dir() . '/wonderwp-functions-tests-' . bin2hex(random_bytes(4));
        $this->pluginRoot = $base . '/plugins/my-plugin';
        $this->themeDirectory = $base . '/theme';

        mkdir($this->pluginRoot . '/public/views/cards', 0777, true);
        file_put_contents($this->pluginRoot . '/public/views/list.php', '<?php echo "IN-PLUGIN";');
        file_put_contents($base . '/outside.php', '<?php echo "OUTSIDE";');

        $GLOBALS['wwp_test_stylesheet_directory'] = $this->themeDirectory;
        $GLOBALS['wwp_test_doing_it_wrong_calls'] = [];
    }

    protected function tearDown(): void
    {
        unset($GLOBALS['wwp_test_stylesheet_directory'], $GLOBALS['wwp_test_doing_it_wrong_calls']);
    }

    public function testGetPluginFileReturnsPathUnderPluginRootForOrdinaryPath(): void
    {
        $result = \WonderWp\Functions\get_plugin_file($this->pluginRoot, '/public/views/list.php');
        $this->assertSame($this->pluginRoot . '/public/views/list.php', $result);
    }

    #[DataProvider('traversalPathProvider')]
    public function testGetPluginFileRefusesPathTraversal(string $filePath): void
    {
        $result = \WonderWp\Functions\get_plugin_file($this->pluginRoot, $filePath);
        $this->assertSame('', $result);
        $this->assertNotEmpty($GLOBALS['wwp_test_doing_it_wrong_calls'], 'expected _doing_it_wrong() to be called');
    }

    public static function traversalPathProvider(): array
    {
        return [
            'parent directory' => ['/../../outside.php'],
            'mixed separators' => ['/public\\..\\..\\outside.php'],
            'null byte' => ["/list.php\0"],
        ];
    }

    public function testGetPluginFileKeepsNonSegmentDoubleDot(): void
    {
        // ".." that is not its own path segment is not a traversal attempt.
        $result = \WonderWp\Functions\get_plugin_file($this->pluginRoot, '/public/views/..config.php');
        $this->assertSame($this->pluginRoot . '/public/views/..config.php', $result);
    }

    public function testGetPluginFilePrefersThemeOverride(): void
    {
        mkdir($this->themeDirectory . '/plugins/my-plugin/public/views', 0777, true);
        file_put_contents($this->themeDirectory . '/plugins/my-plugin/public/views/list.php', '<?php echo "IN-THEME";');

        $result = \WonderWp\Functions\get_plugin_file($this->pluginRoot, '/public/views/list.php');
        $this->assertSame($this->themeDirectory . '/plugins/my-plugin/public/views/list.php', $result);
    }

    public function testIncludePluginFileRefusesPathTraversalAndPrintsNothing(): void
    {
        ob_start();
        $result = \WonderWp\Functions\include_plugin_file($this->pluginRoot, '/../../outside.php');
        $output = ob_get_clean();

        $this->assertFalse($result);
        $this->assertSame('', $output);
    }

    public function testIncludePluginFileIncludesTheResolvedFile(): void
    {
        ob_start();
        $result = \WonderWp\Functions\include_plugin_file($this->pluginRoot, '/public/views/list.php');
        $output = ob_get_clean();

        $this->assertTrue($result);
        $this->assertSame('IN-PLUGIN', $output);
    }
}
