<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\Plan;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Samo vrstica podjetja, brez vlog in članov – za celotno podjetje uporabi CreateCompany.
 *
 * @extends Factory<Company>
 */
class CompanyFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->company();

        return [
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(4)),
            'plan_id' => fn () => Plan::byKey('business')->id,
            'is_active' => true,
        ];
    }

    public function plan(string $key): static
    {
        return $this->state(fn () => ['plan_id' => Plan::byKey($key)->id]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
