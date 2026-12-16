<?php
declare(strict_types=1);

/**
 * Domain entity for a user.
 *
 * Pure data object with no dependencies on DAO, Model, or Controller.
 */
class Domain_User
{
    public const ROLE_ADMIN = 10;
    public const ROLE_TEACHER = 5;
    public const ROLE_REGISTERED = 1;
    public const ROLE_BANNED = 0;

    public ?int $id = null;
    public string $email = '';
    public string $name = '';
    public string $photo = '';
    public int $role = self::ROLE_REGISTERED;
    public bool $is_confirmed = false;
    public ?string $created_at = null;
    public ?string $updated_at = null;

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
        return $this->role === self::ROLE_TEACHER;
    }

    public function isBanned(): bool
    {
        return $this->role === self::ROLE_BANNED;
    }

    public function isConfirmed(): bool
    {
        return $this->is_confirmed;
    }
}