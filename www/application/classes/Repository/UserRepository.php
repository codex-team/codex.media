<?php
declare(strict_types=1);

/**
 * Repository for Domain_User persistence.
 *
 * Handles all database operations for users.
 * No business logic, no cross-entity dependencies.
 */
class Repository_UserRepository
{
    private Dao_Users $dao;

    public function __construct()
    {
        $this->dao = new Dao_Users();
    }

    public function findById(int $id): ?Domain_User
    {
        $row = $this->dao->find($id);
        if ($row === null) {
            return null;
        }
        return $this->hydrate($row);
    }

    public function findByEmail(string $email): ?Domain_User
    {
        $rows = $this->dao->builder()
            ->where('email', '=', $email)
            ->limit(1)
            ->find_all();
        if (empty($rows)) {
            return null;
        }
        return $this->hydrate($rows[0]);
    }

    /**
     * @return Domain_User[]
     */
    public function findMany(array $ids): array
    {
        if (empty($ids)) {
            return [];
        }
        $rows = $this->dao->find_many('id', $ids);
        return array_map(fn(array $row) => $this->hydrate($row), $rows);
    }

    public function save(Domain_User $user): void
    {
        $data = [
            'email' => $user->email,
            'name' => $user->name,
            'photo' => $user->photo,
            'role' => $user->role,
            'is_confirmed' => $user->is_confirmed ? 1 : 0,
        ];

        if ($user->id === null) {
            $this->dao->insert($data);
            $user->id = (int)$this->dao->lastInsertId();
        } else {
            $this->dao->builder()->where('id', '=', $user->id)->update($data);
        }
    }

    public function delete(int $id): void
    {
        $this->dao->builder()->where('id', '=', $id)->delete();
    }

    /**
     * @return array<string, mixed>
     */
    private function hydrate(array $row): Domain_User
    {
        return new Domain_User([
            'id' => (int)$row['id'],
            'email' => (string)$row['email'],
            'name' => (string)($row['name'] ?? ''),
            'photo' => (string)($row['photo'] ?? ''),
            'role' => (int)($row['role'] ?? Domain_User::ROLE_REGISTERED),
            'is_confirmed' => (bool)($row['is_confirmed'] ?? false),
            'created_at' => $row['created_at'] ?? null,
            'updated_at' => $row['updated_at'] ?? null,
        ]);
    }
}