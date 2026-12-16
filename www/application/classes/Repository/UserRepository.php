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
    public function findById(int $id): ?Domain_User
    {
        $row = Dao_Users::select()
            ->where('id', '=', $id)
            ->limit(1)
            ->execute();

        if (empty($row)) {
            return null;
        }

        return $this->hydrate($row);
    }

    public function findByEmail(string $email): ?Domain_User
    {
        $row = Dao_Users::select()
            ->where('email', '=', $email)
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
     * @return Domain_User[]
     */
    public function findMany(array $ids): array
    {
        if (empty($ids)) {
            return [];
        }

        $rows = Dao_Users::select()
            ->where_in('id', $ids)
            ->execute();

        return $this->hydrateMany($rows);
    }

    /**
     * Persists the user. Returns the user id (new or existing).
     */
    public function save(Domain_User $user): int
    {
        if ($user->id === null) {
            $insert = Dao_Users::insert()
                ->set('email', $user->email)
                ->set('name', $user->name)
                ->set('password', $user->password)
                ->set('bio', $user->bio)
                ->set('photo', $user->photo)
                ->set('photo_medium', $user->photo_medium)
                ->set('photo_big', $user->photo_big)
                ->set('role', $user->role)
                ->set('status', $user->status)
                ->set('isConfirmed', $user->is_confirmed ? 1 : 0);

            $newId = $insert->execute();

            if (!$newId) {
                throw new RuntimeException('Failed to insert user');
            }

            $user->id = (int)$newId;

            return $user->id;
        }

        Dao_Users::update()
            ->where('id', '=', $user->id)
            ->set('email', $user->email)
            ->set('name', $user->name)
            ->set('bio', $user->bio)
            ->set('photo', $user->photo)
            ->set('photo_medium', $user->photo_medium)
            ->set('photo_big', $user->photo_big)
            ->set('role', $user->role)
            ->set('status', $user->status)
            ->set('isConfirmed', $user->is_confirmed ? 1 : 0)
            ->clearcache('user:' . $user->id)
            ->execute();

        return $user->id;
    }

    public function delete(int $id): void
    {
        Dao_Users::delete()
            ->where('id', '=', $id)
            ->clearcache('user:' . $id)
            ->execute();
    }

    private function hydrate(array $row): Domain_User
    {
        return new Domain_User([
            'id' => (int)$row['id'],
            'email' => (string)($row['email'] ?? ''),
            'name' => (string)($row['name'] ?? ''),
            'bio' => (string)($row['bio'] ?? ''),
            'password' => (string)($row['password'] ?? ''),
            'photo' => (string)($row['photo'] ?? ''),
            'photo_medium' => (string)($row['photo_medium'] ?? ''),
            'photo_big' => (string)($row['photo_big'] ?? ''),
            'role' => (int)($row['role'] ?? Domain_User::ROLE_REGISTERED),
            'status' => (int)($row['status'] ?? Domain_User::STATUS_NORMAL),
            'is_confirmed' => (bool)($row['isConfirmed'] ?? false),
            'dt_reg' => $row['dt_reg'] ?? null,
        ]);
    }

    /**
     * @return Domain_User[]
     */
    private function hydrateMany($rows): array
    {
        $users = [];

        foreach ($rows ?: [] as $row) {
            $users[] = $this->hydrate((array)$row);
        }

        return $users;
    }
}