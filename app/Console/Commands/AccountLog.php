<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use Illuminate\Console\Command;

class AccountLog extends Command
{
    protected $signature = 'account:log
                            {--email= : Filter aktivitas berdasarkan email user}
                            {--limit=50 : Jumlah baris yang ditampilkan}';

    protected $description = 'Tampilkan log aktivitas akun';

    public function handle(): int
    {
        $query = AuditLog::with('user')->latest();

        if ($email = $this->option('email')) {
            $user = \App\Models\User::where('email', $email)->first();
            if ($user) {
                $query->where('user_id', $user->id);
            } else {
                $this->warn("User dengan email {$email} tidak ditemukan.");
            }
        }

        $logs = $query->limit((int) $this->option('limit'))->get();

        if ($logs->isEmpty()) {
            $this->warn('Tidak ada log ditemukan.');
            return 0;
        }

        $headers = ['Waktu', 'User', 'Aksi', 'Entitas', 'ID', 'Deskripsi'];
        $rows = $logs->map(fn($l) => [
            $l->created_at->format('d M H:i'),
            $l->user?->name ?? 'System',
            $l->action,
            $l->entity_type,
            $l->entity_id ?? '-',
            \Illuminate\Support\Str::limit($l->description ?? '-', 50),
        ])->toArray();

        $this->table($headers, $rows);

        return 0;
    }
}
