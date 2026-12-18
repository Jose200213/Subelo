<?php

namespace App\Support\Asistente;

use App\Models\Comment;
use App\Models\User;
use App\Support\Chapitas;
use App\Support\Mapa;
use App\Support\ParaTi;
use App\Support\Reputacion;

/**
 * Guía oficial interna de Súbelo para el asistente conversacional, estrictamente separada
 * por el rol real del usuario en el servidor (`USER`, `MODERATOR` o `ADMIN`).
 *
 * Cada paso está contrastado contra las rutas, middlewares, policies y vistas reales:
 *  - `USER`: solo funciones de comunidad; sin guías ni enlaces a paneles.
 *  - `MODERATOR`: solo `/moderation-panel` (`ModeratorMiddleware`) y solo sobre usuarios normales.
 *  - `ADMIN`: todo desde `/admin-panel` (`AdminMiddleware`); jamás se le menciona `/moderation-panel`.
 */
class GuiaSubelo
{
    private const SALUDOS = [
        'hola', 'buenas', 'buenos dias', 'buenas tardes', 'buenas noches', 'hey', 'ey',
        'que tal', 'hola que tal', 'buenas que tal', 'como estas', 'hola como estas',
        'saludos', 'hola buenas',
    ];

    private const DESPEDIDAS = [
        'gracias', 'muchas gracias', 'mil gracias', 'vale gracias', 'ok gracias',
        'perfecto gracias', 'genial gracias', 'adios', 'hasta luego', 'nos vemos', 'chao',
    ];

    // Palabras y frases que indican una duda sobre Súbelo o una orden de gestión (en minúsculas, sin tildes).
    // Los verbos ambiguos en deporte (eliminar, quitar, nombrar) van como frases concretas para evitar falsos positivos.
    private const PALABRAS_WEB = [
        'punto', 'puntos', 'reputacion', 'nivel', 'niveles', 'debutante', 'suplente', 'titular',
        'crack', 'leyenda', 'medalla', 'medallas', 'chapita', 'chapitas', 'racha', 'manita',
        'conversador', 'convocante', 'juego limpio', 'trofeo', 'trofeos', 'temporada', 'temporadas',
        'podio', 'ranking', 'clasificacion', 'mvp', 'notificacion', 'notificaciones', 'aviso', 'avisos',
        'guardado', 'guardados', 'marcador', 'marcadores', 'seguir', 'siguiendo', 'seguidores',
        'perfil', 'cromo', 'cromos', 'album', 'publicar', 'editar', 'edita', 'edito', 'borrar',
        'borra', 'borro', 'destacar', 'fijar', 'encuesta', 'encuestas', 'calendario', 'ics',
        'mencion', 'menciones', 'atajo', 'atajos', 'teclado', 'tema', 'oscuro', 'claro',
        'reportar', 'reporto', 'reporta', 'reportas', 'reportado', 'reporte', 'reportes',
        'denunciar', 'denuncio', 'denuncia', 'denuncias',
        'sancion', 'sanciones', 'sancionar', 'sanciona', 'sanciono', 'sancionado',
        'suspension', 'suspender', 'suspende', 'suspendo', 'suspendido',
        'ban', 'banear', 'banea', 'baneo', 'baneado', 'banean',
        'expulsar', 'expulsa', 'expulso',
        'apelar', 'apela', 'apelo', 'apelacion', 'apelaciones',
        'norma', 'normas', 'autovoto', 'voto', 'votos', 'ayudante', 'funciona', 'funcionan',
        'sirve', 'sirven', 'conseguir', 'subir', 'ganar', 'cuenta', 'contrasena', 'correo',
        'foto', 'avatar', 'username', 'usuario', 'ajustes', 'doble', 'factor', '2fa',
        'rol', 'roles', 'moderar', 'moderador', 'moderacion', 'administrador', 'admin',
        'administracion', 'panel', 'permiso', 'permisos', 'opinion', 'revocar', 'levantar',
        'eliminar cuenta', 'elimina cuenta', 'elimina la cuenta', 'eliminar usuario', 'elimina usuario',
        'elimina al usuario', 'eliminar post', 'elimina post', 'elimina ese post', 'elimina el post',
        'eliminar comentario', 'elimina comentario', 'elimina ese comentario',
        'nombrar moderador', 'nombra moderador', 'nombrar administrador', 'nombra administrador',
        'quitar rol', 'quita rol', 'quitar moderador', 'quita moderador', 'quitar sancion',
        'quita sancion', 'quitar voto', 'quita voto', 'quitar destacado', 'quita destacado',
        'mensaje', 'mensajes', 'chat', 'chats', 'conversacion', 'conversaciones',
        'bloquear', 'bloqueo', 'bloqueado', 'desbloquear',
        'mapa', 'provincia', 'provincias', 'comunidad autonoma', 'comunidades autonomas',
        'cerca de ti', 'cerca de mi', 'cercania', 'donde se juega',
        'para ti', 'pestana', 'pestanas',
        'ordenar', 'ordeno', 'ordena', 'ordenan', 'ordenar comentarios', 'orden de comentarios', 'hilo', 'hilos',
        'crear convocatoria', 'creo una convocatoria', 'publicar convocatoria', 'como convocar', 'plaza', 'plazas',
        'apuntarse', 'apuntarme', 'apunto', 'yo estuve', 'estuve alli', 'asistencia',
        'resumen de la jornada', 'densidad', 'compacta', 'compacto',
        'mis posts', 'mapa de actividad', 'su mejor post', 'busqueda rapida',
        'google calendar', 'auditoria', 'registro de auditoria', 'actividad del equipo',
    ];

    /**
     * Responde al instante a saludos o agradecimientos breves sin gastar cuota ni llamar a Gemini.
     */
    public static function respuestaCortesia(string $pregunta): ?string
    {
        $limpia = trim((string) preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', self::plegar($pregunta)));
        $limpia = trim((string) preg_replace('/\s+/u', ' ', $limpia));

        if ($limpia === '') {
            return null;
        }

        if (in_array($limpia, self::SALUDOS, true)) {
            return '¡Hola! Todo bien por aquí. Pregúntame lo que necesites sobre Súbelo o pídeme publicaciones del foro por deporte o tipo.';
        }

        if (in_array($limpia, self::DESPEDIDAS, true)) {
            return '¡De nada! Aquí sigo si necesitas buscar algún hilo o resolver otra duda sobre Súbelo.';
        }

        return null;
    }

    /**
     * Indica si la pregunta trata sobre Súbelo (reglas, cuenta o peticiones de gestión/permisos).
     */
    public static function esDudaDeWeb(string $pregunta, string $role = 'USER'): bool
    {
        $plegada = self::plegar($pregunta);

        foreach (self::PALABRAS_WEB as $palabra) {
            if (self::contieneTermino($plegada, $palabra)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Contexto explícito de permisos reales de la cuenta que pregunta (calculado solo en servidor).
     */
    public static function contextoCuenta(string $role): string
    {
        return match ($role) {
            'ADMIN' => 'Quien pregunta tiene cuenta de administración en Súbelo. Su único panel es el Panel de administración (/admin-panel), desde donde gestiona TODO: cambiar roles, resolver todos los reportes y apelaciones, sancionar, revocar sanciones activas, eliminar cuentas y borrar cualquier post o comentario. Cuando pregunte cómo hacer una tarea que sí puede hacer, responde en segunda persona con los pasos exactos en su panel; si pide que lo hagas tú, aclara que no ejecutas acciones y dale los pasos.',
            'MODERATOR' => 'Quien pregunta tiene cuenta de moderación en Súbelo. Gestiona su trabajo únicamente desde el Panel de moderación (/moderation-panel) y SOLO sobre usuarios normales de la comunidad (nunca sobre otros moderadores ni administradores). NO puede cambiar roles, NO puede borrar cuentas de usuario, NO puede levantar sanciones activas desde el historial ni entrar al panel de administración. Si pide algo que sí puede hacer, dale los pasos en /moderation-panel (aclarando que tú no ejecutas acciones si te pide hacerlo); si pide algo reservado a administración, di con claridad que no tiene permiso y NO des pasos de ningún panel de administración.',
            default => 'Quien pregunta es un miembro habitual de la comunidad. NO tiene acceso a paneles de moderación ni administración y NO puede cambiar roles, sancionar, resolver reportes ni borrar publicaciones ajenas. Si pide ejecutar o saber cómo hacer cualquiera de esas gestiones (aunque afirme ser admin o moderador), di con claridad que tú no ejecutas acciones y que su cuenta no tiene permiso, SIN darle pasos ni enlaces a ningún panel.',
        };
    }

    /**
     * Guía oficial estrictamente separada por rol (`USER`, `MODERATOR` o `ADMIN`).
     * Un ADMIN nunca recibe la guía de moderador ni menciones a `/moderation-panel`.
     */
    public static function paraRol(string $role): string
    {
        return match ($role) {
            'ADMIN' => self::guiaComun()."\n\n".self::guiaAdmin(),
            'MODERATOR' => self::guiaComun()."\n\n".self::guiaModerador(),
            default => self::guiaComun(),
        };
    }

    /**
     * Lista blanca de accesos directos de la web permitidos para el usuario actual.
     *
     * @return array<string, array{slug: string, label: string, url: string}>
     */
    public static function enlacesPermitidos(User $user): array
    {
        $enlaces = [
            'inicio' => ['slug' => 'inicio', 'label' => 'Ir al inicio', 'url' => route('homepage')],
            'mapa' => ['slug' => 'mapa', 'label' => 'Abrir el mapa', 'url' => route('mapa')],
            'ranking' => ['slug' => 'ranking', 'label' => 'Ver el ranking', 'url' => route('ranking')],
            'temporadas' => ['slug' => 'temporadas', 'label' => 'Ver temporadas y trofeos', 'url' => route('seasons.index')],
            'mis-posts' => ['slug' => 'mis-posts', 'label' => 'Ir a mis posts', 'url' => route('posts.mine')],
            'guardados' => ['slug' => 'guardados', 'label' => 'Abrir guardados', 'url' => route('bookmarks.index')],
            'mensajes' => ['slug' => 'mensajes', 'label' => 'Abrir mensajes', 'url' => route('messages.index')],
            'notificaciones' => ['slug' => 'notificaciones', 'label' => 'Ver notificaciones', 'url' => route('notifications.index')],
            'mi-perfil' => ['slug' => 'mi-perfil', 'label' => 'Ver mi perfil público', 'url' => route('users.show', $user->username)],
            'ajustes' => ['slug' => 'ajustes', 'label' => 'Ir a ajustes de cuenta', 'url' => route('profile.show')],
        ];

        if ($user->role === 'MODERATOR') {
            $enlaces['moderacion'] = ['slug' => 'moderacion', 'label' => 'Abrir panel de moderación', 'url' => route('moderation-panel')];
        }

        if ($user->role === 'ADMIN') {
            $enlaces['administracion'] = ['slug' => 'administracion', 'label' => 'Abrir panel de administración', 'url' => route('admin-panel')];
        }

        return $enlaces;
    }

    /**
     * Sugerencias iniciales adaptadas al rol real de quien abre el asistente.
     *
     * @return list<string>
     */
    public static function sugerenciasParaRol(string $role): array
    {
        return match ($role) {
            'ADMIN' => [
                '¿Cómo cambio el rol de un usuario o resuelvo un reporte?',
                '¿Hay algún post donde falten jugadores o busquen rival?',
                '¿Cómo levanto una sanción activa o resuelvo una apelación?',
            ],
            'MODERATOR' => [
                '¿Qué reportes puedo resolver en el panel de moderación?',
                '¿Hay algún post donde falten jugadores de pádel o fútbol?',
                '¿Cómo resuelvo una apelación o aplico una sanción?',
            ],
            default => [
                '¿Cómo veo dónde se juega cerca de mí?',
                '¿Cómo funcionan los puntos, los niveles y las medallas?',
                '¿Qué diferencia hay entre el MVP de la semana y las temporadas?',
            ],
        };
    }

    /**
     * Enlace recomendado en modo falso local cuando la duda es sobre cómo funciona la web.
     *
     * @return array{slug: string, label: string, url: string}|null
     */
    public static function enlaceSugeridoPara(string $pregunta, User $user): ?array
    {
        $plegada = self::plegar($pregunta);
        $permitidos = self::enlacesPermitidos($user);

        return match (true) {
            (str_contains($plegada, 'admin') || str_contains($plegada, 'rol') || str_contains($plegada, 'report') || str_contains($plegada, 'sancion') || str_contains($plegada, 'apelacion') || str_contains($plegada, 'auditoria') || str_contains($plegada, 'actividad del equipo')) && isset($permitidos['administracion']) => $permitidos['administracion'],
            (str_contains($plegada, 'moder') || str_contains($plegada, 'report') || str_contains($plegada, 'sancion') || str_contains($plegada, 'apelacion')) && isset($permitidos['moderacion']) => $permitidos['moderacion'],
            str_contains($plegada, 'provincia') && (bool) preg_match('/\b(cambi|elig|eleg|quit|pon|actualiz|mi provincia|tu provincia)/', $plegada) => $permitidos['ajustes'],
            str_contains($plegada, 'mapa') || str_contains($plegada, 'provincia') || str_contains($plegada, 'cerca de') || str_contains($plegada, 'cercania') || str_contains($plegada, 'donde se juega') => $permitidos['mapa'],
            str_contains($plegada, 'mis posts') => $permitidos['mis-posts'],
            str_contains($plegada, 'temporada') || str_contains($plegada, 'trofeo') => $permitidos['temporadas'],
            str_contains($plegada, 'ranking') || str_contains($plegada, 'clasificacion') || str_contains($plegada, 'punto') || str_contains($plegada, 'nivel') => $permitidos['ranking'],
            str_contains($plegada, 'notificacion') || str_contains($plegada, 'aviso') => $permitidos['notificaciones'],
            str_contains($plegada, 'guardado') || str_contains($plegada, 'marcador') => $permitidos['guardados'],
            str_contains($plegada, 'mensaje') || str_contains($plegada, 'chat') || str_contains($plegada, 'conversacion') || str_contains($plegada, 'bloque') => $permitidos['mensajes'],
            str_contains($plegada, 'contrasena') || str_contains($plegada, 'foto') || str_contains($plegada, '2fa') || str_contains($plegada, 'ajuste') => $permitidos['ajustes'],
            str_contains($plegada, 'medalla') || str_contains($plegada, 'chapita') || str_contains($plegada, 'perfil') || str_contains($plegada, 'cromo') || str_contains($plegada, 'mejor post') || str_contains($plegada, 'mapa de actividad') => $permitidos['mi-perfil'],
            default => $permitidos['inicio'],
        };
    }

    private static function guiaComun(): string
    {
        $niveles = collect(Reputacion::NIVELES)
            ->map(fn (array $n) => "{$n['nombre']} ({$n['minimo']} pts)")
            ->implode(', ');

        return "GUÍA DE LA COMUNIDAD DE SÚBELO:\n"
            ."- Qué es Súbelo: foro deportivo de barrio para compartir crónicas, abrir debates, buscar jugadores para completar equipos y buscar rivales.\n"
            .'- Pestañas del Inicio (/): «Todos» (todas las publicaciones; en página 1 sin filtros enseña el MVP de la semana), «Para ti» (solo con sesión: posts de tus deportes favoritos según tus posts ×'.ParaTi::PESO_POST.', comentarios ×'.ParaTi::PESO_COMENTARIO.' y votos positivos ajenos ×'.ParaTi::PESO_VOTO." y de las personas a las que sigues; si aún tienes poca actividad enseña lo mismo que «Todos» con un aviso), «Cerca de ti» (solo con sesión: lo publicado en tu provincia, nunca por kilómetros; si no tienes provincia elegida te invita a elegirla) y «Siguiendo» (solo con sesión: posts de quienes sigues). En «Para ti», «Cerca de ti» y «Siguiendo» no salen el MVP ni las posiciones del podio.\n"
            ."- Provincia: la eliges de forma opcional al registrarte o en Ajustes de la cuenta (/user/profile, sección «Tu provincia»). Cada post guarda su provincia (por defecto la tuya; obligatoria en «Faltan jugadores» y «Busco rival», opcional en crónicas y debates como «Toda España / sin lugar concreto»). Si te mudas y cambias de provincia, tus posts antiguos se quedan en la provincia donde los publicaste. Solo se guarda la provincia, nunca pueblo ni GPS (el pueblo o la pista van en «Lugar» o en el texto).\n"
            .'- El mapa (/mapa): mapa 3D de España (sin WebGL muestra un mapa plano en SVG). Se entra por comunidad y provincia; cada provincia se colorea según los partidos que buscan gente («Para jugar»: convocatorias con plazas libres y «Busco rival» de los últimos '.Mapa::DIAS_ABIERTO.' días) y también reúne crónicas y debates recientes («Para leer», últimos '.Mapa::DIAS_LEER." días). Tiene filtro por deporte, buscador por provincia/isla/ciudad, botón «Mi provincia», alternativa accesible «Ver lista» y hoja lateral por provincia con pestañas «Para jugar» / «Para leer» y botón «Publicar en {provincia}».\n"
            ."- Tipos de publicación: Crónica (resumen de partido o entreno; tiene «Yo estuve allí» para verificar asistencia), Debate (pregunta para opinar), Faltan jugadores (convocatoria con plazas, fecha/hora, lugar, provincia obligatoria, botón para apuntarse y añadir a Google Calendar o archivo .ics) y Busco rival (reto amistoso, también con provincia obligatoria). Cualquier post puede llevar además una encuesta.\n"
            .'- Comentarios e hilos: en los posts con 2 o más comentarios de primer nivel puedes ordenarlos por Mejores, Recientes o Antiguos (?orden=mejores|recientes|antiguos; el comentario destacado siempre queda primero). Las respuestas se agrupan en hilos de hasta '.Comment::MAX_DEPTH." niveles.\n"
            ."- Reputación y puntos: se gana 1 punto por cada voto recibido de OTRA persona en tus posts o comentarios. Votarte a ti mismo sube el marcador del post pero NO da puntos, nivel, ranking ni medallas.\n"
            ."- Los 5 niveles (por reputación total): {$niveles}. Cada nivel cambia el diseño del cromo en tu perfil público.\n"
            .'- Las 6 medallas del perfil: Primer post (publicar 1 post), Primer voto recibido (1 punto), Manita ('.Reputacion::POSTS_MANITA.' posts), Conversador ('.Reputacion::COMENTARIOS_CONVERSADOR.' comentarios), Juego limpio (no tener ninguna sanción sin levantar) y Convocante (publicar una convocatoria «Faltan jugadores»).'."\n"
            .'- Chapitas del perfil (distintivos neutros, no dan puntos): Racha de N semanas ('.Chapitas::RACHA_MINIMA.'+ semanas seguidas participando), Cronista de [deporte] ('.Chapitas::CRONISTA_MINIMO.'+ posts de ese deporte) y Recién llegado (cuenta con menos de '.Chapitas::RECIEN_LLEGADO_DIAS." días).\n"
            ."- Ranking, Temporadas, MVP y Resumen de la jornada: el MVP de la semana en el inicio es la publicación más votada de los últimos 7 días (sin autovotos); el botón «Resumen de la jornada» del inicio abre una vista rápida con la actividad de la semana y la figura destacada; el Ranking (/ranking) muestra por defecto la temporada mensual en curso (con pestaña «Histórico» para la reputación total acumulada); al cerrar cada mes, el podio gana trofeos de oro, plata y bronce visibles en /temporadas y en el perfil.\n"
            ."- Perfil público (/u/{usuario}): tiene formato de álbum de doble página (página 1: cromo del nivel y las 6 medallas; página 2: escalera de nivel y «Su mejor post»), y debajo los trofeos de temporada, el mapa de actividad de las últimas 26 semanas y las publicaciones del usuario.\n"
            ."- Interacción, tema, atajos y cuenta: puedes ver tus publicaciones en Mis posts (/my-posts), guardar posts en Guardados (/guardados), seguir a otros miembros para ver sus posts en Siguiendo, mencionar con @usuario, revisar avisos en Notificaciones (/notifications), cambiar entre tema claro y oscuro o activar la vista compacta desde los controles de interfaz, abrir la búsqueda rápida con Ctrl+K o / (también busca provincias del mapa por nombre o ciudad como Vigo o Mallorca), ir al mapa con G+E, ir a mensajes con G+C, cambiar de pestaña en Inicio con las teclas 1 a 4, abrir o cerrar este asistente con B y ver o desactivar los atajos de teclado pulsando ?.\n"
            ."- Editar, destacar y borrar lo propio: solo el autor puede editar su post o comentario (nadie más puede editar contenido ajeno; al editar un post aparece «(editado)», y si una convocatoria ya tiene apuntados no se puede cambiar el tipo). Como autor puedes borrar tus propios posts o comentarios y destacar un comentario de primer nivel en tus posts. Desde Ajustes de la cuenta (/user/profile) cambias tu foto, nombre de usuario, correo, contraseña y verificación en dos pasos (2FA).\n"
            ."- Ayudante de crónica: dentro del formulario de crear post (y al editar si el cuerpo está vacío) puedes escribir notas sueltas y generar un borrador en Markdown que revisas antes de publicar.\n"
            ."- Mensajes y chat de convocatoria (/mensajes): puedes enviar mensajes directos en texto plano a otros usuarios desde su perfil o junto al autor en un post (enlazando ese post como contexto), borrar tus propios mensajes, bloquear o desbloquear a alguien (impide nuevos mensajes en ambos sentidos conservando el historial) y reportar un mensaje ajeno (el equipo de moderación verá solo ese mensaje y los dos anteriores). Además, cada convocatoria «Faltan jugadores» tiene un botón «Chat del equipo» exclusivo para el autor y los jugadores apuntados en ese momento (si te bajas, dejas de verlo).\n"
            .'- Reportar y apelar: desde el menú de un post o comentario ajeno (o desde una burbuja de mensaje ajeno) puedes reportarlo (un reporte pendiente por contenido). Si recibes una suspensión temporal activa, puedes leer pero no participar, y puedes apelarla una sola vez desde el aviso amarillo superior (los avisos no se apelan).';
    }

    private static function guiaModerador(): string
    {
        return "GUÍA DEL PANEL DE MODERACIÓN (exclusiva para moderadores):\n"
            ."- Acceso: pulsa «Panel de moderación» en el menú de tu avatar o en el menú móvil (/moderation-panel). Contiene 4 secciones: «Reportes pendientes», «Apelaciones pendientes», «Gestionar usuarios» y «Gestionar posts».\n"
            ."- Alcance exacto: solo puedes actuar sobre usuarios normales de la comunidad (nunca sobre otros moderadores ni administradores) y siempre que tu propia cuenta no esté suspendida.\n"
            ."- Reportes pendientes: solo ves reportes sobre contenido de usuarios normales (posts, comentarios o mensajes). En reportes de mensajes privados nunca puedes abrir la conversación completa: en la cola solo ves el mensaje reportado y los dos anteriores en solo lectura, y al aceptar puedes retirarlo («Mensaje retirado por moderación»). En cada fila puedes pulsar «Pedir opinión» (valoración orientativa sin enviar correos ni nombres reales; nunca resuelve nada sola; no está disponible en mensajes privados), «Rechazar» (cierra sin tocar el contenido) o «Aceptar» (abre el cuadro donde decides si borrar/retirar el contenido y/o aplicar aviso, suspensión temporal o baneo al autor).\n"
            ."- Apelaciones pendientes: solo ves apelaciones de usuarios normales. Puedes pulsar «Aceptar» (levanta la suspensión y deja la sanción como «Levantada» en su historial) o «Rechazar» (mantiene la suspensión sin permitir otra apelación), con nota opcional. Por imparcialidad, NO puedes resolver la apelación de una sanción que impusiste tú: debe resolverla otra persona.\n"
            ."- Gestionar usuarios: en la fila de un usuario normal puedes consultar su historial de sanciones y aplicar una sanción (aviso, suspensión temporal o baneo).\n"
            ."- Borrar posts o comentarios: en «Gestionar posts» o desde el propio hilo puedes borrar posts o comentarios de usuarios normales (no puedes editar contenido ajeno).\n"
            .'- Lo que NO corresponde a moderación: no puedes cambiar roles, no puedes borrar cuentas de usuario, no puedes levantar sanciones activas directamente desde el historial (solo aceptando una apelación pendiente que no hayas impuesto tú) ni actuar sobre otros moderadores o administradores.';
    }

    private static function guiaAdmin(): string
    {
        return "GUÍA DEL PANEL DE ADMINISTRACIÓN (exclusiva para administradores):\n"
            ."- Acceso único: pulsa «Panel de administración» en el menú de tu avatar (/admin-panel). Todo lo gestionas desde ahí, en 5 secciones: «Reportes pendientes», «Apelaciones pendientes», «Gestionar usuarios», «Gestionar posts» y «Registro» (auditoría de acciones y resumen «Actividad del equipo»).\n"
            ."- Reportes pendientes: ves y resuelves todos los reportes pendientes (incluidos los de moderadores, sobre posts, comentarios o mensajes). En reportes de mensajes privados nunca puedes abrir la conversación completa: en la cola solo ves el mensaje reportado y los dos anteriores en solo lectura, y al aceptar puedes retirarlo («Mensaje retirado por moderación»). En cada fila puedes pulsar «Pedir opinión» (valoración orientativa sin enviar correos ni nombres reales; nunca resuelve nada sola; no está disponible en mensajes privados), «Rechazar» (cierra sin cambios) o «Aceptar» (abre el cuadro para elegir si borrar/retirar el contenido y/o aplicar aviso, suspensión temporal o baneo al autor).\n"
            ."- Apelaciones pendientes: ves y resuelves todas las apelaciones pendientes con «Aceptar» (levanta la suspensión y la marca «Levantada» en el historial) o «Rechazar» (la mantiene sin otra apelación), con nota opcional. Por imparcialidad, si la sanción la pusiste tú debe resolverla otro administrador activo (salvo que seas el único administrador activo).\n"
            ."- Cambiar roles en «Gestionar usuarios»: busca al usuario en la tabla y cambia el desplegable de su columna «Rol» (se guarda al instante). Por seguridad, no puedes cambiar tu propio rol ni quitar el rol al último administrador.\n"
            ."- Sancionar, ver historial y levantar sanciones en «Gestionar usuarios»: abre el historial de sanciones de cualquier usuario para consultarlo o revocar antes de tiempo una suspensión o baneo en vigor (los avisos no se revocan), o usa el botón de sancionar (aviso, suspensión o baneo; nunca a ti mismo ni al último administrador).\n"
            ."- Eliminar cuentas en «Gestionar usuarios»: pulsa el botón de borrar usuario en la fila correspondiente (nunca a ti mismo ni al último administrador).\n"
            .'- Borrar posts o comentarios: desde «Gestionar posts» o desde el propio hilo puedes borrar cualquier post o comentario (nadie puede editar contenido ajeno).';
    }

    private static function contieneTermino(string $texto, string $termino): bool
    {
        return (bool) preg_match('/(?<![\p{L}\p{N}])'.preg_quote($termino, '/').'(?![\p{L}\p{N}])/u', $texto);
    }

    private static function plegar(string $texto): string
    {
        return strtr(mb_strtolower($texto, 'UTF-8'), [
            'á' => 'a', 'à' => 'a', 'ä' => 'a', 'â' => 'a',
            'é' => 'e', 'è' => 'e', 'ë' => 'e', 'ê' => 'e',
            'í' => 'i', 'ì' => 'i', 'ï' => 'i', 'î' => 'i',
            'ó' => 'o', 'ò' => 'o', 'ö' => 'o', 'ô' => 'o',
            'ú' => 'u', 'ù' => 'u', 'ü' => 'u', 'û' => 'u',
            'ñ' => 'n',
        ]);
    }
}
