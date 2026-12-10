{{--
    Satu modal konfirmasi hapus untuk seluruh aplikasi.
    Cara pakai pada tombol mana pun:
        <button data-confirm-delete data-action="URL_HAPUS" data-message="Teks konfirmasi">Hapus</button>
    JavaScript di resources/js/app.js akan mengisi URL dan pesan, lalu menampilkan modal ini.
--}}
<div class="modal fade" id="confirmDeleteModal" tabindex="-1" aria-labelledby="confirmDeleteLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <form method="POST" action="#" class="modal-content">
            @csrf
            @method('DELETE')
            <div class="modal-body text-center p-4">
                <div class="text-danger fs-1 mb-2"><i class="bi bi-trash3"></i></div>
                <h5 class="fw-semibold mb-2" id="confirmDeleteLabel">Yakin ingin menghapus?</h5>
                <p class="small text-secondary mb-0" data-message></p>
            </div>
            <div class="modal-footer border-0 pt-0 justify-content-center">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-danger">Ya, Hapus</button>
            </div>
        </form>
    </div>
</div>
