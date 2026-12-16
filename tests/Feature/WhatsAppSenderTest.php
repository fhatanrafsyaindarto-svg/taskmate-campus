<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\WhatsAppSender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Pengirim pesan Fonnte + tombol "Kirim Pesan Uji" (Tahap 2).
 * Semua panggilan ke Fonnte DISIMULASIKAN (Http::fake), tidak ada pesan sungguhan.
 */
class WhatsAppSenderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();   // pengaman: tes gagal jika ada request sungguhan
        config(['services.fonnte.token' => 'token-uji']);
    }

    private function fakeFonnte(array $body): void
    {
        Http::fake(['api.fonnte.com/*' => Http::response($body)]);
    }

    private function userWithNumber(array $attributes = []): User
    {
        return User::factory()->create($attributes + [
            'name' => 'Fhatan', 'whatsapp_number' => '6281234567890', 'whatsapp_reminder' => true, 'whatsapp_hour' => 19,
        ]);
    }

    // ---------------- WhatsAppSender ----------------

    public function test_sends_correct_request_to_fonnte(): void
    {
        $this->fakeFonnte(['status' => true, 'detail' => 'success! message in queue']);

        $result = app(WhatsAppSender::class)->send('6281234567890', 'Halo');

        $this->assertTrue($result['ok']);
        Http::assertSent(fn (Request $request) => $request->url() === 'https://api.fonnte.com/send'
            && $request->hasHeader('Authorization', 'token-uji')
            && $request['target'] === '6281234567890'
            && $request['message'] === 'Halo'
            && $request['countryCode'] === '0');
    }

    public function test_reports_fonnte_rejection_in_indonesian(): void
    {
        $this->fakeFonnte(['status' => false, 'reason' => 'target invalid']);

        $result = app(WhatsAppSender::class)->send('6281234567890', 'Halo');

        $this->assertFalse($result['ok']);
        $this->assertStringContainsString('Nomor WhatsApp tujuan tidak valid', $result['error']);
    }

    public function test_handles_capitalized_status_field(): void
    {
        $this->fakeFonnte(['Status' => false, 'reason' => 'token invalid']);

        $result = app(WhatsAppSender::class)->send('6281234567890', 'Halo');

        $this->assertFalse($result['ok']);
        $this->assertSame('Token Fonnte tidak valid. Periksa FONNTE_TOKEN.', $result['error']);
    }

    public function test_does_not_call_fonnte_without_token(): void
    {
        config(['services.fonnte.token' => null]);
        Http::fake();

        $result = app(WhatsAppSender::class)->send('6281234567890', 'Halo');

        $this->assertFalse($result['ok']);
        $this->assertStringContainsString('FONNTE_TOKEN kosong', $result['error']);
        Http::assertNothingSent();
    }

    public function test_handles_connection_failure(): void
    {
        Http::fake(['api.fonnte.com/*' => Http::failedConnection()]);

        $result = app(WhatsAppSender::class)->send('6281234567890', 'Halo');

        $this->assertFalse($result['ok']);
        $this->assertStringContainsString('tidak bisa dihubungi', $result['error']);
    }

    // ---------------- Tombol "Kirim Pesan Uji" ----------------

    public function test_test_button_sends_message_to_saved_number(): void
    {
        $this->fakeFonnte(['status' => true]);
        $user = $this->userWithNumber();

        $this->actingAs($user)->post(route('whatsapp.test'))
            ->assertRedirect(route('profile.show') . '#whatsapp')
            ->assertSessionHas('success', 'Pesan uji terkirim ke 081234567890. Cek WhatsApp-mu.');

        Http::assertSent(fn (Request $request) => $request['target'] === '6281234567890'
            && str_contains($request['message'], 'Halo Fhatan')
            && str_contains($request['message'], 'pukul 19.00 WIB'));
    }

    public function test_test_button_shows_fonnte_error(): void
    {
        $this->fakeFonnte(['status' => false, 'reason' => 'insufficient quota']);

        $this->actingAs($this->userWithNumber())->post(route('whatsapp.test'))
            ->assertSessionHas('error', 'Kuota pesan Fonnte habis.');
    }

    public function test_test_button_requires_saved_number(): void
    {
        Http::fake();

        $this->actingAs(User::factory()->create())->post(route('whatsapp.test'))
            ->assertSessionHas('error', 'Simpan nomor WhatsApp dulu sebelum mengirim pesan uji.');

        Http::assertNothingSent();
    }

    public function test_test_button_is_rate_limited(): void
    {
        $this->fakeFonnte(['status' => true]);
        $user = $this->userWithNumber();

        foreach (range(1, 3) as $i) {
            $this->actingAs($user)->post(route('whatsapp.test'))->assertRedirect();
        }

        $this->actingAs($user)->post(route('whatsapp.test'))->assertStatus(429);
        Http::assertSentCount(3);
    }

    public function test_guest_cannot_send_test_message(): void
    {
        Http::fake();

        $this->post(route('whatsapp.test'))->assertRedirect(route('login'));
        Http::assertNothingSent();
    }
}
