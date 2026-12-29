<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class UserFactory extends Factory
{
    public function definition(): array
    {
        return ['name' => fake()->firstName(), 'identifiant' => fake()->unique()->userName(), 'password' => 'secret123', 'role' => 'eleve'];
    }
}
