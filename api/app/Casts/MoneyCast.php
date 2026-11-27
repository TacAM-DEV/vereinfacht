<?php

namespace App\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

class MoneyCast implements CastsAttributes
{
    /**
     * @param  string|null  $nullable  `MoneyCast::class.':nullable'` keeps null
     *                                 instead of casting it to 0
     */
    public function __construct(private ?string $nullable = null) {}

    /**
     * Cast the given value.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): mixed
    {
        if ($value === null && $this->nullable) {
            return null;
        }

        return round(floatval($value) / 100, precision: 2);
    }

    /**
     * Prepare the given value for storage.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): mixed
    {
        if ($value === null && $this->nullable) {
            return null;
        }

        return round(floatval($value) * 100);
    }
}
