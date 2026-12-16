<?php
declare(strict_types=1);

/**
 * Domain entity for a comment.
 *
 * Pure data object with no dependencies on DAO, Model, or Controller.
 */
class Domain_Comment
{
    public ?int $id = null;
    public int $page_id = 0;
    public ?int $author_id = null;
    public ?int $parent_id = null;
    public string $content = '';
    public ?string $created_at = null;

    public ?Domain_User $author = null;
    public ?Domain_Comment $parent_comment = null;

    public function __construct(array $data = [])
    {
        foreach ($data as $key => $value) {
            if (property_exists($this, $key)) {
                $this->$key = $value;
            }
        }
    }

    public function hasParent(): bool
    {
        return $this->parent_id !== null;
    }
}