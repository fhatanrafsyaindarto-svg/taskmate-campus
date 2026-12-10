<x-guest-layout>
    <h2 class="h5 fw-semibold mb-1">Konfirmasi Password</h2>
    <p class="text-secondary small mb-4">Ini area yang aman. Masukkan password kamu untuk melanjutkan.</p>

    <form method="POST" action="{{ route('password.confirm') }}">
        @csrf

        <div class="mb-4">
            <label for="password" class="form-label">Password</label>
            <input id="password" type="password" name="password"
                   class="form-control @error('password') is-invalid @enderror" required autocomplete="current-password">
            <x-input-error :messages="$errors->get('password')" />
        </div>

        <button type="submit" class="btn btn-primary w-100 py-2">Konfirmasi</button>
    </form>
</x-guest-layout>
