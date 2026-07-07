<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class AccountList extends Command
{
    protected $signature = 'account:list
                            {--role= : Filter berdasarkan role}';

    protected $description = 'Tampilkan daftar semua akun pengguna';

    public function handle(): int
    {
        $query = User::orderBy('role')->orderBy('name');

        if ($this->option('role')) {
            $query->where('role', $this->option('role'));
        }

        $users = $query->get(['id', 'name', 'email', 'role', 'is_active', 'last_login_at']);

        if ($users->isEmpty()) {
            $this->warn('Tidak ada pengguna ditemukan.');
            return 0;
        }

        $headers = ['ID', 'Nama', 'Email', 'Role', 'Status', 'Terakhir Login'];
        $rows = $users->map(fn($u) => [
            $u->id,
            $u->name,
            $u->email,
            strtoupper($u->role),
            $u->is_active ? '✅ Aktif' : '❌ Nonaktif',
            $u->last_login_at ? $u->last_login_at->format('d M Y H:i') : '-',
        ])->toArray();

        $this->table($headers, $rows);

        $this->newLine();
        $this->info("Total: {$users->count()} pengguna");

        return 0;
    }
}
