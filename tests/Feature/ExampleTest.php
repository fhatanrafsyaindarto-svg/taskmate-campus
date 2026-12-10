<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_sees_landing_page(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Semua deadline kuliah,', false)
            ->assertSee('Info tugas yang tersebar di mana-mana')
            ->assertSee('Yang bisa dilakukan TaskMate Campus')
            ->assertSee('Empat langkah sederhana')
            ->assertSee('80%')
            ->assertSee(route('login'))
            ->assertSee(route('register'));
    }

    public function test_landing_page_has_no_team_section_student_ids_or_demo_credentials(): void
    {
        $this->get('/')
            ->assertDontSee('Tim Pengembang')
            ->assertDontSee('Fhatan Rafsya Indarto')
            ->assertDontSee('1267050019')
            ->assertDontSee('1267050006')
            ->assertDontSee('1267050110')
            ->assertDontSee('demo@taskmate.test');
    }

    public function test_logged_in_user_is_redirected_from_home_to_dashboard(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/')->assertRedirect(route('dashboard'));
    }
}
