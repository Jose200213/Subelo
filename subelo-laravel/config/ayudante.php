<?php

/*
|--------------------------------------------------------------------------
| Ayudante de crónica (opcional)
|--------------------------------------------------------------------------
|
| Convierte unas notas sueltas en un borrador en Markdown con la API de Gemini
| (Google AI Studio). Solo está activo si hay clave (GEMINI_API_KEY) o, en local,
| con AYUDANTE_FALSO=true (borrador de ejemplo fijo, sin llamar a Google).
| Sin clave la web funciona exactamente igual: el botón no se pinta y el
| servidor rechaza cualquier llamada.
|
*/

return [

    'gemini' => [
        // Clave de Google AI Studio. Vacía = ayudante apagado. Nunca en el repositorio.
        'key' => env('GEMINI_API_KEY', ''),

        // Modelo Flash Lite rápido con nivel gratuito (alternativa: gemini-3.6-flash)
        'model' => env('GEMINI_MODEL', 'gemini-3.5-flash-lite'),

        'url' => 'https://generativelanguage.googleapis.com/v1beta',

        // generationConfig.thinkingConfig.thinkingLevel (MINIMAL, LOW, MEDIUM, HIGH).
        // El pensamiento gasta tokens de salida: MINIMAL para un texto corto.
        // Vacío = no se envía (gemini-3.8-flash, por ejemplo, no admite MINIMAL).
        'thinking_level' => env('GEMINI_THINKING_LEVEL', 'MINIMAL'),

        // Tokens máximos de la respuesta (incluido el pensamiento). 300 palabras ≈ 450 tokens.
        'max_output_tokens' => (int) env('AYUDANTE_MAX_TOKENS', 1024),

        // Título sugerido: pide salida estructurada (JSON con «titulo» y «cuerpo»). Si Google rechaza
        // ese formato con tu modelo (error 400), ponlo a false y el ayudante pide solo el cuerpo.
        'titulo' => (bool) env('GEMINI_TITULO', true),

        // Segundos de espera a Google. Sin reintentos automáticos.
        'timeout' => (int) env('AYUDANTE_TIMEOUT', 40),
    ],

    // Borrador de ejemplo fijo, sin llamar a Google. SOLO con APP_ENV=local; en otro entorno se ignora.
    'falso' => (bool) env('AYUDANTE_FALSO', false),

    // Usos por día natural (Europe/Madrid): por persona (según rol) y en toda la web
    'limite_usuario' => (int) env('AYUDANTE_LIMITE_USUARIO', 15),
    'limite_moderacion' => (int) env('AYUDANTE_LIMITE_MODERACION', 30),
    'limite_global' => (int) env('AYUDANTE_LIMITE_GLOBAL', 150),

    // Longitud de las notas (caracteres)
    'notas_min' => (int) env('AYUDANTE_NOTAS_MIN', 20),
    'notas_max' => (int) env('AYUDANTE_NOTAS_MAX', 1500),

    // Enfriamiento global tras un 429 de Google si no dice cuánto esperar (minutos)
    'enfriamiento_minutos' => (int) env('AYUDANTE_ENFRIAMIENTO', 15),

];
