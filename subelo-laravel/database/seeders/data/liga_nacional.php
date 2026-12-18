<?php

/**
 * Catálogo geográfico coherente de las 52 provincias para LigaNacionalSeeder.
 *
 * Cada entrada define:
 *  - tier: 'alta' (4 cuentas, 8 posts), 'media' (2 cuentas, 4 posts), 'baja' (1 cuenta, 2 posts)
 *          o 'calma' (sin posts extra en este seeder, para conservar contraste de tonos y ceros en el mapa).
 *  - sitios: instalaciones deportivas, parques o pistas reales/plausibles de esa provincia
 *            (el pueblo o barrio va en «Lugar» o en el texto, nunca como entidad separada).
 *  - clubes: nombres plausibles de equipos o grupos de barrio de esa provincia.
 */
return [
    'Madrid' => [
        'tier' => 'alta',
        'sitios' => ['Polideportivo La Elipa, Madrid', 'Pistas de Madrid Río, Madrid', 'Ciudad Deportiva Juan de la Cierva, Getafe'],
        'clubes' => ['Atlético Retiro', 'CB Vallecas', 'Pádel Chamberí'],
    ],
    'Barcelona' => [
        'tier' => 'alta',
        'sitios' => ['CEM Mar Bella, Barcelona', 'Parc de la Ciutadella, Barcelona', 'Poliesportiu Llefià, Badalona'],
        'clubes' => ['Eixample BC', 'Poblenou FC', 'Gràcia Runners'],
    ],
    'Valencia' => [
        'tier' => 'alta',
        'sitios' => ['Jardín del Turia, Valencia', 'Polideportivo Cabanyal, Valencia', 'Parc Central, Torrent'],
        'clubes' => ['Turia Vóley', 'Benimaclet Basket', 'Pádel Patraix'],
    ],
    'Sevilla' => [
        'tier' => 'alta',
        'sitios' => ['Centro Deportivo San Pablo, Sevilla', 'Parque de María Luisa, Sevilla', 'Polideportivo Los Montecillos, Dos Hermanas'],
        'clubes' => ['Triana FS', 'Nervión Basket', 'Guadalquivir Runners'],
    ],
    'Málaga' => [
        'tier' => 'alta',
        'sitios' => ['Ciudad Deportiva de Carranque, Málaga', 'Paseo Marítimo de la Malagueta, Málaga', 'Polideportivo Paco Cantos, Marbella'],
        'clubes' => ['Teatinos Pádel', 'Pedregalejo Vóley', 'Costa Running'],
    ],
    'Vizcaya' => [
        'tier' => 'alta',
        'sitios' => ['Polideportivo Txurdinaga, Bilbao', 'Ciudad Deportiva de Fadura, Getxo', 'Polideportivo Lasesarre, Barakaldo'],
        'clubes' => ['Deusto Basket', 'Ría Runners', 'Getxo Pádel'],
    ],
    'Alicante' => [
        'tier' => 'alta',
        'sitios' => ['Ciudad Deportiva de Alicante, Alicante', 'Polideportivo El Toscar, Elche', 'Playa de San Juan, Alicante'],
        'clubes' => ['Postiguet Vóley', 'Elche Tenis', 'Alacant Basket'],
    ],
    'Zaragoza' => [
        'tier' => 'alta',
        'sitios' => ['Parque Grande José Antonio Labordeta, Zaragoza', 'CDM Actur, Zaragoza', 'Polideportivo Delicias, Zaragoza'],
        'clubes' => ['Ebro Balonmano', 'Romareda FS', 'Cierzo Runners'],
    ],

    // Tier media (16 provincias bien repartidas por todo el mapa)
    'Asturias' => [
        'tier' => 'media',
        'sitios' => ['Complejo Deportivo Las Mestas, Gijón', 'Parque de Invierno, Oviedo'],
        'clubes' => ['Naranco Runners', 'Gijón Basket'],
    ],
    'La Coruña' => [
        'tier' => 'media',
        'sitios' => ['Ciudad Deportiva de Riazor, La Coruña', 'Multiúsos Fontes do Sar, Santiago de Compostela'],
        'clubes' => ['Orzán Vóley', 'Compostela Pádel'],
    ],
    'Pontevedra' => [
        'tier' => 'media',
        'sitios' => ['Parque de Castrelos, Vigo', 'Centro Galego de Tecnificación, Pontevedra'],
        'clubes' => ['Samil Vóley', 'Ría de Vigo FS'],
    ],
    'Guipúzcoa' => [
        'tier' => 'media',
        'sitios' => ['Polideportivo Paco Yoldi, San Sebastián', 'Polideportivo Artaleku, Irún'],
        'clubes' => ['Ondarreta Tenis', 'Bidasoa Aficionados'],
    ],
    'Navarra' => [
        'tier' => 'media',
        'sitios' => ['Parque de la Vuelta del Castillo, Pamplona', 'Polideportivo Arrosadía, Pamplona'],
        'clubes' => ['Iruña Balonmano', 'Arga Runners'],
    ],
    'Cantabria' => [
        'tier' => 'media',
        'sitios' => ['Complejo Ruth Beitia, Santander', 'Polideportivo Vicente Trueba, Torrelavega'],
        'clubes' => ['Sardinero Pádel', 'Bahía Basket'],
    ],
    'Murcia' => [
        'tier' => 'media',
        'sitios' => ['Pabellón Príncipe de Asturias, Murcia', 'Pistas de Tentegorra, Cartagena'],
        'clubes' => ['Segura Tenis', 'Cartagena FS'],
    ],
    'Islas Baleares' => [
        'tier' => 'media',
        'sitios' => ['Poliesportiu Son Moix, Palma', 'Passeig Marítim, Palma'],
        'clubes' => ['Tramuntana Runners', 'Palma Vóley'],
    ],
    'Las Palmas' => [
        'tier' => 'media',
        'sitios' => ['Playa de Las Canteras, Las Palmas de Gran Canaria', 'Ciudad Deportiva de Telde, Telde'],
        'clubes' => ['Canteras Vóley', 'Alisios Pádel'],
    ],
    'Santa Cruz de Tenerife' => [
        'tier' => 'media',
        'sitios' => ['Parque La Granja, Santa Cruz de Tenerife', 'Complejo Deportivo San Benito, La Laguna'],
        'clubes' => ['Anaga Runners', 'Laguna Basket'],
    ],
    'Cádiz' => [
        'tier' => 'media',
        'sitios' => ['Playa de la Victoria, Cádiz', 'Polideportivo Chapín, Jerez de la Frontera'],
        'clubes' => ['Bahía de Cádiz Vóley', 'Jerez Pádel'],
    ],
    'Granada' => [
        'tier' => 'media',
        'sitios' => ['Complejo Deportivo Núñez Blanca, Granada', 'Parque Federico García Lorca, Granada'],
        'clubes' => ['Genil Runners', 'Zaidín Basket'],
    ],
    'Córdoba' => [
        'tier' => 'media',
        'sitios' => ['Instalaciones El Fontanar, Córdoba', 'Parque Cruz Conde, Córdoba'],
        'clubes' => ['Mezquita Pádel', 'Córdoba FS'],
    ],
    'Valladolid' => [
        'tier' => 'media',
        'sitios' => ['Polideportivo Huerta del Rey, Valladolid', 'Parque Campo Grande, Valladolid'],
        'clubes' => ['Pisuerga Balonmano', 'Pucela Runners'],
    ],
    'Gerona' => [
        'tier' => 'media',
        'sitios' => ['Parc de la Devesa, Gerona', 'Pavelló de Fontajau, Gerona'],
        'clubes' => ['Onyar Basket', 'Empordà Tenis'],
    ],
    'Tarragona' => [
        'tier' => 'media',
        'sitios' => ['Anella Mediterrània, Tarragona', 'Club Tennis Monterols, Reus'],
        'clubes' => ['Tàrraco Pádel', 'Reus Runners'],
    ],

    // Tier baja (25 provincias con actividad moderada pero real y local)
    'Álava' => [
        'tier' => 'baja',
        'sitios' => ['Centro Cívico Mendizorrotza, Vitoria-Gasteiz', 'Anillo Verde, Vitoria-Gasteiz'],
        'clubes' => ['Gasteiz Basket'],
    ],
    'Albacete' => [
        'tier' => 'baja',
        'sitios' => ['Parque Abelardo Sánchez, Albacete', 'Pabellón del Parque, Albacete'],
        'clubes' => ['Mancha Runners'],
    ],
    'Almería' => [
        'tier' => 'baja',
        'sitios' => ['Complejo Deportivo Las Almadrabillas, Almería', 'Paseo Marítimo del Zapillo, Almería'],
        'clubes' => ['Indalo Vóley'],
    ],
    'Ávila' => [
        'tier' => 'baja',
        'sitios' => ['Ciudad Deportiva Manuel Sánchez Granado, Ávila', 'Parque El Soto, Ávila'],
        'clubes' => ['Muralla Runners'],
    ],
    'Badajoz' => [
        'tier' => 'baja',
        'sitios' => ['Complejo Deportivo La Granadilla, Badajoz', 'Parque del Guadiana, Mérida'],
        'clubes' => ['Guadiana FS'],
    ],
    'Burgos' => [
        'tier' => 'baja',
        'sitios' => ['Polideportivo El Plantío, Burgos', 'Paseo de la Isla, Burgos'],
        'clubes' => ['Arlanzón Basket'],
    ],
    'Cáceres' => [
        'tier' => 'baja',
        'sitios' => ['Ciudad Deportiva de Cáceres, Cáceres', 'Parque del Príncipe, Cáceres'],
        'clubes' => ['Norte Extremadura Pádel'],
    ],
    'Castellón' => [
        'tier' => 'baja',
        'sitios' => ['Pabellón Ciutat de Castelló, Castellón', 'Parque Ribalta, Castellón'],
        'clubes' => ['Plana Balonmano'],
    ],
    'Ciudad Real' => [
        'tier' => 'baja',
        'sitios' => ['Polideportivo Rey Juan Carlos, Ciudad Real', 'Parque de Gasset, Ciudad Real'],
        'clubes' => ['Quijote Balonmano'],
    ],
    'Cuenca' => [
        'tier' => 'baja',
        'sitios' => ['Polideportivo El Sargal, Cuenca', 'Hoz del Huécar, Cuenca'],
        'clubes' => ['Serranía Runners'],
    ],
    'Guadalajara' => [
        'tier' => 'baja',
        'sitios' => ['Fuente de la Niña, Guadalajara', 'Palacio Multiusos, Guadalajara'],
        'clubes' => ['Henares Vóley'],
    ],
    'Huelva' => [
        'tier' => 'baja',
        'sitios' => ['Polideportivo Andrés Estrada, Huelva', 'Parque Moret, Huelva'],
        'clubes' => ['Odiel Pádel'],
    ],
    'Huesca' => [
        'tier' => 'baja',
        'sitios' => ['Palacio de los Deportes, Huesca', 'Parque Miguel Servet, Huesca'],
        'clubes' => ['Alto Aragón Basket'],
    ],
    'Jaén' => [
        'tier' => 'baja',
        'sitios' => ['Complejo Deportivo La Salobreja, Jaén', 'Bulevar de Jaén, Jaén'],
        'clubes' => ['Olivo FS'],
    ],
    'León' => [
        'tier' => 'baja',
        'sitios' => ['Palacio de los Deportes de León, León', 'Parque de Quevedo, León'],
        'clubes' => ['Bernesga Balonmano'],
    ],
    'Lérida' => [
        'tier' => 'baja',
        'sitios' => ['Camps Elisis, Lérida', 'Pavelló Barris Nord, Lérida'],
        'clubes' => ['Segrià Basket'],
    ],
    'La Rioja' => [
        'tier' => 'baja',
        'sitios' => ['Polideportivo Las Gaunas, Logroño', 'Parque de La Ribera, Logroño'],
        'clubes' => ['Logroño Runners'],
    ],
    'Lugo' => [
        'tier' => 'baja',
        'sitios' => ['Pazo dos Deportes, Lugo', 'Parque de Rosalía de Castro, Lugo'],
        'clubes' => ['Miño Basket'],
    ],
    'Orense' => [
        'tier' => 'baja',
        'sitios' => ['Pazo dos Deportes Paco Paz, Orense', 'Paseo del Miño, Orense'],
        'clubes' => ['Termas Runners'],
    ],
    'Palencia' => [
        'tier' => 'baja',
        'sitios' => ['Pabellón Municipal de Palencia, Palencia', 'Parque del Salón, Palencia'],
        'clubes' => ['Carrión Basket'],
    ],
    'Salamanca' => [
        'tier' => 'baja',
        'sitios' => ['Pistas de Salas Bajas, Salamanca', 'Pabellón de Würzburg, Salamanca'],
        'clubes' => ['Tormes Tenis'],
    ],
    'Segovia' => [
        'tier' => 'baja',
        'sitios' => ['Pabellón Pedro Delgado, Segovia', 'Alameda del Parral, Segovia'],
        'clubes' => ['Eresma FS'],
    ],
    'Toledo' => [
        'tier' => 'baja',
        'sitios' => ['Escuela de Gimnasia, Toledo', 'Pistas de la Vega, Talavera de la Reina'],
        'clubes' => ['Tajo Pádel'],
    ],
    'Zamora' => [
        'tier' => 'baja',
        'sitios' => ['Ciudad Deportiva de Zamora, Zamora', 'Ribera del Duero, Zamora'],
        'clubes' => ['Duero Balonmano'],
    ],
    'Melilla' => [
        'tier' => 'baja',
        'sitios' => ['Pabellón Javier Imbroda, Melilla', 'Paseo Marítimo de Melilla, Melilla'],
        'clubes' => ['Melilla Vóley'],
    ],

    // Tier calma (3 provincias sin actividad extra aquí para conservar contraste de tonos y ceros reales en el mapa)
    'Soria' => ['tier' => 'calma', 'sitios' => ['Polideportivo Los Pajaritos, Soria'], 'clubes' => ['Numancia Runners']],
    'Teruel' => ['tier' => 'calma', 'sitios' => ['Pabellón Los Planos, Teruel'], 'clubes' => ['Turia Vóley Teruel']],
    'Ceuta' => ['tier' => 'calma', 'sitios' => ['Polideportivo Guillermo Molina, Ceuta'], 'clubes' => ['Estrecho FS']],
];
