<x-guest-layout>
    <h2 class="h5 fw-semibold mb-1">Verifikasi Email</h2>
    <p class="text-secondary small mb-4">
        Terima kasih sudah mendaftar! Silakan klik tautan verifikasi yang kami kirim ke email kamu.
        Jika belum menerima email, kami bisa mengirim ulang.
    </p>

    @if (session('status') == 'verification-link-sent')
        <div class="alert alert-success py-2 small">Tautan verifikasi baru sudah dikirim ke email kamu.</div>
    @endif

    <div class="d-flex justify-content-between align-items-center">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button type="submit" class="btn btn-primary">Kirim Ulang Email</button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn btn-link text-secondary">Keluar</button>
        </form>
    </div>
</x-guest-layout>
