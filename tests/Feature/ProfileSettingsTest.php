<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Halaman Profil (ringkasan) dan kartu Pengaturan Aplikasi.
 */
class ProfileSettingsTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-10 14:00'));

        $this->user = User::factory()->create(['name' => 'Fhatan Rafsya', 'nim' => '1267050019', 'semester' => 1]);
        $kalkulus = Course::factory()->create(['user_id' => $this->user->id, 'name' => 'Kalkulus']);
        $basdat = Course::factory()->create(['user_id' => $this->user->id, 'name' => 'Basis Data']);

        // Dibuat berurutan: A (deadline jauh) dulu, lalu B (deadline dekat).
        Task::factory()->create(['user_id' => $this->user->id, 'course_id' => $kalkulus->id, 'title' => 'A Kalkulus', 'deadline' => '2026-12-20 10:00', 'created_at' => now()->subDay()]);
        Task::factory()->create(['user_id' => $this->user->id, 'course_id' => $basdat->id, 'title' => 'B Basdat', 'deadline' => '2026-12-12 10:00', 'created_at' => now()]);
        Task::factory()->create(['user_id' => $this->user->id, 'course_id' => $kalkulus->id, 'title' => 'C Telat', 'deadline' => '2026-12-08 10:00', 'created_at' => now()->subDays(5)]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_profile_page_shows_student_card_stats_courses_and_settings(): void
    {
        $this->actingAs($this->user)->get(route('profile.show'))
            ->assertOk()
            ->assertSee('Aktif · Ganjil 2026/2027')
            ->assertSee('NIM: 1267050019')
            ->assertSee('Edit Info Mahasiswa')
            ->assertSee('Total Tugas Tercatat')
            ->assertSee('1 Tugas Terlambat')
            ->assertSee('Mata Kuliah Aktif')
            ->assertSee('Semester 1 · Rencana Studi Mahasiswa')
            ->assertSeeInOrder(['Basis Data', 'Kalkulus'])
            ->assertSee('Pengaturan Aplikasi')
            ->assertSee('Bahasa Indonesia')
            ->assertSee('v1.0.0');
    }

    public function test_share_button_contains_progress_text(): void
    {
        $this->actingAs($this->user)->get(route('profile.show'))
            ->assertSee('data-share-text="Saya sudah menyelesaikan 0 dari 3 tugas kuliah (0% tepat waktu) di TaskMate Campus', false);
    }

    public function test_academic_period_switches_to_genap_in_february(): void
    {
        Carbon::setTestNow(Carbon::parse('2027-03-01 09:00'));

        $this->actingAs($this->user)->get(route('profile.show'))->assertSee('Aktif · Genap 2026/2027');
    }

    public function test_edit_page_contains_forms_and_back_link(): void
    {
        $this->actingAs($this->user)->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Kembali ke Profil')
            ->assertSee('Informasi Profil')
            ->assertSee('Ubah Password')
            ->assertSee('Hapus Akun');
    }

    public function test_new_user_gets_default_settings(): void
    {
        $user = User::factory()->create();

        $this->assertSame('deadline', $user->task_sort);
        $this->assertTrue($user->show_summary);
        $this->assertSame('light', $user->theme);
        $this->assertSame(2, $user->reminder_days);
    }

    public function test_settings_can_be_saved_partially_and_redirect_back_to_settings_card(): void
    {
        $this->actingAs($this->user)
            ->patch(route('settings.update'), ['theme' => 'dark'])
            ->assertRedirect(route('profile.show') . '#pengaturan')
            ->assertSessionHas('success', 'Pengaturan berhasil disimpan.');

        $this->user->refresh();
        $this->assertSame('dark', $this->user->theme);
        $this->assertSame('deadline', $this->user->task_sort); // tidak ikut berubah
    }

    public function test_invalid_settings_are_rejected(): void
    {
        $this->actingAs($this->user)
            ->patch(route('settings.update'), ['task_sort' => 'acak', 'theme' => 'pink'])
            ->assertSessionHasErrors(['task_sort', 'theme']);
    }

    public function test_dark_mode_is_applied_to_every_page(): void
    {
        $this->user->update(['theme' => 'dark']);

        foreach (['dashboard', 'tasks.index', 'profile.show'] as $route) {
            $this->actingAs($this->user)->get(route($route))->assertSee('data-bs-theme="dark"', false);
        }
    }

    public function test_light_mode_by_default(): void
    {
        $this->actingAs($this->user)->get(route('dashboard'))->assertSee('data-bs-theme="light"', false);
    }

    public function test_dashboard_summary_can_be_hidden_but_overdue_banner_stays(): void
    {
        $this->user->update(['show_summary' => false]);

        $this->actingAs($this->user)->get(route('dashboard'))
            ->assertDontSee('Total Tugas Tercatat')
            ->assertSee('1 Tugas Terlambat');
    }

    public function test_task_list_follows_default_sort_setting(): void
    {
        $titles = fn () => $this->actingAs($this->user)->get(route('tasks.index'))
            ->viewData('tasks')->pluck('title')->all();

        $this->assertSame(['C Telat', 'B Basdat', 'A Kalkulus'], $titles());           // deadline terdekat

        $this->user->update(['task_sort' => 'newest']);
        $this->assertSame(['B Basdat', 'A Kalkulus', 'C Telat'], $titles());           // baru ditambahkan

        $this->user->update(['task_sort' => 'course']);
        $this->assertSame(['B Basdat', 'C Telat', 'A Kalkulus'], $titles());           // Basis Data, lalu Kalkulus
    }
}
