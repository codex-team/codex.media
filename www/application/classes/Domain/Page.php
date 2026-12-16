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
    /**
     * Page types — values MUST match Model_Page constants and the `pages.type`
     * column comment: 1 - page, 2 - blog, 3 - news, 4 - community, 5 - event
     */
    public const TYPE_PAGE = 1;
    public const TYPE_BLOG = 2;
    public const TYPE_NEWS = 3;
    public const TYPE_COMMUNITY = 4;
    public const TYPE_EVENT = 5;

    /**
     * Statuses — values MUST match Model_Page constants and the `pages.status`
     * column comment: 0 - show, 1 - hide, 2 - removed
     */
    public const STATUS_SHOWING = 0;
    public const STATUS_HIDDEN = 1;
    public const STATUS_REMOVED = 2;

    public const ELASTIC_TYPE = 'page';
    public const ELASTIC_SEARCH_FIELD = 'text';

    public ?int $id = null;
    public string $title = '';
    public string $content = '';
    public ?string $cover = null;
    public int $type = self::TYPE_PAGE;
    public int $status = self::STATUS_SHOWING;
    public ?int $author_id = null;
    public ?int $parent_id = null;
    public ?string $date = null;
    public ?string $dt_pin = null;
    public bool $rich_view = false;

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

    public function isShowing(): bool
    {
        return $this->status === self::STATUS_SHOWING;
    }

    public function isHidden(): bool
    {
        return $this->status === self::STATUS_HIDDEN;
    }

    public function isRemoved(): bool
    {
        return $this->status === self::STATUS_REMOVED;
    }

    public function isPinned(): bool
    {
        return $this->dt_pin !== null;
    }

    public function getTypeName(): string
    {
        return match ($this->type) {
            self::TYPE_PAGE => 'page',
            self::TYPE_BLOG => 'blog',
            self::TYPE_NEWS => 'news',
            self::TYPE_COMMUNITY => 'community',
            self::TYPE_EVENT => 'event',
            default => 'unknown',
        };
    }
}