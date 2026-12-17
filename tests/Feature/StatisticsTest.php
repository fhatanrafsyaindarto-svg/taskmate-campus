<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Task;
use App\Models\User;
use App\Support\TaskStatistics;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** Halaman & perhitungan Statistik Tugas. */
class StatisticsTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Course $kalkulus;
    private Course $pancasila;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-17 10:00:00'); // Kamis

        $this->user      = User::factory()->create();
        $this->kalkulus  = Course::factory()->create(['user_id' => $this->user->id, 'name' => 'Kalkulus']);
        $this->pancasila = Course::factory()->create(['user_id' => $this->user->id, 'name' => 'Pancasila']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function task(Course $course, string $deadline, ?string $completedAt = null): Task
    {
        return Task::factory()->create([
            'user_id'      => $this->user->id,
            'course_id'    => $course->id,
            'deadline'     => $deadline,
            'is_done'      => $completedAt !== null,
            'completed_at' => $completedAt,
        ]);
    }

    private function seedMix(): void
    {
        // Selesai tepat waktu: minggu ini (Senin 14 & Selasa 15 Des)
        $this->task($this->kalkulus, '2026-12-16 23:59', '2026-12-14 20:00');
        $this->task($this->pancasila, '2026-12-16 23:59', '2026-12-15 20:00');
        // Selesai tepat waktu minggu lalu (Senin 7 Des)
        $this->task($this->kalkulus, '2026-12-08 23:59', '2026-12-07 20:00');
        // Selesai TERLAMBAT (Senin 7 Des, deadline 5 Des)
        $this->task($this->kalkulus, '2026-12-05 23:59', '2026-12-07 21:00');
        // Sedang terlambat
        $this->task($this->kalkulus, '2026-12-10 23:59');
        // Berjalan: dua deadline minggu depan, satu jauh
        $this->task($this->pancasila, '2026-12-22 23:59');
        $this->task($this->kalkulus, '2026-12-23 23:59');
        $this->task($this->pancasila, '2027-02-01 23:59');
    }

    public function test_ringkasan_angka(): void
    {
        $this->seedMix();

        $this->assertSame([
            'total' => 8, 'done' => 4, 'done_pct' => 50,
            'on_time' => 3, 'on_time_pct' => 75, 'overdue' => 1, 'active' => 3,
        ], TaskStatistics::for($this->user)->summary());
    }

    public function test_selesai_per_minggu_delapan_minggu_terakhir(): void
    {
        $this->seedMix();

        $weekly = TaskStatistics::for($this->user)->weekly();

        $this->assertCount(8, $weekly);
        $this->assertTrue($weekly[7]['current']);
        $this->assertSame('2026-12-14', $weekly[7]['start']->toDateString()); // Senin minggu ini
        $this->assertSame(2, $weekly[7]['count']);                             // minggu ini
        $this->assertSame(2, $weekly[6]['count']);                             // minggu lalu
        $this->assertSame(0, $weekly[0]['count']);
    }

    public function test_rincian_per_mata_kuliah(): void
    {
        $this->seedMix();

        $this->assertSame([
            ['name' => 'Kalkulus',  'total' => 5, 'done' => 3, 'active' => 1, 'overdue' => 1],
            ['name' => 'Pancasila', 'total' => 3, 'done' => 1, 'active' => 2, 'overdue' => 0],
        ], TaskStatistics::for($this->user)->perCourse()->all());
    }

    public function test_ketepatan_waktu(): void
    {
        $this->seedMix();

        $this->assertSame(['on_time' => 3, 'late' => 1, 'total' => 4, 'pct' => 75],
            TaskStatistics::for($this->user)->punctuality());
    }

    public function test_catatan_otomatis(): void
    {
        $this->seedMix();

        $texts = collect(TaskStatistics::for($this->user)->insights())->pluck('text')->implode("\n");

        $this->assertStringContainsString('Minggu ini kamu sudah menyelesaikan 2 tugas.', $texts); // sama dgn minggu lalu
        $this->assertStringContainsString('Hari paling produktif: Senin (3 tugas selesai)', $texts);
        $this->assertStringContainsString('paling sering terlambat: Kalkulus (2 tugas)', $texts);
        $this->assertStringContainsString('Minggu terpadat ke depan: 21 Des–27 Des (2 deadline)', $texts);
    }

    public function test_catatan_minggu_ini_lebih_baik(): void
    {
        $this->task($this->kalkulus, '2026-12-20 23:59', '2026-12-16 08:00');

        $texts = collect(TaskStatistics::for($this->user)->insights())->pluck('text')->implode("\n");

        $this->assertStringContainsString('lebih banyak dari minggu lalu (0)', $texts);
        $this->assertStringNotContainsString('Hari paling produktif', $texts); // data belum cukup
        $this->assertStringNotContainsString('terlambat', $texts);
    }

    public function test_halaman_statistik_tampil(): void
    {
        $this->seedMix();

        $this->actingAs($this->user)->get(route('statistics'))
            ->assertOk()
            ->assertSee('Statistik Tugas')
            ->assertSee('data-testid="stat-tiles"', false)
            ->assertSee('Tugas Selesai per Minggu')
            ->assertSee('Ketepatan Waktu')
            ->assertSee('75%')
            ->assertSeeInOrder(['Per Mata Kuliah', 'Kalkulus', 'Pancasila'])
            ->assertSee('Catatan untukmu');
    }

    public function test_halaman_kosong_tanpa_tugas(): void
    {
        $this->actingAs($this->user)->get(route('statistics'))
            ->assertOk()
            ->assertSee('Belum ada data')
            ->assertDontSee('data-testid="stat-tiles"', false);
    }

    public function test_hanya_data_milik_sendiri(): void
    {
        $this->seedMix();
        $other = User::factory()->create();
        Task::factory()->count(3)->create(['user_id' => $other->id]);

        $this->assertSame(8, TaskStatistics::for($this->user)->summary()['total']);
        $this->assertSame(3, TaskStatistics::for($other)->summary()['total']);
    }

    public function test_menu_statistik_ada_di_navigasi(): void
    {
        $this->actingAs($this->user)->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('statistics'));
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get(route('statistics'))->assertRedirect(route('login'));
    }
}
