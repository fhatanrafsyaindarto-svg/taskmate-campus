<x-guest-layout>
    <h2 class="h5 fw-semibold mb-1">Lupa Password</h2>
    <p class="text-secondary small mb-4">
        Masukkan email akun kamu. Kami akan mengirim tautan untuk membuat password baru.
    </p>

    <x-auth-session-status class="mb-3" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}">
        @csrf

        <div class="mb-4">
            <label for="email" class="form-label">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}"
                   class="form-control @error('email') is-invalid @enderror" required autofocus>
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <button type="submit" class="btn btn-primary w-100 py-2">Kirim Tautan Reset Password</button>

        <p class="text-center small mt-3 mb-0"><a href="{{ route('login') }}">Kembali ke halaman masuk</a></p>
    </form>
</x-guest-layout>
