<?php

namespace App\Models;

use Database\Factories\CourseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

/**
 * Mata kuliah milik seorang mahasiswa.
 */
class Course extends Model
{
    /** @use HasFactory<CourseFactory> */
    use HasFactory;

    protected $fillable = ['name'];

    protected static function booted(): void
    {
        // Mata kuliah dihapus -> tugasnya terhapus lewat cascade database,
        // jadi folder lampiran tiap tugas dihapus di sini.
        static::deleting(function (Course $course) {
            foreach ($course->tasks as $task) {
                Storage::disk('local')->deleteDirectory(TaskAttachment::directoryFor($task));
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }
}
