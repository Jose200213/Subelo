<?php

/**
 * Voces, estilos y debates con hilos para LigaNacionalSeeder.
 *
 * Objetivo: que los posts y comentarios de la demo parezcan escritos por personas distintas
 * (registros, longitudes, uso desigual de Markdown, sin fórmulas repetidas ni el patrón
 * «Lo mejor / Para la próxima»), manteniendo coherencia con la provincia, sus sitios y el deporte.
 *
 * Marcadores en textos:
 *  - {prov}    Nombre de la provincia («Sevilla», «Vizcaya»…)
 *  - {sitio}   Instalación completa («Centro Deportivo San Pablo, Sevilla»)
 *  - {sitio_c} Nombre corto de la instalación sin la ciudad («Centro Deportivo San Pablo»)
 *  - {ciudad}  Ciudad/pueblo extraído del sitio («Sevilla», «Dos Hermanas»…)
 *  - {club}    Nombre del club/grupo de esa provincia («Triana FS»…)
 *  - {dep}     Deporte en minúsculas («fútbol», «pádel»…)
 *  - {Dep}     Deporte con mayúscula inicial («Fútbol», «Pádel»…)
 *  - {plazas}  Número de plazas libres
 *  - {hora}    Hora del partido («20:00», «10:30»…)
 *  - {dia}     Día de la semana («jueves», «sábado»…)
 *  - {rival}   Otro club de la misma provincia
 *  - {marc}    Marcador verosímil según el deporte
 */
return [
    // ── 8 debates calientes (cada uno con 15-22 comentarios en hilos de hasta 3 niveles) ──
    // Los 4 primeros son generales (sin provincia: ejemplos reales de «Toda España / sin lugar concreto»);
    // los 4 siguientes se vinculan a provincias reales con sus sitios/clubes.
    'debates_calientes' => [
        [
            'general' => true,
            'deporte' => 'fútbol',
            'titulo' => '¿De verdad compensa pagar 60€ al mes por una liga de fútbol 7 sin árbitro federado?',
            'cuerpo' => "Llevamos tres temporadas en una liga privada de fútbol 7 y este año nos han vuelto a subir la cuota. Al final nos sale casi a 60 euros por cabeza al mes si sumamos inscripción, fianza y luz.\n\nEl problema no es solo el dinero: la mitad de los sábados pita un chaval que no se sabe ni la regla de la cesión, los partidos se calientan y la organización mira para otro lado.\n\n> «Pagas precio de competición seria para acabar discutiendo como en un patio de colegio.»\n\n¿Vosotros seguís en ligas privadas o os habéis pasado a alquilar pista por vuestra cuenta con grupos fijos?",
            'hilos' => [
                [
                    'texto' => 'Nosotros nos salimos el año pasado justo por eso. Alquilamos dos horas fijas en municipal, pagamos 12 euros al mes por barba y nos ahorramos las tangana de cada domingo.',
                    'respuestas' => [
                        [
                            'texto' => '@{parent} ya, pero sin clasificación ni descenso en enero la gente empieza a fallar y acabáis jugando 5 contra 5.',
                            'respuestas' => [
                                '@{parent} depende del grupo eh, nosotros pusimos bote trimestral por adelantado y si fallas sin avisar no te devolvemos la parte. Mano de santo.',
                                '@{parent} confirmo lo del bote, desde que lo hacemos no hemos suspendido ni un partido en diez meses.',
                            ],
                        ],
                        [
                            'texto' => 'El problema de alquilar por libre es conseguir siempre 14 personas del mismo nivel. Si van dos muy flojos se descompensa todo.',
                            'respuestas' => [],
                        ],
                    ],
                ],
                [
                    'texto' => '60 euros al mes me parece una salvajada. Aquí la municipal cuesta 180 toda la temporada por equipo, con árbitro decente y acta oficial.',
                    'respuestas' => [
                        [
                            'texto' => 'En capitales grandes pillar plaza en la municipal es como que te toque la lotería, hay lista de espera de dos años.',
                            'respuestas' => [
                                '@{parent} tal cual, en octubre a las 9:02 ya están agotadas todas las plazas de césped.',
                            ],
                        ],
                    ],
                ],
                [
                    'texto' => 'Yo prefiero pagar y tener calendario cerrado. Cuando lo organizas tú al final siempre pringa el mismo haciendo de tesorero, reservando pistas y persiguiendo bizums.',
                    'respuestas' => [
                        [
                            'texto' => 'Eso es verdad, ser el capitán del grupo de WhatsApp quita años de vida 😂',
                            'respuestas' => [
                                '@{parent} y siempre hay uno que dice "luego te hago el bizum" y lleva desde noviembre.',
                            ],
                        ],
                    ],
                ],
                [
                    'texto' => 'Lo del arbitraje es lo que peor llevo. Si cobras cuota alta, mínimo que el árbitro lleve años pitando y corte las entradas a destiempo en el minuto 5.',
                    'respuestas' => [
                        [
                            'texto' => 'Totalmente. A un compañero le hicieron un esguince de grado 2 y ni amarilla sacaron porque "era balón".',
                            'respuestas' => [],
                        ],
                    ],
                ],
                [
                    'texto' => 'Nosotros hacemos mixto: liga municipal en invierno y de mayo a julio pachangas sueltas con tres equipos conocidos. Te quitas el estrés y juegas igual.',
                    'respuestas' => [],
                ],
                [
                    'texto' => 'Ojo que muchas privadas también te incluyen seguro médico deportivo, que como te rompas un cruzado en una pachanga suelta vas por la pública y esperas meses.',
                    'respuestas' => [
                        [
                            'texto' => '@{parent} leete bien la letra pequeña de esos seguros... algunos solo cubren urgencias básicas y luego te marean con los partes.',
                            'respuestas' => [
                                '@{parent} cierto, nosotros preguntamos la póliza antes de renovar y era bastante justa. Merece la pena revisarla.',
                            ],
                        ],
                    ],
                ],
                [
                    'texto' => 'Por 60€ al mes te apuntas a un club de fútbol 11 de regional y entrenas tres días con fisio. Nos están tomando el pelo en el f7 privado.',
                    'respuestas' => [],
                ],
                [
                    'texto' => 'Para mí la clave está en si tenéis 10-12 comprometidos. Si sois menos de 12 fijos, la liga privada os va a doler en el bolsillo y en lesiones.',
                    'respuestas' => [],
                ],
            ],
        ],
        [
            'general' => true,
            'deporte' => 'pádel',
            'titulo' => 'En pádel amateur, ¿punto de oro o ventajas de toda la vida?',
            'cuerpo' => "Cada vez que montamos partido con gente nueva sale el mismo debate en el calentamiento. A mí el punto de oro me parece un invento buenísimo para partidos de 90 minutos porque te asegura cerrar el segundo o tercer set sin que te apaguen las luces en el 5-5.\n\nPero tengo compañeros que dicen que le quita toda la gracia táctica al 40-40 y que un golpe de suerte con la cinta decide un juego entero.\n\n¿Con qué regla jugáis normalmente?",
            'hilos' => [
                [
                    'texto' => 'Punto de oro siempre en reservas de hora y media. Nada da más rabia que quedarse a dos bolas de acabar el tercer set porque entra la siguiente pareja.',
                    'respuestas' => [
                        [
                            'texto' => '@{parent} totalmente, y además mete una tensión guapísima cuando toca restar con el partido apretado.',
                            'respuestas' => [
                                '@{parent} uff a mí justo esa tensión me hace tirar la bola a la red el 80% de las veces jajaja.',
                            ],
                        ],
                    ],
                ],
                [
                    'texto' => 'Ventajas de toda la vida. El punto de oro se inventó para la tele, en pista de barrio lo bonito es pelear tres bolas de break seguidas.',
                    'respuestas' => [
                        [
                            'texto' => 'Si alquilas 2 horas te compro las ventajas, pero en hora y media te tiras 15 minutos en un solo juego y adiós partido.',
                            'respuestas' => [
                                '@{parent} nosotros hacemos ventajas en el primero y punto de oro si vamos pillados de tiempo en el segundo.',
                            ],
                        ],
                        [
                            'texto' => 'Además en ventajas se nota más quién tiene cabeza fría y quién solo pega palos.',
                            'respuestas' => [],
                        ],
                    ],
                ],
                [
                    'texto' => 'En nuestro grupo jugamos «estrella»: una ventaja y si vuelve a iguales, punto de oro. Ni te eternizas ni te lo juegas todo a la primera.',
                    'respuestas' => [
                        [
                            'texto' => '@{parent} oye pues me apunto esa regla, suena al punto medio perfecto.',
                            'respuestas' => [
                                '@{parent} pruébala esta semana y verás, ya nadie discute al empezar.',
                            ],
                        ],
                    ],
                ],
                [
                    'texto' => 'Yo voto punto de oro, sobre todo cuando juegas a las 21:30 un miércoles y al día siguiente madrugas.',
                    'respuestas' => [],
                ],
                [
                    'texto' => 'Lo único que no soporto es cambiar la regla a mitad de partido porque vamos tarde. Se decide antes de pelotear y a misa.',
                    'respuestas' => [
                        [
                            'texto' => 'Amén a eso. Cambiar sobre la marcha cuando vas perdiendo 4-3 es trampa moral.',
                            'respuestas' => [],
                        ],
                    ],
                ],
                [
                    'texto' => 'Con punto de oro al menos el que resta elige lado y eso obliga a pensar estrategia desde nivel medio.',
                    'respuestas' => [],
                ],
                [
                    'texto' => 'A mí me da igual mientras el del saque no tarde dos minutos entre bola y bola mirando las nubes.',
                    'respuestas' => [
                        [
                            'texto' => 'Jajaja siempre hay uno que se seca el sudor como si estuviera en Roland Garros.',
                            'respuestas' => [],
                        ],
                    ],
                ],
            ],
        ],
        [
            'general' => true,
            'deporte' => 'baloncesto',
            'titulo' => '¿Cuánto es razonable esperar antes de cancelar cuando falta gente a última hora?',
            'cuerpo' => "Ayer teníamos pista reservada a las 20:30 para un 5 contra 5 y a las 18:15 se cayeron dos seguidos por trabajo. Nos quedamos 8 y empezó el clásico caos: unos querían jugar 4x4 a media pista, otros cancelar y perder la fianza, y otros buscar suplentes a la desesperada.\n\n¿Qué norma tenéis en vuestro grupo para evitar el drama de última hora?",
            'hilos' => [
                [
                    'texto' => 'Si somos 8 se juega 4x4 a campo entero o 3x3 con cambios, pero cancelar a dos horas vista nunca. El que falla sin causa seria paga su parte de pista igualmente.',
                    'respuestas' => [
                        [
                            'texto' => '@{parent} 4x4 a pista entera cuando llevas sin correr un mes te deja pidiendo oxígeno a los cinco minutos 😅',
                            'respuestas' => [
                                '@{parent} pues media pista con rotación rápida a 15 puntos, que se suda igual y nadie se lesiona.',
                            ],
                        ],
                    ],
                ],
                [
                    'texto' => 'Regla de las 24 horas: si te bajas con menos de un día y no traes sustituto, pagas tu parte. Mano dura o el grupo dura dos meses.',
                    'respuestas' => [
                        [
                            'texto' => 'Nosotros tenemos 12 horas. 24 horas a veces es mucho si te sale un imprevisto en el curro o te levantas con fiebre.',
                            'respuestas' => [
                                '@{parent} hombre, por enfermedad o urgencia real nadie te cobra, se habla del típico "hoy me da pereza porque llueve".',
                            ],
                        ],
                    ],
                ],
                [
                    'texto' => 'Para eso viene de lujo abrir convocatoria aquí en Súbelo en cuanto ves que faltan dos. Más de una vez hemos salvado el partido en media hora.',
                    'respuestas' => [
                        [
                            'texto' => 'Confirmo, dos veces me he apuntado de rebote a las 19:00 y fueron de los mejores partidos del mes.',
                            'respuestas' => [],
                        ],
                    ],
                ],
                [
                    'texto' => 'El error es reservar para 10 justos. Si convocas a 12, aunque fallen 2 sigues teniendo 10; y si vienen todos, dos cambios vienen genial para respirar.',
                    'respuestas' => [
                        [
                            'texto' => '@{parent} 100% de acuerdo, 12 es el número mágico en baloncesto amateur.',
                            'respuestas' => [],
                        ],
                    ],
                ],
                [
                    'texto' => 'Nosotros cancelamos solo si bajamos de 6. Con 6 haces un 3x3 intenso y te vas a casa contento.',
                    'respuestas' => [],
                ],
                [
                    'texto' => 'Lo peor no es el que avisa a las 18:00, es el que directamente no aparece y escribe a las 22:00 "perdonad chicos me quedé dormido".',
                    'respuestas' => [
                        [
                            'texto' => 'Ese pasa directo a la lista de suplentes durante tres semanas.',
                            'respuestas' => [],
                        ],
                    ],
                ],
            ],
        ],
        [
            'general' => true,
            'deporte' => 'running',
            'titulo' => '¿Correr con música en carreras populares debería estar prohibido o es exagerar?',
            'cuerpo' => "En la última 10k el reglamento avisaba por megafonía de que los auriculares estaban prohibidos por seguridad y vi a la mitad del cajón corriendo con cascos puestos igualmente.\n\nEntiendo que en tramos urbanos con bicis de organización o ambulancias hay que oír lo que pasa, pero también sé que para mucha gente la música es lo que les ayuda a aguantar del km 7 al 10.\n\n¿Os parece una norma necesaria o un exceso?",
            'hilos' => [
                [
                    'texto' => 'Con auriculares de conducción ósea o un solo casco al volumen bajito no molestas a nadie y oyes perfectamente a los voluntarios. Prohibirlo todo a rajatabla me parece desfasado.',
                    'respuestas' => [
                        [
                            'texto' => '@{parent} el problema es que el juez no puede ir comprobando si llevas cancelación de ruido o conducción ósea a 4.000 corredores.',
                            'respuestas' => [
                                '@{parent} los de conducción ósea se ven a kilómetros, van por fuera de la oreja. Con permitir esos ya arreglas el tema.',
                            ],
                        ],
                    ],
                ],
                [
                    'texto' => 'En salidas masivas con giro cerrado he visto dos tropezones feos porque alguien iba empanado con la música a tope y no oyó "derecha". Yo prefiero sin cascos en carrera.',
                    'respuestas' => [
                        [
                            'texto' => 'Exacto, entrenando solo ponte lo que quieras, pero en carrera hay 200 personas a medio metro y el ambiente de la calle ya anima bastante.',
                            'respuestas' => [
                                '@{parent} depende de la carrera... en un polígono a las 9 de la mañana en enero no anima ni el viento 😂',
                            ],
                        ],
                    ],
                ],
                [
                    'texto' => 'Si vas a disfrutar a 5:30/km sin pelear podio, llevar un auricular no le quita medalla a nadie. Otra cosa es la gente que pelea campeonato autonómico.',
                    'respuestas' => [],
                ],
                [
                    'texto' => 'Yo corro sin música desde hace dos años y escuchando mi respiración controlo mucho mejor el ritmo. Al principio cuesta pero luego engancha.',
                    'respuestas' => [
                        [
                            'texto' => '@{parent} a mí me pasó igual, dejé los cascos en una media maratón por olvido y desde entonces no los echo de menos.',
                            'respuestas' => [],
                        ],
                    ],
                ],
                [
                    'texto' => 'En trail sí que me parece peligroso llevar los dos oídos tapados, sobre todo en bajadas estrechas donde te piden paso.',
                    'respuestas' => [
                        [
                            'texto' => 'En montaña totalmente de acuerdo, ahí hay que ir con los cinco sentidos.',
                            'respuestas' => [],
                        ],
                    ],
                ],
                [
                    'texto' => 'La norma existe por el seguro de la federación, no por capricho del organizador. Si pasa algo y llevas cascos, te lavan las manos.',
                    'respuestas' => [],
                ],
            ],
        ],
        [
            'general' => false,
            'deporte' => 'baloncesto',
            'titulo' => '¿Merece la pena federarse en {prov} o mejor seguir en la liga municipal?',
            'cuerpo' => "En **{club}** llevamos dos años quedando arriba en la municipal que jugamos por {sitio_c} y varios del equipo están calentando para dar el salto a autonómica federada el año que viene.\n\nA mí me frena el tema de los desplazamientos los domingos por la tarde, el precio de las fichas y que somos gente de 28 a 38 años con trabajos y familia.\n\nLos que habéis dado el paso en {prov}, ¿repetiríais o os quedabais en municipal?",
            'hilos' => [
                [
                    'texto' => 'Si tenéis al menos 11-12 jugadores fijos, probad un año en federada. El salto de calidad arbitral y de nivel se nota muchísimo.',
                    'respuestas' => [
                        [
                            'texto' => '@{parent} ojo con las lesiones en febrero: en cuanto caen 3 ya vas a jugar fuera con 7 tíos y se hace bola.',
                            'respuestas' => [
                                '@{parent} verdad, si no tenéis cantera o 12 fichas mínimo yo no me metía.',
                            ],
                        ],
                    ],
                ],
                [
                    'texto' => 'Nosotros probamos una temporada desde {ciudad} y al año siguiente volvimos a la municipal. Los viajes en domingo a las 19:00 mataron al vestuario.',
                    'respuestas' => [
                        [
                            'texto' => 'Eso es justo lo que me temo. Una cosa es ir a {sitio_c} en 15 minutos y otra meterte dos horas de coche un domingo.',
                            'respuestas' => [],
                        ],
                    ],
                ],
                [
                    'texto' => 'El ambiente en federada es mucho más serio, entrenas con sentido táctico y los partidos se preparan. Si os aburrís ganando de 25 en municipal, dad el salto.',
                    'respuestas' => [
                        [
                            'texto' => '@{parent} además jugar contra equipos que defienden en serio te hace mejorar una barbaridad aunque tengas 35 años.',
                            'respuestas' => [],
                        ],
                    ],
                ],
                [
                    'texto' => 'Mirad antes cuánto cuesta el pabellón para entrenar dos días. En federada sin entrenar juntos os van a pasar por encima en el tercer cuarto.',
                    'respuestas' => [
                        [
                            'texto' => 'Buen punto, ahora mismo solo jugamos el partido del finde y una pachanga suelta los miércoles.',
                            'respuestas' => [
                                '@{parent} entonces quedaos en municipal o montad antes 3 meses de entrenos fijos para ver quién responde de verdad.',
                            ],
                        ],
                    ],
                ],
                [
                    'texto' => 'Otra opción es jugar torneos de verano o amistosos contra equipos federados de {prov} antes de comprometeros toda la temporada.',
                    'respuestas' => [],
                ],
                [
                    'texto' => 'Para mí la municipal de primera división ya tiene nivel de sobra y cero dramas logísticos.',
                    'respuestas' => [],
                ],
            ],
        ],
        [
            'general' => false,
            'deporte' => 'tenis',
            'titulo' => 'Pistas municipales en {prov}: ¿por qué a las 8:01 ya no queda ni una libre?',
            'cuerpo' => "Es imposible pillar pista de tarde en {sitio_c}. Entras en la web municipal justo cuando abre el plazo semanal y en sesenta segundos han volado todas las franjas de 18:00 a 21:00.\n\nNo sé si es que hay grupos coordinados reservando con cinco cuentas o que faltan pistas en {prov}, pero acaba quitando las ganas de jugar.\n\n¿Cómo os apañáis vosotros para encontrar hueco sin pagar club privado?",
            'hilos' => [
                [
                    'texto' => 'Yo ya tiré la toalla con las 19:00 y juego a las 7:30 de la mañana antes de currar. Pista vacía, silencio y ducha rápida.',
                    'respuestas' => [
                        [
                            'texto' => '@{parent} qué fuerza de voluntad... a mí a las 7:30 en invierno no me arranca ni el brazo para sacar.',
                            'respuestas' => [
                                '@{parent} los primeros diez minutos congelado, luego entras en calor y te sientes Dios el resto del día.',
                            ],
                        ],
                    ],
                ],
                [
                    'texto' => 'El truco es mirar dos horas antes por la tarde: muchísima gente cancela cuando llovizna o se le complica el día y salen huecos libres.',
                    'respuestas' => [
                        [
                            'texto' => 'Doy fe, así pillé pista ayer en {sitio_c} a las 20:00 sin comerlo ni beberlo.',
                            'respuestas' => [],
                        ],
                    ],
                ],
                [
                    'texto' => 'También pasa que algunos reservan varias pistas seguidas con cuentas de familiares para dar clases por su cuenta. El ayuntamiento debería limitarlo.',
                    'respuestas' => [
                        [
                            'texto' => '@{parent} en {ciudad} empezaron a pedir DNI en recepción y bajó un montón el trapicheo de pistas.',
                            'respuestas' => [
                                '@{parent} ojalá pusieran eso aquí también, porque es un canteo ver siempre al mismo con el carro de bolas.',
                            ],
                        ],
                    ],
                ],
                [
                    'texto' => 'Los mediodías de 14:00 a 16:00 suelen estar casi siempre libres si tienes horario partido o teletrabajo.',
                    'respuestas' => [],
                ],
                [
                    'texto' => 'Nosotros nos movemos a pueblos de al lado en {prov}. Diez minutos de coche, pista nueva y la mitad de precio.',
                    'respuestas' => [
                        [
                            'texto' => 'Totalmente, en cuanto sales del centro hay polideportivos que están de lujo.',
                            'respuestas' => [],
                        ],
                    ],
                ],
                [
                    'texto' => 'Lo peor es que han reconvertido dos pistas de tenis en cuatro de pádel y nos han dejado en cuadro.',
                    'respuestas' => [],
                ],
            ],
        ],
        [
            'general' => false,
            'deporte' => 'voleibol',
            'titulo' => 'Vóley mixto en {prov}: ¿toque obligatorio o juego libre?',
            'cuerpo' => "En las pachangas mixtas que montamos con {club} por {sitio_c} siempre aparece la misma discusión cuando viene gente nueva.\n\nUnos defienden que obligar a dar un toque a chica si hay más de un toque asegura que participe todo el mundo; otras jugadoras nos dicen que les parece condescendiente y que prefieren jugar sin reglas artificiales porque ya rematan y defienden igual o mejor.\n\n¿Cómo lo lleváis en vuestros grupos de {prov}?",
            'hilos' => [
                [
                    'texto' => 'Como jugadora, prefiero mil veces juego libre. Lo que hace falta no es una norma paternalista, sino que los que juegan de colocadores sepan repartir balón a las cuatro esquinas.',
                    'respuestas' => [
                        [
                            'texto' => '@{parent} +1000. Cuando el colocador solo se la tira a su colega de zona 4 da igual la norma que pongas, el partido es un rollo.',
                            'respuestas' => [
                                '@{parent} exacto, el problema es de cultura de grupo, no de reglamento.',
                            ],
                        ],
                    ],
                ],
                [
                    'texto' => 'En grupos cerrados donde nos conocemos todos, juego libre sin duda. Pero en pachangas abiertas con desconocidos, sin esa norma he visto a chicos acaparar absolutamente todos los remates.',
                    'respuestas' => [
                        [
                            'texto' => 'Buen matiz. Quizá la solución sea equilibrar los equipos por nivel real y no por género.',
                            'respuestas' => [
                                '@{parent} cuando rotas bien y mezclas niveles en la red, todo fluye solo.',
                            ],
                        ],
                    ],
                ],
                [
                    'texto' => 'En nuestra liga mixta de {prov} se quitó el toque obligatorio hace dos años y el nivel subió muchísimo. Ahora nadie busca forzar un toque malo solo por cumplir.',
                    'respuestas' => [],
                ],
                [
                    'texto' => 'A mí lo que me gusta es la altura de red intermedia (2,35 m). Así nadie se aburre en el bloqueo y los puntos duran mucho más.',
                    'respuestas' => [
                        [
                            'texto' => 'La red a 2,35 es el mejor invento del vóley amateur, salen rallys eternos.',
                            'respuestas' => [],
                        ],
                    ],
                ],
                [
                    'texto' => 'Si alguien acapara todas las bolas en una pachanga amistosa, se le dice con buena cara en el descanso y ya está.',
                    'respuestas' => [],
                ],
                [
                    'texto' => 'Nosotros en arena jugamos siempre 4x4 libre y cero quejas. En pista con 6x6 sí que cuesta más si hay gente muy egoísta.',
                    'respuestas' => [],
                ],
            ],
        ],
        [
            'general' => false,
            'deporte' => 'fútbol',
            'titulo' => '¿Cómo cortáis el mal rollo cuando uno se pica demasiado en una pachanga?',
            'cuerpo' => "Ayer en {sitio_c} ({prov}) tuvimos el típico partido buenísimo que se enrareció en los últimos diez minutos porque uno empezó a protestar cada falta y a meter el pie como si nos jugáramos la Champions.\n\nNo queremos echar a nadie a la primera porque en el fondo es buen tío fuera del campo, pero tampoco apetece volver a casa cabreado un martes a las 10 de la noche.\n\n¿Cómo lo gestionáis en vuestros grupos?",
            'hilos' => [
                [
                    'texto' => 'En caliente casi nunca funciona discutir. Lo mejor es parar el balón diez segundos, quitar hierro y al día siguiente hablarlo con él por privado en tono tranquilo.',
                    'respuestas' => [
                        [
                            'texto' => '@{parent} totalmente, si le dices algo delante de los otros doce se cierra en banda por orgullo.',
                            'respuestas' => [
                                '@{parent} y al día siguiente casi todos te dicen "tienes razón, me calenté tontamente".',
                            ],
                        ],
                    ],
                ],
                [
                    'texto' => 'Nosotros tenemos una regla muy tonta pero infalible: el que recibe la falta pita su propia falta y no se discute. Al segundo partido nadie protesta.',
                    'respuestas' => [
                        [
                            'texto' => 'Uf, eso solo vale si no tienes al típico que pide falta cada vez que le soplan en la espalda 😂',
                            'respuestas' => [
                                '@{parent} en cuanto pide dos de chiste se ríen hasta los de su propio equipo y se le pasa.',
                            ],
                        ],
                    ],
                ],
                [
                    'texto' => 'Si pasa dos semanas seguidas, descanso de dos convocatorias. Venimos de currar todo el día, no a aguantar broncas ni a jugarnos un tobillo.',
                    'respuestas' => [
                        [
                            'texto' => 'Tal cual. Por no poner límites a uno al final se acaban yendo tres de los majos.',
                            'respuestas' => [],
                        ],
                    ],
                ],
                [
                    'texto' => 'Muchas veces el pique viene de equipos descompensados. Si un equipo va 8-1 abajo al descanso, cambiad dos jugadores de peto y se acaba el mal ambiente.',
                    'respuestas' => [
                        [
                            'texto' => '@{parent} verdad como un templo, cambiar petos en el minuto 30 salva el 90% de las pachangas.',
                            'respuestas' => [],
                        ],
                    ],
                ],
                [
                    'texto' => 'Un par de cervezas o refrescos al terminar ayudan muchísimo a rebajar tensiones. El que se queda al tercer tiempo nunca vuelve a meter una patada fea.',
                    'respuestas' => [],
                ],
                [
                    'texto' => 'En {club} pusimos claramente en la descripción del grupo: "cero entradas a ras de suelo". Quien se tira al suelo, fuera del partido cinco minutos.',
                    'respuestas' => [],
                ],
            ],
        ],
    ],

    // ── Convocatorias («Faltan jugadores»): 20 fórmulas muy distintas de título y cuerpo ──
    'convocatorias' => [
        [
            'titulo' => 'Faltan {plazas} para el {dia} en {sitio_c}',
            'cuerpo' => "Se nos han caído varios esta semana y necesitamos {plazas} para cerrar el partido de {dep} el {dia} a las {hora} en {sitio}.\n\nNivel tranquilo, nadie va a machete. Si te cuadra, apúntate arriba y te metemos en el chat del equipo.",
        ],
        [
            'titulo' => '¿Alguien libre el {dia} a las {hora} para echar un {dep} por {ciudad}?',
            'cuerpo' => "Tenemos pista pillada en **{sitio}** ({prov}) y vamos cortos de gente. Buscamos {plazas} personas con ganas de pasar un buen rato.\n\nNo hace falta ser ningún crack, con venir con ganas de moverse y ser puntuales sobra.",
        ],
        [
            'titulo' => 'se nos han caído {plazas} a última hora para {dep} en {ciudad} 😅',
            'cuerpo' => 'Lo dicho, tres lesiones tontas y un viaje de curro nos dejan cojos para el {dia} a las {hora} en {sitio_c}. Vamos con gente de {club}, muy buen rollo. Porfa si alguien se anima que se apunte ya para no perder la pista!',
        ],
        [
            'titulo' => 'Pachanga abierta de {dep} · {ciudad} ({hora})',
            'cuerpo' => "Montamos partido abierto este {dia} en {sitio}.\n\n- **Plazas libres:** {plazas}\n- **Ritmo:** medio, todos jugamos los mismos minutos\n- **Material:** llevamos petos y balones, solo trae agua\n\nNos vemos diez minutos antes en la puerta.",
        ],
        [
            'titulo' => '{club} abre entrenamiento de {dep}: quedan {plazas} sitios',
            'cuerpo' => "Esta semana abrimos la sesión del {dia} ({hora}) en **{sitio}** a quien quiera probar con nosotros en {prov}. Hacemos 20 minutillos de calentamiento y luego partidillo largo.\n\nIdeal si llevas tiempo sin jugar y te apetece volver sin presión.",
        ],
        [
            'titulo' => 'Buscamos {plazas} personas para cerrar partido en {prov}',
            'cuerpo' => 'El {dia} a las {hora} jugamos {dep} en {sitio_c}. Somos un grupo variado de edades (de 22 a 45) y se paga la pista a escote entre todos, sale a cuatro duros. Apúntate y concretamos por el chat.',
        ],
        [
            'titulo' => '¿Te animas este {dia}? {Dep} en {sitio_c}',
            'cuerpo' => "Siempre nos gusta meter caras nuevas en el grupo de {ciudad}. Este {dia} a las {hora} tenemos reserva y quedan {plazas} huecos.\n\nSi vienes solo no te cortes, la mitad empezamos igual y ahora no fallamos ni una semana.",
        ],
        [
            'titulo' => 'urgente: necesitamos {plazas} para no cancelar en {ciudad}',
            'cuerpo' => 'Chicos/as, tenemos pista pagada el {dia} a las {hora} en {sitio} y nos faltan {plazas} para poder jugar {dep} en condiciones. Nivel aficionado normalito. Quien pueda salvarnos la tarde se gana una ronda al acabar.',
        ],
        [
            'titulo' => '{Dep} del {dia} en {ciudad}, {plazas} huecos libres',
            'cuerpo' => "Volvemos a {sitio_c} ({prov}) a las {hora}. Llevamos meses juntándonos con gente de {club} y nunca falla el buen ambiente.\n\nTraed camiseta clara y oscura por si acaso aunque solemos llevar petos limpios.",
        ],
        [
            'titulo' => 'Quedada de {dep} sin prisas en {sitio_c} ({prov})',
            'cuerpo' => 'Plan sencillo: una hora y media de {dep} el {dia} a las {hora}, risas y quien quiera luego se queda a tomar algo cerca de {sitio_c}. Nos faltan {plazas} para estar completos.',
        ],
        [
            'titulo' => 'Grupo de {ciudad} necesita {plazas} refuerzos de {dep}',
            'cuerpo' => "Buenas! En **{club}** solemos jugar dos veces por semana en {prov} y para la del {dia} a las {hora} nos faltan {plazas}. Jugamos en {sitio}.\n\nNivel intermedio pero cero malos rollos, aquí se viene a desconectar del trabajo.",
        ],
        [
            'titulo' => '¿Quién se apunta a {dep} el {dia} en {sitio_c}? Quedan {plazas} plazas',
            'cuerpo' => 'Pista confirmada en {sitio} a las {hora}. Si te apetece sudar un poco el {dia} sin tener que organizar nada, dale a apuntarte. Hay vestuarios y se aparca fácil por la zona.',
        ],
        [
            'titulo' => 'Tarde de {dep} con {club} — faltan {plazas}',
            'cuerpo' => "Este {dia} repetimos en **{sitio}** ({hora}). Vamos mezclando equipos a mitad si queda desigual, así que nadie se aburre.\n\nCualquier duda dejadla en comentarios o en el chat del equipo.",
        ],
        [
            'titulo' => 'Pista reservada en {sitio_c}, nos faltan {plazas}',
            'cuerpo' => 'Poco que explicar: {dep}, {dia} a las {hora}, en {sitio} ({prov}). Quedan {plazas} plazas libres. Puntualidad porfa que luego nos quitan minutos de luz.',
        ],
        [
            'titulo' => 'Plan deportivo de {dia}: {dep} abierto en {prov}',
            'cuerpo' => 'A veces cuesta arrancar entre semana pero cuando terminas sales nuevo. Hemos cogido hueco en {sitio} a las {hora} y nos faltan {plazas} para completar. Gente maja de {ciudad} y alrededores.',
        ],
        [
            'titulo' => 'Necesitamos {plazas} más para completar el {dia} en {ciudad} ({hora})',
            'cuerpo' => "Hola! Somos un grupito de {club} que juega {dep} en {sitio_c} ({prov}). Esta semana tenemos varias bajas y abrimos {plazas} plazas.\n\nNo importa si hace meses que no tocas pista, el ritmo se adapta rápido.",
        ],
        [
            'titulo' => 'Hueco libre el {dia} para {dep} por {ciudad}',
            'cuerpo' => 'Si estás por {prov} el {dia} a las {hora} y te apetece echar un rato de {dep}, vente a {sitio}. Faltan {plazas} personas para cuadrar bien los cambios.',
        ],
        [
            'titulo' => 'Faltan {plazas} · {dep} tranquilo en {sitio_c}',
            'cuerpo' => 'Sesión de {dep} el {dia} a las {hora} en **{sitio}**. Nada de gritos ni piques absurdos, venimos a disfrutar y echarnos unas risas. Quedan {plazas} plazas.',
        ],
    ],

    // ── Retos («Busco rival»): 16 fórmulas variadas ──
    'retos' => [
        [
            'titulo' => '¿Algún equipo de {dep} en {prov} con ganas de amistoso?',
            'cuerpo' => "Somos **{club}** y llevamos un mes jugando entre nosotros en {sitio_c}. Nos apetece medirnos contra otro grupo de {prov} de nivel medio.\n\nPodemos entre semana a partir de las {hora} o sábados por la mañana. Escribidnos por aquí o mensaje directo.",
        ],
        [
            'titulo' => 'Buscamos rival de nivel medio para echar un partido en {ciudad}',
            'cuerpo' => 'Buenas a todos, en {club} queremos montar un amistoso de {dep} en {prov} (nos movemos sin problema por {sitio_c} o donde tengáis pista). Cero malos rollos, idea de repetir si sale bien.',
        ],
        [
            'titulo' => 'Amistoso serio el finde — {club} ({prov})',
            'cuerpo' => "Estamos preparando un torneo local y nos vendría de lujo jugar un par de partidos de prueba de {dep} antes de fin de mes.\n\nPodemos poner nosotros la pista en **{sitio}** a las {hora} y repartir gastos a medias.",
        ],
        [
            'titulo' => '¿Quién se atreve con {club} en {sitio_c}?',
            'cuerpo' => 'Reto cordial pero con pique sano 😄 Buscamos rival de {dep} por {prov} para la semana que viene. Nivel aficionado medio-alto, todos corremos y luego siempre cae algo fresco al acabar.',
        ],
        [
            'titulo' => 'buscamos pareja o equipo de {dep} por {ciudad} para las tardes',
            'cuerpo' => 'Tenemos horarios bastante flexibles a partir de las {hora} cerca de {sitio_c}. Si sois de {prov} y os aburrís de jugar siempre contra los mismos, dejad comentario y cerramos día.',
        ],
        [
            'titulo' => 'Partido ida y vuelta de {dep} en {prov}',
            'cuerpo' => "Se nos ha ocurrido montar una mini serie amistosa con otro equipo de {prov}: un partido en nuestra pista habitual ({sitio_c}) y la vuelta donde juguéis vosotros.\n\nSomos **{club}**, nivel intermedio. ¿Alguien recoge el guante?",
        ],
        [
            'titulo' => 'Reto abierto de {dep} · zona de {ciudad}',
            'cuerpo' => 'En {club} tenemos disponibilidad martes y jueves sobre las {hora}. Buscamos otro grupo de {prov} para jugar {dep} con buen ambiente y sin entradas feas.',
        ],
        [
            'titulo' => '¿Hay algún grupo de {dep} libre esta semana por {sitio_c}?',
            'cuerpo' => 'Se nos ha caído el equipo contra el que íbamos a jugar el amistoso y ya tenemos ganas de rodar. Si tenéis bloque armado en {prov}, escribidnos y cuadramos hora.',
        ],
        [
            'titulo' => '{club} busca sparring de {dep} en {prov}',
            'cuerpo' => 'Llevamos dos semanas entrenando sistemas nuevos en {sitio} y necesitamos probarlos en partido real. Da igual si sois un grupo de amigos o un club federado de nivel medio. ¡Hablamos por privado!',
        ],
        [
            'titulo' => 'Amistoso de domingo mañana por {ciudad} ({dep})',
            'cuerpo' => 'Plan de domingo a las {hora}: buen partido de {dep} en **{sitio}** ({prov}) y a la una en casa. Buscamos rival apañado que venga puntual y con ganas de competir sano.',
        ],
        [
            'titulo' => 'Queremos revancha o rival nuevo de {dep} en {prov}',
            'cuerpo' => 'El último amistoso nos pintaron la cara y tenemos el orgullo herido 😂 Desde {club} buscamos rival en {ciudad} o alrededores ({sitio_c}) para esta semana o la siguiente.',
        ],
        [
            'titulo' => '¿Montamos un triangular rápido de {dep} en {sitio_c}?',
            'cuerpo' => 'Ya somos dos grupos de {prov} confirmados ({club} y unos amigos de {ciudad}) y nos falta un tercer equipo para hacer tres partidos cortos el próximo finde a las {hora}.',
        ],
        [
            'titulo' => 'Busco rival nivel iniciación/medio en {prov} ({dep})',
            'cuerpo' => 'Acabamos de montar equipo hace tres meses y todavía estamos verdeando un poco, así que buscamos rivales en {prov} de nivel parecido para no llevarnos una paliza. Jugamos por {sitio_c}.',
        ],
        [
            'titulo' => 'Pista nuestra en {sitio_c}, solo falta rival de {dep}',
            'cuerpo' => 'Tenemos reserva fija a las {hora} y esta semana nos apetece variar de caras. Si sois un equipo o pareja de {dep} por {prov}, dejad aviso y cerramos.',
        ],
    ],

    // ── Crónicas: 18 estilos muy diferentes (cortas, técnicas, emotivas, bromistas, veteranas, novatas; CERO «Lo mejor / Para la próxima») ──
    'cronicas' => [
        [
            'titulo' => 'Remontada en los últimos cinco minutos en {sitio_c}',
            'cuerpo' => "Cuando íbamos abajo a falta de diez minutos nadie daba un duro por **{club}**, pero cambiamos el ritmo en defensa y les metimos un parcial de locura para cerrar **{marc}**.\n\nEl partido en {sitio} ({prov}) empezó trabado y con demasiados fallos tontos nuestros. En la segunda mitad dejamos de protestar, movimos el juego mucho más rápido y se notó.\n\nMención aparte para los tres suplentes que entraron frescos y le dieron la vuelta al encuentro. Así da gusto volver a casa reventado.",
        ],
        [
            'titulo' => 'Perdimos {marc} pero qué gustazo volver a jugar en {ciudad}',
            'cuerpo' => "Llevaba cuatro meses parado por un esguince y hoy por fin volví a pisar **{sitio}** con la gente de {club}. Nos ganó {rival} ({marc}) y la verdad es que me faltó aire desde el minuto veinte, pero salí con una sonrisa de oreja a oreja.\n\nGracias a todos por no darme demasiada caña en la vuelta.",
        ],
        [
            'titulo' => 'Empate justo y partido de esos que te dejan sin piernas ({sitio_c})',
            'cuerpo' => "Dos horas a tope en {sitio} ({prov}). Ni {club} ni {rival} bajaron el pistón en ningún momento y el marcador final ({marc}) refleja tal cual lo que pasó.\n\nHubo tramos muy tácticos y un final de infarto con la luz a punto de apagarse. La semana que viene toca desempate.",
        ],
        [
            'titulo' => 'mi primera vez jugando {dep} por {ciudad} y repito fijo 🙌',
            'cuerpo' => "Tenía un poco de corte apuntarme sin conocer a nadie en {prov}, pero fue llegar a {sitio_c} y sentirme uno más desde el primer minuto. Me explicaron un par de detalles de colocación, fallé unas cuantas faciles y nadie puso una mala cara.\n\nSi alguien está dudando si apuntarse solo, que se anime de verdad.",
        ],
        [
            'titulo' => 'Crónica exprés: lluvia, pista mojada y victoria de {club} ({marc})',
            'cuerpo' => "Pensábamos que se suspendía por el chaparrón en {ciudad}, pero aguantamos como campeones en {sitio_c} y salió un partido épico.\n\n1. Primera parte casi sin poder controlar nada por lo mojado que estaba todo.\n2. En la segunda nos adaptamos mejor que {rival} y cayeron dos jugadas clave.\n3. Tercera parte en el bar de la esquina secándonos como pudimos.\n\nMarcador final: **{marc}**.",
        ],
        [
            'titulo' => 'Vaya repaso nos pegaron hoy en {sitio_c} 😅',
            'cuerpo' => "Hoy toca agachar las orejas: {rival} nos pasó por encima ({marc}) en {sitio} ({prov}). Salimos dormidos, sin comunicarnos nada y cuando quisimos reaccionar ya era imposible.\n\nAl menos sirve de toque de atención antes del torneo del mes que viene. Toca entrenar en serio el martes.",
        ],
        [
            'titulo' => 'Sesión redonda de {dep} al amanecer por {ciudad}',
            'cuerpo' => "A las ocho de la mañana no había ni un alma en **{sitio}** y la temperatura estaba perfecta. Salimos seis de {club}, apretamos fuerte la última media hora y acabamos con sensaciones buenísimas.\n\nQué diferencia entrenar con fresquito en {prov} comparado con las tardes de agobio.",
        ],
        [
            'titulo' => 'El duelo más igualado del trimestre contra {rival}',
            'cuerpo' => "Hacía meses que no jugábamos un partido de {dep} con tanta tensión sana en {sitio} ({prov}). Cada punto o cada balón dividido se peleó como si fuera una final.\n\n> «Da igual quién gane hoy, este es el nivel que queremos cada semana.»\n\nAl final cayó del lado de {club} por **{marc}**, pero podría haber caído para cualquiera de los dos.",
        ],
        [
            'titulo' => 'Resumen rápido del partido del finde en {sitio_c}',
            'cuerpo' => 'Buen entreno-partido con la gente de {club} en {sitio_c} ({prov}). Estrenamos rotación nueva, funcionó bien atrás y acabamos **{marc}**. Quien no pudo venir que no falle el jueves que se está poniendo buen nivel.',
        ],
        [
            'titulo' => 'Tres bajas de última hora en {ciudad} y aún así sacamos el {marc}',
            'cuerpo' => "Pintaba mal la tarde en {ciudad} porque llegamos justísimos de efectivos a {sitio}, sin cambios y con dos tocados del gemelo.\n\nTiramos de oficio, bajamos el ritmo para no fundirnos y supimos sufrir los últimos diez minutos frente a {rival}. Victoria trabajadísima de **{club}** que sabe a gloria.",
        ],
        [
            'titulo' => 'Noche fresca, pista rápida y festival de puntos en {prov}',
            'cuerpo' => "No defendió ni el apuntador, las cosas como son, pero qué divertido estuvo el partido de {dep} en {sitio}. Entre {club} y {rival} firmamos un **{marc}** de los que hacen afición.\n\nDos o tres jugadas de videoteca y cero discusiones en toda la noche.",
        ],
        [
            'titulo' => 'Volviendo a coger ritmo por {sitio_c} después de un mes flojo',
            'cuerpo' => "Entre curro y catarros llevaba varias semanas sin encadenar dos sesiones seguidas en {prov}. Hoy por fin me encontré suelto en {sitio_c}, aguanté toda la hora y media sin acalambrarme y el grupo de {club} estuvo de diez.\n\nPoco a poco volvemos a la versión buena.",
        ],
        [
            'titulo' => 'Derrota por la mínima contra {rival} ({marc}) con sabor a victoria',
            'cuerpo' => "Hace dos meses contra {rival} nos caían palizas, y hoy en **{sitio}** ({prov}) les hemos tenido contra las cuerdas hasta la última jugada ({marc}).\n\nSe nota muchísimo que llevamos semanas entrenando juntos en {club} y ya nos entendemos sin hablar. En la próxima caen fijo.",
        ],
        [
            'titulo' => 'Estrenando pista renovada en {sitio_c}: así está ahora',
            'cuerpo' => "Por si alguien de {prov} tenía dudas de cómo había quedado la reforma de **{sitio}**, hoy la probamos con {club} jugando {dep}.\n\n- El suelo agarra muchísimo mejor que antes (adiós resbalones).\n- Los focos nuevos alumbran de lujo a las 21:00.\n- Los vestuarios siguen justitos de espacio, eso no lo tocaron.\n\nBuen partido además ({marc}). Muy recomendable.",
        ],
        [
            'titulo' => 'Partidazo de veteranos contra chavales en {ciudad}',
            'cuerpo' => "Nos retaron unos veinteañeros en {sitio_c} ({prov}) pensando que por correr más nos iban a fundir, y la veteranía de {club} todavía aguanta el tipo 😎\n\nNos costó seguirles al principio pero en cuanto enfriamos el ritmo y movimos con cabeza nos llevamos el **{marc}**. Eso sí, mañana no me puedo levantar de la silla.",
        ],
        [
            'titulo' => 'Crónica de domingo: café, {dep} y risas en {sitio_c}',
            'cuerpo' => 'No todo va a ser competir a muerte. Hoy nos juntamos diez en {sitio} ({prov}), mezclamos equipos a sorteo y salió una mañana de {dep} espectacular. Resultado secundario ({marc}), lo importante es que no se lesionó nadie y ya hemos dejado apalabrado repetir el domingo que viene.',
        ],
    ],

    // ── 12 debates locales variados (para los debates que no son los 8 calientes) ──
    'debates_locales' => [
        [
            'titulo' => '¿Dónde reserváis pista de {dep} en {prov} sin que claven un riñón?',
            'cuerpo' => "Últimamente los precios en clubs privados de {ciudad} se han disparado una barbaridad. Nosotros solemos ir a {sitio_c}, pero cuesta horrores pillar hora entre semana.\n\n¿Qué pistas públicas o polideportivos de {prov} recomendáis que estén bien cuidados?",
        ],
        [
            'titulo' => '¿Qué tal está el suelo y la luz de {sitio_c} este invierno?',
            'cuerpo' => "Hace meses que no jugamos {dep} en {sitio} ({prov}) y el año pasado había un par de focos fundidos y algo de humedad en una esquina.\n\n¿Lo han arreglado ya o sigue igual? Queremos mover allí las sesiones de {club}.",
        ],
        [
            'titulo' => 'Horarios de {dep} en {prov}: ¿sois más de madrugar o de las 21:00?',
            'cuerpo' => "En **{club}** estamos partidos por la mitad: unos prefieren jugar a las 21:00 en {sitio_c} al salir del curro y otros dicen que a esa hora luego no pegan ojo y prefieren sábados a las 9:00.\n\n¿Qué franja os funciona mejor para mantener un grupo estable todo el año?",
        ],
        [
            'titulo' => '¿Conocéis alguna liga amateur de {dep} con buen ambiente en {prov}?',
            'cuerpo' => "Llevamos jugando pachangas sueltas por {ciudad} casi un año y nos pica el gusanillo de apuntarnos a una liguilla local sin demasiada exigencia.\n\nBuscamos algo donde prime el respeto y no haya tanganas cada jornada. Se agradecen opiniones reales.",
        ],
        [
            'titulo' => '¿Zapatillas que aguanten bien las pistas exteriores de {sitio_c}?',
            'cuerpo' => "Me acabo de comer la suela de unas zapatillas en cuatro meses jugando {dep} al aire libre en {prov}. El cemento de {sitio_c} es una lija.\n\n¿Qué modelos os están durando más sin perder agarre?",
        ],
        [
            'titulo' => '¿Cómo organizáis los pagos de pista en vuestros grupos de {prov}?',
            'cuerpo' => "Cada semana en {club} perdemos media hora persiguiendo los 3 euros de la pista de {sitio_c}. Unos proponen bote mensual, otros pagar al entrar y otros una app compartida.\n\n¿Qué sistema os ha dado menos dolores de cabeza?",
        ],
        [
            'titulo' => 'Clubes abiertos para gente que empieza desde cero en {dep} ({prov})',
            'cuerpo' => "Un amigo se acaba de mudar a {ciudad} y quiere empezar con {dep} desde cero, pero en la mayoría de grupos que vemos ya piden nivel medio.\n\n¿Sabéis de algún grupo de iniciación por {prov} o cerca de {sitio_c}?",
        ],
        [
            'titulo' => '¿Cuántos días entrenáis {dep} por {prov} sin acabar fundidos?',
            'cuerpo' => "Este mes en {prov} me he venido arriba y he encadenado cuatro días seguidos en {sitio_c}, y hoy tengo los gemelos como piedras.\n\nLos que pasáis de los 30, ¿cómo dosificáis la carga entre partido, fuerza y descanso?",
        ],
    ],

    // ── Comentarios temáticos por deporte para crónicas animadas (6-12 comentarios) y normales (0-3) ──
    'comentarios_cronica' => [
        'fútbol' => [
            'Vaya mérito aguantar el ritmo en la segunda parte, a partir del minuto 60 ahí se hace eterno.',
            'Con el campo mojado el balón corre el doble, normal que saliera un partido loco.',
            'Ese marcador ya dice que las defensas se quedaron en el vestuario jajaja, partidazo.',
            'Qué envidia me da ver que seguís juntando dos equipos completos cada semana en {ciudad}.',
            'Si necesitáis portero algún día para {sitio_c} avisad, que me pilláis al lado.',
            'El que salió desde el banquillo y cambió el partido se merece el MVP directo.',
            'Nosotros jugamos ahí el mes pasado y el césped estaba mucho mejor de lo que recordaba.',
            'Nada como la ronda de después para arreglar cualquier fallo de cara a puerta.',
            '¡Enhorabuena a {club}! A ver si cruzamos un amistoso pronto por {prov}.',
            'Se nota cuando un grupo lleva meses jugando junto, los desmarques salen solos.',
        ],
        'baloncesto' => [
            'Ese parcial final huele a defensa en zona bien cerrada, enhorabuena.',
            'Qué gustazo volver tras lesión y no notar molestias en el tobillo, ¡poco a poco!',
            'Los aros de {sitio_c} siempre han estado un poco duros, meter tanto ahí tiene mérito.',
            'Si hacéis rotación de 10-12 jugadores al final en el último cuarto se nota muchísimo la gasolina.',
            'Partido de los que te dejan los gemelos temblando al día siguiente pero merecen la pena.',
            'Me apunto a ver si el próximo {dia} hay hueco libre con {club}.',
            'Cuando el equipo mueve el balón sin botes de más es otro deporte, qué bien suena eso.',
            'Contra {rival} siempre cuesta cerrar el rebote defensivo, buen trabajo.',
            '¿Al final arreglaron las luces del fondo en {sitio_c}? La última vez costaba tirar desde la esquina.',
            'Buena crónica, se agradece leer partidos de {prov} contados así de claros.',
        ],
        'pádel' => [
            'Dos horas en {sitio_c} con ese nivel de igualdad te dejan el brazo listo para el fisio.',
            'Lo mejor de jugar en exterior ahí es que casi no entra viento por la tarde.',
            '¡Bien peleado! Ese tipo de partidos largos son los que te hacen subir de nivel de verdad.',
            '¿Con qué bolas jugasteis? En invierno en {prov} como no sean rápidas no sale ni un globo.',
            'Me da una envidia sana tremenda, esta semana me quedé sin pista en {ciudad}.',
            'El tercero al tie-break con la luz parpadeando es la esencia del pádel amateur 😂',
            'Si un día os falla uno de revés avisadme, que me conozco {sitio_c} de memoria.',
            'Qué buena pinta el ambiente de {club}, así sí apetece engancharse.',
            'Después de meses parado volver y aguantar dos sets ya es una victoria.',
            'Toca revancha la semana que viene y esta vez sin fallar restos fáciles.',
        ],
        'tenis' => [
            'Jugar temprano en {sitio_c} sin viento es un lujo absoluto.',
            'Qué rabia perder un partido tan apretado pero esas son las derrotas que más enseñan.',
            'La pista nueva agarra bastante bien, aunque al principio engaña un poco el bote.',
            'Aguantar dos horas de peloteo largo en {prov} con este fresquito tiene mucho mérito.',
            'Si repetís el finde que viene y os falta alguien para dobles contad conmigo.',
            'Al principio cuesta volver a meter primeros saques pero en cuanto sueltas el brazo vuelve todo.',
            'Me guardo la recomendación sobre cómo está {sitio_c}, hacía meses que no me pasaba.',
            'Partidazo contra {rival}, siempre devuelven una bola más de la que esperas.',
        ],
        'voleibol' => [
            'Qué rallys más largos salen cuando los dos equipos defienden bien en segunda línea.',
            'El ambiente de {club} en {sitio_c} siempre ha sido de lo mejorcito de {prov}.',
            'Me alegro un montón de que te animaras a ir solo, en vóley enseguida haces piña.',
            'Lo de mezclar equipos a mitad de mañana es la mejor idea para que no se descompense.',
            'Con la red bien tensa y sin viento en {ciudad} se disfruta el doble.',
            '¿Seguís quedando todos los fines de semana o también algún día entre semana?',
            'Buenísima la remontada, levantar cinco puntos abajo en el set decisivo da un subidón brutal.',
            'A ver si me cuadro horarios el mes que viene y me acerco a probar con vosotros.',
        ],
        'balonmano' => [
            'Un partido de balonmano de barrio sin golpes feos y con ese ritmo vale oro.',
            'Qué mérito los porteros cuando el partido se vuelve un correcalles.',
            'En {sitio_c} siempre se montan buenos entrenos, gracias por compartir cómo fue.',
            'Volver tras un mes parado y aguantar contraataques los 60 minutos es de valientes 😅',
            'Contra {rival} siempre son partidos muy físicos, gran victoria de {club}.',
            'Qué gusto ver movimiento de balonmano amateur en {prov}, a veces cuesta encontrar grupo.',
            'Si abrís otro entreno de puertas abiertas avisad por aquí que un colega quiere volver.',
            'Tercer tiempo obligatorio después de una paliza física así.',
        ],
        'running' => [
            'Correr por {sitio_c} a primera hora sin aglomeraciones es una auténtica maravilla.',
            'Se nota un montón cuando sales en grupo: los últimos dos kilómetros se pasan solos.',
            'Poco a poco, después de un catarro cuesta dos semanas volver al pulso normal.',
            'Me apunto ese recorrido por {ciudad} para la tirada larga del domingo.',
            'Qué buen ritmo lleváis en {club}, a ver si algún día me engancho al grupo tranquilo.',
            'Con esta temperatura en {prov} es la mejor época del año para rascar segundos al crono.',
            '¡Enhorabuena! Lo más difícil siempre es atarse las zapatillas cuando da pereza.',
            '¿Salís siempre desde la misma entrada de {sitio_c}?',
        ],
        'otros deportes' => [
            'Qué ruta más guapa por la zona de {ciudad}, gracias por contar cómo estaba el terreno.',
            'Con este tiempo da gusto madrugar y aprovechar la mañana entera.',
            'Buena grupeta habéis montado en {club}, así no da pereza salir los domingos.',
            'Me la apunto para el puente que viene por {prov}, tenía ganas de probar esa zona.',
            'El almuerzo a mitad de salida es sagrado, si no no cuenta 😂',
            '¿El tramo final tiene mucha pendiente o se hace bien con nivel medio?',
            'Gracias por avisar del estado del acceso en {sitio_c}, viene genial saberlo.',
            'Qué envidia sana, a la próxima me apunto sin falta.',
        ],
    ],

    // ── Preguntas/respuestas realistas para convocatorias y retos ──
    'comentarios_convocatoria' => [
        '¿Vale nivel medio-bajo o vais muy fuerte? Hace unos meses que no juego pero aguanto bien.',
        '¿Se aparca fácil cerca de {sitio_c} a esa hora o mejor ir en transporte público?',
        'Me acabo de apuntar! ¿Lleváis petos o me traigo camiseta clara y oscura por si acaso?',
        '¿Hay duchas abiertas al acabar en {sitio_c}? Es por saber si llevar mochila entera.',
        'Esta semana me pilla fuera de {prov}, pero si repetís la siguiente contad conmigo fijo.',
        '¿Admitís que venga también un amigo o mejor que se haga cuenta y se apunte él?',
        '¡Qué bien me cuadra el horario de las {hora}! Me apunto ahora mismo.',
    ],
    'respuestas_autor_convocatoria' => [
        '@{parent} nivel tranquilo totalmente, aquí nadie va a lesionar a nadie. ¡Apúntate sin miedo!',
        '@{parent} a esa hora suele haber hueco en la calle de atrás de {sitio_c}, pero ven 10 min antes por si acaso.',
        '@{parent} llevamos petos, aunque una camiseta oscura de repuesto nunca sobra. ¡Nos vemos ahí!',
        '@{parent} sí, los vestuarios cierran media hora después del último turno así que da tiempo de sobra.',
        '@{parent} que se apunte desde su cuenta y así entra también en el chat del equipo para coordinar.',
    ],

    'comentarios_reto' => [
        'En {ciudad} somos un grupo parecido, os escribo por mensaje directo para cuadrar día.',
        '¿Qué nivel manejáis más o menos? Nosotros llevamos un año juntos y buscamos algo equilibrado.',
        'Nos encaja martes o jueves a las {hora} en {sitio_c}. Lo hablo con mi equipo hoy y os confirmo.',
        'Justo buscábamos otro rival en {prov} para variar un poco, qué buena idea.',
        '¿Os vendría bien también el sábado sobre las 11:00 o solo entre semana?',
    ],
    'respuestas_autor_reto' => [
        '@{parent} perfecto, hablamos por privado y cerramos pista esta misma semana.',
        '@{parent} nivel medio de barrio, competitivo pero sin malos rollos. Seguro que sale igualado.',
        '@{parent} sábado a las 11:00 también podemos apañarlo si avisamos al grupo con dos días.',
    ],
];
