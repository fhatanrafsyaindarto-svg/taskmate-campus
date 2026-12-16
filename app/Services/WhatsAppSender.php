<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * "Jembatan" antara TaskMate Campus dan WhatsApp, lewat layanan Fonnte (fonnte.com).
 *
 * Bagian lain aplikasi cukup memanggil:
 *     $result = app(WhatsAppSender::class)->send('6281234567890', 'Halo!');
 *     if ($result['ok']) { ... } else { echo $result['error']; }
 *
 * Token Fonnte disimpan di .env (FONNTE_TOKEN), TIDAK di dalam kode.
 */
class WhatsAppSender
{
    /** Apakah token Fonnte sudah diisi? Tanpa token, pesan tidak bisa dikirim. */
    public function isConfigured(): bool
    {
        return filled(config('services.fonnte.token'));
    }

    /**
     * Kirim satu pesan teks.
     *
     * @param  string  $target  nomor format internasional, mis. "6281234567890"
     * @return array{ok: bool, error: ?string}
     */
    public function send(string $target, string $message): array
    {
        if (! $this->isConfigured()) {
            return $this->fail('Layanan WhatsApp belum diatur (FONNTE_TOKEN kosong).');
        }

        try {
            $response = Http::timeout(20)
                ->withHeaders(['Authorization' => config('services.fonnte.token')])
                ->asForm()
                ->post(config('services.fonnte.url'), [
                    'target'      => $target,
                    'message'     => $message,
                    'countryCode' => '0',   // nomor sudah lengkap (62...), jangan diubah lagi oleh Fonnte
                ]);
        } catch (ConnectionException $e) {
            Log::warning('Fonnte tidak bisa dihubungi', ['error' => $e->getMessage()]);

            return $this->fail('Server WhatsApp tidak bisa dihubungi. Coba lagi nanti.');
        }

        // Fonnte membalas {"status": true, ...} jika berhasil masuk antrean,
        // atau {"status": false, "reason": "..."} jika gagal.
        // (Beberapa balasan error memakai "Status" huruf besar, jadi keduanya dicek.)
        $status = $response->json('status') ?? $response->json('Status');

        if ($response->successful() && $status === true) {
            return ['ok' => true, 'error' => null];
        }

        $reason = (string) ($response->json('reason') ?? 'HTTP ' . $response->status());
        Log::warning('Fonnte menolak pesan', ['reason' => $reason]);

        return $this->fail($this->translate($reason));
    }

    /** Ubah alasan gagal dari Fonnte (bahasa Inggris) menjadi pesan yang mudah dipahami. */
    private function translate(string $reason): string
    {
        return match (true) {
            str_contains($reason, 'token')        => 'Token Fonnte tidak valid. Periksa FONNTE_TOKEN.',
            str_contains($reason, 'target')       => 'Nomor WhatsApp tujuan tidak valid atau tidak terdaftar di WhatsApp.',
            str_contains($reason, 'quota')        => 'Kuota pesan Fonnte habis.',
            str_contains($reason, 'disconnect'),
            str_contains($reason, 'device')       => 'Nomor pengirim di Fonnte sedang tidak terhubung. Scan ulang QR di fonnte.com.',
            default                               => "Pesan gagal dikirim ({$reason}).",
        };
    }

    /** @return array{ok: false, error: string} */
    private function fail(string $error): array
    {
        return ['ok' => false, 'error' => $error];
    }
}
