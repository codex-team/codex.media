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
            // Same source as Controller_Base_preDispatch::_redis(): the
            // application config (host "redis" inside docker compose).
            $config = Kohana::$config->load('redis');

            $redis = new Redis();
            $redis->connect(
                Arr::get($config, 'host', '127.0.0.1'),
                (int)Arr::get($config, 'port', 6379)
            );

            $password = Arr::get($config, 'password', '');
            if ($password !== '') {
                $redis->auth($password);
            }

            $redis->select((int)Arr::get($config, 'database', 0));

            self::$instance = $redis;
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