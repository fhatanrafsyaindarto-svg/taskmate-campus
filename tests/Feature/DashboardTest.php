<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Course $course;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-10 14:00'));

        $this->user = User::factory()->create(['name' => 'Fhatan Rafsya', 'nim' => '1267050019']);
        $this->course = Course::factory()->create(['user_id' => $this->user->id, 'name' => 'Kalkulus']);

        $make = fn (array $a) => Task::factory()->create($a + ['user_id' => $this->user->id, 'course_id' => $this->course->id]);
        $make(['title' => 'Tugas Telat',  'deadline' => '2026-12-08 23:59']);
        $make(['title' => 'Tugas Segera', 'deadline' => '2026-12-11 23:59']);
        $make(['title' => 'Tugas Santai', 'deadline' => '2026-12-20 23:59']);
        $make(['title' => 'Tugas Beres',  'deadline' => '2026-12-05 23:59', 'is_done' => true, 'completed_at' => '2026-12-04 10:00']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_dashboard_shows_profile_stats_and_overdue_banner(): void
    {
        $response = $this->actingAs($this->user)->get(route('dashboard'))->assertOk();

        $response->assertSee('Fhatan Rafsya')
            ->assertSee('NIM: 1267050019')
            ->assertSee('1 Tugas Terlambat')
            ->assertSee('1 mendekati deadline')
            ->assertSee('(25%)', false); // 1 dari 4 tugas selesai tepat waktu

        $stats = $response->viewData('stats');
        $this->assertSame(4, $stats['total']);
        $this->assertSame(1, $stats['on_time']);
        $this->assertSame(2, $stats['active']);
        $this->assertSame(1, $stats['overdue']);
    }

    public function test_priorities_show_three_nearest_unfinished_tasks(): void
    {
        $priorities = $this->actingAs($this->user)->get(route('dashboard'))->viewData('priorities');

        $this->assertSame(['Tugas Telat', 'Tugas Segera', 'Tugas Santai'], $priorities->pluck('title')->values()->all());
    }

    public function test_task_list_can_be_searched_and_filtered(): void
    {
        $other = Course::factory()->create(['user_id' => $this->user->id, 'name' => 'Basis Data']);
        Task::factory()->create(['user_id' => $this->user->id, 'course_id' => $other->id, 'title' => 'ERD Perpustakaan', 'deadline' => '2026-12-15 10:00']);

        // Diperiksa dari data daftar tugas (bukan seluruh halaman),
        // karena lonceng notifikasi di header juga menampilkan judul tugas.
        $titles = fn (array $query) => $this->actingAs($this->user)
            ->get(route('tasks.index', $query))->viewData('tasks')->pluck('title')->all();

        $this->assertSame(['ERD Perpustakaan'], $titles(['q' => 'ERD']));
        $this->assertSame(['ERD Perpustakaan'], $titles(['course' => $other->id]));
        $this->assertSame(['Tugas Telat'], $titles(['status' => 'terlambat']));

        $this->actingAs($this->user)->get(route('tasks.index', ['status' => 'terlambat']))
            ->assertSee('Total: 5 Tugas'); // ringkasan tetap menghitung semua
    }

    public function test_empty_dashboard_for_new_user(): void
    {
        $this->actingAs(User::factory()->create())->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Tidak ada tugas aktif')
            ->assertDontSee('Tugas Terlambat');
    }
}
