<?php

namespace Database\Factories;

use App\Models\Service;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Service>
 */
class ServiceFactory extends Factory
{
    protected $model = Service::class;

    public function definition(): array
    {
        return [
            'name' => fake()->unique()->randomElement([
                'Corte feminino', 'Corte masculino', 'Escova',
                'Coloração', 'Hidratação', 'Manicure', 'Pedicure',
                'Design de sobrancelha', 'Maquiagem', 'Penteado',
            ]).' '.fake()->randomElement(['simples', 'premium', 'completo']),
            'description' => fake()->optional()->sentence(),
            'duration_minutes' => fake()->randomElement([30, 45, 60, 90, 120]),
            'price_cents' => fake()->randomElement([5000, 8000, 12000, 15000, 20000, 35000]),
            'active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['active' => false]);
    }
}
