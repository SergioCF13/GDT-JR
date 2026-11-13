<?php

namespace App\Services\Finanzas;

use InvalidArgumentException;

class ImporteDecimal
{
    public static function aUnidades(string $amount, int $scale): int
    {
        if (! preg_match('/^\d+(?:\.\d{1,'.$scale.'})?$/', $amount)) {
            throw new InvalidArgumentException('El importe debe ser decimal y no negativo.');
        }

        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '');

        return ((int) $whole * (10 ** $scale) + (int) str_pad($fraction, $scale, '0'));
    }

    public static function desdeUnidades(int $amount, int $scale): string
    {
        $factor = 10 ** $scale;
        $sign = $amount < 0 ? '-' : '';
        $absoluteAmount = abs($amount);

        return $sign.intdiv($absoluteAmount, $factor).'.'
            .str_pad((string) ($absoluteAmount % $factor), $scale, '0', STR_PAD_LEFT);
    }

    public static function multiplicarCantidadPorPrecio(string $quantity, string $unitPrice): string
    {
        $quantityInThousandths = self::aUnidades($quantity, 3);
        $unitPriceInCents = self::aUnidades($unitPrice, 2);
        $amountInCents = intdiv(($quantityInThousandths * $unitPriceInCents) + 500, 1000);

        return self::desdeUnidades($amountInCents, 2);
    }
}
