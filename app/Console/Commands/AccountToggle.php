<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class AccountToggle extends Command
{
    protected $signature = 'account:toggle
                            {--email= : Email akun yang akan di-toggle}';

    protected $description = 'Aktifkan atau nonaktifkan akun pengguna';

    public function handle(): int
    {
        $email = $this->option('email');

        if (!$email) {
            return $this->guidedToggle();
        }

        $user = User::where('email', $email)->first();
        if (!$user) {
            $this->error("❌ Akun dengan email {$email} tidak ditemukan.");
            return 1;
        }

        if ($user->isSuperAdmin()) {
            $this->warn('⚠️  Tidak bisa menonaktifkan Super Admin.');
            return 1;
        }

        $user->update(['is_active' => !$user->is_active]);
        $status = $user->is_active ? '✅ Aktif' : '❌ Nonaktif';
        $this->info("Akun {$user->name} ({$user->email}) sekarang: {$status}");

        return 0;
    }

    private function guidedToggle(): int
    {
        $search = $this->ask('Cari pengguna (nama atau email)');
        if (!$search) { $this->error('Pencarian tidak boleh kosong.'); return 1; }

        $users = User::where('name', 'LIKE', "%{$search}%")
            ->orWhere('email', 'LIKE', "%{$search}%")
            ->where('role', '!=', 'superadmin')
            ->get(['id', 'name', 'email', 'role', 'is_active']);

        if ($users->isEmpty()) {
            $this->error('Tidak ada pengguna ditemukan.');
            return 1;
        }

        $options = $users->map(fn($u) => sprintf(
            "%d: %s (%s) — %s [%s]",
            $u->id, $u->name, $u->email, strtoupper($u->role),
            $u->is_active ? 'Aktif' : 'Nonaktif'
        ))->toArray();

        $selected = $this->choice('Pilih pengguna untuk toggle status', $options);
        $userId = (int) explode(':', $selected)[0];
        $user = $users->firstWhere('id', $userId);

        if (!$user || $user->isSuperAdmin()) {
            $this->error('Tidak bisa menonaktifkan Super Admin.');
            return 1;
        }

        $user->update(['is_active' => !$user->is_active]);
        $status = $user->is_active ? '✅ Aktif' : '❌ Nonaktif';
        $this->info("Akun {$user->name} ({$user->email}) sekarang: {$status}");

        return 0;
    }
}
