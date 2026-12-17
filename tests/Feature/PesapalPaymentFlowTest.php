<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PesapalPaymentFlowTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('payments', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('organisation_id');
            $table->unsignedBigInteger('agency_id');
            $table->unsignedBigInteger('driver_id');
            $table->unsignedBigInteger('lease_id');
            $table->unsignedBigInteger('installment_id')->nullable();
            $table->decimal('amount', 12, 2);
            $table->unsignedSmallInteger('installments_covered');
            $table->date('due_through');
            $table->string('payment_method');
            $table->string('source');
            $table->string('status');
            $table->string('reference')->nullable();
            $table->timestamp('submitted_at');
            $table->timestamp('driver_submitted_at')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('pesapal_tracking_id')->nullable();
            $table->string('pesapal_status')->nullable();
            $table->text('pesapal_checkout_url')->nullable();
            $table->timestamps();
        });
    }

    public function test_completed_pesapal_notification_waits_for_driver_submission_and_agent_review(): void
    {
        config([
            'services.pesapal.base_url' => 'https://cybqa.pesapal.com/pesapalv3/api',
            'services.pesapal.consumer_key' => 'sandbox-key',
            'services.pesapal.consumer_secret' => 'sandbox-secret',
        ]);
        Cache::flush();
        Http::fake(function (ClientRequest $request) {
            if (str_ends_with((string) parse_url($request->url(), PHP_URL_PATH), '/Auth/RequestToken')) {
                return Http::response(['token' => 'sandbox-token'], 200);
            }

            if (str_ends_with((string) parse_url($request->url(), PHP_URL_PATH), '/Transactions/GetTransactionStatus')) {
                return Http::response([
                    'merchant_reference' => 'KASIEVPAYTESTREFERENCE',
                    'amount' => 400,
                    'currency' => 'TZS',
                    'payment_status_description' => 'COMPLETED',
                ], 200);
            }

            return Http::response([], 404);
        });

        DB::table('payments')->insert([
            'id' => 1,
            'organisation_id' => 1,
            'agency_id' => 1,
            'driver_id' => 1,
            'lease_id' => 1,
            'installment_id' => 1,
            'amount' => '400.00',
            'installments_covered' => 1,
            'due_through' => now()->toDateString(),
            'payment_method' => 'pesapal',
            'source' => 'driver_app',
            'status' => 'pending',
            'reference' => 'KASIEVPAYTESTREFERENCE',
            'submitted_at' => now(),
            'pesapal_tracking_id' => 'sandbox-tracking-id',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->postJson('/api/v1/pesapal/ipn', [
            'OrderTrackingId' => 'sandbox-tracking-id',
            'OrderMerchantReference' => 'KASIEVPAYTESTREFERENCE',
        ])->assertOk();

        $this->assertDatabaseHas('payments', [
            'id' => 1,
            'status' => 'pending',
            'pesapal_status' => 'COMPLETED',
            'driver_submitted_at' => null,
        ]);
    }
}
