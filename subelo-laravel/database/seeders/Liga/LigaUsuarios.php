<?php

namespace Database\Seeders\Liga;

use Carbon\CarbonImmutable;
use Database\Seeders\LigaNacionalSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Crea las cuentas demo de la Liga Nacional repartidas por provincia según su tier.
 */
class LigaUsuarios
{
    public const CUENTAS_POR_TIER = [
        'alta' => 4,
        'media' => 2,
        'baja' => 1,
        'calma' => 0,
    ];

    private const NOMBRES = [
        'Álvaro', 'Beatriz', 'Carlos', 'Diana', 'Eduardo', 'Fátima', 'Gonzalo', 'Helena',
        'Iker', 'Julia', 'Koldo', 'Laura', 'Mateo', 'Nerea', 'Óscar', 'Paula',
        'Raúl', 'Sofía', 'Tomás', 'Valeria', 'Adrián', 'Blanca', 'César', 'Elena',
        'Fran', 'Gema', 'Hugo', 'Inma', 'Jorge', 'Lidia', 'Miguel', 'Noelia',
        'Oriol', 'Patricia', 'Rubén', 'Silvia', 'Unai', 'Vega', 'Xavi', 'Yolanda',
    ];

    private const APELLIDOS = [
        'Aguilar', 'Benítez', 'Cano', 'Domínguez', 'Esteban', 'Fuentes', 'Garrido', 'Herrero',
        'Ibáñez', 'Jiménez', 'Lozano', 'Marín', 'Navarro', 'Ortega', 'Pardo', 'Ramos',
        'Serrano', 'Torres', 'Vargas', 'Zamora', 'Blanco', 'Castro', 'Delgado', 'Escribano',
    ];

    /**
     * @param  array<string, array<string, mixed>>  $catalogo
     * @param  Collection<string, int>  $provincias
     * @return array{usuarios: list<array{id: int, username: string, provincia: string, province_id: int, tier: string}>, porProvincia: array<string, list<int>>}
     */
    public function sembrar(array $catalogo, Collection $provincias, CarbonImmutable $ahora): array
    {
        $password = Hash::make(UserSeeder::DEMO_PASSWORD);
        $usuarios = [];
        $porProvincia = [];
        $idxUsuario = 0;

        foreach ($catalogo as $nombreProv => $info) {
            $provinceId = $provincias[$nombreProv] ?? null;
            $cuantas = self::CUENTAS_POR_TIER[$info['tier']] ?? 0;
            if (! $provinceId || $cuantas === 0) {
                continue;
            }

            $slugProv = Str::slug($nombreProv, '');
            $sufijoProv = substr($slugProv, 0, 8);

            for ($k = 0; $k < $cuantas; $k++) {
                $nombre = self::NOMBRES[$idxUsuario % count(self::NOMBRES)];
                $apellido = self::APELLIDOS[($idxUsuario * 7 + $k) % count(self::APELLIDOS)];
                $baseUser = Str::slug($nombre, '').'_'.$sufijoProv.($k > 0 ? ($k + 1) : '');
                $username = substr($baseUser, 0, 26);
                $email = str_replace('_', '.', $username).'@'.LigaNacionalSeeder::DOMINIO;
                $alta = $ahora->subDays(18 + ($idxUsuario % 34));

                $id = DB::table('users')->insertGetId([
                    'name' => "{$nombre} {$apellido}",
                    'username' => $username,
                    'email' => $email,
                    'role' => 'USER',
                    'password' => $password,
                    'province_id' => $provinceId,
                    'registration_date' => $alta,
                    'email_verified_at' => $alta,
                    'created_at' => $alta,
                    'updated_at' => $alta,
                ]);

                $usuarios[] = [
                    'id' => $id,
                    'username' => $username,
                    'provincia' => $nombreProv,
                    'province_id' => $provinceId,
                    'tier' => $info['tier'],
                ];
                $porProvincia[$nombreProv][] = $id;
                $idxUsuario++;
            }
        }

        return [
            'usuarios' => $usuarios,
            'porProvincia' => $porProvincia,
        ];
    }

    /** @param list<array{id: int, username: string}> $usuarios */
    public static function usernameDe(array $usuarios, int $id): string
    {
        foreach ($usuarios as $u) {
            if ($u['id'] === $id) {
                return $u['username'];
            }
        }

        return 'equipo';
    }
}
