# Súbelo

[![CI](https://github.com/Jose200213/Subelo/actions/workflows/ci.yml/badge.svg)](https://github.com/Jose200213/Subelo/actions/workflows/ci.yml)
![PHP 8.2+](https://img.shields.io/badge/PHP-8.2+-777BB4?logo=php&logoColor=white)
![Laravel 12](https://img.shields.io/badge/Laravel-12-FF2D20?logo=laravel&logoColor=white)
![Livewire 3](https://img.shields.io/badge/Livewire-3-FB70A9?logo=livewire&logoColor=white)
![Tailwind CSS 4](https://img.shields.io/badge/Tailwind_CSS-4-06B6D4?logo=tailwindcss&logoColor=white)
![MariaDB](https://img.shields.io/badge/MariaDB-003545?logo=mariadb&logoColor=white)
![Three.js](https://img.shields.io/badge/Three.js-000000?logo=threedotjs&logoColor=white)

**[Español](#español)** | **[English](#english)**

![Portada de Súbelo](subelo-laravel/docs/img/inicio-claro.png)

## Demo

Recorrido de dos minutos y medio por las pantallas principales. / A two and a half minute tour of the main screens.

https://github.com/user-attachments/assets/84ad173d-024e-44e2-b8a2-d937bf90fc2f

## Capturas / Screenshots

| Portada / Home | Mapa 3D / 3D map |
|---|---|
| ![Portada en tema oscuro](subelo-laravel/docs/img/inicio-oscuro.png) | ![Mapa 3D con Andalucía y Sevilla](subelo-laravel/docs/img/mapa-3d.png) |

| Perfil / Profile | Ranking |
|---|---|
| ![Perfil con cromo y medallas](subelo-laravel/docs/img/perfil-album.png) | ![Ranking mensual y podio](subelo-laravel/docs/img/ranking.png) |

| Asistente / Assistant | Móvil / Mobile |
|---|---|
| ![Asistente de Súbelo](subelo-laravel/docs/img/asistente-bot.png) | <img src="subelo-laravel/docs/img/inicio-movil.png" alt="Portada en móvil" width="260"> |

## Español

Súbelo es un foro para el deporte de barrio. Puedes contar cómo fue tu partido, buscar jugadores cuando falta gente, ver en un mapa 3D qué se juega en cada provincia de España y competir cada mes en un ranking.

### Qué incluye

- Publicaciones de cuatro tipos: crónicas, debates, «faltan jugadores» y «busco rival», con encuestas y comentarios en hilos.
- Convocatorias con plazas limitadas, fecha para añadir al calendario y chat del equipo.
- Mapa 3D de España con los partidos y crónicas de cada provincia.
- Ranking mensual por temporadas, niveles y medallas en el perfil.
- Mensajes directos, seguidores, notificaciones y búsqueda rápida con `Ctrl+K`.
- Moderación con reportes, sanciones, apelaciones y registro de auditoría.
- Asistente con IA (opcional) que responde dudas citando publicaciones reales del foro.

### Tecnologías

**Backend**
- PHP 8.2 y Laravel 12
- Jetstream y Fortify para el registro, el acceso y la verificación en dos pasos

**Frontend**
- Livewire 3, Blade y Alpine.js
- Tailwind CSS 4
- Three.js para el mapa

**Datos e IA**
- MariaDB con Docker
- API de Gemini (opcional)

**Tests**
- PHPUnit, con más de 900 tests que se ejecutan en GitHub Actions en cada subida

### Cómo funciona por dentro

Los componentes de Livewire reciben lo que hace el usuario, las *policies* comprueban si tiene permiso y los procesos con más lógica están en clases separadas (`app/Actions`). Algunos detalles:

- Dos personas no pueden quedarse con la última plaza de un partido a la vez, porque la base de datos bloquea la publicación mientras se apuntan.
- Las listas cargan autor, votos y comentarios en pocas consultas, y hay tests que fallan si una página empieza a hacer más.
- El asistente solo puede citar publicaciones que existen: el servidor revisa cada cita antes de mostrarla.

### Instalación

Necesitas PHP 8.2 o superior (con `pdo_mysql`, `pdo_sqlite`, `mbstring`, `fileinfo` y `gd`), Composer, Node.js 20 o superior y Docker.

```bash
git clone https://github.com/Jose200213/Subelo.git
cd Subelo/subelo-laravel
docker compose up -d
composer install
npm install
npm run build
composer run setup
composer run dev
```

`composer run setup` crea el `.env`, las tablas y los datos de ejemplo. La web queda en [http://localhost:8000](http://localhost:8000).

> Si ya tienes otro MySQL en el puerto 3306 (por ejemplo, el de XAMPP), páralo antes.

Cuentas para probar:

| Rol | Correo | Contraseña |
|---|---|---|
| Administrador | `admin@admin.com` | `administrador` |
| Moderadora | `lucia@subelo.test` | `subelo-demo` |
| Usuario | `marcos@subelo.test` | `subelo-demo` |

Para pasar los tests: `composer test`.

#### Activar el asistente

El asistente (el robot de abajo a la derecha) viene apagado y la web funciona igual sin él. Para verlo, cambia una de estas líneas en el `.env` e inicia sesión:

```dotenv
# Respuestas simuladas, sin clave
AYUDANTE_FALSO=true

# Respuestas reales, con una clave gratuita de Google AI Studio
GEMINI_API_KEY=tu-clave
```

### Autor

Jose Joaquín Carral Fernández.

Súbelo empezó como un trabajo de universidad con Joaquín Guerra Tocino y Jhonatan Tito García. Después lo rehíce y amplié por mi cuenta.

Los contornos del mapa proceden del [Instituto Geográfico Nacional](https://www.ign.es) (CC BY 4.0).

## English

Súbelo is a forum for local sports. You can tell how your game went, find players when someone is missing, see what is being played in each province on a 3D map of Spain and compete in a monthly ranking.

The app itself is in Spanish.

### Features

- Four types of post: match stories, debates, "players needed" and "looking for a rival", with polls and threaded comments.
- Games with limited spots, a date you can add to your calendar and a team chat.
- 3D map of Spain with the games and stories of each province.
- Monthly ranking by seasons, plus levels and medals on each profile.
- Direct messages, followers, notifications and quick search with `Ctrl+K`.
- Moderation with reports, sanctions, appeals and an audit log.
- Optional AI assistant that answers questions using real posts from the forum.

### Tech stack

**Backend**
- PHP 8.2 and Laravel 12
- Jetstream and Fortify for sign-up, login and two-factor authentication

**Frontend**
- Livewire 3, Blade and Alpine.js
- Tailwind CSS 4
- Three.js for the map

**Data and AI**
- MariaDB with Docker
- Gemini API (optional)

**Testing**
- PHPUnit, with more than 900 tests that run on GitHub Actions on every push

### How it works

Livewire components handle what the user does, policies check whether they are allowed to do it, and the more complex processes live in separate classes (`app/Actions`). Some details:

- Two people can't take the last spot in a game at the same time, because the database locks the post while they sign up.
- Lists load authors, votes and comments in a few queries, and there are tests that fail if a page starts making more.
- The assistant can only cite posts that exist: the server checks every citation before showing it.

### Getting started

You need PHP 8.2 or higher (with `pdo_mysql`, `pdo_sqlite`, `mbstring`, `fileinfo` and `gd`), Composer, Node.js 20 or higher and Docker.

```bash
git clone https://github.com/Jose200213/Subelo.git
cd Subelo/subelo-laravel
docker compose up -d
composer install
npm install
npm run build
composer run setup
composer run dev
```

`composer run setup` creates the `.env` file, the tables and the sample data. The app runs at [http://localhost:8000](http://localhost:8000).

> If another MySQL server is already using port 3306 (XAMPP, for example), stop it first.

Accounts you can use:

| Role | Email | Password |
|---|---|---|
| Administrator | `admin@admin.com` | `administrador` |
| Moderator | `lucia@subelo.test` | `subelo-demo` |
| User | `marcos@subelo.test` | `subelo-demo` |

To run the tests: `composer test`.

#### Turning on the assistant

The assistant (the robot in the bottom right corner) is off by default and the app works the same without it. To see it, change one of these lines in `.env` and log in:

```dotenv
# Simulated answers, no key needed
AYUDANTE_FALSO=true

# Real answers, with a free key from Google AI Studio
GEMINI_API_KEY=your-key
```

### Author

Jose Joaquín Carral Fernández.

Súbelo started as a university assignment with Joaquín Guerra Tocino and Jhonatan Tito García. I later rebuilt and extended it on my own.

The map outlines come from the [Instituto Geográfico Nacional](https://www.ign.es) (CC BY 4.0).
