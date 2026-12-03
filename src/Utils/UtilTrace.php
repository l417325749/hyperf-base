<?php
declare(strict_types=1);

namespace Hyperf\HyperfBase\Utils;

use Hyperf\Context\Context;
use Hyperf\Coroutine\Coroutine;
use function Hyperf\Support\env;

class UtilTrace
{

    /* @string 计时开始时间 */
    const KEY_INDEX_START = 'indexStart';
    /* @string 项目链路ID */
    const KEY_TRACE_ID = 'traceId';
    /* @string 链路追踪生成的链路ID */
    const KEY_OPEN_TRACE_ID = 'open_tracing_id';
    /* @string 总耗时 */
    const KEY_TOTAL_USE_TIME = 'total_use_time';
    /* @string 单个耗时 */
    const KEY_SINGLE_USE_TIME = 'single_use_time';
    /* @string 模块名称 */
    const KEY_MODULE = 'module';

    /**
     * 获取顶级协程ID, 用于子携程数据获取
     * @param int $deep //支持{$deep}级协程嵌套
     * @return int
     */
    public static function getTopCoroutineId(int $deep = 3): int
    {
        $cid = Coroutine::id();//当前协程ID

        for ($i = 1; $i <= $deep; $i++) {
            try {
                $pid = Coroutine::parentId($cid);
            } catch (\Throwable) {
                return $cid;
            }
            if (empty($pid) || $pid <= 0) {
                return $cid;
            }
            $cid = $pid;
        }

        return $cid;
    }

    /**
     * 链路开始时间
     * @return float
     */
    public static function indexStart(): float
    {
        //当前协程中有
        if ($indexStart = Context::get(self::KEY_INDEX_START)) {
            return $indexStart;
        }
        //顶级协程有
        if ($indexStart = Context::get(self::KEY_INDEX_START, 0.0, self::getTopCoroutineId())) {
            return $indexStart;
        }
        //重新生成
        $indexStart = microtime(true);
        Context::set(self::KEY_INDEX_START, $indexStart);
        return $indexStart;
    }

    /**
     * 耗时,单位毫秒
     * @param float $startTime 开始时间
     * @return float
     */
    public static function costTime(float $startTime = 0.0): float
    {
        return round(microtime(true) * 1000 - $startTime * 1000, 3);
    }

    /**
     * 获取traceId
     * @return string
     */
    public static function getTraceId(): string
    {
        //当前协程中获取
        if ($traceId = Context::get(self::KEY_TRACE_ID)) {
            return $traceId;
        }
        //顶级协程中获取
        if ($traceId = Context::get(self::KEY_TRACE_ID, '', self::getTopCoroutineId())) {
            return $traceId;
        }
        //默认
        return '';
    }

    /**
     * 生成traceId
     * @param string $traceId
     * @return string
     */
    public static function genTraceId(string $traceId = ''): string
    {
        if (!$traceId) {
            $traceId = 'PHP_' . env('APP_ENV') . '_' . uniqid(gethostname() . '_');
        }
        Context::set(self::KEY_TRACE_ID, $traceId);
        return $traceId;
    }

    /**
     * @param array $data
     * @return array
     */
    public static function setTraceInfo(array $data = []): array
    {
        $data[self::KEY_TRACE_ID] = self::getTraceId();
        $data[self::KEY_OPEN_TRACE_ID] = Context::get(self::KEY_OPEN_TRACE_ID, '');
        $data[self::KEY_INDEX_START] = Context::get(self::KEY_INDEX_START) ?: microtime(true);
        return $data;
    }

    /**
     * @param array $data
     * @return array
     */
    public static function getTraceInfo(array $data = []): array
    {
        if (!empty($data[self::KEY_TRACE_ID])) {
            self::genTraceId($data[self::KEY_TRACE_ID]);
            unset($data[self::KEY_TRACE_ID]);
        }
        if (!empty($data[self::KEY_OPEN_TRACE_ID])) {
            Context::set(self::KEY_OPEN_TRACE_ID, $data[self::KEY_OPEN_TRACE_ID]);
            unset($data[self::KEY_OPEN_TRACE_ID]);
        }
        if (!empty($data[self::KEY_INDEX_START])) {
            Context::set(self::KEY_INDEX_START, $data[self::KEY_INDEX_START]);
            unset($data[self::KEY_INDEX_START]);
        }
        return $data;
    }

}
