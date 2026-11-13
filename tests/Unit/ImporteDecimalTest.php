<?php

namespace Tests\Unit;

use App\Services\Finanzas\ImporteDecimal;
use PHPUnit\Framework\TestCase;

class ImporteDecimalTest extends TestCase
{
    public function test_decimal_conversion_handles_positive_and_negative_cash_flow(): void
    {
        $this->assertSame('17500.00', ImporteDecimal::multiplicarCantidadPorPrecio('50', '350'));
        $this->assertSame('-50.25', ImporteDecimal::desdeUnidades(-5025, 2));
        $this->assertSame(100000, ImporteDecimal::aUnidades('1000.00', 2));
    }
}
