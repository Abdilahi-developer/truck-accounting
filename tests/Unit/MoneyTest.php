<?php

declare(strict_types=1);

use App\Services\Money\Money;

describe('Money value object', function () {

    it('constructs from cents', function () {
        expect(Money::cents(12550)->cents)->toBe(12550);
    });

    it('parses dollar strings and floats, rounding half-up', function () {
        expect(Money::fromDollars(125.50)->cents)->toBe(12550)
            ->and(Money::fromDollars('$1,234.56')->cents)->toBe(123456)
            ->and(Money::fromDollars(0.005)->cents)->toBe(1);   // 0.5c rounds up
    });

    it('adds and subtracts immutably', function () {
        $a = Money::cents(1000);
        $b = Money::cents(250);

        expect($a->add($b)->cents)->toBe(1250)
            ->and($a->cents)->toBe(1000)           // original unchanged
            ->and($a->subtract($b)->cents)->toBe(750);
    });

    it('multiplies and rounds half-up', function () {
        expect(Money::cents(1000)->multiply(1.5)->cents)->toBe(1500)
            ->and(Money::cents(99)->multiply(0.5)->cents)->toBe(50); // 49.5 -> 50
    });

    it('computes percent with half-up rounding', function () {
        // 8% of $1,250.00 = $100.00
        expect(Money::cents(125000)->percent(8)->cents)->toBe(10000);
        // 8% of $100.01 = $8.0008 -> 800c
        expect(Money::cents(10001)->percent(8)->cents)->toBe(800);
        // 88% of $1234.56 = $1086.41 (123456 * 0.88 = 108641.28 -> 108641)
        expect(Money::cents(123456)->percent(88)->cents)->toBe(108641);
    });

    it('handles per-mile math', function () {
        $rate = Money::cents(250000); // $2,500 for 1,000 loaded miles = $2.50/mi
        expect($rate->perMile(1000)->cents)->toBe(250)
            ->and(Money::cents(0)->perMile(1000)->cents)->toBe(0)        // zero rate
            ->and(Money::cents(250000)->perMile(0)->cents)->toBe(0);     // zero miles
    });

    it('detects negative and zero', function () {
        expect(Money::cents(-500)->isNegative())->toBeTrue()
            ->and(Money::zero()->isZero())->toBeTrue()
            ->and(Money::cents(-500)->absolute()->cents)->toBe(500);
    });

    it('formats as USD', function () {
        expect(Money::cents(12550)->formatted())->toBe('$125.50')
            ->and(Money::cents(0)->formatted())->toBe('$0.00')
            ->and(Money::cents(-500)->formatted())->toBe('-$5.00');
    });
});
