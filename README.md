# Súbelo

[![CI](https://github.com/Jose200213/Subelo/actions/workflows/ci.yml/badge.svg)](https://github.com/Jose200213/Subelo/actions/workflows/ci.yml)
![PHP 8.2+](https://img.shields.io/badge/PHP-8.2+-777BB4?logo=php&logoColor=white)
![Laravel 12](https://img.shields.io/badge/Laravel-12-FF2D20?logo=laravel&logoColor=white)
![Livewire 3](https://img.shields.io/badge/Livewire-3-FB70A9?logo=livewire&logoColor=white)
![Tailwind CSS 4](https://img.shields.io/badge/Tailwind_CSS-4-06B6D4?logo=tailwindcss&logoColor=white)
![MariaDB](https://img.shields.io/badge/MariaDB-003545?logo=mariadb&logoColor=white)
![Three.js](https://img.shields.io/badge/Three.js-000000?logo=threedotjs&logoColor=white)

**[Español](#español)** | **[English](#english)**

Foro para el deporte de barrio: crónicas, partidos, un mapa 3D de España y un ranking mensual.<br>
*A forum for local sports: match stories, games, a 3D map of Spain and a monthly ranking.*

![Portada de Súbelo](subelo-laravel/docs/img/inicio-claro.png)

## Demo

Recorrido de dos minutos y medio por las pantallas y funcionalidades más destacadas.<br>
*A two and a half minute tour of the main screens and features.*

https://github.com/user-attachments/assets/84ad173d-024e-44e2-b8a2-d937bf90fc2f

## Capturas / Screenshots

| Portada en tema oscuro / Home page, dark theme | Mapa 3D / 3D map |
|---|---|
| ![Portada en tema oscuro](subelo-laravel/docs/img/inicio-oscuro.png) | ![Mapa 3D con Andalucía y la hoja de Sevilla](subelo-laravel/docs/img/mapa-3d.png) |

| Perfil público / Public profile | Ranking de temporada / Season ranking |
|---|---|
| ![Perfil público con cromo y medallas](subelo-laravel/docs/img/perfil-album.png) | ![Ranking mensual y podio](subelo-laravel/docs/img/ranking.png) |

| Asistente con IA / AI assistant | Móvil / Mobile |
|---|---|
| ![Asistente flotante de Súbelo](subelo-laravel/docs/img/asistente-bot.png) | <img src="subelo-laravel/docs/img/inicio-movil.png" alt="Portada en móvil" width="260"> |

---

## Español

Súbelo es una aplicación web para publicar crónicas de partidos, abrir debates, organizar partidos cuando faltan jugadores, ver qué se juega en cada provincia en un mapa 3D de España y competir cada mes en un ranking por temporadas.

[Qué incluye](#qué-incluye) · [Tecnologías](#tecnologías) · [Arquitectura](#arquitectura-del-sistema) · [Instalación](#instalación-en-local) · [Cuentas de ejemplo](#cuentas-de-ejemplo) · [Tests](#tests) · [IA](#funciones-opcionales-de-ia) · [Estructura](#estructura-del-proyecto)

### Qué incluye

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

> [!IMPORTANT]
> El robot (asistente flotante) solo aparece con la sesión iniciada y la IA activada. Para probarlo en local sin clave, pon `AYUDANTE_FALSO=true` en `.env`. Más detalles en [Funciones opcionales de IA](#funciones-opcionales-de-ia).

### Tecnologías

**Backend**
- PHP 8.2+ y Laravel 12
- Jetstream y Fortify: registro, acceso y verificación en dos pasos

**Frontend**
- Livewire 3, Blade y Alpine.js
- Tailwind CSS 4 y Vite 6
- Three.js para el mapa 3D (solo se carga en esa página)
- EasyMDE y Parsedown para escribir y mostrar Markdown

**Base de datos**
- MariaDB, en Docker para desarrollo

**IA**
- Gemini API (opcional)

**Testing y calidad**
- PHPUnit, Laravel Pint y GitHub Actions

### Arquitectura del sistema

Es una aplicación Laravel (MVC) organizada por capas. Los permisos se comprueban siempre en el servidor y los procesos con más lógica están en clases propias (*Actions*). Las operaciones sencillas, como votar o guardar una publicación, las resuelve el propio componente.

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
        C["Controllers<br/>páginas"]
        L["Livewire components<br/>y Form Objects"]
        P["🔑 Policies<br/>¿tiene permiso?"]
        A["⚙️ Actions<br/>casos de uso y transacciones"]
        S["Support<br/>reglas del dominio"]
        N["🔔 Notifications"]
        M["Eloquent Models"]
    end

    DB[("🗄️ MariaDB")]
    IA["✨ Gemini API<br/>(opcional)"]
    T(["⏰ Scheduler"])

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

#### Design patterns

- **Action** (`app/Actions`): una clase por proceso, como publicar un comentario, apuntarse a un partido o aplicar una sanción.
- **Policy** (`app/Policies`): reúne los permisos de cada rol, siempre comprobados en el servidor.
- **Form Object** (`app/Livewire/Forms`): crear y editar comparten las mismas reglas de validación.
- **Gateway** (`ClienteGemini`): toda la comunicación con la API de Gemini está en una sola clase.

#### Decisiones técnicas

- Las operaciones delicadas usan transacciones y bloqueo de filas: dos personas no pueden ocupar la última plaza de un partido ni dos moderadores resolver el mismo reporte.
- Los listados evitan el problema N+1, y hay tests que fallan si una página empieza a hacer más consultas.
- El servidor comprueba las citas del asistente: solo se muestran publicaciones que existen y que se le enviaron a la IA.

### Requisitos

- **PHP** >= 8.2 con las extensiones `pdo_mysql`, `pdo_sqlite`, `mbstring`, `fileinfo` y `gd`
- **Composer** >= 2.6
- **Node.js** >= 20 y **npm** >= 10
- **Docker** y **Docker Compose** (o un servidor MariaDB 10.11+ / 11 en local)

### Instalación en local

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

### Cuentas de ejemplo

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

### Tests

```bash
composer test
```

Más de 900 tests sobre SQLite en memoria. La API de Gemini se simula, así que no hace falta clave ni base de datos externa. GitHub Actions los ejecuta en cada subida a `main`.

### Funciones opcionales de IA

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

### Estructura del proyecto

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

### Autor

Jose Joaquín Carral Fernández.

Súbelo nació como un proyecto universitario en grupo, desarrollado junto a Joaquín Guerra Tocino y Jhonatan Tito García. Posteriormente rehíce y amplié la aplicación por mi cuenta.

Contornos del mapa: © Instituto Geográfico Nacional, simplificados ([CC BY 4.0](https://creativecommons.org/licenses/by/4.0/deed.es)).

[Volver arriba](#súbelo)

---

## English

Súbelo is a web app where people post match stories, start debates, organize games when a team needs more players, see what is being played in each province on a 3D map of Spain, and compete in a monthly ranking. The app interface is in Spanish.

[Features](#features) · [Tech stack](#tech-stack) · [Architecture](#system-architecture) · [Getting started](#getting-started) · [Demo accounts](#demo-accounts) · [Testing](#testing) · [AI](#optional-ai-features) · [Structure](#project-structure)

### Features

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

> [!IMPORTANT]
> The robot (floating assistant) only shows up when you are logged in and AI is enabled. To try it locally without a key, set `AYUDANTE_FALSO=true` in `.env`. More details in [Optional AI features](#optional-ai-features).

### Tech stack

**Backend**
- PHP 8.2+ and Laravel 12
- Jetstream and Fortify: sign-up, login and two-factor authentication

**Frontend**
- Livewire 3, Blade and Alpine.js
- Tailwind CSS 4 and Vite 6
- Three.js for the 3D map (only loaded on that page)
- EasyMDE and Parsedown to write and display Markdown

**Database**
- MariaDB, in Docker for development

**AI**
- Gemini API (optional)

**Testing and quality**
- PHPUnit, Laravel Pint and GitHub Actions

### System Architecture

It is a Laravel (MVC) application organized in layers. Permissions are always checked on the server, and the more complex processes have their own classes (*Actions*). Simple operations, such as voting or saving a post, are handled by the component itself.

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
        A["⚙️ Actions<br/>use cases and transactions"]
        S["Support<br/>domain rules"]
        N["🔔 Notifications"]
        M["Eloquent Models"]
    end

    DB[("🗄️ MariaDB")]
    IA["✨ Gemini API<br/>(optional)"]
    T(["⏰ Scheduler"])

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

#### Design patterns used

- **Action** (`app/Actions`): one class per process, such as publishing a comment, joining a game or applying a sanction.
- **Policy** (`app/Policies`): keeps the permissions of each role together, always checked on the server.
- **Form Object** (`app/Livewire/Forms`): creating and editing share the same validation rules.
- **Gateway** (`ClienteGemini`): all communication with the Gemini API is in a single class.

#### Technical decisions

- Sensitive operations use transactions and row locking: two people can't take the last spot in a game, and two moderators can't resolve the same report.
- Lists avoid the N+1 problem, and there are tests that fail if a page starts running more queries.
- The server checks the assistant's citations: it only shows posts that exist and that were sent to the AI.

### Requirements

- **PHP** >= 8.2 with the `pdo_mysql`, `pdo_sqlite`, `mbstring`, `fileinfo` and `gd` extensions
- **Composer** >= 2.6
- **Node.js** >= 20 and **npm** >= 10
- **Docker** and **Docker Compose** (or a local MariaDB 10.11+ / 11 server)

### Getting started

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

### Demo accounts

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

### Testing

```bash
composer test
```

More than 900 tests on in-memory SQLite. The Gemini API is mocked, so no key or external database is needed. GitHub Actions runs them on every push to `main`.

### Optional AI features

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

### Project structure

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

### Author

Jose Joaquín Carral Fernández.

Súbelo started as a university group project, developed with Joaquín Guerra Tocino and Jhonatan Tito García. I later rebuilt and extended the application on my own.

Map outlines: © Instituto Geográfico Nacional, simplified ([CC BY 4.0](https://creativecommons.org/licenses/by/4.0/)).

[Back to top](#súbelo)
