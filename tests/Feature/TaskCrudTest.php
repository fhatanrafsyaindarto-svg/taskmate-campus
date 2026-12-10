<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskCrudTest extends TestCase
{
    use RefreshDatabase;

    private function userWithCourse(): array
    {
        $user = User::factory()->create();
        $course = Course::factory()->create(['user_id' => $user->id]);

        return [$user, $course];
    }

    public function test_guest_cannot_open_task_pages(): void
    {
        $this->get(route('tasks.index'))->assertRedirect(route('login'));
        $this->get(route('tasks.create'))->assertRedirect(route('login'));
    }

    public function test_task_pages_render(): void
    {
        [$user, $course] = $this->userWithCourse();
        $task = Task::factory()->create(['user_id' => $user->id, 'course_id' => $course->id, 'title' => 'Tugas Uji']);

        $this->actingAs($user)->get(route('tasks.index'))->assertOk()->assertSee('Tugas Uji');
        $this->actingAs($user)->get(route('tasks.create'))->assertOk()->assertSee($course->name);
        $this->actingAs($user)->get(route('tasks.edit', $task))->assertOk()->assertSee('Edit Data Tugas');
    }

    public function test_user_can_create_task(): void
    {
        [$user, $course] = $this->userWithCourse();

        $this->actingAs($user)->post(route('tasks.store'), [
            'title' => 'Tugas Algoritma',
            'course_id' => $course->id,
            'deadline' => '2026-12-20T23:59',
            'is_done' => '0',
        ])->assertRedirect(route('tasks.index'))->assertSessionHas('success');

        $this->assertDatabaseHas('tasks', [
            'user_id' => $user->id,
            'title' => 'Tugas Algoritma',
            'is_done' => false,
            'completed_at' => null,
        ]);
    }

    public function test_required_fields_are_validated_in_indonesian(): void
    {
        [$user] = $this->userWithCourse();

        $this->actingAs($user)->post(route('tasks.store'), [])
            ->assertSessionHasErrors([
                'title' => 'Nama tugas wajib diisi.',
                'course_id' => 'Mata kuliah wajib diisi.',
                'deadline' => 'Tanggal deadline wajib diisi.',
            ]);
    }

    public function test_cannot_use_course_of_another_user(): void
    {
        [$user] = $this->userWithCourse();
        $otherCourse = Course::factory()->create(); // milik user lain

        $this->actingAs($user)->post(route('tasks.store'), [
            'title' => 'Curang',
            'course_id' => $otherCourse->id,
            'deadline' => '2026-12-20T23:59',
        ])->assertSessionHasErrors('course_id');

        $this->assertDatabaseCount('tasks', 0);
    }

    public function test_user_can_update_task_and_mark_done_records_completion_time(): void
    {
        [$user, $course] = $this->userWithCourse();
        $task = Task::factory()->create(['user_id' => $user->id, 'course_id' => $course->id]);

        $this->actingAs($user)->put(route('tasks.update', $task), [
            'title' => 'Judul Baru',
            'course_id' => $course->id,
            'deadline' => '2026-12-25T10:00',
            'is_done' => '1',
        ])->assertRedirect(route('tasks.index'));

        $task->refresh();
        $this->assertSame('Judul Baru', $task->title);
        $this->assertTrue($task->is_done);
        $this->assertNotNull($task->completed_at);
    }

    public function test_toggle_marks_done_then_undone(): void
    {
        [$user, $course] = $this->userWithCourse();
        $task = Task::factory()->create(['user_id' => $user->id, 'course_id' => $course->id]);

        $this->actingAs($user)->patch(route('tasks.toggle', $task));
        $this->assertTrue($task->refresh()->is_done);
        $this->assertNotNull($task->completed_at);

        $this->actingAs($user)->patch(route('tasks.toggle', $task));
        $this->assertFalse($task->refresh()->is_done);
        $this->assertNull($task->completed_at);
    }

    public function test_user_can_delete_task(): void
    {
        [$user, $course] = $this->userWithCourse();
        $task = Task::factory()->create(['user_id' => $user->id, 'course_id' => $course->id]);

        $this->actingAs($user)->delete(route('tasks.destroy', $task))->assertRedirect(route('tasks.index'));

        $this->assertModelMissing($task);
    }

    public function test_user_cannot_touch_task_of_another_user(): void
    {
        $intruder = User::factory()->create();
        $task = Task::factory()->create(); // milik user lain

        $this->actingAs($intruder)->get(route('tasks.edit', $task))->assertForbidden();
        $this->actingAs($intruder)->put(route('tasks.update', $task), [
            'title' => 'Diretas', 'course_id' => $task->course_id, 'deadline' => '2026-12-20T10:00',
        ])->assertForbidden();
        $this->actingAs($intruder)->patch(route('tasks.toggle', $task))->assertForbidden();
        $this->actingAs($intruder)->delete(route('tasks.destroy', $task))->assertForbidden();

        $this->assertModelExists($task);
        $this->assertNotSame('Diretas', $task->refresh()->title);
    }

    public function test_task_list_only_shows_own_tasks(): void
    {
        [$user, $course] = $this->userWithCourse();
        Task::factory()->create(['user_id' => $user->id, 'course_id' => $course->id, 'title' => 'Tugas Saya']);
        Task::factory()->create(['title' => 'Tugas Orang Lain']);

        $this->actingAs($user)->get(route('tasks.index'))
            ->assertSee('Tugas Saya')
            ->assertDontSee('Tugas Orang Lain');
    }
}
