<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class AccountCreate extends Command
{
    protected $signature = 'account:create
                            {--name= : Nama lengkap}
                            {--email= : Alamat email}
                            {--password= : Password}
                            {--role= : Role (superadmin|owner|cashier|kitchen)}
                            {--owner= : Owner ID untuk akun kasir}';

    protected $description = 'Buat akun pengguna baru';

    public function handle(): int
    {
        $name = $this->option('name');
        $email = $this->option('email');
        $password = $this->option('password');
        $role = $this->option('role');
        $ownerId = $this->option('owner');

        // If no options provided, run guided
        if (!$name && !$email && !$password && !$role) {
            return $this->guidedCreate();
        }

        // Validate required fields
        $validator = Validator::make([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'role' => $role,
        ], [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
            'role' => 'required|in:superadmin,owner,cashier,kitchen',
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error("❌ {$error}");
            }
            return 1;
        }

        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'role' => $role,
            'owner_id' => $role === 'cashier' ? $ownerId : null,
            'is_active' => true,
        ]);

        $this->info("✅ Akun berhasil dibuat!");
        $this->table(
            ['Nama', 'Email', 'Role', 'Status'],
            [[$user->name, $user->email, strtoupper($user->role), 'Aktif']]
        );

        return 0;
    }

    private function guidedCreate(): int
    {
        $this->info('=== Buat Akun Baru ===');
        $this->newLine();

        $name = $this->ask('Nama lengkap');
        if (!$name) { $this->error('Nama wajib diisi.'); return 1; }

        $email = $this->ask('Email');
        if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) { $this->error('Email tidak valid.'); return 1; }
        if (User::where('email', $email)->exists()) { $this->error('Email sudah terdaftar.'); return 1; }

        $password = $this->secret('Password (min 8 karakter)');
        if (strlen($password) < 8) { $this->error('Password minimal 8 karakter.'); return 1; }

        $confirm = $this->secret('Konfirmasi password');
        if ($password !== $confirm) { $this->error('Password tidak cocok.'); return 1; }

        $roleChoice = $this->choice('Role', [
            'superadmin' => 'Super Admin (pemilik aplikasi)',
            'owner' => 'Owner (pemilik kafe)',
            'cashier' => 'Cashier (kasir)',
            'kitchen' => 'Kitchen (dapur)',
        ]);

        $ownerId = null;
        if ($roleChoice === 'cashier') {
            $owners = User::where('role', 'owner')->where('is_active', true)->get(['id', 'name', 'email']);
            if ($owners->isEmpty()) {
                $this->warn('⚠️  Tidak ada Owner aktif. Kasir akan dibuat tanpa owner.');
            } else {
                $ownerOptions = $owners->map(fn($o) => "{$o->id}: {$o->name} ({$o->email})")->toArray();
                $selected = $this->choice('Pilih Owner untuk kasir ini', $ownerOptions);
                $ownerId = (int) explode(':', $selected)[0];
            }
        }

        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'role' => $roleChoice,
            'owner_id' => $ownerId,
            'is_active' => true,
        ]);

        $this->newLine();
        $this->info('✅ Akun berhasil dibuat!');
        $this->table(
            ['Nama', 'Email', 'Role', 'Status'],
            [[$user->name, $user->email, strtoupper($user->role), 'Aktif']]
        );

        return 0;
    }
}
