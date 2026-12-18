<?php

namespace Database\Factories;

use App\Models\Post;
use App\Models\User;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Crónicas de deporte de barrio con aspecto real (título y Markdown en español).
 * Usa fake(): con fake()->seed(...) antes, el resultado es siempre el mismo.
 *
 * @extends Factory<Post>
 */
class PostFactory extends Factory
{
    public const DEPORTES = ['fútbol', 'baloncesto', 'tenis', 'voleibol', 'balonmano'];

    // Prefijo de club según el deporte
    private const CLUBES = [
        'fútbol' => ['CD', 'UD', 'Atlético', 'Racing', 'Club Deportivo', 'Peña'],
        'baloncesto' => ['CB', 'Basket', 'Club Baloncesto', 'Lobos de', 'Canteranos de'],
        'tenis' => ['Club de Tenis', 'Escuela de Tenis', 'Raqueta'],
        'voleibol' => ['CV', 'Vóley', 'Club Voleibol', 'Arena'],
        'balonmano' => ['BM', 'Balonmano', 'Club Balonmano'],
    ];

    private const SITIOS = [
        'fútbol' => ['el campo municipal de', 'el polideportivo de', 'el campo de tierra de', 'la ciudad deportiva de'],
        'baloncesto' => ['el pabellón de', 'la pista del colegio de', 'el polideportivo de', 'la cancha del parque de'],
        'tenis' => ['las pistas municipales de', 'el club de tenis de', 'las pistas del polideportivo de'],
        'voleibol' => ['la playa de', 'el pabellón de', 'la arena del parque de', 'el polideportivo de'],
        'balonmano' => ['el pabellón de', 'el polideportivo de', 'la pista cubierta de'],
    ];

    private const TITULOS = [
        'fútbol' => [
            '{club} remonta ante {rival} en el descuento',
            '{jugador} firma un doblete y {club} sigue líder',
            'Empate sin goles en el derbi de {ciudad}',
            'El juvenil de {club} asciende a Preferente',
            '{club} cae en casa y se aleja del ascenso',
            'Torneo de verano en {ciudad}: así quedó el cuadro',
            'La cantera de {club} se luce ante {rival}',
            'Partido solidario entre veteranos en {ciudad}',
        ],
        'baloncesto' => [
            '{club} gana la prórroga ante {rival}',
            '{jugador} se va a 30 puntos en {ciudad}',
            'Triple sobre la bocina y fiesta en {ciudad}',
            'El infantil de {club} se clasifica para la fase final',
            'Campus de baloncesto en {ciudad}: últimas plazas',
            '{club} encadena cinco victorias seguidas',
            'Derrota amarga de {club} frente a {rival}',
        ],
        'tenis' => [
            '{jugador} gana el open local de {ciudad}',
            'Final a tres sets en las pistas de {ciudad}',
            'Clínica de tenis para peques en {ciudad}',
            'Torneo de dobles mixtos: crónica de la final',
            '{jugador} remonta un 0-5 y se lleva el título',
            'Liga social de {club}: así va la clasificación',
        ],
        'voleibol' => [
            '{club} se impone 3-1 a {rival}',
            'Torneo de vóley playa en {ciudad} con récord de parejas',
            '{jugador}, MVP del cuadrangular de {ciudad}',
            '{club} asciende tras un quinto set de infarto',
            'Jornada de vóley inclusivo en {ciudad}',
            'El cadete de {club} gana la liga provincial',
        ],
        'balonmano' => [
            '{club} tumba al líder en {ciudad}',
            '{jugador} para dos siete metros y decide el partido',
            'Empate a 28 en el derbi entre {club} y {rival}',
            'La liga vecinal de balonmano arranca en {ciudad}',
            '{club} suma su primera victoria de la temporada',
            'Exhibición de la escuela de {club} en {ciudad}',
        ],
    ];

    private const RESUMENES = [
        '{club} se llevó el partido ante {rival} en un encuentro muy igualado hasta el final.',
        'Tarde de las que se recuerdan en {ciudad}: grada llena y un partido que se decidió en los últimos minutos.',
        'El encuentro empezó frío, pero la segunda parte fue un ida y vuelta constante entre {club} y {rival}.',
        '{rival} llegaba como favorito, pero {club} supo sufrir y aprovechar sus ocasiones.',
        'Más de cien vecinos se acercaron a {sitio} {ciudad} para no perderse la cita.',
    ];

    private const JUGADAS = [
        '{jugador} abrió el marcador tras una gran jugada colectiva.',
        'El entrenador movió el banquillo y el cambio salió bien a la primera.',
        '{rival} apretó en los minutos finales y obligó a defender con todo.',
        'Una lesión a mitad de partido obligó a reorganizar al equipo.',
        'La defensa de {club} fue la clave: apenas concedió ocasiones claras.',
        '{jugador} fue el mejor del partido, con una actuación muy completa.',
        'El árbitro tuvo que parar el juego un par de minutos por la lluvia.',
        'La afición no dejó de animar ni cuando el resultado estuvo en contra.',
        'El portero (o el líbero, según a quién preguntes) salvó dos ocasiones clarísimas.',
        'En el tramo final, {club} supo manejar el ritmo y cerrar el partido.',
    ];

    private const DECLARACIONES = [
        'Estoy muy orgulloso del grupo: han creído hasta el final.',
        'Hoy no ha salido, pero el equipo está vivo y vamos a pelear.',
        'Jugar en casa con este ambiente es un lujo.',
        'Lo hemos trabajado toda la semana y se ha notado.',
        'Gracias a las familias y a los vecinos, sin ellos esto no sería posible.',
    ];

    private const CIERRES = [
        'Al terminar hubo merienda para todos los equipos en la cantina.',
        'La próxima jornada se juega el sábado por la mañana, con entrada libre.',
        'El club busca voluntarios para la organización del próximo torneo.',
        'Las fotos del partido ya están en el tablón del polideportivo.',
        'La recaudación de la barra irá íntegra a la escuela del club.',
    ];

    public function definition(): array
    {
        return [
            ...$this->cronica(fake()->randomElement(self::DEPORTES)),
            'creation_date' => now(),
            'user_id' => User::factory(),
            'category_id' => null,
        ];
    }

    // Título y contenido de una crónica del deporte dado (nombre de la categoría), del día $fecha
    public function deporte(string $deporte, ?DateTimeInterface $fecha = null): static
    {
        return $this->state(fn () => $this->cronica($deporte, $fecha));
    }

    /**
     * @return array{title: string, content: string}
     */
    private function cronica(string $deporte, ?DateTimeInterface $fecha = null): array
    {
        $ciudad = fake()->city();
        $valores = [
            '{ciudad}' => $ciudad,
            '{club}' => $this->club($deporte, $ciudad),
            '{rival}' => $this->club($deporte, fake()->city()),
            '{jugador}' => fake()->firstName().' '.fake()->lastName(),
            '{sitio}' => fake()->randomElement(self::SITIOS[$deporte]),
        ];
        $poner = fn (string $plantilla) => strtr($plantilla, $valores);
        $fecha = ($fecha ?? fake()->dateTimeBetween('-8 weeks'))->format('j/n/Y');

        $jugadas = array_map(
            fn ($jugada) => '- '.$poner($jugada),
            fake()->randomElements(self::JUGADAS, fake()->numberBetween(2, 4)),
        );

        $contenido = [
            "**🗓 Fecha:** {$fecha}  ",
            '**📍 Lugar:** '.ucfirst($poner('{sitio} {ciudad}')),
            '',
            '### Resumen',
            $poner(fake()->randomElement(self::RESUMENES)),
            '',
            '### Lo mejor del partido',
            ...$jugadas,
        ];

        // Algunas crónicas llevan declaraciones
        if (fake()->boolean(60)) {
            $genero = fake()->randomElement(['male', 'female']);
            $cargo = fake()->randomElement($genero === 'male'
                ? ['entrenador', 'capitán', 'delegado del club']
                : ['entrenadora', 'capitana', 'delegada del club']);

            array_push($contenido, '', '### Declaraciones',
                '> «'.fake()->randomElement(self::DECLARACIONES).'»  ',
                '> — '.fake()->firstName($genero).' '.fake()->lastName().', '.$cargo);
        }

        array_push($contenido, '', fake()->randomElement(self::CIERRES));

        return [
            'title' => mb_substr($poner(fake()->randomElement(self::TITULOS[$deporte])), 0, 255),
            'content' => implode("\n", $contenido),
        ];
    }

    private function club(string $deporte, string $ciudad): string
    {
        return fake()->randomElement(self::CLUBES[$deporte]).' '.$ciudad;
    }
}
