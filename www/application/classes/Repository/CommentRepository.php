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
    public function findById(int $id): ?Domain_Comment
    {
        $row = Dao_Comments::select()
            ->where('id', '=', $id)
            ->limit(1)
            ->execute();

        if (empty($row)) {
            return null;
        }

        return $this->hydrate($row);
    }

    /**
     * @return Domain_Comment[]
     */
    public function findByPageId(int $pageId, int $limit = 50, int $offset = 0): array
    {
        $query = Dao_Comments::select()
            ->where('page_id', '=', $pageId)
            ->where('is_removed', '=', 0)
            ->order_by('id', 'ASC')
            ->offset($offset);

        if ($limit > 0) {
            $query->limit($limit);
        }

        return $this->hydrateMany($query->execute());
    }

    /**
     * @return Domain_Comment[]
     */
    public function findByUserId(int $userId, int $limit = 50, int $offset = 0): array
    {
        $query = Dao_Comments::select()
            ->where('user_id', '=', $userId)
            ->where('is_removed', '=', 0)
            ->order_by('id', 'DESC')
            ->offset($offset);

        if ($limit > 0) {
            $query->limit($limit);
        }

        return $this->hydrateMany($query->execute());
    }

    /**
     * @return Domain_Comment[]
     */
    public function findSubcomments(int $parentId): array
    {
        $rows = Dao_Comments::select()
            ->where('parent_id', '=', $parentId)
            ->where('is_removed', '=', 0)
            ->order_by('id', 'ASC')
            ->execute();

        return $this->hydrateMany($rows);
    }

    /**
     * Persists the comment. Returns the comment id (new or existing).
     */
    public function save(Domain_Comment $comment): int
    {
        if ($comment->id === null) {
            $insert = Dao_Comments::insert()
                ->set('user_id', $comment->user_id)
                ->set('text', $comment->text)
                ->set('page_id', $comment->page_id)
                ->set('root_id', $comment->root_id)
                ->set('parent_id', $comment->parent_id)
                ->clearcache('comments_page:' . $comment->page_id, ['comments:by:page:' . $comment->page_id]);

            $newId = $insert->execute();

            if (!$newId) {
                throw new RuntimeException('Failed to insert comment');
            }

            $comment->id = (int)$newId;

            // Root comment points to itself
            if ($comment->root_id === 0) {
                Dao_Comments::update()
                    ->where('id', '=', $comment->id)
                    ->set('root_id', $comment->id)
                    ->execute();
            }

            return $comment->id;
        }

        Dao_Comments::update()
            ->where('id', '=', $comment->id)
            ->set('is_removed', $comment->is_removed ? 1 : 0)
            ->clearcache('comments_page:' . $comment->page_id, ['comments:by:page:' . $comment->page_id])
            ->execute();

        return $comment->id;
    }

    public function markRemoved(int $id, int $pageId): void
    {
        Dao_Comments::update()
            ->where('id', '=', $id)
            ->set('is_removed', 1)
            ->clearcache('comments_page:' . $pageId, ['comments:by:page:' . $pageId])
            ->execute();
    }

    private function hydrate(array $row): Domain_Comment
    {
        return new Domain_Comment([
            'id' => (int)$row['id'],
            'page_id' => (int)$row['page_id'],
            'user_id' => (int)($row['user_id'] ?? 0),
            'root_id' => (int)($row['root_id'] ?? 0),
            'parent_id' => (int)($row['parent_id'] ?? 0),
            'text' => (string)($row['text'] ?? ''),
            'is_removed' => (bool)($row['is_removed'] ?? false),
            'dt_create' => $row['dt_create'] ?? null,
        ]);
    }

    /**
     * @return Domain_Comment[]
     */
    private function hydrateMany($rows): array
    {
        $comments = [];

        foreach ($rows ?: [] as $row) {
            $comments[] = $this->hydrate((array)$row);
        }

        return $comments;
    }
}