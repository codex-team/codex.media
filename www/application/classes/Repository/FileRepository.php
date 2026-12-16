<?php
declare(strict_types=1);

/**
 * Repository for Domain_File persistence.
 *
 * Handles all database operations for files.
 * No business logic, no cross-entity dependencies.
 */
class Repository_FileRepository
{
    public function findById(int $id): ?Domain_File
    {
        $row = Dao_Files::select()
            ->where('id', '=', $id)
            ->limit(1)
            ->execute();

        if (empty($row)) {
            return null;
        }

        return $this->hydrate($row);
    }

    public function findByHashHex(string $hashHex): ?Domain_File
    {
        $row = Dao_Files::select()
            ->where('file_hash', '=', hex2bin($hashHex))
            ->limit(1)
            ->execute();

        if (empty($row)) {
            return null;
        }

        return $this->hydrate($row);
    }

    /**
     * Persists the file. Returns the file id (new or existing).
     */
    public function save(Domain_File $file): int
    {
        if ($file->id === null) {
            $insert = Dao_Files::insert()
                ->set('filename', $file->filename)
                ->set('title', $file->title)
                ->set('author', $file->author)
                ->set('size', $file->size)
                ->set('extension', $file->extension)
                ->set('mime', $file->mime)
                ->set('type', $file->type)
                ->set('target', $file->target)
                ->set('file_hash', $file->file_hash !== null ? hex2bin($file->file_hash) : null);

            $newId = $insert->execute();

            if (!$newId) {
                throw new RuntimeException('Failed to insert file');
            }

            $file->id = (int)$newId;

            return $file->id;
        }

        Dao_Files::update()
            ->where('id', '=', $file->id)
            ->set('title', $file->title)
            ->set('is_removed', $file->is_removed ? 1 : 0)
            ->set('status', $file->status)
            ->execute();

        return $file->id;
    }

    public function delete(int $id): void
    {
        Dao_Files::delete()
            ->where('id', '=', $id)
            ->execute();
    }

    private function hydrate(array $row): Domain_File
    {
        return new Domain_File([
            'id' => (int)$row['id'],
            'filename' => (string)($row['filename'] ?? ''),
            'title' => (string)($row['title'] ?? ''),
            'author' => (int)($row['author'] ?? 0),
            'size' => (float)($row['size'] ?? 0),
            'extension' => (string)($row['extension'] ?? ''),
            'mime' => $row['mime'] ?? null,
            'type' => (int)($row['type'] ?? 0),
            'target' => isset($row['target']) ? (int)$row['target'] : null,
            'is_removed' => (bool)($row['is_removed'] ?? false),
            'status' => (int)($row['status'] ?? 0),
            'file_hash' => $row['file_hash'] ?? null,
            'date' => $row['date'] ?? null,
        ]);
    }
}