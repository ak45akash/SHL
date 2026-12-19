<?php

namespace App\Support;

final class Money
{
    public static function normalize(string|int|float|null $value, int $scale = 2): string
    {
        if ($value === null || $value === '') {
            return self::zero($scale);
        }

        $string = is_string($value) ? trim($value) : (string) $value;

        if (! is_numeric($string)) {
            return self::zero($scale);
        }

        return self::round($string, $scale);
    }

    public static function zero(int $scale = 2): string
    {
        return $scale > 0 ? '0.'.str_repeat('0', $scale) : '0';
    }

    public static function round(string $value, int $scale = 2): string
    {
        return bcround($value, $scale);
    }

    public static function add(string $left, string $right, int $scale = 2): string
    {
        return bcadd(self::normalize($left, $scale), self::normalize($right, $scale), $scale);
    }

    public static function sub(string $left, string $right, int $scale = 2): string
    {
        return bcsub(self::normalize($left, $scale), self::normalize($right, $scale), $scale);
    }

    public static function mul(string $left, string $right, int $scale = 2): string
    {
        return self::round(bcmul(self::normalize($left, 6), self::normalize($right, 6), 6), $scale);
    }

    public static function div(string $left, string $right, int $scale = 2): string
    {
        if (bccomp(self::normalize($right, 6), '0', 6) === 0) {
            return self::zero($scale);
        }

        return self::round(bcdiv(self::normalize($left, 6), self::normalize($right, 6), 8), $scale);
    }

    public static function percent(string $base, string $percent, int $scale = 2): string
    {
        return self::div(self::mul($base, $percent, 6), '100', $scale);
    }

    public static function comp(string $left, string $right, int $scale = 2): int
    {
        return bccomp(self::normalize($left, $scale), self::normalize($right, $scale), $scale);
    }

    public static function min(string $left, string $right, int $scale = 2): string
    {
        return self::comp($left, $right, $scale) <= 0 ? self::normalize($left, $scale) : self::normalize($right, $scale);
    }

    public static function max(string $left, string $right, int $scale = 2): string
    {
        return self::comp($left, $right, $scale) >= 0 ? self::normalize($left, $scale) : self::normalize($right, $scale);
    }

    public static function isPositive(string $value): bool
    {
        return self::comp($value, '0') === 1;
    }

    public static function format(string|int|float|null $value, ?string $symbol = null): string
    {
        $symbol ??= \App\Support\Settings::get('currency_symbol', '₹');
        $amount = self::normalize($value);
        $negative = str_starts_with($amount, '-');
        $amount = ltrim($amount, '-');
        [$rupees, $paise] = array_pad(explode('.', $amount, 2), 2, '00');
        $rupees = ltrim($rupees, '0') ?: '0';

        $grouped = '';
        $length = strlen($rupees);
        if ($length <= 3) {
            $grouped = $rupees;
        } else {
            $grouped = substr($rupees, -3);
            $rest = substr($rupees, 0, -3);
            while (strlen($rest) > 2) {
                $grouped = substr($rest, -2).','.$grouped;
                $rest = substr($rest, 0, -2);
            }
            if ($rest !== '') {
                $grouped = $rest.','.$grouped;
            }
        }

        return ($negative ? '-' : '').$symbol.$grouped.'.'.str_pad($paise, 2, '0');
    }
}
