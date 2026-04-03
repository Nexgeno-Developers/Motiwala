<?php

namespace App\Support;

use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Structured logging for PayU and manual payment flows.
 * Writes to the "payment" channel (storage/logs/payment-*.log), not laravel.log.
 */
final class PaymentLog
{
    public const CHANNEL = 'payment';

    public static function info(string $event, array $context = []): void
    {
        Log::channel(self::CHANNEL)->info($event, self::mergeBase($context));
    }

    public static function warning(string $event, array $context = []): void
    {
        Log::channel(self::CHANNEL)->warning($event, self::mergeBase($context));
    }

    public static function error(string $event, array $context = []): void
    {
        Log::channel(self::CHANNEL)->error($event, self::mergeBase($context));
    }

    public static function exception(string $event, Throwable $e, array $context = []): void
    {
        Log::channel(self::CHANNEL)->error($event, self::mergeBase(array_merge($context, [
            'exception' => $e::class,
            'message' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
        ])));
    }

    /**
     * Redact sensitive POST fields before logging full payloads.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function sanitizeGatewayPayload(array $data): array
    {
        $redact = ['hash', 'salt', 'cardnum', 'ccnum', 'cvv', 'password'];
        $out = $data;
        foreach ($redact as $key) {
            if (array_key_exists($key, $out)) {
                $out[$key] = '***';
            }
        }

        return $out;
    }

    private static function mergeBase(array $context): array
    {
        return array_merge([
            'ts' => now()->toIso8601String(),
        ], $context);
    }
}
