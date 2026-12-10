<x-app-layout>
    <x-slot name="title">Edit Info Mahasiswa</x-slot>

    <x-slot name="header">
        <a href="{{ route('profile.show') }}" class="small text-decoration-none"><i class="bi bi-arrow-left"></i> Kembali ke Profil</a>
        <h1 class="h5 fw-bold mb-0 mt-1"><i class="bi bi-pencil-square text-primary me-1"></i> Edit Info Mahasiswa</h1>
    </x-slot>

    {{-- Laptop: 2 kolom · HP/tablet: 1 kolom --}}
    <div class="row g-3 g-lg-4">
        <div class="col-lg-6">
            <div class="card border-0">
                <div class="card-body p-4">
                    @include('profile.partials.update-profile-information-form')
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card border-0 mb-3">
                <div class="card-body p-4">
                    @include('profile.partials.update-password-form')
                </div>
            </div>

            <div class="card border-0 border-start border-4 border-danger">
                <div class="card-body p-4">
                    @include('profile.partials.delete-user-form')
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
