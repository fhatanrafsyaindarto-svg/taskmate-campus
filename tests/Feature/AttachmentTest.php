<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Task;
use App\Models\TaskAttachment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AttachmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function taskOf(User $user): Task
    {
        return Task::factory()->create(['user_id' => $user->id]);
    }

    private function pdf(string $name = 'Soal Bab 3.pdf', int $kb = 300): UploadedFile
    {
        return UploadedFile::fake()->create($name, $kb, 'application/pdf');
    }

    /** Lampirkan file ke tugas lewat form edit (alur sebenarnya). */
    private function attach(User $user, Task $task, array $files)
    {
        return $this->actingAs($user)->put(route('tasks.update', $task), [
            'title'       => $task->title,
            'course_id'   => $task->course_id,
            'deadline'    => $task->deadline->format('Y-m-d\TH:i'),
            'is_done'     => '0',
            'attachments' => $files,
        ]);
    }

    public function test_user_can_add_attachments_when_creating_task(): void
    {
        $user = User::factory()->create();
        $course = Course::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)->post(route('tasks.store'), [
            'title'       => 'Laporan Praktikum',
            'course_id'   => $course->id,
            'deadline'    => '2026-12-20T23:59',
            'is_done'     => '0',
            'attachments' => [$this->pdf(), UploadedFile::fake()->create('foto papan.png', 120, 'image/png')],
        ])->assertRedirect(route('tasks.index'))->assertSessionHasNoErrors();

        $task = Task::where('title', 'Laporan Praktikum')->firstOrFail();
        $this->assertCount(2, $task->attachments);

        $attachment = $task->attachments->first();
        $this->assertSame('Soal Bab 3.pdf', $attachment->original_name);
        $this->assertStringStartsWith("attachments/{$user->id}/{$task->id}/", $attachment->path);
        $this->assertNotSame('Soal Bab 3.pdf', basename($attachment->path), 'Nama file di storage harus acak');
        Storage::disk('local')->assertExists($attachment->path);
    }

    public function test_attachment_count_and_names_are_shown(): void
    {
        $user = User::factory()->create();
        $task = $this->taskOf($user);
        $this->attach($user, $task, [$this->pdf('Rubrik Penilaian.pdf')])->assertSessionHasNoErrors();

        $this->actingAs($user)->get(route('tasks.index'))
            ->assertOk()->assertSee('1 lampiran');

        $this->actingAs($user)->get(route('tasks.edit', $task))
            ->assertOk()->assertSee('Rubrik Penilaian.pdf')->assertSee('bisa menambah 4 file lagi');
    }

    public function test_owner_can_open_pdf_inline_and_download_other_types(): void
    {
        $user = User::factory()->create();
        $task = $this->taskOf($user);
        $this->attach($user, $task, [
            $this->pdf('Soal.pdf'),
            UploadedFile::fake()->create('Template.docx', 50, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
        ])->assertSessionHasNoErrors();

        [$pdf, $docx] = $task->attachments()->get()->all();

        $inline = $this->actingAs($user)->get(route('attachments.show', $pdf))->assertOk();
        $this->assertStringContainsString('inline', $inline->headers->get('Content-Disposition'));

        $download = $this->actingAs($user)->get(route('attachments.show', $docx))->assertOk();
        $this->assertStringContainsString('attachment', $download->headers->get('Content-Disposition'));
        $this->assertStringContainsString('Template.docx', $download->headers->get('Content-Disposition'));
    }

    public function test_other_users_and_guests_cannot_access_attachments(): void
    {
        $owner = User::factory()->create();
        $task = $this->taskOf($owner);
        $this->attach($owner, $task, [$this->pdf()])->assertSessionHasNoErrors();
        $attachment = $task->attachments()->first();

        $intruder = User::factory()->create();
        $this->actingAs($intruder)->get(route('attachments.show', $attachment))->assertForbidden();
        $this->actingAs($intruder)->delete(route('attachments.destroy', $attachment))->assertForbidden();
        Storage::disk('local')->assertExists($attachment->path);

        auth()->logout();
        $this->get(route('attachments.show', $attachment))->assertRedirect(route('login'));
    }

    public function test_forbidden_file_types_are_rejected(): void
    {
        $user = User::factory()->create();
        $task = $this->taskOf($user);

        // Jenis file tidak diizinkan
        $this->attach($user, $task, [UploadedFile::fake()->create('virus.exe', 10, 'application/x-msdownload')])
            ->assertSessionHasErrors('attachments.0');

        // File berbahaya yang namanya diganti menjadi .pdf -> isinya tetap dicek
        $this->attach($user, $task, [UploadedFile::fake()->create('soal.pdf', 10, 'application/x-msdownload')])
            ->assertSessionHasErrors('attachments.0');

        $this->assertSame(0, $task->attachments()->count());
    }

    public function test_file_larger_than_10mb_is_rejected(): void
    {
        $user = User::factory()->create();
        $task = $this->taskOf($user);

        $this->attach($user, $task, [$this->pdf('besar.pdf', 10241)])
            ->assertSessionHasErrors(['attachments.0' => 'Lampiran ke-1 terlalu besar. Ukuran maksimal 10 MB per file.']);

        $this->attach($user, $task, [$this->pdf('pas.pdf', 10240)])->assertSessionHasNoErrors();
    }

    public function test_maximum_five_attachments_per_task(): void
    {
        $user = User::factory()->create();
        $task = $this->taskOf($user);

        $six = array_map(fn ($i) => $this->pdf("file{$i}.pdf", 10), range(1, 6));
        $this->attach($user, $task, $six)->assertSessionHasErrors('attachments');

        $this->attach($user, $task, array_slice($six, 0, 4))->assertSessionHasNoErrors();
        $this->attach($user, $task, [$this->pdf('a.pdf', 10), $this->pdf('b.pdf', 10)])
            ->assertSessionHasErrors('attachments');

        $this->assertSame(4, $task->attachments()->count());
    }

    public function test_deleting_attachment_removes_file(): void
    {
        $user = User::factory()->create();
        $task = $this->taskOf($user);
        $this->attach($user, $task, [$this->pdf()])->assertSessionHasNoErrors();
        $attachment = $task->attachments()->first();

        $this->actingAs($user)->delete(route('attachments.destroy', $attachment))
            ->assertRedirect(route('tasks.edit', $task));

        $this->assertModelMissing($attachment);
        Storage::disk('local')->assertMissing($attachment->path);
    }

    public function test_deleting_task_or_course_removes_files(): void
    {
        $user = User::factory()->create();
        $first = $this->taskOf($user);
        $second = $this->taskOf($user);
        $this->attach($user, $first, [$this->pdf()])->assertSessionHasNoErrors();
        $this->attach($user, $second, [$this->pdf()])->assertSessionHasNoErrors();
        $firstPath = $first->attachments()->first()->path;
        $secondPath = $second->attachments()->first()->path;

        $this->actingAs($user)->delete(route('tasks.destroy', $first));
        Storage::disk('local')->assertMissing($firstPath);
        $this->assertSame(0, TaskAttachment::where('task_id', $first->id)->count());

        $this->actingAs($user)->delete(route('courses.destroy', $second->course));
        Storage::disk('local')->assertMissing($secondPath);
    }
}
