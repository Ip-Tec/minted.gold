<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Small wrapper around the Paystack REST API.
 * Amounts are passed in naira and sent to Paystack in kobo.
 */
class Paystack
{
    public function isConfigured(): bool
    {
        return filled(config('services.paystack.secret_key'));
    }

    /**
     * Start a payment. Returns Paystack's authorization_url to send the shopper to.
     */
    public function initialize(string $email, float $amount, string $reference, string $callbackUrl, array $metadata = []): string
    {
        $response = $this->client()->post('/transaction/initialize', [
            'email' => $email,
            'amount' => self::toKobo($amount),
            'currency' => config('services.paystack.currency', 'NGN'),
            'reference' => $reference,
            'callback_url' => $callbackUrl,
            'metadata' => $metadata,
        ]);

        if (! $response->successful() || ! $response->json('status') || ! $response->json('data.authorization_url')) {
            throw new RuntimeException('Paystack could not start the payment: ' . ($response->json('message') ?? 'HTTP ' . $response->status()));
        }

        return $response->json('data.authorization_url');
    }

    /**
     * Ask Paystack how a payment went. Returns the "data" block, or null.
     */
    public function verify(string $reference): ?array
    {
        $response = $this->client()->get('/transaction/verify/' . rawurlencode($reference));

        if (! $response->successful() || ! $response->json('status')) {
            return null;
        }

        return $response->json('data');
    }

    /**
     * True when a webhook body really came from Paystack.
     */
    public function hasValidSignature(string $payload, ?string $signature): bool
    {
        $secret = (string) config('services.paystack.secret_key');

        return $secret !== '' && $signature !== null
            && hash_equals(hash_hmac('sha512', $payload, $secret), $signature);
    }

    public static function toKobo(float $amount): int
    {
        return (int) round($amount * 100);
    }

    private function client()
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('PAYSTACK_SECRET_KEY is not set.');
        }

        return Http::baseUrl(rtrim(config('services.paystack.base_url'), '/'))
            ->withToken(config('services.paystack.secret_key'))
            ->acceptJson()
            ->timeout(20);
    }
}
