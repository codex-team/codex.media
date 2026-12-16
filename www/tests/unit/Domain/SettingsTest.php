<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

class SettingsTest extends TestCase
{
    public function testCreateSettingsWithDefaults(): void
    {
        $settings = new Domain_Settings();

        // The `settings` table has no id column; `name` is the primary key
        $this->assertEquals('', $settings->name);
        $this->assertEquals('', $settings->value);
        $this->assertNull($settings->label);
    }

    public function testCreateSettingsWithData(): void
    {
        $data = [
            'name' => 'site_name',
            'value' => 'Codex Media',
            'label' => 'Site name',
        ];

        $settings = new Domain_Settings($data);

        $this->assertEquals('site_name', $settings->name);
        $this->assertEquals('Codex Media', $settings->value);
        $this->assertEquals('Site name', $settings->label);
    }

    public function testIgnoresUnknownFields(): void
    {
        $settings = new Domain_Settings(['name' => 'a', 'nonexistent' => 'x']);

        $this->assertEquals('a', $settings->name);
        $this->assertFalse(property_exists($settings, 'nonexistent'));
    }
}