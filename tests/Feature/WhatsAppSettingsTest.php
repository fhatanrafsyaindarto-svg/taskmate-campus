<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Kartu "Pengingat WhatsApp" di halaman Profil (Tahap 1).
 */
class WhatsAppSettingsTest extends TestCase
{
    use RefreshDatabase;

    private function save(User $user, array $data)
    {
        return $this->actingAs($user)->patch(route('whatsapp.update'), $data + [
            'whatsapp_number'   => '',
            'whatsapp_reminder' => '0',
            'whatsapp_hour'     => '7',
            'whatsapp_days'     => ['2', '1'],
        ]);
    }

    public function test_new_account_has_whatsapp_reminder_off_by_default(): void
    {
        $user = User::factory()->create();

        $this->assertFalse($user->whatsapp_reminder);
        $this->assertSame(7, $user->whatsapp_hour);
        $this->assertNull($user->whatsapp_number);
    }

    public function test_profile_page_shows_whatsapp_card(): void
    {
        $this->actingAs(User::factory()->create())->get(route('profile.show'))
            ->assertOk()
            ->assertSee('Pengingat WhatsApp')
            ->assertSee('Simpan Pengaturan WhatsApp');
    }

    /** Berbagai cara mengetik nomor -> semuanya disimpan dengan format yang sama. */
    public function test_number_is_normalized_to_international_format(): void
    {
        foreach (['081234567890', '+62 812-3456-7890', '6281234567890', '81234567890'] as $typed) {
            $this->assertSame('6281234567890', User::normalizeWhatsapp($typed), "Input: {$typed}");
        }

        $this->assertNull(User::normalizeWhatsapp(''));
        $this->assertNull(User::normalizeWhatsapp(null));
    }

    public function test_student_can_activate_whatsapp_reminder(): void
    {
        $user = User::factory()->create();

        $this->save($user, ['whatsapp_number' => '0812-3456-7890', 'whatsapp_reminder' => '1', 'whatsapp_hour' => '19'])
            ->assertRedirect(route('profile.show') . '#whatsapp')
            ->assertSessionHas('success', 'Pengingat WhatsApp aktif: dikirim H-2 dan H-1 pukul 19.00 WIB.');

        $user->refresh();
        $this->assertSame('6281234567890', $user->whatsapp_number);
        $this->assertTrue($user->whatsapp_reminder);
        $this->assertSame(19, $user->whatsapp_hour);
        $this->assertSame('081234567890', $user->whatsapp_local);
    }

    public function test_cannot_activate_without_number(): void
    {
        $user = User::factory()->create();

        $this->save($user, ['whatsapp_reminder' => '1'])
            ->assertSessionHasErrorsIn('whatsapp', ['whatsapp_number' => 'Isi nomor WhatsApp dulu untuk mengaktifkan pengingat.']);

        $this->assertFalse($user->fresh()->whatsapp_reminder);
    }

    public function test_invalid_numbers_are_rejected(): void
    {
        $user = User::factory()->create();

        foreach (['12345', '021-5551234', '0812', 'bukan nomor', '0812345678901234'] as $bad) {
            $this->save($user, ['whatsapp_number' => $bad])
                ->assertSessionHasErrorsIn('whatsapp', 'whatsapp_number');
        }

        $this->assertNull($user->fresh()->whatsapp_number);
    }

    public function test_hour_must_be_between_0_and_23(): void
    {
        $user = User::factory()->create();

        $this->save($user, ['whatsapp_hour' => '24'])->assertSessionHasErrorsIn('whatsapp', 'whatsapp_hour');
        $this->save($user, ['whatsapp_hour' => '-1'])->assertSessionHasErrorsIn('whatsapp', 'whatsapp_hour');
    }

    public function test_student_can_turn_off_and_remove_number(): void
    {
        $user = User::factory()->create([
            'whatsapp_number' => '6281234567890', 'whatsapp_reminder' => true,
        ]);

        $this->save($user, ['whatsapp_number' => '', 'whatsapp_reminder' => '0'])
            ->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertNull($user->whatsapp_number);
        $this->assertFalse($user->whatsapp_reminder);
    }

    // ---------------- Pilihan "Ingatkan saya pada" ----------------

    public function test_default_reminder_days_are_h2_and_h1(): void
    {
        $user = User::factory()->create();

        $this->assertSame([2, 1], $user->whatsapp_days);
        $this->assertSame('H-2 dan H-1', $user->whatsapp_days_label);
    }

    public function test_student_can_choose_reminder_days(): void
    {
        $user = User::factory()->create();

        $this->save($user, [
            'whatsapp_number' => '081234567890', 'whatsapp_reminder' => '1', 'whatsapp_hour' => '6',
            'whatsapp_days' => ['0', '3', '1'],
        ])->assertSessionHas('success', 'Pengingat WhatsApp aktif: dikirim H-3, H-1, dan Hari-H pukul 06.00 WIB.');

        $user->refresh();
        $this->assertSame([3, 1, 0], $user->whatsapp_days);
        $this->assertSame('3,1,0', $user->getRawOriginal('whatsapp_days'));
    }

    public function test_must_choose_at_least_one_day_when_active(): void
    {
        $user = User::factory()->create();

        // Tidak ada kotak yang dicentang -> field whatsapp_days tidak terkirim sama sekali.
        $this->actingAs($user)->patch(route('whatsapp.update'), [
            'whatsapp_number' => '081234567890', 'whatsapp_reminder' => '1', 'whatsapp_hour' => '7',
        ])->assertSessionHasErrorsIn('whatsapp', ['whatsapp_days' => 'Pilih minimal satu waktu pengingat.']);

        $this->assertFalse($user->fresh()->whatsapp_reminder);
    }

    public function test_unknown_day_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->save($user, ['whatsapp_days' => ['5']])
            ->assertSessionHasErrorsIn('whatsapp', 'whatsapp_days.0');
    }

    public function test_profile_shows_chosen_days_as_checked(): void
    {
        $user = User::factory()->create(['whatsapp_days' => [3, 0]]);

        $this->actingAs($user)->get(route('profile.show'))
            ->assertSee('id="whatsapp_day_3" autocomplete="off" checked', false)
            ->assertSee('id="whatsapp_day_0" autocomplete="off" checked', false)
            ->assertDontSee('id="whatsapp_day_2" autocomplete="off" checked', false);
    }

    public function test_whatsapp_number_is_hidden_from_serialization(): void
    {
        $user = User::factory()->create(['whatsapp_number' => '6281234567890']);

        $this->assertArrayNotHasKey('whatsapp_number', $user->toArray());
    }

    public function test_guest_cannot_save_whatsapp_settings(): void
    {
        $this->patch(route('whatsapp.update'), ['whatsapp_hour' => 7])->assertRedirect(route('login'));
    }
}
