<?php
declare(strict_types=1);

namespace Hyperf\HyperfBase\Logger;

use Hyperf\Context\Context;
use Hyperf\HyperfBase\Utils\UtilTrace;
use Monolog\LogRecord;
use Monolog\Processor\ProcessorInterface;
use function Hyperf\HyperfBase\get_local_ip;
use function Hyperf\Support\env;

class TraceProcessor implements ProcessorInterface
{

    /**
     * 添加日志扩展信息
     * @param array|LogRecord $records
     * @return array|LogRecord
     */
    public function __invoke(array|LogRecord $records): array|LogRecord
    {
        $indexStart = UtilTrace::indexStart();
        $records[UtilTrace::KEY_TOTAL_USE_TIME] = UtilTrace::costTime($indexStart);//总耗时
        //单个记录的耗时(sql,http等)
        if (isset($records['context']['cost'])) {
            $records[UtilTrace::KEY_SINGLE_USE_TIME] = $records['context']['cost'];
            unset($records['context']['cost']);
        } else {
            $records[UtilTrace::KEY_SINGLE_USE_TIME] = 0.0;
        }
        $records[UtilTrace::KEY_OPEN_TRACE_ID] = Context::get(UtilTrace::KEY_OPEN_TRACE_ID, '-');//发给链路追踪服务的链路追踪id
        $records[UtilTrace::KEY_MODULE] = env('APP_NAME', getcwd());//APP_NAME
        $records[UtilTrace::KEY_TRACE_ID] = UtilTrace::getTraceId() ?: UtilTrace::genTraceId();//项目自己的链路追踪id

        //extra
        $backtrace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS);
        $records['extra']['file'] = isset($backtrace[2]['file']) ? basename($backtrace[2]['file']) : '';
        $records['extra']['line'] = $backtrace[2]['line'] ?? '';
        $records['extra']['local_ip'] = get_local_ip();
        return $records;
    }

}
