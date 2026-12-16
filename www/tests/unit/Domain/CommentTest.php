<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

class CommentTest extends TestCase
{
    public function testCreateCommentWithDefaults(): void
    {
        $comment = new Domain_Comment();
        
        $this->assertNull($comment->id);
        $this->assertEquals(0, $comment->page_id);
        $this->assertNull($comment->author_id);
        $this->assertNull($comment->parent_id);
        $this->assertEquals('', $comment->content);
    }

    public function testCreateCommentWithData(): void
    {
        $data = [
            'id' => 1,
            'page_id' => 42,
            'author_id' => 7,
            'parent_id' => 5,
            'content' => 'Test comment',
        ];

        $comment = new Domain_Comment($data);

        $this->assertEquals(1, $comment->id);
        $this->assertEquals(42, $comment->page_id);
        $this->assertEquals(7, $comment->author_id);
        $this->assertEquals(5, $comment->parent_id);
        $this->assertEquals('Test comment', $comment->content);
    }

    public function testHasParent(): void
    {
        $comment = new Domain_Comment(['parent_id' => 5]);
        $this->assertTrue($comment->hasParent());

        $comment = new Domain_Comment(['parent_id' => null]);
        $this->assertFalse($comment->hasParent());
    }
}