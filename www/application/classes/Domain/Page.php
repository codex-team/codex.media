<?php
declare(strict_types=1);

/**
 * Domain entity for a page.
 *
 * Pure data object with no dependencies on DAO, Model, or Controller.
 * All persistence is handled by Repository_PageRepository.
 */
class Domain_Page
{
    public const TYPE_PAGE = 1;
    public const TYPE_NEWS = 2;
    public const TYPE_BLOG = 3;
    public const TYPE_EVENT = 4;
    public const TYPE_COMMUNITY = 5;
    public const TYPE_SITE_PAGE = 6;
    public const TYPE_SITE_NEWS = 7;

    public const STATUS_ACTIVE = 1;
    public const STATUS_DRAFT = 2;
    public const STATUS_REMOVED_PAGE = 3;

    public const ELASTIC_TYPE = 'page';
    public const ELASTIC_SEARCH_FIELD = 'content';

    public ?int $id = null;
    public string $title = '';
    public string $content = '';
    public string $cover = '';
    public int $type = self::TYPE_PAGE;
    public int $status = self::STATUS_ACTIVE;
    public ?int $author_id = null;
    public ?int $parent_id = null;
    public ?int $owner_id = null;
    public ?string $created_at = null;
    public ?string $updated_at = null;
    public bool $is_pinned = false;

    /** @var array<string, mixed> */
    public array $options = [];

    /** @var Domain_Page[] */
    public array $children = [];

    public ?Domain_Page $parent = null;
    public ?Domain_User $author = null;
    public ?Domain_User $owner = null;

    public function __construct(array $data = [])
    {
        foreach ($data as $key => $value) {
            if (property_exists($this, $key)) {
                $this->$key = $value;
            }
        }
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function isDraft(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    public function isRemoved(): bool
    {
        return $this->status === self::STATUS_REMOVED_PAGE;
    }

    public function isPinned(): bool
    {
        return $this->is_pinned;
    }

    public function getTypeName(): string
    {
        return match ($this->type) {
            self::TYPE_PAGE => 'page',
            self::TYPE_NEWS => 'news',
            self::TYPE_BLOG => 'blog',
            self::TYPE_EVENT => 'event',
            self::TYPE_COMMUNITY => 'community',
            self::TYPE_SITE_PAGE => 'site_page',
            self::TYPE_SITE_NEWS => 'site_news',
            default => 'unknown',
        };
    }
}