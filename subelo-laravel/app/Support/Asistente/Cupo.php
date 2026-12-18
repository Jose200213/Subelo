<?php

namespace App\Support\Asistente;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;

/**
 * Usos del ayudante: por persona y en toda la web, por día natural de Europe/Madrid, y el
 * enfriamiento global tras un 429 de Google. Todo en la caché de Laravel (sin tablas ni
 * consultas en las páginas) con operaciones atómicas: Cache::add crea el contador a 0 con
 * caducidad a medianoche y Cache::increment suma. El uso se reserva ANTES de llamar a Google
 * y se devuelve si la llamada falla por su lado.
 *
 * Las claves llevan la fecha: el día siguiente empieza de cero aunque la caché no haya
 * caducado aún, y una devolución que llegue pasada la medianoche resta del día en que se reservó.
 */
class Cupo
{
    public const ZONA = 'Europe/Madrid';

    private const ENFRIAMIENTO = 'ayudante:enfriamiento';

    // Tope del enfriamiento aunque Google pida más (un día)
    private const ENFRIAMIENTO_MAX = 86400;

    public static function limiteUsuario(): int
    {
        return max(0, (int) config('ayudante.limite_usuario'));
    }

    public static function limiteModeracion(): int
    {
        $valor = config('ayudante.limite_moderacion');

        return $valor === null ? self::limiteUsuario() : max(0, (int) $valor);
    }

    public static function limitePara(User $user): int
    {
        return in_array($user->role, ['MODERATOR', 'ADMIN'], true)
            ? max(self::limiteUsuario(), self::limiteModeracion())
            : self::limiteUsuario();
    }

    public static function limiteGlobal(): int
    {
        return max(0, (int) config('ayudante.limite_global'));
    }

    /**
     * Reserva un uso. Devuelve la reserva (para devolverla si falla) o null y el motivo.
     *
     * @return array{0: ?Reserva, 1: ?string} [reserva, motivo: 'usuario' | 'global']
     */
    public function reservar(User $user): array
    {
        $hoy = $this->hoy();
        $caduca = $hoy->addDay()->startOfDay();

        $claveUsuario = $this->claveUsuario($user, $hoy);
        $claveGlobal = $this->claveGlobal($hoy);

        Cache::add($claveUsuario, 0, $caduca);

        if (Cache::increment($claveUsuario) > self::limitePara($user)) {
            Cache::decrement($claveUsuario);

            return [null, 'usuario'];
        }

        Cache::add($claveGlobal, 0, $caduca);

        if (Cache::increment($claveGlobal) > self::limiteGlobal()) {
            Cache::decrement($claveGlobal);
            Cache::decrement($claveUsuario);

            return [null, 'global'];
        }

        return [new Reserva($claveUsuario, $claveGlobal), null];
    }

    /**
     * Devuelve un uso reservado (fallo de Google, respuesta vacía o bloqueada).
     */
    public function devolver(Reserva $reserva): void
    {
        foreach ([$reserva->claveUsuario, $reserva->claveGlobal] as $clave) {
            if ((int) Cache::get($clave, 0) > 0) {
                Cache::decrement($clave);
            }
        }
    }

    public function restantes(User $user): int
    {
        $usados = (int) Cache::get($this->claveUsuario($user, $this->hoy()), 0);

        return max(0, self::limitePara($user) - $usados);
    }

    public function globalAgotado(): bool
    {
        return (int) Cache::get($this->claveGlobal($this->hoy()), 0) >= self::limiteGlobal();
    }

    /**
     * Enfriamiento global tras un 429: lo que pida Google o, si no dice nada, los minutos de
     * configuración. Entre un minuto y un día.
     */
    public function enfriar(?int $segundos): void
    {
        $segundos ??= max(1, (int) config('ayudante.enfriamiento_minutos')) * 60;
        $segundos = min(self::ENFRIAMIENTO_MAX, max(60, $segundos));

        Cache::put(self::ENFRIAMIENTO, now()->addSeconds($segundos)->getTimestamp(), $segundos);
    }

    public function enfriando(): bool
    {
        $hasta = Cache::get(self::ENFRIAMIENTO);

        return $hasta !== null && (int) $hasta > now()->getTimestamp();
    }

    /**
     * ¿Está parado para todos (enfriamiento o tope global del día)?
     */
    public function parado(): bool
    {
        return $this->enfriando() || $this->globalAgotado();
    }

    private function hoy(): CarbonImmutable
    {
        return CarbonImmutable::now(self::ZONA);
    }

    private function claveUsuario(User $user, CarbonImmutable $dia): string
    {
        return 'ayudante:usos:'.$dia->format('Y-m-d').':u'.$user->getKey();
    }

    private function claveGlobal(CarbonImmutable $dia): string
    {
        return 'ayudante:usos:'.$dia->format('Y-m-d').':global';
    }
}
