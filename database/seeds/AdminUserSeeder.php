<?php

use Illuminate\Database\Seeder;
use App\User;
use RuntimeException;

class AdminUserSeeder extends Seeder
{
    public function run()
    {
        $email = env('ADMIN_EMAIL', 'admin@esipec.pe');
        $existing = User::where('email', $email)->first();

        if ($existing) {
            if ($existing->role !== 'admin') {
                throw new RuntimeException(
                    'El correo configurado en ADMIN_EMAIL ya pertenece a una cuenta que no es administradora. Usa otro correo o revisa la cuenta antes de sembrar el administrador.'
                );
            }

            return;
        }

        User::create([
            'name' => 'Administrador',
            'lastname' => 'ESIPEC',
            'email' => $email,
            'whatsapp' => '123456789',
            'role' => 'admin',
        ]);
    }
}