<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'nim',
        'prodi',
        'semester',
        'reminder_days',
        'reminder_popup',
        'alarm_sound',
        'task_sort',
        'show_summary',
        'theme',
        'whatsapp_number',
        'whatsapp_reminder',
        'whatsapp_hour',
        'email',
        'password',
    ];

    /** Pilihan untuk kartu "Pengaturan Aplikasi" (nilai => label). */
    public const SORT_OPTIONS  = ['deadline' => 'Deadline', 'newest' => 'Terbaru', 'course' => 'Mata Kuliah'];
    public const THEME_OPTIONS = ['light' => 'Terang', 'dark' => 'Gelap'];
    public const ALARM_SOUNDS  = ['lonceng' => 'Lonceng', 'digital' => 'Digital', 'lembut' => 'Lembut', 'mati' => 'Tanpa Suara'];

    /**
     * Nilai default pengaturan, agar akun yang baru dibuat langsung
     * punya nilai yang benar tanpa perlu membaca ulang dari database.
     */
    protected $attributes = [
        'reminder_days'  => 2,
        'reminder_popup' => true,
        'alarm_sound'    => 'lonceng',
        'task_sort'      => 'deadline',
        'show_summary'   => true,
        'theme'          => 'light',
        'whatsapp_reminder' => false,
        'whatsapp_hour'     => 7,
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'whatsapp_number',   // data pribadi
    ];

    protected static function booted(): void
    {
        // Akun dihapus -> semua file lampiran milik akun ini ikut dihapus.
        static::deleting(fn (User $user) => Storage::disk('local')->deleteDirectory("attachments/{$user->id}"));
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'semester' => 'integer',
            'reminder_days' => 'integer',
            'reminder_popup' => 'boolean',
            'show_summary' => 'boolean',
            'whatsapp_reminder' => 'boolean',
            'whatsapp_hour' => 'integer',
        ];
    }

    // ---------------------------------------------------------------
    // Pengingat WhatsApp
    // ---------------------------------------------------------------

    /**
     * Seragamkan nomor WA ke format internasional tanpa "+" (yang dipakai Fonnte).
     *   "0812-3456-7890"   -> "6281234567890"
     *   "+62 812 3456 7890" -> "6281234567890"
     *   "81234567890"      -> "6281234567890"
     * Kosong -> null. Hasil yang tidak masuk akal tetap dikembalikan, lalu ditolak validasi.
     */
    public static function normalizeWhatsapp(?string $number): ?string
    {
        $typed = trim((string) $number);
        $digits = preg_replace('/\D+/', '', $typed);

        return match (true) {
            $typed === ''               => null,
            $digits === ''              => $typed,   // isinya huruf semua -> biar ditolak validasi

            str_starts_with($digits, '0') => '62' . substr($digits, 1),
            str_starts_with($digits, '8') => '62' . $digits,
            default                     => $digits,
        };
    }

    /** Nomor WA untuk ditampilkan dengan format lokal, mis. "081234567890". */
    protected function whatsappLocal(): Attribute
    {
        return Attribute::get(fn () => $this->whatsapp_number
            ? '0' . substr($this->whatsapp_number, 2)
            : null);
    }

    /**
     * Statistik tugas untuk Dashboard dan Profil (satu tempat perhitungan).
     * Semua angka memakai aturan status dari Model Task.
     */
    public function taskStats(): array
    {
        $tasks   = $this->tasks()->with('course')->withCount('attachments')->withStepProgress()->priority()->get();
        $total   = $tasks->count();
        $done    = $tasks->where('is_done', true)->count();
        $onTime  = $tasks->where('finished_on_time', true)->count();
        $overdue = $tasks->where('status', Task::STATUS_OVERDUE)->values();

        return [
            'tasks'         => $tasks,
            'total'         => $total,
            'done'          => $done,
            'done_pct'      => $total ? (int) round($done / $total * 100) : 0,
            'on_time'       => $onTime,
            'on_time_pct'   => $total ? (int) round($onTime / $total * 100) : 0,
            'active'        => $tasks->whereIn('status', [Task::STATUS_SOON, Task::STATUS_ACTIVE])->count(),
            'soon'          => $tasks->where('status', Task::STATUS_SOON)->count(),
            'overdue'       => $overdue->count(),
            'overdue_tasks' => $overdue,
        ];
    }

    /**
     * Tugas yang perlu DIINGATKAN (sumber data notifikasi):
     * belum selesai DAN (sudah terlambat ATAU deadline <= H-{reminder_days}).
     *
     * Dihitung langsung dari data tugas, jadi notifikasi baru hilang
     * setelah tugasnya ditandai selesai — tidak bisa sekadar diabaikan.
     */
    /**
     * Data alarm deadline untuk browser (dikirim di setiap halaman):
     * tugas belum selesai yang deadline-nya belum lewat dan paling lambat H-3.
     * Level alarm ditentukan di browser (resources/js/alarm.js):
     *   santai  -> H-3 / H-2     waspada -> H-1 / hari ini     darurat -> <= 3 jam lagi
     *
     * @return array<int, array{id:int,title:string,course:string,deadline:int,days_left:int,url:string}>
     */
    public function alarmTasks(): array
    {
        return $this->tasks()
            ->with('course')
            ->where('is_done', false)
            ->where('deadline', '>', now())
            ->where('deadline', '<=', now()->addDays(3)->endOfDay())
            ->orderBy('deadline')
            ->get()
            ->map(fn (Task $task) => [
                'id'        => $task->id,
                'title'     => $task->title,
                'course'    => $task->course->name,
                'deadline'  => $task->deadline->getTimestamp() * 1000, // milidetik untuk JavaScript
                'days_left' => $task->days_left,
                'url'       => route('tasks.show', $task),
            ])
            ->all();
    }

    public function reminderTasks(): Collection
    {
        return $this->tasks()
            ->with('course')
            ->withCount('attachments')
            ->withStepProgress()
            ->where('is_done', false)
            ->where('deadline', '<=', now()->addDays($this->reminder_days ?? 2)->endOfDay())
            ->orderBy('deadline')
            ->get();
    }

    /** Inisial nama untuk avatar, mis. "Fhatan Rafsya Indarto" -> "FR". */
    protected function initials(): Attribute
    {
        return Attribute::get(fn () => collect(preg_split('/\s+/', trim($this->name)))
            ->take(2)
            ->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))
            ->implode(''));
    }

    /** Mata kuliah milik mahasiswa ini. */
    public function courses(): HasMany
    {
        return $this->hasMany(Course::class);
    }

    /** Semua tugas milik mahasiswa ini. */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }
}
