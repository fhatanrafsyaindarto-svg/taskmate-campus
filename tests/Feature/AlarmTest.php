<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** Alarm deadline bervariasi: alarm di website + file kalender (.ics). */
class AlarmTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Course $course;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-17 10:00:00');

        $this->user   = User::factory()->create();
        $this->course = Course::factory()->create(['user_id' => $this->user->id, 'name' => 'Kalkulus']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function task(string $title, string $deadline, bool $done = false, ?User $owner = null): Task
    {
        $owner ??= $this->user;

        return Task::factory()->create([
            'user_id'      => $owner->id,
            'course_id'    => $owner->is($this->user) ? $this->course->id : Course::factory()->create(['user_id' => $owner->id])->id,
            'title'        => $title,
            'deadline'     => $deadline,
            'is_done'      => $done,
            'completed_at' => $done ? now() : null,
        ]);
    }

    // ---------------- Pengaturan bunyi ----------------

    public function test_akun_baru_memakai_bunyi_lonceng(): void
    {
        $this->assertSame('lonceng', User::factory()->create()->fresh()->alarm_sound);
    }

    public function test_bunyi_alarm_bisa_diganti(): void
    {
        $this->actingAs($this->user)
            ->patch(route('settings.update'), ['alarm_sound' => 'digital'])
            ->assertRedirect(route('profile.show') . '#pengaturan');

        $this->assertSame('digital', $this->user->fresh()->alarm_sound);
    }

    public function test_bunyi_alarm_tidak_dikenal_ditolak(): void
    {
        $this->actingAs($this->user)
            ->patch(route('settings.update'), ['alarm_sound' => 'sirene'])
            ->assertSessionHasErrors('alarm_sound');

        $this->assertSame('lonceng', $this->user->fresh()->alarm_sound);
    }

    public function test_profil_menampilkan_pilihan_bunyi_dan_tombol_coba(): void
    {
        $this->actingAs($this->user)->get(route('profile.show'))
            ->assertOk()
            ->assertSee('Bunyi Alarm')
            ->assertSee('data-alarm-preview="alarm_sound"', false)
            ->assertSee('Tanpa Suara');
    }

    // ---------------- Data alarm di website ----------------

    public function test_data_alarm_hanya_tugas_aktif_sampai_h3(): void
    {
        $this->task('Tiga Jam', '2026-12-17 12:30');
        $this->task('Besok', '2026-12-18 23:59');
        $this->task('H3', '2026-12-20 23:59');
        $this->task('H4', '2026-12-21 08:00');          // terlalu jauh
        $this->task('Telat', '2026-12-16 23:59');       // sudah lewat
        $this->task('Beres', '2026-12-18 08:00', done: true);
        $this->task('Orang Lain', '2026-12-18 08:00', owner: User::factory()->create());

        $alarm = $this->user->alarmTasks();

        $this->assertSame(['Tiga Jam', 'Besok', 'H3'], array_column($alarm, 'title'));
        $this->assertSame([0, 1, 3], array_column($alarm, 'days_left'));
        $this->assertSame(Carbon::parse('2026-12-17 12:30')->getTimestamp() * 1000, $alarm[0]['deadline']);
        $this->assertSame('Kalkulus', $alarm[0]['course']);
    }

    public function test_layout_menyertakan_data_alarm_dan_bunyi(): void
    {
        $this->user->update(['alarm_sound' => 'lembut']);
        $this->task('Kuis <b>Limit</b>', '2026-12-18 08:00');

        $html = $this->actingAs($this->user)->get(route('dashboard'))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/<script type="application\/json" id="alarm-data">(.+?)<\/script>/s', $html);
        preg_match('/id="alarm-data">(.+?)<\/script>/s', $html, $m);
        $data = json_decode($m[1], true);

        $this->assertSame('lembut', $data['sound']);
        $this->assertSame('Kuis <b>Limit</b>', $data['tasks'][0]['title']);
        $this->assertStringNotContainsString('<b>', $m[1]); // tag di-escape di dalam JSON
    }

    // ---------------- File kalender (.ics) ----------------

    public function test_unduh_alarm_satu_tugas(): void
    {
        $task = $this->task('Makalah Etika, Bab 2; revisi', '2026-12-20 23:59');

        $response = $this->actingAs($this->user)->get(route('tasks.alarm', $task));

        $response->assertOk()
            ->assertHeader('Content-Type', 'text/calendar; charset=utf-8')
            ->assertHeader('Content-Disposition', 'attachment; filename="alarm-makalah-etika-bab-2-revisi.ics"');

        $ics = $response->getContent();
        $this->assertStringStartsWith("BEGIN:VCALENDAR\r\n", $ics);
        $this->assertStringEndsWith("END:VCALENDAR\r\n", $ics);
        $this->assertStringContainsString('SUMMARY:Deadline: Makalah Etika\, Bab 2\; revisi', $ics);
        $this->assertStringContainsString("DTEND:20261220T165900Z", $ics);      // 23:59 WIB = 16:59 UTC
        $this->assertStringContainsString("DTSTART:20261220T162900Z", $ics);
        $this->assertSame(3, substr_count($ics, 'BEGIN:VALARM'));
        $this->assertStringContainsString('TRIGGER;RELATED=END:-P3D', $ics);
        $this->assertStringContainsString('TRIGGER;RELATED=END:-P1D', $ics);
        $this->assertStringContainsString('TRIGGER;RELATED=END:-PT3H', $ics);
    }

    public function test_baris_ics_tidak_lebih_dari_75_byte(): void
    {
        $task = $this->task(str_repeat('Analisis Ketahanan Pangan ', 8), '2026-12-20 23:59');

        $ics = $this->actingAs($this->user)->get(route('tasks.alarm', $task))->getContent();

        foreach (explode("\r\n", $ics) as $line) {
            $this->assertLessThanOrEqual(75, strlen($line), $line);
        }
        // Setelah "unfold", judul tetap utuh
        $this->assertStringContainsString(rtrim(str_repeat('Analisis Ketahanan Pangan ', 8)), str_replace("\r\n ", '', $ics));
    }

    public function test_unduh_alarm_semua_tugas_aktif(): void
    {
        $this->task('Satu', '2026-12-18 08:00');
        $this->task('Dua', '2027-01-10 08:00');
        $this->task('Telat', '2026-12-16 08:00');
        $this->task('Beres', '2026-12-19 08:00', done: true);

        $ics = $this->actingAs($this->user)->get(route('tasks.alarm-all'))
            ->assertOk()
            ->assertHeader('Content-Disposition', 'attachment; filename="alarm-semua-tugas.ics"')
            ->getContent();

        $this->assertSame(2, substr_count($ics, 'BEGIN:VEVENT'));
        $this->assertStringContainsString('Deadline: Satu', $ics);
        $this->assertStringContainsString('Deadline: Dua', $ics);
        $this->assertStringNotContainsString('Telat', $ics);
        $this->assertStringNotContainsString('Beres', $ics);
    }

    public function test_tidak_bisa_unduh_alarm_tugas_orang_lain(): void
    {
        $other = $this->task('Rahasia', '2026-12-18 08:00', owner: User::factory()->create());

        $this->actingAs($this->user)->get(route('tasks.alarm', $other))->assertForbidden();
    }

    public function test_tamu_tidak_bisa_unduh_alarm(): void
    {
        $task = $this->task('Satu', '2026-12-18 08:00');

        $this->get(route('tasks.alarm', $task))->assertRedirect(route('login'));
        $this->get(route('tasks.alarm-all'))->assertRedirect(route('login'));
    }

    public function test_detail_tugas_menampilkan_tombol_pasang_alarm(): void
    {
        $task = $this->task('Satu', '2026-12-18 08:00');

        $this->actingAs($this->user)->get(route('tasks.show', $task))
            ->assertOk()
            ->assertSee('Pasang Alarm di HP')
            ->assertSee(route('tasks.alarm', $task))
            ->assertSee('https://calendar.google.com/calendar/render?action=TEMPLATE', false);
    }

    public function test_tombol_alarm_disembunyikan_untuk_tugas_selesai_atau_lewat(): void
    {
        $done = $this->task('Beres', '2026-12-18 08:00', done: true);
        $late = $this->task('Telat', '2026-12-16 08:00');

        $this->actingAs($this->user)->get(route('tasks.show', $done))->assertOk()->assertDontSee('Pasang Alarm di HP');
        $this->actingAs($this->user)->get(route('tasks.show', $late))->assertOk()->assertDontSee('Pasang Alarm di HP');
    }

    public function test_daftar_tugas_punya_tombol_alarm_semua(): void
    {
        $this->actingAs($this->user)->get(route('tasks.index'))
            ->assertOk()
            ->assertSee(route('tasks.alarm-all'));
    }
}
