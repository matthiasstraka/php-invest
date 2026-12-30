<?php

namespace App\Service\DataSources;

final class DecimalNormalizer
{
    public static function normalize(string $value): string
    {
        if (!preg_match('/^([+-]?)(\d+)(?:\.(\d*))?[eE]([+-]?\d+)$/', $value, $matches)) {
            return $value;
        }

        $sign = $matches[1];
        $integer = $matches[2];
        $digits = $integer . $matches[3];
        $decimalPosition = strlen($integer) + (int) $matches[4];

        if ($decimalPosition <= 0) {
            return $sign . '0.' . str_repeat('0', -$decimalPosition) . $digits;
        }
        if ($decimalPosition >= strlen($digits)) {
            return $sign . $digits . str_repeat('0', $decimalPosition - strlen($digits));
        }

        return $sign . substr($digits, 0, $decimalPosition) . '.' . substr($digits, $decimalPosition);
    }
}
