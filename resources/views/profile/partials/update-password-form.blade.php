<section>
    <h2 class="h6 fw-semibold mb-1">Ubah Password</h2>
    <p class="text-secondary small mb-3">Gunakan password yang panjang dan sulit ditebak agar akun tetap aman.</p>

    @if (session('status') === 'password-updated')
        <div class="alert alert-success py-2 small alert-dismissible fade show">
            Password berhasil diubah.
            <button type="button" class="btn-close btn-sm" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <form method="post" action="{{ route('password.update') }}">
        @csrf
        @method('put')

        <div class="mb-3">
            <label for="update_password_current_password" class="form-label">Password Saat Ini</label>
            <input id="update_password_current_password" name="current_password" type="password"
                   class="form-control @if($errors->updatePassword->has('current_password')) is-invalid @endif"
                   autocomplete="current-password">
            <x-input-error :messages="$errors->updatePassword->get('current_password')" />
        </div>

        <div class="mb-3">
            <label for="update_password_password" class="form-label">Password Baru</label>
            <input id="update_password_password" name="password" type="password"
                   class="form-control @if($errors->updatePassword->has('password')) is-invalid @endif"
                   autocomplete="new-password">
            <x-input-error :messages="$errors->updatePassword->get('password')" />
        </div>

        <div class="mb-3">
            <label for="update_password_password_confirmation" class="form-label">Konfirmasi Password Baru</label>
            <input id="update_password_password_confirmation" name="password_confirmation" type="password"
                   class="form-control" autocomplete="new-password">
            <x-input-error :messages="$errors->updatePassword->get('password_confirmation')" />
        </div>

        <button type="submit" class="btn btn-primary"><i class="bi bi-shield-lock me-1"></i> Ubah Password</button>
    </form>
</section>
