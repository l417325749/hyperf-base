<?php
declare(strict_types=1);

namespace Hyperf\HyperfBase\Es;

use Elasticsearch\ClientBuilder;
use Elasticsearch\Client;
use Hyperf\Guzzle\RingPHP\PoolHandler;
use Swoole\Coroutine;
use function Hyperf\Config\config;
use function Hyperf\Support\make;

class EsClient
{
    protected string $index = '';
    protected array $query = [];
    protected array $_source = [];
    protected int $limit = 0;
    protected Client $client;

    public function __construct(array $config = [])
    {
        $config = $config ?: config('elasticsearch');
        $hosts = $config['nodes'] ?? [[
            'host' => 'test.base-service.es.beijingyuanxin.com', // 域名
            'port' => '9200', // 端口
            'scheme' => 'http', // 协议
            'path' => '', // path
            'user' => 'elastic', // 账号
            'pass' => 'NXDb06sF6POj5kpc' // 密码
        ]];
        $option = $config['option'] ?? ['max_connections' => 50];
        $builder = ClientBuilder::create();
        if (Coroutine::getCid() > 0) {
            $builder->setHandler(make(PoolHandler::class, ['option' => $option]));
        }

        $this->client = $builder->setHosts($hosts)->build();
    }

    /**
     * @return Client
     */
    public function getClient(): Client
    {
        return $this->client;
    }

    public function setIndex(string $index): self
    {
        $this->index = $index;
        return $this;
    }

    /**
     * @param array $_source
     * @return $this
     */
    public function source(array $_source): self
    {
        $this->_source = $_source;
        return $this;
    }

    /**
     * @param array $order
     * @return $this
     */
    public function sort(array $order): self
    {
        $this->query['body']['sort'] = $order;
        return $this;
    }

    public function highlight($highlight = [])
    {
        if ($highlight) {
            $this->query['body']['highlight'] = $highlight;
        }
        return $this;
    }

    public function query($query, $functions = [])
    {
        $this->query = [
            'index' => $this->index,
            'type' => '_doc',
            'body' => [
                'track_total_hits' => true,
                'query' => $query,
            ]
        ];
        if ($functions) {
            $this->query['index'] = $this->index;
            $this->query['type'] = '_doc';
            $this->query['body'] = [
                'track_total_hits' => true,
                'query' => [
                    'function_score' => [
                        'query' => $query,
                        'functions' => $functions,
                        'score_mode' => 'sum',
                        'boost_mode' => 'sum'
                    ]
                ]
            ];
        }
    }

    /**
     * @param int $offset
     * @return $this
     */
    public function offset(int $offset): self
    {
        $this->query['body']['from'] = $offset;
        return $this;
    }

    /**
     * @param int $limit
     * @return $this
     */
    public function limit(int $limit): self
    {
        $this->query['body']['size'] = $limit;
        return $this;
    }

    /**
     * @return int
     */
    public function count(): int
    {
        unset($this->query['body']['track_total_hits']);
        $total = $this->client->count($this->query) ?: [];
        return !empty($total['count']) ? (int)$total['count'] : 0;
    }

    /**
     * @param array $aggs
     * @return array
     */
    public function aggs(array $aggs): array
    {
        $this->query['body']['aggs'] = $aggs;
        $result = $this->client->search($this->query);
        $list = $result['aggregations']['aggs_list']['buckets'] ?? [];
        $total = $result['aggregations']['aggs_total']['count'] ?? 0;
        return [
            'data' => $list,
            'total' => $total
        ];
    }

    /**
     * @return array
     */
    public function all(): array
    {
        $result = $this->client->search($this->query);
        $list = $result['hits']['hits'] ?? [];
        $array = [];
        if (!empty($list)) {
            foreach ($list as $key => $item) {
                $array[$key] = $item['_source'];
                if (isset($item['highlight'])) {
                    $array[$key]['highlight'] = $item['highlight'];
                }
                if (isset($item['sort'])) {
                    $array[$key]['sort'] = $item['sort'];
                }
            }
        }
        $total = $result['hits']['total']['value'] ?? 0;
        return [
            'data' => $array,
            'total' => $total
        ];
    }

    /**
     * @param $id
     * @return bool
     */
    public function exists($id): bool
    {
        $params = [
            'index' => $this->index,
            'type' => '_doc',
            'id' => $id,
        ];
        return $this->client->exists($params);
    }

    /**
     * @param int|string $id
     * @param array $data
     * @return array|callable
     */
    public function saveDoc(int|string $id, array $data): array|callable
    {
        $params = [
            'index' => $this->index,
            'type' => '_doc',
            'id' => $id,
            'body' => [
                'doc' => $data,
            ],
        ];

        return $this->client->update($params);
    }

    /**
     * @param int|string $id
     * @param array $data
     * @return array|callable
     */
    public function createDoc(int|string $id, array $data): array|callable
    {
        $params = [
            'index' => $this->index,
            'type' => '_doc',
            'id' => $id,
            'body' => [
                'doc' => $data,
            ],
        ];

        return $this->client->create($params);
    }

    /**
     * @param int|string $id
     * @return array
     */
    public function findOne(int|string $id): array
    {
        $params = [
            'index' => $this->index,
            'type' => '_doc',
            'id' => $id,
        ];
        if ($this->_source) {
            $params['_source'] = $this->_source;
        }
        $response = $this->client->get($params) ?: [];
        return $response['_source'] ?? [];
    }


    /**
     * @param int|string $id
     * @return array|callable
     */
    public function deleteDoc(int|string $id): array|callable
    {
        $params = [
            'index' => $this->index,
            'id' => $id,
        ];
        return $this->client->delete($params);
    }


}
