<?php
declare(strict_types=1);

namespace Hyperf\HyperfBase\Warn;

use Carbon\Carbon;
use Hyperf\Codec\Json;
use Hyperf\HyperfBase\Utils\UtilTrace;
use function Hyperf\Config\config;
use function Hyperf\HyperfBase\get_local_ip;
use function Hyperf\HyperfBase\httpClient;

class Ding
{
    const MSGTYPE = 'markdown';
    const DING_URL = 'https://oapi.dingtalk.com/robot/send';

    /* @array dingConfig */
    protected array $dingConfig = [];

    /* @string msgtype */
    protected string $msgtype = '';

    /* @string title */
    protected string $title = '';

    /* @string warnLevel */
    protected int $warnLevel = 1;

    /* @string items */
    protected array $warnItems = [];

    public function setConfig(array $dingConfig): self
    {
        $this->dingConfig = $dingConfig;
        return $this;
    }

    public function setTitle(string $title): self
    {
        $this->title = $title;
        return $this;
    }

    /**
     * 预警等级 1(系统性) > 2(常规性) > 3(一般通知)
     * @param int $warnLevel
     * @return $this
     */
    public function setWarnLevel(int $warnLevel): self
    {
        $this->warnLevel = $warnLevel;
        return $this;
    }

    public function setMsgtype(string $msgtype): self
    {
        $this->msgtype = $msgtype;
        return $this;
    }

    public function setWarnItem(array $warnItem, string $title = ''): self
    {
        $this->warnItems[] = $this->combiningItem($warnItem, $title);
        return $this;
    }

    /**
     * @throws \Exception
     */
    public function send(): void
    {
        return;
        $dingConfig = $this->dingConfig ?: config('selfConf.DINGTALK');
        $dingConfig = $dingConfig ?: [];
        if (empty($dingConfig['DING_ENABLE'])) {
            echo '----------------------dingMarkdown start---------------------------------' . PHP_EOL;
            echo $this->title . PHP_EOL;
            echo json_encode($this->warnItems, JSON_UNESCAPED_UNICODE) . PHP_EOL;
            echo '----------------------dingMarkdown end-----------------------------------' . PHP_EOL;
            return;
        }
        if (empty($dingConfig['TOKEN']) || empty($dingConfig['SECRET'])) {
            throw new \Exception('missing DINGTALK.TOKEN or DINGTALK.SECRET');
        }
        $token = $dingConfig['TOKEN'];
        $secret = $dingConfig['SECRET'];
        $timestamp = time() . '000';
        $sig = urlencode(base64_encode(hash_hmac('sha256', $timestamp . "\n" . $secret, $secret, true)));

        $traceId = UtilTrace::getTraceId() ?: UtilTrace::genTraceId();
        $hostName = gethostname();
        $localIp = get_local_ip();
        $time = date('Y-m-d H:i:s');
        if ($this->warnLevel == 1) {
            $color = 'DD0000';
        } elseif ($this->warnLevel == 2) {
            $color = 'FF6600';
        } else {
            $color = '00FF00';
        }
        $data = [
            'msgtype' => 'markdown',
            'markdown' => [
                'title' => $this->title,
                'text' => "# <font color=\"#{$color}\">{$this->title}</font>\n---\n- localIp: {$localIp}\n- hostName: {$hostName}\n- traceId: {$traceId}\n- time: {$time}\n---\n" . implode("\n---", $this->warnItems),
            ]
        ];
        $queryParams = [
            'access_token' => $token,
            'timestamp' => $timestamp,
            'sign' => $sig,
        ];
        httpClient()
            ->setUrl(self::DING_URL)
            ->setQueryParams($queryParams)
            ->setPostParams($data)
            ->setIgnoreWarning()
            ->useCoroutine()
            ->postJson();
    }

    /**
     * 钉钉消息组合markdown的list
     * @param array $message
     * @param string $title
     * @return string
     */
    private function combiningItem(array $message, string $title = ''): string
    {
        $text = $title ? "\n# {$title}" : '';
        foreach ($message as $k1 => $m1) {
            $m1 = is_array($m1) ? Json::encode($m1) : $m1;
            $text .= "\n- {$k1}: {$m1}";
        }
        return $text;
    }
}
