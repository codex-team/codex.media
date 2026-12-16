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
    public int $user_id = 0;
    public int $root_id = 0;
    public int $parent_id = 0;
    public string $text = '';
    public bool $is_removed = false;
    public ?string $dt_create = null;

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
        return $this->parent_id > 0;
    }

    public function isRoot(): bool
    {
        return $this->root_id === $this->id;
    }
}