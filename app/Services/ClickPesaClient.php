<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\User;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class ClickPesaClient
{
    /** @return array<string, mixed> */
    public function submitCheckout(Payment $payment, User $user): array
    {
        $credentials = $this->credentials((int) $payment->agency_id);
        $orderReference = 'KV'.strtoupper(substr(hash('sha256', (string) $payment->reference), 0, 18));
        $payload = [
            'totalPrice' => number_format((float) $payment->amount, 2, '.', ''),
            'orderReference' => $orderReference,
            'orderCurrency' => 'TZS',
            'customerName' => $user->name,
            'customerEmail' => $user->email,
            'customerPhone' => $this->tanzaniaPhoneNumber($user->phone),
            'description' => 'KasiEV lease payment',
            'callbackUrl' => $this->publicRouteUrl('api.v1.clickpesa.callback'),
        ];

        if (! empty($credentials['checksum_key'])) {
            $payload['checksum'] = $this->checksum($payload, (string) $credentials['checksum_key']);
        }

        $response = $this->request($credentials)->post('/checkout-link/generate-checkout-url', $payload)
            ->throw()
            ->json();

        if (! is_array($response) || empty($response['checkoutLink'])) {
            throw new RuntimeException('ClickPesa did not return a valid hosted checkout link.');
        }

        return [
            'checkout_url' => (string) $response['checkoutLink'],
            'order_reference' => $orderReference,
        ];
    }

    /** @return array<string, mixed> */
    public function paymentStatus(Payment $payment): array
    {
        $orderReference = (string) $payment->clickpesa_order_reference;
        if ($orderReference === '') {
            throw new RuntimeException('ClickPesa order reference is missing.');
        }

        $response = $this->request($this->credentials((int) $payment->agency_id))
            ->get('/payments/'.rawurlencode($orderReference))
            ->throw()
            ->json();

        if (! is_array($response)) {
            throw new RuntimeException('ClickPesa returned an invalid payment status response.');
        }

        foreach ($response as $item) {
            if (is_array($item) && ($item['orderReference'] ?? null) === $orderReference) {
                return $item;
            }
        }

        throw new RuntimeException('ClickPesa did not return a status for this order reference.');
    }

    public function isConfiguredForAgency(int $agencyId): bool
    {
        $credentials = config('services.clickpesa.agencies.'.$agencyId);

        return is_array($credentials)
            && ! empty($credentials['client_id'])
            && ! empty($credentials['api_key'])
            && ! empty(config('services.clickpesa.public_base_url'));
    }

    private function request(array $credentials): PendingRequest
    {
        return Http::baseUrl(rtrim((string) config('services.clickpesa.base_url'), '/'))
            ->withHeaders(['Authorization' => $this->token($credentials)])
            ->acceptJson()
            ->asJson()
            ->connectTimeout(5)
            ->timeout(20);
    }

    /** @return array<string, mixed> */
    private function credentials(int $agencyId): array
    {
        $credentials = config('services.clickpesa.agencies.'.$agencyId);

        if (! is_array($credentials) || empty($credentials['client_id']) || empty($credentials['api_key'])) {
            throw new RuntimeException('ClickPesa credentials are not configured for this agency.');
        }

        return $credentials;
    }

    /** @param array<string, mixed> $credentials */
    private function token(array $credentials): string
    {
        $clientId = (string) $credentials['client_id'];
        $cacheKey = 'clickpesa_api_token_'.sha1($clientId);

        return Cache::remember($cacheKey, now()->addMinutes(55), function () use ($credentials): string {
            $response = Http::baseUrl(rtrim((string) config('services.clickpesa.base_url'), '/'))
                ->withHeaders([
                    'client-id' => (string) $credentials['client_id'],
                    'api-key' => (string) $credentials['api_key'],
                ])
                ->acceptJson()
                ->connectTimeout(5)
                ->timeout(15)
                ->post('/generate-token')
                ->throw()
                ->json();

            if (! is_array($response) || empty($response['token'])) {
                throw new RuntimeException('ClickPesa did not return an API authorization token.');
            }

            return (string) $response['token'];
        });
    }

    private function tanzaniaPhoneNumber(?string $phone): ?string
    {
        if (! $phone) {
            return null;
        }

        $phone = preg_replace('/\D+/', '', $phone) ?? '';
        if (str_starts_with($phone, '0')) {
            return '255'.substr($phone, 1);
        }

        return str_starts_with($phone, '255') ? $phone : '255'.$phone;
    }

    /** @param array<string, mixed> $payload */
    private function checksum(array $payload, string $checksumKey): string
    {
        ksort($payload);
        $encodedPayload = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        return hash_hmac('sha256', $encodedPayload, $checksumKey);
    }

    private function publicRouteUrl(string $routeName): string
    {
        $baseUrl = rtrim((string) config('services.clickpesa.public_base_url'), '/');

        if ($baseUrl === '') {
            throw new RuntimeException('ClickPesa public API base URL is not configured.');
        }

        return $baseUrl.route($routeName, [], false);
    }
}
