<?php
declare(strict_types=1);

use function Hyperf\Support\env;

$formatter = [
    'class' => Monolog\Formatter\LineFormatter::class,
    'constructor' => [
        'format' => "%datetime%]_[%level_name%]_[%total_use_time%]_[%single_use_time%]_[%traceId%]_[%open_tracing_id%]_[%module%]_[%message%]_[%context%]_[%extra%\n",
        'dateFormat' => 'Y-m-d H:i:s.u',
        'allowInlineLineBreaks' => false,
    ],
];

$processors = [
    [
        'class' => Monolog\Processor\ProcessIdProcessor::class,
        'constructor' => [],
    ],
    [
        'class' => Monolog\Processor\HostnameProcessor::class,
        'constructor' => [],
    ],
    [
        'class' => Hyperf\HyperfBase\Logger\TraceProcessor::class,
        'constructor' => [],
    ],
];

//日志输出到终端
if (env('HYPERF_LOG_STDOUT')) {
    $handler = [
        'class' => Monolog\Handler\StreamHandler::class,
        'constructor' => [
            'stream' => 'php://stdout',
            'level' => Monolog\Level::Debug,
        ],
    ];
} else {//日志输出到文件
    $handler = [
        'class' => Monolog\Handler\RotatingFileHandler::class,
        'constructor' => [
            'filename' => env('LOG_PATH', BASE_PATH . '/logs') . '/' . env('APP_NAME') . '.log',
            'level' => Monolog\Level::Debug,
            'maxFiles' => env('HYPERF_LOG_MAXFILES', 3),
        ],
    ];
}

return [
    'default' => [
        'handler' => $handler,
        'formatter' => $formatter,
        'ignoreEmptyContextAndExtra' => true,
        'processors' => $processors,
    ],
];
