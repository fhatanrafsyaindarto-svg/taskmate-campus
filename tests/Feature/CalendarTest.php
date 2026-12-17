<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** Kalender Tugas (tampilan bulanan). */
class CalendarTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-17 10:00:00');
        $this->user = User::factory()->create();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function task(string $title, string $deadline, ?User $owner = null): Task
    {
        $owner ??= $this->user;

        return Task::factory()->create([
            'user_id'   => $owner->id,
            'course_id' => Course::factory()->create(['user_id' => $owner->id])->id,
            'title'     => $title,
            'deadline'  => $deadline,
        ]);
    }

    public function test_default_bulan_ini_dan_tanggal_hari_ini(): void
    {
        $this->task('Kuis Hari Ini', '2026-12-17 20:00');

        $this->actingAs($this->user)->get(route('calendar'))
            ->assertOk()
            ->assertSee('Desember 2026')
            ->assertSeeInOrder(['data-testid="selected-day"', 'Kamis, 17 Desember 2026', 'Kuis Hari Ini'], false);
    }

    public function test_menampilkan_tugas_di_bulan_tersebut_saja(): void
    {
        $this->task('Desember Satu', '2026-12-24 23:59'); // belum masuk notifikasi, di luar kisi Januari
        $this->task('Januari Jauh', '2027-01-20 23:59');

        $this->actingAs($this->user)->get(route('calendar'))
            ->assertSee('Desember Satu')
            ->assertDontSee('Januari Jauh');

        $this->actingAs($this->user)->get(route('calendar', ['bulan' => '2027-01']))
            ->assertOk()
            ->assertSee('Januari 2027')
            ->assertSee('Januari Jauh')
            ->assertDontSee('Desember Satu')
            ->assertSee('Klik salah satu tanggal'); // bukan bulan ini -> belum ada tanggal dipilih
    }

    public function test_pilih_tanggal_menampilkan_tugasnya(): void
    {
        $this->task('Makalah', '2026-12-22 23:59');
        $this->task('Presentasi', '2026-12-22 08:00');

        $this->actingAs($this->user)->get(route('calendar', ['bulan' => '2026-12', 'tanggal' => '2026-12-22']))
            ->assertOk()
            ->assertSeeInOrder(['Selasa, 22 Desember 2026', '2 deadline', 'Presentasi', 'Makalah']);
    }

    public function test_tanggal_kosong(): void
    {
        $this->actingAs($this->user)->get(route('calendar', ['bulan' => '2026-12', 'tanggal' => '2026-12-25']))
            ->assertOk()
            ->assertSee('Tidak ada deadline di tanggal ini.');
    }

    public function test_hari_terpadat_ditandai(): void
    {
        $this->task('A', '2026-12-22 08:00');
        $this->task('B', '2026-12-22 10:00');
        $this->task('C', '2026-12-28 10:00');

        $this->actingAs($this->user)->get(route('calendar'))
            ->assertSee('data-testid="busiest-day"', false)
            ->assertSee('Selasa, 22 Desember');
    }

    public function test_parameter_tidak_valid_kembali_ke_bulan_ini(): void
    {
        foreach (['2026-13', 'abc', '1999-01', '2026-1'] as $bulan) {
            $this->actingAs($this->user)->get(route('calendar', ['bulan' => $bulan]))
                ->assertOk()
                ->assertSee('Desember 2026');
        }

        // Tanggal di luar bulan yang ditampilkan / tidak valid diabaikan
        $this->actingAs($this->user)->get(route('calendar', ['bulan' => '2027-01', 'tanggal' => '2026-12-17']))
            ->assertOk()->assertSee('Klik salah satu tanggal');
        $this->actingAs($this->user)->get(route('calendar', ['bulan' => '2027-02', 'tanggal' => '2027-02-30']))
            ->assertOk()->assertSee('Klik salah satu tanggal');
    }

    public function test_hanya_tugas_milik_sendiri(): void
    {
        $this->task('Punya Saya', '2026-12-17 20:00');
        $this->task('Punya Orang', '2026-12-17 20:00', User::factory()->create());

        $this->actingAs($this->user)->get(route('calendar'))
            ->assertSee('Punya Saya')
            ->assertDontSee('Punya Orang');
    }

    public function test_menu_kalender_ada_di_navigasi(): void
    {
        $this->actingAs($this->user)->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('calendar'))
            ->assertSee(route('courses.index')); // Mata Kuliah tetap bisa dibuka (sidebar & menu avatar)
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get(route('calendar'))->assertRedirect(route('login'));
    }
}
