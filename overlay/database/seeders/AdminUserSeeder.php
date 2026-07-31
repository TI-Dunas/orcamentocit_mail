<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    /**
     * Cria o usuário administrador padrão, caso ainda não exista.
     * Seguro de rodar múltiplas vezes (usa firstOrCreate).
     */
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'admin@cit.local'],
            [
                'name' => 'Administrador',
                'password' => Hash::make('admin123'),
                'is_admin' => true,
            ]
        );
    }
}
