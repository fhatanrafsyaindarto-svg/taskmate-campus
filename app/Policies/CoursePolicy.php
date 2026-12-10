<?php

namespace App\Policies;

use App\Models\Course;
use App\Models\User;

/**
 * Mahasiswa hanya boleh menghapus mata kuliah miliknya sendiri.
 */
class CoursePolicy
{
    public function delete(User $user, Course $course): bool
    {
        return $user->id === $course->user_id;
    }
}
