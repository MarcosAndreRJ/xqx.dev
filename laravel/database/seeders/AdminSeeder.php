<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    /**
     * Cria (ou atualiza) o administrador padrao.
     * A senha inicial deve ser trocada no primeiro acesso (must_change_password).
     */
    public function run(): void
    {
        // firstOrCreate: nunca redefine a senha de um admin que ja existe.
        User::firstOrCreate(
            ['email' => 'admin@xqx.com.br'],
            [
                'name' => 'Administrador',
                'password' => Hash::make('mudar'),
                'must_change_password' => true,
            ],
        );
    }
}
