<?php

namespace App\Casts;

use Brick\Money\Money;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

class MoneyCast implements CastsAttributes
{
    /**
     * Transform the value FROM the database (String) TO the Money Object.
     * 
     * @param  array<string, mixed>  $attributes
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): ?Money
    {
        if ($value === null) {
            return null;
        }

        return Money::of($value, 'MAD');
    }

    /**
     * Transform the value FROM the Money Object TO the database string.
     * 
     * @param  array<string, mixed>  $attributes
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): mixed
    {
        if ($value === null) {
            return null;
        }

        if ($value instanceof Money) {
            return (string) $value->getAmount();
        }

        // Allow setting via string/numeric for convenience in forms/seeds
        if (is_numeric($value)) {
            return (string) $value;
        }

        throw new InvalidArgumentException('The given value is not a Money instance or a valid numeric string.');
    }
}
