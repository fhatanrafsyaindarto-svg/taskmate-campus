<?php

use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\StatisticsController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TaskStepController;
use App\Http\Controllers\WhatsAppSettingsController;
use Illuminate\Support\Facades\Route;

// Halaman awal: landing page untuk pengunjung, langsung ke dashboard jika sudah login.
Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : view('landing');
})->name('home');

Route::get('/dashboard', DashboardController::class)
    ->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    // Tugas: index, create, store, show (detail + sumber belajar), edit, update, destroy + tombol cepat "selesai"
    // Alarm kalender (.ics): didaftarkan sebelum resource agar tidak tertukar dengan /tasks/{task}
    Route::get('/tasks/alarm-semua', [TaskController::class, 'alarmAll'])->name('tasks.alarm-all');
    Route::get('/tasks/{task}/alarm', [TaskController::class, 'alarm'])->name('tasks.alarm');

    Route::resource('tasks', TaskController::class);

    // Pecah Tugas: langkah-langkah kecil sebuah tugas
    Route::post('/tasks/{task}/langkah', [TaskStepController::class, 'store'])->name('steps.store');
    Route::post('/tasks/{task}/langkah/standar', [TaskStepController::class, 'template'])->name('steps.template');
    Route::patch('/langkah/{step}', [TaskStepController::class, 'toggle'])->name('steps.toggle');
    Route::delete('/langkah/{step}', [TaskStepController::class, 'destroy'])->name('steps.destroy');

    Route::patch('/tasks/{task}/toggle', [TaskController::class, 'toggle'])->name('tasks.toggle');

    // Lampiran tugas: buka/unduh & hapus (hanya pemilik tugas)
    Route::get('/lampiran/{attachment}', [AttachmentController::class, 'show'])->name('attachments.show');
    Route::delete('/lampiran/{attachment}', [AttachmentController::class, 'destroy'])->name('attachments.destroy');

    // Notifikasi pengingat deadline
    Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifications.index');

    // Statistik tugas
    Route::get('/statistik', StatisticsController::class)->name('statistics');

    // Kalender tugas
    Route::get('/kalender', CalendarController::class)->name('calendar');

    // Mata kuliah
    Route::resource('courses', CourseController::class)->only(['index', 'store', 'destroy']);

    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::get('/profile/edit', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile/pengaturan', [SettingsController::class, 'update'])->name('settings.update');
    Route::patch('/profile/whatsapp', [WhatsAppSettingsController::class, 'update'])->name('whatsapp.update');
    // Pesan uji: maks. 3 kali per menit per akun, agar tidak bisa dipakai untuk spam.
    Route::post('/profile/whatsapp/uji', [WhatsAppSettingsController::class, 'test'])
        ->middleware('throttle:3,1')->name('whatsapp.test');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
