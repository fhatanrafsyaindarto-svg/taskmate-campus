<section>
    <h2 class="h6 fw-semibold text-danger mb-1">Hapus Akun</h2>
    <p class="text-secondary small mb-3">
        Setelah akun dihapus, semua data tugas dan mata kuliah kamu akan terhapus permanen.
    </p>

    <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#confirmUserDeletion">
        <i class="bi bi-trash me-1"></i> Hapus Akun
    </button>

    <div class="modal fade" id="confirmUserDeletion" tabindex="-1" aria-labelledby="confirmUserDeletionLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form method="post" action="{{ route('profile.destroy') }}" class="modal-content">
                @csrf
                @method('delete')

                <div class="modal-header">
                    <h5 class="modal-title" id="confirmUserDeletionLabel">Yakin ingin menghapus akun?</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <p class="small text-secondary">Masukkan password untuk mengonfirmasi penghapusan akun secara permanen.</p>
                    <input id="password" name="password" type="password" placeholder="Password"
                           class="form-control @if($errors->userDeletion->has('password')) is-invalid @endif">
                    <x-input-error :messages="$errors->userDeletion->get('password')" />
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger">Hapus Akun</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Buka modal otomatis jika password salah --}}
    @if ($errors->userDeletion->isNotEmpty())
        <script type="module">
            new bootstrap.Modal('#confirmUserDeletion').show();
        </script>
    @endif
</section>
