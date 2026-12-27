<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreateOwnerCommand extends Command
{
    protected $signature = 'calseus:create-owner
                            {email? : Email owner}
                            {--name= : Nama lengkap}
                            {--password= : Kata sandi (min. 10 karakter, huruf dan angka)}
                            {--update : Perbarui owner yang sudah ada dengan email tersebut}';

    protected $description = 'Membuat akun owner/admin pertama untuk Calseus Lab (produksi tanpa data demo)';

    public function handle(ActivityLogger $logger): int
    {
        $role = Role::query()->where('slug', Role::OWNER)->first();
        if (! $role) {
            $this->error('Peran owner belum ada. Jalankan "php artisan db:seed --class=RoleSeeder" terlebih dahulu.');

            return self::FAILURE;
        }

        $email = strtolower(trim((string) ($this->argument('email') ?: $this->ask('Email owner'))));
        $name = trim((string) ($this->option('name') ?: $this->ask('Nama lengkap owner', 'Owner Calseus Lab')));
        $password = (string) ($this->option('password') ?: $this->secret('Kata sandi (min. 10 karakter, huruf dan angka)'));

        if ($password === '') {
            $password = (string) $this->secret('Ulangi kata sandi');
        }

        $validator = Validator::make([
            'email' => $email,
            'name' => $name,
            'password' => $password,
        ], [
            'email' => ['required', 'email', 'max:150'],
            'name' => ['required', 'string', 'max:120'],
            'password' => ['required', 'string', Password::min(10)->letters()->numbers()],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $existing = User::query()->where('email', $email)->first();
        if ($existing && ! $this->option('update')) {
            $this->error('Email '.$email.' sudah terdaftar. Gunakan --update untuk menjadikannya owner / mengatur ulang kata sandi.');

            return self::FAILURE;
        }

        if ($existing) {
            $existing->update([
                'name' => $name,
                'role_id' => $role->id,
                'password' => $password,
                'is_active' => true,
            ]);
            $user = $existing;
            $this->info('Akun '.$email.' diperbarui sebagai owner aktif.');
        } else {
            $user = User::query()->create([
                'name' => $name,
                'email' => $email,
                'role_id' => $role->id,
                'password' => $password,
                'is_active' => true,
            ]);
            $this->info('Akun owner '.$email.' berhasil dibuat.');
        }

        $logger->log('user.owner_created', 'Akun owner '.$user->email.' '.($existing ? 'diperbarui' : 'dibuat').' melalui perintah artisan.', $user);

        $this->line('Silakan masuk melalui /login lalu segera lengkapi Pengaturan (identitas usaha, saldo awal, target).');

        return self::SUCCESS;
    }
}
