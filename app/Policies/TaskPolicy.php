<?php

namespace App\Policies;

use App\Models\Task;
use App\Models\User;

/**
 * Policy = aturan HAK AKSES.
 * Mahasiswa hanya boleh mengubah/menghapus tugas MILIKNYA SENDIRI.
 * Jika tidak berhak, Laravel otomatis menolak dengan error 403 (Forbidden).
 */
class TaskPolicy
{
    public function update(User $user, Task $task): bool
    {
        return $user->id === $task->user_id;
    }

    public function delete(User $user, Task $task): bool
    {
        return $user->id === $task->user_id;
    }
}
