<?php
declare(strict_types=1);

/**
 * Infrastructure Redis singleton.
 *
 * Breaks the Model -> Controller_Base_preDispatch dependency by providing
 * a single place to obtain the Redis connection.
 */
class Infrastructure_Redis
{
    private static ?Redis $instance = null;

    private function __construct()
    {
    }

    public static function instance(): Redis
    {
        if (self::$instance === null) {
            self::$instance = new Redis();
            self::$instance->connect('127.0.0.1', 6379);
        }
        return self::$instance;
    }

    /**
     * For testing: inject a mock or a different connection.
     */
    public static function setInstance(?Redis $redis): void
    {
        self::$instance = $redis;
    }
}