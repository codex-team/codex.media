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
        $this->assertEquals(0, $comment->user_id);
        $this->assertEquals(0, $comment->root_id);
        $this->assertEquals(0, $comment->parent_id);
        $this->assertEquals('', $comment->text);
        $this->assertFalse($comment->is_removed);
        $this->assertNull($comment->dt_create);
    }

    public function testCreateCommentWithData(): void
    {
        $data = [
            'id' => 1,
            'page_id' => 42,
            'user_id' => 7,
            'root_id' => 1,
            'parent_id' => 5,
            'text' => 'Test comment',
            'is_removed' => false,
            'dt_create' => '2026-01-01 00:00:00',
        ];

        $comment = new Domain_Comment($data);

        $this->assertEquals(1, $comment->id);
        $this->assertEquals(42, $comment->page_id);
        $this->assertEquals(7, $comment->user_id);
        $this->assertEquals(1, $comment->root_id);
        $this->assertEquals(5, $comment->parent_id);
        $this->assertEquals('Test comment', $comment->text);
        $this->assertFalse($comment->is_removed);
        $this->assertEquals('2026-01-01 00:00:00', $comment->dt_create);
    }

    public function testHasParent(): void
    {
        $comment = new Domain_Comment(['parent_id' => 5]);
        $this->assertTrue($comment->hasParent());

        $comment = new Domain_Comment(['parent_id' => 0]);
        $this->assertFalse($comment->hasParent());
    }

    public function testIsRoot(): void
    {
        $comment = new Domain_Comment(['id' => 10, 'root_id' => 10]);
        $this->assertTrue($comment->isRoot());

        $comment = new Domain_Comment(['id' => 11, 'root_id' => 10]);
        $this->assertFalse($comment->isRoot());
    }

    public function testAuthorAndParentCommentRelations(): void
    {
        $author = new Domain_User(['id' => 7, 'name' => 'Author']);
        $parent = new Domain_Comment(['id' => 5, 'text' => 'Parent']);
        $comment = new Domain_Comment([
            'id' => 6,
            'parent_id' => 5,
            'author' => $author,
            'parent_comment' => $parent,
        ]);

        $this->assertNotNull($comment->author);
        $this->assertEquals('Author', $comment->author->name);
        $this->assertNotNull($comment->parent_comment);
        $this->assertEquals(5, $comment->parent_comment->id);
    }
}