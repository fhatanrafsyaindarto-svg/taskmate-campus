<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseStructureTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_with_student_data(): void
    {
        $this->post('/register', [
            'name' => 'Khaira Hanifah',
            'nim' => '1267050006',
            'prodi' => 'Teknik Informatika',
            'semester' => 1,
            'email' => 'khaira@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertRedirect(route('dashboard', absolute: false));

        $this->assertDatabaseHas('users', ['email' => 'khaira@example.com', 'nim' => '1267050006', 'semester' => 1]);
    }

    public function test_nim_must_be_numeric(): void
    {
        $this->post('/register', [
            'name' => 'Salah NIM',
            'nim' => 'abc123',
            'email' => 'salah@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertSessionHasErrors('nim');
    }

    public function test_task_belongs_to_course_and_user_of_the_same_owner(): void
    {
        $task = Task::factory()->create();

        $this->assertInstanceOf(Course::class, $task->course);
        $this->assertTrue($task->course->user->is($task->user));
        $this->assertCount(1, $task->user->tasks);
    }

    public function test_deleting_user_deletes_their_courses_and_tasks(): void
    {
        $task = Task::factory()->create();

        $task->user->delete();

        $this->assertDatabaseCount('courses', 0);
        $this->assertDatabaseCount('tasks', 0);
    }

    public function test_user_initials_and_profile_page(): void
    {
        $user = User::factory()->create(['name' => 'fhatan  rafsya indarto', 'nim' => '1267050019']);

        $this->assertSame('FR', $user->initials);

        $this->actingAs($user)->get(route('profile.show'))
            ->assertOk()
            ->assertSee('NIM: 1267050019')
            ->assertSee('TaskMate Campus')
            ->assertSee('Keluar dari Akun');
    }

    public function test_demo_seeder_creates_demo_account_with_varied_tasks(): void
    {
        $this->seed();

        $demo = User::where('email', 'demo@taskmate.test')->firstOrFail();

        $this->assertCount(5, $demo->courses);
        $this->assertCount(7, $demo->tasks);
        $this->assertTrue($demo->tasks->contains(fn ($t) => ! $t->is_done && $t->deadline->isPast()));   // ada yang terlambat
        $this->assertTrue($demo->tasks->contains(fn ($t) => $t->is_done));                               // ada yang selesai
    }
}
