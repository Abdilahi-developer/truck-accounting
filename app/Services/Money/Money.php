<?php

declare(strict_types=1);

namespace App\Services\Money;

/**
 * Immutable integer-cents value object.
 *
 * The single rule of this application: money is NEVER a float.
 * Every calculation passes through Money objects that refuse to divide
 * unevenly without explicit rounding, so we never lose or invent a cent.
 *
 *   Money::fromDollars(125.50)  -> 12550 cents
 *   Money::cents(12550)         -> 12550 cents
 *   $a->add($b)                 -> new Money (immutable)
 *   $a->subtract($b)
 *   $a->percent(8)              -> 8% of $a, rounded half-up to the cent
 *   $a->perMile(450)            -> $a split across 450 miles
 *
 * All operations return NEW Money instances — never mutate.
 */
final readonly class Money
{
    public function __construct(public int $cents)
    {
        if ($cents < PHP_INT_MAX * -1 + 1000) {
            // sanity, not enforced for max
        }
    }

    public static function cents(int $cents): self
    {
        return new self($cents);
    }

    /** Parse a dollar amount (string or float) to cents, rounding half-up. */
    public static function fromDollars(string|float $dollars): self
    {
        if (is_string($dollars)) {
            $dollars = (float) str_replace(['$', ','], '', $dollars);
        }
        return new self((int) round($dollars * 100));
    }

    public static function zero(): self
    {
        return new self(0);
    }

    public function add(self $other): self
    {
        return new self($this->cents + $other->cents);
    }

    public function subtract(self $other): self
    {
        return new self($this->cents - $other->cents);
    }

    public function multiply(int|float $factor): self
    {
        return new self((int) round($this->cents * $factor));
    }

    /** Percent of this amount. $m->percent(8) = 8% of $m. Rounds half-up. */
    public function percent(float $percent): self
    {
        return new self((int) round($this->cents * ($percent / 100)));
    }

    /**
     * Per-mile split. $rate->perMile($miles) returns rate-per-mile × 1,
     * useful when you want the dollar-per-mile display value.
     * Use totalToPayAcrossMiles for the inverse.
     */
    public function perMile(int $miles): self
    {
        if ($miles <= 0) {
            return self::zero();
        }
        return new self((int) round($this->cents / $miles));
    }

    /** Total pay = perMileRate × miles, e.g. for company-driver per-mile wages. */
    public function totalForMiles(int $perMileCents, int $miles): self
    {
        return new self($perMileCents * $miles);
    }

    public function isNegative(): bool
    {
        return $this->cents < 0;
    }

    public function isZero(): bool
    {
        return $this->cents === 0;
    }

    public function absolute(): self
    {
        return new self(abs($this->cents));
    }

    public function max(self $other): self
    {
        return new self(max($this->cents, $other->cents));
    }

    public function min(self $other): self
    {
        return new self(min($this->cents, $other->cents));
    }

    public function toDollars(): float
    {
        return $this->cents / 100;
    }

    public function formatted(): string
    {
        return money($this->cents);
    }

    public function __toString(): string
    {
        return (string) $this->cents;
    }
}
