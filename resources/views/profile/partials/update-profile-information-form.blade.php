<section>
    <h2 class="h6 fw-semibold mb-1">Informasi Profil</h2>
    <p class="text-secondary small mb-3">Perbarui data diri dan email akun kamu.</p>

    @if (session('status') === 'profile-updated')
        <div class="alert alert-success py-2 small alert-dismissible fade show">
            Profil berhasil disimpan.
            <button type="button" class="btn-close btn-sm" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}">
        @csrf
        @method('patch')

        <div class="mb-3">
            <label for="name" class="form-label">Nama Lengkap</label>
            <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}"
                   class="form-control @error('name') is-invalid @enderror" required autocomplete="name">
            <x-input-error :messages="$errors->get('name')" />
        </div>

        <div class="mb-3">
            <label for="nim" class="form-label">NIM</label>
            <input id="nim" name="nim" type="text" inputmode="numeric" value="{{ old('nim', $user->nim) }}"
                   class="form-control @error('nim') is-invalid @enderror">
            <x-input-error :messages="$errors->get('nim')" />
        </div>

        <div class="row g-2 mb-3">
            <div class="col-8">
                <label for="prodi" class="form-label">Program Studi</label>
                <input id="prodi" name="prodi" type="text" value="{{ old('prodi', $user->prodi) }}"
                       class="form-control @error('prodi') is-invalid @enderror">
                <x-input-error :messages="$errors->get('prodi')" />
            </div>
            <div class="col-4">
                <label for="semester" class="form-label">Semester</label>
                <select id="semester" name="semester" class="form-select @error('semester') is-invalid @enderror">
                    <option value="">-</option>
                    @for ($i = 1; $i <= 14; $i++)
                        <option value="{{ $i }}" @selected(old('semester', $user->semester) == $i)>{{ $i }}</option>
                    @endfor
                </select>
                <x-input-error :messages="$errors->get('semester')" />
            </div>
        </div>

        <div class="mb-3">
            <label for="email" class="form-label">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}"
                   class="form-control @error('email') is-invalid @enderror" required autocomplete="username">
            <x-input-error :messages="$errors->get('email')" />

            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                <p class="small mt-2 mb-0">
                    Email kamu belum terverifikasi.
                    <button form="send-verification" class="btn btn-link btn-sm p-0 align-baseline">Kirim ulang email verifikasi.</button>
                </p>
                @if (session('status') === 'verification-link-sent')
                    <p class="small text-success mt-1 mb-0">Tautan verifikasi baru sudah dikirim.</p>
                @endif
            @endif
        </div>

        <button type="submit" class="btn btn-primary"><i class="bi bi-check2 me-1"></i> Simpan</button>
    </form>
</section>
