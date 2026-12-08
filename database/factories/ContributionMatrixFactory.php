<?php

namespace Database\Factories;

use App\Models\ContributionMatrix;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ContributionMatrix>
 */
class ContributionMatrixFactory extends Factory
{
    public function definition(): array
    {
        $type = $this->faker->randomElement(['Permanent', 'Fixed Pay']);

        return [
            'employee_type' => $type,
            'grade' => $type === 'Permanent' ? $this->faker->randomElement(['I', 'II', 'III', 'IV']) : null,
            'contribution_amount' => $type === 'Fixed Pay' ? 225.00 : 500.00,
            'description' => $this->faker->sentence(),
            'is_active' => true,
        ];
    }
}

