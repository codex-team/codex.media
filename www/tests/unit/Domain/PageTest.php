<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

class PageTest extends TestCase
{
    public function testConstantsMatchModelPage(): void
    {
        // Domain constants MUST stay in sync with Model_Page (DB column values)
        $this->assertSame(Model_Page::PAGE, Domain_Page::TYPE_PAGE);
        $this->assertSame(Model_Page::BLOG, Domain_Page::TYPE_BLOG);
        $this->assertSame(Model_Page::NEWS, Domain_Page::TYPE_NEWS);
        $this->assertSame(Model_Page::COMMUNITY, Domain_Page::TYPE_COMMUNITY);
        $this->assertSame(Model_Page::EVENT, Domain_Page::TYPE_EVENT);

        $this->assertSame(Model_Page::STATUS_SHOWING_PAGE, Domain_Page::STATUS_SHOWING);
        $this->assertSame(Model_Page::STATUS_HIDDEN_PAGE, Domain_Page::STATUS_HIDDEN);
        $this->assertSame(Model_Page::STATUS_REMOVED_PAGE, Domain_Page::STATUS_REMOVED);
    }

    public function testCreatePageWithDefaults(): void
    {
        $page = new Domain_Page();

        $this->assertNull($page->id);
        $this->assertEquals('', $page->title);
        $this->assertEquals('', $page->content);
        $this->assertEquals(Domain_Page::TYPE_PAGE, $page->type);
        $this->assertEquals(Domain_Page::STATUS_SHOWING, $page->status);
    }

    public function testCreatePageWithData(): void
    {
        $data = [
            'id' => 1,
            'title' => 'Test Page',
            'content' => '{"blocks":[]}',
            'type' => Domain_Page::TYPE_NEWS,
            'status' => Domain_Page::STATUS_SHOWING,
            'author_id' => 42,
        ];

        $page = new Domain_Page($data);

        $this->assertEquals(1, $page->id);
        $this->assertEquals('Test Page', $page->title);
        $this->assertEquals(Domain_Page::TYPE_NEWS, $page->type);
        $this->assertEquals(42, $page->author_id);
    }

    public function testIsShowing(): void
    {
        $page = new Domain_Page(['status' => Domain_Page::STATUS_SHOWING]);
        $this->assertTrue($page->isShowing());

        $page = new Domain_Page(['status' => Domain_Page::STATUS_HIDDEN]);
        $this->assertFalse($page->isShowing());
    }

    public function testIsHidden(): void
    {
        $page = new Domain_Page(['status' => Domain_Page::STATUS_HIDDEN]);
        $this->assertTrue($page->isHidden());

        $page = new Domain_Page(['status' => Domain_Page::STATUS_SHOWING]);
        $this->assertFalse($page->isHidden());
    }

    public function testIsRemoved(): void
    {
        $page = new Domain_Page(['status' => Domain_Page::STATUS_REMOVED]);
        $this->assertTrue($page->isRemoved());

        $page = new Domain_Page(['status' => Domain_Page::STATUS_SHOWING]);
        $this->assertFalse($page->isRemoved());
    }

    public function testIsPinned(): void
    {
        $page = new Domain_Page(['dt_pin' => '2024-01-01 00:00:00']);
        $this->assertTrue($page->isPinned());

        $page = new Domain_Page(['dt_pin' => null]);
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