<?php

namespace Tests\Feature;

use App\Models\Report;
use App\Models\User;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\CreaContenido;
use Tests\TestCase;

// Accesibilidad y SEO de las páginas principales (estructura, etiquetas y metadatos)
class AccesibilidadTest extends TestCase
{
    use CreaContenido;
    use RefreshDatabase;

    // Páginas principales con datos: [nombre => HTML]
    private function paginas(): array
    {
        $admin = User::factory()->admin()->create(['username' => 'la_admin']);
        $autor = User::factory()->create(['username' => 'autora_ana']);
        $post = $this->postDe($autor, [
            'title' => 'Crónica del derbi',
            'content' => "# Contexto\n\nTexto con [enlace](https://ejemplo.com).\n\n## Desarrollo\n\nMás texto.",
        ]);
        $comentario = $this->comentarioDe($admin, $post);
        Report::create(['reporter_id' => $admin->id, 'reportable_type' => 'COMMENT', 'reportable_id' => $comentario->comment_id, 'reason' => 'Spam']);
        $this->votoDe($admin, $post);

        $paginas = [
            'portada (visitante)' => $this->get(route('homepage')),
            'post (visitante)' => $this->get(route('post.show', $post->post_id)),
            'perfil público (visitante)' => $this->get(route('users.show', 'autora_ana')),
            'ranking (visitante)' => $this->get(route('ranking')),
            'mapa (visitante)' => $this->get(route('mapa')),
            'login' => $this->get(route('login')),
            'registro' => $this->get(route('register')),
        ];

        $this->actingAs($autor);
        $paginas += [
            'portada (sesión)' => $this->get(route('homepage')),
            'post (autor)' => $this->get(route('post.show', $post->post_id)),
            'mis posts' => $this->get(route('posts.mine')),
            'guardados' => $this->get(route('bookmarks.index')),
            'editar post' => $this->get(route('post.edit', $post->post_id)),
            'notificaciones' => $this->get(route('notifications.index')),
            'perfil' => $this->get(route('profile.show')),
        ];

        $this->actingAs($admin);
        $paginas['panel de administración'] = $this->get(route('admin-panel'));

        return array_map(fn ($respuesta) => $respuesta->assertOk()->getContent(), $paginas);
    }

    private function dom(string $html): DOMXPath
    {
        $documento = new DOMDocument;
        // Los <template> de los modales se analizan como contenido normal: mejor, así también se revisan
        @$documento->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NOERROR | LIBXML_NOWARNING);

        return new DOMXPath($documento);
    }

    public function test_cada_pagina_tiene_idioma_un_solo_h1_y_sus_landmarks(): void
    {
        foreach ($this->paginas() as $nombre => $html) {
            $xpath = $this->dom($html);

            $this->assertStringContainsString('<html lang="es"', $html, "{$nombre}: falta lang=\"es\".");
            $this->assertSame(1, $xpath->query('//h1')->length, "{$nombre}: debe tener exactamente un h1.");
            $this->assertSame(1, $xpath->query('//main[@id="contenido"]')->length, "{$nombre}: falta <main id=\"contenido\">.");
            $this->assertSame(1, $xpath->query('//a[@href="#contenido" and contains(@class, "skip-link")]')->length, "{$nombre}: falta el enlace para saltar al contenido.");

            // Las pantallas de acceso no llevan la navegación ni el pie del foro
            if (! in_array($nombre, ['login', 'registro'], true)) {
                $this->assertSame(1, $xpath->query('//body/header')->length, "{$nombre}: falta <header>.");
                $this->assertGreaterThanOrEqual(1, $xpath->query('//header//nav[@aria-label]')->length, "{$nombre}: falta <nav> con nombre.");
                // El mapa ocupa toda la pantalla bajo la cabecera: es la única página del foro sin pie
                $this->assertSame(str_starts_with($nombre, 'mapa') ? 0 : 1, $xpath->query('//body/footer')->length, "{$nombre}: falta <footer>.");
            }
        }
    }

    public function test_la_jerarquia_de_titulos_no_se_salta_niveles(): void
    {
        foreach ($this->paginas() as $nombre => $html) {
            $anterior = 0;

            // Los títulos de los modales no cuentan: son diálogos aparte, que al abrirse se
            // teletransportan al final de <body> y dejan inerte el resto de la página
            $titulosDePagina = '//*[self::h1 or self::h2 or self::h3 or self::h4 or self::h5 or self::h6][not(ancestor::*[@role="dialog"])]';

            foreach ($this->dom($html)->query($titulosDePagina) as $titulo) {
                $nivel = (int) substr($titulo->nodeName, 1);
                $this->assertLessThanOrEqual(
                    $anterior + 1,
                    $nivel,
                    "{$nombre}: el título «".trim($titulo->textContent)."» (h{$nivel}) se salta un nivel (venía de h{$anterior})."
                );
                $anterior = $nivel;
            }
        }
    }

    public function test_cada_pagina_tiene_titulo_propio_descripcion_y_open_graph(): void
    {
        $titulos = [];

        foreach ($this->paginas() as $nombre => $html) {
            $xpath = $this->dom($html);
            $titulo = trim($xpath->query('//title')->item(0)?->textContent ?? '');

            $this->assertStringContainsString('Súbelo', $titulo, "{$nombre}: el título debe incluir el nombre de la web.");
            $this->assertNotSame('', trim($xpath->query('//meta[@name="description"]/@content')->item(0)?->nodeValue ?? ''), "{$nombre}: falta la meta description.");

            foreach (['og:title', 'og:description', 'og:type', 'og:image'] as $propiedad) {
                $this->assertNotSame('', trim($xpath->query("//meta[@property=\"{$propiedad}\"]/@content")->item(0)?->nodeValue ?? ''), "{$nombre}: falta {$propiedad}.");
            }

            $titulos[preg_replace('/ \((visitante|sesión|autor)\)$/u', '', $nombre)] = $titulo;
        }

        // Cada página distinta tiene un título distinto
        $this->assertSame(count($titulos), count(array_unique($titulos)), 'Hay páginas con el mismo <title>: '.json_encode($titulos, JSON_UNESCAPED_UNICODE));
        $this->assertSame('Crónica del derbi · Súbelo', $titulos['post']);
    }

    public function test_los_enlaces_de_vuelta_dicen_volver_al_inicio(): void
    {
        $autor = User::factory()->create();
        $post = $this->postDe($autor);
        $enlace = 'href="'.route('homepage').'"';

        $paginas = [
            'post' => $this->get(route('post.show', $post->post_id)),
            'ranking vacío' => $this->get(route('ranking')),
        ];
        $this->actingAs($autor);
        $paginas['mis posts'] = $this->get(route('posts.mine'));
        $paginas['guardados vacío'] = $this->get(route('bookmarks.index'));

        foreach ($paginas as $nombre => $respuesta) {
            $html = $respuesta->assertOk()->getContent();
            $this->assertMatchesRegularExpression('/'.preg_quote($enlace, '/').'[^>]*>\s*(<i[^>]*><\/i>\s*)?Volver al inicio\s*<\/a>/u', $html, "{$nombre}: falta «Volver al inicio».");
            $this->assertStringNotContainsString('Ir a la clasificación', $html, "{$nombre}: queda «Ir a la clasificación».");
        }

        // El título del Inicio no cambia
        $this->get(route('homepage'))->assertSee('La clasificación');
    }

    public function test_el_post_se_comparte_como_articulo_con_su_extracto(): void
    {
        $post = $this->postDe(User::factory()->create(), [
            'title' => 'Final de Copa',
            'content' => "Fue un **partidazo** en el barrio.\n\n![Foto](https://ejemplo.com/copa.jpg)",
        ]);

        $this->get(route('post.show', $post->post_id))
            ->assertSee('<meta property="og:type" content="article">', false)
            ->assertSee('<meta property="og:title" content="Final de Copa">', false)
            ->assertSee('<meta property="og:description" content="Fue un partidazo en el barrio.">', false)
            ->assertSee('<meta property="og:image" content="https://ejemplo.com/copa.jpg">', false);
    }

    public function test_los_campos_de_formulario_tienen_etiqueta(): void
    {
        foreach ($this->paginas() as $nombre => $html) {
            $xpath = $this->dom($html);

            foreach ($xpath->query('//input[not(@type="hidden")]|//select|//textarea') as $campo) {
                $id = $campo->getAttribute('id');
                $etiquetado = $campo->hasAttribute('aria-label')
                    || $campo->hasAttribute('aria-labelledby')
                    || ($id !== '' && $xpath->query("//label[@for=\"{$id}\"]")->length > 0)
                    || $xpath->query('ancestor::label', $campo)->length > 0;

                $this->assertTrue($etiquetado, "{$nombre}: el campo <{$campo->nodeName} id=\"{$id}\" name=\"{$campo->getAttribute('name')}\"> no tiene etiqueta.");
            }
        }
    }

    public function test_no_hay_ids_repetidos_en_una_misma_pagina(): void
    {
        foreach ($this->paginas() as $nombre => $html) {
            $ids = [];
            foreach ($this->dom($html)->query('//*[@id]') as $elemento) {
                $ids[] = $elemento->getAttribute('id');
            }

            $repetidos = array_keys(array_filter(array_count_values($ids), fn ($veces) => $veces > 1));
            $this->assertSame([], $repetidos, "{$nombre}: hay id repetidos (las etiquetas apuntarían al campo equivocado).");
        }
    }

    public function test_los_botones_y_enlaces_de_solo_icono_tienen_nombre_accesible(): void
    {
        foreach ($this->paginas() as $nombre => $html) {
            $xpath = $this->dom($html);

            foreach ($xpath->query('//button|//a') as $control) {
                $texto = trim(preg_replace('/\s+/u', ' ', $control->textContent));
                $conNombre = $texto !== ''
                    || $control->hasAttribute('aria-label')
                    || $xpath->query('.//img[@alt != ""]', $control)->length > 0;

                $this->assertTrue($conNombre, "{$nombre}: hay un <{$control->nodeName}> sin texto ni aria-label: ".substr($control->ownerDocument->saveHTML($control), 0, 160));

                // Solo icono (sin texto visible): además de aria-label lleva title para quien usa ratón
                if ($texto === '' && $control->nodeName === 'button') {
                    $this->assertTrue($control->hasAttribute('title'), "{$nombre}: el botón de solo icono «{$control->getAttribute('aria-label')}» no tiene title.");
                }
            }
        }
    }

    public function test_los_iconos_decorativos_estan_ocultos_a_los_lectores_de_pantalla(): void
    {
        foreach ($this->paginas() as $nombre => $html) {
            $xpath = $this->dom($html);

            // Los iconos son siempre <i class="fa-…">, nunca <div> o <span>
            $this->assertSame(0, $xpath->query('//div[contains(concat(" ", @class, " "), " fa ")]|//span[contains(concat(" ", @class, " "), " fa ")]')->length, "{$nombre}: queda un icono en <div> o <span>.");

            foreach ($xpath->query('//i[contains(@class, "fa-")]') as $icono) {
                $oculto = $icono->getAttribute('aria-hidden') === 'true'
                    || $xpath->query('ancestor::*[@aria-hidden="true"]', $icono)->length > 0;

                $this->assertTrue($oculto, "{$nombre}: el icono «{$icono->getAttribute('class')}» no tiene aria-hidden.");
            }
        }
    }

    public function test_los_avatares_usan_el_username_como_texto_alternativo(): void
    {
        $usuario = User::factory()->create(['username' => 'pepe_futbol', 'name' => 'José Nombre Real']);

        foreach ([route('homepage'), route('profile.show'), route('posts.mine')] as $url) {
            $html = $this->actingAs($usuario)->get($url)->assertOk()->getContent();

            $this->assertStringContainsString('alt="pepe_futbol"', $html);
            $this->assertStringNotContainsString('alt="José Nombre Real"', $html);
        }
    }

    public function test_los_modales_son_dialogos_con_titulo_y_se_cierran_con_escape(): void
    {
        $autor = User::factory()->create();
        $this->postDe($autor);

        $html = $this->actingAs($autor)->get(route('homepage'))->getContent();

        $this->assertStringContainsString('role="dialog"', $html);
        $this->assertStringContainsString('aria-modal="true"', $html);
        $this->assertStringContainsString('x-on:keydown.escape.window="show = false"', $html);
        $this->assertStringContainsString('x-trap.inert.noscroll="show"', $html);
        $this->assertMatchesRegularExpression('/aria-labelledby="([a-f0-9]{32})-title".*?<h2 id="\1-title"/s', $html);
    }
}
