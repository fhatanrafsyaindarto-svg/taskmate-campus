<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Catatan satu tugas yang sudah diingatkan lewat WhatsApp pada tanggal tertentu.
 */
class WhatsappReminderLog extends Model
{
    protected $fillable = ['task_id', 'days_before', 'sent_on'];

    /** sent_on sengaja disimpan sebagai teks "YYYY-MM-DD" agar mudah dibandingkan di MySQL maupun SQLite (tes). */
    protected function casts(): array
    {
        return [
            'days_before' => 'integer',
        ];
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }
}
