<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

class SettingsTest extends TestCase
{
    public function testCreateSettingsWithDefaults(): void
    {
        $settings = new Domain_Settings();
        
        $this->assertNull($settings->id);
        $this->assertEquals('', $settings->key);
        $this->assertEquals('', $settings->value);
    }

    public function testCreateSettingsWithData(): void
    {
        $data = [
            'id' => 1,
            'key' => 'site_name',
            'value' => 'Codex Media',
        ];

        $settings = new Domain_Settings($data);

        $this->assertEquals(1, $settings->id);
        $this->assertEquals('site_name', $settings->key);
        $this->assertEquals('Codex Media', $settings->value);
    }
}