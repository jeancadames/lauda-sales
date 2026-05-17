<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        $cost = $this->faker->randomFloat(2, 10, 5000);
        $price = $cost * $this->faker->randomFloat(2, 1.2, 2.5);

        return [
            'tenant_id' => Tenant::factory(),
            'internal_code' => (string) Str::ulid(),
            'external_code' => strtoupper($this->faker->bothify('SKU-####??')),
            'name' => $this->faker->words(3, true),
            'description' => $this->faker->optional()->sentence(),
            'stock' => $this->faker->numberBetween(0, 500),
            'last_cost' => $cost,
            'price' => round($price, 2),
            'is_active' => true,
        ];
    }
}
