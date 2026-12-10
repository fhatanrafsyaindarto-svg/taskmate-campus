<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Menyimpan kartu "Pengaturan Aplikasi" di halaman Profil.
 * Form dikirim otomatis setiap kali satu pengaturan diubah,
 * jadi setiap field bersifat 'sometimes' (boleh dikirim sebagian).
 */
class SettingsController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'task_sort'      => ['sometimes', 'required', Rule::in(array_keys(User::SORT_OPTIONS))],
            'show_summary'   => ['sometimes', 'boolean'],
            'reminder_days'  => ['sometimes', 'required', 'integer', 'in:1,2,3'],
            'reminder_popup' => ['sometimes', 'boolean'],
            'theme'          => ['sometimes', 'required', Rule::in(array_keys(User::THEME_OPTIONS))],
        ], [], [
            'task_sort'     => 'pengurutan default',
            'reminder_days' => 'waktu pengingat',
            'theme'         => 'mode tampilan',
        ]);

        $request->user()->update($validated);

        // Kembali ke kartu Pengaturan (anchor #pengaturan), bukan ke atas halaman.
        return redirect()->to(route('profile.show') . '#pengaturan')
            ->with('success', 'Pengaturan berhasil disimpan.');
    }
}
