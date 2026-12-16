<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\WhatsAppSender;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Menyimpan kartu "Pengingat WhatsApp" di halaman Profil:
 * nomor WA, saklar aktif/mati, dan jam kirim pengingat H-2 & H-1.
 */
class WhatsAppSettingsController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        // Seragamkan dulu format nomor (08xx / +62 / spasi / strip -> 628xx) sebelum divalidasi.
        $request->merge([
            'whatsapp_number' => User::normalizeWhatsapp($request->input('whatsapp_number')),
        ]);

        // Bag 'whatsapp': pesan error tampil di kartu ini saja, bukan di kartu Pengaturan Aplikasi.
        $validated = $request->validateWithBag('whatsapp', [
            // 62 + 8 + 7..11 digit = nomor HP Indonesia (10-15 digit total).
            'whatsapp_number'   => ['nullable', 'regex:/^628\d{7,11}$/', 'required_if_accepted:whatsapp_reminder'],
            'whatsapp_reminder' => ['required', 'boolean'],
            'whatsapp_hour'     => ['required', 'integer', 'between:0,23'],
            // Kotak centang "Ingatkan saya pada": minimal satu jika pengingat diaktifkan.
            'whatsapp_days'     => ['array', 'required_if_accepted:whatsapp_reminder'],
            'whatsapp_days.*'   => ['integer', Rule::in(array_keys(User::WHATSAPP_DAY_OPTIONS))],
        ], [
            'whatsapp_number.regex'                => 'Nomor WhatsApp tidak valid. Contoh: 081234567890.',
            'whatsapp_number.required_if_accepted' => 'Isi nomor WhatsApp dulu untuk mengaktifkan pengingat.',
            'whatsapp_days.required_if_accepted'   => 'Pilih minimal satu waktu pengingat.',
        ], [
            'whatsapp_number'   => 'nomor WhatsApp',
            'whatsapp_reminder' => 'pengingat WhatsApp',
            'whatsapp_hour'     => 'jam kirim',
            'whatsapp_days'     => 'waktu pengingat',
        ]);

        // Tidak ada kotak yang dicentang -> browser tidak mengirim field ini sama sekali.
        $validated['whatsapp_days'] ??= [];

        $user = $request->user();
        $user->update($validated);

        $message = $user->whatsapp_reminder
            ? sprintf('Pengingat WhatsApp aktif: dikirim %s pukul %02d.00 WIB.', $user->whatsapp_days_label, $user->whatsapp_hour)
            : 'Pengaturan WhatsApp disimpan. Pengingat WhatsApp nonaktif.';

        return redirect()->to(route('profile.show') . '#whatsapp')->with('success', $message);
    }

    /**
     * Tombol "Kirim Pesan Uji": memastikan nomor benar & layanan WhatsApp tersambung.
     * Dibatasi (throttle) di routes/web.php agar tidak dipakai untuk spam.
     */
    public function test(Request $request, WhatsAppSender $sender): RedirectResponse
    {
        $user = $request->user();
        $back = redirect()->to(route('profile.show') . '#whatsapp');

        if (! $user->whatsapp_number) {
            return $back->with('error', 'Simpan nomor WhatsApp dulu sebelum mengirim pesan uji.');
        }

        $schedule = $user->whatsapp_reminder
            ? sprintf('Kamu akan diingatkan pada %s, pukul %02d.00 WIB.', $user->whatsapp_days_label, $user->whatsapp_hour)
            : 'Aktifkan saklar "Kirim Pengingat ke WhatsApp" di halaman Profil agar pengingat dikirim otomatis.';

        $message = "Halo {$user->name}! 👋\n\n"
            . "Ini *pesan uji* dari TaskMate Campus. Nomor WhatsApp-mu sudah tersambung. ✅\n\n"
            . $schedule;

        $result = $sender->send($user->whatsapp_number, $message);

        return $result['ok']
            ? $back->with('success', "Pesan uji terkirim ke {$user->whatsapp_local}. Cek WhatsApp-mu.")
            : $back->with('error', $result['error']);
    }
}
