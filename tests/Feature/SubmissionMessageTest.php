<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Task;
use App\Models\User;
use App\Support\SubmissionMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** Teks pengumpulan tugas otomatis di halaman Detail Tugas. */
class SubmissionMessageTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Task $task;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-16 09:00:00');

        $this->user = User::factory()->create([
            'name' => 'Muhammad Fauzan', 'nim' => '1227050089',
            'prodi' => 'Teknik Informatika', 'semester' => 3,
        ]);
        $course = Course::factory()->create(['user_id' => $this->user->id, 'name' => 'Pendidikan Pancasila']);
        $this->task = Task::factory()->create([
            'user_id' => $this->user->id, 'course_id' => $course->id,
            'title' => 'Makalah Nilai Pancasila', 'deadline' => '2026-12-18 23:59',
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_gaya_islami_berisi_salam_dan_data_mahasiswa(): void
    {
        $text = SubmissionMessage::make($this->task, $this->user, 'islami');

        $this->assertStringStartsWith("Assalamu'alaikum warahmatullahi wabarakatuh.", $text);
        $this->assertStringContainsString('Izin mengumpulkan tugas “Makalah Nilai Pancasila” mata kuliah Pendidikan Pancasila.', $text);
        $this->assertStringContainsString('Nama: Muhammad Fauzan', $text);
        $this->assertStringContainsString('NIM: 1227050089', $text);
        $this->assertStringContainsString('Prodi: Teknik Informatika – Semester 3', $text);
        $this->assertStringEndsWith("Wassalamu'alaikum warahmatullahi wabarakatuh.", $text);
        $this->assertStringNotContainsString('melewati batas waktu', $text);
    }

    public function test_gaya_formal_sapaan_mengikuti_jam(): void
    {
        $this->assertStringStartsWith('Selamat pagi, Bapak/Ibu.', SubmissionMessage::make($this->task, $this->user, 'formal'));

        Carbon::setTestNow('2026-12-16 13:00:00');
        $this->assertStringStartsWith('Selamat siang', SubmissionMessage::make($this->task, $this->user, 'formal'));

        Carbon::setTestNow('2026-12-16 16:30:00');
        $this->assertStringStartsWith('Selamat sore', SubmissionMessage::make($this->task, $this->user, 'formal'));

        Carbon::setTestNow('2026-12-16 20:00:00');
        $text = SubmissionMessage::make($this->task, $this->user, 'formal');
        $this->assertStringStartsWith('Selamat malam', $text);
        $this->assertStringEndsWith("Hormat saya,\nMuhammad Fauzan", $text);
        $this->assertStringNotContainsString('Assalamu', $text);
    }

    public function test_tugas_terlambat_memuat_permohonan_maaf(): void
    {
        $this->task->update(['deadline' => '2026-12-15 23:59']);

        $text = SubmissionMessage::make($this->task->fresh(), $this->user, 'islami');

        $this->assertStringContainsString('melewati batas waktu', $text);
        $this->assertStringContainsString('kebijaksanaan Bapak/Ibu', $text);
    }

    public function test_tugas_selesai_tidak_dianggap_terlambat(): void
    {
        $this->task->update(['deadline' => '2026-12-15 23:59', 'is_done' => true, 'completed_at' => '2026-12-15 20:00']);

        $this->assertStringNotContainsString('melewati batas waktu', SubmissionMessage::make($this->task->fresh(), $this->user));
    }

    public function test_data_profil_kosong_tetap_rapi(): void
    {
        $this->user->update(['nim' => null, 'prodi' => null, 'semester' => null]);

        $text = SubmissionMessage::make($this->task, $this->user->fresh());

        $this->assertStringContainsString('NIM: (belum diisi)', $text);
        $this->assertStringNotContainsString('Prodi', $text);
    }

    public function test_halaman_detail_menampilkan_teks_dan_tombol_salin(): void
    {
        $this->actingAs($this->user)->get(route('tasks.show', $this->task))
            ->assertOk()
            ->assertSee('Teks Pengumpulan Tugas')
            ->assertSee('data-copy-submission', false)
            ->assertSee('id="submission-islami"', false)
            ->assertSee('id="submission-formal"', false)
            ->assertSee('NIM: 1227050089')
            ->assertDontSee('data-testid="nim-missing"', false);
    }

    public function test_peringatan_jika_nim_kosong(): void
    {
        $this->user->update(['nim' => null]);

        $this->actingAs($this->user)->get(route('tasks.show', $this->task))
            ->assertOk()
            ->assertSee('data-testid="nim-missing"', false)
            ->assertSee(route('profile.edit'));
    }

    public function test_judul_tugas_di_escape_dengan_aman(): void
    {
        $this->task->update(['title' => '<script>alert(1)</script>']);

        $this->actingAs($this->user)->get(route('tasks.show', $this->task))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false);
    }
}
