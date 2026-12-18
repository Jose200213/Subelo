<?php

namespace App\Support\Demo;

use App\Models\Post;
use App\Support\Limpieza;
use Illuminate\Support\Facades\DB;

/**
 * Limpia comentarios artificiales o repetidos en cuentas de demo
 * (`@subelo.test`, `@aficion.test`, `@cantera.test`, `@liga.test`, `@ciudades.test`).
 *
 * - Si el comentario sobrante no tiene respuestas ni reportes, se elimina (junto a sus votos).
 * - Si tiene respuestas o reportes, se sustituye por una frase completa y natural coherente
 *   con el deporte y el tipo de post, nunca uniendo fragmentos al azar.
 * - No toca cuentas reales ni comentarios ya únicos; es determinista e idempotente.
 */
final class VariadorComentarios
{
    /** @var list<string> */
    public const DOMINIOS_DEMO = [
        'subelo.test',
        'aficion.test',
        'cantera.test',
        'liga.test',
        'ciudades.test',
    ];

    public const LARGO_MINIMO = 30;

    public const MAX_REP_LARGO = 1;

    public const MAX_REP_CORTO = 2;

    // Prefijos de la primera versión (unía 3 frases al azar) para limpiar bases ya sembradas
    private const PREFIJOS_ANTIGUOS = [
        'Si todavía queda sitio libre, contad conmigo para completar el grupo.',
        'Buena hora para montar el partido sin andar corriendo después del trabajo.',
        'A mí ese horario me cuadra genial y además conozco bien esas pistas.',
        'Justo buscaba un plan así para no quedarme sin jugar esta semana.',
        'Pinta muy bien la convocatoria, sobre todo si el nivel es parecido.',
        'Llego cinco minutos antes para calentar con calma y repartir equipos.',
        'Si hace falta llevar petos o material extra avisad por aquí sin problema.',
        'Me apunto en mente para la próxima si esta vez ya se llena rápido.',
        'Qué bien organizado todo con la hora y el sitio claros desde el principio.',
        'Con gente puntual así da gusto quedar, que luego siempre se pierde un cuarto de hora.',
        'Si alguien viene desde el centro podemos compartir coche hasta la instalación.',
        'Ojalá aguante el tiempo seco porque el plan para ese día es inmejorable.',
        'Nosotros tenemos un grupo majo de nivel medio y nos encajaría el reto.',
        'Qué buena propuesta para salir de los mismos partidos de cada semana.',
        'Si os cuadra entre semana a última hora podemos cuadrar campo rápido.',
        'En nuestro equipo solemos juntarnos seis o siete fijos y buscamos rival limpio.',
        'Me guardo el hilo para comentarlo hoy en el grupo del equipo.',
        'A nosotros nos viene mejor jugar por la mañana, pero si hay luz nos adaptamos.',
        'Mientras haya buen rollo y nadie venga a repartir leña, contad con nosotros.',
        'Podemos probar un amistoso de ida y vuelta y repartir el alquiler de la pista.',
        'Nuestro nivel es de liga municipal tranquila, justo para competir sin agobios.',
        'Hace semanas que queríamos probar contra gente nueva de la zona.',
        'Si cerráis día antes del jueves os confirmamos asistencia en el mismo rato.',
        'Muy buena iniciativa, así se mueve un poco más el deporte de barrio.',
        'En nuestro grupo le dimos muchas vueltas a esto y al final ganó el sentido común.',
        'Depende bastante de si la gente viene a competir en serio o a desconectar un rato.',
        'Yo antes pensaba justo lo contrario, pero tras varias temporadas cambié de idea.',
        'Lo que mejor nos ha funcionado es dejar la norma hablada antes de empezar.',
        'Aquí no hay una única verdad: según el nivel del grupo funciona mejor una cosa u otra.',
        'Cuando se juntan perfiles tan distintos conviene buscar un punto intermedio cómodo.',
        'Por experiencia propia, improvisar sobre la marcha acaba generando roces evitables.',
        'Coincido a medias, aunque entiendo perfectamente por qué la mayoría prefiere lo otro.',
        'En los torneos de barrio suele pesar más el ambiente que el reglamento estricto.',
        'Llevamos dos años aplicándolo tal cual y nadie ha pedido volver al sistema anterior.',
        'Me parece un debate necesario porque casi todos los clubes acaban chocando con esto.',
        'Si todos ceden un poco el primer día, luego las jornadas van rodadas.',
        'Al principio cuesta convencer a los más veteranos, pero cuando lo prueban se nota.',
        'Yo miraría primero cuánta gente fija responde cada semana antes de fijar regla.',
        'Lo importante es que no se pierdan veinte minutos discutiendo cada vez que pasa.',
        'Se nota por cómo lo cuentas que fue uno de esos partidos que enganchan hasta el final.',
        'Qué mérito sacar adelante la jornada con tanto ritmo en la segunda mitad.',
        'Da gusto leer crónicas con tantos detalles de cómo se movió el marcador.',
        'Estuve siguiendo el ambiente desde fuera y la tensión del cierre se palpaba.',
        'Ese tipo de remontadas te dejan una sensación buenísima toda la semana.',
        'Gran trabajo de equipo, especialmente cuando tocó aguantar el bajón físico.',
        'Se agradece una crónica honesta que también cuenta dónde costó más entrar.',
        'Menudo ritmo metisteis desde el arranque, así es difícil que el rival respire.',
        'Qué bien sienta sumar minutos así después de unas semanas más irregulares.',
        'Buenísimo resumen, casi parece que hubiéramos estado en la banda viéndolo.',
        'El tramo decisivo estuvo apretadísimo y ahí se notó quién tenía más piernas.',
        'A veces un partido sufrido vale el doble que ganar fácil por la confianza que da.',
        'Gran crónica; da ganas de ponerse las zapatillas y bajar hoy mismo a entrenar.',
        'Qué lectura tan fina del encuentro, se ve que conocéis bien al rival.',
        'Con esa regularidad vais a llegar muy enteros al tramo fuerte de la temporada.',
    ];

    /**
     * @return array{revisados: int, eliminados: int, sustituidos: int}
     */
    public static function ejecutar(): array
    {
        $filas = DB::table('comments')
            ->join('users', 'users.id', '=', 'comments.user_id')
            ->join('posts', 'posts.post_id', '=', 'comments.post_id')
            ->leftJoin('categories', 'categories.category_id', '=', 'posts.category_id')
            ->leftJoin('comments as padre', 'padre.comment_id', '=', 'comments.parent_id')
            ->leftJoin('users as autor_padre', 'autor_padre.id', '=', 'padre.user_id')
            ->where(function ($q) {
                foreach (self::DOMINIOS_DEMO as $dominio) {
                    $q->orWhere('users.email', 'like', '%@'.$dominio);
                }
            })
            ->orderBy('comments.comment_id')
            ->get([
                'comments.comment_id',
                'comments.post_id',
                'comments.user_id',
                'comments.parent_id',
                'comments.content',
                'posts.kind as post_kind',
                'categories.name as category_name',
                'autor_padre.username as parent_username',
                'padre.user_id as parent_user_id',
            ]);

        if ($filas->isEmpty()) {
            return ['revisados' => 0, 'eliminados' => 0, 'sustituidos' => 0];
        }

        $idsConRespuestas = array_flip(
            DB::table('comments')
                ->whereNotNull('parent_id')
                ->distinct()
                ->pluck('parent_id')
                ->map(fn ($id) => (int) $id)
                ->all()
        );

        $idsReportados = array_flip(
            DB::table('reports')
                ->where('reportable_type', 'COMMENT')
                ->distinct()
                ->pluck('reportable_id')
                ->map(fn ($id) => (int) $id)
                ->all()
        );

        $usados = [];
        $aEliminar = [];
        $aSustituir = [];

        foreach ($filas as $fila) {
            $id = (int) $fila->comment_id;
            $texto = (string) $fila->content;
            $esPegado = self::esComentarioPegado($texto);
            $clave = self::normalizar($texto);
            $len = mb_strlen($clave);
            $limite = $len >= self::LARGO_MINIMO ? self::MAX_REP_LARGO : self::MAX_REP_CORTO;

            $sobraPorRepeticion = ! $esPegado && (($usados[$clave] ?? 0) + 1) > $limite;

            if (! $esPegado && ! $sobraPorRepeticion) {
                $usados[$clave] = ($usados[$clave] ?? 0) + 1;

                continue;
            }

            if (isset($idsConRespuestas[$id]) || isset($idsReportados[$id])) {
                $aSustituir[] = $fila;
            } else {
                $aEliminar[] = $id;
            }
        }

        if ($aEliminar === [] && $aSustituir === []) {
            return ['revisados' => $filas->count(), 'eliminados' => 0, 'sustituidos' => 0];
        }

        DB::transaction(function () use ($aEliminar, $aSustituir, &$usados) {
            if ($aEliminar !== []) {
                // Limpieza en bloque de votos, menciones, reportes y avisos ligados a los comentarios borrados
                Limpieza::contenido([], $aEliminar);
                DB::table('comments')->whereIn('comment_id', $aEliminar)->delete();
            }

            foreach ($aSustituir as $indice => $fila) {
                $nuevo = self::elegirFraseNatural($fila, $indice, $usados);
                $usados[self::normalizar($nuevo)] = ($usados[self::normalizar($nuevo)] ?? 0) + 1;

                DB::table('comments')
                    ->where('comment_id', $fila->comment_id)
                    ->update(['content' => $nuevo]);
            }
        });

        return [
            'revisados' => $filas->count(),
            'eliminados' => count($aEliminar),
            'sustituidos' => count($aSustituir),
        ];
    }

    /**
     * Comprueba repeticiones y restos de comentarios pegados en cuentas de demo.
     *
     * @return array{total: int, distintos: int, pegados: int, exceso_largos: int, exceso_cortos: int}
     */
    public static function diagnosticar(): array
    {
        $textos = DB::table('comments')
            ->join('users', 'users.id', '=', 'comments.user_id')
            ->where(function ($q) {
                foreach (self::DOMINIOS_DEMO as $dominio) {
                    $q->orWhere('users.email', 'like', '%@'.$dominio);
                }
            })
            ->pluck('comments.content');

        $conteos = [];
        $pegados = 0;
        foreach ($textos as $texto) {
            $cadena = (string) $texto;
            if (self::esComentarioPegado($cadena)) {
                $pegados++;
            }
            $clave = self::normalizar($cadena);
            $conteos[$clave] = ($conteos[$clave] ?? 0) + 1;
        }

        $excesoLargos = 0;
        $excesoCortos = 0;
        foreach ($conteos as $clave => $n) {
            if (mb_strlen($clave) >= self::LARGO_MINIMO && $n > self::MAX_REP_LARGO) {
                $excesoLargos += $n - self::MAX_REP_LARGO;
            } elseif (mb_strlen($clave) < self::LARGO_MINIMO && $n > self::MAX_REP_CORTO) {
                $excesoCortos += $n - self::MAX_REP_CORTO;
            }
        }

        return [
            'total' => $textos->count(),
            'distintos' => count($conteos),
            'pegados' => $pegados,
            'exceso_largos' => $excesoLargos,
            'exceso_cortos' => $excesoCortos,
        ];
    }

    public static function esComentarioPegado(string $texto): bool
    {
        $sinMencion = (string) preg_replace('/^@[a-zA-Z0-9_-]+\s+/', '', trim($texto));
        foreach (self::PREFIJOS_ANTIGUOS as $prefijo) {
            if (str_starts_with($sinMencion, $prefijo) && mb_strlen($sinMencion) > mb_strlen($prefijo) + 20) {
                return true;
            }
        }

        return false;
    }

    private static function normalizar(string $texto): string
    {
        return mb_strtolower(trim($texto));
    }

    /**
     * Escoge una única frase completa y natural para un comentario que tiene respuestas
     * o reportes (y por tanto no conviene eliminar).
     *
     * @param  array<string, int>  $usados
     */
    private static function elegirFraseNatural(object $fila, int $indice, array $usados): string
    {
        $deporte = mb_strtolower((string) ($fila->category_name ?? ''));
        $tipo = (string) ($fila->post_kind ?? Post::DEFAULT_KIND);

        $mencion = ($fila->parent_id !== null && $fila->parent_username && (int) $fila->parent_user_id !== (int) $fila->user_id)
            ? '@'.$fila->parent_username.' '
            : '';

        $candidatas = self::frasesCompletas($tipo, $deporte);
        $inicio = abs(crc32($fila->comment_id.'|'.$fila->post_id.'|'.$indice)) % count($candidatas);

        for ($i = 0; $i < count($candidatas); $i++) {
            $frase = trim($mencion.$candidatas[($inicio + $i) % count($candidatas)]);
            if (! isset($usados[self::normalizar($frase)])) {
                return $frase;
            }
        }

        // Respaldo solo si hubiera más hilos padres simultáneos que frases en el banco
        $fallback = $candidatas[$inicio];

        return trim($mencion.$fallback);
    }

    /**
     * Frases completas escritas de una pieza (sin unir fragmentos al azar).
     *
     * @return list<string>
     */
    private static function frasesCompletas(string $tipo, string $deporte): array
    {
        if ($tipo === Post::KIND_SIGNUPS) {
            return [
                'Si queda un hueco de última hora, contad conmigo para completar.',
                'Buena hora para echar un rato después del trabajo sin prisas.',
                '¿El nivel es más bien intermedio o entra gente que acaba de empezar?',
                'Yo llevo un par de balones extra por si los de la pista están flojos.',
                'Llego diez minutos antes para calentar un poco y repartir equipos.',
                'Qué gusto ver convocatorias con la hora y el sitio cerrados desde el lunes.',
                'Esta semana me pillas fuera, pero si repetís la siguiente me apunto fijo.',
                'Si alguien viene desde la estación podemos bajar juntos en coche.',
                'Con gente puntual así da gusto quedar y aprovechar la hora entera.',
                'Ojalá aguante el tiempo sin lluvia, que la pista al aire libre patina enseguida.',
                'Me guardo la fecha en el calendario, que siempre acabo mirando tarde.',
                '¿Lleváis petos o quedamos en camiseta clara y oscura para distinguirnos?',
                'En esas pistas la luz aguanta bien hasta última hora, buen sitio.',
                'Si se cae alguien el mismo día avisad por el chat del equipo.',
                'Apuntado queda; a ver si sale un partido igualado hasta el final.',
            ];
        }

        if ($tipo === Post::KIND_RIVAL) {
            return [
                'Nosotros solemos juntarnos seis o siete los jueves, podemos cuadrar amistoso.',
                'Qué buena idea para salir un poco de jugar siempre entre los mismos.',
                'Nuestro nivel es de liga municipal tranquila, si buscáis buen rollo encajamos.',
                'Si os viene bien entre semana a las ocho reservamos pista a medias.',
                'Lo paso hoy por el grupo del equipo y te confirmo antes del miércoles.',
                'Mientras sea un partido limpio y sin malos gestos, contad con nosotros.',
                'Podemos probar una ida en vuestra pista y la vuelta en la nuestra.',
                'A nosotros nos encaja mejor sábado por la mañana, ¿os cuadraría?',
                'Hace semanas que queríamos probar contra gente nueva de la zona.',
                'Te escribo por mensaje directo en cuanto sepa cuántos confirmamos.',
                'Muy buena iniciativa, así se mueve más el deporte por el barrio.',
                'Si buscáis ritmo serio pero ambiente relajado, somos vuestro equipo.',
            ];
        }

        if ($tipo === 'debate') {
            return [
                'En nuestro grupo probamos los dos sistemas y al final nos quedamos con el más sencillo.',
                'Depende mucho de si la gente viene a competir en serio o a desconectar una hora.',
                'Yo antes pensaba distinto, pero tras un par de temporadas cambié de opinión.',
                'Lo que mejor evita roces es dejar las normas habladas el primer día.',
                'En ligas de barrio suele pesar más mantener el buen ambiente que el reglamento estricto.',
                'Cuando hay tanta diferencia de nivel conviene buscar un término medio cómodo para todos.',
                'Llevamos dos cursos aplicándolo así y nadie ha pedido volver atrás.',
                'Improvisar sobre la marcha siempre acaba costando veinte minutos de discusión.',
                'Coincido en la base, aunque entiendo perfectamente la postura contraria.',
                'A nosotros nos funcionó hacer una prueba de un mes y votar después entre todos.',
                'Al principio cuesta convencer a los veteranos, pero cuando lo ven en pista se animan.',
                'Lo clave es que nadie se quede sin jugar por culpa de una norma mal planteada.',
                'Totalmente de acuerdo; en cuanto se deja claro el criterio se acaba el mal rollo.',
                'Yo miraría primero cuánta gente fija responde cada semana antes de cambiar nada.',
                'Buen melón abierto, porque casi todos los clubes acaban pasando por este debate.',
                'Con respeto y avisando con tiempo, cualquiera de las dos opciones sale bien.',
                'En mi club lo solucionamos rotando cada jornada y no ha habido ni una queja.',
                'A mí me convence más la segunda opción cuando hay poco tiempo de pista.',
                'Pasa exactamente lo mismo en nuestro polideportivo todas las temporadas.',
                'Si el grupo es estable funciona genial; con gente nueva cada día es más complicado.',
                'Ojalá hubiera más sentido común en esto, nos ahorraríamos muchos enfados tontos.',
                'En partidos amistosos prefiero fluidez antes que parar el juego cada dos minutos.',
                'Nosotros pusimos un límite de cortesía de diez minutos y mano de santo.',
                'Al final lo que marca la diferencia es la actitud de quien organiza el grupo.',
                'Aquí hay argumentos sólidos por ambos lados, depende del tipo de pista y horario.',
            ];
        }

        $generales = [
            'Se nota que lo disfrutasteis hasta el último minuto, qué buena crónica.',
            'Da gusto leer resúmenes tan bien contados, casi parecía que estaba en la banda.',
            'Sacar adelante un partido tan trabado da una confianza enorme para la semana siguiente.',
            'Menudo mérito remontar así cuando ya pesaban las piernas en el tramo final.',
            'Se agradece que cuentes también los momentos en los que tocó sufrir.',
            'Con esa actitud de equipo vais a dar guerra en lo que queda de temporada.',
            'Qué ambiente tan sano se respira en vuestro grupo, enhorabuena.',
            'A veces un partido peleado hasta el final enseña más que ganar cómodo.',
            'Gran lectura del encuentro; se nota que ya conocéis bien al rival.',
            'Me dan ganas de calzarme las zapatillas y bajar hoy mismo a entrenar.',
            'Qué buen ritmo desde el arranque, así cuesta muchísimo que el rival se meta.',
            'Ya contaréis qué tal se da la vuelta, que pinta igual de apretada.',
            'El trabajo entre semana siempre acaba saliendo en los últimos diez minutos.',
            'Enhorabuena a todo el vestuario por no bajar los brazos ni un segundo.',
            'Este tipo de tardes son las que hacen que merezca la pena madrugar el domingo.',
        ];

        $porDeporte = match (true) {
            str_contains($deporte, 'fútbol') => [
                'Aguantar con líneas juntas los últimos quince minutos tiene muchísimo mérito.',
                'En campos así el balón parado decide más de la mitad de los partidos igualados.',
                'Cuando el portero saca con criterio en corto se nota un mundo la tranquilidad atrás.',
                'Qué importante acertar en el último pase para no llegar sufriendo al descuento.',
                'Presionar tan arriba con el césped rápido exige un despliegue físico tremendo.',
                'Un empate peleado fuera de casa sabe casi a victoria en estas ligas.',
            ],
            str_contains($deporte, 'baloncesto') => [
                'Cerrar el rebote defensivo en el último cuarto os dio medio partido.',
                'Cuando el balón circula tan rápido por fuera acaban entrando hasta los tiros punteados.',
                'Rotar bien el banquillo se nota una barbaridad en los cinco minutos finales.',
                'Meter los tiros libres con el marcador apretado es lo que separa ganar de sufrir.',
                'Alternar individual con zona suele descolocar al rival justo cuando viene lanzado.',
                'Correr el contraataque tras robo os dio puntos muy valiosos sin desgaste.',
            ],
            str_contains($deporte, 'pádel') || str_contains($deporte, 'tenis') => [
                'Ganar la red con globos altos desgasta muchísimo a la pareja rival.',
                'Mantener la calma en el tie-break pesa casi más que el golpe ganador.',
                'Meter un buen porcentaje de primeros saques te quita media presión en cada juego.',
                'En pistas rápidas leer bien la salida de pared ahorra carreras imposibles.',
                'Paciencia desde el fondo y pocos errores no forzados casi siempre dan el set.',
                'Cambiar de ritmo cuando el rival viene embalado es mano de santo.',
            ],
            str_contains($deporte, 'running') => [
                'Regular los primeros kilómetros sin cebarse en la salida es la clave para disfrutarla.',
                'Correr en grupeta hace que el tramo duro se pase sin mirar el reloj.',
                'Se nota muchísimo el trabajo de fuerza de piernas cuando llegan los repechos.',
                'Clavar el ritmo objetivo en el último tercio deja una sensación inmejorable.',
                'Qué bien sienta llegar entero a meta después de semanas cuidando el descanso.',
                'Ese punto de avituallamiento en mitad del circuito salva muchas carreras.',
            ],
            default => [
                'Hablarse bien en defensa y no perder la concentración marca la diferencia.',
                'Llegar enchufados desde el primer punto ahorra remontadas muy cuesta arriba.',
                'Reducir errores no forzados vale oro cuando el marcador va punto a punto.',
                'Tener banquillo largo os permitió mantener la chispa hasta el cierre.',
                'Qué buena coordinación en las transiciones rápidas durante todo el partido.',
                'Gran constancia del grupo, se nota que lleváis tiempo entrenando juntos.',
            ],
        };

        return [...$porDeporte, ...$generales];
    }
}
