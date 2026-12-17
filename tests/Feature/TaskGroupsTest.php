<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Task;
use App\Models\User;
use App\Support\TaskGroups;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Pengelompokan Daftar Tugas: yang mendesak dipisah & ditandai,
 * atau dikelompokkan per mata kuliah.
 */
class TaskGroupsTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Course $algo;
    private Course $basdat;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-16 10:00:00');

        $this->user   = User::factory()->create();
        $this->algo   = Course::factory()->create(['user_id' => $this->user->id, 'name' => 'Algoritma']);
        $this->basdat = Course::factory()->create(['user_id' => $this->user->id, 'name' => 'Basis Data']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function task(string $title, string $deadline, ?Course $course = null, bool $done = false): Task
    {
        return Task::factory()->create([
            'user_id'      => $this->user->id,
            'course_id'    => ($course ?? $this->algo)->id,
            'title'        => $title,
            'deadline'     => $deadline,
            'is_done'      => $done,
            'completed_at' => $done ? now() : null,
        ]);
    }

    private function seedMix(): void
    {
        $this->task('Telat',    '2026-12-15 23:59');                 // kemarin
        $this->task('Hari Ini', '2026-12-16 23:59', $this->basdat);   // hari ini
        $this->task('Lusa',     '2026-12-18 23:59');                 // H-2
        $this->task('Jumat Dpn','2026-12-22 23:59', $this->basdat);  // 6 hari
        $this->task('Bulan Dpn','2027-01-20 23:59');                 // jauh
        $this->task('Beres',    '2026-12-17 23:59', done: true);
    }

    /** @return array<string, string[]> key kelompok => judul tugas */
    private function grouped(?string $mode): array
    {
        $tasks = $this->user->tasks()->with('course')->sortedBy($mode)->get();

        return TaskGroups::make($tasks, $mode)
            ->mapWithKeys(fn ($g) => [$g['key'] => $g['tasks']->pluck('title')->all()])
            ->all();
    }

    public function test_mode_deadline_dibagi_berdasarkan_urgensi(): void
    {
        $this->seedMix();

        $this->assertSame([
            'terlambat' => ['Telat'],
            'mendesak'  => ['Hari Ini', 'Lusa'],
            'minggu'    => ['Jumat Dpn'],
            'nanti'     => ['Bulan Dpn'],
            'selesai'   => ['Beres'],
        ], $this->grouped('deadline'));
    }

    public function test_kelompok_kosong_tidak_ditampilkan(): void
    {
        $this->task('Lusa', '2026-12-18 23:59');

        $this->assertSame(['mendesak' => ['Lusa']], $this->grouped('deadline'));
    }

    public function test_mode_mata_kuliah_dikelompokkan_per_mata_kuliah(): void
    {
        $this->seedMix();

        $this->assertSame([
            'mk-' . $this->algo->id   => ['Telat', 'Lusa', 'Bulan Dpn'],
            'mk-' . $this->basdat->id => ['Hari Ini', 'Jumat Dpn'],
            'selesai'                 => ['Beres'],
        ], $this->grouped('course'));
    }

    public function test_mode_terbaru_tetap_satu_daftar(): void
    {
        $this->seedMix();

        $groups = $this->grouped('newest');
        $this->assertSame(['semua'], array_keys($groups));
        $this->assertCount(6, $groups['semua']);
    }

    public function test_halaman_tugas_menampilkan_judul_kelompok(): void
    {
        $this->seedMix();

        $this->actingAs($this->user)->get(route('tasks.index'))
            ->assertOk()
            ->assertSeeInOrder(['Terlambat', 'Telat', 'Mendesak', 'Hari Ini', 'Lusa', 'Minggu Ini', 'Jumat Dpn', 'Nanti', 'Bulan Dpn', 'Selesai', 'Beres'])
            ->assertSee('data-group="selesai"', false);
    }

    public function test_kelompok_selesai_dilipat_yang_lain_terbuka(): void
    {
        $this->seedMix();

        $html = $this->actingAs($this->user)->get(route('tasks.index'))->getContent();

        $this->assertMatchesRegularExpression('/data-group="terlambat"\s+open/', $html);
        $this->assertDoesNotMatchRegularExpression('/data-group="selesai"\s+open/', $html);
    }

    public function test_halaman_tugas_per_mata_kuliah(): void
    {
        $this->seedMix();
        $this->user->update(['task_sort' => 'course']);

        $this->actingAs($this->user)->get(route('tasks.index'))
            ->assertOk()
            ->assertSee('data-group="mk-' . $this->algo->id . '"', false)
            ->assertSeeInOrder(['Algoritma', 'Telat', 'Lusa', 'Basis Data', 'Hari Ini']);
    }
}
