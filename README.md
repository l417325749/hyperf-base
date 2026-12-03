# Examples of Use

```php
use function Hyperf\HyperfBase\docker_cpu_num;
use function Hyperf\HyperfBase\logger;
use function Hyperf\HyperfBase\httpClient;
use function Hyperf\HyperfBase\ding;
use function Hyperf\HyperfBase\redis;
use function Hyperf\HyperfBase\es;

use Hyperf\HyperfBase\Lock\RedisLock;

#==============docker_cpu_num()==============
# 替换swoole_cpu_num(), 用于准确识别docker分配的cpu核心数

#==============ES==============
$esInfo = es()->getClient()->info();// 可使用 es(['nodes' => [???]]) 选择其它es配置; 默认读取elasticsearch配置
# 不完全,详细使用说明
$esInfo = es()->setIndex('one_index')
->query([])
->source(['abc'])
->offset(1)
->limit(1)
->all()

var_dump($esInfo);

#==============redis client==============
$redisInfo = redis()->info();
// 可使用 redis('other') 选择其它redis配置
var_dump($redisInfo);

#==============http query==============
// 简单示例
$res = httpClient()->setUrl('http://baidu.com')->get();
// 多配置示例
$res = httpClient()
->useCoroutine()// 异步协程请求,没有返回结果,但有日志记录, 默认不开启, 非必需
->setUrl('http://baidu.com/path')// setUrl设定时覆盖setDomain和setPath
->setDomain('http://baidu.com')// setUrl优先
->setPath('/path')// setUrl优先
->setTimeout(3)// 超时时间,单位秒, 非必需, 默认10秒
->setOptions(['read_timeout' => 3])// 其它GuzzleHttp/Client options, 非必需
->setQueryParams(['a' => 'b'])// URL中的query参数
->setPostParams(['a' => 'b'])// body中post参数, 数组类型, 非必需
->postJson()

var_dump($res);

#==============log==============
logger()->info('message', ['key1' => 'value1']);

#==============ding warning==============
ding()
->setConfig(['DING_ENABLE' => true, 'TOKEN' => '???', 'SECRET' => '???'])//非必需,默认从配置{selfConf.DINGTALK}里读取
->setTitle('预警一级标题')//非必需
->setWarnLevel(1)//预警等级 1(系统性,默认) > 2(常规性) > 3(一般通知)
->setWarnItem(['内容key1' => '内容value1'], '二级标题1')
->setWarnItem(['内容key2' => '内容value2'], '二级标题2')//...setWarnItem可多组
->send();

#==============redis lock==============
RedisLock::lockRetry('redisKey');//可重试抢锁(默认不重试),自动解锁(一般用于后台接口请求防止并发处理)
RedisLock::lockRetryUseRandom('redisKey');//重试抢锁,不自动解锁(一般用于批量循环处理)
RedisLock::unLockUseRandom('redisKey');//手动解锁

```
