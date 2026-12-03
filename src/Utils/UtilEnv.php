<?php
declare(strict_types=1);

namespace Hyperf\HyperfBase\Utils;

use function Hyperf\Support\env;

/**
 * 环境变量工具类
 */
class UtilEnv
{

    /**
     * @return bool
     * @date 2023/7/18
     */
    public static function isProd(): bool
    {
        return env('APP_ENV') == 'prod';
    }

    /**
     * @date 2023/7/18
     * @return bool
     */
    public static function isTest(): bool
    {
        return env('APP_ENV') == 'test';
    }

    /**
     * @date 2023/7/18
     * @return bool
     */
    public static function isDev(): bool
    {
        return env('APP_ENV') == 'dev';
    }

    /**
     * @date 2023/7/18
     * @return bool
     */
    public static function isPre(): bool
    {
        return env('APP_ENV') == 'pre';
    }
}
