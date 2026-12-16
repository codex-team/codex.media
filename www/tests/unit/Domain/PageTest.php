<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

class PageTest extends TestCase
{
    public function testCreatePageWithDefaults(): void
    {
        $page = new Domain_Page();
        
        $this->assertNull($page->id);
        $this->assertEquals('', $page->title);
        $this->assertEquals('', $page->content);
        $this->assertEquals(Domain_Page::TYPE_PAGE, $page->type);
        $this->assertEquals(Domain_Page::STATUS_ACTIVE, $page->status);
    }

    public function testCreatePageWithData(): void
    {
        $data = [
            'id' => 1,
            'title' => 'Test Page',
            'content' => '{"blocks":[]}',
            'type' => Domain_Page::TYPE_NEWS,
            'status' => Domain_Page::STATUS_ACTIVE,
            'author_id' => 42,
        ];

        $page = new Domain_Page($data);

        $this->assertEquals(1, $page->id);
        $this->assertEquals('Test Page', $page->title);
        $this->assertEquals(Domain_Page::TYPE_NEWS, $page->type);
        $this->assertEquals(42, $page->author_id);
    }

    public function testIsActive(): void
    {
        $page = new Domain_Page(['status' => Domain_Page::STATUS_ACTIVE]);
        $this->assertTrue($page->isActive());

        $page = new Domain_Page(['status' => Domain_Page::STATUS_DRAFT]);
        $this->assertFalse($page->isActive());
    }

    public function testIsDraft(): void
    {
        $page = new Domain_Page(['status' => Domain_Page::STATUS_DRAFT]);
        $this->assertTrue($page->isDraft());

        $page = new Domain_Page(['status' => Domain_Page::STATUS_ACTIVE]);
        $this->assertFalse($page->isDraft());
    }

    public function testIsRemoved(): void
    {
        $page = new Domain_Page(['status' => Domain_Page::STATUS_REMOVED_PAGE]);
        $this->assertTrue($page->isRemoved());

        $page = new Domain_Page(['status' => Domain_Page::STATUS_ACTIVE]);
        $this->assertFalse($page->isRemoved());
    }

    public function testIsPinned(): void
    {
        $page = new Domain_Page(['is_pinned' => true]);
        $this->assertTrue($page->isPinned());

        $page = new Domain_Page(['is_pinned' => false]);
        $this->assertFalse($page->isPinned());
    }

    public function testGetTypeName(): void
    {
        $page = new Domain_Page(['type' => Domain_Page::TYPE_PAGE]);
        $this->assertEquals('page', $page->getTypeName());

        $page = new Domain_Page(['type' => Domain_Page::TYPE_NEWS]);
        $this->assertEquals('news', $page->getTypeName());

        $page = new Domain_Page(['type' => Domain_Page::TYPE_BLOG]);
        $this->assertEquals('blog', $page->getTypeName());

        $page = new Domain_Page(['type' => Domain_Page::TYPE_EVENT]);
        $this->assertEquals('event', $page->getTypeName());

        $page = new Domain_Page(['type' => Domain_Page::TYPE_COMMUNITY]);
        $this->assertEquals('community', $page->getTypeName());
    }
}