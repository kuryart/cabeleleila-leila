<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

#[Signature('make:admin {email : E-mail do administrador} {--name=Administrador : Nome exibido}')]
#[Description('Cria um usuário administrador com senha aleatória de primeiro acesso')]
class MakeAdmin extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $email = (string) $this->argument('email');

        $validator = Validator::make(
            ['email' => $email],
            ['email' => ['required', 'email']]
        );

        if ($validator->fails()) {
            $this->error($validator->errors()->first('email'));

            return self::FAILURE;
        }

        if (User::where('email', $email)->exists()) {
            $this->error("Já existe um usuário com o e-mail {$email}.");

            return self::FAILURE;
        }

        $password = Str::password(16);

        User::forceCreate([
            'name' => (string) $this->option('name'),
            'email' => $email,
            'password' => $password,
            'role' => UserRole::Admin,
            'email_verified_at' => now(),
            'must_change_password' => true,
        ]);

        $this->newLine();
        $this->warn('══════════════════════════════════════════════════');
        $this->warn('  ADMIN CRIADO — COPIE A SENHA AGORA');
        $this->warn('  Esta senha NÃO será exibida novamente.');
        $this->warn('══════════════════════════════════════════════════');
        $this->line("  E-mail: {$email}");
        $this->line("  Senha:  {$password}");
        $this->warn('══════════════════════════════════════════════════');
        $this->newLine();
        $this->info('No primeiro login, o usuário será forçado a trocar a senha.');

        return self::SUCCESS;
    }
}
