<?php

namespace Tests\Unit;

use App\Services\RemitaPaymentService;
use App\Services\PgHostelPinFee;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RemitaPgHostelPaymentConfigTest extends TestCase
{
    public function test_pg_hostel_invoice_uses_pg_service_type_charge_and_beneficiary_accounts(): void
    {
        config([
            'services.remita_pg.merchant_id' => 'pg-merchant-test',
            'services.remita_pg.api_key' => 'pg-api-key-test',
            'services.remita_pg.public_key' => 'pg-public-key-test',
            'services.remita_pg.base_url' => 'https://login.remita.net',
            'services.remita_pg.service_type_id' => 'old-profile-service',
        ]);

        $prepared = RemitaPaymentService::prepare(
            'hostel',
            2000,
            'test-order-1',
            ['name' => 'PG HOSTEL TEST', 'email' => 'student@example.test', 'phone' => '08000000000'],
            'HOSTEL-PIN/FEES',
            [],
            null,
            ['key' => 'pg'],
            [
                'service' => [
                    'service_type_id' => 'pg-hostel-service',
                    'active' => true,
                    'split_enabled' => true,
                    'surcharge' => 500,
                ],
                'split_settings' => [
                    'enabled' => true,
                    'beneficiaries' => [
                        ['label' => 'PG e-Revenue', 'account_number' => '1111111111', 'bank_code' => '000', 'percentage' => 60],
                        ['label' => 'PG Hostel', 'account_number' => '2222222222', 'bank_code' => '000', 'percentage' => 20],
                        ['label' => 'PG College', 'account_number' => '3333333333', 'bank_code' => '000', 'percentage' => 20],
                    ],
                ],
            ]
        );

        $this->assertSame('pg-hostel-service', $prepared['service_type_id']);
        $this->assertSame('2500', $prepared['payload']['amount']);
        $this->assertSame(500.0, $prepared['surcharge_amount']);
        $this->assertSame(['1111111111', '2222222222', '3333333333'], array_column($prepared['line_items'], 'beneficiaryAccount'));
        $this->assertSame('pg-merchant-test', $prepared['remita_profile']['merchant_id']);
    }

    public function test_pg_hostel_payment_fails_closed_when_pg_settings_are_missing(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('PG Remita payment settings are unavailable.');

        RemitaPaymentService::prepare(
            'hostel', 2000, 'test-order-2', ['name' => 'TEST'], 'HOSTEL-PIN/FEES', [], null, ['key' => 'pg']
        );
    }

    public function test_pg_pin_lookup_returns_pg_payment_resources_from_authenticated_endpoint(): void
    {
        config([
            'app.pg_hostel_pin_fee_api_url' => 'https://pg.example.test/internal/hostel/pin-fee',
            'app.pg_profile_api_key' => 'shared-test-key',
        ]);
        Http::fake([
            'https://pg.example.test/internal/hostel/pin-fee' => Http::response([
                'success' => true,
                'data' => [
                    'fee' => 2500,
                    'service' => ['service_type_id' => 'pg-hostel-service', 'active' => true, 'split_enabled' => true, 'surcharge' => 500],
                    'split_settings' => ['enabled' => true, 'beneficiaries' => [
                        ['label' => 'PG e-Revenue', 'account_number' => '1111111111', 'bank_code' => '000', 'percentage' => 100],
                    ]],
                ],
            ]),
        ]);

        $config = app(PgHostelPinFee::class)->getConfig();

        $this->assertSame(2500.0, $config['fee']);
        $this->assertSame('pg-hostel-service', $config['service']['service_type_id']);
        $this->assertTrue($config['split_settings']['enabled']);
        $this->assertSame('1111111111', $config['split_settings']['beneficiaries'][0]['account_number']);
        Http::assertSent(static fn (Request $request): bool => $request->hasHeader('X-API-Key', 'shared-test-key'));
    }
}
