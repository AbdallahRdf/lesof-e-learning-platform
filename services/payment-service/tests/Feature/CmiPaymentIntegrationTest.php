<?php

namespace Tests\Feature;

use App\Enums\PaymentMethodType;
use App\Enums\PaymentStatus;
use App\Enums\PurchasableType;
use App\Enums\Role;
use App\Jobs\PaymentSucceeded;
use App\Models\GatewayPayment;
use App\Models\Payment;
use App\Services\Cmi\CmiHashService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CmiPaymentIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private string $userId;

    private string $purchasableId;

    private CmiHashService $cmiHashService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->userId = fake()->uuid();
        $this->purchasableId = fake()->uuid();
        $this->cmiHashService = app(CmiHashService::class);

        config([
            'services.cmi.client_id' => '600000000',
            'services.cmi.store_key' => 'TEST_STORE_KEY',
            'services.cmi.gateway_url' => 'https://testpayment.cmi.co.ma/fim/est3Dgate',
            'services.cmi.ok_url' => 'https://localhost:3000/payments/cmi/success',
            'services.cmi.fail_url' => 'https://localhost:3000/payments/cmi/failure',
            'services.cmi.shop_url' => 'https://localhost:3000/checkout',
            'services.cmi.callback_url' => 'https://localhost:8000/api/payments/cmi/callback',
            'services.cmi.store_type' => '3D_PAY_HOSTING',
            'services.cmi.hash_algorithm' => 'ver3',
            'services.cmi.encoding' => 'UTF-8',
            'services.internal.token' => 'phpunit_internal_service_token',
        ]);
    }

    private function fakePurchasableService(float $price = 199.99): void
    {
        Http::fake([
            '*' => Http::response([
                'can_purchase' => true,
                'title' => 'Advanced Laravel',
                'slug' => 'advanced-laravel',
                'price' => $price,
                'currency' => 'MAD',
            ], 200),
        ]);
    }

    private function createPendingCmiPayment(float $amount = 199.99): Payment
    {
        $gatewayPayment = GatewayPayment::factory()->create([
            'provider_name' => 'cmi',
            'provider_transaction_id' => null,
        ]);

        return Payment::factory()->create([
            'user_id' => $this->userId,
            'purchasable_type' => PurchasableType::COURSE,
            'purchasable_id' => $this->purchasableId,
            'status' => PaymentStatus::PENDING,
            'payment_method_type' => PaymentMethodType::GATEWAY_PAYMENT,
            'payment_method_id' => $gatewayPayment->id,
            'amount' => $amount,
            'currency' => 'MAD',
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function buildCallbackPayload(Payment $payment, array $overrides = []): array
    {
        $payload = array_merge([
            'clientid' => config('services.cmi.client_id'),
            'amount' => number_format((float) (string) $payment->amount->getAmount(), 2, '.', ''),
            'currency' => '504',
            'oid' => $payment->id,
            'ProcReturnCode' => '00',
            'TransId' => 'TXN-' . fake()->uuid(),
            'Response' => 'Approved',
            'encoding' => 'UTF-8',
            'hashAlgorithm' => 'ver3',
        ], $overrides);

        $payload['HASH'] = $this->cmiHashService->generate(
            $payload,
            config('services.cmi.store_key')
        );

        return $payload;
    }

    // -------------------------------------------------------
    // POST /api/payments/cmi/initiate
    // -------------------------------------------------------

    public function test_initiate_creates_pending_payment_and_returns_signed_form_parameters(): void
    {
        Bus::fake();
        $this->fakePurchasableService();

        $response = $this->postJson(
            '/api/payments/cmi/initiate',
            [
                'purchasable_type' => PurchasableType::COURSE->value,
                'purchasable_id' => $this->purchasableId,
            ],
            $this->getAuthHeaders(Role::USER->value, $this->userId)
        );

        $response->assertStatus(200)
            ->assertJsonPath('gateway_url', config('services.cmi.gateway_url'))
            ->assertJsonStructure([
                'payment_id',
                'gateway_url',
                'form_parameters' => [
                    'clientid',
                    'amount',
                    'currency',
                    'oid',
                    'okUrl',
                    'failUrl',
                    'shopurl',
                    'CallbackURL',
                    'storetype',
                    'rnd',
                    'hashAlgorithm',
                    'HASH',
                ],
            ])
            ->assertJsonPath('form_parameters.currency', '504')
            ->assertJsonPath('form_parameters.storetype', '3D_PAY_HOSTING')
            ->assertJsonPath('form_parameters.hashAlgorithm', 'ver3');

        $paymentId = $response->json('payment_id');
        $formParameters = $response->json('form_parameters');

        $this->assertTrue($this->cmiHashService->verify(
            $formParameters,
            config('services.cmi.store_key')
        ));

        $this->assertDatabaseHas('payments', [
            'id' => $paymentId,
            'user_id' => $this->userId,
            'status' => PaymentStatus::PENDING->value,
            'payment_method_type' => PaymentMethodType::GATEWAY_PAYMENT->value,
            'currency' => 'MAD',
        ]);

        $this->assertDatabaseHas('gateway_payments', [
            'provider_name' => 'cmi',
            'provider_transaction_id' => null,
        ]);
    }

    // -------------------------------------------------------
    // POST /api/payments/cmi/callback
    // -------------------------------------------------------

    public function test_successful_callback_updates_payment_and_returns_postauth(): void
    {
        Bus::fake();

        $payment = $this->createPendingCmiPayment();
        $payload = $this->buildCallbackPayload($payment);

        $response = $this->post(
            '/api/payments/cmi/callback',
            $payload
        );

        $response->assertStatus(200);
        $this->assertSame('ACTION=POSTAUTH', $response->getContent());

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => PaymentStatus::SUCCESS->value,
        ]);

        $this->assertDatabaseHas('gateway_payments', [
            'id' => $payment->payment_method_id,
            'provider_transaction_id' => $payload['TransId'],
        ]);

        Bus::assertDispatchedTimes(PaymentSucceeded::class, 1);
    }

    public function test_callback_rejects_amount_tampering(): void
    {
        Bus::fake();

        $payment = $this->createPendingCmiPayment(199.99);
        $payload = $this->buildCallbackPayload($payment, [
            'amount' => '99.99',
        ]);

        $response = $this->post(
            '/api/payments/cmi/callback',
            $payload
        );

        $response->assertStatus(403);

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => PaymentStatus::PENDING->value,
        ]);

        Bus::assertNotDispatched(PaymentSucceeded::class);
    }
}
