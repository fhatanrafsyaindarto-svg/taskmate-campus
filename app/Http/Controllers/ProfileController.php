<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Halaman Profil (ringkasan): kartu mahasiswa, statistik, mata kuliah,
     * Pengaturan Aplikasi, dan info aplikasi.
     */
    public function show(Request $request): View
    {
        $user = $request->user();

        return view('profile.show', [
            'user'     => $user,
            'stats'    => $user->taskStats(),
            'courses'  => $user->courses()->orderBy('name')->get(),
            'semester' => $this->academicPeriod(),
        ]);
    }

    /**
     * Periode akademik berjalan, mis. "Ganjil 2026/2027".
     * Ganjil: Agustus–Januari, Genap: Februari–Juli.
     */
    private function academicPeriod(): string
    {
        $now = now();
        $startYear = $now->month >= 8 ? $now->year : $now->year - 1;
        $term = ($now->month >= 8 || $now->month === 1) ? 'Ganjil' : 'Genap';

        return "{$term} {$startYear}/" . ($startYear + 1);
    }

    /**
     * Halaman Edit Info Mahasiswa: data diri, password, hapus akun.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
