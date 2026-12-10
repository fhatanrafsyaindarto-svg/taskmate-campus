<x-app-layout>
    <x-slot name="title">Notifikasi</x-slot>

    <x-slot name="header">
        <div class="d-flex justify-content-between align-items-start">
            <div>
                <h1 class="h5 fw-bold mb-0"><i class="bi bi-bell text-primary me-1"></i> Notifikasi</h1>
                <p class="small text-secondary mb-0">
                    Tugas yang terlambat atau deadline-nya dalam {{ $user->reminder_days }} hari ke depan.
                </p>
            </div>
            <a href="{{ route('profile.show') }}#pengaturan" class="btn btn-sm btn-light flex-shrink-0" title="Pengaturan notifikasi">
                <i class="bi bi-sliders"></i>
            </a>
        </div>
    </x-slot>

    @if ($total > 0)
        <div class="alert alert-warning small d-flex gap-2 align-items-center">
            <i class="bi bi-info-circle"></i>
            <span>Notifikasi akan hilang otomatis setelah tugasnya kamu tandai <strong>selesai</strong> (klik kotak centang).</span>
        </div>
    @endif

    @forelse ($groups as $label => $tasks)
        <h2 class="h6 fw-semibold mt-3 mb-2">
            {{ $label }} <span class="badge rounded-pill text-bg-light border">{{ $tasks->count() }}</span>
        </h2>
        {{-- HP: 1 kolom · tablet ke atas: 2 kolom --}}
        <div class="row row-cols-1 row-cols-md-2 g-2">
            @foreach ($tasks as $task)
                <div class="col">@include('tasks._card', ['task' => $task, 'compact' => true, 'grid' => true])</div>
            @endforeach
        </div>
    @empty
        <div class="card border-0">
            <div class="card-body text-center text-secondary py-5">
                <i class="bi bi-bell-slash fs-1 d-block mb-2"></i>
                <div class="fw-semibold">Tidak ada notifikasi</div>
                <div class="small">Tidak ada tugas terlambat atau deadline dalam {{ $user->reminder_days }} hari ke depan.</div>
            </div>
        </div>
    @endforelse
</x-app-layout>
