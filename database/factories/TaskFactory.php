<?php

namespace Database\Factories;

use App\Models\Course;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Task>
 */
class TaskFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id'     => User::factory(),
            // Mata kuliah dibuat untuk user yang SAMA dengan pemilik tugas.
            'course_id'   => fn (array $attributes) => Course::factory()->create(['user_id' => $attributes['user_id']]),
            'title'       => 'Tugas ' . fake()->words(2, true),
            'description' => null,
            'deadline'    => now()->addDays(fake()->numberBetween(1, 14))->setTime(23, 59),
            'is_done'     => false,
            'completed_at'=> null,
        ];
    }

    /** Tugas yang deadline-nya sudah lewat dan belum selesai. */
    public function overdue(): static
    {
        return $this->state(fn () => ['deadline' => now()->subDays(2)]);
    }

    /** Tugas yang sudah selesai sebelum deadline. */
    public function done(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_done'      => true,
            'completed_at' => now(),
        ]);
    }
}
