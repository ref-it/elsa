<?php

namespace Database\Factories;

use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Student>
 */
class StudentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * Students are only ever created through the OIDC callback, so there is
     * no password: the token columns stand in for what the provider returns.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $firstname = fake()->firstName();
        $lastname = fake()->lastName();

        return [
            'oidc_sub' => fake()->uuid(),
            'username' => fake()->unique()->userName(),
            'name' => $firstname.' '.$lastname,
            'firstname' => $firstname,
            'lastname' => $lastname,
            'email' => fake()->unique()->safeEmail(),
            'groups' => json_encode([]),
            'avatar' => null,
            'oidc_token' => Str::random(40),
            'oidc_refresh_token' => Str::random(40),
            'oidc_id_token' => Str::random(40),
        ];
    }
}
