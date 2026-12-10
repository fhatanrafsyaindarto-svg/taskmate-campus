<?php

namespace Database\Factories;

use App\Models\Course;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Course>
 */
class CourseFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name'    => fake()->unique()->randomElement([
                'Kalkulus', 'Algoritma Pemrograman', 'Jaringan Komputer', 'Basis Data',
                'Pendidikan Pancasila', 'Matematika Diskrit', 'Computational Thinking',
                'Struktur Data', 'Sistem Operasi', 'Bahasa Inggris',
            ]),
        ];
    }
}
