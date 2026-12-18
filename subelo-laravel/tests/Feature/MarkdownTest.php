<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Markdown;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\CreaContenido;
use Tests\TestCase;

// El Markdown que escriben los usuarios: seguro, con enlaces marcados y con extracto para la portada
class MarkdownTest extends TestCase
{
    use CreaContenido;
    use RefreshDatabase;

    public function test_los_enlaces_de_usuarios_llevan_nofollow_noopener_y_ugc(): void
    {
        $html = Markdown::toHtml('Mira [esta web](https://ejemplo.com) y también https://otra.com y <https://tercera.com>.');

        $this->assertSame(3, substr_count($html, 'rel="nofollow noopener ugc"'));
        $this->assertStringContainsString('href="https://ejemplo.com"', $html);
    }

    public function test_el_markdown_sigue_en_modo_seguro(): void
    {
        $html = Markdown::toHtml("<script>alert('x')</script>\n\n[clic](javascript:alert(1))\n\n<img src=x onerror=alert(2)>");

        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringNotContainsString('<img src=x', $html);
        $this->assertStringNotContainsString('href="javascript:', $html);
    }

    public function test_las_imagenes_se_cargan_de_forma_diferida(): void
    {
        $html = Markdown::toHtml('![El campo](https://ejemplo.com/campo.jpg)');

        $this->assertStringContainsString('loading="lazy"', $html);
        $this->assertStringContainsString('alt="El campo"', $html);
        $this->assertStringNotContainsString('rel=', $html);
    }

    public function test_los_titulos_del_contenido_bajan_un_nivel_para_no_competir_con_el_titulo_del_post(): void
    {
        $html = Markdown::toHtml("# Contexto\n\n## Desarrollo\n\nSubtítulo\n=========\n\n###### Nota");

        $this->assertStringNotContainsString('<h1', $html);
        $this->assertStringContainsString('<h2>Contexto</h2>', $html);
        $this->assertStringContainsString('<h3>Desarrollo</h3>', $html);
        $this->assertStringContainsString('<h2>Subtítulo</h2>', $html);
        $this->assertStringContainsString('<h6>Nota</h6>', $html);
    }

    public function test_un_post_que_empieza_por_h2_o_h3_no_salta_niveles_de_titulo(): void
    {
        $html = Markdown::toHtml("## Crónica\n\n### Detalles");

        $this->assertStringContainsString('<h2>Crónica</h2>', $html);
        $this->assertStringContainsString('<h3>Detalles</h3>', $html);
    }

    public function test_el_extracto_es_texto_plano_de_unos_280_caracteres(): void
    {
        $contenido = "# Gran final\n\n![foto](https://ejemplo.com/a.jpg)\n\nFue un **partido** [increíble](https://ejemplo.com).\n\n"
            ."- Primer gol\n- Segundo gol\n\n> Una cita\n\n".str_repeat('Palabra larga de relleno. ', 30);

        $extracto = Markdown::excerpt($contenido);

        $this->assertLessThanOrEqual(281, mb_strlen($extracto));
        $this->assertStringStartsWith('Gran final Fue un partido increíble.', $extracto);
        $this->assertStringEndsWith('…', $extracto);
        foreach (['#', '*', '[', '](', '![', '<', '>', 'https://'] as $resto) {
            $this->assertStringNotContainsString($resto, $extracto);
        }
    }

    public function test_un_contenido_corto_no_se_recorta(): void
    {
        $this->assertSame('Hola, **no**: hola no.', Markdown::excerpt('Hola, \*\*no\*\*: hola *no*.'));
        $this->assertSame('', Markdown::excerpt(''));
    }

    public function test_la_imagen_de_portada_es_la_primera_imagen_http_del_post(): void
    {
        $this->assertSame(
            'https://ejemplo.com/uno.jpg',
            Markdown::coverImage("Texto\n\n![uno](https://ejemplo.com/uno.jpg \"Título\")\n\n![dos](https://ejemplo.com/dos.jpg)")
        );
        $this->assertNull(Markdown::coverImage('Sin imágenes, solo [un enlace](https://ejemplo.com).'));
        $this->assertNull(Markdown::coverImage('![mala](javascript:alert(1))'));
    }

    public function test_la_portada_muestra_extracto_y_el_titulo_enlaza_al_detalle(): void
    {
        $autor = User::factory()->create();
        $post = $this->postDe($autor, [
            'title' => 'Crónica del torneo',
            'content' => "# Resumen\n\nEmpieza aquí. ".str_repeat('Relleno del texto. ', 40)."\n\nFRASE_DEL_FINAL",
        ]);

        $html = $this->get(route('homepage'))
            ->assertOk()
            ->assertSee('Empieza aquí.')
            ->assertDontSee('FRASE_DEL_FINAL')
            ->assertSee('Leer más')
            ->getContent();

        $this->assertMatchesRegularExpression(
            '/<a[^>]*href="'.preg_quote(route('post.show', $post->post_id), '/').'"[^>]*>\s*Crónica del torneo\s*<\/a>/',
            $html
        );

        // El detalle sí muestra el post completo
        $this->get(route('post.show', $post->post_id))->assertSee('FRASE_DEL_FINAL');
    }

    public function test_la_tarjeta_muestra_la_imagen_de_portada_si_el_post_trae_una(): void
    {
        $autor = User::factory()->create();
        $this->postDe($autor, ['content' => "Texto\n\n![Pista](https://ejemplo.com/pista.jpg)"]);
        $this->postDe($autor, ['title' => 'Sin foto', 'content' => 'Solo texto']);

        $html = $this->get(route('homepage'))->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, 'src="https://ejemplo.com/pista.jpg"'));
        $this->assertStringContainsString('loading="lazy"', $html);
    }

    public function test_el_tiempo_de_lectura_cuenta_palabras_y_no_markdown(): void
    {
        $this->assertSame(1, Markdown::readingMinutes(null));
        $this->assertSame(1, Markdown::readingMinutes('Corto.'));

        // 200 palabras por minuto, redondeando hacia arriba
        $this->assertSame(1, Markdown::readingMinutes(str_repeat('gol ', Markdown::PALABRAS_POR_MINUTO)));
        $this->assertSame(2, Markdown::readingMinutes(str_repeat('gol ', Markdown::PALABRAS_POR_MINUTO + 1)));

        // La sintaxis y las URL de las imágenes no cuentan como palabras
        $this->assertSame(1, Markdown::readingMinutes(str_repeat("![foto](https://ejemplo.com/una/ruta/muy/larga.jpg)\n\n", 150).'# Título **fuerte**'));
    }

    public function test_el_post_muestra_su_tiempo_de_lectura(): void
    {
        $post = $this->postDe(User::factory()->create(), ['content' => str_repeat('palabra ', 450)]);

        $this->get(route('post.show', $post->post_id))->assertOk()->assertSee('3 min de lectura');
    }
}
