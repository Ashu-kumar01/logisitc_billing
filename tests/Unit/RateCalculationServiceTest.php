<?php

namespace Tests\Unit;

use App\Services\RateCalculationService;
use PHPUnit\Framework\TestCase;

class RateCalculationServiceTest extends TestCase
{
    public function test_quantity_and_fixed_rate_calculations_use_exact_decimal_math(): void
    {
        $service = new RateCalculationService();

        // 4 * 40 = 160.00
        $this->assertSame('160.00', $service->computeCharge('4', 'per_piece', '40.00', '0.00'));

        // Decimal quantity: 2.555 * 100 = 255.50
        $this->assertSame('255.50', $service->computeCharge('2.555', 'per_kg', '100.00', '0.00'));

        // Minimum charge enforcement: 2 * 55 = 110 < 150 => 150.00
        $this->assertSame('150.00', $service->computeCharge('2', 'per_piece', '55.00', '150.00'));

        // Fixed / Per Trip ignores quantity multiplier
        $this->assertSame('100.00', $service->computeCharge('12', 'fixed', '100.00', '0.00'));
        $this->assertSame('120.00', $service->computeCharge('8', 'per_trip', '120.00', '0.00'));
    }
}
