<?php
declare(strict_types=1);

/**
 * Repository for Domain_Comment persistence.
 *
 * Handles all database operations for comments.
 * No business logic, no cross-entity dependencies.
 */
class Repository_CommentRepository
{
    private Dao_Comments $dao;

    public function __construct()
    {
        $this->dao = new Dao_Comments();
    }

    public function findById(int $id): ?Domain_Comment
    {
        $row = $this->dao->find($id);
        if ($row === null) {
            return null;
        }
        return $this->hydrate($row);
    }

    /**
     * @return Domain_Comment[]
     */
    public function findByPageId(int $pageId, int $limit = 50, int $offset = 0): array
    {
        $rows = $this->dao->builder()
            ->where('page_id', '=', $pageId)
            ->order_by('created_at', 'DESC')
            ->limit($limit)
            ->offset($offset)
            ->find_all();
        return array_map(fn(array $row) => $this->hydrate($row), $rows);
    }

    /**
     * @return Domain_Comment[]
     */
    public function findByAuthorId(int $authorId, int $limit = 50, int $offset = 0): array
    {
        $rows = $this->dao->builder()
            ->where('author_id', '=', $authorId)
            ->order_by('created_at', 'DESC')
            ->limit($limit)
            ->offset($offset)
            ->find_all();
        return array_map(fn(array $row) => $this->hydrate($row), $rows);
    }

    public function save(Domain_Comment $comment): void
    {
        $data = [
            'page_id' => $comment->page_id,
            'author_id' => $comment->author_id,
            'parent_id' => $comment->parent_id,
            'content' => $comment->content,
        ];

        if ($comment->id === null) {
            $this->dao->insert($data);
            $comment->id = (int)$this->dao->lastInsertId();
        } else {
            $this->dao->builder()->where('id', '=', $comment->id)->update($data);
        }
    }

    public function delete(int $id): void
    {
        $this->dao->builder()->where('id', '=', $id)->delete();
    }

    /**
     * @return array<string, mixed>
     */
    private function hydrate(array $row): Domain_Comment
    {
        return new Domain_Comment([
            'id' => (int)$row['id'],
            'page_id' => (int)$row['page_id'],
            'author_id' => isset($row['author_id']) ? (int)$row['author_id'] : null,
            'parent_id' => isset($row['parent_id']) ? (int)$row['parent_id'] : null,
            'content' => (string)$row['content'],
            'created_at' => $row['created_at'] ?? null,
        ]);
    }
}