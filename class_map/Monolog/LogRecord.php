<?php
declare(strict_types=1);

/*
 * This file is part of the Monolog package.
 *
 * (c) Jordi Boggiano <j.boggiano@seld.be>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Monolog;

use ArrayAccess;

/**
 * Monolog log record
 *
 * @author Jordi Boggiano <j.boggiano@seld.be>
 * @template-implements ArrayAccess<'message'|'level'|'context'|'level_name'|'channel'|'datetime'|'extra'|'total_use_time'|'single_use_time'|'traceId'|'open_tracing_id'|'module', int|string|\DateTimeImmutable|array<mixed>>
 */
class LogRecord implements ArrayAccess
{
    private const MODIFIABLE_FIELDS = [
        'extra' => true,
        'formatted' => true,
        'total_use_time' => true,
        'single_use_time' => true,
        'traceId' => true,
        'open_tracing_id' => true,
        'module' => true,
    ];

    public function __construct(
        public readonly \DateTimeImmutable $datetime,
        public readonly string             $channel,
        public readonly Level              $level,
        public readonly string             $message,
        /** @var array<mixed> */
        public readonly array              $context = [],
        /** @var array<mixed> */
        public array                       $extra = [],
        public float                       $total_use_time = 0.0,
        public float                       $single_use_time = 0.0,
        public string                      $traceId = '',
        public string                      $open_tracing_id = '',
        public string                      $module = '',
        public mixed                       $formatted = null,
    )
    {
    }

    public function offsetSet(mixed $offset, mixed $value): void
    {
        if ($offset === 'total_use_time') {
            $this->total_use_time = $value;
            return;
        }
        if ($offset === 'single_use_time') {
            $this->single_use_time = $value;
            return;
        }
        if ($offset === 'traceId') {
            $this->traceId = $value;
            return;
        }
        if ($offset === 'open_tracing_id') {
            $this->open_tracing_id = $value;
            return;
        }
        if ($offset === 'module') {
            $this->module = $value;
            return;
        }
        if ($offset === 'extra') {
            if (!is_array($value)) {
                throw new \InvalidArgumentException('extra must be an array');
            }

            $this->extra = $value;

            return;
        }

        if ($offset === 'formatted') {
            $this->formatted = $value;

            return;
        }

        throw new \LogicException('Unsupported operation: setting ' . $offset);
    }

    public function offsetExists(mixed $offset): bool
    {
        if ($offset === 'level_name') {
            return true;
        }

        return isset($this->{$offset});
    }

    public function offsetUnset(mixed $offset): void
    {
        throw new \LogicException('Unsupported operation');
    }

    public function &offsetGet(mixed $offset): mixed
    {
        if ($offset === 'level_name' || $offset === 'level') {
            // avoid returning readonly props by ref as this is illegal
            if ($offset === 'level_name') {
                $copy = $this->level->getName();
            } else {
                $copy = $this->level->value;
            }

            return $copy;
        }

        if (isset(self::MODIFIABLE_FIELDS[$offset])) {
            return $this->{$offset};
        }

        // avoid returning readonly props by ref as this is illegal
        $copy = $this->{$offset};

        return $copy;
    }

    /**
     * @phpstan-return array{message: string, context: mixed[], level: value-of<Level::VALUES>, level_name: value-of<Level::NAMES>, channel: string, datetime: \DateTimeImmutable, extra: mixed[], total_use_time: float, single_use_time: float, traceId: string, open_tracing_id: string, module: string}
     */
    public function toArray(): array
    {
        return [
            'message' => $this->message,
            'context' => $this->context,
            'level' => $this->level->value,
            'level_name' => $this->level->getName(),
            'channel' => $this->channel,
            'datetime' => $this->datetime,
            'extra' => $this->extra,
            'total_use_time' => $this->total_use_time,
            'single_use_time' => $this->single_use_time,
            'traceId' => $this->traceId,
            'open_tracing_id' => $this->open_tracing_id,
            'module' => $this->module,
        ];
    }

    public function with(mixed ...$args): self
    {
        foreach (['message', 'context', 'level', 'channel', 'datetime', 'extra'] as $prop) {
            $args[$prop] ??= $this->{$prop};
        }

        return new self(...$args);
    }
}
