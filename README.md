# Súbelo

[![CI](https://github.com/Jose200213/Subelo/actions/workflows/ci.yml/badge.svg)](https://github.com/Jose200213/Subelo/actions/workflows/ci.yml)

**El foro del deporte de barrio.** Aplicación web en Laravel 12 + Livewire 3 + Tailwind CSS 4 para publicar crónicas en Markdown, abrir debates, organizar partidos cuando faltan jugadores, explorar la actividad deportiva por provincia en un mapa 3D de España y competir cada mes en el ranking de temporadas.

![Portada de Súbelo en tema claro](subelo-laravel/docs/img/inicio-claro.png)

## Demo

Recorrido rápido de 1 minuto por algunas pantallas (el proyecto incluye también convocatorias con chat del equipo, encuestas, comentarios en hilos, moderación y auditoría y más cosas).

https://github.com/user-attachments/assets/ed3824a0-9d96-4bc2-9815-fb94b6ebcf9a


## Capturas

| Portada (tema oscuro) | Mapa 3D (Andalucía y hoja de Sevilla) |
|---|---|
| ![Portada en tema oscuro](subelo-laravel/docs/img/inicio-oscuro.png) | ![Mapa 3D con Andalucía y hoja lateral de Sevilla](subelo-laravel/docs/img/mapa-3d.png) |

| Perfil público (álbum de cromos) | Ranking de temporada |
|---|---|
| ![Perfil público con cromo y medallas](subelo-laravel/docs/img/perfil-album.png) | ![Ranking mensual y podio](subelo-laravel/docs/img/ranking.png) |

> [!IMPORTANT]
> **El robot (asistente flotante) solo aparece con la sesión iniciada y la IA activada.** Sin IA no se ve. Para probarlo en local sin clave, pon `AYUDANTE_FALSO=true` en `.env`; con clave real, `GEMINI_API_KEY`. Más detalles en [Funciones opcionales de IA](#funciones-opcionales-de-ia-gemini).

| Asistente flotante (tecla `B`, con la IA activada) | Vista móvil (390 px) |
|---|---|
| ![Asistente flotante de Súbelo](subelo-laravel/docs/img/asistente-bot.png) | <img src="subelo-laravel/docs/img/inicio-movil.png" alt="Portada en móvil a 390 px" width="260"> |

## Qué incluye

- **Portada con cuatro pestañas (`/`)**: *Todos* (con MVP de la semana y líder de temporada), *Para ti* (según los deportes con los que interactúas y la gente a la que sigues), *Cerca de ti* (filtrado por tu provincia, sin GPS) y *Siguiendo*. Incluye buscador por texto o autor, filtros por deporte, tipo y fechas, ordenación y vista compacta.
- **Mapa 3D de España (`/mapa`)**: maqueta interactiva con Three.js (y mapa plano SVG automático sin WebGL o al reducir movimiento), cifras por comunidad y provincia, buscador por provincia, ciudad o isla, filtro por deporte, hoja lateral de partidos/crónicas y vista en lista accesible.
- **Cuatro tipos de publicación + encuestas**:
  - *Crónica* con botón «Yo estuve allí» y sello de resultado verificado.
  - *Debate* para comentar normas, material o ligas.
  - *Faltan jugadores* con plazas limitadas, fecha y hora, exportación a Google Calendar / `.ics` y **chat del equipo** para los apuntados.
  - *Busco rival* para concertar amistosos.
  - Cualquier publicación admite una encuesta integrada.
- **Comentarios en hilos**: hasta tres niveles de respuestas, menciones `@usuario`, comentario destacado por el autor y ordenación (*Mejores*, *Recientes* o *Antiguos*) sin recargar la página.
- **Perfil público en formato álbum (`/u/{usuario}`)**: doble página con cromo 3D giratorio (cinco acabados según el nivel: Debutante, Suplente, Titular, Crack y Leyenda), seis medallas coleccionables, chapitas, escalera de puntos, «Su mejor post», trofeos de temporada y mapa de actividad de 26 semanas.
- **Temporadas y ranking (`/ranking`, `/temporadas`)**: cada mes natural es una temporada con podio automático (oro, plata y bronce) y archivo histórico. Los autovotos nunca suman reputación, medallas ni MVP.
- **Mensajes directos y chat del equipo (`/mensajes`)**: texto plano estricto (sin HTML ni enlaces automáticos), contexto de publicación, bloqueos entre usuarios y reportes con contexto acotado.
- **Moderación y auditoría (`/moderation-panel`, `/admin-panel`)**: colas de reportes y apelaciones, avisos, suspensiones y baneos con historial, registro de auditoría de solo inserción y resumen de actividad del equipo para administración.
- **Teclado y accesibilidad**: búsqueda rápida con `Ctrl+K` o `/` (publicaciones, usuarios y provincias), atajos de teclado (`?`), tema claro/oscuro, objetivos táctiles de 44 px y soporte de `prefers-reduced-motion`.
- **Funciones opcionales de IA con Gemini**: ayudante para convertir notas en borradores Markdown, asistente del foro con citas verificadas y segunda opinión orientativa para moderadores. **Sin clave de API la web funciona exactamente igual y los controles de IA no aparecen.**

## Tecnologías

- **Backend**: PHP 8.2+, Laravel 12, Jetstream 5 y Fortify (autenticación y 2FA).
- **Interfaz**: Livewire 3, Blade y Alpine.js.
- **Estilos**: Tailwind CSS 4 con tokens semánticos propios para modo claro y oscuro.
- **Cliente y gráficos**: Vite 6, Three.js 0.187 (carga diferida solo en `/mapa`), EasyMDE y Parsedown en modo seguro.
- **Base de datos**: MariaDB en Docker (los tests corren sobre SQLite en memoria).
- **Calidad**: PHPUnit (más de 900 tests) y Laravel Pint.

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

> Si ya tienes otro MySQL o MariaDB usando el puerto `3306` (por ejemplo XAMPP), páralo antes o ajusta `DB_PORT` en `.env`.

4. Crea `.env`, genera `APP_KEY`, aplica las migraciones, carga los datos de ejemplo y crea el enlace de `storage`:

```bash
composer run setup
```

> Si prefieres lanzarlo paso a paso: `cp .env.example .env`, `php artisan key:generate`, `php artisan migrate`, `php artisan db:seed` y `php artisan storage:link`.

5. Arranca el entorno de desarrollo (servidor, cola, logs, Vite y tareas programadas):

```bash
composer run dev
```

La aplicación queda abierta en [http://localhost:8000](http://localhost:8000).

## Cuentas de ejemplo

`composer run setup` (o `php artisan db:seed`) crea de forma idempotente estas cuentas principales y decenas de cuentas adicionales de comunidad repartidas por provincias (todas con contraseña `subelo-demo`, consultables en phpMyAdmin):

| Rol | Correo | Contraseña | Qué permite probar |
|---|---|---|---|
| Administrador | `admin@admin.com` | `administrador` | `/admin-panel`: reportes, apelaciones, roles, auditoría y actividad del equipo |
| Moderadora | `lucia@subelo.test` | `subelo-demo` | `/moderation-panel`: reportes y apelaciones de usuarios normales |
| Usuario activo | `marcos@subelo.test` | `subelo-demo` | Nivel Crack, pestañas *Para ti* / *Cerca de ti* / *Siguiendo*, mensajes y álbum |
| Usuaria | `ana@subelo.test` | `subelo-demo` | Medalla «Juego limpio», convocatorias y mensajes |
| Usuario suspendido | `pablo@subelo.test` | `subelo-demo` | Aviso de suspensión activa y apelación pendiente |

Comandos útiles incluidos:
- `php artisan temporadas:cerrar` — cierra temporadas vencidas y entrega trofeos (programado a diario a las 00:10).
- `php artisan demo:partidos` — renueva las fechas de convocatorias demo para mantener actividad futura en el mapa.
- `php artisan demo:variar` — limpia comentarios demo repetidos sin tocar cuentas reales.

## Tests

```bash
composer test
```

Ejecuta más de 900 tests sobre SQLite en memoria y simula Gemini con `Http::fake`, sin necesitar base de datos externa ni clave de API.

## Funciones opcionales de IA (Gemini)

Sin `GEMINI_API_KEY` en `.env`, los controles de IA permanecen ocultos y bloqueados en el servidor. Para probarlos con el nivel gratuito de [Google AI Studio](https://aistudio.google.com/apikey), añade en tu `.env` local (nunca en Git):

```dotenv
GEMINI_API_KEY=tu-clave
GEMINI_MODEL=gemini-3.5-flash-lite
```

Para probar la interfaz en local sin clave ni llamadas externas (`APP_ENV=local`):

```dotenv
AYUDANTE_FALSO=true
```

Nunca se envían correos, nombres reales ni mensajes privados a Google. Los logs guardan únicamente metadatos (usuario, estado HTTP y duración) y hay límites diarios por usuario y globales.

## Estructura

```text
subelo-laravel/
├── app/
│   ├── Actions/        # Casos de uso (votos, convocatorias, sanciones, mensajes, IA)
│   ├── Console/        # Comandos programados (temporadas:cerrar, demo:partidos, demo:variar)
│   ├── Http/           # Controladores y middlewares (roles, baneo, cabeceras de seguridad)
│   ├── Livewire/       # Componentes interactivos y Form Objects
│   ├── Models/         # Modelos Eloquent y scopes sin N+1
│   ├── Notifications/  # Notificaciones en base de datos
│   ├── Policies/       # Autorización en servidor
│   └── Support/        # Lógica de dominio (Reputacion, Mapa, ParaTi, Limpieza, Asistente)
├── database/           # 38 migraciones, factories y seeders reproducibles
├── docs/img/           # Capturas del README
├── resources/
│   ├── css/            # Estilos divididos por módulos (tokens, componentes, álbum, mapa)
│   ├── js/             # Interacciones, álbum, atajos, mapa 3D y asistente
│   └── views/          # Plantillas Blade, parciales y componentes
├── routes/             # Rutas web, consola y API
└── tests/              # Suite Feature y Unit
```

## Créditos y autores

- **Autor de esta versión**: Jose Joaquín Carral Fernández.
- **Origen del proyecto**: Súbelo partió de una práctica inicial de la asignatura Programación Web realizada junto a Joaquín Guerra Tocino y Jhonatan Tito García; posteriormente he rehecho y ampliado el proyecto (arquitectura, diseño, mapa 3D, mensajería, temporadas, moderación, auditoría, IA y suite de tests).
- **Cartografía del mapa de España**: contornos provinciales y autonómicos simplificados a partir de las líneas límite del **Instituto Geográfico Nacional (IGN)**, bajo licencia [CC BY 4.0](https://creativecommons.org/licenses/by/4.0/deed.es) (`© Instituto Geográfico Nacional`).
- **Tipografías e iconos**: *Archivo* y *DM Sans* (Fontsource, OFL) y Font Awesome Free (CC BY 4.0 / SIL OFL), servidos localmente.

## Licencia

Distribuido bajo licencia [MIT](LICENSE).
