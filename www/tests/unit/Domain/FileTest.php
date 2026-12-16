<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

class FileTest extends TestCase
{
    public function testConstantsMatchModelFile(): void
    {
        // Domain constants MUST stay in sync with Model_File (files.type values)
        $this->assertSame(Model_File::EDITOR_IMAGE, Domain_File::EDITOR_IMAGE);
        $this->assertSame(Model_File::EDITOR_FILE, Domain_File::EDITOR_FILE);
        $this->assertSame(Model_File::USER_PHOTO, Domain_File::USER_PHOTO);
        $this->assertSame(Model_File::BRANDING, Domain_File::BRANDING);
        $this->assertSame(Model_File::PAGE_COVER, Domain_File::PAGE_COVER);
        $this->assertSame(Model_File::EDITOR_PERSONALITY, Domain_File::EDITOR_PERSONALITY);
        $this->assertSame(Model_File::SITE_LOGO, Domain_File::SITE_LOGO);
    }

    public function testCreateFileWithDefaults(): void
    {
        $file = new Domain_File();

        $this->assertNull($file->id);
        $this->assertEquals('', $file->filename);
        $this->assertEquals('', $file->title);
        $this->assertEquals(0, $file->author);
        $this->assertEquals(0.0, $file->size);
        $this->assertEquals('', $file->extension);
        $this->assertNull($file->mime);
        $this->assertEquals(0, $file->type);
        $this->assertNull($file->target);
        $this->assertFalse($file->is_removed);
        $this->assertEquals(0, $file->status);
        $this->assertNull($file->file_hash);
        $this->assertNull($file->date);
    }

    public function testCreateFileWithData(): void
    {
        $hash = random_bytes(16);
        $data = [
            'id' => 1,
            'filename' => 'test.jpg',
            'title' => 'Test image',
            'author' => 42,
            'size' => 1024.0,
            'extension' => 'jpg',
            'mime' => 'image/jpeg',
            'type' => Domain_File::EDITOR_IMAGE,
            'target' => 7,
            'file_hash' => $hash,
            'date' => '2026-01-01 00:00:00',
        ];

        $file = new Domain_File($data);

        $this->assertEquals(1, $file->id);
        $this->assertEquals('test.jpg', $file->filename);
        $this->assertEquals('Test image', $file->title);
        $this->assertEquals(42, $file->author);
        $this->assertEquals(1024.0, $file->size);
        $this->assertEquals('jpg', $file->extension);
        $this->assertEquals('image/jpeg', $file->mime);
        $this->assertEquals(Domain_File::EDITOR_IMAGE, $file->type);
        $this->assertEquals(7, $file->target);
        $this->assertSame($hash, $file->file_hash);
        $this->assertEquals('2026-01-01 00:00:00', $file->date);
    }

    public function testGetHashHex(): void
    {
        $file = new Domain_File(['file_hash' => hex2bin('00112233445566778899aabbccddeeff')]);
        $this->assertEquals('00112233445566778899aabbccddeeff', $file->getHashHex());

        $file = new Domain_File();
        $this->assertEquals('', $file->getHashHex());
    }
}