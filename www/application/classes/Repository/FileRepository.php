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
    private Dao_Files $dao;

    public function __construct()
    {
        $this->dao = new Dao_Files();
    }

    public function findById(int $id): ?Domain_File
    {
        $row = $this->dao->find($id);
        if ($row === null) {
            return null;
        }
        return $this->hydrate($row);
    }

    public function findByHashHex(string $hashHex): ?Domain_File
    {
        $rows = $this->dao->builder()
            ->where('hash_hex', '=', $hashHex)
            ->limit(1)
            ->find_all();
        if (empty($rows)) {
            return null;
        }
        return $this->hydrate($rows[0]);
    }

    public function save(Domain_File $file): void
    {
        $data = [
            'hash_hex' => $file->hash_hex,
            'original_name' => $file->original_name,
            'mime_type' => $file->mime_type,
            'size' => $file->size,
            'user_id' => $file->user_id,
        ];

        if ($file->id === null) {
            $this->dao->insert($data);
            $file->id = (int)$this->dao->lastInsertId();
        } else {
            $this->dao->builder()->where('id', '=', $file->id)->update($data);
        }
    }

    public function delete(int $id): void
    {
        $this->dao->builder()->where('id', '=', $id)->delete();
    }

    /**
     * @return array<string, mixed>
     */
    private function hydrate(array $row): Domain_File
    {
        return new Domain_File([
            'id' => (int)$row['id'],
            'hash_hex' => (string)$row['hash_hex'],
            'original_name' => (string)($row['original_name'] ?? ''),
            'mime_type' => (string)($row['mime_type'] ?? ''),
            'size' => (int)($row['size'] ?? 0),
            'user_id' => isset($row['user_id']) ? (int)$row['user_id'] : null,
            'created_at' => $row['created_at'] ?? null,
        ]);
    }
}