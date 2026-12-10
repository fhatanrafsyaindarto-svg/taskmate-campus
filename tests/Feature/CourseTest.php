<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CourseTest extends TestCase
{
    use RefreshDatabase;

    public function test_course_page_renders_with_task_count(): void
    {
        $task = Task::factory()->create();

        $this->actingAs($task->user)->get(route('courses.index'))
            ->assertOk()
            ->assertSee($task->course->name)
            ->assertSee('1 tugas');
    }

    public function test_user_can_add_course(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('courses.store'), ['name' => 'Struktur Data'])
            ->assertSessionHas('success');

        $this->assertDatabaseHas('courses', ['user_id' => $user->id, 'name' => 'Struktur Data']);
    }

    public function test_duplicate_course_name_is_rejected_for_same_user_only(): void
    {
        $user = User::factory()->create();
        Course::factory()->create(['user_id' => $user->id, 'name' => 'Kalkulus']);
        Course::factory()->create(['name' => 'Basis Data']); // milik user lain

        $this->actingAs($user)->post(route('courses.store'), ['name' => 'Kalkulus'])
            ->assertSessionHasErrors(['name' => 'Nama mata kuliah sudah digunakan.']);

        // Nama yang sama dengan milik user LAIN tetap boleh.
        $this->actingAs($user)->post(route('courses.store'), ['name' => 'Basis Data'])
            ->assertSessionHasNoErrors();
    }

    public function test_deleting_course_deletes_its_tasks(): void
    {
        $task = Task::factory()->create();

        $this->actingAs($task->user)->delete(route('courses.destroy', $task->course));

        $this->assertModelMissing($task->course);
        $this->assertModelMissing($task);
    }

    public function test_user_cannot_delete_course_of_another_user(): void
    {
        $course = Course::factory()->create();

        $this->actingAs(User::factory()->create())
            ->delete(route('courses.destroy', $course))
            ->assertForbidden();

        $this->assertModelExists($course);
    }
}
