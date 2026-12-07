<?php

namespace Database\Seeders;

use App\Domains\Identity\Tenant;
use App\Domains\Identity\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $tenant = Tenant::create([
            'name' => 'Organizacion Principal',
        ]);

        $this->call([
            RoleSeeder::class,
            CatalogSeeder::class,
        ]);

        $admin = User::factory()->create([
            'name' => 'Admin Demo',
            'email' => 'admin@demo.com',
            'tenant_id' => $tenant->id,
            'password' => bcrypt('123456'),
        ]);
        $admin->assignRole('Admin');

        $soporte = User::factory()->create([
            'name' => 'Soporte Demo',
            'email' => 'soporte@demo.com',
            'tenant_id' => $tenant->id,
            'password' => bcrypt('123456'),
        ]);
        $soporte->assignRole('Soporte');

        $usuario = User::factory()->create([
            'name' => 'Usuario Demo',
            'email' => 'usuario@demo.com',
            'tenant_id' => $tenant->id,
            'password' => bcrypt('123456'),
        ]);
        $usuario->assignRole('Usuario Final');
    }
}
