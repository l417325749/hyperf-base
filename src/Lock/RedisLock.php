<?php

declare(strict_types=1);

namespace Hyperf\HyperfBase\Lock;

use function Hyperf\HyperfBase\redis;
use function Hyperf\HyperfBase\ding;

class RedisLock
{

    /**
     * 重试抢锁,自动解锁(一般用于后台接口请求防止并发处理)
     * @param int $expire 锁有效期(秒)
     * @param string $redisKey 锁名
     * @param int $retryTimes 重试次数, 默认为0不重试
     * @param float $sleepSeconds 加锁重试间隔秒数
     * @return bool
     */
    public static function lockRetry(string $redisKey, int $expire = 30, int $retryTimes = 0, float $sleepSeconds = 1): bool
    {
        if (empty($redisKey)) {
            throw new \Exception('redisKey is empty');
        }
        if ($expire < 1) {
            throw new \Exception('lockRetry expire cannot be less than 1');
        }
        $random = date('Y-m-d_H:i:s') . '_' . uniqid();

        $redis = redis();
        $retryTimes = max(0, $retryTimes);
        for ($i = 0; $i <= $retryTimes; $i++) {
            if ($redis->set($redisKey, $random, ['nx', 'ex' => $expire])) {
                defer(function () use ($redis, $redisKey, $random) {
                    self::unLockUseRandom($redisKey, $random);
                });
                return true;
            }
            if ($i < $retryTimes) {
                \Swoole\Coroutine::sleep($sleepSeconds);
            }
        }

        //需要重试, 又加锁失败, 则预警
        if ($retryTimes) {
            ding()->setTitle('redisTryLockFail')->setWarnItem(['redisKey' => $redisKey])->send();
        }

        return false;
    }

    /**
     * 重试抢锁,不自动解锁(一般用于批量循环处理)
     * @param string $redisKey 锁名
     * @param int $retryTimes 重试次数, 默认20次, 传0则不重试
     * @param float $sleepSeconds 加锁重试间隔秒数
     * @param int $expire 锁有效期(秒)
     * @return string
     */
    public static function lockRetryUseRandom(string $redisKey, int $expire = 30, int $retryTimes = 0, float $sleepSeconds = 1): string
    {
        if (empty($redisKey)) {
            throw new \Exception('redisKey is empty');
        }
        $random = date('Y-m-d_H:i:s') . '_' . uniqid();

        if ($expire < 1) {
            throw new \Exception('lockRetryUseRandom expire cannot be less than 1');
        }
        $redis = redis();
        $retryTimes = max(0, $retryTimes);
        for ($i = 0; $i <= $retryTimes; $i++) {
            if ($redis->set($redisKey, $random, ['nx', 'ex' => $expire])) {
                return $random;
            }
            if ($i < $retryTimes) {
                \Swoole\Coroutine::sleep($sleepSeconds);
            }
        }

        ding()->setTitle('redisLockUseRandomFail')->setWarnItem(['redisKey' => $redisKey])->send();
        return '';
    }

    /**
     * 手动解锁
     * @param string $redisKey 锁名
     * @param string $random 随机值,非必需
     * @return bool
     */
    public static function unLockUseRandom(string $redisKey, string $random = ''): bool
    {
        if (empty($redisKey)) {
            return false;
        }
        if (empty($random)) {
            return (bool)redis()->del($redisKey);
        }
        $lua = <<<LUA
local random = redis.call('get', KEYS[1])
if random == ARGV[1] then
    return redis.call('del', KEYS[1])
end
return false
LUA;
        return (bool)redis()->eval($lua, [$redisKey, $random], 1);
    }

}
