<?php

namespace App\Services;

class CloudflareWebhookVerifier
{
    public function verify(string $rawBody, ?string $signatureHeader): bool
    {
        $secret = config('services.cloudflare.stream.webhook_secret');

        if (! is_string($secret) || $secret === '' || ! is_string($signatureHeader)) {
            return false;
        }

        $parts = [];

        foreach (explode(',', $signatureHeader) as $part) {
            [$key, $value] = array_pad(explode('=', trim($part), 2), 2, null);

            if (is_string($key) && is_string($value)) {
                $parts[$key] = $value;
            }
        }

        $timestamp = $parts['time'] ?? null;
        $signature = $parts['sig1'] ?? null;

        if (
            ! is_string($timestamp)
            || ! ctype_digit($timestamp)
            || ! is_string($signature)
            || ! preg_match('/^[a-f0-9]{64}$/i', $signature)
            || abs(time() - (int) $timestamp) > 300
        ) {
            return false;
        }

        return hash_equals(
            hash_hmac('sha256', $timestamp.'.'.$rawBody, $secret),
            strtolower($signature),
        );
    }
}
