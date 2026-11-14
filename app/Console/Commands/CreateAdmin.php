<?php

namespace App\Console\Commands;

use App\Enums\AdminRole;
use App\Models\Admin;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

#[Signature('uwaka:create-admin {--name= : Jina la msimamizi} {--email= : Barua pepe} {--role=superadmin : superadmin au admin}')]
#[Description('Unda akaunti ya msimamizi kwa usalama (nenosiri halihifadhiwi kwenye historia ya terminal).')]
class CreateAdmin extends Command
{
    public function handle(): int
    {
        $name = $this->option('name') ?: text('Jina la msimamizi', required: true);
        $email = $this->option('email') ?: text('Barua pepe', required: true);
        $role = AdminRole::tryFrom((string) $this->option('role'));

        if ($role === null) {
            $this->error('Aina ya msimamizi si sahihi. Tumia "superadmin" au "admin".');

            return self::FAILURE;
        }

        $password = password('Nenosiri (angalau herufi 10, likiwa na herufi na namba)', required: true);
        $confirmation = password('Rudia nenosiri', required: true);

        $validator = Validator::make(
            ['name' => $name, 'email' => $email, 'password' => $password, 'password_confirmation' => $confirmation],
            [
                'name' => ['required', 'string', 'max:150'],
                'email' => ['required', 'email', 'max:255', 'unique:admins,email'],
                'password' => ['required', 'confirmed', Password::defaults()],
            ],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        Admin::query()->create([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'role' => $role,
            'is_active' => true,
        ]);

        $this->info("Msimamizi {$email} ameundwa ({$role->label()}).");

        return self::SUCCESS;
    }
}
