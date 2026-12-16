<?php
declare(strict_types=1);

/**
 * Domain entity for an uploaded file.
 *
 * Pure data object with no dependencies on DAO, Model, or Controller.
 */
class Domain_File
{
    public const USER_PHOTO = 'user_photo';
    public const BRANDING = 'branding';
    public const COVER = 'cover';

    public ?int $id = null;
    public string $hash_hex = '';
    public string $original_name = '';
    public string $mime_type = '';
    public int $size = 0;
    public ?int $user_id = null;
    public ?string $created_at = null;

    public function __construct(array $data = [])
    {
        foreach ($data as $key => $value) {
            if (property_exists($this, $key)) {
                $this->$key = $value;
            }
        }
    }

    public function getExtension(): string
    {
        $path = pathinfo($this->original_name, PATHINFO_EXTENSION);
        return strtolower($path);
    }
}