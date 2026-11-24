<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        User::create([
            'name' => 'Encargado',
            'email' => 'encargado@belen.test',
            'password' => bcrypt('sheila43'),
            'rol' => 'ENCARGADO_PESEBRE',
        ]);

        User::create([
            'name' => 'Visitante',
            'email' => 'visitante@belen.test',
            'password' => bcrypt('jarlet34'),
            'rol' => 'VISITANTE',
        ]);
    }
}