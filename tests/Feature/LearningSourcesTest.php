<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Task;
use App\Models\User;
use App\Support\LearningSources;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Halaman Detail Tugas + Rekomendasi Sumber Belajar.
 */
class LearningSourcesTest extends TestCase
{
    use RefreshDatabase;

    private function taskFor(User $user, string $title, string $course = 'Computational Thinking'): Task
    {
        $course = Course::factory()->create(['user_id' => $user->id, 'name' => $course]);

        return Task::factory()->create(['user_id' => $user->id, 'course_id' => $course->id, 'title' => $title]);
    }

    // ---------------- Aturan kata kunci ----------------

    public function test_keyword_drops_task_type_words_and_numbers(): void
    {
        $task = $this->taskFor(User::factory()->create(), 'Makalah Algoritma Sorting (Pertemuan 5)');

        $this->assertSame('Algoritma Sorting', LearningSources::keywordFor($task));
    }

    public function test_keyword_falls_back_to_course_name_when_title_is_generic(): void
    {
        $task = $this->taskFor(User::factory()->create(), 'Tugas UTS 2', 'Basis Data');

        $this->assertSame('Basis Data', LearningSources::keywordFor($task));
    }

    public function test_every_source_link_contains_encoded_keyword(): void
    {
        $sources = LearningSources::for('Algoritma & Struktur Data');

        $this->assertCount(count(LearningSources::SITES), $sources);
        foreach ($sources as $source) {
            $this->assertStringStartsWith('https://', $source['url']);
            $this->assertStringContainsString('Algoritma%20%26%20Struktur%20Data', $source['url']);
        }
    }

    // ---------------- Halaman detail ----------------

    public function test_owner_sees_detail_page_with_learning_sources(): void
    {
        $user = User::factory()->create();
        $task = $this->taskFor($user, 'Laporan Praktikum Jaringan Komputer');

        $this->actingAs($user)->get(route('tasks.show', $task))
            ->assertOk()
            ->assertSee('Laporan Praktikum Jaringan Komputer')
            ->assertSee('Sumber Belajar yang Disarankan')
            ->assertSee('Google Scholar')
            ->assertSee('https://scholar.google.com/scholar?q=Jaringan%20Komputer', false);
    }

    public function test_student_can_replace_keyword(): void
    {
        $user = User::factory()->create();
        $task = $this->taskFor($user, 'Makalah Algoritma Sorting');

        $this->actingAs($user)->get(route('tasks.show', ['task' => $task, 'q' => 'bubble sort']))
            ->assertOk()
            ->assertSee('https://www.youtube.com/results?search_query=bubble%20sort', false)
            ->assertSee('Kembali ke kata kunci otomatis');
    }

    public function test_other_student_cannot_open_detail_page(): void
    {
        $task = $this->taskFor(User::factory()->create(), 'Tugas Rahasia');

        $this->actingAs(User::factory()->create())
            ->get(route('tasks.show', $task))
            ->assertForbidden();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $task = $this->taskFor(User::factory()->create(), 'Tugas Apa Saja');

        $this->get(route('tasks.show', $task))->assertRedirect(route('login'));
    }

    public function test_task_list_links_to_detail_page(): void
    {
        $user = User::factory()->create();
        $task = $this->taskFor($user, 'Esai Etika Profesi');

        $this->actingAs($user)->get(route('tasks.index'))
            ->assertSee(route('tasks.show', $task), false);
    }
}
