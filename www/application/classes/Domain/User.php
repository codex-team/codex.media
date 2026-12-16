<?php
declare(strict_types=1);

/**
 * Domain entity for a user.
 *
 * Pure data object with no dependencies on DAO, Model, or Controller.
 */
class Domain_User
{
    /**
     * Roles — values MUST match Model_User constants and the `users.role`
     * column comment: 1 - registered, 2 - teacher, 3 - admin
     */
    public const ROLE_REGISTERED = 1;
    public const ROLE_TEACHER = 2;
    public const ROLE_ADMIN = 3;

    /**
     * Statuses — values MUST match Model_User constants and the `users.status`
     * column comment: 0 - normal, 1 - banned
     */
    public const STATUS_NORMAL = 0;
    public const STATUS_BANNED = 1;

    public ?int $id = null;
    public string $email = '';
    public string $name = '';
    public string $bio = '';
    public string $password = '';
    public string $photo = '';
    public string $photo_medium = '';
    public string $photo_big = '';
    public int $role = self::ROLE_REGISTERED;
    public int $status = self::STATUS_NORMAL;
    public bool $is_confirmed = false;
    public ?string $dt_reg = null;

    public function __construct(array $data = [])
    {
        foreach ($data as $key => $value) {
            if (property_exists($this, $key)) {
                $this->$key = $value;
            }
        }
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isTeacher(): bool
    {
        return $this->role >= self::ROLE_TEACHER;
    }

    public function isBanned(): bool
    {
        return $this->status === self::STATUS_BANNED;
    }

    public function isConfirmed(): bool
    {
        return $this->is_confirmed;
    }

    public function hasPassword(): bool
    {
        return $this->password !== '';
    }

    public function getRoleName(): string
    {
        return match ($this->role) {
            self::ROLE_ADMIN => 'admin',
            self::ROLE_TEACHER => 'teacher',
            self::ROLE_REGISTERED => 'registered',
            default => 'unknown',
        };
    }
}