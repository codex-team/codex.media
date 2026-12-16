<?php
declare(strict_types=1);

/**
 * Service for statistics tracking.
 *
 * Uses Infrastructure_Redis for storage.
 * No direct DAO access, no cross-model dependencies.
 */
class Service_StatsService
{
    private Redis $redis;

    public function __construct()
    {
        $this->redis = Infrastructure_Redis::instance();
    }

    public function trackPageView(int $pageId): void
    {
        $key = "page:views:$pageId";
        $this->redis->incr($key);
    }

    public function getPageViews(int $pageId): int
    {
        $key = "page:views:$pageId";
        return (int)$this->redis->get($key);
    }

    public function trackShare(int $pageId): void
    {
        $key = "page:shares:$pageId";
        $this->redis->incr($key);
    }

    public function getShareCount(int $pageId): int
    {
        $key = "page:shares:$pageId";
        return (int)$this->redis->get($key);
    }

    public function trackHit(string $type, ?int $id = null): void
    {
        $key = "hit:$type" . ($id !== null ? ":$id" : '');
        $this->redis->incr($key);
    }

    public function getHitCount(string $type, ?int $id = null): int
    {
        $key = "hit:$type" . ($id !== null ? ":$id" : '');
        return (int)$this->redis->get($key);
    }
}