<?php
declare(strict_types=1);

/**
 * Domain entity for an uploaded file.
 *
 * Pure data object with no dependencies on DAO, Model, or Controller.
 */
class Domain_File
{
    /**
     * File types — values MUST match Model_File constants and the `files.type`
     * column (set by Controller_Transport).
     */
    public const EDITOR_IMAGE = 1;
    public const EDITOR_FILE = 2;
    public const USER_PHOTO = 3;
    public const BRANDING = 4;
    public const PAGE_COVER = 5;
    public const EDITOR_PERSONALITY = 6;
    public const SITE_LOGO = 7;

    public ?int $id = null;
    public string $filename = '';
    public string $title = '';
    public int $author = 0;
    public float $size = 0.0;
    public string $extension = '';
    public ?string $mime = null;
    public int $type = 0;
    public ?int $target = null;
    public bool $is_removed = false;
    public int $status = 0;
    /** Raw 16-byte binary hash (files.file_hash is binary(16)) */
    public ?string $file_hash = null;
    public ?string $date = null;

    public function __construct(array $data = [])
    {
        foreach ($data as $key => $value) {
            if (property_exists($this, $key)) {
                $this->$key = $value;
            }
        }
    }

    public function getHashHex(): string
    {
        return $this->file_hash !== null ? bin2hex($this->file_hash) : '';
    }
}