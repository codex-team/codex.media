<?php
declare(strict_types=1);

/**
 * Repository for Domain_Page persistence.
 *
 * Handles all database operations for pages.
 * No business logic, no cross-entity dependencies.
 */
class Repository_PageRepository
{
    private Dao_Pages $dao;

    public function __construct()
    {
        $this->dao = new Dao_Pages();
    }

    public function findById(int $id): ?Domain_Page
    {
        $row = $this->dao->find($id);
        if ($row === null) {
            return null;
        }
        return $this->hydrate($row);
    }

    /**
     * @return Domain_Page[]
     */
    public function findMany(array $ids): array
    {
        if (empty($ids)) {
            return [];
        }
        $rows = $this->dao->find_many('id', $ids);
        return array_map(fn(array $row) => $this->hydrate($row), $rows);
    }

    /**
     * @return Domain_Page[]
     */
    public function findByAuthorId(int $authorId, int $limit = 20, int $offset = 0): array
    {
        $rows = $this->dao->builder()
            ->where('author_id', '=', $authorId)
            ->order_by('created_at', 'DESC')
            ->limit($limit)
            ->offset($offset)
            ->find_all();
        return array_map(fn(array $row) => $this->hydrate($row), $rows);
    }

    /**
     * @return Domain_Page[]
     */
    public function findByParentId(int $parentId): array
    {
        $rows = $this->dao->builder()
            ->where('parent_id', '=', $parentId)
            ->order_by('created_at', 'ASC')
            ->find_all();
        return array_map(fn(array $row) => $this->hydrate($row), $rows);
    }

    /**
     * @return Domain_Page[]
     */
    public function findByType(int $type, int $limit = 20, int $offset = 0): array
    {
        $rows = $this->dao->builder()
            ->where('type', '=', $type)
            ->where('status', '=', Domain_Page::STATUS_ACTIVE)
            ->order_by('created_at', 'DESC')
            ->limit($limit)
            ->offset($offset)
            ->find_all();
        return array_map(fn(array $row) => $this->hydrate($row), $rows);
    }

    public function save(Domain_Page $page): void
    {
        $data = [
            'title' => $page->title,
            'content' => $page->content,
            'cover' => $page->cover,
            'type' => $page->type,
            'status' => $page->status,
            'author_id' => $page->author_id,
            'parent_id' => $page->parent_id,
            'owner_id' => $page->owner_id,
            'is_pinned' => $page->is_pinned ? 1 : 0,
        ];

        if ($page->id === null) {
            $this->dao->insert($data);
            $page->id = (int)$this->dao->lastInsertId();
        } else {
            $this->dao->builder()->where('id', '=', $page->id)->update($data);
        }
    }

    public function delete(int $id): void
    {
        $this->dao->builder()->where('id', '=', $id)->delete();
    }

    /**
     * @return array<string, mixed>
     */
    private function hydrate(array $row): Domain_Page
    {
        return new Domain_Page([
            'id' => (int)$row['id'],
            'title' => (string)$row['title'],
            'content' => (string)$row['content'],
            'cover' => (string)($row['cover'] ?? ''),
            'type' => (int)$row['type'],
            'status' => (int)$row['status'],
            'author_id' => isset($row['author_id']) ? (int)$row['author_id'] : null,
            'parent_id' => isset($row['parent_id']) ? (int)$row['parent_id'] : null,
            'owner_id' => isset($row['owner_id']) ? (int)$row['owner_id'] : null,
            'created_at' => $row['created_at'] ?? null,
            'updated_at' => $row['updated_at'] ?? null,
            'is_pinned' => (bool)($row['is_pinned'] ?? false),
        ]);
    }
}