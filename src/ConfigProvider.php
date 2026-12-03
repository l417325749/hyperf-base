<?php

declare(strict_types=1);
/**
 * This file is part of Hyperf.
 *
 * @link     https://www.hyperf.io
 * @document https://hyperf.wiki
 * @contact  group@hyperf.io
 * @license  https://github.com/hyperf/hyperf/blob/master/LICENSE
 */

namespace Hyperf\HyperfBase;

use Monolog\LogRecord;
use Monolog\Handler\RedisHandler;

class ConfigProvider
{
    public function __invoke(): array
    {
        return [
            'dependencies' => [
            ],
            'commands' => [
            ],
            'annotations' => [
                'scan' => [
                    'class_map' => [
                        LogRecord::class => __DIR__ . '/../class_map/Monolog/LogRecord.php',
                        RedisHandler::class => __DIR__ . '/../class_map/Monolog/monolog/src/Monolog/Handler/RedisHandler.php',
                    ],
                ],
            ],
            [
                'id' => 'config',
                'description' => 'The config for logger.',
                'source' => __DIR__ . '/../publish/logger.php',
                'destination' => BASE_PATH . '/config/autoload/logger.php',
            ],
        ];
    }
}
