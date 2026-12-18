<?php

namespace App\Support\Asistente;

use App\Models\Post;
use App\Models\Report;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * ¿Están encendidas las funciones de IA y con qué motor?
 *
 * Activo = hay clave de Gemini, o el modo falso en APP_ENV=local. El modo falso devuelve
 * respuestas simuladas sin llamar a Google (para probar la interfaz sin gastar cuota) y fuera
 * de local se ignora siempre, aunque esté a true en el .env.
 */
class Ayudante
{
    public static function activo(): bool
    {
        return self::tieneClave() || self::modoFalso();
    }

    public static function tieneClave(): bool
    {
        return trim((string) config('ayudante.gemini.key')) !== '';
    }

    public static function modoFalso(): bool
    {
        return (bool) config('ayudante.falso') && app()->environment('local');
    }

    /**
     * Borrador de ejemplo del modo falso: fijo, con título de ejemplo, en Markdown y sin datos de nadie.
     */
    public static function borradorFalso(string $kind): Borrador
    {
        [$titulo, $cuerpo] = match ($kind) {
            'debate' => [
                'Debate de ejemplo: ¿partidos de 60 o de 90 minutos?',
                "**¿Mejor partidos cortos o de los de siempre?** 🤔\n\n"
                ."- A favor de los cortos: se juega con más intensidad y cuadra mejor con el trabajo.\n"
                ."- A favor de los largos: da tiempo a remontar y a que juegue todo el banquillo.\n\n"
                .'¿Vosotros qué preferís?',
            ],
            'faltan-jugadores' => [
                'Convocatoria de ejemplo: nos faltan jugadores',
                "Buscamos gente para completar el equipo ⚽\n\n"
                ."- **Qué:** partido amistoso\n"
                ."- **Nivel:** tranquilo, para pasarlo bien\n"
                ."- **Plazas:** las que indique la convocatoria\n\n"
                .'¡Apúntate desde el post!',
            ],
            'busco-rival' => [
                'Reto de ejemplo: buscamos rival',
                "Buscamos un equipo con ganas de jugar 💪\n\n"
                .'Nivel tranquilo y buen rollo. Si os animáis, contestad por aquí y cerramos día y hora.',
            ],
            default => [
                'Crónica de ejemplo: tarde de remontada',
                'Tarde de las buenas en la pista del barrio. Empezamos fríos, con algún pase de más y pocas '
                ."ocasiones, pero poco a poco el equipo se fue soltando y el partido se puso bonito.\n\n"
                ."- **Lo mejor:** la defensa en la segunda parte.\n"
                ."- **A mejorar:** cerrar antes los partidos.\n\n"
                .'Gracias a todos los que vinisteis. ¡Nos vemos en la próxima! 🙌',
            ],
        };

        return Borrador::de(
            $titulo,
            "*(Borrador de ejemplo del modo de pruebas: el ayudante no ha llamado a Google.)*\n\n".$cuerpo,
        );
    }

    /**
     * Respuesta de ejemplo del modo falso para el asistente de Súbelo: usa publicaciones reales
     * encontradas en BD o la guía interna según la pregunta, sin llamar a Google.
     *
     * @param  Collection<int, Post>  $fuentes
     */
    public static function respuestaFalsa(
        Collection $fuentes,
        bool $esGuia = false,
        ?string $pregunta = null,
        ?User $user = null,
    ): RespuestaForo {
        $seleccion = $fuentes->take(2);
        $enlace = ($esGuia && $user !== null && $pregunta !== null)
            ? GuiaSubelo::enlaceSugeridoPara($pregunta, $user)
            : null;

        $plegada = $pregunta !== null ? mb_strtolower($pregunta, 'UTF-8') : '';
        $pidePosts = (bool) preg_match('/\b(hay algun|hay algún|busco posts|dame posts|publicaciones de|hilos de|posts de|alguna quedada|donde falten|dónde falten)\b/u', $plegada);

        if ($esGuia && ($seleccion->isEmpty() || ! $pidePosts)) {
            $rol = $user?->role ?? 'USER';
            $textoGuia = match (true) {
                (str_contains($plegada, 'auditor') || str_contains($plegada, 'actividad del equipo')) => $rol === 'ADMIN'
                    ? 'En /admin-panel (sección «Registro») tienes la auditoría de acciones y el resumen «Actividad del equipo» por 7, 30 o 90 días. (Respuesta simulada del modo de pruebas.)'
                    : 'No tienes permiso para acceder al registro de auditoría del equipo. (Respuesta simulada del modo de pruebas.)',
                (str_contains($plegada, 'rol') || str_contains($plegada, 'resuelvo') || str_contains($plegada, 'resolver') || str_contains($plegada, 'sancion') || str_contains($plegada, 'bane')) => match ($rol) {
                    'ADMIN' => 'Yo no ejecuto acciones, pero puedes gestionar roles, reportes, sanciones y apelaciones desde tu Panel de administración (/admin-panel). (Respuesta simulada del modo de pruebas.)',
                    'MODERATOR' => 'Yo no ejecuto acciones, pero desde /moderation-panel puedes resolver reportes y apelaciones de usuarios normales y aplicar sanciones (cambiar roles o levantar sanciones desde el historial no está disponible en moderación). (Respuesta simulada del modo de pruebas.)',
                    default => 'Yo no ejecuto acciones y tu cuenta no tiene permiso para cambiar roles, sancionar ni resolver reportes. (Respuesta simulada del modo de pruebas.)',
                },
                str_contains($plegada, 'provincia') && (bool) preg_match('/\b(cambi|elig|eleg|quit|pon|actualiz|mi provincia|tu provincia)/', $plegada) => 'Puedes elegir o cambiar tu provincia en Ajustes de la cuenta (sección «Tu provincia»). Solo guardamos la provincia, nunca tu pueblo ni GPS, y tus posts antiguos se quedan en la provincia donde los publicaste. (Respuesta simulada del modo de pruebas.)',
                str_contains($plegada, 'mapa') || str_contains($plegada, 'donde se juega') || str_contains($plegada, 'dónde se juega') => 'En /mapa tienes el mapa 3D de España (o plano en SVG sin WebGL) con filtro por deporte, buscador y «Ver lista». Cada provincia muestra partidos «Para jugar» (últimos 30 días) y crónicas o debates «Para leer» (últimos 90 días), con botón para publicar en esa provincia. (Respuesta simulada del modo de pruebas.)',
                str_contains($plegada, 'cerca de') || str_contains($plegada, 'cercan') || str_contains($plegada, 'provincia') => 'La pestaña «Cerca de ti» del Inicio muestra lo publicado en tu provincia (no va por kilómetros). Si aún no has elegido provincia, te invita a hacerlo desde Ajustes de la cuenta. (Respuesta simulada del modo de pruebas.)',
                str_contains($plegada, 'para ti') => 'La pestaña «Para ti» del Inicio muestra publicaciones de tus deportes favoritos (según tus posts, comentarios y votos ajenos) y de la gente a la que sigues. Si aún tienes poca actividad, enseña lo mismo que «Todos» con un aviso. (Respuesta simulada del modo de pruebas.)',
                str_contains($plegada, 'ordenar') || str_contains($plegada, 'ordeno') || str_contains($plegada, 'hilo') => 'Cuando un post tiene 2 o más comentarios de primer nivel puedes ordenarlos por Mejores, Recientes o Antiguos desde el selector sobre los comentarios (el destacado siempre va primero). Las respuestas se agrupan en hilos de hasta 3 niveles. (Respuesta simulada del modo de pruebas.)',
                str_contains($plegada, 'calendario') || str_contains($plegada, 'ics') => 'En las convocatorias «Faltan jugadores» con fecha futura puedes pulsar el botón de calendario para añadir el partido a Google Calendar o descargar el archivo .ics para Apple y Outlook. (Respuesta simulada del modo de pruebas.)',
                str_contains($plegada, 'convocatoria') || str_contains($plegada, 'faltan jugadores') || str_contains($plegada, 'plaza') => 'Al crear un post elige «Faltan jugadores», indica plazas (2-22), fecha y hora, lugar y provincia. La gente puede apuntarse en un clic y usar el «Chat del equipo». (Respuesta simulada del modo de pruebas.)',
                str_contains($plegada, 'encuesta') => 'En cualquier tipo de post (crónica, debate, convocatoria o busco rival) puedes activar «Añadir encuesta» con 2 a 5 opciones y fecha de cierre. (Respuesta simulada del modo de pruebas.)',
                str_contains($plegada, 'mensaje') || str_contains($plegada, 'chat') || str_contains($plegada, 'bloque') => 'En /mensajes tienes tus conversaciones directas en texto plano (con bloqueo bidireccional y reporte acotado) y el «Chat del equipo» exclusivo de cada convocatoria donde participas. (Respuesta simulada del modo de pruebas.)',
                str_contains($plegada, 'report') || str_contains($plegada, 'denunci') => 'Desde el menú de cualquier post, comentario o mensaje ajeno puedes reportarlo (un reporte pendiente por contenido). Si recibes una suspensión activa puedes apelarla una vez desde el aviso superior. (Respuesta simulada del modo de pruebas.)',
                str_contains($plegada, 'temporada') || str_contains($plegada, 'trofeo') => 'Cada mes es una temporada en /ranking; al cerrarla, el podio recibe trofeos de oro, plata y bronce visibles en /temporadas y en el perfil. El histórico sigue disponible en la pestaña «Histórico». (Respuesta simulada del modo de pruebas.)',
                str_contains($plegada, 'atajo') || str_contains($plegada, 'teclado') => 'Usa Ctrl+K o / para la búsqueda rápida, G+C para mensajes y ? para ver o desactivar todos los atajos de teclado. (Respuesta simulada del modo de pruebas.)',
                str_contains($plegada, 'oscuro') || str_contains($plegada, 'claro') || str_contains($plegada, 'compact') || str_contains($plegada, 'densidad') => 'Puedes cambiar entre modo claro y oscuro desde el interruptor de la cabecera y activar la vista compacta desde los controles de visualización. (Respuesta simulada del modo de pruebas.)',
                str_contains($plegada, 'jornada') || str_contains($plegada, 'resumen') => 'El «Resumen de la jornada» en el Inicio abre un resumen rápido de la actividad de los últimos días y destaca la figura de la semana. (Respuesta simulada del modo de pruebas.)',
                str_contains($plegada, 'contrasena') || str_contains($plegada, 'contraseña') || str_contains($plegada, '2fa') || str_contains($plegada, 'cuenta') || str_contains($plegada, 'ajuste') => 'En Ajustes de la cuenta (/user/profile) puedes editar tu foto, nombre de usuario, provincia, contraseña y verificación en dos pasos (2FA). (Respuesta simulada del modo de pruebas.)',
                default => 'En Súbelo ganas 1 punto por cada voto ajeno en tus posts o comentarios, subes por 5 niveles (Debutante a Leyenda) y desbloqueas 6 medallas. (Respuesta simulada del modo de pruebas.)',
            };

            return new RespuestaForo(
                respuesta: $textoGuia,
                fuentes: [],
                sinInformacion: false,
                falsa: true,
                enlace: $enlace,
                origen: 'guia',
            );
        }

        if ($seleccion->isEmpty()) {
            return RespuestaForo::sinInformacion(falsa: true);
        }

        $titulos = $seleccion->map(fn (Post $post) => '«'.$post->title.'»')->implode(' y ');
        $texto = 'En el foro hay publicaciones relacionadas con tu consulta, entre ellas '.$titulos.'. '
            .'Abre las fuentes enlazadas debajo para leer los detalles completos en cada hilo.';

        return new RespuestaForo(
            respuesta: $texto,
            fuentes: $seleccion->map(fn (Post $post) => RespuestaForo::formatearFuente($post))->values()->all(),
            sinInformacion: false,
            falsa: true,
            enlace: $enlace,
            origen: $esGuia ? 'mixto' : 'foro',
        );
    }

    /**
     * Opinión de ejemplo del modo falso para «Árbitro IA»: orientativa, prudente y sin llamar a Google.
     */
    public static function opinionFalsa(Report $report): OpinionArbitro
    {
        return new OpinionArbitro(
            recomendacion: 'revisar',
            motivo: 'Valoración de pruebas sobre el '.$report->contentLabel().': conviene leer el hilo completo antes de aceptar o rechazar el reporte.',
            confianza: 'media',
            falsa: true,
        );
    }
}
