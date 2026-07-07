<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class AccountResetPassword extends Command
{
    protected $signature = 'account:reset-password
                            {--email= : Email akun}
                            {--password= : Password baru}';

    protected $description = 'Reset password akun pengguna';

    public function handle(): int
    {
        $email = $this->option('email');
        $password = $this->option('password');

        // If no email, run guided
        if (!$email) {
            return $this->guidedReset();
        }

        $user = User::where('email', $email)->first();
        if (!$user) {
            $this->error("❌ Akun dengan email {$email} tidak ditemukan.");
            return 1;
        }

        if (!$password) {
            $password = $this->secret('Password baru (min 8 karakter)');
            if (strlen($password) < 8) {
                $this->error('Password minimal 8 karakter.');
                return 1;
            }
            $confirm = $this->secret('Konfirmasi password');
            if ($password !== $confirm) {
                $this->error('Password tidak cocok.');
                return 1;
            }
        }

        $user->update(['password' => $password]);
        $this->info("✅ Password berhasil direset untuk {$user->name} ({$user->email})");

        return 0;
    }

    private function guidedReset(): int
    {
        $search = $this->ask('Cari pengguna (nama atau email)');
        if (!$search) { $this->error('Pencarian tidak boleh kosong.'); return 1; }

        $users = User::where('name', 'LIKE', "%{$search}%")
            ->orWhere('email', 'LIKE', "%{$search}%")
            ->get(['id', 'name', 'email', 'role']);

        if ($users->isEmpty()) {
            $this->error('Tidak ada pengguna ditemukan.');
            return 1;
        }

        $options = $users->map(fn($u) => "{$u->id}: {$u->name} ({$u->email}) — " . strtoupper($u->role))->toArray();
        $selected = $this->choice('Pilih pengguna', $options);
        $userId = (int) explode(':', $selected)[0];
        $user = $users->firstWhere('id', $userId);

        if (!$user) {
            $this->error('Pengguna tidak ditemukan.');
            return 1;
        }

        $password = $this->secret('Password baru (min 8 karakter)');
        if (strlen($password) < 8) { $this->error('Password minimal 8 karakter.'); return 1; }

        $confirm = $this->secret('Konfirmasi password');
        if ($password !== $confirm) { $this->error('Password tidak cocok.'); return 1; }

        $user->update(['password' => $password]);
        $this->info("✅ Password berhasil direset untuk {$user->name} ({$user->email})");

        return 0;
    }
}
