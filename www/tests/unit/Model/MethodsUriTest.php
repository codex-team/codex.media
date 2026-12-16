<?php
/**
 * Unit tests for Model_Methods::getUriByTitle() — URL slug generation.
 *
 * Characterization tests: Cyrillic transliteration, non-alphanumerics
 * collapsed to single dashes, leading/trailing dashes trimmed.
 */
class MethodsUriTest extends PHPUnit\Framework\TestCase
{
    /**
     * @param string $input
     * @param string $expected
     *
     * @dataProvider uriProvider
     */
    public function testGetUriByTitle($input, $expected)
    {
        $this->assertSame($expected, Model_Methods::getUriByTitle($input));
    }

    public static function uriProvider()
    {
        return [
            'plain latin' => ['Hello World', 'Hello-World'],
            'cyrillic' => ['Привет мир', 'Privet-mir'],
            // Current translit map: Щ => Sch (not Shch)
            'mixed case cyrillic' => ['Щука Жабра', 'Schuka-Zhabra'],
            'soft signs dropped' => ['Семья', 'Semya'],
            // Current translit map: Ъ => "" (dropped, not "y")
            'hard sign dropped' => ['Объект', 'Obekt'],
            'multiple spaces collapse' => ['a   b', 'a-b'],
            'punctuation to dashes' => ['Hello, World!', 'Hello-World'],
            'leading/trailing dashes trimmed' => ['--Hello--', 'Hello'],
            'digits preserved' => ['Top 10 Movies', 'Top-10-Movies'],
            'empty string' => ['', ''],
            'only punctuation' => ['!!!', ''],
            'unicode ya' => ['Юный я', 'Yunyy-ya'],
        ];
    }
}