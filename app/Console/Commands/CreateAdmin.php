<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

/**
 * Tworzy konto administratora (jedyny sposób – brak publicznej rejestracji administratorów).
 * Hasło podawane interaktywnie, nie trafia do historii powłoki ani do logów.
 */
class CreateAdmin extends Command
{
    protected $signature = 'user:create-admin {email : Adres e-mail administratora} {--name=Administrator : Wyświetlana nazwa}';

    protected $description = 'Tworzy konto administratora (rola admin)';

    public function handle(): int
    {
        $email = mb_strtolower(trim($this->argument('email')));
        $password = $this->secret('Hasło administratora (min. 12 znaków)');
        $confirm = $this->secret('Powtórz hasło');

        $validator = Validator::make(
            ['email' => $email, 'password' => $password, 'password_confirmation' => $confirm],
            ['email' => ['required', 'email', 'unique:users,email'], 'password' => ['required', 'min:12', 'confirmed']]
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = new User(['name' => $this->option('name'), 'email' => $email, 'password' => $password]);
        $user->role = User::ROLE_ADMIN;
        $user->save();

        $this->info("Utworzono administratora {$email}.");

        return self::SUCCESS;
    }
}
