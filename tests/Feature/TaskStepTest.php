<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\TaskStep;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Fitur "Pecah Tugas": checklist langkah per tugas. */
class TaskStepTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Task $task;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->task = Task::factory()->create(['user_id' => $this->user->id, 'deadline' => now()->addDays(5)]);
    }

    private function back(): string
    {
        return route('tasks.show', $this->task) . '#pecah-tugas';
    }

    public function test_tambah_langkah(): void
    {
        $this->actingAs($this->user)
            ->post(route('steps.store', $this->task), ['title' => '  Cari 3 jurnal  '])
            ->assertRedirect($this->back());

        $this->actingAs($this->user)
            ->post(route('steps.store', $this->task), ['title' => 'Buat kerangka']);

        $this->assertSame(['Cari 3 jurnal', 'Buat kerangka'], $this->task->steps()->pluck('title')->all());
        $this->assertSame([1, 2], $this->task->steps()->pluck('position')->all());
    }

    public function test_langkah_wajib_diisi_dan_maksimal_150_karakter(): void
    {
        $this->actingAs($this->user)
            ->post(route('steps.store', $this->task), ['title' => ''])
            ->assertSessionHasErrorsIn('steps', 'title');

        $this->actingAs($this->user)
            ->post(route('steps.store', $this->task), ['title' => str_repeat('a', 151)])
            ->assertSessionHasErrorsIn('steps', 'title');

        $this->assertSame(0, $this->task->steps()->count());
    }

    public function test_maksimal_langkah_per_tugas(): void
    {
        for ($i = 1; $i <= TaskStep::MAX_PER_TASK; $i++) {
            $this->task->steps()->create(['title' => "Langkah {$i}", 'position' => $i]);
        }

        $this->actingAs($this->user)
            ->post(route('steps.store', $this->task), ['title' => 'Kelebihan'])
            ->assertSessionHas('error');

        $this->assertSame(TaskStep::MAX_PER_TASK, $this->task->steps()->count());
    }

    public function test_langkah_standar_hanya_saat_kosong(): void
    {
        $this->actingAs($this->user)
            ->post(route('steps.template', $this->task))
            ->assertRedirect($this->back());

        $this->assertSame(TaskStep::TEMPLATE, $this->task->steps()->pluck('title')->all());

        $this->actingAs($this->user)
            ->post(route('steps.template', $this->task))
            ->assertSessionHas('error');

        $this->assertSame(count(TaskStep::TEMPLATE), $this->task->steps()->count());
    }

    public function test_centang_dan_batal_centang(): void
    {
        $step = $this->task->steps()->create(['title' => 'Kerjakan', 'position' => 1]);

        $this->actingAs($this->user)->patch(route('steps.toggle', $step))->assertRedirect($this->back());
        $this->assertTrue($step->fresh()->is_done);

        $this->actingAs($this->user)->patch(route('steps.toggle', $step));
        $this->assertFalse($step->fresh()->is_done);
    }

    public function test_hapus_langkah(): void
    {
        $step = $this->task->steps()->create(['title' => 'Kerjakan', 'position' => 1]);

        $this->actingAs($this->user)->delete(route('steps.destroy', $step))->assertRedirect($this->back());

        $this->assertModelMissing($step);
    }

    public function test_langkah_ikut_terhapus_bersama_tugas(): void
    {
        $step = $this->task->steps()->create(['title' => 'Kerjakan', 'position' => 1]);

        $this->actingAs($this->user)->delete(route('tasks.destroy', $this->task));

        $this->assertModelMissing($step);
    }

    public function test_tidak_bisa_mengubah_langkah_tugas_orang_lain(): void
    {
        $step = $this->task->steps()->create(['title' => 'Kerjakan', 'position' => 1]);
        $intruder = User::factory()->create();

        $this->actingAs($intruder)->post(route('steps.store', $this->task), ['title' => 'x'])->assertForbidden();
        $this->actingAs($intruder)->post(route('steps.template', $this->task))->assertForbidden();
        $this->actingAs($intruder)->patch(route('steps.toggle', $step))->assertForbidden();
        $this->actingAs($intruder)->delete(route('steps.destroy', $step))->assertForbidden();

        $this->assertFalse($step->fresh()->is_done);
        $this->assertSame(1, $this->task->steps()->count());
    }

    public function test_detail_tugas_menampilkan_langkah_dan_progres(): void
    {
        $this->task->steps()->create(['title' => 'Cari referensi', 'position' => 1, 'is_done' => true]);
        $this->task->steps()->create(['title' => 'Tulis <b>bab 1</b>', 'position' => 2]);

        $this->actingAs($this->user)->get(route('tasks.show', $this->task))
            ->assertOk()
            ->assertSee('Pecah Tugas')
            ->assertSeeInOrder(['Cari referensi', 'Tulis &lt;b&gt;bab 1&lt;/b&gt;'], false)
            ->assertSee('1/2 langkah')
            ->assertDontSee('data-testid="steps-complete"', false)
            ->assertDontSee('Pakai langkah standar');
    }

    public function test_saran_tandai_selesai_saat_semua_langkah_beres(): void
    {
        $this->task->steps()->create(['title' => 'Kerjakan', 'position' => 1, 'is_done' => true]);

        $this->actingAs($this->user)->get(route('tasks.show', $this->task))
            ->assertSee('data-testid="steps-complete"', false);
    }

    public function test_tugas_tanpa_langkah_menawarkan_langkah_standar(): void
    {
        $this->actingAs($this->user)->get(route('tasks.show', $this->task))
            ->assertSee('Pakai langkah standar')
            ->assertDontSee('data-testid="step-list"', false);
    }

    public function test_kartu_daftar_tugas_menampilkan_progres_langkah(): void
    {
        $this->task->steps()->create(['title' => 'A', 'position' => 1, 'is_done' => true]);
        $this->task->steps()->create(['title' => 'B', 'position' => 2]);
        $this->task->steps()->create(['title' => 'C', 'position' => 3]);

        $this->actingAs($this->user)->get(route('tasks.index'))
            ->assertOk()
            ->assertSee('1/3 langkah');

        $this->actingAs($this->user)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('1/3 langkah');
    }
}
