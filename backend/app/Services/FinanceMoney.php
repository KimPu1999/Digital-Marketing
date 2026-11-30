<?php

namespace App\Services;

use InvalidArgumentException;

final class FinanceMoney
{
    public function add(string ...$values): string
    {
        $total = '0';
        foreach ($values as $value) {
            $total = bcadd($total, $this->normalize($value, 8), 8);
        }

        return $this->round($total, 2);
    }

    public function subtract(string $left, string $right): string
    {
        return $this->round(bcsub($this->normalize($left, 8), $this->normalize($right, 8), 8), 2);
    }

    public function multiply(string $left, string $right, int $scale = 2): string
    {
        return $this->round(bcmul($this->normalize($left, 8), $this->normalize($right, 8), $scale + 6), $scale);
    }

    public function percentage(string $amount, string $rate, int $scale = 2): string
    {
        return $this->multiply($amount, bcdiv($this->normalize($rate, 8), '100', 8), $scale);
    }

    public function compare(string $left, string $right): int
    {
        return bccomp($this->normalize($left, 8), $this->normalize($right, 8), 8);
    }

    public function normalize(string|int|float $value, int $scale = 2): string
    {
        if (! is_numeric((string) $value)) {
            throw new InvalidArgumentException('Financial values must be numeric.');
        }

        return bcadd((string) $value, '0', $scale);
    }

    public function round(string $value, int $scale = 2): string
    {
        $increment = '0.'.str_repeat('0', $scale).'5';
        $adjusted = bcadd($value, str_starts_with($value, '-') ? '-'.$increment : $increment, $scale + 1);

        return bcadd($adjusted, '0', $scale);
    }
}
