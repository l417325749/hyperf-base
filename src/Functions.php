<?php
declare(strict_types=1);

namespace Hyperf\HyperfBase;

use Hyperf\Context\ApplicationContext;
use Hyperf\HyperfBase\Http\HttpClient;
use Hyperf\HyperfBase\Warn\Ding;
use Hyperf\Logger\LoggerFactory;
use Hyperf\Redis\Redis;
use Hyperf\Redis\RedisFactory;
use Psr\Log\LoggerInterface;
use Hyperf\HyperfBase\Es\EsClient;
use function Hyperf\Support\make;

/**
 * @return int
 */
function docker_cpu_num(): int
{
    $quotaFile = '/sys/fs/cgroup/cpu/cpu.cfs_quota_us';
    $periodFile = '/sys/fs/cgroup/cpu/cpu.cfs_period_us';
    if (file_exists($quotaFile) && file_exists($periodFile)) {
        $quotaNum = (int)file_get_contents($quotaFile);
        $periodNum = (int)file_get_contents($periodFile);
        if ($quotaNum > 0 && $periodNum > 0) {
            $cpuNum = ceil($quotaNum / $periodNum);
            return (int)min($cpuNum * 4, 16);
        }
    }
    return swoole_cpu_num();
}

/**
 * @return string
 */
function get_local_ip(): string
{
    $list = swoole_get_local_ip();
    foreach ($list as $ip) {
        if (!empty($ip)) {
            return (string)$ip;
        }
    }
    return '';
}

/**
 * @param $id
 * @return mixed|\Psr\Container\ContainerInterface
 */
function di($id = null)
{
    $container = ApplicationContext::getContainer();
    if ($id) return $container->get($id);
    return $container;
}

/**
 * @param string $poolName
 * @return Redis
 */
function redis(string $poolName = 'default'): Redis
{
    return di(RedisFactory::class)->get($poolName);
}

/**
 * @param string $group
 * @return LoggerInterface
 */
function logger(string $group = 'default'): LoggerInterface
{
    return di(LoggerFactory::class)->get('log', $group);
}

/**
 * @return HttpClient
 */
function httpClient(): HttpClient
{
    return make(HttpClient::class);
}

/**
 * @return Ding
 */
function ding(): Ding
{
    return make(Ding::class);
}

/**
 * @param array $config
 * @return EsClient
 */
function es(array $config = []): EsClient
{
    return make(EsClient::class, [$config]);
}
