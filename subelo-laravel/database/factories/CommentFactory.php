<?php

namespace Database\Factories;

use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Comentarios cortos y naturales de aficionados (una sola frase completa).
 *
 * @extends Factory<Comment>
 */
class CommentFactory extends Factory
{
    private const FRASES = [
        '¡Qué partidazo!',
        'Estuve en la grada y el ambiente fue increíble.',
        'Enhorabuena a todo el equipo, se lo han currado.',
        'Muy buena crónica, gracias por compartirla.',
        'El árbitro no estuvo muy fino, la verdad.',
        '¿Alguien sabe a qué hora es el próximo partido?',
        'Ojalá hubiera más torneos así en el barrio.',
        'Mi hijo juega en el infantil y está encantado.',
        'Se notó el trabajo de toda la semana.',
        'Faltó un poco de suerte al final.',
        'Qué bien que se mueva el deporte base.',
        'La segunda parte fue otra historia.',
        'Ese último punto fue de otro nivel.',
        'Repetimos el año que viene seguro.',
        'Buen ambiente y buena merienda, ¿qué más se puede pedir?',
        'Hay que cuidar más las instalaciones, el suelo estaba fatal.',
        'Gran temporada, a por el ascenso.',
        'Me quedo con la actitud del equipo.',
        'Vaya defensa en los minutos finales.',
        'Para el próximo me apunto como voluntario.',
        'Si alguien tiene fotos que las suba, por favor.',
        'No pude ir, pero lo seguí por el grupo del club.',
        'Qué nivel tiene la cantera este año.',
        'Hay que seguir así, paso a paso.',
        'El rival salió fortísimo, pero supisteis aguantar el tirón.',
        'Qué alegría ver las gradas llenas un domingo por la mañana.',
        'Los cambios tras el descanso le dieron otro aire al partido.',
        'Da gusto jugar contra equipos que compiten así de limpio.',
        'Si seguís con esa intensidad en defensa será difícil ganarnos.',
        'Me encantó el gesto de deportividad al terminar el encuentro.',
        'A ver si el ayuntamiento arregla los focos antes de noviembre.',
        'Con el viento que hacía hoy tiene doble mérito jugar tan bien.',
        'Ese parcial justo antes del descanso fue clave para creer.',
        'Qué buen debut de los chavales que subieron del juvenil.',
        'Se echaba de menos una jornada tan igualada en el pabellón.',
        'Para el partido de vuelta habrá que llevar refuerzos desde el banquillo.',
        'Un punto fuera de casa siempre suma cuando la liga está tan apretada.',
        'Me apunto a bajar el sábado a animar desde el calentamiento.',
        'Qué importante empezar enchufados para no ir siempre a remolque.',
        'Al final el físico se notó y ahí estuvisteis un punto por encima.',
        'Buenísimo detalle acordarse de la gente que ayuda fuera de pista.',
        'Ojalá se animen más barrios a montar ligas así de bien llevadas.',
        'El ambiente en el tercer tiempo fue casi mejor que el propio partido.',
        'Casi me quedo sin voz en los últimos cinco minutos.',
        'Gran trabajo del míster leyendo cuándo pedir el tiempo muerto.',
        'Se vio un equipo muy unido incluso en los ratos más espesos.',
        'Con este nivel de compromiso da gusto pasar las tardes en el polideportivo.',
        'Qué bien entra leer crónicas así el lunes por la mañana.',
        'A descansar piernas ahora y a preparar la jornada del fin de semana.',
        'Muy merecido el aplauso de los dos banquillos al acabar.',
    ];

    public function definition(): array
    {
        return [
            'content' => fake()->randomElement(self::FRASES),
            'creation_date' => now(),
            'post_id' => Post::factory(),
            'user_id' => User::factory(),
        ];
    }
}
