<?php

use Illuminate\Database\Seeder;
use App\User;

class AdminUserSeeder extends Seeder
{
    public function run()
    {
        User::updateOrCreate(
            ['email' => 'admin@esipec.pe'],
            [
                'name' => 'Administrador',
                'lastname' => 'ESIPEC',
                'whatsapp' => '123456789',
                'role' => 'admin',
            ]
        );
    }
}