<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Task;
use App\Models\User;
use App\Models\WhatsappReminderLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\ResponseSequence;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Pengingat WhatsApp otomatis H-2 & H-1 (Tahap 3).
 * Waktu "sekarang" dibekukan: Rabu, 16 Desember 2026 pukul 07.00 WIB.
 * Semua pengiriman ke Fonnte disimulasikan.
 */
class WhatsAppReminderTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Course $course;
    private ResponseSequence $fonnte;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-16 07:00'));
        Http::preventStrayRequests();
        // Balasan Fonnte: default "berhasil"; tes bisa menyisipkan balasan "gagal" lebih dulu.
        $this->fonnte = Http::sequence()->whenEmpty(Http::response(['status' => true]));
        Http::fake(['api.fonnte.com/*' => $this->fonnte]);
        config(['services.fonnte.token' => 'token-uji']);

        $this->user = User::factory()->create([
            'name' => 'Fhatan', 'whatsapp_number' => '6281234567890', 'whatsapp_reminder' => true, 'whatsapp_hour' => 7,
        ]);
        $this->course = Course::factory()->create(['user_id' => $this->user->id, 'name' => 'Basis Data']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function task(string $title, string $deadline, array $extra = []): Task
    {
        return Task::factory()->create($extra + [
            'user_id' => $this->user->id, 'course_id' => $this->course->id,
            'title' => $title, 'deadline' => $deadline, 'is_done' => false,
        ]);
    }

    private function runReminders(): void
    {
        $this->artisan('reminders:whatsapp')->assertSuccessful();
    }

    // ---------------- Tugas mana yang diingatkan ----------------

    public function test_sends_one_summary_with_h1_and_h2_tasks_only(): void
    {
        $this->task('Laporan ERD', '2026-12-17 23:59');        // besok        -> H-1
        $this->task('Normalisasi', '2026-12-18 10:00');        // 2 hari lagi  -> H-2
        $this->task('Hari Ini', '2026-12-16 23:59');           // hari ini     -> tidak
        $this->task('Masih Jauh', '2026-12-19 10:00');         // 3 hari lagi  -> tidak
        $this->task('Sudah Beres', '2026-12-17 10:00', ['is_done' => true]);   // selesai -> tidak

        $this->runReminders();

        Http::assertSentCount(1);   // SATU pesan ringkasan, bukan satu pesan per tugas
        Http::assertSent(function (Request $request) {
            $msg = $request['message'];

            return $request['target'] === '6281234567890'
                && str_contains($msg, 'Halo Fhatan, ada 2 tugas')
                && str_contains($msg, "*Besok (H-1):*\n• Laporan ERD — Basis Data (Kamis, 17 Des · 23:59 WIB)")
                && str_contains($msg, "*2 hari lagi (H-2):*\n• Normalisasi — Basis Data")
                && ! str_contains($msg, 'Hari Ini')
                && ! str_contains($msg, 'Masih Jauh')
                && ! str_contains($msg, 'Sudah Beres');
        });

        $this->assertSame(2, WhatsappReminderLog::count());
    }

    public function test_follows_days_chosen_by_student(): void
    {
        $this->user->update(['whatsapp_days' => [3, 0]]);       // H-3 dan Hari-H saja
        $this->task('Hari Ini', '2026-12-16 23:59');           // Hari-H -> ya
        $this->task('Besok', '2026-12-17 23:59');              // H-1    -> tidak dipilih
        $this->task('Lusa', '2026-12-18 23:59');               // H-2    -> tidak dipilih
        $this->task('Tiga Hari', '2026-12-19 08:00');          // H-3    -> ya

        $this->runReminders();

        Http::assertSent(function (Request $request) {
            $msg = $request['message'];

            return str_contains($msg, "*Hari ini (Hari-H):*\n• Hari Ini")
                && str_contains($msg, "*3 hari lagi (H-3):*\n• Tiga Hari")
                && strpos($msg, 'Hari ini (Hari-H)') < strpos($msg, '3 hari lagi (H-3)')   // paling mendesak di atas
                && ! str_contains($msg, 'Besok')
                && ! str_contains($msg, 'Lusa');
        });
    }

    public function test_hari_h_is_skipped_if_deadline_already_passed(): void
    {
        $this->user->update(['whatsapp_days' => [0], 'whatsapp_hour' => 19]);
        $this->task('Pagi Tadi', '2026-12-16 10:00');          // jam kirim 19.00 -> sudah terlambat
        Carbon::setTestNow(Carbon::parse('2026-12-16 19:00'));

        $this->runReminders();

        Http::assertNothingSent();
    }

    public function test_no_message_when_no_days_chosen(): void
    {
        $this->user->update(['whatsapp_days' => []]);
        $this->task('Laporan ERD', '2026-12-17 23:59');

        $this->runReminders();

        Http::assertNothingSent();
    }

    public function test_no_message_when_no_h1_or_h2_tasks(): void
    {
        $this->task('Masih Jauh', '2026-12-25 10:00');

        $this->runReminders();

        Http::assertNothingSent();
    }

    // ---------------- Kapan dikirim ----------------

    public function test_waits_until_chosen_hour(): void
    {
        $this->user->update(['whatsapp_hour' => 19]);
        $this->task('Laporan ERD', '2026-12-17 23:59');

        $this->runReminders();                                 // jam 07.00 -> belum
        Http::assertNothingSent();

        Carbon::setTestNow(Carbon::parse('2026-12-16 19:00'));
        $this->runReminders();                                 // jam 19.00 -> kirim
        Http::assertSentCount(1);
    }

    public function test_catches_up_if_server_missed_the_chosen_hour(): void
    {
        $this->task('Laporan ERD', '2026-12-17 23:59');
        Carbon::setTestNow(Carbon::parse('2026-12-16 09:00'));  // jam 07 terlewat

        $this->runReminders();

        Http::assertSentCount(1);
    }

    public function test_never_sends_same_task_twice_on_same_day(): void
    {
        $this->task('Laporan ERD', '2026-12-17 23:59');

        $this->runReminders();
        Carbon::setTestNow(Carbon::parse('2026-12-16 08:00'));
        $this->runReminders();
        Carbon::setTestNow(Carbon::parse('2026-12-16 20:00'));
        $this->runReminders();

        Http::assertSentCount(1);
    }

    public function test_reminds_again_next_day_h2_then_h1(): void
    {
        $this->task('Normalisasi', '2026-12-18 10:00');

        $this->runReminders();                                 // 16 Des -> H-2
        Carbon::setTestNow(Carbon::parse('2026-12-17 07:00'));
        $this->runReminders();                                 // 17 Des -> H-1

        Http::assertSentCount(2);
        $this->assertSame([2, 1], WhatsappReminderLog::orderBy('id')->pluck('days_before')->all());
    }

    // ---------------- Siapa yang dikirimi ----------------

    public function test_skips_students_who_turned_it_off_or_have_no_number(): void
    {
        $this->user->update(['whatsapp_reminder' => false]);
        $other = User::factory()->create(['whatsapp_reminder' => true, 'whatsapp_number' => null, 'whatsapp_hour' => 0]);
        $otherCourse = Course::factory()->create(['user_id' => $other->id]);

        $this->task('Laporan ERD', '2026-12-17 23:59');
        Task::factory()->create(['user_id' => $other->id, 'course_id' => $otherCourse->id, 'deadline' => '2026-12-17 23:59']);

        $this->runReminders();

        Http::assertNothingSent();
    }

    public function test_each_student_only_gets_own_tasks(): void
    {
        $other = User::factory()->create(['whatsapp_number' => '6289999999999', 'whatsapp_reminder' => true, 'whatsapp_hour' => 7]);
        $otherCourse = Course::factory()->create(['user_id' => $other->id]);
        Task::factory()->create(['user_id' => $other->id, 'course_id' => $otherCourse->id, 'title' => 'Tugas Teman', 'deadline' => '2026-12-17 23:59']);
        $this->task('Laporan ERD', '2026-12-17 23:59');

        $this->runReminders();

        Http::assertSentCount(2);
        Http::assertSent(fn (Request $r) => $r['target'] === '6281234567890'
            && str_contains($r['message'], 'Laporan ERD') && ! str_contains($r['message'], 'Tugas Teman'));
        Http::assertSent(fn (Request $r) => $r['target'] === '6289999999999'
            && str_contains($r['message'], 'Tugas Teman') && ! str_contains($r['message'], 'Laporan ERD'));
    }

    // ---------------- Kalau ada masalah ----------------

    public function test_failed_send_is_retried_next_hour(): void
    {
        $this->task('Laporan ERD', '2026-12-17 23:59');
        $this->fonnte->push(['status' => false, 'reason' => 'device disconnected']);   // kiriman pertama gagal

        $this->artisan('reminders:whatsapp')                   // gagal -> tidak dicatat
            ->expectsOutputToContain('Gagal: 1')
            ->assertSuccessful();
        $this->assertSame(0, WhatsappReminderLog::count());

        Carbon::setTestNow(Carbon::parse('2026-12-16 08:00'));
        $this->runReminders();                                 // dicoba lagi -> berhasil

        Http::assertSentCount(2);
        $this->assertSame(1, WhatsappReminderLog::count());
    }

    public function test_does_nothing_without_fonnte_token(): void
    {
        config(['services.fonnte.token' => null]);
        $this->task('Laporan ERD', '2026-12-17 23:59');

        $this->artisan('reminders:whatsapp')
            ->expectsOutputToContain('FONNTE_TOKEN belum diisi')
            ->assertSuccessful();

        Http::assertNothingSent();
    }

    public function test_command_is_scheduled_hourly(): void
    {
        $this->artisan('schedule:list')
            ->expectsOutputToContain('reminders:whatsapp')
            ->assertSuccessful();
    }
}
