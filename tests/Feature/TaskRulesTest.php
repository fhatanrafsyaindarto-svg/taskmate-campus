<?php

namespace Tests\Feature;

use App\Models\Task;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Menguji 4 ATURAN INTI hasil abstraksi Computational Thinking.
 * Waktu "sekarang" dikunci: Kamis, 10 Desember 2026 pukul 14:00 WIB.
 */
class TaskRulesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-10 14:00'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function task(string $deadline, bool $done = false, ?string $completedAt = null): Task
    {
        return Task::make(['deadline' => $deadline, 'is_done' => $done, 'completed_at' => $completedAt]);
    }

    // ---- Aturan #2: sisa hari ----

    public function test_days_left_is_counted_per_calendar_day(): void
    {
        $this->assertSame(0, $this->task('2026-12-10 23:59')->days_left);   // hari ini
        $this->assertSame(1, $this->task('2026-12-11 08:00')->days_left);   // besok (walau < 24 jam)
        $this->assertSame(6, $this->task('2026-12-16 23:59')->days_left);
        $this->assertSame(-2, $this->task('2026-12-08 23:59')->days_left);  // sudah lewat
    }

    // ---- Aturan #4: penanda status ----

    public function test_unfinished_task_past_deadline_is_overdue(): void
    {
        $task = $this->task('2026-12-08 23:59');

        $this->assertSame(Task::STATUS_OVERDUE, $task->status);
        $this->assertSame('Terlambat 2 hari', $task->status_label);
        $this->assertSame('danger', $task->status_style['color']);
    }

    public function test_deadline_earlier_today_is_already_overdue(): void
    {
        $task = $this->task('2026-12-10 10:00'); // jam 10 pagi, sekarang jam 14

        $this->assertSame(Task::STATUS_OVERDUE, $task->status);
        $this->assertSame('Terlambat', $task->status_label);
    }

    public function test_deadline_within_two_days_is_soon(): void
    {
        $this->assertSame([Task::STATUS_SOON, 'Hari ini'], [$this->task('2026-12-10 23:59')->status, $this->task('2026-12-10 23:59')->status_label]);
        $this->assertSame([Task::STATUS_SOON, 'Besok'], [$this->task('2026-12-11 23:59')->status, $this->task('2026-12-11 23:59')->status_label]);
        $this->assertSame([Task::STATUS_SOON, '2 hari lagi'], [$this->task('2026-12-12 23:59')->status, $this->task('2026-12-12 23:59')->status_label]);
    }

    public function test_deadline_three_or_more_days_away_is_active(): void
    {
        $task = $this->task('2026-12-13 08:00');

        $this->assertSame(Task::STATUS_ACTIVE, $task->status);
        $this->assertSame('3 hari lagi', $task->status_label);
    }

    // ---- Aturan #3: tugas selesai ditandai ----

    public function test_done_task_is_marked_done_even_if_deadline_passed(): void
    {
        $task = $this->task('2026-12-01 23:59', true, '2026-11-30 20:00');

        $this->assertSame(Task::STATUS_DONE, $task->status);
        $this->assertSame('Selesai', $task->status_label);
    }

    public function test_finished_on_time_compares_completion_with_deadline(): void
    {
        $this->assertTrue($this->task('2026-12-05 23:59', true, '2026-12-05 20:00')->finished_on_time);
        $this->assertFalse($this->task('2026-12-05 23:59', true, '2026-12-06 09:00')->finished_on_time);
        $this->assertFalse($this->task('2026-12-20 23:59')->finished_on_time); // belum selesai
    }

    public function test_mark_done_records_now_as_completion_time(): void
    {
        $task = $this->task('2026-12-20 23:59');
        $task->markDone(true);

        $this->assertTrue($task->is_done);
        $this->assertTrue($task->completed_at->equalTo(now()));
    }

    // ---- Aturan #1: urut deadline terdekat ----

    public function test_priority_puts_unfinished_first_then_nearest_deadline(): void
    {
        $base = Task::factory()->create(['title' => 'C', 'deadline' => '2026-12-20 10:00']);
        $attrs = ['user_id' => $base->user_id, 'course_id' => $base->course_id];
        Task::factory()->create($attrs + ['title' => 'Selesai', 'deadline' => '2026-12-01 10:00', 'is_done' => true]);
        Task::factory()->create($attrs + ['title' => 'A', 'deadline' => '2026-12-08 10:00']);
        Task::factory()->create($attrs + ['title' => 'B', 'deadline' => '2026-12-12 10:00']);

        $this->assertSame(['A', 'B', 'C', 'Selesai'], Task::priority()->pluck('title')->all());
    }
}
