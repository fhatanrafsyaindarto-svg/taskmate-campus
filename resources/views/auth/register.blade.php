<x-guest-layout>
    <h2 class="h5 fw-semibold mb-1">Daftar Akun</h2>
    <p class="text-secondary small mb-4">Buat akun untuk mulai mencatat tugas kuliah.</p>

    <form method="POST" action="{{ route('register') }}">
        @csrf

        <div class="mb-3">
            <label for="name" class="form-label">Nama Lengkap</label>
            <input id="name" type="text" name="name" value="{{ old('name') }}"
                   class="form-control @error('name') is-invalid @enderror"
                   required autofocus autocomplete="name">
            <x-input-error :messages="$errors->get('name')" />
        </div>

        <div class="mb-3">
            <label for="nim" class="form-label">NIM <span class="text-secondary small">(opsional)</span></label>
            <input id="nim" type="text" inputmode="numeric" name="nim" value="{{ old('nim') }}"
                   class="form-control @error('nim') is-invalid @enderror" placeholder="Contoh: 1267050019">
            <x-input-error :messages="$errors->get('nim')" />
        </div>

        <div class="row g-2 mb-3">
            <div class="col-8">
                <label for="prodi" class="form-label">Program Studi <span class="text-secondary small">(opsional)</span></label>
                <input id="prodi" type="text" name="prodi" value="{{ old('prodi') }}"
                       class="form-control @error('prodi') is-invalid @enderror" placeholder="Teknik Informatika">
                <x-input-error :messages="$errors->get('prodi')" />
            </div>
            <div class="col-4">
                <label for="semester" class="form-label">Semester</label>
                <select id="semester" name="semester" class="form-select @error('semester') is-invalid @enderror">
                    <option value="">-</option>
                    @for ($i = 1; $i <= 14; $i++)
                        <option value="{{ $i }}" @selected(old('semester') == $i)>{{ $i }}</option>
                    @endfor
                </select>
                <x-input-error :messages="$errors->get('semester')" />
            </div>
        </div>

        <div class="mb-3">
            <label for="email" class="form-label">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}"
                   class="form-control @error('email') is-invalid @enderror"
                   required autocomplete="username">
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <div class="mb-3">
            <label for="password" class="form-label">Password</label>
            <input id="password" type="password" name="password"
                   class="form-control @error('password') is-invalid @enderror"
                   required autocomplete="new-password">
            <x-input-error :messages="$errors->get('password')" />
        </div>

        <div class="mb-4">
            <label for="password_confirmation" class="form-label">Konfirmasi Password</label>
            <input id="password_confirmation" type="password" name="password_confirmation"
                   class="form-control" required autocomplete="new-password">
            <x-input-error :messages="$errors->get('password_confirmation')" />
        </div>

        <button type="submit" class="btn btn-primary w-100 py-2">
            <i class="bi bi-person-plus me-1"></i> Daftar
        </button>

        <p class="text-center small text-secondary mt-3 mb-0">
            Sudah punya akun? <a href="{{ route('login') }}">Masuk</a>
        </p>
    </form>
</x-guest-layout>
