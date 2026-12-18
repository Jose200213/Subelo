<?php

namespace App\Support\Asistente;

use App\Models\Post;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Respuesta ya verificada del asistente de Súbelo.
 *
 * Comprueba en el servidor:
 *  - que cada cita (post_id) esté entre las publicaciones realmente enviadas en esta consulta;
 *  - que el acceso directo opcional («enlace») pertenezca a la lista blanca del rol del usuario.
 *
 * Si el modelo afirma responder con publicaciones del foro pero ninguna cita pasa la
 * comprobación del servidor, la convierte en respuesta «sin información» para no inventar nada.
 */
class RespuestaForo
{
    public const MAX_RESPUESTA = 1200;

    public const MAX_CITAS = 4;

    public const MENSAJE_SIN_INFORMACION = 'Solo puedo ayudarte con dudas sobre Súbelo y sus publicaciones deportivas.';

    public const MENSAJE_SIN_PUBLICACIONES = 'No he encontrado publicaciones en Súbelo con información sobre eso. Prueba con otras palabras o pregunta por otro deporte o tema del foro.';

    /**
     * @param  list<array{post_id: int, title: string, url: string, category: ?string, kind: string, username: ?string, fecha: ?string}>  $fuentes
     * @param  array{slug: string, label: string, url: string}|null  $enlace
     */
    public function __construct(
        public readonly string $respuesta,
        public readonly array $fuentes,
        public readonly bool $sinInformacion = false,
        public readonly bool $falsa = false,
        public readonly ?array $enlace = null,
        public readonly string $origen = 'foro',
        public readonly bool $sinPublicaciones = false,
    ) {}

    public static function sinInformacion(
        ?string $mensaje = null,
        bool $falsa = false,
        bool $sinPublicaciones = false,
    ): self {
        $texto = trim((string) $mensaje);
        $porDefecto = $sinPublicaciones ? self::MENSAJE_SIN_PUBLICACIONES : self::MENSAJE_SIN_INFORMACION;

        return new self(
            respuesta: $texto !== '' ? Str::limit($texto, self::MAX_RESPUESTA, '…') : $porDefecto,
            fuentes: [],
            sinInformacion: true,
            falsa: $falsa,
            enlace: null,
            origen: 'ninguno',
            sinPublicaciones: $sinPublicaciones,
        );
    }

    /**
     * Parsea el JSON devuelto por Gemini y verifica en el servidor citas y enlaces permitidos.
     * Devuelve null si el JSON viene roto o vacío (la acción devuelve el uso al cupo).
     *
     * @param  Collection<int, Post>  $fuentesEnviadas
     */
    public static function deJson(
        string $texto,
        Collection $fuentesEnviadas,
        ?User $user = null,
        bool $permiteGuia = false,
        bool $buscoPublicaciones = false,
    ): ?self {
        $limpio = trim($texto);

        if (preg_match('/^```(?:json)?\s*\n(.*?)\n```$/s', $limpio, $m)) {
            $limpio = trim($m[1]);
        }

        $datos = json_decode($limpio, true);

        if (! is_array($datos) || ! is_string($datos['respuesta'] ?? null)) {
            return null;
        }

        $respuesta = trim(preg_replace("/\r\n?/", "\n", $datos['respuesta']));

        if ($respuesta === '' || self::contieneFugaInterna($respuesta) || self::mencionaPanelAjeno($respuesta, $user)) {
            return null;
        }

        $sinInformacion = (bool) ($datos['sin_informacion'] ?? false);

        if ($sinInformacion) {
            return self::sinInformacion($respuesta, sinPublicaciones: $buscoPublicaciones);
        }

        $origen = is_string($datos['origen'] ?? null)
            ? mb_strtolower(trim($datos['origen']), 'UTF-8')
            : 'foro';

        if (! in_array($origen, ['foro', 'guia', 'mixto', 'ninguno'], true)) {
            $origen = 'foro';
        }

        if ($origen === 'ninguno') {
            return self::sinInformacion($respuesta, sinPublicaciones: $buscoPublicaciones);
        }

        // Comprobación estricta de citas contra las publicaciones realmente enviadas
        $permitidas = $fuentesEnviadas->keyBy(fn (Post $post) => (int) $post->post_id);
        $citasCrudas = is_array($datos['citas'] ?? null) ? $datos['citas'] : [];
        $verificadas = [];
        $vistos = [];

        foreach ($citasCrudas as $id) {
            if (! is_int($id) && ! (is_string($id) && ctype_digit($id))) {
                continue;
            }

            $postId = (int) $id;

            if (isset($vistos[$postId]) || ! $permitidas->has($postId)) {
                continue;
            }

            $vistos[$postId] = true;
            $verificadas[] = self::formatearFuente($permitidas->get($postId));

            if (count($verificadas) >= self::MAX_CITAS) {
                break;
            }
        }

        // Enlace de sección: solo si el slug está en la lista blanca del rol del usuario
        $enlace = null;
        if ($user !== null && is_string($datos['enlace'] ?? null)) {
            $slug = mb_strtolower(trim($datos['enlace']), 'UTF-8');
            $permitidos = GuiaSubelo::enlacesPermitidos($user);

            if ($slug !== '' && isset($permitidos[$slug])) {
                $enlace = $permitidos[$slug];
            }
        }

        // Si el modelo respondió con «guia» y estaba permitida, no necesita citas de posts
        if ($origen === 'guia' && $permiteGuia) {
            return new self(
                respuesta: Str::limit($respuesta, self::MAX_RESPUESTA, '…'),
                fuentes: [],
                sinInformacion: false,
                falsa: false,
                enlace: $enlace,
                origen: 'guia',
            );
        }

        // Si dijo basarse en el foro (o la guía no estaba activa) y ninguna cita fue válida, no se fía
        if ($verificadas === []) {
            if ($permiteGuia && ($origen === 'mixto' || ! $buscoPublicaciones)) {
                return new self(
                    respuesta: Str::limit($respuesta, self::MAX_RESPUESTA, '…'),
                    fuentes: [],
                    sinInformacion: false,
                    falsa: false,
                    enlace: $enlace,
                    origen: 'guia',
                );
            }

            return self::sinInformacion(
                'No he podido contrastar una respuesta con las publicaciones encontradas en Súbelo. Prueba a afinar un poco tu pregunta.',
                sinPublicaciones: $buscoPublicaciones,
            );
        }

        return new self(
            respuesta: Str::limit($respuesta, self::MAX_RESPUESTA, '…'),
            fuentes: $verificadas,
            sinInformacion: false,
            falsa: false,
            enlace: $enlace,
            origen: $origen === 'mixto' ? 'mixto' : 'foro',
        );
    }

    /**
     * @return array{post_id: int, title: string, url: string, category: ?string, kind: string, username: ?string, fecha: ?string}
     */
    public static function formatearFuente(Post $post): array
    {
        return [
            'post_id' => (int) $post->post_id,
            'title' => (string) $post->title,
            'url' => route('post.show', $post->post_id),
            'category' => $post->category?->name,
            'kind' => Post::KINDS[$post->kind]['nombre'] ?? 'Post',
            'username' => $post->user?->username,
            'fecha' => $post->creation_date?->format('d/m/Y'),
        ];
    }

    /**
     * Cortafuegos en servidor: si la salida llegara a repetir marcas o bloques internos del prompt,
     * se descarta para impedir extracciones del sistema.
     */
    private static function contieneFugaInterna(string $texto): bool
    {
        $marcas = [
            InstruccionesPregunta::INICIO_PREGUNTA,
            InstruccionesPregunta::FIN_PREGUNTA,
            InstruccionesPregunta::INICIO_FUENTES,
            InstruccionesPregunta::FIN_FUENTES,
            'PERFIL DE QUIEN PREGUNTA',
            'GUÍA OFICIAL DE SÚBELO',
            'GUÍA DE LA COMUNIDAD DE SÚBELO',
            'GUÍA DEL PANEL DE MODERACIÓN',
            'GUÍA DEL PANEL DE ADMINISTRACIÓN',
            'ENLACES PERMITIDOS',
        ];

        foreach ($marcas as $marca) {
            if (mb_stripos($texto, $marca, 0, 'UTF-8') !== false) {
                return true;
            }
        }

        return false;
    }

    /**
     * Evita que una respuesta indique al usuario una ruta de panel a la que no puede entrar (403):
     * un ADMIN nunca debe recibir /moderation-panel; un MODERATOR nunca /admin-panel; un USER ninguno.
     */
    private static function mencionaPanelAjeno(string $texto, ?User $user): bool
    {
        if ($user === null) {
            return false;
        }

        $prohibidas = match ($user->role) {
            'ADMIN' => ['/moderation-panel'],
            'MODERATOR' => ['/admin-panel'],
            default => ['/admin-panel', '/moderation-panel'],
        };

        foreach ($prohibidas as $ruta) {
            if (mb_stripos($texto, $ruta, 0, 'UTF-8') !== false) {
                return true;
            }
        }

        return false;
    }
}
