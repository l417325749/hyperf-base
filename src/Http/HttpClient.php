<?php
declare(strict_types=1);

namespace Hyperf\HyperfBase\Http;

use Exception;
use GuzzleHttp\Client;
use GuzzleHttp\RequestOptions;
use Hyperf\Coroutine\Coroutine;
use Hyperf\Guzzle\HandlerStackFactory;
use Hyperf\HyperfBase\Utils\UtilTrace;
use Psr\Http\Message\ResponseInterface;
use function Hyperf\HyperfBase\logger;
use function Hyperf\HyperfBase\ding;
use function Hyperf\Support\make;

class HttpClient
{

    const METHOD_GET = 'get';
    const METHOD_POST = 'post';
    const REQUESTOPTIONS_XML = 'xml';

    /**
     * @var Client
     */
    protected Client $client;

    /* @string url = domain + path */
    protected string $url = '';
    /* @string domain */
    protected string $domain = '';
    /* @string url path */
    protected string $path = '';
    /* @array url queryParams */
    protected array $queryParams = [];
    /* @array url postParams */
    protected array $postParams = [];
    /* @string request timeout */
    protected int $timeout = 10;
    /* @array request headers */
    protected array $headers = [];
    /* @array request options */
    protected array $options = [];
    /**
     * 是否单独使用协程,单独使用协程时没有返回值(慎用),默认不使用
     * 适用场景: 1.回调不需要等待返回结果; 2.钉钉预警(不要钉钉接口的返回结果)
     * @var bool
     */
    protected bool $useCoroutine = false;
    /* @string ignore request log */
    protected bool $ignoreLog = false;
    /* @string ignore warning */
    protected bool $ignoreWarning = false;

    public function __construct()
    {
        $this->client = make(Client::class, [
            'config' => [
                'handler' => (new HandlerStackFactory())->create([], ['retry' => null]),
                'timeout' => 10,
            ],
        ]);
    }

    public function setUrl(string $url): self
    {
        $this->url = $url;
        return $this;
    }

    /**
     * @return $this
     */
    public function setDomain(string $domain): self
    {
        $this->domain = $domain;
        return $this;
    }

    /**
     * @return $this
     */
    public function setPath(string $path): self
    {
        $this->path = $path;
        return $this;
    }

    /**
     * @return $this
     */
    public function setQueryParams(array $queryParams): self
    {
        $this->queryParams = $queryParams;
        return $this;
    }

    /**
     * @return $this
     */
    public function setPostParams(array $postParams): self
    {
        $this->postParams = $postParams;
        return $this;
    }

    /**
     * @return $this
     */
    public function setTimeout(int $timeout): self
    {
        $this->timeout = $timeout;
        return $this;
    }

    /**
     * @return $this
     */
    public function setHeaders(array $headers): self
    {
        $this->headers = $headers;
        return $this;
    }

    /**
     * @return $this
     */
    public function setOptions(array $options): self
    {
        $this->options = $options;
        return $this;
    }

    /**
     * @return $this
     */
    public function useCoroutine(): self
    {
        $this->useCoroutine = false;
        return $this;
    }

    /**
     * @return $this
     */
    public function setIgnoreLog(): self
    {
        $this->ignoreLog = true;
        return $this;
    }

    /**
     * @return $this
     */
    public function setIgnoreWarning(): self
    {
        $this->ignoreWarning = true;
        return $this;
    }

    /**
     * @return string
     */
    public function get(): string
    {
        return $this->request(self::METHOD_GET);
    }

    /**
     * @return string
     */
    public function postForm(): string
    {
        return $this->request(self::METHOD_POST);
    }

    /**
     * @return string
     */
    public function postJson(): string
    {
        return $this->request(self::METHOD_POST, RequestOptions::JSON);
    }

    /**
     * @return string
     */
    public function postMultipart(): string
    {
        $postData = [];
        foreach ($this->postParams as $k => $v) {
            $postData[] = [
                'name' => $k,
                'contents' => $v,
            ];
        }
        $this->postParams = $postData;
        return $this->request(self::METHOD_POST, RequestOptions::MULTIPART);
    }

    public function request(string $method, string $bodyFormat = RequestOptions::FORM_PARAMS): string
    {
        $options = $this->options;
        $options[RequestOptions::QUERY] = $this->queryParams;
        $options[RequestOptions::HEADERS] = $this->headers;
        if ($this->timeout > 0) {
            $options[RequestOptions::TIMEOUT] = $this->timeout;
        }

        switch ($bodyFormat) {
            case RequestOptions::FORM_PARAMS:
                $options[RequestOptions::FORM_PARAMS] = $this->postParams;
                break;
            case RequestOptions::JSON:
                $options[RequestOptions::JSON] = $this->postParams;
                break;
            case RequestOptions::MULTIPART:
                $options[RequestOptions::MULTIPART] = $this->postParams;
                break;
            case self::REQUESTOPTIONS_XML:
                $options[RequestOptions::BODY] = $this->postParams;
                $options[RequestOptions::HEADERS]['Content-Type'] = 'text/xml; charset=UTF-8';
                break;
            default:
                $options[RequestOptions::BODY] = $this->postParams;
                break;
        }

        $indexStart = (float)microtime(true);

        if ($this->useCoroutine) {
            $setTraceInfo = UtilTrace::setTraceInfo();
            Coroutine::create(function () use ($setTraceInfo, $indexStart, $bodyFormat, $method, $options) {
                UtilTrace::getTraceInfo($setTraceInfo);
                $this->request2($method, $options, $indexStart, $bodyFormat);
            });
            return '';
        }

        return $this->request2($method, $options, $indexStart, $bodyFormat);
    }

    /**
     * @param string $method
     * @param array $options
     * @param float $indexStart
     * @param string $bodyFormat
     * @return string
     * @throws \Psr\Container\ContainerExceptionInterface
     * @throws \Psr\Container\NotFoundExceptionInterface
     */
    private function request2(string $method, array $options, float $indexStart, string $bodyFormat)
    {
        $url = $this->url ?: ($this->domain . $this->path);
        try {
            $response = $this->client->{$method}($url, $options);
            $result = $this->parseResponse($response);
            logger()->info('HttpClient_request_ok', array_filter([
                'cost' => UtilTrace::costTime($indexStart),
                'method' => $method,
                'url' => $url,
                'options' => array_filter($options),
                'bodyFormat' => $bodyFormat,
                'result' => $this->ignoreLog ? '' : $result,
                'getStatusCode' => $response->getStatusCode(),
                'getReasonPhrase' => $response->getReasonPhrase(),
            ]));
            return $result;
        } catch (\Throwable $e) {
            $logData = array_filter([
                'cost' => UtilTrace::costTime($indexStart),
                'method' => $method,
                'url' => $url,
                'bodyFormat' => $bodyFormat,
                'getStatusCode' => $e->getCode(),
                'getReasonPhrase' => $e->getMessage(),
                'options' => array_filter($options),
            ]);
            //写本地日志
            logger()->warning('HttpClient_request_fail', $logData);
            if (!$this->ignoreWarning) {
                ding()->setTitle('HttpClient_request_fail')->setWarnItem($logData)->send();
            }
        }
        return '';
    }

    /**
     * @param ResponseInterface $response
     * @return string
     * @throws Exception
     */
    private function parseResponse(ResponseInterface $response): string
    {
        if ($response->getStatusCode() != 200) {
            throw new Exception($response->getReasonPhrase(), $response->getStatusCode());
        }
        return $response->getBody()->getContents();
    }

}
