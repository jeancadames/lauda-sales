<?php

namespace Database\Factories;

use App\Enums\BillingMode;
use App\Enums\InvoiceTemplate;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class TenantFactory extends Factory
{
    protected $model = Tenant::class;

    public function definition(): array
    {
        return [
            'uuid' => (string) Str::ulid(),
            'business_name' => $this->faker->company(),
            'legal_name' => $this->faker->company().' S.R.L.',
            'tax_id' => $this->faker->numerify('###########'),
            'email' => $this->faker->unique()->companyEmail(),
            'phone' => $this->faker->phoneNumber(),
            'address' => $this->faker->streetAddress(),
            'city' => $this->faker->city(),
            'country' => 'DO',
            'currency' => 'DOP',
            'tax_rate' => 18.00,
            'billing_mode' => BillingMode::Direct,
            'invoice_template' => InvoiceTemplate::Standard,
            'is_active' => true,
            'onboarded_at' => now(),
        ];
    }

    public function counter(): static
    {
        return $this->state(fn () => [
            'billing_mode' => BillingMode::Counter,
            'invoice_template' => InvoiceTemplate::Supermarket,
        ]);
    }

    public function pending(): static
    {
        return $this->state(fn () => ['onboarded_at' => null]);
    }
}
