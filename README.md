# Súbelo

**El foro del deporte de barrio.** Aplicación web en Laravel 12 + Livewire 3 + Tailwind CSS 4 para publicar crónicas en Markdown, organizar partidos cuando faltan jugadores, explorar la actividad deportiva por provincia en un mapa 3D de España y competir en temporadas mensuales.

![Portada de Súbelo en tema claro](subelo-laravel/docs/img/inicio-claro.png)

## Capturas

| Portada (tema oscuro) | Mapa 3D de España |
|---|---|
| ![Portada en tema oscuro](subelo-laravel/docs/img/inicio-oscuro.png) | ![Mapa 3D con hoja de Sevilla abierta](subelo-laravel/docs/img/mapa-3d.png) |

| Perfil en formato álbum | Ranking de temporada |
|---|---|
| ![Perfil público con cromo y medallas](subelo-laravel/docs/img/perfil-album.png) | ![Ranking mensual y podio](subelo-laravel/docs/img/ranking.png) |

| Asistente flotante (tecla `B`) | Vista móvil (390 px) |
|---|---|
| ![Asistente flotante de Súbelo](subelo-laravel/docs/img/asistente-bot.png) | <img src="subelo-laravel/docs/img/inicio-movil.png" alt="Portada en móvil a 390 px" width="250"> |

## Funciones principales

- **Portada con 4 pestañas (`/`)**: *Todos* (MVP de la semana y líder de temporada), *Para ti* (según tus deportes y gente a la que sigues), *Cerca de ti* (por provincia, sin GPS) y *Siguiendo*, con buscador, filtros y vista compacta.
- **4 tipos de publicación + encuestas**: *Crónica* (sello «Yo estuve allí»), *Debate*, *Faltan jugadores* (plazas, calendario Google/`.ics` y **chat del equipo**) y *Busco rival*. Cualquier post admite encuesta.
- **Mapa 3D de España (`/mapa`)**: maqueta con Three.js (con alternativa SVG sin WebGL), buscador por provincia, ciudad o isla, filtro por deporte y vista en lista accesible.
- **Comentarios en hilos**: hasta 3 niveles, `@menciones`, comentario destacado y ordenación (*Mejores / Recientes / Antiguos*) sin recargar.
- **Perfil como álbum de cromos (`/u/{usuario}`)**: cromo 3D giratorio con 5 acabados según nivel, 6 medallas, chapitas, trofeos de temporada y mapa de actividad de 26 semanas.
- **Temporadas y ranking (`/ranking`, `/temporadas`)**: podio mensual automático (oro, plata y bronce); los autovotos nunca suman puntos ni medallas.
- **Mensajes directos y chat del equipo (`/mensajes`)**: texto plano, contexto de post, bloqueos y reportes con contexto acotado.
- **Moderación y auditoría (`/moderation-panel`, `/admin-panel`)**: reportes, apelaciones, sanciones con historial, registro de auditoría inmutable y resumen de actividad del equipo.
- **Atajos y accesibilidad**: búsqueda rápida (`Ctrl+K` / `/`), atajos de teclado (`?`), tema claro/oscuro y soporte de `prefers-reduced-motion`.
- **IA opcional con Gemini**: ayudante de borrador, asistente del foro con citas verificadas y segunda opinión en moderación. **Sin clave API la web funciona exactamente igual.**

## Stack y requisitos

**Stack**: PHP 8.2+, Laravel 12, Jetstream 5 / Fortify, Livewire 3, Alpine.js, Tailwind CSS 4, Vite 6, Three.js 0.187, EasyMDE, Parsedown y MariaDB (tests en SQLite en memoria).

**Requisitos en local**: PHP >= 8.2 (`pdo_mysql`, `pdo_sqlite`, `mbstring`, `fileinfo`, `gd`), Composer >= 2.6, Node.js >= 20, npm >= 10 y Docker con Docker Compose.

## Instalación en local

```bash
git clone https://github.com/Jose200213/Subelo.git
cd Subelo/subelo-laravel

composer install
npm install
npm run build

docker compose up -d          # MariaDB (:3306) y phpMyAdmin (:8080)
composer run setup            # crea .env, APP_KEY, migraciones, datos demo y storage:link
composer run dev              # arranca la web en http://localhost:8000
```

> Si ya tienes otro MySQL/MariaDB en el puerto `3306` (por ejemplo XAMPP), páralo antes o cambia `DB_PORT` en `.env`.

## Cuentas de ejemplo

`composer run setup` (o `php artisan db:seed`) crea estas cuentas locales de forma idempotente:

| Rol | Correo | Contraseña | Qué permite probar |
|---|---|---|---|
| Administrador | `admin@admin.com` | `administrador` | `/admin-panel`: reportes, apelaciones, roles, auditoría y actividad del equipo |
| Moderadora | `lucia@subelo.test` | `subelo-demo` | `/moderation-panel`: reportes y apelaciones de usuarios normales |
| Usuario activo | `marcos@subelo.test` | `subelo-demo` | Nivel Crack, *Para ti* / *Cerca de ti* / *Siguiendo*, mensajes y álbum |
| Usuaria | `ana@subelo.test` | `subelo-demo` | Medalla «Juego limpio», convocatorias y mensajes |
| Suspendido | `pablo@subelo.test` | `subelo-demo` | Aviso de suspensión activa y apelación pendiente |

## Tests

```bash
composer test
```

Ejecuta más de 900 tests en SQLite en memoria y simula Gemini con `Http::fake` (no necesita base externa ni clave API).

## IA opcional (Gemini)

Sin `GEMINI_API_KEY` en `.env`, los controles de IA permanecen ocultos y bloqueados en el servidor. Para activarlos en local con el nivel gratuito de [Google AI Studio](https://aistudio.google.com/apikey):

```dotenv
GEMINI_API_KEY=tu-clave
GEMINI_MODEL=gemini-3.5-flash-lite
```

Para probar la interfaz sin clave ni llamadas externas (`APP_ENV=local`): `AYUDANTE_FALSO=true`. Nunca se envían correos, nombres reales ni mensajes privados a Google.

## Estructura

```text
subelo-laravel/
├── app/            # Actions, Console, Http, Livewire, Models, Notifications, Policies y Support
├── database/       # 38 migraciones, factories y seeders reproducibles
├── docs/img/       # Capturas del README
├── resources/      # CSS modular, JS (álbum, mapa 3D, atajos, asistente) y vistas Blade
├── routes/         # Rutas web, consola y API
└── tests/          # Suite Feature y Unit
```

## Créditos, autores y licencia

Súbelo nació como trabajo de la asignatura Programación Web junto a Joaquín Guerra Tocino y Jhonatan Tito García. Esta versión la he rehecho y ampliado yo.

- **Autores**: Jose Joaquín Carral Fernández, Joaquín Guerra Tocino y Jhonatan Tito García.
- **Mapa de España**: contornos simplificados del **Instituto Geográfico Nacional (IGN)**, licencia [CC BY 4.0](https://creativecommons.org/licenses/by/4.0/deed.es) (`© Instituto Geográfico Nacional`).
- **Tipografías e iconos**: *Archivo* y *DM Sans* (Fontsource, OFL) y Font Awesome Free (CC BY 4.0 / SIL OFL), servidos localmente.
- **Licencia**: [MIT](LICENSE).
