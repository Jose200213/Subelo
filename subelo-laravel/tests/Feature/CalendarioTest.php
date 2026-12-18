<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use App\Support\Calendario;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\CreaContenido;
use Tests\TestCase;

// «Añadir al calendario»: el .ics de una convocatoria (RFC 5545)
class CalendarioTest extends TestCase
{
    use CreaContenido;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.url' => 'https://subelo.test']);
        $this->travelTo(CarbonImmutable::parse('2026-11-26 18:00', 'Europe/Madrid'));
    }

    private function convocatoria(array $datos = []): Post
    {
        return $this->postDe(User::factory()->create(), $datos + [
            'title' => 'Faltan 3 para el domingo',
            'kind' => Post::KIND_SIGNUPS,
            'slots' => 3,
            'match_at' => CarbonImmutable::parse('2026-11-29 20:00', 'Europe/Madrid'),
            'location' => 'Polideportivo Norte',
        ]);
    }

    /**
     * Las líneas «desplegadas» (RFC 5545 §3.1): cada continuación (CRLF + espacio) se une a la anterior.
     *
     * @return array<string, string> propiedad => valor (la primera de cada una)
     */
    private function propiedades(string $ics): array
    {
        $lineas = explode("\r\n", str_replace("\r\n ", '', $ics));
        $props = [];
        foreach ($lineas as $linea) {
            if ($linea === '') {
                continue;
            }
            [$nombre, $valor] = explode(':', $linea, 2);
            $props[$nombre] ??= $valor;
        }

        return $props;
    }

    public function test_descarga_un_ics_con_sus_cabeceras(): void
    {
        $post = $this->convocatoria();

        $respuesta = $this->get(route('post.calendar', $post->post_id));

        $respuesta->assertOk()
            ->assertHeader('Content-Type', 'text/calendar; charset=utf-8');
        $this->assertSame('attachment; filename=convocatoria-faltan-3-para-el-domingo.ics', $respuesta->headers->get('Content-Disposition'));
        $this->assertStringEndsWith('.ics', route('post.calendar', $post->post_id));
    }

    public function test_el_evento_lleva_lo_que_pide_el_rfc(): void
    {
        $post = $this->convocatoria();
        $ics = $this->get(route('post.calendar', $post->post_id))->getContent();
        $props = $this->propiedades($ics);

        $this->assertStringStartsWith("BEGIN:VCALENDAR\r\nVERSION:2.0\r\nPRODID:", $ics);
        $this->assertStringEndsWith("END:VEVENT\r\nEND:VCALENDAR\r\n", $ics);
        $this->assertSame('GREGORIAN', $props['CALSCALE']);
        $this->assertStringContainsString("\r\nBEGIN:VEVENT\r\n", $ics);
        $this->assertSame($post->post_id.'@subelo.test', $props['UID']);
        $this->assertSame('Faltan 3 para el domingo', $props['SUMMARY']);
        $this->assertSame('Polideportivo Norte', $props['LOCATION']);
        $this->assertSame(route('post.show', $post->post_id), $props['URL']);
        $this->assertStringContainsString(route('post.show', $post->post_id), str_replace('\\n', "\n", $props['DESCRIPTION']));
        $this->assertSame('20261126T170000Z', $props['DTSTAMP']);

        // Sin LF sueltos: todas las líneas acaban en CRLF
        $this->assertSame(0, preg_match("/(?<!\r)\n/", $ics));
    }

    public function test_las_horas_van_en_utc_desde_la_hora_de_madrid(): void
    {
        // Invierno (UTC+1): 20:00 en Madrid son las 19:00 UTC; dura dos horas
        $props = $this->propiedades(Calendario::evento($this->convocatoria()));
        $this->assertSame('20261129T190000Z', $props['DTSTART']);
        $this->assertSame('20261129T210000Z', $props['DTEND']);

        // Verano (UTC+2): 20:00 en Madrid son las 18:00 UTC
        $verano = $this->convocatoria(['match_at' => CarbonImmutable::parse('2027-07-04 20:00', 'Europe/Madrid')]);
        $props = $this->propiedades(Calendario::evento($verano));
        $this->assertSame('20270704T180000Z', $props['DTSTART']);
        $this->assertSame('20270704T200000Z', $props['DTEND']);

        // Un partido que acaba pasada la medianoche cambia de día
        $tarde = $this->convocatoria(['match_at' => CarbonImmutable::parse('2026-11-29 23:30', 'Europe/Madrid')]);
        $this->assertSame('20261130T003000Z', $this->propiedades(Calendario::evento($tarde))['DTEND']);
    }

    public function test_el_uid_es_estable(): void
    {
        $post = $this->convocatoria();

        $primero = $this->propiedades(Calendario::evento($post))['UID'];
        $this->travel(2)->hours();
        $segundo = $this->propiedades(Calendario::evento($post->fresh()))['UID'];

        $this->assertSame($primero, $segundo);
    }

    public function test_escapa_comas_puntos_y_coma_barras_y_saltos(): void
    {
        $this->assertSame('a\\, b\\; c\\\\d\\ne\\nf', Calendario::texto("a, b; c\\d\ne\r\nf"));

        $post = $this->convocatoria([
            'title' => 'Pádel; nivel medio, 2x2 \\ bolas nuevas',
            'location' => "Club Norte, pista 4;\nentrada por detrás",
        ]);
        $props = $this->propiedades(Calendario::evento($post));

        $this->assertSame('Pádel\\; nivel medio\\, 2x2 \\\\ bolas nuevas', $props['SUMMARY']);
        $this->assertSame('Club Norte\\, pista 4\\;\\nentrada por detrás', $props['LOCATION']);
    }

    public function test_pliega_las_lineas_largas_a_75_octetos_sin_partir_caracteres(): void
    {
        $titulo = str_repeat('Partidazo de pádel en la pista cubierta ñ ', 6);
        $post = $this->convocatoria(['title' => $titulo]);
        $ics = Calendario::evento($post);

        foreach (explode("\r\n", rtrim($ics, "\r\n")) as $linea) {
            $this->assertLessThanOrEqual(75, strlen($linea), $linea);
            $this->assertTrue(mb_check_encoding($linea, 'UTF-8'), 'Una línea parte un carácter UTF-8');
        }

        // Al desplegar, el título vuelve entero
        $this->assertSame(Calendario::texto($titulo), $this->propiedades($ics)['SUMMARY']);
        $this->assertStringContainsString("\r\n ", $ics);
    }

    public function test_plegar_respeta_el_limite_exacto(): void
    {
        $setenta_y_cinco = str_repeat('a', 75);
        $this->assertSame($setenta_y_cinco, Calendario::plegar($setenta_y_cinco));

        $plegada = Calendario::plegar(str_repeat('a', 76));
        $this->assertSame($setenta_y_cinco."\r\n a", $plegada);

        // Caracteres de dos octetos: no se cortan por la mitad
        $plegada = Calendario::plegar(str_repeat('ñ', 40));
        [$primera, $segunda] = explode("\r\n", $plegada);
        $this->assertSame(74, strlen($primera));
        $this->assertSame(' '.str_repeat('ñ', 3), $segunda);
    }

    public function test_404_si_no_es_una_convocatoria_con_fecha(): void
    {
        $sinFecha = $this->postDe(User::factory()->create(), ['kind' => Post::KIND_SIGNUPS, 'slots' => 4]);
        $debate = $this->postDe(User::factory()->create(), ['kind' => 'debate']);

        $this->get(route('post.calendar', $sinFecha->post_id))->assertNotFound();
        $this->get(route('post.calendar', $debate->post_id))->assertNotFound();
        $this->get('/post/999999/calendario.ics')->assertNotFound();
    }

    public function test_tambien_lo_descarga_un_visitante(): void
    {
        $this->get(route('post.calendar', $this->convocatoria()->post_id))->assertOk();
    }

    public function test_el_enlace_de_google_calendar_lleva_parametros_utc_y_codifica_caracteres_especiales(): void
    {
        $post = $this->convocatoria([
            'title' => 'Pádel & cañas: ¿2x2? 100% seguro #pista=4 + bolas',
            'location' => 'Club Norte & Sur, pista nº 4 / entrada #2',
        ]);

        $enlace = Calendario::enlaceGoogle($post);

        $this->assertStringStartsWith('https://calendar.google.com/calendar/render?action=TEMPLATE&', $enlace);
        // Sin caracteres sin codificar dentro de los valores de la query
        $query = parse_url($enlace, PHP_URL_QUERY);
        $this->assertStringNotContainsString(' ', $query);
        $this->assertStringNotContainsString('#', $query);
        $this->assertStringContainsString('text='.urlencode($post->title), $query);
        $this->assertStringContainsString('location='.urlencode($post->location), $query);

        parse_str($query, $params);
        $this->assertSame('TEMPLATE', $params['action']);
        $this->assertSame($post->title, $params['text']);
        // Invierno (UTC+1): 20:00 en Madrid → 19:00 UTC, misma duración de 2 h que el .ics
        $this->assertSame('20261129T190000Z/20261129T210000Z', $params['dates']);
        $this->assertSame($post->location, $params['location']);
        $this->assertStringContainsString(route('post.show', $post->post_id), $params['details']);

        // En el detalle aparecen las dos opciones con sus atributos accesibles y seguros
        $this->get(route('post.show', $post->post_id))
            ->assertOk()
            ->assertSee('Añadir al calendario')
            ->assertSee('aria-haspopup="menu"', false)
            ->assertSee('aria-expanded="false"', false)
            ->assertSee('Google Calendar')
            ->assertSee('Apple, Outlook y otros')
            ->assertSee('target="_blank"', false)
            ->assertSee('rel="noopener noreferrer"', false)
            ->assertSee(e($enlace), false)
            ->assertSee(route('post.calendar', $post->post_id));
    }

    public function test_el_menu_de_calendario_no_aparece_en_un_partido_pasado(): void
    {
        $pasado = $this->convocatoria(['match_at' => now()->subHours(2)]);

        $this->get(route('post.show', $pasado->post_id))
            ->assertOk()
            ->assertSee('Ya jugado')
            ->assertDontSee('Añadir al calendario')
            ->assertDontSee('Google Calendar')
            ->assertDontSee('Apple, Outlook y otros')
            ->assertDontSee('calendar.google.com/calendar/render', false)
            ->assertDontSee(route('post.calendar', $pasado->post_id));
    }
}
