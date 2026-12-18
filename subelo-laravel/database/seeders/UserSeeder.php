<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    // Contraseña común de las cuentas de demo (documentada en el README)
    public const DEMO_PASSWORD = 'subelo-demo';

    // Cuentas que crea este seeder: los demás seeders solo trabajan con ellas,
    // para no votar ni comentar en nombre de usuarios reales de la BD
    public const SEEDED_EMAILS = [
        'admin@admin.com', 'lucia@subelo.test', 'marcos@subelo.test',
        'ana@subelo.test', 'pablo@subelo.test', 'irene@subelo.test',
    ];

    /**
     * Admin + usuarios de demo con distintos roles. Idempotente: si ya existe
     * un usuario con ese email, no se toca (se puede ejecutar varias veces).
     */
    public function run(): void
    {
        $usuarios = [
            ['name' => 'Administrencio', 'username' => 'admin', 'email' => 'admin@admin.com', 'role' => 'ADMIN', 'password' => 'administrador'],
            ['name' => 'Lucía Ferrer', 'username' => 'lucia_ferrer', 'email' => 'lucia@subelo.test', 'role' => 'MODERATOR'],
            ['name' => 'Marcos Gil', 'username' => 'marcos_basket', 'email' => 'marcos@subelo.test', 'role' => 'USER'],
            ['name' => 'Ana Robles', 'username' => 'ana_tenis', 'email' => 'ana@subelo.test', 'role' => 'USER'],
            ['name' => 'Pablo Sanz', 'username' => 'pablo_voley', 'email' => 'pablo@subelo.test', 'role' => 'USER'],
            ['name' => 'Irene Vidal', 'username' => 'irene_balonmano', 'email' => 'irene@subelo.test', 'role' => 'USER'],
        ];

        foreach ($usuarios as $usuario) {
            if (User::where('email', $usuario['email'])->exists()) {
                continue;
            }

            // forceCreate porque 'role' no es asignable en masa
            User::forceCreate([
                'name' => $usuario['name'],
                'username' => $usuario['username'],
                'email' => $usuario['email'],
                'password' => Hash::make($usuario['password'] ?? self::DEMO_PASSWORD),
                'role' => $usuario['role'],
                'registration_date' => now()->subDays(30),
                'email_verified_at' => now(),
            ]);
        }
    }
}
