<?php

declare(strict_types=1);

namespace Valoric;

/**
 * Structured contextual logger — the observability backbone for the
 * agentic OS. Every autonomous decision is traceable: what the agent saw,
 * what it decided, the outcome, how long it took.
 *
 * Emits JSON lines to stderr so stdout stays machine-readable (HTML, API
 * JSON). Carries correlation context (request id, component) across a
 * flow — a publish request can be traced from API → render → site write.
 *
 * Usage:
 *   Logger::channel('publish')->info('site.published', ['subdomain' => $sub]);
 *   Logger::channel('agent')->with(['req' => $id])->info('eval.start');
 *   Logger::channel('agent')->time('eval.run', fn() => runEvals());
 */
final class Logger
{
    private string $channel;

    /** Correlation context attached to every log from this channel. */
    private array $context = [];

    private static array $channels = [];

    private const LEVELS = ['debug' => 0, 'info' => 1, 'warning' => 2, 'error' => 3];

    private function __construct(string $channel)
    {
        $this->channel = $channel;
    }

    public static function channel(string $channel): self
    {
        return self::$channels[$channel] ??= new self($channel);
    }

    /** Attach correlation context carried on every subsequent log. */
    public function with(array $context): self
    {
        $this->context = array_merge($this->context, $context);
        return $this;
    }

    public function info(string $message, array $context = []): void
    {
        $this->emit('info', $message, $context);
    }

    public function debug(string $message, array $context = []): void
    {
        $this->emit('debug', $message, $context);
    }

    public function warning(string $message, array $context = []): void
    {
        $this->emit('warning', $message, $context);
    }

    public function error(string $message, array $context = []): void
    {
        $this->emit('error', $message, $context);
    }

    /** Run $fn, logging its result + duration with context. */
    public function time(string $message, callable $fn, array $context = []): mixed
    {
        $start = hrtime(true);
        try {
            $result = $fn();
            $this->emit('info', $message, array_merge($context, [
                'ok' => true,
                'ms' => $this->elapsed($start),
            ]));
            return $result;
        } catch (\Throwable $e) {
            $this->emit('error', $message, array_merge($context, [
                'ok' => false,
                'ms' => $this->elapsed($start),
                'error' => $e->getMessage(),
            ]));
            throw $e;
        }
    }

    private function emit(string $level, string $message, array $context): void
    {
        if ((self::LEVELS[$level] ?? 0) < self::LEVELS[getenv('LOG_LEVEL') ?: 'info']) {
            return;
        }

        $entry = array_filter([
            'ts' => gmdate('c'),
            'level' => $level,
            'channel' => $this->channel,
            'msg' => $message,
            'ctx' => array_merge($this->context, $context) ?: null,
        ], fn($v) => $v !== null);

        fwrite(STDERR, json_encode($entry) . "\n");
    }

    private function elapsed(int $start): int
    {
        return (int) round((hrtime(true) - $start) / 1e6);
    }
}
