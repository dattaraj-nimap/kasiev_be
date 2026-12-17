<?php

namespace Tests\Unit;

use App\Models\Payment;
use App\Models\User;
use App\Services\PesapalClient;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class PesapalClientTest extends TestCase
{
    public function test_it_authenticates_and_creates_a_sandbox_checkout_order(): void
    {
        config([
            'services.pesapal.base_url' => 'https://cybqa.pesapal.com/pesapalv3/api',
            'services.pesapal.consumer_key' => 'sandbox-key',
            'services.pesapal.consumer_secret' => 'sandbox-secret',
            'services.pesapal.ipn_id' => null,
        ]);
        Cache::flush();
        Http::fake([
            '*Auth/RequestToken' => Http::response(['token' => 'sandbox-token'], 200),
            '*URLSetup/RegisterIPN' => Http::response(['ipn_id' => 'test-ipn-id'], 200),
            '*Transactions/SubmitOrderRequest' => Http::response([
                'order_tracking_id' => 'tracking-id',
                'redirect_url' => 'https://cybqa.pesapal.com/checkout',
            ], 200),
        ]);

        $payment = new Payment(['amount' => '100.00', 'reference' => 'KASIEVPAY15']);
        $payment->setAttribute('id', 15);
        $user = new User(['name' => 'Test Driver', 'email' => 'driver@example.test', 'phone' => '255700000000']);

        $result = app(PesapalClient::class)->submitOrder($payment, $user);

        $this->assertSame('https://cybqa.pesapal.com/checkout', $result['redirect_url']);
        Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/Auth/RequestToken')
            && $request['consumer_key'] === 'sandbox-key'
            && $request['consumer_secret'] === 'sandbox-secret');
        Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/URLSetup/RegisterIPN')
            && $request->hasHeader('Authorization', 'Bearer sandbox-token')
            && $request['ipn_notification_type'] === 'GET');
        Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/Transactions/SubmitOrderRequest')
            && $request->hasHeader('Authorization', 'Bearer sandbox-token')
            && $request['id'] === 'KASIEVPAY15'
            && $request['currency'] === 'TZS'
            && $request['amount'] === 100.0
            && $request['notification_id'] === 'test-ipn-id');
    }

    public function test_it_rejects_a_user_without_billing_contact_details(): void
    {
        $payment = new Payment(['amount' => '100.00', 'reference' => 'KASIEVPAY15']);
        $payment->setAttribute('id', 15);
        $user = new User(['name' => 'Test Driver']);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Add an email address or phone number');

        app(PesapalClient::class)->submitOrder($payment, $user);
    }

    public function test_it_does_not_expose_pesapal_checkout_details_when_serializing_a_payment(): void
    {
        $payment = new Payment([
            'pesapal_tracking_id' => 'tracking-id',
            'pesapal_status' => 'PENDING',
            'pesapal_checkout_url' => 'https://cybqa.pesapal.com/checkout',
        ]);

        $serializedPayment = $payment->toArray();

        $this->assertArrayNotHasKey('pesapal_tracking_id', $serializedPayment);
        $this->assertArrayNotHasKey('pesapal_status', $serializedPayment);
        $this->assertArrayNotHasKey('pesapal_checkout_url', $serializedPayment);
    }
}
