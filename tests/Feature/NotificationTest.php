<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Notifikasi pengingat deadline di dalam website.
 * Waktu "sekarang" dikunci: Kamis, 10 Desember 2026 pukul 14:00 WIB.
 */
class NotificationTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-10 14:00'));

        $this->user = User::factory()->create(['name' => 'Fhatan Rafsya']); // default: H-2, pop-up aktif
        $course = Course::factory()->create(['user_id' => $this->user->id]);

        $make = fn (array $a) => Task::factory()->create($a + ['user_id' => $this->user->id, 'course_id' => $course->id]);
        $make(['title' => 'Tugas Telat',    'deadline' => '2026-12-08 23:59']);
        $make(['title' => 'Tugas Besok',    'deadline' => '2026-12-11 23:59']);
        $make(['title' => 'Tugas H3',       'deadline' => '2026-12-13 10:00']);
        $make(['title' => 'Tugas Jauh',     'deadline' => '2026-12-20 23:59']);
        $make(['title' => 'Tugas Beres',    'deadline' => '2026-12-11 23:59', 'is_done' => true, 'completed_at' => now()]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_reminders_include_overdue_and_due_within_reminder_days_only(): void
    {
        $this->assertSame(['Tugas Telat', 'Tugas Besok'], $this->user->reminderTasks()->pluck('title')->all());

        $this->user->update(['reminder_days' => 3]);
        $this->assertSame(['Tugas Telat', 'Tugas Besok', 'Tugas H3'], $this->user->reminderTasks()->pluck('title')->all());
    }

    public function test_bell_shows_count_on_every_page(): void
    {
        foreach (['dashboard', 'tasks.index', 'courses.index', 'profile.show', 'profile.edit'] as $route) {
            $this->actingAs($this->user)->get(route($route))
                ->assertOk()
                ->assertSeeInOrder(['data-testid="bell-count"', '2'], false);
        }
    }

    public function test_notification_page_groups_reminders(): void
    {
        $this->actingAs($this->user)->get(route('notifications.index'))
            ->assertOk()
            ->assertSeeInOrder(['Terlambat', 'Tugas Telat', 'Besok', 'Tugas Besok'])
            ->assertDontSee('Tugas Jauh')
            ->assertDontSee('Tugas Beres');
    }

    public function test_notification_disappears_after_task_is_marked_done(): void
    {
        $task = Task::where('title', 'Tugas Besok')->first();

        $this->actingAs($this->user)->patch(route('tasks.toggle', $task));

        $this->assertSame(['Tugas Telat'], $this->user->fresh()->reminderTasks()->pluck('title')->all());
    }

    public function test_popup_appears_once_after_login(): void
    {
        $this->post('/login', ['email' => $this->user->email, 'password' => 'password']);

        $this->get(route('dashboard'))
            ->assertSee('Pengingat Deadline')
            ->assertSee('1 tugas terlambat', false)
            ->assertSee('1 tugas mendekati deadline', false);

        // Halaman berikutnya: pop-up tidak muncul lagi.
        $this->get(route('dashboard'))->assertDontSee('Pengingat Deadline');
    }

    public function test_popup_can_be_disabled_in_settings(): void
    {
        $this->user->update(['reminder_popup' => false]);

        $this->post('/login', ['email' => $this->user->email, 'password' => 'password']);

        $this->get(route('dashboard'))->assertDontSee('Pengingat Deadline');
    }

    public function test_user_can_update_notification_settings(): void
    {
        $this->actingAs($this->user)
            ->patch(route('settings.update'), ['reminder_days' => 3, 'reminder_popup' => '0'])
            ->assertSessionHas('success');

        $this->user->refresh();
        $this->assertSame(3, $this->user->reminder_days);
        $this->assertFalse($this->user->reminder_popup);
    }

    public function test_reminder_days_must_be_1_to_3(): void
    {
        $this->actingAs($this->user)
            ->patch(route('settings.update'), ['reminder_days' => 7])
            ->assertSessionHasErrors('reminder_days');
    }

    public function test_user_without_reminders_sees_empty_state_and_no_badge(): void
    {
        $fresh = User::factory()->create();

        $this->actingAs($fresh)->get(route('notifications.index'))
            ->assertSee('Tidak ada notifikasi')
            ->assertDontSee('data-testid="bell-count"', false);
    }
}
