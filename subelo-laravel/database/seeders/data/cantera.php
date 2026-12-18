<?php

/*
 * Datos de CanteraSeeder: cuentas nuevas y sus posts de pádel, running y otros deportes, con
 * los tipos «Qué buscas», plazas, comentarios (algunos con @menciones), confirmaciones y el
 * comentario destacado. Textos escritos a mano. Las fechas son días hacia atrás desde hoy.
 *
 * Cada post: autor, deporte, kind, dias, titulo, texto, comentarios [[autor, texto], …] y,
 * opcionales: plazas y apuntados (Faltan jugadores), confirman (nº de «Yo estuve allí»),
 * destacado (índice del comentario que fija el autor), partido (convocatoria con calendario) y
 * encuesta: opciones, votos por opción (de cuentas de la cantera, en orden) y cierre en días
 * desde hoy (negativo = ya cerrada; sin él, abierta).
 */

return [
    'usuarios' => [
        ['nuria_padel', 'Nuria Campos', 'pádel'],
        ['javi_bandeja', 'Javier Ortega', 'pádel'],
        ['alex_por_tres', 'Alejandro Ruiz', 'pádel'],
        ['marta_vibora', 'Marta Lozano', 'pádel'],
        ['sara_runner', 'Sara Medina', 'running'],
        ['dani_10k', 'Daniel Pastor', 'running'],
        ['olga_trail', 'Olga Navarro', 'running'],
        ['quique_sub40', 'Enrique Soler', 'running'],
        ['mateo_grupeta', 'Mateo Iglesias', 'otros deportes'],
        ['lucia_brazada', 'Lucía Carmona', 'otros deportes'],
        ['hugo_sentadilla', 'Hugo Benítez', 'otros deportes'],
        ['carmen_cumbres', 'Carmen Reyes', 'otros deportes'],
    ],

    // Demo de UserSeeder que siguen a gente de la cantera (para que «Siguiendo» tenga vida)
    'seguidores_demo' => [
        'marcos@subelo.test' => ['nuria_padel', 'sara_runner', 'mateo_grupeta'],
        'ana@subelo.test' => ['marta_vibora', 'olga_trail', 'javi_bandeja', 'lucia_brazada'],
    ],

    'posts' => [
        // ——— Pádel ———
        [
            'autor' => 'nuria_padel', 'deporte' => 'pádel', 'kind' => 'cronica', 'dias' => 2,
            'titulo' => 'Remontada en la final del torneo social del Parque Norte',
            'texto' => "Llegamos a la final con el cuerpo justo después de tres partidos el sábado. Primer set 2-6, sin ideas y fallando todas las salidas de pared.\n\nEn el segundo cambiamos el plan: globo al revés de la pareja rival y a esperar. Lo ganamos 6-4 y el super tie-break se nos fue 10-7 a favor con dos víboras de **@marta_vibora** que todavía estoy viendo.\n\nGracias a la organización por las bolas nuevas en cada partido y por el caldo del final.",
            'comentarios' => [
                ['marta_vibora', '¡Qué final! Esos globos al revés nos dieron la vida.'],
                ['javi_bandeja', 'Estuve en la grada y el tercer set fue de los mejores que he visto en el club.'],
                ['alex_por_tres', 'Enhorabuena, os lo merecíais. El año que viene os buscamos en semis.'],
                // Hilos (respuestas): 'responde' es la posición del comentario respondido en esta lista
                ['nuria_padel', 'Y lo que nos costó el primer set. La próxima vez empezamos con los globos desde el saque.', 'responde' => 0],
                ['marta_vibora', 'Trato hecho. Y nada de subir a la red con el sol de cara, que el segundo set fue un milagro.', 'responde' => 3],
                ['nuria_padel', 'Os esperamos. Eso sí, el caldo del final lo pagáis vosotros.', 'responde' => 2],
            ],
            'confirman' => 4, 'destacado' => 1,
            // También en una crónica: encuesta abierta con votos
            'encuesta' => ['opciones' => ['El globo al revés', 'Las dos víboras del tie-break', 'Aguantar tras el 2-6'], 'votos' => [3, 4, 2]],
        ],
        [
            'autor' => 'javi_bandeja', 'deporte' => 'pádel', 'kind' => 'cronica', 'dias' => 5,
            'titulo' => 'Americano de los jueves: doce parejas y cero lesiones',
            'texto' => "El americano de los jueves ya no cabe en dos pistas. Esta semana fuimos doce parejas rotando cada quince minutos.\n\nGanó la pareja mixta de Elena y Toni con 47 juegos, a uno solo de nosotros. La clave, como siempre, devolver todo al centro y no regalar nada desde el fondo.\n\nLa semana que viene probamos formato rey de la pista. Apuntaos en el grupo antes del martes.",
            'comentarios' => [
                ['nuria_padel', 'El formato rey de la pista va a ser un caos precioso. Contad conmigo y con @marta_vibora.'],
                ['quique_sub40', 'Yo no juego, pero desde la cafetería se veía todo muy igualado.'],
            ],
            'confirman' => 3,
        ],
        [
            'autor' => 'marta_vibora', 'deporte' => 'pádel', 'kind' => 'cronica', 'dias' => 9,
            'titulo' => 'Primera liga por niveles: subimos a tercera',
            'texto' => "Cerramos la fase de grupos de la liga del polideportivo con cuatro victorias y una derrota. Subimos a tercera categoría.\n\nEl partido decisivo fue contra los de la pista 3: 7-5 y 6-3. Mi compañero sacó un resto cruzado en el 5-5 que cambió el partido.\n\nAhora toca entrenar la bandeja, que en tercera ya no perdonan las bolas altas.",
            'comentarios' => [
                ['alex_por_tres', 'En tercera os vais a encontrar a muchos zurdos, ojo con eso.'],
                ['nuria_padel', '¡Enhorabuena! Nos vemos en la liga.'],
            ],
            'confirman' => 2,
        ],
        [
            'autor' => 'alex_por_tres', 'deporte' => 'pádel', 'kind' => 'cronica', 'dias' => 14,
            'titulo' => 'Torneo benéfico: 1.200 euros para el banco de alimentos',
            'texto' => "El torneo benéfico del club reunió a treinta y dos parejas y recaudamos 1.200 euros para el banco de alimentos del barrio.\n\nHubo de todo: parejas de padres e hijos, gente que no había cogido una pala en su vida y un cuadro de nivel alto con partidos muy serios.\n\nGracias a todos los que trajisteis kilos de comida además de la inscripción.",
            'comentarios' => [
                ['marta_vibora', 'Lo mejor del año en el club, sin duda.'],
                ['hugo_sentadilla', 'Fui solo a mirar y acabé jugando el cuadro de consolación. Repetiré.'],
                ['nuria_padel', 'Qué bonito ver a tantas familias en las pistas.'],
            ],
            'confirman' => 3,
        ],
        [
            'autor' => 'nuria_padel', 'deporte' => 'pádel', 'kind' => 'cronica', 'dias' => 21,
            'titulo' => 'Clínic de defensa con el entrenador del club',
            'texto' => "Dos horas de clínic centradas en la defensa: salidas de pared, bajadas y cómo ganar tiempo con el globo.\n\nLo que más me sirvió fue el ejercicio de devolver a la reja: obliga a la pareja de la red a jugar incómoda. Repetimos hasta que salía sin pensar.\n\nSi lo vuelven a hacer, lo recomiendo aunque llevéis años jugando.",
            'comentarios' => [
                ['javi_bandeja', 'Yo sigo sin entender la bajada de pared, me apunto al siguiente. @ana_tenis, ¿te vienes?'],
            ],
            'confirman' => 1,
        ],
        [
            'autor' => 'javi_bandeja', 'deporte' => 'pádel', 'kind' => 'cronica', 'dias' => 30,
            'titulo' => 'Derrota digna contra los campeones de la liga',
            'texto' => "Nos tocó la pareja que lleva tres temporadas sin perder. Perdimos 6-3 y 6-4, pero les aguantamos el ritmo más de lo que esperábamos.\n\nEl segundo set llegamos a ir 4-3 arriba. Ahí nos faltó paciencia: quisimos rematar todo y nos lo devolvieron todo.\n\nAprendizaje del día: contra los buenos, una bola más.",
            'comentarios' => [
                ['alex_por_tres', 'Una bola más, el resumen de todo el pádel.'],
                ['marta_vibora', 'Ese 4-3 tuvo mucho mérito.'],
            ],
        ],
        [
            'autor' => 'marta_vibora', 'deporte' => 'pádel', 'kind' => 'cronica', 'dias' => 38,
            'titulo' => 'Inauguramos las pistas cubiertas del barrio',
            'texto' => "Por fin abrieron las dos pistas cubiertas junto al instituto. Cristal nuevo, buena luz y una moqueta que todavía bota mucho.\n\nHicimos un partido de exhibición entre monitores y después pistas libres para todos. Se reservan por la aplicación municipal desde el lunes.\n\nCon lluvia ya no hay excusa.",
            'comentarios' => [
                ['nuria_padel', 'La moqueta nueva engaña muchísimo, ojo con los globos.'],
                ['carmen_cumbres', 'Por fin algo para los días de lluvia en el barrio.'],
            ],
            'confirman' => 2,
        ],
        [
            'autor' => 'alex_por_tres', 'deporte' => 'pádel', 'kind' => 'cronica', 'dias' => 47,
            'titulo' => 'Mi primer torneo federado: crónica de un novato',
            'texto' => "Me animé a jugar el primer torneo federado del año en categoría de promoción. Caímos en cuartos, pero ganamos dos partidos.\n\nLo que no esperaba: los calentamientos de cinco minutos, el silencio en los puntos importantes y lo bien que se juega en la pista central con público.\n\nVolveré, y con más preparación física.",
            'comentarios' => [
                ['javi_bandeja', 'Cuartos en tu primer federado está muy bien.'],
            ],
        ],
        [
            'autor' => 'nuria_padel', 'deporte' => 'pádel', 'kind' => 'debate', 'dias' => 4,
            'titulo' => '¿Por 3 o por 4? Abrimos el debate',
            'texto' => "Cada vez más gente remata por 3 en los partidos del club, aunque luego pierda el punto. ¿Merece la pena arriesgar o es mejor la víbora segura?\n\nYo soy de víbora, pero reconozco que un por 3 bien hecho cambia el partido. Opiniones, que esto da para mucho.",
            'comentarios' => [
                ['alex_por_tres', 'Por 3 siempre. La vida es corta.'],
                ['marta_vibora', 'Víbora y a la red. El por 3 queda bonito en vídeo y poco más.'],
                ['javi_bandeja', 'Depende de la pista: con cristal rápido, sí; en la vieja del polideportivo, ni de broma.'],
                ['quique_sub40', 'Desde fuera parece magia cualquiera de las dos.'],
                ['nuria_padel', 'Pues el sábado lo intentas tú y lo grabamos. Sin excusas.', 'responde' => 3],
                ['javi_bandeja', 'Con el cristal nuevo de la pista 2 hasta yo saco alguno. En la del polideportivo, ni lo pruebo.', 'responde' => 0],
            ],
            'destacado' => 2,
            // Encuesta abierta y con votos
            'encuesta' => ['opciones' => ['Por 3, que se vea', 'Por 4, más seguro', 'Víbora y a la red'], 'votos' => [4, 2, 3]],
        ],
        [
            'autor' => 'javi_bandeja', 'deporte' => 'pádel', 'kind' => 'faltan-jugadores', 'dias' => 1,
            'titulo' => 'Nos faltan 3 para un partido el viernes a las 20:00',
            'texto' => "Tenemos pista reservada el viernes a las 20:00 en el Parque Norte, pero se nos han caído tres. Nivel medio: sabemos hacer la bandeja, la víbora nos sale a veces.\n\nPista pagada a medias entre los cuatro. Apuntaos aquí y os paso el grupo.",
            'comentarios' => [
                ['alex_por_tres', '¡Dentro! Llevo bolas nuevas.'],
            ],
            'plazas' => 3, 'apuntados' => 3,
            // Convocatoria con calendario: el próximo viernes a las 20:00 (relativo al día de sembrar)
            'partido' => ['dia' => 'friday', 'hora' => '20:00', 'lugar' => 'Club de pádel Parque Norte, pista 4'],
        ],
        [
            'autor' => 'marta_vibora', 'deporte' => 'pádel', 'kind' => 'busco-rival', 'dias' => 3,
            'titulo' => 'Pareja de tercera busca rival para partido de preparación',
            'texto' => "Buscamos una pareja de nivel tercera o cuarta para un partido de preparación antes de la liga. Domingos por la mañana, pistas del polideportivo.\n\nSi os apetece, dejad un comentario y cuadramos el día.",
            'comentarios' => [
                ['nuria_padel', 'Nosotras os retamos. ¿El domingo 10:00?'],
            ],
            // También en un «Busco rival»: para cuadrar horario
            'encuesta' => ['opciones' => ['Domingo 10:00', 'Domingo 12:00', 'Sábado por la tarde'], 'votos' => [3, 1, 2]],
        ],

        // ——— Running ———
        [
            'autor' => 'sara_runner', 'deporte' => 'running', 'kind' => 'cronica', 'dias' => 1,
            'titulo' => 'San Silvestre del barrio: récord de participación',
            'texto' => "Mil cuatrocientos corredores en la San Silvestre del barrio, la mayor cifra desde que se organiza. Cinco kilómetros con salida en la plaza y meta en el polideportivo.\n\nHice 24:51, mi mejor marca en esta carrera. El tramo de la cuesta del mercado sigue siendo un infierno, pero con la gente animando se sube de otra manera.\n\nMención especial a los disfraces: ganó un grupo vestido de churros con chocolate.",
            'comentarios' => [
                ['dani_10k', 'Los churros eran mis vecinos. Llevaban un mes preparándolo.'],
                ['olga_trail', '¡Bajar de 25 en ese circuito tiene mucho mérito!'],
                ['quique_sub40', 'La cuesta del mercado debería estar prohibida.'],
            ],
            'confirman' => 5, 'destacado' => 0,
        ],
        [
            'autor' => 'dani_10k', 'deporte' => 'running', 'kind' => 'cronica', 'dias' => 6,
            'titulo' => 'Por fin por debajo de 45 minutos en un 10K',
            'texto' => "Tres años persiguiendo los 45 minutos y por fin: 44:38 en el 10K de la ribera. Circuito llano, viento a favor en la vuelta y una liebre de oficio que nos llevó a cuatro de nosotros.\n\nLas series de los martes con **@quique_sub40** han tenido la culpa. Ahora toca descansar una semana y pensar en la media.",
            'comentarios' => [
                ['quique_sub40', 'Las series no mienten. ¡Enhorabuena, máquina!'],
                ['sara_runner', 'Qué alegría. Ahora a por los 43.'],
            ],
            'confirman' => 3,
        ],
        [
            'autor' => 'olga_trail', 'deporte' => 'running', 'kind' => 'cronica', 'dias' => 11,
            'titulo' => 'Trail de la sierra: 21 kilómetros entre barro y niebla',
            'texto' => "La edición de este año del trail de la sierra pasará a la historia por el barro. Llovió toda la noche y los primeros siete kilómetros fueron una pista de patinaje.\n\nTerminé en 2:31, décima en mi categoría. Los avituallamientos, de diez: caldo caliente en el kilómetro 14 que me salvó la carrera.\n\nZapatillas a la lavadora, por si alguien pregunta.",
            'comentarios' => [
                ['carmen_cumbres', 'Hice el tramo de la niebla andando el domingo y ni se veía el camino.'],
                ['sara_runner', 'Décima con ese barro es una barbaridad.'],
            ],
            'confirman' => 2,
        ],
        [
            'autor' => 'quique_sub40', 'deporte' => 'running', 'kind' => 'cronica', 'dias' => 16,
            'titulo' => 'Crónica del primer entrenamiento del club de corredores',
            'texto' => "Arrancamos el club de corredores del barrio con veintidós personas en el primer entrenamiento. Tres grupos por ritmo: a 6:00, a 5:15 y a 4:30 el kilómetro.\n\nSalimos del parque, vuelta al río y regreso por la avenida. Ocho kilómetros y estiramientos en el césped.\n\nQuedamos martes y jueves a las 19:30. No hace falta nivel: hace falta venir.",
            'comentarios' => [
                ['dani_10k', 'El grupo de 5:15 fue clavado. Muy bien organizado.'],
                ['olga_trail', 'Me apunto los jueves, los martes tengo cuesta en la sierra.'],
                ['mateo_grupeta', 'Si algún día queréis hacer duatlón, avisad.'],
            ],
            'confirman' => 4,
        ],
        [
            'autor' => 'sara_runner', 'deporte' => 'running', 'kind' => 'cronica', 'dias' => 24,
            'titulo' => 'Media maratón de la ciudad: sufrir para disfrutar',
            'texto' => "Mi segunda media maratón y la primera sin pararme. 1:52:10 y una sonrisa en la meta que no me quitaba nadie.\n\nDel kilómetro 15 al 18 lo pasé mal: piernas pesadas y la cabeza diciendo que parara. Ahí ayudaron muchísimo los vecinos con música en los balcones.\n\nPróximo objetivo: bajar de 1:50 en primavera.",
            'comentarios' => [
                ['olga_trail', 'Los balcones de la calle Mayor siempre empujan.'],
            ],
            'confirman' => 1,
        ],
        [
            'autor' => 'dani_10k', 'deporte' => 'running', 'kind' => 'cronica', 'dias' => 33,
            'titulo' => 'Carrera nocturna del puerto: farolillos y 8 kilómetros',
            'texto' => "La carrera nocturna del puerto es la más bonita del calendario. Salida a las 22:00, frontales obligatorios y farolillos en todo el paseo.\n\nNo fui a marca: corrí con mi hermana, que debutaba. Acabamos en 47 minutos y con ganas de repetir.\n\nLa organización regaló camisetas reflectantes, detallazo.",
            'comentarios' => [
                ['sara_runner', 'Esa carrera es preciosa. El tramo del faro, lo mejor.'],
                ['quique_sub40', '¡Bienvenida a tu hermana al vicio!'],
            ],
        ],
        [
            'autor' => 'olga_trail', 'deporte' => 'running', 'kind' => 'cronica', 'dias' => 41,
            'titulo' => 'Subida al pico en 1:08: el entrenamiento que me faltaba',
            'texto' => "Entrenamiento largo de desnivel: subida al pico desde el pueblo, 900 metros positivos. Subí en 1:08 sin forzar.\n\nLa bajada técnica sigue siendo mi punto débil. Cada vez que hay piedra suelta freno demasiado.\n\nSi alguien quiere acompañarme los sábados, salgo a las 8:00 de la fuente.",
            'comentarios' => [
                ['carmen_cumbres', 'Yo voy andando, pero puedo esperarte arriba con un bocadillo.'],
            ],
            'confirman' => 2,
        ],
        [
            'autor' => 'quique_sub40', 'deporte' => 'running', 'kind' => 'cronica', 'dias' => 52,
            'titulo' => 'Cross escolar: los peques nos dieron una lección',
            'texto' => "Fui de voluntario al cross escolar del barrio. Más de trescientos niños y niñas corriendo en el parque, por categorías y con una ilusión enorme.\n\nLo mejor, los alevines: salida a todo trapo, medio circuito de pie y llegada a meta arrastrándose y riendo.\n\nHay cantera para rato.",
            'comentarios' => [
                ['sara_runner', 'Los alevines siempre salen como si fuera un 100 metros.'],
                ['dani_10k', 'Mi sobrina quedó segunda en benjamines, estoy que no quepo.'],
            ],
        ],
        [
            'autor' => 'dani_10k', 'deporte' => 'running', 'kind' => 'debate', 'dias' => 3,
            'titulo' => '¿Zapatillas con placa para popular? Que alguien me convenza',
            'texto' => "Cada vez veo más zapatillas con placa de carbono en las carreras del barrio. Cuestan un dineral y no sé si a ritmos de 5:00 el kilómetro se nota.\n\n¿Alguien que las use para entrenar o solo para competir? Me interesan experiencias reales, no anuncios.",
            'comentarios' => [
                ['quique_sub40', 'Para competir se nota, para entrenar las reservaría. Se gastan antes.'],
                ['sara_runner', 'Yo noto más un buen descanso que cualquier placa, la verdad.'],
                ['olga_trail', 'En montaña ni te lo planteas: ahí manda el agarre.'],
                ['dani_10k', '¿Y para una media en asfalto? Ahí sí que me pica la curiosidad.', 'responde' => 0],
                ['quique_sub40', 'Para una media, si ya bajas de 1:45, puede compensar. Si no, mejor gástatelo en un fisio.', 'responde' => 3],
            ],
            'destacado' => 0,
            // Encuesta ya cerrada: todo el mundo ve el resultado
            'encuesta' => ['opciones' => ['Sí, se nota', 'Solo para competir', 'No, es marketing'], 'votos' => [2, 4, 3], 'cierra' => -1],
        ],
        [
            'autor' => 'quique_sub40', 'deporte' => 'running', 'kind' => 'faltan-jugadores', 'dias' => 2,
            'titulo' => 'Buscamos 5 relevistas para el relevo 6x5K de la ribera',
            'texto' => "Montamos equipo del barrio para el relevo de la ribera: seis tramos de cinco kilómetros. Yo corro el primero, así que faltan cinco relevistas.\n\nNo importa el ritmo: el objetivo es terminar juntos y con la camiseta del club. Apuntaos y os paso el tramo que os toca.",
            'comentarios' => [
                ['dani_10k', 'Me pido el tramo del puente, que es llano.'],
                ['sara_runner', 'Cuenta conmigo para el último tramo. @olga_trail, ¿te animas a uno?'],
            ],
            'plazas' => 5, 'apuntados' => 3,
            // Ya jugado: fue ayer por la mañana (se ve «Ya jugado» y no admite más apuntados)
            'partido' => ['hace_dias' => 1, 'hora' => '09:30', 'lugar' => 'Paseo de la ribera, salida junto al puente'],
        ],
        [
            'autor' => 'sara_runner', 'deporte' => 'running', 'kind' => 'busco-rival', 'dias' => 8,
            'titulo' => 'Busco compañera de ritmo para preparar la maratón',
            'texto' => "Empiezo la preparación de mi primera maratón y me vendría genial alguien con un ritmo parecido (5:20-5:30 el kilómetro) para las tiradas largas de los domingos.\n\nSalgo del parque del río a las 8:30. Si te encaja, escribe por aquí.",
            'comentarios' => [
                ['olga_trail', 'Yo hago tiradas largas los domingos, aunque por montaña. Si algún día te apetece cambiar, avisa.'],
            ],
        ],

        // ——— Otros deportes ———
        [
            'autor' => 'mateo_grupeta', 'deporte' => 'otros deportes', 'kind' => 'cronica', 'dias' => 4,
            'titulo' => 'Grupeta del domingo: 92 kilómetros y un puerto',
            'texto' => "Salimos catorce de la plaza a las 8:00. Ruta llana hasta el embalse y después el puerto de la Cruz, ocho kilómetros al 6 %.\n\nArriba esperamos a todos y bajamos juntos a por el almuerzo en el pueblo. Media de 27 por hora, sin pinchazos y con mucho viento de cara a la vuelta.\n\nEl domingo que viene, ruta más corta para los que empiezan.",
            'comentarios' => [
                ['hugo_sentadilla', 'Me apunto a la ruta corta, que el puerto todavía me da miedo.'],
                ['lucia_brazada', 'Qué envidia de almuerzo.'],
            ],
            'confirman' => 3, 'destacado' => 0,
        ],
        [
            'autor' => 'lucia_brazada', 'deporte' => 'otros deportes', 'kind' => 'cronica', 'dias' => 12,
            'titulo' => 'Travesía a nado en el embalse: 1.500 metros con frío',
            'texto' => "La travesía del embalse abrió la temporada con el agua a 17 grados. Neopreno obligatorio y gorro de color para que nos vieran desde las piraguas.\n\nNadé 1.500 metros en 31 minutos. Los primeros doscientos, con el frío, cuesta respirar; después el cuerpo se adapta y se disfruta muchísimo.\n\nRecomiendo probar aunque sea la distancia corta.",
            'comentarios' => [
                ['mateo_grupeta', '17 grados es valentía pura.'],
                ['carmen_cumbres', 'Vi la salida desde la presa, qué bonito con la niebla.'],
            ],
            'confirman' => 2,
        ],
        [
            'autor' => 'hugo_sentadilla', 'deporte' => 'otros deportes', 'kind' => 'cronica', 'dias' => 19,
            'titulo' => 'Primera competición de halterofilia del gimnasio del barrio',
            'texto' => "El gimnasio del barrio organizó su primera competición interna de halterofilia: arrancada y dos tiempos, con jueces de la federación.\n\nHice 70 kilos en arrancada y 90 en dos tiempos. Lo mejor fue el ambiente: todo el gimnasio animando cada intento como si fuera una final.\n\nRepetiremos en primavera, con más categorías.",
            'comentarios' => [
                ['mateo_grupeta', 'Esos 90 en dos tiempos son serios.'],
            ],
            'confirman' => 1,
        ],
        [
            'autor' => 'carmen_cumbres', 'deporte' => 'otros deportes', 'kind' => 'cronica', 'dias' => 27,
            'titulo' => 'Ruta de senderismo por el hayedo: otoño en estado puro',
            'texto' => "Ruta circular de 14 kilómetros por el hayedo con el grupo de senderismo del centro cívico. Veintiocho personas, de los 9 a los 74 años.\n\nEl hayedo estaba en su mejor momento, con las hojas rojas y amarillas. Paramos a comer junto al arroyo y volvimos por la pista forestal.\n\nPróxima salida: la cascada, en dos semanas.",
            'comentarios' => [
                ['olga_trail', 'Ese hayedo en noviembre es de postal.'],
                ['lucia_brazada', 'Me apunto a la de la cascada.'],
            ],
        ],
        [
            'autor' => 'mateo_grupeta', 'deporte' => 'otros deportes', 'kind' => 'cronica', 'dias' => 44,
            'titulo' => 'Duatlón popular: correr, pedalear y volver a correr',
            'texto' => "Mi primer duatlón: 5 kilómetros a pie, 20 en bici y otros 2,5 corriendo. La segunda carrera a pie es lo más raro que he hecho: las piernas no responden después de la bici.\n\nTerminé en 1:11. Transiciones mejorables, sobre todo la primera, que tardé casi dos minutos en encontrar mi bici.\n\nAprendido: dejar la bici al lado de algo que se vea.",
            'comentarios' => [
                ['quique_sub40', 'Las piernas de gelatina tras la bici, un clásico.'],
            ],
        ],
        [
            'autor' => 'lucia_brazada', 'deporte' => 'otros deportes', 'kind' => 'debate', 'dias' => 6,
            'titulo' => '¿Piscina municipal o aguas abiertas para empezar a nadar?',
            'texto' => "Una amiga quiere empezar a nadar y me pregunta si probar directamente en aguas abiertas. Yo le digo que primero piscina, pero quizá me equivoco.\n\n¿Cómo empezasteis vosotros? ¿Se puede pasar directamente al embalse con un buen neopreno?",
            'comentarios' => [
                ['hugo_sentadilla', 'Piscina primero, sin duda. En el embalse no hay borde donde agarrarse.'],
                ['carmen_cumbres', 'Yo empecé en el mar con un grupo y monitor. Con compañía, cualquiera de las dos.'],
            ],
            // Encuesta recién abierta, aún sin votos (cierra en cinco días)
            'encuesta' => ['opciones' => ['Piscina municipal', 'Aguas abiertas', 'Las dos a la vez'], 'votos' => [0, 0, 0], 'cierra' => 5],
        ],
        [
            'autor' => 'hugo_sentadilla', 'deporte' => 'otros deportes', 'kind' => 'faltan-jugadores', 'dias' => 1,
            'titulo' => 'Faltan 2 para el circuito por parejas del sábado',
            'texto' => "El sábado a las 11:00 hacemos en el gimnasio un circuito por parejas: remo, comba, kettlebell y carrera. Nos faltan dos personas para cerrar las parejas.\n\nNivel principiante, vale cualquiera con ganas de sudar un rato.",
            'comentarios' => [],
            'plazas' => 2, 'apuntados' => 1,
            'partido' => ['dia' => 'saturday', 'hora' => '11:00', 'lugar' => 'Gimnasio municipal, sala 2'],
            // Convocatoria «Faltan jugadores» con encuesta abierta y fecha de cierre
            'encuesta' => ['opciones' => ['Empezar con remo', 'Empezar con comba', 'A sorteo en la sala'], 'votos' => [2, 1, 2], 'cierra' => 3],
        ],

        // ——— Fútbol (convocatoria clásica) ———
        [
            'autor' => 'carmen_cumbres', 'deporte' => 'fútbol', 'kind' => 'faltan-jugadores', 'dias' => 2,
            'titulo' => 'Fútbol 7 mixto: nos faltan 8 para el miércoles',
            'texto' => "Miércoles a las 21:00 en el campo de césped del colegio. Fútbol 7 mixto y sin presión: se juega para pasarlo bien y tomar algo después. Somos seis, así que faltan ocho para hacer dos equipos.\n\nTraed camiseta clara y otra oscura. Apuntaos aquí para saber cuántos somos.",
            'comentarios' => [
                ['mateo_grupeta', 'Llevo petos, que siempre falta alguno.'],
            ],
            'plazas' => 8, 'apuntados' => 4,
            'partido' => ['dia' => 'wednesday', 'hora' => '21:00', 'lugar' => 'Campo de césped del colegio San Isidro'],
            // También en una convocatoria: la encuesta va en cualquier tipo
            'encuesta' => ['opciones' => ['Después, algo en el bar', 'Cada uno a casa'], 'votos' => [3, 1]],
        ],
    ],
];
