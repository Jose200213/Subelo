<?php

namespace App\Support\Asistente;

use App\Models\User;
use Illuminate\Support\Facades\Session;

/**
 * Historial temporal de la conversación con el asistente de Súbelo, guardado en la sesión de
 * Laravel para que los mensajes se conserven al navegar entre páginas y al abrir «Vista completa»
 * (`/pregunta`), sin añadir tablas ni consultas a la base de datos.
 *
 * Seguridad y privacidad:
 *  - Ligado siempre al `user_id` autenticado: si cambia la cuenta en sesión, se ignora y limpia.
 *  - Al cerrar sesión, Laravel invalida la sesión y el historial desaparece solo.
 *  - Acotado a MAX_MENSAJES (8 turnos completos) para mantener la sesión ligera.
 */
class HistorialAsistente
{
    public const CLAVE_SESION = 'asistente_conversacion';

    public const MAX_MENSAJES = 16;

    /**
     * Devuelve los mensajes guardados para el usuario actual (o vacío si no hay o no coinciden).
     *
     * @return list<array{
     *     id: string,
     *     autor: 'usuario'|'bot',
     *     texto: string,
     *     fuentes?: list<array{post_id: int, title: string, url: string, category: ?string, kind: string, username: ?string, fecha: ?string}>,
     *     enlace?: array{slug: string, label: string, url: string}|null,
     *     sinInformacion?: bool,
     *     falsa?: bool,
     * }>
     */
    public function leer(User $user): array
    {
        $guardado = Session::get(self::CLAVE_SESION);

        if (
            ! is_array($guardado)
            || (int) ($guardado['user_id'] ?? 0) !== (int) $user->getKey()
            || ! is_array($guardado['mensajes'] ?? null)
        ) {
            return [];
        }

        return array_values($guardado['mensajes']);
    }

    /**
     * Añade un turno completo (pregunta + respuesta verificada), recorta al máximo y guarda en sesión.
     *
     * @return list<array<string, mixed>>
     */
    public function registrarTurno(User $user, string $pregunta, RespuestaForo $resultado): array
    {
        $mensajes = $this->leer($user);
        $sello = (string) hrtime(true);

        $mensajes[] = [
            'id' => 'u-'.$sello,
            'autor' => 'usuario',
            'texto' => trim($pregunta),
        ];

        $mensajes[] = [
            'id' => 'b-'.$sello,
            'autor' => 'bot',
            'texto' => $resultado->respuesta,
            'fuentes' => $resultado->fuentes,
            'enlace' => $resultado->enlace,
            'sinInformacion' => $resultado->sinInformacion,
            'sinPublicaciones' => $resultado->sinPublicaciones,
            'falsa' => $resultado->falsa,
        ];

        if (count($mensajes) > self::MAX_MENSAJES) {
            $mensajes = array_slice($mensajes, -self::MAX_MENSAJES);
        }

        Session::put(self::CLAVE_SESION, [
            'user_id' => (int) $user->getKey(),
            'mensajes' => $mensajes,
        ]);

        return $mensajes;
    }

    /**
     * Borra la conversación actual de la sesión (al pulsar «Nueva charla» / «Limpiar»).
     */
    public function limpiar(): void
    {
        Session::forget(self::CLAVE_SESION);
    }
}
