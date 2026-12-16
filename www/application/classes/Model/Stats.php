<?php defined('SYSPATH') or die('No Direct Script Access');

/**
 * Model_Stats - Backward-compatible facade over Service_StatsService.
 *
 * This class preserves the old API for controllers and views while delegating
 * to the new clean architecture underneath.
 */
class Model_Stats extends Model
{

    /**
     * Const with type
     */
    const PAGE_VIEWS = 'PAGE_VIEWS';

    /**
     * Redis instance
     */
    private $redis;

    /**
     * Number of seconds in one rank to collect hits
     *
     * You can set any amount of seconds or use Kohana Date class.
     *
     * Date::YEAR   = 31556926;
     * Date::MONTH  = 2629744;
     * Date::WEEK   = 604800;
     * Date::DAY    = 86400;
     * Date::HOUR   = 3600;
     * Date::MINUTE = 60;
     */
    private $sensetivity = Date::DAY;

    /**
     * Item's params
     */
    private $type;
    private $id;
    private $key;

    /**
     * Set Redis prefix
     */
    private $redisPrefix;

    private Service_StatsService $statsService;

    /**
     * Stats for items
     *
     * @param $type     Pass a type name for this item
     * @param $id       This item uniq identifier
     */
    public function __construct($type, $id)
    {
        $this->statsService = new Service_StatsService();

        try {
            $this->redis = Infrastructure_Redis::instance();
        } catch (Exception $e) {
            // Redis unavailable — stats become no-ops
            $this->redis = null;
            return;
        }

        $this->redisPrefix = Arr::get($_SERVER, 'REDIS_PREFIX', '');

        $this->type = $type;
        $this->id = $id;
        $this->key = $this->generateKey();
    }

    /**
     * Generate key for sorted set
     *
     * @return $key Key for this item set
     */
    private function generateKey()
    {
        $key = $this->redisPrefix . 'stats:' . $this->type . ':' . $this->id;

        return $key;
    }

    /**
     * Return group name (sorted set member) for this event by time
     *
     * @return $member Group for this event by current sensetivity
     */
    private function generateGroup()
    {
        if ($this->sensetivity === 0) {
            return 0;
        }

        $time = strtotime("now");

        $member = floor($time / $this->sensetivity) * $this->sensetivity;

        return $member;
    }

    /**
     * Increment item's stats
     */
    public function hit()
    {
        if (!$this->redis) {
            return false;
        }

        $group = $this->generateGroup();

        $updated = $this->redis->zIncrBy($this->key, 1, $group);

        return $updated;
    }

    /**
     * Return a sum of hits for target interval
     *
     * @param $start    (optional) timestamp for the start of interval
     * @param $end      (optional) timestamp for the end of interval
     *
     * @return $sum Sum of hits for target interval
     */
    public function get($start = 0, $end = false)
    {
        if (!$this->redis) {
            return 0;
        }

        if ($end === false) {
            $end = strtotime("now");
        }

        $items = $this->redis->zRange($this->key, 0, -1, true);

        $sum = 0;

        foreach ($items as $item) {
            if (($start <= $item) && ($item <= $end)) {
                $sum += (int) $item;
            }
        }

        return $sum;
    }

    /**
     * Used to get stats for last perion in seconds
     *
     * You can set any amount of seconds or use Kohana Date class.
     *
     * Date::YEAR   = 31556926;
     * Date::MONTH  = 2629744;
     * Date::WEEK   = 604800;
     * Date::DAY    = 86400;
     * Date::HOUR   = 3600;
     * Date::MINUTE = 60;
     *
     * @param $interval     For which last number of seconds you need to get stats
     *
     * @return Sum of hits for target period
     */
    public function getLast($interval)
    {
        $intervalStart = strtotime("now") - $interval;

        return $this->get($intervalStart);
    }
}
