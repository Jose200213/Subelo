<?php

namespace App\Support\Asistente;

use App\Models\Post;
use App\Support\Markdown;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Busca en la base de datos las publicaciones más relevantes para una pregunta del usuario.
 *
 * Sin librerías externas: detecta intención en lenguaje natural (tipo de post como «faltan
 * jugadores», «busco rival», «debate», «crónica», «encuesta», y deporte), además de palabras
 * clave con LIKE escapado, todo en una sola consulta con relaciones precargadas (sin N+1).
 */
class BuscarFuentesForo
{
    public const MAX_FUENTES = 6;

    private const MAX_CANDIDATOS = 24;

    private const MAX_TERMINOS = 8;

    public const MAX_EXTRACTO = 450;

    // Pistas de tipo de post en lenguaje natural (sin tildes, se comparan plegadas)
    private const PISTAS_TIPO = [
        'faltan-jugadores' => ['faltan', 'jugadores', 'jugador', 'plaza', 'plazas', 'convocatoria', 'convocatorias', 'hueco', 'huecos', 'apuntarse', 'apuntarme', 'completar'],
        'busco-rival' => ['rival', 'rivales', 'reto', 'retos', 'amistoso', 'amistosos', 'contrincante', 'contrincantes'],
        'debate' => ['debate', 'debates', 'opinan', 'opinion', 'opiniones', 'discusion'],
        'cronica' => ['cronica', 'cronicas', 'remontada', 'remontadas', 'marcador', 'resultado', 'resultados'],
    ];

    private const PISTAS_ENCUESTA = ['encuesta', 'encuestas', 'votacion', 'votaciones'];

    private const PISTAS_BUSQUEDA_FORO = [
        'post', 'posts', 'publicacion', 'publicaciones', 'hilo', 'hilos',
        'partido', 'partidos', 'torneo', 'torneos', 'liga', 'ligas',
        'pachanga', 'pachangas', 'quedada', 'quedadas', 'entreno', 'entrenos',
        'pista', 'pistas', 'cancha', 'canchas',
    ];

    // Deportes habituales → variante canónica para buscar aunque el usuario escriba sin tilde o con sinónimo
    private const SINONIMOS_DEPORTE = [
        'futbol' => 'fútbol',
        'baloncesto' => 'baloncesto',
        'basket' => 'baloncesto',
        'basquet' => 'baloncesto',
        'padel' => 'pádel',
        'tenis' => 'tenis',
        'voleibol' => 'voleibol',
        'voley' => 'voleibol',
        'running' => 'running',
        'correr' => 'running',
        'ciclismo' => 'ciclismo',
        'bici' => 'ciclismo',
        'bicicleta' => 'ciclismo',
        'balonmano' => 'balonmano',
        'natacion' => 'natación',
        'piscina' => 'natación',
        'escalada' => 'escalada',
        'rocodromo' => 'escalada',
    ];

    private const VACIAS = [
        'que', 'como', 'cuando', 'donde', 'quien', 'quienes', 'cual', 'cuales', 'cuanto', 'cuantos',
        'para', 'por', 'con', 'sin', 'sobre', 'entre', 'hacia', 'desde', 'hasta', 'contra',
        'los', 'las', 'unos', 'unas', 'uno', 'una', 'del', 'este', 'esta', 'estos', 'estas',
        'eso', 'esa', 'esos', 'esas', 'aqui', 'alli', 'alla', 'todo', 'toda', 'todos', 'todas',
        'hay', 'son', 'fue', 'fueron', 'ser', 'estan', 'tiene', 'tienen', 'tengo', 'puede',
        'pueden', 'puedo', 'hacer', 'hace', 'hacen', 'hecho', 'sido', 'mas', 'menos', 'muy', 'pero',
        'porque', 'tambien', 'solo', 'ahora', 'hoy', 'ayer', 'algo', 'algun', 'alguna', 'algunos',
        'algunas', 'nadie', 'nada', 'otro', 'otra', 'otros', 'otras', 'mismo', 'misma', 'mis',
        'tus', 'sus', 'nuestro', 'nuestra', 'vuestro', 'vuestra', 'quiero', 'saber', 'dime', 'dame',
        'ensename', 'muestrame', 'busca', 'busco', 'buscan', 'busque', 'busquen', 'hola', 'buenas',
        'gracias', 'porfa', 'favor', 'foro', 'subelo', 'post', 'posts', 'publicacion', 'publicaciones',
        'gente', 'alguien', 'habla', 'hablan', 'dicen', 'comenta', 'comentan', 'reciente', 'recientes',
        'ultimo', 'ultima', 'ultimos', 'ultimas', 'nuevo', 'nueva', 'pasado', 'pasada', 'semana',
        'mes', 'ano', 'dia', 'dias', 'web', 'abierta', 'abiertas', 'abierto', 'abiertos', 'cinco',
        'tres', 'dos', 'cuatro', 'alguno', 'alguna', 'pida', 'pidan', 'pide',
    ];

    /**
     * @return Collection<int, Post>
     */
    public function buscar(string $pregunta): Collection
    {
        $terminos = $this->terminos($pregunta);
        $tipos = $this->detectarTipos($pregunta);
        $deportes = $this->detectarDeportes($pregunta);
        $pideEncuesta = $this->detectarEncuesta($pregunta);

        if ($terminos === [] && $tipos === [] && $deportes === [] && ! $pideEncuesta) {
            return collect();
        }

        $patrones = [];
        foreach (array_merge($terminos, $deportes) as $termino) {
            foreach ($this->variantes($termino) as $variante) {
                $patrones[] = '%'.$this->escaparLike($variante).'%';
            }
        }
        $patrones = array_values(array_unique($patrones));

        $candidatos = Post::query()
            ->with(['category', 'user:id,username'])
            ->where(function (Builder $query) use ($patrones, $tipos, $pideEncuesta) {
                foreach ($patrones as $patron) {
                    $query->orWhereRaw("posts.title LIKE ? ESCAPE '!'", [$patron])
                        ->orWhereRaw("posts.content LIKE ? ESCAPE '!'", [$patron])
                        ->orWhereHas('category', fn (Builder $c) => $c->whereRaw("categories.name LIKE ? ESCAPE '!'", [$patron]));
                }

                if ($tipos !== []) {
                    $query->orWhereIn('posts.kind', $tipos);
                }

                if ($pideEncuesta) {
                    $query->orWhereHas('poll');
                }
            })
            ->orderByDesc('creation_date')
            ->limit(self::MAX_CANDIDATOS)
            ->get();

        if ($candidatos->isEmpty()) {
            return collect();
        }

        $plegados = array_values(array_unique(array_map([$this, 'plegar'], $terminos)));
        $deportesPlegados = array_values(array_unique(array_map([$this, 'plegar'], $deportes)));

        return $candidatos
            ->map(fn (Post $post) => [
                'post' => $post,
                'puntos' => $this->puntuar($post, $plegados, $tipos, $deportesPlegados),
            ])
            ->filter(fn (array $fila) => $fila['puntos'] > 0)
            ->sort(function (array $a, array $b) {
                if ($a['puntos'] !== $b['puntos']) {
                    return $b['puntos'] <=> $a['puntos'];
                }

                return ($b['post']->creation_date?->getTimestamp() ?? 0) <=> ($a['post']->creation_date?->getTimestamp() ?? 0);
            })
            ->take(self::MAX_FUENTES)
            ->pluck('post')
            ->values();
    }

    public static function extracto(Post $post): string
    {
        return Markdown::excerpt($post->content, self::MAX_EXTRACTO, true);
    }

    /**
     * Indica si la pregunta pide claramente buscar publicaciones o actividad deportiva del foro
     * (por deporte, tipo de post, encuesta o términos de publicación).
     */
    public function pareceBusquedaForo(string $pregunta): bool
    {
        return $this->detectarTipos($pregunta) !== []
            || $this->detectarDeportes($pregunta) !== []
            || $this->detectarEncuesta($pregunta)
            || array_intersect($this->palabrasPlegadas($pregunta), self::PISTAS_BUSQUEDA_FORO) !== [];
    }

    /**
     * @return list<string>
     */
    public function terminos(string $pregunta): array
    {
        $minusculas = mb_strtolower($pregunta, 'UTF-8');

        if (! preg_match_all('/[\p{L}\p{N}]+/u', $minusculas, $coincidencias)) {
            return [];
        }

        $resultado = [];
        $vistos = [];

        foreach ($coincidencias[0] as $palabra) {
            $plegada = $this->plegar($palabra);
            $longitud = mb_strlen($plegada, 'UTF-8');

            if ($longitud < 3 && ! ($longitud === 2 && preg_match('/\d/', $plegada))) {
                continue;
            }

            if (in_array($plegada, self::VACIAS, true) || isset($vistos[$plegada])) {
                continue;
            }

            $vistos[$plegada] = true;
            $resultado[] = $palabra;

            if (count($resultado) >= self::MAX_TERMINOS) {
                break;
            }
        }

        return $resultado;
    }

    /**
     * @return list<string>
     */
    private function detectarTipos(string $pregunta): array
    {
        $palabras = $this->palabrasPlegadas($pregunta);
        $detectados = [];

        foreach (self::PISTAS_TIPO as $kind => $pistas) {
            if (array_intersect($palabras, $pistas) !== []) {
                $detectados[] = $kind;
            }
        }

        return $detectados;
    }

    /**
     * @return list<string>
     */
    private function detectarDeportes(string $pregunta): array
    {
        $palabras = $this->palabrasPlegadas($pregunta);
        $deportes = [];

        foreach ($palabras as $palabra) {
            if (isset(self::SINONIMOS_DEPORTE[$palabra])) {
                $deportes[] = self::SINONIMOS_DEPORTE[$palabra];
            }
        }

        return array_values(array_unique($deportes));
    }

    private function detectarEncuesta(string $pregunta): bool
    {
        return array_intersect($this->palabrasPlegadas($pregunta), self::PISTAS_ENCUESTA) !== [];
    }

    /**
     * @param  list<string>  $terminosPlegados
     * @param  list<string>  $tipos
     * @param  list<string>  $deportesPlegados
     */
    private function puntuar(Post $post, array $terminosPlegados, array $tipos, array $deportesPlegados): int
    {
        $titulo = $this->plegar((string) $post->title);
        $categoria = $this->plegar((string) ($post->category?->name ?? ''));
        $cuerpo = $this->plegar((string) $post->content);

        $puntos = 0;

        $encajaTipo = $tipos !== [] && in_array($post->kind, $tipos, true);
        if ($encajaTipo) {
            $puntos += 6;
        }

        $encajaDeporte = false;
        foreach ($deportesPlegados as $deporte) {
            if ($categoria !== '' && str_contains($categoria, $deporte)) {
                $puntos += 7;
                $encajaDeporte = true;
            }
        }

        // Si el usuario pidió tipo + deporte a la vez (ej. «faltan jugadores en pádel»), prima esa coincidencia exacta
        if ($encajaTipo && $encajaDeporte) {
            $puntos += 6;
        }

        foreach ($terminosPlegados as $termino) {
            if ($titulo !== '' && str_contains($titulo, $termino)) {
                $puntos += 4;
            }
            if ($categoria !== '' && str_contains($categoria, $termino)) {
                $puntos += 3;
            }
            if ($cuerpo !== '' && str_contains($cuerpo, $termino)) {
                $puntos += 2;
            }
        }

        return $puntos;
    }

    /**
     * @return list<string>
     */
    private function palabrasPlegadas(string $texto): array
    {
        if (! preg_match_all('/[\p{L}\p{N}]+/u', $this->plegar($texto), $m)) {
            return [];
        }

        return array_values(array_unique($m[0]));
    }

    /**
     * @return list<string>
     */
    private function variantes(string $termino): array
    {
        $plegado = $this->plegar($termino);
        $variantes = [$termino];

        if ($plegado !== $termino) {
            $variantes[] = $plegado;
        }

        $conTilde = [
            'futbol' => 'fútbol',
            'padel' => 'pádel',
            'cronica' => 'crónica',
            'cronicas' => 'crónicas',
            'natacion' => 'natación',
            'competicion' => 'competición',
            'clasificacion' => 'clasificación',
            'arbitro' => 'árbitro',
            'tecnica' => 'técnica',
            'tactica' => 'táctica',
            'pabellon' => 'pabellón',
        ];

        if (isset($conTilde[$plegado])) {
            $variantes[] = $conTilde[$plegado];
        }

        return array_values(array_unique($variantes));
    }

    private function plegar(string $texto): string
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

    private function escaparLike(string $texto): string
    {
        return str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $texto);
    }
}
