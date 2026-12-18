# Súbelo

[![CI](https://github.com/Jose200213/Subelo/actions/workflows/ci.yml/badge.svg)](https://github.com/Jose200213/Subelo/actions/workflows/ci.yml)
![PHP 8.2+](https://img.shields.io/badge/PHP-8.2+-777BB4?logo=php&logoColor=white)
![Laravel 12](https://img.shields.io/badge/Laravel-12-FF2D20?logo=laravel&logoColor=white)
![Livewire 3](https://img.shields.io/badge/Livewire-3-FB70A9?logo=livewire&logoColor=white)
![Tailwind CSS 4](https://img.shields.io/badge/Tailwind_CSS-4-06B6D4?logo=tailwindcss&logoColor=white)
![MariaDB](https://img.shields.io/badge/MariaDB-003545?logo=mariadb&logoColor=white)
![Three.js](https://img.shields.io/badge/Three.js-000000?logo=threedotjs&logoColor=white)

**🇪🇸 [Leer en español](#español)** &nbsp;·&nbsp; **🇬🇧 [Read in English](#english)**

![Portada de Súbelo / Súbelo home page](subelo-laravel/docs/img/inicio-claro.png)

## Demo

Recorrido de dos minutos y medio por las pantallas y funcionalidades más destacadas.<br>
*A two and a half minute tour of the main screens and features.*

https://github.com/user-attachments/assets/84ad173d-024e-44e2-b8a2-d937bf90fc2f

---

# Español

**El foro del deporte de barrio.** Súbelo es una aplicación web para publicar crónicas de partidos, abrir debates, organizar partidos cuando faltan jugadores, ver qué se juega en cada provincia en un mapa 3D de España y competir cada mes en un ranking por temporadas.

**Índice:** [Arquitectura](#arquitectura-del-sistema) · [Capturas](#capturas) · [Qué incluye](#qué-incluye) · [Tecnologías](#tecnologías) · [Instalación](#instalación-en-local) · [Cuentas de ejemplo](#cuentas-de-ejemplo) · [Tests](#pruebas-automáticas) · [IA](#funciones-opcionales-de-ia-gemini) · [Estructura](#estructura-del-proyecto)

## Arquitectura del sistema

Es una aplicación Laravel (MVC) organizada por capas. Los permisos se comprueban siempre en el servidor y los procesos con más lógica viven en clases con una sola responsabilidad (*Actions*). Las operaciones sencillas, como votar o guardar una publicación, las resuelve el propio componente.

```mermaid
---
config:
  layout: dagre
  flowchart:
    wrappingWidth: 340
    nodeSpacing: 35
    rankSpacing: 35
    subGraphTitleMargin:
      top: 6
      bottom: 18
---
flowchart TD
    U(["👤 Usuario"])
    UI["🖥️ Navegador<br/>Blade · Livewire<br/>Alpine.js · Tailwind CSS<br/>Three.js en el mapa"]

    subgraph APP["Servidor · Laravel 12"]
        MW["🛡️ Middleware<br/>sesión, baneos y cabeceras de seguridad"]
        C["Controladores<br/>páginas"]
        L["Componentes Livewire<br/>y Form Objects"]
        P["🔑 Policies<br/>¿tiene permiso?"]
        A["⚙️ Actions<br/>casos de uso"]
        S["Support<br/>reglas del dominio"]
        N["🔔 Notificaciones"]
        M["Modelos Eloquent"]
    end

    DB[("🗄️ MariaDB")]
    IA["✨ API de Gemini<br/>(opcional)"]
    T(["⏰ Tareas programadas"])

    U -->|"1. Usa la web"| UI
    UI -->|"2. Petición HTTP"| MW
    MW -->|"3a. Ver una página"| C
    MW -->|"3b. Interactuar"| L
    L -->|"4. Autorizar"| P
    P -->|"5. Ejecutar"| A
    C --> S
    A --> S
    A --> N
    S --> M
    A --> M
    N --> M
    M -->|"6. Leer y guardar"| DB
    APP -.->|"7. HTML"| UI
    T -.->|"Cerrar la temporada"| A
    A -.->|"Pregunta y respuesta<br/>con citas verificadas"| IA

    classDef cliente fill:#d1fae5,stroke:#047857,color:#052e1c
    classDef servidor fill:#ffffff,stroke:#047857,color:#052e1c
    classDef clave fill:#047857,stroke:#052e1c,color:#ffffff
    classDef externo fill:#fef3c7,stroke:#b45309,color:#451a03
    class U,UI cliente
    class MW,C,L,S,N,M servidor
    class P,A clave
    class DB,IA,T externo
    style APP fill:#ecfdf5,stroke:#047857,color:#052e1c
    linkStyle default stroke:#10b981,stroke-width:2px
```

### Patrones de diseño

| Patrón | Dónde está | Para qué sirve |
|---|---|---|
| **MVC** | `Http/Controllers`, `Models`, `views` | Separa las páginas, los datos y lo que se ve |
| **Action** (casos de uso) | `app/Actions` | Una clase por proceso: publicar un comentario, apuntarse a un partido, sancionar, cerrar una temporada… |
| **Policy** | `app/Policies` | Todos los permisos en un solo sitio, comprobados siempre en el servidor |
| **Form Object** | `app/Livewire/Forms` | Crear y editar comparten las mismas reglas de validación |
| **Inyección de dependencias** | `Actions`, `Livewire` | Cada clase recibe lo que necesita y se puede probar por separado |
| **Observer** | Eventos de los modelos y `Listeners` | Al borrar un contenido se limpian sus votos, reportes y avisos |
| **Gateway** | `Support/Asistente/ClienteGemini` | La API externa queda aislada en una sola clase |

### Decisiones técnicas

- **Datos consistentes:** las operaciones delicadas usan transacciones y bloqueo de filas. Así, dos personas no pueden ocupar la última plaza de un partido ni dos moderadores resolver el mismo reporte.
- **Rendimiento:** los listados cargan autor, contadores y estado del lector sin el problema N+1, y hay tests que fallan si una página empieza a hacer más consultas.
- **IA que no se inventa fuentes:** el servidor comprueba que cada publicación citada por el asistente exista y sea una de las que se le enviaron.

## Capturas

| Portada (tema oscuro) | Mapa 3D (Andalucía y hoja de Sevilla) |
|---|---|
| ![Portada en tema oscuro](subelo-laravel/docs/img/inicio-oscuro.png) | ![Mapa 3D con Andalucía y hoja lateral de Sevilla](subelo-laravel/docs/img/mapa-3d.png) |

| Perfil público (álbum de cromos) | Ranking de temporada |
|---|---|
| ![Perfil público con cromo y medallas](subelo-laravel/docs/img/perfil-album.png) | ![Ranking mensual y podio](subelo-laravel/docs/img/ranking.png) |

| Asistente flotante (con la IA activada) | Vista móvil |
|---|---|
| ![Asistente flotante de Súbelo](subelo-laravel/docs/img/asistente-bot.png) | <img src="subelo-laravel/docs/img/inicio-movil.png" alt="Portada en móvil" width="260"> |

> [!IMPORTANT]
> **El robot (asistente flotante) solo aparece con la sesión iniciada y la IA activada.** Para probarlo en local sin clave, pon `AYUDANTE_FALSO=true` en `.env`. Más detalles en [Funciones opcionales de IA](#funciones-opcionales-de-ia-gemini).

## Qué incluye

- **Portada con cuatro pestañas**: *Todos*, *Para ti* (según tus deportes y la gente a la que sigues), *Cerca de ti* (por provincia, sin GPS) y *Siguiendo*. Con buscador, filtros y vista compacta.
- **Mapa 3D de España**: partidos y crónicas por comunidad y provincia, con buscador, filtro por deporte y una versión plana automática si el navegador no admite WebGL.
- **Cuatro tipos de publicación**: *Crónica*, *Debate*, *Faltan jugadores* (con plazas, fecha, exportación al calendario y chat del equipo) y *Busco rival*. Todas admiten una encuesta.
- **Comentarios en hilos**: hasta tres niveles, menciones `@usuario`, comentario destacado y ordenación.
- **Perfil público en formato álbum**: cromo 3D con cinco niveles, seis medallas, trofeos y mapa de actividad.
- **Temporadas y ranking**: cada mes es una temporada con su podio. Los votos a uno mismo no suman puntos.
- **Mensajes directos y chat del equipo**: con bloqueos entre usuarios y reportes.
- **Moderación y auditoría**: reportes, apelaciones, avisos, suspensiones, baneos y un registro de auditoría que no se puede editar.
- **Teclado y accesibilidad**: búsqueda rápida con `Ctrl+K`, atajos (`?`), tema claro y oscuro y respeto de la opción «reducir movimiento».
- **IA opcional con Gemini**: ayudante para escribir crónicas, asistente del foro con citas verificadas y segunda opinión para moderadores. Sin clave de API, la web funciona igual.

## Tecnologías

| Área | Tecnologías |
|---|---|
| **Backend** | PHP 8.2+, Laravel 12, Jetstream y Fortify (acceso y verificación en dos pasos) |
| **Interfaz** | Livewire 3, Blade, Alpine.js y Tailwind CSS 4 |
| **Mapa 3D** | Three.js (solo se carga en la página del mapa) |
| **Base de datos** | MariaDB, en Docker para desarrollo |
| **Editor de texto** | EasyMDE y Parsedown (Markdown en modo seguro) |
| **IA** | API de Google Gemini (opcional) |
| **Calidad** | PHPUnit (más de 900 tests), Laravel Pint y GitHub Actions |
| **Compilación** | Vite 6 |

## Requisitos

- **PHP** >= 8.2 con las extensiones `pdo_mysql`, `pdo_sqlite`, `mbstring`, `fileinfo` y `gd`
- **Composer** >= 2.6
- **Node.js** >= 20 y **npm** >= 10
- **Docker** y **Docker Compose** (o un servidor MariaDB 10.11+ / 11 en local)

## Instalación en local

1. Clona el repositorio y entra en la carpeta de la aplicación:

```bash
git clone https://github.com/Jose200213/Subelo.git
cd Subelo/subelo-laravel
```

2. Instala las dependencias y compila los estilos y scripts:

```bash
composer install
npm install
npm run build
```

3. Levanta MariaDB con Docker (también arranca phpMyAdmin en `http://localhost:8080`):

```bash
docker compose up -d
```

> Si ya tienes otro MySQL o MariaDB usando el puerto `3306` (por ejemplo XAMPP), páralo antes.

4. Crea `.env`, genera `APP_KEY`, aplica las migraciones, carga los datos de ejemplo y crea el enlace de `storage`:

```bash
composer run setup
```

5. Arranca el entorno de desarrollo:

```bash
composer run dev
```

La aplicación queda abierta en [http://localhost:8000](http://localhost:8000).

## Cuentas de ejemplo

`composer run setup` crea estas cuentas y decenas de usuarios más repartidos por provincias:

| Rol | Correo | Contraseña | Qué permite probar |
|---|---|---|---|
| Administrador | `admin@admin.com` | `administrador` | Panel de administración: reportes, apelaciones, roles y auditoría |
| Moderadora | `lucia@subelo.test` | `subelo-demo` | Panel de moderación: reportes y apelaciones de usuarios |
| Usuario activo | `marcos@subelo.test` | `subelo-demo` | Nivel Crack, pestañas personalizadas, mensajes y álbum |
| Usuaria | `ana@subelo.test` | `subelo-demo` | Medalla «Juego limpio», convocatorias y mensajes |
| Usuario suspendido | `pablo@subelo.test` | `subelo-demo` | Aviso de suspensión y apelación pendiente |

Comandos útiles:

- `php artisan temporadas:cerrar`: cierra las temporadas terminadas y entrega los trofeos (se ejecuta solo cada día).
- `php artisan demo:partidos`: renueva las fechas de los partidos de ejemplo.
- `php artisan demo:variar`: elimina comentarios de ejemplo repetidos.

## Pruebas automáticas

```bash
composer test
```

Más de 900 tests sobre SQLite en memoria. La API de Gemini se simula, así que no hace falta clave ni base de datos externa. GitHub Actions los ejecuta en cada subida a `main`.

## Funciones opcionales de IA (Gemini)

Sin `GEMINI_API_KEY`, los controles de IA están ocultos y bloqueados en el servidor. Para activarlos con el nivel gratuito de [Google AI Studio](https://aistudio.google.com/apikey), añade en tu `.env` local (nunca en Git):

```dotenv
GEMINI_API_KEY=tu-clave
GEMINI_MODEL=gemini-3.5-flash-lite
```

Para probar la interfaz sin clave ni llamadas externas (solo con `APP_ENV=local`):

```dotenv
AYUDANTE_FALSO=true
```

Nunca se envían correos, nombres reales ni mensajes privados a Google. Los registros guardan solo metadatos y hay límites diarios por usuario y globales.

## Estructura del proyecto

```text
subelo-laravel/
├── app/
│   ├── Actions/        # Casos de uso (comentarios, convocatorias, sanciones, mensajes, IA)
│   ├── Console/        # Comandos programados
│   ├── Http/           # Controladores y middleware
│   ├── Livewire/       # Componentes interactivos y Form Objects
│   ├── Models/         # Modelos Eloquent
│   ├── Notifications/  # Notificaciones en base de datos
│   ├── Policies/       # Permisos
│   └── Support/        # Reglas del dominio (reputación, temporadas, mapa, asistente)
├── database/           # Migraciones, factories y seeders
├── resources/          # CSS, JavaScript y vistas Blade
├── routes/             # Rutas web, consola y API
└── tests/              # Tests Feature y Unit
```

## Créditos

- **Autor de esta versión**: Jose Joaquín Carral Fernández.
- **Origen del proyecto**: Súbelo partió de una práctica de la asignatura Programación Web realizada junto a Joaquín Guerra Tocino y Jhonatan Tito García; después he rehecho y ampliado el proyecto (arquitectura, diseño, mapa 3D, mensajería, temporadas, moderación, auditoría, IA y tests).
- **Mapa de España**: contornos simplificados a partir de las líneas límite del **Instituto Geográfico Nacional (IGN)**, con licencia [CC BY 4.0](https://creativecommons.org/licenses/by/4.0/deed.es) (`© Instituto Geográfico Nacional`).
- **Tipografías e iconos**: *Archivo* y *DM Sans* (Fontsource, OFL) y Font Awesome Free (CC BY 4.0 / SIL OFL).
- **Licencia**: [MIT](LICENSE).

[Volver arriba](#súbelo)

---

# English

**The forum for grassroots sports.** Súbelo is a web app where people post match stories, start debates, organize games when a team needs more players, see what is being played in each province on a 3D map of Spain, and compete in a monthly ranking.

> The app interface is in Spanish, since it is made for local sports in Spain.

**Contents:** [Architecture](#system-architecture) · [Screenshots](#screenshots) · [Features](#features) · [Tech stack](#tech-stack) · [Getting started](#getting-started) · [Demo accounts](#demo-accounts) · [Testing](#testing) · [AI](#optional-ai-features-gemini) · [Structure](#project-structure)

## System Architecture

It is a Laravel (MVC) application organized in layers. Permissions are always checked on the server, and the more complex processes live in classes with a single responsibility (*Actions*). Simple operations, such as voting or saving a post, are handled by the component itself.

```mermaid
---
config:
  layout: dagre
  flowchart:
    wrappingWidth: 340
    nodeSpacing: 35
    rankSpacing: 35
    subGraphTitleMargin:
      top: 6
      bottom: 18
---
flowchart TD
    U(["👤 User"])
    UI["🖥️ Browser<br/>Blade · Livewire<br/>Alpine.js · Tailwind CSS<br/>Three.js on the map"]

    subgraph APP["Server · Laravel 12"]
        MW["🛡️ Middleware<br/>session, bans and security headers"]
        C["Controllers<br/>pages"]
        L["Livewire components<br/>and Form Objects"]
        P["🔑 Policies<br/>is it allowed?"]
        A["⚙️ Actions<br/>use cases"]
        S["Support<br/>domain rules"]
        N["🔔 Notifications"]
        M["Eloquent models"]
    end

    DB[("🗄️ MariaDB")]
    IA["✨ Gemini API<br/>(optional)"]
    T(["⏰ Scheduled tasks"])

    U -->|"1. Uses the site"| UI
    UI -->|"2. HTTP request"| MW
    MW -->|"3a. View a page"| C
    MW -->|"3b. Interact"| L
    L -->|"4. Authorize"| P
    P -->|"5. Run"| A
    C --> S
    A --> S
    A --> N
    S --> M
    A --> M
    N --> M
    M -->|"6. Read and save"| DB
    APP -.->|"7. HTML"| UI
    T -.->|"Close the season"| A
    A -.->|"Question and answer<br/>with verified sources"| IA

    classDef cliente fill:#d1fae5,stroke:#047857,color:#052e1c
    classDef servidor fill:#ffffff,stroke:#047857,color:#052e1c
    classDef clave fill:#047857,stroke:#052e1c,color:#ffffff
    classDef externo fill:#fef3c7,stroke:#b45309,color:#451a03
    class U,UI cliente
    class MW,C,L,S,N,M servidor
    class P,A clave
    class DB,IA,T externo
    style APP fill:#ecfdf5,stroke:#047857,color:#052e1c
    linkStyle default stroke:#10b981,stroke-width:2px
```

### Design patterns

| Pattern | Where | What it is for |
|---|---|---|
| **MVC** | `Http/Controllers`, `Models`, `views` | Keeps pages, data and presentation apart |
| **Action** (use cases) | `app/Actions` | One class per process: publish a comment, join a game, apply a sanction, close a season… |
| **Policy** | `app/Policies` | All permissions in one place, always checked on the server |
| **Form Object** | `app/Livewire/Forms` | Creating and editing share the same validation rules |
| **Dependency injection** | `Actions`, `Livewire` | Each class receives what it needs and can be tested on its own |
| **Observer** | Model events and `Listeners` | Deleting content also cleans up its votes, reports and notifications |
| **Gateway** | `Support/Asistente/ClienteGemini` | The external API is isolated in a single class |

### Technical decisions

- **Consistent data:** sensitive operations use transactions and row locking, so two people can't take the last spot in a game and two moderators can't resolve the same report.
- **Performance:** lists load authors, counters and the reader's state without N+1 queries, and there are tests that fail if a page starts running more queries.
- **AI that doesn't make up sources:** the server checks that every post cited by the assistant exists and is one of those it was given.

## Screenshots

| Home page (dark theme) | 3D map (Andalusia, with Seville open) |
|---|---|
| ![Home page in dark theme](subelo-laravel/docs/img/inicio-oscuro.png) | ![3D map showing Andalusia and the Seville panel](subelo-laravel/docs/img/mapa-3d.png) |

| Public profile (sticker album) | Season ranking |
|---|---|
| ![Public profile with player card and medals](subelo-laravel/docs/img/perfil-album.png) | ![Monthly ranking and podium](subelo-laravel/docs/img/ranking.png) |

| Floating assistant (with AI enabled) | Mobile view |
|---|---|
| ![Súbelo floating assistant](subelo-laravel/docs/img/asistente-bot.png) | <img src="subelo-laravel/docs/img/inicio-movil.png" alt="Home page on mobile" width="260"> |

> [!IMPORTANT]
> **The robot (floating assistant) only shows up when you are logged in and AI is enabled.** To try it locally without a key, set `AYUDANTE_FALSO=true` in `.env`. More details in [Optional AI features](#optional-ai-features-gemini).

## Features

- **Home page with four tabs**: *All*, *For you* (based on your sports and the people you follow), *Near you* (by province, no GPS) and *Following*. With search, filters and a compact view.
- **3D map of Spain**: games and stories by region and province, with search, a sport filter and an automatic flat version when the browser doesn't support WebGL.
- **Four types of post**: *Match story*, *Debate*, *Players needed* (with spots, date, calendar export and team chat) and *Looking for a rival*. All of them can include a poll.
- **Threaded comments**: up to three levels, `@user` mentions, a pinned comment and sorting.
- **Public profile as a sticker album**: 3D player card with five levels, six medals, trophies and an activity map.
- **Seasons and ranking**: every month is a season with its own podium. Voting for yourself gives no points.
- **Direct messages and team chat**: with user blocking and reports.
- **Moderation and audit log**: reports, appeals, warnings, suspensions, bans and an audit log that can't be edited.
- **Keyboard and accessibility**: quick search with `Ctrl+K`, shortcuts (`?`), light and dark themes, and support for reduced motion.
- **Optional AI with Gemini**: a writing helper for match stories, a forum assistant with verified sources and a second opinion for moderators. Without an API key the site works just the same.

## Tech stack

| Area | Technologies |
|---|---|
| **Backend** | PHP 8.2+, Laravel 12, Jetstream and Fortify (login and two-factor authentication) |
| **Interface** | Livewire 3, Blade, Alpine.js and Tailwind CSS 4 |
| **3D map** | Three.js (only loaded on the map page) |
| **Database** | MariaDB, in Docker for development |
| **Text editor** | EasyMDE and Parsedown (Markdown in safe mode) |
| **AI** | Google Gemini API (optional) |
| **Quality** | PHPUnit (more than 900 tests), Laravel Pint and GitHub Actions |
| **Build** | Vite 6 |

## Requirements

- **PHP** >= 8.2 with the `pdo_mysql`, `pdo_sqlite`, `mbstring`, `fileinfo` and `gd` extensions
- **Composer** >= 2.6
- **Node.js** >= 20 and **npm** >= 10
- **Docker** and **Docker Compose** (or a local MariaDB 10.11+ / 11 server)

## Getting started

1. Clone the repository and go to the app folder:

```bash
git clone https://github.com/Jose200213/Subelo.git
cd Subelo/subelo-laravel
```

2. Install the dependencies and build the styles and scripts:

```bash
composer install
npm install
npm run build
```

3. Start MariaDB with Docker (it also starts phpMyAdmin at `http://localhost:8080`):

```bash
docker compose up -d
```

> If another MySQL or MariaDB server is already using port `3306` (XAMPP, for example), stop it first.

4. Create `.env`, generate `APP_KEY`, run the migrations, load the sample data and create the `storage` link:

```bash
composer run setup
```

5. Start the development environment:

```bash
composer run dev
```

The app will be running at [http://localhost:8000](http://localhost:8000).

## Demo accounts

`composer run setup` creates these accounts and dozens of other users from different provinces:

| Role | Email | Password | What you can try |
|---|---|---|---|
| Administrator | `admin@admin.com` | `administrador` | Admin panel: reports, appeals, roles and audit log |
| Moderator | `lucia@subelo.test` | `subelo-demo` | Moderation panel: reports and appeals from users |
| Active user | `marcos@subelo.test` | `subelo-demo` | High level profile, personalized tabs, messages and album |
| User | `ana@subelo.test` | `subelo-demo` | Fair play medal, games and messages |
| Suspended user | `pablo@subelo.test` | `subelo-demo` | Suspension notice and pending appeal |

Useful commands:

- `php artisan temporadas:cerrar`: closes finished seasons and awards the trophies (runs on its own every day).
- `php artisan demo:partidos`: refreshes the dates of the sample games.
- `php artisan demo:variar`: removes repeated sample comments.

## Testing

```bash
composer test
```

More than 900 tests on in-memory SQLite. The Gemini API is mocked, so no key or external database is needed. GitHub Actions runs them on every push to `main`.

## Optional AI features (Gemini)

Without `GEMINI_API_KEY`, the AI controls are hidden and blocked on the server. To enable them with the free tier of [Google AI Studio](https://aistudio.google.com/apikey), add this to your local `.env` (never to Git):

```dotenv
GEMINI_API_KEY=your-key
GEMINI_MODEL=gemini-3.5-flash-lite
```

To try the interface without a key or external calls (only with `APP_ENV=local`):

```dotenv
AYUDANTE_FALSO=true
```

Emails, real names and private messages are never sent to Google. Logs only store metadata, and there are daily limits per user and for the whole site.

## Project structure

```text
subelo-laravel/
├── app/
│   ├── Actions/        # Use cases (comments, games, sanctions, messages, AI)
│   ├── Console/        # Scheduled commands
│   ├── Http/           # Controllers and middleware
│   ├── Livewire/       # Interactive components and Form Objects
│   ├── Models/         # Eloquent models
│   ├── Notifications/  # Database notifications
│   ├── Policies/       # Permissions
│   └── Support/        # Domain rules (reputation, seasons, map, assistant)
├── database/           # Migrations, factories and seeders
├── resources/          # CSS, JavaScript and Blade views
├── routes/             # Web, console and API routes
└── tests/              # Feature and Unit tests
```

## Credits

- **Author of this version**: Jose Joaquín Carral Fernández.
- **Origin of the project**: Súbelo started as an assignment for a Web Programming course, done together with Joaquín Guerra Tocino and Jhonatan Tito García. I later rebuilt and extended it (architecture, design, 3D map, messaging, seasons, moderation, audit log, AI and tests).
- **Map of Spain**: simplified outlines based on boundary data from the **Instituto Geográfico Nacional (IGN)**, under the [CC BY 4.0](https://creativecommons.org/licenses/by/4.0/) license (`© Instituto Geográfico Nacional`).
- **Fonts and icons**: *Archivo* and *DM Sans* (Fontsource, OFL) and Font Awesome Free (CC BY 4.0 / SIL OFL).
- **License**: [MIT](LICENSE).

[Back to top](#súbelo)
