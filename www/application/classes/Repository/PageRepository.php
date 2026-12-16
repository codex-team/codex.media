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
    public function findById(int $id): ?Domain_Page
    {
        $row = Dao_Pages::select()
            ->where('id', '=', $id)
            ->limit(1)
            ->execute();

        if (empty($row)) {
            return null;
        }

        return $this->hydrate($row);
    }

    /**
     * @param int[] $ids
     *
     * @return Domain_Page[]
     */
    public function findMany(array $ids): array
    {
        if (empty($ids)) {
            return [];
        }

        $rows = Dao_Pages::select()
            ->where_in('id', $ids)
            ->execute();

        return $this->hydrateMany($rows);
    }

    /**
     * @return Domain_Page[]
     */
    public function findByAuthorId(int $authorId, int $limit = 20, int $offset = 0): array
    {
        $query = Dao_Pages::select()
            ->where('author', '=', $authorId)
            ->where('status', '=', Domain_Page::STATUS_SHOWING)
            ->order_by('id', 'DESC')
            ->offset($offset);

        if ($limit > 0) {
            $query->limit($limit);
        }

        return $this->hydrateMany($query->execute());
    }

    /**
     * @return Domain_Page[]
     */
    public function findByParentId(int $parentId): array
    {
        $rows = Dao_Pages::select()
            ->where('id_parent', '=', $parentId)
            ->where('status', '=', Domain_Page::STATUS_SHOWING)
            ->order_by('id', 'ASC')
            ->execute();

        return $this->hydrateMany($rows);
    }

    /**
     * @return Domain_Page[]
     */
    public function findByType(int $type, int $limit = 20, int $offset = 0): array
    {
        $query = Dao_Pages::select()
            ->where('type', '=', $type)
            ->where('status', '=', Domain_Page::STATUS_SHOWING)
            ->order_by('id', 'DESC')
            ->offset($offset);

        if ($limit > 0) {
            $query->limit($limit);
        }

        return $this->hydrateMany($query->execute());
    }

    /**
     * Persists the page. Returns the page id (new or existing).
     */
    public function save(Domain_Page $page): int
    {
        if ($page->id === null) {
            $insert = Dao_Pages::insert()
                ->set('author', (int)$page->author_id)
                ->set('id_parent', (int)($page->parent_id ?? 0))
                ->set('title', $page->title)
                ->set('content', $page->content)
                ->set('cover', $page->cover)
                ->set('rich_view', $page->rich_view ? 1 : 0)
                ->set('dt_pin', $page->dt_pin)
                ->set('type', $page->type);

            $newId = $insert->execute();

            if (!$newId) {
                throw new RuntimeException('Failed to insert page');
            }

            $page->id = (int)$newId;

            return $page->id;
        }

        Dao_Pages::update()
            ->where('id', '=', $page->id)
            ->set('status', $page->status)
            ->set('id_parent', (int)($page->parent_id ?? 0))
            ->set('title', $page->title)
            ->set('cover', $page->cover)
            ->set('content', $page->content)
            ->set('rich_view', $page->rich_view ? 1 : 0)
            ->set('dt_pin', $page->dt_pin)
            ->set('type', $page->type)
            ->clearcache('page:' . $page->id)
            ->execute();

        return $page->id;
    }

    public function delete(int $id): void
    {
        Dao_Pages::delete()
            ->where('id', '=', $id)
            ->clearcache('page:' . $id)
            ->execute();
    }

    private function hydrate(array $row): Domain_Page
    {
        return new Domain_Page([
            'id' => (int)$row['id'],
            'title' => (string)$row['title'],
            'content' => (string)($row['content'] ?? ''),
            'cover' => $row['cover'] ?? null,
            'type' => (int)($row['type'] ?? Domain_Page::TYPE_PAGE),
            'status' => (int)($row['status'] ?? Domain_Page::STATUS_SHOWING),
            'author_id' => isset($row['author']) ? (int)$row['author'] : null,
            'parent_id' => isset($row['id_parent']) ? (int)$row['id_parent'] : null,
            'date' => $row['date'] ?? null,
            'dt_pin' => $row['dt_pin'] ?? null,
            'rich_view' => (bool)($row['rich_view'] ?? false),
        ]);
    }

    /**
     * @return Domain_Page[]
     */
    private function hydrateMany($rows): array
    {
        $pages = [];

        foreach ($rows ?: [] as $row) {
            $pages[] = $this->hydrate((array)$row);
        }

        return $pages;
    }
}