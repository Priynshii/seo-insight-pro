<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class CreateUser extends Command
{
    protected $signature = 'app:create-user {--admin : Admin account banayein}';

    protected $description = 'Naya admin ya client user banayein';

    public function handle(): int
    {
        $data = [
            'name' => (string) $this->ask('Name'),
            'email' => Str::lower((string) $this->ask('Email')),
            'password' => (string) $this->secret('Password (kam se kam 10 characters)'),
            'password_confirmation' => (string) $this->secret('Password dobara'),
        ];

        $validator = Validator::make($data, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'min:10', 'confirmed'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $role = $this->option('admin') ? User::ROLE_ADMIN : User::ROLE_CLIENT;

        // role fillable nahi hai, isliye forceFill (sirf trusted code mein)
        (new User)->forceFill([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'role' => $role,
        ])->save();

        $this->info("User ban gaya. Role: {$role}");

        return self::SUCCESS;
    }
}
