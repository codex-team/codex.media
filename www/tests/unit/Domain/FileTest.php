<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

class FileTest extends TestCase
{
    public function testCreateFileWithDefaults(): void
    {
        $file = new Domain_File();
        
        $this->assertNull($file->id);
        $this->assertEquals('', $file->hash_hex);
        $this->assertEquals('', $file->original_name);
        $this->assertEquals('', $file->mime_type);
        $this->assertEquals(0, $file->size);
    }

    public function testCreateFileWithData(): void
    {
        $data = [
            'id' => 1,
            'hash_hex' => 'abc123',
            'original_name' => 'test.jpg',
            'mime_type' => 'image/jpeg',
            'size' => 1024,
            'user_id' => 42,
        ];

        $file = new Domain_File($data);

        $this->assertEquals(1, $file->id);
        $this->assertEquals('abc123', $file->hash_hex);
        $this->assertEquals('test.jpg', $file->original_name);
        $this->assertEquals('image/jpeg', $file->mime_type);
        $this->assertEquals(1024, $file->size);
        $this->assertEquals(42, $file->user_id);
    }

    public function testGetExtension(): void
    {
        $file = new Domain_File(['original_name' => 'test.jpg']);
        $this->assertEquals('jpg', $file->getExtension());

        $file = new Domain_File(['original_name' => 'document.pdf']);
        $this->assertEquals('pdf', $file->getExtension());

        $file = new Domain_File(['original_name' => 'archive.tar.gz']);
        $this->assertEquals('gz', $file->getExtension());
    }
}