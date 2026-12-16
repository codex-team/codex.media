<?php
/**
 * Unit tests for Model_File::getExtension().
 *
 * Characterization tests for the upload fix: getExtension() must return
 * the first extension for a known mime type and an empty string (instead
 * of crashing with a TypeError) for unknown mime types.
 */
class FileExtensionTest extends PHPUnit\Framework\TestCase
{
    /**
     * @param string $mime
     * @param string $expected
     *
     * @dataProvider mimeProvider
     */
    public function testGetExtension($mime, $expected)
    {
        $file = (new ReflectionClass('Model_File'))->newInstanceWithoutConstructor();
        $file->mime = $mime;

        $this->assertSame($expected, $file->getExtension());
    }

    public static function mimeProvider()
    {
        return [
            'png' => ['image/png', 'png'],
            // Kohana's mime map lists 'jpe' first for image/jpeg
            'jpeg' => ['image/jpeg', 'jpe'],
            'gif' => ['image/gif', 'gif'],
            'pdf' => ['application/pdf', 'pdf'],
            // Unknown mime must return empty string, not crash
            'unknown php source' => ['text/x-php', ''],
            'empty mime' => ['', ''],
            'nonsense mime' => ['application/x-nonexistent-12345', ''],
        ];
    }
}