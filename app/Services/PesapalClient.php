<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\User;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class PesapalClient
{
    /** @return array<string, mixed> */
    public function submitOrder(Payment $payment, User $user): array
    {
        $email = $user->email;
        $phone = $user->phone;

        if (! $email && ! $phone) {
            throw new RuntimeException('Add an email address or phone number to your driver profile before paying online.');
        }

        $names = preg_split('/\s+/', trim($user->name), 2) ?: [];
        $response = $this->request()->withToken($this->token())->post('/Transactions/SubmitOrderRequest', [
            'id' => $payment->reference,
            'currency' => 'TZS',
            'amount' => (float) $payment->amount,
            'description' => 'KasiEV lease payment',
            'callback_url' => $this->publicRouteUrl('api.v1.pesapal.callback'),
            'cancellation_url' => $this->publicRouteUrl('api.v1.pesapal.cancel', ['reference' => $payment->reference]),
            'notification_id' => $this->notificationId(),
            'redirect_mode' => 'TOP_WINDOW',
            'billing_address' => [
                'email_address' => $email,
                'phone_number' => $phone,
                'country_code' => 'TZ',
                'first_name' => $names[0] ?? $user->name,
                'last_name' => $names[1] ?? '',
            ],
        ])->throw()->json();

        if (! is_array($response) || empty($response['redirect_url']) || empty($response['order_tracking_id'])) {
            throw new RuntimeException('Pesapal did not return a valid checkout link.');
        }

        return $response;
    }

    /** @return array<string, mixed> */
    public function transactionStatus(string $trackingId): array
    {
        return $this->request()->withToken($this->token())
            ->get('/Transactions/GetTransactionStatus', ['orderTrackingId' => $trackingId])
            ->throw()
            ->json();
    }

    private function notificationId(): string
    {
        $configuredId = config('services.pesapal.ipn_id');
        if ($configuredId) {
            return (string) $configuredId;
        }

        $notificationUrl = $this->publicRouteUrl('api.v1.pesapal.ipn');
        $cacheKey = 'pesapal_ipn_id_'.sha1(config('services.pesapal.base_url').$notificationUrl);

        return Cache::remember($cacheKey, now()->addDays(30), function () use ($notificationUrl): string {
            $response = $this->request()->withToken($this->token())->post('/URLSetup/RegisterIPN', [
                'url' => $notificationUrl,
                'ipn_notification_type' => 'GET',
            ])->throw()->json();

            if (! is_array($response) || empty($response['ipn_id'])) {
                throw new RuntimeException('Pesapal did not return a registered IPN ID.');
            }

            return $response['ipn_id'];
        });
    }

    private function token(): string
    {
        $consumerKey = config('services.pesapal.consumer_key');
        $consumerSecret = config('services.pesapal.consumer_secret');

        if (! $consumerKey || ! $consumerSecret) {
            throw new RuntimeException('Pesapal sandbox credentials must be configured.');
        }

        $cacheKey = 'pesapal_api_token_'.sha1((string) config('services.pesapal.base_url'));

        return Cache::remember($cacheKey, now()->addMinutes(4), function () use ($consumerKey, $consumerSecret): string {
            $response = $this->request()->post('/Auth/RequestToken', [
                'consumer_key' => $consumerKey,
                'consumer_secret' => $consumerSecret,
            ])->throw()->json();

            if (! is_array($response) || empty($response['token'])) {
                throw new RuntimeException('Pesapal did not return an API access token.');
            }

            return $response['token'];
        });
    }

    private function request(): PendingRequest
    {
        return Http::baseUrl(rtrim((string) config('services.pesapal.base_url'), '/'))
            ->acceptJson()
            ->asJson()
            ->connectTimeout(5)
            ->timeout(15);
    }

    /** @param array<string, int|string> $parameters */
    private function publicRouteUrl(string $routeName, array $parameters = []): string
    {
        $baseUrl = rtrim((string) (config('services.pesapal.public_base_url') ?: config('app.url')), '/');

        return $baseUrl.route($routeName, $parameters, false);
    }
}
