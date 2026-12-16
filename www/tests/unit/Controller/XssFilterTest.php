<?php
/**
 * Unit tests for Controller_Base_preDispatch::XSSfilter().
 *
 * Characterization tests for the XSS/spam filter applied to $_POST/$_GET
 * in before(). The controller is instantiated without its constructor
 * (newInstanceWithoutConstructor) because XSSfilter() only touches
 * superglobals and static helpers.
 */
class XssFilterTest extends PHPUnit\Framework\TestCase
{
    /** @var Controller_Base_preDispatch */
    private $controller;

    /** @var array backups of superglobals */
    private $postBackup;
    private $getBackup;

    protected function setUp(): void
    {
        $this->controller = (new ReflectionClass('Controller_Base_preDispatch'))
            ->newInstanceWithoutConstructor();

        $this->postBackup = $_POST;
        $this->getBackup = $_GET;
    }

    protected function tearDown(): void
    {
        $_POST = $this->postBackup;
        $_GET = $this->getBackup;
    }

    public function testPoisonStringIsRemovedFromPost()
    {
        $_POST = ['title' => 'Hello ' . Controller_Base_preDispatch::XSS_POISON . ' world'];

        $this->controller->XSSfilter();

        $this->assertSame('', $_POST['title']);
    }

    public function testPoisonStringIsRemovedFromGet()
    {
        $_GET = ['q' => 'spam ' . Controller_Base_preDispatch::XSS_POISON];

        $this->controller->XSSfilter();

        $this->assertSame('', $_GET['q']);
    }

    public function testScriptTagsAreNeutralizedInPost()
    {
        $_POST = ['title' => '<script>alert(1)</script>'];

        $this->controller->XSSfilter();

        $this->assertStringNotContainsString('<script>', $_POST['title']);
    }

    public function testScriptTagsAreNeutralizedInGet()
    {
        $_GET = ['q' => '<script>alert(1)</script>'];

        $this->controller->XSSfilter();

        $this->assertStringNotContainsString('<script>', $_GET['q']);
    }

    public function testExceptionKeysKeepHtmlTags()
    {
        // long_desc is in the strip_tags allowlist — allowed tags survive
        $_POST = ['long_desc' => '<p>Text</p><script>alert(1)</script>'];

        $this->controller->XSSfilter();

        $this->assertStringContainsString('<p>', $_POST['long_desc']);
        $this->assertStringNotContainsString('<script>', $_POST['long_desc']);
    }

    public function testCodexEditorContentKeyIsUntouched()
    {
        // 'content' is in exceptionsForCodexEditor — filter must not modify it
        $_POST = ['content' => '<script>alert(1)</script>'];

        $this->controller->XSSfilter();

        $this->assertSame('<script>alert(1)</script>', $_POST['content']);
    }

    public function testNestedArraysAreSanitized()
    {
        $_POST = ['filter' => ['tags' => ['<b>ok</b>', 'plain']]];

        $this->controller->XSSfilter();

        $this->assertIsArray($_POST['filter']);
        $this->assertArrayHasKey('tags', $_POST['filter']);
        $this->assertStringNotContainsString('<script>', implode(',', $_POST['filter']['tags']));
    }

    public function testDeeplyNestedArraysAreTruncated()
    {
        // Build an array nested deeper than XSS_MAX_DEPTH
        $deep = 'leaf';
        for ($i = 0; $i < Controller_Base_preDispatch::XSS_MAX_DEPTH + 5; $i++) {
            $deep = ['n' => $deep];
        }
        $_POST = ['deep' => $deep];

        $this->controller->XSSfilter();

        // Walk down: at some point the recursion returns [] and 'n' disappears
        $node = $_POST['deep'];
        $truncated = false;
        while (is_array($node)) {
            if (!isset($node['n'])) {
                $truncated = true;
                break;
            }
            $node = $node['n'];
        }

        $this->assertTrue($truncated, 'deeply nested arrays must be truncated at XSS_MAX_DEPTH');
    }

    public function testScalarValuesAreCastAndPreserved()
    {
        $_POST = ['page' => 2, 'flag' => true];

        $this->controller->XSSfilter();

        $this->assertSame('2', $_POST['page']);
    }
}