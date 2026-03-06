<?php

namespace App\Console\Commands;

use Botble\ACL\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ResetPasswordCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'user:reset-password 
                            {--list : Tampilkan daftar semua user}
                            {--id= : ID user yang akan di-reset}
                            {--email= : Email user yang akan di-reset}
                            {--username= : Username user yang akan di-reset (untuk mencari user)}
                            {--new-username= : Username baru}
                            {--password= : Password baru (jika tidak diisi akan generate random 12 karakter)}
                            {--show : Tampilkan password setelah di-reset}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Reset username dan/atau password user (bisa berdasarkan ID, email, atau username)';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $list = $this->option('list');
        $id = $this->option('id');
        $email = $this->option('email');
        $username = $this->option('username');
        $newUsername = $this->option('new-username');
        $password = $this->option('password');
        $showPassword = $this->option('show');

        // Jika --list, tampilkan semua user
        if ($list) {
            return $this->listUsers();
        }

        // Cari user berdasarkan ID, email, atau username
        $user = null;
        
        if ($id) {
            $user = User::find($id);
            if (!$user) {
                $this->error("User dengan ID '{$id}' tidak ditemukan.");
                return self::FAILURE;
            }
        } elseif ($email) {
            $user = User::where('email', $email)->first();
            if (!$user) {
                $this->error("User dengan email '{$email}' tidak ditemukan.");
                return self::FAILURE;
            }
        } elseif ($username) {
            $user = User::where('username', $username)->first();
            if (!$user) {
                $this->error("User dengan username '{$username}' tidak ditemukan.");
                return self::FAILURE;
            }
        } else {
            // Jika tidak ada parameter, tampilkan list dan contoh penggunaan
            $this->warn('Tidak ada parameter yang diberikan. Menampilkan daftar user...');
            $this->info('');
            return $this->listUsers();
        }

        // Tampilkan informasi user yang ditemukan
        $this->info('User ditemukan:');
        $this->info('  ID: ' . $user->id);
        $this->info('  Username: ' . $user->username);
        $this->info('  Email: ' . $user->email);
        $this->info('  Nama: ' . $user->name);
        $this->info('');

        // Validasi minimal ada yang di-reset
        if (!$newUsername && $password === null) {
            $this->warn('Info: Tidak ada perubahan yang diminta.');
            $this->info('');
            $this->info('Untuk reset password (generate random):');
            $this->info('  php artisan user:reset-password --email=' . $user->email . ' --password');
            $this->info('');
            $this->info('Untuk reset password dengan custom:');
            $this->info('  php artisan user:reset-password --email=' . $user->email . ' --password=password123');
            $this->info('');
            $this->info('Untuk reset username:');
            $this->info('  php artisan user:reset-password --email=' . $user->email . ' --new-username=usernamebaru');
            $this->info('');
            $this->info('Untuk reset username dan password:');
            $this->info('  php artisan user:reset-password --email=' . $user->email . ' --new-username=usernamebaru --password=password123');
            return self::FAILURE;
        }

        $oldUsername = $user->username;
        $changes = [];
        $newPassword = null;

        // Validasi dan update username baru
        if ($newUsername) {
            // Validasi panjang username
            if (strlen($newUsername) < 4) {
                $this->error('Error: Username minimal 4 karakter');
                return self::FAILURE;
            }

            if (strlen($newUsername) > 60) {
                $this->error('Error: Username maksimal 60 karakter');
                return self::FAILURE;
            }

            // Cek apakah username sudah digunakan
            $existingUser = User::where('username', $newUsername)->where('id', '!=', $user->id)->first();
            if ($existingUser) {
                $this->error("Error: Username '{$newUsername}' sudah digunakan oleh user lain.");
                return self::FAILURE;
            }

            $user->username = $newUsername;
            $changes[] = 'username';
        }

        // Handle password reset
        if ($password !== null) {
            // Jika password di-set tapi kosong atau tidak ada nilai, generate random
            if ($password === '' || $password === null) {
                $newPassword = Str::random(12);
            } else {
                // Validasi panjang password
                if (strlen($password) < 6) {
                    $this->error('Error: Password minimal 6 karakter');
                    return self::FAILURE;
                }
                $newPassword = $password;
            }

            $user->password = Hash::make($newPassword);
            $user->setRememberToken(Str::random(60));
            $user->sessions_invalidated_at = now();
            $changes[] = 'password';
        }

        // Update user
        try {
            $user->save();

            $this->info('✓ ' . ucfirst(implode(' dan ', $changes)) . ' berhasil di-reset!');
            $this->info('');
            $this->info('Informasi User Setelah Reset:');
            $this->info('  ID: ' . $user->id);
            
            if ($newUsername) {
                $this->info('  Username Lama: ' . $oldUsername);
                $this->info('  Username Baru: ' . $user->username);
            } else {
                $this->info('  Username: ' . $user->username);
            }
            
            $this->info('  Email: ' . $user->email);
            $this->info('  Nama: ' . $user->name);
            $this->info('');

            if (in_array('password', $changes)) {
                if ($showPassword) {
                    $this->info('Password Baru: ' . $newPassword);
                } else {
                    $this->warn('Password baru: ' . $newPassword);
                    $this->info('(Gunakan --show untuk menampilkan password dengan jelas)');
                }
                $this->info('');
            }

            $this->info('User dapat login di: ' . route('access.login'));

            return self::SUCCESS;
        } catch (\Exception $e) {
            $this->error('Error: Gagal mereset ' . implode(' dan ', $changes));
            $this->error($e->getMessage());
            return self::FAILURE;
        }
    }

    /**
     * Tampilkan daftar semua user
     */
    protected function listUsers(): int
    {
        $users = User::orderBy('id')->get(['id', 'username', 'email', 'first_name', 'last_name']);

        if ($users->isEmpty()) {
            $this->warn('Tidak ada user ditemukan.');
            return self::FAILURE;
        }

        $this->info('Daftar User:');
        $this->info('');
        $this->info(sprintf('%-5s | %-20s | %-30s | %s', 'ID', 'Username', 'Email', 'Nama'));
        $this->info(str_repeat('-', 80));

        foreach ($users as $user) {
            $name = trim($user->first_name . ' ' . $user->last_name) ?: '-';
            $this->info(sprintf('%-5s | %-20s | %-30s | %s', 
                $user->id, 
                $user->username ?: '-', 
                $user->email ?: '-', 
                $name
            ));
        }

        $this->info('');
        $this->info('Contoh penggunaan:');
        $this->info('  # Reset password berdasarkan ID (generate random):');
        $this->info('  php artisan user:reset-password --id=1 --password');
        $this->info('');
        $this->info('  # Reset password berdasarkan ID dengan custom password:');
        $this->info('  php artisan user:reset-password --id=1 --password=password123');
        $this->info('');
        $this->info('  # Reset username dan password berdasarkan ID:');
        $this->info('  php artisan user:reset-password --id=1 --new-username=adminbaru --password=password123');
        $this->info('');
        $this->info('  # Reset berdasarkan email:');
        $this->info('  php artisan user:reset-password --email=admin@example.com --password');
        $this->info('');
        $this->info('  # Reset berdasarkan username:');
        $this->info('  php artisan user:reset-password --username=admin --password');

        return self::SUCCESS;
    }
}

