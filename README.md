# Súbelo

[![CI](https://github.com/Jose200213/Subelo/actions/workflows/ci.yml/badge.svg)](https://github.com/Jose200213/Subelo/actions/workflows/ci.yml)
![PHP 8.2+](https://img.shields.io/badge/PHP-8.2+-777BB4?logo=php&logoColor=white)
![Laravel 12](https://img.shields.io/badge/Laravel-12-FF2D20?logo=laravel&logoColor=white)
![Livewire 3](https://img.shields.io/badge/Livewire-3-FB70A9?logo=livewire&logoColor=white)
![Tailwind CSS 4](https://img.shields.io/badge/Tailwind_CSS-4-06B6D4?logo=tailwindcss&logoColor=white)
![MariaDB](https://img.shields.io/badge/MariaDB-003545?logo=mariadb&logoColor=white)
![Three.js](https://img.shields.io/badge/Three.js-000000?logo=threedotjs&logoColor=white)

Español | [English](README.en.md)

Súbelo es un foro para el deporte de barrio. Puedes contar cómo fue tu partido, buscar jugadores cuando falta gente, ver en un mapa 3D qué se juega en cada provincia de España y competir cada mes en un ranking.

![Portada de Súbelo](subelo-laravel/docs/img/inicio-claro.png)

## Demo

Recorrido de dos minutos y medio por las pantallas y funcionalidades más destacadas.

https://github.com/user-attachments/assets/84ad173d-024e-44e2-b8a2-d937bf90fc2f

## Qué incluye

- Publicaciones de cuatro tipos: crónicas, debates, «faltan jugadores» y «busco rival», con encuestas y comentarios en hilos.
- Convocatorias con plazas limitadas, fecha para añadir al calendario y chat del equipo.
- Mapa 3D de España con los partidos y crónicas de cada provincia.
- Ranking mensual por temporadas, niveles y medallas en el perfil.
- Mensajes directos, seguidores, notificaciones y búsqueda rápida con `Ctrl+K`.
- Moderación con reportes, sanciones, apelaciones y registro de auditoría.
- Asistente con IA (opcional) que responde dudas citando publicaciones reales del foro.

## Capturas

| Portada (tema oscuro) | Mapa 3D |
|---|---|
| ![Portada en tema oscuro](subelo-laravel/docs/img/inicio-oscuro.png) | ![Mapa 3D con Andalucía y Sevilla](subelo-laravel/docs/img/mapa-3d.png) |

| Perfil | Ranking |
|---|---|
| ![Perfil con cromo y medallas](subelo-laravel/docs/img/perfil-album.png) | ![Ranking mensual y podio](subelo-laravel/docs/img/ranking.png) |

| Asistente | Móvil |
|---|---|
| ![Asistente de Súbelo](subelo-laravel/docs/img/asistente-bot.png) | <img src="subelo-laravel/docs/img/inicio-movil.png" alt="Portada en móvil" width="260"> |

## Tecnologías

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

## Cómo funciona por dentro

Los componentes de Livewire reciben lo que hace el usuario, las *policies* comprueban si tiene permiso y los procesos con más lógica están en clases separadas (`app/Actions`). Algunos detalles:

- Dos personas no pueden quedarse con la última plaza de un partido a la vez, porque la base de datos bloquea la publicación mientras se apuntan.
- Las listas cargan autor, votos y comentarios en pocas consultas, y hay tests que fallan si una página empieza a hacer más.
- El asistente solo puede citar publicaciones que existen: el servidor revisa cada cita antes de mostrarla.

## Instalación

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

### Activar el asistente

El asistente (el robot de abajo a la derecha) viene apagado y la web funciona igual sin él. Para verlo, cambia una de estas líneas en el `.env` e inicia sesión:

```dotenv
# Respuestas simuladas, sin clave
AYUDANTE_FALSO=true

# Respuestas reales, con una clave gratuita de Google AI Studio
GEMINI_API_KEY=tu-clave
```

## Autor

Jose Joaquín Carral Fernández.

Súbelo empezó como un trabajo de universidad con Joaquín Guerra Tocino y Jhonatan Tito García. Después lo rehíce y amplié por mi cuenta.

Los contornos del mapa proceden del [Instituto Geográfico Nacional](https://www.ign.es) (CC BY 4.0).
