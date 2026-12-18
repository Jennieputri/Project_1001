<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

use function Laravel\Prompts\password;

#[Signature('admin:save {username : Username admin} {--name= : Nama lengkap untuk akun baru}')]
#[Description('Buat akun admin baru atau ganti password akun yang sudah ada')]
class SaveAdmin extends Command
{
    public function handle(): int
    {
        $username = $this->argument('username');
        $newPassword = password('Password baru (minimal 12 karakter)');
        $confirmation = password('Ulangi password');

        $validator = Validator::make(
            ['username' => $username, 'password' => $newPassword, 'password_confirmation' => $confirmation],
            ['username' => ['required', 'alpha_dash:ascii', 'max:50'], 'password' => ['required', 'string', 'min:12', 'max:72', 'confirmed']],
        );

        if ($validator->fails())
        {
            $this->components->error($validator->errors()->first());

            return self::FAILURE;
        }

        $admin = User::firstOrNew(['username' => $username]);
        $admin->name = $this->option('name') ?? $admin->name ?? $username;
        $admin->password = $newPassword;
        $admin->role = UserRole::Admin;
        $admin->save();

        $this->components->info("Akun {$username} siap dipakai.");

        return self::SUCCESS;
    }
}
