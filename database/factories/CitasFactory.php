<?php

namespace Database\Factories;

use App\Models\Doctor;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Citas>
 */
class CitasFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition()
    {
        $startTime = fake()->dateTimeBetween('now', '+30 days');
        $duration = env('APPOINTMENT_DURATION_MINUTES', 20);

        return [
            'slug' => Str::random(10),
            'doctor_id' => Doctor::factory(),
            'patient_name' => fake()->name(),
            'patient_email' => fake()->safeEmail(),
            'patient_phone' => fake()->phoneNumber(),
            'start_time' => $startTime,
            'end_time' => (clone $startTime)->modify("+{$duration} minutes"),
            'status' => fake()->randomElement(['pending', 'confirmed', 'rejected']),
            'notes' => fake()->optional()->sentence(),
        ];
    }
}
